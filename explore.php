<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$activePage = 'explore';
$dashboardData = getDashboardPayload();
$ov = $dashboardData['overview'];
$provinces = $dashboardData['provinces'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Explore Destinations — WISATARA</title>
  <link rel="icon" type="image/svg+xml" href="assets/images/favicon.svg" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
  <link rel="stylesheet" href="assets/css/wisatara.css?v=20261216" />
  <link rel="stylesheet" href="assets/css/peta-maplibre.css?v=20261216" />
</head>
<body>
  <?php require __DIR__ . '/includes/navbar.php'; ?>

  <main class="page-shell dash-page">
    <div class="container">
      <header class="dash-header">
        <div>
          <span class="eyebrow"><span class="eyebrow__dot"></span> Peta Eksplorasi Nusantara</span>
          <h1 class="dash-header__title">Explore 475 Beach Destinations</h1>
          <p class="dash-header__desc">
            Jelajahi sebaran 475 pantai di 24 provinsi Indonesia. Filter berdasarkan nama pantai, provinsi, rating Google Maps, serta dominasi sentimen untuk melihat detail dan ulasan wisatawan.
          </p>
        </div>
        <div class="explore-count-badge" id="ex-count-badge"><?= fmtId($ov['total_beaches']) ?> Pantai Aktif</div>
      </header>

      <section class="dash-kpi-strip" aria-label="Ringkasan Filter Peta">
        <div class="dash-kpi">
          <div class="dash-kpi__label">Pantai Ditampilkan</div>
          <div class="dash-kpi__value" id="ex-kpi-beaches"><?= fmtId($ov['total_beaches']) ?></div>
          <div class="dash-kpi__sub">dari <?= fmtId($ov['total_beaches']) ?> pantai dataset</div>
        </div>
        <div class="dash-kpi">
          <div class="dash-kpi__label">Total Ulasan</div>
          <div class="dash-kpi__value" id="ex-kpi-reviews"><?= fmtId($ov['total_reviews']) ?></div>
          <div class="dash-kpi__sub">ulasan Google Maps teragregasi</div>
        </div>
        <div class="dash-kpi">
          <div class="dash-kpi__label">Rata-rata Rating</div>
          <div class="dash-kpi__value" id="ex-kpi-rating">★ <?= number_format((float)$ov['avg_rating'], 2, ',', '.') ?></div>
          <div class="dash-kpi__sub">bobot rata-rata destinasi aktif</div>
        </div>
        <div class="dash-kpi">
          <div class="dash-kpi__label">Dominan Positif</div>
          <div class="dash-kpi__value" style="color:var(--pos);" id="ex-kpi-pos">-</div>
          <div class="dash-kpi__sub">pantai bersentimen dominan positif</div>
        </div>
      </section>

      <section class="dash-filter-bar" aria-label="Filter Destinasi">
        <div class="field-wrap">
          <i data-lucide="search"></i>
          <input type="text" id="ex-search" class="input" placeholder="Cari nama pantai (misal: Parangtritis, Marina, Kuta)..." />
        </div>

        <select id="ex-province" class="select" aria-label="Filter Provinsi">
          <option value="ALL">Semua Provinsi (24)</option>
          <?php foreach ($provinces as $p): ?>
            <option value="<?= e($p['province']) ?>"><?= e($p['province']) ?> (<?= (int)$p['beach_count'] ?>)</option>
          <?php endforeach; ?>
        </select>

        <select id="ex-rating" class="select" aria-label="Filter Rating">
          <option value="ALL">Semua Rating</option>
          <option value="4plus">Rating Tinggi (≥ 4,00 ★)</option>
          <option value="3to4">Rating Menengah (3,00 – 3,99 ★)</option>
          <option value="under3">Perlu Perhatian (&lt; 3,00 ★)</option>
        </select>

        <select id="ex-sentiment" class="select" aria-label="Filter Sentimen">
          <option value="ALL">Semua Sentimen</option>
          <option value="Positive">Dominan Positif</option>
          <option value="Neutral">Dominan Netral</option>
          <option value="Negative">Dominan Negatif</option>
        </select>

        <button type="button" id="ex-reset" class="dash-reset-btn">Reset</button>
      </section>

      <section aria-label="Peta Interaktif MapLibre">
        <?php require __DIR__ . '/includes/peta_map_component.php'; ?>
      </section>
    </div>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>
  <?php require __DIR__ . '/includes/beach_drawer.php'; ?>
  <?php require __DIR__ . '/includes/ai_widget.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
  <script src="https://cdn.jsdelivr.net/npm/lucide@0.475.0/dist/umd/lucide.min.js"></script>
  <script src="assets/js/wisatara-nav.js?v=20261216"></script>
  <script src="assets/js/wisatara-ai.js?v=20261216"></script>
  <script src="assets/js/peta-maplibre.js?v=20261216"></script>
</body>
</html>
