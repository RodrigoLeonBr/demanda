<?php
declare(strict_types=1);

use Http\Requisicao;
use Http\Roteador;

function test_us073_manifest_aponta_o_painel(): void
{
    $id = criarUsuario('pwa@saudeamericana.com.br', 'diretor');
    $html = (new Roteador(require RAIZ . '/app/rotas.php'))->despachar(
        new Requisicao('GET', '/', [], [], [], sessaoDe($id))
    )->corpo;
    contem('rel="manifest"', $html);
    $manifest = (string) file_get_contents(RAIZ . '/public/manifest.webmanifest');
    contem('"start_url": "/"', $manifest);
    foreach (['icone-192.png', 'icone-512.png'] as $icone) {
        $path = RAIZ . '/public/assets/' . $icone;
        confere(is_file($path), "falta public/assets/{$icone}");
        confere(str_starts_with((string) file_get_contents($path), "\x89PNG"), "{$icone} não é PNG");
    }
}

function test_us074_sw_so_cacheia_o_painel(): void
{
    $sw = (string) file_get_contents(RAIZ . '/public/sw.js');
    contem('scda-painel-v2', $sw);
    contem('.catch(() => caches.match(event.request, { ignoreSearch: true }))', $sw); // rede primeiro: deploy novo não fica preso no cache
    contem('/assets/css/app.css', $sw);
    confere(!str_contains($sw, 'demandas'), 'SW não deve citar demandas');
}