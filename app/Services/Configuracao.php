<?php
declare(strict_types=1);

namespace Services;

final class Configuracao
{
    private const CHAVES_PRAZO = ['dias_prazo_atencao', 'dias_prazo_critico', 'dias_estagnacao'];

    /** @return list<array{chave:string,valor:string,descricao:?string}> */
    public static function listar(): array
    {
        $st = db()->query('SELECT chave, valor, descricao FROM configuracao ORDER BY chave');
        $linhas = [];
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $linhas[] = [
                'chave' => (string) $linha['chave'],
                'valor' => (string) $linha['valor'],
                'descricao' => $linha['descricao'] !== null ? (string) $linha['descricao'] : null,
            ];
        }

        return $linhas;
    }

    /** @param array<string,mixed> $entrada */
    public static function salvarPrazos(array $entrada, int $autorId, string $ip): ?string
    {
        $valores = [];
        foreach (self::CHAVES_PRAZO as $chave) {
            $bruto = $entrada[$chave] ?? '';
            if (!is_scalar($bruto) || !preg_match('/^\d+$/', (string) $bruto)) {
                return 'Informe um número de 1 a 30.';
            }
            $inteiro = (int) $bruto;
            if ($inteiro < 1 || $inteiro > 30) {
                return 'Informe um número de 1 a 30.';
            }
            $valores[$chave] = (string) $inteiro;
        }

        $antes = [];
        $st = db()->query(
            "SELECT chave, valor FROM configuracao WHERE chave IN ('dias_prazo_atencao', 'dias_prazo_critico', 'dias_estagnacao')"
        );
        foreach ($st->fetchAll(\PDO::FETCH_KEY_PAIR) as $chave => $valor) {
            $antes[(string) $chave] = (string) $valor;
        }

        $update = db()->prepare('UPDATE configuracao SET valor = ? WHERE chave = ?');
        foreach (self::CHAVES_PRAZO as $chave) {
            $novo = $valores[$chave];
            if (($antes[$chave] ?? null) === $novo) {
                continue;
            }
            $update->execute([$novo, $chave]);
            Auditoria::registrar(
                'configuracao',
                0,
                $chave,
                $antes[$chave] ?? null,
                $novo,
                $autorId,
                $ip,
            );
        }

        return null;
    }
}