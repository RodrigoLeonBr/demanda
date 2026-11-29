<?php
/** @var string $csrf @var string $erro @var array<string,mixed> $entrada @var int|null $reuniao_id */
$v = static fn (string $c): string => e((string) ($entrada[$c] ?? ''));
$editando = isset($reuniao_id) && $reuniao_id !== null;
$acao = $editando ? BASE . '/reunioes/' . (int) $reuniao_id : BASE . '/reunioes';
?>
<p class="migalha"><a href="<?= BASE ?>/reunioes">Reuniões</a> <span aria-hidden="true">›</span> <?= $editando ? e((string) ($entrada['titulo'] ?? 'Editar')) : 'Nova' ?></p>
<h1><?= $editando ? 'Editar reunião' : 'Nova reunião' ?></h1>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<form method="post" action="<?= $acao ?>" class="form-detalhe">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="titulo">Título</label>
<input type="text" id="titulo" name="titulo" required value="<?= $v('titulo') ?>">
</div>
<div class="campo">
<label for="data_hora">Data e hora</label>
<input type="datetime-local" id="data_hora" name="data_hora" required value="<?= $v('data_hora') ?>">
</div>
<div class="campo">
<label for="local">Local</label>
<input type="text" id="local" name="local" value="<?= $v('local') ?>">
</div>
<div class="campo">
<label for="pauta">Pauta</label>
<textarea id="pauta" name="pauta" rows="4"><?= $v('pauta') ?></textarea>
</div>
<div class="campo">
<label for="calendario_destino">Calendário</label>
<select id="calendario_destino" name="calendario_destino">
<option value="nenhum"<?= ($entrada['calendario_destino'] ?? 'nenhum') === 'nenhum' ? ' selected' : '' ?>>Nenhum</option>
<option value="compartilhado"<?= ($entrada['calendario_destino'] ?? '') === 'compartilhado' ? ' selected' : '' ?>>Compartilhado</option>
<option value="pessoal"<?= ($entrada['calendario_destino'] ?? '') === 'pessoal' ? ' selected' : '' ?>>Pessoal</option>
<option value="ambos"<?= ($entrada['calendario_destino'] ?? '') === 'ambos' ? ' selected' : '' ?>>Ambos</option>
</select>
</div>
<div class="botoes">
<button type="submit" class="botao"><?= $editando ? 'Salvar alterações' : 'Agendar' ?></button>
<a href="<?= $editando ? BASE . '/reunioes/' . (int) $reuniao_id : BASE . '/reunioes' ?>" class="botao-sec">Cancelar</a>
</div>
</form>
