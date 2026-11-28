<?php
/* Halaman: Cara Bayar QRIS (/qris) — v4.47.0 Hari 47
   Pembayaran QRIS statis (dinamis menyusul). Gambar QR adalah PLACEHOLDER
   jujur — diganti dengan QRIS merchant asli (assets/img/qris.png). */
$Q = tr('qris');
$page = [
    'title' => $Q['title'], 'desc' => $Q['sub'],
    'path' => '/qris', 'nav' => '', 'body_class' => 'page-qris',
];
layout_header($page);
?>
<?= page_hero($Q['kicker'], $Q['title'], $Q['sub'], true) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('nav.buy'), '/cara-pembelian'], [$Q['title'], '']]) ?>

  <div class="qris-wrap reveal">
    <img src="<?= e(url('/assets/img/qris.png')) ?>" alt="QRIS <?= e($CFG['site_name']) ?> — placeholder, diganti QR merchant resmi" width="320" height="320" loading="lazy" style="max-width:100%;height:auto;border-radius:18px;border:1px solid var(--line)">
    <div class="article-body" style="margin-top:18px">
      <?php foreach ($Q['steps'] as $i => $s): ?><p><b><?= e($i + 1) ?>.</b> <?= e($s) ?></p><?php endforeach; ?>
    </div>
    <p class="m-note"><?= e($Q['note']) ?></p>
    <div class="load-wrap">
      <a class="btn btn-gold" href="https://wa.me/<?= e($CFG['wa_admin']) ?>?text=<?= e(rawurlencode(str_replace(['{n}', '{p}'], ['…', '…'], t('number_page.wa_text')))) ?>" target="_blank" rel="noopener"><?= e($Q['confirm']) ?></a>
    </div>
  </div>
</div>
<?php layout_footer($page); ?>
