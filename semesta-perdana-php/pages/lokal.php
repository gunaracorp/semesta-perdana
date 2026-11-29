<?php
/* Halaman: SEO lokal (/tasikmalaya) — v4.80.0 Hari 80
   Landing lokal PT Solusi Digital Manajemen Internasional — Tasikmalaya.
   NAP konsisten dengan /tentang (tanpa jalan, karena sumber tak menyebut);
   tautan Google Maps (bukan tautan GBP palsu — profil belum terverifikasi). */
$pt = 'PT Solusi Digital Manajemen Internasional';
$page = [
    'title' => t('lok.title') . ' — ' . $CFG['site_name'],
    'desc' => t('lok.sub'),
    'path' => '/tasikmalaya', 'nav' => '', 'body_class' => 'page-lokal',
    'og_image' => '/assets/og/og-home.png',
];
layout_header($page);
?>
<?= page_hero(t('lok.kicker'), t('lok.title'), t('lok.sub'), true) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('lok.title'), '']]) ?>
  <div class="reveal" style="max-width:760px;margin:20px auto 0">
    <div class="m-meta">
      <div><?= e(t('lok.addr_label')) ?><b><?= e($pt) ?></b></div>
      <div><?= e(t('lok.city_label')) ?><b>Tasikmalaya, Jawa Barat 🇮🇩</b></div>
      <div><?= e(t('lok.since')) ?><b>2015</b></div>
      <div><?= e(t('lok.area_title')) ?><b><?= e(t('lok.area')) ?></b></div>
    </div>
    <p style="margin-top:16px;line-height:1.75"><?= e(t('lok.body1')) ?></p>
    <p style="margin-top:12px;line-height:1.75"><?= e(t('lok.body2')) ?></p>
    <div class="load-wrap" style="margin-top:18px">
      <a class="btn btn-gold" href="https://www.google.com/maps/search/?api=1&query=<?= rawurlencode($pt . ' Tasikmalaya') ?>" target="_blank" rel="noopener"><?= e(t('lok.gbp')) ?> ↗</a>
      <a class="btn btn-ghost" href="<?= e(url('/korporat')) ?>"><?= e(t('kor.title')) ?> →</a>
    </div>
    <div style="margin-top:22px">
      <h4 style="font-size:.78rem;letter-spacing:2px;text-transform:uppercase;color:var(--gold)"><?= e(t('lok.faq_title')) ?></h4>
      <p style="margin-top:10px"><b><?= e(t('lok.q1')) ?></b></p>
      <p class="m-note"><?= e(t('lok.a1')) ?></p>
      <p style="margin-top:10px"><b><?= e(t('lok.q2')) ?></b></p>
      <p class="m-note"><?= e(t('lok.a2')) ?></p>
    </div>
    <p class="m-note" style="font-size:.72rem;margin-top:14px"><?= e(t('lok.nap')) ?></p>
  </div>
</div>
<?php /* v4.80.0: JSON-LD LocalBusiness — NAP konsisten dgn /tentang */
$lb = ['@context' => 'https://schema.org', '@type' => 'LocalBusiness',
    'name' => $pt,
    'description' => t('lok.sub'),
    'url' => SP_CANONICAL . '/',
    'telephone' => '+' . $CFG['wa_admin'],
    'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Tasikmalaya', 'addressRegion' => 'Jawa Barat', 'addressCountry' => 'ID'],
    'areaServed' => ['Tasikmalaya', 'Tasikmalaya Kota', 'Garut', 'Ciamis', 'Bandung', 'Indonesia'],
    'sameAs' => ['https://basmallahperdana.com'],
];
echo '<script type="application/ld+json">' . json_encode($lb, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
layout_footer($page); ?>
