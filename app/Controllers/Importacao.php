<?php
declare(strict_types=1);

namespace Controllers;

use Http\Requisicao;
use Http\Resposta;
use Services\Importacao as ServicoImportacao;

final class Importacao
{
    public function importar(Requisicao $req): Resposta
    {
        $resultado = ServicoImportacao::receber($req->bruto, $req->servidor);

        return Resposta::json($resultado['corpo'], $resultado['status']);
    }
}