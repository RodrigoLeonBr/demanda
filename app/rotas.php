<?php
declare(strict_types=1);

// 'MÉTODO /caminho/{id}' => [Controller::class, 'acao']. {param} casa só dígitos e chega como int.
return [
    'GET /' => [Controllers\Inicio::class, 'index', ['papel' => ['diretor', 'servidor', 'consulta']]],
    'GET /saude' => [Controllers\Inicio::class, 'saude', ['publico' => true]],
    'GET /login' => [Controllers\Sessao::class, 'formulario', ['publico' => true]],
    'POST /login' => [Controllers\Sessao::class, 'entrar', ['publico' => true]],
    'POST /sair' => [Controllers\Sessao::class, 'sair', ['papel' => ['diretor', 'servidor', 'consulta']]],
];