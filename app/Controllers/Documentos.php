<?php
declare(strict_types=1);

namespace Controllers;

use Http\Requisicao;
use Http\Resposta;
use Services\Armazenamento;
use Services\Auth;

final class Documentos
{
    public function baixar(Requisicao $req, int $id): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        try {
            $info = Armazenamento::abrir($id, $usuario);
        } catch (\RuntimeException) {
            return Resposta::html('Documento não encontrado.', 404);
        }

        $bytes = file_get_contents($info['caminho']);
        if ($bytes === false) {
            return Resposta::html('Documento não encontrado.', 404);
        }

        $nomeSeguro = str_replace(['"', '/', '\\', "\r", "\n"], '', $info['nome']);

        return new Resposta(200, $bytes, [
            'Content-Type' => $info['mime'],
            'Content-Disposition' => 'attachment; filename="' . $nomeSeguro . '"',
        ]);
    }
}