<?php
declare(strict_types=1);

function test_us028_digest_nao_duplica_no_dia(): void
{
    $tz = new DateTimeZone('America/Sao_Paulo');
    $hoje = (new DateTimeImmutable('today', $tz))->format('Y-m-d');
    $dirId = criarUsuario('us028dir@s4.saudeamericana.com.br', 'diretor');
    $chave = 'usuario:' . $dirId;

    $antes = glob(RAIZ . '/storage/logs/mail/*.eml') ?: [];
    $primeira = Services\Digest::disparar($hoje);
    confere($primeira >= 1, 'primeira disparada envia pelo menos 1');

    $segunda = Services\Digest::disparar($hoje);
    igual(0, $segunda, 'segunda disparada no mesmo dia');

    $st = db()->prepare(
        'SELECT COUNT(*) FROM alerta WHERE tipo = ? AND chave_dedup = ? AND data_ref = ?'
    );
    $st->execute(['digest', $chave, $hoje]);
    igual(1, (int) $st->fetchColumn(), 'um alerta digest por usuário no dia');

    foreach (array_diff(glob(RAIZ . '/storage/logs/mail/*.eml') ?: [], $antes) as $eml) {
        @unlink($eml);
    }
}

function test_us028_servidor_so_seus_blocos(): void
{
    $tz = new DateTimeZone('America/Sao_Paulo');
    $hoje = (new DateTimeImmutable('today', $tz))->format('Y-m-d');
    $ontem = (new DateTimeImmutable('today', $tz))->modify('-1 day')->format('Y-m-d');

    $blocoA = criarBloco('US028 A');
    $blocoB = criarBloco('US028 B');
    $demandaA = criarDemanda($blocoA, null, 'em_execucao');
    db()->prepare('UPDATE demanda SET titulo = ?, prazo_status = ?, prazo_data = ? WHERE id = ?')
        ->execute(['Ofício secreto do bloco A', 'definido', $ontem, $demandaA]);

    $srvId = criarUsuario('us028srv@s4.saudeamericana.com.br', 'servidor');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')
        ->execute([$srvId, $blocoB, 'edicao']);
    $emailSrv = 'us028srv@s4.saudeamericana.com.br';

    $antes = glob(RAIZ . '/storage/logs/mail/*.eml') ?: [];
    Services\Digest::disparar($hoje);

    $corpo = '';
    foreach (array_diff(glob(RAIZ . '/storage/logs/mail/*.eml') ?: [], $antes) as $eml) {
        $texto = (string) file_get_contents($eml);
        if (str_contains($texto, 'Para: ' . $emailSrv)) {
            $corpo = $texto;
        }
        @unlink($eml);
    }
    confere($corpo !== '', 'digest do servidor gravou .eml');
    confere(!str_contains($corpo, 'Ofício secreto do bloco A'), 'servidor do bloco B não vê demanda do A');
}