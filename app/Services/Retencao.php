<?php
declare(strict_types=1);

namespace Services;

final class Retencao
{
    public static function expurgar(string $hoje): int
    {
        $pdo = db();

        $stAlerta = $pdo->prepare(
            'DELETE FROM alerta WHERE criado_em < DATE_SUB(?, INTERVAL 12 MONTH)'
        );
        $stAlerta->execute([$hoje]);
        $alertas = $stAlerta->rowCount();

        $stLogin = $pdo->prepare(
            'DELETE FROM tentativa_login WHERE criado_em < DATE_SUB(?, INTERVAL 12 MONTH)'
        );
        $stLogin->execute([$hoje]);
        $logins = $stLogin->rowCount();

        $outros = 0;
        foreach ([
            'DELETE FROM mcp_log WHERE criado_em < DATE_SUB(?, INTERVAL 12 MONTH)',
            'DELETE FROM oauth_codigo WHERE expira_em < DATE_SUB(?, INTERVAL 12 MONTH)',
            'DELETE FROM oauth_token WHERE refresh_expira_em < DATE_SUB(?, INTERVAL 12 MONTH)',
        ] as $sql) {
            $st = $pdo->prepare($sql);
            $st->execute([$hoje]);
            $outros += $st->rowCount();
        }

        return $alertas + $logins + $outros;
    }
}