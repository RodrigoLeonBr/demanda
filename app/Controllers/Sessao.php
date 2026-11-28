<?php
declare(strict_types=1);

namespace Controllers;

use Http\Requisicao;
use Http\Resposta;
use Http\View;
use Services\Auth;
use Services\Csrf;

final class Sessao
{
    public function formulario(Requisicao $req): Resposta
    {
        $sessao = $req->sessao;
        $csrf = $sessao !== null ? Csrf::emitir($sessao) : '';

        return Resposta::html(View::entrada('login', 'Entrar', ['csrf' => $csrf, 'erro' => '']));
    }

    public function entrar(Requisicao $req): Resposta
    {
        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        $userAgent = (string) ($req->servidor['HTTP_USER_AGENT'] ?? '');
        $email = (string) ($req->corpo['email'] ?? '');
        $senha = (string) ($req->corpo['senha'] ?? '');
        $sessao = $req->sessao;
        if ($sessao === null) {
            return Resposta::html(View::entrada('login', 'Entrar', ['csrf' => '', 'erro' => Auth::MSG_GENERICA]));
        }
        $r = Auth::entrar($email, $senha, $ip, $userAgent, $sessao);
        if ($r['ok']) {
            return Resposta::redirecionar('/');
        }
        $csrf = Csrf::emitir($sessao);

        return Resposta::html(View::entrada('login', 'Entrar', [
            'csrf' => $csrf,
            'erro' => (string) ($r['erro'] ?? Auth::MSG_GENERICA),
        ]));
    }

    public function sair(Requisicao $req): Resposta
    {
        if ($req->sessao !== null) {
            Auth::sair($req->sessao);
        }

        return Resposta::redirecionar('/login');
    }
}