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
    'criar_demanda' => [
        'descricao' => 'Cria demanda. Pergunte ao usuário o canal de origem real. prazo_status: definido (com prazo_data aaaa-mm-dd), sem_prazo ou a_definir. Se voltar aviso de protocolo duplicado, confirme com o usuário e repita com confirmar_duplicidade=1.',
        'escopo' => 'escrever', 'anotacoes' => $escrita,
        'schema' => $objeto([
            'titulo' => ['type' => 'string'],
            'canal_origem' => ['type' => 'string', 'enum' => Services\Demandas::codigosOrigem()],
            'prazo_status' => ['type' => 'string', 'enum' => ['definido', 'sem_prazo', 'a_definir']],
            'prazo_data' => ['type' => 'string', 'description' => 'aaaa-mm-dd'],
            'bloco_id' => ['type' => 'integer'],
            'descricao' => ['type' => 'string'],
            'referencia_origem' => ['type' => 'string', 'description' => 'Número do 1DOC, e-mail etc.'],
            'solicitante_id' => ['type' => 'integer'],
            'responsavel_id' => ['type' => 'integer'],
            'proxima_acao' => ['type' => 'string'],
            'proxima_acao_data' => ['type' => 'string'],
            'esforco_estimado_min' => ['type' => 'integer'],
            'prioridade' => ['type' => 'string'],
            'privada' => ['type' => 'integer', 'enum' => [0, 1]],
            'restrita_diretor' => ['type' => 'integer', 'enum' => [0, 1]],
            'confirmar_duplicidade' => ['type' => 'integer', 'enum' => [0, 1]],
        ], ['titulo', 'canal_origem', 'prazo_status']),
        'executar' => static fn (array $a, array $u, string $ip): array => Services\Demandas::criar($a, $u, $ip),
    ],
    'atualizar_demanda' => [
        'descricao' => 'Altera demanda: status (aguardando_terceiros e arquivada exigem motivo_status; concluida exige evidencia_protocolo_saida + evidencia_data_saida; em_execucao exige proxima_acao + proxima_acao_data), próxima ação, prazo, prioridade, responsável. Confirme com o usuário antes de concluir ou arquivar.',
        'escopo' => 'escrever', 'anotacoes' => $sensivel,
        'schema' => $objeto([
            'id' => ['type' => 'integer'],
            'status' => ['type' => 'string'],
            'motivo_status' => ['type' => 'string'],
            'proxima_acao' => ['type' => 'string'],
            'proxima_acao_data' => ['type' => 'string'],
            'prazo_status' => ['type' => 'string', 'enum' => ['definido', 'sem_prazo', 'a_definir']],
            'prazo_data' => ['type' => 'string'],
            'prioridade' => ['type' => 'string'],
            'responsavel_id' => ['type' => 'integer'],
            'aguardando_pessoa_id' => ['type' => 'integer'],
            'aguardando_cobrar_em' => ['type' => 'string'],
            'evidencia_texto' => ['type' => 'string'],
            'evidencia_protocolo_saida' => ['type' => 'string'],
            'evidencia_data_saida' => ['type' => 'string'],
            'titulo' => ['type' => 'string'],
            'descricao' => ['type' => 'string'],
            'bloco_id' => ['type' => 'integer'],
        ], ['id']),
        'executar' => static function (array $a, array $u, string $ip): array {
            $id = (int) $a['id'];
            if (Services\Demandas::porId($id, $u, $ip) === null) {
                throw new InvalidArgumentException('Demanda não encontrada.');
            }
            unset($a['id']);

            return ['id' => $id] + Services\Demandas::atualizar($id, $a, $u, $ip);
        },
    ],
    'criar_subtarefa' => [
        'descricao' => 'Cria subtarefa de 15 a 30 min numa demanda.',
        'escopo' => 'escrever', 'anotacoes' => $escrita,
        'schema' => $objeto([
            'demanda_id' => ['type' => 'integer'],
            'descricao' => ['type' => 'string'],
            'responsavel_id' => ['type' => 'integer'],
            'prazo_data' => ['type' => 'string'],
            'esforco_min' => ['type' => 'integer', 'minimum' => 15, 'maximum' => 30],
        ], ['demanda_id', 'descricao']),
        'executar' => static function (array $a, array $u, string $ip): array {
            $demandaId = (int) $a['demanda_id'];
            if (Services\Demandas::porId($demandaId, $u, $ip) === null) {
                throw new InvalidArgumentException('Demanda não encontrada.');
            }
            unset($a['demanda_id']);

            return ['id' => Services\Subtarefas::adicionar($demandaId, $a, $u, $ip)];
        },
    ],
    'concluir_subtarefa' => [
        'descricao' => 'Marca subtarefa como feita.',
        'escopo' => 'escrever', 'anotacoes' => $escrita,
        'schema' => $objeto(['id' => ['type' => 'integer']], ['id']),
        'executar' => static function (array $a, array $u, string $ip): array {
            Services\Subtarefas::concluir((int) $a['id'], $u, $ip);

            return ['id' => (int) $a['id'], 'concluida' => true];
        },
    ],
    'delegar' => [
        'descricao' => 'Delega demanda a outro usuário com prazo de retorno (aaaa-mm-dd, obrigatório). Confirme com o usuário antes.',
        'escopo' => 'escrever', 'anotacoes' => $sensivel,
        'schema' => $objeto([
            'demanda_id' => ['type' => 'integer'],
            'para_usuario_id' => ['type' => 'integer'],
            'prazo_retorno' => ['type' => 'string'],
        ], ['demanda_id', 'para_usuario_id', 'prazo_retorno']),
        'executar' => static fn (array $a, array $u, string $ip): array => ['id' => Services\Delegacoes::criar(
            (int) $a['demanda_id'],
            ['para_usuario_id' => $a['para_usuario_id'], 'prazo_retorno' => $a['prazo_retorno']],
            $u,
            $ip
        )],
    ],
    'cobrar_delegacao' => [
        'descricao' => 'Registra cobrança de uma delegação e a nova data. canal: whatsapp|email|presencial|1doc|sistema.',
        'escopo' => 'escrever', 'anotacoes' => $sensivel,
        'schema' => $objeto([
            'id' => ['type' => 'integer'],
            'nova_data' => ['type' => 'string'],
            'canal' => ['type' => 'string', 'enum' => ['whatsapp', 'email', 'presencial', '1doc', 'sistema']],
            'observacao' => ['type' => 'string'],
        ], ['id', 'nova_data', 'canal']),
        'executar' => static function (array $a, array $u, string $ip): array {
            Services\Delegacoes::cobrar((int) $a['id'], (string) $a['nova_data'], (string) $a['canal'], isset($a['observacao']) ? (string) $a['observacao'] : null, $u, $ip);

            return ['id' => (int) $a['id'], 'cobrada' => true];
        },
    ],
    'marcar_reuniao' => [
        'descricao' => 'Agenda reunião. data_hora em aaaa-mm-ddTHH:MM. bloco_id é obrigatório para quem não é Diretor (use listar_blocos).',
        'escopo' => 'escrever', 'anotacoes' => $escrita,
        'schema' => $objeto([
            'titulo' => ['type' => 'string'],
            'data_hora' => ['type' => 'string'],
            'local' => ['type' => 'string'],
            'pauta' => ['type' => 'string'],
            'bloco_id' => ['type' => 'integer'],
            'calendario_destino' => ['type' => 'string', 'enum' => ['compartilhado', 'pessoal', 'ambos', 'nenhum']],
        ], ['titulo', 'data_hora']),
        'executar' => static function (array $a, array $u, string $ip): array {
            // Sem bloco, só o Diretor enxerga a reunião depois.
            if (($u['papel'] ?? '') !== 'diretor' && in_array($a['bloco_id'] ?? null, [null, '', 0], true)) {
                throw new InvalidArgumentException('Informe o bloco da reunião.');
            }

            return ['id' => Services\Reunioes::criar($a, $u, $ip)];
        },
    ],
    'remarcar_reuniao' => [
        'descricao' => 'Muda data/hora, local, pauta ou título de reunião agendada. Campos omitidos ficam como estão.',
        'escopo' => 'escrever', 'anotacoes' => $escrita,
        'schema' => $objeto([
            'id' => ['type' => 'integer'],
            'data_hora' => ['type' => 'string'],
            'titulo' => ['type' => 'string'],
            'local' => ['type' => 'string'],
            'pauta' => ['type' => 'string'],
        ], ['id']),
        'executar' => static function (array $a, array $u, string $ip): array {
            $atual = Services\Reunioes::porId((int) $a['id'], $u);
            if ($atual === null) {
                throw new InvalidArgumentException('Reunião não encontrada.');
            }
            $entrada = [
                'titulo' => $a['titulo'] ?? $atual['titulo'],
                'data_hora' => $a['data_hora'] ?? $atual['data_hora'],
                'local' => $a['local'] ?? $atual['local'],
                'pauta' => $a['pauta'] ?? $atual['pauta'],
                'calendario_destino' => $atual['calendario_destino'],
            ];
            Services\Reunioes::atualizar((int) $a['id'], $entrada, $u, $ip);

            return ['id' => (int) $a['id'], 'data_hora' => $entrada['data_hora']];
        },
    ],
];
