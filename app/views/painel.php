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
<div class="painel-colunas">
<section class="painel-secao" aria-labelledby="t-prioridades">
<div class="painel-cabeca">
<h2 id="t-prioridades">Prioridades do dia</h2>
<span class="texto-sec" id="contador-prio"><?= count($painel['prioridades']) ?></span>
</div>
<p class="texto-sec painel-nota">Demandas em execução, ordenadas por prioridade e urgência. Arraste para reorganizar.</p>
<?php if ($painel['prioridades'] === []): ?>
<p class="vazio"><?= e(Services\Painel::MSG_VAZIO) ?> <a href="<?= BASE ?>/demandas">Faça a triagem</a> das que chegaram e ponha em execução o que vem primeiro.</p>
<?php else: ?>
<ul class="lista-painel" id="lista-prioridades">
<?php foreach ($painel['prioridades'] as $p): ?>
<li class="item-painel" draggable="true" data-id="<?= (int) $p['id'] ?>">
<p class="item-linha">
<span class="drag-alca" aria-hidden="true" title="Arrastar para reorganizar">⠿</span>
<span class="chip-bloco <?= e($p['bloco_classe']) ?>"><?= e($p['bloco']) ?></span>
<span class="sem <?= e($p['prazo_classe']) ?>"><?= e($p['prazo_rotulo']) ?></span>
<?php if ($p['prioridade'] !== ''): ?><span class="sem sem-prio-<?= e($p['prioridade']) ?>"><?= $p['prioridade'] === 'alta' ? 'Alta' : ($p['prioridade'] === 'media' ? 'Média' : 'Baixa') ?></span><?php endif ?>
</p>
<a class="titulo-demanda" href="<?= BASE ?>/demandas/<?= (int) $p['id'] ?>"><?= e($p['titulo']) ?></a>
<?php if ($p['proxima_acao'] !== ''): ?><p class="item-acao"><strong>Próxima ação:</strong> <?= e($p['proxima_acao']) ?></p><?php endif ?>
<p class="item-meta"><?= e($p['responsavel'] !== '' ? $p['responsavel'] : 'Sem responsável') ?> · <span class="<?= $p['travada'] ? 'parada parada-travada' : 'parada' ?>"><?= e($p['parada']) ?></span></p>
</li>
<?php endforeach ?>
<?php if ($subtarefasProximas !== []): ?>
<li class="item-sep" role="presentation">Subtarefas</li>
<?php foreach ($subtarefasProximas as $s): ?>
<li class="item-painel item-proximo">
<span class="item-dia"><span><?= e($s['dia_semana']) ?></span><?= e($s['dia']) ?></span>
<span><span class="titulo-demanda"><?= e($s['descricao']) ?></span><a class="chip-bloco <?= e($s['bloco_classe']) ?>" href="<?= BASE ?>/demandas/<?= (int) $s['demanda_id'] ?>"><?= e($s['bloco']) ?></a></span>
<span class="sem <?= e($s['prazo_classe']) ?>"><?= e($s['prazo_marca']) ?></span>
</li>
<?php endforeach ?>
<?php endif ?>
</ul>
<button type="button" class="botao-sec painel-mais" id="btn-mais-prio" hidden>Mostrar mais</button>
<?php endif ?>
</section>
<div class="painel-lateral">
<?php if ($reunioes_hoje !== []): ?>
<section class="painel-secao" aria-labelledby="t-reuniao-hoje">
<div class="painel-cabeca"><h2 id="t-reuniao-hoje">Próximas reuniões</h2><span class="texto-sec">3 dias úteis</span></div>
<ul class="lista-painel">
<?php foreach ($reunioes_hoje as $reuniao): ?>
<li class="item-painel item-reuniao">
<span class="item-reuniao-icone" aria-hidden="true">
<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18.5 20a6.5 6.5 0 0 0-3-5.5"/></svg>
</span>
<span class="item-reuniao-corpo">
<span class="item-reuniao-titulo"><?= $reuniao['hoje'] ? '' : e($reuniao['dia_semana']) . ' · ' ?><?= e($reuniao['hora']) ?> · <?= e($reuniao['titulo']) ?></span>
<?php if ($reuniao['local'] !== '' || $reuniao['participantes'] > 0): ?>
<span class="texto-sec"><?= e(implode(' · ', array_filter([$reuniao['local'], $reuniao['participantes'] > 0 ? $reuniao['participantes'] . ' participante' . ($reuniao['participantes'] !== 1 ? 's' : '') : '']))) ?></span>
<?php endif ?>
</span>
<a class="botao-sec item-reuniao-abrir" href="<?= BASE ?>/reunioes/<?= (int) $reuniao['id'] ?>">Abrir</a>
</li>
<?php endforeach ?>
</ul>
</section>
<?php endif ?>
<section class="painel-secao" aria-labelledby="t-proximos">
<div class="painel-cabeca"><h2 id="t-proximos">Próximos 7 dias</h2><span class="texto-sec">além das prioridades</span></div>
<?php
$subtarefasProximas = $painel['subtarefas_proximas'] ?? [];
$demais = $painel['demais'] ?? [];
$mostrarLista = $painel['proximos'] !== [] || $subtarefasProximas !== [] || $demais !== [];
$statusAbrev = ['entrada' => 'Entr.', 'triagem' => 'Tri.', 'em_revisao' => 'Rev.', 'aguardando_terceiros' => 'Ag.'];
?>
<?php if (!$mostrarLista): ?>
<p class="vazio">Nenhum outro prazo nos próximos 7 dias.</p>
<?php else: ?>
<ul class="lista-painel" id="lista-proximos">
<?php foreach ($painel['proximos'] as $p): ?>
<li class="item-painel item-proximo">
<span class="item-dia"><span><?= e($p['dia_semana']) ?></span><?= e($p['dia']) ?></span>
<span><a class="titulo-demanda" href="<?= BASE ?>/demandas/<?= (int) $p['id'] ?>"><?= e($p['titulo']) ?></a><span class="chip-bloco <?= e($p['bloco_classe']) ?>"><?= e($p['bloco']) ?></span></span>
<span class="sem <?= e($p['prazo_classe']) ?>"><?= e($p['prazo_marca']) ?></span>
<?php if ($p['proxima_acao'] !== ''): ?><p class="item-acao"><strong>Próxima ação:</strong> <?= e($p['proxima_acao']) ?></p><?php endif ?>
</li>
<?php endforeach ?>
<?php if ($subtarefasProximas !== []): ?>
<li class="item-sep" role="presentation">Subtarefas</li>
<?php foreach ($subtarefasProximas as $s): ?>
<li class="item-painel item-proximo">
<span class="item-dia"><span><?= e($s['dia_semana']) ?></span><?= e($s['dia']) ?></span>
<span><span class="titulo-demanda"><?= e($s['descricao']) ?></span><a class="chip-bloco <?= e($s['bloco_classe']) ?>" href="<?= BASE ?>/demandas/<?= (int) $s['demanda_id'] ?>"><?= e($s['bloco']) ?></a></span>
<span class="sem <?= e($s['prazo_classe']) ?>"><?= e($s['prazo_marca']) ?></span>
</li>
<?php endforeach ?>
<?php endif ?>
<?php if ($demais !== []): ?>
<li class="item-sep" role="presentation">Demais demandas</li>
<?php foreach ($demais as $p): ?>
<li class="item-painel item-proximo">
<span class="item-dia"><?= e($statusAbrev[$p['status']] ?? '') ?></span>
<span><a class="titulo-demanda" href="<?= BASE ?>/demandas/<?= (int) $p['id'] ?>"><?= e($p['titulo']) ?></a><span class="chip-bloco <?= e($p['bloco_classe']) ?>"><?= e($p['bloco']) ?></span></span>
<span class="sem <?= e($p['prazo_classe']) ?>"><?= e($p['prazo_rotulo']) ?></span>
<?php if ($p['proxima_acao'] !== ''): ?><p class="item-acao"><strong>Próxima ação:</strong> <?= e($p['proxima_acao']) ?></p><?php endif ?>
</li>
<?php endforeach ?>
<?php endif ?>
</ul>
<button type="button" class="botao-sec painel-mais" id="btn-mais-prox" hidden>Mostrar mais</button>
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
<script src="<?= asset('/assets/js/painel.js') ?>" defer></script>