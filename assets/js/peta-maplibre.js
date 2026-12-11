/**
 * WISATARA — MapLibre GL JS Interactive Map Module
 * Loads data/wisata_pantai.geojson, renders clustering, satellite/street basemaps,
 * floating left sidebar, geolocate ("Lokasi Saya"), compass, zoom, and route links.
 */
(function () {
  'use strict';

  const container = document.getElementById('peta-maplibre');
  if (!container || !window.maplibregl) return;

  const esc = (s) =>
    String(s ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  const fmtInt = (n) => Number(n || 0).toLocaleString('id-ID');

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
  let activePopup = null;
  let mapReady = false;

  // MapLibre Style with dual raster basemaps (Streets + Satellite) & proper attributions
  const mapStyle = {
    version: 8,
    glyphs: 'https://demotiles.maplibre.org/font/{fontstack}/{range}.pbf',
    sources: {
      'basemap-jalan': {
        type: 'raster',
        tiles: [
          'https://a.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png',
          'https://b.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png',
          'https://c.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}.png',
        ],
        tileSize: 256,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a> &copy; <a href="https://carto.com/" target="_blank">CARTO</a>',
      },
      'basemap-satelit': {
        type: 'raster',
        tiles: [
          'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
        ],
        tileSize: 256,
        attribution: 'Tiles &copy; Esri &mdash; Esri, Maxar, Earthstar Geographics',
      },
    },
    layers: [
      {
        id: 'layer-jalan',
        type: 'raster',
        source: 'basemap-jalan',
        layout: { visibility: 'visible' },
      },
      {
        id: 'layer-satelit',
        type: 'raster',
        source: 'basemap-satelit',
        layout: { visibility: 'none' },
      },
    ],
  };

  const map = new maplibregl.Map({
    container: 'peta-maplibre',
    style: mapStyle,
    center: [117.5, -2.2],
    zoom: 4.1,
    minZoom: 3.5,
    maxZoom: 17,
    attributionControl: true,
  });

  // Controls: Zoom + Compass + Geolocate ("Lokasi Saya")
  map.addControl(new maplibregl.NavigationControl({ showCompass: true, showZoom: true }), 'top-right');
  const geolocate = new maplibregl.GeolocateControl({
    positionOptions: { enableHighAccuracy: true },
    trackUserLocation: false,
    showUserHeading: true,
  });
  map.addControl(geolocate, 'top-right');

  // Enhance geolocate button tooltip in Indonesian
  map.on('load', () => {
    const geoBtn = container.querySelector('.maplibregl-ctrl-geolocate');
    if (geoBtn) {
      geoBtn.title = 'Lokasi Saya';
      geoBtn.setAttribute('aria-label', 'Lokasi Saya');
    }
  });

  // Mobile sidebar toggle
  mobileToggle?.addEventListener('click', () => sidebar?.classList.add('is-open'));
  sidebarClose?.addEventListener('click', () => sidebar?.classList.remove('is-open'));

  // Basemap switcher (Jalan <-> Satelit)
  basemapBtns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const mode = btn.dataset.basemap;
      basemapBtns.forEach((b) => b.classList.toggle('is-active', b === btn));
      if (!mapReady) return;
      map.setLayoutProperty('layer-jalan', 'visibility', mode === 'jalan' ? 'visible' : 'none');
      map.setLayoutProperty('layer-satelit', 'visibility', mode === 'satelit' ? 'visible' : 'none');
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

  const openFeaturePopup = (feature) => {
    const p = feature.properties;
    const coords = feature.geometry.coordinates;
    if (activePopup) activePopup.remove();

    const routeUrl = `https://www.google.com/maps/dir/?api=1&destination=${coords[1]},${coords[0]}`;
    const html = `
      <div class="peta-popup-card">
        <img src="${esc(p.image_path)}" alt="${esc(p.name)}" />
        <div class="peta-popup-body">
          <h4>${esc(p.name)}</h4>
          <p>${esc(p.short_desc)}</p>
          <div class="peta-actions">
            <button type="button" class="peta-act-btn peta-act-btn--primary" data-popup-info="${p.id}">Info</button>
            <a class="peta-act-btn" href="${routeUrl}" target="_blank" rel="noopener noreferrer">Rute</a>
          </div>
        </div>
      </div>
    `;

    activePopup = new maplibregl.Popup({ className: 'peta-popup', offset: 14, closeButton: true })
      .setLngLat(coords)
      .setHTML(html)
      .addTo(map);

    const popupEl = activePopup.getElement();
    popupEl?.querySelector('[data-popup-info]')?.addEventListener('click', () => {
      window.WisataraDrawer?.open(p.id);
    });
  };

  const focusFeature = (feature) => {
    selectedId = feature.properties.id;
    const coords = feature.geometry.coordinates;

    listEl?.querySelectorAll('.peta-item').forEach((el) => {
      el.classList.toggle('is-selected', Number(el.dataset.id) === selectedId);
    });

    map.flyTo({ center: coords, zoom: Math.max(map.getZoom(), 10.5), duration: 750 });
    openFeaturePopup(feature);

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
    const maxRender = 140;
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
      html = filtered.slice(0, maxRender).map(renderCard).join('');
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

    if (window.updateWisataraContext) {
      window.updateWisataraContext({
        province: extProv?.value || 'ALL',
        sentiment: extSent?.value || 'ALL',
        search: (searchInput?.value || extSearch?.value || '').trim(),
      });
    }

    if (mapReady && map.getSource('wisata-pantai')) {
      map.getSource('wisata-pantai').setData({
        type: 'FeatureCollection',
        features: filtered,
      });

      if (fitMap && filtered.length > 0) {
        if (filtered.length === 1) {
          map.flyTo({ center: filtered[0].geometry.coordinates, zoom: 11, duration: 750 });
        } else {
          const bounds = new maplibregl.LngLatBounds();
          filtered.forEach((f) => bounds.extend(f.geometry.coordinates));
          map.fitBounds(bounds, { padding: { top: 60, right: 60, bottom: 60, left: window.innerWidth > 768 ? 380 : 40 }, maxZoom: 10, duration: 750 });
        }
      }
    }
  };

  // Wire filter events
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
    if (activePopup) activePopup.remove();
    map.flyTo({ center: [117.5, -2.2], zoom: 4.1, duration: 700 });
    applyFilters(false);
  });

  // Load GeoJSON & initialize clustering layers once map loads
  map.on('load', async () => {
    mapReady = true;
    try {
      const res = await fetch('data/wisata_pantai.geojson');
      const geojson = await res.json();
      allFeatures = Array.isArray(geojson.features) ? geojson.features : [];
    } catch (err) {
      allFeatures = [];
    }

    map.addSource('wisata-pantai', {
      type: 'geojson',
      data: { type: 'FeatureCollection', features: allFeatures },
      cluster: true,
      clusterMaxZoom: 11,
      clusterRadius: 48,
    });

    // Cluster Circles
    map.addLayer({
      id: 'clusters',
      type: 'circle',
      source: 'wisata-pantai',
      filter: ['has', 'point_count'],
      paint: {
        'circle-color': [
          'step',
          ['get', 'point_count'],
          '#36B8AD',
          15, '#147D91',
          50, '#173B4D',
        ],
        'circle-radius': [
          'step',
          ['get', 'point_count'],
          17,
          15, 22,
          50, 27,
        ],
        'circle-stroke-width': 2.5,
        'circle-stroke-color': '#FFFFFF',
      },
    });

    // Cluster Point Count Label
    map.addLayer({
      id: 'cluster-count',
      type: 'symbol',
      source: 'wisata-pantai',
      filter: ['has', 'point_count'],
      layout: {
        'text-field': ['get', 'point_count_abbreviated'],
        'text-size': 12,
        'text-font': ['Open Sans Bold', 'Arial Unicode MS Bold'],
      },
      paint: {
        'text-color': '#FFFFFF',
      },
    });

    // Individual Unclustered Beach Points
    map.addLayer({
      id: 'unclustered-point',
      type: 'circle',
      source: 'wisata-pantai',
      filter: ['!', ['has', 'point_count']],
      paint: {
        'circle-color': [
          'match',
          ['get', 'dominant_sentiment'],
          'Positive', '#27AE75',
          'Neutral', '#E6A23C',
          'Negative', '#E66B64',
          '#147D91',
        ],
        'circle-radius': [
          'interpolate',
          ['linear'],
          ['get', 'review_count'],
          1, 6,
          100, 9,
          1000, 13,
        ],
        'circle-stroke-width': 2,
        'circle-stroke-color': '#FFFFFF',
      },
    });

    // Click cluster to zoom in
    map.on('click', 'clusters', (e) => {
      const features = map.queryRenderedFeatures(e.point, { layers: ['clusters'] });
      if (!features.length) return;
      const clusterId = features[0].properties.cluster_id;
      map.getSource('wisata-pantai').getClusterExpansionZoom(clusterId, (err, zoom) => {
        if (err) return;
        map.easeTo({ center: features[0].geometry.coordinates, zoom });
      });
    });

    // Click unclustered point to open popup & sync drawer/context
    map.on('click', 'unclustered-point', (e) => {
      if (!e.features?.length) return;
      const clickedId = Number(e.features[0].properties.id);
      const fullFeature = allFeatures.find((f) => f.properties.id === clickedId);
      if (fullFeature) focusFeature(fullFeature);
    });

    ['clusters', 'unclustered-point'].forEach((layerId) => {
      map.on('mouseenter', layerId, () => { map.getCanvas().style.cursor = 'pointer'; });
      map.on('mouseleave', layerId, () => { map.getCanvas().style.cursor = ''; });
    });

    applyFilters(false);
  });
})();
