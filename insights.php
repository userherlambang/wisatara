<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$activePage = 'insights';
$dashboardData = getDashboardPayload();
$provinces = $dashboardData['provinces'];
$beaches = $dashboardData['beaches'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Review Insights — WISATARA</title>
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
          <span class="eyebrow"><span class="eyebrow__dot"></span> Editorial Topic Analytics</span>
          <h1 class="dash-header__title">Traveler Review Insights</h1>
          <p class="dash-header__desc">
            Bedah empat topik penentu pengalaman wisata pantai—<strong>Kebersihan</strong>, <strong>Parkir</strong>, <strong>Akses Jalan</strong>, dan <strong>Kuliner</strong>—berdasarkan filter provinsi, pantai spesifik, dan tahun ulasan.
          </p>
        </div>
        <div class="explore-count-badge" id="in-status-badge">4 Pilar Pengalaman</div>
      </header>

      <section class="dash-filter-bar" aria-label="Filter Review Insights">
        <select id="in-province" class="select" aria-label="Filter Provinsi">
          <option value="ALL">Semua Provinsi (24)</option>
          <?php foreach ($provinces as $p): ?>
            <option value="<?= e($p['province']) ?>"><?= e($p['province']) ?></option>
          <?php endforeach; ?>
        </select>

        <select id="in-beach" class="select" style="flex:1 1 240px;" aria-label="Filter Pantai">
          <option value="0">Semua Pantai</option>
        </select>

        <select id="in-year" class="select" aria-label="Filter Tahun">
          <option value="ALL">Semua Tahun (2013–2025)</option>
          <?php for ($y = 2025; $y >= 2013; $y--): ?>
            <option value="<?= $y ?>">Tahun <?= $y ?></option>
          <?php endfor; ?>
        </select>

        <button type="button" id="in-reset" class="dash-reset-btn">Reset</button>
      </section>

      <section class="dash-kpi-strip" aria-label="Sorotan Topik">
        <div class="dash-kpi">
          <div class="dash-kpi__label">Ulasan Dianalisis</div>
          <div class="dash-kpi__value" id="in-kpi-reviews">-</div>
          <div class="dash-kpi__sub">pada filter aktif</div>
        </div>
        <div class="dash-kpi">
          <div class="dash-kpi__label">Topik Paling Sering Dipuji</div>
          <div class="dash-kpi__value" style="color:var(--pos);font-size:1.35rem;" id="in-kpi-praised">-</div>
          <div class="dash-kpi__sub" id="in-kpi-praised-sub">-</div>
        </div>
        <div class="dash-kpi">
          <div class="dash-kpi__label">Topik Paling Dikeluhkan</div>
          <div class="dash-kpi__value" style="color:var(--neg);font-size:1.35rem;" id="in-kpi-complained">-</div>
          <div class="dash-kpi__sub" id="in-kpi-complained-sub">-</div>
        </div>
        <div class="dash-kpi">
          <div class="dash-kpi__label">Total Sebutan 4 Topik</div>
          <div class="dash-kpi__value" id="in-kpi-mentions">-</div>
          <div class="dash-kpi__sub">akumulasi kata kunci topik</div>
        </div>
      </section>

      <section class="chart-card" style="margin-bottom:1.5rem;">
        <div class="chart-card__head">
          <div>
            <h3>Perbandingan Sentimen Antar Topik</h3>
            <p>Frekuensi Positif, Netral, dan Negatif pada Kebersihan, Parkir, Akses Jalan, dan Kuliner</p>
          </div>
        </div>
        <div class="chart-box" style="height:280px;">
          <canvas id="in-chart-topics"></canvas>
        </div>
      </section>

      <section class="insights-topics-grid" id="in-topics-grid"></section>
    </div>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>
  <?php require __DIR__ . '/includes/ai_widget.php'; ?>

  <script id="wisatara-bootstrap" type="application/json"><?= json_encode(['beaches' => array_map(fn($b) => ['id' => $b['id'], 'name' => $b['name'], 'province' => $b['province'], 'review_count' => $b['review_count']], $beaches)], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
  <script src="https://unpkg.com/lucide@0.475.0/dist/umd/lucide.min.js"></script>
  <script src="assets/js/wisatara-nav.js"></script>
  <script src="assets/js/wisatara-ai.js"></script>
  <script>
  (function () {
    const boot = JSON.parse(document.getElementById('wisatara-bootstrap').textContent || '{}');
    const BEACHES = boot.beaches || [];
    const fmtInt = (n) => Number(n || 0).toLocaleString('id-ID');
    const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

    const provEl = document.getElementById('in-province');
    const beachEl = document.getElementById('in-beach');
    const yearEl = document.getElementById('in-year');
    const gridEl = document.getElementById('in-topics-grid');
    let topicChart = null;

    const populateBeaches = () => {
      const p = provEl.value;
      const list = BEACHES.filter((b) => p === 'ALL' || b.province === p);
      const current = beachEl.value;
      beachEl.innerHTML = '<option value="0">Semua Pantai (' + list.length + ')</option>' +
        list.map((b) => `<option value="${b.id}">${esc(b.name)} (${fmtInt(b.review_count)})</option>`).join('');
      if (list.some((b) => String(b.id) === current)) {
        beachEl.value = current;
      } else {
        beachEl.value = '0';
      }
    };

    const updateInsights = async () => {
      const prov = provEl.value;
      const beachId = Number(beachEl.value || 0);
      const selectedBeach = BEACHES.find((b) => b.id === beachId);
      const yr = yearEl.value;
      const yFrom = yr === 'ALL' ? 2013 : Number(yr);
      const yTo = yr === 'ALL' ? 2025 : Number(yr);

      window.updateWisataraContext({
        page: 'insights',
        province: prov,
        year_from: yFrom,
        year_to: yTo,
        beach_id: beachId,
        beach_name: selectedBeach ? selectedBeach.name : '',
      });

      const qs = new URLSearchParams({
        province: prov,
        beach_id: beachId,
        year_from: yFrom,
        year_to: yTo,
      });

      const statusBadge = document.getElementById('in-status-badge');
      try {
        const res = await fetch(`api/analytics_data.php?${qs.toString()}`);
        const rawText = await res.text();
        let d = null;
        try {
          d = JSON.parse(rawText);
        } catch (_) {
          d = null;
        }

        if (!res.ok || !d || typeof d !== 'object' || !d.overview) {
          const errMsg = (d && d.error) ? d.error : `Gagal memuat data analitik (HTTP ${res.status}).`;
          if (statusBadge) statusBadge.textContent = 'Database Belum Terhubung';
          document.getElementById('in-kpi-reviews').textContent = '-';
          document.getElementById('in-kpi-mentions').textContent = '-';
          document.getElementById('in-kpi-praised').textContent = '-';
          document.getElementById('in-kpi-praised-sub').textContent = 'Data tidak tersedia';
          document.getElementById('in-kpi-complained').textContent = '-';
          document.getElementById('in-kpi-complained-sub').textContent = 'Data tidak tersedia';
          if (topicChart) {
            topicChart.destroy();
            topicChart = null;
          }
          gridEl.innerHTML = `<div style="grid-column:1/-1;background:#fff;border:1px solid rgba(230,107,100,0.35);border-radius:18px;padding:1.5rem;color:#B43E38;"><strong>Gagal memuat Review Insights:</strong> ${esc(errMsg)}</div>`;
          return;
        }

        if (statusBadge) statusBadge.textContent = '4 Pilar Pengalaman';
        const topics = Array.isArray(d.topics) ? d.topics : [];
        const totalMentions = topics.reduce((s, t) => s + Number(t.total_mentions || 0), 0);
        document.getElementById('in-kpi-reviews').textContent = fmtInt(d.overview.total_reviews ?? 0);
        document.getElementById('in-kpi-mentions').textContent = fmtInt(totalMentions);

        const nonEmpty = topics.filter((t) => Number(t.total_mentions || 0) > 0);
        if (nonEmpty.length > 0) {
          const best = [...nonEmpty].sort((a, b) => b.pos_pct - a.pos_pct || b.pos_count - a.pos_count)[0];
          const worst = [...nonEmpty].sort((a, b) => b.neg_pct - a.neg_pct || b.neg_count - a.neg_count)[0];
          document.getElementById('in-kpi-praised').textContent = best.title;
          document.getElementById('in-kpi-praised-sub').textContent = `${best.pos_pct}% positif (${fmtInt(best.pos_count)} ulasan)`;
          document.getElementById('in-kpi-complained').textContent = worst.title;
          document.getElementById('in-kpi-complained-sub').textContent = `${worst.neg_pct}% negatif (${fmtInt(worst.neg_count)} ulasan)`;
        } else {
          document.getElementById('in-kpi-praised').textContent = '-';
          document.getElementById('in-kpi-praised-sub').textContent = 'Belum ada sebutan topik';
          document.getElementById('in-kpi-complained').textContent = '-';
          document.getElementById('in-kpi-complained-sub').textContent = 'Belum ada sebutan topik';
        }

        if (topicChart) topicChart.destroy();
        topicChart = new Chart(document.getElementById('in-chart-topics'), {
          type: 'bar',
          data: {
            labels: topics.map((t) => t.title),
            datasets: [
              { label: 'Positif', data: topics.map((t) => t.pos_count), backgroundColor: '#27AE75', borderRadius: 6 },
              { label: 'Netral', data: topics.map((t) => t.neu_count), backgroundColor: '#E6A23C', borderRadius: 6 },
              { label: 'Negatif', data: topics.map((t) => t.neg_count), backgroundColor: '#E66B64', borderRadius: 6 },
            ],
          },
          options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'top', labels: { usePointStyle: true } } },
            scales: {
              x: { grid: { display: false } },
              y: { beginAtZero: true, grid: { color: 'rgba(23, 59, 77, 0.08)' } },
            },
          },
        });

        gridEl.innerHTML = topics.map((t) => {
          const pq = (t.pos_quotes && t.pos_quotes[0]) || null;
          const nq = (t.neg_quotes && t.neg_quotes[0]) || null;
          return `
            <article class="insight-topic-card">
              <div class="insight-topic-card__head">
                <img src="${esc(t.image)}" alt="${esc(t.title)}" />
                <div style="padding:1.1rem 1.15rem 1rem 0.25rem;display:flex;flex-direction:column;justify-content:center;">
                  <span style="font-size:0.74rem;font-weight:700;text-transform:uppercase;letter-spacing:0.08em;color:var(--ocean);">${esc(t.subtitle)}</span>
                  <h3 style="font-size:1.35rem;margin:0.2rem 0 0.55rem;">${esc(t.title)}</h3>
                  <div style="display:flex;flex-wrap:wrap;gap:0.4rem;">
                    <span class="pill">Total: ${fmtInt(t.total_mentions)}</span>
                    <span class="pill pill--pos">Pos: ${fmtInt(t.pos_count)} (${t.pos_pct}%)</span>
                    <span class="pill pill--neu">Net: ${fmtInt(t.neu_count)} (${t.neu_pct}%)</span>
                    <span class="pill pill--neg">Neg: ${fmtInt(t.neg_count)} (${t.neg_pct}%)</span>
                  </div>
                </div>
              </div>
              <div class="insight-topic-card__body">
                <div class="sentiment-bar">
                  <div class="sentiment-bar__pos" style="width:${t.pos_pct}%"></div>
                  <div class="sentiment-bar__neu" style="width:${t.neu_pct}%"></div>
                  <div class="sentiment-bar__neg" style="width:${t.neg_pct}%"></div>
                </div>
                ${pq ? `
                  <div class="quote-box quote-box--pos">
                    “${esc(pq.text)}”
                    <span class="quote-box__meta">Pujian (${pq.rating}★) &bull; ${esc(pq.beach)}, ${esc(pq.province)}</span>
                  </div>
                ` : '<p style="font-size:0.8rem;color:var(--text-subtle);">Tidak ada sampel kutipan positif pada filter ini.</p>'}
                ${nq ? `
                  <div class="quote-box quote-box--neg">
                    “${esc(nq.text)}”
                    <span class="quote-box__meta">Keluhan (${nq.rating}★) &bull; ${esc(nq.beach)}, ${esc(nq.province)}</span>
                  </div>
                ` : '<p style="font-size:0.8rem;color:var(--text-subtle);">Tidak ada sampel kutipan negatif pada filter ini.</p>'}
              </div>
            </article>
          `;
        }).join('');
      } catch (err) {
        if (statusBadge) statusBadge.textContent = 'Koneksi Gagal';
        gridEl.innerHTML = '<div style="grid-column:1/-1;background:#fff;border:1px solid rgba(230,107,100,0.35);border-radius:18px;padding:1.5rem;color:#B43E38;"><strong>Gagal menghubungi server analitik.</strong> Periksa koneksi internet atau status server hosting Anda.</div>';
      }
    };

    provEl.addEventListener('change', () => {
      populateBeaches();
      updateInsights();
    });
    beachEl.addEventListener('change', updateInsights);
    yearEl.addEventListener('change', updateInsights);
    document.getElementById('in-reset').addEventListener('click', () => {
      provEl.value = 'ALL';
      yearEl.value = 'ALL';
      populateBeaches();
      beachEl.value = '0';
      updateInsights();
    });

    populateBeaches();
    updateInsights();
  })();
  </script>
</body>
</html>
