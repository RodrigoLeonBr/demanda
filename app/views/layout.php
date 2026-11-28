<?php
/** @var string $titulo @var string $conteudo @var string $ativo */
$destinos = [
    'hoje' => ['/', 'Hoje'],
    'demandas' => ['/demandas', 'Demandas'],
    'deleguei' => ['/deleguei', 'Deleguei'],
    'recebi' => ['/recebi', 'Recebi'],
    'blocos' => ['/blocos', 'Blocos'],
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title><?= e($titulo) ?> · SCDA</title>
<link rel="stylesheet" href="/assets/css/tokens.css">
<link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<a class="pular" href="#conteudo">Pular para o conteúdo</a>
<div class="shell">
  <nav class="nav" aria-label="Navegação principal">
    <a class="nav-marca" href="/">SCDA</a>
    <a class="capturar" href="/demandas/nova"><span aria-hidden="true">+ </span>Capturar</a>
    <ul>
      <?php foreach ($destinos as $chave => [$href, $rotulo]): ?>
        <li><a href="<?= e($href) ?>"<?= $chave === $ativo ? ' aria-current="page"' : '' ?>><?= e($rotulo) ?></a></li>
      <?php endforeach ?>
    </ul>
  </nav>
  <main id="conteudo" class="conteudo"><?= $conteudo ?></main>
</div>
</body>
</html>