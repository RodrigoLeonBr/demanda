<?php
declare(strict_types=1);

use Http\Requisicao;
use Http\Roteador;

function test_us060_log_diretor_ve_e_servidor_nao(): void
{
    $servidor = criarUsuario('srv@log.saudeamericana.com.br');
    $rotas = require RAIZ . '/app/rotas.php';
    $r = (new Roteador($rotas))->despachar(
        new Requisicao('GET', '/admin/log', [], [], [], sessaoDe($servidor))
    );
    igual(403, $r->status);

    $diretor = criarUsuario('dir@log.saudeamericana.com.br', 'diretor');
    $r2 = (new Roteador($rotas))->despachar(
        new Requisicao('GET', '/admin/log', [], [], [], sessaoDe($diretor))
    );
    igual(200, $r2->status);
    contem('Log de auditoria', $r2->corpo);
    contem('Alterações', $r2->corpo);

    $r3 = (new Roteador($rotas))->despachar(
        new Requisicao('GET', '/admin/log.csv', [], [], [], sessaoDe($diretor))
    );
    igual(200, $r3->status);
    confere(str_starts_with($r3->corpo, "\xEF\xBB\xBF"), 'csv com bom');
    contem('Quando;Entidade;Campo;Antes;Depois', $r3->corpo);
}