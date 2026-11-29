<?php
/** @var string $csrf @var string $token @var string $erro */
?>
<a class="entrada-voltar" href="<?= BASE ?>/login"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6L6 18M6 6l12 12"/></svg>Cancelar</a>
<div class="entrada-cabeca">
<h1>Crie uma nova senha</h1>
<p class="texto-sec">O link vale por 30 minutos e só pode ser usado uma vez.</p>
</div>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<form class="entrada-form" method="post" action="<?= BASE ?>/senha/nova">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<input type="hidden" name="token" value="<?= e($token) ?>">
<div class="campo">
<label for="senha">Nova senha</label>
<div class="campo-senha">
<input type="password" id="senha" name="senha" required autocomplete="new-password" minlength="12" aria-describedby="requisitos">
<button type="button" class="alternar-senha" aria-controls="senha confirmacao" aria-pressed="false">Mostrar</button>
</div>
</div>
<div class="campo">
<label for="confirmacao">Repita a nova senha</label>
<input type="password" id="confirmacao" name="confirmacao" required autocomplete="new-password" minlength="12">
</div>
<ul class="requisitos" id="requisitos" aria-label="Requisitos da senha" aria-live="polite">
<li data-req="tamanho">Pelo menos 12 caracteres<span class="sr-only">, pendente</span></li>
<li data-req="mistura">Letras e números<span class="sr-only">, pendente</span></li>
<li data-req="iguais">As duas senhas são iguais<span class="sr-only">, pendente</span></li>
</ul>
<button type="submit" class="botao botao-entrada">Salvar senha</button>
</form>
<p class="entrada-nota">Ao salvar, as sessões abertas desta conta em outros aparelhos são encerradas.</p>
