<?php
/** @var string $titulo @var string $conteudo */
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light dark">
<title><?= e($titulo) ?> · SCDA</title>
<link rel="stylesheet" href="<?= asset('/assets/css/tokens.css') ?>">
<link rel="stylesheet" href="<?= asset('/assets/css/app.css') ?>">
</head>
<body>
<a class="pular" href="#conteudo">Pular para o conteúdo</a>
<main id="conteudo" class="conteudo entrada"><?= $conteudo ?></main>
</body>
</html>