<?php
declare(strict_types=1);

function test_us023_tres_estados(): void
{
    $definido = Services\Prazo::resolver('definido', '2026-12-11');
    igual('definido', $definido['status']);
    igual('2026-12-11', $definido['data']);
    $sem = Services\Prazo::resolver('sem_prazo', '2026-12-11');
    igual('sem_prazo', $sem['status']);
    igual(null, $sem['data']);
    $definir = Services\Prazo::resolver('a_definir', null);
    igual('a_definir', $definir['status']);
    igual(null, $definir['data']);
}

function test_us023_prazo_nunca_vazio(): void
{
    $erro = '';
    try {
        Services\Prazo::resolver('definido', '');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Informe a data do prazo.', $erro);
    $erro = '';
    try {
        Services\Prazo::resolver('', null);
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Informe a data do prazo.', $erro);
}

function test_us016_entrada_destinos(): void
{
    igual(['triagem', 'arquivada'], Services\StatusDemanda::destinos('entrada'));
}

function test_us016_execucao_destinos(): void
{
    igual(
        ['aguardando_terceiros', 'em_revisao', 'concluida'],
        Services\StatusDemanda::destinos('em_execucao')
    );
}

function test_us016_transicao_invalida_rejeita(): void
{
    confere(!Services\StatusDemanda::pode('entrada', 'concluida'), 'entrada não conclui');
    confere(Services\StatusDemanda::pode('entrada', 'triagem'), 'entrada vai à triagem');
}