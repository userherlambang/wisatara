<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';

$activePage = 'business';
$dashboardData = getDashboardPayload();
$provinces = $dashboardData['provinces'];
$ov = $dashboardData['overview'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Business Opportunities — WISATARA</title>
  <link rel="icon" type="image/svg+xml" href="assets/images/favicon.svg" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/css/wisatara.css" />
</head>
<body>
  <?php require __DIR__ . '/includes/navbar.php'; ?>

  <main class="page-shell dash-page">
    <div class="container">
      <header class="dash-header">
        <div>
          <span class="eyebrow"><span class="eyebrow__dot"></span> Digital Entrepreneur Report</span>
          <h1 class="dash-header__title">Business &amp; UMKM Opportunities</h1>
          <p class="dash-header__desc">
            Setiap temuan masalah dan kekuatan dari <strong><?= fmtId($ov['total_reviews']) ?> ulasan wisatawan</strong> dipetakan menjadi peluang usaha nyata bagi pelaku UMKM lokal dan inovator pariwisata digital.
          </p>
        </div>
        <button type="button" class="btn btn--primary" id="biz-ask-ai">
          <i data-lucide="sparkles" style="width:17px;height:17px;"></i>
          <span>Konsultasi Strategi di WISATARA AI</span>
        </button>
      </header>

      <section class="dash-filter-bar" aria-label="Filter Peluang Wilayah">
        <span style="font-weight:700;font-size:0.86rem;color:var(--text-deep);">Fokus Wilayah Analisis:</span>
        <select id="biz-province" class="select" aria-label="Pilih Provinsi">
          <option value="ALL">Nasional (24 Provinsi)</option>
          <?php foreach ($provinces as $p): ?>
            <option value="<?= e($p['province']) ?>"><?= e($p['province']) ?> (<?= fmtId($p['review_count']) ?> ulasan)</option>
          <?php endforeach; ?>
        </select>

        <select id="biz-year" class="select" aria-label="Rentang Tahun">
          <option value="2013-2025">Semua Tahun (2013–2025)</option>
          <option value="2020-2025">Pasca Pandemi (2020–2025)</option>
          <option value="2023-2025">Terkini (2023–2025)</option>
        </select>

        <span id="biz-scope-note" style="font-size:0.82rem;color:var(--text-muted);margin-left:auto;">
          Menampilkan bukti data MySQL secara langsung
        </span>
      </section>

      <section class="biz-grid" id="biz-grid"></section>
    </div>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>
  <?php require __DIR__ . '/includes/ai_widget.php'; ?>

  <script src="https://unpkg.com/lucide@0.475.0/dist/umd/lucide.min.js"></script>
  <script src="assets/js/wisatara-nav.js"></script>
  <script src="assets/js/wisatara-ai.js"></script>
  <script>
  (function () {
    const fmtInt = (n) => Number(n || 0).toLocaleString('id-ID');
    const provEl = document.getElementById('biz-province');
    const yearEl = document.getElementById('biz-year');
    const gridEl = document.getElementById('biz-grid');
    const noteEl = document.getElementById('biz-scope-note');

    const BLUEPRINTS = {
      kebersihan: {
        title: 'Layanan Pengelolaan Kebersihan & Daur Ulang Pesisir',
        problem: 'Sampah plastik, area bibir pantai kurang terawat, bau limbah, serta minimnya tempat sampah terpilah dan fasilitas MCK layak.',
        opportunity: 'Jasa kebersihan pesisir berbasis langganan Pokdarwis/pengelola, bank sampah plastik pantai (upcycling suvenir lokal), dan stasiun isi ulang air ramah lingkungan.',
        action: 'Pasang QR pelaporan kebersihan di tiap zona pantai, bentuk tim kebersihan harian berbayar dari retribusi mikro, dan jual produk daur ulang ke pengunjung.',
      },
      parkir: {
        title: 'Smart Cashless Parking & E-Ticketing Wisata',
        problem: 'Keluhan pungutan liar tanpa karcis resmi, ketidakjelasan tarif kendaraan, serta area parkir sempit dan tidak terorganisir.',
        opportunity: 'Sistem parkir digital QRIS + e-ticketing terpadu untuk pengelola pantai daerah dan koperasi parkir warga yang transparan.',
        action: 'Implementasikan papan tarif digital transparan di gerbang masuk, cetak struk/tiket QR otomatis, dan hubungkan dengan reservasi slot parkir akhir pekan.',
      },
      kuliner: {
        title: 'Pengembangan Ekosistem UMKM Kuliner & Pre-Order Pantai',
        problem: 'Kuliner pesisir sangat diminati, tetapi sebagian wisatawan mengeluhkan ketidakpastian harga ("getok harga") dan higienitas penyajian.',
        opportunity: 'Direktori warung seafood terkurasi dengan menu transparan, paket piknik/bakar ikan pre-order digital, dan pelatihan sertifikasi higienitas UMKM.',
        action: 'Standarisasi buku menu digital berbasis QR di warung mitra, luncurkan paket bundling kuliner keluarga, dan tampilkan ulasan jujur wisatawan.',
      },
      akses: {
        title: 'Layanan Transportasi Last-Mile & Pemandu Akses Pantai',
        problem: 'Jalan sempit, permukaan rusak/berbatu menuju pantai tersembunyi, kemacetan puncak liburan, dan kurangnya rambu arah.',
        opportunity: 'Shuttle wisata lokal (minibus/jeep pantai/motor listrik sewa) dari titik parkir utama menuju bibir pantai + peta kondisi jalur real-time.',
        action: 'Bermitra dengan pengemudi lokal untuk menyediakan jadwal shuttle terjadwal, pasang pemetaan titik rawan macet, dan buat paket wisata akses mudah.',
      },
    };

    const loadBusinessData = async () => {
      const prov = provEl.value;
      const [yFrom, yTo] = yearEl.value.split('-').map(Number);

      window.updateWisataraContext({
        page: 'business',
        province: prov,
        year_from: yFrom,
        year_to: yTo,
      });

      const qs = new URLSearchParams({ province: prov, year_from: yFrom, year_to: yTo });
      const escHtml = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

      try {
        const res = await fetch(`api/analytics_data.php?${qs.toString()}`);
        const rawText = await res.text();
        let d = null;
        try {
          d = JSON.parse(rawText);
        } catch (_) {
          d = null;
        }

        if (!res.ok || !d || typeof d !== 'object' || !d.overview) {
          const errMsg = (d && d.error) ? d.error : `Gagal memuat data bisnis (HTTP ${res.status}).`;
          noteEl.textContent = 'Data database tidak tersedia';
          gridEl.innerHTML = `<div style="grid-column:1/-1;background:#fff;border:1px solid rgba(230,107,100,0.35);border-radius:18px;padding:1.5rem;color:#B43E38;"><strong>Gagal memuat Business Opportunities:</strong> ${escHtml(errMsg)}</div>`;
          return;
        }

        const topics = Array.isArray(d.topics) ? d.topics : [];
        noteEl.textContent = `Basis data: ${fmtInt(d.overview.total_reviews ?? 0)} ulasan (${prov === 'ALL' ? 'Nasional' : prov}, ${yFrom}–${yTo})`;

        gridEl.innerHTML = topics.map((t) => {
          const bp = BLUEPRINTS[t.key];
          if (!bp) return '';
          const isCulinary = t.key === 'kuliner';
          const badgeText = t.total_mentions === 0
            ? '0 sebutan pada filter ini'
            : isCulinary
            ? `${fmtInt(t.pos_count)} Apresiasi (${t.pos_pct}% Positif) / ${fmtInt(t.total_mentions)} sebutan`
            : `${fmtInt(t.neg_count)} Keluhan (${t.neg_pct}% Negatif) / ${fmtInt(t.total_mentions)} sebutan`;

          return `
            <article class="biz-card">
              <div class="biz-card__top">
                <div class="biz-card__icon"><i data-lucide="${t.key === 'kebersihan' ? 'sparkles' : t.key === 'parkir' ? 'qr-code' : t.key === 'kuliner' ? 'utensils' : 'route'}" style="width:24px;height:24px;"></i></div>
                <span class="biz-card__stat">${badgeText}</span>
              </div>
              <h3>${bp.title}</h3>
              <div class="biz-flow">
                <div class="biz-step">
                  <strong>Temuan Data Nyata (${escHtml(t.title)})</strong>
                  <p>${t.total_mentions > 0
                    ? `Tercatat ${fmtInt(t.total_mentions)} sebutan relevan: ${fmtInt(t.pos_count)} positif (${t.pos_pct}%), ${fmtInt(t.neu_count)} netral, dan ${fmtInt(t.neg_count)} negatif (${t.neg_pct}%).`
                    : 'Belum ada ulasan bertopik ini pada filter wilayah/tahun yang dipilih—perlu pengumpulan ulasan tambahan sebelum investasi skala penuh.'}</p>
                </div>
                <div class="biz-step">
                  <strong>Masalah yang Ditemukan</strong>
                  <p>${bp.problem}</p>
                </div>
                <div class="biz-step biz-step--opp">
                  <strong>Peluang Bisnis &amp; Rekomendasi Tindakan</strong>
                  <p><strong>Peluang:</strong> ${bp.opportunity}<br/><strong>Aksi:</strong> ${bp.action}</p>
                </div>
              </div>
            </article>
          `;
        }).join('');

        if (window.lucide) lucide.createIcons();
      } catch (err) {
        noteEl.textContent = 'Koneksi ke server gagal';
        gridEl.innerHTML = '<div style="grid-column:1/-1;background:#fff;border:1px solid rgba(230,107,100,0.35);border-radius:18px;padding:1.5rem;color:#B43E38;"><strong>Gagal menghubungi server analitik.</strong> Periksa koneksi internet atau status database hosting Anda.</div>';
      }
    };

    provEl.addEventListener('change', loadBusinessData);
    yearEl.addEventListener('change', loadBusinessData);
    document.getElementById('biz-ask-ai').addEventListener('click', () => {
      const prov = provEl.value === 'ALL' ? 'Indonesia' : provEl.value;
      window.WisataraAI?.openWithPrompt(`Analisis peluang bisnis UMKM paling potensial di ${prov} berdasarkan keluhan dan pujian wisatawan saat ini.`);
    });

    loadBusinessData();
  })();
  </script>
</body>
</html>
