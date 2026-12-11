<?php
/** @var string $titulo @var string $conteudo @var string $ativo @var ?array<string,mixed> $usuario @var ?\Http\Sessao $sessao */
// Traços dos ícones (24×24, stroke) — mesmos do mockup tela/SCDA · Sistema de Controle de Demandas e Atividades.html
$icones = [
    'marca' => '<rect x="3.5" y="4" width="17" height="16.5" rx="3"/><path d="M7.5 9.5l1.6 1.6 3-3M14 10h3M7.5 15.5h9.5"/>',
    'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
    'mais' => '<path d="M12 5v14M5 12h14"/>',
    'hoje' => '<rect x="3" y="4.5" width="18" height="16" rx="2.5"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/><circle cx="12" cy="14.5" r="1.6" fill="currentColor"/>',
    'demandas' => '<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>',
    'deleguei' => '<path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
    'recebi' => '<path d="M3 13h5l1.5 3h5L16 13h5"/><path d="M5.5 5h13l2.5 8v6a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-6z"/>',
    'reunioes' => '<circle cx="9" cy="8" r="3"/><path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6M16 5a3 3 0 0 1 0 6M21 20c0-2.6-1.6-4.8-4-5.6"/>',
    'blocos' => '<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>',
    'admin' => '<path d="M4 7h10M18 7h2M4 17h4M12 17h8"/><circle cx="16" cy="7" r="2"/><circle cx="10" cy="17" r="2"/>',
    'sair' => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 16l4-4-4-4M14 12H4"/>',
];
$icone = static fn (string $nome, int $tam = 20): string =>
    '<svg class="icone" width="' . $tam . '" height="' . $tam . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icones[$nome] . '</svg>';
$destinos = [
    'hoje' => [BASE . '/', 'Hoje'],
    'demandas' => [BASE . '/demandas', 'Demandas'],
    'deleguei' => [BASE . '/deleguei', 'Deleguei'],
    'recebi' => [BASE . '/recebi', 'Recebi'],
    'reunioes' => [BASE . '/reunioes', 'Reuniões'],
    'blocos' => [BASE . '/blocos', 'Blocos'],
];
$csrfSair = $sessao !== null ? Services\Csrf::emitir($sessao) : '';
$diretor = is_array($usuario) && ($usuario['papel'] ?? '') === 'diretor';
$badgeDeleguei = 0;
$badgeRecebi = 0;
$nomeUsuario = '';
$iniciais = '';
if ($usuario !== null) {
    $hojeNav = Services\Semaforo::hoje();
    $badgeDeleguei = count(Services\Delegacoes::listarDeleguei($usuario, $hojeNav)['cobrar_hoje']);
    $badgeRecebi = count(Services\Delegacoes::listarRecebi($usuario));
    $nomeUsuario = trim((string) ($usuario['nome'] ?? ''));
    $partes = preg_split('/\s+/', $nomeUsuario) ?: [];
    $iniciais = mb_strtoupper(mb_substr($partes[0] ?? '', 0, 1) . (count($partes) > 1 ? mb_substr((string) end($partes), 0, 1) : ''));
}
?>
<!DOCTYPE html>
<html lang="pt-BR" data-base="<?= BASE ?>"><?php // BASE lido via dataset.base nos scripts externos; evita inline-script bloqueado por CSP ?>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="color-scheme" content="light dark">
<title><?= e($titulo) ?> · SCDA</title>
<link rel="stylesheet" href="<?= asset('/assets/css/tokens.css') ?>">
<link rel="stylesheet" href="<?= asset('/assets/css/app.css') ?>">
<link rel="manifest" href="<?= BASE ?>/manifest.webmanifest">
<script src="<?= asset('/assets/js/tema.js') ?>"></script>
<script src="<?= asset('/assets/js/sw-registro.js') ?>" defer></script>
<script src="<?= asset('/assets/js/confirmar.js') ?>" defer></script>
</head>
<body>
<a class="pular" href="#conteudo">Pular para o conteúdo</a>
<?php if ($usuario !== null): ?>
<header class="topo">
  <a class="topo-marca" href="<?= BASE ?>/">SCDA</a>
  <a class="topo-link" href="<?= BASE ?>/conexoes"<?= $ativo === 'conexoes' ? ' aria-current="page"' : '' ?>>Conexões</a>
  <?php if ($diretor): ?>
    <a class="topo-link" href="<?= BASE ?>/admin"<?= $ativo === 'admin' ? ' aria-current="page"' : '' ?>>Administração</a>
  <?php endif ?>
  <button type="button" class="btn-tema" aria-label="Mudar tema"></button>
  <?php if ($sessao !== null): ?>
    <form class="topo-sair" method="post" action="<?= BASE ?>/sair">
      <input type="hidden" name="_csrf" value="<?= e($csrfSair) ?>">
      <button type="submit" class="topo-link">Sair</button>
    </form>
  <?php endif ?>
</header>
<?php endif ?>
<div class="shell">
  <nav class="nav" aria-label="Navegação principal">
    <div class="nav-topo">
      <a class="nav-marca" href="<?= BASE ?>/" title="Início">
        <span class="nav-marca-icone"><?= $icone('marca') ?></span>
        <span class="nav-rotulo nav-marca-texto"><strong>SCDA</strong><small>Diretoria de Planejamento</small></span>
      </a>
      <button type="button" class="nav-hamburger" aria-label="Recolher menu" aria-expanded="true"><?= $icone('menu') ?></button>
    </div>
    <a class="capturar" href="<?= BASE ?>/demandas/nova" title="Capturar demanda"><?= $icone('mais', 18) ?><span class="nav-rotulo">Capturar<span class="nav-rotulo-extra"> demanda</span></span></a>
    <ul>
      <?php foreach ($destinos as $chave => [$href, $rotulo]): ?>
        <li><a href="<?= e($href) ?>" title="<?= e($rotulo) ?>"<?= $chave === $ativo ? ' aria-current="page"' : '' ?>><?= $icone($chave) ?><span class="nav-rotulo"><?= e($rotulo) ?></span><?php if ($chave === 'deleguei' && $badgeDeleguei > 0): ?><span class="nav-badge" aria-label="<?= (int) $badgeDeleguei ?> cobranças pendentes"><?= (int) $badgeDeleguei ?></span><?php endif ?><?php if ($chave === 'recebi' && $badgeRecebi > 0): ?><span class="nav-badge" aria-label="<?= (int) $badgeRecebi ?> delegações recebidas"><?= (int) $badgeRecebi ?></span><?php endif ?></a></li>
      <?php endforeach ?>
    </ul>
    <?php if ($usuario !== null): ?>
    <div class="nav-rodape">
      <a class="nav-extra" href="<?= BASE ?>/conexoes" title="Conexões"<?= $ativo === 'conexoes' ? ' aria-current="page"' : '' ?>><?= $icone('blocos') ?><span class="nav-rotulo">Conexões</span></a>
      <?php if ($diretor): ?>
        <a class="nav-extra" href="<?= BASE ?>/admin" title="Administração"<?= $ativo === 'admin' ? ' aria-current="page"' : '' ?>><?= $icone('admin') ?><span class="nav-rotulo">Administração</span></a>
      <?php endif ?>
      <div class="nav-usuario">
        <span class="nav-avatar" aria-hidden="true"><?= e($iniciais) ?></span>
        <span class="nav-rotulo nav-usuario-nome"><strong><?= e($nomeUsuario) ?></strong><small><?= e(Services\Usuarios::ROTULOS_PAPEL[$usuario['papel'] ?? ''] ?? '') ?></small></span>
        <button type="button" class="btn-tema" aria-label="Mudar tema"></button>
        <?php if ($sessao !== null): ?>
          <form class="nav-sair" method="post" action="<?= BASE ?>/sair">
            <input type="hidden" name="_csrf" value="<?= e($csrfSair) ?>">
            <button type="submit" class="nav-sair-btn" aria-label="Sair" title="Sair"><?= $icone('sair', 18) ?></button>
          </form>
        <?php endif ?>
      </div>
    </div>
    <?php endif ?>
  </nav>
  <main id="conteudo" class="conteudo"><?= $conteudo ?></main>
</div>
</body>
</html>
