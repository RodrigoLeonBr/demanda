<?php
declare(strict_types=1);

namespace Services;

final class Reunioes
{
    public const MSG_TITULO = 'Informe o título da reunião.';
    public const MSG_DATA = 'Informe a data e a hora da reunião.';

    private const CALENDARIOS = ['compartilhado', 'pessoal', 'ambos', 'nenhum'];

    public static function criar(array $entrada, array $usuario, string $ip): int
    {
        if (($usuario['papel'] ?? '') === 'consulta') {
            throw new \RuntimeException('Consulta não grava reunião.');
        }

        $titulo = trim((string) ($entrada['titulo'] ?? ''));
        if ($titulo === '' || strlen($titulo) > 200) {
            throw new \InvalidArgumentException(self::MSG_TITULO);
        }

        $dataHora = self::normalizarDataHora((string) ($entrada['data_hora'] ?? ''));
        if ($dataHora === null) {
            throw new \InvalidArgumentException(self::MSG_DATA);
        }

        $calendario = (string) ($entrada['calendario_destino'] ?? '');
        if (!in_array($calendario, self::CALENDARIOS, true)) {
            $calendario = 'nenhum';
        }

        $blocoId = null;
        if (array_key_exists('bloco_id', $entrada) && $entrada['bloco_id'] !== '' && $entrada['bloco_id'] !== null) {
            $blocoId = (int) $entrada['bloco_id'];
            $stBloco = db()->prepare('SELECT 1 FROM bloco WHERE id = ? AND ativo = 1');
            $stBloco->execute([$blocoId]);
            if ($stBloco->fetchColumn() === false || !Acesso::podeVerBloco($usuario, $blocoId)) {
                throw new \RuntimeException('Bloco não encontrado.');
            }
        }

        $local = array_key_exists('local', $entrada) ? trim((string) $entrada['local']) : '';
        $local = $local !== '' ? $local : null;
        $pauta = array_key_exists('pauta', $entrada) ? trim((string) $entrada['pauta']) : '';
        $pauta = $pauta !== '' ? $pauta : null;

        db()->prepare(
            'INSERT INTO reuniao (titulo, data_hora, local, pauta, bloco_id, status, calendario_destino, criado_por)
             VALUES (?,?,?,?,?,?,?,?)'
        )->execute([
            $titulo,
            $dataHora,
            $local,
            $pauta,
            $blocoId,
            'agendada',
            $calendario,
            (int) $usuario['id'],
        ]);

        return (int) db()->lastInsertId();
    }

    public static function adicionarDecisao(int $reuniaoId, string $texto, array $usuario): int
    {
        $texto = trim($texto);
        if ($texto === '') {
            throw new \InvalidArgumentException('Informe a decisão.');
        }

        $reuniao = self::reuniaoPorId($reuniaoId);
        if ($reuniao === null || !self::visivel($reuniao, $usuario)) {
            throw new \RuntimeException('Reunião não encontrada.');
        }

        $stOrdem = db()->prepare('SELECT COALESCE(MAX(ordem), 0) + 1 FROM ata_item WHERE reuniao_id = ?');
        $stOrdem->execute([$reuniaoId]);
        $ordem = (int) $stOrdem->fetchColumn();

        db()->prepare('INSERT INTO ata_item (reuniao_id, ordem, texto_decisao) VALUES (?,?,?)')
            ->execute([$reuniaoId, $ordem, $texto]);

        return (int) db()->lastInsertId();
    }

    /** @return list<array{id:int,ordem:int,texto_decisao:string}> */
    public static function decisoes(int $reuniaoId, array $usuario): array
    {
        $reuniao = self::reuniaoPorId($reuniaoId);
        if ($reuniao === null || !self::visivel($reuniao, $usuario)) {
            return [];
        }

        $st = db()->prepare(
            'SELECT id, ordem, texto_decisao FROM ata_item WHERE reuniao_id = ? ORDER BY ordem'
        );
        $st->execute([$reuniaoId]);
        $itens = [];
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $itens[] = [
                'id' => (int) $linha['id'],
                'ordem' => (int) $linha['ordem'],
                'texto_decisao' => (string) $linha['texto_decisao'],
            ];
        }

        return $itens;
    }

    private static function normalizarDataHora(string $bruto): ?string
    {
        $bruto = trim($bruto);
        if ($bruto === '') {
            return null;
        }

        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $bruto);
        if ($dt !== false && $dt->format('Y-m-d H:i:s') === $bruto) {
            return $dt->format('Y-m-d H:i:s');
        }

        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $bruto);
        if ($dt !== false && $dt->format('Y-m-d\TH:i') === $bruto) {
            return $dt->format('Y-m-d H:i:s');
        }

        return null;
    }

    /** @return ?array<string,mixed> */
    private static function reuniaoPorId(int $reuniaoId): ?array
    {
        $st = db()->prepare('SELECT id, bloco_id FROM reuniao WHERE id = ?');
        $st->execute([$reuniaoId]);
        $linha = $st->fetch(\PDO::FETCH_ASSOC);

        return $linha === false ? null : $linha;
    }

    /** @param array<string,mixed> $reuniao */
    private static function visivel(array $reuniao, array $usuario): bool
    {
        if (($usuario['papel'] ?? '') === 'diretor') {
            return true;
        }

        $blocoId = $reuniao['bloco_id'];
        if ($blocoId === null || $blocoId === '') {
            return false;
        }

        return in_array((int) $blocoId, Acesso::blocosVisiveis($usuario), true);
    }
}