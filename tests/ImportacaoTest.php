<?php
declare(strict_types=1);

use Http\Requisicao;
use Http\Roteador;

function importacaoRoteador(): Roteador
{
    return new Roteador(require RAIZ . '/app/rotas.php');
}

function restaurarEnv(string $chave, string|false $anterior): void
{
    if ($anterior === false) {
        putenv($chave);
    } else {
        putenv("{$chave}={$anterior}");
    }
}

function test_us069_401_chave(): void
{
    $json = '{"titulo":"Teste"}';
    $antChave = getenv('API_CHAVE');
    $antSegredo = getenv('API_SEGREDO');
    putenv('API_CHAVE=chave-teste');
    putenv('API_SEGREDO=segredo-teste');
    try {
        $servidor = ['REMOTE_ADDR' => '127.0.0.1'];
        $r = importacaoRoteador()->despachar(new Requisicao(
            'POST',
            '/api/v1/documentos/importar',
            [],
            [],
            $servidor,
            null,
            [],
            $json,
        ));
        igual(401, $r->status);
        contem('Não autorizado.', $r->corpo);

        $servidor['HTTP_X_API_KEY'] = 'chave-errada';
        $servidor['HTTP_X_ASSINATURA'] = hash_hmac('sha256', $json, 'segredo-teste');
        $r2 = importacaoRoteador()->despachar(new Requisicao(
            'POST',
            '/api/v1/documentos/importar',
            [],
            [],
            $servidor,
            null,
            [],
            $json,
        ));
        igual(401, $r2->status);
        contem('Não autorizado.', $r2->corpo);
    } finally {
        restaurarEnv('API_CHAVE', $antChave);
        restaurarEnv('API_SEGREDO', $antSegredo);
    }
}

function test_us069_401_hmac(): void
{
    $json = '{"titulo":"Teste"}';
    $antChave = getenv('API_CHAVE');
    $antSegredo = getenv('API_SEGREDO');
    putenv('API_CHAVE=chave-teste');
    putenv('API_SEGREDO=segredo-teste');
    try {
        $servidor = [
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_API_KEY' => 'chave-teste',
            'HTTP_X_ASSINATURA' => hash_hmac('sha256', $json, 'outra'),
        ];
        $r = importacaoRoteador()->despachar(new Requisicao(
            'POST',
            '/api/v1/documentos/importar',
            [],
            [],
            $servidor,
            null,
            [],
            $json,
        ));
        igual(401, $r->status);
        contem('Não autorizado.', $r->corpo);
    } finally {
        restaurarEnv('API_CHAVE', $antChave);
        restaurarEnv('API_SEGREDO', $antSegredo);
    }
}