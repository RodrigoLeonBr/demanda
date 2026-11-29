<?php
declare(strict_types=1);

define('RAIZ', dirname(__DIR__));
// APP_BASE em .env: vazio em dev, '/demanda' em produção.
// Lê .env diretamente pois env() ainda não está definida neste ponto.
(static function (): void {
    $val = getenv('APP_BASE');
    if ($val === false) {
        $ini = @parse_ini_file(RAIZ . '/.env', false, INI_SCANNER_RAW) ?: [];
        $val = $ini['APP_BASE'] ?? '';
    }
    define('BASE', rtrim((string) $val, '/'));
})();
date_default_timezone_set('America/Sao_Paulo');
mb_internal_encoding('UTF-8');

$logs = RAIZ . '/storage/logs';
is_dir($logs) || mkdir($logs, 0775, true);
ini_set('log_errors', '1');
ini_set('error_log', $logs . '/php.log');

// Namespace\Classe → app/Namespace/Classe.php (caso exato: produção é Linux).
spl_autoload_register(static function (string $classe): void {
    $arquivo = RAIZ . '/app/' . str_replace('\\', '/', $classe) . '.php';
    if (is_file($arquivo)) {
        require $arquivo;
    }
});

/** Variável de ambiente do processo tem prioridade sobre o arquivo .env. */
function env(string $chave, ?string $padrao = null): ?string
{
    static $arquivo = null;
    $arquivo ??= is_file(RAIZ . '/.env') ? (parse_ini_file(RAIZ . '/.env', false, INI_SCANNER_RAW) ?: []) : [];
    $valor = getenv($chave);
    return $valor !== false ? $valor : ($arquivo[$chave] ?? $padrao);
}

function conectar(?string $banco): PDO
{
    $dsn = 'mysql:host=' . env('DB_HOST') . ';port=' . env('DB_PORT', '3306') . ';charset=utf8mb4'
        . ($banco ? ";dbname={$banco}" : '');
    return new PDO($dsn, env('DB_USER'), env('DB_PASS'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = conectar(env('DB_NAME'));
        // ponytail: offset fixo; São Paulo sem horário de verão desde 2019. Trocar por 'America/Sao_Paulo' se o MySQL de produção tiver as tabelas de fuso.
        $pdo->query("SET time_zone = '-03:00'");
    }
    return $pdo;
}

function e(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
/** URL de asset com a data do arquivo: deploy novo invalida o cache do navegador. */
function asset(string $caminho): string
{
    return BASE . $caminho . '?v=' . (int) @filemtime(RAIZ . '/public' . $caminho);
}
