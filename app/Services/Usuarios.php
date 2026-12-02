<?php
declare(strict_types=1);

namespace Services;

final class Usuarios
{
    public const MSG_CONSULTA_NAO_EDITA = 'Consulta não edita.';
    public const AVISO_DELEGACOES = 'Há delegações abertas para reatribuir.';
    public const ROTULOS_PAPEL = ['diretor' => 'Diretor', 'servidor' => 'Servidor', 'consulta' => 'Consulta'];

    /** @return list<array{id:int|string,nome:string}> */
    public static function ativos(): array
    {
        return db()->query('SELECT id, nome FROM usuario WHERE ativo = 1 ORDER BY nome')->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * @param array{nome?:string,email?:string,papel?:string,ativo?:int,matriz?:array<int,string>} $entrada
     * @return array{id:int,link:string}
     */
    public static function criar(array $entrada, int $autorId, string $ip): array
    {
        $nome = trim((string) ($entrada['nome'] ?? ''));
        $email = mb_strtolower(trim((string) ($entrada['email'] ?? '')));
        if ($nome === '' || $email === '') {
            throw new \InvalidArgumentException('Nome e e-mail são obrigatórios.');
        }
        if (!str_ends_with($email, '@saudeamericana.com.br')) {
            throw new \InvalidArgumentException(Auth::MSG_DOMINIO);
        }

        $senhaTemp = bin2hex(random_bytes(24));
        $senhaHash = password_hash($senhaTemp, PASSWORD_ARGON2ID);
        db()->prepare('INSERT INTO usuario (nome, email, senha_hash, papel, ativo) VALUES (?,?,?,?,1)')
            ->execute([$nome, $email, $senhaHash, 'servidor']);
        $id = (int) db()->lastInsertId();

        Auditoria::registrar('usuario', $id, 'email', null, $email, $autorId, $ip);
        $link = Redefinicao::pedir($email, $ip, $autorId);

        return ['id' => $id, 'link' => $link];
    }

    /** @param array{nome?:string,email?:string,papel?:string,ativo?:int|string,matriz?:array<int,string>} $entrada
     *  @return array{aviso:?string}
     */
    public static function atualizar(int $id, array $entrada, int $autorId, string $ip): array
    {
        $st = db()->prepare('SELECT * FROM usuario WHERE id = ?');
        $st->execute([$id]);
        $atual = $st->fetch();
        if ($atual === false) {
            throw new \InvalidArgumentException('Usuário não encontrado.');
        }

        $aviso = null;
        $updates = [];
        $params = [];

        $papelPrevisto = (string) $atual['papel'];
        if (array_key_exists('papel', $entrada)) {
            $papelPedido = (string) $entrada['papel'];
            if (in_array($papelPedido, ['diretor', 'servidor', 'consulta'], true)) {
                $papelPrevisto = $papelPedido;
            }
        }
        if ($papelPrevisto !== 'diretor' && isset($entrada['matriz']) && is_array($entrada['matriz'])) {
            self::recusarEdicaoDeConsulta($entrada['matriz'], $papelPrevisto);
        }

        if (array_key_exists('nome', $entrada)) {
            $nome = trim((string) $entrada['nome']);
            if ($nome !== '' && $nome !== $atual['nome']) {
                $updates[] = 'nome = ?';
                $params[] = $nome;
                Auditoria::registrar('usuario', $id, 'nome', (string) $atual['nome'], $nome, $autorId, $ip);
            }
        }

        if (array_key_exists('email', $entrada)) {
            $email = mb_strtolower(trim((string) $entrada['email']));
            if (!str_ends_with($email, '@saudeamericana.com.br')) {
                throw new \InvalidArgumentException(Auth::MSG_DOMINIO);
            }
            if ($email !== $atual['email']) {
                $updates[] = 'email = ?';
                $params[] = $email;
                Auditoria::registrar('usuario', $id, 'email', (string) $atual['email'], $email, $autorId, $ip);
            }
        }

        $papelNovo = $atual['papel'];
        if (array_key_exists('papel', $entrada)) {
            $papel = (string) $entrada['papel'];
            if (in_array($papel, ['diretor', 'servidor', 'consulta'], true) && $papel !== $atual['papel']) {
                $papelNovo = $papel;
                $updates[] = 'papel = ?';
                $params[] = $papel;
                Auditoria::registrar('usuario', $id, 'papel', (string) $atual['papel'], $papel, $autorId, $ip);
            }
        }

        if (array_key_exists('ativo', $entrada)) {
            $ativo = (int) $entrada['ativo'];
            $ativoAtual = (int) $atual['ativo'];
            if ($ativo !== $ativoAtual) {
                if ($ativo === 0) {
                    $abertas = self::delegacoesAbertas($id);
                    if ($abertas !== []) {
                        $titulos = array_map(
                            static fn (array $linha): string => (string) $linha['titulo'],
                            $abertas
                        );
                        $aviso = self::AVISO_DELEGACOES . ' ' . implode(', ', $titulos);
                    }
                }
                $updates[] = 'ativo = ?';
                $params[] = $ativo;
                Auditoria::registrar(
                    'usuario',
                    $id,
                    'ativo',
                    (string) $ativoAtual,
                    (string) $ativo,
                    $autorId,
                    $ip
                );
            }
        }

        if ($updates !== []) {
            $params[] = $id;
            db()->prepare('UPDATE usuario SET ' . implode(', ', $updates) . ' WHERE id = ?')->execute($params);
        }

        if ($papelNovo !== 'diretor' && isset($entrada['matriz']) && is_array($entrada['matriz'])) {
            self::sincronizarMatriz($id, $entrada['matriz'], $papelNovo);
        }

        return ['aviso' => $aviso];
    }

    /** @return list<array{id:int|string,titulo:string,prazo_retorno:string}> */
    public static function delegacoesAbertas(int $id): array
    {
        $st = db()->prepare(
            "SELECT dg.id, dm.titulo, dg.prazo_retorno
             FROM delegacao dg
             INNER JOIN demanda dm ON dm.id = dg.demanda_id
             WHERE dg.para_usuario_id = ? AND dg.status_cobranca IN ('pendente','cobrada')
             ORDER BY dg.prazo_retorno"
        );
        $st->execute([$id]);

        return $st->fetchAll(\PDO::FETCH_ASSOC);
    }

    /** @param array<int|string,mixed> $matriz */
    private static function recusarEdicaoDeConsulta(array $matriz, string $papel): void
    {
        if ($papel !== 'consulta') {
            return;
        }
        foreach ($matriz as $nivel) {
            if ((string) $nivel === 'edicao') {
                throw new \InvalidArgumentException(self::MSG_CONSULTA_NAO_EDITA);
            }
        }
    }

    /** @param array<int,string> $matriz */
    private static function sincronizarMatriz(int $usuarioId, array $matriz, string $papel): void
    {
        $blocos = db()->query(
            "SELECT id FROM bloco WHERE ativo = 1 AND nome <> 'A classificar' ORDER BY ordem, nome"
        )->fetchAll(\PDO::FETCH_COLUMN);

        self::recusarEdicaoDeConsulta($matriz, $papel);

        foreach ($blocos as $blocoId) {
            $blocoId = (int) $blocoId;
            $nivel = (string) ($matriz[$blocoId] ?? $matriz[(string) $blocoId] ?? 'nenhum');
            if ($nivel === 'nenhum' || $nivel === '') {
                db()->prepare('DELETE FROM usuario_bloco WHERE usuario_id = ? AND bloco_id = ?')
                    ->execute([$usuarioId, $blocoId]);
                continue;
            }
            if (!in_array($nivel, ['leitura', 'edicao'], true)) {
                continue;
            }
            db()->prepare(
                'INSERT INTO usuario_bloco (usuario_id, bloco_id, nivel) VALUES (?,?,?)
                 ON DUPLICATE KEY UPDATE nivel = VALUES(nivel)'
            )->execute([$usuarioId, $blocoId, $nivel]);
        }
    }

    /** @return list<array<string,mixed>> */
    public static function listar(): array
    {
        $st = db()->query('SELECT id, nome, email, papel, ultimo_acesso, ativo FROM usuario ORDER BY nome');

        return $st->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public static function porId(int $id): ?array
    {
        $st = db()->prepare('SELECT * FROM usuario WHERE id = ?');
        $st->execute([$id]);
        $linha = $st->fetch();

        return $linha === false ? null : $linha;
    }

    /** @return array<int,string> */
    public static function matrizDo(int $usuarioId): array
    {
        $st = db()->prepare('SELECT bloco_id, nivel FROM usuario_bloco WHERE usuario_id = ?');
        $st->execute([$usuarioId]);
        $out = [];
        foreach ($st->fetchAll() as $linha) {
            $out[(int) $linha['bloco_id']] = (string) $linha['nivel'];
        }

        return $out;
    }

    /** @return list<array<string,mixed>> */
    public static function blocosParaMatriz(): array
    {
        $st = db()->query(
            "SELECT id, nome FROM bloco WHERE ativo = 1 AND nome <> 'A classificar' ORDER BY ordem, nome"
        );

        return $st->fetchAll();
    }

    public static function formatarUltimoAcesso(?string $valor): string
    {
        if ($valor === null || $valor === '') {
            return 'nunca';
        }
        $ts = strtotime($valor);
        if ($ts === false) {
            return 'nunca';
        }

        return date('d/m/Y H:i', $ts);
    }
}