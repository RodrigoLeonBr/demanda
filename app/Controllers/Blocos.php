<?php
declare(strict_types=1);

namespace Controllers;

use Http\Requisicao;
use Http\Resposta;
use Http\View;

final class Blocos
{
    public function ver(Requisicao $req, int $id): Resposta
    {
        $st = db()->prepare('SELECT * FROM bloco WHERE id = ?');
        $st->execute([$id]);
        $bloco = $st->fetch();
        if ($bloco === false) {
            return Resposta::html(View::pagina('erros/404', 'Página não encontrada'), 404);
        }

        return Resposta::html(View::pagina('blocos_ver', (string) $bloco['nome'], ['bloco' => $bloco], 'blocos'));
    }

    public function salvar(Requisicao $req, int $id): Resposta
    {
        return Resposta::html('', 200);
    }
}