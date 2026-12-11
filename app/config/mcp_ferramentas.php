<?php
declare(strict_types=1);

// Ferramentas MCP. Cada uma: descricao, escopo (ler|escrever), schema (JSON Schema), anotacoes, executar(args, usuario, ip): array.
// Regra de negócio só nos Services; aqui só se traduz argumento → chamada.

use Services\Semaforo;

$dataBr = static fn (?string $iso): ?string => ($iso === null || $iso === '') ? null
    : substr($iso, 8, 2) . '/' . substr($iso, 5, 2) . '/' . substr($iso, 0, 4) . (strlen($iso) > 10 ? ' ' . substr($iso, 11, 5) : '');

$objeto = static fn (array $props, array $obrig = []): array => [
    'type' => 'object',
    'properties' => $props === [] ? new stdClass() : $props,
    'required' => $obrig,
];

$leitura = ['readOnlyHint' => true];
$sensivel = ['destructiveHint' => true];
$escrita = ['readOnlyHint' => false, 'destructiveHint' => false];

// Datas das delegações em dd/mm/aaaa.
$delegacoesBr = static fn (array $lista): array => array_map(static function (array $d) use ($dataBr): array {
    foreach (['prazo_retorno', 'proxima_cobranca_em'] as $k) {
        if (array_key_exists($k, $d)) {
            $d[$k] = $dataBr($d[$k]);
        }
    }

    return $d;
}, $lista);

$resumo = static function (array $d) use ($dataBr): array {
    $sem = Semaforo::nivel((string) $d['prazo_status'], $d['prazo_data'] !== null ? (string) $d['prazo_data'] : null, Semaforo::hoje(), Semaforo::limites());

    return [
        'id' => (int) $d['id'],
        'titulo' => (string) $d['titulo'],
        'status' => (string) $d['status'],
        'bloco_id' => (int) $d['bloco_id'],
        'prazo' => $sem['rotulo'],
        'semaforo' => $sem['nivel'],
        'prazo_data' => $dataBr($d['prazo_data'] ?? null),
        'proxima_acao' => $d['proxima_acao'] ?? null,
        'proxima_acao_data' => $dataBr($d['proxima_acao_data'] ?? null),
        'responsavel' => $d['responsavel_nome'] ?? null,
        'prioridade' => $d['prioridade'] ?? null,
    ];
};

return [
    'painel_do_dia' => [
        'descricao' => 'Painel do Dia: prioridades, próximos prazos, cobranças e travadas do usuário.',
        'escopo' => 'ler', 'anotacoes' => $leitura, 'schema' => $objeto([]),
        'executar' => static fn (array $a, array $u, string $ip): array => Services\Painel::montar($u, Semaforo::hoje()),
    ],
    'listar_demandas' => [
        'descricao' => 'Lista demandas visíveis, por urgência. aba: abertas|entrada|execucao|aguardando|travadas. q: texto no título, solicitante ou protocolo (mín. 3 caracteres). Até 50 itens.',
        'escopo' => 'ler', 'anotacoes' => $leitura,
        'schema' => $objeto([
            'aba' => ['type' => 'string', 'enum' => ['abertas', 'entrada', 'execucao', 'aguardando', 'travadas']],
            'q' => ['type' => 'string'],
        ]),
        'executar' => static fn (array $a, array $u, string $ip): array => array_map($resumo, array_slice(
            Services\Demandas::listar($u, ['aba' => (string) ($a['aba'] ?? 'abertas'), 'q' => (string) ($a['q'] ?? '')]),
            0,
            50
        )),
    ],
    'ver_demanda' => [
        'descricao' => 'Detalhe de uma demanda, com subtarefas e delegações.',
        'escopo' => 'ler', 'anotacoes' => $leitura,
        'schema' => $objeto(['id' => ['type' => 'integer']], ['id']),
        'executar' => static function (array $a, array $u, string $ip) use ($resumo, $dataBr, $delegacoesBr): array {
            $d = Services\Demandas::porId((int) $a['id'], $u, $ip);
            if ($d === null) {
                throw new InvalidArgumentException('Demanda não encontrada.');
            }

            return $resumo($d) + [
                'descricao' => $d['descricao'],
                'canal_origem' => $d['canal_origem'],
                'protocolo' => $d['protocolo'],
                'motivo_status' => $d['motivo_status'] ?? null,
                'subtarefas' => array_map(static fn (array $s): array => [
                    'id' => (int) $s['id'], 'descricao' => (string) $s['descricao'], 'status' => (string) $s['status'],
                    'responsavel' => $s['responsavel_nome'], 'prazo_data' => $dataBr($s['prazo_data']),
                ], Services\Subtarefas::daDemanda((int) $d['id'])),
                'delegacoes' => $delegacoesBr(Services\Delegacoes::listarDaDemanda((int) $d['id'], $u)),
            ];
        },
    ],
    'listar_blocos' => [
        'descricao' => 'Blocos visíveis (id, nome, sigla). Use para achar bloco_id.',
        'escopo' => 'ler', 'anotacoes' => $leitura, 'schema' => $objeto([]),
        'executar' => static fn (array $a, array $u, string $ip): array => array_map(
            static fn (array $b): array => ['id' => (int) $b['id'], 'nome' => (string) $b['nome'], 'sigla' => $b['sigla']],
            array_values(array_filter(Services\Blocos::listarPara($u), static fn (array $b): bool => (int) $b['ativo'] === 1))
        ),
    ],
    'listar_usuarios' => [
        'descricao' => 'Usuários ativos (id, nome). Use para responsável, subtarefa e delegação.',
        'escopo' => 'ler', 'anotacoes' => $leitura, 'schema' => $objeto([]),
        'executar' => static fn (array $a, array $u, string $ip): array => Services\Usuarios::ativos(),
    ],
    'sugerir_pessoa' => [
        'descricao' => 'Busca pessoa/órgão solicitante pelo nome (mín. 3 caracteres). Devolve id e nome.',
        'escopo' => 'ler', 'anotacoes' => $leitura,
        'schema' => $objeto(['nome' => ['type' => 'string']], ['nome']),
        'executar' => static fn (array $a, array $u, string $ip): array => Services\Pessoas::sugerir((string) $a['nome']),
    ],
    'listar_delegacoes' => [
        'descricao' => 'Delegações. tipo=deleguei (que eu passei) ou recebi (que me passaram).',
        'escopo' => 'ler', 'anotacoes' => $leitura,
        'schema' => $objeto(['tipo' => ['type' => 'string', 'enum' => ['deleguei', 'recebi']]], ['tipo']),
        'executar' => static fn (array $a, array $u, string $ip): array => ($a['tipo'] ?? '') === 'recebi'
            ? $delegacoesBr(Services\Delegacoes::listarRecebi($u))
            : array_map($delegacoesBr, Services\Delegacoes::listarDeleguei($u, Semaforo::hoje())),
    ],
    'listar_reunioes' => [
        'descricao' => 'Reuniões visíveis, mais recentes primeiro.',
        'escopo' => 'ler', 'anotacoes' => $leitura, 'schema' => $objeto([]),
        'executar' => static fn (array $a, array $u, string $ip): array => array_map(
            static fn (array $r): array => ['data_hora' => $dataBr($r['data_hora'])] + $r,
            Services\Reunioes::listar($u)
        ),
    ],
];
