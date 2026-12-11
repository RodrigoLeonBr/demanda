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
