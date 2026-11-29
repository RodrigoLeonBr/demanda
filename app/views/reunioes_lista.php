<?php
/** @var list<array{id:int,titulo:string,data_hora:string,status:string}> $reunioes @var bool $pode_gravar */
$statusRotulos = ['agendada' => 'Agendada', 'realizada' => 'Realizada'];
$dataBr = static function (string $dataHora): string {
    $dt = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $dataHora);

    return $dt !== false ? $dt->format('d/m/Y H:i') : $dataHora;
};
?>
<h1>Reuniões</h1>
<?php if ($pode_gravar): ?>
<p><a class="botao" href="<?= BASE ?>/reunioes/nova">Nova reunião</a></p>
<?php endif ?>
<?php if ($reunioes === []): ?>
<p class="vazio">Nenhuma reunião.</p>
<?php else: ?>
<ul class="lista-painel">
<?php foreach ($reunioes as $reuniao): ?>
<li class="item-painel">
<a class="titulo-demanda" href="<?= BASE ?>/reunioes/<?= (int) $reuniao['id'] ?>"><?= e($reuniao['titulo']) ?></a>
<p class="item-meta"><?= e($dataBr($reuniao['data_hora'])) ?> · <?= e($statusRotulos[$reuniao['status']] ?? $reuniao['status']) ?></p>
</li>
<?php endforeach ?>
</ul>
<?php endif ?>