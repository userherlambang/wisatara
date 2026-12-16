<?php
$ovFoot = $dashboardData['overview'] ?? ['total_reviews' => 21779, 'total_beaches' => 475, 'total_provinces' => 24];
?>
<footer class="site-footer">
  <div class="container site-footer__inner">
    <div class="footer-brand-partner">
      <img src="assets/images/UNIVERSITASTEKNOKRAT.png" alt="Logo Universitas Teknokrat Indonesia" class="footer-partner-logo" />
      <span><strong>WISATARA</strong> &bull; Universitas Teknokrat Indonesia &bull; Platform Analitik Pariwisata Pantai</span>
    </div>
    <span>Sumber Data: <?= fmtId($ovFoot['total_reviews']) ?> Ulasan Google Maps &bull; <?= fmtId($ovFoot['total_beaches']) ?> Pantai &bull; <?= fmtId($ovFoot['total_provinces']) ?> Provinsi</span>
  </div>
</footer>
