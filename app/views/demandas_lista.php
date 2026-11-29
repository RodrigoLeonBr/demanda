<?php
/** @var list<array<string,mixed>> $demandas @var array<int,array<string,mixed>> $blocosPorId @var string $origemFiltro @var string $busca @var bool $diretor @var string $hoje @var array<string,string> $origens @var array<string,string> $statusRotulos */
?>
<h1>Demandas</h1>
<form class="form-filtros" method="get" action="/demandas">
<label for="busca-protocolo">Buscar protocolo</label>
<input id="busca-protocolo" type="search" name="q" value="<?= e($busca) ?>" autocomplete="off">
<label for="filtro-origem">Origem</label>
<select id="filtro-origem" name="origem">
<option value="">Todas</option>
<?php foreach ($origens as $codigo => $rotulo): ?>
<option value="<?= e($codigo) ?>"<?= $origemFiltro === $codigo ? ' selected' : '' ?>><?= e($rotulo) ?></option>
<?php endforeach ?>
</select>
<button type="submit" class="botao">Filtrar</button>
</form>
<ul class="lista-demandas">
<?php foreach ($demandas as $d): ?>
<?php
$bloco = $blocosPorId[(int) $d['bloco_id']] ?? null;
$paleta = $bloco !== null && $bloco['paleta'] !== null ? (int) $bloco['paleta'] : 0;
$classeBloco = $paleta >= 1 && $paleta <= 12 ? 'bloco-' . $paleta : 'bloco-0';
$sigla = $bloco !== null ? (string) ($bloco['sigla'] ?? $bloco['nome'] ?? '') : '';
$status = (string) ($d['status'] ?? 'entrada');
$statusTexto = $statusRotulos[$status] ?? $status;
$prazoStatus = (string) ($d['prazo_status'] ?? '');
$prazoTexto = match ($prazoStatus) {
    'definido' => 'Data definida',
    'sem_prazo' => 'Sem prazo',
    'a_definir' => 'A definir',
    default => $prazoStatus,
};
$prazoData = '';
if ($prazoStatus === 'definido' && $d['prazo_data'] !== null && $d['prazo_data'] !== '') {
    $dt = \DateTime::createFromFormat('Y-m-d', (string) $d['prazo_data']);
    if ($dt !== false) {
        $prazoData = $dt->format('d/m/Y');
    }
}
$proximaData = $d['proxima_acao_data'] !== null && $d['proxima_acao_data'] !== ''
    ? (string) $d['proxima_acao_data']
    : '';
$acaoVencida = $proximaData !== '' && $proximaData < $hoje;
$proximaAcao = trim((string) ($d['proxima_acao'] ?? ''));
?>
<li class="item-demanda">
<p class="item-demanda-titulo"><a href="/demandas/<?= (int) $d['id'] ?>"><?= e((string) $d['titulo']) ?></a></p>
<?php if ($sigla !== ''): ?>
<p><span class="chip-bloco <?= e($classeBloco) ?>"><?= e($sigla) ?></span></p>
<?php endif ?>
<p class="item-demanda-status"><?= e($statusTexto) ?></p>
<p class="item-demanda-prazo"><?= e($prazoTexto) ?><?php if ($prazoData !== ''): ?> · <?= e($prazoData) ?><?php endif ?></p>
<?php
$proximaDataExibir = '';
if ($proximaData !== '') {
    $dtProxima = \DateTime::createFromFormat('Y-m-d', $proximaData);
    $proximaDataExibir = $dtProxima !== false ? $dtProxima->format('d/m/Y') : $proximaData;
}
?>
<?php if ($proximaAcao !== '' || $proximaDataExibir !== ''): ?>
<p class="item-demanda-proximo<?= $acaoVencida ? ' acao-vencida' : '' ?>">
<?php if ($proximaAcao !== ''): ?><?= e($proximaAcao) ?><?php endif ?>
<?php if ($proximaDataExibir !== ''): ?><?php if ($proximaAcao !== ''): ?> · <?php endif ?><?= e($proximaDataExibir) ?><?php endif ?>
</p>
<?php endif ?>
<?php if ($diretor && (int) ($d['restrita_diretor'] ?? 0) === 1): ?>
<p class="item-demanda-restrita">Restrita</p>
<?php endif ?>
</li>
<?php endforeach ?>
</ul>