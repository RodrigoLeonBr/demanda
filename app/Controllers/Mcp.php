<?php
declare(strict_types=1);

namespace Controllers;

use Http\Requisicao;
use Http\Resposta;
use Services\Mcp as ServicoMcp;

final class Mcp
{
    public function atender(Requisicao $req): Resposta
    {
        $r = ServicoMcp::atender($req->bruto, $req->servidor);
        $resposta = $r['corpo'] === null
            ? new Resposta($r['status'], '', [])
            : Resposta::json($r['corpo'], $r['status']);
        $resposta->cabecalhos += $r['cabecalhos'];

        return $resposta;
    }

    /** Streamable HTTP sem SSE: GET e DELETE não são suportados. */
    public function naoPermitido(Requisicao $req): Resposta
    {
        return new Resposta(405, '', ['Allow' => 'POST']);
    }
}
