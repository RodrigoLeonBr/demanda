<?php
/** @var list<array<string,mixed>> $pessoas @var string|null $tipoFiltro @var string $csrf @var string $erro */
$filtros = ['' => ['/pessoas', 'Todas'], 'interno' => ['/pessoas?tipo=interno', 'Internos'], 'externo' => ['/pessoas?tipo=externo', 'Externos']];
?>
<h1>Pessoas e órgãos</h1>
<p class="aviso-info">Não registre dados de pacientes nem de ouvidoria.</p>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<nav aria-label="Filtrar por tipo">
<ul class="chips">
<?php foreach ($filtros as $tipo => [$href, $rotulo]): ?>
<li><a href="<?= e($href) ?>"<?= ($tipoFiltro ?? '') === $tipo ? ' aria-current="page"' : '' ?>><?= e($rotulo) ?></a></li>
<?php endforeach ?>
</ul>
</nav>
<p><a class="botao" href="<?= BASE ?>/pessoas/novo">Nova pessoa</a></p>
<?php if ($pessoas === []): ?>
<p class="vazio">Nenhuma pessoa ou órgão cadastrado neste filtro.</p>
<?php else: ?>
<div class="cartao">
<table class="tabela tabela-cartoes">
<thead>
<tr><th>Nome</th><th>Tipo</th><th>Órgão</th><th>Uso</th><th><span class="sr-only">Ações</span></th></tr>
</thead>
<tbody>
<?php foreach ($pessoas as $p): ?>
<tr>
<td data-rotulo="Nome"><a href="<?= BASE ?>/pessoas/<?= (int) $p['id'] ?>"><?= e((string) $p['nome']) ?></a></td>
<td data-rotulo="Tipo"><?= e(ucfirst((string) $p['tipo'])) ?></td>
<td data-rotulo="Órgão"><?= e((string) ($p['orgao'] ?? '')) ?></td>
<td data-rotulo="Uso"><?= e('solicitante em ' . (int) $p['qtd_solicitante'] . ((int) $p['qtd_solicitante'] === 1 ? ' demanda' : ' demandas')) ?></td>
<td data-rotulo="">
<form method="post" action="<?= BASE ?>/pessoas/<?= (int) $p['id'] ?>/excluir" data-confirmar="Excluir <?= e((string) $p['nome']) ?>? Não dá para desfazer.">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<button type="submit" class="botao-perigo">Excluir<span class="sr-only"> <?= e((string) $p['nome']) ?></span></button>
</form>
</td>
</tr>
<?php endforeach ?>
</tbody>
</table>
</div>
<?php endif ?>
