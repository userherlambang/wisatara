<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/summary_builder.php';

$pdo = getDbConnection(true);
if (!$pdo) {
    fwrite(STDERR, "MySQL unavailable.\n");
    exit(1);
}
$summary = buildDashboardDataFromDb($pdo);
$dest = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'wisatara_summary.json';
file_put_contents($dest, json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo "Cache rebuilt: {$dest}\n";
foreach ($summary['topics'] as $t) {
    echo "Topic {$t['key']}: pos_quotes=" . count($t['pos_quotes']) . ", neg_quotes=" . count($t['neg_quotes']) . "\n";
    if (!empty($t['pos_quotes'][0])) echo "  + " . $t['pos_quotes'][0]['text'] . "\n";
    if (!empty($t['neg_quotes'][0])) echo "  - " . $t['neg_quotes'][0]['text'] . "\n";
}
