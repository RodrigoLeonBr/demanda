<?php
/** @var array<string,mixed> $painel @var list<array{id:int,titulo:string,hora:string}> $reunioes_hoje */
$c = $painel['contadores'];
$reunioes_hoje = $reunioes_hoje ?? [];
?>
<p class="painel-data"><?= e($painel['data_rotulo']) ?></p>
<h1>Hoje</h1>
<ul class="contadores" aria-label="Resumo do dia">
<li class="contador<?= $c['atrasadas'] > 0 ? ' contador-atrasado' : '' ?>"><strong><?= (int) $c['atrasadas'] ?></strong><span><?= $c['atrasadas'] === 1 ? 'Atrasada' : 'Atrasadas' ?></span></li>
<li class="contador<?= $c['vencem'] > 0 ? ' contador-atencao' : '' ?>"><strong><?= (int) $c['vencem'] ?></strong><span>Vencem até <?= e($painel['vencem_ate']) ?></span></li>
<li class="contador"><strong><?= (int) $c['cobrancas'] ?></strong><span>Cobranças hoje</span></li>
<li class="contador"><strong><?= (int) $c['travadas'] ?></strong><span>Travadas</span></li>
</ul>
<?php if ($reunioes_hoje !== []): ?>
<section class="painel-secao" aria-labelledby="t-reuniao-hoje">
<div class="painel-cabeca"><h2 id="t-reuniao-hoje">Reunião de hoje</h2></div>
<ul class="lista-painel">
<?php foreach ($reunioes_hoje as $reuniao): ?>
<li class="item-painel">
<a class="titulo-demanda" href="<?= BASE ?>/reunioes/<?= (int) $reuniao['id'] ?>"><?= e($reuniao['titulo']) ?></a>
<span class="texto-sec"><?= e($reuniao['hora']) ?></span>
</li>
<?php endforeach ?>
</ul>
</section>
<?php endif ?>
<div class="painel-colunas">
<section class="painel-secao" aria-labelledby="t-prioridades">
<div class="painel-cabeca">
<h2 id="t-prioridades">Prioridades do dia</h2>
<span class="texto-sec"><?= count($painel['prioridades']) ?> de <?= Services\Painel::LIMITE_PRIORIDADES ?></span>
</div>
<p class="texto-sec painel-nota">Limite fixo de cinco, escolhidas pela urgência do prazo entre as demandas em execução.</p>
<?php if ($painel['prioridades'] === []): ?>
<p class="vazio"><?= e(Services\Painel::MSG_VAZIO) ?> <a href="<?= BASE ?>/demandas">Faça a triagem</a> das que chegaram e ponha em execução o que vem primeiro.</p>
<?php else: ?>
<ol class="lista-painel">
<?php foreach ($painel['prioridades'] as $p): ?>
<li class="item-painel">
<p class="item-linha"><span class="chip-bloco <?= e($p['bloco_classe']) ?>"><?= e($p['bloco']) ?></span><span class="sem <?= e($p['prazo_classe']) ?>"><?= e($p['prazo_rotulo']) ?></span></p>
<a class="titulo-demanda" href="<?= BASE ?>/demandas/<?= (int) $p['id'] ?>"><?= e($p['titulo']) ?></a>
<?php if ($p['proxima_acao'] !== ''): ?><p class="item-acao"><strong>Próxima ação:</strong> <?= e($p['proxima_acao']) ?></p><?php endif ?>
<p class="item-meta"><?= e($p['responsavel'] !== '' ? $p['responsavel'] : 'Sem responsável') ?> · <span class="<?= $p['travada'] ? 'parada parada-travada' : 'parada' ?>"><?= e($p['parada']) ?></span></p>
</li>
<?php endforeach ?>
</ol>
<?php endif ?>
</section>
<div class="painel-lateral">
<section class="painel-secao" aria-labelledby="t-proximos">
<div class="painel-cabeca"><h2 id="t-proximos">Próximos 7 dias</h2><span class="texto-sec">além das prioridades</span></div>
<?php if ($painel['proximos'] === []): ?>
<p class="vazio">Nenhum outro prazo nos próximos 7 dias.</p>
<?php else: ?>
<ul class="lista-painel">
<?php foreach ($painel['proximos'] as $p): ?>
<li class="item-painel item-proximo">
<span class="item-dia"><span><?= e($p['dia_semana']) ?></span><?= e($p['dia']) ?></span>
<span><a class="titulo-demanda" href="<?= BASE ?>/demandas/<?= (int) $p['id'] ?>"><?= e($p['titulo']) ?></a><span class="chip-bloco <?= e($p['bloco_classe']) ?>"><?= e($p['bloco']) ?></span></span>
<span class="sem <?= e($p['prazo_classe']) ?>"><?= e($p['prazo_marca']) ?></span>
</li>
<?php endforeach ?>
</ul>
<?php endif ?>
</section>
<section class="painel-secao" aria-labelledby="t-cobrancas">
<div class="painel-cabeca"><h2 id="t-cobrancas">Cobranças devidas hoje</h2></div>
<?php if ($painel['cobrancas'] === []): ?>
<p class="vazio">Nenhuma cobrança para hoje.</p>
<?php else: ?>
<ul class="lista-painel">
<?php foreach ($painel['cobrancas'] as $p): ?>
<li class="item-painel">
<p class="item-linha"><span class="item-tipo"><?= e($p['tipo']) ?></span><span class="sem <?= e($p['cobranca_classe']) ?>"><?= e($p['cobranca_rotulo']) ?></span></p>
<a class="titulo-demanda" href="<?= BASE ?>/demandas/<?= (int) $p['id'] ?>"><?= e($p['titulo']) ?></a>
<p class="item-meta">Com <?= e($p['pessoa'] !== '' ? $p['pessoa'] : '—') ?> · cobrança marcada para <?= e($p['cobrar_dia']) ?></p>
<a class="botao-sec" href="<?= e($p['cobrar_href']) ?>">Cobrar</a>
</li>
<?php endforeach ?>
</ul>
<?php endif ?>
</section>
<section class="painel-secao" aria-labelledby="t-travadas">
<div class="painel-cabeca"><h2 id="t-travadas"><?= e($painel['travadas_titulo']) ?></h2></div>
<?php if ($painel['travadas'] === []): ?>
<p class="vazio">Nenhuma demanda travada.</p>
<?php else: ?>
<ul class="lista-painel">
<?php foreach ($painel['travadas'] as $p): ?>
<li class="item-painel">
<a class="titulo-demanda" href="<?= BASE ?>/demandas/<?= (int) $p['id'] ?>"><?= e($p['titulo']) ?></a>
<p class="item-meta"><span class="parada-travada"><?= e($p['motivo']) ?></span> · <?= e($p['bloco']) ?> · <?= e($p['prazo_rotulo']) ?></p>
<a class="botao-sec" href="<?= BASE ?>/demandas/<?= (int) $p['id'] ?>?foco=proxima#proximo-passo">Definir próxima ação</a>
</li>
<?php endforeach ?>
</ul>
<?php endif ?>
</section>
</div>
</div>