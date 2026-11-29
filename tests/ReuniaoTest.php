<?php
declare(strict_types=1);

function test_m012_seis_roteiros_e_descarte(): void
{
    $n = (int) db()->query('SELECT COUNT(*) FROM template_quebra')->fetchColumn();
    igual(6, $n);
    confere(colunaExiste('ata_item', 'descarte_motivo'), 'falta ata_item.descarte_motivo');
    $st = db()->prepare('SELECT etapas_json FROM template_quebra WHERE nome = ?');
    $st->execute(['Contrato']);
    $etapas = json_decode((string) $st->fetchColumn(), true);
    igual(3, count($etapas));
    igual('Ler o pedido', $etapas[0]['descricao']);
}

function test_us046_roteiro_gera_subtarefas_editaveis_sem_alterar_modelo(): void
{
    $diretor = ['id' => criarUsuario('dir-roteiro@teste.local', 'diretor'), 'papel' => 'diretor'];
    $demandaId = criarDemanda(criarBloco('Bloco roteiro US-046'));

    $stTpl = db()->prepare('SELECT id, etapas_json FROM template_quebra WHERE nome = ?');
    $stTpl->execute(['Contrato']);
    $tpl = $stTpl->fetch(\PDO::FETCH_ASSOC);
    confere($tpl !== false, 'roteiro Contrato');
    $templateId = (int) $tpl['id'];
    $etapasAntes = (string) $tpl['etapas_json'];

    $criadas = Services\Roteiros::aplicar($demandaId, $templateId, $diretor, '127.0.0.1');
    igual(3, $criadas);

    $stSub = db()->prepare('SELECT id, descricao FROM subtarefa WHERE demanda_id = ? ORDER BY ordem');
    $stSub->execute([$demandaId]);
    $subs = $stSub->fetchAll(\PDO::FETCH_ASSOC);
    igual(3, count($subs));
    igual('Ler o pedido', $subs[0]['descricao']);

    db()->prepare('UPDATE subtarefa SET descricao = ? WHERE id = ?')
        ->execute(['Ler o pedido com calma', (int) $subs[0]['id']]);

    $stTpl->execute(['Contrato']);
    $linhaDepois = $stTpl->fetch(\PDO::FETCH_ASSOC);
    confere($linhaDepois !== false, 'roteiro Contrato após aplicar');
    $etapasDepois = (string) $linhaDepois['etapas_json'];
    igual($etapasAntes, $etapasDepois);
    $etapas = json_decode($etapasDepois, true);
    igual('Ler o pedido', $etapas[0]['descricao']);
}

function test_us050_decisoes_em_ordem(): void
{
    $diretor = ['id' => criarUsuario('dir-us050@teste.local', 'diretor'), 'papel' => 'diretor'];
    $reuniaoId = Services\Reunioes::criar([
        'titulo' => 'Pauta de novembro',
        'data_hora' => '2026-11-29 09:00:00',
        'calendario_destino' => 'ambos',
    ], $diretor, '127.0.0.1');

    $st = db()->prepare('SELECT calendario_destino, status, bloco_id FROM reuniao WHERE id = ?');
    $st->execute([$reuniaoId]);
    $linha = $st->fetch(\PDO::FETCH_ASSOC);
    confere($linha !== false, 'reunião gravada');
    igual('ambos', $linha['calendario_destino']);
    igual('agendada', $linha['status']);

    Services\Reunioes::adicionarDecisao($reuniaoId, 'Segunda', $diretor);
    Services\Reunioes::adicionarDecisao($reuniaoId, 'Primeira', $diretor);

    $lista = Services\Reunioes::decisoes($reuniaoId, $diretor);
    igual(2, count($lista));
    igual('Segunda', $lista[0]['texto_decisao']);
    igual('Primeira', $lista[1]['texto_decisao']);

    $srvId = criarUsuario('srv-us050@teste.local', 'servidor');
    $servidor = ['id' => $srvId, 'papel' => 'servidor'];
    $listaSrv = Services\Reunioes::decisoes($reuniaoId, $servidor);
    igual(0, count($listaSrv));
}