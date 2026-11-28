<?php
declare(strict_types=1);

namespace Services;

final class Auditoria
{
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
            'INSERT INTO movimentacao (entidade, entidade_id, campo, valor_anterior, valor_novo, usuario_id, ip) VALUES (?,?,?,?,?,?,?)'
        )->execute([
            $entidade,
            $entidadeId,
            $campo,
            $antes,
            $depois,
            $usuarioId,
            $ip !== '' ? $ip : null,
        ]);
    }
}