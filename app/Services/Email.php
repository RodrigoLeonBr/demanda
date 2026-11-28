<?php
declare(strict_types=1);

namespace Services;

final class Email
{
    public static function enviar(string $para, string $assunto, string $texto): string
    {
        $dir = RAIZ . '/storage/logs/mail';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $nome = date('Ymd-His-') . bin2hex(random_bytes(4)) . '.eml';
        $caminho = $dir . '/' . $nome;
        $corpo = "Para: {$para}\nAssunto: {$assunto}\n\n{$texto}";
        file_put_contents($caminho, $corpo);

        return $caminho;
    }
}