<?php
/* Halaman: Tentang Kami */
global $CFG, $INDEX;
$about = tr('about');
$page = [
    'title' => t('about.title') . ' — ' . t('about.kicker'),
    'desc'  => t('about.sub'), 'path' => '/tentang',
    'nav' => 'about', 'body_class' => 'page-about',
];
layout_header($page);
$stats = ['total' => count($INDEX), 'avail' => 0, 'ops' => [], 'cats' => []];
foreach ($INDEX as $x) {
    if ($x['s'] === 'AVAILABLE') $stats['avail']++;
    $stats['ops'][$x['op']] = true;
    foreach ($x['cats'] as $c) $stats['cats'][$c] = true;
}
?>
<?= page_hero($about['kicker'], $about['title'], $about['sub'], true) ?>
<div class="container article-wrap" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [$about['crumb'], '']]) ?>

  <div class="article-body"><?php foreach ($about['story'] as $p): ?><p><?= e($p) ?></p><?php endforeach; ?></div>

  <div class="article-section">
    <h2><?= e($about['stats_title']) ?></h2>
    <div class="hero-stats about-stats">
      <div class="stat"><div class="stat-n"><?= e(fmt_num($stats['total'])) ?></div><div class="stat-l"><?= e(t('stats.total')) ?></div></div>
      <div class="stat"><div class="stat-n"><?= e(fmt_num($stats['avail'])) ?></div><div class="stat-l"><?= e(t('stats.avail')) ?></div></div>
      <div class="stat"><div class="stat-n"><?= e(fmt_num(count($stats['ops']))) ?></div><div class="stat-l"><?= e(t('stats.ops')) ?></div></div>
      <div class="stat"><div class="stat-n"><?= e(fmt_num(count($stats['cats']))) ?></div><div class="stat-l"><?= e(t('stats.cats')) ?></div></div>
    </div>
  </div>

  <div class="article-section">
    <h2><?= e($about['mission_title']) ?></h2>
    <?php foreach ($about['mission'] as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
  </div>

  <div class="article-section">
    <h2><?= e($about['values_title']) ?></h2>
    <div class="adv-grid" style="margin-top:18px"><?php foreach ($about['values'] as $i => $v): ?>
      <div class="adv reveal"><div class="adv-ic"><?= sp_icons()[$i % 6] ?></div><h3><?= e($v['t']) ?></h3><p><?= e($v['d']) ?></p></div>
    <?php endforeach; ?></div>
  </div>

  <?php /* v4.33.0 (Hari 33): testimoni pembeli terkurasi */
  $T = require SP_BASE_DIR . '/data/testimoni.php';
  $tAvg = 0; foreach ($T as $t) $tAvg += $t['stars']; $tAvg = round($tAvg / max(1, count($T)), 1);
  $tTxt = function ($t) { $l = isset($GLOBALS['LNG']['code']) ? $GLOBALS['LNG']['code'] : 'id'; return ($l === 'id') ? $t['id'] : $t['en']; }; /* v6.5.0 BUGFIX: kode bahasa, bukan array */
  ?>
  <div class="article-section" id="testi">
    <h2><?= e(t('testi.title')) ?></h2>
    <p class="sec-sub"><?= e(t('testi.sub')) ?></p>
    <div class="testi-grid"><?php foreach ($T as $t): ?>
      <figure class="testi-card reveal">
        <div class="testi-stars" aria-label="<?= (int)$t['stars'] ?>/5">★ <?= str_repeat('★', (int)$t['stars']) ?><span style="color:var(--dim)"><?= str_repeat('★', 5 - (int)$t['stars']) ?></span></div>
        <blockquote class="testi-txt">“<?= e($tTxt($t)) ?>”</blockquote>
        <figcaption class="testi-who"><?= e($t['who']) ?> · <?= e($t['city']) ?> · <?= e($t['date']) ?></figcaption>
      </figure>
    <?php endforeach; ?></div>
    <p class="m-note">★ <?= e(fmt_num($tAvg)) ?> — <?= e(t('testi.rating')) ?></p>
  </div>

  <?php /* v4.31.0 (Hari 31): profil PT lengkap — legalitas, visi-misi, alamat & kontak */
  [$pt, $ptFallback] = sp_company_content();
  if ($ptFallback): ?><p class="m-note"><?= e(t('legal.note')) ?></p><?php endif; ?>
  <div class="article-section" id="pt-legal">
    <h2><?= e($pt['leaders_title']) ?></h2>
    <?php /* v4.42.1: struktur pimpinan resmi (Komisaris / Dirut / Dir-ops) */ ?>
    <dl class="pt-rows"><?php foreach ($pt['leaders'] as [$jab, $nm]): ?>
      <div class="pt-row"><dt><?= e($jab) ?></dt><dd><b><?= e($nm) ?></b></dd></div>
    <?php endforeach; ?></dl>
    <h2 style="margin-top:22px"><?= e($pt['legal_title']) ?></h2>
    <dl class="pt-rows"><?php foreach ($pt['rows'] as [$k, $v]): ?>
      <div class="pt-row"><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div>
    <?php endforeach; ?></dl>
  </div>
  <div class="article-section">
    <h2><?= e($pt['vision_title']) ?></h2>
    <div class="article-body"><p><?= e($pt['vision']) ?></p></div>
    <h2 style="margin-top:22px"><?= e($pt['mission_title']) ?></h2>
    <ul class="pt-list"><?php foreach ($pt['missions'] as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
  </div>
  <div class="article-section" id="pt-contact">
    <h2><?= e($pt['contact_title']) ?></h2>
    <dl class="pt-rows"><?php foreach ($pt['contact_rows'] as [$k, $v]): ?>
      <div class="pt-row"><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div>
    <?php endforeach; ?></dl>
  <?php /* v4.99.0 (Hari 99): apresiasi rilis sempurna — mitra & pelanggan */ ?>
  <div class="reveal" style="max-width:760px;margin:26px auto 0">
    <h2 class="sec-title" style="font-size:clamp(1.4rem,3vw,1.9rem)">🏆 <?= e(t('rel.title')) ?></h2>
    <p style="margin-top:10px;line-height:1.75"><?= e(t('rel.apresiasi')) ?></p>
    <p style="margin-top:8px;line-height:1.75"><?= e(t('rel.mitra')) ?></p>
    <p class="m-note" style="margin-top:8px"><?= e(t('rel.closing')) ?></p>
  </div>
</div>
<?= cta_box() ?>
<?php
$ld = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => t('nav.home'), 'item' => canonical_url('/')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => $about['crumb'], 'item' => canonical_url('/tentang')],
]];
/* v4.31.0: profil Organization untuk pengetahuan mesin pencari */
$ldOrg = ['@context' => 'https://schema.org', '@type' => 'Organization',
    'name' => $CFG['site_name'],
    'legalName' => 'PT Solusi Digital Manajemen Internasional',
    'foundingDate' => '2015',
    'url' => canonical_url('/'),
    'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Tasikmalaya', 'addressRegion' => 'Jawa Barat', 'addressCountry' => 'ID'],
    'areaServed' => 'ID',
    'contactPoint' => ['@type' => 'ContactPoint', 'contactType' => 'customer service', 'availableLanguage' => ['id', 'en']],
    /* v4.33.0 (Hari 33): bintang testimoni di hasil pencarian */
    'aggregateRating' => ['@type' => 'AggregateRating', 'ratingValue' => $tAvg, 'reviewCount' => count($T), 'bestRating' => 5, 'worstRating' => 1],
    'review' => array_slice(array_map(function ($t) use ($tTxt) {
        return ['@type' => 'Review',
            'author' => ['@type' => 'Person', 'name' => $t['who'] . ' — ' . $t['city']],
            'datePublished' => $t['date'],
            'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $t['stars'], 'bestRating' => 5, 'worstRating' => 1],
            'reviewBody' => $tTxt($t)];
    }, $T), 0, 3),
];
echo '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
echo '<script type="application/ld+json">' . json_encode($ldOrg, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
layout_footer($page);
