# Sprint 1 — Acesso e estrutura: plano de implementação

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. Leia antes a skill `scda-dev`.

**Goal:** Login com bloqueio, CSRF e permissão por bloco, mais os cadastros de usuários, blocos e pessoas, com redefinição de senha por link.

**Architecture:** `Http\Sessao` embrulha o array da sessão e é injetável. `Http\Requisicao` carrega essa sessão. `Http\Guarda` lê o terceiro elemento opcional da rota (`publico`, `papel`, `bloco`) antes do controller. Regra de login, bloqueio, CSRF, visibilidade e senha fica em `app/Services/`. O controller só valida entrada, chama o Service e devolve `Http\Resposta`. E-mail em dev grava arquivo em `storage/logs/mail/`.

**Tech Stack:** PHP 8.3 (container `scda-web`), MariaDB 11.8, `password_hash` com `PASSWORD_ARGON2ID`, CSS já existente em `public/assets/css/`. Sem Composer. Sem migração nova: a 011 já criou `redefinicao_senha`, `usuario.senha_alterada_em`, `usuario_bloco.responsavel` e `tentativa_login.user_agent`.

**Histórias:** US-003, US-004, US-005, US-006, US-007, US-008, US-009, US-010, US-060 (gravação), US-061, US-R1, US-R2. Fora: 2FA, cartões Operação/Integrações, tela de Parâmetros. Roadmap: `docs/superpowers/plans/2026-11-28-roadmap-fase1.md`.

## Global Constraints

- PHP só no container: `docker exec scda-web php …`. O PHP do Windows não serve.
- PDO: `query()` sem valor externo; `prepare()`/`execute()` quando o valor vem de fora. Sem `PDO::exec`.
- Textos de interface em pt-BR. Datas exibidas em dd/mm/aaaa. Fuso `America/Sao_Paulo`.
- CSP: sem `style=` e sem `<script>` inline. Cor de bloco por classe `.bloco-N`.
- Toda rota em `app/rotas.php` declara o terceiro elemento. Rota sem terceiro elemento não passa pela `Guarda` (os testes do roteador falso do Sprint 0 dependem disso).
- `GET /saude` permanece público. `GET /` passa a exigir sessão.
- Senha: ≥ 12 caracteres, com pelo menos uma letra e um número. Hash Argon2id.
- E-mail de login e de usuário novo só no domínio `@saudeamericana.com.br`.
- Mensagem de falha de login é a mesma para e-mail inexistente, senha errada e usuário inativo.
- Após 5 falhas em 15 minutos, por e-mail ou por IP, a tentativa seguinte é bloqueada.
- Token de redefinição: SHA-256 no banco, 30 minutos, uso único. A página de pedido responde o mesmo texto para e-mail existente ou não.
- Trocar a senha grava `usuario.senha_alterada_em`. Sessão cuja `entrada_em` é anterior a esse instante cai.
- Diretor vê todos os blocos, inclusive "A classificar". Servidor e Consulta não veem "A classificar", mesmo se houver linha em `usuario_bloco`.
- Consulta não grava, mesmo com `nivel = edicao` na matriz. Servidor em leitura não grava.
- Não há schema novo. Não editar migrações 001–011.
- Commit em pt-BR, imperativo (`feat:`, `test:`, `docs:`). Não commitar `.env`, `.cursor/` nem `.superpowers/`.

---

## Mapa de arquivos

| Arquivo | Responsabilidade |
|---|---|
| `app/Http/Sessao.php` | Array da sessão, regenerar id, apagar, parâmetros do cookie |
| `app/Http/Requisicao.php` | Ganha `?Sessao $sessao` no fim do construtor |
| `app/Http/Guarda.php` | Público, papel, bloco, CSRF em todo POST com regra |
| `app/Http/Roteador.php` | Lê `$destino[2]` e chama a Guarda |
| `app/Http/View.php` | `entrada()` sem navegação; `pagina()` repassa `usuario` e `sessao` ao layout |
| `app/Services/Auth.php` | Entrar, sair, usuário atual, mensagens |
| `app/Services/Csrf.php` | Emitir e conferir token |
| `app/Services/Email.php` | Grava `.eml` em `storage/logs/mail/` |
| `app/Services/Redefinicao.php` | Pedir link e trocar senha |
| `app/Services/Acesso.php` | `blocosVisiveis`, `podeVerBloco`, `podeEditar` |
| `app/Services/Auditoria.php` | Linha em `movimentacao` |
| `app/Services/Usuarios.php` | Criar, atualizar, desativar |
| `app/Services/Blocos.php` | Salvar, desativar, excluir, confirmar lista |
| `app/Services/Pessoas.php` | Salvar, desativar, recusar exclusão se houver demanda |
| `app/Controllers/Sessao.php` | Login, sair, pedir senha, nova senha |
| `app/Controllers/Admin.php` | Hub |
| `app/Controllers/Usuarios.php` | Telas de usuário |
| `app/Controllers/Blocos.php` | Telas de bloco |
| `app/Controllers/Pessoas.php` | Telas de pessoa |
| `app/views/layout_entrada.php` | HTML das telas sem menu |
| `app/views/login.php`, `senha_pedir.php`, `senha_nova.php` | As três telas de acesso |
| `app/views/admin.php`, `usuarios_*.php`, `blocos_*.php`, `pessoas_*.php` | Cadastros |
| `app/views/erros/403.php` | Sem permissão |
| `tests/suporte.php` | `criarUsuario`, `criarBloco`, `criarDemanda`, `sessaoDe` |
| `tests/AuthTest.php`, `AcessoTest.php`, `CadastroTest.php` | Testes do sprint |
| `public/index.php` | `session_start` com o cookie certo, antes de `Requisicao::doAmbiente()` |
| `public/assets/css/app.css` | Campos, botão, alerta, tabela |
| `docs/testes/sprint-1.md` | Registro manual |

Demandas abertas = `status` fora de `concluida` e `arquivada`. Delegações abertas = `status_cobranca` em `pendente` ou `cobrada`.

---

### Task 0: Branch de trabalho

- [ ] **Step 1: Criar a branch a partir de `main`**

```powershell
git -C E:\xampp\htdocs\demanda switch -c sprint-1
```

Expected: `Switched to a new branch 'sprint-1'`. O Docker monta esta pasta; não criar worktree.

- [ ] **Step 2: Container**

```powershell
docker ps --filter name=scda-web --format "{{.Names}} {{.Status}}"
```

Expected: `scda-web Up …`. Se não estiver: `docker compose up -d --build`.

---

### Task 1: Sessão injetável e cookie

**Files:**
- Create: `app/Http/Sessao.php`, `tests/SessaoTest.php`
- Modify: `app/Http/Requisicao.php`, `public/index.php`

**Interfaces:**
- Produces: `Http\Sessao::__construct(array &$dados, ?callable $regenerar = null)`, `get(string $chave, mixed $padrao = null): mixed`, `put(string $chave, mixed $valor): void`, `regenerar(): void`, `apagar(): void`, `parametrosCookie(bool $https): array`, `doAmbiente(): self`
- Produces: `Requisicao` com sexto argumento `?Http\Sessao $sessao = null`

- [ ] **Step 1: Escrever os testes**

`tests/SessaoTest.php`:

```php
<?php
declare(strict_types=1);

use Http\Sessao;

function test_sessao_guarda_e_regenera(): void
{
    $dados = [];
    $vezes = 0;
    $sessao = new Sessao($dados, static function () use (&$vezes): void {
        $vezes++;
    });
    $sessao->put('usuario_id', 7);
    $sessao->regenerar();
    igual(7, $sessao->get('usuario_id'));
    igual(7, $dados['usuario_id']);
    igual(1, $vezes);
    $sessao->apagar();
    igual(null, $sessao->get('usuario_id'));
}

function test_cookie_seguro_so_em_https(): void
{
    $http = Sessao::parametrosCookie(false);
    $https = Sessao::parametrosCookie(true);
    igual([true, 'Lax', false, '/'], [$http['httponly'], $http['samesite'], $http['secure'], $http['path']]);
    igual(true, $https['secure']);
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php sessao`
Expected: FAIL com `Class "Http\Sessao" not found`.

- [ ] **Step 3: Implementar `Sessao` e o argumento em `Requisicao`**

`app/Http/Sessao.php`:

```php
<?php
declare(strict_types=1);

namespace Http;

final class Sessao
{
    private array $dados;

    public function __construct(array &$dados, private $regenerar = null)
    {
        $this->dados = &$dados;
    }

    public static function doAmbiente(): self
    {
        return new self($_SESSION, static function (): void {
            session_regenerate_id(true);
        });
    }

    /** @return array{lifetime:int,path:string,secure:bool,httponly:bool,samesite:string} */
    public static function parametrosCookie(bool $https): array
    {
        return [
            'lifetime' => 0,
            'path' => '/',
            'secure' => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ];
    }

    public function get(string $chave, mixed $padrao = null): mixed
    {
        return $this->dados[$chave] ?? $padrao;
    }

    public function put(string $chave, mixed $valor): void
    {
        $this->dados[$chave] = $valor;
    }

    public function regenerar(): void
    {
        if ($this->regenerar !== null) {
            ($this->regenerar)();
        }
    }

    public function apagar(): void
    {
        $this->dados = [];
    }
}
```

Em `app/Http/Requisicao.php`, acrescentar o parâmetro no construtor, depois de `$servidor`:

```php
public readonly ?Sessao $sessao = null,
```

Em `doAmbiente()`, passar a sessão quando ela já estiver ativa:

```php
session_status() === PHP_SESSION_ACTIVE ? Sessao::doAmbiente() : null,
```

- [ ] **Step 4: Abrir a sessão no front controller**

No início de `public/index.php`, depois do `require` do bootstrap e antes do `try`:

```php
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params(Http\Sessao::parametrosCookie($https));
session_start();
```

O `use Http\Sessao;` não é obrigatório se a chamada for qualificada, como acima.

- [ ] **Step 5: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `24 teste(s), 0 falha(s)`.

- [ ] **Step 6: Commit**

```powershell
git add app/Http/Sessao.php app/Http/Requisicao.php public/index.php tests/SessaoTest.php
git commit -m "feat: sessão injetável e cookie HttpOnly SameSite=Lax"
```

---

### Task 2: Entrar, domínio, inativo e bloqueio

**Files:**
- Create: `app/Services/Auth.php`, `tests/suporte.php`, `tests/AuthTest.php`
- Modify: `tests/run.php` (um `require` de `suporte.php` logo após `assert.php`)

**Interfaces:**
- Consumes: `db()`, `e()` não é usado aqui
- Produces: `Services\Auth::entrar(string $email, string $senha, string $ip, string $userAgent, Http\Sessao $sessao): array{ok:bool,erro:?string,usuario_id:?int}`
- Produces: `Services\Auth::MSG_GENERICA = 'E-mail ou senha incorretos.'`, `MSG_DOMINIO = 'Use o e-mail @saudeamericana.com.br.'`
- Produces: `criarUsuario(string $email, string $papel = 'servidor', string $senha = 'senha1234abcd', int $ativo = 1): int`

`entrar` grava `tentativa_login` (`email`, `ip`, `user_agent`, `sucesso`, `motivo`). Motivos: `dominio`, `inativo`, `senha`, `bloqueado`, `ok`. Antes de verificar a senha, se já houver 5 linhas com `sucesso = 0` nos últimos 15 minutos para aquele e-mail **ou** para aquele IP, devolve `ok = false`, `erro` começando com `Acesso bloqueado até `, motivo `bloqueado`, e não cria mais uma linha. Senha errada, e-mail inexistente e usuário inativo devolvem `MSG_GENERICA`. Se ainda restam tentativas, o erro continua com ` Faltam N tentativas.` ou ` Falta 1 tentativa.` (N = 5 − falhas já gravadas nesta tentativa). Domínio fora devolve `MSG_DOMINIO` e também conta como falha. Sucesso: `ok = true`, `usuario_id` preenchido, `sessao` com `usuario_id` e `entrada_em` em `Y-m-d H:i:s`, `regenerar()` chamado, `usuario.ultimo_acesso` atualizado.

- [ ] **Step 1: Suporte e testes**

`tests/suporte.php`:

```php
<?php
declare(strict_types=1);

use Http\Sessao;

function criarUsuario(string $email, string $papel = 'servidor', string $senha = 'senha1234abcd', int $ativo = 1): int
{
    $hash = password_hash($senha, PASSWORD_ARGON2ID);
    db()->prepare('INSERT INTO usuario (nome, email, senha_hash, papel, ativo) VALUES (?,?,?,?,?)')
        ->execute(['Teste', $email, $hash, $papel, $ativo]);
    return (int) db()->lastInsertId();
}

function sessaoVazia(): Sessao
{
    $dados = [];
    return new Sessao($dados, static function (): void {
    });
}
```

O `require __DIR__ . '/suporte.php';` entra em `tests/run.php` imediatamente depois de `require __DIR__ . '/assert.php';`.

`tests/AuthTest.php` com as funções abaixo. A senha usada é `senha1234abcd`.

```php
<?php
declare(strict_types=1);

use Services\Auth;

function test_us003_dominio_fora_de_saudeamericana_rejeitado(): void
{
    $r = Auth::entrar('a@gmail.com', 'senha1234abcd', '10.0.0.1', 'teste', sessaoVazia());
    igual(false, $r['ok']);
    igual(Auth::MSG_DOMINIO, $r['erro']);
}

function test_us003_senha_errada_msg_generica(): void
{
    criarUsuario('ana@saudeamericana.com.br');
    $r = Auth::entrar('ana@saudeamericana.com.br', 'errada1234abcd', '10.0.0.2', 'ua', sessaoVazia());
    igual(false, $r['ok']);
    confere(str_starts_with((string) $r['erro'], Auth::MSG_GENERICA), (string) $r['erro']);
    $r2 = Auth::entrar('ninguem@saudeamericana.com.br', 'senha1234abcd', '10.0.0.3', 'ua', sessaoVazia());
    confere(str_starts_with((string) $r2['erro'], Auth::MSG_GENERICA), (string) $r2['erro']);
}

function test_us003_inativo_negado(): void
{
    criarUsuario('inativo@saudeamericana.com.br', 'servidor', 'senha1234abcd', 0);
    $r = Auth::entrar('inativo@saudeamericana.com.br', 'senha1234abcd', '10.0.0.4', 'ua', sessaoVazia());
    igual(false, $r['ok']);
    confere(str_starts_with((string) $r['erro'], Auth::MSG_GENERICA), (string) $r['erro']);
    $motivo = db()->prepare('SELECT motivo FROM tentativa_login WHERE email = ?');
    $motivo->execute(['inativo@saudeamericana.com.br']);
    igual('inativo', $motivo->fetchColumn());
}

function test_us003_login_ok_grava_sessao(): void
{
    $id = criarUsuario('ok@saudeamericana.com.br');
    $vezes = 0;
    $dados = [];
    $sessao = new Http\Sessao($dados, static function () use (&$vezes): void {
        $vezes++;
    });
    $r = Auth::entrar('ok@saudeamericana.com.br', 'senha1234abcd', '10.0.0.5', 'ua-ok', $sessao);
    igual(true, $r['ok']);
    igual($id, $r['usuario_id']);
    igual($id, $sessao->get('usuario_id'));
    confere(is_string($sessao->get('entrada_em')) && $sessao->get('entrada_em') !== '', 'entrada_em');
    igual(1, $vezes);
}

function test_us005_sexta_tentativa_em_15min_bloqueia(): void
{
    criarUsuario('lock@saudeamericana.com.br');
    for ($i = 0; $i < 5; $i++) {
        Auth::entrar('lock@saudeamericana.com.br', 'errada1234abcd', '10.1.0.1', 'ua', sessaoVazia());
    }
    $r = Auth::entrar('lock@saudeamericana.com.br', 'senha1234abcd', '10.1.0.1', 'ua', sessaoVazia());
    igual(false, $r['ok']);
    confere(str_starts_with((string) $r['erro'], 'Acesso bloqueado até '), (string) $r['erro']);
}

function test_us005_bloqueio_expira(): void
{
    criarUsuario('expira@saudeamericana.com.br');
    $ins = db()->prepare('INSERT INTO tentativa_login (email, ip, user_agent, sucesso, motivo, criado_em) VALUES (?,?,?,?,?, NOW() - INTERVAL 16 MINUTE)');
    for ($i = 0; $i < 5; $i++) {
        $ins->execute(['expira@saudeamericana.com.br', '10.1.0.2', 'ua', 0, 'senha']);
    }
    $r = Auth::entrar('expira@saudeamericana.com.br', 'senha1234abcd', '10.1.0.2', 'ua', sessaoVazia());
    igual(true, $r['ok']);
}

function test_us005_bloqueio_por_ip(): void
{
    criarUsuario('vitima@saudeamericana.com.br');
    $ins = db()->prepare('INSERT INTO tentativa_login (email, ip, user_agent, sucesso, motivo) VALUES (?,?,?,?,?)');
    for ($i = 0; $i < 5; $i++) {
        $ins->execute(["outro{$i}@saudeamericana.com.br", '10.9.9.9', 'ua', 0, 'senha']);
    }
    $r = Auth::entrar('vitima@saudeamericana.com.br', 'senha1234abcd', '10.9.9.9', 'ua', sessaoVazia());
    igual(false, $r['ok']);
    confere(str_starts_with((string) $r['erro'], 'Acesso bloqueado até '), (string) $r['erro']);
}

function test_us005_tentativa_grava_email_ip_ua_resultado(): void
{
    criarUsuario('log@saudeamericana.com.br');
    Auth::entrar('log@saudeamericana.com.br', 'errada1234abcd', '10.2.2.2', 'NavegadorTeste', sessaoVazia());
    $st = db()->prepare('SELECT email, ip, user_agent, sucesso, motivo FROM tentativa_login WHERE email = ?');
    $st->execute(['log@saudeamericana.com.br']);
    $linha = $st->fetch();
    igual('log@saudeamericana.com.br', $linha['email']);
    igual('10.2.2.2', $linha['ip']);
    igual('NavegadorTeste', $linha['user_agent']);
    igual(0, (int) $linha['sucesso']);
    igual('senha', $linha['motivo']);
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php us003`
Expected: FAIL com `Class "Services\Auth" not found`.

- [ ] **Step 3: Implementar `Auth`**

`app/Services/Auth.php` implementa exatamente as regras da seção Interfaces. Normalizar o e-mail com `trim` e `mb_strtolower`. Domínio: `str_ends_with($email, '@saudeamericana.com.br')`. Contagem:

```php
private static function falhas(string $coluna, string $valor): int
{
    $st = db()->prepare(
        "SELECT COUNT(*) FROM tentativa_login WHERE sucesso = 0 AND {$coluna} = ? AND criado_em >= NOW() - INTERVAL 15 MINUTE"
    );
    $st->execute([$valor]);
    return (int) $st->fetchColumn();
}
```

`$coluna` só pode ser a string literal `email` ou `ip` escolhida no código, nunca o valor do pedido. Bloqueio se `falhas('email', $email) >= 5 || falhas('ip', $ip) >= 5`. A hora do desbloqueio é `MAX(criado_em)` dessas linhas mais 15 minutos, formatada com `date('H:i', strtotime($max . ' +15 minutes'))`.

Ao sucesso, `UPDATE usuario SET ultimo_acesso = NOW() WHERE id = ?`. `entrada_em` da sessão = `date('Y-m-d H:i:s')`.

A mensagem de senha errada usa o número de falhas **depois** de gravar a linha atual. Com 4 falhas prévias, esta é a 5ª: texto `Auth::MSG_GENERICA . ' Falta 1 tentativa.'` não se aplica; restam `5 - falhas`. Se `restam === 1`, ` Falta 1 tentativa.`. Se `restam <= 0`, a mensagem é a de bloqueio (a 5ª falha já trava a resposta; a 6ª encontra a contagem >= 5 antes da senha).

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `32 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit**

```powershell
git add app/Services/Auth.php tests/suporte.php tests/AuthTest.php tests/run.php
git commit -m "feat: login com domínio institucional e bloqueio de 15 minutos"
```

---

### Task 3: CSRF, guarda e tela de login

**Files:**
- Create: `app/Services/Csrf.php`, `app/Http/Guarda.php`, `app/views/layout_entrada.php`, `app/views/login.php`, `app/views/erros/403.php`, `app/Controllers/Sessao.php`
- Modify: `app/Http/Roteador.php`, `app/rotas.php`, `public/assets/css/app.css`, `tests/HttpTest.php`, `tests/AuthTest.php`

**Interfaces:**
- Consumes: `Auth::entrar`, `Sessao`, `Requisicao::$sessao`
- Produces: `Services\Csrf::emitir(Http\Sessao $sessao): string`, `confere(?Http\Sessao $sessao, array $corpo): bool`
- Produces: `Http\Guarda::autorizar(Http\Requisicao $req, array $regra, array $parametros): ?Http\Resposta`
- Produces: `Http\View::entrada(string $modelo, string $titulo, array $dados = []): string`
- Produces: rotas `GET /login` e `POST /login` e `POST /sair` com `['publico' => true]`; `GET /` com `['papel' => ['diretor','servidor','consulta']]`; `GET /saude` com `['publico' => true]`

`Auth::usuarioAtual(?Sessao $sessao): ?array` nasce nesta task. Lê `usuario_id`, devolve a linha de `usuario` se `ativo = 1`. Se `senha_alterada_em` não é nulo e é maior que `entrada_em`, devolve null.

`Guarda`: se `publico` não está setado, exige `Auth::usuarioAtual`. Sem usuário, `Resposta::redirecionar('/login')`. Se `papel` está setado e o papel do usuário não está na lista, HTML 403 com o texto `Sem permissão`. POST cuja rota tem terceiro elemento sem `_csrf` válido: status 403, corpo com `Token inválido`, e `error_log('csrf recusado em ' . $caminho)`. Rota sem terceiro elemento: o roteador não chama a Guarda.

`usuarioAtual(?Sessao): ?array` lê `usuario_id` e devolve a linha de `usuario` se `ativo = 1`. Se `senha_alterada_em` não é nulo e é maior que `entrada_em`, devolve null.

Login HTTP: `GET /login` mostra o formulário com `name="_csrf"` e `name="email"`. `POST /login` válido redireciona para `/`. `POST /sair` apaga a sessão e redireciona para `/login`.

- [ ] **Step 1: Acrescentar os testes ao fim de `tests/AuthTest.php`**

```php
function test_us004_form_tem_token(): void
{
    $sessao = sessaoVazia();
    $r = (new Http\Roteador(require RAIZ . '/app/rotas.php'))->despachar(
        new Http\Requisicao('GET', '/login', [], [], [], $sessao)
    );
    igual(200, $r->status);
    contem('name="_csrf"', $r->corpo);
    contem('name="email"', $r->corpo);
}

function test_us004_post_sem_csrf_403_e_loga(): void
{
    $log = RAIZ . '/storage/logs/php.log';
    $pos = is_file($log) ? filesize($log) : 0;
    $r = (new Http\Roteador(require RAIZ . '/app/rotas.php'))->despachar(
        new Http\Requisicao('POST', '/login', [], ['email' => 'a@saudeamericana.com.br', 'senha' => 'x'], [], sessaoVazia())
    );
    igual(403, $r->status);
    contem('Token inválido', $r->corpo);
    contem('csrf recusado', substr((string) file_get_contents($log), $pos));
}

function test_us004_login_regenera_id(): void
{
    criarUsuario('regen@saudeamericana.com.br');
    $vezes = 0;
    $dados = [];
    $sessao = new Http\Sessao($dados, static function () use (&$vezes): void {
        $vezes++;
    });
    $token = Services\Csrf::emitir($sessao);
    $r = (new Http\Roteador(require RAIZ . '/app/rotas.php'))->despachar(new Http\Requisicao(
        'POST',
        '/login',
        [],
        ['email' => 'regen@saudeamericana.com.br', 'senha' => 'senha1234abcd', '_csrf' => $token],
        ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'teste'],
        $sessao
    ));
    igual(302, $r->status);
    igual('/', $r->cabecalhos['Location']);
    confere($vezes >= 1, 'deveria regenerar o id');
}

function test_us003_login_ok_redireciona_para_hoje(): void
{
    criarUsuario('hoje@saudeamericana.com.br', 'diretor');
    $sessao = sessaoVazia();
    $token = Services\Csrf::emitir($sessao);
    $r = (new Http\Roteador(require RAIZ . '/app/rotas.php'))->despachar(new Http\Requisicao(
        'POST',
        '/login',
        [],
        ['email' => 'hoje@saudeamericana.com.br', 'senha' => 'senha1234abcd', '_csrf' => $token],
        ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'teste'],
        $sessao
    ));
    igual([302, '/'], [$r->status, $r->cabecalhos['Location']]);
}
```

Em `tests/HttpTest.php`, `test_us001_raiz_responde_pelo_front_controller` e `test_us075_shell_tem_cinco_destinos_e_captura` passam a criar um diretor com `criarUsuario` e a despachar com `sessaoDe` (acrescente essa função em `tests/suporte.php`):

```php
function sessaoDe(int $usuarioId): Http\Sessao
{
    $dados = [
        'usuario_id' => $usuarioId,
        'entrada_em' => date('Y-m-d H:i:s'),
        '_csrf' => 'teste',
    ];
    return new Http\Sessao($dados, static function (): void {
    });
}
```

A requisição de `/` ganha essa sessão no sexto argumento. Sem sessão, `GET /` responde 302 para `/login`. Acrescente isso como assert no teste da raiz: uma segunda chamada sem sessão espera `[302, '/login']`.

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php us004_form`
Expected: FAIL porque `GET /login` ainda não existe (404) ou `Csrf` não existe.

- [ ] **Step 3: Csrf, Guarda, roteador, controller, views e CSS**

`Csrf::emitir` cria `bin2hex(random_bytes(32))` em `_csrf` se ainda não houver e devolve o valor. `confere` usa `hash_equals` entre o token da sessão e `(string) ($corpo['_csrf'] ?? '')`. Sessão nula ou token vazio falha.

`Roteador::despachar` deixa de assumir só dois elementos:

```php
foreach ($this->rotas as $padrao => $destino) {
    [$classe, $acao] = $destino;
    [$metodo, $caminho] = explode(' ', $padrao, 2);
    $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?<$1>\d+)', $caminho) . '$#';
    if ($metodo === $req->metodo && preg_match($regex, $req->caminho, $m)) {
        $parametros = array_map('intval', array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY));
        if (isset($destino[2]) && is_array($destino[2])) {
            $negado = Guarda::autorizar($req, $destino[2], $parametros);
            if ($negado !== null) {
                return $negado;
            }
        }
        return (new $classe())->$acao($req, ...$parametros);
    }
}
```

`Guarda` ainda não aplica `bloco` (a Task 5 faz). Nesta task, `papel` e `publico` e o CSRF bastam.

`View::entrada` renderiza `layout_entrada` com `titulo` e `conteudo`. `layout_entrada.php` repete o `<head>` de `layout.php` (viewport, tokens.css, app.css, `lang="pt-BR"`) e um `<main id="conteudo" class="conteudo entrada">` sem navegação.

`login.php` é um `<form method="post" action="/login">` com token, rótulos `E-mail` e `Senha`, botão `Entrar` e link `Esqueci minha senha` para `/senha/pedir`. Se `$erro` não for vazio, um `<p class="alerta" role="alert">`.

`erros/403.php`: `<h1>Sem permissão</h1><p>Você não pode abrir esta página.</p>`.

`Controllers\Sessao::entrar` no GET devolve a view. No POST chama `Auth::entrar` com `REMOTE_ADDR` e `HTTP_USER_AGENT` (vazios se faltarem). Sucesso: redirect `/`. Falha: 200 com o erro (não 302). `sair` chama `Auth::sair`, que faz `$sessao->apagar()` e redirect `/login`.

CSS a acrescentar no fim de `app.css` (sem inline no HTML):

```css
.entrada { max-width: 420px; margin: 0 auto; }
.campo { display: flex; flex-direction: column; gap: 6px; margin-bottom: 14px; }
.campo input, .campo select, .botao { min-height: var(--toque); font: inherit; }
.campo input, .campo select { width: 100%; padding: 8px 12px; border: 1px solid var(--campo-borda); border-radius: var(--raio); background: var(--superficie); color: var(--texto); }
.botao { display: inline-flex; align-items: center; justify-content: center; padding: 0 16px; border: 0; border-radius: var(--raio); background: var(--acao); color: var(--sobre-escuro); font-weight: 700; text-decoration: none; }
.alerta { background: var(--critico-fundo); color: var(--critico-texto); border: 1px solid var(--critico-borda); border-radius: var(--raio); padding: 10px 12px; }
.tabela { width: 100%; border-collapse: collapse; }
.tabela th, .tabela td { text-align: left; padding: 8px; border-bottom: 1px solid var(--divisor); }
```

`app/rotas.php` fica assim (as rotas de senha entram na Task 4; não as crie agora):

```php
return [
    'GET /' => [Controllers\Inicio::class, 'index', ['papel' => ['diretor', 'servidor', 'consulta']]],
    'GET /saude' => [Controllers\Inicio::class, 'saude', ['publico' => true]],
    'GET /login' => [Controllers\Sessao::class, 'formulario', ['publico' => true]],
    'POST /login' => [Controllers\Sessao::class, 'entrar', ['publico' => true]],
    'POST /sair' => [Controllers\Sessao::class, 'sair', ['papel' => ['diretor', 'servidor', 'consulta']]],
];
```

`Inicio::index` precisa continuar renderizando Hoje. A Guarda já barrou quem não tem sessão. Não mude o miolo de `index` além de seguir compilando.

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `36 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit**

```powershell
git add app/Services/Auth.php app/Services/Csrf.php app/Http/Guarda.php app/Http/Roteador.php app/Http/View.php app/Controllers/Sessao.php app/views app/rotas.php public/assets/css/app.css tests/AuthTest.php tests/HttpTest.php tests/suporte.php
git commit -m "feat: login com CSRF e rotas protegidas por papel"
```

---

### Task 4: Redefinição de senha

**Files:**
- Create: `app/Services/Email.php`, `app/Services/Redefinicao.php`, `app/views/senha_pedir.php`, `app/views/senha_nova.php`
- Modify: `app/Controllers/Sessao.php`, `app/rotas.php`, `tests/AuthTest.php`

**Interfaces:**
- Produces: `Services\Email::enviar(string $para, string $assunto, string $texto): string` (caminho do arquivo)
- Produces: `Services\Redefinicao::pedir(string $email, string $ip, ?int $solicitadoPor): void`
- Produces: `Services\Redefinicao::trocar(string $token, string $senha, string $confirmacao): ?string` (null = sucesso)
- Consumes: `Auth::usuarioAtual` (Task 3), que já devolve null quando `senha_alterada_em` é posterior a `entrada_em`

Texto único do pedido: `Se o e-mail estiver cadastrado, enviamos o link de redefinição.`

Política recusada: `A senha precisa de 12 caracteres, com letras e números.` Confirmação diferente: `A confirmação não confere.` Token vencido ou usado: `Este link venceu ou já foi usado.`

O e-mail contém a URL `env('APP_URL', 'http://localhost:8083') . '/senha/nova?token=' . $token`. O banco guarda `hash('sha256', $token)`. `expira_em` = `NOW() + INTERVAL 30 MINUTE`.

- [ ] **Step 1: Testes**

```php
function test_r1_resposta_igual_email_inexistente(): void
{
    criarUsuario('existe@saudeamericana.com.br');
    $a = corpoPedido('existe@saudeamericana.com.br');
    $b = corpoPedido('naoexiste@saudeamericana.com.br');
    igual($a, $b);
    contem('Se o e-mail estiver cadastrado, enviamos o link de redefinição.', $a);
}

function test_r1_token_expira_30min(): void
{
    $id = criarUsuario('prazo@saudeamericana.com.br');
    Services\Redefinicao::pedir('prazo@saudeamericana.com.br', '127.0.0.1', null);
    $minutos = db()->prepare('SELECT TIMESTAMPDIFF(MINUTE, NOW(), expira_em) FROM redefinicao_senha WHERE usuario_id = ?');
    $minutos->execute([$id]);
    $delta = (int) $minutos->fetchColumn();
    confere($delta >= 29 && $delta <= 30, "delta {$delta}");
}

function test_r2_politica_senha(): void
{
    $id = criarUsuario('pol@saudeamericana.com.br');
    $token = tokenDa($id);
    igual(
        'A senha precisa de 12 caracteres, com letras e números.',
        Services\Redefinicao::trocar($token, 'curta1', 'curta1')
    );
    igual(null, Services\Redefinicao::trocar($token, 'senha1234abcd', 'senha1234abcd'));
}

function test_r2_token_uso_unico(): void
{
    $id = criarUsuario('unico@saudeamericana.com.br');
    $token = tokenDa($id);
    igual(null, Services\Redefinicao::trocar($token, 'senha1234abcd', 'senha1234abcd'));
    igual('Este link venceu ou já foi usado.', Services\Redefinicao::trocar($token, 'senha1234abcd', 'senha1234abcd'));
}

function test_r2_sessao_anterior_a_troca_cai(): void
{
    $id = criarUsuario('cai@saudeamericana.com.br');
    $antiga = sessaoDe($id);
    $antiga->put('entrada_em', '2020-01-01 00:00:00');
    $token = tokenDa($id);
    igual(null, Services\Redefinicao::trocar($token, 'senha1234abcd', 'senha1234abcd'));
    igual(null, Services\Auth::usuarioAtual($antiga));
}
```

Helpers no mesmo arquivo (não são `test_`):

```php
function corpoPedido(string $email): string
{
    $sessao = sessaoVazia();
    $token = Services\Csrf::emitir($sessao);
    return (new Http\Roteador(require RAIZ . '/app/rotas.php'))->despachar(new Http\Requisicao(
        'POST',
        '/senha/pedir',
        [],
        ['email' => $email, '_csrf' => $token],
        ['REMOTE_ADDR' => '127.0.0.1'],
        $sessao
    ))->corpo;
}

function tokenDa(int $usuarioId): string
{
    $token = bin2hex(random_bytes(32));
    db()->prepare('INSERT INTO redefinicao_senha (usuario_id, token_hash, expira_em) VALUES (?, ?, NOW() + INTERVAL 30 MINUTE)')
        ->execute([$usuarioId, hash('sha256', $token)]);
    return $token;
}
```

`test_r1_token_expira_30min` também confere que o arquivo em `storage/logs/mail/` contém `/senha/nova?token=`. Apague os `.eml` criados no fim do teste. `corpoPedido` de um e-mail existente também gera arquivo: apague o diretório de teste ou os arquivos cujo conteúdo contém o e-mail do teste.

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php test_r1`
Expected: FAIL com rota ausente ou classe ausente.

O filtro `test_r1` casa `test_r1_…` porque o nome da função contém essa sequência.

- [ ] **Step 3: Implementar**

`Email::enviar` cria `storage/logs/mail/` e grava um arquivo `Ymd-His-` + 8 hex + `.eml` com `Para:`, `Assunto:` e o texto. Devolve o caminho.

`Redefinicao::pedir` não revela se o usuário existe. Se existe e `ativo = 1`, insere o token e chama `Email::enviar`. Usuário inativo ou inexistente não gera arquivo.

`trocar` recusa política e confirmação antes de olhar o token, para o teste de política poder usar um token válido e ainda assim falhar sem consumi-lo. Token inexistente, `usado_em` preenchido ou `expira_em < NOW()` devolve a mensagem de link vencido. Sucesso: `password_hash` Argon2id, `senha_alterada_em = NOW()`, `usado_em = NOW()`.

Rotas públicas:

```php
'GET /senha/pedir' => [Controllers\Sessao::class, 'pedirFormulario', ['publico' => true]],
'POST /senha/pedir' => [Controllers\Sessao::class, 'pedir', ['publico' => true]],
'GET /senha/nova' => [Controllers\Sessao::class, 'novaFormulario', ['publico' => true]],
'POST /senha/nova' => [Controllers\Sessao::class, 'nova', ['publico' => true]],
```

As views usam `layout_entrada`, rótulos visíveis, botão de no mínimo 44 px via a classe `.botao`, e o campo oculto `_csrf`. `GET /senha/nova` lê `token` da query e o recoloca num campo oculto `token`.

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `41 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit**

```powershell
git add app/Services/Email.php app/Services/Redefinicao.php app/Controllers/Sessao.php app/views/senha_pedir.php app/views/senha_nova.php app/rotas.php tests/AuthTest.php
git commit -m "feat: redefinição de senha com link de 30 minutos"
```

---

### Task 5: Permissão por bloco

**Files:**
- Create: `app/Services/Acesso.php`, `tests/AcessoTest.php`
- Modify: `app/Http/Guarda.php`, `app/Controllers/Blocos.php` (só o `ver` necessário aos testes), `app/rotas.php`, `app/views/blocos_ver.php`

**Interfaces:**
- Produces: `Acesso::blocosVisiveis(array $usuario): array` lista de ids
- Produces: `Acesso::podeVerBloco(array $usuario, int $blocoId): bool`
- Produces: `Acesso::podeEditar(array $usuario, int $blocoId): bool`
- Consumes: Guarda, quando `bloco => true`, olha o parâmetro `id` como id do bloco

Diretor: vê e edita todos, inclusive "A classificar". Servidor e Consulta: só blocos de `usuario_bloco` com `bloco.ativo = 1`, nunca o nome `A classificar`. `podeEditar` é falso para Consulta sempre, e para Servidor só com `nivel = edicao`. Negar a URL grava `movimentacao` (`entidade = acesso`, `campo = negado`, `valor_novo` = caminho, `usuario_id`, `ip`) e responde 403 com `Sem permissão`.

- [ ] **Step 1: Testes**

```php
<?php
declare(strict_types=1);

use Http\Requisicao;
use Http\Roteador;
use Services\Acesso;

function test_us009_a_classificar_so_diretor(): void
{
    $id = (int) db()->query("SELECT id FROM bloco WHERE nome = 'A classificar'")->fetchColumn();
    $diretor = ['id' => criarUsuario('dir@classificar.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $servidor = ['id' => criarUsuario('srv@classificar.saudeamericana.com.br'), 'papel' => 'servidor'];
    confere(Acesso::podeVerBloco($diretor, $id), 'diretor');
    confere(!Acesso::podeVerBloco($servidor, $id), 'servidor');
}

function test_us009_diretor_ve_todos(): void
{
    $diretor = ['id' => criarUsuario('dir@todos.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $ids = Acesso::blocosVisiveis($diretor);
    $total = (int) db()->query('SELECT COUNT(*) FROM bloco WHERE ativo = 1')->fetchColumn();
    igual($total, count($ids));
}

function test_us009_servidor_bloco_b_403_e_registra(): void
{
    $a = criarBloco('Bloco A teste');
    $b = criarBloco('Bloco B teste');
    $uid = criarUsuario('srv@ab.saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')->execute([$uid, $a, 'edicao']);
    $r = (new Roteador(require RAIZ . '/app/rotas.php'))->despachar(new Requisicao(
        'GET',
        '/blocos/' . $b,
        [],
        [],
        ['REMOTE_ADDR' => '10.0.0.8'],
        sessaoDe($uid)
    ));
    igual(403, $r->status);
    $n = db()->prepare("SELECT COUNT(*) FROM movimentacao WHERE entidade = 'acesso' AND campo = 'negado' AND usuario_id = ?");
    $n->execute([$uid]);
    confere((int) $n->fetchColumn() === 1, 'deveria registrar o acesso negado');
}

function test_us008_leitura_nao_edita(): void
{
    $bloco = criarBloco('Só leitura');
    $uid = criarUsuario('lei@saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')->execute([$uid, $bloco, 'leitura']);
    $usuario = ['id' => $uid, 'papel' => 'servidor'];
    confere(Acesso::podeVerBloco($usuario, $bloco), 'vê');
    confere(!Acesso::podeEditar($usuario, $bloco), 'não edita');
}

function test_us010_consulta_post_rejeitado(): void
{
    $bloco = criarBloco('Consulta');
    $uid = criarUsuario('consulta@saudeamericana.com.br', 'consulta');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')->execute([$uid, $bloco, 'edicao']);
    $sessao = sessaoDe($uid);
    $r = (new Roteador(require RAIZ . '/app/rotas.php'))->despachar(new Requisicao(
        'POST',
        '/blocos/' . $bloco,
        [],
        ['_csrf' => 'teste', 'nome' => 'Consulta', 'sigla' => 'C', 'paleta' => '1', 'ativo' => '1'],
        ['REMOTE_ADDR' => '127.0.0.1'],
        $sessao
    ));
    igual(403, $r->status);
}
```

Acrescente `criarBloco` em `tests/suporte.php`:

```php
function criarBloco(string $nome): int
{
    db()->prepare('INSERT INTO bloco (nome, sigla, cor, ordem, ativo) VALUES (?,?,?,?,1)')
        ->execute([$nome, $nome, '#64748B', 50]);
    return (int) db()->lastInsertId();
}
```

`sessaoDe` já gravou `_csrf = teste`. `Csrf::confere` precisa aceitar esse valor. `emitir` não pode trocar um token já presente.

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php us009`
Expected: FAIL com `Class "Services\Acesso" not found` ou rota `/blocos/{id}` ausente.

- [ ] **Step 3: Implementar**

`GET /blocos/{id}` → `Controllers\Blocos::ver`, regra `['papel' => ['diretor','servidor','consulta'], 'bloco' => true]`.

`POST /blocos/{id}` → `Controllers\Blocos::salvar`, regra `['papel' => ['diretor','servidor'], 'bloco' => true]`. A Guarda, na regra com `bloco`, chama `podeVerBloco` no GET e `podeEditar` no POST. Consulta perde no `podeEditar`. Servidor de outro bloco perde no `podeVerBloco`.

`ver` desta task pode renderizar só `<h1><?= e($bloco['nome']) ?></h1>`. O formulário completo é a Task 7. `salvar` ainda pode responder 200 vazio se a Guarda deixou passar: o teste da Consulta não chega nele.

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `46 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit**

```powershell
git add app/Services/Acesso.php app/Http/Guarda.php app/Controllers/Blocos.php app/views/blocos_ver.php app/rotas.php tests/AcessoTest.php tests/suporte.php
git commit -m "feat: permissão por bloco na rota e na consulta"
```

---

### Task 6: Usuários

**Files:**
- Create: `app/Services/Auditoria.php`, `app/Services/Usuarios.php`, `app/Controllers/Usuarios.php`, `app/views/usuarios_lista.php`, `app/views/usuarios_form.php`
- Modify: `app/rotas.php`, `tests/CadastroTest.php`

**Interfaces:**
- Produces: `Auditoria::registrar(string $entidade, int $entidadeId, string $campo, ?string $antes, ?string $depois, ?int $usuarioId, ?string $ip): void`
- Produces: `Usuarios::criar(array $entrada, int $autorId, string $ip): int`
- Produces: `Usuarios::atualizar(int $id, array $entrada, int $autorId, string $ip): array{aviso:?string}`

Usuário novo: papel padrão `servidor`, zero linhas em `usuario_bloco`, e-mail institucional, senha aleatória (não é a senha do formulário) e um e-mail de redefinição disparado por `Redefinicao::pedir`. Papel `consulta` só aceita níveis `leitura` na matriz; `edicao` recusada com a frase `Consulta não edita.`. Diretor não grava matriz. Desativar com delegação `pendente` ou `cobrada` ainda grava `ativo = 0` e devolve `aviso` com `Há delegações abertas para reatribuir.`. Cada alteração de `nome`, `email`, `papel` ou `ativo` gera uma linha em `movimentacao` com `entidade = usuario`.

Rotas, todas com `['papel' => ['diretor']]` (sem `bloco`):

```php
'GET /usuarios' => [Controllers\Usuarios::class, 'lista', ['papel' => ['diretor']]],
'GET /usuarios/novo' => [Controllers\Usuarios::class, 'novo', ['papel' => ['diretor']]],
'POST /usuarios' => [Controllers\Usuarios::class, 'criar', ['papel' => ['diretor']]],
'GET /usuarios/{id}' => [Controllers\Usuarios::class, 'editar', ['papel' => ['diretor']]],
'POST /usuarios/{id}' => [Controllers\Usuarios::class, 'salvar', ['papel' => ['diretor']]],
'POST /usuarios/{id}/redefinir' => [Controllers\Usuarios::class, 'redefinir', ['papel' => ['diretor']]],
```

A lista mostra nome, e-mail, papel e `ultimo_acesso` em dd/mm/aaaa hh:mm, ou `nunca` se for nulo. O formulário tem a matriz por bloco ativo exceto "A classificar": `nenhum`, `leitura`, `edicao`. Para papel Diretor a matriz não é renderizada. Para Consulta o select não oferece `edicao`.

- [ ] **Step 1: Testes em `tests/CadastroTest.php`**

```php
function test_us006_servidor_em_usuarios_403(): void
{
    $id = criarUsuario('srv@usuarios.saudeamericana.com.br');
    $r = (new Http\Roteador(require RAIZ . '/app/rotas.php'))->despachar(
        new Http\Requisicao('GET', '/usuarios', [], [], [], sessaoDe($id))
    );
    igual(403, $r->status);
}

function test_us006_novo_usuario_nasce_servidor_sem_bloco(): void
{
    $diretor = criarUsuario('dir@usuarios.saudeamericana.com.br', 'diretor');
    $id = Services\Usuarios::criar([
        'nome' => 'Nova',
        'email' => 'nova@saudeamericana.com.br',
    ], $diretor, '127.0.0.1');
    $linha = db()->prepare('SELECT papel FROM usuario WHERE id = ?');
    $linha->execute([$id]);
    igual('servidor', $linha->fetchColumn());
    $n = db()->prepare('SELECT COUNT(*) FROM usuario_bloco WHERE usuario_id = ?');
    $n->execute([$id]);
    igual(0, (int) $n->fetchColumn());
}

function test_us006_desativar_avisa_delegacoes_abertas(): void
{
    $diretor = criarUsuario('dir@deleg.saudeamericana.com.br', 'diretor');
    $alvo = criarUsuario('alvo@deleg.saudeamericana.com.br');
    $bloco = criarBloco('Deleg');
    criarDemanda($bloco);
    $demandaId = (int) db()->query('SELECT id FROM demanda ORDER BY id DESC LIMIT 1')->fetchColumn();
    db()->prepare('INSERT INTO delegacao (demanda_id, de_usuario_id, para_usuario_id, prazo_retorno, status_cobranca) VALUES (?,?,?,?,?)')
        ->execute([$demandaId, $diretor, $alvo, date('Y-m-d'), 'pendente']);
    $r = Services\Usuarios::atualizar($alvo, ['ativo' => 0], $diretor, '127.0.0.1');
    contem('Há delegações abertas para reatribuir.', (string) $r['aviso']);
    $ativo = db()->prepare('SELECT ativo FROM usuario WHERE id = ?');
    $ativo->execute([$alvo]);
    igual(0, (int) $ativo->fetchColumn());
}

function test_us060_cadastro_grava_movimentacao(): void
{
    $diretor = criarUsuario('dir@aud.saudeamericana.com.br', 'diretor');
    $id = Services\Usuarios::criar(['nome' => 'Aud', 'email' => 'aud@saudeamericana.com.br'], $diretor, '127.0.0.1');
    $n = db()->prepare("SELECT COUNT(*) FROM movimentacao WHERE entidade = 'usuario' AND entidade_id = ? AND campo = 'email'");
    $n->execute([$id]);
    confere((int) $n->fetchColumn() === 1, 'movimentação do e-mail');
}
```

`criarDemanda` em `tests/suporte.php`:

```php
function criarDemanda(int $blocoId, ?int $pessoaId = null, string $status = 'entrada'): int
{
    db()->prepare('INSERT INTO demanda (titulo, bloco_id, canal_origem, solicitante_id, status) VALUES (?,?,?,?,?)')
        ->execute(['Demanda teste', $blocoId, 'interno', $pessoaId, $status]);
    return (int) db()->lastInsertId();
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php us006`
Expected: FAIL com classe ou rota ausente.

- [ ] **Step 3: Implementar Service, controller e views**

`Auditoria::registrar` faz o `INSERT` em `movimentacao`. `Usuarios::criar` e `atualizar` chamam o método uma vez por campo alterado. Criar registra `email` com `valor_anterior` null.

O POST do Diretor em `/usuarios/{id}/redefinir` chama `Redefinicao::pedir` com `solicitadoPor` = id do diretor e redireciona de volta ao formulário.

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `50 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit**

```powershell
git add app/Services/Auditoria.php app/Services/Usuarios.php app/Controllers/Usuarios.php app/views/usuarios_lista.php app/views/usuarios_form.php app/rotas.php tests/CadastroTest.php tests/suporte.php
git commit -m "feat: cadastro de usuários com matriz por bloco"
```

---

### Task 7: Blocos

**Files:**
- Create: `app/Services/Blocos.php`, `app/views/blocos_lista.php`, `app/views/blocos_form.php`
- Modify: `app/Controllers/Blocos.php`, `app/rotas.php`, `tests/CadastroTest.php`

**Interfaces:**
- Produces: `Blocos::salvar(int $id, array $entrada, int $autorId, string $ip): ?string` (null = ok, senão mensagem)
- Produces: `Blocos::excluir(int $id): ?string`
- Produces: `Blocos::confirmarLista(int $autorId): void` grava `configuracao.blocos_confirmados_em`

Excluir com qualquer demanda: `Este bloco tem demandas. Desative em vez de excluir.` Desativar (`ativo = 0`) com demanda aberta: `Este bloco tem demandas abertas e não pode ser desativado.` Bloco `ativo = 0` não entra em `blocosVisiveis` nem no `<select>` de bloco das telas futuras. A lista do Diretor tem o botão `Confirmar lista de blocos`. Paleta é um inteiro de 1 a 12; a cor na tela usa a classe `.bloco-N`.

Rotas novas:

```php
'GET /blocos' => [Controllers\Blocos::class, 'lista', ['papel' => ['diretor', 'servidor', 'consulta']]],
'POST /blocos' => [Controllers\Blocos::class, 'criar', ['papel' => ['diretor']]],
'POST /blocos/confirmar' => [Controllers\Blocos::class, 'confirmar', ['papel' => ['diretor']]],
'POST /blocos/{id}/excluir' => [Controllers\Blocos::class, 'excluir', ['papel' => ['diretor']]],
```

`GET /blocos/{id}` e `POST /blocos/{id}` já existem desde a Task 5. O POST passa a chamar `Blocos::salvar`. Servidor e Consulta na lista só veem `blocosVisiveis`. Não há botão de excluir para eles.

- [ ] **Step 1: Testes**

```php
function test_us007_bloco_com_demanda_nao_exclui_sugere_desativar(): void
{
    $bloco = criarBloco('Com demanda');
    criarDemanda($bloco, null, 'concluida');
    contem('Desative em vez de excluir', (string) Services\Blocos::excluir($bloco));
}

function test_us007_bloco_inativo_fora_das_opcoes(): void
{
    $bloco = criarBloco('Inativo');
    $uid = criarUsuario('srv@inativo.saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')->execute([$uid, $bloco, 'edicao']);
    db()->prepare('UPDATE bloco SET ativo = 0 WHERE id = ?')->execute([$bloco]);
    $ids = Services\Acesso::blocosVisiveis(['id' => $uid, 'papel' => 'servidor']);
    confere(!in_array($bloco, $ids, true), 'inativo não entra');
}

function test_us007_bloco_com_abertas_nao_desativa(): void
{
    $bloco = criarBloco('Abertas');
    criarDemanda($bloco, null, 'entrada');
    $diretor = criarUsuario('dir@blocos.saudeamericana.com.br', 'diretor');
    contem('não pode ser desativado', (string) Services\Blocos::salvar($bloco, [
        'nome' => 'Abertas', 'sigla' => 'Abertas', 'paleta' => 1, 'ativo' => 0,
    ], $diretor, '127.0.0.1'));
}
```

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php us007`
Expected: FAIL com `Class "Services\Blocos" not found`.

- [ ] **Step 3: Implementar e completar as views**

A lista mostra nome, sigla e um chip `<span class="chip-bloco bloco-N">`. O formulário edita nome, sigla, descrição, paleta e ativo. Salvar grava `movimentacao` por campo alterado, `entidade = bloco`. `confirmarLista` faz upsert em `configuracao` (`chave`, `valor` datetime, `tipo = texto`). A tela mostra `Lista confirmada em dd/mm/aaaa` quando o valor existe.

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `53 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit**

```powershell
git add app/Services/Blocos.php app/Controllers/Blocos.php app/views/blocos_lista.php app/views/blocos_form.php app/views/blocos_ver.php app/rotas.php tests/CadastroTest.php
git commit -m "feat: cadastro de blocos sem excluir quem tem demanda"
```

---

### Task 8: Pessoas e órgãos

**Files:**
- Create: `app/Services/Pessoas.php`, `app/Controllers/Pessoas.php`, `app/views/pessoas_lista.php`, `app/views/pessoas_form.php`
- Modify: `app/rotas.php`, `tests/CadastroTest.php`

**Interfaces:**
- Produces: `Pessoas::desativar(int $id, int $autorId, string $ip): void`
- Produces: `Pessoas::excluir(int $id): ?string`

Excluir com `demanda.solicitante_id` ou `demanda.aguardando_pessoa_id`: `Esta pessoa está ligada a demandas e só pode ser desativada.` Desativar põe `ativo = 0` e grava movimentação. A lista tem o aviso `Não registre dados de pacientes nem de ouvidoria.` e o filtro `?tipo=interno` ou `?tipo=externo`. Cada linha mostra `solicitante em N demandas`.

Rotas com `['papel' => ['diretor']]`:

```php
'GET /pessoas' => [Controllers\Pessoas::class, 'lista', ['papel' => ['diretor']]],
'POST /pessoas' => [Controllers\Pessoas::class, 'criar', ['papel' => ['diretor']]],
'POST /pessoas/{id}' => [Controllers\Pessoas::class, 'salvar', ['papel' => ['diretor']]],
'POST /pessoas/{id}/excluir' => [Controllers\Pessoas::class, 'excluir', ['papel' => ['diretor']]],
```

- [ ] **Step 1: Teste**

```php
function test_us061_pessoa_vinculada_so_desativa(): void
{
    $pessoa = Services\Pessoas::criar([
        'nome' => 'Órgão X', 'tipo' => 'externo',
    ], criarUsuario('dir@pessoas.saudeamericana.com.br', 'diretor'), '127.0.0.1');
    criarDemanda(criarBloco('Pessoa'), $pessoa);
    contem('só pode ser desativada', (string) Services\Pessoas::excluir($pessoa));
    $ativo = db()->prepare('SELECT ativo FROM pessoa_orgao WHERE id = ?');
    $ativo->execute([$pessoa]);
    igual(1, (int) $ativo->fetchColumn());
}
```

`Pessoas::criar` devolve o id. A exclusão recusada não muda `ativo`.

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php us061`
Expected: FAIL com classe ausente.

- [ ] **Step 3: Implementar**

Campos do formulário: nome, tipo, órgão, cargo, e-mail, telefone, observação. Nome obrigatório no servidor. Tipo só `interno` ou `externo`.

- [ ] **Step 4: Rodar e ver passar**

Run: `docker exec scda-web php tests/run.php`
Expected: `54 teste(s), 0 falha(s)`.

- [ ] **Step 5: Commit**

```powershell
git add app/Services/Pessoas.php app/Controllers/Pessoas.php app/views/pessoas_lista.php app/views/pessoas_form.php app/rotas.php tests/CadastroTest.php
git commit -m "feat: pessoas e órgãos sem exclusão de quem tem demanda"
```

---

### Task 9: Hub, navegação e fechamento

**Files:**
- Create: `app/Controllers/Admin.php`, `app/views/admin.php`, `docs/testes/sprint-1.md`
- Modify: `app/rotas.php`, `app/views/layout.php`, `app/Http/View.php`, `CLAUDE.md`, `docs/superpowers/plans/2026-11-28-roadmap-fase1.md`

**Interfaces:**
- Consumes: `View::pagina` passa `usuario` para o layout
- Produces: `GET /admin` com `['papel' => ['diretor']]`

O hub só tem três links: `Usuários` (`/usuarios`), `Blocos` (`/blocos`), `Pessoas e órgãos` (`/pessoas`). Sem cartão de Operação nem de Integrações. O layout, se `$usuario['papel'] === 'diretor'`, mostra o link `Administração`. O formulário `Sair` é POST `/sair` com `_csrf` para qualquer usuário logado. `Inicio::index` e os controllers de cadastro passam `usuario` e `sessao` em `$dados`.

- [ ] **Step 1: Teste**

Em `tests/CadastroTest.php`:

```php
function test_admin_so_tem_cadastros(): void
{
    $id = criarUsuario('dir@admin.saudeamericana.com.br', 'diretor');
    $html = (new Http\Roteador(require RAIZ . '/app/rotas.php'))->despachar(
        new Http\Requisicao('GET', '/admin', [], [], [], sessaoDe($id))
    )->corpo;
    contem('>Usuários', $html);
    contem('>Blocos', $html);
    contem('>Pessoas e órgãos', $html);
    confere(!str_contains($html, 'Operação'), 'hub sem operação');
    confere(!str_contains($html, 'style="'), 'sem style inline');
}
```

O filtro da suíte inteira precisa continuar verde, inclusive `test_us075`, que exige os cinco destinos e `>Capturar`. O link Administração é extra e não remove os cinco.

- [ ] **Step 2: Rodar e ver falhar**

Run: `docker exec scda-web php tests/run.php test_admin`
Expected: FAIL com rota `/admin` ausente.

- [ ] **Step 3: Implementar hub e o link no layout**

`View::pagina` inclui `'usuario' => $dados['usuario'] ?? null` e `'sessao' => $dados['sessao'] ?? null` no array passado ao layout. Ajuste `Inicio::index` para carregar `Auth::usuarioAtual($req->sessao)` e repassar.

- [ ] **Step 4: Verificação visual**

No browser, em `http://localhost:8083/login`, a 360×800, claro e escuro: formulário sem rolagem horizontal (`scrollWidth <= 360`), rótulos E-mail e Senha, botão Entrar visível. Repita em 1440 px. Console sem violação de CSP. Não invente o resultado do Tab: se o foco de 3 px não for exercido com teclado real, registre isso.

Confira também, com um usuário diretor criado no banco de dev, o hub e uma tela de formulário a 360 px.

- [ ] **Step 5: Registro e ponteiros**

Crie `docs/testes/sprint-1.md` no formato de `docs/testes/sprint-0.md`, uma linha por teste do roadmap desta sprint, com o resultado observado. Inclua o cookie: o login pelo Apache deve enviar `Set-Cookie` com `HttpOnly` e `SameSite=Lax`, e sem `Secure` em HTTP.

No `CLAUDE.md`, o próximo passo passa a ser o plano da Sprint 2, que ainda não existe. No roadmap, a Sprint 1 fica com **Status:** concluída e o caminho deste arquivo; a Sprint 2 fica como próximo passo.

- [ ] **Step 6: Suíte final**

Run: `docker exec scda-web php tests/run.php`
Expected: `55 teste(s), 0 falha(s)`.

- [ ] **Step 7: Log**

Run: `docker exec scda-web sh -c "tail -n 30 storage/logs/php.log || echo sem-log"`
Expected: nenhum `PHP Fatal` ou `PHP Warning` novo produzido pelas telas. A linha `csrf recusado` dos testes é esperada.

- [ ] **Step 8: Commit**

```powershell
git add app/Controllers/Admin.php app/views/admin.php app/views/layout.php app/Http/View.php app/Controllers/Inicio.php app/rotas.php tests/CadastroTest.php docs/testes/sprint-1.md CLAUDE.md docs/superpowers/plans/2026-11-28-roadmap-fase1.md
git commit -m "feat: hub de administração e registro da Sprint 1"
```

- [ ] **Step 9: Integrar**

Use `superpowers:finishing-a-development-branch` só depois da revisão final. Merge e push apenas com a confirmação do PO.

---

## Auto-revisão

- **Cobertura do roadmap:** US-003 nas Tasks 2 e 3; US-004 na Task 3; US-005 na Task 2; US-006 e US-060 na Task 6; US-007 na Task 7; US-008, US-009 e US-010 na Task 5; US-R1 e US-R2 na Task 4; US-061 na Task 8; hub na Task 9.
- **Fora:** 2FA, Operação, Integrações, Parâmetros, migração nova.
- **Nomes estáveis:** `Auth::entrar`, `Auth::usuarioAtual`, `Auth::MSG_GENERICA`, `Auth::MSG_DOMINIO`, `Csrf::emitir`, `Csrf::confere`, `Guarda::autorizar`, `Email::enviar`, `Redefinicao::pedir`, `Redefinicao::trocar`, `Acesso::blocosVisiveis`, `Acesso::podeVerBloco`, `Acesso::podeEditar`, `Auditoria::registrar`, `Usuarios::criar`, `Usuarios::atualizar`, `Blocos::salvar`, `Blocos::excluir`, `Pessoas::criar`, `Pessoas::excluir`, `criarUsuario`, `criarBloco`, `criarDemanda`, `sessaoVazia`, `sessaoDe`.
- **Contagem:** 22 ao começar; 24, 32, 36, 41, 46, 50, 53, 54, 55 ao fim das Tasks 1 a 9.
- **Teste antigo:** `GET /` sem sessão passa a ser 302. `test_us001_*` e `test_us075_*` são atualizados na Task 3, na mesma alteração que liga a Guarda.
- **Armadilha:** promoção de propriedade no construtor de `Sessao` não aceita referência. O plano atribui `$this->dados = &$dados` no corpo.
