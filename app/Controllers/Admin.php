<?php
declare(strict_types=1);

namespace Controllers;

use Http\Requisicao;
use Http\Resposta;
use Http\View;
use Services\Auth;

final class Admin
{
    public function index(Requisicao $req): Resposta
    {
        return Resposta::html(View::pagina('admin', 'Administração', [
            'usuario' => Auth::usuarioAtual($req->sessao),
            'sessao' => $req->sessao,
        ], 'admin'));
    }
}