<?php
/** @var list<array<string,mixed>> $lista @var string $csrf @var bool $pode_gravar @var string $erro */
$dataBr = static function (?string $iso): string {
    $dt = $iso !== null && $iso !== '' ? \DateTimeImmutable::createFromFormat('!Y-m-d', $iso) : false;

    return $dt !== false ? $dt->format('d/m/Y') : '';
};
?>
<h1>Recebi</h1>
<?php if ($erro !== ''): ?>
<p class="aviso" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<?php if ($lista === []): ?>
<p class="vazio">Nenhuma delegação recebida.</p>
<?php else: ?>
<ul class="lista-painel">
<?php foreach ($lista as $item): ?>
<li class="item-painel">
<a class="titulo-demanda" href="<?= BASE ?>/demandas/<?= (int) $item['demanda_id'] ?>"><?= e((string) $item['titulo']) ?></a>
<p class="item-meta">De <?= e((string) $item['de_usuario_nome']) ?> · Prazo <?= e($dataBr((string) $item['prazo_retorno'])) ?></p>
<?php if ($pode_gravar): ?>
<form method="post" action="<?= BASE ?>/recebi/<?= (int) $item['id'] ?>/responder">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="resposta-<?= (int) $item['id'] ?>">Resposta</label>
<textarea id="resposta-<?= (int) $item['id'] ?>" name="resposta" required></textarea>
</div>
<button type="submit" class="botao">Devolver</button>
</form>
<form method="post" action="<?= BASE ?>/recebi/<?= (int) $item['id'] ?>/anexo" enctype="multipart/form-data">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo">
<label for="arquivo-<?= (int) $item['id'] ?>">Anexo</label>
<input type="file" id="arquivo-<?= (int) $item['id'] ?>" name="arquivo" required>
</div>
<button type="submit" class="botao">Anexar</button>
</form>
<?php endif ?>
</li>
<?php endforeach ?>
</ul>
<?php endif ?>