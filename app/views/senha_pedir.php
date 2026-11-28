<?php
/** @var string $csrf @var string $msg */
?>
<h1>Esqueci minha senha</h1>
<?php if ($msg !== ''): ?>
<p role="status"><?= e($msg) ?></p>
<?php endif ?>
<form method="post" action="/senha/pedir">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="email">E-mail</label>
<input type="email" id="email" name="email" required autocomplete="username">
</div>
<button type="submit" class="botao">Enviar link</button>
</form>
<p><a href="/login">Voltar ao login</a></p>