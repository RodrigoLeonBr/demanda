<?php
/** @var list<array<string,mixed>> $pessoas @var string|null $tipoFiltro @var string $csrf @var string $erro */
?>
<h1>Pessoas e órgãos</h1>
<p class="alerta" role="status">Não registre dados de pacientes nem de ouvidoria.</p>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<p>
<a href="/pessoas"<?= $tipoFiltro === null ? ' aria-current="page"' : '' ?>>Todas</a>
·
<a href="/pessoas?tipo=interno"<?= $tipoFiltro === 'interno' ? ' aria-current="page"' : '' ?>>Interno</a>
·
<a href="/pessoas?tipo=externo"<?= $tipoFiltro === 'externo' ? ' aria-current="page"' : '' ?>>Externo</a>
</p>
<p><a class="botao" href="/pessoas/novo">Nova pessoa</a></p>
<div class="cartao">
<table class="tabela">
<thead>
<tr>
<th>Nome</th>
<th>Tipo</th>
<th>Órgão</th>
<th>Demandas</th>
<th></th>
</tr>
</thead>
<tbody>
<?php foreach ($pessoas as $p): ?>
<tr>
<td><a href="/pessoas/<?= (int) $p['id'] ?>"><?= e((string) $p['nome']) ?></a></td>
<td><?= e((string) $p['tipo']) ?></td>
<td><?= e((string) ($p['orgao'] ?? '')) ?></td>
<td><?= e('solicitante em ' . (int) $p['qtd_solicitante'] . ' demandas') ?></td>
<td>
<form method="post" action="/pessoas/<?= (int) $p['id'] ?>/excluir">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<button type="submit" class="botao botao-secundario">Excluir</button>
</form>
</td>
</tr>
<?php endforeach ?>
</tbody>
</table>
</div>