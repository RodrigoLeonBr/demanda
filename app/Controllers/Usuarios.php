<?php
declare(strict_types=1);

namespace Controllers;

use Http\Requisicao;
use Http\Resposta;
use Http\View;
use Services\Auth;
use Services\Csrf;
use Services\Redefinicao;
use Services\Usuarios as UsuariosService;

final class Usuarios
{
    public function lista(Requisicao $req): Resposta
    {
        $lista = UsuariosService::listar();
        foreach ($lista as &$item) {
            $item['ultimo_acesso_fmt'] = UsuariosService::formatarUltimoAcesso(
                $item['ultimo_acesso'] !== null ? (string) $item['ultimo_acesso'] : null
            );
        }
        unset($item);

        return Resposta::html(View::pagina('usuarios_lista', 'Usuários', [
            'usuarios' => $lista,
            'usuario' => Auth::usuarioAtual($req->sessao),
            'sessao' => $req->sessao,
        ], 'admin'));
    }

    public function novo(Requisicao $req): Resposta
    {
        $sessao = $req->sessao;
        $csrf = $sessao !== null ? Csrf::emitir($sessao) : '';

        return Resposta::html(View::pagina('usuarios_form', 'Novo usuário', [
            'usuario' => null,
            'usuario_atual' => Auth::usuarioAtual($req->sessao),
            'sessao' => $req->sessao,
            'matriz' => [],
            'blocos' => UsuariosService::blocosParaMatriz(),
            'csrf' => $csrf,
            'erro' => '',
            'aviso' => '',
            'link_redefinicao' => '',
        ], 'admin'));
    }

    public function criar(Requisicao $req): Resposta
    {
        $autor = Auth::usuarioAtual($req->sessao);
        if ($autor === null) {
            return Resposta::redirecionar('/login');
        }
        $sessao = $req->sessao;
        $csrf = $sessao !== null ? Csrf::emitir($sessao) : '';
        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');

        try {
            ['id' => $id, 'link' => $link] = UsuariosService::criar([
                'nome' => (string) ($req->corpo['nome'] ?? ''),
                'email' => (string) ($req->corpo['email'] ?? ''),
            ], (int) $autor['id'], $ip);
        } catch (\InvalidArgumentException $e) {
            return Resposta::html(View::pagina('usuarios_form', 'Novo usuário', [
                'usuario' => null,
                'usuario_atual' => $autor,
                'sessao' => $sessao,
                'matriz' => [],
                'blocos' => UsuariosService::blocosParaMatriz(),
                'csrf' => $csrf,
                'erro' => $e->getMessage(),
                'aviso' => '',
                'link_redefinicao' => '',
            ], 'admin'));
        }

        if ($sessao !== null && $link !== '') {
            $sessao->put('flash_link_redefinicao', $link);
        }

        return Resposta::redirecionar('/usuarios/' . $id);
    }

    public function editar(Requisicao $req, int $id): Resposta
    {
        $usuario = UsuariosService::porId($id);
        if ($usuario === null) {
            return Resposta::html(View::pagina('erros/404', 'Página não encontrada'), 404);
        }
        $sessao = $req->sessao;
        $csrf = $sessao !== null ? Csrf::emitir($sessao) : '';
        $aviso = (string) ($req->query['aviso'] ?? '');
        $linkRedefinicao = '';
        if ($sessao !== null) {
            $linkRedefinicao = (string) $sessao->get('flash_link_redefinicao', '');
            $sessao->put('flash_link_redefinicao', '');
        }

        return Resposta::html(View::pagina('usuarios_form', (string) $usuario['nome'], [
            'usuario' => $usuario,
            'usuario_atual' => Auth::usuarioAtual($req->sessao),
            'sessao' => $req->sessao,
            'matriz' => UsuariosService::matrizDo($id),
            'blocos' => UsuariosService::blocosParaMatriz(),
            'csrf' => $csrf,
            'erro' => '',
            'aviso' => $aviso,
            'link_redefinicao' => $linkRedefinicao,
        ], 'admin'));
    }

    public function salvar(Requisicao $req, int $id): Resposta
    {
        $autor = Auth::usuarioAtual($req->sessao);
        if ($autor === null) {
            return Resposta::redirecionar('/login');
        }
        $usuario = UsuariosService::porId($id);
        if ($usuario === null) {
            return Resposta::html(View::pagina('erros/404', 'Página não encontrada'), 404);
        }

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        $entrada = [
            'nome' => (string) ($req->corpo['nome'] ?? ''),
            'email' => (string) ($req->corpo['email'] ?? ''),
            'papel' => (string) ($req->corpo['papel'] ?? $usuario['papel']),
            'ativo' => isset($req->corpo['ativo']) ? 1 : 0,
        ];

        $matriz = [];
        if (isset($req->corpo['matriz']) && is_array($req->corpo['matriz'])) {
            foreach ($req->corpo['matriz'] as $blocoId => $nivel) {
                $matriz[(int) $blocoId] = (string) $nivel;
            }
            $entrada['matriz'] = $matriz;
        }

        $sessao = $req->sessao;
        $csrf = $sessao !== null ? Csrf::emitir($sessao) : '';
        $erro = '';
        $aviso = '';

        try {
            $r = UsuariosService::atualizar($id, $entrada, (int) $autor['id'], $ip);
            $aviso = (string) ($r['aviso'] ?? '');
            if ($aviso !== '') {
                return Resposta::redirecionar('/usuarios/' . $id . '?aviso=' . rawurlencode($aviso));
            }

            return Resposta::redirecionar('/usuarios/' . $id);
        } catch (\InvalidArgumentException $e) {
            $erro = $e->getMessage();
        }

        $usuario = UsuariosService::porId($id) ?? $usuario;

        return Resposta::html(View::pagina('usuarios_form', (string) $usuario['nome'], [
            'usuario' => $usuario,
            'usuario_atual' => Auth::usuarioAtual($req->sessao),
            'sessao' => $req->sessao,
            'matriz' => $matriz !== [] ? $matriz : UsuariosService::matrizDo($id),
            'blocos' => UsuariosService::blocosParaMatriz(),
            'csrf' => $csrf,
            'erro' => $erro,
            'aviso' => $aviso,
            'link_redefinicao' => '',
        ], 'admin'));
    }

    public function redefinir(Requisicao $req, int $id): Resposta
    {
        $autor = Auth::usuarioAtual($req->sessao);
        if ($autor === null) {
            return Resposta::redirecionar('/login');
        }
        $usuario = UsuariosService::porId($id);
        if ($usuario === null) {
            return Resposta::html(View::pagina('erros/404', 'Página não encontrada'), 404);
        }
        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        $link = Redefinicao::pedir((string) $usuario['email'], $ip, (int) $autor['id']);
        $sessao = $req->sessao;
        if ($sessao !== null && $link !== '') {
            $sessao->put('flash_link_redefinicao', $link);
        }

        return Resposta::redirecionar('/usuarios/' . $id);
    }
}