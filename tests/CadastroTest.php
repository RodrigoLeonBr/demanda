<?php
declare(strict_types=1);

use Http\Requisicao;
use Http\Roteador;

function test_us006_servidor_em_usuarios_403(): void
{
    $id = criarUsuario('srv@usuarios.saudeamericana.com.br');
    $r = (new Roteador(require RAIZ . '/app/rotas.php'))->despachar(
        new Requisicao('GET', '/usuarios', [], [], [], sessaoDe($id))
    );
    igual(403, $r->status);
}

function test_us006_novo_usuario_nasce_servidor_sem_bloco(): void
{
    $diretor = criarUsuario('dir@usuarios.saudeamericana.com.br', 'diretor');
    ['id' => $id] = Services\Usuarios::criar([
        'nome' => 'Nova',
        'email' => 'nova@saudeamericana.com.br',
    ], $diretor, '127.0.0.1');
    $linha = db()->prepare('SELECT papel FROM usuario WHERE id = ?');
    $linha->execute([$id]);
    igual('servidor', $linha->fetchColumn());
    $n = db()->prepare('SELECT COUNT(*) FROM usuario_bloco WHERE usuario_id = ?');
    $n->execute([$id]);
    igual(0, (int) $n->fetchColumn());
}

function test_us006_desativar_avisa_delegacoes_abertas(): void
{
    $diretor = criarUsuario('dir@deleg.saudeamericana.com.br', 'diretor');
    $alvo = criarUsuario('alvo@deleg.saudeamericana.com.br');
    $bloco = criarBloco('Deleg');
    criarDemanda($bloco);
    $demandaId = (int) db()->query('SELECT id FROM demanda ORDER BY id DESC LIMIT 1')->fetchColumn();
    db()->prepare('INSERT INTO delegacao (demanda_id, de_usuario_id, para_usuario_id, prazo_retorno, status_cobranca) VALUES (?,?,?,?,?)')
        ->execute([$demandaId, $diretor, $alvo, date('Y-m-d'), 'pendente']);
    $r = Services\Usuarios::atualizar($alvo, ['ativo' => 0], $diretor, '127.0.0.1');
    contem('Há delegações abertas para reatribuir.', (string) $r['aviso']);
    $ativo = db()->prepare('SELECT ativo FROM usuario WHERE id = ?');
    $ativo->execute([$alvo]);
    igual(0, (int) $ativo->fetchColumn());
}

function test_us006_desativar_lista_delegacoes_abertas(): void
{
    $diretor = criarUsuario('dir@listadel.saudeamericana.com.br', 'diretor');
    $alvo = criarUsuario('alvo@listadel.saudeamericana.com.br');
    $bloco = criarBloco('ListaDel');
    $demandaId = criarDemanda($bloco);
    $prazo = '2026-12-20';
    db()->prepare('UPDATE demanda SET titulo = ? WHERE id = ?')->execute(['Ofício da US006', $demandaId]);
    db()->prepare(
        'INSERT INTO delegacao (demanda_id, de_usuario_id, para_usuario_id, prazo_retorno, status_cobranca) VALUES (?,?,?,?,?)'
    )->execute([$demandaId, $diretor, $alvo, $prazo, 'pendente']);
    $lista = Services\Usuarios::delegacoesAbertas($alvo);
    confere(count($lista) === 1, 'uma delegação aberta');
    confere($lista[0]['titulo'] === 'Ofício da US006', 'título da demanda');
    confere((string) $lista[0]['prazo_retorno'] === $prazo, 'prazo de retorno');
    $r = Services\Usuarios::atualizar($alvo, ['ativo' => 0], $diretor, '127.0.0.1');
    contem(Services\Usuarios::AVISO_DELEGACOES, (string) $r['aviso']);
    contem('Ofício da US006', (string) $r['aviso']);
}

function test_us060_cadastro_grava_movimentacao(): void
{
    $diretor = criarUsuario('dir@aud.saudeamericana.com.br', 'diretor');
    ['id' => $id] = Services\Usuarios::criar(['nome' => 'Aud', 'email' => 'aud@saudeamericana.com.br'], $diretor, '127.0.0.1');
    $n = db()->prepare("SELECT COUNT(*) FROM movimentacao WHERE entidade = 'usuario' AND entidade_id = ? AND campo = 'email'");
    $n->execute([$id]);
    confere((int) $n->fetchColumn() === 1, 'movimentação do e-mail');
}

function test_us007_bloco_com_demanda_nao_exclui_sugere_desativar(): void
{
    $bloco = criarBloco('Com demanda');
    criarDemanda($bloco, null, 'concluida');
    contem('Desative em vez de excluir', (string) Services\Blocos::excluir($bloco));
}

function test_us007_bloco_inativo_fora_das_opcoes(): void
{
    $bloco = criarBloco('Inativo');
    $uid = criarUsuario('srv@inativo.saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')->execute([$uid, $bloco, 'edicao']);
    db()->prepare('UPDATE bloco SET ativo = 0 WHERE id = ?')->execute([$bloco]);
    $ids = Services\Acesso::blocosVisiveis(['id' => $uid, 'papel' => 'servidor']);
    confere(!in_array($bloco, $ids, true), 'inativo não entra');
}

function test_us007_bloco_com_abertas_nao_desativa(): void
{
    $bloco = criarBloco('Abertas');
    criarDemanda($bloco, null, 'entrada');
    $diretor = criarUsuario('dir@blocos.saudeamericana.com.br', 'diretor');
    contem('não pode ser desativado', (string) Services\Blocos::salvar($bloco, [
        'nome' => 'Abertas', 'sigla' => 'Abertas', 'paleta' => 1, 'ativo' => 0,
    ], $diretor, '127.0.0.1'));
    $ativo = db()->prepare('SELECT ativo FROM bloco WHERE id = ?');
    $ativo->execute([$bloco]);
    igual(1, (int) $ativo->fetchColumn());
}

function test_us061_pessoa_vinculada_so_desativa(): void
{
    $pessoa = Services\Pessoas::criar([
        'nome' => 'Órgão X', 'tipo' => 'externo',
    ], criarUsuario('dir@pessoas.saudeamericana.com.br', 'diretor'), '127.0.0.1');
    criarDemanda(criarBloco('Pessoa'), $pessoa);
    contem('só pode ser desativada', (string) Services\Pessoas::excluir($pessoa));
    $ativo = db()->prepare('SELECT ativo FROM pessoa_orgao WHERE id = ?');
    $ativo->execute([$pessoa]);
    igual(1, (int) $ativo->fetchColumn());
}

function test_admin_so_tem_cadastros(): void
{
    $id = criarUsuario('dir@admin.saudeamericana.com.br', 'diretor');
    $html = (new Roteador(require RAIZ . '/app/rotas.php'))->despachar(
        new Requisicao('GET', '/admin', [], [], [], sessaoDe($id))
    )->corpo;
    contem('>Usuários', $html);
    contem('>Blocos', $html);
    contem('>Pessoas e órgãos', $html);
    contem('Operação', $html);
    contem('Integrações', $html);
    confere(!str_contains($html, 'style="'), 'sem style inline');
}