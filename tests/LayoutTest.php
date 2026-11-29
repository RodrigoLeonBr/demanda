<?php
declare(strict_types=1);

function roteadorL25(): Http\Roteador
{
    return new Http\Roteador(require RAIZ . '/app/rotas.php');
}

function htmlL25(string $caminho, int $usuarioId): string
{
    return roteadorL25()->despachar(new Http\Requisicao('GET', $caminho, [], [], [], sessaoDe($usuarioId)))->corpo;
}

function test_l25_prazo_rotulo_tres_estados(): void
{
    igual('01/12/2026', Services\Prazo::rotulo('definido', '2026-12-01'));
    igual('Sem prazo', Services\Prazo::rotulo('sem_prazo', null));
    igual('A definir', Services\Prazo::rotulo('a_definir', null));
    igual('Data definida', Services\Prazo::rotulo('definido', null));
}

function test_l25_rotulos_centralizados(): void
{
    igual(Services\Demandas::codigosOrigem(), array_keys(Services\Demandas::ROTULOS_ORIGEM));
    igual('1DOC', Services\Demandas::ROTULOS_ORIGEM['1doc']);
    igual('Em execução', Services\StatusDemanda::ROTULOS['em_execucao']);
    igual('bloco-3', Services\Blocos::classePaleta(3));
    igual('bloco-3', Services\Blocos::classePaleta('3'));
    igual('bloco-0', Services\Blocos::classePaleta(null));
    igual('bloco-0', Services\Blocos::classePaleta(13));
    igual('Diretor', Services\Usuarios::ROTULOS_PAPEL['diretor']);
    igual(array_keys(require RAIZ . '/app/config/status_demanda.php'), array_keys(Services\StatusDemanda::ROTULOS));
}

function test_l25_usuarios_ativos_para_selecao(): void
{
    $ativo = criarUsuario('ativo@l25.saudeamericana.com.br', 'servidor');
    $inativo = criarUsuario('inativo@l25.saudeamericana.com.br', 'servidor', 'senha1234abcd', 0);
    $ids = array_map('intval', array_column(Services\Usuarios::ativos(), 'id'));
    confere(in_array($ativo, $ids, true), 'ativo aparece');
    confere(!in_array($inativo, $ids, true), 'inativo some');
}

function test_l25_css_controles_base(): void
{
    $css = (string) file_get_contents(RAIZ . '/public/assets/css/app.css');
    contem('[hidden] { display: none !important; }', $css);
    contem('.campo input:not([type="radio"]):not([type="checkbox"])', $css);
    contem('.botao:disabled', $css);
    contem('.botao-perigo', $css);
    contem('.segmentado', $css);
    confere(!str_contains($css, '.campo input, .campo select { width: 100%'), 'regra antiga que esticava radio');
}

function test_l25_topo_do_celular_tem_admin_e_sair(): void
{
    $id = criarUsuario('topo@l25.saudeamericana.com.br', 'diretor');
    $html = htmlL25('/', $id);
    contem('<header class="topo">', $html);
    igual(2, substr_count($html, 'action="/sair"'));
    igual(2, substr_count($html, 'href="/admin"'));
    contem('viewport-fit=cover', $html);
    contem('/assets/js/confirmar.js', $html);
}

function test_l25_topo_sem_admin_para_servidor(): void
{
    $id = criarUsuario('topo2@l25.saudeamericana.com.br', 'servidor');
    igual(0, substr_count(htmlL25('/', $id), 'href="/admin"'));
}

function test_l25_deleguei_e_recebi_existem(): void
{
    $id = criarUsuario('breve@l25.saudeamericana.com.br', 'servidor');
    $deleguei = roteadorL25()->despachar(new Http\Requisicao('GET', '/deleguei', [], [], [], sessaoDe($id)));
    igual(200, $deleguei->status);
    contem('aria-current="page"', $deleguei->corpo);
    contem('Cobrar hoje', $deleguei->corpo);
    $recebi = roteadorL25()->despachar(new Http\Requisicao('GET', '/recebi', [], [], [], sessaoDe($id)));
    igual(200, $recebi->status);
    contem('aria-current="page"', $recebi->corpo);
    contem('<h1>Recebi</h1>', $recebi->corpo);
}

function test_l25_captura_tela_cheia_com_registrar_fixo(): void
{
    $id = criarUsuario('cheia@l25.saudeamericana.com.br', 'diretor');
    $html = htmlL25('/demandas/nova', $id);
    contem('class="fechar"', $html);
    contem('class="segmentado"', $html);
    contem('class="barra-registrar"', $html);
    confere(preg_match('#<select[^>]*name="bloco_id"[^>]*>(.*?)</select>#s', $html, $m) === 1, 'select de bloco existe');
    igual(1, substr_count($m[1], 'A classificar'));
    confere(!str_contains($html, 'Na triagem'), 'opção duplicada removida');
    contem('class="opcao-linha"><input type="checkbox" name="restrita_diretor"', $html);
}

function test_l25_css_chaves_balanceadas(): void
{
    $css = preg_replace('#/\*.*?\*/#s', '', (string) file_get_contents(RAIZ . '/public/assets/css/app.css'));
    $prof = 0;
    $min = 0;
    foreach (str_split($css) as $c) {
        $prof += $c === '{' ? 1 : ($c === '}' ? -1 : 0);
        $min = min($min, $prof);
    }
    confere($min >= 0, 'chave } sem abertura');
    igual(0, $prof, 'chaves balanceadas');
}

function test_l25_lista_em_tabela_com_prazo_bloco_e_responsavel(): void
{
    $dir = criarUsuario('lista@l25.saudeamericana.com.br', 'diretor');
    $bloco = criarBloco('Lista L25');
    db()->prepare(
        'INSERT INTO demanda (titulo, bloco_id, canal_origem, status, prazo_status, prazo_data, responsavel_id, protocolo, data_entrada)
         VALUES (?,?,?,?,?,?,?,?,CURDATE())'
    )->execute(['Ofício L25', $bloco, '1doc', 'entrada', 'definido', '2030-12-01', $dir, '2026.000.555-1']);
    $html = htmlL25('/demandas', $dir);
    contem('class="tabela tabela-cartoes"', $html);
    contem('data-rotulo="Prazo"', $html);
    contem('>01/12/2030<', $html);
    contem('2026.000.555-1', $html);
    contem('data-rotulo="Responsável">Teste<', $html);
    contem('class="form-filtros"', $html);
    confere(!str_contains($html, 'lista-demandas'), 'lista antiga removida');
}

function test_l25_lista_vazia_orienta(): void
{
    $srv = criarUsuario('vazia@l25.saudeamericana.com.br', 'servidor');
    contem('Nenhuma demanda encontrada', htmlL25('/demandas', $srv));
}

function test_l25_listar_e_porid_trazem_responsavel(): void
{
    $dir = criarUsuario('resp@l25.saudeamericana.com.br', 'diretor');
    $bloco = criarBloco('Resp L25');
    db()->prepare('INSERT INTO demanda (titulo, bloco_id, canal_origem, status, responsavel_id, data_entrada) VALUES (?,?,?,?,?,CURDATE())')
        ->execute(['Resp L25', $bloco, 'interno', 'entrada', $dir]);
    $id = (int) db()->lastInsertId();
    $usuario = ['id' => $dir, 'papel' => 'diretor'];
    $linhas = array_values(array_filter(Services\Demandas::listar($usuario, []), fn ($l) => (int) $l['id'] === $id));
    igual('Teste', $linhas[0]['responsavel_nome'] ?? null);
    igual('Teste', Services\Demandas::porId($id, $usuario, '127.0.0.1')['responsavel_nome'] ?? null);
}

function test_l25_detalhe_mostra_cabecalho_da_demanda(): void
{
    $dir = criarUsuario('det@l25.saudeamericana.com.br', 'diretor');
    $bloco = criarBloco('Detalhe L25');
    $pessoa = Services\Pessoas::criar(['nome' => 'Câmara Municipal L25', 'tipo' => 'externo'], $dir, '127.0.0.1');
    db()->prepare(
        'INSERT INTO demanda (titulo, bloco_id, canal_origem, status, prazo_status, prazo_data, responsavel_id, solicitante_id, protocolo, data_entrada)
         VALUES (?,?,?,?,?,?,?,?,?,CURDATE())'
    )->execute(['Requerimento L25', $bloco, '1doc', 'entrada', 'definido', '2026-12-05', $dir, $pessoa, '2026.000.777-2']);
    $id = (int) db()->lastInsertId();
    $html = htmlL25('/demandas/' . $id, $dir);
    contem('>Detalhe L25<', $html);
    contem('1DOC · 2026.000.777-2', $html);
    contem('Câmara Municipal L25', $html);
    contem('Prazo: 05/12/2026', $html);
    contem('<details class="painel-acao">', $html);
}

function test_l25_subtarefa_escolhe_responsavel_por_nome(): void
{
    $dir = criarUsuario('sub@l25.saudeamericana.com.br', 'diretor');
    $id = criarDemanda(criarBloco('Sub L25'));
    $html = htmlL25('/demandas/' . $id, $dir);
    contem('<select id="sub-responsavel" name="responsavel_id">', $html);
    confere(!str_contains($html, 'type="number" id="sub-responsavel"'), 'responsável por ID removido');
    contem('Nenhuma subtarefa', $html);
}

function test_l25_linha_do_tempo_com_rotulos(): void
{
    $dir = ['id' => criarUsuario('tl@l25.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $r = Services\Demandas::criar(['titulo' => 'Linha L25', 'canal_origem' => 'interno', 'prazo_status' => 'sem_prazo'], $dir, '127.0.0.1');
    Services\Demandas::atualizar((int) $r['id'], ['status' => 'triagem'], $dir, '127.0.0.1');
    $html = htmlL25('/demandas/' . (int) $r['id'], (int) $dir['id']);
    contem('Título: — → Linha L25', $html);
    contem('Status: Entrada → Triagem', $html);
    confere(!str_contains($html, '>titulo<'), 'nome de coluna cru');
}

function test_l25_valor_legivel(): void
{
    igual('—', Services\Demandas::valorLegivel('titulo', null));
    igual('Em execução', Services\Demandas::valorLegivel('status', 'em_execucao'));
    igual('Pendente', Services\Demandas::valorLegivel('status', 'pendente'));
    igual('WhatsApp', Services\Demandas::valorLegivel('canal_origem', 'whatsapp'));
    igual('A definir', Services\Demandas::valorLegivel('prazo_status', 'a_definir'));
    igual('Sim', Services\Demandas::valorLegivel('restrita_diretor', '1'));
    igual('05/12/2026', Services\Demandas::valorLegivel('prazo_data', '2026-12-05'));
    $bloco = criarBloco('Valor L25');
    igual('Valor L25', Services\Demandas::valorLegivel('bloco_id', (string) $bloco));
}

function test_l25_subtarefa_valida_esforco_e_responsavel(): void
{
    $dir = ['id' => criarUsuario('val@l25.saudeamericana.com.br', 'diretor'), 'papel' => 'diretor'];
    $id = criarDemanda(criarBloco('Val L25'));
    $falhou = static function (array $entrada) use ($id, $dir): bool {
        try {
            Services\Subtarefas::adicionar($id, $entrada + ['descricao' => 'x'], $dir, '127.0.0.1');
        } catch (\InvalidArgumentException) {
            return true;
        }
        return false;
    };
    confere($falhou(['esforco_min' => '60']), 'esforço 60 recusado');
    confere($falhou(['responsavel_id' => '999999']), 'responsável inexistente recusado');
    confere(!$falhou(['esforco_min' => '20', 'responsavel_id' => (string) $dir['id']]), 'esforço 20 grava');
}

function test_l25_excluir_pede_confirmacao_e_tem_estilo_de_perigo(): void
{
    $dir = criarUsuario('perigo@l25.saudeamericana.com.br', 'diretor');
    Services\Pessoas::criar(['nome' => 'Órgão L25', 'tipo' => 'externo'], $dir, '127.0.0.1');
    foreach (['/blocos', '/pessoas'] as $caminho) {
        $html = htmlL25($caminho, $dir);
        contem('data-confirmar="', $html);
        contem('class="botao-perigo"', $html);
        contem('class="tabela tabela-cartoes"', $html);
        confere(!str_contains($html, 'botao-secundario'), "classe inexistente em {$caminho}");
        confere(!str_contains($html, '<th></th>'), "cabeçalho vazio em {$caminho}");
    }
}

function test_l25_usuarios_em_cartoes_com_papel_legivel(): void
{
    $dir = criarUsuario('papel@l25.saudeamericana.com.br', 'diretor');
    $html = htmlL25('/usuarios', $dir);
    contem('class="tabela tabela-cartoes"', $html);
    contem('>Diretor<', $html);
    confere(!str_contains($html, '>diretor<'), 'papel cru');
}

function test_l25_editar_usuario_rotulos_e_botao_secundario(): void
{
    $dir = criarUsuario('edu@l25.saudeamericana.com.br', 'diretor');
    $alvo = criarUsuario('alvo@l25.saudeamericana.com.br', 'servidor');
    $html = htmlL25('/usuarios/' . $alvo, $dir);
    contem('>Edição<', $html);
    contem('class="sr-only" for="matriz-', $html);
    contem('class="botao-sec">Enviar link de redefinição de senha', $html);
    contem('class="opcao-linha"><input type="checkbox" name="ativo"', $html);
}

function test_l25_pessoas_filtro_em_chips_e_aviso_informativo(): void
{
    $dir = criarUsuario('chips@l25.saudeamericana.com.br', 'diretor');
    // Http\Requisicao não separa a query do caminho: a query vai no 3º argumento.
    $html = roteadorL25()->despachar(
        new Http\Requisicao('GET', '/pessoas', ['tipo' => 'externo'], [], [], sessaoDe($dir))
    )->corpo;
    contem('<ul class="chips">', $html);
    contem('href="/pessoas?tipo=externo" aria-current="page"', $html);
    contem('class="aviso-info"', $html);
    confere(!str_contains($html, 'class="alerta" role="status"'), 'LGPD com estilo de erro');
}

function test_l25_cartoes_quebram_texto_longo(): void
{
    $css = (string) file_get_contents(RAIZ . '/public/assets/css/app.css');
    confere(preg_match('/\.tabela-cartoes td \{[^}]*overflow-wrap: anywhere/', $css) === 1, 'td dos cartões sem overflow-wrap');
}

function test_l25_bloco_a_classificar_nao_exclui(): void
{
    $dir = criarUsuario('acl@l25.saudeamericana.com.br', 'diretor');
    $id = (int) db()->query("SELECT id FROM bloco WHERE nome = 'A classificar'")->fetchColumn();
    contem('é do sistema', (string) Services\Blocos::excluir($id));
    igual(1, (int) db()->query("SELECT COUNT(*) FROM bloco WHERE id = {$id}")->fetchColumn());
    confere(!str_contains(htmlL25('/blocos', $dir), '/blocos/' . $id . '/excluir'), 'form de excluir exibido');
}
