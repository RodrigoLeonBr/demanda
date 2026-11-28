<?php
declare(strict_types=1);

const TABELAS_FASE1 = [
    'alerta', 'ata_item', 'bloco', 'cobranca', 'configuracao', 'contrato_convenio', 'controle_migracao',
    'delegacao', 'demanda', 'documento', 'documento_indice', 'importacao_log', 'movimentacao',
    'pessoa_orgao', 'reuniao', 'reuniao_participante', 'subtarefa', 'template_quebra', 'tentativa_login',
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