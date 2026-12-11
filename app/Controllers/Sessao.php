<?php
declare(strict_types=1);

namespace Controllers;

use Http\Requisicao;
use Http\Resposta;
use Http\View;
use Services\Auth;
use Services\Csrf;
use Services\Redefinicao;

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
            if (($req->corpo['lembrar'] ?? '') === '1') {
                $https = !empty($req->servidor['HTTPS']) && $req->servidor['HTTPS'] !== 'off';
                \Http\Sessao::manterConectado($https);
            }
            $voltar = $sessao->get('oauth_voltar');
            $sessao->put('oauth_voltar', null);
            // Só volta para a autorização OAuth pendente; qualquer outro valor é ignorado (sem open redirect).
            if (is_string($voltar) && str_starts_with($voltar, '/oauth/autorizar?')) {
                return Resposta::redirecionar($voltar);
            }

            return Resposta::redirecionar('/');
        }
        $csrf = Csrf::emitir($sessao);

        return Resposta::html(View::entrada('login', 'Entrar', [
            'csrf' => $csrf,
            'erro' => (string) ($r['erro'] ?? Auth::MSG_GENERICA),
            'email' => $email,
        ]));
    }

    public function sair(Requisicao $req): Resposta
    {
        if ($req->sessao !== null) {
            Auth::sair($req->sessao);
        }

        return Resposta::redirecionar('/login');
    }

    public function pedirFormulario(Requisicao $req): Resposta
    {
        $sessao = $req->sessao;
        $csrf = $sessao !== null ? Csrf::emitir($sessao) : '';

        return Resposta::html(View::entrada('senha_pedir', 'Esqueci minha senha', ['csrf' => $csrf, 'msg' => '']));
    }

    public function pedir(Requisicao $req): Resposta
    {
        $sessao = $req->sessao;
        $email = (string) ($req->corpo['email'] ?? '');
        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        Redefinicao::pedir($email, $ip, null);
        $csrf = $sessao !== null ? Csrf::emitir($sessao) : '';

        return Resposta::html(View::entrada('senha_pedir', 'Esqueci minha senha', [
            'csrf' => $csrf,
            'msg' => Redefinicao::MSG_PEDIDO,
        ]));
    }

    public function novaFormulario(Requisicao $req): Resposta
    {
        $sessao = $req->sessao;
        $csrf = $sessao !== null ? Csrf::emitir($sessao) : '';
        $token = (string) ($req->query['token'] ?? '');

        return Resposta::html(View::entrada('senha_nova', 'Nova senha', [
            'csrf' => $csrf,
            'token' => $token,
            'erro' => '',
        ]));
    }

    public function nova(Requisicao $req): Resposta
    {
        $sessao = $req->sessao;
        $token = (string) ($req->corpo['token'] ?? '');
        $senha = (string) ($req->corpo['senha'] ?? '');
        $confirmacao = (string) ($req->corpo['confirmacao'] ?? '');
        $erro = Redefinicao::trocar($token, $senha, $confirmacao);
        $csrf = $sessao !== null ? Csrf::emitir($sessao) : '';
        if ($erro === null) {
            return Resposta::redirecionar('/login');
        }

        return Resposta::html(View::entrada('senha_nova', 'Nova senha', [
            'csrf' => $csrf,
            'token' => $token,
            'erro' => $erro,
        ]));
    }
}