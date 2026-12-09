<?php
/**
 * Shared WISATARA Interactive Sticky Navigation
 * Expects $activePage in: 'home' | 'explore' | 'ranking' | 'analytics' | 'insights' | 'business'
 */
$activePage = $activePage ?? 'home';
$navItems = [
    ['id' => 'home', 'label' => 'Home', 'href' => 'index.php'],
    ['id' => 'explore', 'label' => 'Explore', 'href' => 'explore.php'],
    ['id' => 'ranking', 'label' => 'Ranking', 'href' => 'ranking.php'],
    ['id' => 'analytics', 'label' => 'Analytics', 'href' => 'analytics.php'],
    ['id' => 'insights', 'label' => 'Insights', 'href' => 'insights.php'],
    ['id' => 'business', 'label' => 'Business', 'href' => 'business.php'],
];
?>
<div class="scroll-progress" aria-hidden="true">
  <div class="scroll-progress__bar" id="scroll-progress-bar"></div>
</div>

<div class="site-nav-wrap">
  <nav class="site-nav" id="site-nav" aria-label="Navigasi Utama" data-active-page="<?= e($activePage) ?>">
    <a href="index.php" class="brand" data-nav-transition>
      <span class="brand__mark" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
          <path d="M2 15c2.2-2.2 4.4-2.2 6.6 0s4.4 2.2 6.6 0 4.4-2.2 6.8 0"/>
          <path d="M2 9.5c2.2-2.2 4.4-2.2 6.6 0s4.4 2.2 6.6 0 4.4-2.2 6.8 0"/>
        </svg>
      </span>
      <span>WISATARA</span>
    </a>

    <ul class="nav-links" id="nav-links">
      <span class="nav-active-bar" id="nav-active-bar" aria-hidden="true"></span>
      <?php foreach ($navItems as $item):
        $isActive = ($activePage === $item['id']);
      ?>
        <li>
          <a
            href="<?= e($item['href']) ?>"
            data-page="<?= e($item['id']) ?>"
            data-nav-transition
            class="nav-link<?= $isActive ? ' is-active' : '' ?>"
            <?= $isActive ? 'aria-current="page"' : '' ?>
          ><?= e($item['label']) ?></a>
        </li>
      <?php endforeach; ?>
    </ul>

    <div class="nav-actions">
      <button type="button" class="nav-ai-btn" id="nav-ai-trigger" aria-label="Buka WISATARA AI Assistant">
        <i data-lucide="sparkles" style="width:15px;height:15px;"></i>
        <span>AI Assistant</span>
      </button>
    </div>

    <button class="nav-toggle" id="nav-toggle" type="button" aria-label="Buka menu navigasi">
      <i data-lucide="menu" style="width:20px;height:20px;"></i>
    </button>
  </nav>
</div>

<div class="mobile-drawer" id="mobile-drawer" aria-label="Menu Mobile">
  <?php foreach ($navItems as $item):
    $isActive = ($activePage === $item['id']);
  ?>
    <a href="<?= e($item['href']) ?>" data-nav-transition class="<?= $isActive ? 'is-active' : '' ?>">
      <?= e($item['label']) ?>
    </a>
  <?php endforeach; ?>
  <button type="button" class="mobile-drawer__ai" id="mobile-ai-trigger">
    <i data-lucide="sparkles" style="width:16px;height:16px;"></i>
    <span>Buka WISATARA AI</span>
  </button>
</div>
