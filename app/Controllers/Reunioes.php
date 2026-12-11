<?php
declare(strict_types=1);

namespace Controllers;

use Http\Requisicao;
use Http\Resposta;
use Http\View;
use Services\Auth;
use Services\Csrf;
use Services\Reunioes as ReunioesService;
use Services\Roteiros;
use Services\Usuarios as UsuariosService;

final class Reunioes
{
    public function lista(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $podeGravar = in_array($usuario['papel'] ?? '', ['diretor', 'servidor'], true);

        return Resposta::html(View::pagina('reunioes_lista', 'Reuniões', [
            'reunioes' => ReunioesService::listar($usuario),
            'pode_gravar' => $podeGravar,
            'usuario' => $usuario,
            'sessao' => $req->sessao,
        ], 'reunioes'));
    }

    public function nova(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $csrf = $req->sessao !== null ? Csrf::emitir($req->sessao) : '';

        return Resposta::html(View::pagina('reunioes_form', 'Nova reunião', [
            'csrf' => $csrf,
            'erro' => (string) ($req->query['erro'] ?? ''),
            'entrada' => [],
            'usuario' => $usuario,
            'sessao' => $req->sessao,
        ], 'reunioes'));
    }

    public function criar(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        try {
            $id = ReunioesService::criar($req->corpo, $usuario, $ip);
        } catch (\InvalidArgumentException $e) {
            return Resposta::redirecionar('/reunioes/nova?erro=' . rawurlencode($e->getMessage()));
        } catch (\RuntimeException $e) {
            return Resposta::redirecionar('/reunioes/nova?erro=' . rawurlencode($e->getMessage()));
        }

        return Resposta::redirecionar('/reunioes/' . $id);
    }

    public function editar(Requisicao $req, int $id): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        try {
            $ata = ReunioesService::ata($id, $usuario);
        } catch (\RuntimeException) {
            return Resposta::html(View::pagina('erros/404', 'Página não encontrada'), 404);
        }

        if ($ata['status'] !== 'agendada') {
            return Resposta::redirecionar('/reunioes/' . $id . '?erro=' . rawurlencode('Só é possível editar reuniões agendadas.'));
        }

        $csrf = $req->sessao !== null ? Csrf::emitir($req->sessao) : '';
        $dtLocal = '';
        if ($ata['data_hora'] !== '') {
            $dt = \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $ata['data_hora']);
            if ($dt !== false) {
                $dtLocal = $dt->format('Y-m-d\TH:i');
            }
        }

        return Resposta::html(View::pagina('reunioes_form', 'Editar reunião', [
            'csrf' => $csrf,
            'erro' => (string) ($req->query['erro'] ?? ''),
            'reuniao_id' => $id,
            'entrada' => [
                'titulo' => $ata['titulo'],
                'data_hora' => $dtLocal,
                'local' => $ata['local'],
                'pauta' => $ata['pauta'],
                'calendario_destino' => $ata['calendario_destino'],
            ],
            'usuario' => $usuario,
            'sessao' => $req->sessao,
        ], 'reunioes'));
    }

    public function atualizar(Requisicao $req, int $id): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        try {
            ReunioesService::atualizar($id, $req->corpo, $usuario, (string) ($req->servidor['REMOTE_ADDR'] ?? ''));
        } catch (\InvalidArgumentException $e) {
            return Resposta::redirecionar('/reunioes/' . $id . '/editar?erro=' . rawurlencode($e->getMessage()));
        } catch (\RuntimeException $e) {
            return Resposta::redirecionar('/reunioes/' . $id . '/editar?erro=' . rawurlencode($e->getMessage()));
        }

        return Resposta::redirecionar('/reunioes/' . $id);
    }

    public function ver(Requisicao $req, int $id): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        try {
            $ata = ReunioesService::ata($id, $usuario);
        } catch (\RuntimeException) {
            return Resposta::html(View::pagina('erros/404', 'Página não encontrada'), 404);
        }

        $podeGravar = in_array($usuario['papel'] ?? '', ['diretor', 'servidor'], true);
        $csrf = $req->sessao !== null ? Csrf::emitir($req->sessao) : '';

        return Resposta::html(View::pagina('reuniao', (string) $ata['titulo'], [
            'ata' => $ata,
            'usuarios' => UsuariosService::ativos(),
            'pode_gravar' => $podeGravar,
            'csrf' => $csrf,
            'erro' => (string) ($req->query['erro'] ?? ''),
            'usuario' => $usuario,
            'sessao' => $req->sessao,
        ], 'reunioes'));
    }

    public function adicionarDecisao(Requisicao $req, int $id): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        try {
            ReunioesService::adicionarDecisao($id, (string) ($req->corpo['texto'] ?? ''), $usuario);
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            return Resposta::redirecionar('/reunioes/' . $id . '?erro=' . rawurlencode($e->getMessage()));
        }

        return Resposta::redirecionar('/reunioes/' . $id);
    }

    public function converterItem(Requisicao $req, int $id, int $item): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        try {
            ReunioesService::converter($item, $req->corpo, $usuario, $ip);
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            return Resposta::redirecionar('/reunioes/' . $id . '?erro=' . rawurlencode($e->getMessage()));
        }

        return Resposta::redirecionar('/reunioes/' . $id);
    }

    public function descartarItem(Requisicao $req, int $id, int $item): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        try {
            ReunioesService::descartar($item, (string) ($req->corpo['motivo'] ?? ''), $usuario);
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            return Resposta::redirecionar('/reunioes/' . $id . '?erro=' . rawurlencode($e->getMessage()));
        }

        return Resposta::redirecionar('/reunioes/' . $id);
    }

    public function encerrar(Requisicao $req, int $id): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        $ip = (string) ($req->servidor['REMOTE_ADDR'] ?? '');
        try {
            ReunioesService::encerrar($id, $usuario, $ip);
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            return Resposta::redirecionar('/reunioes/' . $id . '?erro=' . rawurlencode($e->getMessage()));
        }

        return Resposta::redirecionar('/reunioes/' . $id);
    }

    public function roteiros(Requisicao $req): Resposta
    {
        $usuario = Auth::usuarioAtual($req->sessao);
        if ($usuario === null) {
            return Resposta::redirecionar('/login');
        }

        return Resposta::html(View::pagina('roteiros', 'Roteiros', [
            'roteiros' => Roteiros::listar(),
            'usuario' => $usuario,
            'sessao' => $req->sessao,
        ], 'admin'));
    }
}