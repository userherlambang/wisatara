<?php
declare(strict_types=1);

/**
 * WISATARA Dataset Importer (CLI)
 * Imports DATASET IYANDKK.xlsx into MySQL (wisatara_db) and builds data/wisatara_summary.json.
 * Usage: php database/import_dataset.php
 */

set_time_limit(0);
ini_set('memory_limit', '512M');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/xlsx_reader.php';
require_once __DIR__ . '/../includes/summary_builder.php';

$rootDir = dirname(__DIR__);
$xlsxPath = $rootDir . DIRECTORY_SEPARATOR . 'DATASET IYANDKK.xlsx';
$schemaPath = __DIR__ . DIRECTORY_SEPARATOR . 'schema.sql';
$tempXml = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'wisatara_sheet1_' . getmypid() . '.xml';

if (!is_file($xlsxPath)) {
    fwrite(STDERR, "Dataset not found at: {$xlsxPath}\n");
    exit(1);
}

echo "[1/5] Extracting sheet1.xml from DATASET IYANDKK.xlsx...\n";
if (!extractXlsxEntry($xlsxPath, 'xl/worksheets/sheet1.xml', $tempXml)) {
    fwrite(STDERR, "Failed to extract xl/worksheets/sheet1.xml from Excel archive.\n");
    exit(1);
}

echo "[2/5] Connecting to MySQL and applying schema...\n";
$pdoRoot = getDbConnection(false);
if (!$pdoRoot) {
    @unlink($tempXml);
    fwrite(STDERR, "Cannot connect to MySQL at " . WISATARA_DB_HOST . ":" . WISATARA_DB_PORT . "\n");
    exit(1);
}

$schemaSql = preg_replace('/^\s*--.*$/m', '', file_get_contents($schemaPath));
foreach (array_filter(array_map('trim', explode(';', $schemaSql))) as $stmt) {
    if ($stmt !== '') {
        $pdoRoot->exec($stmt);
    }
}

$pdo = getDbConnection(true);
if (!$pdo) {
    @unlink($tempXml);
    fwrite(STDERR, "Failed to select database " . WISATARA_DB_NAME . "\n");
    exit(1);
}

/**
 * Coastal anchor coordinates per Indonesian province (24 provinces in dataset).
 * Used when exact beach GPS coordinates are absent from the source Excel metadata.
 */
$provinceCoastalAnchors = [
    'Bali' => [[-8.718, 115.169], [-8.800, 115.233], [-8.829, 115.085], [-8.334, 115.651], [-8.152, 115.025]],
    'Banten' => [[-6.071, 105.887], [-6.308, 105.833], [-6.981, 106.305]],
    'Bengkulu' => [[-3.816, 102.264], [-2.578, 101.119]],
    'Daerah Istimewa Yogyakarta' => [[-8.025, 110.333], [-8.015, 110.293], [-8.151, 110.613], [-8.129, 110.549], [-7.916, 110.072]],
    'Jawa Barat' => [[-6.989, 106.544], [-7.697, 108.653], [-7.655, 107.685], [-6.706, 108.567], [-6.012, 107.375]],
    'Jawa Tengah' => [[-6.948, 110.389], [-6.589, 110.651], [-5.875, 110.428], [-7.771, 109.413], [-7.743, 109.023]],
    'Jawa Timur' => [[-8.404, 112.539], [-8.431, 113.555], [-8.603, 114.027], [-8.223, 110.946], [-7.248, 112.798]],
    'Kalimantan Timur' => [[-1.278, 116.826], [2.284, 118.243], [0.132, 117.495]],
    'Nusa Tenggara Barat' => [[-8.491, 116.046], [-8.894, 116.282], [-8.348, 116.038], [-8.798, 118.406]],
    'Nusa Tenggara Timur' => [[-8.601, 119.519], [-10.136, 123.666], [-9.776, 119.373], [-8.616, 122.214]],
    'Papua' => [[-2.502, 140.728], [-2.567, 140.713], [-1.178, 136.077]],
    'Papua Barat' => [[-0.881, 134.093], [-3.660, 133.763]],
    'Papua Barat Daya' => [[-0.865, 131.224], [-0.427, 130.822]],
    'Papua Pegunungan' => [[-2.550, 140.680]],
    'Papua Selatan' => [[-8.503, 140.373]],
    'Papua Tengah' => [[-3.356, 135.502], [-4.828, 136.854]],
    'Sulawesi Barat' => [[-3.553, 118.958], [-2.671, 118.882]],
    'Sulawesi Selatan' => [[-5.143, 119.407], [-5.613, 120.453], [-4.409, 119.615]],
    'Sulawesi Tengah' => [[-0.881, 119.872], [-0.642, 119.740], [-0.951, 122.790]],
    'Sulawesi Tenggara' => [[-3.998, 122.613], [-5.317, 123.597], [-5.512, 122.554]],
    'Sulawesi Utara' => [[1.458, 124.798], [1.622, 124.756], [1.676, 125.052]],
    'Sumatera Barat' => [[-0.990, 100.362], [-1.352, 100.562], [-0.625, 100.114]],
    'Sumatera Selatan' => [[-2.345, 104.889]],
    'Sumatera Utara' => [[1.679, 98.826], [3.642, 98.988], [0.567, 97.723]],
];

/** Known landmark beach coordinates */
$knownCoordinates = [
    'Pantai Marina' => [-6.9481, 110.3894],
    'Pantai Cipta' => [-6.9422, 110.4150],
    'Pantai Tirang' => [-6.9478, 110.3547],
    'Pantai Cemara Sewu' => [-8.0218, 110.3125],
    'Pantai Parangtritis' => [-8.0252, 110.3333],
    'Pantai Baru' => [-7.9979, 110.2286],
    'Pantai Goa Cemara' => [-8.0014, 110.2485],
    'Pantai Depok' => [-8.0148, 110.2932],
    'Pantai Indrayanti' => [-8.1506, 110.6126],
    'Pantai Santolo' => [-7.6552, 107.6852],
    'Pantai Baron' => [-8.1292, 110.5489],
    'Pantai Kukup' => [-8.1337, 110.5545],
    'Pantai Krakal' => [-8.1460, 110.5988],
    'Pantai Drini' => [-8.1386, 110.5777],
    'Pantai Sundak' => [-8.1471, 110.6075],
    'Pantai Pok Tunggal' => [-8.1554, 110.6219],
    'Pantai Timang' => [-8.1763, 110.6626],
    'Pantai Kuta' => [-8.7185, 115.1686],
    'Pantai Sanur' => [-8.6937, 115.2624],
    'Pantai Pandawa' => [-8.8453, 115.1871],
    'Pantai Melasti' => [-8.8484, 115.1605],
    'Pantai Air Manis' => [-0.9906, 100.3623],
    'Pantai Losari' => [-5.1434, 119.4071],
    'Pantai Pangandaran' => [-7.6974, 108.6528],
    'Pantai Menganti' => [-7.7712, 109.4133],
    'Pantai Anyer' => [-6.0714, 105.8872],
];

function assignBeachImage(string $province, string $name): string
{
    $p = mb_strtolower($province, 'UTF-8');
    if (str_contains($p, 'bali') || str_contains($p, 'nusa tenggara')) {
        return 'assets/images/hero-indonesia-beach.jpg';
    }
    if (str_contains($p, 'yogyakarta')) {
        return 'assets/images/beach-karst-jogja.jpg';
    }
    if (str_contains($p, 'papua') || str_contains($p, 'sulawesi')) {
        return 'assets/images/topic-akses.jpg';
    }
    if (str_contains($p, 'sumatera') || str_contains($p, 'kalimantan') || str_contains($p, 'bengkulu')) {
        return 'assets/images/topic-kebersihan.jpg';
    }
    $hash = abs(crc32($name));
    $pool = [
        'assets/images/beach-pine-java.jpg',
        'assets/images/beach-karst-jogja.jpg',
        'assets/images/hero-indonesia-beach.jpg',
        'assets/images/topic-kebersihan.jpg',
    ];
    return $pool[$hash % count($pool)];
}

function assignBeachCoords(string $name, string $province, array $knownCoordinates, array $provinceCoastalAnchors): array
{
    if (isset($knownCoordinates[$name])) {
        return [$knownCoordinates[$name][0], $knownCoordinates[$name][1], 'verified_landmark'];
    }
    $anchors = $provinceCoastalAnchors[$province] ?? [[-2.5, 118.0]];
    $h = abs(crc32($name . '|' . $province));
    $anchor = $anchors[$h % count($anchors)];
    // Small deterministic offset (~1.5 - 8 km) along coastal zone so markers don't overlap identically
    $angle = (($h % 360) * M_PI) / 180.0;
    $radius = 0.012 + (($h >> 8) % 60) * 0.0011;
    $lat = round($anchor[0] + sin($angle) * $radius * 0.55, 6);
    $lng = round($anchor[1] + cos($angle) * $radius, 6);
    return [$lat, $lng, 'province_coastal_zone'];
}

$topicPatterns = [
    'kebersihan' => '/\b(bersih|kotor|sampah|jorok|bau|kumuh|limbah|terawat|asri|kebersihan)\b/u',
    'parkir' => '/\b(parkir|parkiran|jukir|tukang parkir|pungli)\b/u',
    'akses' => '/\b(akses|jalan|macet|rusak|berlubang|aspal|sempit|terjal|tanjakan|jalur)\b/u',
    'kuliner' => '/\b(kuliner|makan|makanan|warung|resto|seafood|ikan bakar|kelapa muda|kopi|jajan|minuman)\b/u',
];

echo "[3/5] Parsing XML reviews and aggregating beach metrics...\n";
$reader = new XMLReader();
$reader->open($tempXml);

$headers = [];
$currentRow = [];
$cellRef = '';
$inVal = false;
$val = '';

$beaches = [];
$reviewsBuffer = [];

while ($reader->read()) {
    if ($reader->nodeType === XMLReader::ELEMENT) {
        if ($reader->name === 'row') {
            $currentRow = [];
        } elseif ($reader->name === 'c') {
            $cellRef = $reader->getAttribute('r');
            $val = '';
        } elseif ($reader->name === 'v' || $reader->name === 't') {
            $inVal = true;
        }
    } elseif ($reader->nodeType === XMLReader::TEXT || $reader->nodeType === XMLReader::CDATA) {
        if ($inVal) {
            $val .= $reader->value;
        }
    } elseif ($reader->nodeType === XMLReader::END_ELEMENT) {
        if ($reader->name === 'v' || $reader->name === 't') {
            $inVal = false;
        } elseif ($reader->name === 'c') {
            $col = preg_replace('/\d+/', '', $cellRef);
            $currentRow[$col] = $val;
        } elseif ($reader->name === 'row') {
            if (empty($headers)) {
                $headers = $currentRow;
                continue;
            }
            $numId = (int)($currentRow['A'] ?? 0);
            $name = trim($currentRow['B'] ?? '');
            $prov = trim($currentRow['C'] ?? '');
            if ($name === '' || $prov === '') {
                continue;
            }
            $pub = trim($currentRow['D'] ?? '');
            $year = $pub !== '' ? (int)substr($pub, 0, 4) : null;
            $text = trim($currentRow['E'] ?? '');
            $rating = (int)($currentRow['F'] ?? 0);
            $clean = trim($currentRow['G'] ?? $text);
            $ann1 = trim($currentRow['H'] ?? '');
            $ann2 = trim($currentRow['I'] ?? '');
            $ann3 = trim($currentRow['J'] ?? '');
            $agree = trim($currentRow['K'] ?? '');
            $major = trim($currentRow['L'] ?? '');
            $uncert = (trim($currentRow['M'] ?? '') === 'Ya') ? 1 : 0;

            $sentiment = in_array($major, ['Positive', 'Neutral', 'Negative'], true) ? $major : 'Split';
            $cleanLower = mb_strtolower($clean, 'UTF-8');

            $tKeb = preg_match($topicPatterns['kebersihan'], $cleanLower) ? 1 : 0;
            $tPar = preg_match($topicPatterns['parkir'], $cleanLower) ? 1 : 0;
            $tAks = preg_match($topicPatterns['akses'], $cleanLower) ? 1 : 0;
            $tKul = preg_match($topicPatterns['kuliner'], $cleanLower) ? 1 : 0;

            $key = $name . '||' . $prov;
            if (!isset($beaches[$key])) {
                [$lat, $lng, $coordSource] = assignBeachCoords($name, $prov, $knownCoordinates, $provinceCoastalAnchors);
                $beaches[$key] = [
                    'name' => $name,
                    'province' => $prov,
                    'uncertain' => $uncert,
                    'lat' => $lat,
                    'lng' => $lng,
                    'coord_source' => $coordSource,
                    'review_count' => 0,
                    'sum_rating' => 0,
                    'pos_count' => 0,
                    'neu_count' => 0,
                    'neg_count' => 0,
                    'split_count' => 0,
                    'image_path' => assignBeachImage($prov, $name),
                ];
            }

            $beaches[$key]['review_count']++;
            $beaches[$key]['sum_rating'] += $rating;
            if ($uncert === 1) {
                $beaches[$key]['uncertain'] = 1;
            }
            if ($sentiment === 'Positive') $beaches[$key]['pos_count']++;
            elseif ($sentiment === 'Neutral') $beaches[$key]['neu_count']++;
            elseif ($sentiment === 'Negative') $beaches[$key]['neg_count']++;
            else $beaches[$key]['split_count']++;

            $reviewsBuffer[] = [
                'key' => $key,
                'number_id' => $numId,
                'name' => $name,
                'province' => $prov,
                'published_at' => $pub !== '' ? $pub : null,
                'review_year' => $year,
                'review_text' => $text,
                'clean_review' => $clean,
                'rating' => $rating,
                'ann_1' => $ann1,
                'ann_2' => $ann2,
                'ann_3' => $ann3,
                'all_agree' => $agree,
                'major_vote' => $major,
                'sentiment_label' => $sentiment,
                'uncertain' => $uncert,
                't_keb' => $tKeb,
                't_par' => $tPar,
                't_aks' => $tAks,
                't_kul' => $tKul,
            ];
        }
    }
}
$reader->close();
@unlink($tempXml);

echo "[4/5] Inserting " . count($beaches) . " beaches and " . count($reviewsBuffer) . " reviews into MySQL...\n";
$pdo->beginTransaction();

$beachStmt = $pdo->prepare("
    INSERT INTO beaches (
        name, province, province_uncertain, lat, lng, coord_source,
        review_count, avg_rating, pos_count, neu_count, neg_count, split_count,
        pos_pct, neu_pct, neg_pct, dominant_sentiment, image_path
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$beachIds = [];
foreach ($beaches as $key => $b) {
    $cnt = max(1, $b['review_count']);
    $avg = round($b['sum_rating'] / $cnt, 2);
    $posPct = round(($b['pos_count'] / $cnt) * 100, 2);
    $neuPct = round(($b['neu_count'] / $cnt) * 100, 2);
    $negPct = round(($b['neg_count'] / $cnt) * 100, 2);

    $dom = 'Neutral';
    $maxC = max($b['pos_count'], $b['neu_count'], $b['neg_count']);
    if ($maxC === 0 && $b['split_count'] > 0) {
        $dom = 'Split';
    } elseif ($b['pos_count'] === $maxC) {
        $dom = 'Positive';
    } elseif ($b['neg_count'] === $maxC) {
        $dom = 'Negative';
    }

    $beachStmt->execute([
        $b['name'],
        $b['province'],
        $b['uncertain'],
        $b['lat'],
        $b['lng'],
        $b['coord_source'],
        $b['review_count'],
        $avg,
        $b['pos_count'],
        $b['neu_count'],
        $b['neg_count'],
        $b['split_count'],
        $posPct,
        $neuPct,
        $negPct,
        $dom,
        $b['image_path'],
    ]);
    $beachIds[$key] = (int)$pdo->lastInsertId();
}
$pdo->commit();

// Batched multi-row insert for 21,779 reviews (500 rows per batch)
$batchSize = 500;
$totalReviews = count($reviewsBuffer);
$colsPerRow = "(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

for ($offset = 0; $offset < $totalReviews; $offset += $batchSize) {
    $slice = array_slice($reviewsBuffer, $offset, $batchSize);
    $placeholders = implode(', ', array_fill(0, count($slice), $colsPerRow));
    $sql = "INSERT INTO reviews (
        number_id, beach_id, beach_name, province, published_at, review_year,
        review_text, clean_review, rating, ann_1, ann_2, ann_3, all_agree, major_vote,
        sentiment_label, province_uncertain, topic_kebersihan, topic_parkir, topic_akses, topic_kuliner
    ) VALUES {$placeholders}";

    $params = [];
    foreach ($slice as $r) {
        array_push(
            $params,
            $r['number_id'],
            $beachIds[$r['key']],
            $r['name'],
            $r['province'],
            $r['published_at'],
            $r['review_year'],
            $r['review_text'],
            $r['clean_review'],
            $r['rating'],
            $r['ann_1'],
            $r['ann_2'],
            $r['ann_3'],
            $r['all_agree'],
            $r['major_vote'],
            $r['sentiment_label'],
            $r['uncertain'],
            $r['t_keb'],
            $r['t_par'],
            $r['t_aks'],
            $r['t_kul']
        );
    }

    $pdo->beginTransaction();
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $pdo->commit();
}

echo "[5/5] Generating unified JSON cache from MySQL (data/wisatara_summary.json)...\n";
$dataDir = $rootDir . DIRECTORY_SEPARATOR . 'data';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0775, true);
}
$summary = buildDashboardDataFromDb($pdo);
file_put_contents(
    $dataDir . DIRECTORY_SEPARATOR . 'wisatara_summary.json',
    json_encode($summary, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
);

echo "DONE! Imported {$summary['overview']['total_beaches']} beaches and {$summary['overview']['total_reviews']} reviews across {$summary['overview']['total_provinces']} provinces.\n";
