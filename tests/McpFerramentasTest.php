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

function test_mcp_privada_de_outro_servidor_invisivel(): void
{
    $c = mcpCenario();
    $outro = criarUsuario('mcp-outro-' . bin2hex(random_bytes(3)) . '@test.com', 'servidor');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id) VALUES (?,?)')->execute([$outro, $c['meu']]);
    $priv = criarDemanda($c['meu']);
    db()->prepare('UPDATE demanda SET privada = 1, criado_por = ?, responsavel_id = ? WHERE id = ?')->execute([$outro, $outro, $priv]);

    $r = mcpTool($c['token'], 'ver_demanda', ['id' => $priv]);
    igual(true, $r['isError']);
    contem('Demanda não encontrada', $r['content'][0]['text']);
    $ids = array_column(mcpTool($c['token'], 'listar_demandas')['structuredContent']['itens'], 'id');
    confere(!in_array($priv, $ids, true), 'privada alheia fora da lista');
}

function test_mcp_restrita_fora_da_lista_e_do_painel(): void
{
    $c = mcpCenario();
    db()->prepare('UPDATE demanda SET restrita_diretor = 1 WHERE id = ?')->execute([$c['dMeu']]);
    $ids = array_column(mcpTool($c['token'], 'listar_demandas')['structuredContent']['itens'], 'id');
    confere(!in_array($c['dMeu'], $ids, true), 'restrita fora da lista');

    $painel = mcpTool($c['token'], 'painel_do_dia')['structuredContent'];
    $noPainel = [];
    array_walk_recursive($painel, static function ($v, $k) use (&$noPainel): void {
        if ($k === 'id') {
            $noPainel[] = (int) $v;
        }
    });
    confere(!in_array($c['dMeu'], $noPainel, true), 'restrita fora do painel');

    // Controle: sem a restrição, a mesma demanda aparece no painel.
    db()->prepare('UPDATE demanda SET restrita_diretor = 0 WHERE id = ?')->execute([$c['dMeu']]);
    $painel = mcpTool($c['token'], 'painel_do_dia')['structuredContent'];
    $noPainel = [];
    array_walk_recursive($painel, static function ($v, $k) use (&$noPainel): void {
        if ($k === 'id') {
            $noPainel[] = (int) $v;
        }
    });
    confere(in_array($c['dMeu'], $noPainel, true), 'sem restrição aparece no painel');
}

function test_mcp_datas_em_formato_br(): void
{
    $c = mcpCenario();
    db()->prepare("INSERT INTO reuniao (titulo, data_hora, bloco_id) VALUES ('R MCP', '2026-12-20 14:30:00', ?)")->execute([$c['meu']]);
    $datas = array_column(mcpTool($c['token'], 'listar_reunioes')['structuredContent']['itens'], 'data_hora');
    confere(in_array('20/12/2026 14:30', $datas, true), 'data_hora em dd/mm/aaaa');
}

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
    // entrada → concluida não está em app/config/status_demanda.php.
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
    igual(['data_hora' => '2027-01-11 09:30:00', 'local' => 'Sala 2'], $st->fetch(PDO::FETCH_ASSOC), 'remarcar mantém o local');
}
