<?php
/** @var string $titulo @var string $conteudo @var string $ativo @var ?array<string,mixed> $usuario @var ?\Http\Sessao $sessao */
$destinos = [
    'hoje' => ['/', 'Hoje'],
    'demandas' => ['/demandas', 'Demandas'],
    'deleguei' => ['/deleguei', 'Deleguei'],
    'recebi' => ['/recebi', 'Recebi'],
    'reunioes' => ['/reunioes', 'Reuniões'],
    'blocos' => ['/blocos', 'Blocos'],
];
$csrfSair = $sessao !== null ? Services\Csrf::emitir($sessao) : '';
$diretor = is_array($usuario) && ($usuario['papel'] ?? '') === 'diretor';
$badgeDeleguei = 0;
$badgeRecebi = 0;
if ($usuario !== null) {
    $hojeNav = Services\Semaforo::hoje();
    $badgeDeleguei = count(Services\Delegacoes::listarDeleguei($usuario, $hojeNav)['cobrar_hoje']);
    $badgeRecebi = count(Services\Delegacoes::listarRecebi($usuario));
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light dark">
<title><?= e($titulo) ?> · SCDA</title>
<link rel="stylesheet" href="/assets/css/tokens.css">
<link rel="stylesheet" href="/assets/css/app.css">
<link rel="manifest" href="/manifest.webmanifest">
<script src="/assets/js/tema.js"></script>
<script src="/assets/js/sw-registro.js" defer></script>
<script src="/assets/js/confirmar.js" defer></script>
</head>
<body>
<a class="pular" href="#conteudo">Pular para o conteúdo</a>
<?php if ($usuario !== null): ?>
<header class="topo">
  <a class="topo-marca" href="/">SCDA</a>
  <?php if ($diretor): ?>
    <a class="topo-link" href="/admin"<?= $ativo === 'admin' ? ' aria-current="page"' : '' ?>>Administração</a>
  <?php endif ?>
  <button class="btn-tema" aria-label="Mudar tema">☽</button>
  <?php if ($sessao !== null): ?>
    <form class="topo-sair" method="post" action="/sair">
      <input type="hidden" name="_csrf" value="<?= e($csrfSair) ?>">
      <button type="submit" class="topo-link">Sair</button>
    </form>
  <?php endif ?>
</header>
<?php endif ?>
<div class="shell">
  <nav class="nav" aria-label="Navegação principal">
    <button class="nav-hamburger" aria-label="Recolher menu" aria-expanded="true">☰</button>
    <button class="btn-tema nav-tema-mini" aria-label="Mudar tema">☽</button>
    <div class="nav-conteudo">
      <a class="nav-marca" href="/">SCDA</a>
      <a class="capturar" href="/demandas/nova"><span aria-hidden="true">+ </span>Capturar</a>
      <ul>
        <?php foreach ($destinos as $chave => [$href, $rotulo]): ?>
          <li><a href="<?= e($href) ?>"<?= $chave === $ativo ? ' aria-current="page"' : '' ?>><?= e($rotulo) ?><?php if ($chave === 'deleguei' && $badgeDeleguei > 0): ?><span class="nav-badge" aria-label="<?= (int) $badgeDeleguei ?> cobranças pendentes"><?= (int) $badgeDeleguei ?></span><?php endif ?><?php if ($chave === 'recebi' && $badgeRecebi > 0): ?><span class="nav-badge" aria-label="<?= (int) $badgeRecebi ?> delegações recebidas"><?= (int) $badgeRecebi ?></span><?php endif ?></a></li>
        <?php endforeach ?>
      </ul>
      <?php if ($usuario !== null): ?>
      <div class="nav-rodape">
        <?php if ($diretor): ?>
          <a class="nav-extra" href="/admin"<?= $ativo === 'admin' ? ' aria-current="page"' : '' ?>>Administração</a>
        <?php endif ?>
        <button class="btn-tema" aria-label="Mudar tema">☽</button>
        <?php if ($sessao !== null): ?>
          <form class="nav-sair" method="post" action="/sair">
            <input type="hidden" name="_csrf" value="<?= e($csrfSair) ?>">
            <button type="submit" class="nav-sair-btn">Sair</button>
          </form>
        <?php endif ?>
      </div>
      <?php endif ?>
    </div>
  </nav>
  <main id="conteudo" class="conteudo"><?= $conteudo ?></main>
</div>
</body>
</html>