<?php
/* Halaman: Artikel (/artikel) — v4.71.0 Hari 71 (blog SEO otomatis)
   Daftar artikel yang dibangun mingguan dari data nyata katalog
   (scripts/sp_build_artikel.py). Isi artikel berbahasa Indonesia
   (bahasa pasar utama); kerangka halaman mengikuti bahasa antarmuka. */
$page = [
    'title' => t('blog.title') . ' — ' . $CFG['site_name'],
    'desc' => t('blog.sub'),
    'path' => '/artikel', 'nav' => '', 'body_class' => 'page-artikel',
];
layout_header($page);
?>
<?= page_hero(t('blog.kicker'), t('blog.title'), t('blog.sub'), true) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('blog.title'), '']]) ?>
  <?php
  /* v4.71.0: sumber artikel = data/artikel/*.json (dibangun builder mingguan) */
  $dir = SP_BASE_DIR . '/data/artikel';
  $arts = [];
  if (is_dir($dir)) {
      foreach (glob($dir . '/*.json') ?: [] as $f) {
          $j = json_decode((string)file_get_contents($f), true);
          if (is_array($j) && isset($j['slug'], $j['judul'])) $arts[] = $j;
      }
  }
  usort($arts, fn($a, $b) => strcmp($b['tgl'], $a['tgl']));
  if (!$arts): ?>
    <div class="reveal"><p class="m-note"><?= e(t('blog.empty')) ?></p></div>
  <?php endif; ?>
  <div class="grid cards" style="margin-top:22px">
    <?php foreach ($arts as $a): ?>
    <article class="num-card reveal">
      <div class="nc-top"><span class="op-chip"><?= e($a['tgl']) ?></span></div>
      <h3 style="margin:10px 0 8px;font-size:1.05rem"><a href="<?= e(url('/artikel/' . $a['slug'])) ?>" style="color:var(--ink);text-decoration:none"><?= e($a['judul']) ?></a></h3>
      <p class="m-note" style="font-size:.82rem"><?= e($a['ringkas']) ?></p>
      <div class="price-row" style="margin-top:auto">
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/artikel/' . $a['slug'])) ?>"><?= e(t('blog.read')) ?> →</a>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</div>
<?php layout_footer($page); ?>
