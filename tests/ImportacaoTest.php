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

function test_us069_422_campo(): void
{
    criarUsuario('dir-import-campo@teste.local', 'diretor');

    $jpegB64 = '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';
    $payload = [
        'nome_arquivo' => 'foto-import.jpg',
        'conteudo_base64' => $jpegB64,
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
        igual(422, $r->status);
        contem('Campo obrigatório ausente.', $r->corpo);
    } finally {
        restaurarEnv('API_CHAVE', $antChave);
        restaurarEnv('API_SEGREDO', $antSegredo);
    }
}

function test_us071_hash_repetido_409(): void
{
    criarUsuario('dir-import-dup@teste.local', 'diretor');

    $jpegB64 = '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';
    $titulo1 = 'Primeira importação ' . uniqid('');
    $titulo2 = 'Segunda importação ' . uniqid('');

    $antChave = getenv('API_CHAVE');
    $antSegredo = getenv('API_SEGREDO');
    putenv('API_CHAVE=chave-teste');
    putenv('API_SEGREDO=segredo-teste');
    try {
        $payload1 = [
            'titulo' => $titulo1,
            'nome_arquivo' => 'foto-dup.jpg',
            'conteudo_base64' => $jpegB64,
            'texto' => '',
        ];
        $json1 = json_encode($payload1, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $servidor = [
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_X_API_KEY' => 'chave-teste',
            'HTTP_X_ASSINATURA' => hash_hmac('sha256', $json1, 'segredo-teste'),
        ];
        $r1 = importacaoRoteador()->despachar(new Requisicao(
            'POST',
            '/api/v1/documentos/importar',
            [],
            [],
            $servidor,
            null,
            [],
            $json1,
        ));
        igual(201, $r1->status);

        $stCount = db()->prepare('SELECT COUNT(*) FROM demanda WHERE titulo = ?');
        $stCount->execute([$titulo2]);
        $antes = (int) $stCount->fetchColumn();

        $payload2 = [
            'titulo' => $titulo2,
            'nome_arquivo' => 'foto-dup-2.jpg',
            'conteudo_base64' => $jpegB64,
            'texto' => '',
        ];
        $json2 = json_encode($payload2, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $servidor['HTTP_X_ASSINATURA'] = hash_hmac('sha256', $json2, 'segredo-teste');
        $r2 = importacaoRoteador()->despachar(new Requisicao(
            'POST',
            '/api/v1/documentos/importar',
            [],
            [],
            $servidor,
            null,
            [],
            $json2,
        ));
        igual(409, $r2->status);
        contem('Documento já importado.', $r2->corpo);

        $stCount->execute([$titulo2]);
        igual($antes, (int) $stCount->fetchColumn(), 'demanda com título da segunda não criada');
    } finally {
        restaurarEnv('API_CHAVE', $antChave);
        restaurarEnv('API_SEGREDO', $antSegredo);
    }
}

function test_us070_corpo_grande(): void
{
    $bruto = str_repeat('x', 1048577);
    $r = importacaoRoteador()->despachar(new Requisicao(
        'POST',
        '/api/v1/documentos/importar',
        [],
        [],
        ['REMOTE_ADDR' => '127.0.0.1'],
        null,
        [],
        $bruto,
    ));
    igual(413, $r->status);
    contem('Corpo grande demais.', $r->corpo);
}

function test_us070_ip_fora_rejeita(): void
{
    $jpegB64 = '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';
    $json = json_encode([
        'titulo' => 'IP allowlist',
        'nome_arquivo' => 'foto.jpg',
        'conteudo_base64' => $jpegB64,
        'texto' => '',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $antChave = getenv('API_CHAVE');
    $antSegredo = getenv('API_SEGREDO');
    putenv('API_CHAVE=chave-teste');
    putenv('API_SEGREDO=segredo-teste');

    db()->prepare('UPDATE configuracao SET valor = ? WHERE chave = ?')->execute(['["10.0.0.1"]', 'api_ip_allowlist']);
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
        igual(403, $r->status);
        contem('IP não autorizado.', $r->corpo);
    } finally {
        db()->prepare('UPDATE configuracao SET valor = ? WHERE chave = ?')->execute(['[]', 'api_ip_allowlist']);
        restaurarEnv('API_CHAVE', $antChave);
        restaurarEnv('API_SEGREDO', $antSegredo);
    }
}

function test_us070_rate_limit(): void
{
    $json = '{"titulo":"taxa"}';

    $antChave = getenv('API_CHAVE');
    $antSegredo = getenv('API_SEGREDO');
    putenv('API_CHAVE=chave-teste');
    putenv('API_SEGREDO=segredo-teste');

    db()->prepare('UPDATE configuracao SET valor = ? WHERE chave = ?')->execute(['1', 'api_limite_req_min']);
    try {
        $servidor = [
            'REMOTE_ADDR' => '203.0.113.9',
            'HTTP_X_API_KEY' => 'chave-errada',
            'HTTP_X_ASSINATURA' => hash_hmac('sha256', $json, 'segredo-teste'),
        ];
        $r1 = importacaoRoteador()->despachar(new Requisicao(
            'POST',
            '/api/v1/documentos/importar',
            [],
            [],
            $servidor,
            null,
            [],
            $json,
        ));
        igual(401, $r1->status);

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
        igual(429, $r2->status);
        contem('Muitas requisições.', $r2->corpo);
    } finally {
        db()->prepare('UPDATE configuracao SET valor = ? WHERE chave = ?')->execute(['60', 'api_limite_req_min']);
        restaurarEnv('API_CHAVE', $antChave);
        restaurarEnv('API_SEGREDO', $antSegredo);
    }
}

function test_us072_sugestao_sem_bloco_vai_para_a_classificar(): void
{
    criarUsuario('dir-import-072@teste.local', 'diretor');

    $jpegB64Base = '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';
    $bytes = base64_decode($jpegB64Base, true);
    confere($bytes !== false && $bytes !== '', 'jpeg de teste');
    $bytes .= "\x07";
    $jpegB64 = base64_encode($bytes);

    $stBloco = db()->query("SELECT id FROM bloco WHERE nome = 'A classificar' LIMIT 1");
    $blocoClassificarId = (int) $stBloco->fetchColumn();
    confere($blocoClassificarId > 0, 'bloco A classificar');

    $texto = 'Texto US072 sem bloco';
    $titulo = 'Importação sem bloco ' . uniqid('');
    $payload = [
        'titulo' => $titulo,
        'nome_arquivo' => 'foto-us072.jpg',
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

        $stDem = db()->prepare('SELECT bloco_id FROM demanda WHERE id = ?');
        $stDem->execute([$demandaId]);
        igual($blocoClassificarId, (int) $stDem->fetchColumn(), 'demanda em A classificar');

        $stDoc = db()->prepare('SELECT demanda_id FROM documento WHERE id = ?');
        $stDoc->execute([$docId]);
        igual($demandaId, (int) $stDoc->fetchColumn(), 'documento.demanda_id');
    } finally {
        restaurarEnv('API_CHAVE', $antChave);
        restaurarEnv('API_SEGREDO', $antSegredo);
    }
}