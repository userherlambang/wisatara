<?php
$ovFoot = $dashboardData['overview'] ?? ['total_reviews' => 21779, 'total_beaches' => 475, 'total_provinces' => 24];
?>
<footer class="site-footer">
  <div class="container site-footer__inner">
    <span><strong>WISATARA</strong> &bull; Platform Eksplorasi &amp; Analitik Pariwisata Pantai Indonesia</span>
    <span>Sumber Data: <?= fmtId($ovFoot['total_reviews']) ?> Ulasan Google Maps &bull; <?= fmtId($ovFoot['total_beaches']) ?> Pantai &bull; <?= fmtId($ovFoot['total_provinces']) ?> Provinsi</span>
  </div>
</footer>
