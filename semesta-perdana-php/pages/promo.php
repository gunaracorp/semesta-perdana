<?php
/* Halaman: Promo / Kupon (/promo) — v4.52.0 Hari 52
   Semua kupon aktif ditampilkan terbuka — tanpa promo tersembunyi. */
$P = tr('promo');
$page = [
    'title' => $P['title'], 'desc' => $P['sub'],
    'path' => '/promo', 'nav' => '', 'body_class' => 'page-promo',
];
layout_header($page);
$kupon = sp_coupons_active();
?>
<?= page_hero($P['kicker'], $P['title'], $P['sub'], true) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [$P['title'], '']]) ?>
  <?php if (!$kupon): ?>
    <p class="m-note"><?= e($P['empty']) ?></p>
  <?php else: ?>
  <div class="st-rows reveal">
    <?php foreach ($kupon as $c): ?>
    <div class="st-row">
      <span class="st-comp"><?= e($c['code']) ?> · <?= e($c['note'] ?? '') ?></span>
      <span class="st-val">−<?= (int)$c['pct'] ?>% · min <?= e(fmt_idr($c['min'])) ?></span>
      <span class="st-ok"><?= e($P['until']) ?> <?= e(fdate(strtotime($c['until']))) ?></span>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <p class="m-note"><?= e($P['how']) ?></p>
  <?= /* v4.74.0 (Hari 74): bagikan promo dgn kampanye */
      sp_share_html(canonical_url('/promo'), t('share.promo')) ?>
</div>
<?php layout_footer($page); ?>
