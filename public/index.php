<?php
declare(strict_types=1);

use Http\Requisicao;
use Http\Resposta;
use Http\Roteador;

require dirname(__DIR__) . '/app/bootstrap.php';

$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
// Sessões em storage/ (fora do /tmp compartilhado do HostGator) e vivas no servidor pelo prazo de "manter conectado".
$pastaSessoes = RAIZ . '/storage/sessions';
if (!is_dir($pastaSessoes)) {
    @mkdir($pastaSessoes, 0700, true);
}
session_save_path($pastaSessoes);
ini_set('session.gc_maxlifetime', (string) Http\Sessao::LEMBRAR_SEG);
session_set_cookie_params(Http\Sessao::parametrosCookie($https));
// Endpoints de máquina (Bearer/HMAC) não usam sessão: sem arquivo de sessão nem Set-Cookie. Mesmo cálculo de caminho de Requisicao::doAmbiente.
$caminho = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (BASE !== '' && str_starts_with($caminho, BASE)) {
    $caminho = substr($caminho, strlen(BASE));
}
$caminho = rtrim($caminho, '/') ?: '/';
if (!in_array($caminho, ['/mcp', '/oauth/token'], true) && !str_starts_with($caminho, '/api/v1/') && !str_starts_with($caminho, '/.well-known/')) {
    session_start();
}

try {
    $resposta = (new Roteador(require RAIZ . '/app/rotas.php'))->despachar(Requisicao::doAmbiente());
} catch (Throwable $erro) {
    error_log((string) $erro);
    $resposta = Resposta::html('<!DOCTYPE html><html lang="pt-BR"><meta charset="utf-8"><title>Erro · SCDA</title><h1>Erro interno</h1><p>Tente de novo. Se persistir, avise o Diretor.</p></html>', 500);
}
$resposta->enviar();