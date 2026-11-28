<?php
// Uso: php database/migrar.php — aplica, em ordem, as migrações ainda não registradas em controle_migracao.
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/migrador.php';

$novas = migrar(db(), __DIR__ . '/migrations');
foreach ($novas as $versao) {
    echo "aplicada: {$versao}\n";
}
echo $novas ? count($novas) . " migração(ões) aplicada(s).\n" : "Nada a aplicar.\n";