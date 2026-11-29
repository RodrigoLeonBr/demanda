<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

$hoje = (new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d');
$n = Services\Digest::disparar($hoje);

echo $n . "\n";