<?php
/** @var list<array{id:int,nome:string}> $roteiros */
?>
<p class="migalha"><a href="<?= BASE ?>/admin">Administração</a> <span aria-hidden="true">›</span> Roteiros</p>
<h1>Roteiros</h1>
<?php if ($roteiros === []): ?>
<p class="vazio">Nenhum roteiro cadastrado.</p>
<?php else: ?>
<ul class="lista-painel">
<?php foreach ($roteiros as $roteiro): ?>
<li class="item-painel"><?= e($roteiro['nome']) ?></li>
<?php endforeach ?>
</ul>
<?php endif ?>