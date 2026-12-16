<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$activePage = 'home';
$dashboardData = getDashboardPayload();
$ov = $dashboardData['overview'];

$totalRev = max(1, (int)$ov['total_reviews']);
$posPct = round(($ov['pos_count'] / $totalRev) * 100, 1);
$neuPct = round(($ov['neu_count'] / $totalRev) * 100, 1);
$negPct = round(($ov['neg_count'] / $totalRev) * 100, 1);
$splitPct = round(($ov['split_count'] / $totalRev) * 100, 1);
$agreePct = round(($ov['all_agree_count'] / $totalRev) * 100, 1);

$topics = $dashboardData['topics'] ?? [];
$provinces = $dashboardData['provinces'] ?? [];
$trends = $dashboardData['trends'] ?? [];

$peakYear = ['year' => 2018, 'review_count' => 0];
foreach ($trends as $t) {
    if ($t['review_count'] > $peakYear['review_count']) {
        $peakYear = $t;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>WISATARA — Wisata Nusantara | Eksplorasi &amp; Analitik Pantai Indonesia</title>
  <link rel="icon" type="image/svg+xml" href="assets/images/favicon.svg" />
  <meta name="description" content="Platform eksplorasi dan dashboard analisis sentimen <?= fmtId($ov['total_reviews']) ?> ulasan Google Maps dari <?= fmtId($ov['total_beaches']) ?> pantai di <?= fmtId($ov['total_provinces']) ?> provinsi Indonesia (2013–2025)." />

  <!-- Typography -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet" />

  <!-- Leaflet & Styles -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
  <link rel="stylesheet" href="assets/css/wisatara.css?v=20261216c" />
  <link rel="stylesheet" href="assets/css/peta-maplibre.css?v=20261216c" />
</head>
<body>
  <?php require __DIR__ . '/includes/navbar.php'; ?>

  <main class="page-shell">
    <!-- ================================================================
         1. HERO SECTION
         ================================================================ -->
    <section class="hero" id="home">
      <div class="hero__media">
        <div class="hero__slides" id="hero-parallax-slides">
          <img
            src="assets/images/hero-indonesia-beach.jpg"
            alt="Panorama udara pantai tropis Indonesia dengan pasir putih dan air laut biru jernih"
            class="hero__slide is-active"
          />
          <img
            src="assets/images/beach-karst-jogja.jpg"
            alt="Pemandangan tebing karst dan ombak biru jernih pantai Indonesia"
            class="hero__slide"
            loading="lazy"
          />
          <img
            src="assets/images/beach-pine-java.jpg"
            alt="Pesisir pantai tropis Indonesia dengan pepohonan rindang dan cahaya hangat"
            class="hero__slide"
            loading="lazy"
          />
          <img
            src="assets/images/topic-akses.jpg"
            alt="Panorama pesisir dan teluk biru Indonesia dari ketinggian"
            class="hero__slide"
            loading="lazy"
          />
          <img
            src="assets/images/topic-kebersihan.jpg"
            alt="Garis pantai pasir putih yang bersih dengan air laut jernih Nusantara"
            class="hero__slide"
            loading="lazy"
          />
        </div>
        <div class="hero__scrim"></div>
      </div>

      <div class="container">
        <div class="hero__content">
          <div class="hero__kicker">
            <span class="eyebrow__dot"></span>
            <span>Wisata Nusantara &bull; Digital Entrepreneur Intelligence</span>
          </div>

          <h1 class="hero__title" id="hero-title">WISATARA</h1>
          <p class="hero__subtitle" id="hero-subtitle">Discover Indonesia Through Travelers' Voices</p>

          <p class="hero__desc" id="hero-desc">
            Platform eksplorasi pesisir dan analitik pariwisata berbasis <strong><?= fmtId($ov['total_reviews']) ?></strong> ulasan Google Maps dari <strong><?= fmtId($ov['total_beaches']) ?></strong> pantai di <strong><?= fmtId($ov['total_provinces']) ?></strong> provinsi Indonesia sepanjang periode <?= e((string)$ov['min_year']) ?>–<?= e((string)$ov['max_year']) ?>. Membantu wisatawan menemukan destinasi terbaik dan membekali pelaku UMKM dengan keputusan berbasis data.
          </p>

          <div class="hero__actions" id="hero-actions">
            <a href="#about-data" class="btn btn--primary">
              <span>Explore the Data</span>
              <i data-lucide="arrow-down-right" style="width:18px;height:18px;"></i>
            </a>
            <a href="#explore" class="btn btn--ghost">
              <i data-lucide="map-pin" style="width:17px;height:17px;"></i>
              <span>Peta 475 Pantai</span>
            </a>
          </div>

          <div class="hero__stats" id="hero-stats">
            <div class="hero-stat">
              <div class="hero-stat__val" data-count="<?= (int)$ov['total_reviews'] ?>">0</div>
              <div class="hero-stat__label">Google Maps Reviews</div>
            </div>
            <div class="hero-stat">
              <div class="hero-stat__val" data-count="<?= (int)$ov['total_beaches'] ?>">0</div>
              <div class="hero-stat__label">Indonesian Beaches</div>
            </div>
            <div class="hero-stat">
              <div class="hero-stat__val" data-count="<?= (int)$ov['total_provinces'] ?>">0</div>
              <div class="hero-stat__label">Provinces Covered</div>
            </div>
          </div>
        </div>
      </div>

      <div class="hero__scroll-cue" aria-hidden="true">
        <span>Scroll untuk menelusuri cerita data</span>
        <i data-lucide="chevrons-down" style="width:15px;height:15px;color:var(--ocean);"></i>
      </div>
    </section>

    <!-- ================================================================
         2. ABOUT THE DATA
         ================================================================ -->
    <section class="section section--alt" id="about-data">
      <div class="container">
        <div class="data-story-grid">
          <div class="gs-reveal-up">
            <span class="eyebrow"><span class="eyebrow__dot"></span> Metodologi &amp; Sumber Data</span>
            <h2 class="section-title">Behind Every Review, There's a Story</h2>
            <p class="section-lead">
              Setiap ulasan wisatawan di Google Maps menyimpan pengalaman nyata: mulai dari jernihnya air pantai, kenikmatan kuliner warung lokal, hingga keluhan sampah atau tarif parkir. WISATARA mengolah korpus ulasan publik periode <strong><?= e((string)$ov['min_year']) ?>–<?= e((string)$ov['max_year']) ?></strong> agar suara wisatawan dapat dibaca secara objektif oleh pengelola destinasi dan pelaku usaha kreatif.
            </p>

            <div class="kpi-mosaic">
              <div class="kpi-card gs-stagger-card">
                <div class="kpi-card__icon"><i data-lucide="message-square-quote" style="width:20px;height:20px;"></i></div>
                <div class="kpi-card__num" data-count="<?= (int)$ov['total_reviews'] ?>">0</div>
                <div class="kpi-card__label">Ulasan Google Maps terkurasi</div>
              </div>
              <div class="kpi-card gs-stagger-card">
                <div class="kpi-card__icon"><i data-lucide="umbrella" style="width:20px;height:20px;"></i></div>
                <div class="kpi-card__num" data-count="<?= (int)$ov['total_beaches'] ?>">0</div>
                <div class="kpi-card__label">Destinasi pantai unik</div>
              </div>
              <div class="kpi-card gs-stagger-card">
                <div class="kpi-card__icon"><i data-lucide="map" style="width:20px;height:20px;"></i></div>
                <div class="kpi-card__num" data-count="<?= (int)$ov['total_provinces'] ?>">0</div>
                <div class="kpi-card__label">Provinsi di Indonesia</div>
              </div>
              <div class="kpi-card gs-stagger-card">
                <div class="kpi-card__icon"><i data-lucide="calendar-range" style="width:20px;height:20px;"></i></div>
                <div class="kpi-card__num">2013–2025</div>
                <div class="kpi-card__label">Rentang observasi 13 tahun</div>
              </div>
            </div>
          </div>

          <div class="data-visual-stack">
            <div class="editorial-frame">
              <img
                src="assets/images/beach-karst-jogja.jpg"
                alt="Pantai tebing karst Indonesia dengan ombak biru jernih"
                class="gs-scrub-img"
              />
            </div>

            <div class="methodology-card gs-reveal-up">
              <h3>Metode Klasifikasi Sentimen Multi-Anotator</h3>
              <p>
                Setiap ulasan dibersihkan (<em>clean_review</em>) dan diberi label sentimen oleh <strong>3 anotator independen</strong> (<code>ann_1</code>, <code>ann_2</code>, <code>ann_3</code>). Keputusan akhir diambil melalui <em>majority vote</em> (<code>major_vote</code>). Sebanyak <strong><?= fmtId($ov['all_agree_count']) ?> ulasan (<?= $agreePct ?>%)</strong> memperoleh kesepakatan bulat ketiga anotator, sedangkan <strong><?= fmtId($ov['split_count']) ?> ulasan (<?= $splitPct ?>%)</strong> tercatat sebagai <em>split vote</em> karena ketiganya memberi label berbeda.
              </p>
              <div class="annotator-pills">
                <span class="pill pill--pos">Positive: <?= fmtId($ov['pos_count']) ?></span>
                <span class="pill pill--neu">Neutral: <?= fmtId($ov['neu_count']) ?></span>
                <span class="pill pill--neg">Negative: <?= fmtId($ov['neg_count']) ?></span>
                <span class="pill">Split Vote: <?= fmtId($ov['split_count']) ?></span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ================================================================
         3. EXPLORE INDONESIA (LEAFLET INTERACTIVE MAP)
         ================================================================ -->
    <section class="section" id="explore">
      <div class="container">
        <div class="section-head gs-reveal-up">
          <span class="eyebrow"><span class="eyebrow__dot"></span> Peta Eksplorasi Interaktif</span>
          <h2 class="section-title">Explore 475 Beaches Across Indonesia</h2>
          <p class="section-lead">
            Telusuri sebaran destinasi pantai dari Sumatera hingga Papua. Filter berdasarkan provinsi, dominasi sentimen, atau cari nama pantai untuk membuka profil rating dan ulasan asli wisatawan.
          </p>
        </div>

        <div class="explore-toolbar gs-reveal-up">
          <div class="field-wrap">
            <i data-lucide="search"></i>
            <input type="text" id="map-search" class="input" placeholder="Cari nama pantai (contoh: Marina, Parangtritis, Kuta)..." />
          </div>

          <select id="map-province" class="select" aria-label="Filter Provinsi">
            <option value="ALL">Semua Provinsi (24)</option>
            <?php foreach ($provinces as $p): ?>
              <option value="<?= e($p['province']) ?>">
                <?= e($p['province']) ?> (<?= (int)$p['beach_count'] ?>)
              </option>
            <?php endforeach; ?>
          </select>

          <select id="map-sentiment" class="select" aria-label="Filter Sentimen Dominan">
            <option value="ALL">Semua Sentimen Dominan</option>
            <option value="Positive">Dominan Positif</option>
            <option value="Neutral">Dominan Netral</option>
            <option value="Negative">Dominan Negatif</option>
          </select>

          <div class="explore-count-badge" id="map-match-count">
            <?= fmtId($ov['total_beaches']) ?> Pantai Ditampilkan
          </div>
        </div>

        <div>
          <?php require __DIR__ . '/includes/peta_map_component.php'; ?>
        </div>

        <div class="section-page-cta">
          <a href="explore.php" class="btn btn--ghost" data-nav-transition>
            <span>Buka Halaman Explore Destinations</span>
            <i data-lucide="arrow-right" style="width:16px;height:16px;"></i>
          </a>
        </div>
      </div>
    </section>

    <!-- ================================================================
         4. BEACH RANKING
         ================================================================ -->
    <section class="section section--alt" id="ranking">
      <div class="container">
        <div class="section-head gs-reveal-up">
          <span class="eyebrow"><span class="eyebrow__dot"></span> Peringkat Destinasi</span>
          <h2 class="section-title">The Most Loved Beaches</h2>
          <p class="section-lead">
            Bandingkan performa destinasi pantai berdasarkan rating bintang, persentase sentimen positif tertinggi, jumlah ulasan terbanyak, hingga destinasi dengan tekanan sentimen negatif tertinggi yang memerlukan pembenahan segera.
          </p>
        </div>

        <div class="ranking-controls gs-reveal-up">
          <div class="tab-group" id="ranking-tabs" role="tablist">
            <button class="tab-btn is-active" data-mode="top_rating" role="tab">Top 10 Rating</button>
            <button class="tab-btn" data-mode="top_positive" role="tab">Sentimen Positif Tertinggi</button>
            <button class="tab-btn" data-mode="most_reviewed" role="tab">Ulasan Terbanyak</button>
            <button class="tab-btn" data-mode="top_negative" role="tab">Sentimen Negatif Tertinggi</button>
          </div>

          <div class="ranking-filters">
            <select id="ranking-province" class="select" aria-label="Filter Provinsi Peringkat">
              <option value="ALL">Semua Provinsi</option>
              <?php foreach ($provinces as $p): ?>
                <option value="<?= e($p['province']) ?>"><?= e($p['province']) ?></option>
              <?php endforeach; ?>
            </select>

            <select id="ranking-min-reviews" class="select" aria-label="Batas Minimal Ulasan">
              <option value="10" selected>Minimal 10 Ulasan (Robust)</option>
              <option value="50">Minimal 50 Ulasan</option>
              <option value="1">Semua Pantai (Min. 1 Ulasan)</option>
            </select>

            <select id="ranking-sort" class="select" aria-label="Urutkan">
              <option value="auto">Urutan Kategori</option>
              <option value="rating_desc">Rating Tertinggi</option>
              <option value="reviews_desc">Ulasan Terbanyak</option>
              <option value="pos_desc">Positif % Tertinggi</option>
              <option value="neg_desc">Negatif % Tertinggi</option>
            </select>
          </div>
        </div>

        <div class="ranking-grid" id="ranking-grid"></div>

        <div class="section-page-cta">
          <a href="ranking.php" class="btn btn--ghost" data-nav-transition>
            <span>Buka Halaman Beach Ranking</span>
            <i data-lucide="arrow-right" style="width:16px;height:16px;"></i>
          </a>
        </div>
      </div>
    </section>

    <!-- ================================================================
         5. SENTIMENT ANALYSIS DASHBOARD
         ================================================================ -->
    <section class="section" id="insights">
      <div class="container">
        <div class="section-head gs-reveal-up">
          <span class="eyebrow"><span class="eyebrow__dot"></span> Analisis Sentimen Korpus</span>
          <h2 class="section-title">What Do Travelers Really Think?</h2>
          <p class="section-lead">
            Distribusi suara wisatawan dari <?= fmtId($ov['total_reviews']) ?> ulasan menunjukkan selisih tipis antara apresiasi positif dan keluhan pengalaman lapangan—menandakan potensi besar perbaikan layanan pesisir.
          </p>
        </div>

        <div class="sentiment-kpis">
          <div class="sent-kpi sent-kpi--pos gs-stagger-card">
            <div class="sent-kpi__tag">Sentimen Positif</div>
            <div class="sent-kpi__val" style="color:var(--pos);" data-count="<?= (int)$ov['pos_count'] ?>">0</div>
            <div class="sent-kpi__pct"><?= $posPct ?>% dari total ulasan</div>
          </div>
          <div class="sent-kpi sent-kpi--neu gs-stagger-card">
            <div class="sent-kpi__tag">Sentimen Netral</div>
            <div class="sent-kpi__val" style="color:var(--neu);" data-count="<?= (int)$ov['neu_count'] ?>">0</div>
            <div class="sent-kpi__pct"><?= $neuPct ?>% dari total ulasan</div>
          </div>
          <div class="sent-kpi sent-kpi--neg gs-stagger-card">
            <div class="sent-kpi__tag">Sentimen Negatif</div>
            <div class="sent-kpi__val" style="color:var(--neg);" data-count="<?= (int)$ov['neg_count'] ?>">0</div>
            <div class="sent-kpi__pct"><?= $negPct ?>% dari total ulasan</div>
          </div>
          <div class="sent-kpi sent-kpi--split gs-stagger-card">
            <div class="sent-kpi__tag">Split / No Majority</div>
            <div class="sent-kpi__val" style="color:var(--ocean);" data-count="<?= (int)$ov['split_count'] ?>">0</div>
            <div class="sent-kpi__pct"><?= $splitPct ?>% (3 anotator berbeda)</div>
          </div>
        </div>

        <div class="charts-grid">
          <div class="chart-card chart-card--4 gs-reveal-up">
            <div class="chart-card__head">
              <div>
                <h3>Komposisi Sentimen</h3>
                <p>Perbandingan Positif, Netral &amp; Negatif</p>
              </div>
            </div>
            <div class="chart-box">
              <canvas id="chart-sentiment-donut"></canvas>
            </div>
          </div>

          <div class="chart-card chart-card--8 gs-reveal-up">
            <div class="chart-card__head">
              <div>
                <h3>Distribusi Rating Bintang (1–5)</h3>
                <p>Rata-rata keseluruhan <?= e(number_format((float)$ov['avg_rating'], 2, ',', '.')) ?> / 5,00 (sampel seimbang di tiap tingkat rating)</p>
              </div>
            </div>
            <div class="chart-box">
              <canvas id="chart-rating-dist"></canvas>
            </div>
          </div>

          <div class="chart-card chart-card--12 gs-reveal-up">
            <div class="chart-card__head">
              <div>
                <h3>Sentimen Berdasarkan Provinsi</h3>
                <p>Perbandingan ulasan Positif, Netral, dan Negatif di Indonesia</p>
              </div>
              <select id="province-chart-scope" class="select" style="width:auto;" aria-label="Cakupan Provinsi">
                <option value="top12">Top 12 Provinsi (Volume Terbanyak)</option>
                <option value="all24">Semua 24 Provinsi</option>
              </select>
            </div>
            <div class="chart-box chart-box--tall" id="province-chart-wrap">
              <canvas id="chart-province-sentiment"></canvas>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ================================================================
         6. TOURISM TRENDS (2013 - 2025)
         ================================================================ -->
    <section class="section section--alt" id="trends">
      <div class="container">
        <div class="section-head gs-reveal-up">
          <span class="eyebrow"><span class="eyebrow__dot"></span> Tren Longitudinal</span>
          <h2 class="section-title">13 Years of Tourism Insights</h2>
          <p class="section-lead">
            Dinamika volume ulasan, perubahan sentimen, dan fluktuasi rating tahunan sepanjang 2013–2025, dengan puncak aktivitas ulasan pada tahun <strong><?= (int)$peakYear['year'] ?> (<?= fmtId((int)$peakYear['review_count']) ?> ulasan)</strong>.
          </p>
        </div>

        <div class="trend-toolbar gs-reveal-up">
          <div class="trend-highlight">
            <i data-lucide="trending-up" style="width:18px;height:18px;"></i>
            <span>Tahun Puncak Ulasan: <strong><?= (int)$peakYear['year'] ?></strong> &bull; <?= fmtId((int)$peakYear['review_count']) ?> ulasan tercatat</span>
          </div>

          <div class="ranking-filters">
            <select id="trend-year-range" class="select" aria-label="Filter Rentang Tahun">
              <option value="2013-2025">Semua Tahun (2013–2025)</option>
              <option value="2017-2025">Era Pertumbuhan (2017–2025)</option>
              <option value="2020-2025">Pasca Pandemi (2020–2025)</option>
            </select>

            <select id="trend-province-filter" class="select" aria-label="Filter Provinsi Tren">
              <option value="ALL">Nasional (24 Provinsi)</option>
              <?php foreach (array_slice($provinces, 0, 10) as $p): ?>
                <option value="<?= e($p['province']) ?>"><?= e($p['province']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="charts-grid">
          <div class="chart-card chart-card--6 gs-reveal-up">
            <div class="chart-card__head">
              <div>
                <h3>Volume Ulasan &amp; Rating Tahunan</h3>
                <p>Jumlah ulasan (batang) vs rata-rata rating (garis)</p>
              </div>
            </div>
            <div class="chart-box">
              <canvas id="chart-yearly-volume"></canvas>
            </div>
          </div>

          <div class="chart-card chart-card--6 gs-reveal-up">
            <div class="chart-card__head">
              <div>
                <h3>Evolusi Sentimen Tahunan</h3>
                <p>Pergerakan ulasan Positif, Netral &amp; Negatif per tahun</p>
              </div>
            </div>
            <div class="chart-box">
              <canvas id="chart-yearly-sentiment"></canvas>
            </div>
          </div>

          <div class="chart-card chart-card--12 gs-reveal-up">
            <div class="chart-card__head">
              <div>
                <h3>Perbandingan Antarprovinsi: Volume vs Kepuasan Positif</h3>
                <p>Top 10 provinsi berdasarkan jumlah destinasi pantai &amp; persentase sentimen positif</p>
              </div>
            </div>
            <div class="chart-box">
              <canvas id="chart-province-compare"></canvas>
            </div>
          </div>
        </div>

        <div class="section-page-cta">
          <a href="analytics.php" class="btn btn--ghost" data-nav-transition>
            <span>Buka Halaman Analytics Dashboard</span>
            <i data-lucide="arrow-right" style="width:16px;height:16px;"></i>
          </a>
        </div>
      </div>
    </section>

    <!-- ================================================================
         7. REVIEW TOPICS — GSAP HORIZONTAL SCROLL CHAPTER
         ================================================================ -->
    <section class="topics-section" id="topics">
      <div class="container">
        <div class="section-head gs-reveal-up" style="margin-bottom:2rem;">
          <span class="eyebrow"><span class="eyebrow__dot"></span> Analisis Topik Ulasan</span>
          <h2 class="section-title">What Makes a Beach Worth Visiting?</h2>
          <p class="section-lead">
            Empat pilar penentu pengalaman wisatawan pesisir yang diekstrak dari <?= fmtId($ov['total_reviews']) ?> ulasan nyata. Geser atau scroll ke bawah untuk menyusuri tiap topik beserta kutipan langsung wisatawan.
          </p>
        </div>
      </div>

      <div class="topics-viewport" id="topics-viewport">
        <div class="topics-track" id="topics-track">
          <?php foreach ($topics as $idx => $tp):
            $isMostComplained = $tp['key'] === 'kebersihan';
            $isMostPraised = $tp['key'] === 'kuliner';
          ?>
          <article class="topic-panel">
            <div class="topic-panel__media">
              <img src="<?= e($tp['image']) ?>" alt="<?= e($tp['title']) ?>" />
              <?php if ($isMostComplained): ?>
                <span class="topic-panel__badge topic-panel__badge--warn">Paling Banyak Dikeluhkan (<?= $tp['neg_pct'] ?>% Negatif)</span>
              <?php elseif ($isMostPraised): ?>
                <span class="topic-panel__badge topic-panel__badge--good">Paling Banyak Dipuji (<?= $tp['pos_pct'] ?>% Positif)</span>
              <?php else: ?>
                <span class="topic-panel__badge">Topik #<?= $idx + 1 ?> &bull; <?= fmtId($tp['total_mentions']) ?> Sebutan</span>
              <?php endif; ?>
            </div>

            <div class="topic-panel__body">
              <div>
                <div class="topic-panel__sub"><?= e($tp['subtitle']) ?></div>
                <h3 class="topic-panel__title"><?= e($tp['title']) ?></h3>
              </div>

              <div class="topic-metrics">
                <div class="topic-metric">
                  <strong><?= fmtId($tp['total_mentions']) ?></strong>
                  <span>Total Sebutan</span>
                </div>
                <div class="topic-metric">
                  <strong style="color:var(--pos);"><?= fmtId($tp['pos_count']) ?> (<?= $tp['pos_pct'] ?>%)</strong>
                  <span>Sentimen Positif</span>
                </div>
                <div class="topic-metric">
                  <strong style="color:var(--neg);"><?= fmtId($tp['neg_count']) ?> (<?= $tp['neg_pct'] ?>%)</strong>
                  <span>Sentimen Negatif</span>
                </div>
              </div>

              <div>
                <div class="sentiment-bar" style="margin-bottom:0.85rem;">
                  <div class="sentiment-bar__pos" style="width:<?= $tp['pos_pct'] ?>%"></div>
                  <div class="sentiment-bar__neu" style="width:<?= round(($tp['neu_count'] / max(1, $tp['total_mentions'])) * 100, 1) ?>%"></div>
                  <div class="sentiment-bar__neg" style="width:<?= $tp['neg_pct'] ?>%"></div>
                </div>

                <?php if (!empty($tp['pos_quotes'][0])): $pq = $tp['pos_quotes'][0]; ?>
                <div class="quote-box quote-box--pos" style="margin-bottom:0.55rem;">
                  “<?= e($pq['text']) ?>”
                  <span class="quote-box__meta">Positif &bull; <?= e($pq['beach']) ?>, <?= e($pq['province']) ?> (<?= (int)$pq['rating'] ?>★)</span>
                </div>
                <?php endif; ?>

                <?php if (!empty($tp['neg_quotes'][0])): $nq = $tp['neg_quotes'][0]; ?>
                <div class="quote-box quote-box--neg">
                  “<?= e($nq['text']) ?>”
                  <span class="quote-box__meta">Negatif &bull; <?= e($nq['beach']) ?>, <?= e($nq['province']) ?> (<?= (int)$nq['rating'] ?>★)</span>
                </div>
                <?php endif; ?>
              </div>
            </div>
          </article>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="container">
        <div class="section-page-cta" style="margin-top:1.5rem;">
          <a href="insights.php" class="btn btn--ghost" data-nav-transition>
            <span>Buka Halaman Review Insights</span>
            <i data-lucide="arrow-right" style="width:16px;height:16px;"></i>
          </a>
        </div>
      </div>
    </section>

    <!-- ================================================================
         8. DIGITAL ENTREPRENEUR INSIGHTS
         ================================================================ -->
    <section class="section" id="business">
      <div class="container">
        <div class="section-head gs-reveal-up">
          <span class="eyebrow"><span class="eyebrow__dot"></span> Laporan Peluang Bisnis &amp; UMKM</span>
          <h2 class="section-title">Turning Tourism Data Into Business Opportunities</h2>
          <p class="section-lead">
            Di balik setiap friksi wisatawan tersimpan celah pasar nyata. Laporan editorial ini menerjemahkan temuan empiris 21.779 ulasan menjadi model usaha digital dan pemberdayaan ekonomi lokal pesisir.
          </p>
        </div>

        <div class="biz-grid">
          <article class="biz-card gs-stagger-card">
            <div class="biz-card__top">
              <div class="biz-card__icon"><i data-lucide="sparkles" style="width:24px;height:24px;"></i></div>
              <span class="biz-card__stat">3.476 Keluhan Kebersihan (58,3% Negatif)</span>
            </div>
            <h3>Eco-Beach Care &amp; Waste-to-Value Startup</h3>
            <div class="biz-flow">
              <div class="biz-step">
                <strong>Temuan Data &amp; Masalah Wisatawan</strong>
                <p>Kebersihan menjadi topik paling banyak dikeluhkan dari 5.958 sebutan—sampah plastik pesisir, minimnya tempat sampah terpilah, dan fasilitas MCK tidak terawat.</p>
              </div>
              <div class="biz-step biz-step--opp">
                <strong>Peluang &amp; Rekomendasi Digital Entrepreneur</strong>
                <p>Bangun layanan berlangganan pengelolaan kebersihan pantai berbasis Pokdarwis + QR pelaporan titik sampah <em>real-time</em> dan bank sampah plastik pesisir menjadi suvenir daur ulang bernilai ekonomi.</p>
              </div>
            </div>
          </article>

          <article class="biz-card gs-stagger-card">
            <div class="biz-card__top">
              <div class="biz-card__icon"><i data-lucide="qr-code" style="width:24px;height:24px;"></i></div>
              <span class="biz-card__stat">1.261 Keluhan Parkir &amp; Retribusi (58,0% Negatif)</span>
            </div>
            <h3>Smart Cashless Parking &amp; E-Ticketing Pesisir</h3>
            <div class="biz-flow">
              <div class="biz-step">
                <strong>Temuan Data &amp; Masalah Wisatawan</strong>
                <p>Dari 2.173 ulasan terkait parkir, 58% bernada negatif akibat tarif tidak transparan, pungutan liar tanpa karcis resmi, dan lahan parkir yang tidak tertata.</p>
              </div>
              <div class="biz-step biz-step--opp">
                <strong>Peluang &amp; Rekomendasi Digital Entrepreneur</strong>
                <p>Hadirkan aplikasi kasir parkir QRIS mikro &amp; tiket elektronik terintegrasi untuk pengelola pantai lokal, lengkap dengan papan tarif digital transparan dan bagi hasil otomatis.</p>
              </div>
            </div>
          </article>

          <article class="biz-card gs-stagger-card">
            <div class="biz-card__top">
              <div class="biz-card__icon"><i data-lucide="utensils" style="width:24px;height:24px;"></i></div>
              <span class="biz-card__stat">942 Apresiasi Kuliner (43,1% Positif)</span>
            </div>
            <h3>Kurasi UMKM Kuliner Pesisir &amp; Pre-Order Digital</h3>
            <div class="biz-flow">
              <div class="biz-step">
                <strong>Temuan Data &amp; Masalah Wisatawan</strong>
                <p>Kuliner memiliki rasio sentimen positif tertinggi (43,1% dari 2.187 sebutan), namun keluhan tersisa berfokus pada ketidaksesuaian harga ("getok harga") dan higienitas warung.</p>
              </div>
              <div class="biz-step biz-step--opp">
                <strong>Peluang &amp; Rekomendasi Digital Entrepreneur</strong>
                <p>Kembangkan platform direktori menu &amp; harga transparan bagi warung seafood pantai, sistem pre-order paket piknik pesisir, serta program sertifikasi higienitas UMKM kuliner.</p>
              </div>
            </div>
          </article>

          <article class="biz-card gs-stagger-card">
            <div class="biz-card__top">
              <div class="biz-card__icon"><i data-lucide="route" style="width:24px;height:24px;"></i></div>
              <span class="biz-card__stat">1.065 Keluhan Akses Jalan (54,3% Negatif)</span>
            </div>
            <h3>Last-Mile Coastal Shuttle &amp; Mobility Platform</h3>
            <div class="biz-flow">
              <div class="biz-step">
                <strong>Temuan Data &amp; Masalah Wisatawan</strong>
                <p>Dari 1.963 sebutan akses jalan, 54,3% mengeluhkan jalan sempit, berbatu/rusak menuju pantai tersembunyi, kemacetan akhir pekan, serta minimnya rambu rute.</p>
              </div>
              <div class="biz-step biz-step--opp">
                <strong>Peluang &amp; Rekomendasi Digital Entrepreneur</strong>
                <p>Luncurkan layanan <em>last-mile shuttle</em> atau sewa kendaraan lokal (motor listrik / jeep pantai) dari hub parkir utama menuju bibir pantai, dipadukan pemetaan kondisi jalur <em>crowdsourced</em>.</p>
              </div>
            </div>
          </article>
        </div>
        <div class="section-page-cta">
          <a href="business.php" class="btn btn--ghost" data-nav-transition>
            <span>Buka Halaman Business Opportunities</span>
            <i data-lucide="arrow-right" style="width:16px;height:16px;"></i>
          </a>
        </div>
      </div>
    </section>

    <!-- ================================================================
         9. ABOUT WISATARA & CLOSING TAGLINE
         ================================================================ -->
    <section class="section section--alt" id="about-wisatara">
      <div class="container">
        <div class="about-grid">
          <div class="gs-reveal-up">
            <span class="eyebrow"><span class="eyebrow__dot"></span> Tentang Inisiatif</span>
            <h2 class="section-title">Tentang WISATARA</h2>
            <p class="section-lead" style="margin-bottom:2rem;">
              WISATARA (Wisata Nusantara) lahir dari keyakinan bahwa pengembangan pariwisata bahari Indonesia membutuhkan jembatan antara suara wisatawan dan strategi pelaku usaha digital lokal.
            </p>

            <div class="about-blocks">
              <div class="about-block">
                <h4>Tujuan Proyek</h4>
                <p>Menyajikan kecerdasan data pariwisata pantai Indonesia yang mudah diakses wisatawan, pengelola destinasi (Pokdarwis), pemerintah daerah, dan wirausaha digital.</p>
              </div>
              <div class="about-block">
                <h4>Sumber Data</h4>
                <p>Korpus ulasan publik Google Maps berisi 21.779 ulasan terkurasi dari 475 pantai di 24 provinsi Indonesia periode Mei 2013 hingga Mei 2025.</p>
              </div>
              <div class="about-block">
                <h4>Metodologi Analitik</h4>
                <p>Klasifikasi sentimen berbasis <em>3-annotator majority vote</em>, agregasi metrik destinasi di MySQL, serta ekstraksi topik kebersihan, parkir, akses jalan, dan kuliner.</p>
              </div>
              <div class="about-block">
                <h4>Dampak bagi Pariwisata</h4>
                <p>Mengubah keluhan berulang menjadi peta prioritas perbaikan infrastruktur sekaligus membuka peluang bisnis berkelanjutan bagi UMKM pesisir.</p>
              </div>
            </div>
          </div>

          <aside class="dev-card gs-reveal-up">
            <span class="dev-card__badge">Developer &amp; Architecture</span>
            <h3>WISATARA Data Story Studio</h3>
            <p>
              Dikembangkan sebagai platform analitik pariwisata bertema <em>Digital Entrepreneur</em> dengan arsitektur PHP Native &amp; MySQL terintegrasi penuh dengan dataset penelitian pantai Nusantara.
            </p>
            <div class="tech-stack-pills">
              <span class="pill">PHP 8 Native</span>
              <span class="pill">MySQL (<?= fmtId($ov['total_reviews']) ?> rows)</span>
              <span class="pill">GSAP &amp; ScrollTrigger</span>
              <span class="pill">Leaflet.js</span>
              <span class="pill">Chart.js</span>
              <span class="pill">Lucide Icons</span>
            </div>
          </aside>
        </div>

        <div class="finale-banner gs-reveal-up">
          <p class="finale-banner__quote">“Better Tourism Starts With Understanding Travelers.”</p>
          <p class="finale-banner__sub">WISATARA &mdash; Wisata Nusantara Data Experience (2013–2025)</p>
        </div>

        <div class="home-partner-strip gs-reveal-up">
          <span class="home-partner-strip__label">Didukung dan Dikembangkan Bersama</span>
          <img
            src="assets/images/UNIVERSITASTEKNOKRAT.png"
            alt="Logo Universitas Teknokrat Indonesia"
            class="home-partner-strip__logo"
          />
        </div>
      </div>
    </section>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>
  <?php require __DIR__ . '/includes/beach_drawer.php'; ?>
  <?php require __DIR__ . '/includes/ai_widget.php'; ?>

  <!-- Unified Data Payload from MySQL / Cache -->
  <script id="wisatara-bootstrap" type="application/json"><?= json_encode($dashboardData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>

  <!-- Libraries -->
  <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/gsap.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/ScrollTrigger.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/lucide@0.475.0/dist/umd/lucide.min.js"></script>
  <script src="assets/js/wisatara-nav.js?v=20261216c"></script>
  <script src="assets/js/wisatara-ai.js?v=20261216c"></script>
  <script src="assets/js/peta-maplibre.js?v=20261216c"></script>
  <script src="assets/js/wisatara.js?v=20261216c"></script>
</body>
</html>
