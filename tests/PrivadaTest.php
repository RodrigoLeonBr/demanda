<?php
declare(strict_types=1);

// US-privada: visibilidade privada/pública por demanda

function test_privada_criar_publica_por_padrao(): void
{
    $blocoId = criarBloco('Priv-01');
    $uid = criarUsuario('priv-criar@test.com', 'servidor');
    db()->prepare("INSERT INTO usuario_bloco (usuario_id, bloco_id) VALUES (?,?)")->execute([$uid, $blocoId]);
    $usuario = ['id' => $uid, 'papel' => 'servidor'];

    $res = Services\Demandas::criar(
        ['titulo' => 'Publica', 'canal_origem' => 'interno', 'prazo_status' => 'sem_prazo', 'bloco_id' => $blocoId],
        $usuario,
        '127.0.0.1'
    );
    $privada = db()->query("SELECT privada FROM demanda WHERE id = {$res['id']}")->fetchColumn();
    igual('0', (string) $privada, 'Padrão deve ser pública (0)');
}

function test_privada_criar_marcada(): void
{
    $blocoId = criarBloco('Priv-02');
    $uid = criarUsuario('priv-marcar@test.com', 'servidor');
    db()->prepare("INSERT INTO usuario_bloco (usuario_id, bloco_id) VALUES (?,?)")->execute([$uid, $blocoId]);
    $usuario = ['id' => $uid, 'papel' => 'servidor'];

    $res = Services\Demandas::criar(
        ['titulo' => 'Privada', 'canal_origem' => 'interno', 'prazo_status' => 'sem_prazo', 'bloco_id' => $blocoId, 'privada' => '1'],
        $usuario,
        '127.0.0.1'
    );
    $privada = db()->query("SELECT privada FROM demanda WHERE id = {$res['id']}")->fetchColumn();
    igual('1', (string) $privada, 'Deve gravar privada = 1');
}

function test_privada_filtro_oculta_de_terceiro(): void
{
    $blocoId = criarBloco('Priv-03');
    $criador = criarUsuario('priv-cria@test.com', 'servidor');
    $terceiro = criarUsuario('priv-terceiro@test.com', 'servidor');
    db()->prepare("INSERT INTO usuario_bloco (usuario_id, bloco_id) VALUES (?,?)")->execute([$criador, $blocoId]);
    db()->prepare("INSERT INTO usuario_bloco (usuario_id, bloco_id) VALUES (?,?)")->execute([$terceiro, $blocoId]);

    db()->prepare(
        'INSERT INTO demanda (titulo, bloco_id, canal_origem, prazo_status, status, privada, criado_por, data_entrada) VALUES (?,?,?,?,?,?,?,CURDATE())'
    )->execute(['Privada', $blocoId, 'interno', 'sem_prazo', 'entrada', 1, $criador]);
    $id = (int) db()->lastInsertId();

    $filtro = Services\Demandas::filtroVisivel(['id' => $terceiro, 'papel' => 'servidor']);
    $st = db()->prepare("SELECT id FROM demanda d WHERE d.id = ? AND ({$filtro['sql']})");
    $st->execute([$id, ...$filtro['params']]);
    igual(false, $st->fetch(), 'Terceiro não deve ver demanda privada');
}

function test_privada_filtro_mostra_para_criador(): void
{
    $blocoId = criarBloco('Priv-04');
    $criador = criarUsuario('priv-cria2@test.com', 'servidor');
    db()->prepare("INSERT INTO usuario_bloco (usuario_id, bloco_id) VALUES (?,?)")->execute([$criador, $blocoId]);

    db()->prepare(
        'INSERT INTO demanda (titulo, bloco_id, canal_origem, prazo_status, status, privada, criado_por, data_entrada) VALUES (?,?,?,?,?,?,?,CURDATE())'
    )->execute(['Minha', $blocoId, 'interno', 'sem_prazo', 'entrada', 1, $criador]);
    $id = (int) db()->lastInsertId();

    $filtro = Services\Demandas::filtroVisivel(['id' => $criador, 'papel' => 'servidor']);
    $st = db()->prepare("SELECT id FROM demanda d WHERE d.id = ? AND ({$filtro['sql']})");
    $st->execute([$id, ...$filtro['params']]);
    igual($id, (int) $st->fetchColumn(), 'Criador deve ver sua própria demanda privada');
}

function test_privada_filtro_mostra_para_responsavel(): void
{
    $blocoId = criarBloco('Priv-05');
    $criador = criarUsuario('priv-cria3@test.com', 'servidor');
    $resp = criarUsuario('priv-resp@test.com', 'servidor');
    db()->prepare("INSERT INTO usuario_bloco (usuario_id, bloco_id) VALUES (?,?)")->execute([$criador, $blocoId]);
    db()->prepare("INSERT INTO usuario_bloco (usuario_id, bloco_id) VALUES (?,?)")->execute([$resp, $blocoId]);

    db()->prepare(
        'INSERT INTO demanda (titulo, bloco_id, canal_origem, prazo_status, status, privada, criado_por, responsavel_id, data_entrada) VALUES (?,?,?,?,?,?,?,?,CURDATE())'
    )->execute(['Deleg Priv', $blocoId, 'interno', 'sem_prazo', 'entrada', 1, $criador, $resp]);
    $id = (int) db()->lastInsertId();

    $filtro = Services\Demandas::filtroVisivel(['id' => $resp, 'papel' => 'servidor']);
    $st = db()->prepare("SELECT id FROM demanda d WHERE d.id = ? AND ({$filtro['sql']})");
    $st->execute([$id, ...$filtro['params']]);
    igual($id, (int) $st->fetchColumn(), 'Responsável deve ver demanda privada');
}

function test_privada_diretor_ve_tudo(): void
{
    $blocoId = criarBloco('Priv-06');
    $criador = criarUsuario('priv-cria4@test.com', 'servidor');
    $diretor = criarUsuario('priv-dir@test.com', 'diretor');
    db()->prepare("INSERT INTO usuario_bloco (usuario_id, bloco_id) VALUES (?,?)")->execute([$criador, $blocoId]);

    db()->prepare(
        'INSERT INTO demanda (titulo, bloco_id, canal_origem, prazo_status, status, privada, criado_por, data_entrada) VALUES (?,?,?,?,?,?,?,CURDATE())'
    )->execute(['Dir Priv', $blocoId, 'interno', 'sem_prazo', 'entrada', 1, $criador]);
    $id = (int) db()->lastInsertId();

    $filtro = Services\Demandas::filtroVisivel(['id' => $diretor, 'papel' => 'diretor']);
    $st = db()->prepare("SELECT id FROM demanda d WHERE d.id = ? AND ({$filtro['sql']})");
    $st->execute([$id, ...$filtro['params']]);
    igual($id, (int) $st->fetchColumn(), 'Diretor vê demanda privada');
}

function test_privada_porId_bloqueia_terceiro(): void
{
    $blocoId = criarBloco('Priv-07');
    $criador = criarUsuario('priv-cria5@test.com', 'servidor');
    $terceiro = criarUsuario('priv-terc2@test.com', 'servidor');
    db()->prepare("INSERT INTO usuario_bloco (usuario_id, bloco_id) VALUES (?,?)")->execute([$terceiro, $blocoId]);

    db()->prepare(
        'INSERT INTO demanda (titulo, bloco_id, canal_origem, prazo_status, status, privada, criado_por, data_entrada) VALUES (?,?,?,?,?,?,?,CURDATE())'
    )->execute(['Bloq', $blocoId, 'interno', 'sem_prazo', 'entrada', 1, $criador]);
    $id = (int) db()->lastInsertId();

    $resultado = Services\Demandas::porId($id, ['id' => $terceiro, 'papel' => 'servidor'], '127.0.0.1');
    igual(null, $resultado, 'porId deve retornar null para terceiro em demanda privada');
}

function test_privada_atualizar_muda_visibilidade(): void
{
    $blocoId = criarBloco('Priv-08');
    $uid = criarUsuario('priv-edit@test.com', 'servidor');
    db()->prepare("INSERT INTO usuario_bloco (usuario_id, bloco_id) VALUES (?,?)")->execute([$uid, $blocoId]);
    db()->prepare(
        'INSERT INTO demanda (titulo, bloco_id, canal_origem, prazo_status, status, privada, criado_por, data_entrada) VALUES (?,?,?,?,?,?,?,CURDATE())'
    )->execute(['Edit', $blocoId, 'interno', 'sem_prazo', 'entrada', 0, $uid]);
    $id = (int) db()->lastInsertId();

    $usuario = ['id' => $uid, 'papel' => 'servidor'];
    Services\Demandas::atualizar($id, ['privada' => '1'], $usuario, '127.0.0.1');
    $val = db()->query("SELECT privada FROM demanda WHERE id = $id")->fetchColumn();
    igual('1', (string) $val, 'atualizar deve gravar privada = 1');
}
