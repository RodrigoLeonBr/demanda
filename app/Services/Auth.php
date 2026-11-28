<?php
declare(strict_types=1);

namespace Services;

use Http\Sessao;

final class Auth
{
    public const MSG_GENERICA = 'E-mail ou senha incorretos.';
    public const MSG_DOMINIO = 'Use o e-mail @saudeamericana.com.br.';

    /** @return array{ok:bool,erro:?string,usuario_id:?int} */
    public static function entrar(string $email, string $senha, string $ip, string $userAgent, Sessao $sessao): array
    {
        $email = mb_strtolower(trim($email));

        if (self::falhas('email', $email) >= 5 || self::falhas('ip', $ip) >= 5) {
            return [
                'ok' => false,
                'erro' => self::msgBloqueio($email, $ip),
                'usuario_id' => null,
            ];
        }

        if (!str_ends_with($email, '@saudeamericana.com.br')) {
            self::gravarTentativa($email, $ip, $userAgent, 0, 'dominio');

            return [
                'ok' => false,
                'erro' => self::MSG_DOMINIO,
                'usuario_id' => null,
            ];
        }

        $st = db()->prepare('SELECT id, senha_hash, ativo FROM usuario WHERE email = ?');
        $st->execute([$email]);
        $usuario = $st->fetch();

        if ($usuario === false) {
            return self::falhaCredencial($email, $ip, $userAgent, 'senha');
        }

        if ((int) $usuario['ativo'] !== 1) {
            return self::falhaCredencial($email, $ip, $userAgent, 'inativo');
        }

        if (!password_verify($senha, $usuario['senha_hash'])) {
            return self::falhaCredencial($email, $ip, $userAgent, 'senha');
        }

        $id = (int) $usuario['id'];
        self::gravarTentativa($email, $ip, $userAgent, 1, 'ok');
        $sessao->put('usuario_id', $id);
        $sessao->put('entrada_em', date('Y-m-d H:i:s'));
        $sessao->regenerar();
        db()->prepare('UPDATE usuario SET ultimo_acesso = NOW() WHERE id = ?')->execute([$id]);

        return [
            'ok' => true,
            'erro' => null,
            'usuario_id' => $id,
        ];
    }

    private static function falhaCredencial(string $email, string $ip, string $userAgent, string $motivo): array
    {
        self::gravarTentativa($email, $ip, $userAgent, 0, $motivo);
        $falhas = self::falhas('email', $email);
        $restam = 5 - $falhas;
        if ($restam <= 0) {
            return [
                'ok' => false,
                'erro' => self::msgBloqueio($email, $ip),
                'usuario_id' => null,
            ];
        }
        $sufixo = $restam === 1
            ? ' Falta 1 tentativa.'
            : " Faltam {$restam} tentativas.";

        return [
            'ok' => false,
            'erro' => self::MSG_GENERICA . $sufixo,
            'usuario_id' => null,
        ];
    }

    private static function gravarTentativa(string $email, string $ip, string $userAgent, int $sucesso, string $motivo): void
    {
        db()->prepare(
            'INSERT INTO tentativa_login (email, ip, user_agent, sucesso, motivo) VALUES (?,?,?,?,?)'
        )->execute([$email, $ip, $userAgent, $sucesso, $motivo]);
    }

    private static function falhas(string $coluna, string $valor): int
    {
        $st = db()->prepare(
            "SELECT COUNT(*) FROM tentativa_login WHERE sucesso = 0 AND {$coluna} = ? AND criado_em >= NOW() - INTERVAL 15 MINUTE"
        );
        $st->execute([$valor]);

        return (int) $st->fetchColumn();
    }

    private static function msgBloqueio(string $email, string $ip): string
    {
        $st = db()->prepare(
            'SELECT MAX(criado_em) FROM tentativa_login WHERE sucesso = 0 AND criado_em >= NOW() - INTERVAL 15 MINUTE AND (email = ? OR ip = ?)'
        );
        $st->execute([$email, $ip]);
        $max = $st->fetchColumn();
        $hora = date('H:i', strtotime((string) $max . ' +15 minutes'));

        return "Acesso bloqueado até {$hora}.";
    }

    /** @return array<string, mixed>|null */
    public static function usuarioAtual(?Sessao $sessao): ?array
    {
        if ($sessao === null) {
            return null;
        }
        $usuarioId = $sessao->get('usuario_id');
        if (!is_int($usuarioId) && !(is_string($usuarioId) && ctype_digit($usuarioId))) {
            return null;
        }
        $id = (int) $usuarioId;
        $st = db()->prepare('SELECT * FROM usuario WHERE id = ? AND ativo = 1');
        $st->execute([$id]);
        $usuario = $st->fetch();
        if ($usuario === false) {
            return null;
        }
        $entradaEm = $sessao->get('entrada_em');
        $alterada = $usuario['senha_alterada_em'];
        if ($alterada !== null && is_string($entradaEm) && $entradaEm !== '' && (string) $alterada > $entradaEm) {
            return null;
        }

        return $usuario;
    }

    public static function sair(Sessao $sessao): void
    {
        $sessao->apagar();
    }
}