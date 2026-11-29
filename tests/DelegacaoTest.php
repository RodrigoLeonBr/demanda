<?php
declare(strict_types=1);

function test_us029_sem_prazo_retorno_rejeita(): void
{
    $dir = ['id' => criarUsuario('us029@s4.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $demanda = criarDemanda(criarBloco('US029'));
    $para = criarUsuario('us029para@s4.saudeamericana.com.br');
    $erro = false;
    try {
        Services\Delegacoes::criar($demanda, ['para_usuario_id' => $para], $dir, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage() === Services\Delegacoes::MSG_PRAZO;
    }
    confere($erro, 'sem prazo rejeita');
}

function test_us034_sem_responsavel_rejeita(): void
{
    $dir = ['id' => criarUsuario('us034@s4.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $demanda = criarDemanda(criarBloco('US034'));
    $erro = false;
    try {
        Services\Delegacoes::criar($demanda, ['prazo_retorno' => '2026-12-15'], $dir, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage() === Services\Delegacoes::MSG_RESPONSAVEL;
    }
    confere($erro, 'sem responsável rejeita');
}

function test_us030_vencida_no_topo(): void
{
    $dirId = criarUsuario('us030@s4.saudeamericana.com.br', 'diretor');
    $dir = ['id' => $dirId, 'papel' => 'diretor'];
    $bloco = criarBloco('US030');
    $para = criarUsuario('us030para@s4.saudeamericana.com.br');
    $ontem = (new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo')))->modify('-1 day')->format('Y-m-d');
    $futura = (new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo')))->modify('+10 days')->format('Y-m-d');
    $d1 = criarDemanda($bloco);
    $d2 = criarDemanda($bloco);
    $vencida = Services\Delegacoes::criar($d1, ['para_usuario_id' => $para, 'prazo_retorno' => $ontem], $dir, '127.0.0.1');
    $emDia = Services\Delegacoes::criar($d2, ['para_usuario_id' => $para, 'prazo_retorno' => $futura], $dir, '127.0.0.1');
    $hoje = (new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d');
    $lista = Services\Delegacoes::listarDeleguei($dir, $hoje);
    igual($vencida, (int) $lista['cobrar_hoje'][0]['id']);
    igual(1, count($lista['cobrar_hoje']));
    igual($emDia, (int) $lista['em_dia'][0]['id']);
    igual([], $lista['devolvidas']);
}

function test_us031_recebi_so_do_usuario(): void
{
    $dirId = criarUsuario('us031dir@s4.saudeamericana.com.br', 'diretor');
    $dir = ['id' => $dirId, 'papel' => 'diretor'];
    $a = ['id' => criarUsuario('us031a@s4.saudeamericana.com.br'), 'papel' => 'servidor'];
    $b = ['id' => criarUsuario('us031b@s4.saudeamericana.com.br'), 'papel' => 'servidor'];
    $bloco = criarBloco('US031');
    $prazo = (new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo')))->modify('+3 days')->format('Y-m-d');
    Services\Delegacoes::criar(criarDemanda($bloco), ['para_usuario_id' => $a['id'], 'prazo_retorno' => $prazo], $dir, '127.0.0.1');
    Services\Delegacoes::criar(criarDemanda($bloco), ['para_usuario_id' => $b['id'], 'prazo_retorno' => $prazo], $dir, '127.0.0.1');
    $recebiA = Services\Delegacoes::listarRecebi($a);
    igual(1, count($recebiA));
    igual($a['id'], (int) (db()->query('SELECT para_usuario_id FROM delegacao WHERE id = ' . (int) $recebiA[0]['id'])->fetchColumn()));
    igual(1, count(Services\Delegacoes::listarRecebi($b)));
    igual(0, count(Services\Delegacoes::listarRecebi($dir)));
}

function test_us031_responder_devolve(): void
{
    $dir = ['id' => criarUsuario('us031rdir@s4.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $para = ['id' => criarUsuario('us031rpara@s4.saudeamericana.com.br'), 'papel' => 'servidor'];
    $outro = ['id' => criarUsuario('us031routro@s4.saudeamericana.com.br'), 'papel' => 'servidor'];
    $prazo = (new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo')))->modify('+4 days')->format('Y-m-d');
    $id = Services\Delegacoes::criar(criarDemanda(criarBloco('US031r')), ['para_usuario_id' => $para['id'], 'prazo_retorno' => $prazo], $dir, '127.0.0.1');
    $bloqueado = false;
    try {
        Services\Delegacoes::responder($id, 'não sou eu', $outro, '127.0.0.1');
    } catch (RuntimeException) {
        $bloqueado = true;
    }
    confere($bloqueado, 'outro usuário não responde');
    $vazio = false;
    try {
        Services\Delegacoes::responder($id, '   ', $para, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $vazio = $e->getMessage() === Services\Delegacoes::MSG_RESPOSTA;
    }
    confere($vazio, 'resposta vazia rejeita');
    Services\Delegacoes::responder($id, '  Pronto, segue o ofício.  ', $para, '127.0.0.1');
    $st = db()->prepare('SELECT status_cobranca, resposta FROM delegacao WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    igual('devolvida', $row['status_cobranca']);
    igual('Pronto, segue o ofício.', $row['resposta']);
    igual(0, count(Services\Delegacoes::listarRecebi($para)));
}