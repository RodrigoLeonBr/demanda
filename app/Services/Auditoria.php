<?php
declare(strict_types=1);

namespace Services;

final class Auditoria
{
    /** 'mcp' enquanto a ponte executa uma ferramenta; null = tela. Services\Mcp liga e desliga. */
    public static ?string $origem = null;

    public static function registrar(
        string $entidade,
        int $entidadeId,
        string $campo,
        ?string $antes,
        ?string $depois,
        ?int $usuarioId,
        ?string $ip,
    ): void {
        db()->prepare(
            'INSERT INTO movimentacao (entidade, entidade_id, campo, valor_anterior, valor_novo, usuario_id, ip, origem) VALUES (?,?,?,?,?,?,?,?)'
        )->execute([
            $entidade,
            $entidadeId,
            $campo,
            $antes,
            $depois,
            $usuarioId,
            $ip !== '' ? $ip : null,
            self::$origem,
        ]);
    }

    /** @return list<array{quando:string,entidade:string,campo:string,antes:string,depois:string,usuario_id:?int,usuario:string}> */
    public static function listarAlteracoes(?int $usuarioId): array
    {
        $fuso = new \DateTimeZone('America/Sao_Paulo');
        $sql = 'SELECT m.entidade, m.campo, m.valor_anterior, m.valor_novo, m.usuario_id, m.criado_em, u.nome AS usuario_nome
                FROM movimentacao m
                LEFT JOIN usuario u ON u.id = m.usuario_id';
        $params = [];
        if ($usuarioId !== null) {
            $sql .= ' WHERE m.usuario_id = ?';
            $params[] = $usuarioId;
        }
        $sql .= ' ORDER BY m.criado_em DESC, m.id DESC LIMIT 100';
        $st = db()->prepare($sql);
        $st->execute($params);
        $saida = [];
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $campo = (string) $row['campo'];
            $antesBruto = $row['valor_anterior'] !== null ? (string) $row['valor_anterior'] : null;
            $depoisBruto = $row['valor_novo'] !== null ? (string) $row['valor_novo'] : null;
            $dt = new \DateTimeImmutable((string) $row['criado_em'], $fuso);
            $uid = $row['usuario_id'] !== null ? (int) $row['usuario_id'] : null;
            $nome = $row['usuario_nome'] !== null && $row['usuario_nome'] !== ''
                ? (string) $row['usuario_nome']
                : ($uid !== null ? '#' . $uid : '—');
            $saida[] = [
                'quando' => $dt->format('d/m/Y H:i'),
                'entidade' => (string) $row['entidade'],
                'campo' => $campo,
                'antes' => Demandas::valorLegivel($campo, $antesBruto),
                'depois' => Demandas::valorLegivel($campo, $depoisBruto),
                'usuario_id' => $uid,
                'usuario' => $nome,
            ];
        }

        return $saida;
    }

    /** @return list<array{quando:string,email:string,ip:string,sucesso:int,motivo:string}> */
    public static function listarAcessos(): array
    {
        $fuso = new \DateTimeZone('America/Sao_Paulo');
        $st = db()->query(
            'SELECT email, ip, sucesso, motivo, criado_em FROM tentativa_login ORDER BY criado_em DESC, id DESC LIMIT 100'
        );
        $saida = [];
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $dt = new \DateTimeImmutable((string) $row['criado_em'], $fuso);
            $saida[] = [
                'quando' => $dt->format('d/m/Y H:i'),
                'email' => (string) $row['email'],
                'ip' => (string) $row['ip'],
                'sucesso' => (int) $row['sucesso'],
                'motivo' => $row['motivo'] !== null ? (string) $row['motivo'] : '',
            ];
        }

        return $saida;
    }

    public static function csvAlteracoes(?int $usuarioId): string
    {
        $linhas = self::listarAlteracoes($usuarioId);
        $saida = "\xEF\xBB\xBF" . "Quando;Entidade;Campo;Antes;Depois;Usuário\n";
        foreach ($linhas as $linha) {
            $campos = [
                $linha['quando'],
                $linha['entidade'],
                $linha['campo'],
                $linha['antes'],
                $linha['depois'],
                $linha['usuario'],
            ];
            $saida .= implode(';', array_map(self::campoCsv(...), $campos)) . "\n";
        }

        return $saida;
    }

    /** @return array{backup:string,resultado:string,restauracao:string} */
    public static function resumoOperacao(): array
    {
        $st = db()->query(
            "SELECT chave, valor FROM configuracao WHERE chave IN ('backup_em', 'backup_resultado', 'restauracao_em')"
        );
        $valores = [];
        foreach ($st->fetchAll(\PDO::FETCH_KEY_PAIR) as $chave => $valor) {
            $valores[(string) $chave] = (string) $valor;
        }

        $legivel = static function (string $chave) use ($valores): string {
            $bruto = trim($valores[$chave] ?? '');

            return $bruto !== '' ? $bruto : 'Sem registro';
        };

        return [
            'backup' => $legivel('backup_em'),
            'resultado' => $legivel('backup_resultado'),
            'restauracao' => $legivel('restauracao_em'),
        ];
    }

    public static function contarFalhasCalendario(): int
    {
        return (int) db()->query(
            "SELECT COUNT(*) FROM movimentacao WHERE campo = 'calendario_falha'"
        )->fetchColumn();
    }

    private static function campoCsv(string $valor): string
    {
        if (str_contains($valor, ';') || str_contains($valor, '"') || str_contains($valor, "\n") || str_contains($valor, "\r")) {
            return '"' . str_replace('"', '""', $valor) . '"';
        }

        return $valor;
    }
}