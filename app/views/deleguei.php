<?php
/** @var array{cobrar_hoje: list<array<string,mixed>>, em_dia: list<array<string,mixed>>, devolvidas: list<array<string,mixed>>} $lista @var string $csrf @var bool $pode_gravar @var string $erro */
$dataBr = static function (?string $iso): string {
    $dt = $iso !== null && $iso !== '' ? \DateTimeImmutable::createFromFormat('!Y-m-d', $iso) : false;

    return $dt !== false ? $dt->format('d/m/Y') : '';
};
$renderItem = static function (array $item) use ($dataBr): void {
    $demandaId = (int) $item['demanda_id'];
    ?>
<li class="item-painel">
<a class="titulo-demanda" href="<?= BASE ?>/demandas/<?= $demandaId ?>"><?= e((string) $item['titulo']) ?></a>
<p class="item-meta"><?= e((string) $item['para_usuario_nome']) ?> · Prazo <?= e($dataBr((string) $item['prazo_retorno'])) ?></p>
<?php
};
?>
<h1>Deleguei</h1>
<?php if ($erro !== ''): ?>
<p class="aviso" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<section class="painel-secao" aria-labelledby="t-cobrar">
<h2 id="t-cobrar">Cobrar hoje</h2>
<?php if ($lista['cobrar_hoje'] === []): ?>
<p class="vazio">Nada para cobrar hoje.</p>
<?php else: ?>
<ul class="lista-painel">
<?php foreach ($lista['cobrar_hoje'] as $item): ?>
<?php $renderItem($item); ?>
<?php if ($pode_gravar): ?>
<form method="post" action="<?= BASE ?>/deleguei/<?= (int) $item['id'] ?>/cobrar">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="canal-c-<?= (int) $item['id'] ?>">Canal</label>
<select id="canal-c-<?= (int) $item['id'] ?>" name="canal" required>
<option value="whatsapp">WhatsApp</option>
<option value="email">E-mail</option>
<option value="presencial">Presencial</option>
<option value="1doc">1Doc</option>
<option value="sistema">Sistema</option>
</select>
</div>
<div class="campo">
<label for="proxima-c-<?= (int) $item['id'] ?>">Próxima cobrança</label>
<input id="proxima-c-<?= (int) $item['id'] ?>" type="date" name="proxima" required>
</div>
<div class="campo">
<label for="obs-c-<?= (int) $item['id'] ?>">Observação</label>
<input id="obs-c-<?= (int) $item['id'] ?>" type="text" name="observacao" maxlength="500">
</div>
<button type="submit" class="botao">Cobrar</button>
</form>
<?php endif ?>
</li>
<?php endforeach ?>
</ul>
<?php endif ?>
</section>
<section class="painel-secao" aria-labelledby="t-em-dia">
<h2 id="t-em-dia">Em dia</h2>
<?php if ($lista['em_dia'] === []): ?>
<p class="vazio">Nenhuma delegação em dia.</p>
<?php else: ?>
<ul class="lista-painel">
<?php foreach ($lista['em_dia'] as $item): ?>
<?php $renderItem($item); ?>
<?php if ($pode_gravar): ?>
<form method="post" action="<?= BASE ?>/deleguei/<?= (int) $item['id'] ?>/cobrar">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="canal-e-<?= (int) $item['id'] ?>">Canal</label>
<select id="canal-e-<?= (int) $item['id'] ?>" name="canal" required>
<option value="whatsapp">WhatsApp</option>
<option value="email">E-mail</option>
<option value="presencial">Presencial</option>
<option value="1doc">1Doc</option>
<option value="sistema">Sistema</option>
</select>
</div>
<div class="campo">
<label for="proxima-e-<?= (int) $item['id'] ?>">Próxima cobrança</label>
<input id="proxima-e-<?= (int) $item['id'] ?>" type="date" name="proxima" required>
</div>
<div class="campo">
<label for="obs-e-<?= (int) $item['id'] ?>">Observação</label>
<input id="obs-e-<?= (int) $item['id'] ?>" type="text" name="observacao" maxlength="500">
</div>
<button type="submit" class="botao">Cobrar</button>
</form>
<?php endif ?>
</li>
<?php endforeach ?>
</ul>
<?php endif ?>
</section>
<section class="painel-secao" aria-labelledby="t-devolvidas">
<h2 id="t-devolvidas">Devolvidas na semana</h2>
<?php if ($lista['devolvidas'] === []): ?>
<p class="vazio">Nenhuma devolução na semana.</p>
<?php else: ?>
<ul class="lista-painel">
<?php foreach ($lista['devolvidas'] as $item): ?>
<?php $renderItem($item); ?>
</li>
<?php endforeach ?>
</ul>
<?php endif ?>
</section>