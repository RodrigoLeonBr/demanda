<?php
/** @var string $csrf @var string $erro */
?>
<h1>Entrar</h1>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<form method="post" action="/login">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="email">E-mail</label>
<input type="email" id="email" name="email" required autocomplete="username">
</div>
<div class="campo">
<label for="senha">Senha</label>
<input type="password" id="senha" name="senha" required autocomplete="current-password">
</div>
<button type="submit" class="botao">Entrar</button>
</form>
<p><a href="/senha/pedir">Esqueci minha senha</a></p>