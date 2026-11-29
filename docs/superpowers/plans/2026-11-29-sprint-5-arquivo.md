# Sprint 5 — Contexto e arquivo: plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. Leia antes a skill `scda-dev`.

**Goal:** Entregar a lista de demandas com abas, busca, visões salvas e CSV, os cartões de bloco, e o anexo em disco com download autorizado.

**Architecture:** `Services\Armazenamento` é a única porta para o arquivo. A implementação desta sprint grava em `storage/anexos/`, fora do webroot. O download passa pelo front controller e repete `Demandas::filtroVisivel`. A lista continua em `Demandas::listar`, agora com filtros e contadores. `visao_salva` já existe (migração 008). `documento` já existe (007), com `delegacao_id` desde a 011.

**Tech Stack:** PHP 8.3 no container `scda-web`, MariaDB 11.8. Sem Composer. Sem migração nova.

**Histórias:** US-037, US-038, US-039, US-041, US-042, US-044, US-048, US-054, US-055, US-057. US-043 e US-056 são Should: entram se couberem no fim, sem bloquear o registro. Spec: seção Sprint 5 de `docs/superpowers/plans/2026-11-28-roadmap-fase1.md`.

**D5:** disco local atrás de `Armazenamento`, como o RNF-08 e o roadmap recomendam, até o PO dizer o contrário. Drive fica para o spike da Sprint 7.

**Fora deste plano:** busca no conteúdo do arquivo, Google Drive, digest, modo reunião.

## Global Constraints

- PHP só no container: `docker exec scda-web php …`. O PHP do Windows (8.2) não serve.
- PDO: `query()` só sem valor externo; `prepare()`/`execute()` quando o valor vem de fora. Sem `PDO::exec`.
- Permissão por bloco via `Demandas::filtroVisivel`. `restrita_diretor` continua escondida de quem não é Diretor, inclusive no download e no CSV.
- Consulta lê e baixa o que vê. Não envia anexo nem grava visão.
- Anexo: no máximo 10 MiB. Tipos: pdf, docx, xlsx, odt, jpg, png. Conferir o MIME pelo conteúdo (`finfo`), não só pela extensão.
- O arquivo nunca fica em `public/`. O nome no disco é o id do documento, sem o nome original.
- CSP: sem `style=`, sem `<script>` inline.
- Texto em pt-BR, datas dd/mm/aaaa.
- Não editar migrações 001–011.
- Commit pequeno por tarefa, em pt-BR, no imperativo. Não commitar `.env`, `.cursor/`, `.superpowers/`, `.impeccable/`, `storage/`, `nul`, nem os docs de design ainda sujos.
- Docker monta esta pasta. A branch é `sprint-5`, criada a partir de `main` depois do merge da Sprint 4. Sem worktree.

---

### Task 0: Branch

- [x] A branch `sprint-5` já existe, a partir de `main` com a Sprint 4 integrada (`0f878eb`).

- [ ] **Commit do plano**

```powershell
git add docs/superpowers/plans/2026-11-29-sprint-5-arquivo.md
git commit -m "docs: plano da sprint 5 de contexto e arquivo"
```

Partida esperada de `docker exec scda-web php tests/run.php`: `139 teste(s), 0 falha(s)`.

---

### Task 1: Rejeitar tipo e tamanho (US-054)

**Files:**
- Create: `app/Services/Armazenamento.php`, `tests/ArquivoTest.php`

**Interfaces:**
- `Armazenamento::LIMITE = 10485760`
- `Armazenamento::MSG_TIPO = 'Esse tipo de arquivo não é aceito.'`
- `Armazenamento::MSG_TAMANHO = 'O arquivo passa de 10 MB.'`
- `Armazenamento::aceitar(string $caminhoTemporario, string $nomeOriginal): string` devolve o MIME aceito ou lança `InvalidArgumentException`.

- [ ] **Step 1: Testes que falham**

```php
function test_us054_rejeita_tipo_e_tamanho(): void
{
    $tmp = tempnam(sys_get_temp_dir(), 'scda');
    file_put_contents($tmp, '<?php echo 1;');
    $tipo = false;
    try {
        Services\Armazenamento::aceitar($tmp, 'shell.php');
    } catch (InvalidArgumentException $e) {
        $tipo = $e->getMessage() === Services\Armazenamento::MSG_TIPO;
    }
    confere($tipo, 'php rejeitado');
    file_put_contents($tmp, str_repeat('a', Services\Armazenamento::LIMITE + 1));
    $grande = false;
    try {
        Services\Armazenamento::aceitar($tmp, 'grande.pdf');
    } catch (InvalidArgumentException $e) {
        $grande = $e->getMessage() === Services\Armazenamento::MSG_TAMANHO;
    }
    confere($grande, 'acima de 10 MB rejeitado');
    unlink($tmp);
}
```

O teste de tamanho pode disparar `MSG_TIPO` antes, porque o conteúdo não é PDF. A ordem da validação é: tamanho primeiro, tipo depois. Assim o arquivo grande é recusado pelo tamanho mesmo sem MIME válido.

- [ ] **Step 2: Falha** com classe inexistente.

- [ ] **Step 3: Implementar** `aceitar`. Tamanho por `filesize`. MIME por `finfo(FILEINFO_MIME_TYPE)`. Mapa aceito: `application/pdf`, `application/vnd.openxmlformats-officedocument.wordprocessingml.document`, `application/vnd.openxmlformats-officedocument.spreadsheetml.sheet`, `application/vnd.oasis.opendocument.text`, `image/jpeg`, `image/png`.

- [ ] **Step 4: Suíte** `140 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit** `feat: anexo rejeita tipo e tamanho`

---

### Task 2: Gravar fora do webroot (US-054)

**Interfaces:**
- `Armazenamento::gravar(int $demandaId, array $arquivo, array $usuario): int`
- `$arquivo` tem `tmp_name`, `name`, `error`. `UPLOAD_ERR_OK` obrigatório.
- Chama `aceitar`, grava em `storage/anexos/{id}` depois do INSERT (grava com nome temporário e renomeia para o id), preenche `documento` com origem `disco`, mime, tamanho, hash sha256, nome original, `criado_por`.
- Se a pasta não existir, cria com `0775`.
- Não grava se o autor não vê a demanda (`filtroVisivel`).

- [ ] **Teste** `test_us054_grava_fora_do_webroot`: um PDF mínimo válido (`%PDF-1.4` com finfo reconhecendo `application/pdf` — se o finfo local não reconhecer o mínimo, grave um jpeg de 1x1 conhecido em base64). Confere que o arquivo existe em `storage/anexos/` e não existe em `public/`. Apaga o arquivo no fim do teste.

- [ ] **Suíte** `141 teste(s), 0 falha(s)`.

- [ ] **Commit** `feat: anexo fica fora do webroot`

---

### Task 3: Download autorizado (US-055)

**Interfaces:**
- `Armazenamento::abrir(int $documentoId, array $usuario): array{caminho:string,nome:string,mime:string}`
- Sem sessão o controller responde 401/redirect login. O teste de serviço: usuário sem bloco lança `RuntimeException`.
- Servidor de outro bloco lança e `Auditoria::registrar` grava a tentativa negada (`documento`, campo `download_negado`).
- Diretor abre. O arquivo é enviado com `Content-Disposition: attachment` e o nome original escapado.

Rota `GET /documentos/{id}` para diretor, servidor e consulta. Não é pública.

- [ ] **Testes** `test_us055_sem_sessao_nega` (HTTP 302 para `/login` ou 401) e `test_us055_outro_bloco_nega_e_registra`.
- [ ] **Suíte** `143 teste(s), 0 falha(s)`.
- [ ] **Commit** `feat: download de anexo exige a demanda visivel`

---

### Task 4: Concluir com anexo (US-057)

A evidência de `concluida` hoje exige texto ou protocolo de saída. Passa a aceitar também um documento já ligado à demanda (`documento.demanda_id`). Sem texto, sem protocolo e sem anexo: continua rejeitando.

- [ ] **Teste** `test_us057_concluir_com_anexo`.
- [ ] **Suíte** `144 teste(s), 0 falha(s)`.
- [ ] **Commit** `feat: concluir aceita anexo como evidencia`

---

### Task 5: Abas e contadores (US-038)

`Demandas::contadores(array $usuario): array` com as chaves `abertas`, `entrada`, `execucao`, `aguardando`, `travadas`. Cada número é a contagem das demandas visíveis naquele recorte. `abertas` exclui concluída e arquivada. `entrada` é entrada+triagem. `execucao` é `em_execucao`. `aguardando` é `aguardando_terceiros`. `travadas` usa `Semaforo::travada` com o limite da configuração. Bloco sem demanda visível conta zero, não some.

`listar` ganha filtro `aba` com esses mesmos recortes.

- [ ] **Testes** `test_us038_contadores_batem_com_filtro` e `test_us038_bloco_vazio_zero`.
- [ ] **Suíte** `146 teste(s), 0 falha(s)`.
- [ ] **Commit** `feat: lista conta abertas, triagem, execucao, aguardando e travadas`

---

### Task 6: Busca (US-041)

`listar` aceita `q`. Casa título, protocolo (com ou sem pontuação, reusando a normalização que já existe) e nome do solicitante. Três caracteres mínimos; abaixo disso a lista não filtra e o controller ignora. Prepared statement com `LIKE` e os curingas escapados.

- [ ] **Teste** `test_us041_busca_titulo_protocolo_solicitante`.
- [ ] **Suíte** `147 teste(s), 0 falha(s)`.
- [ ] **Commit** `feat: busca por titulo, protocolo e solicitante`

---

### Task 7: Visão salva (US-042)

`Demandas::salvarVisao(array $usuario, string $nome, array $filtros): int` e `Demandas::visoes(array $usuario): array`. Nome vazio rejeita. A visão reaplica `aba` e `q` em `listar`. Consulta não grava.

- [ ] **Teste** `test_us042_visao_salva_reaplica`.
- [ ] **Suíte** `148 teste(s), 0 falha(s)`.
- [ ] **Commit** `feat: visao salva reaplica os filtros da lista`

---

### Task 8: CSV (US-044)

`Demandas::csv(array $usuario, array $filtros): string` com BOM UTF-8, separador `;`, as mesmas linhas de `listar` na mesma ordem. Cabeçalho: Título, Protocolo, Bloco, Status, Prazo, Responsável. Datas dd/mm/aaaa.

Rota `GET /demandas.csv` para os três papéis.

- [ ] **Teste** `test_us044_csv_igual_a_lista_e_utf8`.
- [ ] **Suíte** `149 teste(s), 0 falha(s)`.
- [ ] **Commit** `feat: csv da lista em utf-8 com ponto e virgula`

---

### Task 9: Telas da lista, do bloco e do anexo

A lista ganha abas com a contagem, campo de busca, lista de visões e link `Exportar CSV`. O detalhe ganha a seção `Anexos` com formulário multipart e a lista dos documentos, cada um com link de download. Recebi ganha o mesmo envio, gravando `documento.delegacao_id` além de `demanda_id`. A tela de blocos mostra, por bloco visível, abertas, atrasadas, travadas e esforço restante (soma das subtarefas abertas).

Reusar `.chips`, `.tabela-cartoes`, `.campo`, `.botao`, `.vazio`. Sem `style=`.

- [ ] **Suíte** continua em 0 falhas. Acrescente um teste HTTP da aba e do link de CSV se a view for a única prova.
- [ ] **Commit** `feat: lista com abas, blocos em cartao e anexo no detalhe`

---

### Task 10: Registro e ponteiros

- [ ] Suíte final com 0 falhas em `docs/testes/sprint-5.md`.
- [ ] Medir a lista e o detalhe com anexo a 360×800: overflow false. Sem número inventado.
- [ ] Atualizar o roadmap, `CLAUDE.md` e `.claude/skills/scda-dev/SKILL.md`: Sprint 5 concluída; próximo passo é o plano da Sprint 6. Preservar as frases do Impeccable e do mapa `DESIGN.md`.
- [ ] Commit `docs: registro da sprint 5 e ponteiro para a sprint 6`
- [ ] Não fazer merge. A integração em `main` fica com o controlador depois da revisão.

## Cobertura

| Item | Task |
|---|---|
| US-054 tipo, tamanho e disco | 1, 2 |
| US-055 download | 3 |
| US-057 concluir com anexo | 4 |
| US-038 contadores | 5 |
| US-041 busca | 6 |
| US-042 visão salva | 7 |
| US-044 CSV | 8 |
| US-037, US-039, US-048 telas | 9 |
