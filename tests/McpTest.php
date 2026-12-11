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
