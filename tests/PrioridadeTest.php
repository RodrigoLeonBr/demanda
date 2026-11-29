<?php
declare(strict_types=1);

function test_prioridade_alta_ordena_antes_de_sem_prioridade(): void
{
    $blocoId = criarBloco('Prio-01');
    $pdo = db();
    $pdo->prepare('INSERT INTO demanda (titulo, bloco_id, canal_origem, prazo_status, status, prioridade, data_entrada)
                   VALUES (?, ?, ?, ?, ?, ?, CURDATE())')
        ->execute(['Prio Alta', $blocoId, 'interno', 'sem_prazo', 'em_execucao', 'alta']);
    $idAlta = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO demanda (titulo, bloco_id, canal_origem, prazo_status, status, prioridade, data_entrada)
                   VALUES (?, ?, ?, ?, ?, ?, CURDATE())')
        ->execute(['Sem Prio', $blocoId, 'interno', 'sem_prazo', 'em_execucao', null]);
    $idSem = (int) $pdo->lastInsertId();

    $ordem = Services\Semaforo::ORDEM_SQL;
    $st = $pdo->query("SELECT d.id FROM demanda d WHERE d.id IN ($idAlta, $idSem) ORDER BY $ordem");
    $ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    igual([$idAlta, $idSem], $ids, 'Alta deve vir antes de sem prioridade');
}

function test_prioridade_media_entre_alta_e_baixa(): void
{
    $blocoId = criarBloco('Prio-02');
    $pdo = db();
    $idsInseridos = [];
    foreach (['baixa', 'media', 'alta'] as $prio) {
        $pdo->prepare('INSERT INTO demanda (titulo, bloco_id, canal_origem, prazo_status, status, prioridade, data_entrada)
                       VALUES (?, ?, ?, ?, ?, ?, CURDATE())')
            ->execute([$prio, $blocoId, 'interno', 'sem_prazo', 'em_execucao', $prio]);
        $idsInseridos[] = (int) $pdo->lastInsertId();
    }
    $lista = implode(',', $idsInseridos);
    $ordem = Services\Semaforo::ORDEM_SQL;
    $st = $pdo->query("SELECT d.prioridade FROM demanda d WHERE d.id IN ($lista) ORDER BY $ordem");
    $prios = $st->fetchAll(PDO::FETCH_COLUMN);
    igual(['alta', 'media', 'baixa'], $prios, 'Ordem: alta > media > baixa');
}

function test_salvar_ordem_painel_e_recuperar(): void
{
    $blocoId = criarBloco('Prio-03');
    $id1 = criarDemanda($blocoId);
    $id2 = criarDemanda($blocoId);
    $id3 = criarDemanda($blocoId);
    $usuarioId = criarUsuario('prio-ordem@test.com');
    $hoje = date('Y-m-d');
    Services\Painel::salvarOrdem($usuarioId, [$id1, $id2, $id3], $hoje);
    $st = db()->prepare('SELECT demanda_id, posicao FROM painel_ordenacao WHERE usuario_id = ? AND data_ref = ? ORDER BY posicao');
    $st->execute([$usuarioId, $hoje]);
    $resultado = $st->fetchAll(PDO::FETCH_ASSOC);
    igual(3, count($resultado), 'Deve ter 3 registros');
    igual($id1, (int) $resultado[0]['demanda_id'], 'Primeira posição = id1');
    igual(0, (int) $resultado[0]['posicao'], 'Posição 0');
}

function test_prioridade_invalida_grava_null(): void
{
    $blocoId = criarBloco('Prio-04');
    $id = criarDemanda($blocoId);
    $usuarioId = criarUsuario('prio-invalida@test.com', 'diretor');
    $usuario = ['id' => $usuarioId, 'papel' => 'diretor'];

    Services\Demandas::atualizar($id, ['prioridade' => 'invalida'], $usuario, '127.0.0.1');
    $prio = db()->query("SELECT prioridade FROM demanda WHERE id = $id")->fetchColumn();
    igual(null, $prio !== '' && $prio !== false ? $prio : null, 'Prioridade inválida deve gravar null');
}

function test_prioridade_valida_grava_corretamente(): void
{
    $blocoId = criarBloco('Prio-05');
    $id = criarDemanda($blocoId);
    $usuarioId = criarUsuario('prio-valida@test.com', 'diretor');
    $usuario = ['id' => $usuarioId, 'papel' => 'diretor'];

    Services\Demandas::atualizar($id, ['prioridade' => 'alta'], $usuario, '127.0.0.1');
    $prio = db()->query("SELECT prioridade FROM demanda WHERE id = $id")->fetchColumn();
    igual('alta', $prio, 'Prioridade alta deve ser salva');
}
