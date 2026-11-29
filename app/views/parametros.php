<?php
/** @var list<array{chave:string,valor:string,descricao:?string}> $somenteLeitura @var array<string,string> $valores @var string $csrf @var string $erro */
?>
<p class="migalha"><a href="<?= BASE ?>/admin">Administração</a> <span aria-hidden="true">›</span> Parâmetros</p>
<h1>Parâmetros</h1>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<form method="post" action="<?= BASE ?>/admin/parametros" class="form-detalhe cartao">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="dias_prazo_atencao">Dias de atenção</label>
<input type="number" id="dias_prazo_atencao" name="dias_prazo_atencao" min="1" max="30" required value="<?= e($valores['dias_prazo_atencao'] ?? '') ?>">
</div>
<div class="campo">
<label for="dias_prazo_critico">Dias críticos</label>
<input type="number" id="dias_prazo_critico" name="dias_prazo_critico" min="1" max="30" required value="<?= e($valores['dias_prazo_critico'] ?? '') ?>">
</div>
<div class="campo">
<label for="dias_estagnacao">Dias para travar</label>
<input type="number" id="dias_estagnacao" name="dias_estagnacao" min="1" max="30" required value="<?= e($valores['dias_estagnacao'] ?? '') ?>">
</div>
<p><button type="submit" class="botao">Salvar</button></p>
</form>
<?php if ($somenteLeitura !== []): ?>
<h2>Demais parâmetros</h2>
<dl class="dados-demanda">
<?php foreach ($somenteLeitura as $linha): ?>
<div>
<dt><?= e($linha['chave']) ?></dt>
<dd><?= e($linha['valor']) ?><?php if ($linha['descricao'] !== null && $linha['descricao'] !== ''): ?> <span class="texto-sec">— <?= e($linha['descricao']) ?></span><?php endif ?></dd>
</div>
<?php endforeach ?>
</dl>
<?php endif ?>