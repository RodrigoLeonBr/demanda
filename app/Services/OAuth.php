<?php
declare(strict_types=1);

namespace Services;

final class OAuth
{
    public const ESCOPOS = ['ler', 'escrever'];
    private const CODIGO_SEG = 600;
    private const ACCESS_SEG = 3600;
    private const REFRESH_DIAS = 30;

    public static function base(): string
    {
        $base = rtrim((string) env('APP_URL', ''), '/');
        if ($base === '') {
            throw new \RuntimeException('APP_URL não configurada.');
        }

        return $base;
    }

    /** RFC 9728. */
    public static function metadadosRecurso(): array
    {
        return [
            'resource' => self::base() . '/mcp',
            'authorization_servers' => [self::base()],
            'scopes_supported' => self::ESCOPOS,
            'bearer_methods_supported' => ['header'],
        ];
    }

    /** RFC 8414 / OIDC discovery: mesmo conteúdo nas duas URLs. */
    public static function metadadosServidor(): array
    {
        $b = self::base();

        return [
            'issuer' => $b,
            'authorization_endpoint' => $b . '/oauth/autorizar',
            'token_endpoint' => $b . '/oauth/token',
            'response_types_supported' => ['code'],
            'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'code_challenge_methods_supported' => ['S256'],
            'token_endpoint_auth_methods_supported' => ['none'],
            'scopes_supported' => self::ESCOPOS,
            'authorization_response_iss_parameter_supported' => true,
            // ponytail: campos OIDC exigidos pelo SDK MCP ao ler openid-configuration; o SCDA não emite id_token,
            // então jwks.json é vazio. Se um dia houver id_token, publicar a chave real aqui.
            'jwks_uri' => $b . '/.well-known/jwks.json',
            'subject_types_supported' => ['public'],
            'id_token_signing_alg_values_supported' => ['RS256'],
        ];
    }

    /** @return array{cliente:array, redirect_uri:string, escopo_pedido:string, code_challenge:string, state:string} */
    public static function validarPedido(array $q): array
    {
        $cliente = self::cliente((string) ($q['client_id'] ?? ''));
        if ($cliente === null) {
            throw new \InvalidArgumentException('Cliente desconhecido.');
        }
        $redirect = (string) ($q['redirect_uri'] ?? '');
        if (!self::redirectPermitido($redirect, (string) $cliente['redirect_uris'])) {
            throw new \InvalidArgumentException('redirect_uri não autorizada para este cliente.');
        }
        if (($q['response_type'] ?? '') !== 'code') {
            throw new \InvalidArgumentException('response_type deve ser code.');
        }
        if (($q['code_challenge_method'] ?? '') !== 'S256') {
            throw new \InvalidArgumentException('PKCE obrigatório com S256.');
        }
        $challenge = (string) ($q['code_challenge'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_-]{43,128}$/', $challenge)) {
            throw new \InvalidArgumentException('code_challenge inválido.');
        }
        $resource = (string) ($q['resource'] ?? '');
        if ($resource !== '' && rtrim($resource, '/') !== self::base() . '/mcp') {
            throw new \InvalidArgumentException('resource desconhecido.');
        }

        return [
            'cliente' => $cliente,
            'redirect_uri' => $redirect,
            'escopo_pedido' => (string) ($q['scope'] ?? ''),
            'code_challenge' => $challenge,
            'state' => (string) ($q['state'] ?? ''),
        ];
    }

    public static function escopoPara(array $usuario, string $pedido): string
    {
        $permitidos = ($usuario['papel'] ?? '') === 'consulta' ? ['ler'] : self::ESCOPOS;
        $pedidos = array_filter(explode(' ', trim($pedido)));
        $final = $pedidos === [] ? $permitidos : array_values(array_intersect($permitidos, $pedidos));

        return implode(' ', $final !== [] ? $final : ['ler']);
    }

    public static function emitirCodigo(array $pedido, array $usuario): string
    {
        $codigo = self::aleatorio();
        db()->prepare(
            'INSERT INTO oauth_codigo (codigo_hash, cliente_id, usuario_id, redirect_uri, escopo, code_challenge, expira_em)
             VALUES (?,?,?,?,?,?, DATE_ADD(NOW(), INTERVAL ' . self::CODIGO_SEG . ' SECOND))'
        )->execute([
            hash('sha256', $codigo),
            (int) $pedido['cliente']['id'],
            (int) $usuario['id'],
            $pedido['redirect_uri'],
            self::escopoPara($usuario, $pedido['escopo_pedido']),
            $pedido['code_challenge'],
        ]);

        return $codigo;
    }

    /** Corpo de POST /oauth/token. Erro = InvalidArgumentException com o código OAuth (invalid_grant, invalid_request…). */
    public static function trocar(array $corpo): array
    {
        $cliente = self::cliente((string) ($corpo['client_id'] ?? ''));
        if ($cliente === null) {
            throw new \InvalidArgumentException('invalid_client');
        }

        return match ((string) ($corpo['grant_type'] ?? '')) {
            'authorization_code' => self::trocarCodigo($corpo, $cliente),
            'refresh_token' => self::renovar($corpo, $cliente),
            default => throw new \InvalidArgumentException('unsupported_grant_type'),
        };
    }

    /** @return array{access_token:string, token_type:string, expires_in:int, refresh_token:string, scope:string} */
    public static function emitirToken(int $clienteId, int $usuarioId, string $escopo, ?int $codigoId): array
    {
        $access = self::aleatorio();
        $refresh = self::aleatorio();
        db()->prepare(
            'INSERT INTO oauth_token (codigo_id, cliente_id, usuario_id, escopo, access_hash, access_expira_em, refresh_hash, refresh_expira_em)
             VALUES (?,?,?,?,?, DATE_ADD(NOW(), INTERVAL ' . self::ACCESS_SEG . ' SECOND), ?, DATE_ADD(NOW(), INTERVAL ' . self::REFRESH_DIAS . ' DAY))'
        )->execute([$codigoId, $clienteId, $usuarioId, $escopo, hash('sha256', $access), hash('sha256', $refresh)]);

        return [
            'access_token' => $access,
            'token_type' => 'Bearer',
            'expires_in' => self::ACCESS_SEG,
            'refresh_token' => $refresh,
            'scope' => $escopo,
        ];
    }

    /** @return array{usuario:array, token_id:int, escopo:list<string>}|null */
    public static function doBearer(string $authorization): ?array
    {
        if (!preg_match('/^Bearer\s+([A-Za-z0-9_-]{20,})$/i', trim($authorization), $m)) {
            return null;
        }
        $st = db()->prepare(
            'SELECT t.id AS token_id, t.escopo, t.criado_em AS token_criado_em, u.*
             FROM oauth_token t INNER JOIN usuario u ON u.id = t.usuario_id
             WHERE t.access_hash = ? AND t.revogado_em IS NULL AND t.access_expira_em > NOW() AND u.ativo = 1'
        );
        $st->execute([hash('sha256', $m[1])]);
        $linha = $st->fetch();
        if ($linha === false) {
            return null;
        }
        if (self::senhaTrocadaDepois($linha['senha_alterada_em'], (string) $linha['token_criado_em'])) {
            return null;
        }
        db()->prepare('UPDATE oauth_token SET ultimo_uso_em = NOW() WHERE id = ?')->execute([(int) $linha['token_id']]);
        $tokenId = (int) $linha['token_id'];
        // Papel atual limita o escopo guardado: quem virou consulta perde 'escrever'.
        $escopo = array_values(array_intersect(
            explode(' ', (string) $linha['escopo']),
            explode(' ', self::escopoPara($linha, ''))
        ));
        unset($linha['token_id'], $linha['escopo'], $linha['token_criado_em'], $linha['senha_hash']);

        return ['usuario' => $linha, 'token_id' => $tokenId, 'escopo' => $escopo];
    }

    /** Conexões ativas (refresh ainda válido). Diretor vê de todos. */
    public static function conexoes(array $usuario): array
    {
        $sql = 'SELECT t.id, t.escopo, t.criado_em, t.ultimo_uso_em, c.nome AS cliente_nome, u.nome AS usuario_nome
                FROM oauth_token t
                INNER JOIN oauth_cliente c ON c.id = t.cliente_id
                INNER JOIN usuario u ON u.id = t.usuario_id
                WHERE t.revogado_em IS NULL AND t.trocado_em IS NULL AND t.refresh_expira_em > NOW()';
        $params = [];
        if (($usuario['papel'] ?? '') !== 'diretor') {
            $sql .= ' AND t.usuario_id = ?';
            $params[] = (int) $usuario['id'];
        }
        $st = db()->prepare($sql . ' ORDER BY t.criado_em DESC');
        $st->execute($params);

        return $st->fetchAll();
    }

    public static function revogar(int $tokenId, array $usuario): void
    {
        $st = db()->prepare('SELECT id, usuario_id, codigo_id FROM oauth_token WHERE id = ? AND revogado_em IS NULL');
        $st->execute([$tokenId]);
        $linha = $st->fetch();
        if ($linha === false
            || (($usuario['papel'] ?? '') !== 'diretor' && (int) $linha['usuario_id'] !== (int) $usuario['id'])) {
            throw new \InvalidArgumentException('Conexão não encontrada.');
        }
        db()->prepare('UPDATE oauth_token SET revogado_em = NOW() WHERE id = ?')->execute([$tokenId]);
        if ($linha['codigo_id'] !== null) {
            self::revogarFamilia((int) $linha['codigo_id']);
        }
    }

    private static function trocarCodigo(array $corpo, array $cliente): array
    {
        $st = db()->prepare('SELECT * FROM oauth_codigo WHERE codigo_hash = ?');
        $st->execute([hash('sha256', (string) ($corpo['code'] ?? ''))]);
        $codigo = $st->fetch();
        if ($codigo === false || (int) $codigo['cliente_id'] !== (int) $cliente['id']) {
            throw new \InvalidArgumentException('invalid_grant');
        }
        if ($codigo['usado_em'] !== null) {
            self::revogarFamilia((int) $codigo['id']);
            throw new \InvalidArgumentException('invalid_grant');
        }
        $marcar = db()->prepare('UPDATE oauth_codigo SET usado_em = NOW() WHERE id = ? AND usado_em IS NULL');
        $marcar->execute([(int) $codigo['id']]);
        if ($marcar->rowCount() !== 1) {
            throw new \InvalidArgumentException('invalid_grant');
        }
        $vivo = db()->prepare('SELECT 1 FROM oauth_codigo WHERE id = ? AND expira_em > NOW()');
        $vivo->execute([(int) $codigo['id']]);
        $verifier = (string) ($corpo['code_verifier'] ?? '');
        $calculado = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        if ($vivo->fetchColumn() === false
            || (string) ($corpo['redirect_uri'] ?? '') !== (string) $codigo['redirect_uri']
            || !hash_equals((string) $codigo['code_challenge'], $calculado)
            || !self::usuarioAindaVale((int) $codigo['usuario_id'], (string) $codigo['criado_em'])) {
            throw new \InvalidArgumentException('invalid_grant');
        }

        return self::emitirToken((int) $cliente['id'], (int) $codigo['usuario_id'], (string) $codigo['escopo'], (int) $codigo['id']);
    }

    private static function renovar(array $corpo, array $cliente): array
    {
        $st = db()->prepare('SELECT * FROM oauth_token WHERE refresh_hash = ? AND cliente_id = ?');
        $st->execute([hash('sha256', (string) ($corpo['refresh_token'] ?? '')), (int) $cliente['id']]);
        $token = $st->fetch();
        if ($token === false) {
            throw new \InvalidArgumentException('invalid_grant');
        }
        if ($token['trocado_em'] !== null) {
            // ponytail: só tokens emitidos direto por emitirToken (testes) não têm família; neles não há o que revogar além da linha já revogada.
            if ($token['codigo_id'] !== null) {
                self::revogarFamilia((int) $token['codigo_id']);
            }
            throw new \InvalidArgumentException('invalid_grant');
        }
        if (!self::usuarioAindaVale((int) $token['usuario_id'], (string) $token['criado_em'])) {
            db()->prepare('UPDATE oauth_token SET revogado_em = NOW() WHERE id = ? AND revogado_em IS NULL')->execute([(int) $token['id']]);
            if ($token['codigo_id'] !== null) {
                self::revogarFamilia((int) $token['codigo_id']);
            }
            throw new \InvalidArgumentException('invalid_grant');
        }
        $troca = db()->prepare(
            'UPDATE oauth_token SET trocado_em = NOW(), revogado_em = NOW()
             WHERE id = ? AND trocado_em IS NULL AND revogado_em IS NULL AND refresh_expira_em > NOW()'
        );
        $troca->execute([(int) $token['id']]);
        if ($troca->rowCount() !== 1) {
            throw new \InvalidArgumentException('invalid_grant');
        }
        return self::emitirToken((int) $cliente['id'], (int) $token['usuario_id'], (string) $token['escopo'], $token['codigo_id'] !== null ? (int) $token['codigo_id'] : null);
    }

    /** Ativo e sem troca de senha a partir de $criadoEm (mesmo segundo conta como depois). */
    private static function usuarioAindaVale(int $usuarioId, string $criadoEm): bool
    {
        $st = db()->prepare('SELECT senha_alterada_em FROM usuario WHERE id = ? AND ativo = 1');
        $st->execute([$usuarioId]);
        $u = $st->fetch();

        return $u !== false && !self::senhaTrocadaDepois($u['senha_alterada_em'], $criadoEm);
    }

    private static function senhaTrocadaDepois(?string $alterada, string $criadoEm): bool
    {
        return $alterada !== null && $alterada >= $criadoEm;
    }

    private static function revogarFamilia(int $codigoId): void
    {
        db()->prepare('UPDATE oauth_token SET revogado_em = NOW() WHERE codigo_id = ? AND revogado_em IS NULL')->execute([$codigoId]);
    }

    private static function cliente(string $clientId): ?array
    {
        $st = db()->prepare('SELECT * FROM oauth_cliente WHERE client_id = ? AND ativo = 1');
        $st->execute([$clientId]);
        $linha = $st->fetch();

        return $linha === false ? null : $linha;
    }

    /** Igualdade exata; para http://localhost e http://127.0.0.1 cadastrados, qualquer porta e caminho (RFC 8252). */
    private static function redirectPermitido(string $uri, string $lista): bool
    {
        // Regex estrita em vez de parse_url: sem userinfo, barra invertida ou fragmento (evita http://evil.com\@localhost).
        $loopback = preg_match('~^http://(localhost|127\.0\.0\.1)(:\d{1,5})?(/[^\s\\\\#@?]*)?(\?[^\s\\\\#@]*)?$~D', $uri, $m) === 1;
        foreach (preg_split('/\s+/', trim($lista)) as $permitida) {
            if ($permitida === '') {
                continue;
            }
            if ($uri === $permitida) {
                return true;
            }
            // ponytail: loopback aceita qualquer porta e caminho; só o próprio computador recebe esse redirecionamento.
            if ($loopback && in_array($permitida, ['http://localhost', 'http://127.0.0.1'], true) && 'http://' . $m[1] === $permitida) {
                return true;
            }
        }

        return false;
    }

    private static function aleatorio(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }
}
