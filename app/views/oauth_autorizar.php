<?php
/** @var string $csrf @var string $cliente @var string $usuario @var list<string> $escopo @var array<string,string> $campos */
$rotulos = ['ler' => 'Ver suas demandas, subtarefas, delegações e reuniões', 'escrever' => 'Criar e alterar demandas, subtarefas, delegações e reuniões em seu nome'];
?>
<div class="entrada-cabeca">
<h1>Autorizar <?= e($cliente) ?>?</h1>
<p class="texto-sec"><?= e($cliente) ?> vai acessar o SCDA como <strong><?= e($usuario) ?></strong>, com as mesmas permissões de bloco que você tem aqui.</p>
</div>
<form class="entrada-form" method="post" action="<?= BASE ?>/oauth/autorizar">
<ul class="texto-sec">
<?php foreach ($escopo as $item): ?>
<li><?= e($rotulos[$item] ?? $item) ?></li>
<?php endforeach ?>
</ul>
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<?php foreach ($campos as $nome => $valor): ?>
<input type="hidden" name="<?= e((string) $nome) ?>" value="<?= e((string) $valor) ?>">
<?php endforeach ?>
<button type="submit" name="decisao" value="autorizar" class="botao botao-entrada">Autorizar</button>
<button type="submit" name="decisao" value="negar" class="botao-sec">Cancelar</button>
</form>
<p class="entrada-nota">Você pode revogar este acesso a qualquer momento em Conexões.</p>
