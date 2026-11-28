<?php
/* Halaman: Artikel tunggal (/artikel/{slug}) */
global $CFG;
$slug = $matches[1];
$meta = sp_article_meta();
$artsList = tr('articles');
$autoArt = sp_article_auto($slug); /* v4.71.0: artikel otomatis dari data */
if (!isset($meta[$slug]) || (!isset($artsList[$slug]) && !$autoArt)) { http_response_code(404); require SP_BASE_DIR . '/pages/404.php'; return; }
$art = $artsList[$slug] ?? $autoArt;
$ts = $meta[$slug];
$page = [
    'title' => $art['title'],
    'desc'  => mb_substr($art['excerpt'], 0, 155),
    'path'  => '/artikel/' . $slug,
    'nav'   => 'articles',
    'body_class' => 'page-article',
    'og_image' => '/assets/og/og-artikel.png', /* v4.73.0 (Hari 73) */
];
layout_header($page);
$other = [];
foreach ($meta as $s2 => $ts2) { if ($s2 !== $slug && isset($artsList[$s2])) $other[$s2] = $artsList[$s2]; }
?>
<section class="page-hero page-hero-slim"><div class="container">
  <?= crumb_html([[t('nav.home'), '/'], [t('articles_page.crumb'), '/artikel'], [$art['title'], '']]) ?>
  <span class="art-tag"><?= e(fdate($ts)) ?></span>
  <h1 class="sec-title"><?= e($art['title']) ?></h1>
  <p class="sec-sub"><?= e($art['excerpt']) ?></p>
</div></section>
<div class="container article-wrap" style="padding-top:10px">
  <div class="article-body reveal">
    <?php foreach ($art['body'] as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
  </div>
  <div class="load-wrap" style="margin-top:8px"><a class="btn btn-ghost" href="<?= e(url('/katalog')) ?>"><?= e(t('nav.catalog')) ?> →</a></div>

  <div class="article-section">
    <h2><?= e(t('home.art_title')) ?></h2>
    <div class="art-grid" style="margin-top:16px">
      <?php foreach ($other as $s2 => $a2): ?>
      <a class="art-card" href="<?= e(url('/artikel/' . $s2)) ?>">
        <span class="art-tag"><?= e(fdate($meta[$s2])) ?></span>
        <h3><?= e($a2['title']) ?></h3>
        <p><?= e($a2['excerpt']) ?></p>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?= cta_box() ?>
<?php
$ld = [
    ['@context' => 'https://schema.org', '@type' => 'Article',
        'headline' => $art['title'], 'description' => $art['excerpt'],
        'datePublished' => date('Y-m-d', $ts), 'dateModified' => date('Y-m-d', $ts),
        'inLanguage' => $LNG['code'],
        'author' => ['@type' => 'Organization', 'name' => $CFG['site_name']],
        'publisher' => ['@type' => 'Organization', 'name' => $CFG['site_name'], 'url' => SP_CANONICAL . '/'],
        'mainEntityOfPage' => canonical_url('/artikel/' . $slug)],
    ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => t('nav.home'), 'item' => canonical_url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => t('articles_page.crumb'), 'item' => canonical_url('/artikel')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $art['title'], 'item' => canonical_url('/artikel/' . $slug)]],
    ],
];
echo '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
layout_footer($page);
