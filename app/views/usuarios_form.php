<?php
/** @var array<string,mixed>|null $usuario @var array<int,string> $matriz @var list<array<string,mixed>> $blocos @var string $csrf @var string $erro @var string $aviso */
$novo = $usuario === null;
$papel = $novo ? 'servidor' : (string) $usuario['papel'];
$mostrarMatriz = !$novo && $papel !== 'diretor';
?>
<h1><?= $novo ? 'Novo usuário' : e((string) $usuario['nome']) ?></h1>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<?php if ($aviso !== ''): ?>
<p class="alerta" role="status"><?= e($aviso) ?></p>
<?php endif ?>
<form method="post" action="<?= $novo ? '/usuarios' : '/usuarios/' . (int) $usuario['id'] ?>">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="nome">Nome</label>
<input type="text" id="nome" name="nome" required value="<?= e((string) ($usuario['nome'] ?? '')) ?>">
</div>
<div class="campo">
<label for="email">E-mail</label>
<input type="email" id="email" name="email" required value="<?= e((string) ($usuario['email'] ?? '')) ?>">
</div>
<?php if (!$novo): ?>
<div class="campo">
<label for="papel">Papel</label>
<select id="papel" name="papel">
<option value="diretor"<?= $papel === 'diretor' ? ' selected' : '' ?>>Diretor</option>
<option value="servidor"<?= $papel === 'servidor' ? ' selected' : '' ?>>Servidor</option>
<option value="consulta"<?= $papel === 'consulta' ? ' selected' : '' ?>>Consulta</option>
</select>
</div>
<p><label class="opcao-linha"><input type="checkbox" name="ativo" value="1"<?= (int) ($usuario['ativo'] ?? 1) === 1 ? ' checked' : '' ?>> Usuário ativo</label></p>
<?php if ($mostrarMatriz): ?>
<h2>Permissão por bloco</h2>
<div class="cartao">
<table class="tabela">
<thead>
<tr>
<th>Bloco</th>
<th>Acesso</th>
</tr>
</thead>
<tbody>
<?php foreach ($blocos as $bloco): ?>
<?php
$bid = (int) $bloco['id'];
$nivelAtual = $matriz[$bid] ?? 'nenhum';
?>
<tr>
<td><?= e((string) $bloco['nome']) ?></td>
<td>
<div class="campo">
<label class="sr-only" for="matriz-<?= $bid ?>">Acesso em <?= e((string) $bloco['nome']) ?></label>
<select id="matriz-<?= $bid ?>" name="matriz[<?= $bid ?>]">
<option value="nenhum"<?= $nivelAtual === 'nenhum' ? ' selected' : '' ?>>Nenhum</option>
<option value="leitura"<?= $nivelAtual === 'leitura' ? ' selected' : '' ?>>Leitura</option>
<?php if ($papel !== 'consulta'): ?>
<option value="edicao"<?= $nivelAtual === 'edicao' ? ' selected' : '' ?>>Edição</option>
<?php endif ?>
</select>
</div>
</td>
</tr>
<?php endforeach ?>
</tbody>
</table>
</div>
<?php endif ?>
<?php endif ?>
<button type="submit" class="botao"><?= $novo ? 'Criar usuário' : 'Salvar' ?></button>
</form>
<?php if (!$novo): ?>
<form method="post" action="<?= BASE ?>/usuarios/<?= (int) $usuario['id'] ?>/redefinir">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<button type="submit" class="botao-sec">Enviar link de redefinição de senha</button>
</form>
<?php endif ?>
<p><a href="<?= BASE ?>/usuarios">Voltar à lista</a></p>