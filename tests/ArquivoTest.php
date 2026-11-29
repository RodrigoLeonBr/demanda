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