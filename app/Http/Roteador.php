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
        foreach ($this->rotas as $padrao => $destino) {
            [$classe, $acao] = $destino;
            [$metodo, $caminho] = explode(' ', $padrao, 2);
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?<$1>\d+)', $caminho) . '$#';
            if ($metodo === $req->metodo && preg_match($regex, $req->caminho, $m)) {
                $parametros = array_map('intval', array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY));
                if (isset($destino[2]) && is_array($destino[2])) {
                    $negado = Guarda::autorizar($req, $destino[2], $parametros);
                    if ($negado !== null) {
                        return $negado;
                    }
                }
                return (new $classe())->$acao($req, ...$parametros);
            }
        }
        return Resposta::html(View::pagina('erros/404', 'Página não encontrada'), 404);
    }
}