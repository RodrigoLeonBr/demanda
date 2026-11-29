<?php
declare(strict_types=1);

namespace Services;

final class StatusDemanda
{
    public static function destinos(string $status): array
    {
        $matriz = require __DIR__ . '/../config/status_demanda.php';

        return $matriz[$status] ?? [];
    }

    public static function pode(string $de, string $para): bool
    {
        return in_array($para, self::destinos($de), true);
    }
}