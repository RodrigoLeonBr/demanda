<?php
declare(strict_types=1);

namespace Services;

final class Digest
{
    public static function disparar(string $hoje): int
    {
        $stUsu = db()->query(
            "SELECT id, email, papel FROM usuario WHERE ativo = 1 AND papel IN ('diretor', 'servidor') ORDER BY id"
        );
        $enviados = 0;
        $ref = \DateTimeImmutable::createFromFormat('Y-m-d', $hoje);
        $assunto = 'SCDA — digest ' . ($ref !== false ? $ref->format('d/m/Y') : $hoje);

        foreach ($stUsu->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $usuario = [
                'id' => (int) $row['id'],
                'papel' => (string) $row['papel'],
            ];
            $chave = 'usuario:' . $usuario['id'];

            $existe = db()->prepare(
                'SELECT 1 FROM alerta WHERE tipo = ? AND chave_dedup = ? AND data_ref = ? LIMIT 1'
            );
            $existe->execute(['digest', $chave, $hoje]);
            if ($existe->fetchColumn() !== false) {
                continue;
            }

            $linhas = self::montarLinhas($usuario, $hoje);
            $texto = $linhas === [] ? '' : implode("\n", $linhas);

            Email::enviar((string) $row['email'], $assunto, $texto);

            db()->prepare(
                'INSERT INTO alerta (tipo, demanda_id, delegacao_id, chave_dedup, data_ref, status_tratamento, canal)
                 VALUES (?, NULL, NULL, ?, ?, ?, ?)'
            )->execute(['digest', $chave, $hoje, 'enviado', 'email']);

            $enviados++;
        }

        return $enviados;
    }

    /** @return list<string> */
    private static function montarLinhas(array $usuario, string $hoje): array
    {
        $linhas = [];
        $filtro = Demandas::filtroVisivel($usuario);

        if ($filtro !== null) {
            $stDem = db()->prepare(
                'SELECT d.titulo FROM demanda d
                 WHERE d.status NOT IN (\'concluida\', \'arquivada\')
                   AND d.prazo_data IS NOT NULL
                   AND d.prazo_data <= ?
                   AND ' . $filtro['sql'] . '
                 ORDER BY d.prazo_data, d.id'
            );
            $stDem->execute(array_merge([$hoje], $filtro['params']));
            foreach ($stDem->fetchAll(\PDO::FETCH_COLUMN) as $titulo) {
                $linhas[] = (string) $titulo;
            }

            $stDel = db()->prepare(
                'SELECT d.titulo FROM delegacao del
                 INNER JOIN demanda d ON d.id = del.demanda_id
                 WHERE del.de_usuario_id = ?
                   AND del.status_cobranca IN (\'pendente\', \'cobrada\')
                   AND del.proxima_cobranca_em IS NOT NULL
                   AND del.proxima_cobranca_em <= ?
                   AND ' . $filtro['sql']
            );
            $stDel->execute(array_merge([(int) $usuario['id'], $hoje], $filtro['params']));
            foreach ($stDel->fetchAll(\PDO::FETCH_COLUMN) as $titulo) {
                $linhas[] = 'Delegação: ' . (string) $titulo;
            }
        }

        return $linhas;
    }
}