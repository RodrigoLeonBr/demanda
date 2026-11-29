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