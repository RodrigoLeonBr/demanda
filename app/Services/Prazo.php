<?php
declare(strict_types=1);

namespace Services;

final class Prazo
{
    public static function resolver(string $status, ?string $data): array
    {
        if (!in_array($status, ['definido', 'sem_prazo', 'a_definir'], true)) {
            throw new \InvalidArgumentException(Demandas::MSG_PRAZO_DATA);
        }
        if ($status !== 'definido') {
            return ['status' => $status, 'data' => null];
        }
        $data = trim((string) $data);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
            throw new \InvalidArgumentException(Demandas::MSG_PRAZO_DATA);
        }
        return ['status' => 'definido', 'data' => $data];
    }
}