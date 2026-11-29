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

function test_us032_cobranca_registra_canal_obs_autor(): void
{
    $dir = ['id' => criarUsuario('us032@s4.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $para = criarUsuario('us032para@s4.saudeamericana.com.br');
    $hoje = (new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d');
    $id = Services\Delegacoes::criar(
        criarDemanda(criarBloco('US032')),
        ['para_usuario_id' => $para, 'prazo_retorno' => $hoje],
        $dir,
        '127.0.0.1'
    );
    $amanha = (new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo')))->modify('+1 day')->format('Y-m-d');
    Services\Delegacoes::cobrar($id, $amanha, 'whatsapp', '  Cobrei no grupo.  ', $dir, '127.0.0.1');
    $c = db()->prepare('SELECT autor_id, canal, observacao FROM cobranca WHERE delegacao_id = ?');
    $c->execute([$id]);
    $row = $c->fetch(PDO::FETCH_ASSOC);
    igual($dir['id'], (int) $row['autor_id']);
    igual('whatsapp', $row['canal']);
    igual('Cobrei no grupo.', $row['observacao']);
    $d = db()->prepare('SELECT status_cobranca, proxima_cobranca_em FROM delegacao WHERE id = ?');
    $d->execute([$id]);
    $del = $d->fetch(PDO::FETCH_ASSOC);
    igual('cobrada', $del['status_cobranca']);
    igual($amanha, $del['proxima_cobranca_em']);
}

function test_us032_nova_data_tira_da_fila_ate_la(): void
{
    $dir = ['id' => criarUsuario('us032b@s4.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $para = criarUsuario('us032bpara@s4.saudeamericana.com.br');
    $hoje = (new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d');
    $id = Services\Delegacoes::criar(
        criarDemanda(criarBloco('US032b')),
        ['para_usuario_id' => $para, 'prazo_retorno' => $hoje],
        $dir,
        '127.0.0.1'
    );
    $lista = Services\Delegacoes::listarDeleguei($dir, $hoje);
    igual($id, (int) $lista['cobrar_hoje'][0]['id']);
    $futura = (new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo')))->modify('+5 days')->format('Y-m-d');
    Services\Delegacoes::cobrar($id, $futura, 'email', null, $dir, '127.0.0.1');
    $depois = Services\Delegacoes::listarDeleguei($dir, $hoje);
    igual([], $depois['cobrar_hoje']);
    igual($id, (int) $depois['em_dia'][0]['id']);
}

function test_us033_servidor_outro_bloco_nao_ve(): void
{
    $dir = ['id' => criarUsuario('us033dir@s4.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $blocoA = criarBloco('US033 A');
    $blocoB = criarBloco('US033 B');
    $srvId = criarUsuario('us033srv@s4.saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')->execute([$srvId, $blocoB, 'edicao']);
    $srv = ['id' => $srvId, 'papel' => 'servidor'];
    $para = criarUsuario('us033para@s4.saudeamericana.com.br');
    $demanda = criarDemanda($blocoA);
    $prazo = (new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo')))->modify('+2 days')->format('Y-m-d');
    $id = Services\Delegacoes::criar($demanda, ['para_usuario_id' => $para, 'prazo_retorno' => $prazo], $dir, '127.0.0.1');
    $hoje = (new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d');
    $deleguei = Services\Delegacoes::listarDeleguei($srv, $hoje);
    igual([], $deleguei['cobrar_hoje']);
    igual([], $deleguei['em_dia']);
    igual([], Services\Delegacoes::listarRecebi($srv));
    $respondeu = false;
    try {
        Services\Delegacoes::responder($id, 'não posso', $srv, '127.0.0.1');
    } catch (RuntimeException) {
        $respondeu = true;
    }
    confere($respondeu, 'servidor de outro bloco não responde');
    $criou = false;
    try {
        Services\Delegacoes::criar($demanda, ['para_usuario_id' => $para, 'prazo_retorno' => $prazo], $srv, '127.0.0.1');
    } catch (RuntimeException) {
        $criou = true;
    }
    confere($criou, 'servidor de outro bloco não cria');
}

function test_us031_badge_recebi_conta_so_as_do_usuario(): void
{
    $dirId = criarUsuario('us031badge-dir@s4.saudeamericana.com.br', 'diretor');
    $dir = ['id' => $dirId, 'papel' => 'diretor'];
    $aId = criarUsuario('us031badge-a@s4.saudeamericana.com.br');
    $bId = criarUsuario('us031badge-b@s4.saudeamericana.com.br');
    $bloco = criarBloco('US031badge');
    $prazo = (new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo')))->modify('+5 days')->format('Y-m-d');
    $dA = criarDemanda($bloco);
    $dB = criarDemanda($bloco);
    db()->prepare('UPDATE demanda SET titulo = ? WHERE id = ?')->execute(['Delegação exclusiva A', $dA]);
    db()->prepare('UPDATE demanda SET titulo = ? WHERE id = ?')->execute(['Delegação exclusiva B', $dB]);
    Services\Delegacoes::criar($dA, ['para_usuario_id' => $aId, 'prazo_retorno' => $prazo], $dir, '127.0.0.1');
    Services\Delegacoes::criar($dB, ['para_usuario_id' => $bId, 'prazo_retorno' => $prazo], $dir, '127.0.0.1');
    $htmlA = roteadorL25()->despachar(new Http\Requisicao('GET', '/recebi', [], [], [], sessaoDe($aId)))->corpo;
    contem('aria-label="1 delegações recebidas"', $htmlA);
    contem('Delegação exclusiva A', $htmlA);
    confere(!str_contains($htmlA, 'Delegação exclusiva B'), 'A não vê título de B');
    confere(substr_count($htmlA, 'class="item-painel"') === 1, 'lista de A tem 1 item');
    $htmlB = roteadorL25()->despachar(new Http\Requisicao('GET', '/recebi', [], [], [], sessaoDe($bId)))->corpo;
    contem('aria-label="1 delegações recebidas"', $htmlB);
    contem('Delegação exclusiva B', $htmlB);
    confere(!str_contains($htmlB, 'Delegação exclusiva A'), 'B não vê título de A');
    $htmlDir = roteadorL25()->despachar(new Http\Requisicao('GET', '/recebi', [], [], [], sessaoDe($dirId)))->corpo;
    confere(!str_contains($htmlDir, 'delegações recebidas'), 'diretor sem badge de recebidas');
}

function test_us030_deleguei_mostra_grupos(): void
{
    $dirId = criarUsuario('us030html@s4.saudeamericana.com.br', 'diretor');
    $dir = ['id' => $dirId, 'papel' => 'diretor'];
    $para = criarUsuario('us030htmlpara@s4.saudeamericana.com.br');
    $ontem = (new DateTimeImmutable('today', new DateTimeZone('America/Sao_Paulo')))->modify('-1 day')->format('Y-m-d');
    $demanda = criarDemanda(criarBloco('US030html'));
    Services\Delegacoes::criar($demanda, ['para_usuario_id' => $para, 'prazo_retorno' => $ontem], $dir, '127.0.0.1');
    $html = roteadorL25()->despachar(new Http\Requisicao('GET', '/deleguei', [], [], [], sessaoDe($dirId)))->corpo;
    contem('Cobrar hoje', $html);
    contem('Em dia', $html);
    contem('Devolvidas na semana', $html);
}