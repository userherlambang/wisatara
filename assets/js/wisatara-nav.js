/**
 * WISATARA — Shared Interactive Navigation, Page Transitions, Context Store & Beach Detail Drawer
 */
(function () {
  'use strict';

  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // Global shared context for WISATARA AI integration across every page
  window.WISATARA_CONTEXT = window.WISATARA_CONTEXT || {
    page: document.getElementById('site-nav')?.dataset.activePage || 'home',
    province: 'ALL',
    year_from: 2013,
    year_to: 2025,
    sentiment: 'ALL',
    min_rating: 0,
    search: '',
    beach_id: 0,
    beach_name: '',
  };

  window.updateWisataraContext = function (patch) {
    Object.assign(window.WISATARA_CONTEXT, patch);
    window.dispatchEvent(new CustomEvent('wisatara:context-changed', { detail: window.WISATARA_CONTEXT }));
  };

  if (window.lucide) {
    lucide.createIcons();
  }

  /* ========================================================================
     1. STICKY NAVBAR, SCROLL PROGRESS & SLIDING ACTIVE INDICATOR
     ======================================================================== */
  const progressBar = document.getElementById('scroll-progress-bar');
  const siteNav = document.getElementById('site-nav');
  const navList = document.getElementById('nav-links');
  const activeBar = document.getElementById('nav-active-bar');
  const navLinks = Array.from(document.querySelectorAll('.nav-links a'));
  const navToggle = document.getElementById('nav-toggle');
  const mobileDrawer = document.getElementById('mobile-drawer');

  const moveBarTo = (el) => {
    if (!activeBar || !navList || !el) return;
    const listRect = navList.getBoundingClientRect();
    const elRect = el.getBoundingClientRect();
    if (elRect.width <= 0) return;
    activeBar.style.width = `${Math.max(18, elRect.width - 22)}px`;
    activeBar.style.transform = `translateX(${elRect.left - listRect.left + 11}px)`;
    activeBar.style.opacity = '1';
  };

  const getActiveLink = () => navLinks.find((a) => a.classList.contains('is-active')) || navLinks[0];

  if (navLinks.length > 0 && activeBar) {
    requestAnimationFrame(() => moveBarTo(getActiveLink()));
    window.addEventListener('resize', () => moveBarTo(getActiveLink()));

    navLinks.forEach((lnk) => {
      lnk.addEventListener('mouseenter', () => moveBarTo(lnk));
      lnk.addEventListener('focus', () => moveBarTo(lnk));
    });

    navList?.addEventListener('mouseleave', () => moveBarTo(getActiveLink()));
  }

  const onScroll = () => {
    const scrollTop = window.scrollY || document.documentElement.scrollTop;
    const maxScroll = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
    if (progressBar) {
      progressBar.style.transform = `scaleX(${Math.min(1, Math.max(0, scrollTop / maxScroll))})`;
    }
    if (siteNav) {
      siteNav.classList.toggle('is-scrolled', scrollTop > 32);
    }
  };
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  if (navToggle && mobileDrawer) {
    navToggle.addEventListener('click', () => mobileDrawer.classList.toggle('is-open'));
    mobileDrawer.querySelectorAll('a').forEach((a) => {
      a.addEventListener('click', () => mobileDrawer.classList.remove('is-open'));
    });
  }

  // Smooth fade & slide page transitions across PHP routes
  document.querySelectorAll('a[data-nav-transition]').forEach((link) => {
    link.addEventListener('click', (ev) => {
      if (ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey) return;
      const href = link.getAttribute('href');
      if (!href || href.startsWith('#')) return;

      const targetUrl = new URL(href, window.location.href);
      if (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search) {
        return;
      }

      if (prefersReducedMotion) return;
      ev.preventDefault();

      if (link.classList.contains('nav-link')) {
        navLinks.forEach((l) => l.classList.remove('is-active'));
        link.classList.add('is-active');
        moveBarTo(link);
      }

      document.body.classList.add('is-page-leaving');
      setTimeout(() => {
        window.location.href = targetUrl.href;
      }, 210);
    });
  });

  /* ========================================================================
     2. SHARED BEACH DETAIL DRAWER (MYSQL LIVE REVIEWS)
     ======================================================================== */
  const drawer = document.getElementById('beach-drawer');
  const backdrop = document.getElementById('drawer-backdrop');
  const closeBtn = document.getElementById('drawer-close');
  const sentFilter = document.getElementById('drawer-sent-filter');
  let currentBeachId = 0;

  const esc = (s) =>
    String(s ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  const fmtInt = (n) => Number(n || 0).toLocaleString('id-ID');

  const closeDrawer = () => {
    drawer?.classList.remove('is-open');
    backdrop?.classList.remove('is-open');
    drawer?.setAttribute('aria-hidden', 'true');
  };

  closeBtn?.addEventListener('click', closeDrawer);
  backdrop?.addEventListener('click', closeDrawer);
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') closeDrawer();
  });

  const loadDrawer = async (beachId, sentiment = 'ALL') => {
    const listEl = document.getElementById('drawer-reviews-list');
    if (listEl) {
      listEl.innerHTML = '<p style="color:var(--text-subtle);font-size:0.86rem;">Mengambil ulasan dari database MySQL...</p>';
    }
    try {
      const res = await fetch(`api/beach_detail.php?id=${encodeURIComponent(beachId)}&sentiment=${encodeURIComponent(sentiment)}`);
      if (!res.ok) throw new Error('HTTP ' + res.status);
      const payload = await res.json();
      const b = payload.beach;

      document.getElementById('drawer-img').src = b.image_path || 'assets/images/beach-karst-jogja.jpg';
      document.getElementById('drawer-title').textContent = b.name;
      document.getElementById('drawer-prov').textContent =
        b.province + (b.coord_source === 'verified_landmark' ? ' • Koordinat Terverifikasi' : ' • Zona Pesisir Provinsi');
      document.getElementById('drawer-rating').textContent = `★ ${Number(b.avg_rating).toFixed(2)}`;
      document.getElementById('drawer-reviews').textContent = fmtInt(b.review_count);
      document.getElementById('drawer-pos-pct').textContent = `${Number(b.pos_pct).toFixed(1)}%`;
      document.getElementById('drawer-sent-summary').textContent =
        `+${fmtInt(b.pos_count)} / ~${fmtInt(b.neu_count)} / -${fmtInt(b.neg_count)}`;
      document.getElementById('drawer-sent-bar').innerHTML = `
        <div class="sentiment-bar__pos" style="width:${b.pos_pct}%"></div>
        <div class="sentiment-bar__neu" style="width:${b.neu_pct}%"></div>
        <div class="sentiment-bar__neg" style="width:${b.neg_pct}%"></div>
      `;

      window.updateWisataraContext({
        beach_id: Number(b.id),
        beach_name: b.name,
      });

      const topicsEl = document.getElementById('drawer-topics');
      if (payload.topics && topicsEl) {
        const t = payload.topics;
        topicsEl.innerHTML = `
          <span class="pill">Kebersihan: ${fmtInt(t.kebersihan)}</span>
          <span class="pill">Kuliner: ${fmtInt(t.kuliner)}</span>
          <span class="pill">Parkir: ${fmtInt(t.parkir)}</span>
          <span class="pill">Akses: ${fmtInt(t.akses)}</span>
        `;
      }

      if (listEl) {
        const revs = payload.reviews || [];
        listEl.innerHTML = revs.length === 0
          ? '<p style="color:var(--text-subtle);font-size:0.86rem;">Tidak ada ulasan untuk filter sentimen ini.</p>'
          : revs.map((r) => {
              const cls = r.sentiment === 'Positive' ? 'pill--pos' : r.sentiment === 'Neutral' ? 'pill--neu' : r.sentiment === 'Negative' ? 'pill--neg' : '';
              const dt = r.published_at ? r.published_at.slice(0, 10) : (r.year || '');
              return `
                <div class="review-item">
                  <div class="review-item__head">
                    <span><strong>${r.rating}★</strong> &bull; ${esc(dt)}</span>
                    <span class="pill ${cls}" style="padding:0.15rem 0.55rem;font-size:0.7rem;">${esc(r.sentiment)}</span>
                  </div>
                  <p>${esc(r.text)}</p>
                </div>
              `;
            }).join('');
      }
    } catch (err) {
      if (listEl) {
        listEl.innerHTML = '<p style="color:var(--neg);font-size:0.86rem;">Gagal memuat detail ulasan dari server.</p>';
      }
    }
  };

  window.WisataraDrawer = {
    open: (beachId) => {
      currentBeachId = Number(beachId);
      if (sentFilter) sentFilter.value = 'ALL';
      drawer?.classList.add('is-open');
      backdrop?.classList.add('is-open');
      drawer?.setAttribute('aria-hidden', 'false');
      loadDrawer(currentBeachId, 'ALL');
    },
    close: closeDrawer,
  };

  sentFilter?.addEventListener('change', () => {
    if (currentBeachId > 0) loadDrawer(currentBeachId, sentFilter.value);
  });
})();
