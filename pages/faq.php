<?php
/* Halaman: FAQ */
$page = [
    'title' => t('home.faq_title'), 'desc' => t('home.faq_sub'), 'path' => '/faq',
    'nav' => 'faq', 'body_class' => 'page-faq',
];
layout_header($page);
?>
<?= page_hero(t('home.faq_kicker'), t('home.faq_title'), t('home.faq_sub'), true) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('home.faq_title'), '']]) ?>
  <div class="acc acc-page reveal"><?php foreach (tr('faqs') as $f): ?>
    <div class="acc-item">
      <h3 class="acc-h"><button class="acc-btn" type="button" aria-expanded="false"><span><?= e($f['q']) ?></span><span class="acc-x" aria-hidden="true"></span></button></h3>
      <div class="acc-body"><p><?= e($f['a']) ?></p></div>
    </div>
  <?php endforeach; ?></div>
  <div class="load-wrap"><a class="btn btn-gold" href="https://wa.me/<?= e($GLOBALS['CFG']['wa_admin']) ?>?text=<?= e(rawurlencode(str_replace(['{n}', '{p}'], ['…', '…'], t('number_page.wa_text')))) ?>" target="_blank" rel="noopener"><?= e(t('home.contact_wa')) ?></a></div>
</div>
<?php layout_footer($page); ?>
