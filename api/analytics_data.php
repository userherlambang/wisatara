<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';

$pdo = getDbConnection(true);
if (!$pdo instanceof PDO) {
    http_response_code(503);
    echo json_encode(['error' => 'Database MySQL tidak tersedia']);
    exit;
}

// Validate & sanitize filter parameters against strict bounds
$province = trim((string)($_GET['province'] ?? 'ALL'));
$yearFrom = max(2013, min(2025, (int)($_GET['year_from'] ?? 2013)));
$yearTo = max($yearFrom, min(2025, (int)($_GET['year_to'] ?? 2025)));
$sentiment = trim((string)($_GET['sentiment'] ?? 'ALL'));
$beachId = max(0, (int)($_GET['beach_id'] ?? 0));

$allowedSentiments = ['ALL', 'Positive', 'Neutral', 'Negative', 'Split'];
if (!in_array($sentiment, $allowedSentiments, true)) {
    $sentiment = 'ALL';
}

$where = ['review_year BETWEEN ? AND ?'];
$params = [$yearFrom, $yearTo];

if ($province !== '' && $province !== 'ALL') {
    $where[] = 'province = ?';
    $params[] = $province;
}
if ($sentiment !== 'ALL') {
    $where[] = 'sentiment_label = ?';
    $params[] = $sentiment;
}
if ($beachId > 0) {
    $where[] = 'beach_id = ?';
    $params[] = $beachId;
}

$whereSql = implode(' AND ', $where);

// 1. Overview KPIs
$ovStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_reviews,
        COUNT(DISTINCT beach_id) AS total_beaches,
        COUNT(DISTINCT province) AS total_provinces,
        COALESCE(ROUND(AVG(rating), 2), 0) AS avg_rating,
        COALESCE(SUM(sentiment_label = 'Positive'), 0) AS pos_count,
        COALESCE(SUM(sentiment_label = 'Neutral'), 0) AS neu_count,
        COALESCE(SUM(sentiment_label = 'Negative'), 0) AS neg_count,
        COALESCE(SUM(sentiment_label = 'Split'), 0) AS split_count
    FROM reviews
    WHERE {$whereSql}
");
$ovStmt->execute($params);
$ov = $ovStmt->fetch();
$totalRev = (int)$ov['total_reviews'];
$div = max(1, $totalRev);

$overview = [
    'total_reviews' => $totalRev,
    'total_beaches' => (int)$ov['total_beaches'],
    'total_provinces' => (int)$ov['total_provinces'],
    'avg_rating' => (float)$ov['avg_rating'],
    'pos_count' => (int)$ov['pos_count'],
    'neu_count' => (int)$ov['neu_count'],
    'neg_count' => (int)$ov['neg_count'],
    'split_count' => (int)$ov['split_count'],
    'pos_pct' => $totalRev > 0 ? round(((int)$ov['pos_count'] / $div) * 100, 1) : 0.0,
    'neu_pct' => $totalRev > 0 ? round(((int)$ov['neu_count'] / $div) * 100, 1) : 0.0,
    'neg_pct' => $totalRev > 0 ? round(((int)$ov['neg_count'] / $div) * 100, 1) : 0.0,
];

// 2. Rating distribution (1..5)
$ratStmt = $pdo->prepare("
    SELECT rating, COUNT(*) AS total
    FROM reviews
    WHERE {$whereSql}
    GROUP BY rating
    ORDER BY rating ASC
");
$ratStmt->execute($params);
$ratMap = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
foreach ($ratStmt->fetchAll() as $r) {
    $ratMap[(int)$r['rating']] = (int)$r['total'];
}
$ratings = [];
foreach ($ratMap as $star => $cnt) {
    $ratings[] = ['rating' => $star, 'total' => $cnt];
}

// 3. Yearly trend
$yrStmt = $pdo->prepare("
    SELECT
        review_year AS year,
        COUNT(*) AS review_count,
        ROUND(AVG(rating), 2) AS avg_rating,
        SUM(sentiment_label = 'Positive') AS pos_count,
        SUM(sentiment_label = 'Neutral') AS neu_count,
        SUM(sentiment_label = 'Negative') AS neg_count
    FROM reviews
    WHERE {$whereSql} AND review_year IS NOT NULL
    GROUP BY review_year
    ORDER BY review_year ASC
");
$yrStmt->execute($params);
$yearly = array_map(fn($r) => [
    'year' => (int)$r['year'],
    'review_count' => (int)$r['review_count'],
    'avg_rating' => (float)$r['avg_rating'],
    'pos_count' => (int)$r['pos_count'],
    'neu_count' => (int)$r['neu_count'],
    'neg_count' => (int)$r['neg_count'],
], $yrStmt->fetchAll());

// 4. Province comparison
$prStmt = $pdo->prepare("
    SELECT
        province,
        COUNT(DISTINCT beach_id) AS beach_count,
        COUNT(*) AS review_count,
        ROUND(AVG(rating), 2) AS avg_rating,
        SUM(sentiment_label = 'Positive') AS pos_count,
        SUM(sentiment_label = 'Neutral') AS neu_count,
        SUM(sentiment_label = 'Negative') AS neg_count
    FROM reviews
    WHERE {$whereSql}
    GROUP BY province
    ORDER BY review_count DESC
");
$prStmt->execute($params);
$provinces = array_map(function ($r) {
    $cnt = max(1, (int)$r['review_count']);
    return [
        'province' => $r['province'],
        'beach_count' => (int)$r['beach_count'],
        'review_count' => (int)$r['review_count'],
        'avg_rating' => (float)$r['avg_rating'],
        'pos_count' => (int)$r['pos_count'],
        'neu_count' => (int)$r['neu_count'],
        'neg_count' => (int)$r['neg_count'],
        'pos_pct' => round(((int)$r['pos_count'] / $cnt) * 100, 1),
        'neg_pct' => round(((int)$r['neg_count'] / $cnt) * 100, 1),
    ];
}, $prStmt->fetchAll());

// 5. Topics breakdown for filtered slice
$topicDefs = [
    'kebersihan' => [
        'col' => 'topic_kebersihan',
        'title' => 'Kebersihan Pantai',
        'subtitle' => 'Sanitasi, Sampah & Perawatan Pesisir',
        'image' => 'assets/images/topic-kebersihan.jpg',
        'pos_re' => 'bersih|terawat|asri|rapi',
        'pos_ex' => 'kotor|sampah|jorok|bau|kumuh',
        'neg_re' => 'kotor|sampah|jorok|bau|kumuh|limbah|tidak terawat|gak terawat',
    ],
    'parkir' => [
        'col' => 'topic_parkir',
        'title' => 'Parkir & Retribusi',
        'subtitle' => 'Tata Kelola Parkir, Tiket & Pungli',
        'image' => 'assets/images/topic-parkir.jpg',
        'pos_re' => 'parkir|parkiran|luas|aman|murah|rapi|teratur',
        'pos_ex' => 'pungli|mahal|liar|sempit|dipalak',
        'neg_re' => 'parkir|pungli|jukir|mahal|retribusi|tiket',
    ],
    'akses' => [
        'col' => 'topic_akses',
        'title' => 'Akses Jalan & Rute',
        'subtitle' => 'Infrastruktur Jalan, Transportasi & Konektivitas',
        'image' => 'assets/images/topic-akses.jpg',
        'pos_re' => 'akses|jalan masuk|jalan menuju|aspal|jalur|rute|mudah dijangkau',
        'pos_ex' => 'rusak|berlubang|sempit|becek|macet|jelek|parah|jalan sehat|jalan jalan|jalan-jalan',
        'neg_re' => 'akses|jalan|rusak|berlubang|becek|sempit|macet|terjal',
    ],
    'kuliner' => [
        'col' => 'topic_kuliner',
        'title' => 'Kuliner & Warung Lokal',
        'subtitle' => 'Seafood, Jajanan Pantai & UMKM Kuliner',
        'image' => 'assets/images/topic-kuliner.jpg',
        'pos_re' => 'kuliner|seafood|warung|ikan bakar|kelapa|jajanan|resto',
        'pos_ex' => 'mahal|getok|kecewa|basi|kotor|rusa',
        'neg_re' => 'mahal|warung|kuliner|seafood|ikan|harga',
    ],
];

$topics = [];
foreach ($topicDefs as $key => $cfg) {
    $col = $cfg['col'];
    $tStmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total,
            COALESCE(SUM(sentiment_label = 'Positive'), 0) AS pos_count,
            COALESCE(SUM(sentiment_label = 'Neutral'), 0) AS neu_count,
            COALESCE(SUM(sentiment_label = 'Negative'), 0) AS neg_count
        FROM reviews
        WHERE {$whereSql} AND {$col} = 1
    ");
    $tStmt->execute($params);
    $st = $tStmt->fetch();
    $tot = (int)$st['total'];
    $pos = (int)$st['pos_count'];
    $neu = (int)$st['neu_count'];
    $neg = (int)$st['neg_count'];

    $posQStmt = $pdo->prepare("
        SELECT beach_name, province, rating, review_year, review_text
        FROM reviews
        WHERE {$whereSql} AND {$col} = 1 AND sentiment_label = 'Positive'
          AND CHAR_LENGTH(review_text) BETWEEN 25 AND 240
          AND LOWER(clean_review) REGEXP ?
          AND LOWER(clean_review) NOT REGEXP ?
        ORDER BY rating DESC, published_at DESC
        LIMIT 2
    ");
    $posQStmt->execute(array_merge($params, [$cfg['pos_re'], $cfg['pos_ex']]));
    $posQuotes = $posQStmt->fetchAll();

    // Fallback if strict regex yields 0 on small province/beach slices
    if (empty($posQuotes)) {
        $fbPos = $pdo->prepare("
            SELECT beach_name, province, rating, review_year, review_text
            FROM reviews
            WHERE {$whereSql} AND {$col} = 1 AND sentiment_label = 'Positive'
            ORDER BY rating DESC, published_at DESC
            LIMIT 2
        ");
        $fbPos->execute($params);
        $posQuotes = $fbPos->fetchAll();
    }

    $negQStmt = $pdo->prepare("
        SELECT beach_name, province, rating, review_year, review_text
        FROM reviews
        WHERE {$whereSql} AND {$col} = 1 AND sentiment_label = 'Negative'
          AND CHAR_LENGTH(review_text) BETWEEN 25 AND 240
          AND LOWER(clean_review) REGEXP ?
        ORDER BY rating ASC, published_at DESC
        LIMIT 2
    ");
    $negQStmt->execute(array_merge($params, [$cfg['neg_re']]));
    $negQuotes = $negQStmt->fetchAll();

    if (empty($negQuotes)) {
        $fbNeg = $pdo->prepare("
            SELECT beach_name, province, rating, review_year, review_text
            FROM reviews
            WHERE {$whereSql} AND {$col} = 1 AND sentiment_label = 'Negative'
            ORDER BY rating ASC, published_at DESC
            LIMIT 2
        ");
        $fbNeg->execute($params);
        $negQuotes = $fbNeg->fetchAll();
    }

    $topics[] = [
        'key' => $key,
        'title' => $cfg['title'],
        'subtitle' => $cfg['subtitle'],
        'image' => $cfg['image'],
        'total_mentions' => $tot,
        'pos_count' => $pos,
        'neu_count' => $neu,
        'neg_count' => $neg,
        'pos_pct' => $tot > 0 ? round(($pos / $tot) * 100, 1) : 0.0,
        'neu_pct' => $tot > 0 ? round(($neu / $tot) * 100, 1) : 0.0,
        'neg_pct' => $tot > 0 ? round(($neg / $tot) * 100, 1) : 0.0,
        'pos_quotes' => array_map(fn($q) => [
            'beach' => $q['beach_name'],
            'province' => $q['province'],
            'rating' => (int)$q['rating'],
            'year' => $q['review_year'] ? (int)$q['review_year'] : null,
            'text' => $q['review_text'],
        ], $posQuotes),
        'neg_quotes' => array_map(fn($q) => [
            'beach' => $q['beach_name'],
            'province' => $q['province'],
            'rating' => (int)$q['rating'],
            'year' => $q['review_year'] ? (int)$q['review_year'] : null,
            'text' => $q['review_text'],
        ], $negQuotes),
    ];
}

echo json_encode([
    'filters' => [
        'province' => $province,
        'year_from' => $yearFrom,
        'year_to' => $yearTo,
        'sentiment' => $sentiment,
        'beach_id' => $beachId,
    ],
    'overview' => $overview,
    'ratings' => $ratings,
    'yearly' => $yearly,
    'provinces' => $provinces,
    'topics' => $topics,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
