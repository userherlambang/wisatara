<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/ai.php';
require_once __DIR__ . '/summary_builder.php';

/**
 * Loads the unified WISATARA dashboard summary (from cache or live MySQL).
 */
function getDashboardPayload(): array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $cacheFile = dirname(__DIR__) . '/data/wisatara_summary.json';
    if (is_file($cacheFile)) {
        $decoded = json_decode(file_get_contents($cacheFile), true);
        if (is_array($decoded) && !empty($decoded['overview'])) {
            $cached = $decoded;
            return $cached;
        }
    }

    $pdo = getDbConnection(true);
    if ($pdo instanceof PDO) {
        $cached = buildDashboardDataFromDb($pdo);
        if (!is_dir(dirname($cacheFile))) {
            @mkdir(dirname($cacheFile), 0775, true);
        }
        @file_put_contents($cacheFile, json_encode($cached, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return $cached;
    }

    return [
        'overview' => [
            'total_reviews' => 0, 'total_beaches' => 0, 'total_provinces' => 0,
            'min_year' => 2013, 'max_year' => 2025, 'avg_rating' => 0,
            'pos_count' => 0, 'neu_count' => 0, 'neg_count' => 0, 'split_count' => 0,
            'all_agree_count' => 0, 'uncertain_province_reviews' => 0,
        ],
        'ratings' => [],
        'provinces' => [],
        'trends' => [],
        'trends_by_province' => [],
        'topics' => [],
        'beaches' => [],
    ];
}

if (!function_exists('e')) {
    function e(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('fmtId')) {
    function fmtId(int|float $n): string
    {
        return number_format($n, 0, ',', '.');
    }
}
