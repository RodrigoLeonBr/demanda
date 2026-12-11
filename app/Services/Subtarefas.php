<?php
declare(strict_types=1);

namespace Services;

final class Subtarefas
{
    /**
     * Subtarefas da demanda, com nome do responsável. Quem chama já conferiu a visibilidade da demanda.
     * @return list<array<string,mixed>>
     */
    public static function daDemanda(int $demandaId): array
    {
        $st = db()->prepare(
            'SELECT s.*, u.nome AS responsavel_nome
             FROM subtarefa s LEFT JOIN usuario u ON u.id = s.responsavel_id
             WHERE s.demanda_id = ? ORDER BY s.ordem, s.id'
        );
        $st->execute([$demandaId]);

        return $st->fetchAll(\PDO::FETCH_ASSOC);
    }

    public static function adicionar(int $demandaId, array $entrada, array $usuario, string $ip): int
    {
        $demanda = Demandas::porId($demandaId, $usuario, $ip);
        if ($demanda === null || !Acesso::podeEditar($usuario, (int) $demanda['bloco_id'])) {
            throw new \InvalidArgumentException('Sem permissão.');
        }
        $descricao = trim((string) ($entrada['descricao'] ?? ''));
        if ($descricao === '') {
            throw new \InvalidArgumentException('Informe a descrição da subtarefa.');
        }
        $responsavel = $entrada['responsavel_id'] ?? null;
        $responsavel = ($responsavel === '' || $responsavel === null) ? null : (int) $responsavel;
        $prazo = $entrada['prazo_data'] ?? null;
        $prazo = ($prazo === '' || $prazo === null) ? null : (string) $prazo;
        $esforco = $entrada['esforco_min'] ?? null;
        $esforco = ($esforco === '' || $esforco === null) ? null : (int) $esforco;

        if ($esforco !== null && ($esforco < 15 || $esforco > 30)) {
            throw new \InvalidArgumentException('Subtarefa deve ter de 15 a 30 min.');
        }
        if ($responsavel !== null) {
            $existe = db()->prepare('SELECT 1 FROM usuario WHERE id = ? AND ativo = 1');
            $existe->execute([$responsavel]);
            if ($existe->fetchColumn() === false) {
                throw new \InvalidArgumentException('Responsável inválido.');
            }
        }

        $ordem = db()->prepare('SELECT COALESCE(MAX(ordem), 0) + 1 FROM subtarefa WHERE demanda_id = ?');
        $ordem->execute([$demandaId]);
        db()->prepare(
            'INSERT INTO subtarefa (demanda_id, descricao, responsavel_id, prazo_data, esforco_min, ordem) VALUES (?,?,?,?,?,?)'
        )->execute([
            $demandaId,
            $descricao,
            $responsavel,
            $prazo,
            $esforco,
            (int) $ordem->fetchColumn(),
        ]);

        $id = (int) db()->lastInsertId();
        Auditoria::registrar('subtarefa', $id, 'descricao', null, $descricao, (int) $usuario['id'], $ip);
        self::tocarDemanda($demandaId);

        return $id;
    }

    public static function concluir(int $id, array $usuario, string $ip): void
    {
        $st = db()->prepare('SELECT * FROM subtarefa WHERE id = ?');
        $st->execute([$id]);
        $sub = $st->fetch(\PDO::FETCH_ASSOC);
        if ($sub === false) {
            throw new \InvalidArgumentException('Subtarefa não encontrada.');
        }
        if ((string) $sub['status'] === 'concluida') {
            return;
        }
        $demandaId = (int) $sub['demanda_id'];
        $demanda = Demandas::porId($demandaId, $usuario, $ip);
        if ($demanda === null || !Acesso::podeEditar($usuario, (int) $demanda['bloco_id'])) {
            throw new \InvalidArgumentException('Sem permissão.');
        }
        $usuarioId = (int) $usuario['id'];
        db()->prepare('UPDATE subtarefa SET status = ?, concluida_em = NOW() WHERE id = ?')
            ->execute(['concluida', $id]);
        Auditoria::registrar('subtarefa', $id, 'status', 'pendente', 'concluida', $usuarioId, $ip);
        self::tocarDemanda($demandaId);
    }

    /** Tira a subtarefa do plano sem apagar: status cancelada, com movimentação. */
    public static function cancelar(int $id, array $usuario, string $ip): void
    {
        $st = db()->prepare('SELECT * FROM subtarefa WHERE id = ?');
        $st->execute([$id]);
        $sub = $st->fetch(\PDO::FETCH_ASSOC);
        if ($sub === false) {
            throw new \InvalidArgumentException('Subtarefa não encontrada.');
        }
        $statusAntes = (string) $sub['status'];
        if ($statusAntes === 'cancelada' || $statusAntes === 'concluida') {
            return;
        }
        $demandaId = (int) $sub['demanda_id'];
        $demanda = Demandas::porId($demandaId, $usuario, $ip);
        if ($demanda === null || !Acesso::podeEditar($usuario, (int) $demanda['bloco_id'])) {
            throw new \InvalidArgumentException('Sem permissão.');
        }
        db()->prepare("UPDATE subtarefa SET status = 'cancelada' WHERE id = ?")->execute([$id]);
        Auditoria::registrar('subtarefa', $id, 'status', $statusAntes, 'cancelada', (int) $usuario['id'], $ip);
        self::tocarDemanda($demandaId);
    }

    private static function tocarDemanda(int $demandaId): void
    {
        db()->prepare('UPDATE demanda SET ultima_movimentacao_em = NOW() WHERE id = ?')->execute([$demandaId]);
    }
}