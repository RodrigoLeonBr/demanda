<?php
declare(strict_types=1);

namespace Services;

final class Pessoas
{
    public const MSG_EXCLUIR_VINCULADA = 'Esta pessoa está ligada a demandas e só pode ser desativada.';

    /** @param array{nome?:string,tipo?:string,orgao?:string,cargo?:string,email?:string,telefone?:string,observacao?:string} $entrada */
    public static function criar(array $entrada, int $autorId, string $ip): int
    {
        $nome = trim((string) ($entrada['nome'] ?? ''));
        if ($nome === '') {
            throw new \InvalidArgumentException('Nome é obrigatório.');
        }
        $tipo = self::tipoValido((string) ($entrada['tipo'] ?? 'externo'));

        db()->prepare(
            'INSERT INTO pessoa_orgao (nome, tipo, orgao, cargo, email, telefone, observacao, ativo) VALUES (?,?,?,?,?,?,?,1)'
        )->execute([
            $nome,
            $tipo,
            self::textoOuNull($entrada['orgao'] ?? null),
            self::textoOuNull($entrada['cargo'] ?? null),
            self::textoOuNull($entrada['email'] ?? null),
            self::textoOuNull($entrada['telefone'] ?? null),
            self::textoOuNull($entrada['observacao'] ?? null),
        ]);
        $id = (int) db()->lastInsertId();

        Auditoria::registrar('pessoa_orgao', $id, 'nome', null, $nome, $autorId, $ip);

        return $id;
    }

    /** @param array{nome?:string,tipo?:string,orgao?:string,cargo?:string,email?:string,telefone?:string,observacao?:string} $entrada */
    public static function salvar(int $id, array $entrada, int $autorId, string $ip): ?string
    {
        $st = db()->prepare('SELECT * FROM pessoa_orgao WHERE id = ?');
        $st->execute([$id]);
        $atual = $st->fetch();
        if ($atual === false) {
            return 'Pessoa não encontrada.';
        }

        $updates = [];
        $params = [];

        if (array_key_exists('nome', $entrada)) {
            $nome = trim((string) $entrada['nome']);
            if ($nome === '') {
                return 'Nome é obrigatório.';
            }
            if ($nome !== (string) $atual['nome']) {
                $updates[] = 'nome = ?';
                $params[] = $nome;
                Auditoria::registrar('pessoa_orgao', $id, 'nome', (string) $atual['nome'], $nome, $autorId, $ip);
            }
        }

        if (array_key_exists('tipo', $entrada)) {
            $tipo = self::tipoValido((string) $entrada['tipo']);
            if ($tipo !== (string) $atual['tipo']) {
                $updates[] = 'tipo = ?';
                $params[] = $tipo;
                Auditoria::registrar('pessoa_orgao', $id, 'tipo', (string) $atual['tipo'], $tipo, $autorId, $ip);
            }
        }

        foreach (['orgao', 'cargo', 'email', 'telefone'] as $campo) {
            if (!array_key_exists($campo, $entrada)) {
                continue;
            }
            $novo = self::textoOuNull($entrada[$campo]);
            $antigo = $atual[$campo] !== null ? (string) $atual[$campo] : null;
            if ($novo !== $antigo) {
                $updates[] = "{$campo} = ?";
                $params[] = $novo;
                Auditoria::registrar('pessoa_orgao', $id, $campo, $antigo, $novo, $autorId, $ip);
            }
        }

        if (array_key_exists('observacao', $entrada)) {
            $novo = self::textoOuNull($entrada['observacao']);
            $antigo = $atual['observacao'] !== null ? (string) $atual['observacao'] : null;
            if ($novo !== $antigo) {
                $updates[] = 'observacao = ?';
                $params[] = $novo;
                Auditoria::registrar('pessoa_orgao', $id, 'observacao', $antigo, $novo, $autorId, $ip);
            }
        }

        if ($updates !== []) {
            $params[] = $id;
            db()->prepare('UPDATE pessoa_orgao SET ' . implode(', ', $updates) . ' WHERE id = ?')->execute($params);
        }

        return null;
    }

    public static function desativar(int $id, int $autorId, string $ip): void
    {
        $st = db()->prepare('SELECT ativo FROM pessoa_orgao WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch();
        if ($row === false) {
            return;
        }
        $ativoAtual = (int) $row['ativo'];
        if ($ativoAtual === 0) {
            return;
        }

        db()->prepare('UPDATE pessoa_orgao SET ativo = 0 WHERE id = ?')->execute([$id]);
        Auditoria::registrar('pessoa_orgao', $id, 'ativo', '1', '0', $autorId, $ip);
    }

    public static function excluir(int $id): ?string
    {
        $st = db()->prepare('SELECT id FROM pessoa_orgao WHERE id = ?');
        $st->execute([$id]);
        if ($st->fetch() === false) {
            return 'Pessoa não encontrada.';
        }

        $n = db()->prepare(
            'SELECT COUNT(*) FROM demanda WHERE solicitante_id = ? OR aguardando_pessoa_id = ?'
        );
        $n->execute([$id, $id]);
        if ((int) $n->fetchColumn() > 0) {
            return self::MSG_EXCLUIR_VINCULADA;
        }

        db()->prepare('DELETE FROM pessoa_orgao WHERE id = ?')->execute([$id]);

        return null;
    }

    /** @return list<array<string,mixed>> */
    public static function listar(?string $tipoFiltro): array
    {
        if ($tipoFiltro === 'interno' || $tipoFiltro === 'externo') {
            $st = db()->prepare(
                'SELECT p.*, (SELECT COUNT(*) FROM demanda d WHERE d.solicitante_id = p.id) AS qtd_solicitante
                 FROM pessoa_orgao p WHERE p.tipo = ? ORDER BY p.nome, p.id'
            );
            $st->execute([$tipoFiltro]);

            return $st->fetchAll();
        }

        $st = db()->query(
            'SELECT p.*, (SELECT COUNT(*) FROM demanda d WHERE d.solicitante_id = p.id) AS qtd_solicitante
             FROM pessoa_orgao p ORDER BY p.nome, p.id'
        );

        return $st->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public static function porId(int $id): ?array
    {
        $st = db()->prepare('SELECT * FROM pessoa_orgao WHERE id = ?');
        $st->execute([$id]);
        $row = $st->fetch();

        return $row === false ? null : $row;
    }

    /** @return list<array{id:int,nome:string}> */
    public static function sugerir(string $termo): array
    {
        $termo = trim($termo);
        if (mb_strlen($termo) < 3) {
            return [];
        }
        $escapado = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $termo);
        $like = '%' . $escapado . '%';
        $st = db()->prepare(
            'SELECT id, nome FROM pessoa_orgao WHERE ativo = 1 AND nome LIKE ? ESCAPE \'\\\\\' ORDER BY nome, id LIMIT 8'
        );
        $st->execute([$like]);
        $linhas = [];
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $linhas[] = ['id' => (int) $row['id'], 'nome' => (string) $row['nome']];
        }

        return $linhas;
    }

    private static function tipoValido(string $tipo): string
    {
        return $tipo === 'interno' ? 'interno' : 'externo';
    }

    private static function textoOuNull(mixed $valor): ?string
    {
        if ($valor === null) {
            return null;
        }
        $t = trim((string) $valor);

        return $t === '' ? null : $t;
    }
}