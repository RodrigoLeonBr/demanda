<?php
declare(strict_types=1);

use Http\Requisicao;
use Http\Roteador;
use Services\Acesso;

function test_us009_a_classificar_so_diretor(): void
{
    $id = (int) db()->query("SELECT id FROM bloco WHERE nome = 'A classificar'")->fetchColumn();
    $diretor = ['id' => criarUsuario('dir@classificar.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $servidor = ['id' => criarUsuario('srv@classificar.saudeamericana.com.br'), 'papel' => 'servidor'];
    confere(Acesso::podeVerBloco($diretor, $id), 'diretor');
    confere(!Acesso::podeVerBloco($servidor, $id), 'servidor');
}

function test_us009_diretor_ve_todos(): void
{
    $diretor = ['id' => criarUsuario('dir@todos.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $ids = Acesso::blocosVisiveis($diretor);
    $total = (int) db()->query('SELECT COUNT(*) FROM bloco WHERE ativo = 1')->fetchColumn();
    igual($total, count($ids));
}

function test_us009_servidor_bloco_b_403_e_registra(): void
{
    $a = criarBloco('Bloco A teste');
    $b = criarBloco('Bloco B teste');
    $uid = criarUsuario('srv@ab.saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')->execute([$uid, $a, 'edicao']);
    $r = (new Roteador(require RAIZ . '/app/rotas.php'))->despachar(new Requisicao(
        'GET',
        '/blocos/' . $b,
        [],
        [],
        ['REMOTE_ADDR' => '10.0.0.8'],
        sessaoDe($uid)
    ));
    igual(403, $r->status);
    $n = db()->prepare("SELECT COUNT(*) FROM movimentacao WHERE entidade = 'acesso' AND campo = 'negado' AND usuario_id = ?");
    $n->execute([$uid]);
    confere((int) $n->fetchColumn() === 1, 'deveria registrar o acesso negado');
}

function test_us008_leitura_nao_edita(): void
{
    $bloco = criarBloco('Só leitura');
    $uid = criarUsuario('lei@saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')->execute([$uid, $bloco, 'leitura']);
    $usuario = ['id' => $uid, 'papel' => 'servidor'];
    confere(Acesso::podeVerBloco($usuario, $bloco), 'vê');
    confere(!Acesso::podeEditar($usuario, $bloco), 'não edita');
}

function test_us010_consulta_post_rejeitado(): void
{
    $bloco = criarBloco('Consulta');
    $uid = criarUsuario('consulta@saudeamericana.com.br', 'consulta');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')->execute([$uid, $bloco, 'edicao']);
    $sessao = sessaoDe($uid);
    $r = (new Roteador(require RAIZ . '/app/rotas.php'))->despachar(new Requisicao(
        'POST',
        '/blocos/' . $bloco,
        [],
        ['_csrf' => 'teste', 'nome' => 'Consulta', 'sigla' => 'C', 'paleta' => '1', 'ativo' => '1'],
        ['REMOTE_ADDR' => '127.0.0.1'],
        $sessao
    ));
    igual(403, $r->status);
}

function test_us009_diretor_reabre_bloco_inativo(): void
{
    $bloco = criarBloco('Inativo diretor');
    db()->prepare('UPDATE bloco SET ativo = 0 WHERE id = ?')->execute([$bloco]);
    $diretor = ['id' => criarUsuario('dir@reabre.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $servidor = ['id' => criarUsuario('srv@reabre.saudeamericana.com.br'), 'papel' => 'servidor'];
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')
        ->execute([$servidor['id'], $bloco, 'edicao']);
    confere(Acesso::podeVerBloco($diretor, $bloco), 'diretor vê inativo');
    confere(Acesso::podeEditar($diretor, $bloco), 'diretor edita inativo');
    confere(!Acesso::podeVerBloco($servidor, $bloco), 'servidor não vê inativo');
}