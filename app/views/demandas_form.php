<?php
/** @var array<string,string> $origens @var list<array<string,mixed>> $blocos @var list<array<string,mixed>> $tipos @var list<array<string,mixed>> $responsaveis @var bool $diretor @var string $csrf @var array<string,mixed> $entrada @var string $erro @var string $aviso @var bool $duplicado */
$v = static fn (string $c): string => e((string) ($entrada[$c] ?? ''));
$prazoStatus = (string) ($entrada['prazo_status'] ?? '');
$confirmar = $duplicado ? 1 : 0;
?>
<p class="captura-topo"><a class="fechar" href="<?= BASE ?>/demandas" aria-label="Fechar a captura">✕</a></p>
<h1>Capturar demanda</h1>
<?php if ($erro !== ''): ?>
<p class="alerta" role="alert"><?= e($erro) ?></p>
<?php endif ?>
<?php if ($aviso !== ''): ?>
<p class="alerta" role="alert"><?= e($aviso) ?></p>
<?php endif ?>
<form id="form-captura" class="form-captura" method="post" action="<?= BASE ?>/demandas">
<input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
<?php if ($duplicado): ?>
<input type="hidden" name="confirmar_duplicidade" value="1">
<?php endif ?>
<div class="campo">
<label for="titulo">Título</label>
<input type="text" id="titulo" name="titulo" required value="<?= $v('titulo') ?>">
</div>
<div class="campo">
<label for="canal_origem">Origem</label>
<select id="canal_origem" name="canal_origem" required>
<option value="">Escolha</option>
<?php foreach ($origens as $codigo => $rotulo): ?>
<option value="<?= e($codigo) ?>"<?= ($entrada['canal_origem'] ?? '') === $codigo ? ' selected' : '' ?>><?= e($rotulo) ?></option>
<?php endforeach ?>
</select>
</div>
<div class="campo">
<label id="rotulo-referencia" for="referencia_origem">Nº do protocolo 1DOC</label>
<input type="text" id="referencia_origem" name="referencia_origem" value="<?= $v('referencia_origem') ?>">
</div>
<fieldset class="campo">
<legend>Prazo</legend>
<div class="segmentado">
<label><input type="radio" name="prazo_status" value="definido"<?= $prazoStatus === 'definido' ? ' checked' : '' ?>> Data definida</label>
<label><input type="radio" name="prazo_status" value="sem_prazo"<?= $prazoStatus === 'sem_prazo' || $prazoStatus === '' ? ' checked' : '' ?>> Sem prazo</label>
<label><input type="radio" name="prazo_status" value="a_definir"<?= $prazoStatus === 'a_definir' ? ' checked' : '' ?>> A definir</label>
</div>
<div id="bloco-data-prazo" class="campo"<?= $prazoStatus !== 'definido' ? ' hidden' : '' ?>>
<label for="prazo_data">Data do prazo</label>
<input type="date" id="prazo_data" name="prazo_data" value="<?= $v('prazo_data') ?>">
<p class="atalhos-prazo">
<button type="button" class="atalho-data" data-dias="0">Hoje</button>
<button type="button" class="atalho-data" data-dias="7">+7d</button>
<button type="button" class="atalho-data" data-dias="15">+15d</button>
</p>
</div>
</fieldset>
<div class="campo">
<label for="proxima_acao">Próxima ação (até 30 min)</label>
<input type="text" id="proxima_acao" name="proxima_acao" placeholder="Qual o primeiro passo concreto?" value="<?= $v('proxima_acao') ?>">
</div>
<div class="campo">
<label for="proxima_acao_data">Data da próxima ação</label>
<input type="date" id="proxima_acao_data" name="proxima_acao_data" value="<?= $v('proxima_acao_data') ?>">
</div>
<p>
<button type="button" id="btn-mais-campos" class="botao-sec">Mais campos</button>
<span class="texto-sec">bloco, responsável, anexo</span>
</p>
<div id="mais-campos" hidden>
<div class="campo">
<label for="bloco_id">Bloco</label>
<select id="bloco_id" name="bloco_id">
<?php if ($diretor): ?>
<option value="">A classificar (triagem)</option>
<?php endif ?>
<?php foreach ($blocos as $bloco): ?>
<?php if ((string) $bloco['nome'] === 'A classificar') { continue; } ?>
<option value="<?= (int) $bloco['id'] ?>"<?= (string) ($entrada['bloco_id'] ?? '') === (string) $bloco['id'] ? ' selected' : '' ?>><?= e((string) $bloco['nome']) ?></option>
<?php endforeach ?>
</select>
</div>
<div class="campo">
<label for="responsavel_id">Responsável</label>
<select id="responsavel_id" name="responsavel_id">
<option value="">—</option>
<?php foreach ($responsaveis as $resp): ?>
<option value="<?= (int) $resp['id'] ?>"<?= (string) ($entrada['responsavel_id'] ?? '') === (string) $resp['id'] ? ' selected' : '' ?>><?= e((string) $resp['nome']) ?></option>
<?php endforeach ?>
</select>
</div>
<div class="campo">
<label for="tipo_id">Tipo</label>
<select id="tipo_id" name="tipo_id">
<option value="">—</option>
<?php foreach ($tipos as $tipo): ?>
<option value="<?= (int) $tipo['id'] ?>"<?= (string) ($entrada['tipo_id'] ?? '') === (string) $tipo['id'] ? ' selected' : '' ?>><?= e((string) $tipo['nome']) ?></option>
<?php endforeach ?>
</select>
</div>
<div class="campo">
<label for="solicitante_nome">Solicitante</label>
<input type="hidden" id="solicitante_id" name="solicitante_id" value="<?= $v('solicitante_id') ?>">
<input type="text" id="solicitante_nome" name="solicitante_nome" value="<?= $v('solicitante_nome') ?>" autocomplete="off">
<ul id="sugestoes-solicitante" class="sugestoes" hidden></ul>
</div>
<div class="campo">
<label for="prioridade">Prioridade</label>
<select id="prioridade" name="prioridade">
<option value=""<?= ($entrada['prioridade'] ?? '') === '' ? ' selected' : '' ?>>Sem prioridade</option>
<option value="alta"<?= ($entrada['prioridade'] ?? '') === 'alta' ? ' selected' : '' ?>>Alta</option>
<option value="media"<?= ($entrada['prioridade'] ?? '') === 'media' ? ' selected' : '' ?>>Média</option>
<option value="baixa"<?= ($entrada['prioridade'] ?? '') === 'baixa' ? ' selected' : '' ?>>Baixa</option>
</select>
</div>
<div class="campo">
<label for="esforco_estimado_min">Esforço estimado</label>
<select id="esforco_estimado_min" name="esforco_estimado_min">
<option value="">—</option>
<option value="15"<?= (string) ($entrada['esforco_estimado_min'] ?? '') === '15' ? ' selected' : '' ?>>15 min</option>
<option value="30"<?= (string) ($entrada['esforco_estimado_min'] ?? '') === '30' ? ' selected' : '' ?>>30 min</option>
<option value="60"<?= (string) ($entrada['esforco_estimado_min'] ?? '') === '60' ? ' selected' : '' ?>>60 min</option>
<option value="90"<?= (string) ($entrada['esforco_estimado_min'] ?? '') === '90' ? ' selected' : '' ?>>Mais</option>
</select>
</div>
<p id="aviso-esforco" class="texto-sec"<?= (string) ($entrada['esforco_estimado_min'] ?? '') !== '90' ? ' hidden' : '' ?>>Acima de 60 min, a demanda só é salva com uma próxima ação de até 30 min.</p>
<div class="campo">
<label for="descricao">Descrição</label>
<textarea id="descricao" name="descricao" rows="4"><?= $v('descricao') ?></textarea>
</div>
<p><button type="button" class="botao-sec" disabled>Anexar arquivo</button> <span class="texto-sec">pdf, docx, xlsx, odt, jpg, png · 10 MB</span></p>
<p>
<input type="hidden" name="privada" value="0">
<label class="opcao-linha"><input type="checkbox" name="privada" value="1"<?= !empty($entrada['privada']) ? ' checked' : '' ?>> Privada — visível só para mim e para o responsável</label>
</p>
<?php if ($diretor): ?>
<p><label class="opcao-linha"><input type="checkbox" name="restrita_diretor" value="1"<?= !empty($entrada['restrita_diretor']) ? ' checked' : '' ?>> Restrita ao Diretor</label></p>
<?php endif ?>
<p class="texto-sec">Não registre dados de pacientes nem de ouvidoria.</p>
</div>
<div class="barra-registrar">
<p class="texto-sec">Pode ficar para a triagem. A demanda entra no status Entrada.</p>
<?php if ($duplicado): ?>
<button type="submit" class="botao">Confirmar e registrar</button>
<?php else: ?>
<button type="submit" id="btn-registrar" class="botao" disabled>Registrar demanda</button>
<?php endif ?>
</div>
</form>
<script src="<?= asset('/assets/js/captura.js') ?>" defer></script>