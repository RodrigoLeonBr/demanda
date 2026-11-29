<?php
declare(strict_types=1);

use Http\Sessao;

function test_sessao_guarda_e_regenera(): void
{
    $dados = [];
    $vezes = 0;
    $sessao = new Sessao($dados, static function () use (&$vezes): void {
        $vezes++;
    });
    $sessao->put('usuario_id', 7);
    $sessao->regenerar();
    igual(7, $sessao->get('usuario_id'));
    igual(7, $dados['usuario_id']);
    igual(1, $vezes);
    $sessao->apagar();
    igual(null, $sessao->get('usuario_id'));
}

function test_cookie_seguro_so_em_https(): void
{
    $http = Sessao::parametrosCookie(false);
    $https = Sessao::parametrosCookie(true);
    igual([true, 'Lax', false, '/'], [$http['httponly'], $http['samesite'], $http['secure'], $http['path']]);
    igual(true, $https['secure']);
    igual(0, $http['lifetime']);
    igual(Sessao::LEMBRAR_SEG, Sessao::parametrosCookie(true, true)['lifetime']);
}