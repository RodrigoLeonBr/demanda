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