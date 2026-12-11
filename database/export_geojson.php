<?php
declare(strict_types=1);

/**
 * Exports all 475 beaches from MySQL (wisatara_db) into data/wisata_pantai.geojson
 * Usage: php database/export_geojson.php
 */

require_once __DIR__ . '/../config/database.php';

$pdo = getDbConnection(true);
if (!$pdo instanceof PDO) {
    fwrite(STDERR, "MySQL connection failed.\n");
    exit(1);
}

$sql = "
    SELECT
        b.id,
        b.name,
        b.province,
        b.lat,
        b.lng,
        b.coord_source,
        b.review_count,
        b.avg_rating,
        b.pos_count,
        b.neu_count,
        b.neg_count,
        b.pos_pct,
        b.neu_pct,
        b.neg_pct,
        b.dominant_sentiment,
        b.image_path,
        COALESCE(SUM(r.topic_parkir), 0) AS parkir_mentions,
        COALESCE(SUM(r.topic_kuliner), 0) AS kuliner_mentions,
        COALESCE(SUM(r.topic_kebersihan), 0) AS kebersihan_mentions,
        COALESCE(SUM(r.topic_akses), 0) AS akses_mentions
    FROM beaches b
    LEFT JOIN reviews r ON r.beach_id = b.id
    GROUP BY b.id
    ORDER BY b.review_count DESC, b.avg_rating DESC
";

$rows = $pdo->query($sql)->fetchAll();

$features = [];
$counts = ['Wisata' => 0, 'Fasilitas Umum' => 0];

foreach ($rows as $row) {
    $hasFacilityFocus = ((int)$row['parkir_mentions'] > 0 && (int)$row['kuliner_mentions'] > 0);
    $kategori = $hasFacilityFocus ? 'Fasilitas Umum' : 'Wisata';
    $counts[$kategori]++;

    $ratingStr = number_format((float)$row['avg_rating'], 2, ',', '.');
    $revStr = number_format((int)$row['review_count'], 0, ',', '.');
    $shortDesc = "{$row['province']} • Rating ★ {$ratingStr} dari {$revStr} ulasan ({$row['pos_pct']}% positif).";

    $features[] = [
        'type' => 'Feature',
        'geometry' => [
            'type' => 'Point',
            'coordinates' => [(float)$row['lng'], (float)$row['lat']],
        ],
        'properties' => [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'province' => $row['province'],
            'kategori' => $kategori,
            'short_desc' => $shortDesc,
            'image_path' => $row['image_path'],
            'coord_source' => $row['coord_source'],
            'avg_rating' => (float)$row['avg_rating'],
            'review_count' => (int)$row['review_count'],
            'pos_pct' => (float)$row['pos_pct'],
            'neu_pct' => (float)$row['neu_pct'],
            'neg_pct' => (float)$row['neg_pct'],
            'dominant_sentiment' => $row['dominant_sentiment'],
            'parkir_mentions' => (int)$row['parkir_mentions'],
            'kuliner_mentions' => (int)$row['kuliner_mentions'],
        ],
    ];
}

$geojson = [
    'type' => 'FeatureCollection',
    'name' => 'WISATARA_Pantai_Indonesia',
    'features' => $features,
];

$dest = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'wisata_pantai.geojson';
file_put_contents($dest, json_encode($geojson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

echo "Exported " . count($features) . " features to {$dest}\n";
echo "Categories: Wisata={$counts['Wisata']}, Fasilitas Umum={$counts['Fasilitas Umum']}\n";
