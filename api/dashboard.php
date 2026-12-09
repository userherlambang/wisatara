<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/summary_builder.php';

$cacheFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'wisatara_summary.json';
$forceRefresh = isset($_GET['refresh']) && $_GET['refresh'] === '1';

if (!$forceRefresh && is_file($cacheFile)) {
    readfile($cacheFile);
    exit;
}

$pdo = getDbConnection(true);
if ($pdo instanceof PDO) {
    $payload = buildDashboardDataFromDb($pdo);
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_dir(dirname($cacheFile))) {
        @mkdir(dirname($cacheFile), 0775, true);
    }
    @file_put_contents($cacheFile, $json);
    echo $json;
    exit;
}

if (is_file($cacheFile)) {
    readfile($cacheFile);
    exit;
}

http_response_code(503);
echo json_encode(['error' => 'Database and cache unavailable. Run database/import_dataset.php first.']);
