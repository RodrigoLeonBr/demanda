<?php
declare(strict_types=1);

namespace Services;

final class AppsScriptHttp implements AppsScript
{
    private const MSG_FALHA = 'Falha ao gravar o evento no calendário.';

    public function __construct(
        private string $url,
        private string $token,
    ) {
    }

    public static function doAmbiente(): self
    {
        $url = trim((string) env('APPS_SCRIPT_URL', ''));
        $token = trim((string) env('APPS_SCRIPT_TOKEN', ''));
        if ($url === '' || $token === '') {
            throw new \RuntimeException('Apps Script não configurado.');
        }

        return new self($url, $token);
    }

    public function criarEvento(string $titulo, string $inicioIso, string $calendario): string
    {
        $payload = json_encode([
            'token' => $this->token,
            'titulo' => $titulo,
            'inicio' => $inicioIso,
            'calendario' => $calendario,
        ], JSON_THROW_ON_ERROR);

        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => $payload,
                'ignore_errors' => true,
                'timeout' => 30,
            ],
        ]);

        $corpo = @file_get_contents($this->url, false, $ctx);
        if ($corpo === false || $corpo === '') {
            throw new \RuntimeException(self::MSG_FALHA);
        }

        $status = 0;
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $status = (int) $m[1];
        }
        if ($status >= 400) {
            throw new \RuntimeException(self::MSG_FALHA);
        }

        try {
            $json = json_decode($corpo, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new \RuntimeException(self::MSG_FALHA);
        }

        if (!is_array($json) || !isset($json['id']) || $json['id'] === '' || $json['id'] === null) {
            throw new \RuntimeException(self::MSG_FALHA);
        }

        return (string) $json['id'];
    }
}