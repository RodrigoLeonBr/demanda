<?php
declare(strict_types=1);

function test_us060_expurgo_respeita_12_meses(): void
{
    $hoje = '2026-11-29';

    db()->prepare(
        'INSERT INTO alerta (tipo, chave_dedup, data_ref, status_tratamento, canal, criado_em)
         VALUES (?, ?, ?, ?, ?, ?)'
    )->execute(['digest', 'usuario:expurgo-velho', '2025-10-01', 'enviado', 'email', '2025-10-01 08:00:00']);

    db()->prepare(
        'INSERT INTO alerta (tipo, chave_dedup, data_ref, status_tratamento, canal, criado_em)
         VALUES (?, ?, ?, ?, ?, ?)'
    )->execute(['digest', 'usuario:expurgo-recente', '2025-12-29', 'enviado', 'email', '2025-12-29 08:00:00']);

    $email = 'us060-expurgo-' . bin2hex(random_bytes(4)) . '@teste.local';
    db()->prepare(
        'INSERT INTO tentativa_login (email, ip, sucesso, criado_em) VALUES (?, ?, ?, ?)'
    )->execute([$email, '127.0.0.1', 0, '2025-10-01 08:00:00']);

    db()->prepare(
        'INSERT INTO movimentacao (entidade, entidade_id, campo, valor_novo, criado_em)
         VALUES (?, ?, ?, ?, ?)'
    )->execute(['configuracao', 0, 'expurgo_prova', 'fica', '2025-10-01 08:00:00']);

    igual(2, Services\Retencao::expurgar($hoje), 'remove alerta e tentativa com mais de 12 meses');

    $st = db()->prepare('SELECT 1 FROM alerta WHERE chave_dedup = ? LIMIT 1');
    $st->execute(['usuario:expurgo-velho']);
    confere($st->fetchColumn() === false, 'alerta velho sumiu');

    $st->execute(['usuario:expurgo-recente']);
    confere($st->fetchColumn() !== false, 'alerta recente continua');

    $stT = db()->prepare('SELECT 1 FROM tentativa_login WHERE email = ? LIMIT 1');
    $stT->execute([$email]);
    confere($stT->fetchColumn() === false, 'tentativa velha sumiu');

    $stM = db()->prepare(
        'SELECT 1 FROM movimentacao WHERE entidade = ? AND entidade_id = ? AND campo = ? LIMIT 1'
    );
    $stM->execute(['configuracao', 0, 'expurgo_prova']);
    confere($stM->fetchColumn() !== false, 'movimentacao expurgo_prova continua');

    db()->prepare('DELETE FROM alerta WHERE chave_dedup = ?')->execute(['usuario:expurgo-recente']);
    db()->prepare(
        'DELETE FROM movimentacao WHERE entidade = ? AND entidade_id = ? AND campo = ?'
    )->execute(['configuracao', 0, 'expurgo_prova']);
}
function test_retencao_expurga_mcp_log_antigo(): void
{
    db()->prepare("INSERT INTO mcp_log (metodo, criado_em) VALUES ('ping', '2025-10-01 08:00:00'), ('ping', '2026-11-01 08:00:00')")->execute();
    Services\Retencao::expurgar('2026-11-29');
    igual(1, (int) db()->query("SELECT COUNT(*) FROM mcp_log WHERE metodo = 'ping'")->fetchColumn());
}

function test_retencao_expurga_oauth_antigo(): void
{
    $uid = criarUsuario('ret-oauth@test.com');
    $cli = (int) db()->query("SELECT id FROM oauth_cliente WHERE client_id = 'claude-ai'")->fetchColumn();
    $cod = db()->prepare("INSERT INTO oauth_codigo (codigo_hash, cliente_id, usuario_id, redirect_uri, escopo, code_challenge, expira_em) VALUES (?,?,?,'https://x','ler','c',?)");
    $cod->execute([str_repeat('a', 64), $cli, $uid, '2025-10-01 08:00:00']);
    $cod->execute([str_repeat('b', 64), $cli, $uid, '2026-11-01 08:00:00']);
    $tok = db()->prepare("INSERT INTO oauth_token (cliente_id, usuario_id, escopo, access_hash, access_expira_em, refresh_hash, refresh_expira_em) VALUES (?,?,'ler',?,?,?,?)");
    $tok->execute([$cli, $uid, str_repeat('c', 64), '2025-09-01 08:00:00', str_repeat('d', 64), '2025-10-01 08:00:00']);
    $tok->execute([$cli, $uid, str_repeat('e', 64), '2026-11-01 08:00:00', str_repeat('f', 64), '2026-12-01 08:00:00']);
    Services\Retencao::expurgar('2026-11-29');
    $st = db()->prepare('SELECT codigo_hash FROM oauth_codigo WHERE usuario_id = ?');
    $st->execute([$uid]);
    igual([str_repeat('b', 64)], $st->fetchAll(PDO::FETCH_COLUMN));
    $st = db()->prepare('SELECT refresh_hash FROM oauth_token WHERE usuario_id = ?');
    $st->execute([$uid]);
    igual([str_repeat('f', 64)], $st->fetchAll(PDO::FETCH_COLUMN));
}
