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
</div>
<?= cta_box() ?>
<?php
$ld = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => t('nav.home'), 'item' => canonical_url('/')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => $about['crumb'], 'item' => canonical_url('/tentang')],
]];
echo '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
layout_footer($page);
