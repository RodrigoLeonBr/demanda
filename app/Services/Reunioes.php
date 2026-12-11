<?php
declare(strict_types=1);

namespace Services;

final class Reunioes
{
    public const MSG_TITULO = 'Informe o título da reunião.';
    public const MSG_DATA = 'Informe a data e a hora da reunião.';
    public const MSG_CONVERTER = 'Informe o responsável e o prazo para converter a decisão.';
    public const MSG_ENCERRAR = 'Toda decisão precisa virar demanda ou ter um descarte justificado.';
    public const MSG_DESCARTE = 'Informe o motivo do descarte.';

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

        $id = (int) db()->lastInsertId();
        Auditoria::registrar('reuniao', $id, 'titulo', null, $titulo, (int) $usuario['id'], $ip);

        return $id;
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

    /**
     * @return array{id:int,titulo:string,data_hora:string,status:string,itens:list<array{
     *     id:int,ordem:int,texto_decisao:string,demanda_id:?int,demanda_titulo:?string,
     *     demanda_status:string,descarte_motivo:?string
     * }>}
     */
    public static function ata(int $reuniaoId, array $usuario): array
    {
        $stReuniao = db()->prepare(
            'SELECT id, titulo, data_hora, local, pauta, calendario_destino, status, bloco_id FROM reuniao WHERE id = ?'
        );
        $stReuniao->execute([$reuniaoId]);
        $reuniao = $stReuniao->fetch(\PDO::FETCH_ASSOC);
        if ($reuniao === false || !self::visivel($reuniao, $usuario)) {
            throw new \RuntimeException('Reunião não encontrada.');
        }

        $st = db()->prepare(
            'SELECT ai.id, ai.ordem, ai.texto_decisao, ai.demanda_id, ai.descarte_motivo,
                    d.titulo AS demanda_titulo, d.status AS demanda_status_codigo
             FROM ata_item ai
             LEFT JOIN demanda d ON d.id = ai.demanda_id
             WHERE ai.reuniao_id = ?
             ORDER BY ai.ordem'
        );
        $st->execute([$reuniaoId]);

        $itens = [];
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $demandaIdBruto = $linha['demanda_id'];
            $demandaId = $demandaIdBruto !== null && $demandaIdBruto !== ''
                ? (int) $demandaIdBruto
                : null;

            $demandaTitulo = $demandaId !== null ? (string) $linha['demanda_titulo'] : null;

            $statusCodigo = $linha['demanda_status_codigo'] ?? null;
            $demandaStatus = '';
            if ($demandaId !== null && $statusCodigo !== null && $statusCodigo !== '') {
                $demandaStatus = StatusDemanda::ROTULOS[(string) $statusCodigo] ?? '';
            }

            $descarteBruto = $linha['descarte_motivo'];
            $descarteMotivo = $descarteBruto !== null && trim((string) $descarteBruto) !== ''
                ? (string) $descarteBruto
                : null;

            $itens[] = [
                'id' => (int) $linha['id'],
                'ordem' => (int) $linha['ordem'],
                'texto_decisao' => (string) $linha['texto_decisao'],
                'demanda_id' => $demandaId,
                'demanda_titulo' => $demandaTitulo,
                'demanda_status' => $demandaStatus,
                'descarte_motivo' => $descarteMotivo,
            ];
        }

        return [
            'id' => (int) $reuniao['id'],
            'titulo' => (string) $reuniao['titulo'],
            'data_hora' => (string) $reuniao['data_hora'],
            'local' => (string) ($reuniao['local'] ?? ''),
            'pauta' => (string) ($reuniao['pauta'] ?? ''),
            'calendario_destino' => (string) ($reuniao['calendario_destino'] ?? 'nenhum'),
            'status' => (string) $reuniao['status'],
            'itens' => $itens,
        ];
    }

    public static function atualizar(int $reuniaoId, array $entrada, array $usuario, string $ip = ''): void
    {
        if (($usuario['papel'] ?? '') === 'consulta') {
            throw new \RuntimeException('Sem permissão para editar reunião.');
        }

        $reuniao = self::reuniaoPorId($reuniaoId);
        if ($reuniao === null || !self::visivel($reuniao, $usuario)) {
            throw new \RuntimeException('Reunião não encontrada.');
        }
        if ((string) ($reuniao['status'] ?? '') !== 'agendada') {
            throw new \RuntimeException('Só é possível editar reuniões agendadas.');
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

        $local = trim((string) ($entrada['local'] ?? ''));
        $local = $local !== '' ? $local : null;
        $pauta = trim((string) ($entrada['pauta'] ?? ''));
        $pauta = $pauta !== '' ? $pauta : null;

        db()->prepare(
            'UPDATE reuniao SET titulo = ?, data_hora = ?, local = ?, pauta = ?, calendario_destino = ?, atualizado_em = NOW() WHERE id = ?'
        )->execute([$titulo, $dataHora, $local, $pauta, $calendario, $reuniaoId]);
        if ($dataHora !== (string) $reuniao['data_hora']) {
            Auditoria::registrar('reuniao', $reuniaoId, 'data_hora', (string) $reuniao['data_hora'], $dataHora, (int) $usuario['id'], $ip);
        }
    }

    public static function converter(int $itemId, array $entrada, array $usuario, string $ip): int
    {
        $st = db()->prepare(
            'SELECT ai.id, ai.reuniao_id, ai.texto_decisao, ai.demanda_id, r.bloco_id
             FROM ata_item ai
             INNER JOIN reuniao r ON r.id = ai.reuniao_id
             WHERE ai.id = ?'
        );
        $st->execute([$itemId]);
        $item = $st->fetch(\PDO::FETCH_ASSOC);
        if ($item === false) {
            throw new \RuntimeException('Reunião não encontrada.');
        }

        $reuniao = ['id' => (int) $item['reuniao_id'], 'bloco_id' => $item['bloco_id']];
        if (!self::visivel($reuniao, $usuario)) {
            throw new \RuntimeException('Reunião não encontrada.');
        }

        if ($item['demanda_id'] !== null && $item['demanda_id'] !== '') {
            throw new \RuntimeException('Esta decisão já virou demanda.');
        }

        $responsavelBruto = $entrada['responsavel_id'] ?? null;
        $responsavelOk = false;
        $responsavelId = 0;
        if ($responsavelBruto !== null && $responsavelBruto !== '') {
            $responsavelId = (int) $responsavelBruto;
            $stUser = db()->prepare('SELECT 1 FROM usuario WHERE id = ? AND ativo = 1');
            $stUser->execute([$responsavelId]);
            $responsavelOk = $stUser->fetchColumn() !== false;
        }

        $prazoBruto = $entrada['prazo_data'] ?? null;
        if (!$responsavelOk || !self::dataIso($prazoBruto)) {
            throw new \InvalidArgumentException(self::MSG_CONVERTER);
        }
        $prazoData = (string) $prazoBruto;

        $titulo = mb_substr(trim((string) $item['texto_decisao']), 0, 200);

        $criar = [
            'titulo' => $titulo,
            'canal_origem' => 'reuniao',
            'prazo_status' => 'definido',
            'prazo_data' => $prazoData,
            'responsavel_id' => $responsavelId,
        ];
        if ($item['bloco_id'] !== null && $item['bloco_id'] !== '') {
            $criar['bloco_id'] = (int) $item['bloco_id'];
        }

        $resultado = Demandas::criar($criar, $usuario, $ip);
        $demandaId = (int) $resultado['id'];

        db()->prepare('UPDATE demanda SET reuniao_id = ? WHERE id = ?')
            ->execute([(int) $item['reuniao_id'], $demandaId]);

        db()->prepare(
            'UPDATE ata_item SET demanda_id = ?, responsavel_id = ?, prazo_data = ? WHERE id = ?'
        )->execute([$demandaId, $responsavelId, $prazoData, $itemId]);

        return $demandaId;
    }

    public static function descartar(int $itemId, string $motivo, array $usuario): void
    {
        $st = db()->prepare(
            'SELECT ai.id, ai.reuniao_id, ai.demanda_id, r.bloco_id
             FROM ata_item ai
             INNER JOIN reuniao r ON r.id = ai.reuniao_id
             WHERE ai.id = ?'
        );
        $st->execute([$itemId]);
        $item = $st->fetch(\PDO::FETCH_ASSOC);
        if ($item === false) {
            throw new \RuntimeException('Reunião não encontrada.');
        }

        $reuniao = ['id' => (int) $item['reuniao_id'], 'bloco_id' => $item['bloco_id']];
        if (!self::visivel($reuniao, $usuario)) {
            throw new \RuntimeException('Reunião não encontrada.');
        }

        if ($item['demanda_id'] !== null && $item['demanda_id'] !== '') {
            throw new \RuntimeException('Esta decisão já virou demanda.');
        }

        $motivo = trim($motivo);
        if ($motivo === '') {
            throw new \InvalidArgumentException(self::MSG_DESCARTE);
        }
        if (strlen($motivo) > 500) {
            throw new \InvalidArgumentException('O motivo cabe em 500 caracteres.');
        }

        db()->prepare('UPDATE ata_item SET descarte_motivo = ? WHERE id = ?')
            ->execute([$motivo, $itemId]);
    }

    private const DIA_SEMANA = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];

    /** @return list<array{id:int,titulo:string,hora:string,local:string,participantes:int,hoje:bool,dia_semana:string}> */
    public static function deHoje(array $usuario, string $hoje): array
    {
        $fim = (new \DateTimeImmutable($hoje))->modify('+3 days')->format('Y-m-d');
        $st = db()->prepare(
            'SELECT r.id, r.titulo, r.data_hora, r.local, r.bloco_id,
                    COUNT(rp.id) AS participantes
             FROM reuniao r
             LEFT JOIN reuniao_participante rp ON rp.reuniao_id = r.id
             WHERE r.status = ? AND DATE(r.data_hora) BETWEEN ? AND ?
             GROUP BY r.id
             ORDER BY r.data_hora'
        );
        $st->execute(['agendada', $hoje, $fim]);
        $lista = [];
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            if (!self::visivel($linha, $usuario)) {
                continue;
            }
            $dt = new \DateTimeImmutable((string) $linha['data_hora']);
            $dataReu = $dt->format('Y-m-d');
            $lista[] = [
                'id' => (int) $linha['id'],
                'titulo' => (string) $linha['titulo'],
                'hora' => $dt->format('H:i'),
                'local' => (string) ($linha['local'] ?? ''),
                'participantes' => (int) $linha['participantes'],
                'hoje' => $dataReu === $hoje,
                'dia_semana' => self::DIA_SEMANA[(int) $dt->format('w')],
            ];
        }

        return $lista;
    }

    /** Reunião completa se visível para o usuário. */
    public static function porId(int $reuniaoId, array $usuario): ?array
    {
        $st = db()->prepare('SELECT id, titulo, data_hora, local, pauta, status, bloco_id, calendario_destino FROM reuniao WHERE id = ?');
        $st->execute([$reuniaoId]);
        $linha = $st->fetch(\PDO::FETCH_ASSOC);

        return ($linha === false || !self::visivel($linha, $usuario)) ? null : $linha;
    }

    /** @return list<array{id:int,titulo:string,data_hora:string,status:string}> */
    public static function listar(array $usuario): array
    {
        $st = db()->query(
            'SELECT id, titulo, data_hora, status, bloco_id FROM reuniao ORDER BY data_hora DESC'
        );
        $lista = [];
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            if (!self::visivel($linha, $usuario)) {
                continue;
            }
            $lista[] = [
                'id' => (int) $linha['id'],
                'titulo' => (string) $linha['titulo'],
                'data_hora' => (string) $linha['data_hora'],
                'status' => (string) $linha['status'],
            ];
        }

        return $lista;
    }

    public static function encerrar(int $reuniaoId, array $usuario, string $ip): void
    {
        $reuniao = self::reuniaoPorId($reuniaoId);
        if ($reuniao === null || !self::visivel($reuniao, $usuario)) {
            throw new \RuntimeException('Reunião não encontrada.');
        }

        $st = db()->prepare(
            'SELECT demanda_id, descarte_motivo FROM ata_item WHERE reuniao_id = ?'
        );
        $st->execute([$reuniaoId]);
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $temDemanda = $linha['demanda_id'] !== null && $linha['demanda_id'] !== '';
            $motivoDescarte = trim((string) ($linha['descarte_motivo'] ?? ''));
            if (!$temDemanda && $motivoDescarte === '') {
                throw new \InvalidArgumentException(self::MSG_ENCERRAR);
            }
        }

        $stAntes = db()->prepare('SELECT status FROM reuniao WHERE id = ?');
        $stAntes->execute([$reuniaoId]);
        $statusAntes = (string) $stAntes->fetchColumn();

        db()->prepare('UPDATE reuniao SET status = ? WHERE id = ?')
            ->execute(['realizada', $reuniaoId]);

        Auditoria::registrar(
            'reuniao',
            $reuniaoId,
            'status',
            $statusAntes,
            'realizada',
            (int) $usuario['id'],
            $ip
        );
    }

    public static function sincronizarCalendario(int $id, AppsScript $cliente): void
    {
        $st = db()->prepare(
            'SELECT titulo, data_hora, calendario_destino FROM reuniao WHERE id = ?'
        );
        $st->execute([$id]);
        $reuniao = $st->fetch(\PDO::FETCH_ASSOC);
        if ($reuniao === false) {
            throw new \RuntimeException('Reunião não encontrada.');
        }

        $destino = (string) $reuniao['calendario_destino'];
        if ($destino === 'nenhum') {
            return;
        }

        $titulo = (string) $reuniao['titulo'];
        $dataHora = (string) $reuniao['data_hora'];

        try {
            if ($destino === 'compartilhado' || $destino === 'pessoal') {
                $eventoId = $cliente->criarEvento($titulo, $dataHora, $destino);
                db()->prepare('UPDATE reuniao SET evento_google_id = ? WHERE id = ?')
                    ->execute([$eventoId, $id]);

                return;
            }

            if ($destino === 'ambos') {
                $idCompartilhado = $cliente->criarEvento($titulo, $dataHora, 'compartilhado');
                $idPessoal = $cliente->criarEvento($titulo, $dataHora, 'pessoal');
                db()->prepare(
                    'UPDATE reuniao SET evento_google_id = ?, evento_google_id_2 = ? WHERE id = ?'
                )->execute([$idCompartilhado, $idPessoal, $id]);

                return;
            }
        } catch (\Throwable $e) {
            Auditoria::registrar('reuniao', $id, 'calendario_falha', null, $e->getMessage(), null, '');
            throw $e;
        }
    }

    public static function reprocessar(AppsScript $cliente): int
    {
        $st = db()->query(
            "SELECT id FROM reuniao WHERE calendario_destino <> 'nenhum' AND evento_google_id IS NULL ORDER BY id"
        );
        $ok = 0;
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $id = (int) $linha['id'];
            try {
                self::sincronizarCalendario($id, $cliente);
                $ok++;
            } catch (\Throwable) {
                continue;
            }
        }

        return $ok;
    }

    private static function dataIso(mixed $valor): bool
    {
        if ($valor === null || $valor === '') {
            return false;
        }
        $dt = \DateTime::createFromFormat('Y-m-d', (string) $valor);

        return $dt !== false && $dt->format('Y-m-d') === (string) $valor;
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
        $st = db()->prepare('SELECT id, bloco_id, status, data_hora FROM reuniao WHERE id = ?');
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