# Sprint 3 — Prazo e leitura diária: plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. Leia antes a skill `scda-dev`.

**Goal:** Entregar o Painel do Dia (tela Hoje) e o semáforo de prazo nas listas e no detalhe. Semáforo, dias sem movimentação, "travada" e ordem de urgência são calculados na consulta, sem cron.

**Architecture:** Toda a regra fica em dois Services novos. `Services\Semaforo` tem funções puras (nível do prazo, dias corridos, texto de parada, travada), lê os limiares de `configuracao` e guarda a ordem de urgência em SQL (`CASE`). `Services\Painel::montar(usuario, hoje)` faz uma consulta só nas demandas abertas e visíveis e separa em memória os contadores e as quatro seções. A visibilidade por bloco e por `restrita_diretor` passa para `Demandas::filtroVisivel()`, usado pela lista e pelo Painel. O controller e a View só recebem textos e classes prontos. `Prazo::classe()`, provisório na Sprint 2.5, sai.

**Tech Stack:** PHP 8.3 no container `scda-web`, MariaDB 11.8 (produção MySQL 8), CSS puro em `public/assets/css/app.css`. Sem Composer. **Sem migração nova:** `configuracao` já tem `dias_prazo_atencao` = 7 (011), `dias_prazo_critico` = 3 e `dias_estagnacao` = 3 (010).

**Histórias:** US-024, US-025, US-026, US-027 (só a parte "Aguardando terceiros"), US-035, US-036, US-040, US-047. Spec: seção Sprint 3 de `docs/superpowers/plans/2026-11-28-roadmap-fase1.md`. Telas: `docs/analise_telas.md` item 14 e a tela "Hoje · Painel do Dia" dos mockups em `tela/` (celular e desktop).

**Fora deste plano (não fazer):** cartão "Reunião de hoje" (Sprint 6), delegações na fila de cobrança e tabela `cobranca` (Sprint 4), cache do Painel no PWA (Sprint 8), abas e visões salvas da lista (Sprint 5), tela de Parâmetros (Sprint 7), digest (Sprint 7), trilha informativa 30/15/7/3/1 do detalhe, avatar com iniciais, caixa de seleção nos cartões de prioridade.

## Critérios de aceite (backlog v1.0, com as decisões do PO por cima)

| História | Dado / Quando / Então (backlog) | Como fica aqui |
|---|---|---|
| US-024 | Prazo a 30 dias ou mais → cor neutra. Entre 15 e 7 dias → atenção. Entre 3 e 1 dia → crítico. Vencido → atraso com indicação de dias. Cálculo na consulta, sem cron nem campo persistido. | Decisão do PO: 4 níveis. Neutro > D-7; atenção D-7..D-4; crítico D-3..hoje; atrasado mostra os dias. Sem prazo e A definir = neutro tracejado. Limiares de `configuracao`. Sempre texto junto da cor. |
| US-025 | Sem alteração há sete dias → a listagem mostra o contador. Movimentação registrada → contador reinicia. Contador acima do limite configurado → destacado. | Contador em toda linha da lista, no detalhe e no Painel. Subtarefa nova ou concluída também conta como movimentação. Destaque quando a demanda está travada. |
| US-026 | Demanda que cruza D-7 → no topo, com marca própria, em qualquer visão. Prazo no dia → marca de vencimento no dia. Vencido → acima de todas. Ordenação calculada. | `Semaforo::ORDEM_SQL` na lista e no Painel: atrasadas, hoje, D-3, D-7, resto. Marcas "Atrasada N dias", "Hoje", "D-N · dd/mm". |
| US-027 | Delegações com cobrança vencida → na fila com responsável e dias de atraso. Aguardando terceiros com cobrança vencida → na fila. Cobrança registrada → sai da fila até a nova data. | Só o segundo e o terceiro critérios. Delegação entra na Sprint 4. Registrar cobrança = informar a próxima data no detalhe; a movimentação guarda o registro. |
| US-035 | Após o login, a tela inicial mostra os cinco blocos previstos numa página. A 360 px, sem rolagem horizontal e em até duas telas verticais. Botão de captura visível sem rolar. | Resumo (4 contadores), Prioridades, Próximos 7 dias, Cobranças, Travadas. Reunião de hoje só na Sprint 6. |
| US-036 | Mais de cinco elegíveis → exatamente cinco, por criticidade de prazo. Um item concluído → o sexto assume a vaga ao recarregar. Nenhum elegível → mensagem que orienta a triagem. | Seleção automática (premissa da `analise_telas.md`, regra 10). Elegível = Em execução (ver Perguntas ao PO, item 1). |
| US-040 | Limite configurado em dias → lista o que está sem movimentação acima dele. Parâmetro alterado → lista recalculada. Clique no item → abre a demanda com a próxima ação em destaque. | A visão Travadas desta sprint é a seção do Painel. O parâmetro muda no banco; a tela de Parâmetros é da Sprint 7. Link `?foco=proxima#proximo-passo`. |
| US-047 | Três dias sem movimentação e sem primeiro passo → travada. Qualquer movimentação → marca removida. Parâmetro alterado → novo limite. | Travada = status que pode travar e mais de `dias_estagnacao` dias sem movimentação. O motivo diz "Sem primeiro passo" quando não há próxima ação. Ver Perguntas ao PO, itens 3 a 5. |

## Global Constraints

- PHP só no container: `docker exec scda-web php …`. O PHP do Windows (8.2) não serve.
- PDO: `query()` só sem valor externo; `prepare()`/`execute()` quando o valor vem de fora. Sem `PDO::exec`.
- Regra de prazo, semáforo, parada e travada só em `Services\Semaforo` e `Services\Painel`. A View recebe `prazo_rotulo`, `prazo_classe`, `parada`, `motivo` prontos e não calcula data.
- Dias corridos, sem feriados. "Hoje" é `Semaforo::hoje()` (o `bootstrap.php` já fixa `America/Sao_Paulo`; a conexão usa `-03:00`).
- Permissão por bloco e `restrita_diretor` em toda consulta do Painel, inclusive nos contadores. Servidor e Consulta nunca veem "A classificar".
- CSP: sem `style=`, sem `<script>` inline. Cor só por classe (`.sem-*`, `.bloco-N`).
- Texto em pt-BR, datas dd/mm/aaaa (dd/mm onde o mockup encurta). Semáforo sempre com texto.
- Reusar o que a Sprint 2.5 deixou: `.tabela-cartoes`, `.vazio`, `.botao-sec`, `.chip-bloco`, `.titulo-demanda`, `.secao-detalhe`, `.painel-acao`, `Blocos::classePaleta()`, `Prazo::rotulo()`, `Demandas::cabecalho()`. Não criar componente parecido.
- Não editar migrações 001–011. Esta sprint não cria migração.
- Os testes existentes continuam verdes. Dois testes da 2.5 mudam de propósito (Tasks 6 e 7), com o motivo escrito no passo.
- Commit pequeno por tarefa, em pt-BR, no imperativo. Não commitar `.env`, `.cursor/`, `.superpowers/`, `.impeccable/`, `storage/`, `nul`.

Comandos:

```powershell
docker exec scda-web php tests/run.php us036       # só os testes cujo nome contém o filtro
docker exec scda-web php tests/run.php             # todos (esperado ao fim: 0 falha(s))
```

---

## Mapa de arquivos

| Arquivo | Mudança |
|---|---|
| `app/Services/Semaforo.php` | novo: `hoje`, `limites`, `diasEntre`, `emDias`, `nivel`, `parada`, `travada`, `ORDEM_SQL`, `TRAVAVEIS` |
| `app/Services/Painel.php` | novo: `montar(usuario, hoje)` → contadores + prioridades, próximos, cobranças, travadas |
| `app/Services/Demandas.php` | + `filtroVisivel()`, `MSG_COBRANCA`; `listar()` usa o filtro e a ordem de urgência; `cabecalho()` usa o Semáforo e traz `parada`; validação da nova data de cobrança |
| `app/Services/Subtarefas.php` | subtarefa nova ou concluída grava movimentação e atualiza `demanda.ultima_movimentacao_em` |
| `app/Services/Prazo.php` | − `classe()` (substituído pelo Semáforo) |
| `app/Controllers/Inicio.php` | `index` monta o Painel |
| `app/Controllers/Demandas.php` | lista com semáforo e contador; detalhe recebe `foco` |
| `app/views/painel.php` | novo: tela Hoje |
| `app/views/inicio.php` | apagado (página de amostra da Sprint 0) |
| `app/views/demandas_lista.php` | coluna Movimentação e nota da ordem |
| `app/views/demandas_detalhe.php` | contador de parada, foco na próxima ação, definir a primeira ação, registrar cobrança |
| `public/assets/css/app.css` | Painel, `.parada-travada`, `.em-foco` |
| `tests/PainelTest.php` | novo: testes desta sprint |
| `tests/LayoutTest.php` | dois ajustes (Tasks 6 e 7) |
| `tests/carga.php` | novo: 500 demandas de carga no banco de desenvolvimento e medição |
| `docs/testes/sprint-3.md` | novo: registro manual |

Textos estáveis, copiados nos testes:

| Constante / função | Texto |
|---|---|
| `Painel::MSG_VAZIO` | `Nenhuma demanda em execução.` |
| link da mensagem vazia | `<a href="/demandas">Faça a triagem</a>` |
| `Demandas::MSG_COBRANCA` | `Informe a data da próxima cobrança.` |
| `Semaforo::parada(0)` | `movimentada hoje` |
| `Semaforo::parada(7)` | `7 dias sem movimentação` |
| motivo da travada | `Sem primeiro passo há N dias` / `Sem movimentação há N dias` |
| cobrança | `Cobrar hoje` / `Vencida N dia(s)` |

---

### Task 0: Branch de trabalho

- [ ] **Step 1: Confirmar que a Sprint 2.5 terminou**

Run: `git -C E:\xampp\htdocs\demanda log --oneline -15`
Expected: aparece `docs: registro da Sprint 2.5 de layout`. Se não aparecer, pare: este plano depende do código da 2.5.

- [ ] **Step 2: Criar a branch**

Se a 2.5 já está em `main`:

```powershell
git -C E:\xampp\htdocs\demanda switch main
git -C E:\xampp\htdocs\demanda switch -c sprint-3
```

Se a 2.5 ainda não foi integrada, crie a partir de `sprint-2-5` (`git switch sprint-2-5` e depois `git switch -c sprint-3`). O Docker monta esta pasta; não criar worktree.

- [ ] **Step 3: Anotar a contagem de partida**

Run: `docker exec scda-web php tests/run.php`
Expected: `N teste(s), 0 falha(s)`. Anote N. Os "Expected" abaixo dizem N+k.

---

### Task 1: Semáforo de prazo (US-024)

**Files:**
- Create: `app/Services/Semaforo.php`, `tests/PainelTest.php`

**Interfaces:**
- Produces: `Semaforo::hoje(): string` (Y-m-d)
- Produces: `Semaforo::limites(): array{atencao:int,critico:int,travada:int}`, lido de `configuracao` (`dias_prazo_atencao`, `dias_prazo_critico`, `dias_estagnacao`), com `PADRAO` quando falta a chave
- Produces: `Semaforo::diasEntre(string $de, string $ate): int`, dias corridos de `$de` até `$ate` (negativo se `$ate` é antes). Aceita `Y-m-d` ou `Y-m-d H:i:s`; usa só a data
- Produces: `Semaforo::emDias(int $n): string`, `1 dia` / `N dias`
- Produces: `Semaforo::nivel(string $prazoStatus, ?string $prazoData, string $hoje, array $limites = Semaforo::PADRAO): array{nivel:string,dias:?int,marca:string,rotulo:string,classe:string}`. `nivel` ∈ `neutro|atencao|critico|atrasado`; `dias` = prazo − hoje (null sem data); `marca` = texto curto do nível (vazio no neutro); `rotulo` = texto do selo na lista e no Painel; `classe` = `sem-<nivel>`, ou `sem-sem-prazo` sem data

- [ ] **Step 1: Escrever os testes que falham**

Crie `tests/PainelTest.php`:

```php
<?php
declare(strict_types=1);

/** Data Y-m-d a $dias de hoje (negativo = passado). */
function hojeMais(int $dias): string
{
    return (new DateTimeImmutable(Services\Semaforo::hoje()))->modify(sprintf('%+d days', $dias))->format('Y-m-d');
}

function test_us024_niveis(): void
{
    $hoje = '2026-12-10';
    $casos = [
        ['2026-12-18', 'neutro', 'sem-neutro', '18/12/2026'],
        ['2026-12-17', 'atencao', 'sem-atencao', 'D-7 · 17/12'],
        ['2026-12-14', 'atencao', 'sem-atencao', 'D-4 · 14/12'],
        ['2026-12-13', 'critico', 'sem-critico', 'D-3 · 13/12'],
        ['2026-12-10', 'critico', 'sem-critico', 'Hoje'],
        ['2026-12-09', 'atrasado', 'sem-atrasado', 'Atrasada 1 dia'],
        ['2026-12-07', 'atrasado', 'sem-atrasado', 'Atrasada 3 dias'],
    ];
    foreach ($casos as [$data, $nivel, $classe, $rotulo]) {
        $s = Services\Semaforo::nivel('definido', $data, $hoje);
        igual([$nivel, $classe, $rotulo], [$s['nivel'], $s['classe'], $s['rotulo']], $data);
    }
    igual(-1, Services\Semaforo::nivel('definido', '2026-12-09', $hoje)['dias']);
    igual('D-3', Services\Semaforo::nivel('definido', '2026-12-13', $hoje)['marca']);
    igual('', Services\Semaforo::nivel('definido', '2026-12-18', $hoje)['marca']);
    $sem = Services\Semaforo::nivel('sem_prazo', null, $hoje);
    igual(['neutro', 'sem-sem-prazo', 'Sem prazo', null], [$sem['nivel'], $sem['classe'], $sem['rotulo'], $sem['dias']]);
    igual('A definir', Services\Semaforo::nivel('a_definir', null, $hoje)['rotulo']);
    igual(-3, Services\Semaforo::diasEntre('2026-12-10 23:59:00', '2026-12-07'));
    igual('1 dia', Services\Semaforo::emDias(1));
}

function test_us024_limite_vem_da_configuracao(): void
{
    igual(['atencao' => 7, 'critico' => 3, 'travada' => 3], Services\Semaforo::limites());
    db()->prepare('UPDATE configuracao SET valor = ? WHERE chave = ?')->execute(['10', 'dias_prazo_atencao']);
    $limites = Services\Semaforo::limites();
    igual(10, $limites['atencao']);
    igual('atencao', Services\Semaforo::nivel('definido', '2026-12-19', '2026-12-10', $limites)['nivel']);
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php us024`
Expected: FALHA nos dois com `Class "Services\Semaforo" not found`.

- [ ] **Step 3: Implementar**

Crie `app/Services/Semaforo.php`:

```php
<?php
declare(strict_types=1);

namespace Services;

/**
 * Urgência calculada na hora da consulta: semáforo de prazo, dias sem movimentação e travada.
 * Nada é gravado e nada depende de cron. Dias corridos, sem feriados, fuso America/Sao_Paulo.
 */
final class Semaforo
{
    /** Limiares usados quando a chave não existe em configuracao. */
    public const PADRAO = ['atencao' => 7, 'critico' => 3, 'travada' => 3];

    /** Ordem de urgência (alias d): prazo definido antes, data mais antiga primeiro. Dá atrasadas, hoje, D-3, D-7, resto. */
    public const ORDEM_SQL = "CASE WHEN d.prazo_status = 'definido' THEN 0 ELSE 1 END, d.prazo_data, d.id";

    /** Status em que ficar parado trava a demanda. Aguardando terceiros tem a própria data de cobrança. */
    public const TRAVAVEIS = ['entrada', 'triagem', 'em_execucao', 'em_revisao'];

    private const CHAVES = ['dias_prazo_atencao' => 'atencao', 'dias_prazo_critico' => 'critico', 'dias_estagnacao' => 'travada'];

    public static function hoje(): string
    {
        return date('Y-m-d');
    }

    /** @return array{atencao:int,critico:int,travada:int} */
    public static function limites(): array
    {
        $limites = self::PADRAO;
        $st = db()->query(
            "SELECT chave, valor FROM configuracao WHERE chave IN ('dias_prazo_atencao', 'dias_prazo_critico', 'dias_estagnacao')"
        );
        foreach ($st->fetchAll(\PDO::FETCH_KEY_PAIR) as $chave => $valor) {
            $limites[self::CHAVES[$chave]] = (int) $valor;
        }

        return $limites;
    }

    /** Dias corridos de $de até $ate; só a parte da data conta. */
    public static function diasEntre(string $de, string $ate): int
    {
        $a = new \DateTimeImmutable(substr($de, 0, 10));
        $b = new \DateTimeImmutable(substr($ate, 0, 10));

        return (int) $a->diff($b)->format('%r%a');
    }

    public static function emDias(int $n): string
    {
        return $n === 1 ? '1 dia' : $n . ' dias';
    }

    /**
     * @param array{atencao:int,critico:int,travada:int} $limites
     * @return array{nivel:string,dias:?int,marca:string,rotulo:string,classe:string}
     */
    public static function nivel(string $prazoStatus, ?string $prazoData, string $hoje, array $limites = self::PADRAO): array
    {
        if ($prazoStatus !== 'definido' || $prazoData === null || $prazoData === '') {
            return [
                'nivel' => 'neutro',
                'dias' => null,
                'marca' => '',
                'rotulo' => Prazo::rotulo($prazoStatus, null),
                'classe' => 'sem-sem-prazo',
            ];
        }

        $dias = self::diasEntre($hoje, $prazoData);
        $ddmm = substr($prazoData, 8, 2) . '/' . substr($prazoData, 5, 2);
        [$nivel, $marca, $rotulo] = match (true) {
            $dias < 0 => ['atrasado', 'Atrasada ' . self::emDias(-$dias), 'Atrasada ' . self::emDias(-$dias)],
            $dias === 0 => ['critico', 'Hoje', 'Hoje'],
            $dias <= $limites['critico'] => ['critico', 'D-' . $dias, 'D-' . $dias . ' · ' . $ddmm],
            $dias <= $limites['atencao'] => ['atencao', 'D-' . $dias, 'D-' . $dias . ' · ' . $ddmm],
            default => ['neutro', '', Prazo::rotulo('definido', $prazoData)],
        };

        return ['nivel' => $nivel, 'dias' => $dias, 'marca' => $marca, 'rotulo' => $rotulo, 'classe' => 'sem-' . $nivel];
    }
}
```

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `N+2 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit**

```powershell
git add app/Services/Semaforo.php tests/PainelTest.php
git commit -m "feat: semaforo de prazo em quatro niveis calculado na consulta"
```

---

### Task 2: Dias sem movimentação e travada (US-025, US-047)

**Files:**
- Modify: `app/Services/Semaforo.php`, `app/Services/Subtarefas.php`
- Test: `tests/PainelTest.php`

**Interfaces:**
- Produces: `Semaforo::parada(int $dias): string`, `movimentada hoje` ou `N dia(s) sem movimentação`
- Produces: `Semaforo::travada(string $status, int $diasParada, int $limite): bool`, verdadeiro quando o status está em `TRAVAVEIS` e `$diasParada > $limite`
- Changes: `Subtarefas::adicionar` grava movimentação `subtarefa/descricao`; `adicionar` e `concluir` atualizam `demanda.ultima_movimentacao_em`

Hoje a subtarefa não mexe na data de movimentação da demanda. Sem isso, "qualquer movimentação reinicia o contador" (US-025 e US-047) falha.

- [ ] **Step 1: Escrever os testes que falham**

Acrescente em `tests/PainelTest.php`:

```php
/** Demanda de teste com prazo a $prazo dias de hoje (null = sem prazo) e parada há $parada dias. */
function demandaS3(int $blocoId, string $status, ?int $prazo, int $parada = 0, array $extra = []): int
{
    $campos = array_merge([
        'titulo' => 'S3 ' . $status . ' ' . ($prazo ?? 'sem'),
        'bloco_id' => $blocoId,
        'canal_origem' => 'interno',
        'status' => $status,
        'prazo_status' => $prazo === null ? 'sem_prazo' : 'definido',
        'prazo_data' => $prazo === null ? null : hojeMais($prazo),
        'proxima_acao' => 'Passo de 20 min',
        'ultima_movimentacao_em' => hojeMais(-$parada) . ' 08:00:00',
    ], $extra);
    // ponytail: os nomes de coluna vêm só do próprio teste.
    $sql = 'INSERT INTO demanda (' . implode(', ', array_keys($campos)) . ') VALUES ('
        . implode(',', array_fill(0, count($campos), '?')) . ')';
    db()->prepare($sql)->execute(array_values($campos));

    return (int) db()->lastInsertId();
}

function diretorS3(string $email): array
{
    return ['id' => criarUsuario($email, 'diretor'), 'papel' => 'diretor'];
}

function diasParadaS3(int $demandaId): int
{
    $st = db()->prepare('SELECT ultima_movimentacao_em FROM demanda WHERE id = ?');
    $st->execute([$demandaId]);

    return Services\Semaforo::diasEntre((string) $st->fetchColumn(), Services\Semaforo::hoje());
}

function test_us025_contador_reinicia_com_movimentacao(): void
{
    $dir = diretorS3('us025@s3.saudeamericana.com.br');
    $id = demandaS3(criarBloco('US025'), 'triagem', null, 7);
    igual(7, diasParadaS3($id));
    igual('7 dias sem movimentação', Services\Semaforo::parada(7));
    Services\Demandas::atualizar($id, ['titulo' => 'US025 movida'], $dir, '127.0.0.1');
    igual(0, diasParadaS3($id));
    igual('movimentada hoje', Services\Semaforo::parada(0));
    igual('1 dia sem movimentação', Services\Semaforo::parada(1));
}

function test_us025_subtarefa_reinicia_contador(): void
{
    $dir = diretorS3('us025sub@s3.saudeamericana.com.br');
    $id = demandaS3(criarBloco('US025 sub'), 'em_execucao', 10, 5);
    $sub = Services\Subtarefas::adicionar($id, ['descricao' => 'Ler o ofício'], $dir, '127.0.0.1');
    igual(0, diasParadaS3($id));
    db()->prepare('UPDATE demanda SET ultima_movimentacao_em = ? WHERE id = ?')->execute([hojeMais(-5) . ' 08:00:00', $id]);
    Services\Subtarefas::concluir($sub, $dir, '127.0.0.1');
    igual(0, diasParadaS3($id));
    $st = db()->prepare("SELECT COUNT(*) FROM movimentacao WHERE entidade = 'subtarefa' AND entidade_id = ?");
    $st->execute([$sub]);
    igual(2, (int) $st->fetchColumn());
}

function test_us025_destaque_acima_do_limite(): void
{
    confere(Services\Semaforo::travada('triagem', 4, 3), 'triagem há 4 dias trava');
    confere(!Services\Semaforo::travada('triagem', 3, 3), 'no limite ainda não trava');
    confere(!Services\Semaforo::travada('aguardando_terceiros', 10, 3), 'aguardando não trava');
    confere(!Services\Semaforo::travada('concluida', 10, 3), 'concluída não trava');
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php us025`
Expected: FALHA em `test_us025_contador_reinicia_com_movimentacao` com `Call to undefined method Services\Semaforo::parada()`, e em `test_us025_subtarefa_reinicia_contador` com `esperado 0, obtido 5`.

- [ ] **Step 3: Implementar o Semáforo**

Em `app/Services/Semaforo.php`, acrescente no fim da classe:

```php
    public static function parada(int $dias): string
    {
        return $dias <= 0 ? 'movimentada hoje' : self::emDias($dias) . ' sem movimentação';
    }

    public static function travada(string $status, int $diasParada, int $limite): bool
    {
        // ponytail: "mais de N dias", como o mockup e a US-040. Se o PO escolher a US-047 literal, troque > por >= (Perguntas ao PO, item 3).
        return in_array($status, self::TRAVAVEIS, true) && $diasParada > $limite;
    }
```

- [ ] **Step 4: Implementar a subtarefa**

Em `app/Services/Subtarefas.php`, no fim de `adicionar`, troque `return (int) db()->lastInsertId();` por:

```php
        $id = (int) db()->lastInsertId();
        Auditoria::registrar('subtarefa', $id, 'descricao', null, $descricao, (int) $usuario['id'], $ip);
        self::tocarDemanda($demandaId);

        return $id;
```

Em `concluir`, logo depois de `Auditoria::registrar('subtarefa', $id, 'status', 'pendente', 'concluida', $usuarioId, $ip);`, acrescente:

```php
        self::tocarDemanda($demandaId);
```

E acrescente o método no fim da classe:

```php
    private static function tocarDemanda(int $demandaId): void
    {
        db()->prepare('UPDATE demanda SET ultima_movimentacao_em = NOW() WHERE id = ?')->execute([$demandaId]);
    }
```

A linha do tempo do detalhe já mostra movimentação de subtarefa como `Subtarefa: — → Ler o ofício`.

- [ ] **Step 5: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `N+5 teste(s), 0 falha(s)`.

- [ ] **Step 6: Commit**

```powershell
git add app/Services/Semaforo.php app/Services/Subtarefas.php tests/PainelTest.php
git commit -m "feat: dias sem movimentacao e travada; subtarefa conta como movimentacao"
```

---

### Task 3: Ordem de urgência e filtro de visibilidade (US-026)

**Files:**
- Modify: `app/Services/Demandas.php` (`listar`, novo `filtroVisivel`)
- Test: `tests/PainelTest.php`

**Interfaces:**
- Produces: `Demandas::filtroVisivel(array $usuario): ?array{sql:string, params:list<int>}`. Diretor: `['sql' => '1 = 1', 'params' => []]`. Outros: `d.restrita_diretor = 0 AND d.bloco_id IN (?,…)` com os blocos de `Acesso::blocosVisiveis`. `null` quando não há bloco visível. Sempre com o alias `d`.
- Changes: `Demandas::listar` usa `filtroVisivel` e ordena por `Semaforo::ORDEM_SQL`. Mantém `responsavel_nome` (Sprint 2.5) e o filtro de origem.

- [ ] **Step 1: Escrever o teste que falha**

```php
function test_us026_ordem_atrasada_hoje_d3_d7_resto(): void
{
    $dir = diretorS3('us026@s3.saudeamericana.com.br');
    $bloco = criarBloco('US026');
    $resto = demandaS3($bloco, 'triagem', null);
    $d7 = demandaS3($bloco, 'em_execucao', 7);
    $atrasada = demandaS3($bloco, 'entrada', -2);
    $longe = demandaS3($bloco, 'em_execucao', 20);
    $hoje = demandaS3($bloco, 'em_revisao', 0);
    $d3 = demandaS3($bloco, 'em_execucao', 3);
    $ids = array_map(static fn (array $l): int => (int) $l['id'], Services\Demandas::listar($dir, []));
    igual([$atrasada, $hoje, $d3, $d7, $longe, $resto], $ids);
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php us026`
Expected: FALHA com `esperado array (… atrasada primeiro …), obtido array (… ordem de id …)`.

- [ ] **Step 3: Implementar**

Em `app/Services/Demandas.php`, substitua o método `listar` inteiro (a versão da Sprint 2.5, com `$base`, `$onde` e `ORDER BY d.id`) por:

```php
    /**
     * Visibilidade por bloco e por restrita, para consultas com alias d. Null = nada visível.
     * @return ?array{sql:string, params:list<int>}
     */
    public static function filtroVisivel(array $usuario): ?array
    {
        if (($usuario['papel'] ?? '') === 'diretor') {
            return ['sql' => '1 = 1', 'params' => []];
        }
        $visiveis = Acesso::blocosVisiveis($usuario);
        if ($visiveis === []) {
            return null;
        }

        return [
            'sql' => 'd.restrita_diretor = 0 AND d.bloco_id IN (' . implode(',', array_fill(0, count($visiveis), '?')) . ')',
            'params' => $visiveis,
        ];
    }

    /** @return list<array<string,mixed>> */
    public static function listar(array $usuario, array $filtros): array
    {
        $filtro = self::filtroVisivel($usuario);
        if ($filtro === null) {
            return [];
        }
        $onde = [$filtro['sql']];
        $params = $filtro['params'];
        $canal = (string) ($filtros['canal_origem'] ?? '');
        if ($canal !== '' && self::origemValida($canal)) {
            $onde[] = 'd.canal_origem = ?';
            $params[] = $canal;
        }
        $st = db()->prepare(
            'SELECT d.*, u.nome AS responsavel_nome FROM demanda d LEFT JOIN usuario u ON u.id = d.responsavel_id
             WHERE ' . implode(' AND ', $onde) . ' ORDER BY ' . Semaforo::ORDEM_SQL
        );
        $st->execute($params);

        return $st->fetchAll(\PDO::FETCH_ASSOC);
    }
```

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `N+6 teste(s), 0 falha(s)` (inclui `test_us012_lista_filtra_origem`, `test_us022_restrita_some_para_servidor_lista_busca_url` e `test_l25_listar_e_porid_trazem_responsavel`).

- [ ] **Step 5: Commit**

```powershell
git add app/Services/Demandas.php tests/PainelTest.php
git commit -m "feat: lista de demandas por ordem de urgencia"
```

---

### Task 4: Painel do Dia no Service (US-027, US-036, US-040, US-047)

**Files:**
- Create: `app/Services/Painel.php`
- Test: `tests/PainelTest.php`

**Interfaces:**
- Consumes: `Demandas::filtroVisivel`, `Semaforo::*`, `Blocos::classePaleta`
- Produces: `Painel::LIMITE_PRIORIDADES = 5`, `Painel::MSG_VAZIO`
- Produces: `Painel::montar(array $usuario, string $hoje): array` com as chaves:
  - `data_rotulo` (`Sexta-feira, 27/11/2026`), `vencem_ate` (`04/12` = hoje + limite de atenção), `travadas_titulo` (`Travadas há mais de 3 dias`)
  - `contadores`: `['atrasadas' => int, 'vencem' => int, 'cobrancas' => int, 'travadas' => int]`, nesta ordem. `vencem` conta prazo de hoje até hoje + atenção
  - `prioridades`, `proximos`, `cobrancas`, `travadas`: listas de cartões. Cartão = `id, titulo, bloco, bloco_classe, prazo_rotulo, prazo_marca, prazo_classe, dias_prazo, dia_semana, dia, proxima_acao, responsavel, parada, dias_parada, travada, pessoa`. Cobrança acrescenta `cobrar_em, cobrar_dia, cobranca_rotulo, cobranca_classe`. Travada acrescenta `motivo`.

Regras (premissas que dependem do PO estão marcadas e listadas no fim):
- Entram só demandas abertas (status fora de `concluida` e `arquivada`) e visíveis (`filtroVisivel`), numa consulta ordenada por `Semaforo::ORDEM_SQL`.
- Prioridades: as cinco primeiras em `em_execucao` (Pergunta 1).
- Próximos 7 dias: as outras com prazo até hoje + atenção, atrasadas inclusive, na ordem de urgência (Pergunta 2).
- Cobranças: `aguardando_terceiros` com `aguardando_cobrar_em` ≤ hoje, da mais antiga para a mais nova.
- Travadas: `Semaforo::travada`, da mais parada para a menos parada.

- [ ] **Step 1: Escrever os testes que falham**

```php
/** @return list<int> */
function idsS3(array $cartoes): array
{
    return array_map(static fn (array $c): int => $c['id'], $cartoes);
}

function test_us036_exatamente_cinco_por_criticidade(): void
{
    $dir = diretorS3('us036@s3.saudeamericana.com.br');
    $b = criarBloco('US036');
    $d10 = demandaS3($b, 'em_execucao', 10);
    $atrasada = demandaS3($b, 'em_execucao', -2);
    $hoje = demandaS3($b, 'em_execucao', 0);
    $d5 = demandaS3($b, 'em_execucao', 5);
    $d3 = demandaS3($b, 'em_execucao', 3);
    demandaS3($b, 'em_execucao', 20);
    demandaS3($b, 'em_execucao', null);
    demandaS3($b, 'triagem', -5);
    $p = Services\Painel::montar($dir, Services\Semaforo::hoje());
    igual([$atrasada, $hoje, $d3, $d5, $d10], idsS3($p['prioridades']));
}

function test_us036_sexto_assume_vaga(): void
{
    $dir = diretorS3('us036b@s3.saudeamericana.com.br');
    $b = criarBloco('US036 vaga');
    $ids = [];
    foreach ([-1, 1, 2, 4, 6, 9] as $dias) {
        $ids[] = demandaS3($b, 'em_execucao', $dias);
    }
    igual(array_slice($ids, 0, 5), idsS3(Services\Painel::montar($dir, Services\Semaforo::hoje())['prioridades']));
    db()->prepare("UPDATE demanda SET status = 'concluida' WHERE id = ?")->execute([$ids[0]]);
    igual(array_slice($ids, 1, 5), idsS3(Services\Painel::montar($dir, Services\Semaforo::hoje())['prioridades']));
}

function test_us027_aguardando_com_cobranca_vencida_entra_na_fila(): void
{
    $dir = diretorS3('us027@s3.saudeamericana.com.br');
    $b = criarBloco('US027');
    $pessoa = Services\Pessoas::criar(['nome' => 'DRS VII Campinas', 'tipo' => 'externo'], $dir['id'], '127.0.0.1');
    $aguardar = ['aguardando_pessoa_id' => $pessoa, 'motivo_status' => 'Ofício enviado'];
    $vencida = demandaS3($b, 'aguardando_terceiros', null, 0, $aguardar + ['aguardando_cobrar_em' => hojeMais(-1)]);
    $hoje = demandaS3($b, 'aguardando_terceiros', null, 0, $aguardar + ['aguardando_cobrar_em' => hojeMais(0)]);
    demandaS3($b, 'aguardando_terceiros', null, 0, $aguardar + ['aguardando_cobrar_em' => hojeMais(1)]);
    demandaS3($b, 'em_execucao', 5, 0, ['aguardando_cobrar_em' => hojeMais(-3)]);
    $p = Services\Painel::montar($dir, Services\Semaforo::hoje());
    igual([$vencida, $hoje], idsS3($p['cobrancas']));
    igual(['Vencida 1 dia', 'sem-atrasado'], [$p['cobrancas'][0]['cobranca_rotulo'], $p['cobrancas'][0]['cobranca_classe']]);
    igual(['Cobrar hoje', 'sem-critico'], [$p['cobrancas'][1]['cobranca_rotulo'], $p['cobrancas'][1]['cobranca_classe']]);
    igual('DRS VII Campinas', $p['cobrancas'][0]['pessoa']);
    igual(2, $p['contadores']['cobrancas']);
}

function test_us040_parametro_muda_lista(): void
{
    $dir = diretorS3('us040@s3.saudeamericana.com.br');
    $b = criarBloco('US040');
    $cinco = demandaS3($b, 'triagem', null, 5);
    $dois = demandaS3($b, 'em_execucao', 10, 2);
    $p = Services\Painel::montar($dir, Services\Semaforo::hoje());
    igual([$cinco], idsS3($p['travadas']));
    igual('Travadas há mais de 3 dias', $p['travadas_titulo']);
    db()->prepare('UPDATE configuracao SET valor = ? WHERE chave = ?')->execute(['1', 'dias_estagnacao']);
    $p = Services\Painel::montar($dir, Services\Semaforo::hoje());
    igual([$cinco, $dois], idsS3($p['travadas']));
    igual('Travadas há mais de 1 dia', $p['travadas_titulo']);
}

function test_us047_travada_sem_movimentacao_e_sem_primeiro_passo(): void
{
    $dir = diretorS3('us047@s3.saudeamericana.com.br');
    $b = criarBloco('US047');
    $semPasso = demandaS3($b, 'triagem', null, 4, ['proxima_acao' => null]);
    $parada = demandaS3($b, 'em_execucao', 30, 6);
    demandaS3($b, 'em_execucao', 30, 3);
    demandaS3($b, 'aguardando_terceiros', null, 10, ['aguardando_cobrar_em' => hojeMais(5)]);
    demandaS3($b, 'concluida', null, 10);
    $p = Services\Painel::montar($dir, Services\Semaforo::hoje());
    igual([$parada, $semPasso], idsS3($p['travadas']));
    igual('Sem movimentação há 6 dias', $p['travadas'][0]['motivo']);
    igual('Sem primeiro passo há 4 dias', $p['travadas'][1]['motivo']);
    igual(2, $p['contadores']['travadas']);
    Services\Demandas::atualizar($semPasso, ['titulo' => 'US047 movida'], $dir, '127.0.0.1');
    igual([$parada], idsS3(Services\Painel::montar($dir, Services\Semaforo::hoje())['travadas']));
}

function test_painel_respeita_bloco_e_restrita(): void
{
    $a = criarBloco('Painel A');
    $outro = criarBloco('Painel B');
    $srvId = criarUsuario('painel@s3.saudeamericana.com.br', 'servidor');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')->execute([$srvId, $a, 'leitura']);
    $srv = ['id' => $srvId, 'papel' => 'servidor'];
    $visivel = demandaS3($a, 'em_execucao', -1, 5);
    demandaS3($outro, 'em_execucao', -1, 5);
    demandaS3($a, 'em_execucao', -1, 5, ['restrita_diretor' => 1]);
    demandaS3($a, 'aguardando_terceiros', null, 0, ['restrita_diretor' => 1, 'aguardando_cobrar_em' => hojeMais(-1)]);
    $aClassificar = (int) db()->query("SELECT id FROM bloco WHERE nome = 'A classificar'")->fetchColumn();
    demandaS3($aClassificar, 'em_execucao', -1, 5);

    $p = Services\Painel::montar($srv, Services\Semaforo::hoje());
    igual([$visivel], idsS3($p['prioridades']));
    igual([$visivel], idsS3($p['travadas']));
    igual(['atrasadas' => 1, 'vencem' => 0, 'cobrancas' => 0, 'travadas' => 1], $p['contadores']);

    $d = Services\Painel::montar(diretorS3('painel-dir@s3.saudeamericana.com.br'), Services\Semaforo::hoje());
    igual(4, $d['contadores']['atrasadas']);
    igual(1, $d['contadores']['cobrancas']);

    $semBloco = ['id' => criarUsuario('painel-sem@s3.saudeamericana.com.br', 'servidor'), 'papel' => 'servidor'];
    igual(['atrasadas' => 0, 'vencem' => 0, 'cobrancas' => 0, 'travadas' => 0], Services\Painel::montar($semBloco, Services\Semaforo::hoje())['contadores']);
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php painel` e depois `docker exec scda-web php tests/run.php us036`
Expected: FALHA com `Class "Services\Painel" not found`.

- [ ] **Step 3: Implementar**

Crie `app/Services/Painel.php`:

```php
<?php
declare(strict_types=1);

namespace Services;

/** Painel do Dia: uma consulta nas demandas abertas e visíveis, separada em memória. Nada é gravado. */
final class Painel
{
    // ponytail: limite fixo (analise_telas.md, tela 19); a chave limite_itens_painel do seed fica sem uso.
    public const LIMITE_PRIORIDADES = 5;
    public const MSG_VAZIO = 'Nenhuma demanda em execução.';

    private const SEMANA = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
    private const SEMANA_LONGO = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];

    /** @return array<string,mixed> */
    public static function montar(array $usuario, string $hoje): array
    {
        $limites = Semaforo::limites();
        $linhas = [];
        $filtro = Demandas::filtroVisivel($usuario);
        if ($filtro !== null) {
            $st = db()->prepare(
                "SELECT d.id, d.titulo, d.status, d.prazo_status, d.prazo_data, d.proxima_acao,
                        d.aguardando_cobrar_em, d.ultima_movimentacao_em,
                        b.nome AS bloco_nome, b.sigla AS bloco_sigla, b.paleta AS bloco_paleta,
                        u.nome AS responsavel_nome, p.nome AS aguardando_nome
                 FROM demanda d
                 INNER JOIN bloco b ON b.id = d.bloco_id
                 LEFT JOIN usuario u ON u.id = d.responsavel_id
                 LEFT JOIN pessoa_orgao p ON p.id = d.aguardando_pessoa_id
                 WHERE d.status NOT IN ('concluida', 'arquivada') AND {$filtro['sql']}
                 ORDER BY " . Semaforo::ORDEM_SQL
            );
            $st->execute($filtro['params']);
            $linhas = $st->fetchAll(\PDO::FETCH_ASSOC);
        }

        $prioridades = $proximos = $cobrancas = $travadas = [];
        $atrasadas = $vencem = 0;
        foreach ($linhas as $l) {
            $c = self::cartao($l, $hoje, $limites);
            $dias = $c['dias_prazo'];
            if ($dias !== null && $dias < 0) {
                $atrasadas++;
            }
            if ($dias !== null && $dias >= 0 && $dias <= $limites['atencao']) {
                $vencem++;
            }
            if ($l['status'] === 'em_execucao' && count($prioridades) < self::LIMITE_PRIORIDADES) {
                $prioridades[] = $c;
            } elseif ($dias !== null && $dias <= $limites['atencao']) {
                $proximos[] = $c;
            }
            $cobrar = $l['aguardando_cobrar_em'] !== null ? (string) $l['aguardando_cobrar_em'] : '';
            if ($l['status'] === 'aguardando_terceiros' && $cobrar !== '' && $cobrar <= $hoje) {
                $atraso = Semaforo::diasEntre($cobrar, $hoje);
                $cobrancas[] = $c + [
                    'cobrar_em' => $cobrar,
                    'cobrar_dia' => substr($cobrar, 8, 2) . '/' . substr($cobrar, 5, 2),
                    'cobranca_rotulo' => $atraso === 0 ? 'Cobrar hoje' : 'Vencida ' . Semaforo::emDias($atraso),
                    'cobranca_classe' => $atraso === 0 ? 'sem-critico' : 'sem-atrasado',
                ];
            }
            if ($c['travada']) {
                $motivo = $c['proxima_acao'] === '' ? 'Sem primeiro passo há ' : 'Sem movimentação há ';
                $travadas[] = $c + ['motivo' => $motivo . Semaforo::emDias($c['dias_parada'])];
            }
        }
        usort($cobrancas, static fn (array $a, array $b): int => $a['cobrar_em'] <=> $b['cobrar_em']);
        usort($travadas, static fn (array $a, array $b): int => $b['dias_parada'] <=> $a['dias_parada']);

        $dataHoje = new \DateTimeImmutable($hoje);

        return [
            'data_rotulo' => self::SEMANA_LONGO[(int) $dataHoje->format('w')] . ', ' . $dataHoje->format('d/m/Y'),
            'vencem_ate' => $dataHoje->modify('+' . $limites['atencao'] . ' days')->format('d/m'),
            'travadas_titulo' => 'Travadas há mais de ' . Semaforo::emDias($limites['travada']),
            'contadores' => [
                'atrasadas' => $atrasadas,
                'vencem' => $vencem,
                'cobrancas' => count($cobrancas),
                'travadas' => count($travadas),
            ],
            'prioridades' => $prioridades,
            'proximos' => $proximos,
            'cobrancas' => $cobrancas,
            'travadas' => $travadas,
        ];
    }

    /**
     * @param array<string,mixed> $l
     * @param array{atencao:int,critico:int,travada:int} $limites
     * @return array<string,mixed>
     */
    private static function cartao(array $l, string $hoje, array $limites): array
    {
        $prazoData = $l['prazo_data'] !== null ? (string) $l['prazo_data'] : null;
        $sem = Semaforo::nivel((string) $l['prazo_status'], $prazoData, $hoje, $limites);
        $parada = Semaforo::diasEntre((string) $l['ultima_movimentacao_em'], $hoje);
        $sigla = trim((string) ($l['bloco_sigla'] ?? ''));
        $data = $prazoData !== null ? new \DateTimeImmutable($prazoData) : null;

        return [
            'id' => (int) $l['id'],
            'titulo' => (string) $l['titulo'],
            'bloco' => $sigla !== '' ? $sigla : (string) $l['bloco_nome'],
            'bloco_classe' => Blocos::classePaleta($l['bloco_paleta']),
            'prazo_rotulo' => $sem['rotulo'],
            'prazo_marca' => $sem['marca'] !== '' ? $sem['marca'] : $sem['rotulo'],
            'prazo_classe' => $sem['classe'],
            'dias_prazo' => $sem['dias'],
            'dia_semana' => $data !== null ? self::SEMANA[(int) $data->format('w')] : '',
            'dia' => $data !== null ? $data->format('d/m') : '',
            'proxima_acao' => trim((string) ($l['proxima_acao'] ?? '')),
            'responsavel' => (string) ($l['responsavel_nome'] ?? ''),
            'parada' => Semaforo::parada($parada),
            'dias_parada' => $parada,
            'travada' => Semaforo::travada((string) $l['status'], $parada, $limites['travada']),
            'pessoa' => (string) ($l['aguardando_nome'] ?? ''),
        ];
    }
}
```

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `N+12 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit**

```powershell
git add app/Services/Painel.php tests/PainelTest.php
git commit -m "feat: painel do dia com prioridades, cobrancas e travadas"
```

---

### Task 5: Tela Hoje (US-035, US-036)

**Files:**
- Create: `app/views/painel.php`
- Delete: `app/views/inicio.php`
- Modify: `app/Controllers/Inicio.php` (`index`), `public/assets/css/app.css`
- Test: `tests/PainelTest.php`

Layout do mockup: no celular, uma coluna (data, "Hoje", 4 contadores em 2×2, Prioridades, Próximos 7 dias, Cobranças, Travadas). No desktop, contadores em 4 colunas e duas colunas abaixo: Prioridades à esquerda (3/5), o resto à direita (2/5). Os rótulos dos contadores seguem o celular nas duas larguras.

- [ ] **Step 1: Escrever os testes que falham**

```php
function htmlS3(string $caminho, int $usuarioId, array $query = []): string
{
    return (new Http\Roteador(require RAIZ . '/app/rotas.php'))
        ->despachar(new Http\Requisicao('GET', $caminho, $query, [], [], sessaoDe($usuarioId)))->corpo;
}

function test_us035_painel_tem_cinco_secoes(): void
{
    $id = criarUsuario('us035@s3.saudeamericana.com.br', 'diretor');
    demandaS3(criarBloco('US035'), 'em_execucao', -1);
    $html = htmlS3('/', $id);
    foreach (['Prioridades do dia', 'Próximos 7 dias', 'Cobranças devidas hoje', 'Travadas há mais de 3 dias',
        '>Atrasada<', 'Vencem até ', 'Cobranças hoje', '>Travadas<', '1 de 5'] as $texto) {
        contem($texto, $html);
    }
    contem('class="sem sem-atrasado">Atrasada 1 dia<', $html);
    contem('href="/demandas/nova"', $html);
    confere(!str_contains($html, 'style="'), 'CSP proíbe style inline');
    confere(!str_contains($html, 'Painel do Dia chega'), 'página de amostra removida');
}

function test_us036_vazio_orienta_triagem(): void
{
    $id = criarUsuario('us036v@s3.saudeamericana.com.br', 'diretor');
    demandaS3(criarBloco('US036 vazio'), 'triagem', 2);
    igual([], Services\Painel::montar(['id' => $id, 'papel' => 'diretor'], Services\Semaforo::hoje())['prioridades']);
    $html = htmlS3('/', $id);
    contem(Services\Painel::MSG_VAZIO, $html);
    contem('<a href="/demandas">Faça a triagem</a>', $html);
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php us03`
Expected: FALHA em `test_us035_painel_tem_cinco_secoes` com `não contém 'Prioridades do dia'` e em `test_us036_vazio_orienta_triagem` com `não contém 'Nenhuma demanda em execução.'`.

- [ ] **Step 3: Implementar o controller**

Substitua `app/Controllers/Inicio.php` só no método `index` e nos `use` (mantenha `saude`, `deleguei`, `recebi` e `emBreve` da Sprint 2.5 como estão):

```php
use Http\Requisicao;
use Http\Resposta;
use Http\View;
use Services\Auth;
use Services\Painel;
use Services\Semaforo;
```

```php
    public function index(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        return Resposta::html(View::pagina('painel', 'Hoje', [
            'painel' => Painel::montar($usuario, Semaforo::hoje()),
            'usuario' => $usuario,
            'sessao' => $req->sessao,
        ], 'hoje'));
    }
```

Apague o comentário `// ponytail: página provisória do shell; o Painel do Dia substitui no Sprint 3.`

- [ ] **Step 4: Implementar a view**

Apague `app/views/inicio.php` (`git rm app/views/inicio.php`). Crie `app/views/painel.php`:

```php
<?php
/** @var array<string,mixed> $painel */
$c = $painel['contadores'];
?>
<p class="painel-data"><?= e($painel['data_rotulo']) ?></p>
<h1>Hoje</h1>
<ul class="contadores" aria-label="Resumo do dia">
<li class="contador<?= $c['atrasadas'] > 0 ? ' contador-atrasado' : '' ?>"><strong><?= (int) $c['atrasadas'] ?></strong><span><?= $c['atrasadas'] === 1 ? 'Atrasada' : 'Atrasadas' ?></span></li>
<li class="contador<?= $c['vencem'] > 0 ? ' contador-atencao' : '' ?>"><strong><?= (int) $c['vencem'] ?></strong><span>Vencem até <?= e($painel['vencem_ate']) ?></span></li>
<li class="contador"><strong><?= (int) $c['cobrancas'] ?></strong><span>Cobranças hoje</span></li>
<li class="contador"><strong><?= (int) $c['travadas'] ?></strong><span>Travadas</span></li>
</ul>
<div class="painel-colunas">
<section class="painel-secao" aria-labelledby="t-prioridades">
<div class="painel-cabeca">
<h2 id="t-prioridades">Prioridades do dia</h2>
<span class="texto-sec"><?= count($painel['prioridades']) ?> de <?= Services\Painel::LIMITE_PRIORIDADES ?></span>
</div>
<p class="texto-sec painel-nota">Limite fixo de cinco, escolhidas pela urgência do prazo entre as demandas em execução.</p>
<?php if ($painel['prioridades'] === []): ?>
<p class="vazio"><?= e(Services\Painel::MSG_VAZIO) ?> <a href="/demandas">Faça a triagem</a> das que chegaram e ponha em execução o que vem primeiro.</p>
<?php else: ?>
<ol class="lista-painel">
<?php foreach ($painel['prioridades'] as $p): ?>
<li class="item-painel">
<p class="item-linha"><span class="chip-bloco <?= e($p['bloco_classe']) ?>"><?= e($p['bloco']) ?></span><span class="sem <?= e($p['prazo_classe']) ?>"><?= e($p['prazo_rotulo']) ?></span></p>
<a class="titulo-demanda" href="/demandas/<?= (int) $p['id'] ?>"><?= e($p['titulo']) ?></a>
<?php if ($p['proxima_acao'] !== ''): ?><p class="item-acao"><strong>Próxima ação:</strong> <?= e($p['proxima_acao']) ?></p><?php endif ?>
<p class="item-meta"><?= e($p['responsavel'] !== '' ? $p['responsavel'] : 'Sem responsável') ?> · <span class="<?= $p['travada'] ? 'parada parada-travada' : 'parada' ?>"><?= e($p['parada']) ?></span></p>
</li>
<?php endforeach ?>
</ol>
<?php endif ?>
</section>
<div class="painel-lateral">
<section class="painel-secao" aria-labelledby="t-proximos">
<div class="painel-cabeca"><h2 id="t-proximos">Próximos 7 dias</h2><span class="texto-sec">além das prioridades</span></div>
<?php if ($painel['proximos'] === []): ?>
<p class="vazio">Nenhum outro prazo nos próximos 7 dias.</p>
<?php else: ?>
<ul class="lista-painel">
<?php foreach ($painel['proximos'] as $p): ?>
<li class="item-painel item-proximo">
<span class="item-dia"><span><?= e($p['dia_semana']) ?></span><?= e($p['dia']) ?></span>
<span><a class="titulo-demanda" href="/demandas/<?= (int) $p['id'] ?>"><?= e($p['titulo']) ?></a><span class="chip-bloco <?= e($p['bloco_classe']) ?>"><?= e($p['bloco']) ?></span></span>
<span class="sem <?= e($p['prazo_classe']) ?>"><?= e($p['prazo_marca']) ?></span>
</li>
<?php endforeach ?>
</ul>
<?php endif ?>
</section>
<section class="painel-secao" aria-labelledby="t-cobrancas">
<div class="painel-cabeca"><h2 id="t-cobrancas">Cobranças devidas hoje</h2></div>
<?php if ($painel['cobrancas'] === []): ?>
<p class="vazio">Nenhuma cobrança para hoje.</p>
<?php else: ?>
<ul class="lista-painel">
<?php foreach ($painel['cobrancas'] as $p): ?>
<li class="item-painel">
<p class="item-linha"><span class="item-tipo">Aguardando terceiros</span><span class="sem <?= e($p['cobranca_classe']) ?>"><?= e($p['cobranca_rotulo']) ?></span></p>
<a class="titulo-demanda" href="/demandas/<?= (int) $p['id'] ?>"><?= e($p['titulo']) ?></a>
<p class="item-meta">Com <?= e($p['pessoa'] !== '' ? $p['pessoa'] : '—') ?> · cobrança marcada para <?= e($p['cobrar_dia']) ?></p>
<a class="botao-sec" href="/demandas/<?= (int) $p['id'] ?>#cobranca">Cobrar</a>
</li>
<?php endforeach ?>
</ul>
<?php endif ?>
</section>
<section class="painel-secao" aria-labelledby="t-travadas">
<div class="painel-cabeca"><h2 id="t-travadas"><?= e($painel['travadas_titulo']) ?></h2></div>
<?php if ($painel['travadas'] === []): ?>
<p class="vazio">Nenhuma demanda travada.</p>
<?php else: ?>
<ul class="lista-painel">
<?php foreach ($painel['travadas'] as $p): ?>
<li class="item-painel">
<a class="titulo-demanda" href="/demandas/<?= (int) $p['id'] ?>"><?= e($p['titulo']) ?></a>
<p class="item-meta"><span class="parada-travada"><?= e($p['motivo']) ?></span> · <?= e($p['bloco']) ?> · <?= e($p['prazo_rotulo']) ?></p>
<a class="botao-sec" href="/demandas/<?= (int) $p['id'] ?>?foco=proxima#proximo-passo">Definir próxima ação</a>
</li>
<?php endforeach ?>
</ul>
<?php endif ?>
</section>
</div>
</div>
```

- [ ] **Step 5: Implementar o CSS**

No fim de `public/assets/css/app.css`:

```css
/* Painel do Dia (tela Hoje) */
.painel-data { margin: 0 0 2px; font-size: 13.5px; color: var(--texto-sec); }
.contadores { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; list-style: none; padding: 0; margin: 0 0 20px; }
.contador { display: flex; align-items: center; gap: 10px; min-height: 56px; padding: 8px 12px; background: var(--superficie);
  border: 1px solid var(--borda); border-radius: var(--raio-grande); font-size: 13.5px; line-height: 1.25; color: var(--texto-2); }
.contador strong { font: 700 26px/1 var(--fonte-titulo); color: var(--texto); }
.contador-atrasado strong { color: var(--atrasado-texto); }
.contador-atencao strong { color: var(--atencao-texto); }
.painel-secao { margin-bottom: 24px; }
.painel-cabeca { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 4px 8px; margin-bottom: 8px; }
.painel-cabeca h2 { margin: 0; font-size: 18px; }
.painel-nota { margin: 0 0 8px; font-size: 13px; }
.lista-painel { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 8px; }
.item-painel { padding: 12px 16px; background: var(--superficie); border: 1px solid var(--borda); border-radius: var(--raio-grande); }
.item-painel p { margin: 0; }
.item-linha { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 6px 8px; }
.item-painel .titulo-demanda { display: block; margin: 4px 0; }
.item-acao { font-size: 14px; color: var(--texto-2); }
.item-meta { font-size: 13px; color: var(--texto-sec); }
.item-tipo { font-size: 12.5px; font-weight: 600; color: var(--texto-sec); }
.item-painel .botao-sec { display: inline-flex; align-items: center; margin-top: 8px; text-decoration: none; }
.item-proximo { display: grid; grid-template-columns: 48px minmax(0, 1fr) auto; align-items: center; gap: 8px; }
.item-dia { display: flex; flex-direction: column; font: 600 13px/1.2 var(--fonte-titulo); color: var(--texto-sec); }
.parada-travada { color: var(--atrasado-texto); font-weight: 600; }
@media (min-width: 1024px) {
  .contadores { grid-template-columns: repeat(4, minmax(0, 1fr)); }
  .painel-colunas { display: grid; grid-template-columns: minmax(0, 3fr) minmax(0, 2fr); gap: 24px; align-items: start; }
}
```

Se `.amostra` não for mais usada (`grep -rn "amostra" app/views` sem resultado), apague a linha `.amostra { … }` do `app.css`.

- [ ] **Step 6: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `N+14 teste(s), 0 falha(s)` (inclui `test_us001_raiz_responde_pelo_front_controller`, `test_us075_shell_tem_cinco_destinos_e_captura` e os `test_l25_topo_*`, que abrem `/`).

- [ ] **Step 7: Conferir no navegador**

Com `docker exec scda-web php database/migrar.php` em dia, entre em `http://localhost:8083/` com um diretor do banco de desenvolvimento. A 360×800 e a 1440×900 (`resize_window`), claro e escuro, confira: 4 contadores (2×2 no celular, 4 no desktop), duas colunas no desktop, selos com texto, `document.documentElement.scrollWidth === innerWidth`, FAB Capturar visível sem rolar.

- [ ] **Step 8: Commit**

```powershell
git rm app/views/inicio.php
git add app/views/painel.php app/Controllers/Inicio.php public/assets/css/app.css tests/PainelTest.php
git commit -m "feat: tela Hoje com o painel do dia"
```

---

### Task 6: Semáforo e contador na lista de demandas (US-024, US-025, US-026)

**Files:**
- Modify: `app/Controllers/Demandas.php` (`renderLista`), `app/views/demandas_lista.php`
- Test: `tests/PainelTest.php`, `tests/LayoutTest.php`

- [ ] **Step 1: Escrever os testes que falham**

Em `tests/PainelTest.php`:

```php
function test_us024_lista_usa_semaforo(): void
{
    $id = criarUsuario('us024l@s3.saudeamericana.com.br', 'diretor');
    demandaS3(criarBloco('US024 lista'), 'em_execucao', -2);
    $html = htmlS3('/demandas', $id);
    contem('class="sem sem-atrasado">Atrasada 2 dias<', $html);
    contem('Ordem por urgência', $html);
}

function test_us025_lista_mostra_contador_destacado(): void
{
    $id = criarUsuario('us025l@s3.saudeamericana.com.br', 'diretor');
    $b = criarBloco('US025 lista');
    demandaS3($b, 'triagem', null, 7);
    demandaS3($b, 'triagem', null, 1);
    $html = htmlS3('/demandas', $id);
    contem('data-rotulo="Movimentação"', $html);
    contem('class="parada parada-travada">7 dias sem movimentação<', $html);
    contem('class="parada">1 dia sem movimentação<', $html);
}
```

Em `tests/LayoutTest.php`, no `test_l25_lista_em_tabela_com_prazo_bloco_e_responsavel`, troque `'2026-12-01'` por `'2030-12-01'` e `contem('>01/12/2026<', $html);` por `contem('>01/12/2030<', $html);`. Motivo: com o semáforo, um prazo a três dias vira `D-3 · 01/12`; a data longe continua neutra e mostra a data inteira.

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php lista`
Expected: FALHA em `test_us024_lista_usa_semaforo` (`não contém 'class="sem sem-atrasado">Atrasada 2 dias<'`) e em `test_us025_lista_mostra_contador_destacado`.

- [ ] **Step 3: Implementar o controller**

Em `app/Controllers/Demandas.php`, acrescente `use Services\Semaforo;` aos `use`. Em `renderLista`, substitua o laço que a Sprint 2.5 inseriu (`foreach ($demandas as &$linha) { … Prazo::rotulo … Prazo::classe … } unset($linha);`) por:

```php
        $hoje = Semaforo::hoje();
        $limites = Semaforo::limites();
        foreach ($demandas as &$linha) {
            $prazoData = $linha['prazo_data'] !== null ? (string) $linha['prazo_data'] : null;
            $sem = Semaforo::nivel((string) $linha['prazo_status'], $prazoData, $hoje, $limites);
            $linha['prazo_rotulo'] = $sem['rotulo'];
            $linha['prazo_classe'] = $sem['classe'];
            $dias = Semaforo::diasEntre((string) $linha['ultima_movimentacao_em'], $hoje);
            $linha['parada_rotulo'] = Semaforo::parada($dias);
            $linha['parada_classe'] = Semaforo::travada((string) $linha['status'], $dias, $limites['travada'])
                ? 'parada parada-travada'
                : 'parada';
        }
        unset($linha);
```

Mais abaixo, troque a linha `$hoje = (new \DateTimeImmutable('today', new \DateTimeZone('America/Sao_Paulo')))->format('Y-m-d');` de `renderLista` por nada (o `$hoje` já existe). Se `Prazo` não for mais usado neste controller, apague `use Services\Prazo;`.

- [ ] **Step 4: Implementar a view**

Em `app/views/demandas_lista.php`:
- logo depois do `</form>` dos filtros, acrescente:

```php
<p class="texto-sec painel-nota">Ordem por urgência: atrasadas, hoje, D-3 e D-7 sobem ao topo.</p>
```

- troque a linha do cabeçalho da tabela por:

```php
<tr><th>Demanda</th><th>Bloco</th><th>Status</th><th>Prazo</th><th>Próxima ação</th><th>Responsável</th><th>Movimentação</th></tr>
```

- logo depois da linha `<td data-rotulo="Responsável">…</td>`, acrescente:

```php
<td data-rotulo="Movimentação"><span class="<?= e((string) $d['parada_classe']) ?>"><?= e((string) $d['parada_rotulo']) ?></span></td>
```

A busca por protocolo passa por `porId` e pelo mesmo laço, então as linhas encontradas também chegam com semáforo e contador.

- [ ] **Step 5: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `N+16 teste(s), 0 falha(s)`.

- [ ] **Step 6: Conferir no navegador**

`/demandas` a 360×800: cartões com a linha "Movimentação", sem rolagem lateral. A 1440×900: tabela com 7 colunas, ordem por urgência. Claro e escuro.

- [ ] **Step 7: Commit**

```powershell
git add app/Controllers/Demandas.php app/views/demandas_lista.php tests/PainelTest.php tests/LayoutTest.php
git commit -m "feat: semaforo e dias sem movimentacao na lista de demandas"
```

---

### Task 7: Detalhe com semáforo, foco na próxima ação e registro de cobrança (US-024, US-025, US-027, US-040)

**Files:**
- Modify: `app/Services/Demandas.php` (`cabecalho`, `validarAtualizacao`, nova constante), `app/Services/Prazo.php` (apaga `classe`), `app/Controllers/Demandas.php` (`ver`), `app/views/demandas_detalhe.php`, `public/assets/css/app.css`
- Test: `tests/PainelTest.php`, `tests/LayoutTest.php`

**Interfaces:**
- Changes: `Demandas::cabecalho(array $demanda)` passa a devolver também `parada` e `parada_classe`. `prazo` = `dd/mm/aaaa` + ` · ` + marca do Semáforo quando há marca (`05/12/2026 · D-7`, `27/11/2026 · Hoje`, `25/11/2026 · Atrasada 2 dias`); `prazo_classe` vem do Semáforo
- Produces: `Demandas::MSG_COBRANCA = 'Informe a data da próxima cobrança.'`. Em Aguardando terceiros, `aguardando_cobrar_em` enviado precisa ser data válida
- Removes: `Prazo::classe()`

- [ ] **Step 1: Escrever os testes que falham**

Em `tests/PainelTest.php`:

```php
function dataBrS3(string $iso): string
{
    return (new DateTimeImmutable($iso))->format('d/m/Y');
}

function test_us024_detalhe_usa_semaforo(): void
{
    $dir = criarUsuario('us024d@s3.saudeamericana.com.br', 'diretor');
    $id = demandaS3(criarBloco('US024 det'), 'em_execucao', -2, 2);
    $html = htmlS3('/demandas/' . $id, $dir);
    contem('class="sem sem-atrasado">Prazo: ' . dataBrS3(hojeMais(-2)) . ' · Atrasada 2 dias<', $html);
    contem('2 dias sem movimentação · última em ' . dataBrS3(hojeMais(-2)), $html);
}

function test_us040_link_abre_proxima_acao_em_destaque(): void
{
    $dir = criarUsuario('us040d@s3.saudeamericana.com.br', 'diretor');
    $id = demandaS3(criarBloco('US040 det'), 'triagem', null, 6, ['proxima_acao' => null]);
    contem('href="/demandas/' . $id . '?foco=proxima#proximo-passo"', htmlS3('/', $dir));
    $html = htmlS3('/demandas/' . $id, $dir, ['foco' => 'proxima']);
    contem('id="proximo-passo" class="secao-detalhe em-foco"', $html);
    contem('<details class="painel-acao" open>', $html);
    contem('>Definir próxima ação<', $html);
    contem('autofocus', $html);
    $sem = htmlS3('/demandas/' . $id, $dir);
    confere(!str_contains($sem, 'em-foco'), 'sem foco não destaca');
}

function test_us027_nova_data_tira_da_fila(): void
{
    $dir = diretorS3('us027n@s3.saudeamericana.com.br');
    $pessoa = Services\Pessoas::criar(['nome' => 'Secretaria Executiva CIR', 'tipo' => 'externo'], $dir['id'], '127.0.0.1');
    $id = demandaS3(criarBloco('US027 nova'), 'aguardando_terceiros', null, 0, [
        'aguardando_pessoa_id' => $pessoa, 'motivo_status' => 'Ofício enviado', 'aguardando_cobrar_em' => hojeMais(0),
    ]);
    confere(in_array($id, idsS3(Services\Painel::montar($dir, Services\Semaforo::hoje())['cobrancas']), true), 'na fila hoje');
    contem('id="cobrar_nova"', htmlS3('/demandas/' . $id, $dir['id']));
    $erro = '';
    try {
        Services\Demandas::atualizar($id, ['aguardando_cobrar_em' => ''], $dir, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Informe a data da próxima cobrança.', $erro);
    Services\Demandas::atualizar($id, ['aguardando_cobrar_em' => hojeMais(3)], $dir, '127.0.0.1');
    confere(!in_array($id, idsS3(Services\Painel::montar($dir, Services\Semaforo::hoje())['cobrancas']), true), 'sai até a nova data');
    $st = db()->prepare("SELECT COUNT(*) FROM movimentacao WHERE entidade = 'demanda' AND entidade_id = ? AND campo = 'aguardando_cobrar_em'");
    $st->execute([$id]);
    igual(1, (int) $st->fetchColumn());
}
```

Em `tests/LayoutTest.php`, no `test_l25_prazo_rotulo_tres_estados`, apague as três linhas `igual('sem-…', Services\Prazo::classe(…));`. Motivo: `Prazo::classe()` era provisório e sai nesta task.

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php`
Expected: 3 falhas, só nos testes novos: FALHA em `test_us024_detalhe_usa_semaforo` (classe ainda `sem-neutro`), em `test_us040_link_abre_proxima_acao_em_destaque` (`em-foco` ausente) e em `test_us027_nova_data_tira_da_fila` (`cobrar_nova` ausente).

- [ ] **Step 3: Implementar o Service**

Em `app/Services/Demandas.php`, acrescente junto das outras mensagens:

```php
    public const MSG_COBRANCA = 'Informe a data da próxima cobrança.';
```

No fim de `validarAtualizacao`, antes do `}` que fecha o método, acrescente:

```php
        if ($statusNovo === 'aguardando_terceiros' && array_key_exists('aguardando_cobrar_em', $entrada)
            && !self::dataIso($entrada['aguardando_cobrar_em'])) {
            throw new \InvalidArgumentException(self::MSG_COBRANCA);
        }
```

Na transição para Aguardando sem data, a mensagem continua a `MSG_AGUARDANDO`, porque aquela checagem vem antes.

Substitua o método `cabecalho` inteiro (versão da Sprint 2.5) por:

```php
    /**
     * Textos prontos do topo do detalhe.
     * @return array{bloco:string,bloco_classe:string,origem:string,referencia:string,solicitante:string,responsavel:string,prazo:string,prazo_classe:string,parada:string,parada_classe:string}
     */
    public static function cabecalho(array $demanda): array
    {
        $st = db()->prepare(
            'SELECT b.nome, b.sigla, b.paleta, p.nome AS solicitante
             FROM bloco b LEFT JOIN pessoa_orgao p ON p.id = ?
             WHERE b.id = ?'
        );
        $st->execute([$demanda['solicitante_id'], (int) $demanda['bloco_id']]);
        $r = $st->fetch(\PDO::FETCH_ASSOC) ?: [];
        $sigla = trim((string) ($r['sigla'] ?? ''));
        $prazoStatus = (string) $demanda['prazo_status'];
        $prazoData = $demanda['prazo_data'] !== null ? (string) $demanda['prazo_data'] : null;
        $canal = (string) $demanda['canal_origem'];
        $hoje = Semaforo::hoje();
        $limites = Semaforo::limites();
        $sem = Semaforo::nivel($prazoStatus, $prazoData, $hoje, $limites);
        $ultima = (string) $demanda['ultima_movimentacao_em'];
        $dias = Semaforo::diasEntre($ultima, $hoje);

        return [
            'bloco' => $sigla !== '' ? $sigla : (string) ($r['nome'] ?? ''),
            'bloco_classe' => Blocos::classePaleta($r['paleta'] ?? null),
            'origem' => self::ROTULOS_ORIGEM[$canal] ?? $canal,
            'referencia' => (string) ($demanda['protocolo'] ?? $demanda['referencia_origem'] ?? ''),
            'solicitante' => (string) ($r['solicitante'] ?? ''),
            'responsavel' => (string) ($demanda['responsavel_nome'] ?? ''),
            'prazo' => Prazo::rotulo($prazoStatus, $prazoData) . ($sem['marca'] !== '' ? ' · ' . $sem['marca'] : ''),
            'prazo_classe' => $sem['classe'],
            'parada' => Semaforo::parada($dias) . ' · última em ' . (new \DateTimeImmutable($ultima))->format('d/m/Y'),
            'parada_classe' => Semaforo::travada((string) $demanda['status'], $dias, $limites['travada'])
                ? 'parada parada-travada'
                : 'parada',
        ];
    }
```

Em `app/Services/Prazo.php`, apague o método `classe()` inteiro (o docblock `/** Classe do selo de prazo (.sem-*). */` e o corpo com o comentário `ponytail`).

Run: `grep -rn "Prazo::classe" app tests` (Bash)
Expected: nenhuma linha.

- [ ] **Step 4: Implementar o controller**

Em `app/Controllers/Demandas.php`, método `ver`, no array passado a `View::pagina('demandas_detalhe', …)`, acrescente:

```php
            'foco' => (string) ($req->query['foco'] ?? '') === 'proxima',
```

- [ ] **Step 5: Implementar a view**

Em `app/views/demandas_detalhe.php`:
- no docblock do topo, acrescente ` @var bool $foco`;
- logo depois de `</dl>`, acrescente:

```php
<p class="<?= e($cabecalho['parada_classe']) ?>"><?= e($cabecalho['parada']) ?></p>
```

- substitua a seção inteira que começa em `<section class="secao-detalhe">` seguida de `<h2>Próximo passo</h2>` e termina no `</section>` correspondente por:

```php
<?php $temAcao = trim((string) ($demanda['proxima_acao'] ?? '')) !== ''; ?>
<section id="proximo-passo" class="secao-detalhe<?= $foco ? ' em-foco' : '' ?>">
<h2>Próximo passo</h2>
<?php if ($temAcao): ?>
<p class="proximo-passo<?= $acaoVencida ? ' acao-vencida' : '' ?>"><?= e((string) $demanda['proxima_acao']) ?><?php if ($proximaIso !== ''): ?> · <?= e($dataBr($proximaIso)) ?><?php endif ?></p>
<?php else: ?>
<p class="texto-sec">Nenhuma ação definida.</p>
<?php endif ?>
<?php if ($podeEditar): ?>
<details class="painel-acao"<?= $foco ? ' open' : '' ?>>
<summary class="botao"><?= $temAcao ? 'Feito, definir o próximo' : 'Definir próxima ação' ?></summary>
<form method="post" action="/demandas/<?= $idDemanda ?>">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<input type="hidden" name="feito" value="1">
<div class="campo">
<label for="proxima_acao_nova">Nova próxima ação</label>
<input type="text" id="proxima_acao_nova" name="proxima_acao" required<?= $foco ? ' autofocus' : '' ?>>
</div>
<div class="campo">
<label for="proxima_acao_data_nova">Data</label>
<input type="date" id="proxima_acao_data_nova" name="proxima_acao_data" required>
</div>
<button type="submit" class="botao">Salvar próximo passo</button>
</form>
</details>
<?php endif ?>
</section>
<?php if ($status === 'aguardando_terceiros'): ?>
<section id="cobranca" class="secao-detalhe">
<h2>Cobrança</h2>
<p>Cobrar em <?= e($dataBr(isset($demanda['aguardando_cobrar_em']) ? (string) $demanda['aguardando_cobrar_em'] : null)) ?></p>
<?php if ($podeEditar): ?>
<form method="post" action="/demandas/<?= $idDemanda ?>">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="cobrar_nova">Cobrei. Próxima cobrança em</label>
<input type="date" id="cobrar_nova" name="aguardando_cobrar_em" min="<?= e($hoje) ?>" required>
</div>
<button type="submit" class="botao">Registrar cobrança</button>
</form>
<?php endif ?>
</section>
<?php endif ?>
```

Sem próxima ação, o mesmo formulário define a primeira: `feito=1` com ação anterior vazia já passa em `validarAtualizacao`.

- [ ] **Step 6: Implementar o CSS**

No fim de `public/assets/css/app.css`:

```css
/* Detalhe: próxima ação em destaque quando aberta por "Definir próxima ação" */
.secao-detalhe.em-foco { padding: 16px; border: 2px solid var(--acao-borda); border-radius: var(--raio-grande); background: var(--info-fundo); }
```

- [ ] **Step 7: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `N+19 teste(s), 0 falha(s)` (inclui `test_l25_detalhe_mostra_cabecalho_da_demanda`, que procura `Prazo: 05/12/2026` e continua achando, e `test_feito_definir_proximo_em_execucao`).

- [ ] **Step 8: Conferir no navegador**

No Painel, clique em "Definir próxima ação" de uma travada: o detalhe abre rolado até "Próximo passo", com a borda de destaque, o formulário aberto e o cursor no campo. Numa demanda em Aguardando terceiros, registre uma cobrança para amanhã e confira que ela some de "Cobranças devidas hoje" e aparece na linha do tempo. 360 e 1440, claro e escuro.

- [ ] **Step 9: Commit**

```powershell
git add app/Services/Demandas.php app/Services/Prazo.php app/Controllers/Demandas.php app/views/demandas_detalhe.php public/assets/css/app.css tests/PainelTest.php tests/LayoutTest.php
git commit -m "feat: detalhe com semaforo, foco na proxima acao e registro de cobranca"
```

---

### Task 8: Carga de 500 demandas para medir o Painel

**Files:**
- Create: `tests/carga.php`

`tests/run.php` só carrega `*Test.php`, então este script não entra na suíte. Ele escreve no banco de **desenvolvimento** (`DB_NAME`, hoje `scda`), nunca no de teste. Toda demanda de carga tem título começando com `[CARGA] ` e sai com `limpar`.

- [ ] **Step 1: Criar o script**

```php
<?php
// Uso (no container): php tests/carga.php criar|medir|limpar
// Escreve no banco de DESENVOLVIMENTO (DB_NAME). Demandas de carga têm título "[CARGA] …" e saem com "limpar".
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

const PREFIXO = '[CARGA] ';
$acao = $argv[1] ?? '';

if ($acao === 'criar') {
    $st = db()->prepare('SELECT COUNT(*) FROM demanda WHERE titulo LIKE ?');
    $st->execute([PREFIXO . '%']);
    if ((int) $st->fetchColumn() > 0) {
        fwrite(STDERR, "Já existe carga. Rode 'limpar' antes.\n");
        exit(1);
    }
    $blocos = array_map('intval', db()->query('SELECT id FROM bloco WHERE ativo = 1')->fetchAll(PDO::FETCH_COLUMN));
    $usuarios = array_map('intval', db()->query('SELECT id FROM usuario WHERE ativo = 1')->fetchAll(PDO::FETCH_COLUMN));
    $status = ['entrada', 'triagem', 'em_execucao', 'em_execucao', 'em_execucao', 'aguardando_terceiros', 'em_revisao', 'concluida'];
    $dia = static fn (int $n): string => date('Y-m-d', strtotime(sprintf('%+d days', $n)));
    mt_srand(42);
    $ins = db()->prepare(
        'INSERT INTO demanda (titulo, bloco_id, canal_origem, status, prazo_status, prazo_data, responsavel_id,
                              proxima_acao, aguardando_cobrar_em, ultima_movimentacao_em)
         VALUES (?,?,?,?,?,?,?,?,?,?)'
    );
    db()->beginTransaction();
    for ($i = 1; $i <= 500; $i++) {
        $s = $status[mt_rand(0, count($status) - 1)];
        $comPrazo = mt_rand(1, 10) > 2;
        $ins->execute([
            PREFIXO . 'Demanda ' . $i,
            $blocos[mt_rand(0, count($blocos) - 1)],
            'interno',
            $s,
            $comPrazo ? 'definido' : 'sem_prazo',
            $comPrazo ? $dia(mt_rand(-10, 60)) : null,
            $usuarios === [] ? null : $usuarios[mt_rand(0, count($usuarios) - 1)],
            mt_rand(1, 10) > 3 ? 'Próximo passo de 20 min' : null,
            $s === 'aguardando_terceiros' ? $dia(mt_rand(-3, 10)) : null,
            $dia(-mt_rand(0, 10)) . ' 09:00:00',
        ]);
    }
    db()->commit();
    echo "500 demandas de carga criadas\n";
    exit(0);
}

if ($acao === 'medir') {
    $diretor = db()->query("SELECT id, papel FROM usuario WHERE papel = 'diretor' AND ativo = 1 ORDER BY id LIMIT 1")->fetch();
    if ($diretor === false) {
        fwrite(STDERR, "Nenhum diretor ativo.\n");
        exit(1);
    }
    $total = (int) db()->query('SELECT COUNT(*) FROM demanda')->fetchColumn();
    $pior = 0.0;
    for ($i = 0; $i < 5; $i++) {
        $t = hrtime(true);
        Services\Painel::montar($diretor, Services\Semaforo::hoje());
        $pior = max($pior, (hrtime(true) - $t) / 1e6);
    }
    printf("%d demandas no banco; Painel::montar, pior de 5: %.0f ms\n", $total, $pior);
    exit($pior < 1500 ? 0 : 1);
}

if ($acao === 'limpar') {
    $st = db()->prepare('DELETE FROM demanda WHERE titulo LIKE ?');
    $st->execute([PREFIXO . '%']);
    echo $st->rowCount() . " demandas de carga apagadas\n";
    exit(0);
}

fwrite(STDERR, "Uso: php tests/carga.php criar|medir|limpar\n");
exit(2);
```

- [ ] **Step 2: Rodar**

```powershell
docker exec scda-web php tests/carga.php criar
docker exec scda-web php tests/carga.php medir
docker exec scda-web php tests/carga.php limpar
```

Expected: `500 demandas de carga criadas`; `… Painel::montar, pior de 5: <X> ms` com X < 1500 e saída 0; `500 demandas de carga apagadas`. Se `medir` passar de 1.500 ms, não otimize no escuro: registre o número e abra a discussão (o índice `ix_demanda_status_prazo_data` já existe).

- [ ] **Step 3: Commit**

```powershell
git add tests/carga.php
git commit -m "test: carga de 500 demandas para medir o painel do dia"
```

---

### Task 9: Verificação, registro e ponteiros

**Files:**
- Create: `docs/testes/sprint-3.md`
- Modify: `docs/superpowers/plans/2026-11-28-roadmap-fase1.md`, `CLAUDE.md`, `.claude/skills/scda-dev/SKILL.md`

- [ ] **Step 1: Suíte**

Run: `docker exec scda-web php tests/run.php`
Expected: `N+19 teste(s), 0 falha(s)`. Cole a saída no registro.

- [ ] **Step 2: Log**

Run: `docker exec scda-web sh -c "tail -n 50 storage/logs/php.log || echo sem-log"`
Expected: nenhuma linha nova além de `csrf recusado em /login` (gerada por `test_us004`).

- [ ] **Step 3: Medir no navegador**

Use um diretor do banco de desenvolvimento e algumas demandas reais de teste (entre 10 e 20, com prazos variados, uma travada e uma em Aguardando com cobrança vencida). Em `/`, `/demandas` e `/demandas/{id}`, a 360×800 e a 1440×900, claro e escuro (`resize_window` com `colorScheme`), rode:

```js
({ overflow: document.documentElement.scrollWidth > innerWidth,
   telas: +(document.documentElement.scrollHeight / innerHeight).toFixed(2),
   fabVisivel: (() => { scrollTo(0, 0); const r = document.querySelector('.capturar').getBoundingClientRect(); return r.top >= 0 && r.bottom <= innerHeight; })(),
   pequenos: [...document.querySelectorAll('a, button, input, select, summary')]
     .filter(el => el.offsetParent && !el.closest('.pular, p, td, .linha-do-tempo, .item-painel'))
     .map(el => el.getBoundingClientRect())
     .filter(r => r.height < 44 && r.width > 0).length })
```

Expected: `overflow` = `false` em todas; em `/` a 360×800, `telas` ≤ 2 e `fabVisivel` = `true`; `pequenos` = 0. Os títulos dentro dos cartões do Painel são links de texto e ficam de fora, como na 2.5. Screenshot de `/` a 360 e 1440, claro e escuro.

- [ ] **Step 4: Tempo com 500 demandas**

```powershell
docker exec scda-web php tests/carga.php criar
docker exec scda-web php tests/carga.php medir
```

Com a carga no banco, recarregue `/` no Browser pane e rode `performance.getEntriesByType('navigation')[0].duration`. Expected: < 1500 (ms), e `medir` < 1500 ms. Registre os dois números. Depois rode `docker exec scda-web php tests/carga.php limpar`.

- [ ] **Step 5: Escrever o registro**

Crie `docs/testes/sprint-3.md` no formato de `docs/testes/sprint-2.md`:

```markdown
# Sprint 3 — registro de testes

Saída de `docker exec scda-web php tests/run.php`: <N+19> teste(s), 0 falha(s) em <dd/mm/aaaa>

| História | Critério | Como verifiquei | Resultado | Data |
|---|---|---|---|---|
| US-024 | 4 níveis, texto junto da cor | `test_us024_niveis`, `test_us024_limite_vem_da_configuracao` | | |
| US-024 | semáforo na lista e no detalhe | `test_us024_lista_usa_semaforo`, `test_us024_detalhe_usa_semaforo` + screenshots | | |
| US-025 | contador na listagem; destaque acima do limite | `test_us025_lista_mostra_contador_destacado`, `test_us025_destaque_acima_do_limite` | | |
| US-025 | movimentação reinicia (inclusive subtarefa) | `test_us025_contador_reinicia_com_movimentacao`, `test_us025_subtarefa_reinicia_contador` | | |
| US-026 | atrasadas, hoje, D-3, D-7, resto | `test_us026_ordem_atrasada_hoje_d3_d7_resto` | | |
| US-027 | aguardando com cobrança vencida na fila | `test_us027_aguardando_com_cobranca_vencida_entra_na_fila` | | |
| US-027 | cobrança registrada sai até a nova data | `test_us027_nova_data_tira_da_fila` + browser | | |
| US-035 | cinco blocos numa página | `test_us035_painel_tem_cinco_secoes` | | |
| US-035 | 360 px: sem rolagem lateral, até 2 telas, FAB sem rolar | medição JS: `overflow`, `telas` <valor>, `fabVisivel` | | |
| US-036 | exatamente cinco por criticidade; sexto assume | `test_us036_exatamente_cinco_por_criticidade`, `test_us036_sexto_assume_vaga` | | |
| US-036 | vazio orienta a triagem | `test_us036_vazio_orienta_triagem` | | |
| US-040 | parâmetro muda a lista | `test_us040_parametro_muda_lista` | | |
| US-040 | item abre a próxima ação em destaque | `test_us040_link_abre_proxima_acao_em_destaque` + browser | | |
| US-047 | travada e marca removida com movimentação | `test_us047_travada_sem_movimentacao_e_sem_primeiro_passo` | | |
| Permissão | bloco e restrita no Painel, inclusive contadores | `test_painel_respeita_bloco_e_restrita` | | |
| Desempenho | Painel < 1,5 s com 500 demandas | `tests/carga.php medir` <X> ms; navegação <Y> ms | | |
| Temas | Hoje, lista e detalhe claro/escuro a 360 e 1440 | screenshots | | |
| Log | sem erro novo | `tail -n 50 storage/logs/php.log` | | |
```

Preencha cada linha com o valor medido. Não invente número.

- [ ] **Step 6: Atualizar os ponteiros**

- Roadmap, seção Sprint 3: acrescente `**Plano detalhado:** 2026-11-28-sprint-3-prazo.md. **Status:** concluída em <data>. Registro: docs/testes/sprint-3.md (<N+19> testes, 0 falhas).` e atualize "Onde estamos": próximo passo = plano da Sprint 4 (Delegação), que ainda não existe. Registre ali as respostas do PO às perguntas abaixo, se já houver.
- `CLAUDE.md`, "Estado atual": Sprint 3 concluída; próximo passo = plano da Sprint 4. Em "Arquitetura", acrescente `Services\Semaforo` e `Services\Painel` à lista do que já existe, e diga que `Demandas::filtroVisivel()` é o filtro de bloco e restrita para qualquer consulta nova.
- Skill `scda-dev`: troque o parágrafo das sprints para "Sprints 0–3 integradas…; o plano da Sprint 4 ainda não existe" e cite `tests/carga.php` em Comandos (`criar|medir|limpar`, banco de desenvolvimento).

- [ ] **Step 7: Commit**

```powershell
git add docs/testes/sprint-3.md docs/superpowers/plans/2026-11-28-roadmap-fase1.md CLAUDE.md .claude/skills/scda-dev/SKILL.md
git commit -m "docs: registro da Sprint 3 e ponteiro para a Sprint 4"
```

- [ ] **Step 8: Integrar**

Rode a revisão de segurança do diff (skill `review-security`) e use `superpowers:finishing-a-development-branch` só depois da revisão final. Merge e push só com a confirmação do PO.

---

## Cobertura

| Item da spec | Task |
|---|---|
| `Services\Semaforo::nivel(prazo_status, prazo_data, hoje)` → nível + dias | 1 |
| Limiar de `configuracao` (`dias_prazo_atencao` = 7) | 1 |
| Ordem de urgência em SQL (`CASE`) | 3 (`Semaforo::ORDEM_SQL`) |
| `Services\Painel` | 4 |
| Tela Hoje: 4 contadores, 5 prioridades, próximos 7 dias, cobranças, travadas | 5 |
| Semáforo nas listas | 6; detalhe na 7 |
| US-024 | 1, 6, 7 |
| US-025 | 2, 6, 7 |
| US-026 | 3, 6 |
| US-027 (aguardando terceiros) | 4, 7 |
| US-035 | 5, 9 |
| US-036 | 4, 5 |
| US-040 | 4, 7 |
| US-047 | 2, 4 |
| Permissão por bloco e restrita no Painel, inclusive contadores | 3, 4 |
| `Prazo::classe()` trocado pelo Semáforo | 6, 7 |
| `tests/carga.php` e < 1,5 s com 500 demandas | 8, 9 |
| Painel em até 2 telas a 360 px, FAB visível | 9 |
| Testes mínimos do roadmap | `test_us024_niveis` (1), `test_us025_contador_reinicia_com_movimentacao` (2), `test_us026_ordem_atrasada_hoje_d3_d7_resto` (3), `test_us027_aguardando_com_cobranca_vencida_entra_na_fila`, `test_us036_exatamente_cinco_por_criticidade`, `test_us036_sexto_assume_vaga`, `test_us040_parametro_muda_lista`, `test_us047_travada_sem_movimentacao_e_sem_primeiro_passo`, `test_painel_respeita_bloco_e_restrita` (4), `test_us036_vazio_orienta_triagem` (5) |

Fora, de propósito: reunião de hoje, delegações na fila, cache PWA, abas da lista, tela de Parâmetros, trilha 30/15/7/3/1, avatar, caixa de seleção nas prioridades.

---

## Perguntas ao PO

Onde o mockup, o backlog e as decisões de 28/11 não fecham, o plano segue a recomendação abaixo. Cada uma muda em um lugar só; a resposta do PO entra antes da Task 4 (itens 1–5) ou antes da Task 5 (itens 6–10).

**Respostas do PO (28/11/2026):** itens 3, 4, 6 e 8 respondidos pelo PO, todos conforme a recomendação (travada = mais de N dias; basta estar parada; próxima ação sem minutos; cobrança grava só a nova data). Os itens 1, 2, 5, 7, 9 e 10 seguem a recomendação enquanto o PO não disser o contrário.

1. **Quem pode ser prioridade do dia?** O mockup só põe em Prioridades demandas Em execução. Uma Em revisão a D-3 e uma Em triagem a D-5 ficam em "Próximos 7 dias", abaixo de uma Em execução a D-6. A US-036 diz só "elegíveis". **Recomendação:** só Em execução, como no mockup. Assim a mensagem "faça a triagem" do Painel vazio faz sentido. *(Muda em `Painel::montar`, condição `$l['status'] === 'em_execucao'`.)*
2. **Atrasada que não está em execução aparece onde?** Pela regra 1, uma atrasada em Entrada ou Triagem não entra nas prioridades. **Recomendação:** ela aparece em "Próximos 7 dias", no topo, com o selo "Atrasada N dias", e conta no contador. Assim não some do Painel.
3. **Travada com 3 dias ou só com mais de 3?** A US-047 diz "três dias sem movimentação → travada" (≥). A US-040 diz "acima do limite". O mockup diz "Travadas há mais de 3 dias" e mostra uma demanda com 3 dias parada que não está travada (>). **Recomendação:** mais de N dias (>), como o mockup e a US-040. *(Muda em `Semaforo::travada`: `>` por `>=`.)*
4. **"Sem movimentação E sem primeiro passo" ou "OU"?** A US-047 pede as duas condições juntas. O mockup lista uma travada que tem próxima ação ("Sem movimentação há 4 dias"), mas o contador do desktop se chama "Travadas sem primeiro passo". **Recomendação:** basta o tempo parado. "Sem primeiro passo" é o motivo exibido quando não há próxima ação.
5. **Quais status podem travar?** **Recomendação:** Entrada, Triagem, Em execução e Em revisão. Aguardando terceiros fica de fora, porque o relógio dela é a data de cobrança, que já tem fila própria. *(Muda em `Semaforo::TRAVAVEIS`.)*
6. **"Próxima ação, 20 min" nos cartões do mockup.** Não existe campo de duração da próxima ação: o banco só tem o esforço da demanda inteira (`esforco_estimado_min`). **Recomendação:** mostrar a próxima ação sem os minutos nesta sprint. Se o PO quiser os minutos, entra a migração `012_proxima_acao_min.sql` com o campo na captura e no detalhe, em sprint própria.
7. **Caixa de seleção nos cartões de prioridade (desktop).** O mockup sugere marcar a próxima ação como feita direto no Painel, mas nenhuma história pede isso. **Recomendação:** fica de fora; "Feito, definir o próximo" continua no detalhe, a um toque do cartão.
8. **Registrar cobrança de Aguardando terceiros.** O mockup mostra "Última cobrança em 24/11" e "Nenhuma cobrança anterior", com canal. A tabela `cobranca` só aceita delegação (`delegacao_id NOT NULL`). **Recomendação:** nesta sprint, "Cobrar" leva ao detalhe, onde se informa a próxima data. A movimentação guarda quem cobrou e quando. Se o PO quiser canal e observação também para Aguardando, a Sprint 4 cria a migração `012` tornando `cobranca.delegacao_id` opcional e acrescentando `demanda_id`.
9. **Listas do Painel sem corte.** Cobranças e Travadas mostram tudo, porque a US-027 pede uma "fila única". Com muitas, o Painel passa de duas telas a 360 px. **Recomendação:** sem corte agora. Se o uso real passar de duas telas, cortar em 5 com "Ver todas" quando a lista ganhar a aba Travadas (Sprint 5).
10. **Rótulos que o mockup varia.** O prazo neutro aparece como "11/12" na lista e "D-12 · 09/12" na amostra. Os contadores mudam de nome entre celular ("Atrasada", "Vencem até", "Cobranças hoje", "Travadas") e desktop ("Demanda atrasada", "Prazos até", "Cobranças para hoje", "Travadas sem primeiro passo"). **Recomendação:** neutro = dd/mm/aaaa (o ano evita engano em prazo longo); os rótulos do celular nas duas larguras.

Já decidido e só registrado aqui: o parâmetro "dias para travar" muda no banco (`configuracao.dias_estagnacao`) até a tela de Parâmetros da Sprint 7. O limite de 5 prioridades é fixo no código (`Painel::LIMITE_PRIORIDADES`), como diz a `analise_telas.md`, tela 19.
