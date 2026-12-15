<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/ai.php';

// 1. Simple IP-based rate limiting (max 20 requests / 60s)
$ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$rateFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'wisatara_ai_rl_' . md5($ip) . '.json';
$now = time();
$timestamps = [];
if (is_file($rateFile)) {
    $raw = json_decode((string)@file_get_contents($rateFile), true);
    if (is_array($raw)) {
        $timestamps = array_values(array_filter($raw, fn($t) => is_int($t) && ($now - $t) < 60));
    }
}
if (count($timestamps) >= WISATARA_AI_RATE_LIMIT_PER_MIN) {
    http_response_code(429);
    echo json_encode(['error' => 'Batas permintaan WISATARA AI tercapai (maks. 20/menit). Tunggu sebentar lalu coba lagi.']);
    exit;
}
$timestamps[] = $now;
@file_put_contents($rateFile, json_encode($timestamps));

// 2. Parse & validate request body
$body = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(['error' => 'Format JSON tidak valid.']);
    exit;
}

$userMsg = trim((string)($body['message'] ?? ''));
$userMsg = preg_replace('/[\x00-\x1F\x7F]/u', '', $userMsg);
if (mb_strlen($userMsg, 'UTF-8') < 2 || mb_strlen($userMsg, 'UTF-8') > 400) {
    http_response_code(400);
    echo json_encode(['error' => 'Pertanyaan harus antara 2 hingga 400 karakter.']);
    exit;
}

$pdo = getDbConnection(true);
if (!$pdo instanceof PDO) {
    http_response_code(503);
    echo json_encode([
        'error' => 'Database MySQL belum terhubung di server hosting. Periksa konfigurasi .env dan pastikan database sudah di-import.',
        'code'  => 'DB_UNAVAILABLE',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 3. Strictly validate shared dashboard context against DB whitelist
$rawCtx = is_array($body['context'] ?? null) ? $body['context'] : [];
$allowedPages = ['home', 'explore', 'ranking', 'analytics', 'insights', 'business'];
$page = in_array($rawCtx['page'] ?? '', $allowedPages, true) ? (string)$rawCtx['page'] : 'home';

$validProvinces = $pdo->query("SELECT DISTINCT province FROM beaches ORDER BY province ASC")->fetchAll(PDO::FETCH_COLUMN);
$province = trim((string)($rawCtx['province'] ?? 'ALL'));
if ($province !== 'ALL' && !in_array($province, $validProvinces, true)) {
    $province = 'ALL';
}

$yearFrom = max(2013, min(2025, (int)($rawCtx['year_from'] ?? 2013)));
$yearTo = max($yearFrom, min(2025, (int)($rawCtx['year_to'] ?? 2025)));

$allowedSentiments = ['ALL', 'Positive', 'Neutral', 'Negative', 'Split'];
$sentiment = in_array($rawCtx['sentiment'] ?? '', $allowedSentiments, true) ? (string)$rawCtx['sentiment'] : 'ALL';

$beachId = max(0, (int)($rawCtx['beach_id'] ?? 0));
$selectedBeach = null;
if ($beachId > 0) {
    $bStmt = $pdo->prepare("SELECT * FROM beaches WHERE id = ? LIMIT 1");
    $bStmt->execute([$beachId]);
    $selectedBeach = $bStmt->fetch() ?: null;
    if (!$selectedBeach) {
        $beachId = 0;
    }
}

// Check if user's text asks about a specific province not in active filter (and validate against 24 provinces)
$msgLower = mb_strtolower($userMsg, 'UTF-8');
$mentionedUnknownProv = null;
if (str_contains($msgLower, 'lampung') || str_contains($msgLower, 'aceh') || str_contains($msgLower, 'riau') || str_contains($msgLower, 'maluku')) {
    foreach (['Lampung', 'Aceh', 'Riau', 'Maluku'] as $candidate) {
        if (str_contains($msgLower, mb_strtolower($candidate, 'UTF-8')) && !in_array($candidate, $validProvinces, true)) {
            $mentionedUnknownProv = $candidate;
        }
    }
}

// 4. Query scoped data from MySQL based strictly on validated context
$where = ['review_year BETWEEN ? AND ?'];
$params = [$yearFrom, $yearTo];

if ($beachId > 0) {
    $where[] = 'beach_id = ?';
    $params[] = $beachId;
} elseif ($province !== 'ALL') {
    $where[] = 'province = ?';
    $params[] = $province;
}

if ($sentiment !== 'ALL') {
    $where[] = 'sentiment_label = ?';
    $params[] = $sentiment;
}

$whereSql = implode(' AND ', $where);

$ovStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_reviews,
        COUNT(DISTINCT beach_id) AS total_beaches,
        COUNT(DISTINCT province) AS total_provinces,
        COALESCE(ROUND(AVG(rating), 2), 0) AS avg_rating,
        COALESCE(SUM(sentiment_label = 'Positive'), 0) AS pos_count,
        COALESCE(SUM(sentiment_label = 'Neutral'), 0) AS neu_count,
        COALESCE(SUM(sentiment_label = 'Negative'), 0) AS neg_count,
        COALESCE(SUM(sentiment_label = 'Split'), 0) AS split_count,
        COALESCE(SUM(topic_kebersihan), 0) AS keb_count,
        COALESCE(SUM(topic_parkir), 0) AS par_count,
        COALESCE(SUM(topic_akses), 0) AS aks_count,
        COALESCE(SUM(topic_kuliner), 0) AS kul_count,
        COALESCE(SUM(topic_kebersihan = 1 AND sentiment_label = 'Negative'), 0) AS keb_neg,
        COALESCE(SUM(topic_parkir = 1 AND sentiment_label = 'Negative'), 0) AS par_neg,
        COALESCE(SUM(topic_akses = 1 AND sentiment_label = 'Negative'), 0) AS aks_neg,
        COALESCE(SUM(topic_kuliner = 1 AND sentiment_label = 'Positive'), 0) AS kul_pos
    FROM reviews
    WHERE {$whereSql}
");
$ovStmt->execute($params);
$ov = $ovStmt->fetch();

// Top beaches in current scope (min 5 reviews if scope has >=5 beaches, else min 1)
$minRevForScope = ($beachId > 0 || $province !== 'ALL') ? 1 : 10;
$topRatingStmt = $pdo->prepare("
    SELECT beach_name, province, COUNT(*) AS cnt, ROUND(AVG(rating), 2) AS avg_rat,
           ROUND(SUM(sentiment_label = 'Positive') * 100.0 / COUNT(*), 1) AS pos_pct,
           ROUND(SUM(sentiment_label = 'Negative') * 100.0 / COUNT(*), 1) AS neg_pct
    FROM reviews
    WHERE {$whereSql}
    GROUP BY beach_id, beach_name, province
    HAVING COUNT(*) >= ?
    ORDER BY avg_rat DESC, cnt DESC
    LIMIT 5
");
$topRatingStmt->execute(array_merge($params, [$minRevForScope]));
$topRated = $topRatingStmt->fetchAll();

$topNegBeachesStmt = $pdo->prepare("
    SELECT beach_name, province, COUNT(*) AS cnt, ROUND(AVG(rating), 2) AS avg_rat,
           ROUND(SUM(sentiment_label = 'Negative') * 100.0 / COUNT(*), 1) AS neg_pct
    FROM reviews
    WHERE {$whereSql}
    GROUP BY beach_id, beach_name, province
    HAVING COUNT(*) >= ?
    ORDER BY neg_pct DESC, cnt DESC
    LIMIT 5
");
$topNegBeachesStmt->execute(array_merge($params, [$minRevForScope]));
$topNegBeaches = $topNegBeachesStmt->fetchAll();

$provStatsStmt = $pdo->prepare("
    SELECT province, COUNT(DISTINCT beach_id) AS beaches, COUNT(*) AS cnt, ROUND(AVG(rating), 2) AS avg_rat,
           ROUND(SUM(sentiment_label = 'Positive') * 100.0 / COUNT(*), 1) AS pos_pct,
           ROUND(SUM(sentiment_label = 'Negative') * 100.0 / COUNT(*), 1) AS neg_pct
    FROM reviews
    WHERE {$whereSql}
    GROUP BY province
    ORDER BY pos_pct DESC, cnt DESC
    LIMIT 8
");
$provStatsStmt->execute($params);
$provLeaders = $provStatsStmt->fetchAll();

$yearlyStmt = $pdo->prepare("
    SELECT review_year AS year, COUNT(*) AS cnt, ROUND(AVG(rating), 2) AS avg_rat,
           SUM(sentiment_label = 'Positive') AS pos, SUM(sentiment_label = 'Negative') AS neg
    FROM reviews
    WHERE {$whereSql} AND review_year IS NOT NULL
    GROUP BY review_year
    ORDER BY review_year ASC
");
$yearlyStmt->execute($params);
$yearlyRows = $yearlyStmt->fetchAll();

$samplePosStmt = $pdo->prepare("
    SELECT beach_name, province, rating, review_year, review_text
    FROM reviews
    WHERE {$whereSql} AND sentiment_label = 'Positive' AND CHAR_LENGTH(review_text) BETWEEN 30 AND 200
    ORDER BY rating DESC, published_at DESC
    LIMIT 3
");
$samplePosStmt->execute($params);
$samplePos = $samplePosStmt->fetchAll();

$sampleNegStmt = $pdo->prepare("
    SELECT beach_name, province, rating, review_year, review_text
    FROM reviews
    WHERE {$whereSql} AND sentiment_label = 'Negative' AND CHAR_LENGTH(review_text) BETWEEN 30 AND 200
    ORDER BY rating ASC, published_at DESC
    LIMIT 3
");
$sampleNegStmt->execute($params);
$sampleNeg = $sampleNegStmt->fetchAll();

$scopeLabel = $selectedBeach
    ? "{$selectedBeach['name']} ({$selectedBeach['province']})"
    : ($province !== 'ALL' ? "Provinsi {$province}" : "Nasional (24 Provinsi)");
$scopeLabel .= " • {$yearFrom}–{$yearTo}";
if ($sentiment !== 'ALL') {
    $scopeLabel .= " • Sentimen {$sentiment}";
}

$factsPacket = [
    'active_page' => $page,
    'scope' => $scopeLabel,
    'selected_beach' => $selectedBeach ? [
        'name' => $selectedBeach['name'],
        'province' => $selectedBeach['province'],
        'avg_rating' => (float)$selectedBeach['avg_rating'],
        'review_count' => (int)$selectedBeach['review_count'],
    ] : null,
    'overview' => $ov,
    'top_rated_beaches' => $topRated,
    'highest_negative_beaches' => $topNegBeaches,
    'province_leaders_by_pos_pct' => $provLeaders,
    'yearly_trends' => $yearlyRows,
    'sample_positive_reviews' => $samplePos,
    'sample_negative_reviews' => $sampleNeg,
];

// 5. Try external LLM API if configured
if (WISATARA_AI_ENABLED) {
    $systemInstruction = "Anda adalah WISATARA AI (Tourism Intelligence Assistant) untuk dashboard wisata pantai Indonesia. "
        . "Aturan mutlak: Gunakan HANYA angka, nama pantai, dan fakta dari JSON data MySQL yang diberikan. "
        . "Jangan pernah mengarang angka atau provinsi yang tidak ada di dataset. Jawab dalam Bahasa Indonesia yang ringkas, terstruktur (bullet points), dan sertakan konteks filter aktif.";

    $promptPayload = "Konteks Dashboard: {$scopeLabel}\n"
        . ($mentionedUnknownProv ? "Catatan Sistem: Provinsi {$mentionedUnknownProv} TIDAK ada dalam 24 provinsi di dataset.\n" : '')
        . "Pertanyaan Pengguna: {$userMsg}\n\n"
        . "Fakta Database MySQL:\n" . json_encode($factsPacket, JSON_UNESCAPED_UNICODE);

    $llmReply = null;
    $llmError = null;

    if (!function_exists('curl_init')) {
        $llmError = 'Ekstensi PHP cURL tidak tersedia di server';
    } elseif (WISATARA_AI_PROVIDER === 'openai') {
        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . WISATARA_AI_API_KEY,
            ],
            CURLOPT_POSTFIELDS => json_encode([
                'model'       => WISATARA_AI_MODEL ?: 'gpt-4o-mini',
                'messages'    => [
                    ['role' => 'system', 'content' => $systemInstruction],
                    ['role' => 'user', 'content' => $promptPayload],
                ],
                'temperature' => 0.25,
            ]),
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);
        if ($resp && $code >= 200 && $code < 300) {
            $j = json_decode($resp, true);
            $llmReply = $j['choices'][0]['message']['content'] ?? null;
        } else {
            $llmError = $code === 0 ? "Koneksi OpenAI gagal ({$curlErr})" : "API OpenAI HTTP {$code}";
        }
    } else {
        $model = WISATARA_AI_MODEL ?: 'gemini-2.5-flash';
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode(WISATARA_AI_API_KEY);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode([
                'systemInstruction' => ['parts' => [['text' => $systemInstruction]]],
                'contents'          => [['parts' => [['text' => $promptPayload]]]],
                'generationConfig'  => ['temperature' => 0.25],
            ]),
        ]);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);
        if ($resp && $code >= 200 && $code < 300) {
            $j = json_decode($resp, true);
            $llmReply = $j['candidates'][0]['content']['parts'][0]['text'] ?? null;
            if (!$llmReply) {
                $llmError = 'Respons Gemini tidak berisi teks jawaban';
            }
        } elseif ($code === 400 || $code === 401 || $code === 403) {
            $llmError = "API Key Gemini tidak valid atau akses ditolak (HTTP {$code})";
        } elseif ($code === 429) {
            $llmError = 'Kuota atau rate limit Gemini API tercapai (HTTP 429)';
        } elseif ($code === 0) {
            $llmError = "Koneksi ke Gemini API gagal/timeout ({$curlErr})";
        } else {
            $llmError = "Gemini API error HTTP {$code}";
        }
    }

    if ($llmReply) {
        echo json_encode([
            'mode' => 'live_llm',
            'mode_label' => 'Online • Live LLM + MySQL',
            'answer_html' => nl2br(htmlspecialchars(trim($llmReply), ENT_QUOTES, 'UTF-8')),
            'source' => "MySQL wisatara_db ({$scopeLabel})",
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
    // If external LLM failed, continue gracefully to deterministic SQL engine with warning
    $fallbackNotice = "Catatan: Koneksi model AI eksternal gagal ({$llmError}), dialihkan ke Mode Demo SQL.";
} else {
    $fallbackNotice = null;
}

// 6. Demo Mode (Live MySQL Data-Grounded Engine covering all 4 AI capabilities)
$tot = (int)$ov['total_reviews'];
$pos = (int)$ov['pos_count'];
$neu = (int)$ov['neu_count'];
$neg = (int)$ov['neg_count'];
$posPct = $tot > 0 ? round(($pos / $tot) * 100, 1) : 0;
$negPct = $tot > 0 ? round(($neg / $tot) * 100, 1) : 0;
$neuPct = $tot > 0 ? round(($neu / $tot) * 100, 1) : 0;

$esc = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
$fmt = fn($n) => number_format((float)$n, 0, ',', '.');

$lines = [];
if ($mentionedUnknownProv) {
    $lines[] = "<p><strong>Catatan Cakupan Data:</strong> Provinsi <strong>{$esc($mentionedUnknownProv)}</strong> tidak terdapat pada korpus 24 provinsi di dataset WISATARA. Berikut analisis berdasarkan filter aktif saat ini (<strong>{$esc($scopeLabel)}</strong>):</p>";
}

if ($tot === 0) {
    $lines[] = "<p>Pada kombinasi filter <strong>{$esc($scopeLabel)}</strong> tidak ditemukan ulasan di database. Coba perluas rentang tahun atau pilih provinsi lain.</p>";
} elseif (preg_match('/(bisnis|usaha|umkm|peluang|ide|kuliner|parkir|usaha)/u', $msgLower)) {
    // Capability B: AI Business Consultant
    $topicPairs = [
        'Kebersihan & Pengelolaan Sampah' => ['neg' => (int)$ov['keb_neg'], 'tot' => (int)$ov['keb_count'], 'opp' => 'Jasa pengelolaan kebersihan pantai & bank sampah daur ulang berbasis Pokdarwis'],
        'Parkir & E-Ticketing' => ['neg' => (int)$ov['par_neg'], 'tot' => (int)$ov['par_count'], 'opp' => 'Sistem parkir digital QRIS & e-ticketing transparan anti-pungli'],
        'Akses Jalan & Transportasi' => ['neg' => (int)$ov['aks_neg'], 'tot' => (int)$ov['aks_count'], 'opp' => 'Layanan last-mile shuttle/sewa kendaraan dari hub utama ke bibir pantai'],
    ];
    uasort($topicPairs, fn($a, $b) => $b['neg'] <=> $a['neg']);
    $topIssueName = array_key_first($topicPairs);
    $topIssue = $topicPairs[$topIssueName];

    $lines[] = "<p><strong>Analisis Konsultan Bisnis WISATARA ({$esc($scopeLabel)}):</strong></p><ul>";
    $lines[] = "<li><strong>Prioritas Masalah #1 — {$esc($topIssueName)}:</strong> Tercatat <strong>{$fmt($topIssue['neg'])} keluhan negatif</strong> dari {$fmt($topIssue['tot'])} sebutan. <em>Peluang:</em> {$esc($topIssue['opp'])}.</li>";
    $lines[] = "<li><strong>Kekuatan Kuliner Lokal:</strong> Topik kuliner mencatat <strong>{$fmt($ov['kul_pos'])} ulasan positif</strong> dari {$fmt($ov['kul_count'])} sebutan — potensial untuk direktori menu transparan UMKM &amp; pre-order paket piknik pesisir.</li>";
    if (!empty($topNegBeaches[0])) {
        $nb = $topNegBeaches[0];
        $lines[] = "<li><strong>Lokasi Prioritas Intervensi:</strong> <strong>{$esc($nb['beach_name'])}</strong> ({$esc($nb['province'])}) memiliki sentimen negatif {$nb['neg_pct']}% dari {$fmt($nb['cnt'])} ulasan.</li>";
    }
    $lines[] = "</ul>";
} elseif (preg_match('/(ringkas|rangkum|keluhan|pujian|pengalaman|bagaimana|sentimen)/u', $msgLower)) {
    // Capability D: AI Review Summarizer
    $lines[] = "<p><strong>Ringkasan Ulasan ({$esc($scopeLabel)}):</strong></p><ul>";
    $lines[] = "<li>Total <strong>{$fmt($tot)} ulasan</strong> pada <strong>{$fmt($ov['total_beaches'])} pantai</strong> dengan rata-rata rating <strong>★ " . number_format((float)$ov['avg_rating'], 2, ',', '.') . "</strong>.</li>";
    $lines[] = "<li><strong>Sentimen:</strong> Positif <strong>{$fmt($pos)} ({$posPct}%)</strong>, Netral <strong>{$fmt($neu)} ({$neuPct}%)</strong>, Negatif <strong>{$fmt($neg)} ({$negPct}%)</strong>.</li>";
    $lines[] = "<li><strong>Topik Dominan:</strong> Kebersihan ({$fmt($ov['keb_count'])} sebutan, {$fmt($ov['keb_neg'])} negatif), Kuliner ({$fmt($ov['kul_count'])} sebutan, {$fmt($ov['kul_pos'])} positif), Parkir ({$fmt($ov['par_count'])} sebutan, {$fmt($ov['par_neg'])} negatif), Akses ({$fmt($ov['aks_count'])} sebutan, {$fmt($ov['aks_neg'])} negatif).</li>";
    if (!empty($samplePos[0])) {
        $lines[] = "<li><strong>Contoh Pujian:</strong> “{$esc($samplePos[0]['review_text'])}” — <em>{$esc($samplePos[0]['beach_name'])} ({$samplePos[0]['rating']}★)</em></li>";
    }
    if (!empty($sampleNeg[0])) {
        $lines[] = "<li><strong>Contoh Keluhan:</strong> “{$esc($sampleNeg[0]['review_text'])}” — <em>{$esc($sampleNeg[0]['beach_name'])} ({$sampleNeg[0]['rating']}★)</em></li>";
    }
    $lines[] = "</ul>";
} elseif (preg_match('/(rekomendasi|wisata|liburan|pantai bagus|kunjungi|cocok)/u', $msgLower)) {
    // Capability C: AI Travel Assistant
    $lines[] = "<p><strong>Rekomendasi Destinasi WISATARA ({$esc($scopeLabel)}):</strong></p><ul>";
    foreach (array_slice($topRated, 0, 4) as $i => $b) {
        $rank = $i + 1;
        $lines[] = "<li><strong>#{$rank} {$esc($b['beach_name'])}</strong> ({$esc($b['province'])}) — Rating <strong>★ {$b['avg_rat']}</strong>, Positif <strong>{$b['pos_pct']}%</strong> ({$fmt($b['cnt'])} ulasan).</li>";
    }
    $lines[] = "</ul><p><em>Tips:</em> Klik destinasi di halaman Explore atau Ranking untuk membaca ulasan terbaru sebelum berangkat.</p>";
} else {
    // Capability A: AI Data Analyst (ratings, province comparison, trends, negative count)
    $lines[] = "<p><strong>Analisis Data WISATARA ({$esc($scopeLabel)}):</strong></p><ul>";
    $lines[] = "<li><strong>Ringkasan Korpus:</strong> {$fmt($tot)} ulasan, {$fmt($ov['total_beaches'])} pantai, rata-rata rating <strong>★ " . number_format((float)$ov['avg_rating'], 2, ',', '.') . "</strong> (Positif {$posPct}%, Netral {$neuPct}%, Negatif {$negPct}%).</li>";
    if (!empty($topRated[0])) {
        $b = $topRated[0];
        $lines[] = "<li><strong>Rating Tertinggi (min. {$minRevForScope} ulasan):</strong> <strong>{$esc($b['beach_name'])}</strong> ({$esc($b['province'])}) dengan ★ {$b['avg_rat']} ({$fmt($b['cnt'])} ulasan).</li>";
    }
    if (!empty($provLeaders[0]) && $province === 'ALL' && $beachId === 0) {
        $pl = $provLeaders[0];
        $lines[] = "<li><strong>Provinsi Sentimen Positif Tertinggi:</strong> <strong>{$esc($pl['province'])}</strong> ({$pl['pos_pct']}% positif dari {$fmt($pl['cnt'])} ulasan).</li>";
    }
    if (!empty($yearlyRows)) {
        $peak = $yearlyRows[0];
        foreach ($yearlyRows as $yr) {
            if ((int)$yr['cnt'] > (int)$peak['cnt']) $peak = $yr;
        }
        $lines[] = "<li><strong>Tren Tahunan:</strong> Puncak ulasan pada filter ini terjadi di tahun <strong>{$peak['year']}</strong> ({$fmt($peak['cnt'])} ulasan, rating rata-rata ★ {$peak['avg_rat']}).</li>";
    }
    $lines[] = "</ul>";
}

if ($fallbackNotice) {
    array_unshift($lines, "<p class=\"ai-demo-note\">{$esc($fallbackNotice)}</p>");
}

echo json_encode([
    'mode' => 'demo_sql',
    'mode_label' => 'Mode Demo • Live MySQL Engine',
    'answer_html' => implode('', $lines),
    'source' => "MySQL wisatara_db • {$scopeLabel}",
], JSON_UNESCAPED_UNICODE);
