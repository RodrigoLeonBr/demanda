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
