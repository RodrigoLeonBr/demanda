<?php
/** @var array<string,mixed> $bloco @var string $csrf @var string $erro @var bool $podeEditar */
$paleta = $bloco['paleta'] !== null ? (int) $bloco['paleta'] : 1;
?>
<h1><?= e((string) $bloco['nome']) ?></h1>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<?php if ($podeEditar): ?>
<form method="post" action="<?= BASE ?>/blocos/<?= (int) $bloco['id'] ?>">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="nome">Nome</label>
<input type="text" id="nome" name="nome" required value="<?= e((string) $bloco['nome']) ?>">
</div>
<div class="campo">
<label for="sigla">Sigla</label>
<input type="text" id="sigla" name="sigla" required value="<?= e((string) ($bloco['sigla'] ?? '')) ?>">
</div>
<div class="campo">
<label for="descricao">Descrição</label>
<input type="text" id="descricao" name="descricao" value="<?= e((string) ($bloco['descricao'] ?? '')) ?>">
</div>
<div class="campo">
<label for="paleta">Paleta</label>
<select id="paleta" name="paleta">
<?php for ($n = 1; $n <= 12; $n++): ?>
<option value="<?= $n ?>"<?= $paleta === $n ? ' selected' : '' ?>><?= $n ?></option>
<?php endfor ?>
</select>
</div>
<p><label class="opcao-linha"><input type="checkbox" name="ativo" value="1"<?= (int) ($bloco['ativo'] ?? 1) === 1 ? ' checked' : '' ?>> Bloco ativo</label></p>
<button type="submit" class="botao">Salvar</button>
</form>
<?php else: ?>
<dl>
<dt>Nome</dt>
<dd><?= e((string) $bloco['nome']) ?></dd>
<dt>Sigla</dt>
<dd><?= e((string) ($bloco['sigla'] ?? '')) ?></dd>
</dl>
<?php endif ?>