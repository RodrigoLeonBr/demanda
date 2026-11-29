<?php
/** @var array<string,mixed> $demanda @var list<string> $destinos @var list<array<string,mixed>> $subtarefas @var array{feitas:int,total:int,minutos:int} $resumoSub @var list<array<string,mixed>> $timeline @var list<array<string,mixed>> $pessoas @var bool $podeEditar @var string $csrf @var string $erro @var string $aviso @var string $hoje @var array<string,string> $statusRotulos */
$status = (string) ($demanda['status'] ?? 'entrada');
$trilha = ['entrada', 'triagem', 'em_execucao', 'aguardando_terceiros', 'em_revisao', 'concluida'];
$formatarDataBr = static function (string $iso): string {
    if ($iso === '') {
        return '';
    }
    $dt = \DateTime::createFromFormat('Y-m-d', $iso);

    return $dt !== false ? $dt->format('d/m/Y') : $iso;
};
$exibirValorTimeline = static function (?string $valor) use ($formatarDataBr): string {
    if ($valor === null || $valor === '') {
        return '—';
    }
    $texto = (string) $valor;
    if (\DateTime::createFromFormat('Y-m-d', $texto) !== false) {
        return $formatarDataBr($texto);
    }

    return $texto;
};

$proximaDataIso = $demanda['proxima_acao_data'] !== null && $demanda['proxima_acao_data'] !== ''
    ? (string) $demanda['proxima_acao_data']
    : '';
$proximaDataExibir = $proximaDataIso !== '' ? $formatarDataBr($proximaDataIso) : '';
$acaoVencida = $proximaDataIso !== '' && $proximaDataIso < $hoje;
?>
<h1><?= e((string) $demanda['titulo']) ?></h1>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<?php if ($aviso !== ''): ?>
<p class="alerta" role="status"><?= e($aviso) ?></p>
<?php endif ?>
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
<?php if ($podeEditar): ?>
<form class="form-detalhe" method="post" action="/demandas/<?= (int) $demanda['id'] ?>">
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
<?php endif ?>
<section class="secao-detalhe">
<h2>Próximo passo</h2>
<?php if (trim((string) ($demanda['proxima_acao'] ?? '')) !== ''): ?>
<p class="<?= $acaoVencida ? 'acao-vencida' : '' ?>"><?= e((string) $demanda['proxima_acao']) ?><?php if ($proximaDataExibir !== ''): ?> · <?= e($proximaDataExibir) ?><?php endif ?></p>
<?php if ($podeEditar): ?>
<form method="post" action="/demandas/<?= (int) $demanda['id'] ?>">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<input type="hidden" name="feito" value="1">
<div class="campo">
<label for="proxima_acao_nova">Nova próxima ação</label>
<input type="text" id="proxima_acao_nova" name="proxima_acao" required>
</div>
<div class="campo">
<label for="proxima_acao_data_nova">Data</label>
<input type="date" id="proxima_acao_data_nova" name="proxima_acao_data" required>
</div>
<button type="submit" class="botao">Feito, definir o próximo</button>
</form>
<?php endif ?>
<?php else: ?>
<p class="texto-sec">Nenhuma ação definida.</p>
<?php endif ?>
</section>
<section class="secao-detalhe">
<h2>Subtarefas</h2>
<p><?= (int) $resumoSub['feitas'] ?> de <?= (int) $resumoSub['total'] ?> · faltam <?= (int) $resumoSub['minutos'] ?> min</p>
<ul class="lista-subtarefas">
<?php foreach ($subtarefas as $sub): ?>
<li>
<?= e((string) $sub['descricao']) ?>
<?php if ($podeEditar && (string) ($sub['status'] ?? '') !== 'concluida' && (string) ($sub['status'] ?? '') !== 'cancelada'): ?>
<form class="form-inline" method="post" action="/demandas/<?= (int) $demanda['id'] ?>/subtarefas/<?= (int) $sub['id'] ?>/concluir">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<button type="submit" class="botao-sec">Concluir</button>
</form>
<?php endif ?>
</li>
<?php endforeach ?>
</ul>
<?php if ($podeEditar): ?>
<form method="post" action="/demandas/<?= (int) $demanda['id'] ?>/subtarefas">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="sub-descricao">Descrição</label>
<input type="text" id="sub-descricao" name="descricao" required>
</div>
<div class="campo">
<label for="sub-responsavel">Responsável</label>
<input type="number" id="sub-responsavel" name="responsavel_id" min="1">
</div>
<div class="campo">
<label for="sub-prazo">Prazo</label>
<input type="date" id="sub-prazo" name="prazo_data">
</div>
<div class="campo">
<label for="sub-esforco">Esforço (min)</label>
<input type="number" id="sub-esforco" name="esforco_min" min="1">
</div>
<button type="submit" class="botao">Adicionar subtarefa</button>
</form>
<?php endif ?>
</section>
<section class="secao-detalhe">
<h2>Linha do tempo</h2>
<ul class="linha-do-tempo">
<?php foreach ($timeline as $evt): ?>
<li>
<span class="timeline-quando"><?= e((string) ($evt['quando'] ?? '')) ?></span>
<span class="timeline-usuario"><?= e((string) ($evt['usuario_nome'] ?? '—')) ?></span>
<span class="timeline-campo"><?= e((string) ($evt['campo'] ?? '')) ?></span>
<span class="timeline-valores"><?= e($exibirValorTimeline(isset($evt['valor_anterior']) ? (string) $evt['valor_anterior'] : null)) ?> → <?= e($exibirValorTimeline(isset($evt['valor_novo']) ? (string) $evt['valor_novo'] : null)) ?></span>
</li>
<?php endforeach ?>
</ul>
</section>
<script src="/assets/js/detalhe.js" defer></script>