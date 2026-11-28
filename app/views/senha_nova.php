<?php
/** @var string $csrf @var string $token @var string $erro */
?>
<h1>Nova senha</h1>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<form method="post" action="/senha/nova">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<input type="hidden" name="token" value="<?= e($token) ?>">
<div class="campo">
<label for="senha">Nova senha</label>
<input type="password" id="senha" name="senha" required autocomplete="new-password" minlength="12">
</div>
<div class="campo">
<label for="confirmacao">Confirmar senha</label>
<input type="password" id="confirmacao" name="confirmacao" required autocomplete="new-password" minlength="12">
</div>
<button type="submit" class="botao">Salvar senha</button>
</form>
<p><a href="/senha/pedir">Pedir novo link</a></p>