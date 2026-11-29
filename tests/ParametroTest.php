<?php
declare(strict_types=1);

use Http\Requisicao;
use Http\Roteador;

function test_us063_servidor_parametros_403(): void
{
    $servidor = criarUsuario('srv@param.saudeamericana.com.br');
    $rotas = require RAIZ . '/app/rotas.php';
    $r = (new Roteador($rotas))->despachar(
        new Requisicao('GET', '/admin/parametros', [], [], [], sessaoDe($servidor))
    );
    igual(403, $r->status);

    $diretor = criarUsuario('dir@param.saudeamericana.com.br', 'diretor');
    $r2 = (new Roteador($rotas))->despachar(
        new Requisicao('POST', '/admin/parametros', [], [
            '_csrf' => 'teste',
            'dias_prazo_atencao' => '7',
            'dias_prazo_critico' => '3',
            'dias_estagnacao' => '4',
        ], [], sessaoDe($diretor))
    );
    confere($r2->status !== 403, 'diretor post não 403');
    igual(4, Services\Semaforo::limites()['travada']);

    db()->prepare('UPDATE configuracao SET valor = ? WHERE chave = ?')->execute(['3', 'dias_estagnacao']);
}