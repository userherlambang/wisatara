/**
 * WISATARA — Simple & Reliable Leaflet Interactive Map (Titik Lokasi 475 Pantai)
 * Loads data/wisata_pantai.geojson, renders colored location dots,
 * Street & Satellite basemaps, floating left sidebar, "Lokasi Saya", and route links.
 */
(function () {
  'use strict';

  const container = document.getElementById('peta-maplibre');
  if (!container || !window.L) return;

  const esc = (s) =>
    String(s ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  const fmtInt = (n) => Number(n || 0).toLocaleString('id-ID');
  const sentColor = (s) =>
    s === 'Positive' ? '#27AE75' : s === 'Neutral' ? '#E6A23C' : s === 'Negative' ? '#E66B64' : '#147D91';

  const sidebar = document.getElementById('peta-sidebar');
  const mobileToggle = document.getElementById('peta-mobile-toggle');
  const sidebarClose = document.getElementById('peta-sidebar-close');
  const searchInput = document.getElementById('peta-search-input');
  const filterButtons = Array.from(document.querySelectorAll('.peta-filter-btn'));
  const listEl = document.getElementById('peta-list');
  const basemapBtns = Array.from(document.querySelectorAll('.peta-basemap-btn'));

  // Optional external page filters (explore.php or index.php)
  const extProv = document.getElementById('ex-province') || document.getElementById('map-province');
  const extSent = document.getElementById('ex-sentiment') || document.getElementById('map-sentiment');
  const extRating = document.getElementById('ex-rating');
  const extSearch = document.getElementById('ex-search') || document.getElementById('map-search');
  const extReset = document.getElementById('ex-reset');

  let allFeatures = [];
  let activeCategory = 'ALL';
  let selectedId = 0;

  // Initialize Leaflet Map centered on Indonesia
  const map = L.map(container, {
    center: [-2.2, 117.5],
    zoom: 5,
    minZoom: 4,
    maxZoom: 17,
    zoomControl: false,
  });

  L.control.zoom({ position: 'topright' }).addTo(map);

  // Basemaps: Jalan (OpenStreetMap) & Satelit (Esri World Imagery)
  const jalanLayer = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
    maxZoom: 19,
  }).addTo(map);

  const satelitLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
    attribution: 'Tiles &copy; Esri',
    maxZoom: 18,
  });

  if (sidebar) {
    L.DomEvent.disableClickPropagation(sidebar);
    L.DomEvent.disableScrollPropagation(sidebar);
  }
  const basemapSwitchEl = document.querySelector('.peta-basemap-switch');
  if (basemapSwitchEl) {
    L.DomEvent.disableClickPropagation(basemapSwitchEl);
  }
  setTimeout(() => map.invalidateSize(), 350);
  window.addEventListener('load', () => map.invalidateSize());

  const markersLayer = L.layerGroup().addTo(map);
  const markerById = new Map();
  let userLocMarker = null;

  // Custom "Lokasi Saya" control button
  const LocateControl = L.Control.extend({
    options: { position: 'topright' },
    onAdd: function () {
      const btn = L.DomUtil.create('button', 'peta-locate-btn');
      btn.type = 'button';
      btn.title = 'Lokasi Saya';
      btn.setAttribute('aria-label', 'Lokasi Saya');
      btn.innerHTML = '◎';
      L.DomEvent.on(btn, 'click', L.DomEvent.stopPropagation)
        .on(btn, 'click', L.DomEvent.preventDefault)
        .on(btn, 'click', () => {
          if (!navigator.geolocation) {
            alert('Browser Anda tidak mendukung geolokasi.');
            return;
          }
          navigator.geolocation.getCurrentPosition(
            (pos) => {
              const { latitude, longitude } = pos.coords;
              if (userLocMarker) map.removeLayer(userLocMarker);
              userLocMarker = L.circleMarker([latitude, longitude], {
                radius: 8,
                color: '#FFFFFF',
                weight: 2.5,
                fillColor: '#147D91',
                fillOpacity: 1,
              })
                .bindPopup('<strong>Lokasi Anda Saat Ini</strong>')
                .addTo(map)
                .openPopup();
              map.flyTo([latitude, longitude], 11, { duration: 0.7 });
            },
            () => alert('Tidak dapat mengakses lokasi Anda. Pastikan izin lokasi diaktifkan.')
          );
        });
      return btn;
    },
  });
  map.addControl(new LocateControl());

  // Mobile sidebar toggle
  mobileToggle?.addEventListener('click', () => sidebar?.classList.add('is-open'));
  sidebarClose?.addEventListener('click', () => sidebar?.classList.remove('is-open'));

  // Basemap switcher (Jalan <-> Satelit)
  basemapBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const mode = btn.dataset.basemap;
      basemapBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
      if (mode === 'satelit') {
        if (map.hasLayer(jalanLayer)) map.removeLayer(jalanLayer);
        if (!map.hasLayer(satelitLayer)) satelitLayer.addTo(map);
      } else {
        if (map.hasLayer(satelitLayer)) map.removeLayer(satelitLayer);
        if (!map.hasLayer(jalanLayer)) jalanLayer.addTo(map);
      }
    });
  });

  const matchRating = (r, mode) => {
    if (mode === '4plus') return r >= 4.0;
    if (mode === '3to4') return r >= 3.0 && r < 4.0;
    if (mode === 'under3') return r < 3.0;
    return true;
  };

  const getFilteredFeatures = (ignoreCategory = false) => {
    const q = ((searchInput?.value || '') + ' ' + (extSearch?.value || '')).trim().toLowerCase();
    const prov = extProv?.value || 'ALL';
    const sent = extSent?.value || 'ALL';
    const rat = extRating?.value || 'ALL';

    return allFeatures.filter((f) => {
      const p = f.properties;
      if (!ignoreCategory && activeCategory !== 'ALL' && p.kategori !== activeCategory) return false;
      if (prov !== 'ALL' && p.province !== prov) return false;
      if (sent !== 'ALL' && p.dominant_sentiment !== sent) return false;
      if (!matchRating(p.avg_rating, rat)) return false;
      if (q) {
        const hay = `${p.name} ${p.province} ${p.short_desc}`.toLowerCase();
        if (!hay.includes(q)) return false;
      }
      return true;
    });
  };

  const buildPopupHtml = (feature) => {
    const p = feature.properties;
    const coords = feature.geometry.coordinates;
    const routeUrl = `https://www.google.com/maps/dir/?api=1&destination=${coords[1]},${coords[0]}`;
    return `
      <div class="peta-popup-card">
        <img src="${esc(p.image_path)}" alt="${esc(p.name)}" />
        <div class="peta-popup-body">
          <h4>${esc(p.name)}</h4>
          <p>${esc(p.short_desc)}</p>
          <div class="peta-actions">
            <button type="button" class="peta-act-btn peta-act-btn--primary" onclick="window.WisataraDrawer && window.WisataraDrawer.open(${p.id})">Info</button>
            <a class="peta-act-btn" href="${routeUrl}" target="_blank" rel="noopener noreferrer">Rute</a>
          </div>
        </div>
      </div>
    `;
  };

  const focusFeature = (feature) => {
    selectedId = feature.properties.id;
    const coords = feature.geometry.coordinates;
    listEl?.querySelectorAll('.peta-item').forEach((el) => {
      el.classList.toggle('is-selected', Number(el.dataset.id) === selectedId);
    });

    map.flyTo([coords[1], coords[0]], Math.max(map.getZoom(), 10), { duration: 0.65 });
    const marker = markerById.get(selectedId);
    if (marker) {
      marker.openPopup();
    }

    if (window.updateWisataraContext) {
      window.updateWisataraContext({
        beach_id: Number(feature.properties.id),
        beach_name: feature.properties.name,
      });
    }

    if (window.innerWidth <= 768) {
      sidebar?.classList.remove('is-open');
    }
  };

  const updateExternalKPIs = (filtered) => {
    const badge = document.getElementById('ex-count-badge') || document.getElementById('map-match-count');
    if (badge) badge.textContent = `${fmtInt(filtered.length)} Pantai Ditampilkan`;

    const kpiBeaches = document.getElementById('ex-kpi-beaches');
    const kpiReviews = document.getElementById('ex-kpi-reviews');
    const kpiRating = document.getElementById('ex-kpi-rating');
    const kpiPos = document.getElementById('ex-kpi-pos');

    if (kpiBeaches) kpiBeaches.textContent = fmtInt(filtered.length);
    if (kpiReviews || kpiRating || kpiPos) {
      const totalRev = filtered.reduce((s, f) => s + f.properties.review_count, 0);
      const weightedRat = totalRev > 0
        ? filtered.reduce((s, f) => s + f.properties.avg_rating * f.properties.review_count, 0) / totalRev
        : 0;
      const posDom = filtered.filter((f) => f.properties.dominant_sentiment === 'Positive').length;
      if (kpiReviews) kpiReviews.textContent = fmtInt(totalRev);
      if (kpiRating) kpiRating.textContent = `★ ${weightedRat.toFixed(2).replace('.', ',')}`;
      if (kpiPos) kpiPos.textContent = fmtInt(posDom);
    }
  };

  const renderSidebarList = (filtered) => {
    if (!listEl) return;
    if (filtered.length === 0) {
      listEl.innerHTML = '<p style="padding:1rem;font-size:0.82rem;color:#738D9B;text-align:center;">Tidak ada lokasi pantai yang cocok dengan filter ini.</p>';
      return;
    }

    const wisataItems = filtered.filter((f) => f.properties.kategori === 'Wisata');
    const fasItems = filtered.filter((f) => f.properties.kategori === 'Fasilitas Umum');

    const renderCard = (f) => {
      const p = f.properties;
      const coords = f.geometry.coordinates;
      const routeUrl = `https://www.google.com/maps/dir/?api=1&destination=${coords[1]},${coords[0]}`;
      return `
        <article class="peta-item ${p.id === selectedId ? 'is-selected' : ''}" data-id="${p.id}">
          <img class="peta-item-img" src="${esc(p.image_path)}" alt="${esc(p.name)}" loading="lazy" />
          <div class="peta-item-body">
            <div>
              <div class="peta-item-top">
                <h4 class="peta-item-name">${esc(p.name)}</h4>
                <span class="peta-item-tag">${esc(p.kategori)}</span>
              </div>
              <p class="peta-item-desc">${esc(p.short_desc)}</p>
            </div>
            <div class="peta-actions">
              <button type="button" class="peta-act-btn peta-act-btn--primary" data-act="lokasi" data-id="${p.id}">Lokasi</button>
              <button type="button" class="peta-act-btn" data-act="info" data-id="${p.id}">Info</button>
              <a class="peta-act-btn" href="${routeUrl}" target="_blank" rel="noopener noreferrer">Rute</a>
            </div>
          </div>
        </article>
      `;
    };

    let html = '';
    if (activeCategory === 'ALL') {
      if (wisataItems.length > 0) {
        html += `<div class="peta-cat-group-label">Wisata (${fmtInt(wisataItems.length)})</div>`;
        html += wisataItems.slice(0, 80).map(renderCard).join('');
      }
      if (fasItems.length > 0) {
        html += `<div class="peta-cat-group-label" style="margin-top:0.35rem;">Fasilitas Umum (${fmtInt(fasItems.length)})</div>`;
        html += fasItems.slice(0, 60).map(renderCard).join('');
      }
    } else {
      html = filtered.slice(0, 140).map(renderCard).join('');
    }

    listEl.innerHTML = html;

    listEl.querySelectorAll('[data-act="lokasi"]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const feat = filtered.find((f) => f.properties.id === Number(btn.dataset.id));
        if (feat) focusFeature(feat);
      });
    });

    listEl.querySelectorAll('[data-act="info"]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const feat = filtered.find((f) => f.properties.id === Number(btn.dataset.id));
        if (feat) {
          if (window.updateWisataraContext) {
            window.updateWisataraContext({
              beach_id: Number(feat.properties.id),
              beach_name: feat.properties.name,
            });
          }
          window.WisataraDrawer?.open(feat.properties.id);
        }
      });
    });
  };

  const renderMarkers = (filtered, fitMap = false) => {
    markersLayer.clearLayers();
    markerById.clear();
    const bounds = [];

    filtered.forEach((f) => {
      const p = f.properties;
      const [lng, lat] = f.geometry.coordinates;
      const radius = Math.min(12, Math.max(5, 4 + Math.log10(p.review_count + 1) * 2.2));
      const m = L.circleMarker([lat, lng], {
        radius,
        color: '#FFFFFF',
        weight: 1.5,
        fillColor: sentColor(p.dominant_sentiment),
        fillOpacity: 0.9,
      });

      m.bindTooltip(`<strong>${esc(p.name)}</strong><br/>${esc(p.province)} &bull; ★ ${p.avg_rating.toFixed(2)}`, {
        direction: 'top',
        offset: [0, -4],
      });
      m.bindPopup(buildPopupHtml(f), { className: 'peta-popup', maxWidth: 260 });
      m.on('click', () => {
        selectedId = p.id;
        if (window.updateWisataraContext) {
          window.updateWisataraContext({ beach_id: Number(p.id), beach_name: p.name });
        }
      });

      m.addTo(markersLayer);
      markerById.set(p.id, m);
      bounds.push([lat, lng]);
    });

    if (fitMap && bounds.length > 0) {
      if (bounds.length === 1) {
        map.flyTo(bounds[0], 11, { duration: 0.65 });
      } else {
        map.flyToBounds(bounds, {
          paddingTopLeft: [window.innerWidth > 768 ? 380 : 30, 40],
          paddingBottomRight: [40, 40],
          maxZoom: 10,
          duration: 0.65,
        });
      }
    }
  };

  const applyFilters = (fitMap = false) => {
    const allMatchingExceptCat = getFilteredFeatures(true);
    const wisataCount = allMatchingExceptCat.filter((f) => f.properties.kategori === 'Wisata').length;
    const fasCount = allMatchingExceptCat.filter((f) => f.properties.kategori === 'Fasilitas Umum').length;

    filterButtons.forEach((btn) => {
      const cat = btn.dataset.cat;
      const cntEl = btn.querySelector('.peta-filter-count');
      if (cntEl) {
        if (cat === 'ALL') cntEl.textContent = `(${fmtInt(allMatchingExceptCat.length)})`;
        else if (cat === 'Wisata') cntEl.textContent = `(${fmtInt(wisataCount)})`;
        else if (cat === 'Fasilitas Umum') cntEl.textContent = `(${fmtInt(fasCount)})`;
      }
    });

    const filtered = getFilteredFeatures(false);
    updateExternalKPIs(filtered);
    renderSidebarList(filtered);
    renderMarkers(filtered, fitMap);

    if (window.updateWisataraContext) {
      window.updateWisataraContext({
        province: extProv?.value || 'ALL',
        sentiment: extSent?.value || 'ALL',
        search: (searchInput?.value || extSearch?.value || '').trim(),
      });
    }
  };

  filterButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      filterButtons.forEach((b) => b.classList.remove('is-active'));
      btn.classList.add('is-active');
      activeCategory = btn.dataset.cat || 'ALL';
      applyFilters(false);
    });
  });

  let searchTimer = null;
  const onSearch = () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => applyFilters(true), 200);
  };
  searchInput?.addEventListener('input', onSearch);
  extSearch?.addEventListener('input', onSearch);
  extProv?.addEventListener('change', () => applyFilters(true));
  extSent?.addEventListener('change', () => applyFilters(true));
  extRating?.addEventListener('change', () => applyFilters(true));

  extReset?.addEventListener('click', () => {
    if (searchInput) searchInput.value = '';
    if (extSearch) extSearch.value = '';
    if (extProv) extProv.value = 'ALL';
    if (extSent) extSent.value = 'ALL';
    if (extRating) extRating.value = 'ALL';
    activeCategory = 'ALL';
    filterButtons.forEach((b) => b.classList.toggle('is-active', b.dataset.cat === 'ALL'));
    map.flyTo([-2.2, 117.5], 5, { duration: 0.65 });
    applyFilters(false);
  });

  // Fetch GeoJSON and render markers
  fetch('data/wisata_pantai.geojson')
    .then((res) => {
      if (!res.ok) throw new Error('HTTP ' + res.status);
      return res.json();
    })
    .then((geojson) => {
      allFeatures = Array.isArray(geojson.features) ? geojson.features : [];
      applyFilters(false);
      setTimeout(() => map.invalidateSize(), 200);
    })
    .catch(() => {
      allFeatures = [];
      applyFilters(false);
      if (listEl) {
        listEl.innerHTML = '<p style="padding:1rem;font-size:0.82rem;color:#B43E38;text-align:center;">Gagal memuat data/wisata_pantai.geojson.</p>';
      }
    });
})();
