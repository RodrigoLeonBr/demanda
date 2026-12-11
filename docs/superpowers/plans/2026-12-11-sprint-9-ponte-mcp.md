# Sprint 9 — Ponte MCP com OAuth: plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. Leia antes a skill `scda-dev` e a spec `docs/superpowers/specs/2026-12-11-ponte-mcp-design.md`.

**Goal:** O Claude (celular, web, Desktop, Code) opera demandas do SCDA por MCP, autenticado por OAuth 2.1 com o login do próprio SCDA, agindo como o usuário que autorizou.

**Architecture:** O SCDA vira servidor OAuth (`/oauth/autorizar`, `/oauth/token`, metadados em `/.well-known/*`) e servidor MCP (`POST /mcp`, JSON-RPC sem estado, resposta `application/json`). `Services\OAuth` cuida de códigos e tokens (só hash SHA-256 no banco). `Services\Mcp` despacha o JSON-RPC e chama as ferramentas de `app/config/mcp_ferramentas.php`, que só repassam para os Services existentes com o `$usuario` dono do token. Escritas pela ponte gravam `movimentacao.origem = 'mcp'`.

**Tech Stack:** PHP 8.3 no container `scda-web`, PDO/MariaDB local (MySQL 8 em produção). Sem Composer, sem biblioteca OAuth/JWT: tokens opacos aleatórios.

**Fora deste plano:** registro dinâmico de cliente (DCR), CIMD, SSE, resources/prompts MCP, anexos pela ponte, teste no claude.ai/celular (só depois do deploy HTTPS).

## Global Constraints

- PHP só no container: `docker exec scda-web php ...`. Nunca o PHP do Windows.
- Prepared statements sempre. Sem `PDO::exec`.
- Regra de negócio só nos Services existentes. As ferramentas MCP validam formato e repassam.
- Não editar migração aplicada. A desta sprint é `015_oauth_mcp.sql` (013 e 014 já existem).
- O executor de migração divide por `;` no fim da linha: nada de `;` no fim de linha dentro de string.
- `APP_URL` (já em `.env.example`) é a base pública: `http://localhost:8083` local, `https://radl.com.br/demanda` produção.
- Não commitar `.env`, `.cursor/`, `.superpowers/`, `.impeccable/`, `storage/`, `nul`.
- Branch `sprint-9-ponte-mcp` (já criada, com a spec commitada).
- Strings de UI e mensagens em pt-BR.

Partida: `198 teste(s), 0 falha(s)`.

Comando de teste: `docker exec scda-web php tests/run.php [filtro]`.

## Mapa de arquivos

| Arquivo | Ação | Papel |
|---|---|---|
| `database/migrations/015_oauth_mcp.sql` | criar | tabelas OAuth, `mcp_log`, `movimentacao.origem`, seed de clientes |
| `public/.htaccess` | alterar | repassar `Authorization` ao PHP |
| `app/Services/Auditoria.php` | alterar | `public static ?string $origem` gravado em `movimentacao.origem` |
| `app/Services/OAuth.php` | criar | metadados, pedido, código, PKCE, tokens, Bearer, conexões |
| `app/Controllers/OAuth.php` | criar | well-known, autorizar, token, conexões |
| `app/views/oauth_autorizar.php` | criar | consentimento |
| `app/views/oauth_voltar.php` | criar | página que devolve ao cliente (header `Refresh`) |
| `app/views/conexoes.php` | criar | lista e revogação |
| `app/Controllers/Sessao.php` | alterar | depois do login, voltar à autorização OAuth pendente |
| `app/Services/Mcp.php` | criar | JSON-RPC, versão, auth, taxa, log, `tools/call` |
| `app/Controllers/Mcp.php` | criar | `POST /mcp` |
| `app/config/mcp_ferramentas.php` | criar | definição das ferramentas |
| `app/Services/Subtarefas.php` | alterar | `daDemanda()` público (sai do controller) |
| `app/Controllers/Demandas.php` | alterar | usa `Subtarefas::daDemanda()` |
| `app/Services/Reunioes.php` | alterar | `porId()` público com visibilidade |
| `app/Services/Retencao.php` | alterar | expurgo de `mcp_log`, `oauth_codigo`, `oauth_token` |
| `app/views/demandas_detalhe.php` | alterar | "via Claude" na linha do tempo |
| `app/views/layout.php` | alterar | link "Conexões" no rodapé da navegação |
| `app/rotas.php` | alterar | rotas novas |
| `tests/OAuthTest.php`, `tests/McpTest.php`, `tests/McpFerramentasTest.php` | criar | testes |
| `docs/testes/sprint-9.md` | criar | registro |

---

### Task 1: Migração 015, Authorization no Apache, origem na auditoria

**Files:**
- Create: `database/migrations/015_oauth_mcp.sql`
- Modify: `public/.htaccess`
- Modify: `app/Services/Auditoria.php:8-28`
- Test: `tests/OAuthTest.php`

- [ ] **Step 1: Escrever os testes que falham**

`tests/OAuthTest.php`:

```php
<?php
declare(strict_types=1);

function test_m015_tabelas_e_seed(): void
{
    foreach (['oauth_cliente', 'oauth_codigo', 'oauth_token', 'mcp_log'] as $tabela) {
        $st = db()->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
        $st->execute([$tabela]);
        igual(1, (int) $st->fetchColumn(), $tabela);
    }
    $ids = db()->query('SELECT client_id FROM oauth_cliente ORDER BY client_id')->fetchAll(PDO::FETCH_COLUMN);
    igual(['claude-ai', 'claude-code'], $ids);
}

function test_auditoria_grava_origem(): void
{
    Services\Auditoria::$origem = 'mcp';
    try {
        Services\Auditoria::registrar('demanda', 999001, 'titulo', null, 'x', null, '127.0.0.1');
    } finally {
        Services\Auditoria::$origem = null;
    }
    Services\Auditoria::registrar('demanda', 999001, 'descricao', null, 'y', null, '127.0.0.1');
    $st = db()->prepare('SELECT campo, origem FROM movimentacao WHERE entidade_id = 999001 ORDER BY id');
    $st->execute();
    $linhas = $st->fetchAll();
    igual('mcp', $linhas[0]['origem']);
    igual(null, $linhas[1]['origem']);
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php m015` → FALHA (tabela não existe).

- [ ] **Step 3: Criar a migração**

`database/migrations/015_oauth_mcp.sql`:

```sql
-- Sprint 9: ponte MCP com OAuth 2.1. Clientes pré-cadastrados (sem DCR).
-- Códigos e tokens guardados só como SHA-256. redirect_uris separadas por espaço.
-- oauth_token.codigo_id agrupa a família de tokens de uma autorização (reuso de código ou refresh revoga a família).
CREATE TABLE IF NOT EXISTS oauth_cliente (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id VARCHAR(100) NOT NULL,
  nome VARCHAR(100) NOT NULL,
  redirect_uris TEXT NOT NULL,
  ativo TINYINT(1) NOT NULL DEFAULT 1,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_oauth_cliente_client_id (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS oauth_codigo (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo_hash CHAR(64) NOT NULL,
  cliente_id BIGINT UNSIGNED NOT NULL,
  usuario_id BIGINT UNSIGNED NOT NULL,
  redirect_uri VARCHAR(500) NOT NULL,
  escopo VARCHAR(50) NOT NULL,
  code_challenge VARCHAR(128) NOT NULL,
  expira_em DATETIME NOT NULL,
  usado_em DATETIME NULL DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_oauth_codigo_hash (codigo_hash),
  CONSTRAINT fk_oauth_codigo_cliente_id FOREIGN KEY (cliente_id) REFERENCES oauth_cliente (id),
  CONSTRAINT fk_oauth_codigo_usuario_id FOREIGN KEY (usuario_id) REFERENCES usuario (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS oauth_token (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo_id BIGINT UNSIGNED NULL DEFAULT NULL,
  cliente_id BIGINT UNSIGNED NOT NULL,
  usuario_id BIGINT UNSIGNED NOT NULL,
  escopo VARCHAR(50) NOT NULL,
  access_hash CHAR(64) NOT NULL,
  access_expira_em DATETIME NOT NULL,
  refresh_hash CHAR(64) NOT NULL,
  refresh_expira_em DATETIME NOT NULL,
  trocado_em DATETIME NULL DEFAULT NULL,
  revogado_em DATETIME NULL DEFAULT NULL,
  ultimo_uso_em DATETIME NULL DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_oauth_token_access (access_hash),
  UNIQUE KEY uq_oauth_token_refresh (refresh_hash),
  KEY ix_oauth_token_codigo_id (codigo_id),
  KEY ix_oauth_token_usuario_id (usuario_id),
  CONSTRAINT fk_oauth_token_cliente_id FOREIGN KEY (cliente_id) REFERENCES oauth_cliente (id),
  CONSTRAINT fk_oauth_token_usuario_id FOREIGN KEY (usuario_id) REFERENCES usuario (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mcp_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  token_id BIGINT UNSIGNED NULL DEFAULT NULL,
  usuario_id BIGINT UNSIGNED NULL DEFAULT NULL,
  metodo VARCHAR(60) NOT NULL,
  ferramenta VARCHAR(60) NULL DEFAULT NULL,
  ok TINYINT(1) NOT NULL DEFAULT 1,
  versao_protocolo VARCHAR(20) NULL DEFAULT NULL,
  ip VARCHAR(45) NULL DEFAULT NULL,
  criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_mcp_log_token_criado (token_id, criado_em),
  KEY ix_mcp_log_criado_em (criado_em)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE movimentacao ADD COLUMN origem VARCHAR(10) NULL DEFAULT NULL AFTER ip;

INSERT INTO oauth_cliente (client_id, nome, redirect_uris) VALUES
  ('claude-ai', 'Claude', 'https://claude.ai/api/mcp/auth_callback'),
  ('claude-code', 'Claude Code', 'http://localhost http://127.0.0.1');
```

- [ ] **Step 4: Auditoria grava origem**

Em `app/Services/Auditoria.php`, dentro da classe, antes de `registrar`:

```php
    /** 'mcp' enquanto a ponte executa uma ferramenta; null = tela. Services\Mcp liga e desliga. */
    public static ?string $origem = null;
```

E o INSERT de `registrar` passa a:

```php
        db()->prepare(
            'INSERT INTO movimentacao (entidade, entidade_id, campo, valor_anterior, valor_novo, usuario_id, ip, origem) VALUES (?,?,?,?,?,?,?,?)'
        )->execute([
            $entidade,
            $entidadeId,
            $campo,
            $antes,
            $depois,
            $usuarioId,
            $ip !== '' ? $ip : null,
            self::$origem,
        ]);
```

- [ ] **Step 5: Authorization chega ao PHP**

Em `public/.htaccess`, logo depois de `RewriteEngine On`:

```apache
# Bearer do /mcp: Apache/CGI não repassa Authorization ao PHP por padrão.
RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]
```

- [ ] **Step 6: Aplicar e rodar**

Run: `docker exec scda-web php database/migrar.php` → aplica `015_oauth_mcp.sql`.
Run: `docker exec scda-web php tests/run.php` → `200 teste(s), 0 falha(s)`.

- [ ] **Step 7: Commit**

```bash
git add database/migrations/015_oauth_mcp.sql public/.htaccess app/Services/Auditoria.php tests/OAuthTest.php
git commit -m "feat: migração 015 (OAuth/MCP) e origem na movimentação"
```

---

### Task 2: `Services\OAuth`

**Files:**
- Create: `app/Services/OAuth.php`
- Test: `tests/OAuthTest.php` (acrescentar)

Interface pública (usada pelas Tasks 3, 4 e 7):

```php
OAuth::base(): string
OAuth::metadadosRecurso(): array
OAuth::metadadosServidor(): array
OAuth::validarPedido(array $q): array          // {cliente, redirect_uri, escopo_pedido, code_challenge, state}; lança InvalidArgumentException
OAuth::escopoPara(array $usuario, string $pedido): string
OAuth::emitirCodigo(array $pedido, array $usuario): string
OAuth::trocar(array $corpo): array             // resposta do /oauth/token; lança InvalidArgumentException com o código de erro OAuth
OAuth::emitirToken(int $clienteId, int $usuarioId, string $escopo, ?int $codigoId): array
OAuth::doBearer(string $authorization): ?array // {usuario, token_id, escopo: list<string>}
OAuth::conexoes(array $usuario): array
OAuth::revogar(int $tokenId, array $usuario): void
```

- [ ] **Step 1: Testes que falham** (acrescentar em `tests/OAuthTest.php`)

```php
function oauthVerifier(): array
{
    $verifier = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
    $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    return [$verifier, $challenge];
}

function oauthPedido(string $challenge, string $redirect = 'https://claude.ai/api/mcp/auth_callback', string $cliente = 'claude-ai'): array
{
    return [
        'response_type' => 'code',
        'client_id' => $cliente,
        'redirect_uri' => $redirect,
        'code_challenge' => $challenge,
        'code_challenge_method' => 'S256',
        'state' => 'st-1',
        'scope' => '',
    ];
}

function oauthTokenPorFluxo(int $uid, string $papel = 'servidor'): array
{
    [$v, $c] = oauthVerifier();
    $codigo = Services\OAuth::emitirCodigo(Services\OAuth::validarPedido(oauthPedido($c)), ['id' => $uid, 'papel' => $papel]);

    return Services\OAuth::trocar([
        'grant_type' => 'authorization_code', 'code' => $codigo, 'client_id' => 'claude-ai',
        'redirect_uri' => 'https://claude.ai/api/mcp/auth_callback', 'code_verifier' => $v,
    ]);
}

function test_oauth_pedido_recusa_redirect_fora_da_lista(): void
{
    [, $c] = oauthVerifier();
    try {
        Services\OAuth::validarPedido(oauthPedido($c, 'https://evil.example/cb'));
        confere(false, 'devia recusar');
    } catch (InvalidArgumentException $e) {
        contem('redirect_uri', $e->getMessage());
    }
}

function test_oauth_pedido_aceita_loopback_com_porta(): void
{
    [, $c] = oauthVerifier();
    $p = Services\OAuth::validarPedido(oauthPedido($c, 'http://localhost:53219/callback', 'claude-code'));
    igual('http://localhost:53219/callback', $p['redirect_uri']);
}

function test_oauth_pedido_recusa_plain(): void
{
    [, $c] = oauthVerifier();
    $q = oauthPedido($c);
    $q['code_challenge_method'] = 'plain';
    try {
        Services\OAuth::validarPedido($q);
        confere(false, 'devia recusar');
    } catch (InvalidArgumentException $e) {
        contem('S256', $e->getMessage());
    }
}

function test_oauth_consulta_so_le(): void
{
    igual('ler', Services\OAuth::escopoPara(['papel' => 'consulta'], 'ler escrever'));
    igual('ler escrever', Services\OAuth::escopoPara(['papel' => 'servidor'], ''));
    igual('ler', Services\OAuth::escopoPara(['papel' => 'diretor'], 'ler'));
}

function test_oauth_fluxo_completo_e_codigo_unico(): void
{
    $uid = criarUsuario('oauth-fluxo@test.com', 'servidor');
    [$v, $c] = oauthVerifier();
    $pedido = Services\OAuth::validarPedido(oauthPedido($c));
    $codigo = Services\OAuth::emitirCodigo($pedido, ['id' => $uid, 'papel' => 'servidor']);
    $corpo = [
        'grant_type' => 'authorization_code',
        'code' => $codigo,
        'redirect_uri' => 'https://claude.ai/api/mcp/auth_callback',
        'client_id' => 'claude-ai',
        'code_verifier' => $v,
    ];
    $t = Services\OAuth::trocar($corpo);
    igual('Bearer', $t['token_type']);
    igual(3600, $t['expires_in']);
    $ctx = Services\OAuth::doBearer('Bearer ' . $t['access_token']);
    igual($uid, (int) $ctx['usuario']['id']);
    igual(['ler', 'escrever'], $ctx['escopo']);

    try {
        Services\OAuth::trocar($corpo);
        confere(false, 'código reusado');
    } catch (InvalidArgumentException $e) {
        igual('invalid_grant', $e->getMessage());
    }
    igual(null, Services\OAuth::doBearer('Bearer ' . $t['access_token']), 'reuso revoga a família');
}

function test_oauth_pkce_errado(): void
{
    $uid = criarUsuario('oauth-pkce@test.com', 'servidor');
    [, $c] = oauthVerifier();
    [$outro] = oauthVerifier();
    $codigo = Services\OAuth::emitirCodigo(Services\OAuth::validarPedido(oauthPedido($c)), ['id' => $uid, 'papel' => 'servidor']);
    try {
        Services\OAuth::trocar([
            'grant_type' => 'authorization_code', 'code' => $codigo, 'client_id' => 'claude-ai',
            'redirect_uri' => 'https://claude.ai/api/mcp/auth_callback', 'code_verifier' => $outro,
        ]);
        confere(false, 'PKCE errado');
    } catch (InvalidArgumentException $e) {
        igual('invalid_grant', $e->getMessage());
    }
}

function test_oauth_codigo_expirado(): void
{
    $uid = criarUsuario('oauth-exp@test.com', 'servidor');
    [$v, $c] = oauthVerifier();
    $codigo = Services\OAuth::emitirCodigo(Services\OAuth::validarPedido(oauthPedido($c)), ['id' => $uid, 'papel' => 'servidor']);
    db()->prepare('UPDATE oauth_codigo SET expira_em = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE codigo_hash = ?')
        ->execute([hash('sha256', $codigo)]);
    try {
        Services\OAuth::trocar([
            'grant_type' => 'authorization_code', 'code' => $codigo, 'client_id' => 'claude-ai',
            'redirect_uri' => 'https://claude.ai/api/mcp/auth_callback', 'code_verifier' => $v,
        ]);
        confere(false, 'expirado');
    } catch (InvalidArgumentException $e) {
        igual('invalid_grant', $e->getMessage());
    }
}

function test_oauth_refresh_rotaciona_e_reuso_revoga(): void
{
    $uid = criarUsuario('oauth-refresh@test.com', 'servidor');
    $t1 = oauthTokenPorFluxo($uid);
    $t2 = Services\OAuth::trocar(['grant_type' => 'refresh_token', 'refresh_token' => $t1['refresh_token'], 'client_id' => 'claude-ai']);
    confere($t2['refresh_token'] !== $t1['refresh_token'], 'refresh novo');
    igual(null, Services\OAuth::doBearer('Bearer ' . $t1['access_token']), 'access antigo morre');
    confere(Services\OAuth::doBearer('Bearer ' . $t2['access_token']) !== null, 'access novo vale');

    try {
        Services\OAuth::trocar(['grant_type' => 'refresh_token', 'refresh_token' => $t1['refresh_token'], 'client_id' => 'claude-ai']);
        confere(false, 'refresh reusado');
    } catch (InvalidArgumentException $e) {
        igual('invalid_grant', $e->getMessage());
    }
    igual(null, Services\OAuth::doBearer('Bearer ' . $t2['access_token']), 'reuso revoga a família');
}

function test_oauth_bearer_recusa_inativo_e_senha_trocada(): void
{
    $uid = criarUsuario('oauth-inativo@test.com', 'servidor');
    $cliente = (int) db()->query("SELECT id FROM oauth_cliente WHERE client_id = 'claude-ai'")->fetchColumn();
    $t = Services\OAuth::emitirToken($cliente, $uid, 'ler', null);
    db()->prepare('UPDATE usuario SET senha_alterada_em = DATE_ADD(NOW(), INTERVAL 1 MINUTE) WHERE id = ?')->execute([$uid]);
    igual(null, Services\OAuth::doBearer('Bearer ' . $t['access_token']), 'senha trocada');
    db()->prepare('UPDATE usuario SET senha_alterada_em = NULL, ativo = 0 WHERE id = ?')->execute([$uid]);
    igual(null, Services\OAuth::doBearer('Bearer ' . $t['access_token']), 'inativo');
}

function test_oauth_revogar_e_conexoes(): void
{
    $dono = criarUsuario('oauth-dono@test.com', 'servidor');
    $outro = criarUsuario('oauth-outro@test.com', 'servidor');
    $cliente = (int) db()->query("SELECT id FROM oauth_cliente WHERE client_id = 'claude-ai'")->fetchColumn();
    $t = Services\OAuth::emitirToken($cliente, $dono, 'ler', null);
    $lista = Services\OAuth::conexoes(['id' => $dono, 'papel' => 'servidor']);
    igual(1, count($lista));
    igual([], Services\OAuth::conexoes(['id' => $outro, 'papel' => 'servidor']));
    try {
        Services\OAuth::revogar((int) $lista[0]['id'], ['id' => $outro, 'papel' => 'servidor']);
        confere(false, 'outro não revoga');
    } catch (InvalidArgumentException $e) {
        contem('não encontrada', $e->getMessage());
    }
    Services\OAuth::revogar((int) $lista[0]['id'], ['id' => $dono, 'papel' => 'servidor']);
    igual(null, Services\OAuth::doBearer('Bearer ' . $t['access_token']));
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php oauth` → FALHA (classe `Services\OAuth` não existe).

- [ ] **Step 3: Implementar `app/Services/OAuth.php`**

```php
<?php
declare(strict_types=1);

namespace Services;

final class OAuth
{
    public const ESCOPOS = ['ler', 'escrever'];
    private const CODIGO_SEG = 600;
    private const ACCESS_SEG = 3600;
    private const REFRESH_DIAS = 30;

    public static function base(): string
    {
        return rtrim((string) env('APP_URL', ''), '/');
    }

    /** RFC 9728. */
    public static function metadadosRecurso(): array
    {
        return [
            'resource' => self::base() . '/mcp',
            'authorization_servers' => [self::base()],
            'scopes_supported' => self::ESCOPOS,
            'bearer_methods_supported' => ['header'],
        ];
    }

    /** RFC 8414 / OIDC discovery: mesmo conteúdo nas duas URLs. */
    public static function metadadosServidor(): array
    {
        $b = self::base();

        return [
            'issuer' => $b,
            'authorization_endpoint' => $b . '/oauth/autorizar',
            'token_endpoint' => $b . '/oauth/token',
            'response_types_supported' => ['code'],
            'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'code_challenge_methods_supported' => ['S256'],
            'token_endpoint_auth_methods_supported' => ['none'],
            'scopes_supported' => self::ESCOPOS,
        ];
    }

    /** @return array{cliente:array, redirect_uri:string, escopo_pedido:string, code_challenge:string, state:string} */
    public static function validarPedido(array $q): array
    {
        $cliente = self::cliente((string) ($q['client_id'] ?? ''));
        if ($cliente === null) {
            throw new \InvalidArgumentException('Cliente desconhecido.');
        }
        $redirect = (string) ($q['redirect_uri'] ?? '');
        if (!self::redirectPermitido($redirect, (string) $cliente['redirect_uris'])) {
            throw new \InvalidArgumentException('redirect_uri não autorizada para este cliente.');
        }
        if (($q['response_type'] ?? '') !== 'code') {
            throw new \InvalidArgumentException('response_type deve ser code.');
        }
        if (($q['code_challenge_method'] ?? '') !== 'S256') {
            throw new \InvalidArgumentException('PKCE obrigatório com S256.');
        }
        $challenge = (string) ($q['code_challenge'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_-]{43,128}$/', $challenge)) {
            throw new \InvalidArgumentException('code_challenge inválido.');
        }
        $resource = (string) ($q['resource'] ?? '');
        if ($resource !== '' && rtrim($resource, '/') !== self::base() . '/mcp') {
            throw new \InvalidArgumentException('resource desconhecido.');
        }

        return [
            'cliente' => $cliente,
            'redirect_uri' => $redirect,
            'escopo_pedido' => (string) ($q['scope'] ?? ''),
            'code_challenge' => $challenge,
            'state' => (string) ($q['state'] ?? ''),
        ];
    }

    public static function escopoPara(array $usuario, string $pedido): string
    {
        $permitidos = ($usuario['papel'] ?? '') === 'consulta' ? ['ler'] : self::ESCOPOS;
        $pedidos = array_filter(explode(' ', trim($pedido)));
        $final = $pedidos === [] ? $permitidos : array_values(array_intersect($permitidos, $pedidos));

        return implode(' ', $final !== [] ? $final : ['ler']);
    }

    public static function emitirCodigo(array $pedido, array $usuario): string
    {
        $codigo = self::aleatorio();
        db()->prepare(
            'INSERT INTO oauth_codigo (codigo_hash, cliente_id, usuario_id, redirect_uri, escopo, code_challenge, expira_em)
             VALUES (?,?,?,?,?,?, DATE_ADD(NOW(), INTERVAL ' . self::CODIGO_SEG . ' SECOND))'
        )->execute([
            hash('sha256', $codigo),
            (int) $pedido['cliente']['id'],
            (int) $usuario['id'],
            $pedido['redirect_uri'],
            self::escopoPara($usuario, $pedido['escopo_pedido']),
            $pedido['code_challenge'],
        ]);

        return $codigo;
    }

    /** Corpo de POST /oauth/token. Erro = InvalidArgumentException com o código OAuth (invalid_grant, invalid_request…). */
    public static function trocar(array $corpo): array
    {
        $cliente = self::cliente((string) ($corpo['client_id'] ?? ''));
        if ($cliente === null) {
            throw new \InvalidArgumentException('invalid_client');
        }

        return match ((string) ($corpo['grant_type'] ?? '')) {
            'authorization_code' => self::trocarCodigo($corpo, $cliente),
            'refresh_token' => self::renovar($corpo, $cliente),
            default => throw new \InvalidArgumentException('unsupported_grant_type'),
        };
    }

    /** @return array{access_token:string, token_type:string, expires_in:int, refresh_token:string, scope:string} */
    public static function emitirToken(int $clienteId, int $usuarioId, string $escopo, ?int $codigoId): array
    {
        $access = self::aleatorio();
        $refresh = self::aleatorio();
        db()->prepare(
            'INSERT INTO oauth_token (codigo_id, cliente_id, usuario_id, escopo, access_hash, access_expira_em, refresh_hash, refresh_expira_em)
             VALUES (?,?,?,?,?, DATE_ADD(NOW(), INTERVAL ' . self::ACCESS_SEG . ' SECOND), ?, DATE_ADD(NOW(), INTERVAL ' . self::REFRESH_DIAS . ' DAY))'
        )->execute([$codigoId, $clienteId, $usuarioId, $escopo, hash('sha256', $access), hash('sha256', $refresh)]);

        return [
            'access_token' => $access,
            'token_type' => 'Bearer',
            'expires_in' => self::ACCESS_SEG,
            'refresh_token' => $refresh,
            'scope' => $escopo,
        ];
    }

    /** @return array{usuario:array, token_id:int, escopo:list<string>}|null */
    public static function doBearer(string $authorization): ?array
    {
        if (!preg_match('/^Bearer\s+([A-Za-z0-9_-]{20,})$/', trim($authorization), $m)) {
            return null;
        }
        $st = db()->prepare(
            'SELECT t.id AS token_id, t.escopo, t.criado_em AS token_criado_em, u.*
             FROM oauth_token t INNER JOIN usuario u ON u.id = t.usuario_id
             WHERE t.access_hash = ? AND t.revogado_em IS NULL AND t.access_expira_em > NOW() AND u.ativo = 1'
        );
        $st->execute([hash('sha256', $m[1])]);
        $linha = $st->fetch();
        if ($linha === false) {
            return null;
        }
        $alterada = $linha['senha_alterada_em'];
        if ($alterada !== null && (string) $alterada > (string) $linha['token_criado_em']) {
            return null;
        }
        db()->prepare('UPDATE oauth_token SET ultimo_uso_em = NOW() WHERE id = ?')->execute([(int) $linha['token_id']]);
        $tokenId = (int) $linha['token_id'];
        $escopo = explode(' ', (string) $linha['escopo']);
        unset($linha['token_id'], $linha['escopo'], $linha['token_criado_em']);

        return ['usuario' => $linha, 'token_id' => $tokenId, 'escopo' => $escopo];
    }

    /** Conexões ativas (refresh ainda válido). Diretor vê de todos. */
    public static function conexoes(array $usuario): array
    {
        $sql = 'SELECT t.id, t.escopo, t.criado_em, t.ultimo_uso_em, c.nome AS cliente_nome, u.nome AS usuario_nome
                FROM oauth_token t
                INNER JOIN oauth_cliente c ON c.id = t.cliente_id
                INNER JOIN usuario u ON u.id = t.usuario_id
                WHERE t.revogado_em IS NULL AND t.trocado_em IS NULL AND t.refresh_expira_em > NOW()';
        $params = [];
        if (($usuario['papel'] ?? '') !== 'diretor') {
            $sql .= ' AND t.usuario_id = ?';
            $params[] = (int) $usuario['id'];
        }
        $st = db()->prepare($sql . ' ORDER BY t.criado_em DESC');
        $st->execute($params);

        return $st->fetchAll();
    }

    public static function revogar(int $tokenId, array $usuario): void
    {
        $st = db()->prepare('SELECT id, usuario_id, codigo_id FROM oauth_token WHERE id = ? AND revogado_em IS NULL');
        $st->execute([$tokenId]);
        $linha = $st->fetch();
        if ($linha === false
            || (($usuario['papel'] ?? '') !== 'diretor' && (int) $linha['usuario_id'] !== (int) $usuario['id'])) {
            throw new \InvalidArgumentException('Conexão não encontrada.');
        }
        db()->prepare('UPDATE oauth_token SET revogado_em = NOW() WHERE id = ?')->execute([$tokenId]);
        if ($linha['codigo_id'] !== null) {
            self::revogarFamilia((int) $linha['codigo_id']);
        }
    }

    private static function trocarCodigo(array $corpo, array $cliente): array
    {
        $st = db()->prepare('SELECT * FROM oauth_codigo WHERE codigo_hash = ?');
        $st->execute([hash('sha256', (string) ($corpo['code'] ?? ''))]);
        $codigo = $st->fetch();
        if ($codigo === false || (int) $codigo['cliente_id'] !== (int) $cliente['id']) {
            throw new \InvalidArgumentException('invalid_grant');
        }
        if ($codigo['usado_em'] !== null) {
            self::revogarFamilia((int) $codigo['id']);
            throw new \InvalidArgumentException('invalid_grant');
        }
        $marcar = db()->prepare('UPDATE oauth_codigo SET usado_em = NOW() WHERE id = ? AND usado_em IS NULL');
        $marcar->execute([(int) $codigo['id']]);
        if ($marcar->rowCount() !== 1) {
            throw new \InvalidArgumentException('invalid_grant');
        }
        $vivo = db()->prepare('SELECT 1 FROM oauth_codigo WHERE id = ? AND expira_em > NOW()');
        $vivo->execute([(int) $codigo['id']]);
        $verifier = (string) ($corpo['code_verifier'] ?? '');
        $calculado = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        if ($vivo->fetchColumn() === false
            || (string) ($corpo['redirect_uri'] ?? '') !== (string) $codigo['redirect_uri']
            || !hash_equals((string) $codigo['code_challenge'], $calculado)) {
            throw new \InvalidArgumentException('invalid_grant');
        }

        return self::emitirToken((int) $cliente['id'], (int) $codigo['usuario_id'], (string) $codigo['escopo'], (int) $codigo['id']);
    }

    private static function renovar(array $corpo, array $cliente): array
    {
        $st = db()->prepare('SELECT * FROM oauth_token WHERE refresh_hash = ? AND cliente_id = ?');
        $st->execute([hash('sha256', (string) ($corpo['refresh_token'] ?? '')), (int) $cliente['id']]);
        $token = $st->fetch();
        if ($token === false) {
            throw new \InvalidArgumentException('invalid_grant');
        }
        if ($token['trocado_em'] !== null) {
            // ponytail: só tokens emitidos direto por emitirToken (testes) não têm família; neles não há o que revogar além da linha já revogada.
            if ($token['codigo_id'] !== null) {
                self::revogarFamilia((int) $token['codigo_id']);
            }
            throw new \InvalidArgumentException('invalid_grant');
        }
        $troca = db()->prepare(
            'UPDATE oauth_token SET trocado_em = NOW(), revogado_em = NOW()
             WHERE id = ? AND trocado_em IS NULL AND revogado_em IS NULL AND refresh_expira_em > NOW()'
        );
        $troca->execute([(int) $token['id']]);
        if ($troca->rowCount() !== 1) {
            throw new \InvalidArgumentException('invalid_grant');
        }
        return self::emitirToken((int) $cliente['id'], (int) $token['usuario_id'], (string) $token['escopo'], $token['codigo_id'] !== null ? (int) $token['codigo_id'] : null);
    }

    private static function revogarFamilia(int $codigoId): void
    {
        db()->prepare('UPDATE oauth_token SET revogado_em = NOW() WHERE codigo_id = ? AND revogado_em IS NULL')->execute([$codigoId]);
    }

    private static function cliente(string $clientId): ?array
    {
        $st = db()->prepare('SELECT * FROM oauth_cliente WHERE client_id = ? AND ativo = 1');
        $st->execute([$clientId]);
        $linha = $st->fetch();

        return $linha === false ? null : $linha;
    }

    /** Igualdade exata; para http://localhost e http://127.0.0.1 cadastrados, qualquer porta e caminho (RFC 8252). */
    private static function redirectPermitido(string $uri, string $lista): bool
    {
        foreach (preg_split('/\s+/', trim($lista)) as $permitida) {
            if ($uri === $permitida) {
                return true;
            }
            $p = parse_url($uri);
            $loopback = in_array($permitida, ['http://localhost', 'http://127.0.0.1'], true);
            // ponytail: loopback aceita qualquer caminho; só o próprio computador recebe esse redirecionamento.
            if ($loopback && ($p['scheme'] ?? '') === 'http' && ('http://' . ($p['host'] ?? '')) === $permitida) {
                return true;
            }
        }

        return false;
    }

    private static function aleatorio(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }
}
```

- [ ] **Step 4: Rodar**

Run: `docker exec scda-web php tests/run.php oauth` → todos `ok`.

- [ ] **Step 5: Commit**

```bash
git add app/Services/OAuth.php tests/OAuthTest.php
git commit -m "feat: Services\OAuth com PKCE, rotação de refresh e revogação"
```

---

### Task 3: Rotas OAuth, consentimento e retorno do login

**Files:**
- Create: `app/Controllers/OAuth.php`, `app/views/oauth_autorizar.php`, `app/views/oauth_voltar.php`
- Modify: `app/rotas.php`, `app/Controllers/Sessao.php` (método `entrar`)
- Test: `tests/OAuthTest.php` (acrescentar)

- [ ] **Step 1: Testes que falham**

```php
function oauthRoteador(): Http\Roteador
{
    return new Http\Roteador(require RAIZ . '/app/rotas.php');
}

function test_oauth_metadados_publicos(): void
{
    foreach (['/.well-known/oauth-protected-resource', '/.well-known/openid-configuration', '/.well-known/oauth-authorization-server'] as $caminho) {
        $r = oauthRoteador()->despachar(new Http\Requisicao('GET', $caminho));
        igual(200, $r->status, $caminho);
        confere(is_array(json_decode($r->corpo, true)), $caminho);
    }
}

function test_oauth_autorizar_sem_sessao_vai_ao_login_e_volta(): void
{
    [, $c] = oauthVerifier();
    $sessao = sessaoVazia();
    $r = oauthRoteador()->despachar(new Http\Requisicao('GET', '/oauth/autorizar', oauthPedido($c), [], [], $sessao));
    igual(302, $r->status);
    contem('/login', $r->cabecalhos['Location']);
    contem('/oauth/autorizar?', (string) $sessao->get('oauth_voltar'));
}

function test_oauth_autorizar_mostra_consentimento(): void
{
    $uid = criarUsuario('oauth-tela@test.com', 'servidor');
    [, $c] = oauthVerifier();
    $r = oauthRoteador()->despachar(new Http\Requisicao('GET', '/oauth/autorizar', oauthPedido($c), [], [], sessaoDe($uid)));
    igual(200, $r->status);
    contem('Autorizar', $r->corpo);
    contem('Claude', $r->corpo);
}

function test_oauth_autorizar_redirect_ruim_nao_redireciona(): void
{
    $uid = criarUsuario('oauth-ruim@test.com', 'servidor');
    [, $c] = oauthVerifier();
    $r = oauthRoteador()->despachar(new Http\Requisicao('GET', '/oauth/autorizar', oauthPedido($c, 'https://evil.example/cb'), [], [], sessaoDe($uid)));
    igual(400, $r->status);
    confere(!isset($r->cabecalhos['Location']) && !isset($r->cabecalhos['Refresh']));
}

function test_oauth_post_autorizar_devolve_codigo(): void
{
    $uid = criarUsuario('oauth-post@test.com', 'servidor');
    [, $c] = oauthVerifier();
    $corpo = oauthPedido($c) + ['_csrf' => 'teste', 'decisao' => 'autorizar'];
    $r = oauthRoteador()->despachar(new Http\Requisicao('POST', '/oauth/autorizar', [], $corpo, [], sessaoDe($uid)));
    igual(200, $r->status);
    contem('https://claude.ai/api/mcp/auth_callback?code=', $r->cabecalhos['Refresh']);
    contem('state=st-1', $r->cabecalhos['Refresh']);
}

function test_oauth_post_negar_devolve_access_denied(): void
{
    $uid = criarUsuario('oauth-negar@test.com', 'servidor');
    [, $c] = oauthVerifier();
    $corpo = oauthPedido($c) + ['_csrf' => 'teste', 'decisao' => 'negar'];
    $r = oauthRoteador()->despachar(new Http\Requisicao('POST', '/oauth/autorizar', [], $corpo, [], sessaoDe($uid)));
    contem('error=access_denied', $r->cabecalhos['Refresh']);
}

function test_oauth_token_http(): void
{
    $uid = criarUsuario('oauth-http@test.com', 'servidor');
    [$v, $c] = oauthVerifier();
    $codigo = Services\OAuth::emitirCodigo(Services\OAuth::validarPedido(oauthPedido($c)), ['id' => $uid, 'papel' => 'servidor']);
    $corpo = ['grant_type' => 'authorization_code', 'code' => $codigo, 'client_id' => 'claude-ai',
        'redirect_uri' => 'https://claude.ai/api/mcp/auth_callback', 'code_verifier' => $v];
    $r = oauthRoteador()->despachar(new Http\Requisicao('POST', '/oauth/token', [], $corpo));
    igual(200, $r->status);
    igual('no-store', $r->cabecalhos['Cache-Control']);
    $r2 = oauthRoteador()->despachar(new Http\Requisicao('POST', '/oauth/token', [], $corpo));
    igual(400, $r2->status);
    contem('invalid_grant', $r2->corpo);
}

function test_login_volta_para_autorizacao_pendente(): void
{
    criarUsuario('oauth-login@test.com', 'servidor', 'senha1234abcd');
    $sessao = sessaoVazia();
    $sessao->put('_csrf', 'teste');
    $sessao->put('oauth_voltar', '/oauth/autorizar?client_id=claude-ai');
    $r = oauthRoteador()->despachar(new Http\Requisicao('POST', '/login', [], [
        '_csrf' => 'teste', 'email' => 'oauth-login@test.com', 'senha' => 'senha1234abcd',
    ], ['REMOTE_ADDR' => '127.0.0.1'], $sessao));
    igual(302, $r->status);
    contem('/oauth/autorizar?client_id=claude-ai', $r->cabecalhos['Location']);
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php oauth` → FALHA (404 nas rotas).

- [ ] **Step 3: Rotas** — em `app/rotas.php`, antes de `'POST /api/v1/documentos/importar'`:

```php
    'GET /.well-known/oauth-protected-resource' => [Controllers\OAuth::class, 'recurso', ['publico' => true]],
    'GET /.well-known/openid-configuration' => [Controllers\OAuth::class, 'servidor', ['publico' => true]],
    'GET /.well-known/oauth-authorization-server' => [Controllers\OAuth::class, 'servidor', ['publico' => true]],
    'GET /oauth/autorizar' => [Controllers\OAuth::class, 'autorizarForm', ['publico' => true]],
    'POST /oauth/autorizar' => [Controllers\OAuth::class, 'autorizar', ['publico' => true]],
    'POST /oauth/token' => [Controllers\OAuth::class, 'token', ['publico' => true, 'api' => true]],
    'GET /conexoes' => [Controllers\OAuth::class, 'conexoes', ['papel' => ['diretor', 'servidor', 'consulta']]],
    'POST /conexoes/{id}/revogar' => [Controllers\OAuth::class, 'revogar', ['papel' => ['diretor', 'servidor', 'consulta']]],
    'POST /mcp' => [Controllers\Mcp::class, 'atender', ['publico' => true, 'api' => true]],
```

(`POST /oauth/autorizar` não é `api`: a Guarda exige CSRF. `/conexoes` e `/mcp` ficam prontos aqui; os controllers chegam nas Tasks 4 e 7.)

- [ ] **Step 4: `app/Controllers/OAuth.php`**

```php
<?php
declare(strict_types=1);

namespace Controllers;

use Http\Requisicao;
use Http\Resposta;
use Http\View;
use Services\Auth;
use Services\Csrf;
use Services\OAuth as ServicoOAuth;

final class OAuth
{
    private const CAMPOS = ['response_type', 'client_id', 'redirect_uri', 'code_challenge', 'code_challenge_method', 'state', 'scope', 'resource'];

    public function recurso(Requisicao $req): Resposta
    {
        return Resposta::json(ServicoOAuth::metadadosRecurso());
    }

    public function servidor(Requisicao $req): Resposta
    {
        return Resposta::json(ServicoOAuth::metadadosServidor());
    }

    public function autorizarForm(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            $req->sessao?->put('oauth_voltar', '/oauth/autorizar?' . http_build_query(array_intersect_key($req->query, array_flip(self::CAMPOS))));

            return Resposta::redirecionar('/login');
        }
        try {
            $pedido = ServicoOAuth::validarPedido($req->query);
        } catch (\InvalidArgumentException $e) {
            return Resposta::html(View::entrada('oauth_voltar', 'Autorização recusada', ['erro' => $e->getMessage(), 'destino' => null]), 400);
        }

        return Resposta::html(View::entrada('oauth_autorizar', 'Autorizar acesso', [
            'csrf' => Csrf::emitir($req->sessao),
            'cliente' => (string) $pedido['cliente']['nome'],
            'usuario' => (string) $usuario['nome'],
            'escopo' => explode(' ', ServicoOAuth::escopoPara($usuario, $pedido['escopo_pedido'])),
            'campos' => array_intersect_key($req->query, array_flip(self::CAMPOS)),
        ]));
    }

    public function autorizar(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }
        try {
            $pedido = ServicoOAuth::validarPedido($req->corpo);
        } catch (\InvalidArgumentException $e) {
            return Resposta::html(View::entrada('oauth_voltar', 'Autorização recusada', ['erro' => $e->getMessage(), 'destino' => null]), 400);
        }
        $params = ($req->corpo['decisao'] ?? '') === 'autorizar'
            ? ['code' => ServicoOAuth::emitirCodigo($pedido, $usuario)]
            : ['error' => 'access_denied'];
        if ($pedido['state'] !== '') {
            $params['state'] = $pedido['state'];
        }
        $params['iss'] = ServicoOAuth::base();
        $destino = $pedido['redirect_uri'] . (str_contains($pedido['redirect_uri'], '?') ? '&' : '?') . http_build_query($params);

        // A CSP global (form-action 'self') bloquearia um 302 para fora depois do POST; o header Refresh navega sem passar pelo form-action.
        $resposta = Resposta::html(View::entrada('oauth_voltar', 'Voltando ao Claude', ['erro' => null, 'destino' => $destino]));
        $resposta->cabecalhos['Refresh'] = '0; url=' . $destino;

        return $resposta;
    }

    public function token(Requisicao $req): Resposta
    {
        try {
            $r = Resposta::json(ServicoOAuth::trocar($req->corpo));
        } catch (\InvalidArgumentException $e) {
            $r = Resposta::json(['error' => $e->getMessage()], $e->getMessage() === 'invalid_client' ? 401 : 400);
        }
        $r->cabecalhos['Cache-Control'] = 'no-store';

        return $r;
    }
}
```

- [ ] **Step 5: Views**

`app/views/oauth_autorizar.php` (usa as classes de entrada já existentes em `login.php`):

```php
<?php
/** @var string $csrf @var string $cliente @var string $usuario @var list<string> $escopo @var array<string,string> $campos */
$rotulos = ['ler' => 'Ver suas demandas, subtarefas, delegações e reuniões', 'escrever' => 'Criar e alterar demandas, subtarefas, delegações e reuniões em seu nome'];
?>
<div class="entrada-cabeca">
<h1>Autorizar <?= e($cliente) ?>?</h1>
<p class="texto-sec"><?= e($cliente) ?> vai acessar o SCDA como <strong><?= e($usuario) ?></strong>, com as mesmas permissões de bloco que você tem aqui.</p>
</div>
<form class="entrada-form" method="post" action="<?= BASE ?>/oauth/autorizar">
<ul class="texto-sec">
<?php foreach ($escopo as $item): ?>
<li><?= e($rotulos[$item] ?? $item) ?></li>
<?php endforeach ?>
</ul>
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<?php foreach ($campos as $nome => $valor): ?>
<input type="hidden" name="<?= e((string) $nome) ?>" value="<?= e((string) $valor) ?>">
<?php endforeach ?>
<button type="submit" name="decisao" value="autorizar" class="botao botao-entrada">Autorizar</button>
<button type="submit" name="decisao" value="negar" class="botao-sec">Cancelar</button>
</form>
<p class="entrada-nota">Você pode revogar este acesso a qualquer momento em Conexões.</p>
```

`app/views/oauth_voltar.php`:

```php
<?php
/** @var ?string $erro @var ?string $destino */
?>
<div class="entrada-cabeca">
<?php if ($erro !== null): ?>
<h1>Autorização recusada</h1>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php else: ?>
<h1>Pronto</h1>
<p class="texto-sec">Voltando ao Claude. Se nada acontecer, <a href="<?= e((string) $destino) ?>">continue por aqui</a>.</p>
<?php endif ?>
</div>
```

Só classes existentes (`entrada-cabeca`, `entrada-form`, `botao botao-entrada`, `botao-sec`, `entrada-nota`, `alerta`). CSS novo só se o `impeccable critique` da Task 8 pedir.

- [ ] **Step 6: Login volta para a autorização** — em `app/Controllers/Sessao.php`, `entrar()`, troque o `return Resposta::redirecionar('/');` do sucesso por:

```php
            $voltar = $sessao->get('oauth_voltar');
            if (is_string($voltar) && str_starts_with($voltar, '/oauth/autorizar?')) {
                $sessao->put('oauth_voltar', null);

                return Resposta::redirecionar($voltar);
            }

            return Resposta::redirecionar('/');
```

- [ ] **Step 7: Rodar**

Run: `docker exec scda-web php tests/run.php oauth` → todos `ok`. `test_oauth_metadados_publicos` e os de rota exigem que `Controllers\Mcp` ainda não seja chamado; a rota `/mcp` só falha se acessada.
Run: `docker exec scda-web php tests/run.php` → 0 falhas.

- [ ] **Step 8: Commit**

```bash
git add app/Controllers/OAuth.php app/views/oauth_autorizar.php app/views/oauth_voltar.php app/rotas.php app/Controllers/Sessao.php tests/OAuthTest.php
git commit -m "feat: rotas OAuth, consentimento e retorno ao fluxo depois do login"
```

---

### Task 4: Núcleo MCP (`Services\Mcp`, `POST /mcp`)

**Files:**
- Create: `app/Services/Mcp.php`, `app/Controllers/Mcp.php`, `app/config/mcp_ferramentas.php` (só `ping_scda` nesta task)
- Test: `tests/McpTest.php`

Contrato de `atender`: `Mcp::atender(string $bruto, array $servidor): array{status:int, corpo:?array, cabecalhos:array<string,string>}`.

- [ ] **Step 1: Testes que falham** — `tests/McpTest.php`:

```php
<?php
declare(strict_types=1);

function mcpToken(int $uid, string $escopo = 'ler escrever'): string
{
    $cliente = (int) db()->query("SELECT id FROM oauth_cliente WHERE client_id = 'claude-ai'")->fetchColumn();

    return Services\OAuth::emitirToken($cliente, $uid, $escopo, null)['access_token'];
}

function mcpChamar(?string $token, array $msg, string $versao = '2025-06-18'): array
{
    $servidor = ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_MCP_PROTOCOL_VERSION' => $versao];
    if ($token !== null) {
        $servidor['HTTP_AUTHORIZATION'] = 'Bearer ' . $token;
    }

    return Services\Mcp::atender(json_encode($msg), $servidor);
}

function test_mcp_sem_token_401_com_metadata(): void
{
    $r = mcpChamar(null, ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping']);
    igual(401, $r['status']);
    contem('resource_metadata="', $r['cabecalhos']['WWW-Authenticate']);
    contem('/.well-known/oauth-protected-resource', $r['cabecalhos']['WWW-Authenticate']);
}

function test_mcp_redirect_authorization_tambem_vale(): void
{
    $uid = criarUsuario('mcp-redir@test.com', 'servidor');
    $r = Services\Mcp::atender(json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping']), [
        'REDIRECT_HTTP_AUTHORIZATION' => 'Bearer ' . mcpToken($uid),
    ]);
    igual(200, $r['status']);
}

function test_mcp_initialize_negocia_versao(): void
{
    $uid = criarUsuario('mcp-init@test.com', 'servidor');
    $r = mcpChamar(mcpToken($uid), ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => [
        'protocolVersion' => '2025-06-18', 'capabilities' => new stdClass(), 'clientInfo' => ['name' => 't', 'version' => '1'],
    ]]);
    igual(200, $r['status']);
    igual('2025-06-18', $r['corpo']['result']['protocolVersion']);
    confere(isset($r['corpo']['result']['capabilities']['tools']));
    confere(isset($r['cabecalhos']['Mcp-Session-Id']));

    $r2 = mcpChamar(mcpToken($uid), ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'initialize', 'params' => ['protocolVersion' => '2024-01-01']]);
    igual(Services\Mcp::VERSOES[0], $r2['corpo']['result']['protocolVersion']);
}

function test_mcp_versao_desconhecida_400(): void
{
    $uid = criarUsuario('mcp-versao@test.com', 'servidor');
    $r = mcpChamar(mcpToken($uid), ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'], '1999-01-01');
    igual(400, $r['status']);
    contem('2025-06-18', json_encode($r['corpo']));
}

function test_mcp_notificacao_202(): void
{
    $uid = criarUsuario('mcp-notif@test.com', 'servidor');
    $r = mcpChamar(mcpToken($uid), ['jsonrpc' => '2.0', 'method' => 'notifications/initialized']);
    igual(202, $r['status']);
    igual(null, $r['corpo']);
}

function test_mcp_metodo_desconhecido_404(): void
{
    $uid = criarUsuario('mcp-404@test.com', 'servidor');
    $r = mcpChamar(mcpToken($uid), ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'resources/list']);
    igual(404, $r['status']);
    igual(-32601, $r['corpo']['error']['code']);
}

function test_mcp_json_invalido_400(): void
{
    $uid = criarUsuario('mcp-json@test.com', 'servidor');
    $r = Services\Mcp::atender('{nao json', ['HTTP_AUTHORIZATION' => 'Bearer ' . mcpToken($uid)]);
    igual(400, $r['status']);
    igual(-32700, $r['corpo']['error']['code']);
}

function test_mcp_tools_list_e_escopo_403(): void
{
    $uid = criarUsuario('mcp-escopo@test.com', 'consulta');
    $token = mcpToken($uid, 'ler');
    $lista = mcpChamar($token, ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list']);
    confere(count($lista['corpo']['result']['tools']) >= 1);

    $r = mcpChamar($token, ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/call', 'params' => ['name' => 'criar_demanda', 'arguments' => []]]);
    igual(403, $r['status']);
    contem('insufficient_scope', $r['cabecalhos']['WWW-Authenticate']);
}

function test_mcp_ferramenta_desconhecida_is_error(): void
{
    $uid = criarUsuario('mcp-desc@test.com', 'servidor');
    $r = mcpChamar(mcpToken($uid), ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => 'nao_existe', 'arguments' => []]]);
    igual(200, $r['status']);
    igual(true, $r['corpo']['result']['isError']);
}

function test_mcp_limite_429(): void
{
    $uid = criarUsuario('mcp-taxa@test.com', 'servidor');
    $token = mcpToken($uid);
    $tokenId = (int) db()->query('SELECT MAX(id) FROM oauth_token')->fetchColumn();
    $st = db()->prepare("INSERT INTO mcp_log (token_id, usuario_id, metodo) VALUES (?, ?, 'ping')");
    for ($i = 0; $i < 60; $i++) {
        $st->execute([$tokenId, $uid]);
    }
    $r = mcpChamar($token, ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping']);
    igual(429, $r['status']);
}

function test_mcp_grava_log(): void
{
    $uid = criarUsuario('mcp-log@test.com', 'servidor');
    mcpChamar(mcpToken($uid), ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping']);
    $st = db()->prepare('SELECT metodo, versao_protocolo FROM mcp_log WHERE usuario_id = ?');
    $st->execute([$uid]);
    igual(['metodo' => 'ping', 'versao_protocolo' => '2025-06-18'], $st->fetch());
}
```

(`criar_demanda` só existe a partir da Task 6. Até lá `test_mcp_tools_list_e_escopo_403` falha com isError; ele passa ao fim da Task 6. Rode-o com o resto na Task 6.)

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php mcp` → FALHA (classe não existe).

- [ ] **Step 3: `app/config/mcp_ferramentas.php`** (esqueleto; as Tasks 5 e 6 acrescentam entradas)

```php
<?php
declare(strict_types=1);

// Ferramentas MCP. Cada uma: descricao, escopo (ler|escrever), schema (JSON Schema), anotacoes, executar(args, usuario, ip): array.
// Regra de negócio só nos Services; aqui só se traduz argumento → chamada.

use Services\Semaforo;

$dataBr = static fn (?string $iso): ?string => ($iso === null || $iso === '') ? null
    : substr($iso, 8, 2) . '/' . substr($iso, 5, 2) . '/' . substr($iso, 0, 4) . (strlen($iso) > 10 ? ' ' . substr($iso, 11, 5) : '');

$objeto = static fn (array $props, array $obrig = []): array => [
    'type' => 'object',
    'properties' => $props === [] ? new stdClass() : $props,
    'required' => $obrig,
];

$leitura = ['readOnlyHint' => true];
$sensivel = ['destructiveHint' => true];
$escrita = ['readOnlyHint' => false, 'destructiveHint' => false];

return [];
```

As Tasks 5 e 6 trocam `return [];` pelo array completo, usando `$dataBr`, `$objeto`, `$leitura`, `$sensivel` e `$escrita` definidos acima.

- [ ] **Step 4: `app/Services/Mcp.php`**

```php
<?php
declare(strict_types=1);

namespace Services;

final class Mcp
{
    public const VERSOES = ['2026-07-28', '2025-11-25', '2025-06-18'];
    private const LIMITE_POR_MINUTO = 60;
    private const INSTRUCOES = 'SCDA: demandas da Diretoria de Planejamento. Datas de entrada em aaaa-mm-dd. '
        . 'Antes de criar demanda pergunte o canal de origem real (1doc, email, whatsapp, presencial, reuniao, interno, outro). '
        . 'Use listar_blocos, listar_usuarios e sugerir_pessoa para achar ids pelo nome. Confirme com o usuário antes de concluir, arquivar ou delegar.';

    /** @var array<string, array>|null */
    private static ?array $ferramentas = null;

    /** @return array{status:int, corpo:?array, cabecalhos:array<string,string>} */
    public static function atender(string $bruto, array $servidor): array
    {
        $ip = (string) ($servidor['REMOTE_ADDR'] ?? '');
        $auth = (string) ($servidor['HTTP_AUTHORIZATION'] ?? $servidor['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        $ctx = OAuth::doBearer($auth);
        if ($ctx === null) {
            return self::resposta(401, null, [
                'WWW-Authenticate' => 'Bearer resource_metadata="' . OAuth::base() . '/.well-known/oauth-protected-resource"',
            ]);
        }

        $msg = json_decode($bruto, true);
        if (!is_array($msg) || ($msg['jsonrpc'] ?? '') !== '2.0' || !is_string($msg['method'] ?? null)) {
            return self::resposta(400, self::erro(null, -32700, 'JSON-RPC inválido.'));
        }
        $id = $msg['id'] ?? null;
        $metodo = $msg['method'];
        $versao = (string) ($servidor['HTTP_MCP_PROTOCOL_VERSION'] ?? '');

        if ($versao !== '' && $metodo !== 'initialize' && !in_array($versao, self::VERSOES, true)) {
            return self::resposta(400, self::erro($id, -32602, 'Versão do protocolo não suportada.', ['supported' => self::VERSOES]));
        }

        if (self::excedeuLimite($ctx['token_id'])) {
            return self::resposta(429, self::erro($id, -32000, 'Muitas chamadas; aguarde um minuto.'));
        }

        $ferramenta = $metodo === 'tools/call' ? (string) ($msg['params']['name'] ?? '') : null;
        $r = self::despachar($metodo, $id, $msg['params'] ?? [], $ctx, $ip);
        self::log($ctx, $metodo, $ferramenta, $r, $versao !== '' ? $versao : null, $ip);

        return $r;
    }

    private static function despachar(string $metodo, mixed $id, array $params, array $ctx, string $ip): array
    {
        if ($id === null) {
            // Sem id = notificação (JSON-RPC). ponytail: id explícito null também cai aqui; nenhum cliente MCP manda isso.
            return str_starts_with($metodo, 'notifications/')
                ? self::resposta(202, null)
                : self::resposta(400, self::erro(null, -32600, 'Requisição sem id.'));
        }

        return match ($metodo) {
            'initialize' => self::resposta(200, self::ok($id, [
                'protocolVersion' => in_array($params['protocolVersion'] ?? '', self::VERSOES, true) ? $params['protocolVersion'] : self::VERSOES[0],
                'capabilities' => ['tools' => new \stdClass()],
                'serverInfo' => ['name' => 'scda', 'version' => '1.0.0'],
                'instructions' => self::INSTRUCOES,
            ]), ['Mcp-Session-Id' => bin2hex(random_bytes(16))]),
            'ping' => self::resposta(200, self::ok($id, new \stdClass())),
            'tools/list' => self::resposta(200, self::ok($id, ['tools' => self::listar()])),
            'tools/call' => self::chamar($id, $params, $ctx, $ip),
            default => self::resposta(404, self::erro($id, -32601, 'Método não encontrado.')),
        };
    }

    private static function chamar(mixed $id, array $params, array $ctx, string $ip): array
    {
        $nome = (string) ($params['name'] ?? '');
        $args = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];
        $def = self::ferramentas()[$nome] ?? null;
        if ($def === null) {
            return self::resposta(200, self::ok($id, self::resultado(['erro' => "Ferramenta {$nome} não existe."], true)));
        }
        if (!in_array($def['escopo'], $ctx['escopo'], true)) {
            return self::resposta(403, self::erro($id, -32003, 'Escopo insuficiente.'), [
                'WWW-Authenticate' => 'Bearer error="insufficient_scope", scope="' . $def['escopo'] . '"',
            ]);
        }
        $faltando = array_diff($def['schema']['required'] ?? [], array_keys($args));
        if ($faltando !== []) {
            return self::resposta(200, self::ok($id, self::resultado(['erro' => 'Faltam argumentos: ' . implode(', ', $faltando) . '.'], true)));
        }

        Auditoria::$origem = $def['escopo'] === 'escrever' ? 'mcp' : null;
        try {
            $dados = ($def['executar'])($args, $ctx['usuario'], $ip);
            $res = self::resultado($dados, false);
        } catch (\PDOException $e) {
            error_log('mcp ' . $nome . ': ' . $e->getMessage());
            $res = self::resultado(['erro' => 'Erro interno ao executar a ferramenta.'], true);
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            $res = self::resultado(['erro' => $e->getMessage()], true);
        } catch (\Throwable $e) {
            error_log('mcp ' . $nome . ': ' . $e->getMessage());
            $res = self::resultado(['erro' => 'Erro interno ao executar a ferramenta.'], true);
        } finally {
            Auditoria::$origem = null;
        }

        return self::resposta(200, self::ok($id, $res));
    }

    /** @return list<array> */
    private static function listar(): array
    {
        $lista = [];
        foreach (self::ferramentas() as $nome => $def) {
            $lista[] = [
                'name' => $nome,
                'description' => $def['descricao'],
                'inputSchema' => $def['schema'],
                'annotations' => $def['anotacoes'],
            ];
        }

        return $lista;
    }

    private static function ferramentas(): array
    {
        return self::$ferramentas ??= require RAIZ . '/app/config/mcp_ferramentas.php';
    }

    private static function resultado(array $dados, bool $erro): array
    {
        $estruturado = array_is_list($dados) ? ['itens' => $dados] : $dados;

        return [
            'content' => [['type' => 'text', 'text' => json_encode($estruturado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]],
            'structuredContent' => $estruturado === [] ? new \stdClass() : $estruturado,
            'isError' => $erro,
        ];
    }

    private static function excedeuLimite(int $tokenId): bool
    {
        $st = db()->prepare('SELECT COUNT(*) FROM mcp_log WHERE token_id = ? AND criado_em > DATE_SUB(NOW(), INTERVAL 1 MINUTE)');
        $st->execute([$tokenId]);

        return (int) $st->fetchColumn() >= self::LIMITE_POR_MINUTO;
    }

    private static function log(array $ctx, string $metodo, ?string $ferramenta, array $r, ?string $versao, string $ip): void
    {
        $ok = $r['status'] < 400 && !(($r['corpo']['result']['isError'] ?? false) === true);
        db()->prepare(
            'INSERT INTO mcp_log (token_id, usuario_id, metodo, ferramenta, ok, versao_protocolo, ip) VALUES (?,?,?,?,?,?,?)'
        )->execute([$ctx['token_id'], (int) $ctx['usuario']['id'], mb_substr($metodo, 0, 60), $ferramenta !== null ? mb_substr($ferramenta, 0, 60) : null, $ok ? 1 : 0, $versao, $ip !== '' ? $ip : null]);
    }

    private static function ok(mixed $id, mixed $resultado): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $resultado];
    }

    private static function erro(mixed $id, int $codigo, string $mensagem, ?array $dados = null): array
    {
        $e = ['code' => $codigo, 'message' => $mensagem];
        if ($dados !== null) {
            $e['data'] = $dados;
        }

        return ['jsonrpc' => '2.0', 'id' => $id, 'error' => $e];
    }

    private static function resposta(int $status, ?array $corpo, array $cabecalhos = []): array
    {
        return ['status' => $status, 'corpo' => $corpo, 'cabecalhos' => $cabecalhos];
    }
}
```

- [ ] **Step 5: `app/Controllers/Mcp.php`**

```php
<?php
declare(strict_types=1);

namespace Controllers;

use Http\Requisicao;
use Http\Resposta;
use Services\Mcp as ServicoMcp;

final class Mcp
{
    public function atender(Requisicao $req): Resposta
    {
        $r = ServicoMcp::atender($req->bruto, $req->servidor);
        $resposta = $r['corpo'] === null
            ? new Resposta($r['status'], '', [])
            : Resposta::json($r['corpo'], $r['status']);
        $resposta->cabecalhos += $r['cabecalhos'];

        return $resposta;
    }
}
```

`GET /mcp` não tem rota: o roteador devolve 404 HTML. A especificação aceita 405 ou 404 para GET sem SSE; não acrescentar rota.

- [ ] **Step 6: Rodar**

Run: `docker exec scda-web php tests/run.php mcp` → todos `ok` menos `test_mcp_tools_list_e_escopo_403` (passa na Task 6).

- [ ] **Step 7: Commit**

```bash
git add app/Services/Mcp.php app/Controllers/Mcp.php app/config/mcp_ferramentas.php tests/McpTest.php
git commit -m "feat: núcleo MCP (JSON-RPC, versão, 401/403/429, log)"
```

---

### Task 5: Ferramentas de leitura

**Files:**
- Modify: `app/config/mcp_ferramentas.php`
- Modify: `app/Services/Subtarefas.php` (novo `daDemanda`), `app/Controllers/Demandas.php:275,563-573` (usa o service; apagar o método privado)
- Modify: `app/Services/Reunioes.php` (novo `porId` público)
- Test: `tests/McpFerramentasTest.php`

- [ ] **Step 1: Testes que falham** — `tests/McpFerramentasTest.php`:

```php
<?php
declare(strict_types=1);

function mcpTool(string $token, string $nome, array $args = []): array
{
    $r = mcpChamar($token, ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => $nome, 'arguments' => $args]]);
    igual(200, $r['status'], $nome);

    return $r['corpo']['result'];
}

function mcpCenario(): array
{
    $meu = criarBloco('MCP-Meu');
    $alheio = criarBloco('MCP-Alheio');
    $uid = criarUsuario('mcp-cen-' . bin2hex(random_bytes(3)) . '@test.com', 'servidor');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id) VALUES (?,?)')->execute([$uid, $meu]);

    return ['uid' => $uid, 'token' => mcpToken($uid), 'meu' => $meu, 'alheio' => $alheio,
        'dMeu' => criarDemanda($meu), 'dAlheio' => criarDemanda($alheio)];
}

function test_mcp_listar_demandas_respeita_bloco(): void
{
    $c = mcpCenario();
    $r = mcpTool($c['token'], 'listar_demandas', []);
    igual(false, $r['isError']);
    $ids = array_column($r['structuredContent']['itens'], 'id');
    confere(in_array($c['dMeu'], $ids, true), 'vê o próprio bloco');
    confere(!in_array($c['dAlheio'], $ids, true), 'não vê bloco alheio');
}

function test_mcp_ver_demanda_alheia_nao_encontrada(): void
{
    $c = mcpCenario();
    $r = mcpTool($c['token'], 'ver_demanda', ['id' => $c['dAlheio']]);
    igual(true, $r['isError']);
    contem('Demanda não encontrada', $r['content'][0]['text']);
    $ok = mcpTool($c['token'], 'ver_demanda', ['id' => $c['dMeu']]);
    igual(false, $ok['isError']);
    igual($c['dMeu'], $ok['structuredContent']['id']);
    confere(array_key_exists('subtarefas', $ok['structuredContent']));
}

function test_mcp_restrita_so_diretor(): void
{
    $c = mcpCenario();
    db()->prepare('UPDATE demanda SET restrita_diretor = 1 WHERE id = ?')->execute([$c['dMeu']]);
    igual(true, mcpTool($c['token'], 'ver_demanda', ['id' => $c['dMeu']])['isError']);
    $dir = criarUsuario('mcp-dir-' . bin2hex(random_bytes(3)) . '@test.com', 'diretor');
    igual(false, mcpTool(mcpToken($dir), 'ver_demanda', ['id' => $c['dMeu']])['isError']);
}

function test_mcp_leituras_auxiliares(): void
{
    $c = mcpCenario();
    foreach (['painel_do_dia', 'listar_blocos', 'listar_usuarios', 'listar_reunioes'] as $nome) {
        igual(false, mcpTool($c['token'], $nome)['isError'], $nome);
    }
    igual(false, mcpTool($c['token'], 'listar_delegacoes', ['tipo' => 'deleguei'])['isError']);
    igual(false, mcpTool($c['token'], 'sugerir_pessoa', ['nome' => 'abc'])['isError']);
    $blocos = array_column(mcpTool($c['token'], 'listar_blocos')['structuredContent']['itens'], 'id');
    igual([$c['meu']], array_map('intval', $blocos));
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php mcp_` → FALHA (isError: ferramenta não existe).

- [ ] **Step 3: `Subtarefas::daDemanda` e `Reunioes::porId`**

Em `app/Services/Subtarefas.php`, novo método (mesmo SQL que hoje está em `Controllers\Demandas::subtarefasDaDemanda`):

```php
    /** Subtarefas da demanda, com nome do responsável. Quem chama já conferiu a visibilidade da demanda. */
    public static function daDemanda(int $demandaId): array
    {
        $st = db()->prepare(
            'SELECT s.*, u.nome AS responsavel_nome
             FROM subtarefa s LEFT JOIN usuario u ON u.id = s.responsavel_id
             WHERE s.demanda_id = ? ORDER BY s.ordem, s.id'
        );
        $st->execute([$demandaId]);

        return $st->fetchAll(\PDO::FETCH_ASSOC);
    }
```

Em `app/Controllers/Demandas.php`: linha 275 vira `$subtarefas = Subtarefas::daDemanda($id);` (acrescentar `use Services\Subtarefas;` se não houver) e o método privado `subtarefasDaDemanda` é apagado.

Em `app/Services/Reunioes.php`, novo método público:

```php
    /** Reunião completa se visível para o usuário. */
    public static function porId(int $reuniaoId, array $usuario): ?array
    {
        $st = db()->prepare('SELECT id, titulo, data_hora, local, pauta, status, bloco_id, calendario_destino FROM reuniao WHERE id = ?');
        $st->execute([$reuniaoId]);
        $linha = $st->fetch(\PDO::FETCH_ASSOC);

        return ($linha === false || !self::visivel($linha, $usuario)) ? null : $linha;
    }
```

- [ ] **Step 4: Ferramentas de leitura** — em `app/config/mcp_ferramentas.php`, troque `return [];` por:

```php
$resumo = static function (array $d) use ($dataBr): array {
    $sem = Semaforo::nivel((string) $d['prazo_status'], $d['prazo_data'] !== null ? (string) $d['prazo_data'] : null, Semaforo::hoje(), Semaforo::limites());

    return [
        'id' => (int) $d['id'],
        'titulo' => (string) $d['titulo'],
        'status' => (string) $d['status'],
        'bloco_id' => (int) $d['bloco_id'],
        'prazo' => $sem['rotulo'],
        'semaforo' => $sem['nivel'],
        'prazo_data' => $dataBr($d['prazo_data'] ?? null),
        'proxima_acao' => $d['proxima_acao'] ?? null,
        'proxima_acao_data' => $dataBr($d['proxima_acao_data'] ?? null),
        'responsavel' => $d['responsavel_nome'] ?? null,
        'prioridade' => $d['prioridade'] ?? null,
    ];
};

return [
    'painel_do_dia' => [
        'descricao' => 'Painel do Dia: prioridades, próximos prazos, cobranças e travadas do usuário.',
        'escopo' => 'ler', 'anotacoes' => $leitura, 'schema' => $objeto([]),
        'executar' => static fn (array $a, array $u, string $ip): array => Services\Painel::montar($u, Semaforo::hoje()),
    ],
    'listar_demandas' => [
        'descricao' => 'Lista demandas visíveis, por urgência. aba: abertas|entrada|execucao|aguardando|travadas. q: texto no título, solicitante ou protocolo (mín. 3 caracteres). Até 50 itens.',
        'escopo' => 'ler', 'anotacoes' => $leitura,
        'schema' => $objeto([
            'aba' => ['type' => 'string', 'enum' => ['abertas', 'entrada', 'execucao', 'aguardando', 'travadas']],
            'q' => ['type' => 'string'],
        ]),
        'executar' => static fn (array $a, array $u, string $ip): array => array_map($resumo, array_slice(
            Services\Demandas::listar($u, ['aba' => (string) ($a['aba'] ?? 'abertas'), 'q' => (string) ($a['q'] ?? '')]),
            0,
            50
        )),
    ],
    'ver_demanda' => [
        'descricao' => 'Detalhe de uma demanda, com subtarefas e delegações.',
        'escopo' => 'ler', 'anotacoes' => $leitura,
        'schema' => $objeto(['id' => ['type' => 'integer']], ['id']),
        'executar' => static function (array $a, array $u, string $ip) use ($resumo): array {
            $d = Services\Demandas::porId((int) $a['id'], $u, $ip);
            if ($d === null) {
                throw new InvalidArgumentException('Demanda não encontrada.');
            }

            return $resumo($d) + [
                'descricao' => $d['descricao'],
                'canal_origem' => $d['canal_origem'],
                'protocolo' => $d['protocolo'],
                'motivo_status' => $d['motivo_status'] ?? null,
                'subtarefas' => array_map(static fn (array $s): array => [
                    'id' => (int) $s['id'], 'descricao' => (string) $s['descricao'], 'status' => (string) $s['status'],
                    'responsavel' => $s['responsavel_nome'], 'prazo_data' => $s['prazo_data'],
                ], Services\Subtarefas::daDemanda((int) $d['id'])),
                'delegacoes' => Services\Delegacoes::listarDaDemanda((int) $d['id'], $u),
            ];
        },
    ],
    'listar_blocos' => [
        'descricao' => 'Blocos visíveis (id, nome, sigla). Use para achar bloco_id.',
        'escopo' => 'ler', 'anotacoes' => $leitura, 'schema' => $objeto([]),
        'executar' => static fn (array $a, array $u, string $ip): array => array_map(
            static fn (array $b): array => ['id' => (int) $b['id'], 'nome' => (string) $b['nome'], 'sigla' => $b['sigla']],
            array_values(array_filter(Services\Blocos::listarPara($u), static fn (array $b): bool => (int) $b['ativo'] === 1))
        ),
    ],
    'listar_usuarios' => [
        'descricao' => 'Usuários ativos (id, nome). Use para responsável, subtarefa e delegação.',
        'escopo' => 'ler', 'anotacoes' => $leitura, 'schema' => $objeto([]),
        'executar' => static fn (array $a, array $u, string $ip): array => Services\Usuarios::ativos(),
    ],
    'sugerir_pessoa' => [
        'descricao' => 'Busca pessoa/órgão solicitante pelo nome (mín. 3 caracteres). Devolve id e nome.',
        'escopo' => 'ler', 'anotacoes' => $leitura,
        'schema' => $objeto(['nome' => ['type' => 'string']], ['nome']),
        'executar' => static fn (array $a, array $u, string $ip): array => Services\Pessoas::sugerir((string) $a['nome']),
    ],
    'listar_delegacoes' => [
        'descricao' => 'Delegações. tipo=deleguei (que eu passei) ou recebi (que me passaram).',
        'escopo' => 'ler', 'anotacoes' => $leitura,
        'schema' => $objeto(['tipo' => ['type' => 'string', 'enum' => ['deleguei', 'recebi']]], ['tipo']),
        'executar' => static fn (array $a, array $u, string $ip): array => ($a['tipo'] ?? '') === 'recebi'
            ? Services\Delegacoes::listarRecebi($u)
            : Services\Delegacoes::listarDeleguei($u, Semaforo::hoje()),
    ],
    'listar_reunioes' => [
        'descricao' => 'Reuniões visíveis, mais recentes primeiro.',
        'escopo' => 'ler', 'anotacoes' => $leitura, 'schema' => $objeto([]),
        'executar' => static fn (array $a, array $u, string $ip): array => array_map(
            static fn (array $r): array => $r + ['data_hora_br' => $dataBr($r['data_hora'])],
            Services\Reunioes::listar($u)
        ),
    ],
];
```

- [ ] **Step 5: Rodar**

Run: `docker exec scda-web php tests/run.php mcp_` → ok (menos o 403 da Task 4).
Run: `docker exec scda-web php tests/run.php` → nenhuma regressão no detalhe da demanda (testes de `DemandaTest`/`EdicaoTest`).

- [ ] **Step 6: Commit**

```bash
git add app/config/mcp_ferramentas.php app/Services/Subtarefas.php app/Services/Reunioes.php app/Controllers/Demandas.php tests/McpFerramentasTest.php
git commit -m "feat: ferramentas MCP de leitura"
```

---

### Task 6: Ferramentas de escrita

**Files:**
- Modify: `app/config/mcp_ferramentas.php`
- Test: `tests/McpFerramentasTest.php` (acrescentar)

- [ ] **Step 1: Testes que falham**

```php
function test_mcp_criar_demanda_grava_origem_mcp(): void
{
    $c = mcpCenario();
    $r = mcpTool($c['token'], 'criar_demanda', [
        'titulo' => 'Pela ponte', 'canal_origem' => 'email', 'prazo_status' => 'sem_prazo', 'bloco_id' => $c['meu'],
    ]);
    igual(false, $r['isError']);
    $id = (int) $r['structuredContent']['id'];
    $st = db()->prepare("SELECT origem FROM movimentacao WHERE entidade = 'demanda' AND entidade_id = ? AND campo = 'titulo'");
    $st->execute([$id]);
    igual('mcp', $st->fetchColumn());
}

function test_mcp_criar_sem_canal_is_error(): void
{
    $c = mcpCenario();
    $r = mcpTool($c['token'], 'criar_demanda', ['titulo' => 'X', 'canal_origem' => 'pombo', 'prazo_status' => 'sem_prazo', 'bloco_id' => $c['meu']]);
    igual(true, $r['isError']);
}

function test_mcp_atualizar_demanda_alheia_nao_encontrada(): void
{
    $c = mcpCenario();
    $r = mcpTool($c['token'], 'atualizar_demanda', ['id' => $c['dAlheio'], 'proxima_acao' => 'x']);
    igual(true, $r['isError']);
    contem('Demanda não encontrada', $r['content'][0]['text']);
}

function test_mcp_atualizar_transicao_invalida_is_error(): void
{
    $c = mcpCenario();
    $r = mcpTool($c['token'], 'atualizar_demanda', ['id' => $c['dMeu'], 'status' => 'concluida']);
    igual(true, $r['isError']);
}

function test_mcp_subtarefa_criar_e_concluir(): void
{
    $c = mcpCenario();
    $r = mcpTool($c['token'], 'criar_subtarefa', ['demanda_id' => $c['dMeu'], 'descricao' => 'Ligar', 'esforco_min' => 20]);
    igual(false, $r['isError']);
    $sub = (int) $r['structuredContent']['id'];
    igual(false, mcpTool($c['token'], 'concluir_subtarefa', ['id' => $sub])['isError']);
}

function test_mcp_delegar_exige_prazo(): void
{
    $c = mcpCenario();
    $outro = criarUsuario('mcp-deleg-' . bin2hex(random_bytes(3)) . '@test.com', 'servidor');
    igual(true, mcpTool($c['token'], 'delegar', ['demanda_id' => $c['dMeu'], 'para_usuario_id' => $outro, 'prazo_retorno' => ''])['isError']);
    igual(false, mcpTool($c['token'], 'delegar', ['demanda_id' => $c['dMeu'], 'para_usuario_id' => $outro, 'prazo_retorno' => '2027-01-15'])['isError']);
}

function test_mcp_marcar_e_remarcar_reuniao(): void
{
    $c = mcpCenario();
    $r = mcpTool($c['token'], 'marcar_reuniao', ['titulo' => 'Alinhamento', 'data_hora' => '2027-01-10T14:00', 'bloco_id' => $c['meu'], 'local' => 'Sala 2']);
    igual(false, $r['isError']);
    $rid = (int) $r['structuredContent']['id'];
    igual(false, mcpTool($c['token'], 'remarcar_reuniao', ['id' => $rid, 'data_hora' => '2027-01-11T09:30'])['isError']);
    $st = db()->prepare('SELECT data_hora, local FROM reuniao WHERE id = ?');
    $st->execute([$rid]);
    igual(['data_hora' => '2027-01-11 09:30:00', 'local' => 'Sala 2'], $st->fetch(), 'remarcar mantém o local');
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php mcp_` → FALHA nos novos.

- [ ] **Step 3: Ferramentas de escrita** — acrescentar ao array retornado em `app/config/mcp_ferramentas.php` (antes do `];` final):

```php
    'criar_demanda' => [
        'descricao' => 'Cria demanda. Pergunte ao usuário o canal de origem real. prazo_status: definido (com prazo_data aaaa-mm-dd), sem_prazo ou a_definir. Se voltar aviso de protocolo duplicado, confirme com o usuário e repita com confirmar_duplicidade=1.',
        'escopo' => 'escrever', 'anotacoes' => $escrita,
        'schema' => $objeto([
            'titulo' => ['type' => 'string'],
            'canal_origem' => ['type' => 'string', 'enum' => Services\Demandas::codigosOrigem()],
            'prazo_status' => ['type' => 'string', 'enum' => ['definido', 'sem_prazo', 'a_definir']],
            'prazo_data' => ['type' => 'string', 'description' => 'aaaa-mm-dd'],
            'bloco_id' => ['type' => 'integer'],
            'descricao' => ['type' => 'string'],
            'referencia_origem' => ['type' => 'string', 'description' => 'Número do 1DOC, e-mail etc.'],
            'solicitante_id' => ['type' => 'integer'],
            'responsavel_id' => ['type' => 'integer'],
            'proxima_acao' => ['type' => 'string'],
            'proxima_acao_data' => ['type' => 'string'],
            'esforco_estimado_min' => ['type' => 'integer'],
            'prioridade' => ['type' => 'string'],
            'privada' => ['type' => 'integer', 'enum' => [0, 1]],
            'restrita_diretor' => ['type' => 'integer', 'enum' => [0, 1]],
            'confirmar_duplicidade' => ['type' => 'integer', 'enum' => [0, 1]],
        ], ['titulo', 'canal_origem', 'prazo_status']),
        'executar' => static fn (array $a, array $u, string $ip): array => Services\Demandas::criar($a, $u, $ip),
    ],
    'atualizar_demanda' => [
        'descricao' => 'Altera demanda: status (aguardando_terceiros e arquivada exigem motivo_status; concluida exige evidencia_protocolo_saida + evidencia_data_saida; em_execucao exige proxima_acao + proxima_acao_data), próxima ação, prazo, prioridade, responsável. Confirme com o usuário antes de concluir ou arquivar.',
        'escopo' => 'escrever', 'anotacoes' => $sensivel,
        'schema' => $objeto([
            'id' => ['type' => 'integer'],
            'status' => ['type' => 'string'],
            'motivo_status' => ['type' => 'string'],
            'proxima_acao' => ['type' => 'string'],
            'proxima_acao_data' => ['type' => 'string'],
            'prazo_status' => ['type' => 'string', 'enum' => ['definido', 'sem_prazo', 'a_definir']],
            'prazo_data' => ['type' => 'string'],
            'prioridade' => ['type' => 'string'],
            'responsavel_id' => ['type' => 'integer'],
            'aguardando_pessoa_id' => ['type' => 'integer'],
            'aguardando_cobrar_em' => ['type' => 'string'],
            'evidencia_texto' => ['type' => 'string'],
            'evidencia_protocolo_saida' => ['type' => 'string'],
            'evidencia_data_saida' => ['type' => 'string'],
            'titulo' => ['type' => 'string'],
            'descricao' => ['type' => 'string'],
            'bloco_id' => ['type' => 'integer'],
        ], ['id']),
        'executar' => static function (array $a, array $u, string $ip): array {
            $id = (int) $a['id'];
            if (Services\Demandas::porId($id, $u, $ip) === null) {
                throw new InvalidArgumentException('Demanda não encontrada.');
            }
            unset($a['id']);

            return ['id' => $id] + Services\Demandas::atualizar($id, $a, $u, $ip);
        },
    ],
    'criar_subtarefa' => [
        'descricao' => 'Cria subtarefa de 15 a 30 min numa demanda.',
        'escopo' => 'escrever', 'anotacoes' => $escrita,
        'schema' => $objeto([
            'demanda_id' => ['type' => 'integer'],
            'descricao' => ['type' => 'string'],
            'responsavel_id' => ['type' => 'integer'],
            'prazo_data' => ['type' => 'string'],
            'esforco_min' => ['type' => 'integer', 'minimum' => 15, 'maximum' => 30],
        ], ['demanda_id', 'descricao']),
        'executar' => static function (array $a, array $u, string $ip): array {
            $demandaId = (int) $a['demanda_id'];
            unset($a['demanda_id']);

            return ['id' => Services\Subtarefas::adicionar($demandaId, $a, $u, $ip)];
        },
    ],
    'concluir_subtarefa' => [
        'descricao' => 'Marca subtarefa como feita.',
        'escopo' => 'escrever', 'anotacoes' => $escrita,
        'schema' => $objeto(['id' => ['type' => 'integer']], ['id']),
        'executar' => static function (array $a, array $u, string $ip): array {
            Services\Subtarefas::concluir((int) $a['id'], $u, $ip);

            return ['id' => (int) $a['id'], 'concluida' => true];
        },
    ],
    'delegar' => [
        'descricao' => 'Delega demanda a outro usuário com prazo de retorno (aaaa-mm-dd, obrigatório). Confirme com o usuário antes.',
        'escopo' => 'escrever', 'anotacoes' => $sensivel,
        'schema' => $objeto([
            'demanda_id' => ['type' => 'integer'],
            'para_usuario_id' => ['type' => 'integer'],
            'prazo_retorno' => ['type' => 'string'],
        ], ['demanda_id', 'para_usuario_id', 'prazo_retorno']),
        'executar' => static fn (array $a, array $u, string $ip): array => ['id' => Services\Delegacoes::criar(
            (int) $a['demanda_id'],
            ['para_usuario_id' => $a['para_usuario_id'], 'prazo_retorno' => $a['prazo_retorno']],
            $u,
            $ip
        )],
    ],
    'cobrar_delegacao' => [
        'descricao' => 'Registra cobrança de uma delegação e a nova data. canal: whatsapp|email|presencial|1doc|sistema.',
        'escopo' => 'escrever', 'anotacoes' => $sensivel,
        'schema' => $objeto([
            'id' => ['type' => 'integer'],
            'nova_data' => ['type' => 'string'],
            'canal' => ['type' => 'string', 'enum' => ['whatsapp', 'email', 'presencial', '1doc', 'sistema']],
            'observacao' => ['type' => 'string'],
        ], ['id', 'nova_data', 'canal']),
        'executar' => static function (array $a, array $u, string $ip): array {
            Services\Delegacoes::cobrar((int) $a['id'], (string) $a['nova_data'], (string) $a['canal'], isset($a['observacao']) ? (string) $a['observacao'] : null, $u, $ip);

            return ['id' => (int) $a['id'], 'cobrada' => true];
        },
    ],
    'marcar_reuniao' => [
        'descricao' => 'Agenda reunião. data_hora em aaaa-mm-ddTHH:MM.',
        'escopo' => 'escrever', 'anotacoes' => $escrita,
        'schema' => $objeto([
            'titulo' => ['type' => 'string'],
            'data_hora' => ['type' => 'string'],
            'local' => ['type' => 'string'],
            'pauta' => ['type' => 'string'],
            'bloco_id' => ['type' => 'integer'],
            'calendario_destino' => ['type' => 'string', 'enum' => ['compartilhado', 'pessoal', 'ambos', 'nenhum']],
        ], ['titulo', 'data_hora']),
        'executar' => static fn (array $a, array $u, string $ip): array => ['id' => Services\Reunioes::criar($a, $u, $ip)],
    ],
    'remarcar_reuniao' => [
        'descricao' => 'Muda data/hora, local, pauta ou título de reunião agendada. Campos omitidos ficam como estão.',
        'escopo' => 'escrever', 'anotacoes' => $escrita,
        'schema' => $objeto([
            'id' => ['type' => 'integer'],
            'data_hora' => ['type' => 'string'],
            'titulo' => ['type' => 'string'],
            'local' => ['type' => 'string'],
            'pauta' => ['type' => 'string'],
        ], ['id']),
        'executar' => static function (array $a, array $u, string $ip): array {
            $atual = Services\Reunioes::porId((int) $a['id'], $u);
            if ($atual === null) {
                throw new InvalidArgumentException('Reunião não encontrada.');
            }
            $entrada = [
                'titulo' => $a['titulo'] ?? $atual['titulo'],
                'data_hora' => $a['data_hora'] ?? $atual['data_hora'],
                'local' => $a['local'] ?? $atual['local'],
                'pauta' => $a['pauta'] ?? $atual['pauta'],
                'calendario_destino' => $atual['calendario_destino'],
            ];
            Services\Reunioes::atualizar((int) $a['id'], $entrada, $u);

            return ['id' => (int) $a['id'], 'data_hora' => $entrada['data_hora']];
        },
    ],
```

Notas:
- `Reunioes::atualizar` não recebe `$ip` e não grava `movimentacao` hoje; a ponte não muda isso (fica registrado no `mcp_log`).
- A tela de reunião não chama `sincronizarCalendario` na hora (o cron `cron/reprocessar.php` sincroniza). A ponte faz o mesmo: só `Reunioes::criar`. Isso corrige a spec, que citava sincronização imediata.

- [ ] **Step 4: Rodar**

Run: `docker exec scda-web php tests/run.php mcp` → todos `ok`, inclusive `test_mcp_tools_list_e_escopo_403`.

- [ ] **Step 5: Commit**

```bash
git add app/config/mcp_ferramentas.php tests/McpFerramentasTest.php
git commit -m "feat: ferramentas MCP de escrita (demanda, subtarefa, delegação, reunião)"
```

---

### Task 7: Tela Conexões, "via Claude" e retenção

**Files:**
- Modify: `app/Controllers/OAuth.php` (métodos `conexoes`, `revogar`)
- Create: `app/views/conexoes.php`
- Modify: `app/views/layout.php` (rodapé da nav, ~linha 89), `app/views/demandas_detalhe.php:256`, `app/Services/Retencao.php`
- Test: `tests/OAuthTest.php`, `tests/RetencaoTest.php`

- [ ] **Step 1: Testes que falham**

Em `tests/OAuthTest.php`:

```php
function test_conexoes_lista_e_revoga_pela_tela(): void
{
    $uid = criarUsuario('oauth-tela-con@test.com', 'servidor');
    $t = oauthTokenPorFluxo($uid);
    $r = oauthRoteador()->despachar(new Http\Requisicao('GET', '/conexoes', [], [], [], sessaoDe($uid)));
    igual(200, $r->status);
    contem('Claude', $r->corpo);
    $tokenId = (int) db()->query('SELECT MAX(id) FROM oauth_token')->fetchColumn();
    $r2 = oauthRoteador()->despachar(new Http\Requisicao('POST', "/conexoes/{$tokenId}/revogar", [], ['_csrf' => 'teste'], [], sessaoDe($uid)));
    igual(302, $r2->status);
    igual(null, Services\OAuth::doBearer('Bearer ' . $t['access_token']));
}
```

Em `tests/RetencaoTest.php`:

```php
function test_retencao_expurga_mcp_log_antigo(): void
{
    db()->prepare("INSERT INTO mcp_log (metodo, criado_em) VALUES ('ping', '2025-10-01 08:00:00'), ('ping', '2026-11-01 08:00:00')")->execute();
    Services\Retencao::expurgar('2026-11-29');
    igual(1, (int) db()->query("SELECT COUNT(*) FROM mcp_log WHERE metodo = 'ping'")->fetchColumn());
}
```

`test_us060_expurgo_respeita_12_meses` espera `2`: as tabelas novas estão vazias nele, então continua 2.

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php conexoes` e `... run.php retencao` → FALHA.

- [ ] **Step 3: Controller** — acrescentar em `app/Controllers/OAuth.php`:

```php
    public function conexoes(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        return Resposta::html(View::pagina('conexoes', 'Conexões', [
            'usuario' => $usuario,
            'sessao' => $req->sessao,
            'csrf' => Csrf::emitir($req->sessao),
            'conexoes' => ServicoOAuth::conexoes($usuario),
            'diretor' => ($usuario['papel'] ?? '') === 'diretor',
            'endereco' => ServicoOAuth::base() . '/mcp',
        ], 'conexoes'));
    }

    public function revogar(Requisicao $req, int $id): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }
        try {
            ServicoOAuth::revogar($id, $usuario);
        } catch (\InvalidArgumentException) {
            // ponytail: conexão de outro ou já revogada some da lista; não há o que mostrar.
        }

        return Resposta::redirecionar('/conexoes');
    }
```

- [ ] **Step 4: View `app/views/conexoes.php`**

Antes de escrever, rode `impeccable shape` para a tela (ver `AGENTS.md`) e reuse `.tabela-cartoes`, `.botao-perigo`, `confirmar.js` e `.topo`, como em `usuarios_lista.php`. Conteúdo mínimo:

```php
<?php
/** @var array $conexoes @var string $csrf @var bool $diretor @var string $endereco */
$quando = static fn (?string $v): string => $v === null ? '—' : date('d/m/Y H:i', strtotime($v));
?>
<header class="topo"><h1>Conexões</h1></header>
<p class="texto-sec">Apps de IA autorizados a usar o SCDA em seu nome. Para conectar o Claude, adicione um conector personalizado com o endereço <code><?= e($endereco) ?></code>.</p>
<?php if ($conexoes === []): ?>
<p class="texto-sec">Nenhuma conexão ativa.</p>
<?php else: ?>
<table class="tabela-cartoes">
<thead><tr><th>App</th><?php if ($diretor): ?><th>Usuário</th><?php endif ?><th>Acesso</th><th>Autorizado em</th><th>Último uso</th><th></th></tr></thead>
<tbody>
<?php foreach ($conexoes as $c): ?>
<tr>
<td data-rotulo="App"><?= e((string) $c['cliente_nome']) ?></td>
<?php if ($diretor): ?><td data-rotulo="Usuário"><?= e((string) $c['usuario_nome']) ?></td><?php endif ?>
<td data-rotulo="Acesso"><?= str_contains((string) $c['escopo'], 'escrever') ? 'Ler e alterar' : 'Só ler' ?></td>
<td data-rotulo="Autorizado em"><?= e($quando($c['criado_em'])) ?></td>
<td data-rotulo="Último uso"><?= e($quando($c['ultimo_uso_em'])) ?></td>
<td>
<form method="post" action="<?= BASE ?>/conexoes/<?= (int) $c['id'] ?>/revogar" data-confirmar="Revogar o acesso de <?= e((string) $c['cliente_nome']) ?>?">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<button type="submit" class="botao-perigo">Revogar</button>
</form>
</td>
</tr>
<?php endforeach ?>
</tbody>
</table>
<?php endif ?>
```

- [ ] **Step 5: Link na navegação** — em `app/views/layout.php`, dentro de `<div class="nav-rodape">`, logo antes de `<?php if ($diretor): ?>`:

```php
      <a class="nav-extra" href="<?= BASE ?>/conexoes" title="Conexões"<?= $ativo === 'conexoes' ? ' aria-current="page"' : '' ?>><?= $icone('admin') ?><span class="nav-rotulo">Conexões</span></a>
```

(Se houver ícone mais adequado no mapa `$icones` do layout, use-o; não desenhe ícone novo nesta sprint.)

- [ ] **Step 6: "via Claude" na linha do tempo** — em `app/views/demandas_detalhe.php:256`, trocar por:

```php
<span class="timeline-quando"><?= e((string) $evt['quando']) ?> · <?= e((string) ($evt['usuario_nome'] ?? '—')) ?><?= ($evt['origem'] ?? null) === 'mcp' ? ' · via Claude' : '' ?></span>
```

(`linhaDoTempo` já faz `SELECT m.*`, então `origem` chega sem mudar o controller.)

- [ ] **Step 7: Retenção** — em `app/Services/Retencao::expurgar`, antes do `return`:

```php
        $outros = 0;
        foreach ([
            'DELETE FROM mcp_log WHERE criado_em < DATE_SUB(?, INTERVAL 12 MONTH)',
            'DELETE FROM oauth_codigo WHERE expira_em < DATE_SUB(?, INTERVAL 12 MONTH)',
            'DELETE FROM oauth_token WHERE refresh_expira_em < DATE_SUB(?, INTERVAL 12 MONTH)',
        ] as $sql) {
            $st = $pdo->prepare($sql);
            $st->execute([$hoje]);
            $outros += $st->rowCount();
        }
```

e `return $alertas + $logins + $outros;`.

- [ ] **Step 8: Rodar tudo**

Run: `docker exec scda-web php tests/run.php` → `0 falha(s)`.

- [ ] **Step 9: Commit**

```bash
git add app/Controllers/OAuth.php app/views/conexoes.php app/views/layout.php app/views/demandas_detalhe.php app/Services/Retencao.php tests/OAuthTest.php tests/RetencaoTest.php
git commit -m "feat: tela Conexões, marca via Claude e retenção dos logs da ponte"
```

---

### Task 8: Verificação manual, telas a 360 px e documentação

**Files:**
- Create: `docs/testes/sprint-9.md`
- Modify: `CLAUDE.md`, `docs/superpowers/specs/2026-12-11-ponte-mcp-design.md`

- [ ] **Step 1: Telas** — `impeccable critique` e `audit` em `oauth_autorizar.php` e `conexoes.php`; conferir a 360 px no navegador (pane do app ou `resize_window` mobile) em claro e escuro. Sem erro em `storage/logs/php.log`.

- [ ] **Step 2: Fluxo real com Claude Code (local)**

```powershell
claude mcp add --transport http scda-local http://localhost:8083/mcp --client-id claude-code
```

Dentro do Claude Code: `/mcp` → autenticar → abre `http://localhost:8083/oauth/autorizar` → login → Autorizar. Depois pedir, em linguagem natural: o Painel do Dia; criar uma demanda de teste; mudar o status dela para em execução com próxima ação; criar e concluir uma subtarefa; delegar; marcar e remarcar uma reunião. Conferir no SCDA: os registros existem, a linha do tempo mostra "via Claude", `/conexoes` mostra o acesso e, depois de Revogar, a próxima chamada volta 401.

Se o `claude mcp add` desta versão não aceitar `--client-id`, rode `claude mcp add --help` e use a opção de OAuth equivalente; anote no registro.

- [ ] **Step 3: Conferir a versão de protocolo que chegou**

```powershell
docker exec scda-web php -r "require 'app/bootstrap.php'; print_r(db()->query('SELECT DISTINCT versao_protocolo FROM mcp_log')->fetchAll());"
```

Anote no registro.

- [ ] **Step 4: Registro `docs/testes/sprint-9.md`** — no formato das sprints anteriores: critérios Dado/Quando/Então, total de testes (`docker exec scda-web php tests/run.php | tail -1`), resultado do Step 2, telas a 360 px, pendências de homologação:
  - conector no claude.ai (web e app do celular) contra `https://radl.com.br/demanda/mcp`, com client_id `claude-ai` nas configurações avançadas;
  - conferir no HostGator que `/demanda/.well-known/*` chega ao PHP e que o `Authorization` passa (`.htaccess`);
  - se o claude.ai exigir DCR/CIMD, abrir item.

- [ ] **Step 5: Atualizar a spec** — em `2026-12-11-ponte-mcp-design.md`:
  - migração 015 com `oauth_token.codigo_id` como família (não `familia`), redirect_uris separadas por espaço;
  - consentimento devolve com header `Refresh` em vez de CSP por rota;
  - "Conexões" é a página `/conexoes`, para todos os papéis (não há página de perfil);
  - `marcar_reuniao` não sincroniza na hora (cron, como a tela);
  - ferramentas `buscar_demandas` → `listar_demandas` com `q`; acrescentada `listar_usuarios`.

- [ ] **Step 6: CLAUDE.md** — "Estado atual": Sprint 9 (ponte MCP) com o total de testes; "Schema": migrações 001–015, próxima = `016_….sql`; "Fora do escopo": OAuth deixa de ser exclusão (a ponte MCP usa OAuth próprio do SCDA).

- [ ] **Step 7: Commit**

```bash
git add docs/testes/sprint-9.md docs/superpowers/specs/2026-12-11-ponte-mcp-design.md CLAUDE.md
git commit -m "docs: registro da Sprint 9 e ajustes da spec"
```

---

## DoD da sprint

- `docker exec scda-web php tests/run.php` → 0 falhas.
- Fluxo OAuth completo e uma ferramenta de cada tipo executadas pelo Claude Code local.
- Telas de consentimento e Conexões a 360 px, claro e escuro, aprovadas no `impeccable critique`.
- Sem erro novo em `storage/logs/php.log`.
- Homologação no claude.ai/celular listada como pendente até o deploy HTTPS.
