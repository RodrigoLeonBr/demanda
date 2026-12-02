<?php
/** @var list<array<string,mixed>> $demandas @var array<int,array<string,mixed>> $blocosPorId @var string $origemFiltro @var string $busca @var string $aba @var bool $mostrarConcluidas @var array{abertas:int,entrada:int,execucao:int,aguardando:int,travadas:int} $contadores @var list<array{id:int,nome:string,filtros:array<string,string>}> $visoes @var bool $pode_gravar @var string $csrf @var string $erro @var bool $diretor @var string $hoje @var array<string,string> $origens @var array<string,string> $statusRotulos */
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
$queryBase = [];
if ($origemFiltro !== '') {
    $queryBase['origem'] = $origemFiltro;
}
if ($busca !== '') {
    $queryBase['q'] = $busca;
}
if ($mostrarConcluidas) {
    $queryBase['concluidas'] = '1';
}
$queryCsv = $queryBase;
if ($aba !== '') {
    $queryCsv['aba'] = $aba;
}
$hrefCsv = BASE . '/demandas.csv' . ($queryCsv !== [] ? '?' . http_build_query($queryCsv) : '');
?>
<div class="cabeca-pagina">
<div>
<h1>Demandas</h1>
<p class="texto-sec subtitulo"><?= (int) ($contadores['abertas'] ?? 0) ?> abertas · ordem por urgência: atrasadas, hoje, D-3 e D-7 sobem ao topo</p>
</div>
<p class="cabeca-acoes"><a class="botao-sec" href="<?= e($hrefCsv) ?>">Exportar CSV</a></p>
</div>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<form class="form-filtros" method="get" action="<?= BASE ?>/demandas">
<input type="hidden" name="aba" value="<?= e($aba) ?>">
<div class="campo campo-busca">
<label for="busca-lista">Buscar</label>
<input id="busca-lista" type="search" name="q" value="<?= e($busca) ?>" autocomplete="off" placeholder="Título, protocolo ou solicitante">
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
<label class="opcao-linha" for="filtro-concluidas">
<input id="filtro-concluidas" type="checkbox" name="concluidas" value="1"<?= $mostrarConcluidas ? ' checked' : '' ?>>
Mostrar concluídas
</label>
<button type="submit" class="botao-sec">Filtrar</button>
</form>
<div class="faixa-abas">
<nav aria-label="Abas da lista">
<ul class="chips abas-status">
<?php foreach ($chipsAba as $codigo => $rotulo): ?>
<?php
$paramsAba = $queryBase;
$paramsAba['aba'] = $codigo;
$hrefAba = BASE . '/demandas?' . http_build_query($paramsAba);
?>
<li><a href="<?= e($hrefAba) ?>"<?= $aba === $codigo ? ' aria-current="page"' : '' ?>><?= e($rotulo) ?> <span class="contagem"><?= (int) ($contadores[$codigo] ?? 0) ?></span></a></li>
<?php endforeach ?>
</ul>
</nav>
<?php if ($visoes !== [] || $pode_gravar): ?>
<div class="visoes">
<?php if ($visoes !== []): ?>
<nav aria-label="Visões salvas">
<span class="texto-sec visoes-rotulo">Visões salvas</span>
<ul class="chips chips-visao">
<?php foreach ($visoes as $visao): ?>
<?php
$paramsVisao = [];
if (isset($visao['filtros']['aba']) && (string) $visao['filtros']['aba'] !== '') {
    $paramsVisao['aba'] = (string) $visao['filtros']['aba'];
}
if (isset($visao['filtros']['q']) && trim((string) $visao['filtros']['q']) !== '') {
    $paramsVisao['q'] = trim((string) $visao['filtros']['q']);
}
if (($visao['filtros']['concluidas'] ?? '') === '1') {
    $paramsVisao['concluidas'] = '1';
}
$hrefVisao = BASE . '/demandas' . ($paramsVisao !== [] ? '?' . http_build_query($paramsVisao) : '');
?>
<li><a href="<?= e($hrefVisao) ?>"><?= e((string) $visao['nome']) ?></a></li>
<?php endforeach ?>
</ul>
</nav>
<?php endif ?>
<?php if ($pode_gravar): ?>
<details class="painel-acao salvar-visao">
<summary class="botao-sec">Salvar visão atual</summary>
<form class="form-filtros" method="post" action="<?= BASE ?>/demandas/visoes">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<input type="hidden" name="aba" value="<?= e($aba) ?>">
<input type="hidden" name="q" value="<?= e($busca) ?>">
<?php if ($mostrarConcluidas): ?>
<input type="hidden" name="concluidas" value="1">
<?php endif ?>
<div class="campo">
<label for="nome-visao">Nome da visão</label>
<input type="text" id="nome-visao" name="nome" required maxlength="80">
</div>
<button type="submit" class="botao">Salvar visão</button>
</form>
</details>
<?php endif ?>
</div>
<?php endif ?>
</div>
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
<td data-rotulo="Demanda"><a class="titulo-demanda" href="<?= BASE ?>/demandas/<?= (int) $d['id'] ?>"><?= e((string) $d['titulo']) ?></a><?php if ($referencia !== ''): ?> <span class="texto-sec ref-demanda"><?= e($referencia) ?></span><?php endif ?><?php if ($diretor && (int) ($d['restrita_diretor'] ?? 0) === 1): ?> <span class="sem sem-neutro">Restrita</span><?php endif ?><?php if ((int) ($d['privada'] ?? 0) === 1): ?> <span class="sem sem-neutro">Privada</span><?php endif ?></td>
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