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

function test_us015_salvar_sem_mudanca_nao_gera_movimentacao(): void
{
    $bloco = criarBloco('Parada');
    $id = criarDemanda($bloco);
    $antes = (int) db()->query('SELECT COUNT(*) FROM movimentacao')->fetchColumn();
    $diretor = ['id' => criarUsuario('dir@parada.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $st = db()->prepare('SELECT titulo, canal_origem, prazo_status FROM demanda WHERE id = ?');
    $st->execute([$id]);
    $atual = $st->fetch();
    Services\Demandas::atualizar($id, [
        'titulo' => $atual['titulo'],
        'canal_origem' => $atual['canal_origem'],
        'prazo_status' => $atual['prazo_status'],
    ], $diretor, '127.0.0.1');
    $depois = (int) db()->query('SELECT COUNT(*) FROM movimentacao')->fetchColumn();
    igual($antes, $depois);
}

function test_us015_alteracao_gera_movimentacao_campo_antes_depois(): void
{
    $bloco = criarBloco('Muda');
    $id = criarDemanda($bloco);
    $diretor = ['id' => criarUsuario('dir@muda.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    Services\Demandas::atualizar($id, ['titulo' => 'Título novo'], $diretor, '127.0.0.1');
    $st = db()->prepare("SELECT valor_anterior, valor_novo FROM movimentacao WHERE entidade = 'demanda' AND entidade_id = ? AND campo = 'titulo'");
    $st->execute([$id]);
    $linha = $st->fetch();
    igual('Demanda teste', $linha['valor_anterior']);
    igual('Título novo', $linha['valor_novo']);
}

function test_us017_aguardando_exige_motivo_pessoa_data(): void
{
    $bloco = criarBloco('Aguarda');
    $id = criarDemanda($bloco);
    db()->prepare("UPDATE demanda SET status = 'em_execucao', proxima_acao = 'Agir', proxima_acao_data = CURDATE() WHERE id = ?")
        ->execute([$id]);
    $diretor = ['id' => criarUsuario('dir@agu.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $erro = '';
    try {
        Services\Demandas::atualizar($id, ['status' => 'aguardando_terceiros'], $diretor, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Aguardando terceiros exige motivo, pessoa e data de cobrança.', $erro);
}

function test_us017_arquivada_exige_motivo(): void
{
    $bloco = criarBloco('Arquivo');
    $id = criarDemanda($bloco);
    $diretor = ['id' => criarUsuario('dir@arq.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $erro = '';
    try {
        Services\Demandas::atualizar($id, ['status' => 'arquivada'], $diretor, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Arquivar exige um motivo.', $erro);
}

function test_us019_execucao_sem_proxima_acao_rejeita(): void
{
    $bloco = criarBloco('Exec');
    $id = criarDemanda($bloco);
    db()->prepare("UPDATE demanda SET status = 'triagem' WHERE id = ?")->execute([$id]);
    $diretor = ['id' => criarUsuario('dir@exe.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $erro = '';
    try {
        Services\Demandas::atualizar($id, ['status' => 'em_execucao'], $diretor, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Em execução exige a próxima ação e a data.', $erro);
}

function test_feito_definir_proximo_em_execucao(): void
{
    $bloco = criarBloco('Feito');
    $id = criarDemanda($bloco);
    db()->prepare("UPDATE demanda SET status = 'em_execucao', proxima_acao = 'Passo um', proxima_acao_data = CURDATE() WHERE id = ?")
        ->execute([$id]);
    $diretor = ['id' => criarUsuario('dir@feito.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $erro = '';
    try {
        Services\Demandas::atualizar($id, [
            'feito' => 1,
            'proxima_acao' => 'Passo um',
            'proxima_acao_data' => date('Y-m-d'),
        ], $diretor, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Defina o próximo passo, de até 30 min.', $erro);
}

function test_concluida_exige_evidencia_texto_ou_protocolo_saida(): void
{
    $bloco = criarBloco('Fim');
    $id = criarDemanda($bloco);
    db()->prepare("UPDATE demanda SET status = 'em_revisao' WHERE id = ?")->execute([$id]);
    $diretor = ['id' => criarUsuario('dir@fim.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $erro = '';
    try {
        Services\Demandas::atualizar($id, ['status' => 'concluida'], $diretor, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Concluir exige um texto de evidência ou o protocolo e a data de saída.', $erro);
    Services\Demandas::atualizar($id, [
        'status' => 'concluida',
        'evidencia_texto' => 'Resposta enviada.',
    ], $diretor, '127.0.0.1');
    $st = db()->prepare('SELECT status FROM demanda WHERE id = ?');
    $st->execute([$id]);
    igual('concluida', $st->fetchColumn());
}

function test_atualizar_rejeita_antes_da_trilha_sem_gravar(): void
{
    $bloco = criarBloco('Trilha');
    $id = criarDemanda($bloco);
    $antes = (int) db()->query('SELECT COUNT(*) FROM movimentacao')->fetchColumn();
    $diretor = ['id' => criarUsuario('dir@trilha.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    try {
        Services\Demandas::atualizar($id, [
            'titulo' => 'Novo título',
            'canal_origem' => 'canal_invalido',
        ], $diretor, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        igual('Informe a origem.', $e->getMessage());
    }
    $depois = (int) db()->query('SELECT COUNT(*) FROM movimentacao')->fetchColumn();
    igual($antes, $depois);
    $st = db()->prepare('SELECT titulo FROM demanda WHERE id = ?');
    $st->execute([$id]);
    igual('Demanda teste', $st->fetchColumn());
}

function test_atualizar_servidor_nao_edita_restrita_diretor(): void
{
    $bloco = criarBloco('Restrita edit');
    $id = criarDemanda($bloco);
    db()->prepare('UPDATE demanda SET restrita_diretor = 1 WHERE id = ?')->execute([$id]);
    $uid = criarUsuario('srv@resa.saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')
        ->execute([$uid, $bloco, 'edicao']);
    $servidor = ['id' => $uid, 'papel' => 'servidor'];
    $erro = '';
    try {
        Services\Demandas::atualizar($id, ['titulo' => 'Tentativa'], $servidor, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Sem permissão.', $erro);
    $st = db()->prepare('SELECT titulo FROM demanda WHERE id = ?');
    $st->execute([$id]);
    igual('Demanda teste', $st->fetchColumn());
}

function test_subtarefa_campos_vazios_gravam_null(): void
{
    $bloco = criarBloco('Sub vazia');
    $demanda = criarDemanda($bloco);
    $usuario = ['id' => criarUsuario('dir@subv.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $subId = Services\Subtarefas::adicionar($demanda, [
        'descricao' => 'Só descrição',
        'responsavel_id' => '',
        'prazo_data' => '',
        'esforco_min' => '',
    ], $usuario, '127.0.0.1');
    $st = db()->prepare('SELECT responsavel_id, prazo_data, esforco_min FROM subtarefa WHERE id = ?');
    $st->execute([$subId]);
    $linha = $st->fetch();
    igual(null, $linha['responsavel_id']);
    igual(null, $linha['prazo_data']);
    igual(null, $linha['esforco_min']);
}

function test_us022_restrita_some_para_servidor_lista_busca_url(): void
{
    $bloco = criarBloco('Restrita');
    $id = criarDemanda($bloco);
    db()->prepare('UPDATE demanda SET restrita_diretor = 1, protocolo = ? WHERE id = ?')
        ->execute(['99.1/2026', $id]);
    $uid = criarUsuario('srv@res.saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')
        ->execute([$uid, $bloco, 'edicao']);
    $servidor = ['id' => $uid, 'papel' => 'servidor'];
    $lista = Services\Demandas::listar($servidor, []);
    $ids = array_map(static fn (array $linha): int => (int) $linha['id'], $lista);
    confere(!in_array($id, $ids, true), 'lista');
    $busca = Services\Demandas::buscar('9912026', $servidor);
    $idsBusca = array_map(static fn (array $linha): int => (int) $linha['id'], $busca);
    confere(!in_array($id, $idsBusca, true), 'busca');
    igual(null, Services\Demandas::porId($id, $servidor, '127.0.0.1'));
}

function test_us018_subtarefa_concluida_grava_data(): void
{
    $bloco = criarBloco('Sub');
    $demanda = criarDemanda($bloco);
    $uid = criarUsuario('dir@sub.saudeamericana.com.br', 'diretor');
    $usuario = ['id' => $uid, 'papel' => 'diretor'];
    $sub = Services\Subtarefas::adicionar($demanda, [
        'descricao' => 'Montar a planilha',
        'esforco_min' => 30,
    ], $usuario, '127.0.0.1');
    Services\Subtarefas::concluir($sub, $usuario, '127.0.0.1');
    $st = db()->prepare('SELECT status, concluida_em FROM subtarefa WHERE id = ?');
    $st->execute([$sub]);
    $linha = $st->fetch();
    igual('concluida', $linha['status']);
    confere($linha['concluida_em'] !== null, 'data gravada');
}

function test_us012_lista_filtra_origem(): void
{
    $bloco = criarBloco('Filtro');
    $email = criarDemanda($bloco);
    db()->prepare("UPDATE demanda SET canal_origem = 'email' WHERE id = ?")->execute([$email]);
    $interno = criarDemanda($bloco);
    $uid = criarUsuario('srv@filtro.saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')
        ->execute([$uid, $bloco, 'leitura']);
    $linhas = Services\Demandas::listar(
        ['id' => $uid, 'papel' => 'servidor'],
        ['canal_origem' => 'email']
    );
    $ids = array_map(static fn (array $linha): int => (int) $linha['id'], $linhas);
    confere(in_array($email, $ids, true), 'e-mail entra');
    confere(!in_array($interno, $ids, true), 'interno fica de fora');
}

function test_us018_concluir_com_pendentes_avisa(): void
{
    $bloco = criarBloco('Pend');
    $demanda = criarDemanda($bloco);
    db()->prepare("UPDATE demanda SET status = 'em_revisao' WHERE id = ?")->execute([$demanda]);
    $usuario = ['id' => criarUsuario('dir@pend.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    Services\Subtarefas::adicionar($demanda, ['descricao' => 'Ainda falta'], $usuario, '127.0.0.1');
    $r = Services\Demandas::atualizar($demanda, [
        'status' => 'concluida',
        'evidencia_texto' => 'Enviado.',
    ], $usuario, '127.0.0.1');
    contem('Há subtarefas pendentes.', (string) $r['aviso']);
    $st = db()->prepare('SELECT status FROM demanda WHERE id = ?');
    $st->execute([$demanda]);
    igual('concluida', $st->fetchColumn());
}

function test_us011_formulario_mostra_quatro_campos(): void
{
    $id = criarUsuario('dir@form.saudeamericana.com.br', 'diretor');
    $html = (new Http\Roteador(require RAIZ . '/app/rotas.php'))->despachar(
        new Http\Requisicao('GET', '/demandas/nova', [], [], [], sessaoDe($id))
    )->corpo;
    contem('>Título', $html);
    contem('>Origem', $html);
    contem('Próxima ação (até 30 min)', $html);
    contem('Registrar demanda', $html);
    contem('Mais campos', $html);
    confere(!str_contains($html, 'style="'), 'sem style inline');
    contem('/assets/js/captura.js', $html);
}

function test_us021_tres_caracteres_sugerem_pessoa(): void
{
    $diretor = criarUsuario('dir@sug.saudeamericana.com.br', 'diretor');
    Services\Pessoas::criar(['nome' => 'Hospital Municipal', 'tipo' => 'externo'], $diretor, '127.0.0.1');
    igual([], Services\Pessoas::sugerir('Ho'));
    $sugestoes = Services\Pessoas::sugerir('Hos');
    contem('Hospital Municipal', $sugestoes[0]['nome'] ?? '');
}

function test_us038_contadores_batem_com_filtro(): void
{
    $bloco = criarBloco('Abas contagem');
    $uid = criarUsuario('srv@abas.saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')
        ->execute([$uid, $bloco, 'edicao']);
    $servidor = ['id' => $uid, 'papel' => 'servidor'];

    $entrada = criarDemanda($bloco, null, 'entrada');
    $triagem = criarDemanda($bloco, null, 'triagem');
    $execucao = criarDemanda($bloco, null, 'em_execucao');
    $aguardando = criarDemanda($bloco, null, 'aguardando_terceiros');
    criarDemanda($bloco, null, 'concluida');

    $dezDias = (new \DateTimeImmutable('now', new \DateTimeZone('America/Sao_Paulo')))
        ->modify('-10 days')
        ->format('Y-m-d H:i:s');
    db()->prepare('UPDATE demanda SET ultima_movimentacao_em = ? WHERE id = ?')
        ->execute([$dezDias, $execucao]);

    $c = Services\Demandas::contadores($servidor);
    igual(4, $c['abertas']);
    igual(2, $c['entrada']);
    igual(1, $c['execucao']);
    igual(1, $c['aguardando']);
    igual(1, $c['travadas']);

    $linhas = Services\Demandas::listar($servidor, ['aba' => 'execucao']);
    $ids = array_map(static fn (array $linha): int => (int) $linha['id'], $linhas);
    confere($ids === [$execucao], 'aba execucao só a demanda em execução');
    confere(!in_array($entrada, $ids, true) && !in_array($triagem, $ids, true), 'entrada e triagem fora');
}

function test_us038_bloco_vazio_zero(): void
{
    $bloco = criarBloco('Bloco vazio abas');
    $uid = criarUsuario('srv@vazio-abas.saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')
        ->execute([$uid, $bloco, 'edicao']);
    $servidor = ['id' => $uid, 'papel' => 'servidor'];

    $c = Services\Demandas::contadores($servidor);
    igual(0, $c['abertas']);
    igual(0, $c['entrada']);
    igual(0, $c['execucao']);
    igual(0, $c['aguardando']);
    igual(0, $c['travadas']);

    igual([], Services\Demandas::listar($servidor, ['aba' => 'abertas']));
}

function test_us041_busca_titulo_protocolo_solicitante(): void
{
    $bloco = criarBloco('Busca US-041');
    $uid = criarUsuario('srv@busca-us041.saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')
        ->execute([$uid, $bloco, 'edicao']);
    $srv = ['id' => $uid, 'papel' => 'servidor'];

    db()->prepare('INSERT INTO pessoa_orgao (nome, tipo, ativo) VALUES (?,?,1)')
        ->execute(['Câmara Municipal', 'externo']);
    $pessoaId = (int) db()->lastInsertId();

    $idA = criarDemanda($bloco, null, 'entrada');
    db()->prepare('UPDATE demanda SET titulo = ? WHERE id = ?')->execute(['Ofício da ponte', $idA]);

    $idB = criarDemanda($bloco, null, 'entrada');
    db()->prepare('UPDATE demanda SET titulo = ?, protocolo = ? WHERE id = ?')
        ->execute(['Outra coisa', '12.345/2026', $idB]);

    $idC = criarDemanda($bloco, $pessoaId, 'entrada');
    db()->prepare('UPDATE demanda SET titulo = ? WHERE id = ?')->execute(['Terceira', $idC]);

    $criados = [$idA, $idB, $idC];
    $sóCriados = static function (array $lista) use ($criados): array {
        return array_values(array_filter(
            $lista,
            static fn (array $linha): bool => in_array((int) $linha['id'], $criados, true)
        ));
    };

    $linhas = $sóCriados(Services\Demandas::listar($srv, ['q' => 'Ofí']));
    confere(count($linhas) === 1 && (int) $linhas[0]['id'] === $idA, 'Ofí retorna só A');

    $linhas = $sóCriados(Services\Demandas::listar($srv, ['q' => '12345']));
    confere(count($linhas) === 1 && (int) $linhas[0]['id'] === $idB, '12345 retorna só B');

    $linhas = $sóCriados(Services\Demandas::listar($srv, ['q' => 'Câmara']));
    confere(count($linhas) === 1 && (int) $linhas[0]['id'] === $idC, 'Câmara retorna só C');

    $linhas = $sóCriados(Services\Demandas::listar($srv, ['q' => 'ab']));
    confere(count($linhas) === 3, 'ab não filtra: três demandas criadas');
}

function test_us042_visao_salva_reaplica(): void
{
    $bloco = criarBloco('Visão US-042');
    $uid = criarUsuario('srv@visao-us042.saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')
        ->execute([$uid, $bloco, 'edicao']);
    $servidor = ['id' => $uid, 'papel' => 'servidor'];

    $idExec = criarDemanda($bloco, null, 'em_execucao');
    db()->prepare('UPDATE demanda SET titulo = ? WHERE id = ?')->execute(['Na execução', $idExec]);
    $idEnt = criarDemanda($bloco, null, 'entrada');
    db()->prepare('UPDATE demanda SET titulo = ? WHERE id = ?')->execute(['Na entrada', $idEnt]);

    $visaoId = Services\Demandas::salvarVisao($servidor, 'Execução', ['aba' => 'execucao']);
    confere($visaoId > 0, 'visão gravada com id');

    $visoes = Services\Demandas::visoes($servidor);
    confere(count($visoes) === 1, 'uma visão');
    igual('Execução', $visoes[0]['nome']);
    igual('execucao', $visoes[0]['filtros']['aba'] ?? null);

    $linhas = Services\Demandas::listar($servidor, $visoes[0]['filtros']);
    confere(count($linhas) === 1 && (int) $linhas[0]['id'] === $idExec, 'filtro da visão só em execução');
    confere(!in_array($idEnt, array_map(static fn (array $l): int => (int) $l['id'], $linhas), true), 'entrada fora');

    $nomeVazio = false;
    try {
        Services\Demandas::salvarVisao($servidor, '   ', ['aba' => 'entrada']);
    } catch (InvalidArgumentException $e) {
        $nomeVazio = $e->getMessage() === 'Dê um nome à visão.';
    }
    confere($nomeVazio, 'nome em branco rejeitado');

    $uidConsulta = criarUsuario('consulta-visao-us042@saudeamericana.com.br', 'consulta');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')
        ->execute([$uidConsulta, $bloco, 'edicao']);
    $consulta = ['id' => $uidConsulta, 'papel' => 'consulta'];

    $consultaBloqueada = false;
    try {
        Services\Demandas::salvarVisao($consulta, 'Leitura', ['aba' => 'abertas']);
    } catch (RuntimeException $e) {
        $consultaBloqueada = $e->getMessage() === 'Consulta não grava visão.';
    }
    confere($consultaBloqueada, 'consulta não grava');

    $st = db()->prepare('SELECT COUNT(*) FROM visao_salva WHERE usuario_id = ?');
    $st->execute([$uidConsulta]);
    igual(0, (int) $st->fetchColumn(), 'consulta sem linha em visao_salva');
}

function test_us044_csv_igual_a_lista_e_utf8(): void
{
    $bloco = criarBloco('CSV US-044');
    $uid = criarUsuario('srv@csv-us044.saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')
        ->execute([$uid, $bloco, 'edicao']);
    $srv = ['id' => $uid, 'papel' => 'servidor'];

    $id = criarDemanda($bloco, null, 'entrada');
    db()->prepare('UPDATE demanda SET titulo = ?, protocolo = ? WHERE id = ?')
        ->execute(['Ação da ponte', '12.345/2026', $id]);

    $csv = Services\Demandas::csv($srv, []);

    confere(str_starts_with($csv, "\xEF\xBB\xBF"), 'BOM UTF-8');
    $corpo = substr($csv, 3);
    confere(str_contains($corpo, "Título;Protocolo;Bloco;Status;Prazo;Responsável"), 'cabeçalho');
    confere(str_contains($corpo, 'Ação da ponte'), 'título com acentos');

    $st = db()->prepare('SELECT prazo_status, prazo_data FROM demanda WHERE id = ?');
    $st->execute([$id]);
    $row = $st->fetch(\PDO::FETCH_ASSOC);
    $rotuloPrazo = Services\Prazo::rotulo((string) $row['prazo_status'], $row['prazo_data'] !== null ? (string) $row['prazo_data'] : null);
    confere(str_contains($corpo, $rotuloPrazo), 'rótulo de prazo');

    $linhasCsv = preg_split('/\r\n|\r|\n/', $corpo);
    if ($linhasCsv !== [] && end($linhasCsv) === '') {
        array_pop($linhasCsv);
    }
    $numDados = count($linhasCsv) - 1;
    confere($numDados === count(Services\Demandas::listar($srv, [])), 'mesma quantidade de linhas');

    $resp = roteadorL25()->despachar(
        new Http\Requisicao('GET', '/demandas.csv', [], [], [], sessaoDe($uid))
    );
    confere($resp->status === 200, 'HTTP 200');
    confere(str_contains($resp->corpo, 'Ação da ponte'), 'corpo HTTP com título');
}

function test_us038_lista_mostra_abas_e_csv(): void
{
    $dirId = criarUsuario('abas-csv@us038.saudeamericana.com.br', 'diretor');
    $bloco = criarBloco('US-038 abas');
    criarDemanda($bloco, null, 'entrada');

    $html = roteadorL25()->despachar(
        new Http\Requisicao('GET', '/demandas', [], [], [], sessaoDe($dirId))
    )->corpo;

    contem('Abertas', $html);
    contem('Exportar CSV', $html);
    contem('class="chips abas-status"', $html);
    contem('class="tabela tabela-cartoes"', $html);
}

function test_lista_oculta_concluidas_salvo_pedido(): void
{
    $bloco = criarBloco('Concluidas filtro');
    $uid = criarUsuario('srv@concluidas-filtro.saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')
        ->execute([$uid, $bloco, 'leitura']);
    $srv = ['id' => $uid, 'papel' => 'servidor'];

    $aberta = criarDemanda($bloco, null, 'triagem');
    db()->prepare('UPDATE demanda SET titulo = ? WHERE id = ?')->execute(['Relatório em triagem', $aberta]);
    $arquivada = criarDemanda($bloco, null, 'arquivada');
    db()->prepare('UPDATE demanda SET titulo = ? WHERE id = ?')->execute(['Peça arquivada', $arquivada]);
    $concluida = criarDemanda($bloco, null, 'concluida');
    db()->prepare('UPDATE demanda SET titulo = ? WHERE id = ?')->execute(['Ofício concluído', $concluida]);

    $ids = static function (array $linhas): array {
        return array_map(static fn (array $l): int => (int) $l['id'], $linhas);
    };

    $sem = $ids(Services\Demandas::listar($srv, ['ocultar_concluidas' => true]));
    confere(in_array($aberta, $sem, true), 'triagem permanece');
    confere(in_array($arquivada, $sem, true), 'arquivada permanece');
    confere(!in_array($concluida, $sem, true), 'concluída fica de fora');

    $com = $ids(Services\Demandas::listar($srv, []));
    confere(in_array($concluida, $com, true), 'sem o filtro a concluída entra');

    $html = roteadorL25()->despachar(
        new Http\Requisicao('GET', '/demandas', [], [], [], sessaoDe($uid))
    )->corpo;
    contem('Relatório em triagem', $html);
    contem('Peça arquivada', $html);
    contem('name="origem"', $html);
    contem('id="filtro-concluidas" type="checkbox" name="concluidas" value="1"', $html);
    contem('Mostrar concluídas', $html);
    confere(!str_contains($html, 'id="filtro-concluidas" type="checkbox" name="concluidas" value="1" checked'), 'caixa desmarcada por padrão');
    confere(!str_contains($html, 'Ofício concluído'), 'página oculta a concluída');

    $htmlMostra = roteadorL25()->despachar(
        new Http\Requisicao('GET', '/demandas', ['concluidas' => '1'], [], [], sessaoDe($uid))
    )->corpo;
    contem('Ofício concluído', $htmlMostra);
    contem('id="filtro-concluidas" type="checkbox" name="concluidas" value="1" checked', $htmlMostra);
}
