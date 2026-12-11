<?php
declare(strict_types=1);

/**
 * Generates database/wisatara_full_dump.sql from local MySQL wisatara_db
 * Ready for direct phpMyAdmin import on any shared hosting / cloud MySQL.
 */

set_time_limit(0);
ini_set('memory_limit', '512M');

require_once __DIR__ . '/../config/database.php';

$pdo = getDbConnection(true);
if (!$pdo instanceof PDO) {
    fwrite(STDERR, "MySQL unavailable.\n");
    exit(1);
}

$outPath = __DIR__ . DIRECTORY_SEPARATOR . 'wisatara_full_dump.sql';
$fp = fopen($outPath, 'wb');

fwrite($fp, "-- WISATARA Full MySQL Dump (475 beaches, 21,779 reviews)\n");
fwrite($fp, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");

fwrite($fp, "DROP TABLE IF EXISTS `reviews`;\n");
fwrite($fp, "DROP TABLE IF EXISTS `beaches`;\n\n");

$createBeaches = $pdo->query("SHOW CREATE TABLE `beaches`")->fetch();
fwrite($fp, $createBeaches['Create Table'] . ";\n\n");

$createReviews = $pdo->query("SHOW CREATE TABLE `reviews`")->fetch();
fwrite($fp, $createReviews['Create Table'] . ";\n\n");

// Dump beaches
$beaches = $pdo->query("SELECT * FROM `beaches` ORDER BY `id` ASC")->fetchAll(PDO::FETCH_ASSOC);
$chunks = array_chunk($beaches, 100);
foreach ($chunks as $chunk) {
    $vals = [];
    foreach ($chunk as $r) {
        $vals[] = sprintf(
            "(%d,%s,%s,%d,%s,%s,%s,%d,%s,%d,%d,%d,%d,%s,%s,%s,%s,%s)",
            (int)$r['id'],
            $pdo->quote((string)$r['name']),
            $pdo->quote((string)$r['province']),
            (int)$r['province_uncertain'],
            $pdo->quote((string)$r['lat']),
            $pdo->quote((string)$r['lng']),
            $pdo->quote((string)$r['coord_source']),
            (int)$r['review_count'],
            $pdo->quote((string)$r['avg_rating']),
            (int)$r['pos_count'],
            (int)$r['neu_count'],
            (int)$r['neg_count'],
            (int)$r['split_count'],
            $pdo->quote((string)$r['pos_pct']),
            $pdo->quote((string)$r['neu_pct']),
            $pdo->quote((string)$r['neg_pct']),
            $pdo->quote((string)$r['dominant_sentiment']),
            $pdo->quote((string)$r['image_path'])
        );
    }
    fwrite($fp, "INSERT INTO `beaches` VALUES\n" . implode(",\n", $vals) . ";\n");
}
fwrite($fp, "\n");

// Dump reviews in batches of 250
$stmt = $pdo->query("SELECT * FROM `reviews` ORDER BY `id` ASC");
$batch = [];
while ($r = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $pub = $r['published_at'] !== null ? $pdo->quote((string)$r['published_at']) : 'NULL';
    $yr = $r['review_year'] !== null ? (int)$r['review_year'] : 'NULL';
    $batch[] = sprintf(
        "(%d,%d,%d,%s,%s,%s,%s,%s,%s,%d,%s,%s,%s,%s,%s,%s,%d,%d,%d,%d,%d)",
        (int)$r['id'],
        (int)$r['number_id'],
        (int)$r['beach_id'],
        $pdo->quote((string)$r['beach_name']),
        $pdo->quote((string)$r['province']),
        $pub,
        $yr,
        $pdo->quote((string)$r['review_text']),
        $pdo->quote((string)$r['clean_review']),
        (int)$r['rating'],
        $pdo->quote((string)$r['ann_1']),
        $pdo->quote((string)$r['ann_2']),
        $pdo->quote((string)$r['ann_3']),
        $pdo->quote((string)$r['all_agree']),
        $pdo->quote((string)$r['major_vote']),
        $pdo->quote((string)$r['sentiment_label']),
        (int)$r['province_uncertain'],
        (int)$r['topic_kebersihan'],
        (int)$r['topic_parkir'],
        (int)$r['topic_akses'],
        (int)$r['topic_kuliner']
    );
    if (count($batch) >= 250) {
        fwrite($fp, "INSERT INTO `reviews` VALUES\n" . implode(",\n", $batch) . ";\n");
        $batch = [];
    }
}
if (!empty($batch)) {
    fwrite($fp, "INSERT INTO `reviews` VALUES\n" . implode(",\n", $batch) . ";\n");
}

fwrite($fp, "\nSET FOREIGN_KEY_CHECKS = 1;\n");
fclose($fp);

echo "Generated {$outPath} (" . round(filesize($outPath) / 1048576, 2) . " MB)\n";
