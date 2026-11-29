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

function test_us069_201_cria_documento_e_indice(): void
{
    criarUsuario('dir-import-201@teste.local', 'diretor');

    $jpegB64 = '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';
    $bytes = base64_decode($jpegB64, true);
    confere($bytes !== false && $bytes !== '', 'jpeg de teste');

    $texto = 'Texto extraído da importação US069';
    $titulo = 'Importação API ' . uniqid('');
    $payload = [
        'titulo' => $titulo,
        'nome_arquivo' => 'foto-import.jpg',
        'conteudo_base64' => $jpegB64,
        'texto' => $texto,
    ];
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $antChave = getenv('API_CHAVE');
    $antSegredo = getenv('API_SEGREDO');
    putenv('API_CHAVE=chave-teste');
    putenv('API_SEGREDO=segredo-teste');
    try {
        $servidor = [
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_API_KEY' => 'chave-teste',
            'HTTP_X_ASSINATURA' => hash_hmac('sha256', $json, 'segredo-teste'),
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
        igual(201, $r->status);
        $corpo = json_decode($r->corpo, true);
        confere(is_array($corpo), 'corpo json');
        $docId = (int) ($corpo['id'] ?? 0);
        $demandaId = (int) ($corpo['demanda_id'] ?? 0);
        confere($docId > 0 && $demandaId > 0, 'ids na resposta');

        $hashEsperado = hash('sha256', $bytes);
        $st = db()->prepare('SELECT hash_sha256, demanda_id FROM documento WHERE id = ?');
        $st->execute([$docId]);
        $doc = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        igual($hashEsperado, $doc['hash_sha256'] ?? null, 'hash_sha256');
        igual($demandaId, (int) ($doc['demanda_id'] ?? 0), 'demanda_id no documento');

        $stIdx = db()->prepare('SELECT texto_extraido FROM documento_indice WHERE documento_id = ?');
        $stIdx->execute([$docId]);
        igual($texto, $stIdx->fetchColumn(), 'texto_extraido');
    } finally {
        restaurarEnv('API_CHAVE', $antChave);
        restaurarEnv('API_SEGREDO', $antSegredo);
    }
}