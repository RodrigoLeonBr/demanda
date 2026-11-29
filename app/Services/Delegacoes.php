<?php
declare(strict_types=1);

namespace Services;

final class Delegacoes
{
    public const MSG_PRAZO = 'Informe o prazo de retorno.';
    public const MSG_RESPONSAVEL = 'Escolha quem recebe a delegação.';
    public const MSG_RESPOSTA = 'Escreva a resposta.';
    public const MSG_DATA = 'Informe a data da próxima cobrança.';
    public const MSG_CANAL = 'Canal inválido.';

    private const CANAIS_VALIDOS = ['whatsapp', 'email', 'presencial', '1doc', 'sistema'];

    public static function criar(int $demandaId, array $entrada, array $usuario, string $ip): int
    {
        $paraBruto = $entrada['para_usuario_id'] ?? null;
        if ($paraBruto === null || $paraBruto === '') {
            throw new \InvalidArgumentException(self::MSG_RESPONSAVEL);
        }
        $paraId = (int) $paraBruto;
        $stPara = db()->prepare('SELECT 1 FROM usuario WHERE id = ? AND ativo = 1');
        $stPara->execute([$paraId]);
        if ($stPara->fetchColumn() === false) {
            throw new \InvalidArgumentException(self::MSG_RESPONSAVEL);
        }

        $prazo = $entrada['prazo_retorno'] ?? null;
        if ($prazo === null || $prazo === '' || !self::dataIso($prazo)) {
            throw new \InvalidArgumentException(self::MSG_PRAZO);
        }
        $prazoRetorno = (string) $prazo;

        $filtro = Demandas::filtroVisivel($usuario);
        if ($filtro === null) {
            throw new \RuntimeException('Demanda não encontrada.');
        }
        $stDemanda = db()->prepare(
            'SELECT 1 FROM demanda d WHERE d.id = ? AND ' . $filtro['sql']
        );
        $stDemanda->execute(array_merge([$demandaId], $filtro['params']));
        if ($stDemanda->fetchColumn() === false) {
            throw new \RuntimeException('Demanda não encontrada.');
        }

        $deId = (int) $usuario['id'];

        db()->prepare(
            'INSERT INTO delegacao (
                demanda_id, de_usuario_id, para_usuario_id, prazo_retorno, status_cobranca, proxima_cobranca_em
            ) VALUES (?,?,?,?,?,?)'
        )->execute([
            $demandaId,
            $deId,
            $paraId,
            $prazoRetorno,
            'pendente',
            $prazoRetorno,
        ]);

        $id = (int) db()->lastInsertId();
        Auditoria::registrar('delegacao', $id, 'criada', null, (string) $id, $deId, $ip);

        return $id;
    }

    /** @return list<array<string, mixed>> */
    public static function listarDaDemanda(int $demandaId, array $usuario): array
    {
        $filtro = Demandas::filtroVisivel($usuario);
        if ($filtro === null) {
            return [];
        }

        $st = db()->prepare(
            'SELECT del.id, u.nome AS para_usuario_nome, del.prazo_retorno, del.status_cobranca, del.resposta
             FROM delegacao del
             INNER JOIN demanda d ON d.id = del.demanda_id
             INNER JOIN usuario u ON u.id = del.para_usuario_id
             WHERE del.demanda_id = ?
               AND ' . $filtro['sql']
        );
        $st->execute(array_merge([$demandaId], $filtro['params']));

        $lista = [];
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $lista[] = [
                'id' => (int) $row['id'],
                'para_usuario_nome' => (string) $row['para_usuario_nome'],
                'prazo_retorno' => (string) $row['prazo_retorno'],
                'status_cobranca' => (string) $row['status_cobranca'],
                'resposta' => $row['resposta'] !== null ? (string) $row['resposta'] : null,
            ];
        }

        usort($lista, static function (array $a, array $b): int {
            $aberta = static fn (string $s): bool => in_array($s, ['pendente', 'cobrada'], true);
            $aAberta = $aberta($a['status_cobranca']) ? 0 : 1;
            $bAberta = $aberta($b['status_cobranca']) ? 0 : 1;
            if ($aAberta !== $bAberta) {
                return $aAberta <=> $bAberta;
            }

            return strcmp($a['prazo_retorno'], $b['prazo_retorno']);
        });

        return $lista;
    }

    /** @return array{cobrar_hoje: list<array<string, mixed>>, em_dia: list<array<string, mixed>>, devolvidas: list<array<string, mixed>>} */
    public static function listarDeleguei(array $usuario, string $hoje): array
    {
        $vazio = ['cobrar_hoje' => [], 'em_dia' => [], 'devolvidas' => []];
        $filtro = Demandas::filtroVisivel($usuario);
        if ($filtro === null) {
            return $vazio;
        }

        $deId = (int) $usuario['id'];
        $limiteDev = (new \DateTimeImmutable($hoje, new \DateTimeZone('America/Sao_Paulo')))
            ->modify('-7 days')
            ->format('Y-m-d');

        $st = db()->prepare(
            'SELECT del.id, del.demanda_id, d.titulo, u.nome AS para_usuario_nome,
                    del.prazo_retorno, del.proxima_cobranca_em, del.status_cobranca
             FROM delegacao del
             INNER JOIN demanda d ON d.id = del.demanda_id
             INNER JOIN usuario u ON u.id = del.para_usuario_id
             WHERE del.de_usuario_id = ?
               AND ' . $filtro['sql'] . '
               AND (
                    del.status_cobranca IN (\'pendente\', \'cobrada\')
                    OR (del.status_cobranca = \'devolvida\' AND DATE(del.devolvida_em) >= ?)
               )'
        );
        $st->execute(array_merge([$deId], $filtro['params'], [$limiteDev]));

        $cobrarHoje = [];
        $emDia = [];
        $devolvidas = [];

        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $item = [
                'id' => (int) $row['id'],
                'demanda_id' => (int) $row['demanda_id'],
                'titulo' => (string) $row['titulo'],
                'para_usuario_nome' => (string) $row['para_usuario_nome'],
                'prazo_retorno' => (string) $row['prazo_retorno'],
                'proxima_cobranca_em' => $row['proxima_cobranca_em'] !== null
                    ? (string) $row['proxima_cobranca_em']
                    : null,
                'status_cobranca' => (string) $row['status_cobranca'],
            ];

            if ($item['status_cobranca'] === 'devolvida') {
                $devolvidas[] = $item;
                continue;
            }

            $prox = $item['proxima_cobranca_em'];
            if ($prox === null || $prox <= $hoje) {
                $cobrarHoje[] = $item;
            } else {
                $emDia[] = $item;
            }
        }

        usort(
            $cobrarHoje,
            static fn (array $a, array $b): int => strcmp(
                $a['proxima_cobranca_em'] ?? '',
                $b['proxima_cobranca_em'] ?? ''
            )
        );

        return [
            'cobrar_hoje' => $cobrarHoje,
            'em_dia' => $emDia,
            'devolvidas' => $devolvidas,
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function listarRecebi(array $usuario): array
    {
        $paraId = (int) $usuario['id'];
        $restrita = self::clausulaRestrita($usuario);
        $st = db()->prepare(
            'SELECT del.id, del.demanda_id, d.titulo, u.nome AS de_usuario_nome,
                    del.prazo_retorno, del.status_cobranca
             FROM delegacao del
             INNER JOIN demanda d ON d.id = del.demanda_id
             INNER JOIN usuario u ON u.id = del.de_usuario_id
             WHERE del.para_usuario_id = ?
               AND del.status_cobranca IN (\'pendente\', \'cobrada\')
               AND ' . $restrita['sql']
        );
        $st->execute(array_merge([$paraId], $restrita['params']));

        $lista = [];
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $lista[] = [
                'id' => (int) $row['id'],
                'demanda_id' => (int) $row['demanda_id'],
                'titulo' => (string) $row['titulo'],
                'de_usuario_nome' => (string) $row['de_usuario_nome'],
                'prazo_retorno' => (string) $row['prazo_retorno'],
                'status_cobranca' => (string) $row['status_cobranca'],
            ];
        }

        return $lista;
    }

    public static function cobrar(
        int $id,
        string $novaData,
        string $canal,
        ?string $observacao,
        array $usuario,
        string $ip
    ): void {
        if (!self::dataIso($novaData)) {
            throw new \InvalidArgumentException(self::MSG_DATA);
        }
        if (!in_array($canal, self::CANAIS_VALIDOS, true)) {
            throw new \InvalidArgumentException(self::MSG_CANAL);
        }

        $obsGravar = null;
        if ($observacao !== null) {
            $obsGravar = trim($observacao);
            if ($obsGravar === '') {
                $obsGravar = null;
            } elseif (strlen($obsGravar) > 500) {
                throw new \InvalidArgumentException('A observação cabe em 500 caracteres.');
            }
        }

        $filtro = Demandas::filtroVisivel($usuario);
        if ($filtro === null) {
            throw new \RuntimeException('Delegação não encontrada.');
        }

        $autorId = (int) $usuario['id'];
        $ehDiretor = ($usuario['papel'] ?? '') === 'diretor';
        $deCond = $ehDiretor ? '1 = 1' : 'del.de_usuario_id = ?';
        $deParams = $ehDiretor ? [] : [$autorId];

        $st = db()->prepare(
            'SELECT del.status_cobranca
             FROM delegacao del
             INNER JOIN demanda d ON d.id = del.demanda_id
             WHERE del.id = ?
               AND ' . $filtro['sql'] . '
               AND ' . $deCond
        );
        $st->execute(array_merge([$id], $filtro['params'], $deParams));
        $row = $st->fetch(\PDO::FETCH_ASSOC);
        if ($row === false) {
            throw new \RuntimeException('Delegação não encontrada.');
        }

        $statusAntes = (string) $row['status_cobranca'];
        if (!in_array($statusAntes, ['pendente', 'cobrada'], true)) {
            throw new \RuntimeException('Delegação não está aberta.');
        }

        $agora = (new \DateTimeImmutable('now', new \DateTimeZone('America/Sao_Paulo')))->format('Y-m-d H:i:s');

        $pdo = db();
        $transacaoPropria = !$pdo->inTransaction();
        if ($transacaoPropria) {
            $pdo->beginTransaction();
        }
        try {
            $pdo->prepare(
                'INSERT INTO cobranca (delegacao_id, data, autor_id, canal, observacao) VALUES (?,?,?,?,?)'
            )->execute([$id, $agora, $autorId, $canal, $obsGravar]);

            $pdo->prepare(
                'UPDATE delegacao SET status_cobranca = ?, ultima_cobranca_em = ?, proxima_cobranca_em = ? WHERE id = ?'
            )->execute(['cobrada', $agora, $novaData, $id]);

            Auditoria::registrar('delegacao', $id, 'cobrada', $statusAntes, $novaData, $autorId, $ip);

            if ($transacaoPropria) {
                $pdo->commit();
            }
        } catch (\Throwable $e) {
            if ($transacaoPropria && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function responder(int $id, string $texto, array $usuario, string $ip): void
    {
        $resposta = trim($texto);
        if ($resposta === '') {
            throw new \InvalidArgumentException(self::MSG_RESPOSTA);
        }

        $paraId = (int) $usuario['id'];
        $restrita = self::clausulaRestrita($usuario);
        $st = db()->prepare(
            'SELECT del.status_cobranca
             FROM delegacao del
             INNER JOIN demanda d ON d.id = del.demanda_id
             WHERE del.id = ?
               AND del.para_usuario_id = ?
               AND ' . $restrita['sql']
        );
        $st->execute(array_merge([$id, $paraId], $restrita['params']));
        $row = $st->fetch(\PDO::FETCH_ASSOC);
        if ($row === false) {
            throw new \RuntimeException('Delegação não encontrada.');
        }

        $statusAntes = (string) $row['status_cobranca'];
        $agora = (new \DateTimeImmutable('now', new \DateTimeZone('America/Sao_Paulo')))->format('Y-m-d H:i:s');

        db()->prepare(
            'UPDATE delegacao SET resposta = ?, status_cobranca = ?, devolvida_em = ? WHERE id = ?'
        )->execute([$resposta, 'devolvida', $agora, $id]);

        Auditoria::registrar(
            'delegacao',
            $id,
            'status_cobranca',
            $statusAntes,
            'devolvida',
            $paraId,
            $ip
        );
    }

    /** Destinatário vê a própria delegação sem ganhar o bloco. Demanda restrita continua só do Diretor. */
    private static function clausulaRestrita(array $usuario): array
    {
        if (($usuario['papel'] ?? '') === 'diretor') {
            return ['sql' => '1 = 1', 'params' => []];
        }

        return ['sql' => 'd.restrita_diretor = 0', 'params' => []];
    }

    private static function dataIso(mixed $valor): bool
    {
        if ($valor === null || $valor === '') {
            return false;
        }
        $dt = \DateTime::createFromFormat('Y-m-d', (string) $valor);

        return $dt !== false && $dt->format('Y-m-d') === (string) $valor;
    }
}