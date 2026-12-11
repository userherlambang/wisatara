<!-- Isolated MapLibre GL JS Map Component (.peta-*) -->
<div class="peta-wrapper">
  <div id="peta-maplibre" class="peta-canvas" role="region" aria-label="Peta interaktif pantai Indonesia"></div>

  <button type="button" class="peta-mobile-toggle" id="peta-mobile-toggle">
    <i data-lucide="list-filter" style="width:15px;height:15px;"></i>
    <span>Daftar &amp; Filter</span>
  </button>

  <aside class="peta-sidebar" id="peta-sidebar" aria-label="Daftar Lokasi Pantai">
    <div class="peta-sidebar-head">
      <div class="peta-sidebar-title-row">
        <h3 class="peta-sidebar-title">Eksplorasi Pantai</h3>
        <button type="button" class="peta-sidebar-close" id="peta-sidebar-close" aria-label="Tutup sidebar peta">
          <i data-lucide="x" style="width:15px;height:15px;"></i>
        </button>
      </div>

      <div class="peta-search-box">
        <i data-lucide="search" class="peta-search-icon"></i>
        <input
          type="text"
          id="peta-search-input"
          class="peta-search-input"
          placeholder="Cari nama pantai atau provinsi..."
          aria-label="Cari di sidebar peta"
        />
      </div>

      <div class="peta-filters" role="group" aria-label="Filter Kategori">
        <button type="button" class="peta-filter-btn is-active" data-cat="ALL">
          <span>Semua</span>
          <span class="peta-filter-count">(475)</span>
        </button>
        <button type="button" class="peta-filter-btn" data-cat="Wisata">
          <span>Wisata</span>
          <span class="peta-filter-count">(321)</span>
        </button>
        <button type="button" class="peta-filter-btn" data-cat="Fasilitas Umum">
          <span>Fasilitas Umum</span>
          <span class="peta-filter-count">(154)</span>
        </button>
      </div>
    </div>

    <div class="peta-list" id="peta-list"></div>
  </aside>

  <div class="peta-basemap-switch" role="group" aria-label="Pilih Basemap">
    <button type="button" class="peta-basemap-btn is-active" data-basemap="jalan">Jalan</button>
    <button type="button" class="peta-basemap-btn" data-basemap="satelit">Satelit</button>
  </div>

  <div class="peta-legend">
    <div class="peta-legend-row">
      <span><span class="peta-legend-dot" style="background:#27AE75"></span>Positif</span>
      <span><span class="peta-legend-dot" style="background:#E6A23C"></span>Netral</span>
      <span><span class="peta-legend-dot" style="background:#E66B64"></span>Negatif</span>
      <span><span class="peta-legend-dot" style="background:#147D91"></span>Cluster</span>
    </div>
  </div>
</div>
