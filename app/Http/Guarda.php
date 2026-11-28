<?php
declare(strict_types=1);

namespace Http;

use Services\Auth;
use Services\Csrf;

final class Guarda
{
    /** @param array<string, mixed> $regra */
    public static function autorizar(Requisicao $req, array $regra, array $parametros): ?Resposta
    {
        if ($req->metodo === 'POST' && !Csrf::confere($req->sessao, $req->corpo)) {
            error_log('csrf recusado em ' . $req->caminho);

            return Resposta::html('Token inválido', 403);
        }

        if (!($regra['publico'] ?? false)) {
            $usuario = Auth::usuarioAtual($req->sessao);
            if ($usuario === null) {
                return Resposta::redirecionar('/login');
            }
            if (isset($regra['papel']) && is_array($regra['papel'])) {
                if (!in_array($usuario['papel'], $regra['papel'], true)) {
                    return Resposta::html(View::entrada('erros/403', 'Sem permissão'), 403);
                }
            }
        }

        return null;
    }
}