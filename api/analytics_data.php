<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/database.php';

$pdo = getDbConnection(true);
if (!$pdo instanceof PDO) {
    http_response_code(503);
    echo json_encode([
        'error' => 'Database MySQL belum terhubung. Periksa kredensial database hosting (.env) dan pastikan SQL sudah di-import.',
        'code'  => 'DB_UNAVAILABLE',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $province  = trim((string)($_GET['province'] ?? 'ALL'));
    $yearFrom  = max(2013, min(2025, (int)($_GET['year_from'] ?? 2013)));
    $yearTo    = max($yearFrom, min(2025, (int)($_GET['year_to'] ?? 2025)));
    $sentiment = trim((string)($_GET['sentiment'] ?? 'ALL'));
    $beachId   = max(0, (int)($_GET['beach_id'] ?? 0));

    $allowedSentiments = ['ALL', 'Positive', 'Neutral', 'Negative', 'Split'];
    if (!in_array($sentiment, $allowedSentiments, true)) {
        $sentiment = 'ALL';
    }

    if ($province !== '' && $province !== 'ALL') {
        $validProvs = $pdo->query("SELECT DISTINCT province FROM beaches")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array($province, $validProvs, true)) {
            $province = 'ALL';
        }
    } else {
        $province = 'ALL';
    }

    $where = ['review_year BETWEEN ? AND ?'];
    $params = [$yearFrom, $yearTo];

    if ($province !== 'ALL') {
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
    $totalRev = (int)($ov['total_reviews'] ?? 0);
    $div = max(1, $totalRev);

    $overview = [
        'total_reviews'   => $totalRev,
        'total_beaches'   => (int)($ov['total_beaches'] ?? 0),
        'total_provinces' => (int)($ov['total_provinces'] ?? 0),
        'avg_rating'      => (float)($ov['avg_rating'] ?? 0),
        'pos_count'       => (int)($ov['pos_count'] ?? 0),
        'neu_count'       => (int)($ov['neu_count'] ?? 0),
        'neg_count'       => (int)($ov['neg_count'] ?? 0),
        'split_count'     => (int)($ov['split_count'] ?? 0),
        'pos_pct'         => $totalRev > 0 ? round(((int)$ov['pos_count'] / $div) * 100, 1) : 0.0,
        'neu_pct'         => $totalRev > 0 ? round(((int)$ov['neu_count'] / $div) * 100, 1) : 0.0,
        'neg_pct'         => $totalRev > 0 ? round(((int)$ov['neg_count'] / $div) * 100, 1) : 0.0,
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
        $star = (int)$r['rating'];
        if (isset($ratMap[$star])) {
            $ratMap[$star] = (int)$r['total'];
        }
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
        'year'         => (int)$r['year'],
        'review_count' => (int)$r['review_count'],
        'avg_rating'   => (float)$r['avg_rating'],
        'pos_count'    => (int)$r['pos_count'],
        'neu_count'    => (int)$r['neu_count'],
        'neg_count'    => (int)$r['neg_count'],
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
            'province'     => $r['province'],
            'beach_count'  => (int)$r['beach_count'],
            'review_count' => (int)$r['review_count'],
            'avg_rating'   => (float)$r['avg_rating'],
            'pos_count'    => (int)$r['pos_count'],
            'neu_count'    => (int)$r['neu_count'],
            'neg_count'    => (int)$r['neg_count'],
            'pos_pct'      => round(((int)$r['pos_count'] / $cnt) * 100, 1),
            'neg_pct'      => round(((int)$r['neg_count'] / $cnt) * 100, 1),
        ];
    }, $prStmt->fetchAll());

    // 5. Topics breakdown & quotes (fast SQL candidate fetch + PHP regex filtering for shared hosting speed)
    $topicDefs = [
        'kebersihan' => [
            'col'      => 'topic_kebersihan',
            'title'    => 'Kebersihan Pantai',
            'subtitle' => 'Sanitasi, Sampah & Perawatan Pesisir',
            'image'    => 'assets/images/topic-kebersihan.jpg',
            'pos_re'   => '/\b(bersih|terawat|asri|rapi)\b/iu',
            'pos_ex'   => '/\b(kotor|sampah|jorok|bau|kumuh)\b/iu',
            'neg_re'   => '/\b(kotor|sampah|jorok|bau|kumuh|limbah|tidak terawat|gak terawat)\b/iu',
        ],
        'parkir' => [
            'col'      => 'topic_parkir',
            'title'    => 'Parkir & Retribusi',
            'subtitle' => 'Tata Kelola Parkir, Tiket & Pungli',
            'image'    => 'assets/images/topic-parkir.jpg',
            'pos_re'   => '/\b(parkir|parkiran|luas|aman|murah|rapi|teratur)\b/iu',
            'pos_ex'   => '/\b(pungli|mahal|liar|sempit|dipalak)\b/iu',
            'neg_re'   => '/\b(parkir|pungli|jukir|mahal|retribusi|tiket)\b/iu',
        ],
        'akses' => [
            'col'      => 'topic_akses',
            'title'    => 'Akses Jalan & Rute',
            'subtitle' => 'Infrastruktur Jalan, Transportasi & Konektivitas',
            'image'    => 'assets/images/topic-akses.jpg',
            'pos_re'   => '/\b(akses|jalan masuk|jalan menuju|aspal|jalur|rute|mudah dijangkau)\b/iu',
            'pos_ex'   => '/\b(rusak|berlubang|sempit|becek|macet|jelek|parah|jalan sehat|jalan jalan|jalan-jalan)\b/iu',
            'neg_re'   => '/\b(akses|jalan|rusak|berlubang|becek|sempit|macet|terjal)\b/iu',
        ],
        'kuliner' => [
            'col'      => 'topic_kuliner',
            'title'    => 'Kuliner & Warung Lokal',
            'subtitle' => 'Seafood, Jajanan Pantai & UMKM Kuliner',
            'image'    => 'assets/images/topic-kuliner.jpg',
            'pos_re'   => '/\b(kuliner|seafood|warung|ikan bakar|kelapa|jajanan|resto)\b/iu',
            'pos_ex'   => '/\b(mahal|getok|kecewa|basi|kotor|rusa)\b/iu',
            'neg_re'   => '/\b(mahal|warung|kuliner|seafood|ikan|harga)\b/iu',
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
        $tot = (int)($st['total'] ?? 0);
        $pos = (int)($st['pos_count'] ?? 0);
        $neu = (int)($st['neu_count'] ?? 0);
        $neg = (int)($st['neg_count'] ?? 0);

        $posCandStmt = $pdo->prepare("
            SELECT beach_name, province, rating, review_year, review_text, clean_review
            FROM reviews
            WHERE {$whereSql} AND {$col} = 1 AND sentiment_label = 'Positive'
              AND CHAR_LENGTH(review_text) BETWEEN 25 AND 240
            ORDER BY rating DESC, published_at DESC
            LIMIT 25
        ");
        $posCandStmt->execute($params);
        $posCandidates = $posCandStmt->fetchAll();

        $posQuotes = [];
        foreach ($posCandidates as $c) {
            $txt = (string)($c['clean_review'] ?: $c['review_text']);
            if (preg_match($cfg['pos_re'], $txt) && !preg_match($cfg['pos_ex'], $txt)) {
                $posQuotes[] = $c;
                if (count($posQuotes) >= 2) break;
            }
        }
        if (empty($posQuotes) && !empty($posCandidates)) {
            $posQuotes = array_slice($posCandidates, 0, 2);
        }

        $negCandStmt = $pdo->prepare("
            SELECT beach_name, province, rating, review_year, review_text, clean_review
            FROM reviews
            WHERE {$whereSql} AND {$col} = 1 AND sentiment_label = 'Negative'
              AND CHAR_LENGTH(review_text) BETWEEN 25 AND 240
            ORDER BY rating ASC, published_at DESC
            LIMIT 25
        ");
        $negCandStmt->execute($params);
        $negCandidates = $negCandStmt->fetchAll();

        $negQuotes = [];
        foreach ($negCandidates as $c) {
            $txt = (string)($c['clean_review'] ?: $c['review_text']);
            if (preg_match($cfg['neg_re'], $txt)) {
                $negQuotes[] = $c;
                if (count($negQuotes) >= 2) break;
            }
        }
        if (empty($negQuotes) && !empty($negCandidates)) {
            $negQuotes = array_slice($negCandidates, 0, 2);
        }

        $topics[] = [
            'key'            => $key,
            'title'          => $cfg['title'],
            'subtitle'       => $cfg['subtitle'],
            'image'          => $cfg['image'],
            'total_mentions' => $tot,
            'pos_count'      => $pos,
            'neu_count'      => $neu,
            'neg_count'      => $neg,
            'pos_pct'        => $tot > 0 ? round(($pos / $tot) * 100, 1) : 0.0,
            'neu_pct'        => $tot > 0 ? round(($neu / $tot) * 100, 1) : 0.0,
            'neg_pct'        => $tot > 0 ? round(($neg / $tot) * 100, 1) : 0.0,
            'pos_quotes'     => array_map(fn($q) => [
                'beach'    => $q['beach_name'],
                'province' => $q['province'],
                'rating'   => (int)$q['rating'],
                'year'     => $q['review_year'] ? (int)$q['review_year'] : null,
                'text'     => $q['review_text'],
            ], $posQuotes),
            'neg_quotes'     => array_map(fn($q) => [
                'beach'    => $q['beach_name'],
                'province' => $q['province'],
                'rating'   => (int)$q['rating'],
                'year'     => $q['review_year'] ? (int)$q['review_year'] : null,
                'text'     => $q['review_text'],
            ], $negQuotes),
        ];
    }

    echo json_encode([
        'filters'   => [
            'province'  => $province,
            'year_from' => $yearFrom,
            'year_to'   => $yearTo,
            'sentiment' => $sentiment,
            'beach_id'  => $beachId,
        ],
        'overview'  => $overview,
        'ratings'   => $ratings,
        'yearly'    => $yearly,
        'provinces' => $provinces,
        'topics'    => $topics,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Terjadi kesalahan saat memproses kueri analitik database.',
        'code'  => 'ANALYTICS_QUERY_ERROR',
    ], JSON_UNESCAPED_UNICODE);
}
