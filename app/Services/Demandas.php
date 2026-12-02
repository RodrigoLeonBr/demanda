<?php
declare(strict_types=1);

namespace Services;

final class Demandas
{
    public const MSG_PRAZO_DATA = 'Informe a data do prazo.';
    public const MSG_ORIGEM = 'Informe a origem.';
    public const MSG_BLOCO = 'Escolha o bloco.';
    public const MSG_ESFORCO = 'Acima de 60 min, informe uma próxima ação de até 30 min.';
    public const MSG_DUPLICADO = 'Já existe uma demanda com este protocolo.';
    public const MSG_TRANSICAO = 'Essa mudança de status não é permitida.';
    public const MSG_AGUARDANDO = 'Aguardando terceiros exige motivo, pessoa e data de cobrança.';
    public const MSG_ARQUIVAR = 'Arquivar exige um motivo.';
    public const MSG_EXECUCAO = 'Em execução exige a próxima ação e a data.';
    public const MSG_PROXIMO = 'Defina o próximo passo, de até 30 min.';
    public const MSG_COBRANCA = 'Informe a data da próxima cobrança.';
    public const MSG_EVIDENCIA = 'Concluir exige um texto de evidência ou o protocolo e a data de saída.';
    public const AVISO_SUBTAREFAS = 'Há subtarefas pendentes.';

    public const ROTULOS_ORIGEM = [
        '1doc' => '1DOC',
        'email' => 'E-mail',
        'whatsapp' => 'WhatsApp',
        'presencial' => 'Presencial/Verbal',
        'reuniao' => 'Reunião',
        'interno' => 'Interno',
        'outro' => 'Outro',
    ];

    public const ROTULOS_CAMPO = [
        'titulo' => 'Título',
        'descricao' => 'Descrição',
        'canal_origem' => 'Origem',
        'referencia_origem' => 'Referência de origem',
        'protocolo' => 'Protocolo',
        'bloco_id' => 'Bloco',
        'tipo_id' => 'Tipo',
        'solicitante_id' => 'Solicitante',
        'responsavel_id' => 'Responsável',
        'prazo_status' => 'Prazo',
        'prazo_data' => 'Data do prazo',
        'status' => 'Status',
        'motivo_status' => 'Motivo',
        'proxima_acao' => 'Próxima ação',
        'proxima_acao_data' => 'Data da próxima ação',
        'aguardando_pessoa_id' => 'Aguardando',
        'aguardando_cobrar_em' => 'Cobrar em',
        'evidencia_texto' => 'Evidência',
        'evidencia_protocolo_saida' => 'Protocolo de saída',
        'evidencia_data_saida' => 'Data de saída',
        'esforco_estimado_min' => 'Esforço (min)',
        'restrita_diretor' => 'Restrita ao Diretor',
        'privada' => 'Visibilidade',
        'prioridade' => 'Prioridade',
    ];

    /** @return list<string> */
    public static function codigosOrigem(): array
    {
        return array_keys(self::ROTULOS_ORIGEM);
    }

    public static function origemValida(string $codigo): bool
    {
        return in_array($codigo, self::codigosOrigem(), true);
    }

    public static function digitos(string $texto): string
    {
        return preg_replace('/\D/', '', $texto) ?? '';
    }

    /** @return list<array{id:int}> */
    public static function buscar(string $termo, array $usuario): array
    {
        $busca = self::digitos($termo);
        if ($busca === '') {
            return [];
        }

        $papel = (string) ($usuario['papel'] ?? '');
        $uid = (int) $usuario['id'];
        if ($papel === 'diretor') {
            $st = db()->query('SELECT id, protocolo, referencia_origem FROM demanda');
        } else {
            $visiveis = Acesso::blocosVisiveis($usuario);
            if ($visiveis === []) {
                return [];
            }
            $marcadores = implode(',', array_fill(0, count($visiveis), '?'));
            $st = db()->prepare(
                "SELECT id, protocolo, referencia_origem FROM demanda
                 WHERE restrita_diretor = 0 AND bloco_id IN ($marcadores)
                   AND (privada = 0 OR criado_por = ? OR responsavel_id = ?)"
            );
            $st->execute([...$visiveis, $uid, $uid]);
        }

        $achados = [];
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $proto = self::digitos((string) ($linha['protocolo'] ?? ''));
            $ref = self::digitos((string) ($linha['referencia_origem'] ?? ''));
            if ($proto === $busca || $ref === $busca) {
                $achados[] = ['id' => (int) $linha['id']];
            }
        }

        return $achados;
    }

    /** @return array{id:?int, aviso:?string} */
    public static function criar(array $entrada, array $usuario, string $ip): array
    {
        $titulo = trim((string) ($entrada['titulo'] ?? ''));
        if ($titulo === '') {
            throw new \InvalidArgumentException('Informe o título.');
        }

        $canal = trim((string) ($entrada['canal_origem'] ?? ''));
        if ($canal === '' || !self::origemValida($canal)) {
            throw new \InvalidArgumentException(self::MSG_ORIGEM);
        }

        $prazo = Prazo::resolver(
            (string) ($entrada['prazo_status'] ?? ''),
            isset($entrada['prazo_data']) ? (string) $entrada['prazo_data'] : null
        );

        $blocoId = self::resolverBloco($entrada, $usuario);

        $esforco = $entrada['esforco_estimado_min'] ?? null;
        if ($esforco !== null && $esforco !== '' && (int) $esforco > 60) {
            $proximaAcao = trim((string) ($entrada['proxima_acao'] ?? ''));
            if ($proximaAcao === '') {
                throw new \InvalidArgumentException(self::MSG_ESFORCO);
            }
        }

        $referencia = trim((string) ($entrada['referencia_origem'] ?? ''));
        $aviso = null;
        $digitosRef = self::digitos($referencia);
        if ($canal === '1doc' && $digitosRef !== '') {
            if (self::protocoloJaExiste($digitosRef)) {
                if (($entrada['confirmar_duplicidade'] ?? 0) != 1) {
                    return ['id' => null, 'aviso' => self::MSG_DUPLICADO];
                }
                $aviso = self::MSG_DUPLICADO;
            }
        }

        $protocolo = ($canal === '1doc' && $referencia !== '') ? $referencia : null;
        $referenciaGravar = $referencia !== '' ? $referencia : null;

        $usuarioId = (int) $usuario['id'];
        $proximaAcaoVal = trim((string) ($entrada['proxima_acao'] ?? ''));
        $proximaAcao = $proximaAcaoVal !== '' ? $proximaAcaoVal : null;
        $proximaData = isset($entrada['proxima_acao_data']) && $entrada['proxima_acao_data'] !== ''
            ? (string) $entrada['proxima_acao_data']
            : null;
        $esforcoGravar = ($esforco === null || $esforco === '') ? null : (int) $esforco;
        $descricao = trim((string) ($entrada['descricao'] ?? ''));
        $descricaoGravar = $descricao !== '' ? $descricao : null;
        $tipoId = self::idOpcional($entrada['tipo_id'] ?? null);
        $solicitanteId = self::idOpcional($entrada['solicitante_id'] ?? null);
        $responsavelId = self::idOpcional($entrada['responsavel_id'] ?? null);
        $restrita = 0;
        if (($usuario['papel'] ?? '') === 'diretor' && ($entrada['restrita_diretor'] ?? 0) == 1) {
            $restrita = 1;
        }
        $privada = ($entrada['privada'] ?? 0) == 1 ? 1 : 0;
        $prioridade = self::prioridadeValida($entrada['prioridade'] ?? null);

        db()->prepare(
            'INSERT INTO demanda (
                titulo, descricao, tipo_id, bloco_id, canal_origem, protocolo, referencia_origem,
                solicitante_id, data_entrada, prazo_status, prazo_data, status, responsavel_id, criado_por,
                proxima_acao, proxima_acao_data, esforco_estimado_min, restrita_diretor, privada, prioridade
            ) VALUES (?,?,?,?,?,?,?,?,CURDATE(),?,?,?,?,?,?,?,?,?,?,?)'
        )->execute([
            $titulo,
            $descricaoGravar,
            $tipoId,
            $blocoId,
            $canal,
            $protocolo,
            $referenciaGravar,
            $solicitanteId,
            $prazo['status'],
            $prazo['data'],
            'entrada',
            $responsavelId,
            $usuarioId,
            $proximaAcao,
            $proximaData,
            $esforcoGravar,
            $restrita,
            $privada,
            $prioridade,
        ]);

        $id = (int) db()->lastInsertId();

        Auditoria::registrar('demanda', $id, 'titulo', null, $titulo, $usuarioId, $ip);
        if ($referenciaGravar !== null) {
            Auditoria::registrar('demanda', $id, 'referencia_origem', null, $referenciaGravar, $usuarioId, $ip);
        }

        return ['id' => $id, 'aviso' => $aviso];
    }

    /** @return array{aviso:?string} */
    public static function atualizar(int $id, array $entrada, array $usuario, string $ip): array
    {
        $st = db()->prepare('SELECT * FROM demanda WHERE id = ?');
        $st->execute([$id]);
        $atual = $st->fetch(\PDO::FETCH_ASSOC);
        if ($atual === false) {
            throw new \InvalidArgumentException('Demanda não encontrada.');
        }

        if (!Acesso::podeEditar($usuario, (int) $atual['bloco_id'])) {
            throw new \InvalidArgumentException('Sem permissão.');
        }

        if ((int) $atual['restrita_diretor'] === 1 && ($usuario['papel'] ?? '') !== 'diretor') {
            Acesso::registrarNegado((int) $usuario['id'], '/demandas/' . $id, $ip);
            throw new \InvalidArgumentException('Sem permissão.');
        }

        $usuarioId = (int) $usuario['id'];
        $papel = (string) ($usuario['papel'] ?? '');

        if ((int) $atual['privada'] === 1
            && $papel !== 'diretor'
            && (int) $atual['criado_por'] !== $usuarioId
            && (int) $atual['responsavel_id'] !== $usuarioId
        ) {
            Acesso::registrarNegado($usuarioId, '/demandas/' . $id, $ip);
            throw new \InvalidArgumentException('Sem permissão.');
        }
        $statusAtual = (string) $atual['status'];
        $statusNovo = array_key_exists('status', $entrada) ? (string) $entrada['status'] : $statusAtual;

        if ($statusNovo !== $statusAtual && !StatusDemanda::pode($statusAtual, $statusNovo)) {
            throw new \InvalidArgumentException(self::MSG_TRANSICAO);
        }

        self::validarAtualizacao($entrada, $atual, $statusAtual, $statusNovo);
        self::validarCamposGravaveis($entrada, $atual, $usuario);

        // Como na captura: protocolo = referência quando a origem é 1DOC.
        if (!array_key_exists('protocolo', $entrada) && array_key_exists('referencia_origem', $entrada)) {
            $canal = (string) ($entrada['canal_origem'] ?? $atual['canal_origem']);
            $entrada['protocolo'] = $canal === '1doc' ? trim((string) $entrada['referencia_origem']) : '';
        }

        $updates = [];
        $params = [];

        if (array_key_exists('titulo', $entrada)) {
            $titulo = trim((string) $entrada['titulo']);
            if ($titulo !== (string) $atual['titulo']) {
                $updates[] = 'titulo = ?';
                $params[] = $titulo;
                Auditoria::registrar('demanda', $id, 'titulo', (string) $atual['titulo'], $titulo, $usuarioId, $ip);
            }
        }

        if (array_key_exists('descricao', $entrada)) {
            $desc = trim((string) $entrada['descricao']);
            $descGravar = $desc !== '' ? $desc : null;
            $antes = $atual['descricao'] !== null ? (string) $atual['descricao'] : null;
            if ($descGravar !== $antes && ($descGravar !== null || $antes !== null)) {
                if ((string) ($descGravar ?? '') !== (string) ($antes ?? '')) {
                    $updates[] = 'descricao = ?';
                    $params[] = $descGravar;
                    Auditoria::registrar('demanda', $id, 'descricao', $antes, $descGravar, $usuarioId, $ip);
                }
            }
        }

        if (array_key_exists('canal_origem', $entrada)) {
            $canal = trim((string) $entrada['canal_origem']);
            if ($canal !== (string) $atual['canal_origem']) {
                $updates[] = 'canal_origem = ?';
                $params[] = $canal;
                Auditoria::registrar(
                    'demanda',
                    $id,
                    'canal_origem',
                    (string) $atual['canal_origem'],
                    $canal,
                    $usuarioId,
                    $ip
                );
            }
        }

        foreach (['referencia_origem', 'protocolo'] as $campo) {
            if (!array_key_exists($campo, $entrada)) {
                continue;
            }
            $valor = trim((string) $entrada[$campo]);
            $gravar = $valor !== '' ? $valor : null;
            $antes = $atual[$campo] !== null ? (string) $atual[$campo] : null;
            if ((string) ($gravar ?? '') !== (string) ($antes ?? '')) {
                $updates[] = $campo . ' = ?';
                $params[] = $gravar;
                Auditoria::registrar('demanda', $id, $campo, $antes, $gravar, $usuarioId, $ip);
            }
        }

        if (array_key_exists('bloco_id', $entrada)) {
            $blocoId = (int) $entrada['bloco_id'];
            if ($blocoId !== (int) $atual['bloco_id']) {
                $updates[] = 'bloco_id = ?';
                $params[] = $blocoId;
                Auditoria::registrar(
                    'demanda',
                    $id,
                    'bloco_id',
                    (string) $atual['bloco_id'],
                    (string) $blocoId,
                    $usuarioId,
                    $ip
                );
            }
        }

        if (array_key_exists('prazo_status', $entrada) || array_key_exists('prazo_data', $entrada)) {
            $statusPrazo = array_key_exists('prazo_status', $entrada)
                ? (string) $entrada['prazo_status']
                : (string) $atual['prazo_status'];
            $dataBruta = array_key_exists('prazo_data', $entrada)
                ? ($entrada['prazo_data'] !== '' && $entrada['prazo_data'] !== null ? (string) $entrada['prazo_data'] : null)
                : ($atual['prazo_data'] !== null ? (string) $atual['prazo_data'] : null);
            $prazo = Prazo::resolver($statusPrazo, $dataBruta);
            if ($prazo['status'] !== (string) $atual['prazo_status']) {
                $updates[] = 'prazo_status = ?';
                $params[] = $prazo['status'];
                Auditoria::registrar(
                    'demanda',
                    $id,
                    'prazo_status',
                    (string) $atual['prazo_status'],
                    $prazo['status'],
                    $usuarioId,
                    $ip
                );
            }
            $dataAntes = $atual['prazo_data'] !== null ? (string) $atual['prazo_data'] : null;
            $dataNova = $prazo['data'];
            if ((string) ($dataNova ?? '') !== (string) ($dataAntes ?? '')) {
                $updates[] = 'prazo_data = ?';
                $params[] = $dataNova;
                Auditoria::registrar('demanda', $id, 'prazo_data', $dataAntes, $dataNova, $usuarioId, $ip);
            }
        }

        if ($statusNovo !== $statusAtual) {
            $updates[] = 'status = ?';
            $params[] = $statusNovo;
            Auditoria::registrar('demanda', $id, 'status', $statusAtual, $statusNovo, $usuarioId, $ip);
            if ($statusNovo === 'arquivada') {
                $updates[] = 'arquivada_em = NOW()';
            }
            if ($statusNovo === 'concluida') {
                $updates[] = 'concluida_em = NOW()';
            }
        }

        foreach (['proxima_acao', 'motivo_status', 'evidencia_texto', 'evidencia_protocolo_saida'] as $campo) {
            if (!array_key_exists($campo, $entrada)) {
                continue;
            }
            $valor = trim((string) $entrada[$campo]);
            $gravar = $valor !== '' ? $valor : null;
            $antes = $atual[$campo] !== null ? (string) $atual[$campo] : null;
            if ((string) ($gravar ?? '') !== (string) ($antes ?? '')) {
                $updates[] = $campo . ' = ?';
                $params[] = $gravar;
                Auditoria::registrar('demanda', $id, $campo, $antes, $gravar, $usuarioId, $ip);
            }
        }

        foreach (['proxima_acao_data', 'aguardando_cobrar_em', 'evidencia_data_saida'] as $campo) {
            if (!array_key_exists($campo, $entrada)) {
                continue;
            }
            $bruto = $entrada[$campo];
            $gravar = ($bruto !== '' && $bruto !== null) ? (string) $bruto : null;
            $antes = $atual[$campo] !== null ? (string) $atual[$campo] : null;
            if ((string) ($gravar ?? '') !== (string) ($antes ?? '')) {
                $updates[] = $campo . ' = ?';
                $params[] = $gravar;
                Auditoria::registrar('demanda', $id, $campo, $antes, $gravar, $usuarioId, $ip);
            }
        }

        if (array_key_exists('esforco_estimado_min', $entrada)) {
            $bruto = $entrada['esforco_estimado_min'];
            $gravar = ($bruto !== '' && $bruto !== null) ? (int) $bruto : null;
            $antes = $atual['esforco_estimado_min'] !== null ? (string) $atual['esforco_estimado_min'] : null;
            $depois = $gravar !== null ? (string) $gravar : null;
            if ($depois !== $antes) {
                $updates[] = 'esforco_estimado_min = ?';
                $params[] = $gravar;
                Auditoria::registrar('demanda', $id, 'esforco_estimado_min', $antes, $depois, $usuarioId, $ip);
            }
        }

        if (array_key_exists('prioridade', $entrada)) {
            $gravar = self::prioridadeValida($entrada['prioridade']);
            $antes = $atual['prioridade'] !== null ? (string) $atual['prioridade'] : null;
            $depois = $gravar;
            if ($depois !== $antes) {
                $updates[] = 'prioridade = ?';
                $params[] = $gravar;
                Auditoria::registrar('demanda', $id, 'prioridade', $antes, $depois, $usuarioId, $ip);
            }
        }

        if (array_key_exists('restrita_diretor', $entrada) && $papel === 'diretor') {
            $gravar = (int) $entrada['restrita_diretor'];
            $antes = (int) $atual['restrita_diretor'];
            if ($gravar !== $antes) {
                $updates[] = 'restrita_diretor = ?';
                $params[] = $gravar;
                Auditoria::registrar(
                    'demanda',
                    $id,
                    'restrita_diretor',
                    (string) $antes,
                    (string) $gravar,
                    $usuarioId,
                    $ip
                );
            }
        }

        if (array_key_exists('privada', $entrada)) {
            $gravar = ($entrada['privada'] ?? 0) == 1 ? 1 : 0;
            $antes = (int) $atual['privada'];
            if ($gravar !== $antes) {
                $updates[] = 'privada = ?';
                $params[] = $gravar;
                Auditoria::registrar('demanda', $id, 'privada', (string) $antes, (string) $gravar, $usuarioId, $ip);
            }
        }

        foreach (['tipo_id', 'solicitante_id', 'responsavel_id'] as $campo) {
            if (!array_key_exists($campo, $entrada)) {
                continue;
            }
            $gravar = self::idOpcional($entrada[$campo]);
            $antes = $atual[$campo] !== null ? (string) $atual[$campo] : null;
            $depois = $gravar !== null ? (string) $gravar : null;
            if ($depois !== $antes) {
                $updates[] = $campo . ' = ?';
                $params[] = $gravar;
                Auditoria::registrar('demanda', $id, $campo, $antes, $depois, $usuarioId, $ip);
            }
        }

        if (array_key_exists('aguardando_pessoa_id', $entrada)) {
            $bruto = $entrada['aguardando_pessoa_id'];
            $gravar = ($bruto !== '' && $bruto !== null) ? (int) $bruto : null;
            $antes = $atual['aguardando_pessoa_id'] !== null ? (string) $atual['aguardando_pessoa_id'] : null;
            $depois = $gravar !== null ? (string) $gravar : null;
            if ($depois !== $antes) {
                $updates[] = 'aguardando_pessoa_id = ?';
                $params[] = $gravar;
                Auditoria::registrar('demanda', $id, 'aguardando_pessoa_id', $antes, $depois, $usuarioId, $ip);
            }
        }

        if ($updates !== []) {
            $updates[] = 'ultima_movimentacao_em = NOW()';
            $params[] = $id;
            db()->prepare('UPDATE demanda SET ' . implode(', ', $updates) . ' WHERE id = ?')->execute($params);
        }

        $aviso = null;
        if ($statusNovo !== $statusAtual && $statusNovo === 'concluida') {
            $stSub = db()->prepare(
                "SELECT COUNT(*) FROM subtarefa WHERE demanda_id = ? AND status IN ('pendente', 'em_andamento')"
            );
            $stSub->execute([$id]);
            if ((int) $stSub->fetchColumn() > 0) {
                $aviso = self::AVISO_SUBTAREFAS;
            }
        }

        return ['aviso' => $aviso];
    }

    /** @return list<array<string,mixed>> */
    /**
     * Visibilidade por bloco e por restrita, para consultas com alias d. Null = nada visível.
     * @return ?array{sql:string, params:list<int>}
     */
    public static function filtroVisivel(array $usuario): ?array
    {
        $uid = (int) $usuario['id'];
        if (($usuario['papel'] ?? '') === 'diretor') {
            return ['sql' => '1 = 1', 'params' => []];
        }
        $visiveis = Acesso::blocosVisiveis($usuario);
        if ($visiveis === []) {
            return null;
        }

        return [
            'sql' => 'd.restrita_diretor = 0 AND d.bloco_id IN (' . implode(',', array_fill(0, count($visiveis), '?')) . ') AND (d.privada = 0 OR d.criado_por = ? OR d.responsavel_id = ?)',
            'params' => [...$visiveis, $uid, $uid],
        ];
    }

    /** @return array{abertas:int,entrada:int,execucao:int,aguardando:int,travadas:int} */
    public static function contadores(array $usuario): array
    {
        $contagem = [
            'abertas' => 0,
            'entrada' => 0,
            'execucao' => 0,
            'aguardando' => 0,
            'travadas' => 0,
        ];
        $filtro = self::filtroVisivel($usuario);
        if ($filtro === null) {
            return $contagem;
        }
        $st = db()->prepare(
            'SELECT id, status, ultima_movimentacao_em FROM demanda d WHERE ' . $filtro['sql']
        );
        $st->execute($filtro['params']);
        $hoje = Semaforo::hoje();
        $limiteTravada = Semaforo::limites()['travada'];
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $status = (string) $linha['status'];
            if ($status !== 'concluida' && $status !== 'arquivada') {
                ++$contagem['abertas'];
            }
            if ($status === 'entrada' || $status === 'triagem') {
                ++$contagem['entrada'];
            }
            if ($status === 'em_execucao') {
                ++$contagem['execucao'];
            }
            if ($status === 'aguardando_terceiros') {
                ++$contagem['aguardando'];
            }
            $dias = Semaforo::diasEntre((string) $linha['ultima_movimentacao_em'], $hoje);
            if (Semaforo::travada($status, $dias, $limiteTravada)) {
                ++$contagem['travadas'];
            }
        }

        return $contagem;
    }

    /** @return list<array<string,mixed>> */
    public static function listar(array $usuario, array $filtros): array
    {
        $filtro = self::filtroVisivel($usuario);
        if ($filtro === null) {
            return [];
        }
        $onde = [$filtro['sql']];
        $params = $filtro['params'];
        $canal = (string) ($filtros['canal_origem'] ?? '');
        if ($canal !== '' && self::origemValida($canal)) {
            $onde[] = 'd.canal_origem = ?';
            $params[] = $canal;
        }
        if (!empty($filtros['ocultar_concluidas'])) {
            $onde[] = "d.status <> 'concluida'";
        }
        $aba = (string) ($filtros['aba'] ?? '');
        $filtrarTravadasPhp = false;
        if ($aba !== '') {
            match ($aba) {
                'abertas' => $onde[] = "d.status NOT IN ('concluida','arquivada')",
                'entrada' => $onde[] = "d.status IN ('entrada','triagem')",
                'execucao' => $onde[] = "d.status = 'em_execucao'",
                'aguardando' => $onde[] = "d.status = 'aguardando_terceiros'",
                'travadas' => $filtrarTravadasPhp = true,
                default => null,
            };
        }
        $st = db()->prepare(
            'SELECT d.*, u.nome AS responsavel_nome, p.nome AS solicitante_nome
             FROM demanda d
             LEFT JOIN usuario u ON u.id = d.responsavel_id
             LEFT JOIN pessoa_orgao p ON p.id = d.solicitante_id
             WHERE ' . implode(' AND ', $onde) . ' ORDER BY ' . Semaforo::ORDEM_SQL
        );
        $st->execute($params);
        $linhas = $st->fetchAll(\PDO::FETCH_ASSOC);
        if ($filtrarTravadasPhp) {
            $hoje = Semaforo::hoje();
            $limiteTravada = Semaforo::limites()['travada'];
            $sóTravadas = [];
            foreach ($linhas as $linha) {
                $dias = Semaforo::diasEntre((string) $linha['ultima_movimentacao_em'], $hoje);
                if (Semaforo::travada((string) $linha['status'], $dias, $limiteTravada)) {
                    $sóTravadas[] = $linha;
                }
            }
            $linhas = $sóTravadas;
        }

        $q = trim((string) ($filtros['q'] ?? ''));
        if (mb_strlen($q) >= 3) {
            $digitosQ = self::digitos($q);
            $buscaDigitos = mb_strlen($digitosQ) >= 3;
            $filtradas = [];
            foreach ($linhas as $linha) {
                if (mb_stripos((string) $linha['titulo'], $q) !== false) {
                    $filtradas[] = $linha;
                    continue;
                }
                $solicitante = (string) ($linha['solicitante_nome'] ?? '');
                if ($solicitante !== '' && mb_stripos($solicitante, $q) !== false) {
                    $filtradas[] = $linha;
                    continue;
                }
                if ($buscaDigitos) {
                    $proto = self::digitos((string) ($linha['protocolo'] ?? ''));
                    $ref = self::digitos((string) ($linha['referencia_origem'] ?? ''));
                    if (
                        ($proto !== '' && str_contains($proto, $digitosQ))
                        || ($ref !== '' && str_contains($ref, $digitosQ))
                    ) {
                        $filtradas[] = $linha;
                    }
                }
            }
            $linhas = $filtradas;
        }

        return $linhas;
    }

    public static function csv(array $usuario, array $filtros): string
    {
        $linhas = self::listar($usuario, $filtros);

        $st = db()->query('SELECT id, nome FROM bloco');
        $blocos = [];
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $b) {
            $blocos[(int) $b['id']] = (string) $b['nome'];
        }

        $saida = "\xEF\xBB\xBF";
        $saida .= 'Título;Protocolo;Bloco;Status;Prazo;Responsável' . "\n";

        foreach ($linhas as $linha) {
            $protocolo = (string) ($linha['protocolo'] ?? '');
            if ($protocolo === '') {
                $protocolo = (string) ($linha['referencia_origem'] ?? '');
            }
            $prazoData = $linha['prazo_data'] !== null ? (string) $linha['prazo_data'] : null;
            $statusChave = (string) $linha['status'];
            $campos = [
                (string) $linha['titulo'],
                $protocolo,
                $blocos[(int) $linha['bloco_id']] ?? '',
                StatusDemanda::ROTULOS[$statusChave] ?? $statusChave,
                Prazo::rotulo((string) $linha['prazo_status'], $prazoData),
                (string) ($linha['responsavel_nome'] ?? ''),
            ];
            $saida .= implode(';', array_map(self::campoCsv(...), $campos)) . "\n";
        }

        return $saida;
    }

    private static function campoCsv(string $valor): string
    {
        if (str_contains($valor, ';') || str_contains($valor, '"') || str_contains($valor, "\n") || str_contains($valor, "\r")) {
            return '"' . str_replace('"', '""', $valor) . '"';
        }

        return $valor;
    }

    /**
     * Textos prontos do topo do detalhe.
     * @return array{bloco:string,bloco_nome:string,tipo:string,bloco_classe:string,origem:string,referencia:string,solicitante:string,responsavel:string,prazo:string,prazo_classe:string,parada:string,parada_classe:string}
     */
    public static function cabecalho(array $demanda): array
    {
        $st = db()->prepare(
            'SELECT b.nome, b.sigla, b.paleta, p.nome AS solicitante, t.nome AS tipo
             FROM bloco b LEFT JOIN pessoa_orgao p ON p.id = ? LEFT JOIN tipo_demanda t ON t.id = ?
             WHERE b.id = ?'
        );
        $st->execute([$demanda['solicitante_id'], $demanda['tipo_id'], (int) $demanda['bloco_id']]);
        $r = $st->fetch(\PDO::FETCH_ASSOC) ?: [];
        $sigla = trim((string) ($r['sigla'] ?? ''));
        $prazoStatus = (string) $demanda['prazo_status'];
        $prazoData = $demanda['prazo_data'] !== null ? (string) $demanda['prazo_data'] : null;
        $canal = (string) $demanda['canal_origem'];
        $hoje = Semaforo::hoje();
        $limites = Semaforo::limites();
        $sem = Semaforo::nivel($prazoStatus, $prazoData, $hoje, $limites);
        $ultima = (string) $demanda['ultima_movimentacao_em'];
        $dias = Semaforo::diasEntre($ultima, $hoje);

        return [
            'bloco' => $sigla !== '' ? $sigla : (string) ($r['nome'] ?? ''),
            'bloco_nome' => (string) ($r['nome'] ?? ''),
            'tipo' => (string) ($r['tipo'] ?? ''),
            'bloco_classe' => Blocos::classePaleta($r['paleta'] ?? null),
            'origem' => self::ROTULOS_ORIGEM[$canal] ?? $canal,
            'referencia' => (string) ($demanda['protocolo'] ?? $demanda['referencia_origem'] ?? ''),
            'solicitante' => (string) ($r['solicitante'] ?? ''),
            'responsavel' => (string) ($demanda['responsavel_nome'] ?? ''),
            'prazo' => Prazo::rotulo($prazoStatus, $prazoData) . ($sem['marca'] !== '' ? ' · ' . $sem['marca'] : ''),
            'prazo_classe' => $sem['classe'],
            'parada' => Semaforo::parada($dias) . ' · última em ' . (new \DateTimeImmutable($ultima))->format('d/m/Y'),
            'parada_classe' => Semaforo::travada((string) $demanda['status'], $dias, $limites['travada'])
                ? 'parada parada-travada'
                : 'parada',
        ];
    }

    /** Valor de movimentação em texto de gente: rótulo, nome no lugar de id, data dd/mm/aaaa. */
    public static function valorLegivel(string $campo, ?string $valor): string
    {
        if ($valor === null || $valor === '') {
            return '—';
        }

        return match ($campo) {
            'status' => StatusDemanda::ROTULOS[$valor] ?? ucfirst($valor),
            'canal_origem' => self::ROTULOS_ORIGEM[$valor] ?? $valor,
            'prazo_status' => Prazo::rotulo($valor, null),
            'restrita_diretor' => $valor === '1' ? 'Sim' : 'Não',
            'privada' => $valor === '1' ? 'Privada' : 'Pública',
            'prioridade' => match ($valor) { 'alta' => 'Alta', 'media' => 'Média', 'baixa' => 'Baixa', default => '—' },
            'bloco_id' => self::nomePorId('bloco', $valor),
            'tipo_id' => self::nomePorId('tipo_demanda', $valor),
            'responsavel_id' => self::nomePorId('usuario', $valor),
            'solicitante_id', 'aguardando_pessoa_id' => self::nomePorId('pessoa_orgao', $valor),
            default => preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) === 1
                && ($dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $valor)) !== false
                ? $dt->format('d/m/Y')
                : $valor,
        };
    }

    private static function nomePorId(string $tabela, string $id): string
    {
        // ponytail: $tabela vem só do match de valorLegivel(), nunca da requisição.
        $st = db()->prepare("SELECT nome FROM {$tabela} WHERE id = ?");
        $st->execute([(int) $id]);
        $nome = $st->fetchColumn();

        return $nome !== false ? (string) $nome : '#' . $id;
    }

    /** @return ?array<string,mixed> */
    public static function porId(int $id, array $usuario, string $ip): ?array
    {
        $st = db()->prepare(
            'SELECT d.*, u.nome AS responsavel_nome FROM demanda d LEFT JOIN usuario u ON u.id = d.responsavel_id WHERE d.id = ?'
        );
        $st->execute([$id]);
        $linha = $st->fetch(\PDO::FETCH_ASSOC);
        if ($linha === false) {
            return null;
        }

        if (!Acesso::podeVerBloco($usuario, (int) $linha['bloco_id'])) {
            return null;
        }

        if ((int) $linha['restrita_diretor'] === 1 && ($usuario['papel'] ?? '') !== 'diretor') {
            Acesso::registrarNegado((int) $usuario['id'], '/demandas/' . $id, $ip);

            return null;
        }

        $uid = (int) $usuario['id'];
        if ((int) $linha['privada'] === 1
            && ($usuario['papel'] ?? '') !== 'diretor'
            && (int) $linha['criado_por'] !== $uid
            && (int) $linha['responsavel_id'] !== $uid
        ) {
            Acesso::registrarNegado($uid, '/demandas/' . $id, $ip);

            return null;
        }

        return $linha;
    }

    private static function validarCamposGravaveis(array $entrada, array $atual, array $usuario): void
    {
        if (array_key_exists('titulo', $entrada) && trim((string) $entrada['titulo']) === '') {
            throw new \InvalidArgumentException('Informe o título.');
        }

        $tabelas = ['tipo_id' => 'tipo_demanda', 'solicitante_id' => 'pessoa_orgao', 'responsavel_id' => 'usuario'];
        foreach ($tabelas as $campo => $tabela) {
            $valor = array_key_exists($campo, $entrada) ? self::idOpcional($entrada[$campo]) : null;
            if ($valor === null) {
                continue;
            }
            // ponytail: $tabela vem só deste mapa fixo.
            $st = db()->prepare("SELECT 1 FROM {$tabela} WHERE id = ?");
            $st->execute([$valor]);
            if ($st->fetchColumn() === false) {
                throw new \InvalidArgumentException(self::ROTULOS_CAMPO[$campo] . ' inválido.');
            }
        }

        if (array_key_exists('canal_origem', $entrada)) {
            $canal = trim((string) $entrada['canal_origem']);
            if (!self::origemValida($canal)) {
                throw new \InvalidArgumentException(self::MSG_ORIGEM);
            }
        }

        if (array_key_exists('bloco_id', $entrada)) {
            $blocoId = (int) $entrada['bloco_id'];
            if (!Acesso::podeEditar($usuario, $blocoId)) {
                throw new \InvalidArgumentException('Sem permissão.');
            }
        }

        if (array_key_exists('prazo_status', $entrada) || array_key_exists('prazo_data', $entrada)) {
            $statusPrazo = array_key_exists('prazo_status', $entrada)
                ? (string) $entrada['prazo_status']
                : (string) $atual['prazo_status'];
            $dataBruta = array_key_exists('prazo_data', $entrada)
                ? ($entrada['prazo_data'] !== '' && $entrada['prazo_data'] !== null ? (string) $entrada['prazo_data'] : null)
                : ($atual['prazo_data'] !== null ? (string) $atual['prazo_data'] : null);
            Prazo::resolver($statusPrazo, $dataBruta);
        }
    }

    private static function validarAtualizacao(
        array $entrada,
        array $atual,
        string $statusAtual,
        string $statusNovo,
    ): void {
        if ($statusNovo === 'em_execucao' || ($statusNovo === $statusAtual && $statusAtual === 'em_execucao')) {
            $proxima = array_key_exists('proxima_acao', $entrada)
                ? trim((string) $entrada['proxima_acao'])
                : trim((string) ($atual['proxima_acao'] ?? ''));
            $data = array_key_exists('proxima_acao_data', $entrada)
                ? trim((string) ($entrada['proxima_acao_data'] ?? ''))
                : trim((string) ($atual['proxima_acao_data'] ?? ''));
            if ($proxima === '' || $data === '') {
                throw new \InvalidArgumentException(self::MSG_EXECUCAO);
            }
        }

        if (($entrada['feito'] ?? 0) == 1) {
            $novaProxima = array_key_exists('proxima_acao', $entrada)
                ? trim((string) $entrada['proxima_acao'])
                : trim((string) ($atual['proxima_acao'] ?? ''));
            $antigaProxima = trim((string) ($atual['proxima_acao'] ?? ''));
            if ($novaProxima === '' || $novaProxima === $antigaProxima) {
                throw new \InvalidArgumentException(self::MSG_PROXIMO);
            }
        }

        if ($statusNovo !== $statusAtual && $statusNovo === 'aguardando_terceiros') {
            $motivo = trim((string) (
                array_key_exists('motivo_status', $entrada) ? $entrada['motivo_status'] : ($atual['motivo_status'] ?? '')
            ));
            $pessoaId = array_key_exists('aguardando_pessoa_id', $entrada)
                ? $entrada['aguardando_pessoa_id']
                : $atual['aguardando_pessoa_id'];
            $cobrar = array_key_exists('aguardando_cobrar_em', $entrada)
                ? $entrada['aguardando_cobrar_em']
                : $atual['aguardando_cobrar_em'];
            if ($motivo === '' || $pessoaId === null || $pessoaId === '' || !$cobrar || !self::dataIso($cobrar)) {
                throw new \InvalidArgumentException(self::MSG_AGUARDANDO);
            }
            $st = db()->prepare('SELECT 1 FROM pessoa_orgao WHERE id = ?');
            $st->execute([(int) $pessoaId]);
            if ($st->fetchColumn() === false) {
                throw new \InvalidArgumentException(self::MSG_AGUARDANDO);
            }
        }

        if ($statusNovo !== $statusAtual && $statusNovo === 'arquivada') {
            $motivo = trim((string) (
                array_key_exists('motivo_status', $entrada) ? $entrada['motivo_status'] : ($atual['motivo_status'] ?? '')
            ));
            if ($motivo === '') {
                throw new \InvalidArgumentException(self::MSG_ARQUIVAR);
            }
        }

        if ($statusNovo !== $statusAtual && $statusNovo === 'concluida') {
            $evTexto = trim((string) (
                array_key_exists('evidencia_texto', $entrada) ? $entrada['evidencia_texto'] : ($atual['evidencia_texto'] ?? '')
            ));
            $evProto = trim((string) (
                array_key_exists('evidencia_protocolo_saida', $entrada)
                    ? $entrada['evidencia_protocolo_saida']
                    : ($atual['evidencia_protocolo_saida'] ?? '')
            ));
            $evData = array_key_exists('evidencia_data_saida', $entrada)
                ? $entrada['evidencia_data_saida']
                : $atual['evidencia_data_saida'];
            if ($evTexto === '' && ($evProto === '' || !$evData)) {
                $stDoc = db()->prepare('SELECT 1 FROM documento WHERE demanda_id = ? LIMIT 1');
                $stDoc->execute([(int) $atual['id']]);
                if ($stDoc->fetchColumn() === false) {
                    throw new \InvalidArgumentException(self::MSG_EVIDENCIA);
                }
            }
        }

        $esforco = array_key_exists('esforco_estimado_min', $entrada)
            ? $entrada['esforco_estimado_min']
            : $atual['esforco_estimado_min'];
        if ($esforco !== null && $esforco !== '' && (int) $esforco > 60) {
            $proxima = array_key_exists('proxima_acao', $entrada)
                ? trim((string) $entrada['proxima_acao'])
                : trim((string) ($atual['proxima_acao'] ?? ''));
            if ($proxima === '') {
                throw new \InvalidArgumentException(self::MSG_ESFORCO);
            }
        }

        if ($statusNovo === 'aguardando_terceiros' && array_key_exists('aguardando_cobrar_em', $entrada)
            && !self::dataIso($entrada['aguardando_cobrar_em'])) {
            throw new \InvalidArgumentException(self::MSG_COBRANCA);
        }
    }

    private static function prioridadeValida(mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }
        return in_array($valor, ['alta', 'media', 'baixa'], true) ? (string) $valor : null;
    }

    private static function idOpcional(mixed $valor): ?int
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        return (int) $valor;
    }

    private static function dataIso(mixed $valor): bool
    {
        if ($valor === null || $valor === '') {
            return false;
        }
        $dt = \DateTime::createFromFormat('Y-m-d', (string) $valor);

        return $dt !== false && $dt->format('Y-m-d') === (string) $valor;
    }

    private static function resolverBloco(array $entrada, array $usuario): int
    {
        $bruto = $entrada['bloco_id'] ?? null;
        if ($bruto === null || $bruto === '') {
            if (($usuario['papel'] ?? '') === 'diretor') {
                return (int) db()->query("SELECT id FROM bloco WHERE nome = 'A classificar' LIMIT 1")->fetchColumn();
            }

            $visiveis = Acesso::blocosVisiveis($usuario);
            if (count($visiveis) === 1) {
                return $visiveis[0];
            }

            throw new \InvalidArgumentException(self::MSG_BLOCO);
        }

        $blocoId = (int) $bruto;
        if (!Acesso::podeEditar($usuario, $blocoId)) {
            throw new \InvalidArgumentException('Sem permissão.');
        }

        return $blocoId;
    }

    private static function protocoloJaExiste(string $digitosRef): bool
    {
        $st = db()->query(
            'SELECT protocolo, referencia_origem FROM demanda
             WHERE protocolo IS NOT NULL OR referencia_origem IS NOT NULL'
        );

        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            if (self::digitos((string) ($linha['protocolo'] ?? '')) === $digitosRef) {
                return true;
            }
            if (self::digitos((string) ($linha['referencia_origem'] ?? '')) === $digitosRef) {
                return true;
            }
        }

        return false;
    }

    public static function salvarVisao(array $usuario, string $nome, array $filtros): int
    {
        if (($usuario['papel'] ?? '') === 'consulta') {
            throw new \RuntimeException('Consulta não grava visão.');
        }
        $nome = trim($nome);
        if ($nome === '' || mb_strlen($nome) > 80) {
            throw new \InvalidArgumentException('Dê um nome à visão.');
        }
        $guardar = [];
        if (isset($filtros['aba']) && (string) $filtros['aba'] !== '') {
            $guardar['aba'] = (string) $filtros['aba'];
        }
        if (isset($filtros['q']) && trim((string) $filtros['q']) !== '') {
            $guardar['q'] = trim((string) $filtros['q']);
        }
        if (($filtros['concluidas'] ?? '') === '1') {
            $guardar['concluidas'] = '1';
        }
        $json = json_encode($guardar, JSON_THROW_ON_ERROR);
        $usuarioId = (int) $usuario['id'];

        $st = db()->prepare('SELECT id FROM visao_salva WHERE usuario_id = ? AND nome = ?');
        $st->execute([$usuarioId, $nome]);
        $existente = $st->fetch(\PDO::FETCH_ASSOC);
        if ($existente !== false) {
            $id = (int) $existente['id'];
            db()->prepare('UPDATE visao_salva SET filtros_json = ? WHERE id = ?')
                ->execute([$json, $id]);

            return $id;
        }

        db()->prepare(
            'INSERT INTO visao_salva (usuario_id, nome, filtros_json) VALUES (?, ?, ?)'
        )->execute([$usuarioId, $nome, $json]);

        return (int) db()->lastInsertId();
    }

    /** @return list<array{id:int,nome:string,filtros:array<string,string>}> */
    public static function visoes(array $usuario): array
    {
        $st = db()->prepare(
            'SELECT id, nome, filtros_json FROM visao_salva WHERE usuario_id = ? ORDER BY nome'
        );
        $st->execute([(int) $usuario['id']]);
        $lista = [];
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $linha) {
            $filtros = json_decode((string) $linha['filtros_json'], true);
            if (!is_array($filtros)) {
                $filtros = [];
            }
            $lista[] = [
                'id' => (int) $linha['id'],
                'nome' => (string) $linha['nome'],
                'filtros' => $filtros,
            ];
        }

        return $lista;
    }
}