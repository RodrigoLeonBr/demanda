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

function test_mcp_argumento_fora_do_schema_is_error(): void
{
    $c = mcpCenario();
    $r = mcpTool($c['token'], 'atualizar_demanda', ['id' => $c['dMeu'], 'privada' => 1]);
    igual(true, $r['isError']);
    contem('Argumentos desconhecidos: privada', $r['content'][0]['text']);
    $st = db()->prepare('SELECT privada FROM demanda WHERE id = ?');
    $st->execute([$c['dMeu']]);
    igual(0, (int) $st->fetchColumn());
}

function test_mcp_concluir_subtarefa_alheia_ja_concluida_nao_encontrada(): void
{
    $c = mcpCenario();
    db()->prepare("INSERT INTO subtarefa (demanda_id, descricao, status, ordem) VALUES (?, 'x', 'concluida', 1)")->execute([$c['dAlheio']]);
    $sub = (int) db()->lastInsertId();
    $r = mcpTool($c['token'], 'concluir_subtarefa', ['id' => $sub]);
    igual(true, $r['isError']);
    contem('não encontrada', $r['content'][0]['text']);
}

function test_mcp_criar_subtarefa_alheia_nao_encontrada(): void
{
    $c = mcpCenario();
    $r = mcpTool($c['token'], 'criar_subtarefa', ['demanda_id' => $c['dAlheio'], 'descricao' => 'X']);
    igual(true, $r['isError']);
    contem('Demanda não encontrada', $r['content'][0]['text']);
}

function test_mcp_marcar_reuniao_servidor_exige_bloco(): void
{
    $c = mcpCenario();
    $r = mcpTool($c['token'], 'marcar_reuniao', ['titulo' => 'Sem bloco', 'data_hora' => '2027-01-10T14:00']);
    igual(true, $r['isError']);
    contem('Informe o bloco da reunião', $r['content'][0]['text']);
}

function test_mcp_reuniao_grava_movimentacao_mcp(): void
{
    $c = mcpCenario();
    $rid = (int) mcpTool($c['token'], 'marcar_reuniao', ['titulo' => 'Audit', 'data_hora' => '2027-01-10T14:00', 'bloco_id' => $c['meu']])['structuredContent']['id'];
    mcpTool($c['token'], 'remarcar_reuniao', ['id' => $rid, 'data_hora' => '2027-01-12T10:00']);
    $st = db()->prepare("SELECT campo, valor_anterior, valor_novo, origem FROM movimentacao WHERE entidade = 'reuniao' AND entidade_id = ? ORDER BY id");
    $st->execute([$rid]);
    igual([
        ['campo' => 'titulo', 'valor_anterior' => null, 'valor_novo' => 'Audit', 'origem' => 'mcp'],
        ['campo' => 'data_hora', 'valor_anterior' => '2027-01-10 14:00:00', 'valor_novo' => '2027-01-12 10:00:00', 'origem' => 'mcp'],
    ], $st->fetchAll(PDO::FETCH_ASSOC));
}

function test_mcp_escritas_fora_do_alcance_is_error(): void
{
    $c = mcpCenario();
    $outro = criarUsuario('mcp-alc-' . bin2hex(random_bytes(3)) . '@test.com', 'servidor');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id) VALUES (?,?)')->execute([$outro, $c['meu']]);

    igual(true, mcpTool($c['token'], 'delegar', ['demanda_id' => $c['dAlheio'], 'para_usuario_id' => $outro, 'prazo_retorno' => '2027-01-15'])['isError'], 'delegar alheia');
    igual(true, mcpTool($c['token'], 'criar_demanda', ['titulo' => 'X', 'canal_origem' => 'email', 'prazo_status' => 'sem_prazo', 'bloco_id' => $c['alheio']])['isError'], 'criar em bloco alheio');

    db()->prepare("INSERT INTO reuniao (titulo, data_hora, bloco_id, status, calendario_destino, criado_por) VALUES ('Alheia', '2027-01-10 10:00:00', ?, 'agendada', 'nenhum', ?)")
        ->execute([$c['alheio'], $outro]);
    $rid = (int) db()->lastInsertId();
    igual(true, mcpTool($c['token'], 'remarcar_reuniao', ['id' => $rid, 'data_hora' => '2027-01-11T10:00'])['isError'], 'remarcar alheia');

    db()->prepare("INSERT INTO delegacao (demanda_id, de_usuario_id, para_usuario_id, prazo_retorno, status_cobranca, proxima_cobranca_em) VALUES (?,?,?,'2027-01-15','pendente','2027-01-15')")
        ->execute([$c['dMeu'], $outro, $c['uid']]);
    $del = (int) db()->lastInsertId();
    igual(true, mcpTool($c['token'], 'cobrar_delegacao', ['id' => $del, 'nova_data' => '2027-01-20', 'canal' => 'email'])['isError'], 'cobrar sem ser quem delegou');
}

function test_mcp_tipos_dos_argumentos_is_error(): void
{
    $c = mcpCenario();
    $antes = (int) db()->query('SELECT COUNT(*) FROM demanda')->fetchColumn();
    $avisos = [];
    set_error_handler(static function (int $n, string $m) use (&$avisos): bool {
        $avisos[] = $m;

        return true;
    });
    try {
        $r = mcpTool($c['token'], 'criar_demanda', ['titulo' => ['x'], 'canal_origem' => 'email', 'prazo_status' => 'sem_prazo', 'bloco_id' => $c['meu']]);
    } finally {
        restore_error_handler();
    }
    igual(true, $r['isError']);
    contem('Argumento titulo inválido', $r['content'][0]['text']);
    igual([], $avisos);
    igual($antes, (int) db()->query('SELECT COUNT(*) FROM demanda')->fetchColumn());

    $r = mcpTool($c['token'], 'criar_demanda', ['titulo' => 'X', 'canal_origem' => 'pombo', 'prazo_status' => 'sem_prazo', 'bloco_id' => $c['meu']]);
    contem('Argumento canal_origem inválido', $r['content'][0]['text']);

    $r = mcpTool($c['token'], 'criar_subtarefa', ['demanda_id' => $c['dMeu'], 'descricao' => 'Ligar', 'esforco_min' => 45]);
    contem('Argumento esforco_min inválido', $r['content'][0]['text']);

    $r = mcpTool($c['token'], 'criar_demanda', ['titulo' => 'X', 'canal_origem' => 'email', 'prazo_status' => 'sem_prazo', 'bloco_id' => 'abc']);
    contem('Argumento bloco_id inválido', $r['content'][0]['text']);
    igual($antes, (int) db()->query('SELECT COUNT(*) FROM demanda')->fetchColumn());

    // Inteiro em texto só com dígitos é aceito e convertido.
    $r = mcpTool($c['token'], 'criar_subtarefa', ['demanda_id' => (string) $c['dMeu'], 'descricao' => 'Ligar', 'esforco_min' => '20']);
    igual(false, $r['isError']);
}
