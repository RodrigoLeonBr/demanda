<?php
/** @var string $csrf @var string $erro @var ?string $email */
?>
<div class="entrada-cabeca">
<h1>Entrar</h1>
<p class="texto-sec">Use seu e-mail institucional e sua senha.</p>
</div>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<form class="entrada-form" method="post" action="<?= BASE ?>/login">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="email">E-mail institucional</label>
<input type="email" id="email" name="email" required autocomplete="username" placeholder="nome@saudeamericana.com.br" value="<?= e($email ?? '') ?>">
</div>
<div class="campo">
<label for="senha">Senha</label>
<div class="campo-senha">
<input type="password" id="senha" name="senha" required autocomplete="current-password">
<button type="button" class="alternar-senha" aria-controls="senha" aria-pressed="false">Mostrar</button>
</div>
</div>
<label class="campo-check"><input type="checkbox" name="lembrar" value="1"> Manter conectado por 30 dias</label>
<button type="submit" class="botao botao-entrada">Entrar</button>
<a class="entrada-link" href="<?= BASE ?>/senha/pedir">Esqueci minha senha</a>
</form>
<p class="entrada-nota"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10.5" width="14" height="10" rx="2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/></svg>Uso restrito a contas @saudeamericana.com.br. Não marque "manter conectado" em computador compartilhado.</p>
