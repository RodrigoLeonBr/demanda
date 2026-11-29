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
<form method="post" action="<?= BASE ?>/blocos/confirmar" class="botoes">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<button type="submit" class="botao">Confirmar lista de blocos</button>
</form>
<?php endif ?>
<div class="cartao">
<table class="tabela tabela-cartoes">
<thead>
<tr>
<th>Nome</th>
<th>Sigla</th>
<th>Cor</th>
<th>Abertas</th>
<th>Atrasadas</th>
<th>Travadas</th>
<th>Esforço</th>
<?php if ($diretor): ?>
<th><span class="sr-only">Ações</span></th>
<?php endif ?>
</tr>
</thead>
<tbody>
<?php foreach ($blocos as $b): ?>
<tr>
<td data-rotulo="Nome"><a href="<?= BASE ?>/blocos/<?= (int) $b['id'] ?>"><?= e((string) $b['nome']) ?></a></td>
<td data-rotulo="Sigla"><?= e((string) ($b['sigla'] ?? '')) ?></td>
<td data-rotulo="Cor"><span class="chip-bloco <?= e(Services\Blocos::classePaleta($b['paleta'] ?? null)) ?>"><?= e((string) ($b['sigla'] ?? $b['nome'])) ?></span></td>
<td data-rotulo="Abertas"><?= (int) ($b['abertas'] ?? 0) ?></td>
<td data-rotulo="Atrasadas"><?= (int) ($b['atrasadas'] ?? 0) ?></td>
<td data-rotulo="Travadas"><?= (int) ($b['travadas'] ?? 0) ?></td>
<td data-rotulo="Esforço"><?= (int) ($b['esforco'] ?? 0) ?> min</td>
<?php if ($diretor): ?>
<td data-rotulo=""><?php if ((string) $b['nome'] !== 'A classificar'): ?>
<form method="post" action="<?= BASE ?>/blocos/<?= (int) $b['id'] ?>/excluir" data-confirmar="Excluir o bloco <?= e((string) $b['nome']) ?>? Não dá para desfazer.">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<button type="submit" class="botao-perigo">Excluir<span class="sr-only"> <?= e((string) $b['nome']) ?></span></button>
</form>
<?php endif ?></td>
<?php endif ?>
</tr>
<?php endforeach ?>
</tbody>
</table>
</div>