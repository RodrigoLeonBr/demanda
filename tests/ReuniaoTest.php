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

function test_us051_converter_sem_responsavel_ou_prazo_rejeita(): void
{
    $diretor = ['id' => criarUsuario('dir-us051@teste.local', 'diretor'), 'papel' => 'diretor'];
    $reuniaoId = Services\Reunioes::criar([
        'titulo' => 'Alinhamento semanal',
        'data_hora' => '2026-11-30 10:00:00',
    ], $diretor, '127.0.0.1');
    $itemId = Services\Reunioes::adicionarDecisao($reuniaoId, 'Priorizar o ofício', $diretor);

    $antes = (int) db()->query('SELECT COUNT(*) FROM demanda')->fetchColumn();

    $erro = '';
    try {
        Services\Reunioes::converter($itemId, ['prazo_data' => '2026-12-15'], $diretor, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual(Services\Reunioes::MSG_CONVERTER, $erro);
    igual($antes, (int) db()->query('SELECT COUNT(*) FROM demanda')->fetchColumn());

    $stItem = db()->prepare('SELECT demanda_id FROM ata_item WHERE id = ?');
    $stItem->execute([$itemId]);
    igual(null, $stItem->fetchColumn());
}

function test_us051_origem_reuniao(): void
{
    $diretor = ['id' => criarUsuario('dir-us051b@teste.local', 'diretor'), 'papel' => 'diretor'];
    $blocoId = criarBloco('Bloco reunião US-051');
    $reuniaoId = Services\Reunioes::criar([
        'titulo' => 'Reunião com bloco',
        'data_hora' => '2026-12-01 14:00:00',
        'bloco_id' => $blocoId,
    ], $diretor, '127.0.0.1');
    $itemId = Services\Reunioes::adicionarDecisao($reuniaoId, 'Responder o ofício', $diretor);
    $paraId = criarUsuario('srv-us051@teste.local', 'servidor');

    $demandaId = Services\Reunioes::converter($itemId, [
        'responsavel_id' => $paraId,
        'prazo_data' => '2026-12-15',
    ], $diretor, '127.0.0.1');

    $st = db()->prepare(
        'SELECT canal_origem, reuniao_id, titulo, responsavel_id, prazo_data, status, bloco_id FROM demanda WHERE id = ?'
    );
    $st->execute([$demandaId]);
    $demanda = $st->fetch(\PDO::FETCH_ASSOC);
    confere($demanda !== false, 'demanda criada');
    igual('reuniao', $demanda['canal_origem']);
    igual($reuniaoId, (int) $demanda['reuniao_id']);
    igual('Responder o ofício', $demanda['titulo']);
    igual($paraId, (int) $demanda['responsavel_id']);
    igual('2026-12-15', $demanda['prazo_data']);
    igual('entrada', $demanda['status']);
    igual($blocoId, (int) $demanda['bloco_id']);

    $stItem = db()->prepare('SELECT demanda_id FROM ata_item WHERE id = ?');
    $stItem->execute([$itemId]);
    igual($demandaId, (int) $stItem->fetchColumn());
}

function test_rf30_encerrar_exige_demanda_ou_descarte_justificado(): void
{
    $diretor = ['id' => criarUsuario('dir-rf30@teste.local', 'diretor'), 'papel' => 'diretor'];
    $reuniaoId = Services\Reunioes::criar([
        'titulo' => 'Conselho do dia',
        'data_hora' => '2026-11-29 15:00:00',
    ], $diretor, '127.0.0.1');
    $item1 = Services\Reunioes::adicionarDecisao($reuniaoId, 'Aprovar o relatório', $diretor);
    $item2 = Services\Reunioes::adicionarDecisao($reuniaoId, 'Abrir chamado jurídico', $diretor);

    $stStatus = db()->prepare('SELECT status FROM reuniao WHERE id = ?');

    $erro = '';
    try {
        Services\Reunioes::encerrar($reuniaoId, $diretor, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual(Services\Reunioes::MSG_ENCERRAR, $erro);
    $stStatus->execute([$reuniaoId]);
    igual('agendada', $stStatus->fetchColumn());

    Services\Reunioes::descartar($item1, 'Fora do escopo da diretoria', $diretor);

    $erro = '';
    try {
        Services\Reunioes::encerrar($reuniaoId, $diretor, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual(Services\Reunioes::MSG_ENCERRAR, $erro);
    $stStatus->execute([$reuniaoId]);
    igual('agendada', $stStatus->fetchColumn());

    $paraId = criarUsuario('srv-rf30@teste.local', 'servidor');
    Services\Reunioes::converter($item2, [
        'responsavel_id' => $paraId,
        'prazo_data' => '2026-12-20',
    ], $diretor, '127.0.0.1');

    Services\Reunioes::encerrar($reuniaoId, $diretor, '127.0.0.1');
    $stStatus->execute([$reuniaoId]);
    igual('realizada', $stStatus->fetchColumn());
}

function test_us052_ata_mostra_status_atual(): void
{
    $diretor = ['id' => criarUsuario('dir-us052@teste.local', 'diretor'), 'papel' => 'diretor'];
    $reuniaoId = Services\Reunioes::criar([
        'titulo' => 'Reunião do conselho',
        'data_hora' => '2026-11-29 16:00:00',
    ], $diretor, '127.0.0.1');
    $item1 = Services\Reunioes::adicionarDecisao($reuniaoId, 'Levar ao conselho', $diretor);
    $item2 = Services\Reunioes::adicionarDecisao($reuniaoId, 'Item sem efeito', $diretor);

    $paraId = criarUsuario('srv-us052@teste.local', 'servidor');
    $demandaId = Services\Reunioes::converter($item1, [
        'responsavel_id' => $paraId,
        'prazo_data' => '2026-12-10',
    ], $diretor, '127.0.0.1');

    Services\Demandas::atualizar($demandaId, ['status' => 'triagem'], $diretor, '127.0.0.1');

    Services\Reunioes::descartar($item2, 'Sem efeito', $diretor);

    $ata = Services\Reunioes::ata($reuniaoId, $diretor);
    igual($reuniaoId, $ata['id']);
    igual('Reunião do conselho', $ata['titulo']);
    igual('2026-11-29 16:00:00', $ata['data_hora']);
    igual('agendada', $ata['status']);
    igual(2, count($ata['itens']));

    $primeiro = $ata['itens'][0];
    igual($item1, $primeiro['id']);
    igual('Levar ao conselho', $primeiro['texto_decisao']);
    igual($demandaId, $primeiro['demanda_id']);
    igual('Levar ao conselho', $primeiro['demanda_titulo']);
    igual('Triagem', $primeiro['demanda_status']);
    igual(null, $primeiro['descarte_motivo']);

    $segundo = $ata['itens'][1];
    igual($item2, $segundo['id']);
    igual('', $segundo['demanda_status']);
    igual('Sem efeito', $segundo['descarte_motivo']);
    igual(null, $segundo['demanda_id']);
}

function test_us050_modo_reuniao_lista_decisoes(): void
{
    $diretorId = criarUsuario('dir-us050-http@teste.local', 'diretor');
    $diretor = ['id' => $diretorId, 'papel' => 'diretor'];
    $reuniaoId = Services\Reunioes::criar([
        'titulo' => 'Pauta de novembro',
        'data_hora' => '2026-11-29 09:00:00',
    ], $diretor, '127.0.0.1');

    Services\Reunioes::adicionarDecisao($reuniaoId, 'Segunda', $diretor);
    Services\Reunioes::adicionarDecisao($reuniaoId, 'Primeira', $diretor);

    $html = roteadorL25()->despachar(
        new Http\Requisicao('GET', '/reunioes/' . $reuniaoId, [], [], [], sessaoDe($diretorId))
    )->corpo;

    contem('Modo reunião', $html);
    contem('Segunda', $html);
    contem('Primeira', $html);
    $posSegunda = strpos($html, 'Segunda');
    $posPrimeira = strpos($html, 'Primeira');
    confere($posSegunda !== false && $posPrimeira !== false && $posSegunda < $posPrimeira, 'ordem das decisões');
    confere(!str_contains($html, 'style="'), 'CSP proíbe style inline');
}