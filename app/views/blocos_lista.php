<?php
/** @var list<array<string,mixed>> $blocos @var bool $diretor @var string $csrf @var string|null $confirmadoEm @var string $erro */
?>
<h1>Blocos</h1>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<?php if ($confirmadoEm !== null): ?>
<p>Lista confirmada em <?= e($confirmadoEm) ?></p>
<?php endif ?>
<?php if ($diretor): ?>
<p>
<form method="post" action="/blocos/confirmar" class="form-inline">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<button type="submit" class="botao">Confirmar lista de blocos</button>
</form>
</p>
<?php endif ?>
<div class="cartao">
<table class="tabela">
<thead>
<tr>
<th>Nome</th>
<th>Sigla</th>
<th>Paleta</th>
<?php if ($diretor): ?>
<th></th>
<?php endif ?>
</tr>
</thead>
<tbody>
<?php foreach ($blocos as $b): ?>
<?php
$paleta = $b['paleta'] !== null ? (int) $b['paleta'] : 0;
$classeBloco = $paleta >= 1 && $paleta <= 12 ? 'bloco-' . $paleta : 'bloco-0';
?>
<tr>
<td><a href="/blocos/<?= (int) $b['id'] ?>"><?= e((string) $b['nome']) ?></a></td>
<td><?= e((string) ($b['sigla'] ?? '')) ?></td>
<td><span class="chip-bloco <?= e($classeBloco) ?>"><?= e((string) ($b['sigla'] ?? $b['nome'])) ?></span></td>
<?php if ($diretor): ?>
<td>
<form method="post" action="/blocos/<?= (int) $b['id'] ?>/excluir">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<button type="submit" class="botao botao-secundario">Excluir</button>
</form>
</td>
<?php endif ?>
</tr>
<?php endforeach ?>
</tbody>
</table>
</div>