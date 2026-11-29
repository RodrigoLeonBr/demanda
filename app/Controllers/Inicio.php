<?php
declare(strict_types=1);

namespace Controllers;

use Http\Requisicao;
use Http\Resposta;
use Http\View;
use Services\Auth;
use Services\Painel;
use Services\Semaforo;

final class Inicio
{
    public function index(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        return Resposta::html(View::pagina('painel', 'Hoje', [
            'painel' => Painel::montar($usuario, Semaforo::hoje()),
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

    // ponytail: aviso provisório; as telas reais chegam na Sprint 4 (delegação).
    public function deleguei(Requisicao $req): Resposta
    {
        return $this->emBreve($req, 'Deleguei', 'deleguei', 'O acompanhamento do que você delegou chega na Sprint 4.');
    }

    public function recebi(Requisicao $req): Resposta
    {
        return $this->emBreve($req, 'Recebi', 'recebi', 'As delegações recebidas chegam na Sprint 4.');
    }

    private function emBreve(Requisicao $req, string $titulo, string $ativo, string $mensagem): Resposta
    {
        return Resposta::html(View::pagina('em_breve', $titulo, [
            'tituloTela' => $titulo,
            'mensagem' => $mensagem,
            'usuario' => Auth::usuarioAtual($req->sessao),
            'sessao' => $req->sessao,
        ], $ativo));
    }
}