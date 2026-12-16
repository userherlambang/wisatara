/**
 * WISATARA — Interactive Map, Charts, Ranking, Drawer & GSAP Scroll Choreography
 */
(function () {
  'use strict';

  const bootstrapEl = document.getElementById('wisatara-bootstrap');
  if (!bootstrapEl) return;

  const DATA = JSON.parse(bootstrapEl.textContent || '{}');
  const BEACHES = Array.isArray(DATA.beaches) ? DATA.beaches : [];
  const PROVINCES = Array.isArray(DATA.provinces) ? DATA.provinces : [];
  const TRENDS = Array.isArray(DATA.trends) ? DATA.trends : [];
  const TRENDS_BY_PROV = DATA.trends_by_province || {};
  const RATINGS = Array.isArray(DATA.ratings) ? DATA.ratings : [];
  const OVERVIEW = DATA.overview || {};

  const COLORS = {
    ocean: '#147D91',
    turquoise: '#36B8AD',
    deep: '#173B4D',
    muted: '#4E6B7A',
    pos: '#27AE75',
    neu: '#E6A23C',
    neg: '#E66B64',
    split: '#64748B',
    grid: 'rgba(23, 59, 77, 0.08)',
  };

  const fmtInt = (n) => Number(n || 0).toLocaleString('id-ID');
  const escHtml = (str) =>
    String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');

  const sentimentColor = (s) => {
    if (s === 'Positive') return COLORS.pos;
    if (s === 'Neutral') return COLORS.neu;
    if (s === 'Negative') return COLORS.neg;
    return COLORS.ocean;
  };

  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  if (window.lucide) {
    lucide.createIcons();
  }

  /* ========================================================================
     1. NAVIGATION DELEGATED TO wisatara-nav.js
     ======================================================================== */

  /* ========================================================================
     2. ANIMATED COUNTERS HELPER
     ======================================================================== */
  const animateCounter = (el) => {
    if (!el || el.dataset.counted === '1') return;
    const target = Number(el.dataset.count || 0);
    el.dataset.counted = '1';

    if (prefersReducedMotion || !window.gsap) {
      el.textContent = fmtInt(target);
      return;
    }
    const obj = { val: 0 };
    gsap.to(obj, {
      val: target,
      duration: 1.5,
      ease: 'power2.out',
      onUpdate: () => {
        el.textContent = fmtInt(Math.round(obj.val));
      },
    });
  };

  /* ========================================================================
     3. LEAFLET INTERACTIVE MAP (475 BEACHES)
     ======================================================================== */
  let map = null;
  let markerLayer = null;
  let mapHasEntered = false;

  const mapSearchInput = document.getElementById('map-search');
  const mapProvSelect = document.getElementById('map-province');
  const mapSentSelect = document.getElementById('map-sentiment');
  const mapMatchBadge = document.getElementById('map-match-count');

  const initMap = () => {
    const mapEl = document.getElementById('indonesia-map');
    if (!mapEl || !window.L) return;

    map = L.map(mapEl, {
      center: [-2.2, 117.5],
      zoom: 5,
      minZoom: 4,
      maxZoom: 15,
      scrollWheelZoom: false,
    });

    L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
      attribution: '&copy; OpenStreetMap &copy; CARTO',
      subdomains: 'abcd',
      maxZoom: 19,
    }).addTo(map);

    markerLayer = L.layerGroup().addTo(map);
    renderMapMarkers(false);
  };

  const renderMapMarkers = (fitBounds = false) => {
    if (!map || !markerLayer) return;
    markerLayer.clearLayers();

    const q = (mapSearchInput?.value || '').trim().toLowerCase();
    const prov = mapProvSelect?.value || 'ALL';
    const sent = mapSentSelect?.value || 'ALL';

    const filtered = BEACHES.filter((b) => {
      if (prov !== 'ALL' && b.province !== prov) return false;
      if (sent !== 'ALL' && b.dominant_sentiment !== sent) return false;
      if (q && !b.name.toLowerCase().includes(q) && !b.province.toLowerCase().includes(q)) return false;
      return true;
    });

    if (mapMatchBadge) {
      mapMatchBadge.textContent = `${fmtInt(filtered.length)} Pantai Ditampilkan`;
    }

    const bounds = [];
    filtered.forEach((b, idx) => {
      const col = sentimentColor(b.dominant_sentiment);
      const radius = Math.min(14, Math.max(4.5, 3.6 + Math.log10(b.review_count + 1) * 2.5));
      const marker = L.circleMarker([b.lat, b.lng], {
        radius,
        color: '#FFFFFF',
        weight: 1.5,
        fillColor: col,
        fillOpacity: 0.88,
        className: !prefersReducedMotion && !mapHasEntered ? 'wisatara-marker-anim' : '',
      });

      marker.on('add', () => {
        const path = marker.getElement();
        if (path && !prefersReducedMotion && !mapHasEntered) {
          path.style.animationDelay = `${Math.min(idx * 2.2, 650)}ms`;
        }
      });

      marker.bindTooltip(
        `<div style="font-family:Inter,sans-serif;min-width:170px;">
          <strong style="color:#173B4D;font-size:13px;">${escHtml(b.name)}</strong><br/>
          <span style="color:#4E6B7A;font-size:11px;">${escHtml(b.province)}</span><br/>
          <span style="font-size:12px;font-weight:600;color:#147D91;">★ ${b.avg_rating.toFixed(2)}</span>
          <span style="color:#4E6B7A;font-size:11px;"> &bull; ${fmtInt(b.review_count)} ulasan</span>
        </div>`,
        { direction: 'top', offset: [0, -4] }
      );

      marker.on('click', () => openBeachDrawer(b.id));
      marker.addTo(markerLayer);
      bounds.push([b.lat, b.lng]);
    });

    if (fitBounds && bounds.length > 0) {
      if (bounds.length === 1) {
        map.flyTo(bounds[0], 11, { duration: 0.8 });
      } else {
        map.flyToBounds(bounds, { padding: [45, 45], maxZoom: 10, duration: 0.8 });
      }
    } else if (fitBounds && bounds.length === 0) {
      map.flyTo([-2.2, 117.5], 5, { duration: 0.6 });
    }
  };

  if (mapSearchInput) {
    let debounceTimer = null;
    mapSearchInput.addEventListener('input', () => {
      clearTimeout(debounceTimer);
      debounceTimer = setTimeout(() => renderMapMarkers(true), 220);
    });
  }
  mapProvSelect?.addEventListener('change', () => renderMapMarkers(true));
  mapSentSelect?.addEventListener('change', () => renderMapMarkers(true));

  /* ========================================================================
     4. BEACH DETAIL DRAWER (DELEGATED TO WisataraDrawer)
     ======================================================================== */
  const openBeachDrawer = (beachId) => {
    if (window.WisataraDrawer) {
      window.WisataraDrawer.open(beachId);
    }
  };

  /* ========================================================================
     5. BEACH RANKING SECTION
     ======================================================================== */
  const rankingGrid = document.getElementById('ranking-grid');
  const rankingTabs = document.querySelectorAll('#ranking-tabs .tab-btn');
  const rankingProv = document.getElementById('ranking-province');
  const rankingMinRev = document.getElementById('ranking-min-reviews');
  const rankingSort = document.getElementById('ranking-sort');
  let activeRankMode = 'top_rating';

  const renderRanking = () => {
    if (!rankingGrid) return;
    const prov = rankingProv?.value || 'ALL';
    const minRev = Number(rankingMinRev?.value || 10);
    const sortOverride = rankingSort?.value || 'auto';

    let list = BEACHES.filter((b) => {
      if (prov !== 'ALL' && b.province !== prov) return false;
      if (b.review_count < minRev) return false;
      return true;
    });

    const sortKey = (() => {
      if (sortOverride !== 'auto') return sortOverride;
      if (activeRankMode === 'top_positive') return 'pos_desc';
      if (activeRankMode === 'most_reviewed') return 'reviews_desc';
      if (activeRankMode === 'top_negative') return 'neg_desc';
      return 'rating_desc';
    })();

    list.sort((a, b) => {
      if (sortKey === 'rating_desc') return b.avg_rating - a.avg_rating || b.review_count - a.review_count;
      if (sortKey === 'pos_desc') return b.pos_pct - a.pos_pct || b.review_count - a.review_count;
      if (sortKey === 'neg_desc') return b.neg_pct - a.neg_pct || b.review_count - a.review_count;
      return b.review_count - a.review_count || b.avg_rating - a.avg_rating;
    });

    const topList = list.slice(0, 10);
    if (topList.length === 0) {
      rankingGrid.innerHTML =
        '<div style="grid-column:1/-1;background:#fff;padding:2rem;border-radius:18px;text-align:center;color:var(--text-muted);">Tidak ada pantai yang memenuhi batas minimal ulasan pada provinsi ini. Turunkan filter minimal ulasan menjadi <strong>Semua Pantai</strong>.</div>';
      return;
    }

    rankingGrid.innerHTML = topList
      .map((b, i) => {
        const splitPct = Math.max(0, 100 - b.pos_pct - b.neu_pct - b.neg_pct);
        return `
          <article class="beach-card" data-beach-id="${b.id}">
            <div class="beach-card__media">
              <img src="${escHtml(b.image_path)}" alt="${escHtml(b.name)}" loading="lazy" />
              <span class="beach-card__rank">#${i + 1}</span>
              <span class="beach-card__rating-badge">★ ${b.avg_rating.toFixed(2)}</span>
            </div>
            <div class="beach-card__body">
              <div class="beach-card__prov">${escHtml(b.province)}</div>
              <h3 class="beach-card__name">${escHtml(b.name)}</h3>
              <div class="beach-card__meta">
                <span><strong>${fmtInt(b.review_count)}</strong> ulasan</span>
                <span>Dominan: <strong style="color:${sentimentColor(b.dominant_sentiment)}">${escHtml(b.dominant_sentiment)}</strong></span>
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
      })
      .join('');

    rankingGrid.querySelectorAll('.beach-card').forEach((card) => {
      card.addEventListener('click', () => openBeachDrawer(Number(card.dataset.beachId)));
    });

    if (!prefersReducedMotion && window.gsap) {
      gsap.fromTo(
        rankingGrid.querySelectorAll('.beach-card'),
        { y: 26, opacity: 0 },
        { y: 0, opacity: 1, duration: 0.55, stagger: 0.055, ease: 'power2.out', clearProps: 'transform' }
      );
    }
  };

  rankingTabs.forEach((btn) => {
    btn.addEventListener('click', () => {
      rankingTabs.forEach((b) => b.classList.remove('is-active'));
      btn.classList.add('is-active');
      activeRankMode = btn.dataset.mode;
      renderRanking();
    });
  });
  rankingProv?.addEventListener('change', renderRanking);
  rankingMinRev?.addEventListener('change', renderRanking);
  rankingSort?.addEventListener('change', renderRanking);

  /* ========================================================================
     6. CHART.JS — SENTIMENT & TOURISM TRENDS
     ======================================================================== */
  Chart.defaults.font.family = "'Inter', sans-serif";
  Chart.defaults.color = COLORS.muted;

  let sentimentChartsBuilt = false;
  let trendChartsBuilt = false;
  let provChartInstance = null;
  let yearlyVolumeChart = null;
  let yearlySentimentChart = null;

  const buildSentimentCharts = () => {
    if (sentimentChartsBuilt) return;
    sentimentChartsBuilt = true;

    const animOpts = prefersReducedMotion ? false : { duration: 950, easing: 'easeOutQuart' };

    // 1. Sentiment Comparison Doughnut
    const donutCtx = document.getElementById('chart-sentiment-donut');
    if (donutCtx) {
      new Chart(donutCtx, {
        type: 'doughnut',
        data: {
          labels: ['Positif', 'Netral', 'Negatif', 'Split (3 Anotator Berbeda)'],
          datasets: [
            {
              data: [OVERVIEW.pos_count, OVERVIEW.neu_count, OVERVIEW.neg_count, OVERVIEW.split_count],
              backgroundColor: [COLORS.pos, COLORS.neu, COLORS.neg, '#94A3B8'],
              borderColor: '#FFFFFF',
              borderWidth: 3,
              hoverOffset: 8,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: '64%',
          animation: animOpts,
          plugins: {
            legend: { position: 'bottom', labels: { usePointStyle: true, padding: 14 } },
            tooltip: {
              callbacks: {
                label: (ctx) => {
                  const pct = ((ctx.parsed / OVERVIEW.total_reviews) * 100).toFixed(1);
                  return ` ${ctx.label}: ${fmtInt(ctx.parsed)} (${pct}%)`;
                },
              },
            },
          },
        },
      });
    }

    // 2. Star Rating Distribution
    const ratingCtx = document.getElementById('chart-rating-dist');
    if (ratingCtx) {
      new Chart(ratingCtx, {
        type: 'bar',
        data: {
          labels: RATINGS.map((r) => `${r.rating} Bintang`),
          datasets: [
            {
              label: 'Jumlah Ulasan',
              data: RATINGS.map((r) => r.total),
              backgroundColor: [COLORS.neg, '#F08C6A', COLORS.neu, COLORS.turquoise, COLORS.pos],
              borderRadius: 10,
              maxBarThickness: 56,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          animation: animOpts,
          plugins: {
            legend: { display: false },
            tooltip: {
              callbacks: {
                label: (ctx) => ` ${fmtInt(ctx.parsed.y)} ulasan`,
              },
            },
          },
          scales: {
            x: { grid: { display: false } },
            y: { beginAtZero: true, grid: { color: COLORS.grid } },
          },
        },
      });
    }

    renderProvinceSentimentChart('top12');
  };

  const renderProvinceSentimentChart = (scope) => {
    const ctx = document.getElementById('chart-province-sentiment');
    const wrap = document.getElementById('province-chart-wrap');
    if (!ctx) return;

    const slice = scope === 'all24' ? PROVINCES : PROVINCES.slice(0, 12);
    if (wrap) {
      wrap.style.height = scope === 'all24' ? '660px' : '390px';
    }
    if (provChartInstance) {
      provChartInstance.destroy();
    }

    provChartInstance = new Chart(ctx, {
      type: 'bar',
      data: {
        labels: slice.map((p) => p.province),
        datasets: [
          { label: 'Positif', data: slice.map((p) => p.pos_count), backgroundColor: COLORS.pos, borderRadius: 4 },
          { label: 'Netral', data: slice.map((p) => p.neu_count), backgroundColor: COLORS.neu, borderRadius: 4 },
          { label: 'Negatif', data: slice.map((p) => p.neg_count), backgroundColor: COLORS.neg, borderRadius: 4 },
        ],
      },
      options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        animation: prefersReducedMotion ? false : { duration: 850 },
        plugins: {
          legend: { position: 'top', labels: { usePointStyle: true } },
          tooltip: {
            callbacks: {
              footer: (items) => {
                const idx = items[0]?.dataIndex ?? 0;
                const p = slice[idx];
                return p ? `Total: ${fmtInt(p.review_count)} ulasan (${p.beach_count} pantai) • Rating ★${p.avg_rating}` : '';
              },
            },
          },
        },
        scales: {
          x: { stacked: true, grid: { color: COLORS.grid } },
          y: { stacked: true, grid: { display: false } },
        },
      },
    });
  };

  document.getElementById('province-chart-scope')?.addEventListener('change', (ev) => {
    renderProvinceSentimentChart(ev.target.value);
  });

  const getFilteredTrendRows = () => {
    const range = document.getElementById('trend-year-range')?.value || '2013-2025';
    const prov = document.getElementById('trend-province-filter')?.value || 'ALL';
    const [minY, maxY] = range.split('-').map(Number);

    const sourceRows = prov === 'ALL' ? TRENDS : (TRENDS_BY_PROV[prov] || []);
    return sourceRows.filter((r) => r.year >= minY && r.year <= maxY);
  };

  const renderTrendCharts = () => {
    const rows = getFilteredTrendRows();
    const labels = rows.map((r) => r.year);
    const animOpts = prefersReducedMotion ? false : { duration: 750, easing: 'easeOutQuart' };

    const volCtx = document.getElementById('chart-yearly-volume');
    if (volCtx) {
      if (yearlyVolumeChart) yearlyVolumeChart.destroy();
      yearlyVolumeChart = new Chart(volCtx, {
        data: {
          labels,
          datasets: [
            {
              type: 'bar',
              label: 'Jumlah Ulasan',
              data: rows.map((r) => r.review_count),
              backgroundColor: rows.map((r) => (r.year === 2018 ? COLORS.ocean : 'rgba(54, 184, 173, 0.72)')),
              borderRadius: 7,
              yAxisID: 'y',
            },
            {
              type: 'line',
              label: 'Rata-rata Rating (★)',
              data: rows.map((r) => r.avg_rating),
              borderColor: COLORS.deep,
              backgroundColor: COLORS.deep,
              borderWidth: 2.5,
              tension: 0.32,
              pointRadius: 4,
              yAxisID: 'y1',
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          animation: animOpts,
          plugins: { legend: { position: 'top', labels: { usePointStyle: true } } },
          scales: {
            x: { grid: { display: false } },
            y: { beginAtZero: true, grid: { color: COLORS.grid }, title: { display: true, text: 'Ulasan' } },
            y1: {
              position: 'right',
              min: 1,
              max: 5,
              grid: { drawOnChartArea: false },
              title: { display: true, text: 'Rating (★)' },
            },
          },
        },
      });
    }

    const sentCtx = document.getElementById('chart-yearly-sentiment');
    if (sentCtx) {
      if (yearlySentimentChart) yearlySentimentChart.destroy();
      yearlySentimentChart = new Chart(sentCtx, {
        type: 'line',
        data: {
          labels,
          datasets: [
            {
              label: 'Positif',
              data: rows.map((r) => r.pos_count),
              borderColor: COLORS.pos,
              backgroundColor: 'rgba(39, 174, 117, 0.12)',
              fill: true,
              tension: 0.35,
              borderWidth: 2.5,
            },
            {
              label: 'Netral',
              data: rows.map((r) => r.neu_count),
              borderColor: COLORS.neu,
              backgroundColor: 'rgba(230, 162, 60, 0.08)',
              fill: false,
              tension: 0.35,
              borderWidth: 2.2,
            },
            {
              label: 'Negatif',
              data: rows.map((r) => r.neg_count),
              borderColor: COLORS.neg,
              backgroundColor: 'rgba(230, 107, 100, 0.1)',
              fill: true,
              tension: 0.35,
              borderWidth: 2.5,
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          animation: animOpts,
          plugins: { legend: { position: 'top', labels: { usePointStyle: true } } },
          scales: {
            x: { grid: { display: false } },
            y: { beginAtZero: true, grid: { color: COLORS.grid } },
          },
        },
      });
    }
  };

  const buildTrendCharts = () => {
    if (trendChartsBuilt) return;
    trendChartsBuilt = true;
    renderTrendCharts();

    const cmpCtx = document.getElementById('chart-province-compare');
    if (cmpCtx) {
      const top10 = PROVINCES.slice(0, 10);
      new Chart(cmpCtx, {
        data: {
          labels: top10.map((p) => p.province.replace('Daerah Istimewa Yogyakarta', 'DI Yogyakarta')),
          datasets: [
            {
              type: 'bar',
              label: 'Jumlah Pantai',
              data: top10.map((p) => p.beach_count),
              backgroundColor: COLORS.turquoise,
              borderRadius: 8,
              yAxisID: 'y',
            },
            {
              type: 'line',
              label: 'Persentase Positif (%)',
              data: top10.map((p) => p.pos_pct),
              borderColor: COLORS.ocean,
              backgroundColor: COLORS.ocean,
              borderWidth: 2.8,
              tension: 0.25,
              pointRadius: 5,
              yAxisID: 'y1',
            },
          ],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          animation: prefersReducedMotion ? false : { duration: 900 },
          plugins: { legend: { position: 'top', labels: { usePointStyle: true } } },
          scales: {
            x: { grid: { display: false } },
            y: { beginAtZero: true, grid: { color: COLORS.grid }, title: { display: true, text: 'Jumlah Pantai' } },
            y1: {
              position: 'right',
              min: 0,
              max: 100,
              grid: { drawOnChartArea: false },
              title: { display: true, text: 'Positif (%)' },
            },
          },
        },
      });
    }
  };

  document.getElementById('trend-year-range')?.addEventListener('change', renderTrendCharts);
  document.getElementById('trend-province-filter')?.addEventListener('change', renderTrendCharts);

  /* ========================================================================
     7. GSAP + SCROLLTRIGGER CINEMATIC CHOREOGRAPHY
     ======================================================================== */
  const initAnimations = () => {
    if (prefersReducedMotion || !window.gsap || !window.ScrollTrigger) {
      document.querySelectorAll('[data-count]').forEach(animateCounter);
      buildSentimentCharts();
      buildTrendCharts();
      return;
    }

    gsap.registerPlugin(ScrollTrigger);

    // 1. Hero Entrance & Parallax Image Scale
    const heroTl = gsap.timeline({ defaults: { ease: 'power3.out' } });
    heroTl
      .from('.hero__kicker', { y: 20, opacity: 0, duration: 0.7 })
      .from('#hero-title', { y: 42, opacity: 0, duration: 0.9 }, '-=0.4')
      .from('#hero-subtitle', { y: 26, opacity: 0, duration: 0.75 }, '-=0.55')
      .from('#hero-desc', { y: 22, opacity: 0, duration: 0.7 }, '-=0.5')
      .from('#hero-actions > *', { y: 18, opacity: 0, stagger: 0.1, duration: 0.6 }, '-=0.45')
      .from('.hero-stat', {
        y: 22,
        opacity: 0,
        stagger: 0.1,
        duration: 0.65,
        onStart: () => document.querySelectorAll('#hero-stats [data-count]').forEach(animateCounter),
      }, '-=0.4');

    gsap.to('#hero-parallax-slides, #hero-parallax-img', {
      yPercent: 12,
      ease: 'none',
      scrollTrigger: {
        trigger: '#home',
        start: 'top top',
        end: 'bottom top',
        scrub: 0.8,
      },
    });

    // 2. Scrubbed Coastal Image Parallax in About Data
    gsap.utils.toArray('.gs-scrub-img').forEach((img) => {
      gsap.fromTo(
        img,
        { yPercent: -8, scale: 1.08 },
        {
          yPercent: 8,
          scale: 1.0,
          ease: 'none',
          scrollTrigger: {
            trigger: img.closest('.editorial-frame'),
            start: 'top bottom',
            end: 'bottom top',
            scrub: 0.9,
          },
        }
      );
    });

    // 3. Generic Smooth Section Reveals
    gsap.utils.toArray('.gs-reveal-up').forEach((el) => {
      gsap.from(el, {
        y: 34,
        opacity: 0,
        duration: 0.75,
        ease: 'power3.out',
        clearProps: 'all',
        scrollTrigger: {
          trigger: el,
          start: 'top 92%',
          once: true,
        },
      });
    });

    // 4. Stagger Cards & Counters
    gsap.utils.toArray('.kpi-mosaic, .sentiment-kpis, .biz-grid').forEach((group) => {
      const items = group.querySelectorAll('.gs-stagger-card');
      gsap.from(items, {
        y: 28,
        opacity: 0,
        stagger: 0.1,
        duration: 0.7,
        ease: 'power2.out',
        clearProps: 'transform',
        scrollTrigger: {
          trigger: group,
          start: 'top 84%',
          once: true,
          onEnter: () => group.querySelectorAll('[data-count]').forEach(animateCounter),
        },
      });
    });

    // 5. Map Entrance Trigger
    ScrollTrigger.create({
      trigger: '#explore',
      start: 'top 78%',
      once: true,
      onEnter: () => {
        if (!mapHasEntered) {
          mapHasEntered = true;
          renderMapMarkers(false);
        }
      },
    });

    // 6. Chart Draw Triggers on Scroll
    ScrollTrigger.create({
      trigger: '#insights',
      start: 'top 76%',
      once: true,
      onEnter: buildSentimentCharts,
    });

    ScrollTrigger.create({
      trigger: '#trends',
      start: 'top 76%',
      once: true,
      onEnter: buildTrendCharts,
    });

    // 7. Horizontal Scroll Pinning for Review Topics (Desktop >= 1081px)
    const mm = gsap.matchMedia();
    mm.add('(min-width: 1081px)', () => {
      const section = document.getElementById('topics');
      const track = document.getElementById('topics-track');
      if (!section || !track) return;

      const getScrollAmount = () => Math.max(0, track.scrollWidth - window.innerWidth + 40);

      gsap.to(track, {
        x: () => -getScrollAmount(),
        ease: 'none',
        scrollTrigger: {
          trigger: section,
          start: 'top 76px',
          end: () => `+=${getScrollAmount()}`,
          pin: true,
          pinSpacing: true,
          scrub: 1,
          invalidateOnRefresh: true,
        },
      });
    });

    window.addEventListener('load', () => {
      ScrollTrigger.refresh();
    });
  };

  /* ========================================================================
     8. HERO BEACH SLIDESHOW (6s CROSSFADE + KEN BURNS)
     ======================================================================== */
  const initHeroSlideshow = () => {
    const slides = Array.from(document.querySelectorAll('.hero__slide'));
    if (slides.length <= 1 || prefersReducedMotion) return;
    let idx = 0;
    setInterval(() => {
      slides[idx].classList.remove('is-active');
      idx = (idx + 1) % slides.length;
      slides[idx].classList.add('is-active');
    }, 6000);
  };

  /* ========================================================================
     INITIALIZE
     ======================================================================== */
  initMap();
  renderRanking();
  initAnimations();
  initHeroSlideshow();
})();
