<?php
/* Halaman: Perizinan (/izin) — v4.32.0 Hari 32
   Dokumen perizinan PT + verifikasi silang pusatperizinan.com.
   Prinsip jujur: nomor dokumen tidak ditampilkan sebelum resmi terbit. */
$I = tr('izin');
$page = [
    'title' => $I['kicker'], 'desc' => $I['sub'],
    'path' => '/izin', 'nav' => '', 'body_class' => 'page-izin',
];
layout_header($page);
?>
<?= page_hero($I['kicker'], $I['kicker'], $I['sub'], true) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('nav.about'), '/tentang'], [$I['kicker'], '']]) ?>

  <div class="st-rows reveal">
    <?php foreach ([
        ['NIB (Oss)', 'izin.pending'],
        ['Pengesahan badan hukum PT (Kemenkumham)', 'izin.pending'],
        ['NPWP korporasi', 'izin.pending'],
        ['Surat keterangan domisili — Tasikmalaya', 'izin.pending'],
    ] as [$doc, $stKey]): ?>
    <div class="st-row">
      <span class="st-comp"><?= e($doc) ?></span>
      <span class="st-val"><?= e(t($stKey)) ?></span>
      <span class="st-ok"><?= e(t('izin.val_row')) ?></span>
    </div>
    <?php endforeach; ?>
  </div>

  <div class="izin-warn"><?= e($I['note']) ?></div>

  <div class="load-wrap" style="margin-top:18px">
    <a class="btn btn-gold" href="https://pusatperizinan.com" target="_blank" rel="noopener"><?= e($I['verif']) ?></a>
  </div>

  <div class="article-section" style="margin-top:26px">
    <h2><?= e(t('izin.kicker')) ?></h2>
    <div class="pt-rows"><?php foreach (sp_company_content()[0]['rows'] as [$k, $v]): ?>
      <div class="pt-row"><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div>
    <?php endforeach; ?></div>
  </div>
</div>
<?php layout_footer($page); ?>
