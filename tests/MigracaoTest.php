<?php
declare(strict_types=1);

const TABELAS_FASE1 = [
    'alerta', 'ata_item', 'bloco', 'cobranca', 'configuracao', 'contrato_convenio', 'controle_migracao',
    'delegacao', 'demanda', 'documento', 'documento_indice', 'importacao_log', 'movimentacao',
    'pessoa_orgao', 'redefinicao_senha', 'reuniao', 'reuniao_participante', 'subtarefa', 'template_quebra', 'tentativa_login',
    'tipo_demanda', 'usuario', 'usuario_bloco', 'visao_salva',
];

function tabelasDoBanco(): array
{
    return db()->query(
        'SELECT TABLE_NAME, ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()'
    )->fetchAll(PDO::FETCH_UNIQUE);
}

function test_us002_banco_vazio_recebe_todas_as_tabelas_innodb_utf8mb4(): void
{
    $tabelas = tabelasDoBanco();
    foreach (TABELAS_FASE1 as $nome) {
        confere(isset($tabelas[$nome]), "falta a tabela {$nome}");
        igual('InnoDB', $tabelas[$nome]['ENGINE'], $nome);
        confere(str_starts_with($tabelas[$nome]['TABLE_COLLATION'], 'utf8mb4'), "{$nome} não é utf8mb4");
    }
}

function test_us002_rodar_de_novo_nao_aplica_nada(): void
{
    igual([], migrar(db(), RAIZ . '/database/migrations'));
}

function test_us002_cada_arquivo_fica_registrado_em_controle_migracao(): void
{
    $arquivos = array_map(fn ($a) => basename($a, '.sql'), glob(RAIZ . '/database/migrations/*.sql'));
    sort($arquivos);
    $registradas = db()->query('SELECT versao FROM controle_migracao ORDER BY versao')->fetchAll(PDO::FETCH_COLUMN);
    igual($arquivos, $registradas);
}

function test_us058_documento_indice_tem_fulltext_e_responde_vazio(): void
{
    $fulltext = db()->query(
        "SELECT COUNT(*) FROM information_schema.STATISTICS
          WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'documento_indice' AND INDEX_TYPE = 'FULLTEXT'"
    )->fetchColumn();
    confere((int) $fulltext > 0, 'documento_indice sem índice FULLTEXT');
    igual(0, (int) db()->query('SELECT COUNT(*) FROM documento_indice')->fetchColumn());
}

function colunaExiste(string $tabela, string $coluna): bool
{
    $st = db()->prepare(
        'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    $st->execute([$tabela, $coluna]);
    return (int) $st->fetchColumn() === 1;
}

function test_m011_colunas_novas(): void
{
    foreach ([
        ['bloco', 'sigla'], ['bloco', 'paleta'], ['usuario_bloco', 'responsavel'],
        ['usuario', 'senha_alterada_em'], ['tentativa_login', 'user_agent'],
        ['delegacao', 'resposta'], ['documento', 'delegacao_id'],
    ] as [$tabela, $coluna]) {
        confere(colunaExiste($tabela, $coluna), "falta {$tabela}.{$coluna}");
    }
}

function test_m011_doze_blocos_com_sigla_e_paleta_mais_a_classificar(): void
{
    $blocos = db()->query('SELECT ordem, nome, sigla, paleta FROM bloco ORDER BY ordem')->fetchAll();
    igual(13, count($blocos));
    igual(['TCE', 7], [$blocos[6]['sigla'], (int) $blocos[6]['paleta']], 'bloco de ordem 7');
    foreach (array_slice($blocos, 0, 12) as $i => $b) {
        igual($i + 1, (int) $b['paleta'], "paleta de {$b['nome']}");
        confere($b['sigla'] !== null && $b['sigla'] !== '', "sem sigla: {$b['nome']}");
    }
    igual('A classificar', $blocos[12]['nome']);
    igual(null, $blocos[12]['paleta']);
}

function test_m011_semaforo_atencao_em_d7(): void
{
    igual('7', db()->query("SELECT valor FROM configuracao WHERE chave = 'dias_prazo_atencao'")->fetchColumn());
}

function test_m011_redefinicao_senha_token_unico(): void
{
    db()->prepare('INSERT INTO usuario (nome, email, senha_hash) VALUES (?, ?, ?)')
        ->execute(['T', 't@saudeamericana.com.br', 'x']);
    $uid = (int) db()->lastInsertId();
    $ins = db()->prepare('INSERT INTO redefinicao_senha (usuario_id, token_hash, expira_em) VALUES (?, ?, NOW() + INTERVAL 30 MINUTE)');
    $ins->execute([$uid, str_repeat('a', 64)]);
    try {
        $ins->execute([$uid, str_repeat('a', 64)]);
        confere(false, 'token_hash repetido deveria falhar');
    } catch (PDOException $erro) {
        igual('23000', $erro->getCode());
    }
}