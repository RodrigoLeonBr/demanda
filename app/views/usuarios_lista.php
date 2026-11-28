<?php
/** @var list<array<string,mixed>> $usuarios */
?>
<h1>Usuários</h1>
<p><a class="botao" href="/usuarios/novo">Novo usuário</a></p>
<div class="cartao">
<table class="tabela">
<thead>
<tr>
<th>Nome</th>
<th>E-mail</th>
<th>Papel</th>
<th>Último acesso</th>
</tr>
</thead>
<tbody>
<?php foreach ($usuarios as $u): ?>
<tr>
<td><a href="/usuarios/<?= (int) $u['id'] ?>"><?= e((string) $u['nome']) ?></a></td>
<td><?= e((string) $u['email']) ?></td>
<td><?= e((string) $u['papel']) ?></td>
<td><?= e((string) ($u['ultimo_acesso_fmt'] ?? 'nunca')) ?></td>
</tr>
<?php endforeach ?>
</tbody>
</table>
</div>