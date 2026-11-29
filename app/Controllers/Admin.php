<?php
declare(strict_types=1);

namespace Controllers;

use Http\Requisicao;
use Http\Resposta;
use Http\View;
use Services\Auditoria;
use Services\Auth;
use Services\Configuracao;
use Services\Csrf;

final class Admin
{
    public function index(Requisicao $req): Resposta
    {
        $urlApps = env('APPS_SCRIPT_URL');

        return Resposta::html(View::pagina('admin', 'Administração', [
            'usuario' => Auth::usuarioAtual($req->sessao),
            'sessao' => $req->sessao,
            'operacao' => Auditoria::resumoOperacao(),
            'integracoes' => [
                'configurado' => $urlApps !== null && $urlApps !== '',
                'falhas_calendario' => Auditoria::contarFalhasCalendario(),
            ],
        ], 'admin'));
    }

    public function log(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        $aba = ($req->query['aba'] ?? '') === 'acessos' ? 'acessos' : 'alteracoes';
        $filtroUsuario = self::filtroUsuarioLog($req->query);
        $filtroBruto = is_scalar($req->query['usuario'] ?? '') ? (string) ($req->query['usuario'] ?? '') : '';

        return Resposta::html(View::pagina('log', 'Log de auditoria', [
            'usuario' => $usuario,
            'sessao' => $req->sessao,
            'aba' => $aba,
            'filtroUsuario' => $filtroBruto,
            'alteracoes' => $aba === 'alteracoes' ? Auditoria::listarAlteracoes($filtroUsuario) : [],
            'acessos' => $aba === 'acessos' ? Auditoria::listarAcessos() : [],
        ], 'admin'));
    }

    public function logCsv(Requisicao $req): Resposta
    {
        $csv = Auditoria::csvAlteracoes(self::filtroUsuarioLog($req->query));

        return new Resposta(200, $csv, ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /** @param array<string,mixed> $query */
    private static function filtroUsuarioLog(array $query): ?int
    {
        $bruto = $query['usuario'] ?? '';
        if (!is_scalar($bruto) || $bruto === '' || !preg_match('/^\d+$/', (string) $bruto)) {
            return null;
        }

        return (int) $bruto;
    }

    public function parametros(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        if ($req->metodo === 'POST') {
            $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
            $erro = Configuracao::salvarPrazos($req->corpo, (int) $usuario['id'], $ip);
            if ($erro !== null) {
                return $this->formularioParametros($req, $usuario, $erro);
            }

            return Resposta::redirecionar('/admin/parametros');
        }

        return $this->formularioParametros($req, $usuario, '');
    }

    /** @param array<string,mixed> $usuario */
    private function formularioParametros(Requisicao $req, array $usuario, string $erro): Resposta
    {
        $lista = Configuracao::listar();
        $editaveis = ['dias_prazo_atencao', 'dias_prazo_critico', 'dias_estagnacao'];
        $valores = [];
        $somenteLeitura = [];
        foreach ($lista as $linha) {
            if (in_array($linha['chave'], $editaveis, true)) {
                $valores[$linha['chave']] = $linha['valor'];
            } else {
                $somenteLeitura[] = $linha;
            }
        }

        if ($req->metodo === 'POST') {
            foreach ($editaveis as $chave) {
                if (isset($req->corpo[$chave]) && is_scalar($req->corpo[$chave])) {
                    $valores[$chave] = (string) $req->corpo[$chave];
                }
            }
        }

        $csrf = $req->sessao !== null ? Csrf::emitir($req->sessao) : '';

        return Resposta::html(View::pagina('parametros', 'Parâmetros', [
            'usuario' => $usuario,
            'sessao' => $req->sessao,
            'somenteLeitura' => $somenteLeitura,
            'valores' => $valores,
            'csrf' => $csrf,
            'erro' => $erro,
        ], 'admin'));
    }
}