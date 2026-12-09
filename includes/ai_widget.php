<?php
$aiOnline = defined('WISATARA_AI_ENABLED') && WISATARA_AI_ENABLED;
$aiStatusLabel = $aiOnline ? 'Online • Live LLM + MySQL' : 'Mode Demo • Live MySQL Engine';
?>
<!-- WISATARA AI Floating Assistant -->
<button
  type="button"
  class="ai-fab"
  id="ai-fab"
  aria-label="Buka WISATARA AI Tourism Intelligence Assistant"
  title="WISATARA AI — Tourism Intelligence Assistant"
>
  <span class="ai-fab__pulse" aria-hidden="true"></span>
  <i data-lucide="bot" style="width:22px;height:22px;"></i>
  <span class="ai-fab__text">WISATARA AI</span>
</button>

<section
  class="ai-panel"
  id="ai-panel"
  aria-hidden="true"
  aria-label="WISATARA AI Tourism Intelligence Assistant"
>
  <header class="ai-panel__head">
    <div class="ai-panel__brand">
      <div class="ai-panel__avatar">
        <i data-lucide="sparkles" style="width:18px;height:18px;"></i>
      </div>
      <div>
        <h3 class="ai-panel__name">WISATARA AI</h3>
        <div class="ai-panel__status">
          <span class="ai-status-dot <?= $aiOnline ? 'is-online' : 'is-demo' ?>"></span>
          <span id="ai-status-text"><?= e($aiStatusLabel) ?></span>
        </div>
      </div>
    </div>

    <div class="ai-panel__controls">
      <button type="button" class="ai-ctrl-btn" id="ai-minimize-btn" title="Minimize" aria-label="Minimize AI Chat">
        <i data-lucide="minus" style="width:16px;height:16px;"></i>
      </button>
      <button type="button" class="ai-ctrl-btn" id="ai-close-btn" title="Tutup" aria-label="Tutup AI Chat">
        <i data-lucide="x" style="width:16px;height:16px;"></i>
      </button>
    </div>
  </header>

  <div class="ai-context-bar" id="ai-context-bar" title="Konteks halaman dan filter aktif yang dibaca AI">
    <i data-lucide="sliders-horizontal" style="width:13px;height:13px;flex-shrink:0;"></i>
    <span id="ai-context-summary">Konteks: Memuat...</span>
  </div>

  <div class="ai-messages" id="ai-messages">
    <div class="ai-msg ai-msg--bot">
      <div class="ai-msg__bubble">
        <p>Halo! Saya <strong>WISATARA AI</strong> (<em>Tourism Intelligence Assistant</em>). Saya terhubung dengan <strong>21.779 ulasan</strong> dari <strong>475 pantai</strong> dan otomatis membaca filter halaman yang sedang Anda buka.</p>
        <?php if (!$aiOnline): ?>
          <p class="ai-demo-note">Status saat ini: <strong>Mode Demo (SQL Data-Grounded)</strong> karena API key model AI eksternal belum dikonfigurasi di server. Jawaban tetap dihitung langsung dari database MySQL asli.</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="ai-quick-prompts" id="ai-quick-prompts">
    <button type="button" class="ai-chip" data-prompt="Pantai mana dengan rating tertinggi sesuai filter saat ini?">Top Rating</button>
    <button type="button" class="ai-chip" data-prompt="Apa keluhan wisatawan yang paling banyak pada konteks ini?">Keluhan Terbanyak</button>
    <button type="button" class="ai-chip" data-prompt="Rekomendasikan peluang bisnis UMKM berdasarkan ulasan ini">Peluang UMKM</button>
    <button type="button" class="ai-chip" data-prompt="Ringkas sentimen positif, netral, dan negatif serta contoh ulasannya">Ringkas Ulasan</button>
  </div>

  <form class="ai-input-bar" id="ai-form">
    <input
      type="text"
      id="ai-input"
      class="ai-input"
      placeholder="Tanya analisis pantai, tren, atau peluang bisnis..."
      maxlength="400"
      autocomplete="off"
    />
    <button type="submit" class="ai-send-btn" id="ai-send-btn" aria-label="Kirim pertanyaan">
      <i data-lucide="send" style="width:16px;height:16px;"></i>
    </button>
  </form>
</section>
