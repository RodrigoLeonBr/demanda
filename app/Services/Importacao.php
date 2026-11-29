<?php
declare(strict_types=1);

namespace Services;

final class Importacao
{
    private const ENDPOINT = '/api/v1/documentos/importar';
    private const MSG_INVALIDO = 'Documento inválido.';
    private const MSG_CAMPO = 'Campo obrigatório ausente.';
    private const MSG_DUPLICADO = 'Documento já importado.';
    private const MSG_SEM_DIRETOR = 'Não há diretor para receber a importação.';

    /** @return array{status: int, corpo: array<string, int|string>} */
    public static function receber(string $bruto, array $servidor): array
    {
        $ip = (string) ($servidor['REMOTE_ADDR'] ?? '');
        $ipLog = $ip !== '' ? $ip : null;
        $naoAutorizado = ['status' => 401, 'corpo' => ['erro' => 'Não autorizado.']];
        $invalido = ['status' => 422, 'corpo' => ['erro' => self::MSG_INVALIDO]];

        if (strlen($bruto) > 1048576) {
            self::registrarLog($ip, 413, 'corpo');

            return ['status' => 413, 'corpo' => ['erro' => 'Corpo grande demais.']];
        }

        $stAllow = db()->prepare("SELECT valor FROM configuracao WHERE chave = 'api_ip_allowlist'");
        $stAllow->execute();
        $valorAllow = $stAllow->fetchColumn();
        if ($valorAllow !== false) {
            $lista = json_decode((string) $valorAllow, true);
            if (is_array($lista) && $lista !== [] && !in_array($ip, $lista, true)) {
                self::registrarLog($ip, 403, 'ip');

                return ['status' => 403, 'corpo' => ['erro' => 'IP não autorizado.']];
            }
        }

        $limite = 60;
        $stLim = db()->prepare("SELECT valor FROM configuracao WHERE chave = 'api_limite_req_min'");
        $stLim->execute();
        $valorLim = $stLim->fetchColumn();
        if ($valorLim !== false) {
            $limite = (int) $valorLim;
        }

        $stTaxa = db()->prepare(
            'SELECT COUNT(*) FROM importacao_log WHERE ip = ? AND criado_em >= NOW() - INTERVAL 1 MINUTE',
        );
        $stTaxa->execute([$ipLog]);
        if ((int) $stTaxa->fetchColumn() >= $limite) {
            self::registrarLog($ip, 429, 'taxa');

            return ['status' => 429, 'corpo' => ['erro' => 'Muitas requisições.']];
        }

        $chave = env('API_CHAVE');
        $segredo = env('API_SEGREDO');

        if ($chave === null || $chave === '' || $segredo === null || $segredo === '') {
            self::registrarLog($ip, 401, 'chave');

            return $naoAutorizado;
        }

        $chaveRecebida = (string) ($servidor['HTTP_X_API_KEY'] ?? '');
        if (!hash_equals($chave, $chaveRecebida)) {
            self::registrarLog($ip, 401, 'chave');

            return $naoAutorizado;
        }

        $assinaturaRecebida = (string) ($servidor['HTTP_X_ASSINATURA'] ?? '');
        $assinaturaEsperada = hash_hmac('sha256', $bruto, $segredo);
        if (!hash_equals($assinaturaEsperada, $assinaturaRecebida)) {
            self::registrarLog($ip, 401, 'hmac');

            return $naoAutorizado;
        }

        $dados = json_decode($bruto, true);
        if (!is_array($dados)) {
            self::registrarLog($ip, 422, self::MSG_INVALIDO);

            return $invalido;
        }

        $titulo = trim((string) ($dados['titulo'] ?? ''));
        $nomeArquivo = trim((string) ($dados['nome_arquivo'] ?? ''));
        $conteudoB64 = trim((string) ($dados['conteudo_base64'] ?? ''));
        $texto = (string) ($dados['texto'] ?? '');
        $blocoBruto = $dados['bloco_id'] ?? null;

        if ($titulo === '' || $nomeArquivo === '' || $conteudoB64 === '') {
            self::registrarLog($ip, 422, 'campo');

            return ['status' => 422, 'corpo' => ['erro' => self::MSG_CAMPO]];
        }

        $bytes = base64_decode($conteudoB64, true);
        if ($bytes === false || $bytes === '') {
            self::registrarLog($ip, 422, self::MSG_INVALIDO);

            return $invalido;
        }

        $tmp = tempnam(sys_get_temp_dir(), 'scda-import');
        if ($tmp === false) {
            self::registrarLog($ip, 422, self::MSG_INVALIDO);

            return $invalido;
        }

        try {
            if (file_put_contents($tmp, $bytes) === false) {
                self::registrarLog($ip, 422, self::MSG_INVALIDO);

                return $invalido;
            }

            try {
                Armazenamento::aceitar($tmp, $nomeArquivo !== '' ? $nomeArquivo : 'arquivo.bin');
            } catch (\InvalidArgumentException) {
                self::registrarLog($ip, 422, self::MSG_INVALIDO);

                return $invalido;
            }

            $stDir = db()->prepare(
                "SELECT id, papel FROM usuario WHERE papel = 'diretor' AND ativo = 1 ORDER BY id ASC LIMIT 1"
            );
            $stDir->execute();
            $diretor = $stDir->fetch(\PDO::FETCH_ASSOC);
            if ($diretor === false) {
                self::registrarLog($ip, 422, self::MSG_SEM_DIRETOR);

                return ['status' => 422, 'corpo' => ['erro' => self::MSG_SEM_DIRETOR]];
            }

            $entradaDemanda = [
                'titulo' => $titulo,
                'canal_origem' => 'outro',
                'prazo_status' => 'a_definir',
            ];

            if ($blocoBruto !== null && $blocoBruto !== '') {
                $blocoId = (int) $blocoBruto;
                $stBloco = db()->prepare('SELECT 1 FROM bloco WHERE id = ? AND ativo = 1');
                $stBloco->execute([$blocoId]);
                if ($stBloco->fetchColumn() === false) {
                    self::registrarLog($ip, 422, self::MSG_INVALIDO);

                    return $invalido;
                }
                $entradaDemanda['bloco_id'] = $blocoId;
            }

            $hashSha256 = hash('sha256', $bytes);
            $stHash = db()->prepare('SELECT 1 FROM documento WHERE hash_sha256 = ? LIMIT 1');
            $stHash->execute([$hashSha256]);
            if ($stHash->fetchColumn() !== false) {
                self::registrarLog($ip, 409, 'duplicado');

                return ['status' => 409, 'corpo' => ['erro' => self::MSG_DUPLICADO]];
            }

            try {
                $criado = Demandas::criar($entradaDemanda, $diretor, $ip);
            } catch (\InvalidArgumentException) {
                self::registrarLog($ip, 422, self::MSG_INVALIDO);

                return $invalido;
            }

            $demandaId = $criado['id'] ?? null;
            if ($demandaId === null) {
                self::registrarLog($ip, 422, self::MSG_INVALIDO);

                return $invalido;
            }
            $demandaId = (int) $demandaId;

            try {
                $documentoId = Armazenamento::gravar($demandaId, [
                    'name' => $nomeArquivo !== '' ? $nomeArquivo : 'arquivo.bin',
                    'type' => '',
                    'tmp_name' => $tmp,
                    'error' => UPLOAD_ERR_OK,
                    'size' => strlen($bytes),
                ], $diretor);
            } catch (\Throwable) {
                self::registrarLog($ip, 422, self::MSG_INVALIDO);

                return $invalido;
            }

            db()->prepare('UPDATE documento SET hash_sha256 = ? WHERE id = ?')
                ->execute([$hashSha256, $documentoId]);

            db()->prepare(
                'INSERT INTO documento_indice (documento_id, texto_extraido, indexado_em) VALUES (?,?, NOW())'
            )->execute([$documentoId, $texto]);

            self::registrarLog($ip, 201, 'criado', $hashSha256, $documentoId);

            return [
                'status' => 201,
                'corpo' => [
                    'id' => $documentoId,
                    'demanda_id' => $demandaId,
                ],
            ];
        } finally {
            if (is_file($tmp)) {
                unlink($tmp);
            }
        }
    }

    private static function registrarLog(
        string $ip,
        int $status,
        string $mensagem,
        ?string $hashPayload = null,
        ?int $documentoId = null,
    ): void {
        db()->prepare(
            'INSERT INTO importacao_log (endpoint, ip, status_http, hash_payload, documento_id, mensagem)
             VALUES (?, ?, ?, ?, ?, ?)',
        )->execute([
            self::ENDPOINT,
            $ip !== '' ? $ip : null,
            $status,
            $hashPayload,
            $documentoId,
            $mensagem,
        ]);
    }
}