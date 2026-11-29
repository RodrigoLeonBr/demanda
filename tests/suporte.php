<?php
declare(strict_types=1);

use Http\Sessao;

function criarUsuario(string $email, string $papel = 'servidor', string $senha = 'senha1234abcd', int $ativo = 1): int
{
    $hash = password_hash($senha, PASSWORD_ARGON2ID);
    db()->prepare('INSERT INTO usuario (nome, email, senha_hash, papel, ativo) VALUES (?,?,?,?,?)')
        ->execute(['Teste', $email, $hash, $papel, $ativo]);
    return (int) db()->lastInsertId();
}

function sessaoVazia(): Sessao
{
    $dados = [];
    return new Sessao($dados, static function (): void {
    });
}

function sessaoDe(int $usuarioId): Sessao
{
    $dados = [
        'usuario_id' => $usuarioId,
        'entrada_em' => date('Y-m-d H:i:s'),
        '_csrf' => 'teste',
    ];
    return new Sessao($dados, static function (): void {
    });
}

function criarBloco(string $nome): int
{
    db()->prepare('INSERT INTO bloco (nome, sigla, cor, ordem, ativo) VALUES (?,?,?,?,1)')
        ->execute([$nome, $nome, '#64748B', 50]);
    return (int) db()->lastInsertId();
}

function criarDemanda(int $blocoId, ?int $pessoaId = null, string $status = 'entrada'): int
{
    db()->prepare('INSERT INTO demanda (titulo, bloco_id, canal_origem, solicitante_id, status, data_entrada) VALUES (?,?,?,?,?,CURDATE())')
        ->execute(['Demanda teste', $blocoId, 'interno', $pessoaId, $status]);
    return (int) db()->lastInsertId();
}