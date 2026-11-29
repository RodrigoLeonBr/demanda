<?php
declare(strict_types=1);

namespace Services;

final class Importacao
{
    private const ENDPOINT = '/api/v1/documentos/importar';

    /** @return array{status: int, corpo: array<string, string>} */
    public static function receber(string $bruto, array $servidor): array
    {
        $ip = (string) ($servidor['REMOTE_ADDR'] ?? '');
        $chave = env('API_CHAVE');
        $segredo = env('API_SEGREDO');
        $naoAutorizado = ['status' => 401, 'corpo' => ['erro' => 'Não autorizado.']];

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

        self::registrarLog($ip, 501, 'incompleta');

        return ['status' => 501, 'corpo' => ['erro' => 'Importação incompleta.']];
    }

    private static function registrarLog(string $ip, int $status, string $mensagem): void
    {
        db()->prepare(
            'INSERT INTO importacao_log (endpoint, ip, status_http, hash_payload, documento_id, mensagem)
             VALUES (?, ?, ?, NULL, NULL, ?)',
        )->execute([self::ENDPOINT, $ip !== '' ? $ip : null, $status, $mensagem]);
    }
}