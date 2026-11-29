<?php
/** @var string $aba @var string $filtroUsuario @var list<array{quando:string,entidade:string,campo:string,antes:string,depois:string,usuario_id:?int,usuario:string}> $alteracoes @var list<array{quando:string,email:string,ip:string,sucesso:int,motivo:string}> $acessos */
$queryChip = $filtroUsuario !== '' ? ['usuario' => $filtroUsuario] : [];
$hrefAlteracoes = '/admin/log' . ($queryChip !== [] ? '?' . http_build_query($queryChip) : '');
$queryAcessos = array_merge($queryChip, ['aba' => 'acessos']);
$hrefAcessos = '/admin/log?' . http_build_query($queryAcessos);
$hrefCsv = '/admin/log.csv' . ($filtroUsuario !== '' ? '?' . http_build_query(['usuario' => $filtroUsuario]) : '');
?>
<p class="migalha"><a href="<?= BASE ?>/admin">Administração</a> <span aria-hidden="true">›</span> Log</p>
<h1>Log de auditoria</h1>
<nav aria-label="Abas do log">
<ul class="chips">
<li><a href="<?= e($hrefAlteracoes) ?>"<?= $aba === 'alteracoes' ? ' aria-current="page"' : '' ?>>Alterações</a></li>
<li><a href="<?= e($hrefAcessos) ?>"<?= $aba === 'acessos' ? ' aria-current="page"' : '' ?>>Acessos</a></li>
</ul>
</nav>
<?php if ($aba === 'alteracoes'): ?>
<form class="form-filtros" method="get" action="<?= BASE ?>/admin/log">
<div class="campo">
<label for="filtro-usuario">Usuário</label>
<input id="filtro-usuario" name="usuario" type="number" min="1" step="1" value="<?= e($filtroUsuario) ?>" inputmode="numeric">
</div>
<p>
<button type="submit" class="botao">Filtrar</button>
<a class="botao" href="<?= e($hrefCsv) ?>">Exportar CSV</a>
</p>
</form>
<?php if ($alteracoes === []): ?>
<p class="vazio">Nenhum registro.</p>
<?php else: ?>
<div class="cartao">
<table class="tabela tabela-cartoes">
<thead>
<tr><th>Quando</th><th>Entidade</th><th>Campo</th><th>Antes</th><th>Depois</th><th>Usuário</th></tr>
</thead>
<tbody>
<?php foreach ($alteracoes as $linha): ?>
<tr>
<td data-rotulo="Quando"><?= e($linha['quando']) ?></td>
<td data-rotulo="Entidade"><?= e($linha['entidade']) ?></td>
<td data-rotulo="Campo"><?= e($linha['campo']) ?></td>
<td data-rotulo="Antes"><?= e($linha['antes']) ?></td>
<td data-rotulo="Depois"><?= e($linha['depois']) ?></td>
<td data-rotulo="Usuário"><?= e($linha['usuario']) ?></td>
</tr>
<?php endforeach ?>
</tbody>
</table>
</div>
<?php endif ?>
<?php else: ?>
<?php if ($acessos === []): ?>
<p class="vazio">Nenhum registro.</p>
<?php else: ?>
<div class="cartao">
<table class="tabela tabela-cartoes">
<thead>
<tr><th>Email</th><th>IP</th><th>Resultado</th><th>Quando</th></tr>
</thead>
<tbody>
<?php foreach ($acessos as $linha): ?>
<tr>
<td data-rotulo="Email"><?= e($linha['email']) ?></td>
<td data-rotulo="IP"><?= e($linha['ip']) ?></td>
<td data-rotulo="Resultado"><?php if ($linha['sucesso'] === 0): ?><span class="alerta">Falha</span><?php else: ?>Ok<?php endif ?></td>
<td data-rotulo="Quando"><?= e($linha['quando']) ?></td>
</tr>
<?php endforeach ?>
</tbody>
</table>
</div>
<?php endif ?>
<?php endif ?>