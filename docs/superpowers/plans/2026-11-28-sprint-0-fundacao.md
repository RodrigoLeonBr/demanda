# Sprint 0 — Fundação técnica: plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. Leia antes a skill `scda-dev`.

**Goal:** Deixar o SCDA com bootstrap, front controller, roteador testável, runner de testes sem Composer, migração 011 aplicada e o shell visual (tokens, fontes, navegação) respondendo em `http://localhost:8083`.

**Architecture:** `public/index.php` monta uma `Http\Requisicao` a partir dos globais e chama `Http\Roteador::despachar()`, que casa `'MÉTODO /caminho/{id}'` com `[Controller::class, 'acao']` e devolve uma `Http\Resposta`. Os testes chamam o mesmo `despachar()` sem Apache. `tests/run.php` recria o banco `scda_test`, aplica todas as migrações com a mesma função `migrar()` do `database/migrar.php` e roda cada `test_*` numa transação desfeita ao fim.

**Tech Stack:** PHP 8.3 (container `scda-web`), MariaDB 11.8 (`app-db`, via `host.docker.internal`), CSS puro com custom properties, fontes woff2 locais (OFL).

**Histórias:** US-001 (sem rsync, que vai para o S8), US-002, verificação da US-058, shell da US-075. Roadmap: `docs/superpowers/plans/2026-11-28-roadmap-fase1.md`.

**Convenção PDO:** use sempre `query()` para SQL sem parâmetros (DDL, `SET`, `DROP`) e `prepare()`/`execute()` quando houver valor vindo de fora. O código não usa `PDO::exec`.

---

## Mapa de arquivos

| Arquivo | Responsabilidade |
|---|---|
| `app/bootstrap.php` (criar) | `RAIZ`, fuso, log em `storage/logs/php.log`, autoload por namespace, `env()`, `conectar()`, `db()`, `e()` |
| `database/migrador.php` (criar) | `migrar(PDO, pasta): array`, extraída do `migrar.php` |
| `database/migrar.php` (modificar) | CLI fino: bootstrap + `migrar(db(), …)` |
| `database/migrations/011_ajustes_telas.sql` (criar) | Ajustes do design (sigla/paleta de bloco, "A classificar", redefinição de senha etc.) |
| `tests/assert.php` (criar) | `confere()`, `igual()`, `contem()` |
| `tests/run.php` (criar) | Recria `scda_test`, migra e roda os `test_*` com rollback |
| `tests/BootstrapTest.php`, `tests/MigracaoTest.php`, `tests/HttpTest.php` (criar) | Testes do sprint |
| `app/Http/Requisicao.php`, `Resposta.php`, `Roteador.php`, `View.php` (criar) | Núcleo HTTP |
| `app/rotas.php` (criar) | Tabela de rotas |
| `app/Controllers/Inicio.php` (criar) | `GET /` (shell provisório) e `GET /saude` |
| `app/views/layout.php`, `app/views/inicio.php`, `app/views/erros/404.php` (criar) | Templates |
| `public/index.php`, `public/.htaccess` (criar) | Front controller, rewrite, cabeçalhos de segurança |
| `public/assets/css/tokens.css`, `public/assets/css/app.css` (criar) | Tokens claro/escuro, paleta, semáforo, shell |
| `public/assets/fonts/inter-latin.woff2`, `space-grotesk-latin.woff2`, `LICENSE.txt` (criar) | Extraídas do mockup, sem download |
| `docs/testes/sprint-0.md` (criar) | Registro manual |
| `CLAUDE.md` (modificar) | Comando de testes e ponteiro para a skill |

---

### Task 0: Branch de trabalho

- [ ] **Step 1: Criar a branch**

```powershell
git -C E:\xampp\htdocs\demanda switch -c sprint-0
```
Expected: `Switched to a new branch 'sprint-0'`

- [ ] **Step 2: Confirmar que o container está de pé**

```powershell
docker ps --filter name=scda-web --format "{{.Names}} {{.Status}}"
```
Expected: `scda-web Up …`. Se não estiver: `docker compose up -d --build`.

---

### Task 1: Bootstrap, asserções e runner de testes

**Files:**
- Create: `app/bootstrap.php`, `tests/assert.php`, `tests/run.php`
- Test: `tests/BootstrapTest.php`

- [ ] **Step 1: Escrever os testes**

`tests/BootstrapTest.php`:
```php
<?php
declare(strict_types=1);

function test_runner_usa_banco_de_teste(): void
{
    $banco = db()->query('SELECT DATABASE()')->fetchColumn();
    confere(str_ends_with((string) $banco, '_test'), "runner conectado em {$banco}");
}

function test_us001_env_prioriza_variavel_de_ambiente(): void
{
    putenv('SCDA_TESTE_X=ambiente');
    igual('ambiente', env('SCDA_TESTE_X'));
    putenv('SCDA_TESTE_X');
    igual('padrao', env('SCDA_TESTE_X', 'padrao'));
}

function test_us001_env_le_arquivo_env(): void
{
    confere(env('DB_HOST') !== null, 'DB_HOST deveria vir do .env');
}

function test_e_escapa_html(): void
{
    igual('&lt;b&gt;&quot;x&quot; &amp; &#039;y&#039;&lt;/b&gt;', e('<b>"x" & \'y\'</b>'));
    igual('', e(null));
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php`
Expected: FAIL com `Could not open input file: tests/run.php`

- [ ] **Step 3: Implementar o bootstrap**

`app/bootstrap.php`:
```php
<?php
declare(strict_types=1);

define('RAIZ', dirname(__DIR__));
date_default_timezone_set('America/Sao_Paulo');
mb_internal_encoding('UTF-8');

$logs = RAIZ . '/storage/logs';
is_dir($logs) || mkdir($logs, 0775, true);
ini_set('log_errors', '1');
ini_set('error_log', $logs . '/php.log');

// Namespace\Classe → app/Namespace/Classe.php (caso exato: produção é Linux).
spl_autoload_register(static function (string $classe): void {
    $arquivo = RAIZ . '/app/' . str_replace('\\', '/', $classe) . '.php';
    if (is_file($arquivo)) {
        require $arquivo;
    }
});

/** Variável de ambiente do processo tem prioridade sobre o arquivo .env. */
function env(string $chave, ?string $padrao = null): ?string
{
    static $arquivo = null;
    $arquivo ??= is_file(RAIZ . '/.env') ? (parse_ini_file(RAIZ . '/.env', false, INI_SCANNER_RAW) ?: []) : [];
    $valor = getenv($chave);
    return $valor !== false ? $valor : ($arquivo[$chave] ?? $padrao);
}

function conectar(?string $banco): PDO
{
    $dsn = 'mysql:host=' . env('DB_HOST') . ';port=' . env('DB_PORT', '3306') . ';charset=utf8mb4'
        . ($banco ? ";dbname={$banco}" : '');
    return new PDO($dsn, env('DB_USER'), env('DB_PASS'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = conectar(env('DB_NAME'));
        // ponytail: offset fixo; São Paulo sem horário de verão desde 2019. Trocar por 'America/Sao_Paulo' se o MySQL de produção tiver as tabelas de fuso.
        $pdo->query("SET time_zone = '-03:00'");
    }
    return $pdo;
}

function e(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
```

- [ ] **Step 4: Implementar as asserções**

`tests/assert.php`:
```php
<?php
declare(strict_types=1);

function confere(bool $condicao, string $mensagem = 'condição falsa'): void
{
    if (!$condicao) {
        throw new RuntimeException($mensagem);
    }
}

function igual(mixed $esperado, mixed $obtido, string $contexto = ''): void
{
    if ($esperado !== $obtido) {
        throw new RuntimeException(trim($contexto . ' esperado ' . var_export($esperado, true) . ', obtido ' . var_export($obtido, true)));
    }
}

function contem(string $agulha, string $palheiro): void
{
    if (!str_contains($palheiro, $agulha)) {
        throw new RuntimeException('não contém ' . var_export($agulha, true));
    }
}
```

- [ ] **Step 5: Implementar o runner (a `migrar()` vem na Task 2; por ora o runner só cria o banco)**

`tests/run.php`:
```php
<?php
// Uso (no container): php tests/run.php [filtro]
// ATENÇÃO: apaga e recria o banco de teste a cada execução.
declare(strict_types=1);

$banco = getenv('DB_NAME_TEST') ?: 'scda_test';
if (!str_ends_with($banco, '_test')) {
    fwrite(STDERR, "DB_NAME_TEST precisa terminar em _test (recebido: {$banco})\n");
    exit(2);
}
putenv("DB_NAME={$banco}");
putenv('APP_ENV=teste');

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/assert.php';

$admin = conectar(null);
$admin->query("DROP DATABASE IF EXISTS `{$banco}`");
$admin->query("CREATE DATABASE `{$banco}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
if (is_file(RAIZ . '/database/migrador.php')) {
    require RAIZ . '/database/migrador.php';
    migrar(db(), RAIZ . '/database/migrations');
}

foreach (glob(__DIR__ . '/*Test.php') as $arquivo) {
    require_once $arquivo;
}

$filtro = strtolower($argv[1] ?? '');
$total = $falhas = 0;
foreach (get_defined_functions()['user'] as $funcao) {
    if (!str_starts_with($funcao, 'test_') || ($filtro !== '' && !str_contains($funcao, $filtro))) {
        continue;
    }
    $total++;
    db()->beginTransaction();
    try {
        $funcao();
        echo "ok     {$funcao}\n";
    } catch (Throwable $erro) {
        $falhas++;
        echo "FALHA  {$funcao}: {$erro->getMessage()} [" . basename($erro->getFile()) . ":{$erro->getLine()}]\n";
    } finally {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
    }
}

echo "\n{$total} teste(s), {$falhas} falha(s)\n";
exit($falhas > 0 ? 1 : 0);
```

- [ ] **Step 6: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected:
```
ok     test_runner_usa_banco_de_teste
ok     test_us001_env_prioriza_variavel_de_ambiente
ok     test_us001_env_le_arquivo_env
ok     test_e_escapa_html

4 teste(s), 0 falha(s)
```

- [ ] **Step 7: Conferir a trava de segurança do runner**

Run: `docker exec -e DB_NAME_TEST=scda scda-web php tests/run.php; echo "saida=$LASTEXITCODE"`
Expected: `DB_NAME_TEST precisa terminar em _test (recebido: scda)` e `saida=2`. O banco `scda` fica intacto.

- [ ] **Step 8: Commit**

```powershell
git add app/bootstrap.php tests/assert.php tests/run.php tests/BootstrapTest.php
git commit -m "test: adiciona bootstrap e runner de testes sem Composer"
```

---

### Task 2: `migrar()` reutilizável e testes da US-002

**Files:**
- Create: `database/migrador.php`
- Modify: `database/migrar.php` (substituir o arquivo inteiro)
- Test: `tests/MigracaoTest.php`

- [ ] **Step 1: Escrever os testes**

`tests/MigracaoTest.php`:
```php
<?php
declare(strict_types=1);

const TABELAS_FASE1 = [
    'alerta', 'ata_item', 'bloco', 'cobranca', 'configuracao', 'contrato_convenio', 'controle_migracao',
    'delegacao', 'demanda', 'documento', 'documento_indice', 'importacao_log', 'movimentacao',
    'pessoa_orgao', 'reuniao', 'reuniao_participante', 'subtarefa', 'template_quebra', 'tentativa_login',
    'tipo_demanda', 'usuario', 'usuario_bloco', 'visao_salva',
];

function tabelasDoBanco(): array
{
    return db()->query(
        'SELECT TABLE_NAME, ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()'
    )->fetchAll(PDO::FETCH_UNIQUE);
}

function test_us002_banco_vazio_recebe_todas_as_tabelas_innodb_utf8mb4(): void
{
    $tabelas = tabelasDoBanco();
    foreach (TABELAS_FASE1 as $nome) {
        confere(isset($tabelas[$nome]), "falta a tabela {$nome}");
        igual('InnoDB', $tabelas[$nome]['ENGINE'], $nome);
        confere(str_starts_with($tabelas[$nome]['TABLE_COLLATION'], 'utf8mb4'), "{$nome} não é utf8mb4");
    }
}

function test_us002_rodar_de_novo_nao_aplica_nada(): void
{
    igual([], migrar(db(), RAIZ . '/database/migrations'));
}

function test_us002_cada_arquivo_fica_registrado_em_controle_migracao(): void
{
    $arquivos = array_map(fn ($a) => basename($a, '.sql'), glob(RAIZ . '/database/migrations/*.sql'));
    sort($arquivos);
    $registradas = db()->query('SELECT versao FROM controle_migracao ORDER BY versao')->fetchAll(PDO::FETCH_COLUMN);
    igual($arquivos, $registradas);
}

function test_us058_documento_indice_tem_fulltext_e_responde_vazio(): void
{
    $fulltext = db()->query(
        "SELECT COUNT(*) FROM information_schema.STATISTICS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'documento_indice' AND INDEX_TYPE = 'FULLTEXT'"
    )->fetchColumn();
    confere((int) $fulltext > 0, 'documento_indice sem índice FULLTEXT');
    igual(0, (int) db()->query('SELECT COUNT(*) FROM documento_indice')->fetchColumn());
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php us002`
Expected: FAIL. Como `database/migrador.php` ainda não existe, o banco de teste fica vazio e `test_us002_banco_vazio_…` falha com `falta a tabela alerta`. `test_us002_rodar_de_novo…` falha com `Call to undefined function migrar()`.

- [ ] **Step 3: Implementar `migrador.php`**

`database/migrador.php`:
```php
<?php
declare(strict_types=1);

/**
 * Aplica, em ordem de nome, as migrações .sql ainda não registradas em controle_migracao.
 * @return list<string> versões aplicadas nesta chamada
 */
function migrar(PDO $pdo, string $pasta): array
{
    try {
        $aplicadas = $pdo->query('SELECT versao FROM controle_migracao')->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException) {
        $aplicadas = [];
    }

    $arquivos = glob($pasta . '/*.sql');
    sort($arquivos);
    $novas = [];

    foreach ($arquivos as $arquivo) {
        $versao = basename($arquivo, '.sql');
        if (in_array($versao, $aplicadas, true)) {
            continue;
        }
        // ponytail: divide por ';' no fim da linha; não use ';' no fim de linha dentro de strings nas migrações.
        // DDL no MySQL não é transacional: se falhar no meio, corrija o banco à mão antes de rodar de novo.
        foreach (preg_split('/;\s*$/m', file_get_contents($arquivo)) as $sql) {
            if (trim($sql) !== '') {
                $pdo->query($sql);
            }
        }
        $pdo->prepare('INSERT INTO controle_migracao (versao) VALUES (?)')->execute([$versao]);
        $novas[] = $versao;
    }

    return $novas;
}
```

- [ ] **Step 4: Reescrever `database/migrar.php`**

```php
<?php
// Uso: php database/migrar.php — aplica, em ordem, as migrações ainda não registradas em controle_migracao.
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/migrador.php';

$novas = migrar(db(), __DIR__ . '/migrations');
foreach ($novas as $versao) {
    echo "aplicada: {$versao}\n";
}
echo $novas ? count($novas) . " migração(ões) aplicada(s).\n" : "Nada a aplicar.\n";
```

- [ ] **Step 5: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `8 teste(s), 0 falha(s)`

- [ ] **Step 6: O CLI continua funcionando no banco de dev**

Run: `docker exec scda-web php database/migrar.php`
Expected: `Nada a aplicar.` (a 011 ainda não existe)

- [ ] **Step 7: Commit**

```powershell
git add database/migrador.php database/migrar.php tests/MigracaoTest.php
git commit -m "refactor: extrai migrar() e cobre US-002 com testes"
```

---

### Task 3: Migração 011 (ajustes vindos das telas)

**Files:**
- Create: `database/migrations/011_ajustes_telas.sql`
- Modify: `tests/MigracaoTest.php` (acrescentar ao fim) e a constante `TABELAS_FASE1` (incluir `redefinicao_senha`)

- [ ] **Step 1: Acrescentar os testes**

Em `tests/MigracaoTest.php`, inclua `'redefinicao_senha',` na constante `TABELAS_FASE1`, depois de `'pessoa_orgao',`. No fim do arquivo, acrescente:
```php
function colunaExiste(string $tabela, string $coluna): bool
{
    $st = db()->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$tabela, $coluna]);
    return (int) $st->fetchColumn() === 1;
}

function test_m011_colunas_novas(): void
{
    foreach ([
        ['bloco', 'sigla'], ['bloco', 'paleta'], ['usuario_bloco', 'responsavel'],
        ['usuario', 'senha_alterada_em'], ['tentativa_login', 'user_agent'],
        ['delegacao', 'resposta'], ['documento', 'delegacao_id'],
    ] as [$tabela, $coluna]) {
        confere(colunaExiste($tabela, $coluna), "falta {$tabela}.{$coluna}");
    }
}

function test_m011_doze_blocos_com_sigla_e_paleta_mais_a_classificar(): void
{
    $blocos = db()->query('SELECT ordem, nome, sigla, paleta FROM bloco ORDER BY ordem')->fetchAll();
    igual(13, count($blocos));
    igual(['TCE', 7], [$blocos[6]['sigla'], (int) $blocos[6]['paleta']], 'bloco de ordem 7');
    foreach (array_slice($blocos, 0, 12) as $i => $b) {
        igual($i + 1, (int) $b['paleta'], "paleta de {$b['nome']}");
        confere($b['sigla'] !== null && $b['sigla'] !== '', "sem sigla: {$b['nome']}");
    }
    igual('A classificar', $blocos[12]['nome']);
    igual(null, $blocos[12]['paleta']);
}

function test_m011_semaforo_atencao_em_d7(): void
{
    igual('7', db()->query("SELECT valor FROM configuracao WHERE chave = 'dias_prazo_atencao'")->fetchColumn());
}

function test_m011_redefinicao_senha_token_unico(): void
{
    db()->prepare('INSERT INTO usuario (nome, email, senha_hash) VALUES (?, ?, ?)')
        ->execute(['T', 't@saudeamericana.com.br', 'x']);
    $uid = (int) db()->lastInsertId();
    $ins = db()->prepare('INSERT INTO redefinicao_senha (usuario_id, token_hash, expira_em) VALUES (?, ?, NOW() + INTERVAL 30 MINUTE)');
    $ins->execute([$uid, str_repeat('a', 64)]);
    try {
        $ins->execute([$uid, str_repeat('a', 64)]);
        confere(false, 'token_hash repetido deveria falhar');
    } catch (PDOException $erro) {
        igual('23000', $erro->getCode());
    }
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php m011`
Expected: 4 FALHAS (`falta bloco.sigla`, `esperado 13, obtido 12`, `esperado '7', obtido '15'`, `Table … redefinicao_senha doesn't exist`)

- [ ] **Step 3: Escrever a migração**

`database/migrations/011_ajustes_telas.sql`:
```sql
-- 011: ajustes vindos do design de telas (docs/analise_telas.md, seção 5).
-- bloco.paleta = índice 1..12 das variáveis --b1..--b12 em public/assets/css/tokens.css; NULL = neutro.
-- bloco.cor passa a guardar o tom claro do design (referência para exportações).

ALTER TABLE bloco
  ADD COLUMN sigla VARCHAR(30) NULL DEFAULT NULL AFTER nome,
  ADD COLUMN paleta TINYINT UNSIGNED NULL DEFAULT NULL AFTER cor;

UPDATE bloco SET sigla = 'Contratos', paleta = 1, cor = '#2563EB' WHERE ordem = 1;
UPDATE bloco SET sigla = 'Convênios', paleta = 2, cor = '#0891B2' WHERE ordem = 2;
UPDATE bloco SET sigla = 'Consórcios', paleta = 3, cor = '#0F766E' WHERE ordem = 3;
UPDATE bloco SET sigla = 'Fomento e Colaboração', paleta = 4, cor = '#4D7C0F' WHERE ordem = 4;
UPDATE bloco SET sigla = 'Prestação de Contas', paleta = 5, cor = '#7C3AED' WHERE ordem = 5;
UPDATE bloco SET sigla = 'Câmara', paleta = 6, cor = '#DB2777' WHERE ordem = 6;
UPDATE bloco SET sigla = 'TCE', paleta = 7, cor = '#4338CA' WHERE ordem = 7;
UPDATE bloco SET sigla = 'Conselho de Saúde', paleta = 8, cor = '#15803D' WHERE ordem = 8;
UPDATE bloco SET sigla = 'CIR RMC', paleta = 9, cor = '#A21CAF' WHERE ordem = 9;
UPDATE bloco SET sigla = 'ETP e TR', paleta = 10, cor = '#8B6B4A' WHERE ordem = 10;
UPDATE bloco SET sigla = 'Planejamento', paleta = 11, cor = '#1E3A8A' WHERE ordem = 11;
UPDATE bloco SET sigla = 'Interno / Equipe', paleta = 12, cor = '#64748B' WHERE ordem = 12;

INSERT INTO bloco (ordem, nome, sigla, descricao, cor, paleta, ativo) VALUES
(99, 'A classificar', 'A classificar', 'Demandas capturadas sem bloco. Ninguém é alocado aqui, então só o Diretor vê. A triagem move para o bloco definitivo.', '#6B7280', NULL, 1);

ALTER TABLE usuario_bloco
  ADD COLUMN responsavel TINYINT(1) NOT NULL DEFAULT 0 AFTER nivel;

ALTER TABLE usuario
  ADD COLUMN senha_alterada_em DATETIME NULL DEFAULT NULL AFTER senha_hash;

CREATE TABLE IF NOT EXISTS redefinicao_senha (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expira_em DATETIME NOT NULL,
  usado_em DATETIME NULL DEFAULT NULL,
  solicitado_por BIGINT UNSIGNED NULL DEFAULT NULL,
  ip VARCHAR(45) NULL DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_redefinicao_senha_token_hash (token_hash),
  KEY ix_redefinicao_senha_usuario_id (usuario_id),
  KEY ix_redefinicao_senha_solicitado_por (solicitado_por),
  CONSTRAINT fk_redefinicao_senha_usuario_id FOREIGN KEY (usuario_id) REFERENCES usuario (id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_redefinicao_senha_solicitado_por FOREIGN KEY (solicitado_por) REFERENCES usuario (id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE tentativa_login
  ADD COLUMN user_agent VARCHAR(255) NULL DEFAULT NULL AFTER ip;

ALTER TABLE delegacao
  ADD COLUMN resposta TEXT NULL AFTER observacao;

ALTER TABLE documento
  ADD COLUMN delegacao_id BIGINT UNSIGNED NULL DEFAULT NULL AFTER demanda_id,
  ADD KEY ix_documento_delegacao_id (delegacao_id),
  ADD CONSTRAINT fk_documento_delegacao_id FOREIGN KEY (delegacao_id) REFERENCES delegacao (id) ON DELETE SET NULL ON UPDATE CASCADE;

UPDATE configuracao
   SET valor = '7', descricao = 'Dias para o nível atenção do semáforo (D-7). Crítico a partir de D-3.'
 WHERE chave = 'dias_prazo_atencao';
```

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `12 teste(s), 0 falha(s)`

- [ ] **Step 5: Aplicar no banco de dev**

Run: `docker exec scda-web php database/migrar.php`
Expected:
```
aplicada: 011_ajustes_telas
1 migração(ões) aplicada(s).
```
Se falhar no meio: a DDL já executada não volta atrás. Desfaça à mão o que entrou (ex.: `ALTER TABLE bloco DROP COLUMN sigla, DROP COLUMN paleta;` pelo phpMyAdmin em http://localhost:8081), corrija o SQL e rode de novo.

- [ ] **Step 6: Commit**

```powershell
git add database/migrations/011_ajustes_telas.sql tests/MigracaoTest.php
git commit -m "feat: migração 011 com ajustes do design de telas"
```

---

### Task 4: Núcleo HTTP (Requisicao, Resposta, Roteador, View)

**Files:**
- Create: `app/Http/Requisicao.php`, `app/Http/Resposta.php`, `app/Http/Roteador.php`, `app/Http/View.php`, `app/views/erros/404.php`, `app/views/layout.php` (provisório)
- Test: `tests/HttpTest.php`

- [ ] **Step 1: Escrever os testes**

`tests/HttpTest.php`:
```php
<?php
declare(strict_types=1);

use Http\Requisicao;
use Http\Resposta;
use Http\Roteador;

final class ControllerFalso
{
    public function lista(Requisicao $req): Resposta
    {
        return new Resposta(200, 'lista q=' . ($req->query['q'] ?? ''));
    }

    public function ver(Requisicao $req, int $id): Resposta
    {
        return new Resposta(200, "id={$id}");
    }
}

function roteadorFalso(): Roteador
{
    return new Roteador([
        'GET /coisas' => [ControllerFalso::class, 'lista'],
        'GET /coisas/{id}' => [ControllerFalso::class, 'ver'],
    ]);
}

function test_http_rota_simples_com_query(): void
{
    $r = roteadorFalso()->despachar(new Requisicao('GET', '/coisas', ['q' => 'abc']));
    igual(200, $r->status);
    igual('lista q=abc', $r->corpo);
}

function test_http_parametro_numerico_vira_int(): void
{
    igual('id=42', roteadorFalso()->despachar(new Requisicao('GET', '/coisas/42'))->corpo);
}

function test_http_parametro_nao_numerico_e_404(): void
{
    igual(404, roteadorFalso()->despachar(new Requisicao('GET', '/coisas/abc'))->status);
}

function test_http_metodo_errado_e_404(): void
{
    igual(404, roteadorFalso()->despachar(new Requisicao('POST', '/coisas'))->status);
}

function test_http_404_usa_layout_em_portugues(): void
{
    $r = roteadorFalso()->despachar(new Requisicao('GET', '/nao-existe'));
    igual(404, $r->status);
    contem('Página não encontrada', $r->corpo);
    contem('lang="pt-BR"', $r->corpo);
}

function test_http_json_e_redirecionar(): void
{
    $j = Resposta::json(['ok' => true, 'acentuação' => 'sim']);
    igual('{"ok":true,"acentuação":"sim"}', $j->corpo);
    igual('application/json; charset=utf-8', $j->cabecalhos['Content-Type']);
    $r = Resposta::redirecionar('/');
    igual([302, '/'], [$r->status, $r->cabecalhos['Location']]);
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php http`
Expected: 6 FALHAS com `Class "Http\Roteador" not found` (ou `Http\Resposta`, no último). O `Error` é capturado por teste e o runner segue até o fim.

- [ ] **Step 3: Implementar `Requisicao`**

`app/Http/Requisicao.php`:
```php
<?php
declare(strict_types=1);

namespace Http;

final class Requisicao
{
    public function __construct(
        public readonly string $metodo,
        public readonly string $caminho,
        public readonly array $query = [],
        public readonly array $corpo = [],
        public readonly array $servidor = [],
    ) {
    }

    public static function doAmbiente(): self
    {
        $caminho = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            rtrim($caminho, '/') ?: '/',
            $_GET,
            $_POST,
            $_SERVER,
        );
    }
}
```

- [ ] **Step 4: Implementar `Resposta`**

`app/Http/Resposta.php`:
```php
<?php
declare(strict_types=1);

namespace Http;

final class Resposta
{
    public function __construct(
        public int $status = 200,
        public string $corpo = '',
        public array $cabecalhos = [],
    ) {
    }

    public static function html(string $corpo, int $status = 200): self
    {
        return new self($status, $corpo, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public static function json(array $dados, int $status = 200): self
    {
        return new self(
            $status,
            json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            ['Content-Type' => 'application/json; charset=utf-8'],
        );
    }

    public static function redirecionar(string $destino): self
    {
        return new self(302, '', ['Location' => $destino]);
    }

    public function enviar(): void
    {
        http_response_code($this->status);
        foreach ($this->cabecalhos as $nome => $valor) {
            header("{$nome}: {$valor}");
        }
        echo $this->corpo;
    }
}
```

- [ ] **Step 5: Implementar `View`, a página 404 e o layout provisório**

`app/Http/View.php`:
```php
<?php
declare(strict_types=1);

namespace Http;

final class View
{
    /** Renderiza app/views/{$modelo}.php com $dados como variáveis locais. */
    public static function render(string $modelo, array $dados = []): string
    {
        extract($dados, EXTR_SKIP);
        ob_start();
        require RAIZ . "/app/views/{$modelo}.php";
        return (string) ob_get_clean();
    }

    /** Página completa: o modelo dentro do layout. $ativo marca o destino da navegação. */
    public static function pagina(string $modelo, string $titulo, array $dados = [], string $ativo = ''): string
    {
        return self::render('layout', [
            'titulo' => $titulo,
            'ativo' => $ativo,
            'conteudo' => self::render($modelo, $dados),
        ]);
    }
}
```

`app/views/erros/404.php`:
```php
<h1>Página não encontrada</h1>
<p>O endereço não existe ou você não tem acesso a ele.</p>
<p><a href="/">Voltar para Hoje</a></p>
```

`app/views/layout.php` (provisório; a Task 6 substitui):
```php
<!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="utf-8"><title><?= e($titulo) ?> · SCDA</title></head>
<body><main id="conteudo"><?= $conteudo ?></main></body>
</html>
```

- [ ] **Step 6: Implementar `Roteador`**

`app/Http/Roteador.php`:
```php
<?php
declare(strict_types=1);

namespace Http;

final class Roteador
{
    /** @param array<string, array{0: class-string, 1: string}> $rotas  'GET /demandas/{id}' => [Classe::class, 'acao'] */
    public function __construct(private array $rotas)
    {
    }

    public function despachar(Requisicao $req): Resposta
    {
        foreach ($this->rotas as $padrao => [$classe, $acao]) {
            [$metodo, $caminho] = explode(' ', $padrao, 2);
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?<$1>\d+)', $caminho) . '$#';
            if ($metodo === $req->metodo && preg_match($regex, $req->caminho, $m)) {
                $parametros = array_map('intval', array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY));
                return (new $classe())->$acao($req, ...$parametros);
            }
        }
        return Resposta::html(View::pagina('erros/404', 'Página não encontrada'), 404);
    }
}
```

- [ ] **Step 7: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `18 teste(s), 0 falha(s)`

- [ ] **Step 8: Commit**

```powershell
git add app/Http app/views tests/HttpTest.php
git commit -m "feat: núcleo HTTP com roteador testável sem Apache"
```

---

### Task 5: Front controller, rotas e `/saude`

**Files:**
- Create: `app/rotas.php`, `app/Controllers/Inicio.php`, `app/views/inicio.php`, `public/index.php`, `public/.htaccess`
- Modify: `tests/HttpTest.php` (acrescentar ao fim)

- [ ] **Step 1: Acrescentar os testes**

No fim de `tests/HttpTest.php`:
```php
function roteadorReal(): Roteador
{
    return new Roteador(require RAIZ . '/app/rotas.php');
}

function test_us001_raiz_responde_pelo_front_controller(): void
{
    $r = roteadorReal()->despachar(new Requisicao('GET', '/'));
    igual(200, $r->status);
    contem('Hoje', $r->corpo);
}

function test_saude_confere_banco(): void
{
    $r = roteadorReal()->despachar(new Requisicao('GET', '/saude'));
    igual(200, $r->status);
    igual(['ok' => true], json_decode($r->corpo, true));
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php us001_raiz`
Expected: FAIL com `Failed opening required '/var/www/html/app/rotas.php'`

- [ ] **Step 3: Rotas e controller**

`app/rotas.php`:
```php
<?php
declare(strict_types=1);

// 'MÉTODO /caminho/{id}' => [Controller::class, 'acao']. {param} casa só dígitos e chega como int.
return [
    'GET /' => [Controllers\Inicio::class, 'index'],
    'GET /saude' => [Controllers\Inicio::class, 'saude'],
];
```

`app/Controllers/Inicio.php`:
```php
<?php
declare(strict_types=1);

namespace Controllers;

use Http\Requisicao;
use Http\Resposta;
use Http\View;

final class Inicio
{
    // ponytail: página provisória do shell; o Painel do Dia substitui no Sprint 3.
    public function index(Requisicao $req): Resposta
    {
        return Resposta::html(View::pagina('inicio', 'Hoje', [], 'hoje'));
    }

    public function saude(Requisicao $req): Resposta
    {
        try {
            db()->query('SELECT 1');
            return Resposta::json(['ok' => true]);
        } catch (\PDOException $erro) {
            error_log('saude: ' . $erro->getMessage());
            return Resposta::json(['ok' => false], 503);
        }
    }
}
```

`app/views/inicio.php` (provisória; a Task 6 acrescenta a amostra de tokens):
```php
<h1>Hoje</h1>
<p>O Painel do Dia chega no Sprint 3.</p>
```

- [ ] **Step 4: Front controller e .htaccess**

`public/index.php`:
```php
<?php
declare(strict_types=1);

use Http\Requisicao;
use Http\Resposta;
use Http\Roteador;

require dirname(__DIR__) . '/app/bootstrap.php';

try {
    $resposta = (new Roteador(require RAIZ . '/app/rotas.php'))->despachar(Requisicao::doAmbiente());
} catch (Throwable $erro) {
    error_log((string) $erro);
    $resposta = Resposta::html('<!DOCTYPE html><html lang="pt-BR"><meta charset="utf-8"><title>Erro · SCDA</title><h1>Erro interno</h1><p>Tente de novo. Se persistir, avise o Diretor.</p></html>', 500);
}
$resposta->enviar();
```

`public/.htaccess`:
```apache
Options -Indexes
AddType font/woff2 .woff2
AddType application/manifest+json .webmanifest

RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteRule ^ index.php [QSA,L]

<IfModule mod_headers.c>
  Header always set X-Content-Type-Options "nosniff"
  Header always set X-Frame-Options "DENY"
  Header always set Referrer-Policy "same-origin"
  Header always set Content-Security-Policy "default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; object-src 'none'; frame-ancestors 'none'; form-action 'self'; base-uri 'self'"
  Header always set Strict-Transport-Security "max-age=31536000" "expr=%{HTTPS} == 'on'"
</IfModule>
```

- [ ] **Step 5: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `20 teste(s), 0 falha(s)`

- [ ] **Step 6: Smoke pelo Apache (banco de dev)**

Run:
```powershell
docker exec scda-web curl -s -o /dev/null -w "%{http_code}\n" http://localhost/
docker exec scda-web curl -s http://localhost/saude
docker exec scda-web curl -s -o /dev/null -w "%{http_code}\n" http://localhost/nao-existe
docker exec scda-web curl -sI http://localhost/
```
Expected: `200`; `{"ok":true}`; `404`; cabeçalhos com `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY` e `Content-Security-Policy: default-src 'self'…`, **sem** `Strict-Transport-Security` (é HTTP).

- [ ] **Step 7: Conferir o log**

Run: `docker exec scda-web sh -c "test -f storage/logs/php.log && tail -n 20 storage/logs/php.log || echo sem-log"`
Expected: `sem-log`, ou nenhuma linha com `PHP Fatal`/`PHP Warning`.

- [ ] **Step 8: Commit**

```powershell
git add app/rotas.php app/Controllers app/views/inicio.php public/index.php public/.htaccess tests/HttpTest.php
git commit -m "feat: front controller, rotas e verificação de saúde"
```

---

### Task 6: Shell visual (fontes, tokens, navegação)

**Files:**
- Create: `public/assets/fonts/inter-latin.woff2`, `public/assets/fonts/space-grotesk-latin.woff2`, `public/assets/fonts/LICENSE.txt`, `public/assets/css/tokens.css`, `public/assets/css/app.css`
- Modify: `app/views/layout.php` (substituir inteiro), `app/views/inicio.php` (substituir inteiro), `tests/HttpTest.php` (acrescentar)

- [ ] **Step 1: Acrescentar o teste**

No fim de `tests/HttpTest.php`:
```php
function test_us075_shell_tem_cinco_destinos_e_captura(): void
{
    $html = roteadorReal()->despachar(new Requisicao('GET', '/'))->corpo;
    foreach (['Hoje', 'Demandas', 'Deleguei', 'Recebi', 'Blocos', 'Capturar'] as $rotulo) {
        contem(">{$rotulo}", $html);
    }
    contem('aria-current="page"', $html);
    contem('/assets/css/tokens.css', $html);
    contem('name="viewport"', $html);
    confere(!str_contains($html, 'style="'), 'CSP proíbe style inline');
}

function test_tokens_e_fontes_existem(): void
{
    foreach (['css/tokens.css', 'css/app.css', 'fonts/inter-latin.woff2', 'fonts/space-grotesk-latin.woff2'] as $arquivo) {
        confere(is_file(RAIZ . "/public/assets/{$arquivo}"), "falta public/assets/{$arquivo}");
    }
    igual('wOF2', substr((string) file_get_contents(RAIZ . '/public/assets/fonts/inter-latin.woff2'), 0, 4));
}
```

`>Capturar` casa com o texto do link `+ Capturar`? Não: o texto começa com `+`. Por isso o link do Step 6 usa `<span>` para o sinal: `<a class="capturar" …><span aria-hidden="true">+ </span>Capturar</a>`.

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php us075`
Expected: FAIL com `não contém '>Demandas'`

- [ ] **Step 3: Extrair as fontes do mockup (no Windows, Git Bash, na raiz do projeto)**

Elas já estão embutidas em `tela/`, com licença OFL preservada no cabeçalho do HTML. Nada é baixado.
```bash
python -I - "tela/SCDA · Sistema de Controle de Demandas e Atividades.html" public/assets/fonts <<'EOF'
import re,sys,json,base64,gzip,os
src,dest=sys.argv[1],sys.argv[2]; os.makedirs(dest,exist_ok=True)
s=open(src,encoding='utf8').read()
man=json.loads(re.search(r'<script type="__bundler/manifest">(.*?)</script>',s,re.S).group(1))
pag=gzip.decompress(base64.b64decode(next(iter(man.values()))['data'])).decode('utf8')
inner=json.loads(re.search(r'<script type="__bundler/manifest">(.*?)</script>',pag,re.S).group(1))
tpl=json.loads(re.search(r'<script type="__bundler/template">(.*?)</script>',pag,re.S).group(1))
for fam,uid in sorted(set(re.findall(r"font-family:\s*'([^']+)';[^}]*?src:\s*url\(\"([0-9a-f-]{36})\"\)",tpl,re.S))):
    v=inner[uid]; b=base64.b64decode(v['data']); b=gzip.decompress(b) if v.get('compressed') else b
    nome=fam.lower().replace(' ','-')+'-latin.woff2'; open(os.path.join(dest,nome),'wb').write(b); print(nome,len(b))
EOF
```
Expected:
```
inter-latin.woff2 48256
space-grotesk-latin.woff2 22288
```
Depois crie `public/assets/fonts/LICENSE.txt`:
```text
Inter (c) 2020 The Inter Project Authors (https://github.com/rsms/inter)
Space Grotesk (c) 2020 The Space Grotesk Project Authors (https://github.com/floriankarsten/space-grotesk)
Ambas sob a SIL Open Font License 1.1 — https://scripts.sil.org/OFL
Arquivos extraídos sem alteração dos mockups em tela/, que os obtiveram do Google Fonts.
```

- [ ] **Step 4: Tokens (valores do design; fonte: mockups em `tela/`)**

`public/assets/css/tokens.css`:
```css
@font-face { font-family: 'Inter'; font-style: normal; font-weight: 400 700; font-display: swap; src: url('/assets/fonts/inter-latin.woff2') format('woff2'); }
@font-face { font-family: 'Space Grotesk'; font-style: normal; font-weight: 500 700; font-display: swap; src: url('/assets/fonts/space-grotesk-latin.woff2') format('woff2'); }

:root {
  color-scheme: light;
  --fundo:#F3F5F7; --superficie:#FFFFFF; --trilho:#E3E8ED; --borda:#DDE2E7; --divisor:#E6EAEE;
  --texto:#142130; --texto-2:#2B3846; --texto-3:#3E4A57; --texto-sec:#4A5766; --texto-4:#5E6B79; --placeholder:#6B7785;
  --controle-borda:#7A8694; --campo-borda:#8A95A2; --desabilitado-fundo:#D5DBE1; --desabilitado-texto:#56636F;
  --neutro-fundo:#EEF1F4; --neutro-borda:#D5DBE1;
  --acao:#1D4E89; --acao-texto:#1D4E89; --acao-texto-hover:#163C6A; --acao-borda:#1D4E89;
  --inverso:#142130; --sobre-escuro:#FFFFFF;
  --info-fundo:#E8EEF6; --info-texto:#1F3550; --info-borda:#C5D3E6;
  --atencao-fundo:#FEF3C7; --atencao-texto:#854D0E; --atencao-borda:#F2D27A;
  --critico-fundo:#FFE4CC; --critico-texto:#9A3412; --critico-borda:#F5B385; --critico-forte:#C2410C;
  --atrasado:#B91C1C; --atrasado-texto:#B91C1C;
  --b1:#2563EB; --b2:#0891B2; --b3:#0F766E; --b4:#4D7C0F; --b5:#7C3AED; --b6:#DB2777;
  --b7:#4338CA; --b8:#15803D; --b9:#A21CAF; --b10:#8B6B4A; --b11:#1E3A8A; --b12:#64748B;
  --fonte-texto: 'Inter', system-ui, sans-serif;
  --fonte-titulo: 'Space Grotesk', 'Inter', system-ui, sans-serif;
  --raio: 10px; --raio-grande: 16px; --toque: 44px;
}

@media (prefers-color-scheme: dark) {
  :root {
    color-scheme: dark;
    --fundo:#0F161E; --superficie:#18212B; --trilho:#0A1016; --borda:#2B3643; --divisor:#253040;
    --texto:#E8EDF2; --texto-2:#D3DAE2; --texto-3:#BCC6D1; --texto-sec:#A9B4C0; --texto-4:#919DAA; --placeholder:#8592A0;
    --controle-borda:#7F8B98; --campo-borda:#6F7C8A; --desabilitado-fundo:#2A3440; --desabilitado-texto:#919DAA;
    --neutro-fundo:#232D38; --neutro-borda:#3A4654;
    --acao:#2F6DB5; --acao-texto:#8DB8F2; --acao-texto-hover:#B7D2F7; --acao-borda:#6E9DDB;
    --inverso:#5F6F84; --sobre-escuro:#FFFFFF;
    --info-fundo:#15263A; --info-texto:#C7D8EE; --info-borda:#2C4566;
    --atencao-fundo:#332709; --atencao-texto:#F4D47C; --atencao-borda:#6B5416;
    --critico-fundo:#3A2113; --critico-texto:#FDBA8C; --critico-borda:#7C4320; --critico-forte:#F0803C;
    --atrasado:#B42323; --atrasado-texto:#FF9B94;
    --b1:#6B9BF2; --b2:#2CB7D8; --b3:#2FB3A5; --b4:#8CBF45; --b5:#AE8CF6; --b6:#F06AA8;
    --b7:#9590F2; --b8:#4CC27A; --b9:#D56BDF; --b10:#C69C74; --b11:#7C9BE0; --b12:#9AA7BA;
  }
}

/* Paleta de blocos: classe .bloco-N com N = bloco.paleta; .bloco-0 = neutro ("A classificar"). */
.bloco-0 { --bloco: var(--texto-4); }
.bloco-1 { --bloco: var(--b1); }  .bloco-2 { --bloco: var(--b2); }  .bloco-3 { --bloco: var(--b3); }
.bloco-4 { --bloco: var(--b4); }  .bloco-5 { --bloco: var(--b5); }  .bloco-6 { --bloco: var(--b6); }
.bloco-7 { --bloco: var(--b7); }  .bloco-8 { --bloco: var(--b8); }  .bloco-9 { --bloco: var(--b9); }
.bloco-10 { --bloco: var(--b10); } .bloco-11 { --bloco: var(--b11); } .bloco-12 { --bloco: var(--b12); }

/* Semáforo: sempre com texto junto da cor. */
.sem { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 12.5px; font-weight: 600; border: 1px solid transparent; }
.sem-neutro    { background: var(--neutro-fundo); color: var(--texto-3); border-color: var(--neutro-borda); }
.sem-sem-prazo { background: var(--neutro-fundo); color: var(--texto-3); border: 1px dashed var(--controle-borda); }
.sem-atencao   { background: var(--atencao-fundo); color: var(--atencao-texto); border-color: var(--atencao-borda); }
.sem-critico   { background: var(--critico-fundo); color: var(--critico-texto); border-color: var(--critico-borda); }
.sem-atrasado  { background: var(--atrasado); color: #FFFFFF; }
```

- [ ] **Step 5: Estilos do shell (mobile-first; a partir de 1024 px, menu lateral)**

`public/assets/css/app.css`:
```css
*, *::before, *::after { box-sizing: border-box; }
html { -webkit-text-size-adjust: 100%; }
body { margin: 0; background: var(--fundo); color: var(--texto); font: 15px/1.5 var(--fonte-texto); }
h1, h2, h3 { font-family: var(--fonte-titulo); line-height: 1.2; margin: 0 0 12px; }
h1 { font-size: 30px; }
h2 { font-size: 20px; }
a { color: var(--acao-texto); }
a:hover { color: var(--acao-texto-hover); }
:focus-visible { outline: 3px solid var(--acao-borda); outline-offset: 2px; }

.pular { position: absolute; left: -9999px; }
.pular:focus { left: 8px; top: 8px; z-index: 10; background: var(--superficie); padding: 8px 12px; }

.conteudo { padding: 16px 16px 140px; max-width: 1100px; }
.cartao { background: var(--superficie); border: 1px solid var(--borda); border-radius: var(--raio-grande); padding: 16px; margin-bottom: 16px; }
.texto-sec { color: var(--texto-sec); }
.amostra { display: flex; flex-wrap: wrap; gap: 8px; list-style: none; padding: 0; margin: 0; }
.chip-bloco { display: inline-flex; align-items: center; gap: 6px; font-size: 13px; color: var(--texto-2); }
.chip-bloco::before { content: ''; width: 10px; height: 10px; border-radius: 50%; background: var(--bloco); }

/* Navegação: barra inferior no celular */
.nav { position: fixed; inset: auto 0 0 0; background: var(--superficie); border-top: 1px solid var(--borda); z-index: 5; }
.nav ul { display: grid; grid-template-columns: repeat(5, 1fr); list-style: none; margin: 0; padding: 0; }
.nav ul a { display: flex; align-items: center; justify-content: center; min-height: 56px; font-size: 12.5px; font-weight: 600; color: var(--texto-sec); text-decoration: none; }
.nav ul a[aria-current="page"] { color: var(--acao-texto); box-shadow: inset 0 3px 0 var(--acao); }
.nav-marca { display: none; }
.capturar { position: fixed; right: 16px; bottom: 72px; min-height: 52px; padding: 0 20px; display: inline-flex; align-items: center;
  border-radius: 999px; background: var(--acao); color: var(--sobre-escuro); font-weight: 700; text-decoration: none; box-shadow: 0 4px 14px rgb(0 0 0 / .25); }
.capturar:hover { color: var(--sobre-escuro); }

/* Desktop: menu lateral fixo */
@media (min-width: 1024px) {
  .shell { display: grid; grid-template-columns: 240px 1fr; min-height: 100vh; }
  .nav { position: sticky; top: 0; height: 100vh; border-top: 0; border-right: 1px solid var(--borda); padding: 20px 12px; display: flex; flex-direction: column; gap: 16px; }
  .nav-marca { display: block; font: 700 22px var(--fonte-titulo); color: var(--texto); text-decoration: none; padding: 0 8px; }
  .capturar { position: static; justify-content: center; box-shadow: none; }
  .nav ul { display: flex; flex-direction: column; gap: 2px; }
  .nav ul a { justify-content: flex-start; min-height: var(--toque); padding: 0 12px; border-radius: var(--raio); font-size: 14.5px; }
  .nav ul a[aria-current="page"] { background: var(--info-fundo); box-shadow: none; }
  .conteudo { padding: 32px 40px; }
}
```

- [ ] **Step 6: Layout definitivo**

`app/views/layout.php`:
```php
<?php
/** @var string $titulo @var string $conteudo @var string $ativo */
$destinos = [
    'hoje' => ['/', 'Hoje'],
    'demandas' => ['/demandas', 'Demandas'],
    'deleguei' => ['/deleguei', 'Deleguei'],
    'recebi' => ['/recebi', 'Recebi'],
    'blocos' => ['/blocos', 'Blocos'],
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title><?= e($titulo) ?> · SCDA</title>
<link rel="stylesheet" href="/assets/css/tokens.css">
<link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<a class="pular" href="#conteudo">Pular para o conteúdo</a>
<div class="shell">
  <nav class="nav" aria-label="Navegação principal">
    <a class="nav-marca" href="/">SCDA</a>
    <a class="capturar" href="/demandas/nova"><span aria-hidden="true">+ </span>Capturar</a>
    <ul>
      <?php foreach ($destinos as $chave => [$href, $rotulo]): ?>
        <li><a href="<?= e($href) ?>"<?= $chave === $ativo ? ' aria-current="page"' : '' ?>><?= e($rotulo) ?></a></li>
      <?php endforeach ?>
    </ul>
  </nav>
  <main id="conteudo" class="conteudo"><?= $conteudo ?></main>
</div>
</body>
</html>
```
`$conteudo` sai sem `e()` porque já é HTML renderizado por um template que escapa seus próprios dados.

- [ ] **Step 7: Página provisória com amostra de tokens (para o teste manual de cor e contraste)**

`app/views/inicio.php`:
```php
<h1>Hoje</h1>
<p class="texto-sec">O Painel do Dia chega no Sprint 3. Esta página valida navegação, fontes e temas.</p>

<section class="cartao" aria-labelledby="t-sem">
  <h2 id="t-sem">Semáforo de prazo</h2>
  <ul class="amostra">
    <li><span class="sem sem-neutro">D-12 · 09/12</span></li>
    <li><span class="sem sem-sem-prazo">Sem prazo</span></li>
    <li><span class="sem sem-atencao">D-5 · 02/12</span></li>
    <li><span class="sem sem-critico">Hoje</span></li>
    <li><span class="sem sem-atrasado">Atrasada 1 dia</span></li>
  </ul>
</section>

<section class="cartao" aria-labelledby="t-blocos">
  <h2 id="t-blocos">Cores dos blocos</h2>
  <ul class="amostra">
    <?php for ($n = 0; $n <= 12; $n++): ?>
      <li class="chip-bloco bloco-<?= $n ?>">paleta <?= $n ?></li>
    <?php endfor ?>
  </ul>
</section>
```

- [ ] **Step 8: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `22 teste(s), 0 falha(s)`

- [ ] **Step 9: Verificação visual (Browser pane)**

1. `navigate` para `http://localhost:8083/`.
2. `resize_window` com width 360 e height 800, `colorScheme: light`. Tire o `screenshot` e confira:
   - barra inferior com 5 destinos;
   - botão "+ Capturar" visível sem rolar;
   - sem rolagem horizontal (`javascript_tool`: `document.documentElement.scrollWidth <= 360`, que deve dar `true`);
   - títulos em Space Grotesk (`getComputedStyle(document.querySelector('h1')).fontFamily` começa com `"Space Grotesk"`).
3. Repita com `colorScheme: dark`.
4. `resize_window` com `preset: desktop`, nos temas claro e escuro: menu lateral à esquerda, "Hoje" destacado.
5. `read_console_messages` com `onlyErrors: true` deve vir vazio, sem violação de CSP.
6. Ao terminar, volte com `resize_window` no `preset: desktop`.

- [ ] **Step 10: Commit**

```powershell
git add public/assets app/views/layout.php app/views/inicio.php tests/HttpTest.php
git commit -m "feat: shell visual com tokens do design, fontes locais e navegação"
```

---

### Task 7: Registro, documentação e fechamento

**Files:**
- Create: `docs/testes/sprint-0.md`
- Modify: `CLAUDE.md`

- [ ] **Step 1: Registro manual**

Crie `docs/testes/sprint-0.md` preenchendo **Resultado** e **Data** com o que foi observado na Task 6, Step 9, e na Task 5, Step 6:
```markdown
# Sprint 0 — registro de testes

Saída de `docker exec scda-web php tests/run.php`: <cole a última linha> em <data>

| História | Critério | Como verifiquei | Resultado | Data |
|---|---|---|---|---|
| US-001 | raiz responde pelo front controller | `curl` no container: 200 | | |
| US-001 | .env fora do git e lido no servidor | `git check-ignore .env` + `test_us001_env_le_arquivo_env` | | |
| US-001 | deploy rsync em homologação | **adiado para o S8** (homologação = Docker local) | adiado | 28/11/2026 |
| US-002 | migração idempotente e registrada | `test_us002_*` | | |
| US-058 | documento_indice com FULLTEXT | `test_us058_*` | | |
| US-075 | shell a 360 px, claro | screenshot no Browser pane | | |
| US-075 | shell a 360 px, escuro | screenshot no Browser pane | | |
| US-075 | desktop 1.440 px, claro e escuro | screenshot no Browser pane | | |
| RNF-01 | cabeçalhos de segurança | `curl -sI` | | |
| RNF-11 | foco visível com 3 px | Tab pela navegação | | |
```

- [ ] **Step 2: CLAUDE.md**

Em `CLAUDE.md`, logo depois do bloco de comando do `migrar.php`, acrescente:
````markdown
```powershell
docker exec scda-web php tests/run.php          # testes: recria scda_test, migra e roda tudo (filtro opcional: ... run.php us011)
```

Antes de planejar ou implementar, use a skill `scda-dev` (`.claude/skills/scda-dev/SKILL.md`): ela traz a ordem de leitura, os comandos, o padrão de teste e o DoD. Roadmap: `docs/superpowers/plans/2026-11-28-roadmap-fase1.md`.
````
Na seção "Estado atual", troque `a aplicação ainda não começou (`public/` vazio)` por `Sprint 0 concluído: bootstrap, roteador, runner de testes, migração 011 e shell visual`.

- [ ] **Step 3: Rodada final**

Run: `docker exec scda-web php tests/run.php`
Expected: `22 teste(s), 0 falha(s)`

- [ ] **Step 4: Commit**

```powershell
git add docs/testes/sprint-0.md CLAUDE.md
git commit -m "docs: registro de testes do Sprint 0 e comandos no CLAUDE.md"
```

- [ ] **Step 5: Integrar a branch**

Use `superpowers:finishing-a-development-branch`. A opção esperada é o merge em `main` e o push, mas só com a confirmação do PO.

---

## Auto-revisão (feita ao escrever)

- **Cobertura:**
  - US-001: Tasks 1 e 5 (rsync adiado e registrado).
  - US-002: Task 2.
  - Migração 011 ↔ `docs/analise_telas.md` §5: todas as 9 linhas, mais `paleta`.
  - US-058: Task 2.
  - Shell da US-075: Task 6.
  - Tokens, fontes e CSP: Task 6 e `.htaccess`.
- **Nomes conferidos entre tarefas:** `migrar(PDO, string)`, `conectar(?string)`, `db()`, `env()`, `e()`, `Http\Requisicao(metodo, caminho, query, corpo, servidor)`, `Http\Resposta::{html,json,redirecionar}`, `Http\View::{render,pagina}`, `Http\Roteador::despachar`, `roteadorReal()`, `roteadorFalso()`, `colunaExiste()`.
- **Contagem de testes:**

  | Após a Task | Testes acumulados |
  |---|---|
  | 1 | 4 |
  | 2 | 8 |
  | 3 | 12 |
  | 4 | 18 |
  | 5 | 20 |
  | 6 | 22 |
- **Armadilha conhecida:** o runner carrega todos os `*Test.php` antes de rodar. Uma classe inexistente referenciada em tempo de carga, como `use` de classe ainda não criada, não quebra nada. Já `new Classe()` quebra, mas só dentro do teste que a usa.
