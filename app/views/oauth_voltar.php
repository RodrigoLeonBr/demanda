<?php
/** @var ?string $erro @var ?string $destino */
?>
<div class="entrada-cabeca">
<?php if ($erro !== null): ?>
<h1>Autorização recusada</h1>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php else: ?>
<h1>Pronto</h1>
<p class="texto-sec">Voltando ao Claude. Se nada acontecer, <a href="<?= e((string) $destino) ?>">continue por aqui</a>.</p>
<?php endif ?>
</div>
