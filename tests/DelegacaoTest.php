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