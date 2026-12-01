<?php
declare(strict_types=1);

namespace Controllers;

use Http\Requisicao;
use Http\Resposta;
use Http\View;
use Services\Acesso;
use Services\Armazenamento;
use Services\Auth;
use Services\Blocos as BlocosService;
use Services\Csrf;
use Services\Delegacoes;
use Services\Demandas as DemandasService;
use Services\Pessoas as PessoasService;
use Services\Semaforo;
use Services\StatusDemanda;
use Services\Roteiros;
use Services\Subtarefas as SubtarefasService;
use Services\Usuarios as UsuariosService;

final class Demandas
{
    public function lista(Requisicao $req): Resposta
    {
        return $this->renderLista($req);
    }

    public function buscar(Requisicao $req): Resposta
    {
        return $this->renderLista($req);
    }

    public function csv(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $consulta = $this->consultaLista($req);
        $csv = DemandasService::csv($usuario, $consulta['filtros']);

        return new Resposta(200, $csv, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    private function renderLista(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $consulta = $this->consultaLista($req);
        $origemFiltro = $consulta['origem'];
        $aba = $consulta['aba'];
        $busca = $consulta['busca'];
        $mostrarConcluidas = $consulta['mostrarConcluidas'];
        $filtros = $consulta['filtros'];

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        $demandas = DemandasService::listar($usuario, $filtros);

        $hoje = Semaforo::hoje();
        $limites = Semaforo::limites();
        foreach ($demandas as &$linha) {
            $prazoData = $linha['prazo_data'] !== null ? (string) $linha['prazo_data'] : null;
            $sem = Semaforo::nivel((string) $linha['prazo_status'], $prazoData, $hoje, $limites);
            $linha['prazo_rotulo'] = $sem['rotulo'];
            $linha['prazo_classe'] = $sem['classe'];
            $dias = Semaforo::diasEntre((string) $linha['ultima_movimentacao_em'], $hoje);
            $linha['parada_rotulo'] = Semaforo::parada($dias);
            $linha['parada_classe'] = Semaforo::travada((string) $linha['status'], $dias, $limites['travada'])
                ? 'parada parada-travada'
                : 'parada';
            $linha['acao_vencida'] = ($linha['proxima_acao_data'] ?? '') !== '' && $linha['proxima_acao_data'] < $hoje;
        }
        unset($linha);

        $blocosPorId = [];
        foreach (BlocosService::listarPara($usuario) as $bloco) {
            $blocosPorId[(int) $bloco['id']] = $bloco;
        }

        $diretor = ($usuario['papel'] ?? '') === 'diretor';
        $podeGravar = in_array($usuario['papel'] ?? '', ['diretor', 'servidor'], true);
        $csrf = $req->sessao !== null ? Csrf::emitir($req->sessao) : '';

        return Resposta::html(View::pagina('demandas_lista', 'Demandas', [
            'demandas' => $demandas,
            'blocosPorId' => $blocosPorId,
            'origemFiltro' => $origemFiltro,
            'busca' => $busca,
            'aba' => $aba,
            'mostrarConcluidas' => $mostrarConcluidas,
            'contadores' => DemandasService::contadores($usuario),
            'visoes' => DemandasService::visoes($usuario),
            'pode_gravar' => $podeGravar,
            'csrf' => $csrf,
            'erro' => (string) ($req->query['erro'] ?? ''),
            'diretor' => $diretor,
            'hoje' => $hoje,
            'origens' => DemandasService::ROTULOS_ORIGEM,
            'statusRotulos' => StatusDemanda::ROTULOS,
            'usuario' => $usuario,
            'sessao' => $req->sessao,
        ], 'demandas'));
    }

    public function salvarVisao(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $nome = (string) ($req->corpo['nome'] ?? '');
        $aba = (string) ($req->corpo['aba'] ?? '');
        $q = trim((string) ($req->corpo['q'] ?? ''));
        $mostrarConcluidas = (string) ($req->corpo['concluidas'] ?? '') === '1';
        $filtros = [];
        if ($aba !== '') {
            $filtros['aba'] = $aba;
        }
        if ($q !== '') {
            $filtros['q'] = $q;
        }
        if ($mostrarConcluidas) {
            $filtros['concluidas'] = '1';
        }

        $voltar = static function (string $erro = '') use ($aba, $q, $mostrarConcluidas): string {
            $qs = [];
            if ($erro !== '') {
                $qs['erro'] = $erro;
            }
            if ($aba !== '') {
                $qs['aba'] = $aba;
            }
            if ($q !== '') {
                $qs['q'] = $q;
            }
            if ($mostrarConcluidas) {
                $qs['concluidas'] = '1';
            }

            return '/demandas' . ($qs !== [] ? '?' . http_build_query($qs) : '');
        };

        try {
            DemandasService::salvarVisao($usuario, $nome, $filtros);
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            return Resposta::redirecionar($voltar($e->getMessage()));
        }

        return Resposta::redirecionar($voltar());
    }

    /**
     * @return array{filtros:array<string,mixed>,origem:string,aba:string,busca:string,mostrarConcluidas:bool}
     */
    private function consultaLista(Requisicao $req): array
    {
        $origemRaw = (string) ($req->query['origem'] ?? '');
        $origem = DemandasService::origemValida($origemRaw) ? $origemRaw : '';
        $aba = (string) ($req->query['aba'] ?? '');
        $busca = trim((string) ($req->query['q'] ?? ''));
        $mostrarConcluidas = (string) ($req->query['concluidas'] ?? '') === '1';

        $filtros = [];
        if ($origem !== '') {
            $filtros['canal_origem'] = $origem;
        }
        if ($aba !== '') {
            $filtros['aba'] = $aba;
        }
        if ($busca !== '') {
            $filtros['q'] = $busca;
        }
        if (!$mostrarConcluidas) {
            $filtros['ocultar_concluidas'] = true;
        }

        return [
            'filtros' => $filtros,
            'origem' => $origem,
            'aba' => $aba,
            'busca' => $busca,
            'mostrarConcluidas' => $mostrarConcluidas,
        ];
    }

    public function novoAnexo(Requisicao $req, int $id): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $arquivo = $req->arquivos['arquivo'] ?? [];
        if (!is_array($arquivo)) {
            $arquivo = [];
        }

        try {
            Armazenamento::gravar($id, $arquivo, $usuario);
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            return Resposta::redirecionar('/demandas/' . $id . '?erro=' . rawurlencode($e->getMessage()));
        }

        return Resposta::redirecionar('/demandas/' . $id);
    }

    public function nova(Requisicao $req): Resposta
    {
        return $this->renderFormularioCaptura($req, []);
    }

    public function criar(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        $entrada = $this->entradaCaptura($req);
        try {
            $resultado = DemandasService::criar($entrada, $usuario, $ip);
        } catch (\InvalidArgumentException $e) {
            return $this->renderFormularioCaptura($req, [
                'entrada' => $entrada,
                'erro' => $e->getMessage(),
            ]);
        }

        if ($resultado['id'] === null && ($resultado['aviso'] ?? '') === DemandasService::MSG_DUPLICADO) {
            return $this->renderFormularioCaptura($req, [
                'entrada' => $entrada,
                'duplicado' => true,
                'aviso' => DemandasService::MSG_DUPLICADO,
            ]);
        }

        if ($resultado['id'] !== null) {
            return Resposta::redirecionar('/demandas/' . $resultado['id']);
        }

        return $this->renderFormularioCaptura($req, ['entrada' => $entrada]);
    }

    public function ver(Requisicao $req, int $id): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        $st = db()->prepare('SELECT id FROM demanda WHERE id = ?');
        $st->execute([$id]);
        if ($st->fetch() === false) {
            return Resposta::html(View::pagina('erros/404', 'Página não encontrada'), 404);
        }

        $demanda = DemandasService::porId($id, $usuario, $ip);
        if ($demanda === null) {
            return Resposta::html(View::entrada('erros/403', 'Sem permissão'), 403);
        }

        $podeEditar = Acesso::podeEditar($usuario, (int) $demanda['bloco_id']);
        $csrf = $req->sessao !== null ? Csrf::emitir($req->sessao) : '';
        $destinos = StatusDemanda::destinos((string) $demanda['status']);
        $subtarefas = $this->subtarefasDaDemanda($id);
        $resumoSub = $this->resumoSubtarefas($subtarefas);
        $timeline = $this->linhaDoTempo($id);
        $pessoas = PessoasService::listar(null);
        $hoje = (new \DateTimeImmutable('today', new \DateTimeZone('America/Sao_Paulo')))->format('Y-m-d');

        return Resposta::html(View::pagina('demandas_detalhe', (string) $demanda['titulo'], [
            'demanda' => $demanda,
            'cabecalho' => DemandasService::cabecalho($demanda),
            'responsaveis' => UsuariosService::ativos(),
            'acaoVencida' => ($demanda['proxima_acao_data'] ?? '') !== '' && $demanda['proxima_acao_data'] < $hoje,
            'destinos' => $destinos,
            'subtarefas' => $subtarefas,
            'resumoSub' => $resumoSub,
            'timeline' => $timeline,
            'pessoas' => $pessoas,
            'podeEditar' => $podeEditar,
            'csrf' => $csrf,
            'erro' => (string) ($req->query['erro'] ?? ''),
            'aviso' => (string) ($req->query['aviso'] ?? ''),
            'statusRotulos' => StatusDemanda::ROTULOS,
            'foco' => (string) ($req->query['foco'] ?? '') === 'proxima',
            'hoje' => $hoje,
            'delegacoes' => Delegacoes::listarDaDemanda($id, $usuario),
            'anexos' => Armazenamento::listar($id, $usuario),
            'roteiros' => Roteiros::listar(),
            'usuarios' => UsuariosService::ativos(),
            'usuario' => $usuario,
            'sessao' => $req->sessao,
        ], 'demandas'));
    }

    public function aplicarRoteiro(Requisicao $req, int $id): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        $templateId = (int) ($req->corpo['template_id'] ?? 0);
        try {
            Roteiros::aplicar($id, $templateId, $usuario, $ip);
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            return Resposta::redirecionar('/demandas/' . $id . '?erro=' . rawurlencode($e->getMessage()));
        }

        return Resposta::redirecionar('/demandas/' . $id);
    }

    public function novaDelegacao(Requisicao $req, int $id): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        try {
            Delegacoes::criar($id, $req->corpo, $usuario, $ip);
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            return Resposta::redirecionar('/demandas/' . $id . '?erro=' . rawurlencode($e->getMessage()));
        }

        return Resposta::redirecionar('/demandas/' . $id);
    }

    public function salvar(Requisicao $req, int $id): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        $entrada = $req->corpo;
        if (($entrada['feito'] ?? 0) == 1) {
            $entrada['feito'] = 1;
        }
        try {
            $resultado = DemandasService::atualizar($id, $entrada, $usuario, $ip);
        } catch (\InvalidArgumentException $e) {
            return Resposta::redirecionar('/demandas/' . $id . '?erro=' . rawurlencode($e->getMessage()));
        }

        $destino = '/demandas/' . $id;
        if (($resultado['aviso'] ?? '') !== null && $resultado['aviso'] !== '') {
            $destino .= '?aviso=' . rawurlencode((string) $resultado['aviso']);
        }

        return Resposta::redirecionar($destino);
    }

    public function novaSubtarefa(Requisicao $req, int $id): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        try {
            SubtarefasService::adicionar($id, $req->corpo, $usuario, $ip);
        } catch (\InvalidArgumentException $e) {
            return Resposta::redirecionar('/demandas/' . $id . '?erro=' . rawurlencode($e->getMessage()));
        }

        return Resposta::redirecionar('/demandas/' . $id);
    }

    public function editar(Requisicao $req, int $id): Resposta
    {
        return $this->renderEdicao($req, $id, null, '');
    }

    /** Salvar alterações dos dados da demanda (tela de edição). Status e próximo passo têm fluxo próprio. */
    public function salvarDados(Requisicao $req, int $id): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $campos = [
            'titulo', 'descricao', 'canal_origem', 'referencia_origem', 'bloco_id', 'tipo_id', 'solicitante_id',
            'responsavel_id', 'prazo_status', 'prazo_data', 'esforco_estimado_min', 'restrita_diretor', 'prioridade',
        ];
        $entrada = array_intersect_key($req->corpo, array_flip($campos));
        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        try {
            DemandasService::atualizar($id, $entrada, $usuario, $ip);
        } catch (\InvalidArgumentException $e) {
            return $this->renderEdicao($req, $id, $entrada, $e->getMessage());
        }

        return Resposta::redirecionar('/demandas/' . $id);
    }

    /** @param ?array<string,mixed> $entrada */
    private function renderEdicao(Requisicao $req, int $id, ?array $entrada, string $erro): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        $demanda = DemandasService::porId($id, $usuario, $ip);
        if ($demanda === null || !Acesso::podeEditar($usuario, (int) $demanda['bloco_id'])) {
            return Resposta::html(View::entrada('erros/403', 'Sem permissão'), 403);
        }

        $pessoas = array_values(array_filter(
            PessoasService::listar(null),
            static fn (array $p): bool => (int) ($p['ativo'] ?? 1) === 1 || (int) $p['id'] === (int) $demanda['solicitante_id']
        ));

        return Resposta::html(View::pagina('demandas_editar', 'Editar demanda', [
            'demanda' => $demanda,
            'valores' => ($entrada ?? []) + $demanda,
            'erro' => $erro,
            'origens' => DemandasService::ROTULOS_ORIGEM,
            'blocos' => BlocosService::listarPara($usuario),
            'tipos' => db()->query('SELECT id, nome FROM tipo_demanda WHERE ativo = 1 ORDER BY ordem, nome')->fetchAll(\PDO::FETCH_ASSOC),
            'responsaveis' => UsuariosService::ativos(),
            'pessoas' => $pessoas,
            'diretor' => ($usuario['papel'] ?? '') === 'diretor',
            'csrf' => $req->sessao !== null ? Csrf::emitir($req->sessao) : '',
            'usuario' => $usuario,
            'sessao' => $req->sessao,
        ], 'demandas'), $erro !== '' ? 422 : 200);
    }

    public function concluirSubtarefa(Requisicao $req, int $id, int $sub): Resposta
    {
        return $this->acaoSubtarefa($req, $id, $sub, SubtarefasService::concluir(...));
    }

    public function cancelarSubtarefa(Requisicao $req, int $id, int $sub): Resposta
    {
        return $this->acaoSubtarefa($req, $id, $sub, SubtarefasService::cancelar(...));
    }

    private function acaoSubtarefa(Requisicao $req, int $id, int $sub, \Closure $acao): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        $st = db()->prepare('SELECT demanda_id FROM subtarefa WHERE id = ?');
        $st->execute([$sub]);
        $row = $st->fetch(\PDO::FETCH_ASSOC);
        if ($row === false || (int) $row['demanda_id'] !== $id) {
            return Resposta::redirecionar('/demandas/' . $id . '?erro=' . rawurlencode('Subtarefa não encontrada.'));
        }

        try {
            $acao($sub, $usuario, $ip);
        } catch (\InvalidArgumentException $e) {
            return Resposta::redirecionar('/demandas/' . $id . '?erro=' . rawurlencode($e->getMessage()));
        }

        return Resposta::redirecionar('/demandas/' . $id);
    }

    public function novoSolicitante(Requisicao $req): Resposta
    {
        $autor = Auth::usuarioAtual($req->sessao);
        if ($autor === null) {
            return Resposta::redirecionar('/login');
        }

        $tipo = (string) ($req->corpo['tipo'] ?? '');
        if ($tipo !== 'interno' && $tipo !== 'externo') {
            return new Resposta(422, 'Tipo inválido.', ['Content-Type' => 'text/plain; charset=utf-8']);
        }

        $nome = trim((string) ($req->corpo['nome'] ?? ''));
        if ($nome === '') {
            return new Resposta(422, 'Nome é obrigatório.', ['Content-Type' => 'text/plain; charset=utf-8']);
        }

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        $id = PessoasService::criar(['nome' => $nome, 'tipo' => $tipo], (int) $autor['id'], $ip);

        return Resposta::json(['id' => $id, 'nome' => $nome]);
    }

    /** @param array<string,mixed> $extras */
    private function renderFormularioCaptura(Requisicao $req, array $extras): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $diretor = ($usuario['papel'] ?? '') === 'diretor';
        $blocos = BlocosService::listarPara($usuario);
        $tipos = db()->query('SELECT id, nome FROM tipo_demanda WHERE ativo = 1 ORDER BY ordem, nome')->fetchAll(\PDO::FETCH_ASSOC);
        $responsaveis = UsuariosService::ativos();
        $csrf = $req->sessao !== null ? Csrf::emitir($req->sessao) : '';
        $entrada = (array) ($extras['entrada'] ?? []);

        return Resposta::html(View::pagina('demandas_form', 'Capturar demanda', array_merge([
            'origens' => DemandasService::ROTULOS_ORIGEM,
            'blocos' => $blocos,
            'tipos' => $tipos,
            'responsaveis' => $responsaveis,
            'diretor' => $diretor,
            'csrf' => $csrf,
            'entrada' => $entrada,
            'erro' => (string) ($extras['erro'] ?? ''),
            'aviso' => (string) ($extras['aviso'] ?? ''),
            'duplicado' => (bool) ($extras['duplicado'] ?? false),
            'usuario' => $usuario,
            'sessao' => $req->sessao,
        ], []), 'demandas'));
    }

    /** @return array<string,mixed> */
    private function entradaCaptura(Requisicao $req): array
    {
        $corpo = $req->corpo;

        return [
            'titulo' => (string) ($corpo['titulo'] ?? ''),
            'canal_origem' => (string) ($corpo['canal_origem'] ?? ''),
            'referencia_origem' => (string) ($corpo['referencia_origem'] ?? ''),
            'prazo_status' => (string) ($corpo['prazo_status'] ?? ''),
            'prazo_data' => (string) ($corpo['prazo_data'] ?? ''),
            'proxima_acao' => (string) ($corpo['proxima_acao'] ?? ''),
            'proxima_acao_data' => (string) ($corpo['proxima_acao_data'] ?? ''),
            'bloco_id' => $corpo['bloco_id'] ?? '',
            'descricao' => (string) ($corpo['descricao'] ?? ''),
            'tipo_id' => $corpo['tipo_id'] ?? '',
            'solicitante_id' => $corpo['solicitante_id'] ?? '',
            'solicitante_nome' => (string) ($corpo['solicitante_nome'] ?? ''),
            'responsavel_id' => $corpo['responsavel_id'] ?? '',
            'esforco_estimado_min' => $corpo['esforco_estimado_min'] ?? '',
            'restrita_diretor' => $corpo['restrita_diretor'] ?? '',
            'prioridade' => $corpo['prioridade'] ?? '',
            'confirmar_duplicidade' => (int) ($corpo['confirmar_duplicidade'] ?? 0),
        ];
    }

    /** @return list<array<string,mixed>> */
    private function subtarefasDaDemanda(int $demandaId): array
    {
        $st = db()->prepare(
            'SELECT s.*, u.nome AS responsavel_nome
             FROM subtarefa s LEFT JOIN usuario u ON u.id = s.responsavel_id
             WHERE s.demanda_id = ? ORDER BY s.ordem, s.id'
        );
        $st->execute([$demandaId]);

        return $st->fetchAll(\PDO::FETCH_ASSOC);
    }

    /**
     * @param list<array<string,mixed>> $subtarefas
     * @return array{feitas:int,total:int,minutos:int}
     */
    private function resumoSubtarefas(array $subtarefas): array
    {
        $feitas = 0;
        $total = 0;
        $minutos = 0;
        foreach ($subtarefas as $sub) {
            $status = (string) ($sub['status'] ?? '');
            if ($status === 'cancelada') {
                continue;
            }
            $total++;
            if ($status === 'concluida') {
                $feitas++;
                continue;
            }
            $minutos += (int) ($sub['esforco_min'] ?? 0);
        }

        return ['feitas' => $feitas, 'total' => $total, 'minutos' => $minutos];
    }

    /** @return list<array<string,mixed>> */
    private function linhaDoTempo(int $demandaId): array
    {
        $st = db()->prepare(
            "SELECT m.*, u.nome AS usuario_nome
             FROM movimentacao m
             LEFT JOIN usuario u ON u.id = m.usuario_id
             WHERE (m.entidade = 'demanda' AND m.entidade_id = ?)
                OR (m.entidade = 'subtarefa' AND m.entidade_id IN (
                    SELECT id FROM subtarefa WHERE demanda_id = ?
                ))
             ORDER BY m.criado_em DESC"
        );
        $st->execute([$demandaId, $demandaId]);
        $linhas = [];
        $fuso = new \DateTimeZone('America/Sao_Paulo');
        foreach ($st->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $dt = new \DateTimeImmutable((string) $row['criado_em'], $fuso);
            $row['quando'] = $dt->format('d/m/Y H:i');
            $campo = (string) $row['campo'];
            $row['campo_rotulo'] = $row['entidade'] === 'subtarefa'
                ? 'Subtarefa'
                : (DemandasService::ROTULOS_CAMPO[$campo] ?? $campo);
            $row['antes'] = DemandasService::valorLegivel($campo, $row['valor_anterior'] !== null ? (string) $row['valor_anterior'] : null);
            $row['depois'] = DemandasService::valorLegivel($campo, $row['valor_novo'] !== null ? (string) $row['valor_novo'] : null);
            $linhas[] = $row;
        }

        return $linhas;
    }
}