<?php
declare(strict_types=1);

namespace Http;

final class Resposta
{
    public function __construct(
        public int $status = 200,
        public string $corpo = '',
        public array $cabecalhos = [],
    ) {
    }

    public static function html(string $corpo, int $status = 200): self
    {
        return new self($status, $corpo, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public static function json(array $dados, int $status = 200): self
    {
        return new self(
            $status,
            json_encode($dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            ['Content-Type' => 'application/json; charset=utf-8'],
        );
    }

    public static function redirecionar(string $destino): self
    {
        $base = defined('BASE') ? BASE : '';
        return new self(302, '', ['Location' => $base . $destino]);
    }

    public function enviar(): void
    {
        foreach ($this->cabecalhos as $nome => $valor) {
            header("{$nome}: {$valor}");
        }
        // Depois dos cabeçalhos: header('WWW-Authenticate: …') força 401 no PHP, e o 403 de escopo insuficiente se perderia.
        http_response_code($this->status);
        echo $this->corpo;
    }
}