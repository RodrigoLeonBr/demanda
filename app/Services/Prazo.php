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

    /** Texto do prazo para a tela: dd/mm/aaaa, "Sem prazo" ou "A definir". */
    public static function rotulo(string $status, ?string $data): string
    {
        if ($status === 'definido') {
            $dt = $data !== null && $data !== '' ? \DateTimeImmutable::createFromFormat('!Y-m-d', $data) : false;

            return $dt !== false ? $dt->format('d/m/Y') : 'Data definida';
        }

        return $status === 'a_definir' ? 'A definir' : 'Sem prazo';
    }

    /** Classe do selo de prazo (.sem-*). */
    public static function classe(string $status): string
    {
        // ponytail: sem nível ainda; a Sprint 3 troca por Services\Semaforo::nivel().
        return $status === 'definido' ? 'sem-neutro' : 'sem-sem-prazo';
    }
}
