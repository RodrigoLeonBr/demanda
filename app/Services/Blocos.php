<?php
declare(strict_types=1);

namespace Services;

final class Blocos
{
    public const MSG_EXCLUIR_DEMANDAS = 'Este bloco tem demandas. Desative em vez de excluir.';
    public const MSG_DESATIVAR_ABERTAS = 'Este bloco tem demandas abertas e não pode ser desativado.';

    /** Classe de cor do bloco: bloco-1..12; qualquer outro valor vira bloco-0 (neutro). */
    public static function classePaleta(mixed $paleta): string
    {
        $n = (int) $paleta;

        return $n >= 1 && $n <= 12 ? 'bloco-' . $n : 'bloco-0';
    }

    /** @param array{nome?:string,sigla?:string,descricao?:string,paleta?:int,ativo?:int} $entrada */
    public static function salvar(int $id, array $entrada, int $autorId, string $ip): ?string
    {
        $st = db()->prepare('SELECT * FROM bloco WHERE id = ?');
        $st->execute([$id]);
        $atual = $st->fetch();
        if ($atual === false) {
            return 'Bloco não encontrado.';
        }

        if (array_key_exists('ativo', $entrada)) {
            $ativoNovo = (int) $entrada['ativo'];
            $ativoAtual = (int) $atual['ativo'];
            if ($ativoNovo === 0 && $ativoNovo !== $ativoAtual && self::temDemandasAbertas($id)) {
                return self::MSG_DESATIVAR_ABERTAS;
            }
        }

        $updates = [];
        $params = [];

        if (array_key_exists('nome', $entrada)) {
            $nome = trim((string) $entrada['nome']);
            if ($nome !== '' && $nome !== (string) $atual['nome']) {
                $updates[] = 'nome = ?';
                $params[] = $nome;
                Auditoria::registrar('bloco', $id, 'nome', (string) $atual['nome'], $nome, $autorId, $ip);
            }
        }

        if (array_key_exists('sigla', $entrada)) {
            $sigla = trim((string) $entrada['sigla']);
            if ($sigla !== '' && $sigla !== (string) ($atual['sigla'] ?? '')) {
                $updates[] = 'sigla = ?';
                $params[] = $sigla;
                Auditoria::registrar(
                    'bloco',
                    $id,
                    'sigla',
                    (string) ($atual['sigla'] ?? ''),
                    $sigla,
                    $autorId,
                    $ip
                );
            }
        }

        if (array_key_exists('descricao', $entrada)) {
            $descricao = trim((string) $entrada['descricao']);
            $descAtual = $atual['descricao'] !== null ? (string) $atual['descricao'] : '';
            if ($descricao !== $descAtual) {
                $updates[] = 'descricao = ?';
                $params[] = $descricao !== '' ? $descricao : null;
                Auditoria::registrar('bloco', $id, 'descricao', $descAtual !== '' ? $descAtual : null, $descricao !== '' ? $descricao : null, $autorId, $ip);
            }
        }

        if (array_key_exists('paleta', $entrada)) {
            $paleta = (int) $entrada['paleta'];
            if ($paleta >= 1 && $paleta <= 12) {
                $paletaAtual = $atual['paleta'] !== null ? (int) $atual['paleta'] : null;
                if ($paletaAtual !== $paleta) {
                    $updates[] = 'paleta = ?';
                    $params[] = $paleta;
                    Auditoria::registrar(
                        'bloco',
                        $id,
                        'paleta',
                        $paletaAtual !== null ? (string) $paletaAtual : null,
                        (string) $paleta,
                        $autorId,
                        $ip
                    );
                }
            }
        }

        if (array_key_exists('ativo', $entrada)) {
            $ativo = (int) $entrada['ativo'];
            $ativoAtual = (int) $atual['ativo'];
            if ($ativo !== $ativoAtual && ($ativo === 0 || $ativo === 1)) {
                $updates[] = 'ativo = ?';
                $params[] = $ativo;
                Auditoria::registrar('bloco', $id, 'ativo', (string) $ativoAtual, (string) $ativo, $autorId, $ip);
            }
        }

        if ($updates !== []) {
            $params[] = $id;
            db()->prepare('UPDATE bloco SET ' . implode(', ', $updates) . ' WHERE id = ?')->execute($params);
        }

        return null;
    }

    public static function excluir(int $id): ?string
    {
        $st = db()->prepare('SELECT nome FROM bloco WHERE id = ?');
        $st->execute([$id]);
        $nome = $st->fetchColumn();
        if ($nome === false) {
            return 'Bloco não encontrado.';
        }
        if ($nome === 'A classificar') {
            return 'O bloco "A classificar" é do sistema e não pode ser excluído.';
        }

        $n = db()->prepare('SELECT COUNT(*) FROM demanda WHERE bloco_id = ?');
        $n->execute([$id]);
        if ((int) $n->fetchColumn() > 0) {
            return self::MSG_EXCLUIR_DEMANDAS;
        }

        db()->prepare('DELETE FROM bloco WHERE id = ?')->execute([$id]);

        return null;
    }

    public static function confirmarLista(int $autorId): void
    {
        $agora = date('Y-m-d H:i:s');
        db()->prepare(
            'INSERT INTO configuracao (chave, valor, tipo) VALUES (?,?,?)
             ON DUPLICATE KEY UPDATE valor = VALUES(valor), tipo = VALUES(tipo)'
        )->execute(['blocos_confirmados_em', $agora, 'texto']);

        Auditoria::registrar('configuracao', 0, 'blocos_confirmados_em', null, $agora, $autorId, '');
    }

    /** @return list<array<string,mixed>> */
    public static function comIndicadores(array $usuario): array
    {
        $blocos = self::listarPara($usuario);
        if ($blocos === []) {
            return [];
        }

        $porBloco = [];
        foreach ($blocos as $bloco) {
            $id = (int) $bloco['id'];
            $porBloco[$id] = [
                'abertas' => 0,
                'atrasadas' => 0,
                'travadas' => 0,
                'esforco' => 0,
            ];
        }

        $filtro = Demandas::filtroVisivel($usuario);
        if ($filtro === null) {
            foreach ($blocos as &$bloco) {
                $ind = $porBloco[(int) $bloco['id']];
                $bloco['abertas'] = $ind['abertas'];
                $bloco['atrasadas'] = $ind['atrasadas'];
                $bloco['travadas'] = $ind['travadas'];
                $bloco['esforco'] = $ind['esforco'];
            }
            unset($bloco);

            return $blocos;
        }

        $hoje = Semaforo::hoje();
        $limiteTravada = Semaforo::limites()['travada'];

        $st = db()->prepare(
            'SELECT d.bloco_id, d.status, d.prazo_status, d.prazo_data, d.ultima_movimentacao_em
             FROM demanda d WHERE ' . $filtro['sql']
        );
        $st->execute($filtro['params']);
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $blocoId = (int) $linha['bloco_id'];
            if (!isset($porBloco[$blocoId])) {
                continue;
            }
            $status = (string) $linha['status'];
            if ($status === 'concluida' || $status === 'arquivada') {
                continue;
            }
            ++$porBloco[$blocoId]['abertas'];
            if (
                (string) $linha['prazo_status'] === 'definido'
                && $linha['prazo_data'] !== null
                && (string) $linha['prazo_data'] < $hoje
            ) {
                ++$porBloco[$blocoId]['atrasadas'];
            }
            $dias = Semaforo::diasEntre((string) $linha['ultima_movimentacao_em'], $hoje);
            if (Semaforo::travada($status, $dias, $limiteTravada)) {
                ++$porBloco[$blocoId]['travadas'];
            }
        }

        $st = db()->prepare(
            'SELECT d.bloco_id, COALESCE(SUM(s.esforco_min), 0) AS total
             FROM subtarefa s
             INNER JOIN demanda d ON d.id = s.demanda_id
             WHERE s.status IN (\'pendente\', \'em_andamento\')
               AND d.status NOT IN (\'concluida\', \'arquivada\')
               AND ' . $filtro['sql'] . '
             GROUP BY d.bloco_id'
        );
        $st->execute($filtro['params']);
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $blocoId = (int) $linha['bloco_id'];
            if (isset($porBloco[$blocoId])) {
                $porBloco[$blocoId]['esforco'] = (int) $linha['total'];
            }
        }

        foreach ($blocos as &$bloco) {
            $ind = $porBloco[(int) $bloco['id']];
            $bloco['abertas'] = $ind['abertas'];
            $bloco['atrasadas'] = $ind['atrasadas'];
            $bloco['travadas'] = $ind['travadas'];
            $bloco['esforco'] = $ind['esforco'];
        }
        unset($bloco);

        return $blocos;
    }

    /** @return list<array<string,mixed>> */
    public static function listarPara(array $usuario): array
    {
        if (($usuario['papel'] ?? '') === 'diretor') {
            $st = db()->query('SELECT id, nome, sigla, paleta, ativo, ordem FROM bloco ORDER BY ordem, id');

            return $st->fetchAll();
        }

        $ids = Acesso::blocosVisiveis($usuario);
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $st = db()->prepare(
            "SELECT id, nome, sigla, paleta, ativo, ordem FROM bloco WHERE id IN ({$placeholders}) ORDER BY ordem, id"
        );
        $st->execute($ids);

        return $st->fetchAll();
    }

    public static function confirmadoEmFormatado(): ?string
    {
        $st = db()->prepare("SELECT valor FROM configuracao WHERE chave = 'blocos_confirmados_em'");
        $st->execute();
        $valor = $st->fetchColumn();
        if ($valor === false || $valor === '') {
            return null;
        }
        $ts = strtotime((string) $valor);
        if ($ts === false) {
            return null;
        }

        return date('d/m/Y', $ts);
    }

    public static function criar(string $nome, int $autorId, string $ip): int
    {
        $nome = trim($nome);
        if ($nome === '') {
            throw new \InvalidArgumentException('Nome é obrigatório.');
        }

        $sigla = mb_substr($nome, 0, 12);
        $ordem = (int) db()->query('SELECT COALESCE(MAX(ordem), 0) + 1 FROM bloco')->fetchColumn();

        db()->prepare('INSERT INTO bloco (nome, sigla, paleta, ordem, ativo) VALUES (?,?,?,?,1)')
            ->execute([$nome, $sigla, 1, $ordem]);
        $id = (int) db()->lastInsertId();

        Auditoria::registrar('bloco', $id, 'nome', null, $nome, $autorId, $ip);

        return $id;
    }

    private static function temDemandasAbertas(int $blocoId): bool
    {
        $st = db()->prepare(
            "SELECT COUNT(*) FROM demanda WHERE bloco_id = ? AND status NOT IN ('concluida','arquivada')"
        );
        $st->execute([$blocoId]);

        return (int) $st->fetchColumn() > 0;
    }
}