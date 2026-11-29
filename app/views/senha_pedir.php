<?php
/** @var string $csrf @var string $msg */
?>
<a class="entrada-voltar" href="<?= BASE ?>/login"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>Voltar para o login</a>
<div class="entrada-cabeca">
<h1>Redefinir senha</h1>
<p class="texto-sec">Informe seu e-mail institucional. Enviaremos um link para você criar uma nova senha.</p>
</div>
<?php if ($msg !== ''): ?>
<p class="entrada-ok" role="status"><?= e($msg) ?></p>
<?php endif ?>
<form class="entrada-form" method="post" action="<?= BASE ?>/senha/pedir">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="email">E-mail institucional</label>
<input type="email" id="email" name="email" required autocomplete="username" placeholder="nome@saudeamericana.com.br">
</div>
<button type="submit" class="botao botao-entrada">Enviar link</button>
</form>
<p class="entrada-nota"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>Por segurança, a resposta é a mesma para e-mails cadastrados ou não. Sem acesso ao e-mail, peça ao Diretor que envie o link pela tela de usuários.</p>
