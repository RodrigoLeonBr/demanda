<?php
declare(strict_types=1);

namespace Services;

final class Armazenamento
{
    public const LIMITE = 10485760;
    public const MSG_TIPO = 'Esse tipo de arquivo não é aceito.';
    public const MSG_TAMANHO = 'O arquivo passa de 10 MB.';

    private const MIMES_ACEITOS = [
        'application/pdf',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.oasis.opendocument.text',
        'image/jpeg',
        'image/png',
    ];

    public static function aceitar(string $caminhoTemporario, string $nomeOriginal): string
    {
        if (!is_file($caminhoTemporario)) {
            throw new \InvalidArgumentException(self::MSG_TIPO);
        }

        $tamanho = filesize($caminhoTemporario);
        if ($tamanho === false) {
            throw new \InvalidArgumentException(self::MSG_TIPO);
        }
        if ($tamanho > self::LIMITE) {
            throw new \InvalidArgumentException(self::MSG_TAMANHO);
        }
        if ($tamanho === 0) {
            throw new \InvalidArgumentException(self::MSG_TIPO);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($caminhoTemporario);
        if ($mime === false || !in_array($mime, self::MIMES_ACEITOS, true)) {
            throw new \InvalidArgumentException(self::MSG_TIPO);
        }

        return $mime;
    }

    /** @return list<array{id:int,nome_arquivo:string,tamanho_bytes:int}> */
    public static function listar(int $demandaId, array $usuario): array
    {
        $filtro = Demandas::filtroVisivel($usuario);
        if ($filtro === null) {
            return [];
        }
        $st = db()->prepare(
            'SELECT 1 FROM demanda d WHERE d.id = ? AND ' . $filtro['sql']
        );
        $st->execute(array_merge([$demandaId], $filtro['params']));
        if ($st->fetchColumn() === false) {
            return [];
        }

        $st = db()->prepare(
            'SELECT id, nome_arquivo, tamanho_bytes FROM documento WHERE demanda_id = ? ORDER BY id'
        );
        $st->execute([$demandaId]);
        $lista = [];
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $lista[] = [
                'id' => (int) $row['id'],
                'nome_arquivo' => (string) $row['nome_arquivo'],
                'tamanho_bytes' => (int) $row['tamanho_bytes'],
            ];
        }

        return $lista;
    }

    public static function gravar(int $demandaId, array $arquivo, array $usuario, ?int $delegacaoId = null): int
    {
        $erroUpload = (int) ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($erroUpload !== UPLOAD_ERR_OK) {
            throw new \InvalidArgumentException(self::MSG_TIPO);
        }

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

        if ($delegacaoId !== null) {
            $stDel = db()->prepare('SELECT demanda_id, para_usuario_id FROM delegacao WHERE id = ?');
            $stDel->execute([$delegacaoId]);
            $del = $stDel->fetch(\PDO::FETCH_ASSOC);
            if (
                $del === false
                || (int) $del['demanda_id'] !== $demandaId
                || (int) $del['para_usuario_id'] !== (int) $usuario['id']
            ) {
                throw new \RuntimeException('Delegação não encontrada.');
            }
        }

        $tmpName = (string) ($arquivo['tmp_name'] ?? '');
        $nomeOriginal = (string) ($arquivo['name'] ?? '');
        $mime = self::aceitar($tmpName, $nomeOriginal);

        $nomeArquivo = basename($nomeOriginal);
        if (strlen($nomeArquivo) > 255) {
            $nomeArquivo = substr($nomeArquivo, 0, 255);
        }

        $tamanho = filesize($tmpName);
        if ($tamanho === false) {
            throw new \InvalidArgumentException(self::MSG_TIPO);
        }

        $hash = hash_file('sha256', $tmpName);
        if ($hash === false) {
            throw new \InvalidArgumentException(self::MSG_TIPO);
        }

        $criadoPor = (int) $usuario['id'];

        db()->prepare(
            'INSERT INTO documento (
                demanda_id, delegacao_id, origem_armazenamento, nome_arquivo, mime, tamanho_bytes, hash_sha256, criado_por, caminho_ou_file_id
            ) VALUES (?,?,?,?,?,?,?,?,?)'
        )->execute([
            $demandaId,
            $delegacaoId,
            'disco',
            $nomeArquivo,
            $mime,
            $tamanho,
            $hash,
            $criadoPor,
            null,
        ]);

        $id = (int) db()->lastInsertId();

        $pasta = RAIZ . '/storage/anexos';
        if (!is_dir($pasta)) {
            mkdir($pasta, 0775, true);
        }

        $destinoAbs = $pasta . '/' . $id;
        $caminhoRelativo = 'storage/anexos/' . $id;

        if (!copy($tmpName, $destinoAbs)) {
            db()->prepare('DELETE FROM documento WHERE id = ?')->execute([$id]);
            throw new \RuntimeException('Não foi possível gravar o anexo.');
        }

        db()->prepare('UPDATE documento SET caminho_ou_file_id = ? WHERE id = ?')
            ->execute([$caminhoRelativo, $id]);

        return $id;
    }

    /** @return array{caminho:string,nome:string,mime:string} */
    public static function abrir(int $documentoId, array $usuario): array
    {
        $filtro = Demandas::filtroVisivel($usuario);
        if ($filtro === null) {
            self::negarDownload($documentoId, $usuario);
        }

        $st = db()->prepare(
            'SELECT doc.caminho_ou_file_id, doc.nome_arquivo, doc.mime
             FROM documento doc
             INNER JOIN demanda d ON d.id = doc.demanda_id
             WHERE doc.id = ? AND ' . $filtro['sql']
        );
        $st->execute(array_merge([$documentoId], $filtro['params']));
        $row = $st->fetch(\PDO::FETCH_ASSOC);
        if ($row === false) {
            self::negarDownload($documentoId, $usuario);
        }

        $caminhoRelativo = (string) ($row['caminho_ou_file_id'] ?? '');
        if (
            !str_starts_with($caminhoRelativo, 'storage/anexos/')
            || str_contains($caminhoRelativo, '..')
        ) {
            self::negarDownload($documentoId, $usuario);
        }

        $caminhoAbs = RAIZ . '/' . $caminhoRelativo;
        if (!is_file($caminhoAbs)) {
            self::negarDownload($documentoId, $usuario);
        }

        return [
            'caminho' => $caminhoAbs,
            'nome' => (string) ($row['nome_arquivo'] ?? 'anexo'),
            'mime' => (string) ($row['mime'] ?? 'application/octet-stream'),
        ];
    }

    /** @param array<string, mixed> $usuario */
    private static function negarDownload(int $documentoId, array $usuario): never
    {
        Auditoria::registrar(
            'documento',
            $documentoId,
            'download_negado',
            null,
            'negado',
            (int) ($usuario['id'] ?? 0),
            null,
        );
        throw new \RuntimeException('Documento não encontrado.');
    }
}