<?php
/** @var list<array<string,mixed>> $usuarios */
?>
<h1>Usuários</h1>
<p><a class="botao" href="<?= BASE ?>/usuarios/novo">Novo usuário</a></p>
<div class="cartao">
<table class="tabela tabela-cartoes">
<thead>
<tr><th>Nome</th><th>E-mail</th><th>Papel</th><th>Último acesso</th></tr>
</thead>
<tbody>
<?php foreach ($usuarios as $u): ?>
<tr>
<td data-rotulo="Nome"><a href="<?= BASE ?>/usuarios/<?= (int) $u['id'] ?>"><?= e((string) $u['nome']) ?></a></td>
<td data-rotulo="E-mail"><?= e((string) $u['email']) ?></td>
<td data-rotulo="Papel"><?= e(Services\Usuarios::ROTULOS_PAPEL[(string) $u['papel']] ?? (string) $u['papel']) ?></td>
<td data-rotulo="Último acesso"><?= e((string) ($u['ultimo_acesso_fmt'] ?? 'nunca')) ?></td>
</tr>
<?php endforeach ?>
</tbody>
</table>
</div>
