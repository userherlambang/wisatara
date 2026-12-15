<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$activePage = 'ranking';
$dashboardData = getDashboardPayload();
$ov = $dashboardData['overview'];
$provinces = $dashboardData['provinces'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Beach Ranking — WISATARA</title>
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
          <span class="eyebrow"><span class="eyebrow__dot"></span> Pemeringkatan Destinasi</span>
          <h1 class="dash-header__title">Indonesian Beach Ranking</h1>
          <p class="dash-header__desc">
            Peringkat objektif berdasarkan <?= fmtId($ov['total_reviews']) ?> ulasan Google Maps asli di database MySQL. Bandingkan pantai dengan rating tertinggi, sentimen positif tertinggi, ulasan terbanyak, dan sentimen negatif tertinggi.
          </p>
        </div>
        <div class="explore-count-badge" id="rk-count-badge">Top 10 Ditampilkan</div>
      </header>

      <div class="ranking-controls">
        <div class="tab-group" id="rk-tabs" role="tablist">
          <button class="tab-btn is-active" data-mode="top_rating" role="tab">Top 10 Rating</button>
          <button class="tab-btn" data-mode="top_positive" role="tab">Top 10 Sentimen Positif</button>
          <button class="tab-btn" data-mode="most_reviewed" role="tab">Ulasan Terbanyak</button>
          <button class="tab-btn" data-mode="top_negative" role="tab">Sentimen Negatif Tertinggi</button>
        </div>
      </div>

      <section class="dash-filter-bar" aria-label="Filter Peringkat">
        <div class="field-wrap">
          <i data-lucide="search"></i>
          <input type="text" id="rk-search" class="input" placeholder="Cari nama pantai di daftar peringkat..." />
        </div>

        <select id="rk-province" class="select" aria-label="Filter Provinsi">
          <option value="ALL">Semua Provinsi (24)</option>
          <?php foreach ($provinces as $p): ?>
            <option value="<?= e($p['province']) ?>"><?= e($p['province']) ?></option>
          <?php endforeach; ?>
        </select>

        <select id="rk-min-reviews" class="select" aria-label="Minimal Ulasan">
          <option value="10" selected>Minimal 10 Ulasan (Robust)</option>
          <option value="50">Minimal 50 Ulasan</option>
          <option value="1">Semua Pantai (Min. 1)</option>
        </select>

        <select id="rk-sort" class="select" aria-label="Urutkan">
          <option value="auto">Urutkan Sesuai Tab</option>
          <option value="rating_desc">Rating Tertinggi</option>
          <option value="reviews_desc">Jumlah Ulasan Terbanyak</option>
          <option value="pos_desc">Sentimen Positif % Tertinggi</option>
          <option value="neg_desc">Sentimen Negatif % Tertinggi</option>
        </select>

        <button type="button" id="rk-reset" class="dash-reset-btn">Reset</button>
      </section>

      <div class="ranking-grid" id="rk-grid"></div>
    </div>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>
  <?php require __DIR__ . '/includes/beach_drawer.php'; ?>
  <?php require __DIR__ . '/includes/ai_widget.php'; ?>

  <script id="wisatara-bootstrap" type="application/json"><?= json_encode(['beaches' => $dashboardData['beaches']], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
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

    const grid = document.getElementById('rk-grid');
    const tabs = document.querySelectorAll('#rk-tabs .tab-btn');
    const searchEl = document.getElementById('rk-search');
    const provEl = document.getElementById('rk-province');
    const minRevEl = document.getElementById('rk-min-reviews');
    const sortEl = document.getElementById('rk-sort');
    const countBadge = document.getElementById('rk-count-badge');
    let mode = 'top_rating';

    const render = () => {
      const q = searchEl.value.trim().toLowerCase();
      const prov = provEl.value;
      const minRev = Number(minRevEl.value || 10);
      const sortChoice = sortEl.value;

      window.updateWisataraContext({
        page: 'ranking',
        province: prov,
        sentiment: mode === 'top_positive' ? 'Positive' : mode === 'top_negative' ? 'Negative' : 'ALL',
        search: q,
      });

      const filtered = BEACHES.filter((b) => {
        if (prov !== 'ALL' && b.province !== prov) return false;
        if (b.review_count < minRev) return false;
        if (q && !b.name.toLowerCase().includes(q) && !b.province.toLowerCase().includes(q)) return false;
        return true;
      });

      const sortKey = sortChoice !== 'auto'
        ? sortChoice
        : mode === 'top_positive' ? 'pos_desc'
        : mode === 'most_reviewed' ? 'reviews_desc'
        : mode === 'top_negative' ? 'neg_desc'
        : 'rating_desc';

      filtered.sort((a, b) => {
        if (sortKey === 'rating_desc') return b.avg_rating - a.avg_rating || b.review_count - a.review_count;
        if (sortKey === 'pos_desc') return b.pos_pct - a.pos_pct || b.review_count - a.review_count;
        if (sortKey === 'neg_desc') return b.neg_pct - a.neg_pct || b.review_count - a.review_count;
        return b.review_count - a.review_count || b.avg_rating - a.avg_rating;
      });

      const top10 = filtered.slice(0, 10);
      countBadge.textContent = `Menampilkan ${top10.length} dari ${fmtInt(filtered.length)} Pantai`;

      if (top10.length === 0) {
        grid.innerHTML = '<div style="grid-column:1/-1;background:#fff;padding:2rem;border-radius:18px;text-align:center;color:var(--text-muted);">Tidak ada pantai yang memenuhi filter. Coba turunkan batas minimal ulasan ke <strong>Semua Pantai (Min. 1)</strong>.</div>';
        return;
      }

      grid.innerHTML = top10.map((b, idx) => {
        const splitPct = Math.max(0, 100 - b.pos_pct - b.neu_pct - b.neg_pct);
        return `
          <article class="beach-card" data-id="${b.id}">
            <div class="beach-card__media">
              <img src="${esc(b.image_path)}" alt="${esc(b.name)}" loading="lazy" />
              <span class="beach-card__rank">#${idx + 1}</span>
              <span class="beach-card__rating-badge">★ ${b.avg_rating.toFixed(2)}</span>
            </div>
            <div class="beach-card__body">
              <div class="beach-card__prov">${esc(b.province)}</div>
              <h3 class="beach-card__name">${esc(b.name)}</h3>
              <div class="beach-card__meta">
                <span><strong>${fmtInt(b.review_count)}</strong> ulasan</span>
                <span>Dominan: <strong style="color:${sentCol(b.dominant_sentiment)}">${esc(b.dominant_sentiment)}</strong></span>
              </div>
              <div>
                <div class="sentiment-bar">
                  <div class="sentiment-bar__pos" style="width:${b.pos_pct}%"></div>
                  <div class="sentiment-bar__neu" style="width:${b.neu_pct}%"></div>
                  <div class="sentiment-bar__neg" style="width:${b.neg_pct}%"></div>
                  <div class="sentiment-bar__split" style="width:${splitPct}%"></div>
                </div>
                <div class="beach-card__sent-labels">
                  <span style="color:var(--pos);">Pos ${b.pos_pct.toFixed(1)}%</span>
                  <span style="color:var(--neu);">Net ${b.neu_pct.toFixed(1)}%</span>
                  <span style="color:var(--neg);">Neg ${b.neg_pct.toFixed(1)}%</span>
                </div>
              </div>
            </div>
          </article>
        `;
      }).join('');

      grid.querySelectorAll('.beach-card').forEach((card) => {
        card.addEventListener('click', () => window.WisataraDrawer?.open(Number(card.dataset.id)));
      });
    };

    tabs.forEach((btn) => {
      btn.addEventListener('click', () => {
        tabs.forEach((t) => t.classList.remove('is-active'));
        btn.classList.add('is-active');
        mode = btn.dataset.mode;
        render();
      });
    });

    let timer = null;
    searchEl.addEventListener('input', () => {
      clearTimeout(timer);
      timer = setTimeout(render, 180);
    });
    provEl.addEventListener('change', render);
    minRevEl.addEventListener('change', render);
    sortEl.addEventListener('change', render);
    document.getElementById('rk-reset').addEventListener('click', () => {
      searchEl.value = '';
      provEl.value = 'ALL';
      minRevEl.value = '10';
      sortEl.value = 'auto';
      render();
    });

    render();
  })();
  </script>
</body>
</html>
