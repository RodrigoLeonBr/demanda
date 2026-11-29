<?php
/** @var array<string,mixed>|null $pessoa @var string $csrf @var string $erro */
$editando = $pessoa !== null;
$tipo = $editando ? (string) $pessoa['tipo'] : 'externo';
?>
<h1><?= $editando ? e((string) $pessoa['nome']) : 'Nova pessoa' ?></h1>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<form method="post" action="<?= $editando ? '/pessoas/' . (int) $pessoa['id'] : '/pessoas' ?>">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="nome">Nome</label>
<input type="text" id="nome" name="nome" required value="<?= e((string) ($pessoa['nome'] ?? '')) ?>">
</div>
<div class="campo">
<label for="tipo">Tipo</label>
<select id="tipo" name="tipo">
<option value="interno"<?= $tipo === 'interno' ? ' selected' : '' ?>>Interno</option>
<option value="externo"<?= $tipo === 'externo' ? ' selected' : '' ?>>Externo</option>
</select>
</div>
<div class="campo">
<label for="orgao">Órgão</label>
<input type="text" id="orgao" name="orgao" value="<?= e((string) ($pessoa['orgao'] ?? '')) ?>">
</div>
<div class="campo">
<label for="cargo">Cargo</label>
<input type="text" id="cargo" name="cargo" value="<?= e((string) ($pessoa['cargo'] ?? '')) ?>">
</div>
<div class="campo">
<label for="email">E-mail</label>
<input type="email" id="email" name="email" value="<?= e((string) ($pessoa['email'] ?? '')) ?>">
</div>
<div class="campo">
<label for="telefone">Telefone</label>
<input type="tel" id="telefone" name="telefone" value="<?= e((string) ($pessoa['telefone'] ?? '')) ?>">
</div>
<div class="campo">
<label for="observacao">Observação</label>
<textarea id="observacao" name="observacao" rows="4"><?= e((string) ($pessoa['observacao'] ?? '')) ?></textarea>
</div>
<button type="submit" class="botao"><?= $editando ? 'Salvar' : 'Criar' ?></button>
</form>
<?php if ($editando && (int) ($pessoa['ativo'] ?? 1) === 1): ?>
<form method="post" action="<?= BASE ?>/pessoas/<?= (int) $pessoa['id'] ?>">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<button type="submit" name="desativar" value="1" class="botao-sec">Desativar</button>
</form>
<?php endif ?>
<p><a href="<?= BASE ?>/pessoas">Voltar à lista</a></p>