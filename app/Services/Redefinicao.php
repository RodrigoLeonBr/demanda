<?php
declare(strict_types=1);

namespace Services;

final class Redefinicao
{
    public const MSG_PEDIDO = 'Se o e-mail estiver cadastrado, enviamos o link de redefinição.';
    public const MSG_POLITICA = 'A senha precisa de 12 caracteres, com letras e números.';
    public const MSG_CONFIRMACAO = 'A confirmação não confere.';
    public const MSG_TOKEN_INVALIDO = 'Este link venceu ou já foi usado.';

    public static function pedir(string $email, string $ip, ?int $solicitadoPor): string
    {
        $email = mb_strtolower(trim($email));
        $st = db()->prepare('SELECT id FROM usuario WHERE email = ? AND ativo = 1');
        $st->execute([$email]);
        $usuario = $st->fetch();
        if ($usuario === false) {
            return '';
        }
        $usuarioId = (int) $usuario['id'];
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        db()->prepare(
            'INSERT INTO redefinicao_senha (usuario_id, token_hash, expira_em, solicitado_por, ip) VALUES (?, ?, NOW() + INTERVAL 30 MINUTE, ?, ?)'
        )->execute([$usuarioId, $hash, $solicitadoPor, $ip]);
        $url = env('APP_URL', 'http://localhost:8083') . BASE . '/senha/nova?token=' . $token;
        $texto = "Para redefinir sua senha no SCDA, acesse o link abaixo (válido por 30 minutos):\n\n{$url}\n";
        Email::enviar($email, 'Redefinição de senha · SCDA', $texto);

        return $url;
    }

    public static function trocar(string $token, string $senha, string $confirmacao): ?string
    {
        if (!self::senhaValida($senha)) {
            return self::MSG_POLITICA;
        }
        if ($senha !== $confirmacao) {
            return self::MSG_CONFIRMACAO;
        }
        $hash = hash('sha256', $token);
        $st = db()->prepare(
            'SELECT id, usuario_id FROM redefinicao_senha WHERE token_hash = ? AND usado_em IS NULL AND expira_em >= NOW()'
        );
        $st->execute([$hash]);
        $linha = $st->fetch();
        if ($linha === false) {
            return self::MSG_TOKEN_INVALIDO;
        }
        $senhaHash = password_hash($senha, PASSWORD_ARGON2ID);
        $usuarioId = (int) $linha['usuario_id'];
        $redefId = (int) $linha['id'];
        db()->prepare('UPDATE usuario SET senha_hash = ?, senha_alterada_em = NOW() WHERE id = ?')
            ->execute([$senhaHash, $usuarioId]);
        db()->prepare('UPDATE redefinicao_senha SET usado_em = NOW() WHERE id = ?')
            ->execute([$redefId]);

        return null;
    }

    private static function senhaValida(string $senha): bool
    {
        if (strlen($senha) < 12) {
            return false;
        }
        if (!preg_match('/[a-zA-Z]/', $senha)) {
            return false;
        }
        if (!preg_match('/\d/', $senha)) {
            return false;
        }

        return true;
    }
}