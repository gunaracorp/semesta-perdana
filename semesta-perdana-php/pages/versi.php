<?php
/* Halaman: Riwayat Versi (/riwayat-versi) — changelog publik
   Worklog 99 Hari 14, v4.14.0: rilis stabil Fase 1. */
$page = [
    'title' => t('versi.0'), 'desc' => t('versi.2'), 'path' => '/riwayat-versi',
    'nav' => '', 'body_class' => 'page-versi',
];
layout_header($page);
$vt = tr('versi'); /* [kicker, judul, sub] */

/* Data versi — sinkron dengan WORKLOG.md (sumber kebenaran) */
$riwayat = [
    ['v4.14.0', '28-11-2026', 'Rilis stabil Fase 1 — sitemap tersegmentasi, atribusi sumber, backup mingguan, halaman versi publik ini.'],
    ['v4.13.0', '28-11-2026', 'Backup mingguan otomatis ke branch backup (data, konfigurasi, worklog).'],
    ['v4.12.0', '28-11-2026', 'Atribusi sumber resmi basmallahperdana.com groups di katalog.'],
    ['v4.11.0', '28-11-2026', 'Optimasi aset: font CSS non-render-blocking, trim weight tak terpakai, preload CSS.'],
    ['v4.10.0', '28-11-2026', 'Audit Core Web Vitals statis (LCP/CLS/INP) + dokumen temuan.'],
    ['v4.9.0',  '28-11-2026', 'JSON-LD Product/Offer diperkaya: sku, brand, seller, priceValidUntil.'],
    ['v4.8.0',  '28-11-2026', 'Meta description unik per kategori & operator.'],
    ['v4.7.0',  '28-11-2026', 'Sitemap terpisah per segmen + chunking nomor + ping mesin pencari.'],
    ['v4.6.0',  '28-11-2026', 'Halaman 500 berbranding + saran pencarian populer di 404.'],
    ['v4.5.0',  '28-11-2026', 'Monitoring sumber + alert Telegram (gerbang anjlok >10%).'],
    ['v4.4.0',  '28-11-2026', 'Histori harga + badge harga turun di kartu nomor.'],
    ['v4.3.0',  '28-11-2026', 'Dedup nomor bersih antar batch.'],
    ['v4.2.0',  '28-11-2026', 'Validasi format nomor otomatis (40 prefix resmi 6 operator).'],
    ['v4.1.0',  '28-11-2026', 'Panel kesehatan data /admin.'],
    ['v4.0.0',  '27-11-2026', 'Aurum Motion — 8 animasi ringan berbranding emas + chip versi.'],
    ['v3.x',    '11-2026',    'Multibahasa 10 bahasa + footer branded premium + auto-update mingguan.'],
    ['v2.0',    '11-2026',    'Aplikasi PHP penuh + katalog real-time 177.855 nomor.'],
    ['v1.0',    '11-2026',    'Pratinjau statis 824 halaman.'],
];
?>
<?= page_hero(e($vt[0]), e($vt[1]), e($vt[2]), true) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [e($vt[0]), '']]) ?>
  <div class="versi-list reveal">
    <?php foreach ($riwayat as $r): ?>
    <div class="versi-row">
      <span class="v-chip" style="margin:0"><?= e($r[0]) ?></span>
      <span class="versi-tgl"><?= e($r[1]) ?></span>
      <span class="versi-judul"><?= e($r[2]) ?></span>
    </div>
    <?php endforeach; ?>
  </div>
  <p class="m-note" style="margin-top:22px">Detail lengkap setiap versi: <a href="<?= e(canonical_url('/riwayat-versi')) ?>" style="color:var(--gold2)">WORKLOG.md</a> di repositori — sumber kebenaran seluruh perubahan, sesuai Roadmap 99 (Hari 99: rilis SEMESTA 99).</p>
</div>
<?php layout_footer($page); ?>
