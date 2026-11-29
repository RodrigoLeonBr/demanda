<?php
declare(strict_types=1);

namespace Controllers;

use Http\Requisicao;
use Http\Resposta;
use Http\View;
use Services\Auth;
use Services\Csrf;
use Services\Pessoas as PessoasService;

final class Pessoas
{
    public function lista(Requisicao $req): Resposta
    {
        $tipoRaw = (string) ($req->query['tipo'] ?? '');
        $tipoFiltro = $tipoRaw === 'interno' || $tipoRaw === 'externo' ? $tipoRaw : null;
        $csrf = $req->sessao !== null ? Csrf::emitir($req->sessao) : '';

        return Resposta::html(View::pagina('pessoas_lista', 'Pessoas e órgãos', [
            'pessoas' => PessoasService::listar($tipoFiltro),
            'tipoFiltro' => $tipoFiltro,
            'csrf' => $csrf,
            'erro' => (string) ($req->query['erro'] ?? ''),
            'usuario' => Auth::usuarioAtual($req->sessao),
            'sessao' => $req->sessao,
        ], 'admin'));
    }

    public function novo(Requisicao $req): Resposta
    {
        $csrf = $req->sessao !== null ? Csrf::emitir($req->sessao) : '';

        return Resposta::html(View::pagina('pessoas_form', 'Nova pessoa', [
            'pessoa' => null,
            'csrf' => $csrf,
            'erro' => '',
            'usuario' => Auth::usuarioAtual($req->sessao),
            'sessao' => $req->sessao,
        ], 'admin'));
    }

    public function criar(Requisicao $req): Resposta
    {
        $autor = Auth::usuarioAtual($req->sessao);
        if ($autor === null) {
            return Resposta::redirecionar('/login');
        }

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        try {
            $id = PessoasService::criar([
                'nome' => (string) ($req->corpo['nome'] ?? ''),
                'tipo' => (string) ($req->corpo['tipo'] ?? 'externo'),
                'orgao' => (string) ($req->corpo['orgao'] ?? ''),
                'cargo' => (string) ($req->corpo['cargo'] ?? ''),
                'email' => (string) ($req->corpo['email'] ?? ''),
                'telefone' => (string) ($req->corpo['telefone'] ?? ''),
                'observacao' => (string) ($req->corpo['observacao'] ?? ''),
            ], (int) $autor['id'], $ip);
        } catch (\InvalidArgumentException) {
            return Resposta::redirecionar('/pessoas/novo');
        }

        return Resposta::redirecionar('/pessoas/' . $id);
    }

    public function ver(Requisicao $req, int $id): Resposta
    {
        $pessoa = PessoasService::porId($id);
        if ($pessoa === null) {
            return Resposta::html(View::pagina('erros/404', 'Página não encontrada'), 404);
        }

        $csrf = $req->sessao !== null ? Csrf::emitir($req->sessao) : '';

        return Resposta::html(View::pagina('pessoas_form', (string) $pessoa['nome'], [
            'pessoa' => $pessoa,
            'csrf' => $csrf,
            'erro' => '',
            'usuario' => Auth::usuarioAtual($req->sessao),
            'sessao' => $req->sessao,
        ], 'admin'));
    }

    public function salvar(Requisicao $req, int $id): Resposta
    {
        $autor = Auth::usuarioAtual($req->sessao);
        if ($autor === null) {
            return Resposta::redirecionar('/login');
        }

        $pessoa = PessoasService::porId($id);
        if ($pessoa === null) {
            return Resposta::html(View::pagina('erros/404', 'Página não encontrada'), 404);
        }

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        $autorId = (int) $autor['id'];

        if (isset($req->corpo['desativar'])) {
            PessoasService::desativar($id, $autorId, $ip);

            return Resposta::redirecionar('/pessoas/' . $id);
        }

        $erro = PessoasService::salvar($id, [
            'nome' => (string) ($req->corpo['nome'] ?? ''),
            'tipo' => (string) ($req->corpo['tipo'] ?? 'externo'),
            'orgao' => (string) ($req->corpo['orgao'] ?? ''),
            'cargo' => (string) ($req->corpo['cargo'] ?? ''),
            'email' => (string) ($req->corpo['email'] ?? ''),
            'telefone' => (string) ($req->corpo['telefone'] ?? ''),
            'observacao' => (string) ($req->corpo['observacao'] ?? ''),
        ], $autorId, $ip);

        if ($erro !== null) {
            $csrf = $req->sessao !== null ? Csrf::emitir($req->sessao) : '';
            $pessoa = PessoasService::porId($id) ?? $pessoa;

            return Resposta::html(View::pagina('pessoas_form', (string) $pessoa['nome'], [
                'pessoa' => $pessoa,
                'csrf' => $csrf,
                'erro' => $erro,
                'usuario' => $autor,
                'sessao' => $req->sessao,
            ], 'admin'));
        }

        return Resposta::redirecionar('/pessoas/' . $id);
    }

    public function sugerir(Requisicao $req): Resposta
    {
        $q = (string) ($req->query['q'] ?? '');

        return Resposta::json(PessoasService::sugerir($q));
    }

    public function excluir(Requisicao $req, int $id): Resposta
    {
        $autor = Auth::usuarioAtual($req->sessao);
        if ($autor === null) {
            return Resposta::redirecionar('/login');
        }

        $erro = PessoasService::excluir($id);
        if ($erro !== null) {
            return Resposta::redirecionar('/pessoas?erro=' . rawurlencode($erro));
        }

        return Resposta::redirecionar('/pessoas');
    }
}