<?php
/** @var array<string,mixed> $demanda @var array<string,string> $cabecalho @var bool $acaoVencida @var bool $foco @var list<string> $destinos @var list<array<string,mixed>> $subtarefas @var array{feitas:int,total:int,minutos:int} $resumoSub @var list<array<string,mixed>> $timeline @var list<array<string,mixed>> $pessoas @var list<array<string,mixed>> $responsaveis @var list<array<string,mixed>> $delegacoes @var list<array{id:int,nome_arquivo:string,tamanho_bytes:int}> $anexos @var list<array{id:int,nome:string}> $roteiros @var list<array<string,mixed>> $usuarios @var bool $podeEditar @var string $csrf @var string $erro @var string $aviso @var array<string,string> $statusRotulos */
$roteiros = $roteiros ?? [];
$rotulosDelegacao = ['pendente' => 'Pendente', 'cobrada' => 'Cobrada', 'devolvida' => 'Devolvida', 'cancelada' => 'Cancelada'];
$status = (string) ($demanda['status'] ?? 'entrada');
$trilha = ['entrada', 'triagem', 'em_execucao', 'aguardando_terceiros', 'em_revisao', 'concluida'];
$dataBr = static function (?string $iso): string {
    $dt = $iso !== null && $iso !== '' ? \DateTimeImmutable::createFromFormat('!Y-m-d', $iso) : false;

    return $dt !== false ? $dt->format('d/m/Y') : '';
};
$proximaIso = (string) ($demanda['proxima_acao_data'] ?? '');
$idDemanda = (int) $demanda['id'];
$subtarefas = array_values(array_filter($subtarefas, static fn (array $s): bool => ($s['status'] ?? '') !== 'cancelada'));
$origemLinha = $cabecalho['origem'] . ($cabecalho['referencia'] !== '' ? ' · ' . $cabecalho['referencia'] : '')
    . ($cabecalho['solicitante'] !== '' ? ' · ' . $cabecalho['solicitante'] : '');
$esforco = $demanda['esforco_estimado_min'] !== null ? (int) $demanda['esforco_estimado_min'] . ' min' : '';
$kb = static fn (int $bytes): string => max(1, (int) round($bytes / 1024)) . ' KB';
?>
<p class="migalha"><a href="<?= BASE ?>/demandas">Demandas</a> <span aria-hidden="true">›</span> #<?= $idDemanda ?><?php if ($cabecalho['tipo'] !== ''): ?> · <?= e($cabecalho['tipo']) ?><?php endif ?></p>
<div class="cabeca-pagina cabeca-detalhe">
<div class="cabeca-titulo">
<span class="chip-bloco <?= e($cabecalho['bloco_classe']) ?>"><?= e($cabecalho['bloco_nome'] !== '' ? $cabecalho['bloco_nome'] : $cabecalho['bloco']) ?></span>
<h1><?= e((string) $demanda['titulo']) ?></h1>
<p class="texto-sec subtitulo"><?= e($origemLinha) ?></p>
</div>
<p class="cabeca-acoes">
<span class="selo-status"><?= e($statusRotulos[$status] ?? $status) ?></span>
<?php if ((int) ($demanda['restrita_diretor'] ?? 0) === 1): ?><span class="selo-restrita">Restrita</span><?php endif ?><?php if ((int) ($demanda['privada'] ?? 0) === 1): ?><span class="selo-restrita">Privada</span><?php endif ?>
<?php if ($podeEditar): ?><a class="botao-sec" href="<?= BASE ?>/demandas/<?= $idDemanda ?>/editar">Editar dados</a><?php endif ?>
</p>
</div>
<p class="meta-demanda">
<span class="sem <?= e($cabecalho['prazo_classe']) ?>">Prazo: <?= e($cabecalho['prazo']) ?></span>
<span class="<?= e($cabecalho['parada_classe']) ?>"><?= e($cabecalho['parada']) ?></span>
</p>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<?php if ($aviso !== ''): ?>
<p class="aviso-info" role="status"><?= e($aviso) ?></p>
<?php endif ?>
<div class="detalhe-colunas">
<div class="detalhe-principal">
<section class="cartao bloco-detalhe" aria-labelledby="t-status">
<h2 id="t-status">Status</h2>
<?php if ($status === 'arquivada'): ?>
<p><strong>Arquivada</strong> <?= e((string) ($demanda['motivo_status'] ?? '')) ?></p>
<?php else: ?>
<nav class="trilha-status" aria-label="Progresso do status">
<ol>
<?php foreach ($trilha as $passo): ?>
<li<?= $passo === $status ? ' aria-current="step"' : '' ?>><?= e($statusRotulos[$passo] ?? $passo) ?></li>
<?php endforeach ?>
</ol>
</nav>
<?php endif ?>
<?php if ($podeEditar && $destinos !== []): ?>
<details class="painel-acao">
<summary class="botao-sec">Mudar status</summary>
<form class="form-detalhe" method="post" action="<?= BASE ?>/demandas/<?= $idDemanda ?>">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="status-destino">Mudar status para</label>
<select id="status-destino" name="status">
<option value="">—</option>
<?php foreach ($destinos as $dest): ?>
<option value="<?= e($dest) ?>"><?= e($statusRotulos[$dest] ?? $dest) ?></option>
<?php endforeach ?>
</select>
</div>
<div id="campos-motivo" class="campos-condicionais" hidden>
<div class="campo">
<label for="motivo_status">Motivo</label>
<input type="text" id="motivo_status" name="motivo_status" value="<?= e((string) ($demanda['motivo_status'] ?? '')) ?>">
</div>
</div>
<div id="campos-aguardando" class="campos-condicionais" hidden>
<div class="campo">
<label for="aguardando_pessoa_id">Pessoa</label>
<select id="aguardando_pessoa_id" name="aguardando_pessoa_id">
<option value="">—</option>
<?php foreach ($pessoas as $pessoa): ?>
<?php if ((int) ($pessoa['ativo'] ?? 1) !== 1) { continue; } ?>
<option value="<?= (int) $pessoa['id'] ?>"<?= (int) ($demanda['aguardando_pessoa_id'] ?? 0) === (int) $pessoa['id'] ? ' selected' : '' ?>><?= e((string) $pessoa['nome']) ?></option>
<?php endforeach ?>
</select>
</div>
<div class="campo">
<label for="aguardando_cobrar_em">Cobrar em</label>
<input type="date" id="aguardando_cobrar_em" name="aguardando_cobrar_em" value="<?= e((string) ($demanda['aguardando_cobrar_em'] ?? '')) ?>">
</div>
</div>
<div id="campos-concluida" class="campos-condicionais" hidden>
<div class="campo">
<label for="evidencia_texto">Evidência (texto)</label>
<textarea id="evidencia_texto" name="evidencia_texto" rows="3"><?= e((string) ($demanda['evidencia_texto'] ?? '')) ?></textarea>
</div>
<div class="campo">
<label for="evidencia_protocolo_saida">Protocolo de saída</label>
<input type="text" id="evidencia_protocolo_saida" name="evidencia_protocolo_saida" value="<?= e((string) ($demanda['evidencia_protocolo_saida'] ?? '')) ?>">
</div>
<div class="campo">
<label for="evidencia_data_saida">Data de saída</label>
<input type="date" id="evidencia_data_saida" name="evidencia_data_saida" value="<?= e((string) ($demanda['evidencia_data_saida'] ?? '')) ?>">
</div>
</div>
<button type="submit" class="botao">Salvar status</button>
</form>
</details>
<?php endif ?>
</section>
<?php $temAcao = trim((string) ($demanda['proxima_acao'] ?? '')) !== ''; ?>
<section id="proximo-passo" class="cartao bloco-detalhe cartao-destaque<?= $foco ? ' em-foco' : '' ?>" aria-labelledby="t-proximo">
<h2 id="t-proximo" class="rotulo-destaque">Próximo passo<?= $status === 'em_execucao' ? ' · obrigatório em execução' : '' ?></h2>
<?php if ($temAcao): ?>
<p class="proximo-passo<?= $acaoVencida ? ' acao-vencida' : '' ?>"><?= e((string) $demanda['proxima_acao']) ?></p>
<?php if ($proximaIso !== ''): ?><p class="texto-sec item-meta"><?= e($dataBr($proximaIso)) ?><?= $acaoVencida ? ' · vencida' : '' ?></p><?php endif ?>
<?php else: ?>
<p class="texto-sec">Nenhuma ação definida.</p>
<?php endif ?>
<?php if ($podeEditar): ?>
<details class="painel-acao"<?= $foco ? ' open' : '' ?>>
<summary class="botao-sec"><?= $temAcao ? 'Feito, definir o próximo' : 'Definir próxima ação' ?></summary>
<form method="post" action="<?= BASE ?>/demandas/<?= $idDemanda ?>">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<input type="hidden" name="feito" value="1">
<div class="campo">
<label for="proxima_acao_nova">Nova próxima ação</label>
<input type="text" id="proxima_acao_nova" name="proxima_acao" required<?= $foco ? ' autofocus' : '' ?>>
</div>
<div class="campo">
<label for="proxima_acao_data_nova">Data</label>
<input type="date" id="proxima_acao_data_nova" name="proxima_acao_data" required>
</div>
<button type="submit" class="botao">Salvar próximo passo</button>
</form>
</details>
<?php endif ?>
</section>
<?php if ($status === 'aguardando_terceiros'): ?>
<section id="cobranca" class="cartao bloco-detalhe" aria-labelledby="t-cobranca">
<h2 id="t-cobranca">Cobrança</h2>
<p>Cobrar em <?= e($dataBr(isset($demanda['aguardando_cobrar_em']) ? (string) $demanda['aguardando_cobrar_em'] : null)) ?></p>
<?php if ($podeEditar): ?>
<form method="post" action="<?= BASE ?>/demandas/<?= $idDemanda ?>">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="cobrar_nova">Cobrei. Próxima cobrança em</label>
<input type="date" id="cobrar_nova" name="aguardando_cobrar_em" min="<?= e($hoje) ?>" required>
</div>
<button type="submit" class="botao">Registrar cobrança</button>
</form>
<?php endif ?>
</section>
<?php endif ?>
<section class="cartao bloco-detalhe" aria-labelledby="t-sub">
<div class="cartao-cabeca">
<h2 id="t-sub">Subtarefas</h2>
<?php if ($subtarefas !== []): ?><p class="texto-sec"><?= (int) $resumoSub['feitas'] ?> de <?= (int) $resumoSub['total'] ?> · faltam <?= (int) $resumoSub['minutos'] ?> min</p><?php endif ?>
</div>
<?php if ($subtarefas === []): ?>
<p class="texto-sec">Nenhuma subtarefa. Quebre o trabalho em passos de 15 a 30 min.</p>
<?php else: ?>
<ul class="lista-subtarefas">
<?php foreach ($subtarefas as $sub): ?>
<?php
$subStatus = (string) ($sub['status'] ?? '');
$meta = array_values(array_filter([
    (string) ($sub['responsavel_nome'] ?? ''),
    $sub['esforco_min'] !== null ? (int) $sub['esforco_min'] . ' min' : '',
    $dataBr(isset($sub['prazo_data']) ? (string) $sub['prazo_data'] : null),
]));
$aberta = $subStatus !== 'concluida';
?>
<li class="subtarefa<?= $aberta ? '' : ' subtarefa-feita' ?>">
<span class="subtarefa-texto"><span><?= e((string) $sub['descricao']) ?></span><?php if ($meta !== []): ?><span class="texto-sec"><?= e(implode(' · ', $meta)) ?></span><?php endif ?></span>
<?php if ($podeEditar && $aberta): ?>
<span class="subtarefa-acoes">
<form class="form-inline" method="post" action="<?= BASE ?>/demandas/<?= $idDemanda ?>/subtarefas/<?= (int) $sub['id'] ?>/concluir">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<button type="submit" class="botao-sec">Concluir<span class="sr-only"> <?= e((string) $sub['descricao']) ?></span></button>
</form>
<form class="form-inline" method="post" action="<?= BASE ?>/demandas/<?= $idDemanda ?>/subtarefas/<?= (int) $sub['id'] ?>/cancelar" data-confirmar="Remover a subtarefa “<?= e((string) $sub['descricao']) ?>”? Ela fica registrada na linha do tempo.">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<button type="submit" class="botao-perigo">Remover<span class="sr-only"> <?= e((string) $sub['descricao']) ?></span></button>
</form>
</span>
<?php endif ?>
</li>
<?php endforeach ?>
</ul>
<?php endif ?>
<?php if ($podeEditar): ?>
<details class="painel-acao">
<summary class="botao-sec">Adicionar subtarefa de 15 a 30 min</summary>
<form method="post" action="<?= BASE ?>/demandas/<?= $idDemanda ?>/subtarefas">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="sub-descricao">Descrição</label>
<input type="text" id="sub-descricao" name="descricao" required>
</div>
<div class="campo">
<label for="sub-responsavel">Responsável</label>
<select id="sub-responsavel" name="responsavel_id">
<option value="">—</option>
<?php foreach ($responsaveis as $resp): ?>
<option value="<?= (int) $resp['id'] ?>"><?= e((string) $resp['nome']) ?></option>
<?php endforeach ?>
</select>
</div>
<div class="campo">
<label for="sub-prazo">Prazo</label>
<input type="date" id="sub-prazo" name="prazo_data">
</div>
<div class="campo">
<label for="sub-esforco">Esforço</label>
<select id="sub-esforco" name="esforco_min">
<option value="">—</option>
<option value="15">15 min</option>
<option value="30">30 min</option>
</select>
</div>
<button type="submit" class="botao">Adicionar subtarefa</button>
</form>
</details>
<?php if ($roteiros !== []): ?>
<details class="painel-acao">
<summary class="botao-sec">Quebrar com roteiro</summary>
<form method="post" action="<?= BASE ?>/demandas/<?= $idDemanda ?>/roteiro" class="form-detalhe">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="template_id">Roteiro de quebra</label>
<select id="template_id" name="template_id" required>
<option value="">—</option>
<?php foreach ($roteiros as $roteiro): ?>
<option value="<?= (int) $roteiro['id'] ?>"><?= e($roteiro['nome']) ?></option>
<?php endforeach ?>
</select>
</div>
<button type="submit" class="botao">Aplicar roteiro</button>
</form>
</details>
<?php endif ?>
<?php endif ?>
</section>
<section class="cartao bloco-detalhe bloco-tempo" aria-labelledby="t-tempo">
<div class="cartao-cabeca">
<h2 id="t-tempo">Linha do tempo</h2>
<p class="texto-sec">somente leitura</p>
</div>
<ul class="linha-do-tempo">
<?php foreach ($timeline as $evt): ?>
<li>
<span class="timeline-campo"><?= e((string) $evt['campo_rotulo']) ?>: <?= e((string) $evt['antes']) ?> → <?= e((string) $evt['depois']) ?></span>
<span class="timeline-quando"><?= e((string) $evt['quando']) ?> · <?= e((string) ($evt['usuario_nome'] ?? '—')) ?><?= ($evt['origem'] ?? null) === 'mcp' ? ' · via Claude' : '' ?></span>
</li>
<?php endforeach ?>
</ul>
</section>
</div>
<aside class="detalhe-lateral" aria-label="Dados da demanda">
<section class="cartao bloco-detalhe" aria-labelledby="t-dados">
<h2 id="t-dados">Dados</h2>
<dl class="dados-demanda">
<div><dt>Bloco</dt><dd><?= e($cabecalho['bloco_nome']) ?></dd></div>
<div><dt>Origem</dt><dd><?= e($cabecalho['origem']) ?></dd></div>
<div><dt>Protocolo</dt><dd><?= e($cabecalho['referencia'] !== '' ? $cabecalho['referencia'] : '—') ?></dd></div>
<div><dt>Solicitante</dt><dd><?= e($cabecalho['solicitante'] !== '' ? $cabecalho['solicitante'] : '—') ?></dd></div>
<div><dt>Responsável</dt><dd><?= e($cabecalho['responsavel'] !== '' ? $cabecalho['responsavel'] : '—') ?></dd></div>
<div><dt>Tipo</dt><dd><?= e($cabecalho['tipo'] !== '' ? $cabecalho['tipo'] : '—') ?></dd></div>
<div><dt>Esforço</dt><dd><?= e($esforco !== '' ? $esforco : '—') ?></dd></div>
</dl>
<?php if (trim((string) ($demanda['descricao'] ?? '')) !== ''): ?>
<p class="descricao-demanda"><?= nl2br(e((string) $demanda['descricao'])) ?></p>
<?php endif ?>
</section>
<section class="cartao bloco-detalhe" aria-labelledby="t-deleg">
<h2 id="t-deleg">Delegações</h2>
<?php if ($delegacoes === []): ?>
<p class="texto-sec">Nenhuma delegação.</p>
<?php else: ?>
<ul class="lista-painel">
<?php foreach ($delegacoes as $del): ?>
<?php
$stDel = (string) ($del['status_cobranca'] ?? '');
$respostaDel = $del['resposta'] ?? null;
?>
<li class="item-lateral">
<p class="item-meta"><?= e((string) $del['para_usuario_nome']) ?> · retorno <?= e($dataBr((string) $del['prazo_retorno'])) ?> · <?= e($rotulosDelegacao[$stDel] ?? $stDel) ?></p>
<?php if ($respostaDel !== null && $respostaDel !== ''): ?>
<p><?= e((string) $respostaDel) ?></p>
<?php endif ?>
</li>
<?php endforeach ?>
</ul>
<?php endif ?>
<?php if ($podeEditar): ?>
<details class="painel-acao">
<summary class="botao-sec">Delegar parte desta demanda</summary>
<form method="post" action="<?= BASE ?>/demandas/<?= $idDemanda ?>/delegacoes">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="delegacao-para">Responsável</label>
<select id="delegacao-para" name="para_usuario_id" required>
<option value="">—</option>
<?php foreach ($usuarios as $usr): ?>
<option value="<?= (int) $usr['id'] ?>"><?= e((string) $usr['nome']) ?></option>
<?php endforeach ?>
</select>
</div>
<div class="campo">
<label for="delegacao-prazo">Prazo de retorno</label>
<input type="date" id="delegacao-prazo" name="prazo_retorno" required>
</div>
<button type="submit" class="botao">Delegar</button>
</form>
</details>
<?php endif ?>
</section>
<section class="cartao bloco-detalhe" aria-labelledby="t-anexos">
<h2 id="t-anexos">Anexos</h2>
<?php if ($anexos === []): ?>
<p class="texto-sec">Nenhum anexo.</p>
<?php else: ?>
<ul class="lista-anexos">
<?php foreach ($anexos as $doc): ?>
<li><a href="<?= BASE ?>/documentos/<?= (int) $doc['id'] ?>"><?= e((string) $doc['nome_arquivo']) ?></a> <span class="texto-sec"><?= e($kb((int) $doc['tamanho_bytes'])) ?></span></li>
<?php endforeach ?>
</ul>
<?php endif ?>
<?php if ($podeEditar): ?>
<details class="painel-acao">
<summary class="botao-sec">Anexar arquivo</summary>
<form method="post" action="<?= BASE ?>/demandas/<?= $idDemanda ?>/anexos" enctype="multipart/form-data">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="arquivo-demanda">Arquivo <span class="texto-sec">(pdf, docx, xlsx, odt, jpg, png · 10 MB)</span></label>
<input type="file" id="arquivo-demanda" name="arquivo" required>
</div>
<button type="submit" class="botao">Anexar</button>
</form>
</details>
<?php endif ?>
</section>
</aside>
</div>
<script src="<?= asset('/assets/js/detalhe.js') ?>" defer></script>
