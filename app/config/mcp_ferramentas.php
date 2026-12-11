<?php
declare(strict_types=1);

// Ferramentas MCP. Cada uma: descricao, escopo (ler|escrever), schema (JSON Schema), anotacoes, executar(args, usuario, ip): array.
// Regra de negócio só nos Services; aqui só se traduz argumento → chamada.

use Services\Semaforo;

$dataBr = static fn (?string $iso): ?string => ($iso === null || $iso === '') ? null
    : substr($iso, 8, 2) . '/' . substr($iso, 5, 2) . '/' . substr($iso, 0, 4) . (strlen($iso) > 10 ? ' ' . substr($iso, 11, 5) : '');

$objeto = static fn (array $props, array $obrig = []): array => [
    'type' => 'object',
    'properties' => $props === [] ? new stdClass() : $props,
    'required' => $obrig,
];

$leitura = ['readOnlyHint' => true];
$sensivel = ['destructiveHint' => true];
$escrita = ['readOnlyHint' => false, 'destructiveHint' => false];

return [];
