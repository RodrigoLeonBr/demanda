<?php
declare(strict_types=1);

namespace Services;

final class Email
{
    public static function enviar(string $para, string $assunto, string $texto): string
    {
        $driver = env('MAIL_DRIVER', 'file');

        return match ($driver) {
            'mail'  => self::viaMailNativo($para, $assunto, $texto),
            default => self::viaArquivo($para, $assunto, $texto),
        };
    }

    private static function viaMailNativo(string $para, string $assunto, string $texto): string
    {
        $de    = env('MAIL_FROM', 'noreply@' . (parse_url(env('APP_URL', ''), PHP_URL_HOST) ?: 'localhost'));
        $nome  = env('MAIL_FROM_NAME', 'SCDA');
        $cabec = implode("\r\n", [
            'From: ' . self::codificarNome($nome) . ' <' . $de . '>',
            'Reply-To: ' . $de,
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: 8bit',
            'X-Mailer: SCDA/1',
        ]);
        $assuntoCod = '=?UTF-8?B?' . base64_encode($assunto) . '?=';
        $ok = mail($para, $assuntoCod, $texto, $cabec);
        if (!$ok) {
            error_log('[SCDA Email] mail() retornou false para: ' . $para);
        }

        return $ok ? '' : 'mail() retornou false';
    }

    private static function viaArquivo(string $para, string $assunto, string $texto): string
    {
        $dir = RAIZ . '/storage/logs/mail';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $nome    = date('Ymd-His-') . bin2hex(random_bytes(4)) . '.eml';
        $caminho = $dir . '/' . $nome;
        file_put_contents($caminho, "Para: {$para}\nAssunto: {$assunto}\n\n{$texto}");

        return $caminho;
    }

    private static function codificarNome(string $nome): string
    {
        if (preg_match('/[^\x20-\x7E]/', $nome)) {
            return '=?UTF-8?B?' . base64_encode($nome) . '?=';
        }
        return $nome;
    }
}
