<?php
declare(strict_types=1);

// 'MÉTODO /caminho/{id}' => [Controller::class, 'acao']. {param} casa só dígitos e chega como int.
return [
    'GET /' => [Controllers\Inicio::class, 'index'],
    'GET /saude' => [Controllers\Inicio::class, 'saude'],
];