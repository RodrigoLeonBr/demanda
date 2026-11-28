<?php
declare(strict_types=1);

namespace Http;

final class View
{
    /** Renderiza app/views/{$modelo}.php com $dados como variáveis locais. */
    public static function render(string $modelo, array $dados = []): string
    {
        extract($dados, EXTR_SKIP);
        ob_start();
        require RAIZ . "/app/views/{$modelo}.php";
        return (string) ob_get_clean();
    }

    /** Página completa: o modelo dentro do layout. $ativo marca o destino da navegação. */
    public static function pagina(string $modelo, string $titulo, array $dados = [], string $ativo = ''): string
    {
        return self::render('layout', [
            'titulo' => $titulo,
            'ativo' => $ativo,
            'conteudo' => self::render($modelo, $dados),
            'usuario' => $dados['usuario_atual'] ?? $dados['usuario'] ?? null,
            'sessao' => $dados['sessao'] ?? null,
        ]);
    }

    public static function entrada(string $modelo, string $titulo, array $dados = []): string
    {
        return self::render('layout_entrada', [
            'titulo' => $titulo,
            'conteudo' => self::render($modelo, $dados),
        ]);
    }
}