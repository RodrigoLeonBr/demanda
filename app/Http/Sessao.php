<?php
declare(strict_types=1);

namespace Http;

final class Sessao
{
    private array $dados;

    public function __construct(array &$dados, private $regenerar = null)
    {
        $this->dados = &$dados;
    }

    public static function doAmbiente(): self
    {
        return new self($_SESSION, static function (): void {
            session_regenerate_id(true);
        });
    }

    /** @return array{lifetime:int,path:string,secure:bool,httponly:bool,samesite:string} */
    public static function parametrosCookie(bool $https): array
    {
        return [
            'lifetime' => 0,
            'path' => '/',
            'secure' => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ];
    }

    public function get(string $chave, mixed $padrao = null): mixed
    {
        return $this->dados[$chave] ?? $padrao;
    }

    public function put(string $chave, mixed $valor): void
    {
        $this->dados[$chave] = $valor;
    }

    public function regenerar(): void
    {
        if ($this->regenerar !== null) {
            ($this->regenerar)();
        }
    }

    public function apagar(): void
    {
        $this->dados = [];
    }
}