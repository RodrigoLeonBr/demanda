<?php
declare(strict_types=1);

namespace Controllers;

use Http\Requisicao;
use Http\Resposta;
use Http\View;
use Services\Auth;
use Services\Csrf;
use Services\OAuth as ServicoOAuth;

final class OAuth
{
    private const CAMPOS = ['response_type', 'client_id', 'redirect_uri', 'code_challenge', 'code_challenge_method', 'state', 'scope', 'resource'];

    public function recurso(Requisicao $req): Resposta
    {
        return Resposta::json(ServicoOAuth::metadadosRecurso());
    }

    public function servidor(Requisicao $req): Resposta
    {
        return Resposta::json(ServicoOAuth::metadadosServidor());
    }

    public function jwks(Requisicao $req): Resposta
    {
        return Resposta::json(['keys' => []]);
    }

    public function autorizarForm(Requisicao $req): Resposta
    {
        $campos = self::campos($req->query);
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            $req->sessao?->put('oauth_voltar', '/oauth/autorizar?' . http_build_query($campos));

            return Resposta::redirecionar('/login');
        }
        try {
            $pedido = ServicoOAuth::validarPedido($campos);
        } catch (\InvalidArgumentException $e) {
            return self::recusa($e);
        }

        return Resposta::html(View::entrada('oauth_autorizar', 'Autorizar acesso', [
            'csrf' => Csrf::emitir($req->sessao),
            'cliente' => (string) $pedido['cliente']['nome'],
            'usuario' => (string) $usuario['nome'],
            'escopo' => explode(' ', ServicoOAuth::escopoPara($usuario, $pedido['escopo_pedido'])),
            'campos' => $campos,
        ]));
    }

    public function autorizar(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }
        try {
            $pedido = ServicoOAuth::validarPedido(self::campos($req->corpo));
        } catch (\InvalidArgumentException $e) {
            return self::recusa($e);
        }
        $params = ($req->corpo['decisao'] ?? '') === 'autorizar'
            ? ['code' => ServicoOAuth::emitirCodigo($pedido, $usuario)]
            : ['error' => 'access_denied'];
        if ($pedido['state'] !== '') {
            $params['state'] = $pedido['state'];
        }
        $params['iss'] = ServicoOAuth::base();
        $destino = $pedido['redirect_uri'] . (str_contains($pedido['redirect_uri'], '?') ? '&' : '?') . http_build_query($params);

        // A CSP global (form-action 'self') bloquearia um 302 para fora depois do POST; o header Refresh navega sem passar pelo form-action.
        $resposta = Resposta::html(View::entrada('oauth_voltar', 'Voltando ao Claude', ['erro' => null, 'destino' => $destino]));
        $resposta->cabecalhos['Refresh'] = '0; url=' . $destino;

        return $resposta;
    }

    public function token(Requisicao $req): Resposta
    {
        try {
            $r = Resposta::json(ServicoOAuth::trocar($req->corpo));
        } catch (\InvalidArgumentException $e) {
            $r = Resposta::json(['error' => $e->getMessage()], $e->getMessage() === 'invalid_client' ? 401 : 400);
        }
        $r->cabecalhos['Cache-Control'] = 'no-store';

        return $r;
    }

    /** Só os parâmetros OAuth conhecidos e só strings (client_id[]=… não vira "Array"). */
    private static function campos(array $origem): array
    {
        return array_filter(array_intersect_key($origem, array_flip(self::CAMPOS)), 'is_string');
    }

    private static function recusa(\InvalidArgumentException $e): Resposta
    {
        return Resposta::html(View::entrada('oauth_voltar', 'Autorização recusada', ['erro' => $e->getMessage(), 'destino' => null]), 400);
    }

    public function conexoes(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        return Resposta::html(View::pagina('conexoes', 'Conexões', [
            'usuario' => $usuario,
            'sessao' => $req->sessao,
            'csrf' => Csrf::emitir($req->sessao),
            'conexoes' => ServicoOAuth::conexoes($usuario),
            'diretor' => ($usuario['papel'] ?? '') === 'diretor',
            'endereco' => ServicoOAuth::base() . '/mcp',
        ], 'conexoes'));
    }

    public function revogar(Requisicao $req, int $id): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }
        try {
            ServicoOAuth::revogar($id, $usuario);
        } catch (\InvalidArgumentException) {
            // ponytail: conexão de outro ou já revogada some da lista; não há o que mostrar.
        }

        return Resposta::redirecionar('/conexoes');
    }
}
