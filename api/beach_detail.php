<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';

$beachId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($beachId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid beach id']);
    exit;
}

$sentimentFilter = $_GET['sentiment'] ?? 'ALL';
$allowedSentiments = ['ALL', 'Positive', 'Neutral', 'Negative', 'Split'];
if (!in_array($sentimentFilter, $allowedSentiments, true)) {
    $sentimentFilter = 'ALL';
}

$pdo = getDbConnection(true);
if ($pdo instanceof PDO) {
    $stmt = $pdo->prepare("SELECT * FROM beaches WHERE id = ? LIMIT 1");
    $stmt->execute([$beachId]);
    $beach = $stmt->fetch();

    if (!$beach) {
        http_response_code(404);
        echo json_encode(['error' => 'Beach not found']);
        exit;
    }

    // Topic breakdown for this beach
    $topicStmt = $pdo->prepare("
        SELECT
            SUM(topic_kebersihan) AS kebersihan,
            SUM(topic_parkir) AS parkir,
            SUM(topic_akses) AS akses,
            SUM(topic_kuliner) AS kuliner
        FROM reviews
        WHERE beach_id = ?
    ");
    $topicStmt->execute([$beachId]);
    $topics = $topicStmt->fetch() ?: ['kebersihan' => 0, 'parkir' => 0, 'akses' => 0, 'kuliner' => 0];

    // Rating histogram for this beach
    $ratStmt = $pdo->prepare("
        SELECT rating, COUNT(*) AS total
        FROM reviews
        WHERE beach_id = ?
        GROUP BY rating
        ORDER BY rating DESC
    ");
    $ratStmt->execute([$beachId]);
    $ratings = $ratStmt->fetchAll();

    // Sample reviews (up to 15)
    $revSql = "
        SELECT number_id, published_at, review_year, review_text, rating, sentiment_label, all_agree
        FROM reviews
        WHERE beach_id = ?
    ";
    $params = [$beachId];
    if ($sentimentFilter !== 'ALL') {
        $revSql .= " AND sentiment_label = ?";
        $params[] = $sentimentFilter;
    }
    $revSql .= " ORDER BY published_at DESC, id DESC LIMIT 15";
    $revStmt = $pdo->prepare($revSql);
    $revStmt->execute($params);
    $reviews = $revStmt->fetchAll();

    echo json_encode([
        'source' => 'mysql',
        'beach' => [
            'id' => (int)$beach['id'],
            'name' => $beach['name'],
            'province' => $beach['province'],
            'province_uncertain' => (bool)$beach['province_uncertain'],
            'lat' => (float)$beach['lat'],
            'lng' => (float)$beach['lng'],
            'coord_source' => $beach['coord_source'],
            'review_count' => (int)$beach['review_count'],
            'avg_rating' => (float)$beach['avg_rating'],
            'pos_count' => (int)$beach['pos_count'],
            'neu_count' => (int)$beach['neu_count'],
            'neg_count' => (int)$beach['neg_count'],
            'split_count' => (int)$beach['split_count'],
            'pos_pct' => (float)$beach['pos_pct'],
            'neu_pct' => (float)$beach['neu_pct'],
            'neg_pct' => (float)$beach['neg_pct'],
            'dominant_sentiment' => $beach['dominant_sentiment'],
            'image_path' => $beach['image_path'],
        ],
        'topics' => array_map('intval', $topics),
        'ratings' => array_map(fn($r) => ['rating' => (int)$r['rating'], 'total' => (int)$r['total']], $ratings),
        'reviews' => array_map(fn($r) => [
            'number_id' => (int)$r['number_id'],
            'published_at' => $r['published_at'],
            'year' => $r['review_year'] ? (int)$r['review_year'] : null,
            'text' => $r['review_text'],
            'rating' => (int)$r['rating'],
            'sentiment' => $r['sentiment_label'],
            'unanimous' => $r['all_agree'] !== '',
        ], $reviews),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Fallback from static JSON cache if DB is unavailable
$cacheFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'wisatara_summary.json';
if (is_file($cacheFile)) {
    $data = json_decode(file_get_contents($cacheFile), true);
    foreach ($data['beaches'] ?? [] as $b) {
        if ((int)$b['id'] === $beachId) {
            echo json_encode([
                'source' => 'cache',
                'beach' => $b,
                'topics' => null,
                'ratings' => [],
                'reviews' => [],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            exit;
        }
    }
}

http_response_code(404);
echo json_encode(['error' => 'Beach not found']);
