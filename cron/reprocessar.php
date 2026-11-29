<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

try {
    $cliente = Services\AppsScriptHttp::doAmbiente();
} catch (RuntimeException $e) {
    if ($e->getMessage() === 'Apps Script não configurado.') {
        echo "Apps Script não configurado.\n";
        exit(0);
    }
    throw $e;
}

$n = Services\Reunioes::reprocessar($cliente);

echo $n . "\n";