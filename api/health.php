<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';

$pdo = getDbConnection(true);
$beachesCount = 0;
$reviewsCount = 0;

if ($pdo instanceof PDO) {
    try {
        $beachesCount = (int)$pdo->query("SELECT COUNT(*) FROM beaches")->fetchColumn();
        $reviewsCount = (int)$pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
    } catch (Throwable $e) {
        $GLOBALS['WISATARA_DB_LAST_ERROR'] = $e->getMessage();
        $pdo = null;
    }
}

$root = dirname(__DIR__);
echo json_encode([
    'status' => $pdo instanceof PDO ? 'ok' : 'db_disconnected',
    'db_connected' => $pdo instanceof PDO,
    'db_host' => WISATARA_DB_HOST,
    'db_port' => WISATARA_DB_PORT,
    'db_name' => WISATARA_DB_NAME,
    'beaches_count' => $beachesCount,
    'reviews_count' => $reviewsCount,
    'db_error' => $pdo instanceof PDO ? null : getDbLastError(),
    'cache_ready' => is_file($root . '/data/wisatara_summary.json'),
    'geojson_ready' => is_file($root . '/data/wisata_pantai.geojson'),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
