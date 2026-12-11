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

function test_oauth_loopback_recusa_truques_de_url(): void
{
    [, $c] = oauthVerifier();
    foreach (['http://evil.com\@localhost/cb', 'http://localhost#@evil.com', 'http://localhost@evil.com', 'http://localhost.evil.com/cb'] as $uri) {
        try {
            Services\OAuth::validarPedido(oauthPedido($c, $uri, 'claude-code'));
            confere(false, "devia recusar {$uri}");
        } catch (InvalidArgumentException $e) {
            contem('redirect_uri', $e->getMessage());
        }
    }
    foreach (['http://localhost:53219/callback', 'http://127.0.0.1:8080/cb'] as $uri) {
        igual($uri, Services\OAuth::validarPedido(oauthPedido($c, $uri, 'claude-code'))['redirect_uri']);
    }
}

function test_oauth_refresh_recusa_senha_trocada_e_inativo(): void
{
    $uid = criarUsuario('oauth-ref-senha@test.com', 'servidor');
    $t = oauthTokenPorFluxo($uid);
    db()->prepare('UPDATE usuario SET senha_alterada_em = DATE_ADD(NOW(), INTERVAL 1 MINUTE) WHERE id = ?')->execute([$uid]);
    try {
        Services\OAuth::trocar(['grant_type' => 'refresh_token', 'refresh_token' => $t['refresh_token'], 'client_id' => 'claude-ai']);
        confere(false, 'senha trocada');
    } catch (InvalidArgumentException $e) {
        igual('invalid_grant', $e->getMessage());
    }

    $uid2 = criarUsuario('oauth-ref-inativo@test.com', 'servidor');
    $t2 = oauthTokenPorFluxo($uid2);
    db()->prepare('UPDATE usuario SET ativo = 0 WHERE id = ?')->execute([$uid2]);
    try {
        Services\OAuth::trocar(['grant_type' => 'refresh_token', 'refresh_token' => $t2['refresh_token'], 'client_id' => 'claude-ai']);
        confere(false, 'inativo');
    } catch (InvalidArgumentException $e) {
        igual('invalid_grant', $e->getMessage());
    }
}

function test_oauth_codigo_recusa_senha_trocada(): void
{
    $uid = criarUsuario('oauth-cod-senha@test.com', 'servidor');
    [$v, $c] = oauthVerifier();
    $codigo = Services\OAuth::emitirCodigo(Services\OAuth::validarPedido(oauthPedido($c)), ['id' => $uid, 'papel' => 'servidor']);
    db()->prepare('UPDATE usuario SET senha_alterada_em = DATE_ADD(NOW(), INTERVAL 1 MINUTE) WHERE id = ?')->execute([$uid]);
    try {
        Services\OAuth::trocar([
            'grant_type' => 'authorization_code', 'code' => $codigo, 'client_id' => 'claude-ai',
            'redirect_uri' => 'https://claude.ai/api/mcp/auth_callback', 'code_verifier' => $v,
        ]);
        confere(false, 'senha trocada');
    } catch (InvalidArgumentException $e) {
        igual('invalid_grant', $e->getMessage());
    }
}

function test_oauth_bearer_mesmo_segundo_sem_segredo_e_rebaixado(): void
{
    $uid = criarUsuario('oauth-bearer-x@test.com', 'servidor');
    $cliente = (int) db()->query("SELECT id FROM oauth_cliente WHERE client_id = 'claude-ai'")->fetchColumn();
    $t = Services\OAuth::emitirToken($cliente, $uid, 'ler escrever', null);

    $ctx = Services\OAuth::doBearer('bearer ' . $t['access_token']);
    confere($ctx !== null, 'esquema sem diferenciar caixa');
    confere(!array_key_exists('senha_hash', $ctx['usuario']), 'sem senha_hash');

    db()->prepare("UPDATE usuario SET papel = 'consulta' WHERE id = ?")->execute([$uid]);
    igual(['ler'], Services\OAuth::doBearer('Bearer ' . $t['access_token'])['escopo'], 'rebaixado perde escrever');

    db()->prepare('UPDATE usuario u INNER JOIN oauth_token t ON t.usuario_id = u.id SET u.senha_alterada_em = t.criado_em WHERE t.access_hash = ?')
        ->execute([hash('sha256', $t['access_token'])]);
    igual(null, Services\OAuth::doBearer('Bearer ' . $t['access_token']), 'reset no mesmo segundo');
}

function test_oauth_loopback_recusa_quebra_de_linha_no_fim(): void
{
    [, $c] = oauthVerifier();
    try {
        Services\OAuth::validarPedido(oauthPedido($c, "http://localhost/cb\n", 'claude-code'));
        confere(false, 'devia recusar quebra de linha');
    } catch (InvalidArgumentException $e) {
        contem('redirect_uri', $e->getMessage());
    }
}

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

// O SDK MCP (Claude Code) valida openid-configuration como OIDC; sem estes campos a descoberta falha e ele cai em /authorize na raiz do domínio.
function test_oauth_openid_configuration_tem_campos_oidc_obrigatorios(): void
{
    $m = json_decode(oauthRoteador()->despachar(new Http\Requisicao('GET', '/.well-known/openid-configuration'))->corpo, true);
    confere(is_string($m['jwks_uri'] ?? null));
    confere(is_array($m['subject_types_supported'] ?? null));
    confere(is_array($m['id_token_signing_alg_values_supported'] ?? null));

    $r = oauthRoteador()->despachar(new Http\Requisicao('GET', '/.well-known/jwks.json'));
    igual(200, $r->status);
    igual([], json_decode($r->corpo, true)['keys']);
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

function test_oauth_post_autorizar_exige_csrf(): void
{
    $uid = criarUsuario('oauth-csrf@test.com', 'servidor');
    [, $c] = oauthVerifier();
    $corpo = oauthPedido($c) + ['_csrf' => 'errado', 'decisao' => 'autorizar'];
    $r = oauthRoteador()->despachar(new Http\Requisicao('POST', '/oauth/autorizar', [], $corpo, [], sessaoDe($uid)));
    igual(403, $r->status);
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
    criarUsuario('oauth-login@saudeamericana.com.br', 'servidor', 'senha1234abcd');
    $sessao = sessaoVazia();
    $sessao->put('_csrf', 'teste');
    $sessao->put('oauth_voltar', '/oauth/autorizar?client_id=claude-ai');
    $r = oauthRoteador()->despachar(new Http\Requisicao('POST', '/login', [], [
        '_csrf' => 'teste', 'email' => 'oauth-login@saudeamericana.com.br', 'senha' => 'senha1234abcd',
    ], ['REMOTE_ADDR' => '127.0.0.1'], $sessao));
    igual(302, $r->status);
    contem('/oauth/autorizar?client_id=claude-ai', $r->cabecalhos['Location']);
    igual(null, $sessao->get('oauth_voltar'));
}

function test_login_ignora_voltar_fora_da_autorizacao(): void
{
    criarUsuario('oauth-login2@saudeamericana.com.br', 'servidor', 'senha1234abcd');
    $sessao = sessaoVazia();
    $sessao->put('_csrf', 'teste');
    $sessao->put('oauth_voltar', '//evil.example/');
    $r = oauthRoteador()->despachar(new Http\Requisicao('POST', '/login', [], [
        '_csrf' => 'teste', 'email' => 'oauth-login2@saudeamericana.com.br', 'senha' => 'senha1234abcd',
    ], ['REMOTE_ADDR' => '127.0.0.1'], $sessao));
    igual(302, $r->status);
    confere(!str_contains($r->cabecalhos['Location'], 'evil'));
}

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
