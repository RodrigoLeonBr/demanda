<?php
declare(strict_types=1);

// 'MÉTODO /caminho/{id}' => [Controller::class, 'acao']. {param} casa só dígitos e chega como int.
return [
    'GET /' => [Controllers\Inicio::class, 'index', ['papel' => ['diretor', 'servidor', 'consulta']]],
    'GET /saude' => [Controllers\Inicio::class, 'saude', ['publico' => true]],
    'GET /login' => [Controllers\Sessao::class, 'formulario', ['publico' => true]],
    'POST /login' => [Controllers\Sessao::class, 'entrar', ['publico' => true]],
    'GET /senha/pedir' => [Controllers\Sessao::class, 'pedirFormulario', ['publico' => true]],
    'POST /senha/pedir' => [Controllers\Sessao::class, 'pedir', ['publico' => true]],
    'GET /senha/nova' => [Controllers\Sessao::class, 'novaFormulario', ['publico' => true]],
    'POST /senha/nova' => [Controllers\Sessao::class, 'nova', ['publico' => true]],
    'POST /sair' => [Controllers\Sessao::class, 'sair', ['papel' => ['diretor', 'servidor', 'consulta']]],
    'GET /admin' => [Controllers\Admin::class, 'index', ['papel' => ['diretor']]],
    'GET /blocos' => [Controllers\Blocos::class, 'lista', ['papel' => ['diretor', 'servidor', 'consulta']]],
    'POST /blocos/confirmar' => [Controllers\Blocos::class, 'confirmar', ['papel' => ['diretor']]],
    'POST /blocos/{id}/excluir' => [Controllers\Blocos::class, 'excluir', ['papel' => ['diretor']]],
    'POST /blocos' => [Controllers\Blocos::class, 'criar', ['papel' => ['diretor']]],
    'GET /blocos/{id}' => [Controllers\Blocos::class, 'ver', ['papel' => ['diretor', 'servidor', 'consulta'], 'bloco' => true]],
    'POST /blocos/{id}' => [Controllers\Blocos::class, 'salvar', ['papel' => ['diretor', 'servidor'], 'bloco' => true]],
    'GET /usuarios' => [Controllers\Usuarios::class, 'lista', ['papel' => ['diretor']]],
    'GET /usuarios/novo' => [Controllers\Usuarios::class, 'novo', ['papel' => ['diretor']]],
    'POST /usuarios' => [Controllers\Usuarios::class, 'criar', ['papel' => ['diretor']]],
    'POST /usuarios/{id}/redefinir' => [Controllers\Usuarios::class, 'redefinir', ['papel' => ['diretor']]],
    'GET /usuarios/{id}' => [Controllers\Usuarios::class, 'editar', ['papel' => ['diretor']]],
    'POST /usuarios/{id}' => [Controllers\Usuarios::class, 'salvar', ['papel' => ['diretor']]],
    'GET /pessoas' => [Controllers\Pessoas::class, 'lista', ['papel' => ['diretor']]],
    'GET /pessoas/novo' => [Controllers\Pessoas::class, 'novo', ['papel' => ['diretor']]],
    'POST /pessoas/{id}/excluir' => [Controllers\Pessoas::class, 'excluir', ['papel' => ['diretor']]],
    'POST /pessoas' => [Controllers\Pessoas::class, 'criar', ['papel' => ['diretor']]],
    'GET /pessoas/{id}' => [Controllers\Pessoas::class, 'ver', ['papel' => ['diretor']]],
    'POST /pessoas/{id}' => [Controllers\Pessoas::class, 'salvar', ['papel' => ['diretor']]],
];