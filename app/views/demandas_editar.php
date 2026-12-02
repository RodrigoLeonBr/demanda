<?php
/** @var array<string,mixed> $demanda @var array<string,mixed> $valores @var string $erro @var array<string,string> $origens @var list<array<string,mixed>> $blocos @var list<array<string,mixed>> $tipos @var list<array<string,mixed>> $responsaveis @var list<array<string,mixed>> $pessoas @var bool $diretor @var string $csrf */
$idDemanda = (int) $demanda['id'];
$v = static fn (string $c): string => e((string) ($valores[$c] ?? ''));
$sel = static fn (string $c, mixed $valor): string => (string) ($valores[$c] ?? '') === (string) $valor ? ' selected' : '';
$prazoStatus = (string) ($valores['prazo_status'] ?? 'sem_prazo');
?>
<p class="migalha"><a href="<?= BASE ?>/demandas">Demandas</a> <span aria-hidden="true">›</span> <a href="<?= BASE ?>/demandas/<?= $idDemanda ?>">#<?= $idDemanda ?></a></p>
<div class="cabeca-pagina">
<h1>Editar demanda</h1>
<p class="cabeca-acoes so-desktop">
<a class="botao-sec" href="<?= BASE ?>/demandas/<?= $idDemanda ?>">Cancelar</a>
<button type="submit" form="form-edicao" class="botao">Salvar alterações</button>
</p>
</div>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<form id="form-edicao" class="form-colunas" method="post" action="<?= BASE ?>/demandas/<?= $idDemanda ?>/editar">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<div class="campo campo-largo">
<label for="titulo">Título</label>
<input type="text" id="titulo" name="titulo" required maxlength="255" value="<?= $v('titulo') ?>">
</div>
<div class="campo">
<label for="canal_origem">Origem</label>
<select id="canal_origem" name="canal_origem" required>
<?php foreach ($origens as $codigo => $rotulo): ?>
<option value="<?= e($codigo) ?>"<?= $sel('canal_origem', $codigo) ?>><?= e($rotulo) ?></option>
<?php endforeach ?>
</select>
</div>
<div class="campo">
<label for="referencia_origem">Protocolo ou referência</label>
<input type="text" id="referencia_origem" name="referencia_origem" value="<?= $v('referencia_origem') ?>">
</div>
<div class="campo">
<label for="bloco_id">Bloco</label>
<select id="bloco_id" name="bloco_id" required>
<?php foreach ($blocos as $bloco): ?>
<option value="<?= (int) $bloco['id'] ?>"<?= $sel('bloco_id', $bloco['id']) ?>><?= e((string) $bloco['nome']) ?></option>
<?php endforeach ?>
</select>
</div>
<div class="campo">
<label for="tipo_id">Tipo</label>
<select id="tipo_id" name="tipo_id">
<option value="">—</option>
<?php foreach ($tipos as $tipo): ?>
<option value="<?= (int) $tipo['id'] ?>"<?= $sel('tipo_id', $tipo['id']) ?>><?= e((string) $tipo['nome']) ?></option>
<?php endforeach ?>
</select>
</div>
<div class="campo">
<label for="solicitante_id">Solicitante</label>
<select id="solicitante_id" name="solicitante_id">
<option value="">—</option>
<?php foreach ($pessoas as $pessoa): ?>
<option value="<?= (int) $pessoa['id'] ?>"<?= $sel('solicitante_id', $pessoa['id']) ?>><?= e((string) $pessoa['nome']) ?></option>
<?php endforeach ?>
</select>
</div>
<div class="campo">
<label for="responsavel_id">Responsável</label>
<select id="responsavel_id" name="responsavel_id">
<option value="">—</option>
<?php foreach ($responsaveis as $resp): ?>
<option value="<?= (int) $resp['id'] ?>"<?= $sel('responsavel_id', $resp['id']) ?>><?= e((string) $resp['nome']) ?></option>
<?php endforeach ?>
</select>
</div>
<div class="campo">
<label for="prioridade">Prioridade</label>
<select id="prioridade" name="prioridade">
<option value=""<?= $sel('prioridade', '') ?>>Sem prioridade</option>
<option value="alta"<?= $sel('prioridade', 'alta') ?>>Alta</option>
<option value="media"<?= $sel('prioridade', 'media') ?>>Média</option>
<option value="baixa"<?= $sel('prioridade', 'baixa') ?>>Baixa</option>
</select>
</div>
<fieldset class="campo">
<legend>Prazo</legend>
<div class="segmentado">
<label><input type="radio" name="prazo_status" value="definido"<?= $prazoStatus === 'definido' ? ' checked' : '' ?>> Data definida</label>
<label><input type="radio" name="prazo_status" value="sem_prazo"<?= $prazoStatus === 'sem_prazo' ? ' checked' : '' ?>> Sem prazo</label>
<label><input type="radio" name="prazo_status" value="a_definir"<?= $prazoStatus === 'a_definir' ? ' checked' : '' ?>> A definir</label>
</div>
</fieldset>
<div class="campo">
<label for="prazo_data">Data do prazo <span class="texto-sec">(só em Data definida)</span></label>
<input type="date" id="prazo_data" name="prazo_data" value="<?= $v('prazo_data') ?>">
</div>
<div class="campo">
<label for="esforco_estimado_min">Esforço estimado</label>
<select id="esforco_estimado_min" name="esforco_estimado_min">
<option value="">—</option>
<?php
$esforcos = ['15' => '15 min', '30' => '30 min', '60' => '60 min', '90' => 'Mais de 60 min'];
$esforcoAtual = (string) ($valores['esforco_estimado_min'] ?? '');
if ($esforcoAtual !== '' && !isset($esforcos[$esforcoAtual])) {
    $esforcos[$esforcoAtual] = $esforcoAtual . ' min'; // valor antigo fora da lista não se perde ao salvar
}
?>
<?php foreach ($esforcos as $min => $rotulo): ?>
<option value="<?= $min ?>"<?= $sel('esforco_estimado_min', $min) ?>><?= e($rotulo) ?></option>
<?php endforeach ?>
</select>
</div>
<div class="campo campo-largo">
<label for="descricao">Descrição</label>
<textarea id="descricao" name="descricao" rows="5"><?= $v('descricao') ?></textarea>
</div>
<p class="campo-largo">
<input type="hidden" name="privada" value="0">
<label class="opcao-linha"><input type="checkbox" name="privada" value="1"<?= (int) ($valores['privada'] ?? 0) === 1 ? ' checked' : '' ?>> Privada — visível só para o criador e o responsável</label>
</p>
<?php if ($diretor): ?>
<p class="campo-largo">
<input type="hidden" name="restrita_diretor" value="0">
<label class="opcao-linha"><input type="checkbox" name="restrita_diretor" value="1"<?= (int) ($valores['restrita_diretor'] ?? 0) === 1 ? ' checked' : '' ?>> Restrita ao Diretor</label>
</p>
<?php endif ?>
<p class="texto-sec campo-largo">Status, próximo passo e subtarefas mudam na tela da demanda. Não registre dados de pacientes nem de ouvidoria.</p>
<p class="botoes campo-largo so-celular">
<button type="submit" class="botao">Salvar alterações</button>
<a class="botao-sec" href="<?= BASE ?>/demandas/<?= $idDemanda ?>">Cancelar</a>
</p>
</form>
