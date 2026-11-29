<?php
/** @var array{backup:string,resultado:string,restauracao:string} $operacao @var array{configurado:bool,falhas_calendario:int} $integracoes */
?>
<h1>Administração</h1>
<nav class="cartao" aria-label="Cadastros">
<ul class="lista-cadastros">
<li><a href="<?= BASE ?>/usuarios">Usuários</a></li>
<li><a href="<?= BASE ?>/blocos">Blocos</a></li>
<li><a href="<?= BASE ?>/pessoas">Pessoas e órgãos</a></li>
<li><a href="<?= BASE ?>/admin/roteiros">Roteiros</a></li>
<li><a href="<?= BASE ?>/admin/parametros">Parâmetros</a></li>
<li><a href="<?= BASE ?>/admin/log">Log de auditoria</a></li>
</ul>
</nav>
<section class="cartao">
<h2>Operação</h2>
<dl class="dados-demanda">
<div><dt>Backup</dt><dd><?= e($operacao['backup']) ?></dd></div>
<div><dt>Resultado</dt><dd><?= e($operacao['resultado']) ?></dd></div>
<div><dt>Restauração</dt><dd><?= e($operacao['restauracao']) ?></dd></div>
</dl>
</section>
<section class="cartao">
<h2>Integrações</h2>
<dl class="dados-demanda">
<div><dt>Apps Script</dt><dd><?= e($integracoes['configurado'] ? 'Configurado' : 'Não configurado') ?></dd></div>
<div><dt>Falhas de calendário</dt><dd><?= (int) $integracoes['falhas_calendario'] ?></dd></div>
</dl>
</section>