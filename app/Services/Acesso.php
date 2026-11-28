<?php
declare(strict_types=1);

namespace Services;

final class Acesso
{
    /** @return list<int> */
    public static function blocosVisiveis(array $usuario): array
    {
        if (($usuario['papel'] ?? '') === 'diretor') {
            $st = db()->query('SELECT id FROM bloco WHERE ativo = 1 ORDER BY ordem, id');

            return array_map(intval(...), $st->fetchAll(\PDO::FETCH_COLUMN));
        }

        $st = db()->prepare(
            'SELECT b.id FROM usuario_bloco ub
             INNER JOIN bloco b ON b.id = ub.bloco_id
             WHERE ub.usuario_id = ? AND b.ativo = 1 AND b.nome <> ?
             ORDER BY b.ordem, b.id'
        );
        $st->execute([(int) $usuario['id'], 'A classificar']);

        return array_map(intval(...), $st->fetchAll(\PDO::FETCH_COLUMN));
    }

    public static function podeVerBloco(array $usuario, int $blocoId): bool
    {
        if (($usuario['papel'] ?? '') === 'diretor') {
            return self::blocoAtivo($blocoId);
        }

        if (self::ehAClassificar($blocoId)) {
            return false;
        }

        $st = db()->prepare(
            'SELECT 1 FROM usuario_bloco ub
             INNER JOIN bloco b ON b.id = ub.bloco_id
             WHERE ub.usuario_id = ? AND ub.bloco_id = ? AND b.ativo = 1
             LIMIT 1'
        );
        $st->execute([(int) $usuario['id'], $blocoId]);

        return $st->fetchColumn() !== false;
    }

    public static function podeEditar(array $usuario, int $blocoId): bool
    {
        if (($usuario['papel'] ?? '') === 'consulta') {
            return false;
        }

        if (($usuario['papel'] ?? '') === 'diretor') {
            return self::blocoAtivo($blocoId);
        }

        if (!self::podeVerBloco($usuario, $blocoId)) {
            return false;
        }

        $st = db()->prepare('SELECT nivel FROM usuario_bloco WHERE usuario_id = ? AND bloco_id = ?');
        $st->execute([(int) $usuario['id'], $blocoId]);

        return $st->fetchColumn() === 'edicao';
    }

    public static function registrarNegado(int $usuarioId, string $caminho, string $ip): void
    {
        db()->prepare(
            'INSERT INTO movimentacao (entidade, entidade_id, campo, valor_novo, usuario_id, ip) VALUES (?,?,?,?,?,?)'
        )->execute(['acesso', 0, 'negado', $caminho, $usuarioId, $ip !== '' ? $ip : null]);
    }

    private static function blocoAtivo(int $blocoId): bool
    {
        $st = db()->prepare('SELECT ativo FROM bloco WHERE id = ?');
        $st->execute([$blocoId]);
        $ativo = $st->fetchColumn();

        return $ativo !== false && (int) $ativo === 1;
    }

    private static function ehAClassificar(int $blocoId): bool
    {
        $st = db()->prepare("SELECT 1 FROM bloco WHERE id = ? AND nome = 'A classificar' LIMIT 1");
        $st->execute([$blocoId]);

        return $st->fetchColumn() !== false;
    }
}