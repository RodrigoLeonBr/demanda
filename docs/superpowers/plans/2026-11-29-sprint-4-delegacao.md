# Sprint 4 — Delegação: plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. Leia antes a skill `scda-dev`.

**Goal:** Entregar delegação nos dois sentidos: criar com prazo de retorno, cobrar, responder, e as telas Deleguei e Recebi, com a fila do Painel incluindo delegações vencidas.

**Architecture:** `Services\Delegacoes` concentra criar, listar, cobrar e responder. A demanda continua dona do bloco: quem não vê a demanda não vê a delegação. `cobranca.delegacao_id` continua obrigatório; a cobrança de "Aguardando terceiros" da Sprint 3 não muda. O anexo da resposta fica na Sprint 5.

**Tech Stack:** PHP 8.3 no container `scda-web`, MariaDB 11.8. Sem Composer. Sem migração: `delegacao` e `cobranca` já existem (005) e `delegacao.resposta` já existe (011).

**Histórias:** US-029, US-030, US-031, US-032, US-033, US-034 e o fechamento de US-006 (listar delegações abertas ao desativar). Spec: seção Sprint 4 de `docs/superpowers/plans/2026-11-28-roadmap-fase1.md`. Telas: `docs/analise_telas.md` itens 15 e 16.

**Fora deste plano:** anexo na resposta (Sprint 5), digest (Sprint 7), canal e observação na cobrança de Aguardando terceiros.

## Global Constraints

- PHP só no container: `docker exec scda-web php …`. O PHP do Windows (8.2) não serve.
- PDO: `query()` só sem valor externo; `prepare()`/`execute()` quando o valor vem de fora. Sem `PDO::exec`.
- Permissão por bloco via `Demandas::filtroVisivel`. Servidor e Consulta não veem demanda de outro bloco nem `restrita_diretor`.
- Consulta não grava: POST de criar, cobrar e responder exige papel diretor ou servidor.
- CSP: sem `style=`, sem `<script>` inline.
- Texto em pt-BR, datas dd/mm/aaaa. Semáforo sempre com texto.
- Não editar migrações 001–011. Esta sprint não cria migração.
- Commit pequeno por tarefa, em pt-BR, no imperativo. Não commitar `.env`, `.cursor/`, `.superpowers/`, `.impeccable/`, `storage/`, `nul`, nem os docs de design ainda sujos (`DESIGN.md`, `PRODUCT.md`, `AGENTS.md`, `docs/analise_telas.md`).
- Docker monta esta pasta; não criar worktree. A branch de trabalho é `sprint-4`, criada a partir de `main` depois do merge da Sprint 3.

---

### Task 0: Branch

- [x] A branch `sprint-4` já existe, a partir de `main` com a Sprint 3 integrada (`ae4ce79`).

- [ ] **Commit do plano**

```powershell
git add docs/superpowers/plans/2026-11-29-sprint-4-delegacao.md
git commit -m "docs: plano da sprint 4 de delegacao"
```

Partida esperada de `docker exec scda-web php tests/run.php`: `127 teste(s), 0 falha(s)`.

---

### Task 1: Criar delegação (US-029, US-034)

**Files:**
- Create: `app/Services/Delegacoes.php`, `tests/DelegacaoTest.php`

**Interfaces:**
- Produces: `Delegacoes::MSG_PRAZO = 'Informe o prazo de retorno.'`
- Produces: `Delegacoes::MSG_RESPONSAVEL = 'Escolha quem recebe a delegação.'`
- Produces: `Delegacoes::criar(int $demandaId, array $entrada, array $usuario, string $ip): int`
- `$entrada` exige `para_usuario_id` (usuário ativo) e `prazo_retorno` (`Y-m-d`). Grava `de_usuario_id` do autor, `status_cobranca = pendente`, `proxima_cobranca_em = prazo_retorno`. Audita `delegacao/{id}` campo `criada`.

- [ ] **Step 1: Teste que falha**

Em `tests/DelegacaoTest.php`:

```php
<?php
declare(strict_types=1);

function test_us029_sem_prazo_retorno_rejeita(): void
{
    $dir = ['id' => criarUsuario('us029@s4.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $demanda = criarDemanda(criarBloco('US029'));
    $para = criarUsuario('us029para@s4.saudeamericana.com.br');
    $erro = false;
    try {
        Services\Delegacoes::criar($demanda, ['para_usuario_id' => $para], $dir, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage() === Services\Delegacoes::MSG_PRAZO;
    }
    confere($erro, 'sem prazo rejeita');
}

function test_us034_sem_responsavel_rejeita(): void
{
    $dir = ['id' => criarUsuario('us034@s4.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $demanda = criarDemanda(criarBloco('US034'));
    $erro = false;
    try {
        Services\Delegacoes::criar($demanda, ['prazo_retorno' => '2026-12-15'], $dir, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage() === Services\Delegacoes::MSG_RESPONSAVEL;
    }
    confere($erro, 'sem responsável rejeita');
}
```

- [ ] **Step 2: Rodar e ver falhar** com `Class "Services\Delegacoes" not found`.

- [ ] **Step 3: Implementar** `app/Services/Delegacoes.php` com as duas constantes e `criar`. Usuário inativo ou inexistente também lança `MSG_RESPONSAVEL`. Data inválida lança `MSG_PRAZO`.

- [ ] **Step 4: Suíte** `docker exec scda-web php tests/run.php` → `129 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit** `feat: delegacao exige prazo de retorno e responsavel`

---

### Task 2: Deleguei com vencida no topo (US-030)

**Interfaces:**
- Produces: `Delegacoes::listarDeleguei(array $usuario, string $hoje): array{cobrar_hoje: list, em_dia: list, devolvidas: list}`
- Vencida: `status_cobranca` em `pendente|cobrada` e `proxima_cobranca_em <= $hoje`, no grupo `cobrar_hoje`, a mais antiga primeiro.
- Em dia: mesma status e data futura.
- Devolvidas: `status_cobranca = devolvida` e `devolvida_em` nos últimos 7 dias corridos.
- Só delegações cujo `de_usuario_id` é o usuário e cuja demanda passa em `Demandas::filtroVisivel`.

- [ ] **Step 1: Teste** `test_us030_vencida_no_topo` cria duas delegações do mesmo diretor, uma com `proxima_cobranca_em` ontem e outra daqui a 10 dias, e confere que a vencida é a primeira de `cobrar_hoje` e a futura está em `em_dia`.

- [ ] **Step 2: Falha** com método indefinido.

- [ ] **Step 3: Implementar** a consulta com `prepare`/`execute` e o alias `d` em `filtroVisivel`.

- [ ] **Step 4: Suíte** `130 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit** `feat: deleguei ordena vencida antes da que esta em dia`

---

### Task 3: Recebi e devolver (US-031)

**Interfaces:**
- Produces: `Delegacoes::MSG_RESPOSTA = 'Escreva a resposta.'`
- Produces: `Delegacoes::listarRecebi(array $usuario): list` só `para_usuario_id` do usuário e status `pendente|cobrada`, demanda visível.
- Produces: `Delegacoes::responder(int $id, string $texto, array $usuario, string $ip): void` grava `resposta`, `status_cobranca = devolvida`, `devolvida_em = agora`. Quem não é o destinatário recebe `RuntimeException`.

- [ ] **Step 1: Testes** `test_us031_recebi_so_do_usuario` e `test_us031_responder_devolve`.

- [ ] **Step 2: Falha** nos dois.

- [ ] **Step 3: Implementar.** Texto vazio lança `MSG_RESPOSTA`.

- [ ] **Step 4: Suíte** `132 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit** `feat: recebi devolve a delegacao com a resposta`

---

### Task 4: Cobrar (US-032)

**Interfaces:**
- Produces: `Delegacoes::MSG_DATA = 'Informe a data da próxima cobrança.'`
- Produces: `Delegacoes::cobrar(int $id, string $novaData, string $canal, ?string $observacao, array $usuario, string $ip): void`
- Insere em `cobranca` (`canal`, `observacao`, `autor_id`) e atualiza a delegação: `status_cobranca = cobrada`, `ultima_cobranca_em = agora`, `proxima_cobranca_em = $novaData`.
- Canais: `whatsapp|email|presencial|1doc|sistema`. Outro canal lança `InvalidArgumentException` com `Canal inválido.`
- Depois da nova data futura, a delegação sai de `cobrar_hoje`.

- [ ] **Step 1: Testes** `test_us032_cobranca_registra_canal_obs_autor` e `test_us032_nova_data_tira_da_fila_ate_la`.

- [ ] **Step 2: Falha.**

- [ ] **Step 3: Implementar** na mesma transação: insert da cobrança e update da delegação. Audita `cobrada`.

- [ ] **Step 4: Suíte** `134 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit** `feat: cobranca de delegacao grava canal e nova data`

---

### Task 5: Visibilidade (US-033)

- [ ] **Step 1: Teste** `test_us033_servidor_outro_bloco_nao_ve`: diretor do bloco A delega; servidor só do bloco B não vê a delegação em `listarDeleguei` nem em `listarRecebi`, e `responder` lança.

- [ ] **Step 2–4:** implementar o filtro que já deve existir desde a Task 2; ajustar se o teste falhar. Suíte `135 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit** `fix: delegacao respeita o bloco visivel`

Se o teste já passar com o filtro da Task 2, o commit ainda registra o teste.

---

### Task 6: Telas Deleguei e Recebi

**Files:**
- Create: `app/views/deleguei.php`, `app/views/recebi.php`
- Modify: `app/Controllers/Inicio.php`, `app/rotas.php`, `public/assets/css/app.css`

Substituir `emBreve` por páginas que usam as listas. Deleguei mostra três grupos com os rótulos `Cobrar hoje`, `Em dia`, `Devolvidas na semana`. O formulário de cobrar tem canal (select), observação e data, com `_csrf`. Recebi tem textarea de resposta e botão `Devolver`. Consulta vê as listas e não vê os formulários. POST novos:

- `POST /deleguei/{id}/cobrar` diretor|servidor
- `POST /recebi/{id}/responder` diretor|servidor
- `POST /demandas/{id}/delegacoes` diretor|servidor (criar; a view entra na Task 7)

Reusar `.tabela-cartoes`, `.vazio`, `.botao`, `.campo`. Sem `style=`.

- [ ] **Teste HTTP** `test_us030_deleguei_mostra_grupos` despacha o roteador com sessão de diretor e confere os três rótulos.
- [ ] **Suíte** `136 teste(s), 0 falha(s)`.
- [ ] **Commit** `feat: telas deleguei e recebi no lugar do aviso`

---

### Task 7: Bloco no detalhe e badges

No detalhe, seção `Delegações` lista as da demanda visível e oferece criar (prazo + responsável) para quem edita. Na navegação, o badge de Deleguei é a contagem de `cobrar_hoje` e o de Recebi é a contagem de `listarRecebi`. Número em texto, `aria-label` `N cobranças pendentes` / `N delegações recebidas`.

- [ ] **Teste** `test_us031_badge_recebi_conta_so_as_do_usuario`.
- [ ] **Suíte** `137 teste(s), 0 falha(s)`.
- [ ] **Commit** `feat: detalhe delega e a navegacao mostra a contagem`

---

### Task 8: Desativar usuário lista delegações abertas (US-006)

`Usuarios::delegacoesAbertas(int $id): array` devolve id, título da demanda e prazo das delegações `pendente|cobrada` em que ele é `para_usuario_id`. O aviso de desativar inclui esses títulos. O teste `test_us006_desativar_lista_delegacoes_abertas` confere o título na mensagem ou no retorno usado pela tela.

- [ ] **Suíte** `138 teste(s), 0 falha(s)`.
- [ ] **Commit** `feat: desativar usuario lista as delegacoes abertas`

---

### Task 9: Fila do Painel inclui delegação vencida (US-027)

`Painel::montar` passa a somar, em `cobrancas`, as delegações vencidas visíveis (`proxima_cobranca_em <= hoje`, status `pendente|cobrada`), com responsável e dias de atraso. O contador `cobrancas` inclui essas linhas. A cobrança de Aguardando da Sprint 3 permanece.

- [ ] **Teste** `test_us027_delegacao_vencida_entra_na_fila_do_painel`.
- [ ] **Suíte** `139 teste(s), 0 falha(s)`.
- [ ] **Commit** `feat: painel inclui delegacao vencida na fila de cobranca`

---

### Task 10: Registro e ponteiros

- [ ] Suíte final com 0 falhas. Colar a linha em `docs/testes/sprint-4.md`.
- [ ] Medir Deleguei e Recebi a 360×800: `overflow` false e badge com a contagem da lista. Sem número inventado.
- [ ] Atualizar o roadmap, `CLAUDE.md` e `.claude/skills/scda-dev/SKILL.md`: Sprint 4 concluída; próximo passo é o plano da Sprint 5, que ainda não existe. Preservar as frases do Impeccable e do mapa `DESIGN.md`.
- [ ] Commit `docs: registro da sprint 4 e ponteiro para a sprint 5`
- [ ] Não fazer merge. A integração em `main` fica com o controlador depois da revisão da branch.

## Cobertura

| Item | Task |
|---|---|
| US-029 sem prazo rejeita | 1 |
| US-034 sem responsável rejeita | 1 |
| US-030 vencida no topo | 2, 6 |
| US-031 Recebi só do usuário e devolver | 3, 6, 7 |
| US-032 canal, observação, autor e nova data | 4 |
| US-033 outro bloco não vê | 5 |
| US-006 lista ao desativar | 8 |
| Fila do Painel | 9 |
