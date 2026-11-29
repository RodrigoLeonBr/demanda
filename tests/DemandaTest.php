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

function test_us011_captura_cria_em_entrada(): void
{
    $diretor = ['id' => criarUsuario('dir@cap.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $r = Services\Demandas::criar([
        'titulo' => 'Fila de exames',
        'canal_origem' => 'interno',
        'prazo_status' => 'a_definir',
        'proxima_acao' => 'Pedir o relatório',
    ], $diretor, '127.0.0.1');
    $st = db()->prepare('SELECT status, prazo_status FROM demanda WHERE id = ?');
    $st->execute([$r['id']]);
    $linha = $st->fetch();
    igual('entrada', $linha['status']);
    igual('a_definir', $linha['prazo_status']);
}

function test_us011_sem_bloco_vai_para_a_classificar(): void
{
    $diretor = ['id' => criarUsuario('dir@class.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $idBloco = (int) db()->query("SELECT id FROM bloco WHERE nome = 'A classificar'")->fetchColumn();
    $r = Services\Demandas::criar([
        'titulo' => 'Sem bloco',
        'canal_origem' => 'outro',
        'prazo_status' => 'sem_prazo',
    ], $diretor, '127.0.0.1');
    $st = db()->prepare('SELECT bloco_id FROM demanda WHERE id = ?');
    $st->execute([$r['id']]);
    igual($idBloco, (int) $st->fetchColumn());
}

function test_us011_servidor_com_um_bloco_preenche(): void
{
    $bloco = criarBloco('Único do servidor');
    $uid = criarUsuario('srv@um.saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')
        ->execute([$uid, $bloco, 'edicao']);
    $r = Services\Demandas::criar([
        'titulo' => 'Do servidor',
        'canal_origem' => 'interno',
        'prazo_status' => 'sem_prazo',
    ], ['id' => $uid, 'papel' => 'servidor'], '127.0.0.1');
    $st = db()->prepare('SELECT bloco_id FROM demanda WHERE id = ?');
    $st->execute([$r['id']]);
    igual($bloco, (int) $st->fetchColumn());
}

function test_us012_sem_origem_rejeita(): void
{
    $diretor = ['id' => criarUsuario('dir@ori.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $erro = '';
    try {
        Services\Demandas::criar([
            'titulo' => 'Sem origem',
            'prazo_status' => 'sem_prazo',
        ], $diretor, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Informe a origem.', $erro);
}

function test_us012_sete_origens(): void
{
    igual(
        ['1doc', 'email', 'whatsapp', 'presencial', 'reuniao', 'interno', 'outro'],
        Services\Demandas::codigosOrigem()
    );
}

function test_us013_busca_protocolo_com_ou_sem_pontuacao(): void
{
    $diretor = ['id' => criarUsuario('dir@proto.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $r = Services\Demandas::criar([
        'titulo' => 'Com protocolo',
        'canal_origem' => '1doc',
        'referencia_origem' => '18.442/2026',
        'prazo_status' => 'sem_prazo',
    ], $diretor, '127.0.0.1');
    $achou = Services\Demandas::buscar('184422026', $diretor);
    $ids = array_map(static fn (array $linha): int => (int) $linha['id'], $achou);
    confere(in_array($r['id'], $ids, true), 'dígitos encontram o protocolo');
}

function test_us014_protocolo_repetido_avisa_e_permite(): void
{
    $bloco = criarBloco('Protocolo');
    criarDemanda($bloco);
    $id = (int) db()->query('SELECT id FROM demanda ORDER BY id DESC LIMIT 1')->fetchColumn();
    db()->prepare('UPDATE demanda SET protocolo = ? WHERE id = ?')->execute(['18.442/2026', $id]);
    $diretor = ['id' => criarUsuario('dir@dup.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $primeira = Services\Demandas::criar([
        'titulo' => 'Repetida',
        'canal_origem' => '1doc',
        'referencia_origem' => '18.442/2026',
        'prazo_status' => 'sem_prazo',
        'bloco_id' => $bloco,
    ], $diretor, '127.0.0.1');
    igual(null, $primeira['id']);
    contem('Já existe uma demanda com este protocolo.', (string) $primeira['aviso']);
    $segunda = Services\Demandas::criar([
        'titulo' => 'Repetida',
        'canal_origem' => '1doc',
        'referencia_origem' => '18.442/2026',
        'prazo_status' => 'sem_prazo',
        'bloco_id' => $bloco,
        'confirmar_duplicidade' => 1,
    ], $diretor, '127.0.0.1');
    confere($segunda['id'] !== null && $segunda['id'] !== $id, 'a segunda grava');
}

function test_us045_esforco_maior_60_exige_proxima_acao(): void
{
    $diretor = ['id' => criarUsuario('dir@esf.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $erro = '';
    try {
        Services\Demandas::criar([
            'titulo' => 'Longa',
            'canal_origem' => 'interno',
            'prazo_status' => 'sem_prazo',
            'esforco_estimado_min' => 90,
        ], $diretor, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Acima de 60 min, informe uma próxima ação de até 30 min.', $erro);
    $ok = Services\Demandas::criar([
        'titulo' => 'Curta',
        'canal_origem' => 'interno',
        'prazo_status' => 'sem_prazo',
        'esforco_estimado_min' => 30,
    ], $diretor, '127.0.0.1');
    confere($ok['id'] !== null, 'até 60 não exige a ação');
}