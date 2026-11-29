<?php
/** @var list<array<string,mixed>> $demandas @var array<int,array<string,mixed>> $blocosPorId @var string $origemFiltro @var string $busca @var string $aba @var array{abertas:int,entrada:int,execucao:int,aguardando:int,travadas:int} $contadores @var list<array{id:int,nome:string,filtros:array<string,string>}> $visoes @var bool $pode_gravar @var string $csrf @var string $erro @var bool $diretor @var string $hoje @var array<string,string> $origens @var array<string,string> $statusRotulos */
$dataBr = static function (?string $iso): string {
    $dt = $iso !== null && $iso !== '' ? \DateTimeImmutable::createFromFormat('!Y-m-d', $iso) : false;

    return $dt !== false ? $dt->format('d/m/Y') : '';
};
$chipsAba = [
    'abertas' => 'Abertas',
    'entrada' => 'Triagem',
    'execucao' => 'Execução',
    'aguardando' => 'Aguardando',
    'travadas' => 'Travadas',
];
$queryCsv = [];
if ($aba !== '') {
    $queryCsv['aba'] = $aba;
}
if ($busca !== '') {
    $queryCsv['q'] = $busca;
}
$hrefCsv = '/demandas.csv' . ($queryCsv !== [] ? '?' . http_build_query($queryCsv) : '');
?>
<h1>Demandas</h1>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<nav aria-label="Abas da lista">
<ul class="chips">
<?php foreach ($chipsAba as $codigo => $rotulo): ?>
<?php $hrefAba = '/demandas?aba=' . rawurlencode($codigo); ?>
<li><a href="<?= e($hrefAba) ?>"<?= $aba === $codigo ? ' aria-current="true"' : '' ?>><?= e($rotulo) ?> (<?= (int) ($contadores[$codigo] ?? 0) ?>)</a></li>
<?php endforeach ?>
</ul>
</nav>
<form class="form-filtros" method="get" action="/demandas">
<input type="hidden" name="aba" value="<?= e($aba) ?>">
<div class="campo">
<label for="busca-lista">Buscar</label>
<input id="busca-lista" type="search" name="q" value="<?= e($busca) ?>" autocomplete="off">
</div>
<div class="campo">
<label for="filtro-origem">Origem</label>
<select id="filtro-origem" name="origem">
<option value="">Todas</option>
<?php foreach ($origens as $codigo => $rotulo): ?>
<option value="<?= e($codigo) ?>"<?= $origemFiltro === $codigo ? ' selected' : '' ?>><?= e($rotulo) ?></option>
<?php endforeach ?>
</select>
</div>
<button type="submit" class="botao">Filtrar</button>
</form>
<p class="botoes"><a class="botao-sec" href="<?= e($hrefCsv) ?>">Exportar CSV</a></p>
<?php if ($visoes !== []): ?>
<nav aria-label="Visões salvas">
<ul class="lista-painel">
<?php foreach ($visoes as $visao): ?>
<?php
$paramsVisao = [];
if (isset($visao['filtros']['aba']) && (string) $visao['filtros']['aba'] !== '') {
    $paramsVisao['aba'] = (string) $visao['filtros']['aba'];
}
if (isset($visao['filtros']['q']) && trim((string) $visao['filtros']['q']) !== '') {
    $paramsVisao['q'] = trim((string) $visao['filtros']['q']);
}
$hrefVisao = '/demandas' . ($paramsVisao !== [] ? '?' . http_build_query($paramsVisao) : '');
?>
<li><a href="<?= e($hrefVisao) ?>"><?= e((string) $visao['nome']) ?></a></li>
<?php endforeach ?>
</ul>
</nav>
<?php endif ?>
<?php if ($pode_gravar): ?>
<form class="form-filtros" method="post" action="/demandas/visoes">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<input type="hidden" name="aba" value="<?= e($aba) ?>">
<input type="hidden" name="q" value="<?= e($busca) ?>">
<div class="campo">
<label for="nome-visao">Nome da visão</label>
<input type="text" id="nome-visao" name="nome" required maxlength="80">
</div>
<button type="submit" class="botao">Salvar visão</button>
</form>
<?php endif ?>
<p class="texto-sec painel-nota">Ordem por urgência: atrasadas, hoje, D-3 e D-7 sobem ao topo.</p>
<?php if ($demandas === []): ?>
<p class="vazio">Nenhuma demanda encontrada. Use <strong>Capturar</strong> para registrar a primeira.</p>
<?php else: ?>
<div class="cartao">
<table class="tabela tabela-cartoes">
<thead>
<tr><th>Demanda</th><th>Bloco</th><th>Status</th><th>Prazo</th><th>Próxima ação</th><th>Responsável</th><th>Movimentação</th></tr>
</thead>
<?php /* td sem espaço interno: o CSS usa td:empty */ ?>
<tbody>
<?php foreach ($demandas as $d): ?>
<?php
$bloco = $blocosPorId[(int) $d['bloco_id']] ?? null;
$sigla = $bloco !== null ? trim((string) ($bloco['sigla'] ?? '')) : '';
if ($bloco !== null && $sigla === '') {
    $sigla = (string) $bloco['nome'];
}
$referencia = (string) ($d['protocolo'] ?? $d['referencia_origem'] ?? '');
$proximaAcao = trim((string) ($d['proxima_acao'] ?? ''));
$proximaIso = (string) ($d['proxima_acao_data'] ?? '');
?>
<tr>
<td data-rotulo="Demanda"><a class="titulo-demanda" href="/demandas/<?= (int) $d['id'] ?>"><?= e((string) $d['titulo']) ?></a><?php if ($referencia !== ''): ?> <span class="texto-sec ref-demanda"><?= e($referencia) ?></span><?php endif ?><?php if ($diretor && (int) ($d['restrita_diretor'] ?? 0) === 1): ?> <span class="sem sem-neutro">Restrita</span><?php endif ?></td>
<td data-rotulo="Bloco"><?php if ($sigla !== ''): ?><span class="chip-bloco <?= e(Services\Blocos::classePaleta($bloco['paleta'] ?? null)) ?>"><?= e($sigla) ?></span><?php endif ?></td>
<td data-rotulo="Status"><?= e($statusRotulos[(string) $d['status']] ?? (string) $d['status']) ?></td>
<td data-rotulo="Prazo"><span class="sem <?= e((string) $d['prazo_classe']) ?>"><?= e((string) $d['prazo_rotulo']) ?></span></td>
<td data-rotulo="Próxima ação"<?= $d['acao_vencida'] ? ' class="acao-vencida"' : '' ?>><?= e($proximaAcao) ?><?php if ($proximaIso !== ''): ?><?= $proximaAcao !== '' ? ' · ' : '' ?><?= e($dataBr($proximaIso)) ?><?php endif ?></td>
<td data-rotulo="Responsável"><?= e((string) ($d['responsavel_nome'] ?? '')) ?></td>
<td data-rotulo="Movimentação"><span class="<?= e((string) $d['parada_classe']) ?>"><?= e((string) $d['parada_rotulo']) ?></span></td>
</tr>
<?php endforeach ?>
</tbody>
</table>
</div>
<?php endif ?>