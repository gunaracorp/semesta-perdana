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
</div></section>
<?php layout_footer($page); ?>
