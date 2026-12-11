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

function mcpBruto(string $bruto, array $extra = []): array
{
    $uid = criarUsuario('mcp-bruto-' . bin2hex(random_bytes(4)) . '@test.com', 'servidor');

    return Services\Mcp::atender($bruto, ['HTTP_AUTHORIZATION' => 'Bearer ' . mcpToken($uid)] + $extra);
}

function test_mcp_params_nao_objeto_400(): void
{
    $r = mcpBruto('{"jsonrpc":"2.0","id":1,"method":"tools/call","params":"x"}');
    igual(400, $r['status']);
    igual(-32602, $r['corpo']['error']['code']);
}

function test_mcp_versao_longa_no_initialize_200(): void
{
    $r = mcpBruto('{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-06-18"}}', [
        'HTTP_MCP_PROTOCOL_VERSION' => str_repeat('9', 40),
    ]);
    igual(200, $r['status']);
}

function test_mcp_json_valido_mas_nao_requisicao_32600(): void
{
    foreach (['[{"jsonrpc":"2.0","id":1,"method":"ping"}]', '{"jsonrpc":"2.0","id":1}', '{"jsonrpc":"1.0","id":1,"method":"ping"}', 'null'] as $bruto) {
        $r = mcpBruto($bruto);
        igual(400, $r['status'], $bruto);
        igual(-32600, $r['corpo']['error']['code'], $bruto);
    }
}

function test_mcp_id_invalido_32600(): void
{
    foreach (['{"jsonrpc":"2.0","id":{"a":1},"method":"ping"}', '{"jsonrpc":"2.0","id":1.5,"method":"ping"}', '{"jsonrpc":"2.0","id":null,"method":"ping"}'] as $bruto) {
        $r = mcpBruto($bruto);
        igual(400, $r['status'], $bruto);
        igual(-32600, $r['corpo']['error']['code'], $bruto);
    }
    igual(200, mcpBruto('{"jsonrpc":"2.0","id":"abc","method":"ping"}')['status']);
}

function test_mcp_requisicao_invalida_grava_log_e_429_nao(): void
{
    $uid = criarUsuario('mcp-log400@test.com', 'servidor');
    $token = mcpToken($uid);
    Services\Mcp::atender('{nao json', ['HTTP_AUTHORIZATION' => 'Bearer ' . $token]);
    mcpChamar($token, ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'], '1999-01-01');
    $st = db()->prepare('SELECT COUNT(*) FROM mcp_log WHERE usuario_id = ? AND ok = 0');
    $st->execute([$uid]);
    igual(2, (int) $st->fetchColumn());

    $tokenId = (int) db()->query('SELECT MAX(id) FROM oauth_token')->fetchColumn();
    $ins = db()->prepare("INSERT INTO mcp_log (token_id, usuario_id, metodo) VALUES (?, ?, 'ping')");
    for ($i = 0; $i < 60; $i++) {
        $ins->execute([$tokenId, $uid]);
    }
    igual(429, mcpChamar($token, ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'])['status']);
    $st = db()->prepare('SELECT COUNT(*) FROM mcp_log WHERE usuario_id = ?');
    $st->execute([$uid]);
    igual(62, (int) $st->fetchColumn());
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

function test_mcp_get_e_delete_405(): void
{
    foreach (['GET', 'DELETE'] as $metodo) {
        $r = (new Http\Roteador(require RAIZ . '/app/rotas.php'))->despachar(new Http\Requisicao($metodo, '/mcp'));
        igual(405, $r->status, $metodo);
        igual('POST', $r->cabecalhos['Allow'] ?? null, $metodo);
    }
}
