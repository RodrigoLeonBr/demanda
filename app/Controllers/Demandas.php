<?php
declare(strict_types=1);

namespace Controllers;

use Http\Requisicao;
use Http\Resposta;
use Http\View;
use Services\Auth;
use Services\Blocos as BlocosService;
use Services\Demandas as DemandasService;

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

    private function renderLista(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $origemRaw = (string) ($req->query['origem'] ?? '');
        $origemFiltro = DemandasService::origemValida($origemRaw) ? $origemRaw : '';
        $filtros = $origemFiltro !== '' ? ['canal_origem' => $origemFiltro] : [];

        $busca = trim((string) ($req->query['q'] ?? ''));
        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');

        if (DemandasService::digitos($busca) !== '') {
            $achados = DemandasService::buscar($busca, $usuario);
            $demandas = [];
            foreach ($achados as $achado) {
                $linha = DemandasService::porId((int) $achado['id'], $usuario, $ip);
                if ($linha === null) {
                    continue;
                }
                if ($origemFiltro !== '' && (string) $linha['canal_origem'] !== $origemFiltro) {
                    continue;
                }
                $demandas[] = $linha;
            }
        } else {
            $demandas = DemandasService::listar($usuario, $filtros);
        }

        $blocosPorId = [];
        foreach (BlocosService::listarPara($usuario) as $bloco) {
            $blocosPorId[(int) $bloco['id']] = $bloco;
        }

        $diretor = ($usuario['papel'] ?? '') === 'diretor';
        $hoje = (new \DateTimeImmutable('today', new \DateTimeZone('America/Sao_Paulo')))->format('Y-m-d');

        return Resposta::html(View::pagina('demandas_lista', 'Demandas', [
            'demandas' => $demandas,
            'blocosPorId' => $blocosPorId,
            'origemFiltro' => $origemFiltro,
            'busca' => $busca,
            'diretor' => $diretor,
            'hoje' => $hoje,
            'origens' => [
                '1doc' => '1DOC',
                'email' => 'E-mail',
                'whatsapp' => 'WhatsApp',
                'presencial' => 'Presencial/Verbal',
                'reuniao' => 'Reunião',
                'interno' => 'Interno',
                'outro' => 'Outro',
            ],
            'statusRotulos' => [
                'entrada' => 'Entrada',
                'triagem' => 'Triagem',
                'em_execucao' => 'Em execução',
                'aguardando_terceiros' => 'Aguardando terceiros',
                'em_revisao' => 'Em revisão',
                'concluida' => 'Concluída',
                'arquivada' => 'Arquivada',
            ],
            'usuario' => $usuario,
            'sessao' => $req->sessao,
        ], 'demandas'));
    }
}