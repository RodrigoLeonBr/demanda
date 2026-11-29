<?php
declare(strict_types=1);

namespace Http;

use Services\Acesso;
use Services\Auth;
use Services\Csrf;

final class Guarda
{
    /** @param array<string, mixed> $regra */
    public static function autorizar(Requisicao $req, array $regra, array $parametros): ?Resposta
    {
        if (!($regra['api'] ?? false) && $req->metodo === 'POST' && !Csrf::confere($req->sessao, $req->corpo)) {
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

            if (($regra['bloco'] ?? false) && isset($parametros['id'])) {
                $blocoId = (int) $parametros['id'];
                $permitido = $req->metodo === 'POST'
                    ? Acesso::podeEditar($usuario, $blocoId)
                    : Acesso::podeVerBloco($usuario, $blocoId);
                if (!$permitido) {
                    $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
                    Acesso::registrarNegado((int) $usuario['id'], $req->caminho, $ip);

                    return Resposta::html(View::entrada('erros/403', 'Sem permissão'), 403);
                }
            }
        }

        return null;
    }
}