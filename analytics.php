<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$activePage = 'analytics';
$dashboardData = getDashboardPayload();
$ov = $dashboardData['overview'];
$provinces = $dashboardData['provinces'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Analytics Dashboard — WISATARA</title>
  <link rel="icon" type="image/svg+xml" href="assets/images/favicon.svg" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/css/wisatara.css" />
</head>
<body>
  <?php require __DIR__ . '/includes/navbar.php'; ?>

  <main class="page-shell dash-page">
    <div class="container">
      <header class="dash-header">
        <div>
          <span class="eyebrow"><span class="eyebrow__dot"></span> Data-Driven Analytics</span>
          <h1 class="dash-header__title">Tourism Analytics Dashboard</h1>
          <p class="dash-header__desc">
            Eksplorasi statistik sentimen, distribusi rating, tren tahunan 2013–2025, dan perbandingan antarprovinsi secara dinamis langsung dari database MySQL.
          </p>
        </div>
        <div class="explore-count-badge" id="an-status-badge">Data Terintegrasi MySQL</div>
      </header>

      <section class="dash-filter-bar" aria-label="Filter Analitik">
        <select id="an-province" class="select" aria-label="Filter Provinsi">
          <option value="ALL">Semua Provinsi (24)</option>
          <?php foreach ($provinces as $p): ?>
            <option value="<?= e($p['province']) ?>"><?= e($p['province']) ?></option>
          <?php endforeach; ?>
        </select>

        <select id="an-year-from" class="select" aria-label="Tahun Awal">
          <?php for ($y = 2013; $y <= 2025; $y++): ?>
            <option value="<?= $y ?>" <?= $y === 2013 ? 'selected' : '' ?>>Dari <?= $y ?></option>
          <?php endfor; ?>
        </select>

        <select id="an-year-to" class="select" aria-label="Tahun Akhir">
          <?php for ($y = 2013; $y <= 2025; $y++): ?>
            <option value="<?= $y ?>" <?= $y === 2025 ? 'selected' : '' ?>>Sampai <?= $y ?></option>
          <?php endfor; ?>
        </select>

        <select id="an-sentiment" class="select" aria-label="Filter Sentimen">
          <option value="ALL">Semua Sentimen</option>
          <option value="Positive">Positif</option>
          <option value="Neutral">Netral</option>
          <option value="Negative">Negatif</option>
          <option value="Split">Split (3 Anotator Berbeda)</option>
        </select>

        <button type="button" id="an-reset" class="dash-reset-btn">Reset Filter</button>
      </section>

      <section class="dash-kpi-strip" aria-label="Statistik Utama">
        <div class="dash-kpi">
          <div class="dash-kpi__label">Total Ulasan</div>
          <div class="dash-kpi__value" id="an-kpi-reviews"><?= fmtId($ov['total_reviews']) ?></div>
          <div class="dash-kpi__sub">ulasan Google Maps sesuai filter</div>
        </div>
        <div class="dash-kpi">
          <div class="dash-kpi__label">Total Pantai</div>
          <div class="dash-kpi__value" id="an-kpi-beaches"><?= fmtId($ov['total_beaches']) ?></div>
          <div class="dash-kpi__sub">destinasi unik terwakili</div>
        </div>
        <div class="dash-kpi">
          <div class="dash-kpi__label">Total Provinsi</div>
          <div class="dash-kpi__value" id="an-kpi-provinces"><?= fmtId($ov['total_provinces']) ?></div>
          <div class="dash-kpi__sub">cakupan wilayah Nusantara</div>
        </div>
        <div class="dash-kpi">
          <div class="dash-kpi__label">Rata-rata Rating</div>
          <div class="dash-kpi__value" id="an-kpi-rating">★ <?= number_format((float)$ov['avg_rating'], 2, ',', '.') ?></div>
          <div class="dash-kpi__sub" id="an-kpi-sent-sub">Positif: <?= round(($ov['pos_count'] / max(1, $ov['total_reviews'])) * 100, 1) ?>%</div>
        </div>
      </section>

      <section class="charts-grid">
        <div class="chart-card chart-card--4">
          <div class="chart-card__head">
            <div>
              <h3>Proporsi Sentimen (Doughnut)</h3>
              <p>Persentase Positif, Netral, Negatif &amp; Split</p>
            </div>
          </div>
          <div class="chart-box">
            <canvas id="an-chart-donut"></canvas>
          </div>
        </div>

        <div class="chart-card chart-card--4">
          <div class="chart-card__head">
            <div>
              <h3>Perbandingan Jumlah Sentimen</h3>
              <p>Volume absolut tiap kelas sentimen</p>
            </div>
          </div>
          <div class="chart-box">
            <canvas id="an-chart-sent-bar"></canvas>
          </div>
        </div>

        <div class="chart-card chart-card--4">
          <div class="chart-card__head">
            <div>
              <h3>Distribusi Rating (1–5 Bintang)</h3>
              <p>Sebaran skor ulasan wisatawan</p>
            </div>
          </div>
          <div class="chart-box">
            <canvas id="an-chart-rating-dist"></canvas>
          </div>
        </div>

        <div class="chart-card chart-card--6">
          <div class="chart-card__head">
            <div>
              <h3>Tren Volume Ulasan (2013–2025)</h3>
              <p>Dinamika jumlah ulasan tahunan sesuai filter</p>
            </div>
          </div>
          <div class="chart-box">
            <canvas id="an-chart-yearly-vol"></canvas>
          </div>
        </div>

        <div class="chart-card chart-card--6">
          <div class="chart-card__head">
            <div>
              <h3>Tren Rata-rata Rating Tahunan</h3>
              <p>Pergerakan skor rata-rata Google Maps per tahun</p>
            </div>
          </div>
          <div class="chart-box">
            <canvas id="an-chart-yearly-rating"></canvas>
          </div>
        </div>

        <div class="chart-card chart-card--12">
          <div class="chart-card__head">
            <div>
              <h3>Perbandingan Ulasan Antarprovinsi</h3>
              <p>Komposisi sentimen Positif, Netral, dan Negatif berdasarkan provinsi</p>
            </div>
          </div>
          <div class="chart-box chart-box--tall" id="an-prov-wrap">
            <canvas id="an-chart-provinces"></canvas>
          </div>
        </div>
      </section>
    </div>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>
  <?php require __DIR__ . '/includes/ai_widget.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
  <script src="https://unpkg.com/lucide@0.475.0/dist/umd/lucide.min.js"></script>
  <script src="assets/js/wisatara-nav.js"></script>
  <script src="assets/js/wisatara-ai.js"></script>
  <script>
  (function () {
    Chart.defaults.font.family = "'Inter', sans-serif";
    Chart.defaults.color = '#4E6B7A';

    const COLORS = {
      ocean: '#147D91',
      turquoise: '#36B8AD',
      deep: '#173B4D',
      pos: '#27AE75',
      neu: '#E6A23C',
      neg: '#E66B64',
      split: '#94A3B8',
      grid: 'rgba(23, 59, 77, 0.08)',
    };
    const fmtInt = (n) => Number(n || 0).toLocaleString('id-ID');

    const provEl = document.getElementById('an-province');
    const yFromEl = document.getElementById('an-year-from');
    const yToEl = document.getElementById('an-year-to');
    const sentEl = document.getElementById('an-sentiment');
    const badgeEl = document.getElementById('an-status-badge');

    let charts = {};
    const destroyChart = (k) => { if (charts[k]) { charts[k].destroy(); charts[k] = null; } };

    const updateAll = async () => {
      let yFrom = Number(yFromEl.value);
      let yTo = Number(yToEl.value);
      if (yFrom > yTo) {
        yTo = yFrom;
        yToEl.value = String(yTo);
      }

      const prov = provEl.value;
      const sent = sentEl.value;

      window.updateWisataraContext({
        page: 'analytics',
        province: prov,
        year_from: yFrom,
        year_to: yTo,
        sentiment: sent,
        beach_id: 0,
        beach_name: '',
      });

      badgeEl.textContent = 'Memuat MySQL...';
      try {
        const qs = new URLSearchParams({ province: prov, year_from: yFrom, year_to: yTo, sentiment: sent });
        const res = await fetch(`api/analytics_data.php?${qs.toString()}`);
        const rawText = await res.text();
        let d = null;
        try {
          d = JSON.parse(rawText);
        } catch (_) {
          d = null;
        }

        if (!res.ok || !d || typeof d !== 'object' || !d.overview) {
          const errMsg = (d && d.error) ? d.error : `Gagal memuat data (HTTP ${res.status})`;
          badgeEl.textContent = errMsg;
          return;
        }
        const ov = d.overview;

        document.getElementById('an-kpi-reviews').textContent = fmtInt(ov.total_reviews);
        document.getElementById('an-kpi-beaches').textContent = fmtInt(ov.total_beaches);
        document.getElementById('an-kpi-provinces').textContent = fmtInt(ov.total_provinces);
        document.getElementById('an-kpi-rating').textContent = `★ ${Number(ov.avg_rating).toFixed(2).replace('.', ',')}`;
        document.getElementById('an-kpi-sent-sub').textContent = `Positif ${ov.pos_pct}% • Negatif ${ov.neg_pct}%`;
        badgeEl.textContent = `${fmtInt(ov.total_reviews)} Ulasan (${yFrom}–${yTo})`;

        // 1. Doughnut
        destroyChart('donut');
        charts.donut = new Chart(document.getElementById('an-chart-donut'), {
          type: 'doughnut',
          data: {
            labels: ['Positif', 'Netral', 'Negatif', 'Split'],
            datasets: [{
              data: [ov.pos_count, ov.neu_count, ov.neg_count, ov.split_count],
              backgroundColor: [COLORS.pos, COLORS.neu, COLORS.neg, COLORS.split],
              borderColor: '#FFFFFF',
              borderWidth: 3,
            }],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '62%',
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true } } },
          },
        });

        // 2. Bar Comparison Sentimen
        destroyChart('sentBar');
        charts.sentBar = new Chart(document.getElementById('an-chart-sent-bar'), {
          type: 'bar',
          data: {
            labels: ['Positif', 'Netral', 'Negatif', 'Split'],
            datasets: [{
              label: 'Jumlah Ulasan',
              data: [ov.pos_count, ov.neu_count, ov.neg_count, ov.split_count],
              backgroundColor: [COLORS.pos, COLORS.neu, COLORS.neg, COLORS.split],
              borderRadius: 10,
              maxBarThickness: 52,
            }],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: COLORS.grid } } },
          },
        });

        // 3. Rating Distribution
        destroyChart('ratDist');
        charts.ratDist = new Chart(document.getElementById('an-chart-rating-dist'), {
          type: 'bar',
          data: {
            labels: d.ratings.map((r) => `${r.rating}★`),
            datasets: [{
              label: 'Ulasan',
              data: d.ratings.map((r) => r.total),
              backgroundColor: [COLORS.neg, '#F08C6A', COLORS.neu, COLORS.turquoise, COLORS.pos],
              borderRadius: 10,
              maxBarThickness: 44,
            }],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: COLORS.grid } } },
          },
        });

        // 4. Yearly Volume Line
        destroyChart('yrVol');
        charts.yrVol = new Chart(document.getElementById('an-chart-yearly-vol'), {
          type: 'line',
          data: {
            labels: d.yearly.map((r) => r.year),
            datasets: [{
              label: 'Jumlah Ulasan',
              data: d.yearly.map((r) => r.review_count),
              borderColor: COLORS.ocean,
              backgroundColor: 'rgba(54, 184, 173, 0.16)',
              fill: true,
              tension: 0.32,
              borderWidth: 2.8,
              pointRadius: 4,
            }],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'top', labels: { usePointStyle: true } } },
            scales: { x: { grid: { display: false } }, y: { beginAtZero: true, grid: { color: COLORS.grid } } },
          },
        });

        // 5. Yearly Average Rating
        destroyChart('yrRat');
        charts.yrRat = new Chart(document.getElementById('an-chart-yearly-rating'), {
          type: 'line',
          data: {
            labels: d.yearly.map((r) => r.year),
            datasets: [{
              label: 'Rata-rata Rating (★)',
              data: d.yearly.map((r) => r.avg_rating),
              borderColor: COLORS.turquoise,
              backgroundColor: 'rgba(20, 125, 145, 0.1)',
              fill: false,
              tension: 0.3,
              borderWidth: 2.8,
              pointRadius: 4,
              pointBackgroundColor: COLORS.deep,
            }],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'top', labels: { usePointStyle: true } } },
            scales: {
              x: { grid: { display: false } },
              y: { min: 1, max: 5, grid: { color: COLORS.grid } },
            },
          },
        });

        // 6. Province Comparison
        const provSlice = d.provinces.slice(0, 14);
        const wrap = document.getElementById('an-prov-wrap');
        if (wrap) {
          wrap.style.height = provSlice.length <= 3 ? '240px' : '420px';
        }
        destroyChart('provs');
        charts.provs = new Chart(document.getElementById('an-chart-provinces'), {
          type: 'bar',
          data: {
            labels: provSlice.map((p) => p.province),
            datasets: [
              { label: 'Positif', data: provSlice.map((p) => p.pos_count), backgroundColor: COLORS.pos, borderRadius: 4 },
              { label: 'Netral', data: provSlice.map((p) => p.neu_count), backgroundColor: COLORS.neu, borderRadius: 4 },
              { label: 'Negatif', data: provSlice.map((p) => p.neg_count), backgroundColor: COLORS.neg, borderRadius: 4 },
            ],
          },
          options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'top', labels: { usePointStyle: true } } },
            scales: {
              x: { stacked: true, grid: { color: COLORS.grid } },
              y: { stacked: true, grid: { display: false } },
            },
          },
        });
      } catch (err) {
        badgeEl.textContent = 'Gagal memuat data';
      }
    };

    [provEl, yFromEl, yToEl, sentEl].forEach((el) => el.addEventListener('change', updateAll));
    document.getElementById('an-reset').addEventListener('click', () => {
      provEl.value = 'ALL';
      yFromEl.value = '2013';
      yToEl.value = '2025';
      sentEl.value = 'ALL';
      updateAll();
    });

    updateAll();
  })();
  </script>
</body>
</html>
