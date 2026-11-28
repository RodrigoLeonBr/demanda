<?php
declare(strict_types=1);

/**
 * Aplica, em ordem de nome, as migrações .sql ainda não registradas em controle_migracao.
 * @return list<string> versões aplicadas nesta chamada
 */
function migrar(PDO $pdo, string $pasta): array
{
    try {
        $aplicadas = $pdo->query('SELECT versao FROM controle_migracao')->fetchAll(PDO::FETCH_COLUMN);
    } catch (PDOException) {
        $aplicadas = [];
    }

    $arquivos = glob($pasta . '/*.sql');
    sort($arquivos);
    $novas = [];

    foreach ($arquivos as $arquivo) {
        $versao = basename($arquivo, '.sql');
        if (in_array($versao, $aplicadas, true)) {
            continue;
        }
        // ponytail: divide por ';' no fim da linha; não use ';' no fim de linha dentro de strings nas migrações.
        // DDL no MySQL não é transacional: se falhar no meio, corrija o banco à mão antes de rodar de novo.
        foreach (preg_split('/;\s*$/m', file_get_contents($arquivo)) as $sql) {
            if (trim($sql) !== '') {
                $pdo->query($sql);
            }
        }
        $pdo->prepare('INSERT INTO controle_migracao (versao) VALUES (?)')->execute([$versao]);
        $novas[] = $versao;
    }

    return $novas;
}