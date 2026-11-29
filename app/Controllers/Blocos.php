<?php
declare(strict_types=1);

namespace Controllers;

use Http\Requisicao;
use Http\Resposta;
use Http\View;
use Services\Acesso;
use Services\Auth;
use Services\Blocos as BlocosService;
use Services\Csrf;

final class Blocos
{
    public function lista(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $diretor = ($usuario['papel'] ?? '') === 'diretor';
        $csrf = $req->sessao !== null ? Csrf::emitir($req->sessao) : '';

        return Resposta::html(View::pagina('blocos_lista', 'Blocos', [
            'blocos' => BlocosService::comIndicadores($usuario),
            'diretor' => $diretor,
            'csrf' => $csrf,
            'confirmadoEm' => BlocosService::confirmadoEmFormatado(),
            'erro' => (string) ($req->query['erro'] ?? ''),
            'usuario' => $usuario,
            'sessao' => $req->sessao,
        ], 'blocos'));
    }

    public function criar(Requisicao $req): Resposta
    {
        $autor = Auth::usuarioAtual($req->sessao);
        if ($autor === null) {
            return Resposta::redirecionar('/login');
        }

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        try {
            $id = BlocosService::criar((string) ($req->corpo['nome'] ?? ''), (int) $autor['id'], $ip);
        } catch (\InvalidArgumentException $e) {
            return Resposta::redirecionar('/blocos');
        }

        return Resposta::redirecionar('/blocos/' . $id);
    }

    public function confirmar(Requisicao $req): Resposta
    {
        $autor = Auth::usuarioAtual($req->sessao);
        if ($autor === null) {
            return Resposta::redirecionar('/login');
        }

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        BlocosService::confirmarLista((int) $autor['id']);

        return Resposta::redirecionar('/blocos');
    }

    public function excluir(Requisicao $req, int $id): Resposta
    {
        $autor = Auth::usuarioAtual($req->sessao);
        if ($autor === null) {
            return Resposta::redirecionar('/login');
        }

        $erro = BlocosService::excluir($id);
        if ($erro !== null) {
            return Resposta::redirecionar('/blocos?erro=' . rawurlencode($erro));
        }

        return Resposta::redirecionar('/blocos');
    }

    public function ver(Requisicao $req, int $id): Resposta
    {
        $st = db()->prepare('SELECT * FROM bloco WHERE id = ?');
        $st->execute([$id]);
        $bloco = $st->fetch();
        if ($bloco === false) {
            return Resposta::html(View::pagina('erros/404', 'Página não encontrada'), 404);
        }

        $usuario = Auth::usuarioAtual($req->sessao);
        $csrf = $req->sessao !== null ? Csrf::emitir($req->sessao) : '';
        $podeEditar = $usuario !== null && Acesso::podeEditar($usuario, $id);

        return Resposta::html(View::pagina('blocos_form', (string) $bloco['nome'], [
            'bloco' => $bloco,
            'csrf' => $csrf,
            'erro' => '',
            'podeEditar' => $podeEditar,
            'usuario' => $usuario,
            'sessao' => $req->sessao,
        ], 'blocos'));
    }

    public function salvar(Requisicao $req, int $id): Resposta
    {
        $autor = Auth::usuarioAtual($req->sessao);
        if ($autor === null) {
            return Resposta::redirecionar('/login');
        }

        $st = db()->prepare('SELECT * FROM bloco WHERE id = ?');
        $st->execute([$id]);
        $bloco = $st->fetch();
        if ($bloco === false) {
            return Resposta::html(View::pagina('erros/404', 'Página não encontrada'), 404);
        }

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        $entrada = [
            'nome' => (string) ($req->corpo['nome'] ?? ''),
            'sigla' => (string) ($req->corpo['sigla'] ?? ''),
            'descricao' => (string) ($req->corpo['descricao'] ?? ''),
            'paleta' => (int) ($req->corpo['paleta'] ?? 1),
            'ativo' => isset($req->corpo['ativo']) ? 1 : 0,
        ];

        $erro = BlocosService::salvar($id, $entrada, (int) $autor['id'], $ip) ?? '';
        if ($erro !== '') {
            $csrf = $req->sessao !== null ? Csrf::emitir($req->sessao) : '';
            $st->execute([$id]);
            $bloco = $st->fetch() ?: $bloco;

            return Resposta::html(View::pagina('blocos_form', (string) $bloco['nome'], [
                'bloco' => $bloco,
                'csrf' => $csrf,
                'erro' => $erro,
                'podeEditar' => true,
                'usuario' => $autor,
                'sessao' => $req->sessao,
            ], 'blocos'));
        }

        return Resposta::redirecionar('/blocos/' . $id);
    }
}