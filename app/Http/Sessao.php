<?php
declare(strict_types=1);

namespace Http;

final class Sessao
{
    /** "Manter conectado": validade do cookie e da sessão no servidor. */
    public const LEMBRAR_SEG = 30 * 86400;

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
    public static function parametrosCookie(bool $https, bool $lembrar = false): array
    {
        return [
            'lifetime' => $lembrar ? self::LEMBRAR_SEG : 0,
            'path' => '/',
            'secure' => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ];
    }

    /** Reemite o cookie da sessão ativa com validade de 30 dias (o padrão some ao fechar o navegador). */
    public static function manterConectado(bool $https): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE || headers_sent()) {
            return;
        }
        $p = self::parametrosCookie($https, true);
        setcookie(session_name(), (string) session_id(), [
            'expires' => time() + $p['lifetime'],
            'path' => $p['path'],
            'secure' => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'],
        ]);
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