<?php
declare(strict_types=1);

/**
 * WISATARA Database Configuration
 * Uses PHP Native PDO (MySQL) with UTF-8 MB4 encoding.
 */

define('WISATARA_DB_HOST', getenv('WISATARA_DB_HOST') ?: '127.0.0.1');
define('WISATARA_DB_PORT', getenv('WISATARA_DB_PORT') ?: '3306');
define('WISATARA_DB_NAME', getenv('WISATARA_DB_NAME') ?: 'wisatara_db');
define('WISATARA_DB_USER', getenv('WISATARA_DB_USER') ?: 'root');
define('WISATARA_DB_PASS', getenv('WISATARA_DB_PASS') !== false ? getenv('WISATARA_DB_PASS') : '');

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
        ]);
        if ($selectDb) {
            $pdo = $conn;
        }
        return $conn;
    } catch (PDOException $e) {
        return null;
    }
}
