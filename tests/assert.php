<?php
declare(strict_types=1);

function confere(bool $condicao, string $mensagem = 'condição falsa'): void
{
    if (!$condicao) {
        throw new RuntimeException($mensagem);
    }
}

function igual(mixed $esperado, mixed $obtido, string $contexto = ''): void
{
    if ($esperado !== $obtido) {
        throw new RuntimeException(trim($contexto . ' esperado ' . var_export($esperado, true) . ', obtido ' . var_export($obtido, true)));
    }
}

function contem(string $agulha, string $palheiro): void
{
    if (!str_contains($palheiro, $agulha)) {
        throw new RuntimeException('não contém ' . var_export($agulha, true));
    }
}