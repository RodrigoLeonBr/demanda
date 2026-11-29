<?php
declare(strict_types=1);

namespace Controllers;

use Http\Requisicao;
use Http\Resposta;
use Http\View;
use Services\Armazenamento;
use Services\Auth;
use Services\Csrf;
use Services\Delegacoes;
use Services\Painel;
use Services\Reunioes;
use Services\Semaforo;

final class Inicio
{
    public function index(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $hoje = Semaforo::hoje();

        return Resposta::html(View::pagina('painel', 'Hoje', [
            'painel' => Painel::montar($usuario, $hoje),
            'reunioes_hoje' => Reunioes::deHoje($usuario, $hoje),
            'usuario' => $usuario,
            'sessao' => $req->sessao,
        ], 'hoje'));
    }

    public function saude(Requisicao $req): Resposta
    {
        try {
            db()->query('SELECT 1');
            return Resposta::json(['ok' => true]);
        } catch (\PDOException $erro) {
            error_log('saude: ' . $erro->getMessage());
            return Resposta::json(['ok' => false], 503);
        }
    }

    public function deleguei(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $hoje = Semaforo::hoje();
        $lista = Delegacoes::listarDeleguei($usuario, $hoje);
        $csrf = $req->sessao !== null ? Csrf::emitir($req->sessao) : '';
        $podeGravar = in_array($usuario['papel'] ?? '', ['diretor', 'servidor'], true);

        return Resposta::html(View::pagina('deleguei', 'Deleguei', [
            'lista' => $lista,
            'csrf' => $csrf,
            'pode_gravar' => $podeGravar,
            'erro' => (string) ($req->query['erro'] ?? ''),
            'usuario' => $usuario,
            'sessao' => $req->sessao,
        ], 'deleguei'));
    }

    public function recebi(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $csrf = $req->sessao !== null ? Csrf::emitir($req->sessao) : '';
        $podeGravar = in_array($usuario['papel'] ?? '', ['diretor', 'servidor'], true);

        return Resposta::html(View::pagina('recebi', 'Recebi', [
            'lista' => Delegacoes::listarRecebi($usuario),
            'csrf' => $csrf,
            'pode_gravar' => $podeGravar,
            'erro' => (string) ($req->query['erro'] ?? ''),
            'usuario' => $usuario,
            'sessao' => $req->sessao,
        ], 'recebi'));
    }

    public function cobrar(Requisicao $req, int $id): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        $corpo = $req->corpo;
        $obs = $corpo['observacao'] ?? null;
        try {
            Delegacoes::cobrar(
                $id,
                (string) ($corpo['proxima'] ?? ''),
                (string) ($corpo['canal'] ?? ''),
                $obs !== null ? (string) $obs : null,
                $usuario,
                $ip
            );
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            return Resposta::redirecionar('/deleguei?erro=' . rawurlencode($e->getMessage()));
        }

        return Resposta::redirecionar('/deleguei');
    }

    public function responder(Requisicao $req, int $id): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        try {
            Delegacoes::responder($id, (string) ($req->corpo['resposta'] ?? ''), $usuario, $ip);
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            return Resposta::redirecionar('/recebi?erro=' . rawurlencode($e->getMessage()));
        }

        return Resposta::redirecionar('/recebi');
    }

    public function anexar(Requisicao $req, int $id): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $st = db()->prepare('SELECT demanda_id FROM delegacao WHERE id = ?');
        $st->execute([$id]);
        $demandaId = $st->fetchColumn();
        if ($demandaId === false) {
            return Resposta::redirecionar('/recebi?erro=' . rawurlencode('Delegação não encontrada.'));
        }

        $arquivo = $req->arquivos['arquivo'] ?? [];
        if (!is_array($arquivo)) {
            $arquivo = [];
        }

        try {
            Armazenamento::gravar((int) $demandaId, $arquivo, $usuario, $id);
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            return Resposta::redirecionar('/recebi?erro=' . rawurlencode($e->getMessage()));
        }

        return Resposta::redirecionar('/recebi');
    }
}