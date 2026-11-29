<?php
declare(strict_types=1);

namespace Http;

final class Requisicao
{
    public function __construct(
        public readonly string $metodo,
        public readonly string $caminho,
        public readonly array $query = [],
        public readonly array $corpo = [],
        public readonly array $servidor = [],
        public readonly ?Sessao $sessao = null,
        public readonly array $arquivos = [],
        public readonly string $bruto = '',
    ) {
    }

    public static function doAmbiente(): self
    {
        $caminho = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $base = defined('BASE') ? BASE : '';
        if ($base !== '' && str_starts_with($caminho, $base)) {
            $caminho = substr($caminho, strlen($base));
        }
        $tipo = (string) ($_SERVER['CONTENT_TYPE'] ?? '');
        $bruto = str_contains($tipo, 'application/json') ? (string) file_get_contents('php://input') : '';
        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            rtrim($caminho, '/') ?: '/',
            $_GET,
            $_POST,
            $_SERVER,
            session_status() === PHP_SESSION_ACTIVE ? Sessao::doAmbiente() : null,
            $_FILES,
            $bruto,
        );
    }
}