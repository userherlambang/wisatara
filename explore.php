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
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
  <link rel="stylesheet" href="assets/css/wisatara.css" />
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

      <section class="explore-split-grid">
        <div class="map-stage">
          <div id="indonesia-map" style="height:620px;" role="region" aria-label="Peta Pantai Indonesia"></div>
          <div class="map-legend">
            <div class="map-legend__row">
              <span class="legend-item"><span class="legend-dot" style="background:var(--pos)"></span> Positif</span>
              <span class="legend-item"><span class="legend-dot" style="background:var(--neu)"></span> Netral</span>
              <span class="legend-item"><span class="legend-dot" style="background:var(--neg)"></span> Negatif</span>
              <span class="legend-item"><span class="legend-dot" style="background:var(--ocean)"></span> Split</span>
            </div>
            <p class="map-legend__note">Klik marker atau item daftar untuk melihat detail ulasan MySQL &amp; menyinkronkan konteks ke WISATARA AI.</p>
          </div>
        </div>

        <aside class="explore-list-panel" aria-label="Daftar Pantai">
          <div class="explore-list-panel__head">
            <strong style="font-family:var(--font-display);font-size:0.96rem;">Daftar Destinasi Pantai</strong>
            <span id="ex-list-sub" style="font-size:0.78rem;color:var(--text-subtle);">Urut ulasan terbanyak</span>
          </div>
          <div class="explore-list-scroll" id="ex-list"></div>
        </aside>
      </section>
    </div>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>
  <?php require __DIR__ . '/includes/beach_drawer.php'; ?>
  <?php require __DIR__ . '/includes/ai_widget.php'; ?>

  <script id="wisatara-bootstrap" type="application/json"><?= json_encode(['beaches' => $dashboardData['beaches']], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
  <script src="https://unpkg.com/lucide@0.475.0/dist/umd/lucide.min.js"></script>
  <script src="assets/js/wisatara-nav.js"></script>
  <script src="assets/js/wisatara-ai.js"></script>
  <script>
  (function () {
    const data = JSON.parse(document.getElementById('wisatara-bootstrap').textContent || '{}');
    const BEACHES = data.beaches || [];
    const fmtInt = (n) => Number(n || 0).toLocaleString('id-ID');
    const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    const sentCol = (s) => s === 'Positive' ? '#27AE75' : s === 'Neutral' ? '#E6A23C' : s === 'Negative' ? '#E66B64' : '#147D91';

    const map = L.map('indonesia-map', { center: [-2.2, 117.5], zoom: 5, minZoom: 4, maxZoom: 15 });
    L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
      attribution: '&copy; OpenStreetMap &copy; CARTO',
      subdomains: 'abcd',
      maxZoom: 19,
    }).addTo(map);
    const markerLayer = L.layerGroup().addTo(map);

    const searchEl = document.getElementById('ex-search');
    const provEl = document.getElementById('ex-province');
    const ratingEl = document.getElementById('ex-rating');
    const sentEl = document.getElementById('ex-sentiment');
    const listEl = document.getElementById('ex-list');
    let selectedBeachId = 0;

    const matchRating = (r, mode) => {
      if (mode === '4plus') return r >= 4.0;
      if (mode === '3to4') return r >= 3.0 && r < 4.0;
      if (mode === 'under3') return r < 3.0;
      return true;
    };

    const selectBeach = (b) => {
      selectedBeachId = b.id;
      listEl.querySelectorAll('.explore-item').forEach((el) => {
        el.classList.toggle('is-selected', Number(el.dataset.id) === b.id);
      });
      map.flyTo([b.lat, b.lng], Math.max(map.getZoom(), 9), { duration: 0.65 });
      window.WisataraDrawer?.open(b.id);
    };

    const render = (fit = false) => {
      const q = searchEl.value.trim().toLowerCase();
      const prov = provEl.value;
      const rat = ratingEl.value;
      const sent = sentEl.value;

      window.updateWisataraContext({
        page: 'explore',
        province: prov,
        sentiment: sent,
        min_rating: rat === '4plus' ? 4 : rat === '3to4' ? 3 : 0,
        search: q,
      });

      const filtered = BEACHES.filter((b) => {
        if (prov !== 'ALL' && b.province !== prov) return false;
        if (sent !== 'ALL' && b.dominant_sentiment !== sent) return false;
        if (!matchRating(b.avg_rating, rat)) return false;
        if (q && !b.name.toLowerCase().includes(q) && !b.province.toLowerCase().includes(q)) return false;
        return true;
      });

      // KPIs
      const totalReviews = filtered.reduce((s, b) => s + b.review_count, 0);
      const weightedRating = totalReviews > 0
        ? filtered.reduce((s, b) => s + b.avg_rating * b.review_count, 0) / totalReviews
        : 0;
      const posDomCount = filtered.filter((b) => b.dominant_sentiment === 'Positive').length;

      document.getElementById('ex-count-badge').textContent = `${fmtInt(filtered.length)} Pantai Aktif`;
      document.getElementById('ex-kpi-beaches').textContent = fmtInt(filtered.length);
      document.getElementById('ex-kpi-reviews').textContent = fmtInt(totalReviews);
      document.getElementById('ex-kpi-rating').textContent = `★ ${weightedRating.toFixed(2).replace('.', ',')}`;
      document.getElementById('ex-kpi-pos').textContent = fmtInt(posDomCount);

      // Markers
      markerLayer.clearLayers();
      const bounds = [];
      filtered.forEach((b) => {
        const radius = Math.min(14, Math.max(4.5, 3.6 + Math.log10(b.review_count + 1) * 2.5));
        const m = L.circleMarker([b.lat, b.lng], {
          radius,
          color: '#FFFFFF',
          weight: 1.5,
          fillColor: sentCol(b.dominant_sentiment),
          fillOpacity: 0.88,
        });
        m.bindTooltip(
          `<strong>${esc(b.name)}</strong><br/><span style="font-size:11px;color:#4E6B7A">${esc(b.province)}</span><br/><span style="font-size:12px;color:#147D91;font-weight:600">★ ${b.avg_rating.toFixed(2)}</span> &bull; ${fmtInt(b.review_count)} ulasan`,
          { direction: 'top' }
        );
        m.on('click', () => selectBeach(b));
        m.addTo(markerLayer);
        bounds.push([b.lat, b.lng]);
      });

      if (fit && bounds.length > 0) {
        if (bounds.length === 1) map.flyTo(bounds[0], 11, { duration: 0.7 });
        else map.flyToBounds(bounds, { padding: [40, 40], maxZoom: 10, duration: 0.7 });
      }

      // Directory list (render top 150 matching for smooth scrolling)
      const slice = filtered.slice(0, 150);
      if (slice.length === 0) {
        listEl.innerHTML = '<p style="padding:1rem;color:var(--text-subtle);font-size:0.86rem;">Tidak ada pantai yang cocok dengan filter ini.</p>';
      } else {
        listEl.innerHTML = slice.map((b) => `
          <button type="button" class="explore-item ${b.id === selectedBeachId ? 'is-selected' : ''}" data-id="${b.id}">
            <div class="explore-item__top">
              <span>${esc(b.name)}</span>
              <span style="color:var(--ocean);">★ ${b.avg_rating.toFixed(2)}</span>
            </div>
            <div class="explore-item__meta">
              <span>${esc(b.province)}</span>
              <span>${fmtInt(b.review_count)} ulasan &bull; <strong style="color:${sentCol(b.dominant_sentiment)}">${esc(b.dominant_sentiment)}</strong></span>
            </div>
          </button>
        `).join('');

        listEl.querySelectorAll('.explore-item').forEach((btn) => {
          btn.addEventListener('click', () => {
            const target = filtered.find((x) => x.id === Number(btn.dataset.id));
            if (target) selectBeach(target);
          });
        });
      }
    };

    let timer = null;
    searchEl.addEventListener('input', () => {
      clearTimeout(timer);
      timer = setTimeout(() => render(true), 200);
    });
    provEl.addEventListener('change', () => render(true));
    ratingEl.addEventListener('change', () => render(true));
    sentEl.addEventListener('change', () => render(true));
    document.getElementById('ex-reset').addEventListener('click', () => {
      searchEl.value = '';
      provEl.value = 'ALL';
      ratingEl.value = 'ALL';
      sentEl.value = 'ALL';
      window.updateWisataraContext({ beach_id: 0, beach_name: '' });
      map.flyTo([-2.2, 117.5], 5, { duration: 0.6 });
      render(false);
    });

    render(false);
  })();
  </script>
</body>
</html>
