<?php
declare(strict_types=1);

function postEdicao(string $caminho, int $usuarioId, array $corpo): Http\Resposta
{
    return (new Http\Roteador(require RAIZ . '/app/rotas.php'))->despachar(new Http\Requisicao(
        'POST',
        $caminho,
        [],
        $corpo + ['_csrf' => 'teste'],
        ['REMOTE_ADDR' => '127.0.0.1'],
        sessaoDe($usuarioId)
    ));
}

function test_edicao_grava_tipo_solicitante_e_responsavel_com_movimentacao(): void
{
    // Dado uma demanda sem tipo, solicitante e responsável
    $dir = ['id' => criarUsuario('ed1@edicao.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $id = criarDemanda(criarBloco('Edição 1'));
    $pessoa = Services\Pessoas::criar(['nome' => 'Câmara Edição', 'tipo' => 'externo'], (int) $dir['id'], '127.0.0.1');
    $tipo = (int) db()->query('SELECT id FROM tipo_demanda LIMIT 1')->fetchColumn();
    // Quando o Diretor salva os três campos
    Services\Demandas::atualizar($id, [
        'tipo_id' => (string) $tipo,
        'solicitante_id' => (string) $pessoa,
        'responsavel_id' => (string) $dir['id'],
    ], $dir, '127.0.0.1');
    // Então a demanda grava e cada campo vira uma linha de movimentação
    $d = db()->query('SELECT tipo_id, solicitante_id, responsavel_id FROM demanda WHERE id = ' . $id)->fetch();
    igual([$tipo, $pessoa, (int) $dir['id']], [(int) $d['tipo_id'], (int) $d['solicitante_id'], (int) $d['responsavel_id']]);
    $st = db()->prepare("SELECT campo FROM movimentacao WHERE entidade = 'demanda' AND entidade_id = ? ORDER BY campo");
    $st->execute([$id]);
    igual(['responsavel_id', 'solicitante_id', 'tipo_id'], $st->fetchAll(PDO::FETCH_COLUMN));
}

function test_edicao_recusa_titulo_vazio_e_responsavel_inexistente(): void
{
    $dir = ['id' => criarUsuario('ed2@edicao.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $id = criarDemanda(criarBloco('Edição 2'));
    foreach ([['titulo' => '  '], ['responsavel_id' => '999999'], ['tipo_id' => '999999'], ['solicitante_id' => '999999']] as $entrada) {
        $falhou = false;
        try {
            Services\Demandas::atualizar($id, $entrada, $dir, '127.0.0.1');
        } catch (InvalidArgumentException) {
            $falhou = true;
        }
        confere($falhou, 'recusou ' . json_encode($entrada));
    }
}

function test_edicao_tela_tem_salvar_e_campos_preenchidos(): void
{
    $dir = criarUsuario('ed3@edicao.saudeamericana.com.br', 'diretor');
    $id = criarDemanda(criarBloco('Edição 3'));
    $html = htmlL25('/demandas/' . $id . '/editar', $dir);
    contem('Salvar alterações', $html);
    contem('value="Demanda teste"', $html);
    contem('name="responsavel_id"', $html);
    contem('name="restrita_diretor"', $html);
    // o detalhe leva até a edição
    contem('href="/demandas/' . $id . '/editar"', htmlL25('/demandas/' . $id, $dir));
}

function test_edicao_consulta_e_bloco_alheio_nao_editam(): void
{
    $bloco = criarBloco('Edição 4');
    $id = criarDemanda($bloco);
    $consulta = criarUsuario('ed4@edicao.saudeamericana.com.br', 'consulta');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')->execute([$consulta, $bloco, 'leitura']);
    $servidor = criarUsuario('ed5@edicao.saudeamericana.com.br', 'servidor');
    igual(403, postEdicao('/demandas/' . $id . '/editar', $consulta, ['titulo' => 'X'])->status);
    $r = postEdicao('/demandas/' . $id . '/editar', $servidor, ['titulo' => 'X']);
    confere($r->status === 403 || str_contains((string) ($r->cabecalhos['Location'] ?? ''), 'erro='), 'servidor sem bloco não edita');
    igual('Demanda teste', db()->query('SELECT titulo FROM demanda WHERE id = ' . $id)->fetchColumn());
}

function test_edicao_post_salva_e_volta_ao_detalhe(): void
{
    $dir = criarUsuario('ed6@edicao.saudeamericana.com.br', 'diretor');
    $id = criarDemanda(criarBloco('Edição 6'));
    $r = postEdicao('/demandas/' . $id . '/editar', $dir, [
        'titulo' => 'Título editado', 'canal_origem' => 'email', 'prazo_status' => 'definido', 'prazo_data' => '2030-01-15',
        'restrita_diretor' => '0', 'descricao' => 'Texto',
    ]);
    igual(302, $r->status);
    igual('/demandas/' . $id, $r->cabecalhos['Location'] ?? '');
    $d = db()->query('SELECT titulo, canal_origem, prazo_data, descricao FROM demanda WHERE id = ' . $id)->fetch();
    igual(['Título editado', 'email', '2030-01-15', 'Texto'], [$d['titulo'], $d['canal_origem'], $d['prazo_data'], $d['descricao']]);
}

function test_edicao_erro_mostra_formulario_com_o_que_foi_digitado(): void
{
    $dir = criarUsuario('ed7@edicao.saudeamericana.com.br', 'diretor');
    $id = criarDemanda(criarBloco('Edição 7'));
    $r = postEdicao('/demandas/' . $id . '/editar', $dir, [
        'titulo' => 'Novo título', 'canal_origem' => 'interno', 'prazo_status' => 'definido', 'prazo_data' => '',
    ]);
    igual(422, $r->status);
    contem(Services\Demandas::MSG_PRAZO_DATA, $r->corpo);
    contem('value="Novo título"', $r->corpo);
}

function test_subtarefa_cancelada_some_da_lista_e_registra(): void
{
    $dir = ['id' => criarUsuario('ed8@edicao.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $id = criarDemanda(criarBloco('Edição 8'));
    $sub = Services\Subtarefas::adicionar($id, ['descricao' => 'Passo que sobra'], $dir, '127.0.0.1');
    $r = postEdicao('/demandas/' . $id . '/subtarefas/' . $sub . '/cancelar', (int) $dir['id'], []);
    igual(302, $r->status);
    igual('cancelada', db()->query('SELECT status FROM subtarefa WHERE id = ' . $sub)->fetchColumn());
    $html = htmlL25('/demandas/' . $id, (int) $dir['id']);
    confere(!str_contains($html, '>Passo que sobra<'), 'cancelada não aparece');
    contem('Subtarefa: Pendente → Cancelada', $html);
}

function test_lista_aba_ativa_marca_page_e_exportar_no_cabecalho(): void
{
    $dir = criarUsuario('ed9@edicao.saudeamericana.com.br', 'diretor');
    $bloco = criarBloco('Aba HTTP');
    $execucao = criarDemanda($bloco, null, 'em_execucao');
    db()->prepare('UPDATE demanda SET titulo = ? WHERE id = ?')->execute(['Peça em execução', $execucao]);
    $triagem = criarDemanda($bloco, null, 'triagem');
    db()->prepare('UPDATE demanda SET titulo = ? WHERE id = ?')->execute(['Peça em triagem', $triagem]);

    $html = roteadorL25()->despachar(new Http\Requisicao('GET', '/demandas', ['aba' => 'execucao'], [], [], sessaoDe($dir)))->corpo;
    contem('href="' . BASE . '/demandas?aba=execucao" aria-current="page"', $html);
    contem('href="' . BASE . '/demandas?aba=entrada"', $html);
    contem('Peça em execução', $html);
    confere(!str_contains($html, 'Peça em triagem'), 'aba execução tira a triagem da lista');
    // Exportar fica no cabeçalho, antes da busca
    confere(strpos($html, 'Exportar CSV') < strpos($html, 'id="busca-lista"'), 'exportar antes da busca');
}
