<?php
declare(strict_types=1);

function test_runner_usa_banco_de_teste(): void
{
    $banco = db()->query('SELECT DATABASE()')->fetchColumn();
    confere(str_ends_with((string) $banco, '_test'), "runner conectado em {$banco}");
}

function test_us001_env_prioriza_variavel_de_ambiente(): void
{
    putenv('SCDA_TESTE_X=ambiente');
    igual('ambiente', env('SCDA_TESTE_X'));
    putenv('SCDA_TESTE_X');
    igual('padrao', env('SCDA_TESTE_X', 'padrao'));
}

function test_us001_env_le_arquivo_env(): void
{
    confere(env('DB_HOST') !== null, 'DB_HOST deveria vir do .env');
}

function test_e_escapa_html(): void
{
    igual('&lt;b&gt;&quot;x&quot; &amp; &#039;y&#039;&lt;/b&gt;', e('<b>"x" & \'y\'</b>'));
    igual('', e(null));
}