<?php
declare(strict_types=1);

use Services\Auth;

function test_us003_dominio_fora_de_saudeamericana_rejeitado(): void
{
    $r = Auth::entrar('a@gmail.com', 'senha1234abcd', '10.0.0.1', 'teste', sessaoVazia());
    igual(false, $r['ok']);
    igual(Auth::MSG_DOMINIO, $r['erro']);
}

function test_us003_senha_errada_msg_generica(): void
{
    criarUsuario('ana@saudeamericana.com.br');
    $r = Auth::entrar('ana@saudeamericana.com.br', 'errada1234abcd', '10.0.0.2', 'ua', sessaoVazia());
    igual(false, $r['ok']);
    confere(str_starts_with((string) $r['erro'], Auth::MSG_GENERICA), (string) $r['erro']);
    $r2 = Auth::entrar('ninguem@saudeamericana.com.br', 'senha1234abcd', '10.0.0.3', 'ua', sessaoVazia());
    confere(str_starts_with((string) $r2['erro'], Auth::MSG_GENERICA), (string) $r2['erro']);
}

function test_us003_inativo_negado(): void
{
    criarUsuario('inativo@saudeamericana.com.br', 'servidor', 'senha1234abcd', 0);
    $r = Auth::entrar('inativo@saudeamericana.com.br', 'senha1234abcd', '10.0.0.4', 'ua', sessaoVazia());
    igual(false, $r['ok']);
    confere(str_starts_with((string) $r['erro'], Auth::MSG_GENERICA), (string) $r['erro']);
    $motivo = db()->prepare('SELECT motivo FROM tentativa_login WHERE email = ?');
    $motivo->execute(['inativo@saudeamericana.com.br']);
    igual('inativo', $motivo->fetchColumn());
}

function test_us003_login_ok_grava_sessao(): void
{
    $id = criarUsuario('ok@saudeamericana.com.br');
    $vezes = 0;
    $dados = [];
    $sessao = new Http\Sessao($dados, static function () use (&$vezes): void {
        $vezes++;
    });
    $r = Auth::entrar('ok@saudeamericana.com.br', 'senha1234abcd', '10.0.0.5', 'ua-ok', $sessao);
    igual(true, $r['ok']);
    igual($id, $r['usuario_id']);
    igual($id, $sessao->get('usuario_id'));
    confere(is_string($sessao->get('entrada_em')) && $sessao->get('entrada_em') !== '', 'entrada_em');
    igual(1, $vezes);
}

function test_us005_sexta_tentativa_em_15min_bloqueia(): void
{
    criarUsuario('lock@saudeamericana.com.br');
    for ($i = 0; $i < 5; $i++) {
        Auth::entrar('lock@saudeamericana.com.br', 'errada1234abcd', '10.1.0.1', 'ua', sessaoVazia());
    }
    $r = Auth::entrar('lock@saudeamericana.com.br', 'senha1234abcd', '10.1.0.1', 'ua', sessaoVazia());
    igual(false, $r['ok']);
    confere(str_starts_with((string) $r['erro'], 'Acesso bloqueado até '), (string) $r['erro']);
}

function test_us005_bloqueio_expira(): void
{
    criarUsuario('expira@saudeamericana.com.br');
    $ins = db()->prepare('INSERT INTO tentativa_login (email, ip, user_agent, sucesso, motivo, criado_em) VALUES (?,?,?,?,?, NOW() - INTERVAL 16 MINUTE)');
    for ($i = 0; $i < 5; $i++) {
        $ins->execute(['expira@saudeamericana.com.br', '10.1.0.2', 'ua', 0, 'senha']);
    }
    $r = Auth::entrar('expira@saudeamericana.com.br', 'senha1234abcd', '10.1.0.2', 'ua', sessaoVazia());
    igual(true, $r['ok']);
}

function test_us005_bloqueio_por_ip(): void
{
    criarUsuario('vitima@saudeamericana.com.br');
    $ins = db()->prepare('INSERT INTO tentativa_login (email, ip, user_agent, sucesso, motivo) VALUES (?,?,?,?,?)');
    for ($i = 0; $i < 5; $i++) {
        $ins->execute(["outro{$i}@saudeamericana.com.br", '10.9.9.9', 'ua', 0, 'senha']);
    }
    $r = Auth::entrar('vitima@saudeamericana.com.br', 'senha1234abcd', '10.9.9.9', 'ua', sessaoVazia());
    igual(false, $r['ok']);
    confere(str_starts_with((string) $r['erro'], 'Acesso bloqueado até '), (string) $r['erro']);
}

function test_us005_tentativa_grava_email_ip_ua_resultado(): void
{
    criarUsuario('log@saudeamericana.com.br');
    Auth::entrar('log@saudeamericana.com.br', 'errada1234abcd', '10.2.2.2', 'NavegadorTeste', sessaoVazia());
    $st = db()->prepare('SELECT email, ip, user_agent, sucesso, motivo FROM tentativa_login WHERE email = ?');
    $st->execute(['log@saudeamericana.com.br']);
    $linha = $st->fetch();
    igual('log@saudeamericana.com.br', $linha['email']);
    igual('10.2.2.2', $linha['ip']);
    igual('NavegadorTeste', $linha['user_agent']);
    igual(0, (int) $linha['sucesso']);
    igual('senha', $linha['motivo']);
}

function test_us004_form_tem_token(): void
{
    $sessao = sessaoVazia();
    $r = (new Http\Roteador(require RAIZ . '/app/rotas.php'))->despachar(
        new Http\Requisicao('GET', '/login', [], [], [], $sessao)
    );
    igual(200, $r->status);
    contem('name="_csrf"', $r->corpo);
    contem('name="email"', $r->corpo);
}

function test_us004_post_sem_csrf_403_e_loga(): void
{
    $log = RAIZ . '/storage/logs/php.log';
    $pos = is_file($log) ? filesize($log) : 0;
    $r = (new Http\Roteador(require RAIZ . '/app/rotas.php'))->despachar(
        new Http\Requisicao('POST', '/login', [], ['email' => 'a@saudeamericana.com.br', 'senha' => 'x'], [], sessaoVazia())
    );
    igual(403, $r->status);
    contem('Token inválido', $r->corpo);
    contem('csrf recusado', substr((string) file_get_contents($log), $pos));
}

function test_us004_login_regenera_id(): void
{
    criarUsuario('regen@saudeamericana.com.br');
    $vezes = 0;
    $dados = [];
    $sessao = new Http\Sessao($dados, static function () use (&$vezes): void {
        $vezes++;
    });
    $token = Services\Csrf::emitir($sessao);
    $r = (new Http\Roteador(require RAIZ . '/app/rotas.php'))->despachar(new Http\Requisicao(
        'POST',
        '/login',
        [],
        ['email' => 'regen@saudeamericana.com.br', 'senha' => 'senha1234abcd', '_csrf' => $token],
        ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'teste'],
        $sessao
    ));
    igual(302, $r->status);
    igual('/', $r->cabecalhos['Location']);
    confere($vezes >= 1, 'deveria regenerar o id');
}

function test_us003_login_ok_redireciona_para_hoje(): void
{
    criarUsuario('hoje@saudeamericana.com.br', 'diretor');
    $sessao = sessaoVazia();
    $token = Services\Csrf::emitir($sessao);
    $r = (new Http\Roteador(require RAIZ . '/app/rotas.php'))->despachar(new Http\Requisicao(
        'POST',
        '/login',
        [],
        ['email' => 'hoje@saudeamericana.com.br', 'senha' => 'senha1234abcd', '_csrf' => $token],
        ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'teste'],
        $sessao
    ));
    igual([302, '/'], [$r->status, $r->cabecalhos['Location']]);
}

function test_r1_resposta_igual_email_inexistente(): void
{
    criarUsuario('existe@saudeamericana.com.br');
    $a = corpoPedido('existe@saudeamericana.com.br');
    $b = corpoPedido('naoexiste@saudeamericana.com.br');
    $norm = static fn (string $html): string => (string) preg_replace(
        '/name="_csrf" value="[^"]*"/',
        'name="_csrf" value="NORMALIZADO"',
        $html
    );
    igual($norm($a), $norm($b));
    contem('Se o e-mail estiver cadastrado, enviamos o link de redefinição.', $a);
    apagarEmlComConteudo('existe@saudeamericana.com.br');
}

function test_r1_token_expira_30min(): void
{
    $dir = RAIZ . '/storage/logs/mail';
    $antes = is_dir($dir) ? glob($dir . '/*.eml') ?: [] : [];
    $id = criarUsuario('prazo@saudeamericana.com.br');
    Services\Redefinicao::pedir('prazo@saudeamericana.com.br', '127.0.0.1', null);
    $minutos = db()->prepare('SELECT TIMESTAMPDIFF(MINUTE, NOW(), expira_em) FROM redefinicao_senha WHERE usuario_id = ?');
    $minutos->execute([$id]);
    $delta = (int) $minutos->fetchColumn();
    confere($delta >= 29 && $delta <= 30, "delta {$delta}");
    $depois = is_dir($dir) ? glob($dir . '/*.eml') ?: [] : [];
    $novos = array_values(array_diff($depois, $antes));
    confere($novos !== [], 'deveria gravar e-mail');
    foreach ($novos as $arquivo) {
        contem('/senha/nova?token=', (string) file_get_contents($arquivo));
        unlink($arquivo);
    }
}

function test_r2_politica_senha(): void
{
    $id = criarUsuario('pol@saudeamericana.com.br');
    $token = tokenDa($id);
    igual(
        'A senha precisa de 12 caracteres, com letras e números.',
        Services\Redefinicao::trocar($token, 'curta1', 'curta1')
    );
    igual(null, Services\Redefinicao::trocar($token, 'senha1234abcd', 'senha1234abcd'));
}

function test_r2_token_uso_unico(): void
{
    $id = criarUsuario('unico@saudeamericana.com.br');
    $token = tokenDa($id);
    igual(null, Services\Redefinicao::trocar($token, 'senha1234abcd', 'senha1234abcd'));
    igual('Este link venceu ou já foi usado.', Services\Redefinicao::trocar($token, 'senha1234abcd', 'senha1234abcd'));
}

function test_r2_sessao_anterior_a_troca_cai(): void
{
    $id = criarUsuario('cai@saudeamericana.com.br');
    $antiga = sessaoDe($id);
    $antiga->put('entrada_em', '2020-01-01 00:00:00');
    $token = tokenDa($id);
    igual(null, Services\Redefinicao::trocar($token, 'senha1234abcd', 'senha1234abcd'));
    igual(null, Services\Auth::usuarioAtual($antiga));
}

function apagarEmlComConteudo(string $trecho): void
{
    $dir = RAIZ . '/storage/logs/mail';
    if (!is_dir($dir)) {
        return;
    }
    foreach (glob($dir . '/*.eml') ?: [] as $arquivo) {
        if (str_contains((string) file_get_contents($arquivo), $trecho)) {
            unlink($arquivo);
        }
    }
}

function corpoPedido(string $email): string
{
    $sessao = sessaoVazia();
    $token = Services\Csrf::emitir($sessao);
    return (new Http\Roteador(require RAIZ . '/app/rotas.php'))->despachar(new Http\Requisicao(
        'POST',
        '/senha/pedir',
        [],
        ['email' => $email, '_csrf' => $token],
        ['REMOTE_ADDR' => '127.0.0.1'],
        $sessao
    ))->corpo;
}

function tokenDa(int $usuarioId): string
{
    $token = bin2hex(random_bytes(32));
    db()->prepare('INSERT INTO redefinicao_senha (usuario_id, token_hash, expira_em) VALUES (?, ?, NOW() + INTERVAL 30 MINUTE)')
        ->execute([$usuarioId, hash('sha256', $token)]);
    return $token;
}