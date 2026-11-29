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
<script src="<?= asset('/assets/js/tema.js') ?>"></script>
<script src="<?= asset('/assets/js/senha.js') ?>" defer></script>
</head>
<body class="tela-entrada">
<a class="pular" href="#conteudo">Pular para o conteúdo</a>
<section class="entrada-marca">
  <span class="entrada-marca-icone"><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3.5" y="4" width="17" height="16.5" rx="3"/><path d="M7.5 9.5l1.6 1.6 3-3M14 10h3M7.5 15.5h9.5"/></svg></span>
  <div class="entrada-marca-texto">
    <p class="entrada-marca-nome">SCDA</p>
    <p class="entrada-marca-sub">Controle de Demandas e Atividades</p>
    <p class="entrada-marca-desc">Prazos, delegações e reuniões da Diretoria de Planejamento em um só lugar, com a origem de cada demanda rastreável.</p>
  </div>
  <p class="entrada-marca-rodape">Secretaria Municipal de Saúde de Americana</p>
</section>
<main id="conteudo" class="entrada"><?= $conteudo ?></main>
</body>
</html>
