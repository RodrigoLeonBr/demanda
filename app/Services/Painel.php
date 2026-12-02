<?php
declare(strict_types=1);

namespace Services;

/** Painel do Dia: uma consulta nas demandas abertas e visíveis, separada em memória. Nada é gravado. */
final class Painel
{
    public const LIMITE_PRIORIDADES = 5; // número inicial de itens visíveis (JS controla "mostrar mais")
    public const MSG_VAZIO = 'Nenhuma demanda em execução.';

    private const SEMANA = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
    private const SEMANA_LONGO = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado'];

    /** @return array<string,mixed> */
    public static function montar(array $usuario, string $hoje): array
    {
        $limites = Semaforo::limites();
        $linhas = [];
        $filtro = Demandas::filtroVisivel($usuario);
        if ($filtro !== null) {
            $st = db()->prepare(
                "SELECT d.id, d.titulo, d.status, d.prazo_status, d.prazo_data, d.proxima_acao,
                        d.prioridade, d.aguardando_cobrar_em, d.ultima_movimentacao_em,
                        b.nome AS bloco_nome, b.sigla AS bloco_sigla, b.paleta AS bloco_paleta,
                        u.nome AS responsavel_nome, p.nome AS aguardando_nome
                 FROM demanda d
                 INNER JOIN bloco b ON b.id = d.bloco_id
                 LEFT JOIN usuario u ON u.id = d.responsavel_id
                 LEFT JOIN pessoa_orgao p ON p.id = d.aguardando_pessoa_id
                 WHERE d.status NOT IN ('concluida', 'arquivada') AND {$filtro['sql']}
                 ORDER BY " . Semaforo::ORDEM_SQL
            );
            $st->execute($filtro['params']);
            $linhas = $st->fetchAll(\PDO::FETCH_ASSOC);
        }

        $prioridades = $proximos = $cobrancas = $travadas = [];
        $atrasadas = $vencem = 0;
        foreach ($linhas as $l) {
            $c = self::cartao($l, $hoje, $limites);
            $dias = $c['dias_prazo'];
            if ($dias !== null && $dias < 0) {
                $atrasadas++;
            }
            if ($dias !== null && $dias >= 0 && $dias <= $limites['atencao']) {
                $vencem++;
            }
            if ($l['status'] === 'em_execucao') {
                $prioridades[] = $c;
            } elseif ($dias !== null && $dias <= $limites['atencao']) {
                $proximos[] = $c;
            }
            $cobrar = $l['aguardando_cobrar_em'] !== null ? (string) $l['aguardando_cobrar_em'] : '';
            if ($l['status'] === 'aguardando_terceiros' && $cobrar !== '' && $cobrar <= $hoje) {
                $atraso = Semaforo::diasEntre($cobrar, $hoje);
                $demandaId = (int) $l['id'];
                $cobrancas[] = $c + [
                    'cobrar_em' => $cobrar,
                    'cobrar_dia' => substr($cobrar, 8, 2) . '/' . substr($cobrar, 5, 2),
                    'cobranca_rotulo' => $atraso === 0 ? 'Cobrar hoje' : 'Vencida ' . Semaforo::emDias($atraso),
                    'cobranca_classe' => $atraso === 0 ? 'sem-critico' : 'sem-atrasado',
                    'tipo' => 'Aguardando terceiros',
                    'cobrar_href' => '/demandas/' . $demandaId . '#cobranca',
                ];
            }
            if ($c['travada']) {
                $motivo = $c['proxima_acao'] === '' ? 'Sem primeiro passo há ' : 'Sem movimentação há ';
                $travadas[] = $c + ['motivo' => $motivo . Semaforo::emDias($c['dias_parada'])];
            }
        }
        if ($filtro !== null) {
            $stDel = db()->prepare(
                "SELECT del.demanda_id, d.titulo, u.nome AS para_usuario_nome, del.proxima_cobranca_em
                 FROM delegacao del
                 INNER JOIN demanda d ON d.id = del.demanda_id
                 INNER JOIN usuario u ON u.id = del.para_usuario_id
                 WHERE del.status_cobranca IN ('pendente', 'cobrada')
                   AND del.proxima_cobranca_em IS NOT NULL
                   AND del.proxima_cobranca_em <= ?
                   AND {$filtro['sql']}"
            );
            $stDel->execute(array_merge([$hoje], $filtro['params']));
            foreach ($stDel->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                $cobrar = (string) $row['proxima_cobranca_em'];
                $atraso = Semaforo::diasEntre($cobrar, $hoje);
                $cobrancas[] = [
                    'id' => (int) $row['demanda_id'],
                    'titulo' => (string) $row['titulo'],
                    'pessoa' => (string) $row['para_usuario_nome'],
                    'cobrar_em' => $cobrar,
                    'cobrar_dia' => substr($cobrar, 8, 2) . '/' . substr($cobrar, 5, 2),
                    'cobranca_rotulo' => $atraso === 0 ? 'Cobrar hoje' : 'Vencida ' . Semaforo::emDias($atraso),
                    'cobranca_classe' => $atraso === 0 ? 'sem-critico' : 'sem-atrasado',
                    'tipo' => 'Delegação',
                    'cobrar_href' => '/deleguei',
                ];
            }
        }
        usort($cobrancas, static fn (array $a, array $b): int => $a['cobrar_em'] <=> $b['cobrar_em']);
        usort($travadas, static fn (array $a, array $b): int => $b['dias_parada'] <=> $a['dias_parada']);

        // Subtarefas próximas: sempre buscadas
        $subtarefasProximas = [];
        if ($filtro !== null) {
            $stSub = db()->prepare(
                "SELECT s.id, s.descricao, s.prazo_data,
                        d.id AS demanda_id,
                        b.sigla AS bloco_sigla, b.paleta AS bloco_paleta
                 FROM subtarefa s
                 INNER JOIN demanda d ON d.id = s.demanda_id
                 INNER JOIN bloco b ON b.id = d.bloco_id
                 WHERE s.status IN ('pendente', 'em_andamento')
                   AND s.prazo_data IS NOT NULL
                   AND s.prazo_data <= DATE_ADD(?, INTERVAL ? DAY)
                   AND d.status NOT IN ('concluida', 'arquivada')
                   AND {$filtro['sql']}
                 ORDER BY s.prazo_data, s.id"
            );
            $stSub->execute(array_merge([$hoje, $limites['atencao']], $filtro['params']));
            foreach ($stSub->fetchAll(\PDO::FETCH_ASSOC) as $sub) {
                $prazo = (string) $sub['prazo_data'];
                $sem = Semaforo::nivel('definido', $prazo, $hoje, $limites);
                $data = new \DateTimeImmutable($prazo);
                $subtarefasProximas[] = [
                    'id' => (int) $sub['id'],
                    'descricao' => (string) $sub['descricao'],
                    'demanda_id' => (int) $sub['demanda_id'],
                    'bloco_classe' => Blocos::classePaleta($sub['bloco_paleta']),
                    'bloco' => trim((string) $sub['bloco_sigla']),
                    'dia_semana' => self::SEMANA[(int) $data->format('w')],
                    'dia' => $data->format('d/m'),
                    'prazo_classe' => $sem['classe'],
                    'prazo_marca' => $sem['marca'] !== '' ? $sem['marca'] : $sem['rotulo'],
                ];
            }
        }
        // Demais: só quando proximos < LIMITE
        $demais = [];
        if ($filtro !== null && count($proximos) < self::LIMITE_PRIORIDADES) {
            $stDemais = db()->prepare(
                "SELECT d.id, d.titulo, d.status, d.prazo_status, d.prazo_data, d.proxima_acao,
                        d.prioridade, d.aguardando_cobrar_em, d.ultima_movimentacao_em,
                        b.nome AS bloco_nome, b.sigla AS bloco_sigla, b.paleta AS bloco_paleta,
                        u.nome AS responsavel_nome, p.nome AS aguardando_nome
                 FROM demanda d
                 INNER JOIN bloco b ON b.id = d.bloco_id
                 LEFT JOIN usuario u ON u.id = d.responsavel_id
                 LEFT JOIN pessoa_orgao p ON p.id = d.aguardando_pessoa_id
                 WHERE d.status NOT IN ('concluida', 'arquivada', 'em_execucao')
                   AND NOT (d.prazo_status = 'definido' AND d.prazo_data IS NOT NULL
                            AND d.prazo_data <= DATE_ADD(?, INTERVAL ? DAY))
                   AND {$filtro['sql']}
                 ORDER BY CASE WHEN d.prazo_status = 'definido' AND d.prazo_data IS NOT NULL THEN 0 ELSE 1 END,
                          d.prazo_data, d.id
                 LIMIT 10"
            );
            $stDemais->execute(array_merge([$hoje, $limites['atencao']], $filtro['params']));
            foreach ($stDemais->fetchAll(\PDO::FETCH_ASSOC) as $l) {
                $demais[] = self::cartao($l, $hoje, $limites);
            }
        }

        // Aplica ordem manual do drag do usuário para hoje
        $ordemSalva = self::ordemSalva((int) $usuario['id'], $hoje);
        if ($ordemSalva !== []) {
            usort($prioridades, static function (array $a, array $b) use ($ordemSalva): int {
                $posA = $ordemSalva[$a['id']] ?? PHP_INT_MAX;
                $posB = $ordemSalva[$b['id']] ?? PHP_INT_MAX;
                return $posA <=> $posB;
            });
        }

        $dataHoje = new \DateTimeImmutable($hoje);

        return [
            'data_rotulo' => self::SEMANA_LONGO[(int) $dataHoje->format('w')] . ', ' . $dataHoje->format('d/m/Y'),
            'vencem_ate' => $dataHoje->modify('+' . $limites['atencao'] . ' days')->format('d/m'),
            'travadas_titulo' => 'Travadas há mais de ' . Semaforo::emDias($limites['travada']),
            'contadores' => [
                'atrasadas' => $atrasadas,
                'vencem' => $vencem,
                'cobrancas' => count($cobrancas),
                'travadas' => count($travadas),
            ],
            'prioridades' => $prioridades,
            'proximos' => $proximos,
            'subtarefas_proximas' => $subtarefasProximas,
            'demais' => $demais,
            'cobrancas' => $cobrancas,
            'travadas' => $travadas,
        ];
    }

    /**
     * @param array<string,mixed> $l
     * @param array{atencao:int,critico:int,travada:int} $limites
     * @return array<string,mixed>
     */
    private static function cartao(array $l, string $hoje, array $limites): array
    {
        $prazoData = $l['prazo_data'] !== null ? (string) $l['prazo_data'] : null;
        $sem = Semaforo::nivel((string) $l['prazo_status'], $prazoData, $hoje, $limites);
        $parada = Semaforo::diasEntre((string) $l['ultima_movimentacao_em'], $hoje);
        $sigla = trim((string) ($l['bloco_sigla'] ?? ''));
        $data = $prazoData !== null ? new \DateTimeImmutable($prazoData) : null;

        return [
            'id' => (int) $l['id'],
            'titulo' => (string) $l['titulo'],
            'status' => (string) $l['status'],
            'bloco' => $sigla !== '' ? $sigla : (string) $l['bloco_nome'],
            'bloco_classe' => Blocos::classePaleta($l['bloco_paleta']),
            'prazo_rotulo' => $sem['rotulo'],
            'prazo_marca' => $sem['marca'] !== '' ? $sem['marca'] : $sem['rotulo'],
            'prazo_classe' => $sem['classe'],
            'dias_prazo' => $sem['dias'],
            'dia_semana' => $data !== null ? self::SEMANA[(int) $data->format('w')] : '',
            'dia' => $data !== null ? $data->format('d/m') : '',
            'proxima_acao' => trim((string) ($l['proxima_acao'] ?? '')),
            'responsavel' => (string) ($l['responsavel_nome'] ?? ''),
            'parada' => Semaforo::parada($parada),
            'dias_parada' => $parada,
            'travada' => Semaforo::travada((string) $l['status'], $parada, $limites['travada']),
            'pessoa' => (string) ($l['aguardando_nome'] ?? ''),
            'prioridade' => (string) ($l['prioridade'] ?? ''),
        ];
    }

    public static function salvarOrdem(int $usuarioId, array $ids, string $hoje): void
    {
        $pdo = db();
        $pdo->prepare('DELETE FROM painel_ordenacao WHERE usuario_id = ? AND data_ref = ?')
            ->execute([$usuarioId, $hoje]);
        $st = $pdo->prepare('INSERT INTO painel_ordenacao (usuario_id, demanda_id, posicao, data_ref) VALUES (?,?,?,?)');
        foreach (array_values($ids) as $pos => $id) {
            $st->execute([$usuarioId, (int) $id, $pos, $hoje]);
        }
    }

    /** @return array<int,int> demanda_id => posicao */
    private static function ordemSalva(int $usuarioId, string $hoje): array
    {
        $st = db()->prepare('SELECT demanda_id, posicao FROM painel_ordenacao WHERE usuario_id = ? AND data_ref = ?');
        $st->execute([$usuarioId, $hoje]);
        return array_map('intval', $st->fetchAll(\PDO::FETCH_KEY_PAIR));
    }
}