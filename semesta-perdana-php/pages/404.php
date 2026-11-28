<?php
/* Halaman: 404 */
$page = [
    'title' => t('notfound.title'), 'desc' => t('notfound.sub'),
    'path' => '', 'nav' => '', 'body_class' => 'page-404', 'noindex' => true,
];
layout_header($page);
?>
<section class="page-hero" style="min-height:46vh"><div class="container" style="text-align:center">
  <div class="nf-code">404</div>
  <h1 class="sec-title"><?= e(t('notfound.title')) ?></h1>
  <p class="sec-sub" style="max-width:480px;margin-inline:auto"><?= e(t('notfound.sub')) ?></p>
  <div class="contact-actions" style="margin-top:22px">
    <a class="btn btn-gold" href="<?= e(url('/')) ?>"><?= e(t('notfound.cta')) ?></a>
    <a class="btn btn-ghost" href="<?= e(url('/katalog')) ?>"><?= e(t('nav.catalog')) ?></a>
  </div>
  <?php /* v4.6.0 (Hari 6): saran pencarian populer */ ?>
  <div class="nf-saran" style="margin-top:26px">
    <p class="own-label" style="margin-bottom:10px"><?= e(t('saran_404')) ?></p>
    <div class="cat-quick" style="justify-content:center">
      <?php foreach (array_slice($GLOBALS['CATS'], 0, 5) as $key => $m): ?>
      <a class="h-chip" href="<?= e(url('/kategori/' . $m['slug'])) ?>"><?= e(t('cats.' . $key)) ?></a>
      <?php endforeach; ?>
      <?php foreach (array_slice($GLOBALS['OPS'], 0, 6, true) as $op => $m): ?>
      <a class="h-chip" href="<?= e(url('/operator/' . $m['slug'])) ?>"><?= e($op) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
</div></section>
<?php layout_footer($page); ?>
