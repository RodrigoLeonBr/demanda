<?php
declare(strict_types=1);

use Http\Requisicao;
use Http\Resposta;
use Http\Roteador;

final class ControllerFalso
{
    public function lista(Requisicao $req): Resposta
    {
        return new Resposta(200, 'lista q=' . ($req->query['q'] ?? ''));
    }

    public function ver(Requisicao $req, int $id): Resposta
    {
        return new Resposta(200, "id={$id}");
    }
}

function roteadorFalso(): Roteador
{
    return new Roteador([
        'GET /coisas' => [ControllerFalso::class, 'lista'],
        'GET /coisas/{id}' => [ControllerFalso::class, 'ver'],
    ]);
}

function test_http_rota_simples_com_query(): void
{
    $r = roteadorFalso()->despachar(new Requisicao('GET', '/coisas', ['q' => 'abc']));
    igual(200, $r->status);
    igual('lista q=abc', $r->corpo);
}

function test_http_parametro_numerico_vira_int(): void
{
    igual('id=42', roteadorFalso()->despachar(new Requisicao('GET', '/coisas/42'))->corpo);
}

function test_http_parametro_nao_numerico_e_404(): void
{
    igual(404, roteadorFalso()->despachar(new Requisicao('GET', '/coisas/abc'))->status);
}

function test_http_metodo_errado_e_404(): void
{
    igual(404, roteadorFalso()->despachar(new Requisicao('POST', '/coisas'))->status);
}

function test_http_404_usa_layout_em_portugues(): void
{
    $r = roteadorFalso()->despachar(new Requisicao('GET', '/nao-existe'));
    igual(404, $r->status);
    contem('Página não encontrada', $r->corpo);
    contem('lang="pt-BR"', $r->corpo);
}

function test_http_json_e_redirecionar(): void
{
    $j = Resposta::json(['ok' => true, 'acentuação' => 'sim']);
    igual('{"ok":true,"acentuação":"sim"}', $j->corpo);
    igual('application/json; charset=utf-8', $j->cabecalhos['Content-Type']);
    $r = Resposta::redirecionar('/');
    igual([302, '/'], [$r->status, $r->cabecalhos['Location']]);
}

function roteadorReal(): Roteador
{
    return new Roteador(require RAIZ . '/app/rotas.php');
}

function test_us001_raiz_responde_pelo_front_controller(): void
{
    $id = criarUsuario('raiz@saudeamericana.com.br', 'diretor');
    $r = roteadorReal()->despachar(new Requisicao('GET', '/', [], [], [], sessaoDe($id)));
    igual(200, $r->status);
    contem('Hoje', $r->corpo);
    $sem = roteadorReal()->despachar(new Requisicao('GET', '/'));
    igual([302, '/login'], [$sem->status, $sem->cabecalhos['Location']]);
}

function test_saude_confere_banco(): void
{
    $r = roteadorReal()->despachar(new Requisicao('GET', '/saude'));
    igual(200, $r->status);
    igual(['ok' => true], json_decode($r->corpo, true));
}

function test_us075_shell_tem_cinco_destinos_e_captura(): void
{
    $id = criarUsuario('shell@saudeamericana.com.br', 'diretor');
    $html = roteadorReal()->despachar(new Requisicao('GET', '/', [], [], [], sessaoDe($id)))->corpo;
    foreach (['Hoje', 'Demandas', 'Deleguei', 'Recebi', 'Blocos', 'Capturar'] as $rotulo) {
        contem(">{$rotulo}", $html);
    }
    contem('aria-current="page"', $html);
    contem('/assets/css/tokens.css', $html);
    contem('name="viewport"', $html);
    confere(!str_contains($html, 'style="'), 'CSP proíbe style inline');
}

function test_tokens_e_fontes_existem(): void
{
    foreach (['css/tokens.css', 'css/app.css', 'fonts/inter-latin.woff2', 'fonts/space-grotesk-latin.woff2'] as $arquivo) {
        confere(is_file(RAIZ . "/public/assets/{$arquivo}"), "falta public/assets/{$arquivo}");
    }
    igual('wOF2', substr((string) file_get_contents(RAIZ . '/public/assets/fonts/inter-latin.woff2'), 0, 4));
}