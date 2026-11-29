<?php
// Uso (no container): php tests/carga.php criar|medir|limpar
// Escreve no banco de DESENVOLVIMENTO (DB_NAME). Demandas de carga têm título "[CARGA] …" e saem com "limpar".
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

const PREFIXO = '[CARGA] ';
$acao = $argv[1] ?? '';

if ($acao === 'criar') {
    $st = db()->prepare('SELECT COUNT(*) FROM demanda WHERE titulo LIKE ?');
    $st->execute([PREFIXO . '%']);
    if ((int) $st->fetchColumn() > 0) {
        fwrite(STDERR, "Já existe carga. Rode 'limpar' antes.\n");
        exit(1);
    }
    $blocos = array_map('intval', db()->query('SELECT id FROM bloco WHERE ativo = 1')->fetchAll(PDO::FETCH_COLUMN));
    $usuarios = array_map('intval', db()->query('SELECT id FROM usuario WHERE ativo = 1')->fetchAll(PDO::FETCH_COLUMN));
    $status = ['entrada', 'triagem', 'em_execucao', 'em_execucao', 'em_execucao', 'aguardando_terceiros', 'em_revisao', 'concluida'];
    $dia = static fn (int $n): string => date('Y-m-d', strtotime(sprintf('%+d days', $n)));
    mt_srand(42);
    $ins = db()->prepare(
        'INSERT INTO demanda (titulo, bloco_id, canal_origem, status, prazo_status, prazo_data, responsavel_id,
                              proxima_acao, aguardando_cobrar_em, ultima_movimentacao_em)
         VALUES (?,?,?,?,?,?,?,?,?,?)'
    );
    db()->beginTransaction();
    for ($i = 1; $i <= 500; $i++) {
        $s = $status[mt_rand(0, count($status) - 1)];
        $comPrazo = mt_rand(1, 10) > 2;
        $ins->execute([
            PREFIXO . 'Demanda ' . $i,
            $blocos[mt_rand(0, count($blocos) - 1)],
            'interno',
            $s,
            $comPrazo ? 'definido' : 'sem_prazo',
            $comPrazo ? $dia(mt_rand(-10, 60)) : null,
            $usuarios === [] ? null : $usuarios[mt_rand(0, count($usuarios) - 1)],
            mt_rand(1, 10) > 3 ? 'Próximo passo de 20 min' : null,
            $s === 'aguardando_terceiros' ? $dia(mt_rand(-3, 10)) : null,
            $dia(-mt_rand(0, 10)) . ' 09:00:00',
        ]);
    }
    db()->commit();
    echo "500 demandas de carga criadas\n";
    exit(0);
}

if ($acao === 'medir') {
    $diretor = db()->query("SELECT id, papel FROM usuario WHERE papel = 'diretor' AND ativo = 1 ORDER BY id LIMIT 1")->fetch();
    if ($diretor === false) {
        fwrite(STDERR, "Nenhum diretor ativo.\n");
        exit(1);
    }
    $total = (int) db()->query('SELECT COUNT(*) FROM demanda')->fetchColumn();
    $pior = 0.0;
    for ($i = 0; $i < 5; $i++) {
        $t = hrtime(true);
        Services\Painel::montar($diretor, Services\Semaforo::hoje());
        $pior = max($pior, (hrtime(true) - $t) / 1e6);
    }
    printf("%d demandas no banco; Painel::montar, pior de 5: %.0f ms\n", $total, $pior);
    exit($pior < 1500 ? 0 : 1);
}

if ($acao === 'limpar') {
    $st = db()->prepare('DELETE FROM demanda WHERE titulo LIKE ?');
    $st->execute([PREFIXO . '%']);
    echo $st->rowCount() . " demandas de carga apagadas\n";
    exit(0);
}

fwrite(STDERR, "Uso: php tests/carga.php criar|medir|limpar\n");
exit(2);