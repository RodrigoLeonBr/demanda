<?php
declare(strict_types=1);

namespace Services;

final class Delegacoes
{
    public const MSG_PRAZO = 'Informe o prazo de retorno.';
    public const MSG_RESPONSAVEL = 'Escolha quem recebe a delegação.';
    public const MSG_RESPOSTA = 'Escreva a resposta.';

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

        $stDemanda = db()->prepare('SELECT 1 FROM demanda WHERE id = ?');
        $stDemanda->execute([$demandaId]);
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

        $stBloco = db()->prepare('SELECT bloco_id FROM demanda WHERE id = ?');
        $stBloco->execute([$demandaId]);
        $blocoId = (int) $stBloco->fetchColumn();
        if ($blocoId > 0) {
            $stVinculo = db()->prepare('SELECT 1 FROM usuario_bloco WHERE usuario_id = ? AND bloco_id = ?');
            $stVinculo->execute([$paraId, $blocoId]);
            if ($stVinculo->fetchColumn() === false) {
                db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')
                    ->execute([$paraId, $blocoId, 'leitura']);
            }
        }

        return $id;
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
        $filtro = Demandas::filtroVisivel($usuario);
        if ($filtro === null) {
            return [];
        }

        $paraId = (int) $usuario['id'];
        $st = db()->prepare(
            'SELECT del.id, del.demanda_id, d.titulo, u.nome AS de_usuario_nome,
                    del.prazo_retorno, del.status_cobranca
             FROM delegacao del
             INNER JOIN demanda d ON d.id = del.demanda_id
             INNER JOIN usuario u ON u.id = del.de_usuario_id
             WHERE del.para_usuario_id = ?
               AND del.status_cobranca IN (\'pendente\', \'cobrada\')
               AND ' . $filtro['sql']
        );
        $st->execute(array_merge([$paraId], $filtro['params']));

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

    public static function responder(int $id, string $texto, array $usuario, string $ip): void
    {
        $resposta = trim($texto);
        if ($resposta === '') {
            throw new \InvalidArgumentException(self::MSG_RESPOSTA);
        }

        $filtro = Demandas::filtroVisivel($usuario);
        if ($filtro === null) {
            throw new \RuntimeException('Delegação não encontrada.');
        }

        $paraId = (int) $usuario['id'];
        $st = db()->prepare(
            'SELECT del.status_cobranca
             FROM delegacao del
             INNER JOIN demanda d ON d.id = del.demanda_id
             WHERE del.id = ?
               AND del.para_usuario_id = ?
               AND ' . $filtro['sql']
        );
        $st->execute(array_merge([$id, $paraId], $filtro['params']));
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

    private static function dataIso(mixed $valor): bool
    {
        if ($valor === null || $valor === '') {
            return false;
        }
        $dt = \DateTime::createFromFormat('Y-m-d', (string) $valor);

        return $dt !== false && $dt->format('Y-m-d') === (string) $valor;
    }
}