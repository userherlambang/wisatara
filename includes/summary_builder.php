<?php
declare(strict_types=1);

/**
 * Builds the unified WISATARA dashboard dataset payload directly from MySQL.
 * Guarantees a single source of truth across initial render, API responses, and JSON cache.
 */
function buildDashboardDataFromDb(PDO $pdo): array
{
    // 1. Overview KPIs
    $overview = $pdo->query("
        SELECT
            COUNT(*) AS total_reviews,
            COUNT(DISTINCT beach_id) AS total_beaches,
            COUNT(DISTINCT province) AS total_provinces,
            MIN(review_year) AS min_year,
            MAX(review_year) AS max_year,
            ROUND(AVG(rating), 2) AS avg_rating,
            SUM(sentiment_label = 'Positive') AS pos_count,
            SUM(sentiment_label = 'Neutral') AS neu_count,
            SUM(sentiment_label = 'Negative') AS neg_count,
            SUM(sentiment_label = 'Split') AS split_count,
            SUM(all_agree <> '') AS all_agree_count,
            SUM(province_uncertain = 1) AS uncertain_province_reviews
        FROM reviews
    ")->fetch();

    // Cast numeric fields cleanly
    foreach ($overview as $k => $v) {
        $overview[$k] = $k === 'avg_rating' ? (float)$v : (int)$v;
    }

    // 2. Rating distribution (1..5)
    $ratingRows = $pdo->query("
        SELECT rating, COUNT(*) AS total
        FROM reviews
        GROUP BY rating
        ORDER BY rating ASC
    ")->fetchAll();
    $ratings = array_map(fn($r) => ['rating' => (int)$r['rating'], 'total' => (int)$r['total']], $ratingRows);

    // 3. Province breakdown (all 24 provinces)
    $provRows = $pdo->query("
        SELECT
            b.province,
            COUNT(DISTINCT b.id) AS beach_count,
            SUM(b.review_count) AS review_count,
            ROUND(SUM(b.avg_rating * b.review_count) / NULLIF(SUM(b.review_count), 0), 2) AS avg_rating,
            SUM(b.pos_count) AS pos_count,
            SUM(b.neu_count) AS neu_count,
            SUM(b.neg_count) AS neg_count,
            SUM(b.split_count) AS split_count
        FROM beaches b
        GROUP BY b.province
        ORDER BY review_count DESC
    ")->fetchAll();

    $provinces = array_map(function ($r) {
        $rev = (int)$r['review_count'];
        return [
            'province' => $r['province'],
            'beach_count' => (int)$r['beach_count'],
            'review_count' => $rev,
            'avg_rating' => (float)$r['avg_rating'],
            'pos_count' => (int)$r['pos_count'],
            'neu_count' => (int)$r['neu_count'],
            'neg_count' => (int)$r['neg_count'],
            'split_count' => (int)$r['split_count'],
            'pos_pct' => $rev > 0 ? round(((int)$r['pos_count'] / $rev) * 100, 1) : 0.0,
            'neu_pct' => $rev > 0 ? round(((int)$r['neu_count'] / $rev) * 100, 1) : 0.0,
            'neg_pct' => $rev > 0 ? round(((int)$r['neg_count'] / $rev) * 100, 1) : 0.0,
        ];
    }, $provRows);

    // 4. Yearly trends (2013-2025)
    $yearRows = $pdo->query("
        SELECT
            review_year AS year,
            COUNT(*) AS review_count,
            ROUND(AVG(rating), 2) AS avg_rating,
            SUM(sentiment_label = 'Positive') AS pos_count,
            SUM(sentiment_label = 'Neutral') AS neu_count,
            SUM(sentiment_label = 'Negative') AS neg_count,
            SUM(sentiment_label = 'Split') AS split_count
        FROM reviews
        WHERE review_year IS NOT NULL
        GROUP BY review_year
        ORDER BY review_year ASC
    ")->fetchAll();

    $trends = array_map(fn($r) => [
        'year' => (int)$r['year'],
        'review_count' => (int)$r['review_count'],
        'avg_rating' => (float)$r['avg_rating'],
        'pos_count' => (int)$r['pos_count'],
        'neu_count' => (int)$r['neu_count'],
        'neg_count' => (int)$r['neg_count'],
        'split_count' => (int)$r['split_count'],
    ], $yearRows);

    // Yearly by top provinces for interactive trend filtering
    $provYearRows = $pdo->query("
        SELECT
            province,
            review_year AS year,
            COUNT(*) AS review_count,
            ROUND(AVG(rating), 2) AS avg_rating,
            SUM(sentiment_label = 'Positive') AS pos_count,
            SUM(sentiment_label = 'Neutral') AS neu_count,
            SUM(sentiment_label = 'Negative') AS neg_count
        FROM reviews
        WHERE review_year IS NOT NULL
        GROUP BY province, review_year
        ORDER BY province ASC, review_year ASC
    ")->fetchAll();

    $trendsByProvince = [];
    foreach ($provYearRows as $r) {
        $p = $r['province'];
        $trendsByProvince[$p][] = [
            'year' => (int)$r['year'],
            'review_count' => (int)$r['review_count'],
            'avg_rating' => (float)$r['avg_rating'],
            'pos_count' => (int)$r['pos_count'],
            'neu_count' => (int)$r['neu_count'],
            'neg_count' => (int)$r['neg_count'],
        ];
    }

    // 5. All 475 beaches for Leaflet map & client-side ranking/filtering
    $beachRows = $pdo->query("
        SELECT
            id, name, province, province_uncertain, lat, lng, coord_source,
            review_count, avg_rating, pos_count, neu_count, neg_count, split_count,
            pos_pct, neu_pct, neg_pct, dominant_sentiment, image_path
        FROM beaches
        ORDER BY review_count DESC, avg_rating DESC
    ")->fetchAll();

    $beaches = array_map(fn($b) => [
        'id' => (int)$b['id'],
        'name' => $b['name'],
        'province' => $b['province'],
        'province_uncertain' => (bool)$b['province_uncertain'],
        'lat' => (float)$b['lat'],
        'lng' => (float)$b['lng'],
        'coord_source' => $b['coord_source'],
        'review_count' => (int)$b['review_count'],
        'avg_rating' => (float)$b['avg_rating'],
        'pos_count' => (int)$b['pos_count'],
        'neu_count' => (int)$b['neu_count'],
        'neg_count' => (int)$b['neg_count'],
        'split_count' => (int)$b['split_count'],
        'pos_pct' => (float)$b['pos_pct'],
        'neu_pct' => (float)$b['neu_pct'],
        'neg_pct' => (float)$b['neg_pct'],
        'dominant_sentiment' => $b['dominant_sentiment'],
        'image_path' => $b['image_path'],
    ], $beachRows);

    // 6. Topic analysis (Kebersihan, Parkir, Akses Jalan, Kuliner)
    $topicDefs = [
        'kebersihan' => [
            'col' => 'topic_kebersihan',
            'title' => 'Kebersihan Pantai',
            'subtitle' => 'Sanitasi, Sampah & Perawatan Pesisir',
            'image' => 'assets/images/topic-kebersihan.jpg',
            'pos_regex' => 'bersih|terawat|asri|rapi',
            'pos_exclude' => 'kotor|sampah|jorok|bau|kumuh',
            'neg_regex' => 'kotor|sampah|jorok|bau|kumuh|limbah|tidak terawat|gak terawat',
        ],
        'kuliner' => [
            'col' => 'topic_kuliner',
            'title' => 'Kuliner & Warung Lokal',
            'subtitle' => 'Seafood, Jajanan Pantai & UMKM Kuliner',
            'image' => 'assets/images/topic-kuliner.jpg',
            'pos_regex' => 'kuliner|seafood|warung|ikan bakar|kelapa|jajanan|resto',
            'pos_exclude' => 'mahal|getok|kecewa|basi|kotor|rusa',
            'neg_regex' => 'mahal|warung|kuliner|seafood|ikan|harga',
        ],
        'parkir' => [
            'col' => 'topic_parkir',
            'title' => 'Parkir & Retribusi',
            'subtitle' => 'Tata Kelola Parkir, Tiket & Pungli',
            'image' => 'assets/images/topic-parkir.jpg',
            'pos_regex' => 'parkir|parkiran|luas|aman|murah|rapi|teratur',
            'pos_exclude' => 'pungli|mahal|liar|sempit|dipalak',
            'neg_regex' => 'parkir|pungli|jukir|mahal|retribusi|tiket',
        ],
        'akses' => [
            'col' => 'topic_akses',
            'title' => 'Akses Jalan & Rute',
            'subtitle' => 'Infrastruktur Jalan, Transportasi & Konektivitas',
            'image' => 'assets/images/topic-akses.jpg',
            'pos_regex' => 'akses|jalan masuk|jalan menuju|aspal|jalur|rute|mudah dijangkau',
            'pos_exclude' => 'rusak|berlubang|sempit|becek|macet|jelek|parah|jalan sehat|jalan jalan|jalan-jalan',
            'neg_regex' => 'akses|jalan|rusak|berlubang|becek|sempit|macet|terjal',
        ],
    ];

    $topics = [];
    foreach ($topicDefs as $key => $cfg) {
        $col = $cfg['col'];
        $stat = $pdo->query("
            SELECT
                COUNT(*) AS total,
                SUM(sentiment_label = 'Positive') AS pos_count,
                SUM(sentiment_label = 'Neutral') AS neu_count,
                SUM(sentiment_label = 'Negative') AS neg_count,
                SUM(sentiment_label = 'Split') AS split_count
            FROM reviews
            WHERE {$col} = 1
        ")->fetch();

        // Fetch representative positive quote
        $posStmt = $pdo->prepare("
            SELECT beach_name, province, rating, review_text
            FROM reviews
            WHERE {$col} = 1
              AND sentiment_label = 'Positive'
              AND CHAR_LENGTH(review_text) BETWEEN 45 AND 210
              AND LOWER(clean_review) REGEXP :pos_re
              AND LOWER(clean_review) NOT REGEXP :pos_ex
            ORDER BY rating DESC, CHAR_LENGTH(review_text) ASC
            LIMIT 2
        ");
        $posStmt->execute([':pos_re' => $cfg['pos_regex'], ':pos_ex' => $cfg['pos_exclude']]);
        $posQuotes = $posStmt->fetchAll();

        // Fetch representative negative quote
        $negStmt = $pdo->prepare("
            SELECT beach_name, province, rating, review_text
            FROM reviews
            WHERE {$col} = 1
              AND sentiment_label = 'Negative'
              AND CHAR_LENGTH(review_text) BETWEEN 45 AND 210
              AND LOWER(clean_review) REGEXP :neg_re
            ORDER BY rating ASC, CHAR_LENGTH(review_text) ASC
            LIMIT 2
        ");
        $negStmt->execute([':neg_re' => $cfg['neg_regex']]);
        $negQuotes = $negStmt->fetchAll();

        $total = (int)$stat['total'];
        $pos = (int)$stat['pos_count'];
        $neu = (int)$stat['neu_count'];
        $neg = (int)$stat['neg_count'];

        $topics[] = [
            'key' => $key,
            'title' => $cfg['title'],
            'subtitle' => $cfg['subtitle'],
            'image' => $cfg['image'],
            'total_mentions' => $total,
            'pos_count' => $pos,
            'neu_count' => $neu,
            'neg_count' => $neg,
            'split_count' => (int)$stat['split_count'],
            'pos_pct' => $total > 0 ? round(($pos / $total) * 100, 1) : 0.0,
            'neg_pct' => $total > 0 ? round(($neg / $total) * 100, 1) : 0.0,
            'pos_quotes' => array_map(fn($q) => [
                'beach' => $q['beach_name'],
                'province' => $q['province'],
                'rating' => (int)$q['rating'],
                'text' => $q['review_text'],
            ], $posQuotes),
            'neg_quotes' => array_map(fn($q) => [
                'beach' => $q['beach_name'],
                'province' => $q['province'],
                'rating' => (int)$q['rating'],
                'text' => $q['review_text'],
            ], $negQuotes),
        ];
    }

    return [
        'generated_at' => date('c'),
        'data_source' => 'mysql:wisatara_db (DATASET IYANDKK.xlsx)',
        'overview' => $overview,
        'ratings' => $ratings,
        'provinces' => $provinces,
        'trends' => $trends,
        'trends_by_province' => $trendsByProvince,
        'topics' => $topics,
        'beaches' => $beaches,
    ];
}
