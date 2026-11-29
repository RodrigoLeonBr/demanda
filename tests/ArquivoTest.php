<?php
declare(strict_types=1);

function test_us054_rejeita_tipo_e_tamanho(): void
{
    $tmp = tempnam(sys_get_temp_dir(), 'scda');
    file_put_contents($tmp, '<?php echo 1;');
    $tipo = false;
    try {
        Services\Armazenamento::aceitar($tmp, 'shell.php');
    } catch (InvalidArgumentException $e) {
        $tipo = $e->getMessage() === Services\Armazenamento::MSG_TIPO;
    }
    confere($tipo, 'php rejeitado');
    file_put_contents($tmp, str_repeat('a', Services\Armazenamento::LIMITE + 1));
    $grande = false;
    try {
        Services\Armazenamento::aceitar($tmp, 'grande.pdf');
    } catch (InvalidArgumentException $e) {
        $grande = $e->getMessage() === Services\Armazenamento::MSG_TAMANHO;
    }
    confere($grande, 'acima de 10 MB rejeitado');
    unlink($tmp);
}

function test_us054_grava_fora_do_webroot(): void
{
    $dirId = criarUsuario('us054-grava@s5.saudeamericana.com.br', 'diretor');
    $dir = ['id' => $dirId, 'papel' => 'diretor'];
    $demandaId = criarDemanda(criarBloco('Bloco US054 gravar'));

    $jpegB64 = '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';
    $conteudo = base64_decode($jpegB64, true);
    confere($conteudo !== false, 'base64 jpeg válido');
    $tmp = tempnam(sys_get_temp_dir(), 'scda');
    file_put_contents($tmp, $conteudo);

    $mimeProbe = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    confere($mimeProbe === 'image/jpeg', 'finfo reconhece jpeg no container');

    $docId = Services\Armazenamento::gravar($demandaId, [
        'tmp_name' => $tmp,
        'name' => 'foto-teste.jpg',
        'error' => UPLOAD_ERR_OK,
    ], $dir);
    confere($docId > 0, 'id do documento positivo');

    $caminhoAbs = RAIZ . '/storage/anexos/' . $docId;
    confere(is_file($caminhoAbs), 'arquivo existe em storage/anexos');
    confere(!is_file(RAIZ . '/public/foto-teste.jpg'), 'nome original não em public');
    confere(!is_file(RAIZ . '/public/' . $docId), 'id do documento não em public');

    $st = db()->prepare(
        'SELECT origem_armazenamento, mime, criado_por, caminho_ou_file_id, nome_arquivo
         FROM documento WHERE id = ?'
    );
    $st->execute([$docId]);
    $row = $st->fetch(PDO::FETCH_ASSOC) ?: [];
    igual('disco', $row['origem_armazenamento'] ?? null, 'origem');
    igual('image/jpeg', $row['mime'] ?? null, 'mime');
    igual($dirId, (int) ($row['criado_por'] ?? 0), 'criado_por');
    igual('storage/anexos/' . $docId, $row['caminho_ou_file_id'] ?? null, 'caminho relativo');

    unlink($caminhoAbs);
    db()->prepare('DELETE FROM documento WHERE id = ?')->execute([$docId]);
    unlink($tmp);
}

function jpegTeste1x1(): string
{
    $jpegB64 = '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';
    $conteudo = base64_decode($jpegB64, true);
    confere($conteudo !== false, 'base64 jpeg válido');

    return $conteudo;
}

function test_us055_sem_sessao_nega(): void
{
    $r = roteadorL25()->despachar(new Http\Requisicao('GET', '/documentos/1'));
    igual(302, $r->status);
    igual('/login', $r->cabecalhos['Location'] ?? '');
}

function test_us055_outro_bloco_nega_e_registra(): void
{
    $dirId = criarUsuario('us055-dir@s5.saudeamericana.com.br', 'diretor');
    $dir = ['id' => $dirId, 'papel' => 'diretor'];
    $blocoA = criarBloco('US055 A');
    $blocoB = criarBloco('US055 B');
    $srvId = criarUsuario('us055srv@s5.saudeamericana.com.br');
    db()->prepare('INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)')
        ->execute([$srvId, $blocoB, 'edicao']);
    $srv = ['id' => $srvId, 'papel' => 'servidor'];

    $demandaId = criarDemanda($blocoA);
    $tmp = tempnam(sys_get_temp_dir(), 'scda');
    file_put_contents($tmp, jpegTeste1x1());
    $docId = Services\Armazenamento::gravar($demandaId, [
        'tmp_name' => $tmp,
        'name' => 'anexo-bloco-a.jpg',
        'error' => UPLOAD_ERR_OK,
    ], $dir);
    unlink($tmp);

    $negou = false;
    try {
        Services\Armazenamento::abrir($docId, $srv);
    } catch (RuntimeException $e) {
        $negou = $e->getMessage() === 'Documento não encontrado.';
    }
    confere($negou, 'servidor de outro bloco não abre');

    $stMov = db()->prepare(
        'SELECT campo, valor_novo FROM movimentacao
         WHERE entidade = ? AND entidade_id = ? AND campo = ?'
    );
    $stMov->execute(['documento', $docId, 'download_negado']);
    $mov = $stMov->fetch(PDO::FETCH_ASSOC);
    confere($mov !== false, 'auditoria de download negado');
    igual('download_negado', $mov['campo'] ?? null);
    igual('negado', $mov['valor_novo'] ?? null);

    $aberto = Services\Armazenamento::abrir($docId, $dir);
    confere(isset($aberto['caminho'], $aberto['nome'], $aberto['mime']), 'abrir devolve chaves');
    confere(is_file($aberto['caminho']), 'caminho absoluto existe');
    igual('image/jpeg', $aberto['mime']);
    igual('anexo-bloco-a.jpg', $aberto['nome']);

    $resp = roteadorL25()->despachar(
        new Http\Requisicao('GET', '/documentos/' . $docId, [], [], [], sessaoDe($dirId))
    );
    igual(200, $resp->status);
    igual('image/jpeg', $resp->cabecalhos['Content-Type'] ?? '');
    contem('attachment', $resp->cabecalhos['Content-Disposition'] ?? '');

    $caminhoAbs = RAIZ . '/storage/anexos/' . $docId;
    if (is_file($caminhoAbs)) {
        unlink($caminhoAbs);
    }
    db()->prepare('DELETE FROM movimentacao WHERE entidade = ? AND entidade_id = ?')->execute(['documento', $docId]);
    db()->prepare('DELETE FROM documento WHERE id = ?')->execute([$docId]);
}

function test_us057_concluir_com_anexo(): void
{
    $dirId = criarUsuario('us057@s5.saudeamericana.com.br', 'diretor');
    $diretor = ['id' => $dirId, 'papel' => 'diretor'];
    $bloco = criarBloco('US057 concluir anexo');

    $idSemAnexo = criarDemanda($bloco);
    db()->prepare("UPDATE demanda SET status = 'em_revisao' WHERE id = ?")->execute([$idSemAnexo]);
    $erro = '';
    try {
        Services\Demandas::atualizar($idSemAnexo, ['status' => 'concluida'], $diretor, '127.0.0.1');
    } catch (InvalidArgumentException $e) {
        $erro = $e->getMessage();
    }
    igual(Services\Demandas::MSG_EVIDENCIA, $erro);

    $idComAnexo = criarDemanda($bloco);
    db()->prepare("UPDATE demanda SET status = 'em_revisao' WHERE id = ?")->execute([$idComAnexo]);
    $tmp = tempnam(sys_get_temp_dir(), 'scda');
    file_put_contents($tmp, jpegTeste1x1());
    $docId = Services\Armazenamento::gravar($idComAnexo, [
        'tmp_name' => $tmp,
        'name' => 'evidencia.jpg',
        'error' => UPLOAD_ERR_OK,
    ], $diretor);
    unlink($tmp);

    Services\Demandas::atualizar($idComAnexo, ['status' => 'concluida'], $diretor, '127.0.0.1');
    $st = db()->prepare('SELECT status FROM demanda WHERE id = ?');
    $st->execute([$idComAnexo]);
    igual('concluida', $st->fetchColumn());

    $caminhoAbs = RAIZ . '/storage/anexos/' . $docId;
    if (is_file($caminhoAbs)) {
        unlink($caminhoAbs);
    }
}