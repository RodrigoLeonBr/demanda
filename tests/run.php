<?php
// Uso (no container): php tests/run.php [filtro]
// ATENÇÃO: apaga e recria o banco de teste a cada execução.
declare(strict_types=1);

$banco = getenv('DB_NAME_TEST') ?: 'scda_test';
if (!str_ends_with($banco, '_test')) {
    fwrite(STDERR, "DB_NAME_TEST precisa terminar em _test (recebido: {$banco})\n");
    exit(2);
}
putenv("DB_NAME={$banco}");
putenv('APP_ENV=teste');

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/assert.php';
require __DIR__ . '/suporte.php';

$admin = conectar(null);
$admin->query("DROP DATABASE IF EXISTS `{$banco}`");
$admin->query("CREATE DATABASE `{$banco}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
if (is_file(RAIZ . '/database/migrador.php')) {
    require RAIZ . '/database/migrador.php';
    migrar(db(), RAIZ . '/database/migrations');
}

foreach (glob(__DIR__ . '/*Test.php') as $arquivo) {
    require_once $arquivo;
}

$filtro = strtolower($argv[1] ?? '');
$total = $falhas = 0;
foreach (get_defined_functions()['user'] as $funcao) {
    if (!str_starts_with($funcao, 'test_') || ($filtro !== '' && !str_contains($funcao, $filtro))) {
        continue;
    }
    $total++;
    db()->beginTransaction();
    try {
        $funcao();
        echo "ok     {$funcao}\n";
    } catch (Throwable $erro) {
        $falhas++;
        echo "FALHA  {$funcao}: {$erro->getMessage()} [" . basename($erro->getFile()) . ":{$erro->getLine()}]\n";
    } finally {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
    }
}

echo "\n{$total} teste(s), {$falhas} falha(s)\n";
exit($falhas > 0 ? 1 : 0);