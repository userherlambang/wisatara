<?php
declare(strict_types=1);

/**
 * WISATARA Database Configuration
 * Compatible with InfinityFree, cPanel, Railway, Render, and local XAMPP.
 * Reads credentials from:
 * 1. .env file in project root (loaded into getenv / $_ENV / $_SERVER)
 * 2. Environment variables (WISATARA_DB_*, DB_*, MYSQL_URL, DATABASE_URL)
 * 3. Optional config/db_secrets.php
 * 4. Local XAMPP defaults (only when not configured)
 */

function wisataraEnv(string $key, ?string $default = null): ?string
{
    if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
        return (string)$_ENV[$key];
    }
    if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
        return (string)$_SERVER[$key];
    }
    $val = getenv($key);
    if ($val !== false && $val !== '') {
        return (string)$val;
    }
    return $default;
}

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
        if ($key !== '' && wisataraEnv($key) === null) {
            @putenv("{$key}={$val}");
            $_ENV[$key] = $val;
            $_SERVER[$key] = $val;
        }
    }
}

loadWisataraEnvFile(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');

$dbSecretsFile = __DIR__ . '/db_secrets.php';
if (is_file($dbSecretsFile)) {
    require_once $dbSecretsFile;
}

$dbUrl = wisataraEnv('MYSQL_URL') ?: wisataraEnv('DATABASE_URL') ?: '';
$parsedUrl = $dbUrl !== '' ? parse_url($dbUrl) : false;

$defaultHost = is_array($parsedUrl) && !empty($parsedUrl['host']) ? $parsedUrl['host'] : '127.0.0.1';
$defaultPort = is_array($parsedUrl) && !empty($parsedUrl['port']) ? (string)$parsedUrl['port'] : '3306';
$defaultName = is_array($parsedUrl) && !empty($parsedUrl['path']) ? ltrim($parsedUrl['path'], '/') : 'wisatara_db';
$defaultUser = is_array($parsedUrl) && !empty($parsedUrl['user']) ? urldecode($parsedUrl['user']) : 'root';
$defaultPass = is_array($parsedUrl) && isset($parsedUrl['pass']) ? urldecode($parsedUrl['pass']) : '';

define('WISATARA_DB_HOST', wisataraEnv('WISATARA_DB_HOST') ?: wisataraEnv('DB_HOST') ?: (defined('DB_SECRET_HOST') ? DB_SECRET_HOST : $defaultHost));
define('WISATARA_DB_PORT', wisataraEnv('WISATARA_DB_PORT') ?: wisataraEnv('DB_PORT') ?: (defined('DB_SECRET_PORT') ? DB_SECRET_PORT : $defaultPort));
define('WISATARA_DB_NAME', wisataraEnv('WISATARA_DB_NAME') ?: wisataraEnv('DB_NAME') ?: (defined('DB_SECRET_NAME') ? DB_SECRET_NAME : $defaultName));
define('WISATARA_DB_USER', wisataraEnv('WISATARA_DB_USER') ?: wisataraEnv('DB_USER') ?: (defined('DB_SECRET_USER') ? DB_SECRET_USER : $defaultUser));

$resolvedPass = wisataraEnv('WISATARA_DB_PASS');
if ($resolvedPass === null) {
    $resolvedPass = wisataraEnv('DB_PASS');
}
if ($resolvedPass === null) {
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
            PDO::ATTR_TIMEOUT            => 6,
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
