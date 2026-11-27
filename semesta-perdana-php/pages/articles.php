<?php
/* Halaman: Indeks artikel */
$meta = sp_article_meta();
$artsList = tr('articles');
$page = [
    'title' => t('articles_page.title'), 'desc' => t('articles_page.sub'),
    'path' => '/artikel', 'nav' => 'articles', 'body_class' => 'page-articles',
];
layout_header($page);
?>
<?= page_hero(t('articles_page.kicker'), t('articles_page.title'), t('articles_page.sub'), true) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('articles_page.crumb'), '']]) ?>
  <div class="art-grid art-grid-page">
    <?php foreach ($meta as $slug => $ts): $art = isset($artsList[$slug]) ? $artsList[$slug] : null; if (!$art) continue; ?>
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
