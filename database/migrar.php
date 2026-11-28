<?php
// Uso: php database/migrar.php — aplica, em ordem, as migrações ainda não registradas em controle_migracao.

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$env = parse_ini_file(__DIR__ . '/../.env', false, INI_SCANNER_RAW);
$pdo = new PDO(
    "mysql:host={$env['DB_HOST']};port={$env['DB_PORT']};dbname={$env['DB_NAME']};charset=utf8mb4",
    $env['DB_USER'],
    $env['DB_PASS'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

try {
    $aplicadas = $pdo->query('SELECT versao FROM controle_migracao')->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException) {
    $aplicadas = [];
}

$arquivos = glob(__DIR__ . '/migrations/*.sql');
sort($arquivos);
$novas = 0;

foreach ($arquivos as $arquivo) {
    $versao = basename($arquivo, '.sql');
    if (in_array($versao, $aplicadas, true)) {
        continue;
    }
    // ponytail: divide por ';' no fim da linha; não use ';' no fim de linha dentro de strings nas migrações.
    // DDL no MySQL não é transacional: se falhar no meio, corrija o banco à mão antes de rodar de novo.
    foreach (preg_split('/;\s*$/m', file_get_contents($arquivo)) as $sql) {
        if (trim($sql) !== '') {
            $pdo->query($sql);
        }
    }
    $pdo->prepare('INSERT INTO controle_migracao (versao) VALUES (?)')->execute([$versao]);
    echo "aplicada: {$versao}\n";
    $novas++;
}

echo $novas ? "{$novas} migração(ões) aplicada(s).\n" : "Nada a aplicar.\n";
