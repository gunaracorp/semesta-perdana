<?php
/* Halaman: Indeks artikel */
$meta = sp_article_meta();
$artsList = tr('articles');
$page = [
    'title' => t('articles_page.title'), 'desc' => t('articles_page.sub'),
    'path' => '/artikel', 'nav' => 'articles', 'body_class' => 'page-articles',
    'og_image' => '/assets/og/og-artikel.png', /* v4.73.0 */
];
layout_header($page);
?>
<?= page_hero(t('articles_page.kicker'), t('articles_page.title'), t('articles_page.sub'), true) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('articles_page.crumb'), '']]) ?>
  <div class="art-grid art-grid-page">
    <?php $autoAll = sp_article_auto(); /* v4.71.0: artikel otomatis ikut terdaftar */
    foreach ($meta as $slug => $ts): $art = $artsList[$slug] ?? ($autoAll[$slug] ?? null); if (!$art) continue; ?>
    <a class="art-card reveal" href="<?= e(url('/artikel/' . $slug)) ?>">
      <span class="art-tag"><?= e(fdate($ts)) ?></span>
      <h3><?= e($art['title']) ?></h3>
      <p><?= e($art['excerpt']) ?></p>
      <span class="art-more"><?= e(t('card.detail')) ?> →</span>
    </a>
    <?php endforeach; ?>
  </div>
</div>
<?php layout_footer($page); ?>
