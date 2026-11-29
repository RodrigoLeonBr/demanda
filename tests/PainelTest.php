<?php
declare(strict_types=1);

/** Data Y-m-d a $dias de hoje (negativo = passado). */
function hojeMais(int $dias): string
{
    return (new DateTimeImmutable(Services\Semaforo::hoje()))->modify(sprintf('%+d days', $dias))->format('Y-m-d');
}

function test_us024_niveis(): void
{
    $hoje = '2026-12-10';
    $casos = [
        ['2026-12-18', 'neutro', 'sem-neutro', '18/12/2026'],
        ['2026-12-17', 'atencao', 'sem-atencao', 'D-7 · 17/12'],
        ['2026-12-14', 'atencao', 'sem-atencao', 'D-4 · 14/12'],
        ['2026-12-13', 'critico', 'sem-critico', 'D-3 · 13/12'],
        ['2026-12-10', 'critico', 'sem-critico', 'Hoje'],
        ['2026-12-09', 'atrasado', 'sem-atrasado', 'Atrasada 1 dia'],
        ['2026-12-07', 'atrasado', 'sem-atrasado', 'Atrasada 3 dias'],
    ];
    foreach ($casos as [$data, $nivel, $classe, $rotulo]) {
        $s = Services\Semaforo::nivel('definido', $data, $hoje);
        igual([$nivel, $classe, $rotulo], [$s['nivel'], $s['classe'], $s['rotulo']], $data);
    }
    igual(-1, Services\Semaforo::nivel('definido', '2026-12-09', $hoje)['dias']);
    igual('D-3', Services\Semaforo::nivel('definido', '2026-12-13', $hoje)['marca']);
    igual('', Services\Semaforo::nivel('definido', '2026-12-18', $hoje)['marca']);
    $sem = Services\Semaforo::nivel('sem_prazo', null, $hoje);
    igual(['neutro', 'sem-sem-prazo', 'Sem prazo', null], [$sem['nivel'], $sem['classe'], $sem['rotulo'], $sem['dias']]);
    igual('A definir', Services\Semaforo::nivel('a_definir', null, $hoje)['rotulo']);
    igual(-3, Services\Semaforo::diasEntre('2026-12-10 23:59:00', '2026-12-07'));
    igual('1 dia', Services\Semaforo::emDias(1));
}

function test_us024_limite_vem_da_configuracao(): void
{
    igual(['atencao' => 7, 'critico' => 3, 'travada' => 3], Services\Semaforo::limites());
    db()->prepare('UPDATE configuracao SET valor = ? WHERE chave = ?')->execute(['10', 'dias_prazo_atencao']);
    $limites = Services\Semaforo::limites();
    igual(10, $limites['atencao']);
    igual('atencao', Services\Semaforo::nivel('definido', '2026-12-19', '2026-12-10', $limites)['nivel']);
}

/** Demanda de teste com prazo a $prazo dias de hoje (null = sem prazo) e parada há $parada dias. */
function demandaS3(int $blocoId, string $status, ?int $prazo, int $parada = 0, array $extra = []): int
{
    $campos = array_merge([
        'titulo' => 'S3 ' . $status . ' ' . ($prazo ?? 'sem'),
        'bloco_id' => $blocoId,
        'canal_origem' => 'interno',
        'status' => $status,
        'prazo_status' => $prazo === null ? 'sem_prazo' : 'definido',
        'prazo_data' => $prazo === null ? null : hojeMais($prazo),
        'proxima_acao' => 'Passo de 20 min',
        'ultima_movimentacao_em' => hojeMais(-$parada) . ' 08:00:00',
        'data_entrada' => date('Y-m-d'),
    ], $extra);
    // ponytail: os nomes de coluna vêm só do próprio teste.
    $sql = 'INSERT INTO demanda (' . implode(', ', array_keys($campos)) . ') VALUES ('
        . implode(',', array_fill(0, count($campos), '?')) . ')';
    db()->prepare($sql)->execute(array_values($campos));

    return (int) db()->lastInsertId();
}

function diretorS3(string $email): array
{
    return ['id' => criarUsuario($email, 'diretor'), 'papel' => 'diretor'];
}

function diasParadaS3(int $demandaId): int
{
    $st = db()->prepare('SELECT ultima_movimentacao_em FROM demanda WHERE id = ?');
    $st->execute([$demandaId]);

    return Services\Semaforo::diasEntre((string) $st->fetchColumn(), Services\Semaforo::hoje());
}

function test_us025_contador_reinicia_com_movimentacao(): void
{
    $dir = diretorS3('us025@s3.saudeamericana.com.br');
    $id = demandaS3(criarBloco('US025'), 'triagem', null, 7);
    igual(7, diasParadaS3($id));
    igual('7 dias sem movimentação', Services\Semaforo::parada(7));
    Services\Demandas::atualizar($id, ['titulo' => 'US025 movida'], $dir, '127.0.0.1');
    igual(0, diasParadaS3($id));
    igual('movimentada hoje', Services\Semaforo::parada(0));
    igual('1 dia sem movimentação', Services\Semaforo::parada(1));
}

function test_us025_subtarefa_reinicia_contador(): void
{
    $dir = diretorS3('us025sub@s3.saudeamericana.com.br');
    $id = demandaS3(criarBloco('US025 sub'), 'em_execucao', 10, 5);
    $sub = Services\Subtarefas::adicionar($id, ['descricao' => 'Ler o ofício'], $dir, '127.0.0.1');
    igual(0, diasParadaS3($id));
    db()->prepare('UPDATE demanda SET ultima_movimentacao_em = ? WHERE id = ?')->execute([hojeMais(-5) . ' 08:00:00', $id]);
    Services\Subtarefas::concluir($sub, $dir, '127.0.0.1');
    igual(0, diasParadaS3($id));
    $st = db()->prepare("SELECT COUNT(*) FROM movimentacao WHERE entidade = 'subtarefa' AND entidade_id = ?");
    $st->execute([$sub]);
    igual(2, (int) $st->fetchColumn());
}

function test_us025_destaque_acima_do_limite(): void
{
    confere(Services\Semaforo::travada('triagem', 4, 3), 'triagem há 4 dias trava');
    confere(!Services\Semaforo::travada('triagem', 3, 3), 'no limite ainda não trava');
    confere(!Services\Semaforo::travada('aguardando_terceiros', 10, 3), 'aguardando não trava');
    confere(!Services\Semaforo::travada('concluida', 10, 3), 'concluída não trava');
}

function test_us026_ordem_atrasada_hoje_d3_d7_resto(): void
{
    $dir = diretorS3('us026@s3.saudeamericana.com.br');
    $bloco = criarBloco('US026');
    $resto = demandaS3($bloco, 'triagem', null);
    $d7 = demandaS3($bloco, 'em_execucao', 7);
    $atrasada = demandaS3($bloco, 'entrada', -2);
    $longe = demandaS3($bloco, 'em_execucao', 20);
    $hoje = demandaS3($bloco, 'em_revisao', 0);
    $d3 = demandaS3($bloco, 'em_execucao', 3);
    $ids = array_map(static fn (array $l): int => (int) $l['id'], Services\Demandas::listar($dir, []));
    igual([$atrasada, $hoje, $d3, $d7, $longe, $resto], $ids);
}

/** @return list<int> */
function idsS3(array $cartoes): array
{
    return array_map(static fn (array $c): int => $c['id'], $cartoes);
}

function test_us036_exatamente_cinco_por_criticidade(): void
{
    // Painel retorna TODOS os em_execucao; paginação fica no JS (5 por vez)
    $dir = diretorS3('us036@s3.saudeamericana.com.br');
    $b = criarBloco('US036');
    $d10 = demandaS3($b, 'em_execucao', 10);
    $atrasada = demandaS3($b, 'em_execucao', -2);
    $hoje = demandaS3($b, 'em_execucao', 0);
    $d5 = demandaS3($b, 'em_execucao', 5);
    $d3 = demandaS3($b, 'em_execucao', 3);
    $d20 = demandaS3($b, 'em_execucao', 20);
    $dsem = demandaS3($b, 'em_execucao', null);
    demandaS3($b, 'triagem', -5);
    $p = Services\Painel::montar($dir, Services\Semaforo::hoje());
    igual([$atrasada, $hoje, $d3, $d5, $d10, $d20, $dsem], idsS3($p['prioridades']));
}

function test_us036_sexto_assume_vaga(): void
{
    // Painel retorna todos em_execucao; após concluir um, some da lista
    $dir = diretorS3('us036b@s3.saudeamericana.com.br');
    $b = criarBloco('US036 vaga');
    $ids = [];
    foreach ([-1, 1, 2, 4, 6, 9] as $dias) {
        $ids[] = demandaS3($b, 'em_execucao', $dias);
    }
    igual($ids, idsS3(Services\Painel::montar($dir, Services\Semaforo::hoje())['prioridades']));
    db()->prepare("UPDATE demanda SET status = 'concluida' WHERE id = ?")->execute([$ids[0]]);
    igual(array_slice($ids, 1), idsS3(Services\Painel::montar($dir, Services\Semaforo::hoje())['prioridades']));
}

function test_us027_delegacao_vencida_entra_na_fila_do_painel(): void
{
    $dir = diretorS3('us027del@s4.saudeamericana.com.br');
    $bloco = criarBloco('US027del');
    $para = criarUsuario('us027delpara@s4.saudeamericana.com.br');
    $vencidaDem = demandaS3($bloco, 'em_execucao', 30);
    $futuraDem = demandaS3($bloco, 'em_execucao', 30);
    $st = db()->prepare('UPDATE demanda SET titulo = ? WHERE id = ?');
    $st->execute(['US027 delegação vencida', $vencidaDem]);
    $st->execute(['US027 delegação futura', $futuraDem]);
    $stNome = db()->prepare('UPDATE usuario SET nome = ? WHERE id = ?');
    $stNome->execute(['Destinatário US027', $para]);
    Services\Delegacoes::criar($vencidaDem, ['para_usuario_id' => $para, 'prazo_retorno' => hojeMais(-1)], $dir, '127.0.0.1');
    Services\Delegacoes::criar($futuraDem, ['para_usuario_id' => $para, 'prazo_retorno' => hojeMais(10)], $dir, '127.0.0.1');
    $p = Services\Painel::montar($dir, Services\Semaforo::hoje());
    $titulos = array_column($p['cobrancas'], 'titulo');
    confere(in_array('US027 delegação vencida', $titulos, true), 'vencida na fila');
    confere(!in_array('US027 delegação futura', $titulos, true), 'futura fora da fila');
    igual(1, $p['contadores']['cobrancas']);
    $item = $p['cobrancas'][array_search('US027 delegação vencida', $titulos, true)];
    igual($vencidaDem, $item['id']);
    igual('Delegação', $item['tipo']);
    igual('/deleguei', $item['cobrar_href']);
    igual('Destinatário US027', $item['pessoa']);
}

function test_us027_aguardando_com_cobranca_vencida_entra_na_fila(): void
{
    $dir = diretorS3('us027@s3.saudeamericana.com.br');
    $b = criarBloco('US027');
    $pessoa = Services\Pessoas::criar(['nome' => 'DRS VII Campinas', 'tipo' => 'externo'], $dir['id'], '127.0.0.1');
    $aguardar = ['aguardando_pessoa_id' => $pessoa, 'motivo_status' => 'Ofício enviado'];
    $vencida = demandaS3($b, 'aguardando_terceiros', null, 0, $aguardar + ['aguardando_cobrar_em' => hojeMais(-1)]);
    $hoje = demandaS3($b, 'aguardando_terceiros', null, 0, $aguardar + ['aguardando_cobrar_em' => hojeMais(0)]);
    demandaS3($b, 'aguardando_terceiros', null, 0, $aguardar + ['aguardando_cobrar_em' => hojeMais(1)]);
    demandaS3($b, 'em_execucao', 5, 0, ['aguardando_cobrar_em' => hojeMais(-3)]);
    $p = Services\Painel::montar($dir, Services\Semaforo::hoje());
    igual([$vencida, $hoje], idsS3($p['cobrancas']));
    igual(['Vencida 1 dia', 'sem-atrasado'], [$p['cobrancas'][0]['cobranca_rotulo'], $p['cobrancas'][0]['cobranca_classe']]);
    igual(['Cobrar hoje', 'sem-critico'], [$p['cobrancas'][1]['cobranca_rotulo'], $p['cobrancas'][1]['cobranca_classe']]);
    igual('DRS VII Campinas', $p['cobrancas'][0]['pessoa']);
    igual(2, $p['contadores']['cobrancas']);
}

function test_us040_parametro_muda_lista(): void
{
    $dir = diretorS3('us040@s3.saudeamericana.com.br');
    $b = criarBloco('US040');
    $cinco = demandaS3($b, 'triagem', null, 5);
    $dois = demandaS3($b, 'em_execucao', 10, 2);
    $p = Services\Painel::montar($dir, Services\Semaforo::hoje());
    igual([$cinco], idsS3($p['travadas']));
    igual('Travadas há mais de 3 dias', $p['travadas_titulo']);
    db()->prepare('UPDATE configuracao SET valor = ? WHERE chave = ?')->execute(['1', 'dias_estagnacao']);
    $p = Services\Painel::montar($dir, Services\Semaforo::hoje());
    igual([$cinco, $dois], idsS3($p['travadas']));
    igual('Travadas há mais de 1 dia', $p['travadas_titulo']);
}

function test_us047_travada_sem_movimentacao_e_sem_primeiro_passo(): void
{
    $dir = diretorS3('us047@s3.saudeamericana.com.br');
    $b = criarBloco('US047');
    $semPasso = demandaS3($b, 'triagem', null, 4, ['proxima_acao' => null]);
    $parada = demandaS3($b, 'em_execucao', 30, 6);
    demandaS3($b, 'em_execucao', 30, 3);
    demandaS3($b, 'aguardando_terceiros', null, 10, ['aguardando_cobrar_em' => hojeMais(5)]);
    demandaS3($b, 'concluida', null, 10);
    $p = Services\Painel::montar($dir, Services\Semaforo::hoje());
    igual([$parada, $semPasso], idsS3($p['travadas']));
    igual('Sem movimentação há 6 dias', $p['travadas'][0]['motivo']);
    igual('Sem primeiro passo há 4 dias', $p['travadas'][1]['motivo']);
    igual(2, $p['contadores']['travadas']);
    Services\Demandas::atualizar($semPasso, ['titulo' => 'US047 movida'], $dir, '127.0.0.1');
    igual([$parada], idsS3(Services\Painel::montar($dir, Services\Semaforo::hoje())['travadas']));
}

function test_painel_respeita_bloco_e_restrita(): void
{
    $a = criarBloco('Painel A');
    $outro = criarBloco('Painel B');
    $srvId = criarUsuario('painel@s3.saudeamericana.com.br', 'servidor');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')->execute([$srvId, $a, 'leitura']);
    $srv = ['id' => $srvId, 'papel' => 'servidor'];
    $visivel = demandaS3($a, 'em_execucao', -1, 5);
    demandaS3($outro, 'em_execucao', -1, 5);
    demandaS3($a, 'em_execucao', -1, 5, ['restrita_diretor' => 1]);
    demandaS3($a, 'aguardando_terceiros', null, 0, ['restrita_diretor' => 1, 'aguardando_cobrar_em' => hojeMais(-1)]);
    $aClassificar = (int) db()->query("SELECT id FROM bloco WHERE nome = 'A classificar'")->fetchColumn();
    demandaS3($aClassificar, 'em_execucao', -1, 5);

    $p = Services\Painel::montar($srv, Services\Semaforo::hoje());
    igual([$visivel], idsS3($p['prioridades']));
    igual([$visivel], idsS3($p['travadas']));
    igual(['atrasadas' => 1, 'vencem' => 0, 'cobrancas' => 0, 'travadas' => 1], $p['contadores']);

    $d = Services\Painel::montar(diretorS3('painel-dir@s3.saudeamericana.com.br'), Services\Semaforo::hoje());
    igual(4, $d['contadores']['atrasadas']);
    igual(1, $d['contadores']['cobrancas']);

    $semBloco = ['id' => criarUsuario('painel-sem@s3.saudeamericana.com.br', 'servidor'), 'papel' => 'servidor'];
    igual(['atrasadas' => 0, 'vencem' => 0, 'cobrancas' => 0, 'travadas' => 0], Services\Painel::montar($semBloco, Services\Semaforo::hoje())['contadores']);
}

function test_us024_lista_usa_semaforo(): void
{
    $id = criarUsuario('us024l@s3.saudeamericana.com.br', 'diretor');
    demandaS3(criarBloco('US024 lista'), 'em_execucao', -2);
    $html = htmlS3('/demandas', $id);
    contem('class="sem sem-atrasado">Atrasada 2 dias<', $html);
    contem('ordem por urgência', $html);
}

function test_us025_lista_mostra_contador_destacado(): void
{
    $id = criarUsuario('us025l@s3.saudeamericana.com.br', 'diretor');
    $b = criarBloco('US025 lista');
    demandaS3($b, 'triagem', null, 7);
    demandaS3($b, 'triagem', null, 1);
    $html = htmlS3('/demandas', $id);
    contem('data-rotulo="Movimentação"', $html);
    contem('class="parada parada-travada">7 dias sem movimentação<', $html);
    contem('class="parada">1 dia sem movimentação<', $html);
}

function htmlS3(string $caminho, int $usuarioId, array $query = []): string
{
    return (new Http\Roteador(require RAIZ . '/app/rotas.php'))
        ->despachar(new Http\Requisicao('GET', $caminho, $query, [], [], sessaoDe($usuarioId)))->corpo;
}

function test_us035_painel_tem_cinco_secoes(): void
{
    $id = criarUsuario('us035@s3.saudeamericana.com.br', 'diretor');
    demandaS3(criarBloco('US035'), 'em_execucao', -1);
    $html = htmlS3('/', $id);
    foreach (['Prioridades do dia', 'Próximos 7 dias', 'Cobranças devidas hoje', 'Travadas há mais de 3 dias',
        '>Atrasada<', 'Vencem até ', 'Cobranças hoje', '>Travadas<'] as $texto) {
        contem($texto, $html);
    }
    contem('class="sem sem-atrasado">Atrasada 1 dia<', $html);
    contem('href="/demandas/nova"', $html);
    confere(!str_contains($html, 'style="'), 'CSP proíbe style inline');
    confere(!str_contains($html, 'Painel do Dia chega'), 'página de amostra removida');
}

function test_us036_vazio_orienta_triagem(): void
{
    $id = criarUsuario('us036v@s3.saudeamericana.com.br', 'diretor');
    demandaS3(criarBloco('US036 vazio'), 'triagem', 2);
    igual([], Services\Painel::montar(['id' => $id, 'papel' => 'diretor'], Services\Semaforo::hoje())['prioridades']);
    $html = htmlS3('/', $id);
    contem(Services\Painel::MSG_VAZIO, $html);
    contem('<a href="/demandas">Faça a triagem</a>', $html);
}

function dataBrS3(string $iso): string
{
    return (new DateTimeImmutable($iso))->format('d/m/Y');
}

function test_us024_detalhe_usa_semaforo(): void
{
    $dir = criarUsuario('us024d@s3.saudeamericana.com.br', 'diretor');
    $id = demandaS3(criarBloco('US024 det'), 'em_execucao', -2, 2);
    $html = htmlS3('/demandas/' . $id, $dir);
    contem('class="sem sem-atrasado">Prazo: ' . dataBrS3(hojeMais(-2)) . ' · Atrasada 2 dias<', $html);
    contem('2 dias sem movimentação · última em ' . dataBrS3(hojeMais(-2)), $html);
}

function test_us040_link_abre_proxima_acao_em_destaque(): void
{
    $dir = criarUsuario('us040d@s3.saudeamericana.com.br', 'diretor');
    $id = demandaS3(criarBloco('US040 det'), 'triagem', null, 6, ['proxima_acao' => null]);
    contem('href="/demandas/' . $id . '?foco=proxima#proximo-passo"', htmlS3('/', $dir));
    $html = htmlS3('/demandas/' . $id, $dir, ['foco' => 'proxima']);
    contem('id="proximo-passo" class="cartao bloco-detalhe cartao-destaque em-foco"', $html);
    contem('<details class="painel-acao" open>', $html);
    contem('>Definir próxima ação<', $html);
    contem('autofocus', $html);
    $sem = htmlS3('/demandas/' . $id, $dir);
    confere(!str_contains($sem, 'em-foco'), 'sem foco não destaca');
}

function test_us027_nova_data_tira_da_fila(): void
{
    $dir = diretorS3('us027n@s3.saudeamericana.com.br');
    $pessoa = Services\Pessoas::criar(['nome' => 'Secretaria Executiva CIR', 'tipo' => 'externo'], $dir['id'], '127.0.0.1');
    $id = demandaS3(criarBloco('US027 nova'), 'aguardando_terceiros', null, 0, [
        'aguardando_pessoa_id' => $pessoa, 'motivo_status' => 'Ofício enviado', 'aguardando_cobrar_em' => hojeMais(0),
    ]);
    confere(in_array($id, idsS3(Services\Painel::montar($dir, Services\Semaforo::hoje())['cobrancas']), true), 'na fila hoje');
    contem('id="cobrar_nova"', htmlS3('/demandas/' . $id, $dir['id']));
    $erro = '';
    try {
        Services\Demandas::atualizar($id, ['aguardando_cobrar_em' => ''], $dir, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual('Informe a data da próxima cobrança.', $erro);
    Services\Demandas::atualizar($id, ['aguardando_cobrar_em' => hojeMais(3)], $dir, '127.0.0.1');
    confere(!in_array($id, idsS3(Services\Painel::montar($dir, Services\Semaforo::hoje())['cobrancas']), true), 'sai até a nova data');
    $st = db()->prepare("SELECT COUNT(*) FROM movimentacao WHERE entidade = 'demanda' AND entidade_id = ? AND campo = 'aguardando_cobrar_em'");
    $st->execute([$id]);
    igual(1, (int) $st->fetchColumn());
}