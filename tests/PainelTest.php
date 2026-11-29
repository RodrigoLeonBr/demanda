<?php
declare(strict_types=1);

/** Data Y-m-d a $dias de hoje (negativo = passado). */
function hojeMais(int $dias): string
{
    return (new DateTimeImmutable(Services\Semaforo::hoje()))->modify(sprintf('%+d days', $dias))->format('Y-m-d');
}

function test_us024_niveis(): void
{
    $hoje = '2026-12-10';
    $casos = [
        ['2026-12-18', 'neutro', 'sem-neutro', '18/12/2026'],
        ['2026-12-17', 'atencao', 'sem-atencao', 'D-7 · 17/12'],
        ['2026-12-14', 'atencao', 'sem-atencao', 'D-4 · 14/12'],
        ['2026-12-13', 'critico', 'sem-critico', 'D-3 · 13/12'],
        ['2026-12-10', 'critico', 'sem-critico', 'Hoje'],
        ['2026-12-09', 'atrasado', 'sem-atrasado', 'Atrasada 1 dia'],
        ['2026-12-07', 'atrasado', 'sem-atrasado', 'Atrasada 3 dias'],
    ];
    foreach ($casos as [$data, $nivel, $classe, $rotulo]) {
        $s = Services\Semaforo::nivel('definido', $data, $hoje);
        igual([$nivel, $classe, $rotulo], [$s['nivel'], $s['classe'], $s['rotulo']], $data);
    }
    igual(-1, Services\Semaforo::nivel('definido', '2026-12-09', $hoje)['dias']);
    igual('D-3', Services\Semaforo::nivel('definido', '2026-12-13', $hoje)['marca']);
    igual('', Services\Semaforo::nivel('definido', '2026-12-18', $hoje)['marca']);
    $sem = Services\Semaforo::nivel('sem_prazo', null, $hoje);
    igual(['neutro', 'sem-sem-prazo', 'Sem prazo', null], [$sem['nivel'], $sem['classe'], $sem['rotulo'], $sem['dias']]);
    igual('A definir', Services\Semaforo::nivel('a_definir', null, $hoje)['rotulo']);
    igual(-3, Services\Semaforo::diasEntre('2026-12-10 23:59:00', '2026-12-07'));
    igual('1 dia', Services\Semaforo::emDias(1));
}

function test_us024_limite_vem_da_configuracao(): void
{
    igual(['atencao' => 7, 'critico' => 3, 'travada' => 3], Services\Semaforo::limites());
    db()->prepare('UPDATE configuracao SET valor = ? WHERE chave = ?')->execute(['10', 'dias_prazo_atencao']);
    $limites = Services\Semaforo::limites();
    igual(10, $limites['atencao']);
    igual('atencao', Services\Semaforo::nivel('definido', '2026-12-19', '2026-12-10', $limites)['nivel']);
}

/** Demanda de teste com prazo a $prazo dias de hoje (null = sem prazo) e parada há $parada dias. */
function demandaS3(int $blocoId, string $status, ?int $prazo, int $parada = 0, array $extra = []): int
{
    $campos = array_merge([
        'titulo' => 'S3 ' . $status . ' ' . ($prazo ?? 'sem'),
        'bloco_id' => $blocoId,
        'canal_origem' => 'interno',
        'status' => $status,
        'prazo_status' => $prazo === null ? 'sem_prazo' : 'definido',
        'prazo_data' => $prazo === null ? null : hojeMais($prazo),
        'proxima_acao' => 'Passo de 20 min',
        'ultima_movimentacao_em' => hojeMais(-$parada) . ' 08:00:00',
    ], $extra);
    // ponytail: os nomes de coluna vêm só do próprio teste.
    $sql = 'INSERT INTO demanda (' . implode(', ', array_keys($campos)) . ') VALUES ('
        . implode(',', array_fill(0, count($campos), '?')) . ')';
    db()->prepare($sql)->execute(array_values($campos));

    return (int) db()->lastInsertId();
}

function diretorS3(string $email): array
{
    return ['id' => criarUsuario($email, 'diretor'), 'papel' => 'diretor'];
}

function diasParadaS3(int $demandaId): int
{
    $st = db()->prepare('SELECT ultima_movimentacao_em FROM demanda WHERE id = ?');
    $st->execute([$demandaId]);

    return Services\Semaforo::diasEntre((string) $st->fetchColumn(), Services\Semaforo::hoje());
}

function test_us025_contador_reinicia_com_movimentacao(): void
{
    $dir = diretorS3('us025@s3.saudeamericana.com.br');
    $id = demandaS3(criarBloco('US025'), 'triagem', null, 7);
    igual(7, diasParadaS3($id));
    igual('7 dias sem movimentação', Services\Semaforo::parada(7));
    Services\Demandas::atualizar($id, ['titulo' => 'US025 movida'], $dir, '127.0.0.1');
    igual(0, diasParadaS3($id));
    igual('movimentada hoje', Services\Semaforo::parada(0));
    igual('1 dia sem movimentação', Services\Semaforo::parada(1));
}

function test_us025_subtarefa_reinicia_contador(): void
{
    $dir = diretorS3('us025sub@s3.saudeamericana.com.br');
    $id = demandaS3(criarBloco('US025 sub'), 'em_execucao', 10, 5);
    $sub = Services\Subtarefas::adicionar($id, ['descricao' => 'Ler o ofício'], $dir, '127.0.0.1');
    igual(0, diasParadaS3($id));
    db()->prepare('UPDATE demanda SET ultima_movimentacao_em = ? WHERE id = ?')->execute([hojeMais(-5) . ' 08:00:00', $id]);
    Services\Subtarefas::concluir($sub, $dir, '127.0.0.1');
    igual(0, diasParadaS3($id));
    $st = db()->prepare("SELECT COUNT(*) FROM movimentacao WHERE entidade = 'subtarefa' AND entidade_id = ?");
    $st->execute([$sub]);
    igual(2, (int) $st->fetchColumn());
}

function test_us025_destaque_acima_do_limite(): void
{
    confere(Services\Semaforo::travada('triagem', 4, 3), 'triagem há 4 dias trava');
    confere(!Services\Semaforo::travada('triagem', 3, 3), 'no limite ainda não trava');
    confere(!Services\Semaforo::travada('aguardando_terceiros', 10, 3), 'aguardando não trava');
    confere(!Services\Semaforo::travada('concluida', 10, 3), 'concluída não trava');
}

function test_us026_ordem_atrasada_hoje_d3_d7_resto(): void
{
    $dir = diretorS3('us026@s3.saudeamericana.com.br');
    $bloco = criarBloco('US026');
    $resto = demandaS3($bloco, 'triagem', null);
    $d7 = demandaS3($bloco, 'em_execucao', 7);
    $atrasada = demandaS3($bloco, 'entrada', -2);
    $longe = demandaS3($bloco, 'em_execucao', 20);
    $hoje = demandaS3($bloco, 'em_revisao', 0);
    $d3 = demandaS3($bloco, 'em_execucao', 3);
    $ids = array_map(static fn (array $l): int => (int) $l['id'], Services\Demandas::listar($dir, []));
    igual([$atrasada, $hoje, $d3, $d7, $longe, $resto], $ids);
}