<?php
declare(strict_types=1);

/**
 * WISATARA Database Configuration
 * Supports (in priority order):
 * 1. Environment variables (WISATARA_DB_*, DB_*, MYSQL_URL, DATABASE_URL)
 * 2. Optional .env file in project root
 * 3. Optional config/db_secrets.php
 * 4. Local XAMPP defaults (127.0.0.1 / wisatara_db / root / '')
 */

function loadWisataraEnvFile(string $envPath): void
{
    if (!is_file($envPath) || !is_readable($envPath)) {
        return;
    }
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return;
    }
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        $eqPos = strpos($line, '=');
        if ($eqPos === false) {
            continue;
        }
        $key = trim(substr($line, 0, $eqPos));
        $val = trim(substr($line, $eqPos + 1));
        $val = trim($val, "\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv("{$key}={$val}");
            $_ENV[$key] = $val;
        }
    }
}

loadWisataraEnvFile(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');

$dbSecretsFile = __DIR__ . '/db_secrets.php';
if (is_file($dbSecretsFile)) {
    require_once $dbSecretsFile;
}

// Parse MYSQL_URL or DATABASE_URL if provided (e.g. Railway / Render / Heroku)
$dbUrl = getenv('MYSQL_URL') ?: getenv('DATABASE_URL') ?: '';
$parsedUrl = $dbUrl !== '' ? parse_url($dbUrl) : false;

$defaultHost = is_array($parsedUrl) && !empty($parsedUrl['host']) ? $parsedUrl['host'] : '127.0.0.1';
$defaultPort = is_array($parsedUrl) && !empty($parsedUrl['port']) ? (string)$parsedUrl['port'] : '3306';
$defaultName = is_array($parsedUrl) && !empty($parsedUrl['path']) ? ltrim($parsedUrl['path'], '/') : 'wisatara_db';
$defaultUser = is_array($parsedUrl) && !empty($parsedUrl['user']) ? urldecode($parsedUrl['user']) : 'root';
$defaultPass = is_array($parsedUrl) && isset($parsedUrl['pass']) ? urldecode($parsedUrl['pass']) : '';

define('WISATARA_DB_HOST', getenv('WISATARA_DB_HOST') ?: getenv('DB_HOST') ?: (defined('DB_SECRET_HOST') ? DB_SECRET_HOST : $defaultHost));
define('WISATARA_DB_PORT', getenv('WISATARA_DB_PORT') ?: getenv('DB_PORT') ?: (defined('DB_SECRET_PORT') ? DB_SECRET_PORT : $defaultPort));
define('WISATARA_DB_NAME', getenv('WISATARA_DB_NAME') ?: getenv('DB_NAME') ?: (defined('DB_SECRET_NAME') ? DB_SECRET_NAME : $defaultName));
define('WISATARA_DB_USER', getenv('WISATARA_DB_USER') ?: getenv('DB_USER') ?: (defined('DB_SECRET_USER') ? DB_SECRET_USER : $defaultUser));

$resolvedPass = getenv('WISATARA_DB_PASS');
if ($resolvedPass === false) {
    $resolvedPass = getenv('DB_PASS');
}
if ($resolvedPass === false) {
    $resolvedPass = defined('DB_SECRET_PASS') ? DB_SECRET_PASS : $defaultPass;
}
define('WISATARA_DB_PASS', (string)$resolvedPass);

$GLOBALS['WISATARA_DB_LAST_ERROR'] = null;

function getDbLastError(): ?string
{
    return $GLOBALS['WISATARA_DB_LAST_ERROR'] ?? null;
}

/**
 * Returns a shared PDO connection to wisatara_db, or null if unavailable.
 */
function getDbConnection(bool $selectDb = true): ?PDO
{
    static $pdo = null;
    if ($selectDb && $pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = $selectDb
        ? sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', WISATARA_DB_HOST, WISATARA_DB_PORT, WISATARA_DB_NAME)
        : sprintf('mysql:host=%s;port=%s;charset=utf8mb4', WISATARA_DB_HOST, WISATARA_DB_PORT);

    try {
        $conn = new PDO($dsn, WISATARA_DB_USER, WISATARA_DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 5,
        ]);
        $GLOBALS['WISATARA_DB_LAST_ERROR'] = null;
        if ($selectDb) {
            $pdo = $conn;
        }
        return $conn;
    } catch (PDOException $e) {
        $GLOBALS['WISATARA_DB_LAST_ERROR'] = $e->getMessage();
        return null;
    }
}
