<?php
/* Halaman: Lencana kolektor (/lencana) — v4.76.0 Hari 76
   Gamifikasi dari wishlist pribadi (localStorage) — dihitung DI PERANGKAT,
   tak ada yang terkirim ke server. Bagikan = pilihan pengguna (opsional publik). */
$page = ['title' => t('bd.title') . ' — ' . $CFG['site_name'], 'desc' => t('bd.sub'), 'path' => '/lencana', 'nav' => '', 'body_class' => 'page-lencana'];
layout_header($page);
?>
<?= page_hero(t('bd.kicker'), t('bd.title'), t('bd.sub'), true) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('bd.title'), '']]) ?>
  <div class="reveal" style="max-width:760px;margin:20px auto 0">
    <div class="m-meta" id="bdSummary">
      <div><?= e(t('bd.favs')) ?><b id="bdCount">—</b></div>
      <div><?= e(t('bd.unlocked')) ?><b id="bdUnlocked">—</b></div>
      <div><?= e(t('bd.privacy_head')) ?><b><?= e(t('bd.device')) ?></b></div>
    </div>
    <div class="grid cards" id="bdGrid" style="margin-top:18px"></div>
    <div class="load-wrap" style="margin-top:18px">
      <button class="btn btn-gold" type="button" id="bdShare"><?= e(t('bd.share')) ?></button>
      <a class="btn btn-ghost" href="<?= e(url('/katalog')) ?>"><?= e(t('nav.catalog')) ?> →</a>
    </div>
    <p class="m-note" style="font-size:.75rem;margin-top:12px"><?= e(t('bd.privacy')) ?></p>
  </div>
</div>
<?php layout_footer($page); ?>
