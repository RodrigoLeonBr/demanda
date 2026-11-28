<?php
declare(strict_types=1);

namespace Http;

final class Roteador
{
    /** @param array<string, array{0: class-string, 1: string}> $rotas  'GET /demandas/{id}' => [Classe::class, 'acao'] */
    public function __construct(private array $rotas)
    {
    }

    public function despachar(Requisicao $req): Resposta
    {
        foreach ($this->rotas as $padrao => [$classe, $acao]) {
            [$metodo, $caminho] = explode(' ', $padrao, 2);
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?<$1>\d+)', $caminho) . '$#';
            if ($metodo === $req->metodo && preg_match($regex, $req->caminho, $m)) {
                $parametros = array_map('intval', array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY));
                return (new $classe())->$acao($req, ...$parametros);
            }
        }
        return Resposta::html(View::pagina('erros/404', 'Página não encontrada'), 404);
    }
}