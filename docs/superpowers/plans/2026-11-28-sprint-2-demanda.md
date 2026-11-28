# Sprint 2 — Núcleo da demanda: plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. Leia antes a skill `scda-dev`.

**Goal:** Capturar, editar, listar e movimentar uma demanda, com prazo em três estados, status controlado, subtarefas, próxima ação e linha do tempo.

**Architecture:** A regra fica em `Services\Prazo`, `Services\StatusDemanda`, `Services\Demandas` e `Services\Subtarefas`. O SQL usa `db()` direto, como `Usuarios` e `Blocos`. Não criar `Models\Demanda`: o roadmap cita a classe, o código da Sprint 1 não tem essa camada. `Auditoria::registrar` continua sendo a única escrita em `movimentacao`. A rota de demanda não usa `bloco => true`, porque `{id}` aqui é o id da demanda e a Guarda trataria esse número como id de bloco. O controller carrega a demanda e chama `Acesso::podeVerBloco`.

**Tech Stack:** PHP 8.3 no container `scda-web`, MariaDB 11.8, CSS já existente, um JS externo em `public/assets/js/` para rascunho e sugestão. Sem Composer. Sem migração nova.

**Histórias:** US-011..022, US-023, US-045, US-059. Fora deste plano: semáforo colorido e Painel do Dia (Sprint 3), delegação (Sprint 4), abas, filtros salvos, CSV e anexos (Sprint 5), roteiros de quebra (Sprint 6, o PO revisa antes). Roadmap: `docs/superpowers/plans/2026-11-28-roadmap-fase1.md`. Telas: `docs/analise_telas.md` itens 11–13 e o mockup celular `tela/SCDA · Sistema de Controle de Demandas e Atividades_celular.html` (Captura rápida, Demandas, Detalhe da demanda).

## Global Constraints

- PHP só no container: `docker exec scda-web php …`. O PHP do Windows não serve.
- PDO: `query()` sem valor externo; `prepare()`/`execute()` quando o valor vem de fora. Sem `PDO::exec`.
- Textos de interface em pt-BR. Datas exibidas em dd/mm/aaaa. Fuso `America/Sao_Paulo`.
- CSP: sem `style=` e sem `<script>` inline. Cor de bloco por classe `.bloco-N`. JS só em arquivo sob `public/assets/js/`.
- Toda rota nova declara o terceiro elemento. Rota sem terceiro elemento não passa pela Guarda.
- `prazo_status` é sempre `definido`, `sem_prazo` ou `a_definir`. Data só existe quando o estado é `definido`.
- `canal_origem` é um de `1doc|email|whatsapp|presencial|reuniao|interno|outro`.
- Protocolo repetido avisa e não bloqueia. A busca ignora ponto, barra, hífen e espaço.
- Transição inválida não grava. `aguardando_terceiros` exige motivo, pessoa e data de cobrança. `arquivada` exige motivo. `concluida` exige texto de evidência ou protocolo de saída com data. Anexo de evidência fica para a Sprint 5.
- Esforço acima de 60 minutos exige `proxima_acao` preenchida. Abaixo disso, não exige por causa do esforço.
- `em_execucao` exige `proxima_acao` e `proxima_acao_data`.
- Demanda `restrita_diretor = 1` some da lista, da busca e da URL para quem não é Diretor.
- Servidor e Consulta não veem o bloco "A classificar". Diretor sem bloco na captura cai nesse bloco. Servidor com um bloco visível recebe esse bloco. Servidor com vários blocos e nenhum escolhido é recusado.
- Não editar migrações 001–011. Não implementar semáforo, painel, delegação, upload nem os seis roteiros.
- Commit em pt-BR, imperativo. Não commitar `.env`, `.cursor/` nem `.superpowers/`.
- O link Capturar do layout já aponta para `/demandas/nova`. Não mude o `href`.

---

## Mapa de arquivos

| Arquivo | Responsabilidade |
|---|---|
| `app/config/status_demanda.php` | Matriz de destinos por status |
| `app/Services/Prazo.php` | Três estados; data obrigatória só em `definido` |
| `app/Services/StatusDemanda.php` | `destinos` e `pode` |
| `app/Services/Demandas.php` | Criar, atualizar, listar, buscar, protocolo |
| `app/Services/Subtarefas.php` | Incluir e concluir subtarefa |
| `app/Controllers/Demandas.php` | Telas e POST; permissão e restrita |
| `app/views/demandas_form.php` | Captura: quatro campos visíveis e "Mais campos" |
| `app/views/demandas_lista.php` | Lista simples |
| `app/views/demandas_detalhe.php` | Status, próximo passo, subtarefas, linha do tempo |
| `public/assets/js/captura.js` | Rascunho em `localStorage` e sugestão de solicitante |
| `public/assets/js/detalhe.js` | Apaga o rascunho depois do salvamento |
| `app/rotas.php` | Rotas novas, todas com terceiro elemento |
| `tests/DemandaTest.php` | Testes deste sprint |
| `docs/testes/sprint-2.md` | Registro manual, inclusive as três cronometragens |

Mensagens estáveis, copiadas nos testes:

| Constante | Texto |
|---|---|
| `Demandas::MSG_ORIGEM` | `Informe a origem.` |
| `Demandas::MSG_BLOCO` | `Escolha o bloco.` |
| `Demandas::MSG_PRAZO_DATA` | `Informe a data do prazo.` |
| `Demandas::MSG_TRANSICAO` | `Essa mudança de status não é permitida.` |
| `Demandas::MSG_AGUARDANDO` | `Aguardando terceiros exige motivo, pessoa e data de cobrança.` |
| `Demandas::MSG_ARQUIVAR` | `Arquivar exige um motivo.` |
| `Demandas::MSG_EXECUCAO` | `Em execução exige a próxima ação e a data.` |
| `Demandas::MSG_PROXIMO` | `Defina o próximo passo, de até 30 min.` |
| `Demandas::MSG_ESFORCO` | `Acima de 60 min, informe uma próxima ação de até 30 min.` |
| `Demandas::MSG_EVIDENCIA` | `Concluir exige um texto de evidência ou o protocolo e a data de saída.` |
| `Demandas::MSG_DUPLICADO` | `Já existe uma demanda com este protocolo.` |
| `Demandas::AVISO_SUBTAREFAS` | `Há subtarefas pendentes.` |

Origens na tela, nesta ordem: 1DOC, E-mail, WhatsApp, Presencial/Verbal, Reunião, Interno, Outro. Valores gravados: `1doc`, `email`, `whatsapp`, `presencial`, `reuniao`, `interno`, `outro`.

Rótulo da referência, conforme a origem escolhida: 1DOC = `Nº do protocolo 1DOC`; E-mail = `Assunto ou thread do e-mail`; Reunião = `Reunião de origem`; as outras = `Referência de origem (opcional)`.

Estados de prazo na tela: `Data definida`, `Sem prazo`, `A definir`.

---

### Task 0: Branch de trabalho

- [ ] **Step 1: Criar a branch a partir de `main`**

```powershell
git -C E:\xampp\htdocs\demanda switch -c sprint-2
```

Expected: `Switched to a new branch 'sprint-2'`. O Docker monta esta pasta; não criar worktree.

---

### Task 1: Prazo em três estados

**Files:**
- Create: `app/Services/Prazo.php`
- Test: `tests/DemandaTest.php`

**Interfaces:**
- Produces: `Prazo::resolver(string $status, ?string $data): array{status:string, data:?string}` lança `InvalidArgumentException` com `Demandas::MSG_PRAZO_DATA` quando `definido` não tem data. Para `sem_prazo` e `a_definir`, devolve `data => null` mesmo que uma data tenha sido enviada. Status fora dos três também lança `MSG_PRAZO_DATA`.

- [ ] **Step 1: Testes**

`tests/DemandaTest.php` ainda não existe. Crie com `declare(strict_types=1);` e estas funções. `tests/run.php` já carrega todo `*Test.php`.

```php
function test_us023_tres_estados(): void
{
    $definido = Services\Prazo::resolver('definido', '2026-12-11');
    igual('definido', $definido['status']);
    igual('2026-12-11', $definido['data']);
    $sem = Services\Prazo::resolver('sem_prazo', '2026-12-11');
    igual('sem_prazo', $sem['status']);
    igual(null, $sem['data']);
    $definir = Services\Prazo::resolver('a_definir', null);
    igual('a_definir', $definir['status']);
    igual(null, $definir['data']);
}

function test_us023_prazo_nunca_vazio(): void
{
    $erro = '';
    try {
        Services\Prazo::resolver('definido', '');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Informe a data do prazo.', $erro);
    $erro = '';
    try {
        Services\Prazo::resolver('', null);
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Informe a data do prazo.', $erro);
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php us023`
Expected: FAIL com `Class "Services\Prazo" not found`.

- [ ] **Step 3: Implementar**

```php
final class Prazo
{
    public static function resolver(string $status, ?string $data): array
    {
        if (!in_array($status, ['definido', 'sem_prazo', 'a_definir'], true)) {
            throw new \InvalidArgumentException(\Services\Demandas::MSG_PRAZO_DATA);
        }
        if ($status !== 'definido') {
            return ['status' => $status, 'data' => null];
        }
        $data = trim((string) $data);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
            throw new \InvalidArgumentException(\Services\Demandas::MSG_PRAZO_DATA);
        }
        return ['status' => 'definido', 'data' => $data];
    }
}
```

Crie `Demandas.php` neste passo só com `public const MSG_PRAZO_DATA = 'Informe a data do prazo.';`. O resto da classe entra na Task 3. Sem essa constante o teste não tem a mensagem estável.

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `58 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit**

```powershell
git add app/Services/Prazo.php app/Services/Demandas.php tests/DemandaTest.php
git commit -m "feat: prazo da demanda em tres estados"
```

---

### Task 2: Matriz de status

**Files:**
- Create: `app/config/status_demanda.php`, `app/Services/StatusDemanda.php`
- Modify: `tests/DemandaTest.php`

**Interfaces:**
- Produces: `StatusDemanda::destinos(string $status): array` lista de strings na ordem do arquivo
- Produces: `StatusDemanda::pode(string $de, string $para): bool` verdadeiro se `$para` está em `destinos($de)`. O mesmo status não é destino.

A matriz, e nenhuma outra, é esta:

```php
return [
    'entrada' => ['triagem', 'arquivada'],
    'triagem' => ['em_execucao', 'arquivada'],
    'em_execucao' => ['aguardando_terceiros', 'em_revisao', 'concluida'],
    'aguardando_terceiros' => ['em_execucao', 'arquivada'],
    'em_revisao' => ['em_execucao', 'concluida'],
    'concluida' => [],
    'arquivada' => [],
];
```

- [ ] **Step 1: Testes**

```php
function test_us016_entrada_destinos(): void
{
    igual(['triagem', 'arquivada'], Services\StatusDemanda::destinos('entrada'));
}

function test_us016_execucao_destinos(): void
{
    igual(
        ['aguardando_terceiros', 'em_revisao', 'concluida'],
        Services\StatusDemanda::destinos('em_execucao')
    );
}

function test_us016_transicao_invalida_rejeita(): void
{
    confere(!Services\StatusDemanda::pode('entrada', 'concluida'), 'entrada não conclui');
    confere(Services\StatusDemanda::pode('entrada', 'triagem'), 'entrada vai à triagem');
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php us016`
Expected: FAIL com classe ausente.

- [ ] **Step 3: Implementar**

`StatusDemanda::destinos` faz `require` do arquivo de config e devolve a lista, ou `[]` se a chave não existe. `pode` usa `in_array(..., true)`.

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `61 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit**

```powershell
git add app/config/status_demanda.php app/Services/StatusDemanda.php tests/DemandaTest.php
git commit -m "feat: matriz de transicao de status da demanda"
```

---

### Task 3: Criar demanda

**Files:**
- Modify: `app/Services/Demandas.php`, `tests/DemandaTest.php`

**Interfaces:**
- Consumes: `Prazo::resolver`, `Auditoria::registrar`, `criarUsuario`, `criarBloco`, `criarDemanda` já existentes
- Produces: `Demandas::criar(array $entrada, array $usuario, string $ip): array{id:?int, aviso:?string}`
- Produces: `Demandas::digitos(string $texto): string` só os dígitos
- Produces: `Demandas::origemValida(string $codigo): bool`

`$usuario` traz `id` e `papel`. `$entrada` aceita `titulo`, `canal_origem`, `referencia_origem`, `prazo_status`, `prazo_data`, `proxima_acao`, `proxima_acao_data`, `bloco_id`, `esforco_estimado_min`, `confirmar_duplicidade`.

Regras, nesta ordem:

1. Título vazio lança `InvalidArgumentException` com `Informe o título.`
2. Origem ausente ou fora das sete lança `MSG_ORIGEM`.
3. `Prazo::resolver`.
4. Bloco: diretor sem `bloco_id` usa o id de `A classificar`. Servidor com exatamente um bloco em `Acesso::blocosVisiveis` usa esse id quando `bloco_id` vier vazio. Servidor com outro número de blocos e sem `bloco_id` lança `MSG_BLOCO`. Se `bloco_id` vier preenchido, `Acesso::podeEditar` precisa ser verdadeiro; senão lança `Sem permissão.`
5. Esforço maior que 60 e `proxima_acao` vazia lança `MSG_ESFORCO`. Esforço nulo ou até 60 não exige a ação por esta regra.
6. Protocolo: `digitos($referencia)` com pelo menos um dígito e origem `1doc`. Se já existir demanda cujo protocolo, reduzido a dígitos, seja igual, e `confirmar_duplicidade` não for `1`, devolva `['id' => null, 'aviso' => MSG_DUPLICADO]` sem INSERT. Com `confirmar_duplicidade = 1`, grave e devolva o aviso junto do id.
7. INSERT em `demanda` com status `entrada`, `criado_por` = id do usuário, `prazo_status` e `prazo_data` resolvidos, `protocolo` = referência original (não só os dígitos). `ultima_movimentacao_em` fica no default do banco.
8. `Auditoria::registrar('demanda', $id, 'titulo', null, $titulo, $usuarioId, $ip)`. Se a referência não for vazia, segunda linha com campo `referencia_origem`.

- [ ] **Step 1: Testes**

```php
function test_us011_captura_cria_em_entrada(): void
{
    $diretor = ['id' => criarUsuario('dir@cap.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $r = Services\Demandas::criar([
        'titulo' => 'Fila de exames',
        'canal_origem' => 'interno',
        'prazo_status' => 'a_definir',
        'proxima_acao' => 'Pedir o relatório',
    ], $diretor, '127.0.0.1');
    $st = db()->prepare('SELECT status, prazo_status FROM demanda WHERE id = ?');
    $st->execute([$r['id']]);
    $linha = $st->fetch();
    igual('entrada', $linha['status']);
    igual('a_definir', $linha['prazo_status']);
}

function test_us011_sem_bloco_vai_para_a_classificar(): void
{
    $diretor = ['id' => criarUsuario('dir@class.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $idBloco = (int) db()->query("SELECT id FROM bloco WHERE nome = 'A classificar'")->fetchColumn();
    $r = Services\Demandas::criar([
        'titulo' => 'Sem bloco',
        'canal_origem' => 'outro',
        'prazo_status' => 'sem_prazo',
    ], $diretor, '127.0.0.1');
    $st = db()->prepare('SELECT bloco_id FROM demanda WHERE id = ?');
    $st->execute([$r['id']]);
    igual($idBloco, (int) $st->fetchColumn());
}

function test_us011_servidor_com_um_bloco_preenche(): void
{
    $bloco = criarBloco('Único do servidor');
    $uid = criarUsuario('srv@um.saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')
        ->execute([$uid, $bloco, 'edicao']);
    $r = Services\Demandas::criar([
        'titulo' => 'Do servidor',
        'canal_origem' => 'interno',
        'prazo_status' => 'sem_prazo',
    ], ['id' => $uid, 'papel' => 'servidor'], '127.0.0.1');
    $st = db()->prepare('SELECT bloco_id FROM demanda WHERE id = ?');
    $st->execute([$r['id']]);
    igual($bloco, (int) $st->fetchColumn());
}

function test_us012_sem_origem_rejeita(): void
{
    $diretor = ['id' => criarUsuario('dir@ori.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $erro = '';
    try {
        Services\Demandas::criar([
            'titulo' => 'Sem origem',
            'prazo_status' => 'sem_prazo',
        ], $diretor, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Informe a origem.', $erro);
}

function test_us012_sete_origens(): void
{
    igual(
        ['1doc', 'email', 'whatsapp', 'presencial', 'reuniao', 'interno', 'outro'],
        Services\Demandas::codigosOrigem()
    );
}

function test_us013_busca_protocolo_com_ou_sem_pontuacao(): void
{
    $diretor = ['id' => criarUsuario('dir@proto.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $r = Services\Demandas::criar([
        'titulo' => 'Com protocolo',
        'canal_origem' => '1doc',
        'referencia_origem' => '18.442/2026',
        'prazo_status' => 'sem_prazo',
    ], $diretor, '127.0.0.1');
    $achou = Services\Demandas::buscar('184422026', $diretor);
    $ids = array_map(static fn (array $linha): int => (int) $linha['id'], $achou);
    confere(in_array($r['id'], $ids, true), 'dígitos encontram o protocolo');
}

function test_us014_protocolo_repetido_avisa_e_permite(): void
{
    $bloco = criarBloco('Protocolo');
    criarDemanda($bloco);
    $id = (int) db()->query('SELECT id FROM demanda ORDER BY id DESC LIMIT 1')->fetchColumn();
    db()->prepare('UPDATE demanda SET protocolo = ? WHERE id = ?')->execute(['18.442/2026', $id]);
    $diretor = ['id' => criarUsuario('dir@dup.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $primeira = Services\Demandas::criar([
        'titulo' => 'Repetida',
        'canal_origem' => '1doc',
        'referencia_origem' => '18.442/2026',
        'prazo_status' => 'sem_prazo',
        'bloco_id' => $bloco,
    ], $diretor, '127.0.0.1');
    igual(null, $primeira['id']);
    contem('Já existe uma demanda com este protocolo.', (string) $primeira['aviso']);
    $segunda = Services\Demandas::criar([
        'titulo' => 'Repetida',
        'canal_origem' => '1doc',
        'referencia_origem' => '18.442/2026',
        'prazo_status' => 'sem_prazo',
        'bloco_id' => $bloco,
        'confirmar_duplicidade' => 1,
    ], $diretor, '127.0.0.1');
    confere($segunda['id'] !== null && $segunda['id'] !== $id, 'a segunda grava');
}

function test_us045_esforco_maior_60_exige_proxima_acao(): void
{
    $diretor = ['id' => criarUsuario('dir@esf.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $erro = '';
    try {
        Services\Demandas::criar([
            'titulo' => 'Longa',
            'canal_origem' => 'interno',
            'prazo_status' => 'sem_prazo',
            'esforco_estimado_min' => 90,
        ], $diretor, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Acima de 60 min, informe uma próxima ação de até 30 min.', $erro);
    $ok = Services\Demandas::criar([
        'titulo' => 'Curta',
        'canal_origem' => 'interno',
        'prazo_status' => 'sem_prazo',
        'esforco_estimado_min' => 30,
    ], $diretor, '127.0.0.1');
    confere($ok['id'] !== null, 'até 60 não exige a ação');
}
```

`Demandas::codigosOrigem(): array` devolve os sete códigos na ordem acima. `Demandas::buscar` devolve linhas com `id`. A comparação do protocolo é em PHP ou em SQL, mas só com `prepare`: reduza o valor buscado e o valor gravado a dígitos. Não concatene a busca no SQL.

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php us011`
Expected: FAIL com método ausente.

- [ ] **Step 3: Implementar `criar`, `digitos`, `codigosOrigem` e `buscar`**

`buscar` de um diretor inclui restritas. Servidor não recebe linha com `restrita_diretor = 1` nem bloco fora de `blocosVisiveis`. A Task 6 completa a lista; aqui `buscar` já precisa achar o protocolo do teste, que é de um diretor.

Grave `referencia_origem` e, quando a origem for `1doc`, copie o mesmo texto para `protocolo`. Nas outras origens, `protocolo` fica null e a referência fica em `referencia_origem`. A busca por dígitos olha as duas colunas.

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `69 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit**

```powershell
git add app/Services/Demandas.php tests/DemandaTest.php
git commit -m "feat: captura da demanda com protocolo e bloco"
```

---

### Task 4: Atualizar, restringir e concluir

**Files:**
- Modify: `app/Services/Demandas.php`, `tests/DemandaTest.php`

**Interfaces:**
- Consumes: `StatusDemanda::pode`, `Prazo::resolver`, `Auditoria::registrar`, `Acesso::registrarNegado`
- Produces: `Demandas::atualizar(int $id, array $entrada, array $usuario, string $ip): array{aviso:?string}`
- Produces: `Demandas::porId(int $id, array $usuario): ?array` devolve null se o bloco não for visível ou se for restrita e o papel não for diretor. No caso restrita para não-diretor, grava movimentação `entidade = acesso`, `campo = negado`, como `Acesso::registrarNegado`, e devolve null.

Campos comparados, um `Auditoria::registrar('demanda', ...)` por valor que mudou: `titulo`, `descricao`, `canal_origem`, `referencia_origem`, `protocolo`, `bloco_id`, `prazo_status`, `prazo_data`, `status`, `proxima_acao`, `proxima_acao_data`, `esforco_estimado_min`, `restrita_diretor`, `motivo_status`, `aguardando_pessoa_id`, `aguardando_cobrar_em`, `evidencia_texto`, `evidencia_protocolo_saida`, `evidencia_data_saida`. Se nenhum mudou, não há INSERT em `movimentacao` e `ultima_movimentacao_em` não muda. Se houve mudança, `UPDATE demanda SET ultima_movimentacao_em = NOW()` na mesma requisição, junto dos campos.

Status novo diferente do atual só grava se `StatusDemanda::pode` for verdadeiro. Senão, `MSG_TRANSICAO`, e o restante do UPDATE não acontece.

Ao entrar em `aguardando_terceiros`: motivo não vazio, `aguardando_pessoa_id` de uma pessoa existente e `aguardando_cobrar_em` em `Y-m-d`. Faltando qualquer um, `MSG_AGUARDANDO`.

Ao entrar em `arquivada`: motivo não vazio, senão `MSG_ARQUIVAR`. Grave `arquivada_em = NOW()`.

Ao entrar ou permanecer em `em_execucao`: `proxima_acao` e `proxima_acao_data` preenchidos, senão `MSG_EXECUCAO`.

Se a entrada trouxer `feito = 1` e o status resultante for `em_execucao`, a `proxima_acao` nova tem de ser diferente da atual e não vazia. Senão, `MSG_PROXIMO`. A ação antiga vai para a linha do tempo no campo `proxima_acao`.

Ao entrar em `concluida`: `evidencia_texto` não vazio, ou `evidencia_protocolo_saida` e `evidencia_data_saida` juntos. Senão, `MSG_EVIDENCIA`. Grave `concluida_em = NOW()`. Não exija anexo.

Esforço resultante acima de 60 sem `proxima_acao` lança `MSG_ESFORCO`.

`restrita_diretor` só pode ser gravado por diretor. Servidor enviando `1` é ignorado e o valor permanece.

- [ ] **Step 1: Testes**

```php
function test_us015_salvar_sem_mudanca_nao_gera_movimentacao(): void
{
    $bloco = criarBloco('Parada');
    $id = criarDemanda($bloco);
    $antes = (int) db()->query('SELECT COUNT(*) FROM movimentacao')->fetchColumn();
    $diretor = ['id' => criarUsuario('dir@parada.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $st = db()->prepare('SELECT titulo, canal_origem, prazo_status FROM demanda WHERE id = ?');
    $st->execute([$id]);
    $atual = $st->fetch();
    Services\Demandas::atualizar($id, [
        'titulo' => $atual['titulo'],
        'canal_origem' => $atual['canal_origem'],
        'prazo_status' => $atual['prazo_status'],
    ], $diretor, '127.0.0.1');
    $depois = (int) db()->query('SELECT COUNT(*) FROM movimentacao')->fetchColumn();
    igual($antes, $depois);
}

function test_us015_alteracao_gera_movimentacao_campo_antes_depois(): void
{
    $bloco = criarBloco('Muda');
    $id = criarDemanda($bloco);
    $diretor = ['id' => criarUsuario('dir@muda.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    Services\Demandas::atualizar($id, ['titulo' => 'Título novo'], $diretor, '127.0.0.1');
    $st = db()->prepare("SELECT valor_anterior, valor_novo FROM movimentacao WHERE entidade = 'demanda' AND entidade_id = ? AND campo = 'titulo'");
    $st->execute([$id]);
    $linha = $st->fetch();
    igual('Demanda teste', $linha['valor_anterior']);
    igual('Título novo', $linha['valor_novo']);
}

function test_us017_aguardando_exige_motivo_pessoa_data(): void
{
    $bloco = criarBloco('Aguarda');
    $id = criarDemanda($bloco);
    db()->prepare("UPDATE demanda SET status = 'em_execucao', proxima_acao = 'Agir', proxima_acao_data = CURDATE() WHERE id = ?")
        ->execute([$id]);
    $diretor = ['id' => criarUsuario('dir@agu.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $erro = '';
    try {
        Services\Demandas::atualizar($id, ['status' => 'aguardando_terceiros'], $diretor, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Aguardando terceiros exige motivo, pessoa e data de cobrança.', $erro);
}

function test_us017_arquivada_exige_motivo(): void
{
    $bloco = criarBloco('Arquivo');
    $id = criarDemanda($bloco);
    $diretor = ['id' => criarUsuario('dir@arq.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $erro = '';
    try {
        Services\Demandas::atualizar($id, ['status' => 'arquivada'], $diretor, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Arquivar exige um motivo.', $erro);
}

function test_us019_execucao_sem_proxima_acao_rejeita(): void
{
    $bloco = criarBloco('Exec');
    $id = criarDemanda($bloco);
    db()->prepare("UPDATE demanda SET status = 'triagem' WHERE id = ?")->execute([$id]);
    $diretor = ['id' => criarUsuario('dir@exe.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $erro = '';
    try {
        Services\Demandas::atualizar($id, ['status' => 'em_execucao'], $diretor, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Em execução exige a próxima ação e a data.', $erro);
}

function test_feito_definir_proximo_em_execucao(): void
{
    $bloco = criarBloco('Feito');
    $id = criarDemanda($bloco);
    db()->prepare("UPDATE demanda SET status = 'em_execucao', proxima_acao = 'Passo um', proxima_acao_data = CURDATE() WHERE id = ?")
        ->execute([$id]);
    $diretor = ['id' => criarUsuario('dir@feito.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $erro = '';
    try {
        Services\Demandas::atualizar($id, [
            'feito' => 1,
            'proxima_acao' => 'Passo um',
            'proxima_acao_data' => date('Y-m-d'),
        ], $diretor, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Defina o próximo passo, de até 30 min.', $erro);
}

function test_concluida_exige_evidencia_texto_ou_protocolo_saida(): void
{
    $bloco = criarBloco('Fim');
    $id = criarDemanda($bloco);
    db()->prepare("UPDATE demanda SET status = 'em_revisao' WHERE id = ?")->execute([$id]);
    $diretor = ['id' => criarUsuario('dir@fim.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $erro = '';
    try {
        Services\Demandas::atualizar($id, ['status' => 'concluida'], $diretor, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Concluir exige um texto de evidência ou o protocolo e a data de saída.', $erro);
    Services\Demandas::atualizar($id, [
        'status' => 'concluida',
        'evidencia_texto' => 'Resposta enviada.',
    ], $diretor, '127.0.0.1');
    $st = db()->prepare('SELECT status FROM demanda WHERE id = ?');
    $st->execute([$id]);
    igual('concluida', $st->fetchColumn());
}

function test_us022_restrita_some_para_servidor_lista_busca_url(): void
{
    $bloco = criarBloco('Restrita');
    $id = criarDemanda($bloco);
    db()->prepare('UPDATE demanda SET restrita_diretor = 1, protocolo = ? WHERE id = ?')
        ->execute(['99.1/2026', $id]);
    $uid = criarUsuario('srv@res.saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')
        ->execute([$uid, $bloco, 'edicao']);
    $servidor = ['id' => $uid, 'papel' => 'servidor'];
    $lista = Services\Demandas::listar($servidor, []);
    $ids = array_map(static fn (array $linha): int => (int) $linha['id'], $lista);
    confere(!in_array($id, $ids, true), 'lista');
    $busca = Services\Demandas::buscar('9912026', $servidor);
    $idsBusca = array_map(static fn (array $linha): int => (int) $linha['id'], $busca);
    confere(!in_array($id, $idsBusca, true), 'busca');
    igual(null, Services\Demandas::porId($id, $servidor));
}
```

`listar` nesta task devolve as demandas dos blocos visíveis, sem as restritas para não-diretor. A tela entra na Task 6. Diretor vê a restrita.

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php us015`
Expected: FAIL com método `atualizar` ausente.

- [ ] **Step 3: Implementar `atualizar`, `porId` e `listar`**

Não atualize `movimentacao` existente. Só INSERT. `porId` para restrita de não-diretor chama `Acesso::registrarNegado($usuarioId, '/demandas/' . $id, $ip)`. Acrescente `string $ip` como quarto argumento de `porId` para isso: `porId(int $id, array $usuario, string $ip): ?array`. O teste acima passa `'127.0.0.1'` — ajuste a chamada do teste para `porId($id, $servidor, '127.0.0.1')` antes de implementar, para a assinatura nascer certa.

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `77 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit**

```powershell
git add app/Services/Demandas.php tests/DemandaTest.php
git commit -m "feat: edicao da demanda com status, evidencia e restrita"
```

---

### Task 5: Subtarefas

**Files:**
- Create: `app/Services/Subtarefas.php`
- Modify: `app/Services/Demandas.php`, `tests/DemandaTest.php`

**Interfaces:**
- Produces: `Subtarefas::adicionar(int $demandaId, array $entrada, array $usuario, string $ip): int`
- Produces: `Subtarefas::concluir(int $id, array $usuario, string $ip): void`
- Consumes: `Demandas::porId` para autorizar. Consulta não adiciona nem conclui: `podeEditar` falso lança `Sem permissão.`

`adicionar` exige `descricao` não vazia. Grava `responsavel_id`, `prazo_data`, `esforco_min` e `ordem` = máximo atual + 1. `concluir` só age se o status atual não for `concluida`: põe `status = concluida` e `concluida_em = NOW()`. Uma linha em `movimentacao`, entidade `subtarefa`, campo `status`, antes `pendente`, depois `concluida`.

`Demandas::atualizar` ao entrar em `concluida`, se existir subtarefa com status `pendente` ou `em_andamento`, ainda conclui e devolve `aviso` = `AVISO_SUBTAREFAS`.

- [ ] **Step 1: Testes**

```php
function test_us018_subtarefa_concluida_grava_data(): void
{
    $bloco = criarBloco('Sub');
    $demanda = criarDemanda($bloco);
    $uid = criarUsuario('dir@sub.saudeamericana.com.br', 'diretor');
    $usuario = ['id' => $uid, 'papel' => 'diretor'];
    $sub = Services\Subtarefas::adicionar($demanda, [
        'descricao' => 'Montar a planilha',
        'esforco_min' => 30,
    ], $usuario, '127.0.0.1');
    Services\Subtarefas::concluir($sub, $usuario, '127.0.0.1');
    $st = db()->prepare('SELECT status, concluida_em FROM subtarefa WHERE id = ?');
    $st->execute([$sub]);
    $linha = $st->fetch();
    igual('concluida', $linha['status']);
    confere($linha['concluida_em'] !== null, 'data gravada');
}

function test_us018_concluir_com_pendentes_avisa(): void
{
    $bloco = criarBloco('Pend');
    $demanda = criarDemanda($bloco);
    db()->prepare("UPDATE demanda SET status = 'em_revisao' WHERE id = ?")->execute([$demanda]);
    $usuario = ['id' => criarUsuario('dir@pend.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    Services\Subtarefas::adicionar($demanda, ['descricao' => 'Ainda falta'], $usuario, '127.0.0.1');
    $r = Services\Demandas::atualizar($demanda, [
        'status' => 'concluida',
        'evidencia_texto' => 'Enviado.',
    ], $usuario, '127.0.0.1');
    contem('Há subtarefas pendentes.', (string) $r['aviso']);
    $st = db()->prepare('SELECT status FROM demanda WHERE id = ?');
    $st->execute([$demanda]);
    igual('concluida', $st->fetchColumn());
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php us018`
Expected: FAIL com classe ausente.

- [ ] **Step 3: Implementar**

```php
public static function adicionar(int $demandaId, array $entrada, array $usuario, string $ip): int
{
    $demanda = Demandas::porId($demandaId, $usuario, $ip);
    if ($demanda === null || !Acesso::podeEditar($usuario, (int) $demanda['bloco_id'])) {
        throw new \InvalidArgumentException('Sem permissão.');
    }
    $descricao = trim((string) ($entrada['descricao'] ?? ''));
    if ($descricao === '') {
        throw new \InvalidArgumentException('Informe a descrição da subtarefa.');
    }
    $ordem = db()->prepare('SELECT COALESCE(MAX(ordem), 0) + 1 FROM subtarefa WHERE demanda_id = ?');
    $ordem->execute([$demandaId]);
    db()->prepare('INSERT INTO subtarefa (demanda_id, descricao, responsavel_id, prazo_data, esforco_min, ordem) VALUES (?,?,?,?,?,?)')
        ->execute([
            $demandaId,
            $descricao,
            $entrada['responsavel_id'] ?? null,
            $entrada['prazo_data'] ?? null,
            $entrada['esforco_min'] ?? null,
            (int) $ordem->fetchColumn(),
        ]);
    return (int) db()->lastInsertId();
}
```

`concluir` carrega a subtarefa, autoriza pela demanda, recusa se o status já for `concluida`, grava `status = concluida` e `concluida_em = NOW()`, e chama `Auditoria::registrar('subtarefa', $id, 'status', 'pendente', 'concluida', $usuarioId, $ip)`.

Em `Demandas::atualizar`, depois de aceitar a evidência de `concluida`, conte subtarefas `pendente` ou `em_andamento`. Se a contagem for maior que zero, o retorno inclui `aviso` = `self::AVISO_SUBTAREFAS`. O status `concluida` permanece gravado.

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `79 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit**

```powershell
git add app/Services/Subtarefas.php app/Services/Demandas.php tests/DemandaTest.php
git commit -m "feat: subtarefas da demanda e aviso ao concluir"
```

---

### Task 6: Lista e busca na rota

**Files:**
- Create: `app/Controllers/Demandas.php`, `app/views/demandas_lista.php`
- Modify: `app/rotas.php`, `tests/DemandaTest.php`

**Interfaces:**
- Consumes: `Demandas::listar`, `Demandas::buscar`, `Csrf::emitir`, `Auth::usuarioAtual`
- A lista do controller passa `usuario` e `sessao` para `View::pagina`, como os cadastros da Sprint 1.

Rotas:

```php
'GET /demandas' => [Controllers\Demandas::class, 'lista', ['papel' => ['diretor', 'servidor', 'consulta']]],
'GET /demandas/buscar' => [Controllers\Demandas::class, 'buscar', ['papel' => ['diretor', 'servidor', 'consulta']]],
```

`GET /demandas/buscar` fica antes de `GET /demandas/{id}` quando essa rota nascer na Task 7.

`lista` lê `origem` só se o valor estiver em `codigosOrigem()`. Outro valor não filtra e não entra no SQL. `q` com dígitos chama `buscar` e mostra só esses resultados. Sem `q`, chama `listar`.

Cada item mostra título, sigla do bloco dentro de `<span class="chip-bloco bloco-N">` (N = paleta, ou `bloco-0` se a paleta for null), o status em português (Entrada, Triagem, Em execução, Aguardando terceiros, Em revisão, Concluída, Arquivada) e o prazo (`Data definida` com a data em dd/mm/aaaa, `Sem prazo` ou `A definir`). Se `proxima_acao_data` for anterior a hoje, o item ganha a classe `acao-vencida` no elemento do próximo passo. Diretor vê o texto `Restrita` quando `restrita_diretor = 1`. Não há abas, CSV nem visão salva.

- [ ] **Step 1: Teste**

```php
function test_us012_lista_filtra_origem(): void
{
    $bloco = criarBloco('Filtro');
    $email = criarDemanda($bloco);
    db()->prepare("UPDATE demanda SET canal_origem = 'email' WHERE id = ?")->execute([$email]);
    $interno = criarDemanda($bloco);
    $uid = criarUsuario('srv@filtro.saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')
        ->execute([$uid, $bloco, 'leitura']);
    $linhas = Services\Demandas::listar(
        ['id' => $uid, 'papel' => 'servidor'],
        ['canal_origem' => 'email']
    );
    $ids = array_map(static fn (array $linha): int => (int) $linha['id'], $linhas);
    confere(in_array($email, $ids, true), 'e-mail entra');
    confere(!in_array($interno, $ids, true), 'interno fica de fora');
}
```

O `listar` da Task 4 passa a aceitar `canal_origem` no filtro. Sem a chave, não filtra.

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php us012_lista`
Expected: FAIL porque o filtro ainda não existe, ou a rota será coberta no passo 3 sem um teste HTTP separado.

- [ ] **Step 3: Implementar filtro, controller e view**

A view não tem `style=`. O campo de busca usa `method="get"` e `name="q"`. O filtro de origem é um `<select name="origem">` com uma opção vazia e as sete.

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `80 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit**

```powershell
git add app/Services/Demandas.php app/Controllers/Demandas.php app/views/demandas_lista.php app/rotas.php tests/DemandaTest.php
git commit -m "feat: lista simples de demandas com busca de protocolo"
```

---

### Task 7: Captura, detalhe, rascunho e solicitante

**Files:**
- Create: `app/views/demandas_form.php`, `app/views/demandas_detalhe.php`, `public/assets/js/captura.js`, `public/assets/js/detalhe.js`
- Modify: `app/Controllers/Demandas.php`, `app/Controllers/Pessoas.php`, `app/rotas.php`, `tests/DemandaTest.php`, `public/assets/css/app.css`

**Interfaces:**
- Consumes: `Demandas::criar`, `Demandas::atualizar`, `Demandas::porId`, `Subtarefas::adicionar`, `Subtarefas::concluir`, `Pessoas::criar`
- Produces: `Pessoas::sugerir(string $termo): array` no máximo 8 linhas `{id, nome}` de `pessoa_orgao` ativas cujo nome contém o termo. Termo com menos de 3 caracteres devolve `[]`. O termo vai em `prepare`, com `LIKE` e os curingas escapados.

Rotas, todas com papel. Nenhuma usa `bloco => true`.

```php
'GET /demandas/nova' => [Controllers\Demandas::class, 'nova', ['papel' => ['diretor', 'servidor']]],
'POST /demandas' => [Controllers\Demandas::class, 'criar', ['papel' => ['diretor', 'servidor']]],
'GET /demandas/buscar' => [Controllers\Demandas::class, 'buscar', ['papel' => ['diretor', 'servidor', 'consulta']]],
'GET /pessoas/sugerir' => [Controllers\Pessoas::class, 'sugerir', ['papel' => ['diretor', 'servidor', 'consulta']]],
'GET /demandas/{id}' => [Controllers\Demandas::class, 'ver', ['papel' => ['diretor', 'servidor', 'consulta']]],
'POST /demandas/{id}' => [Controllers\Demandas::class, 'salvar', ['papel' => ['diretor', 'servidor']]],
'POST /demandas/{id}/subtarefas' => [Controllers\Demandas::class, 'novaSubtarefa', ['papel' => ['diretor', 'servidor']]],
'POST /demandas/{id}/subtarefas/{sub}/concluir' => [Controllers\Demandas::class, 'concluirSubtarefa', ['papel' => ['diretor', 'servidor']]],
'POST /demandas/solicitante' => [Controllers\Demandas::class, 'novoSolicitante', ['papel' => ['diretor', 'servidor']]],
```

`POST /demandas/solicitante` e `GET /demandas/buscar` ficam registrados antes de `{id}`.

`ver` carrega `porId`. Null vira 404 se o id não existe, e 403 com corpo contendo `Sem permissão` se a demanda existe e `porId` devolveu null por bloco ou por restrita. Não deixe o 403 revelar o título.

Captura, rótulos visíveis, nesta ordem, sem `style=`:

1. Título (`name="titulo"`).
2. Origem: sete botões ou um `<select name="canal_origem">` com os rótulos da tabela do mapa. O valor enviado é o código.
3. Referência (`name="referencia_origem"`). O `<label id="rotulo-referencia">` começa com `Nº do protocolo 1DOC`. O JS troca o texto conforme a origem.
4. Prazo: três opções `name="prazo_status"` com valores `definido`, `sem_prazo`, `a_definir` e rótulos `Data definida`, `Sem prazo`, `A definir`. Se `definido`, o input `name="prazo_data"` `type="date"`. Atalhos são botões `type="button"` com texto `Hoje`, `+7d` e `+15d`. Eles preenchem a data no fuso de São Paulo e marcam `definido`. Não são submit.
5. Próxima ação (`name="proxima_acao"`) com o rótulo `Próxima ação (até 30 min)` e placeholder `Qual o primeiro passo concreto?`. Data `name="proxima_acao_data"`.
6. Botão `type="button"` `Mais campos`. O texto auxiliar é `bloco, responsável, anexo`. O bloco extra começa oculto com o atributo `hidden`, não com `style`.
7. Dentro de Mais campos: select de bloco (`name="bloco_id"`, opção vazia com rótulo `Na triagem` só para diretor; servidor não tem essa opção), responsável, tipo, solicitante (`name="solicitante_nome"`), esforço (`name="esforco_estimado_min"` com opções 15, 30, 60 e 90 rotuladas `15 min`, `30 min`, `60 min`, `Mais`), descrição, botão `Anexar arquivo` `disabled` com o texto `pdf, docx, xlsx, odt, jpg, png · 10 MB`, checkbox `Restrita ao Diretor` (`name="restrita_diretor"`) só renderizado para diretor, e a frase `Não registre dados de pacientes nem de ouvidoria.`
8. Se o esforço escolhido for 90, um parágrafo: `Acima de 60 min, a demanda só é salva com uma próxima ação de até 30 min.` Não há select de roteiro.
9. Um parágrafo: `Pode ficar para a triagem. A demanda entra no status Entrada.`
10. Submit `Registrar demanda`, classe `botao`. Campo oculto `_csrf`.

O botão fica `disabled` no JS enquanto faltarem título, origem, data (só se o prazo for definido) ou próxima ação. O servidor continua sendo quem rejeita. O aviso de protocolo repetido reexibe o formulário com `MSG_DUPLICADO` e um segundo submit `Confirmar e registrar` que envia `confirmar_duplicidade=1`.

`captura.js` grava o formulário em `localStorage` na chave `scda.captura.rascunho` a cada `input`. Ao abrir `/demandas/nova`, se a chave existir, preenche os campos. `detalhe.js`, carregado só no detalhe, remove essa chave.

`GET /pessoas/sugerir?q=` responde JSON. O JS, a partir de 3 caracteres no solicitante, preenche um `<ul>` de sugestões. `POST /demandas/solicitante` com `nome` e `tipo` (`interno` ou `externo`) chama `Pessoas::criar` e responde JSON `{id, nome}`. Tipo inválido volta 422 com `Tipo inválido.`

Detalhe, sem `style=`:

- Trilha com os seis rótulos Entrada, Triagem, Em execução, Aguardando terceiros, Em revisão, Concluída. O status atual tem `aria-current="step"`. Arquivada não entra na trilha; se for o status, um parágrafo `Arquivada` mostra o motivo.
- Formulário de status com os destinos de `StatusDemanda::destinos` e os campos de motivo, pessoa e data quando o destino escolhido no select for aguardando. Evidência (texto, ou protocolo e data de saída) quando o destino for concluída.
- Seção `Próximo passo`. Se houver ação, botão `Feito, definir o próximo`. O POST envia `feito=1` e os campos da ação nova.
- Seção `Subtarefas` com a contagem `feitas de total · faltam N min`, somando `esforco_min` das que não estão concluídas nem canceladas. Cada uma tem botão para concluir. Formulário para adicionar descrição, responsável, prazo e esforço.
- Seção `Linha do tempo`: `movimentacao` da entidade `demanda` e das subtarefas dessa demanda, ordem `criado_em DESC`. Cada linha mostra data em dd/mm/aaaa hh:mm, nome do usuário, campo, valor anterior e valor novo. Não há botão de editar ou apagar linha.
- Consulta vê o detalhe sem formulários de POST.

- [ ] **Step 1: Testes**

```php
function test_us011_formulario_mostra_quatro_campos(): void
{
    $id = criarUsuario('dir@form.saudeamericana.com.br', 'diretor');
    $html = (new Http\Roteador(require RAIZ . '/app/rotas.php'))->despachar(
        new Http\Requisicao('GET', '/demandas/nova', [], [], [], sessaoDe($id))
    )->corpo;
    contem('>Título', $html);
    contem('>Origem', $html);
    contem('Próxima ação (até 30 min)', $html);
    contem('Registrar demanda', $html);
    contem('Mais campos', $html);
    confere(!str_contains($html, 'style="'), 'sem style inline');
    contem('/assets/js/captura.js', $html);
}

function test_us021_tres_caracteres_sugerem_pessoa(): void
{
    $diretor = criarUsuario('dir@sug.saudeamericana.com.br', 'diretor');
    Services\Pessoas::criar(['nome' => 'Hospital Municipal', 'tipo' => 'externo'], $diretor, '127.0.0.1');
    igual([], Services\Pessoas::sugerir('Ho'));
    $sugestoes = Services\Pessoas::sugerir('Hos');
    contem('Hospital Municipal', $sugestoes[0]['nome'] ?? '');
}
```

O formulário usa `<label for="titulo">Título</label>`, então `>Título` aparece. O mesmo para Origem.

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php us011_formulario`
Expected: FAIL com rota ausente.

- [ ] **Step 3: Implementar rotas, views, JS e sugestão**

`.acao-vencida` em `app.css` usa cor do token `--atrasado-texto` e não depende de inline. O select de destino no detalhe não precisa colorir semáforo.

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `82 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit**

```powershell
git add app/Controllers/Demandas.php app/Controllers/Pessoas.php app/Services/Pessoas.php app/views/demandas_form.php app/views/demandas_detalhe.php app/rotas.php public/assets/js/captura.js public/assets/js/detalhe.js public/assets/css/app.css tests/DemandaTest.php
git commit -m "feat: telas de captura e detalhe com rascunho local"
```

---

### Task 8: Verificação visual e fechamento

**Files:**
- Create: `docs/testes/sprint-2.md`
- Modify: `CLAUDE.md`, `docs/superpowers/plans/2026-11-28-roadmap-fase1.md`, `.claude/skills/scda-dev/SKILL.md`

- [ ] **Step 1: Suíte**

Run: `docker exec scda-web php tests/run.php`
Expected: `82 teste(s), 0 falha(s)`.

- [ ] **Step 2: Log**

Run: `docker exec scda-web sh -c "tail -n 30 storage/logs/php.log || echo sem-log"`
Expected: nenhum `PHP Fatal` ou `PHP Warning` novo destas telas.

- [ ] **Step 3: Browser**

Em `http://localhost:8083/demandas/nova`, com um diretor do banco de desenvolvimento, a 360×800, claro e escuro: `scrollWidth` 360, os quatro campos visíveis sem abrir Mais campos, botão `Registrar demanda` visível. Repita a 1440. Abra Mais campos e confira bloco, esforço e a frase de paciente. Recarregue a captura com texto digitado e confira que o rascunho voltou. Salve uma demanda e confira que um segundo acesso à captura não restaura esse texto.

Cronometre três registros completos a 360 px, só com os quatro campos. Os três tempos entram no registro. Não invente o número.

No detalhe, confira a trilha, `Feito, definir o próximo`, uma subtarefa e a linha do tempo. Na lista, confira que uma restrita não aparece para um servidor do mesmo bloco.

Tab injetado que não mover o foco fica registrado como teclado não exercido, não como aprovação.

Apague o usuário temporário ao terminar.

- [ ] **Step 4: Registro e ponteiros**

`docs/testes/sprint-2.md` segue o formato de `docs/testes/sprint-1.md`, uma linha por história US-011..023, US-045 e US-059, mais as três cronometragens. No `CLAUDE.md` e no roadmap, a Sprint 2 fica concluída só depois deste registro, e o próximo passo passa a ser o plano da Sprint 3, que ainda não existe. Até lá, não marque a sprint como concluída.

- [ ] **Step 5: Commit**

```powershell
git add docs/testes/sprint-2.md CLAUDE.md docs/superpowers/plans/2026-11-28-roadmap-fase1.md .claude/skills/scda-dev/SKILL.md
git commit -m "docs: registro da Sprint 2 e ponteiro para a Sprint 3"
```

- [ ] **Step 6: Integrar**

Use `superpowers:finishing-a-development-branch` só depois da revisão final. Merge e push apenas com a confirmação do PO.

---

## Cobertura

| História | Task |
|---|---|
| US-011 quatro campos, Entrada, um bloco, sem bloco | 3 e 7; 60 segundos na Task 8 |
| US-012 origem obrigatória, sete canais, filtro | 3 e 6 |
| US-013 protocolo com e sem pontuação; referência na linha do tempo | 3 e 7 |
| US-014 aviso e confirmação | 3 e 7 |
| US-015 edição, antes/depois, salvar sem mudança | 4 e 7 |
| US-016 destinos e transição inválida | 2 e 4 |
| US-017 motivo, pessoa, data; arquivar | 4 |
| US-018 subtarefa e aviso ao concluir | 5 e 7 |
| US-019 execução exige ação e data; vencida na lista | 4 e 6 |
| US-020 rascunho | 7 e 8 |
| US-021 sugestão a partir de 3 caracteres e cadastro sem sair | 7 |
| US-022 restrita fora da lista, da busca e da URL | 4 e 7 |
| US-023 três estados, nunca vazio | 1 |
| US-045 esforço acima de 60 | 3 |
| US-059 linha do tempo decrescente e sem edição | 4 e 7 |

Fora, de propósito: semáforo, Painel do Dia, delegação, upload, abas da lista, CSV, roteiro de quebra.
