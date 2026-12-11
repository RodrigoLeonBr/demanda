<?php
declare(strict_types=1);

namespace Services;

final class Mcp
{
    public const VERSOES = ['2026-07-28', '2025-11-25', '2025-06-18'];
    private const LIMITE_POR_MINUTO = 60;
    private const INSTRUCOES = 'SCDA: demandas da Diretoria de Planejamento. Datas de entrada em aaaa-mm-dd. '
        . 'Antes de criar demanda pergunte o canal de origem real (1doc, email, whatsapp, presencial, reuniao, interno, outro). '
        . 'Use listar_blocos, listar_usuarios e sugerir_pessoa para achar ids pelo nome. Confirme com o usuário antes de concluir, arquivar ou delegar.';

    /** @var array<string, array>|null */
    private static ?array $ferramentas = null;

    /** @return array{status:int, corpo:?array, cabecalhos:array<string,string>} */
    public static function atender(string $bruto, array $servidor): array
    {
        $ip = (string) ($servidor['REMOTE_ADDR'] ?? '');
        $auth = (string) ($servidor['HTTP_AUTHORIZATION'] ?? $servidor['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        $ctx = OAuth::doBearer($auth);
        if ($ctx === null) {
            return self::resposta(401, null, [
                'WWW-Authenticate' => 'Bearer resource_metadata="' . OAuth::base() . '/.well-known/oauth-protected-resource"',
            ]);
        }

        // ponytail: o transporte MCP pede validar Origin contra DNS rebinding; aqui não importa,
        // porque a autenticação é token Bearer, não cookie, e o navegador da vítima não o tem.
        $msg = json_decode($bruto, true);
        $erroJson = json_last_error() !== JSON_ERROR_NONE;
        $id = is_array($msg) && (is_int($msg['id'] ?? null) || is_string($msg['id'] ?? null)) ? $msg['id'] : null;
        $metodo = is_array($msg) && is_string($msg['method'] ?? null) ? $msg['method'] : '(invalido)';
        $versao = (string) ($servidor['HTTP_MCP_PROTOCOL_VERSION'] ?? '');
        $versaoLog = in_array($versao, self::VERSOES, true) ? $versao : null;

        if (self::excedeuLimite($ctx['token_id'])) {
            return self::resposta(429, self::erro($id, -32000, 'Muitas chamadas; aguarde um minuto.'));
        }

        $params = is_array($msg) ? ($msg['params'] ?? []) : [];
        $falha = match (true) {
            $erroJson => self::resposta(400, self::erro(null, -32700, 'JSON inválido.')),
            !is_array($msg) || array_is_list($msg) || ($msg['jsonrpc'] ?? '') !== '2.0' || $metodo === '(invalido)'
                || (array_key_exists('id', $msg) && $id === null)
                => self::resposta(400, self::erro($id, -32600, 'Requisição JSON-RPC inválida.')),
            !is_array($params) => self::resposta(400, self::erro($id, -32602, 'params deve ser objeto.')),
            $versao !== '' && $metodo !== 'initialize' && $versaoLog === null
                => self::resposta(400, self::erro($id, -32602, 'Versão do protocolo não suportada.', ['supported' => self::VERSOES])),
            default => null,
        };
        if ($falha !== null) {
            // Requisição inválida também conta no limite por minuto.
            self::log($ctx, $metodo, null, $falha, $versaoLog, $ip);

            return $falha;
        }

        $ferramenta = $metodo === 'tools/call' ? (string) ($params['name'] ?? '') : null;
        $r = self::despachar($metodo, $id, $params, $ctx, $ip);
        self::log($ctx, $metodo, $ferramenta, $r, $versaoLog, $ip);

        return $r;
    }

    private static function despachar(string $metodo, mixed $id, array $params, array $ctx, string $ip): array
    {
        if ($id === null) {
            // Sem id = notificação (JSON-RPC). id explícito null já foi recusado em atender().
            return str_starts_with($metodo, 'notifications/')
                ? self::resposta(202, null)
                : self::resposta(400, self::erro(null, -32600, 'Requisição sem id.'));
        }

        return match ($metodo) {
            'initialize' => self::resposta(200, self::ok($id, [
                'protocolVersion' => in_array($params['protocolVersion'] ?? '', self::VERSOES, true) ? $params['protocolVersion'] : self::VERSOES[0],
                'capabilities' => ['tools' => new \stdClass()],
                'serverInfo' => ['name' => 'scda', 'version' => '1.0.0'],
                'instructions' => self::INSTRUCOES,
            ]), ['Mcp-Session-Id' => bin2hex(random_bytes(16))]),
            'ping' => self::resposta(200, self::ok($id, new \stdClass())),
            'tools/list' => self::resposta(200, self::ok($id, ['tools' => self::listar()])),
            'tools/call' => self::chamar($id, $params, $ctx, $ip),
            default => self::resposta(404, self::erro($id, -32601, 'Método não encontrado.')),
        };
    }

    private static function chamar(mixed $id, array $params, array $ctx, string $ip): array
    {
        $nome = (string) ($params['name'] ?? '');
        $args = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];
        $def = self::ferramentas()[$nome] ?? null;
        if ($def === null) {
            return self::resposta(200, self::ok($id, self::resultado(['erro' => "Ferramenta {$nome} não existe."], true)));
        }
        if (!in_array($def['escopo'], $ctx['escopo'], true)) {
            return self::resposta(403, self::erro($id, -32003, 'Escopo insuficiente.'), [
                'WWW-Authenticate' => 'Bearer error="insufficient_scope", scope="' . $def['escopo'] . '"',
            ]);
        }
        $faltando = array_diff($def['schema']['required'] ?? [], array_keys($args));
        if ($faltando !== []) {
            return self::resposta(200, self::ok($id, self::resultado(['erro' => 'Faltam argumentos: ' . implode(', ', $faltando) . '.'], true)));
        }
        // Só passa ao Service o que o schema declara (ex.: privada em atualizar_demanda não entra).
        $props = $def['schema']['properties'] ?? [];
        $sobrando = array_diff(array_keys($args), array_keys(is_array($props) ? $props : []));
        if ($sobrando !== []) {
            return self::resposta(200, self::ok($id, self::resultado(['erro' => 'Argumentos desconhecidos: ' . implode(', ', $sobrando) . '.'], true)));
        }
        // Tipo, enum e faixa conforme o schema. Inteiro em texto só com dígitos é aceito e convertido.
        foreach ($args as $k => $v) {
            $p = $props[$k];
            if (($p['type'] ?? '') === 'integer' && is_string($v) && preg_match('/^-?\d+$/', $v)) {
                $v = $args[$k] = (int) $v;
            }
            $valido = match ($p['type'] ?? null) {
                'string' => is_string($v),
                'integer' => is_int($v) && $v >= ($p['minimum'] ?? PHP_INT_MIN) && $v <= ($p['maximum'] ?? PHP_INT_MAX),
                default => true,
            } && (!isset($p['enum']) || in_array($v, $p['enum'], true));
            if (!$valido) {
                return self::resposta(200, self::ok($id, self::resultado(['erro' => "Argumento {$k} inválido."], true)));
            }
        }

        Auditoria::$origem = $def['escopo'] === 'escrever' ? 'mcp' : null;
        try {
            $dados = ($def['executar'])($args, $ctx['usuario'], $ip);
            $res = self::resultado($dados, false);
        } catch (\PDOException $e) {
            error_log('mcp ' . $nome . ': ' . $e->getMessage());
            $res = self::resultado(['erro' => 'Erro interno ao executar a ferramenta.'], true);
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            $res = self::resultado(['erro' => $e->getMessage()], true);
        } catch (\Throwable $e) {
            error_log('mcp ' . $nome . ': ' . $e->getMessage());
            $res = self::resultado(['erro' => 'Erro interno ao executar a ferramenta.'], true);
        } finally {
            Auditoria::$origem = null;
        }

        return self::resposta(200, self::ok($id, $res));
    }

    /** @return list<array> */
    private static function listar(): array
    {
        $lista = [];
        foreach (self::ferramentas() as $nome => $def) {
            $lista[] = [
                'name' => $nome,
                'description' => $def['descricao'],
                'inputSchema' => $def['schema'],
                'annotations' => $def['anotacoes'],
            ];
        }

        return $lista;
    }

    private static function ferramentas(): array
    {
        return self::$ferramentas ??= require RAIZ . '/app/config/mcp_ferramentas.php';
    }

    private static function resultado(array $dados, bool $erro): array
    {
        $estruturado = array_is_list($dados) ? ['itens' => $dados] : $dados;

        return [
            'content' => [['type' => 'text', 'text' => json_encode($estruturado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]],
            'structuredContent' => $estruturado === [] ? new \stdClass() : $estruturado,
            'isError' => $erro,
        ];
    }

    // ponytail: confere e depois grava, não é atômico; uma rajada pode passar de 60 por mais ou menos
    // a concorrência. Basta para 3–5 usuários; se importar, linha contadora com UPDATE.
    private static function excedeuLimite(int $tokenId): bool
    {
        $st = db()->prepare('SELECT COUNT(*) FROM mcp_log WHERE token_id = ? AND criado_em > DATE_SUB(NOW(), INTERVAL 1 MINUTE)');
        $st->execute([$tokenId]);

        return (int) $st->fetchColumn() >= self::LIMITE_POR_MINUTO;
    }

    private static function log(array $ctx, string $metodo, ?string $ferramenta, array $r, ?string $versao, string $ip): void
    {
        $res = $r['corpo']['result'] ?? null; // ping devolve stdClass
        $ok = $r['status'] < 400 && !(is_array($res) && ($res['isError'] ?? false) === true);
        db()->prepare(
            'INSERT INTO mcp_log (token_id, usuario_id, metodo, ferramenta, ok, versao_protocolo, ip) VALUES (?,?,?,?,?,?,?)'
        )->execute([$ctx['token_id'], (int) $ctx['usuario']['id'], mb_substr($metodo, 0, 60), $ferramenta !== null ? mb_substr($ferramenta, 0, 60) : null, $ok ? 1 : 0, $versao, $ip !== '' ? $ip : null]);
    }

    private static function ok(mixed $id, mixed $resultado): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $resultado];
    }

    private static function erro(mixed $id, int $codigo, string $mensagem, ?array $dados = null): array
    {
        $e = ['code' => $codigo, 'message' => $mensagem];
        if ($dados !== null) {
            $e['data'] = $dados;
        }

        return ['jsonrpc' => '2.0', 'id' => $id, 'error' => $e];
    }

    private static function resposta(int $status, ?array $corpo, array $cabecalhos = []): array
    {
        return ['status' => $status, 'corpo' => $corpo, 'cabecalhos' => $cabecalhos];
    }
}
