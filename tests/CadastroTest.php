<?php
declare(strict_types=1);

use Http\Requisicao;
use Http\Roteador;

function test_us006_servidor_em_usuarios_403(): void
{
    $id = criarUsuario('srv@usuarios.saudeamericana.com.br');
    $r = (new Roteador(require RAIZ . '/app/rotas.php'))->despachar(
        new Requisicao('GET', '/usuarios', [], [], [], sessaoDe($id))
    );
    igual(403, $r->status);
}

function test_us006_novo_usuario_nasce_servidor_sem_bloco(): void
{
    $diretor = criarUsuario('dir@usuarios.saudeamericana.com.br', 'diretor');
    $id = Services\Usuarios::criar([
        'nome' => 'Nova',
        'email' => 'nova@saudeamericana.com.br',
    ], $diretor, '127.0.0.1');
    $linha = db()->prepare('SELECT papel FROM usuario WHERE id = ?');
    $linha->execute([$id]);
    igual('servidor', $linha->fetchColumn());
    $n = db()->prepare('SELECT COUNT(*) FROM usuario_bloco WHERE usuario_id = ?');
    $n->execute([$id]);
    igual(0, (int) $n->fetchColumn());
}

function test_us006_desativar_avisa_delegacoes_abertas(): void
{
    $diretor = criarUsuario('dir@deleg.saudeamericana.com.br', 'diretor');
    $alvo = criarUsuario('alvo@deleg.saudeamericana.com.br');
    $bloco = criarBloco('Deleg');
    criarDemanda($bloco);
    $demandaId = (int) db()->query('SELECT id FROM demanda ORDER BY id DESC LIMIT 1')->fetchColumn();
    db()->prepare('INSERT INTO delegacao (demanda_id, de_usuario_id, para_usuario_id, prazo_retorno, status_cobranca) VALUES (?,?,?,?,?)')
        ->execute([$demandaId, $diretor, $alvo, date('Y-m-d'), 'pendente']);
    $r = Services\Usuarios::atualizar($alvo, ['ativo' => 0], $diretor, '127.0.0.1');
    contem('Há delegações abertas para reatribuir.', (string) $r['aviso']);
    $ativo = db()->prepare('SELECT ativo FROM usuario WHERE id = ?');
    $ativo->execute([$alvo]);
    igual(0, (int) $ativo->fetchColumn());
}

function test_us060_cadastro_grava_movimentacao(): void
{
    $diretor = criarUsuario('dir@aud.saudeamericana.com.br', 'diretor');
    $id = Services\Usuarios::criar(['nome' => 'Aud', 'email' => 'aud@saudeamericana.com.br'], $diretor, '127.0.0.1');
    $n = db()->prepare("SELECT COUNT(*) FROM movimentacao WHERE entidade = 'usuario' AND entidade_id = ? AND campo = 'email'");
    $n->execute([$id]);
    confere((int) $n->fetchColumn() === 1, 'movimentação do e-mail');
}