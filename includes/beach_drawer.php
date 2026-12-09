<!-- Shared Beach Detail Slide-over Drawer -->
<div class="detail-backdrop" id="drawer-backdrop"></div>
<aside class="detail-drawer" id="beach-drawer" aria-hidden="true" aria-label="Detail Destinasi Pantai">
  <div class="drawer-header">
    <img id="drawer-img" src="assets/images/beach-karst-jogja.jpg" alt="Foto pantai" />
    <div class="drawer-header__scrim"></div>
    <button class="drawer-close" id="drawer-close" type="button" aria-label="Tutup detail">
      <i data-lucide="x" style="width:18px;height:18px;"></i>
    </button>
    <div class="drawer-header__meta">
      <h3 id="drawer-title">Memuat Pantai...</h3>
      <p id="drawer-prov">-</p>
    </div>
  </div>

  <div class="drawer-body" id="drawer-body">
    <div class="drawer-kpis">
      <div class="drawer-kpi">
        <strong id="drawer-rating">-</strong>
        <span>Rata-rata Rating</span>
      </div>
      <div class="drawer-kpi">
        <strong id="drawer-reviews">-</strong>
        <span>Total Ulasan</span>
      </div>
      <div class="drawer-kpi">
        <strong id="drawer-pos-pct">-</strong>
        <span>Sentimen Positif</span>
      </div>
    </div>

    <div style="margin-bottom:1.1rem;">
      <div style="display:flex;justify-content:space-between;font-size:0.78rem;font-weight:600;margin-bottom:0.4rem;">
        <span>Distribusi Sentimen</span>
        <span id="drawer-sent-summary" style="color:var(--text-muted);">-</span>
      </div>
      <div class="sentiment-bar" id="drawer-sent-bar"></div>
    </div>

    <div id="drawer-topics" class="annotator-pills" style="margin-bottom:1.15rem;"></div>

    <div style="display:flex;justify-content:space-between;align-items:center;gap:0.5rem;">
      <h4 style="font-size:1rem;">Ulasan Wisatawan Terbaru</h4>
      <select id="drawer-sent-filter" class="select" style="width:auto;height:34px;font-size:0.8rem;">
        <option value="ALL">Semua Sentimen</option>
        <option value="Positive">Positif</option>
        <option value="Neutral">Netral</option>
        <option value="Negative">Negatif</option>
      </select>
    </div>

    <div class="review-feed" id="drawer-reviews-list"></div>
  </div>
</aside>
