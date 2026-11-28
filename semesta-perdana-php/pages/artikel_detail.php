<?php
/* Halaman: Detail artikel (/artikel/{slug}) — v4.71.0 Hari 71
   Konten dari data/artikel/{slug}.json — dibangun dari data katalog nyata. */
$slug = $m[1] ?? '';
$f = SP_BASE_DIR . '/data/artikel/' . preg_replace('/[^a-z0-9-]/', '', $slug) . '.json';
$a = is_file($f) ? json_decode((string)file_get_contents($f), true) : null;
if (!$a) { http_response_code(404); require SP_BASE_DIR . '/pages/404.php'; return; }
$page = [
    'title' => $a['judul'] . ' — ' . $CFG['site_name'],
    'desc' => $a['ringkas'],
    'path' => '/artikel/' . $a['slug'], 'nav' => '', 'body_class' => 'page-artikel',
    'og_image' => '/assets/og/og-artikel.png',
];
layout_header($page);
?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('blog.title'), '/artikel'], [$a['tgl'], '']]) ?>
  <article class="reveal" style="max-width:760px;margin:18px auto 0">
    <span class="op-chip"><?= e($a['tgl']) ?></span>
    <h1 style="margin:12px 0 10px"><?= e($a['judul']) ?></h1>
    <p class="m-note"><?= e($a['ringkas']) ?></p>
    <?php foreach ($a['paragraf'] as $p): ?>
    <p style="margin-top:12px;line-height:1.75"><?= nl2br(e($p)) ?></p>
    <?php endforeach; ?>
    <?php if (!empty($a['kata_kunci'])): ?>
    <div style="margin-top:16px;display:flex;gap:6px;flex-wrap:wrap">
      <?php foreach ($a['kata_kunci'] as $kw): ?><span class="p-chip"><?= e($kw) ?></span><?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="price-row" style="margin-top:18px">
      <a class="btn btn-gold" href="<?= e(url('/katalog')) ?>"><?= e(t('nav.catalog')) ?> →</a>
      <a class="btn btn-ghost" href="<?= e(url('/artikel')) ?>">← <?= e(t('blog.title')) ?></a>
    </div>
  </article>
</div>
<?php /* v4.71.0: JSON-LD Article — SEO blog otomatis */
$artLd = ['@context' => 'https://schema.org', '@type' => 'Article',
    'headline' => $a['judul'], 'datePublished' => str_replace('-', '', $a['tgl']),
    'inLanguage' => 'id', 'author' => ['@type' => 'Organization', 'name' => $CFG['site_name']],
    'publisher' => ['@type' => 'Organization', 'name' => $CFG['site_name'], 'url' => SP_CANONICAL . '/'],
    'description' => $a['ringkas'], 'keywords' => implode(', ', $a['kata_kunci'] ?? [])];
echo '<script type="application/ld+json">' . json_encode($artLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
layout_footer($page); ?>
