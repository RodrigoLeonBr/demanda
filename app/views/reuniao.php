<?php
/** @var array{id:int,titulo:string,data_hora:string,status:string,itens:list<array<string,mixed>>} $ata @var list<array{id:int|string,nome:string}> $usuarios @var bool $pode_gravar @var string $csrf @var string $erro */
$idReuniao = (int) $ata['id'];
$agendada = ($ata['status'] ?? '') === 'agendada';
$dataBr = static function (string $dataHora): string {
    $dt = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $dataHora);

    return $dt !== false ? $dt->format('d/m/Y H:i') : $dataHora;
};
?>
<p class="migalha"><a href="<?= BASE ?>/reunioes">Reuniões</a> <span aria-hidden="true">›</span> <?= e($ata['titulo']) ?></p>
<p class="texto-sec">Modo reunião</p>
<h1><?= e($ata['titulo']) ?></h1>
<?php if (!$agendada): ?>
<p class="texto-sec"><?= ($ata['status'] ?? '') === 'realizada' ? 'Reunião realizada.' : 'Reunião cancelada.' ?></p>
<?php endif ?>
<p class="item-meta"><?= e($dataBr((string) $ata['data_hora'])) ?><?= ($ata['local'] ?? '') !== '' ? ' · ' . e((string) $ata['local']) : '' ?></p>
<?php if (($ata['pauta'] ?? '') !== ''): ?>
<p class="painel-nota"><?= nl2br(e((string) $ata['pauta'])) ?></p>
<?php endif ?>
<?php if ($pode_gravar && $agendada): ?>
<p><a href="<?= BASE ?>/reunioes/<?= $idReuniao ?>/editar" class="botao-sec">Editar dados</a></p>
<?php endif ?>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<?php if ($pode_gravar && $agendada): ?>
<form method="post" action="<?= BASE ?>/reunioes/<?= $idReuniao ?>/decisoes" class="form-detalhe">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="texto-decisao">Nova decisão</label>
<textarea id="texto-decisao" name="texto" required rows="3"></textarea>
</div>
<button type="submit" class="botao">Registrar decisão</button>
</form>
<?php endif ?>
<?php if ($ata['itens'] === []): ?>
<p class="vazio">Nenhuma decisão registrada.</p>
<?php else: ?>
<ol class="lista-painel">
<?php foreach ($ata['itens'] as $item): ?>
<?php
$itemId = (int) $item['id'];
$demandaId = $item['demanda_id'] ?? null;
$descarte = $item['descarte_motivo'] ?? null;
$temDemanda = $demandaId !== null;
$temDescarte = $descarte !== null && $descarte !== '';
$podeAcao = $pode_gravar && $agendada && !$temDemanda && !$temDescarte;
?>
<li class="item-painel">
<p><?= e((string) $item['texto_decisao']) ?></p>
<?php if ($temDemanda): ?>
<p class="item-meta">
<a href="<?= BASE ?>/demandas/<?= (int) $demandaId ?>"><?= e((string) ($item['demanda_titulo'] ?? 'Demanda')) ?></a>
· <?= e((string) ($item['demanda_status'] ?? '')) ?>
</p>
<?php endif ?>
<?php if ($temDescarte): ?>
<p class="item-meta">Descartado: <?= e((string) $descarte) ?></p>
<?php endif ?>
<?php if ($podeAcao): ?>
<form method="post" action="<?= BASE ?>/reunioes/<?= $idReuniao ?>/itens/<?= $itemId ?>/converter" class="form-detalhe">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="resp-<?= $itemId ?>">Responsável</label>
<select id="resp-<?= $itemId ?>" name="responsavel_id" required>
<option value="">—</option>
<?php foreach ($usuarios as $u): ?>
<option value="<?= (int) $u['id'] ?>"><?= e((string) $u['nome']) ?></option>
<?php endforeach ?>
</select>
</div>
<div class="campo">
<label for="prazo-<?= $itemId ?>">Prazo</label>
<input type="date" id="prazo-<?= $itemId ?>" name="prazo_data" required>
</div>
<button type="submit" class="botao-sec">Converter em demanda</button>
</form>
<form method="post" action="<?= BASE ?>/reunioes/<?= $idReuniao ?>/itens/<?= $itemId ?>/descartar" class="form-detalhe">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="motivo-<?= $itemId ?>">Motivo do descarte</label>
<input type="text" id="motivo-<?= $itemId ?>" name="motivo" required>
</div>
<button type="submit" class="botao-sec">Descartar</button>
</form>
<?php endif ?>
</li>
<?php endforeach ?>
</ol>
<?php endif ?>
<?php if ($pode_gravar && $agendada): ?>
<form method="post" action="<?= BASE ?>/reunioes/<?= $idReuniao ?>/encerrar" class="botoes">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<button type="submit" class="botao">Encerrar</button>
</form>
<?php endif ?>