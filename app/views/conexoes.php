<?php
/** @var list<array<string,mixed>> $conexoes @var string $csrf @var bool $diretor @var string $endereco */
$quando = static fn (?string $v): string => $v === null ? '—' : date('d/m/Y H:i', (int) strtotime($v));
?>
<h1>Conexões</h1>
<p class="texto-sec">Apps de IA autorizados a usar o SCDA em seu nome. Para conectar o Claude, adicione um conector personalizado com o endereço <code><?= e($endereco) ?></code>.</p>
<?php if ($conexoes === []): ?>
<p class="texto-sec">Nenhuma conexão ativa.</p>
<?php else: ?>
<div class="cartao">
<table class="tabela tabela-cartoes">
<thead>
<tr><th>App</th><?php if ($diretor): ?><th>Usuário</th><?php endif ?><th>Acesso</th><th>Autorizado em</th><th>Último uso</th><th><span class="sr-only">Ações</span></th></tr>
</thead>
<tbody>
<?php foreach ($conexoes as $c): ?>
<tr>
<td data-rotulo="App"><?= e((string) $c['cliente_nome']) ?></td>
<?php if ($diretor): ?><td data-rotulo="Usuário"><?= e((string) $c['usuario_nome']) ?></td><?php endif ?>
<td data-rotulo="Acesso"><?= str_contains((string) $c['escopo'], 'escrever') ? 'Ler e alterar' : 'Só ler' ?></td>
<td data-rotulo="Autorizado em"><?= e($quando($c['criado_em'])) ?></td>
<td data-rotulo="Último uso"><?= e($quando($c['ultimo_uso_em'])) ?></td>
<td data-rotulo="">
<form method="post" action="<?= BASE ?>/conexoes/<?= (int) $c['id'] ?>/revogar" data-confirmar="Revogar o acesso de <?= e((string) $c['cliente_nome']) ?>? O app precisará ser autorizado de novo.">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<button type="submit" class="botao-perigo">Revogar<span class="sr-only"> <?= e((string) $c['cliente_nome']) ?></span></button>
</form>
</td>
</tr>
<?php endforeach ?>
</tbody>
</table>
</div>
<?php endif ?>
