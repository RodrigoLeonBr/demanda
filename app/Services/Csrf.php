<?php
declare(strict_types=1);

namespace Services;

use Http\Sessao;

final class Csrf
{
    public static function emitir(Sessao $sessao): string
    {
        $atual = $sessao->get('_csrf');
        if (is_string($atual) && $atual !== '') {
            return $atual;
        }
        $token = bin2hex(random_bytes(32));
        $sessao->put('_csrf', $token);

        return $token;
    }

    public static function confere(?Sessao $sessao, array $corpo): bool
    {
        if ($sessao === null) {
            return false;
        }
        $sessaoToken = $sessao->get('_csrf');
        if (!is_string($sessaoToken) || $sessaoToken === '') {
            return false;
        }
        $corpoToken = (string) ($corpo['_csrf'] ?? '');
        if ($corpoToken === '') {
            return false;
        }

        return hash_equals($sessaoToken, $corpoToken);
    }
}