<?php
/* Halaman: Cara Pembelian */
$page = [
    'title' => t('buy.title'), 'desc' => t('buy.sub'), 'path' => '/cara-pembelian',
    'nav' => 'buy', 'body_class' => 'page-buy',
];
layout_header($page);
$buy = tr('buy');
?>
<?= page_hero($buy['kicker'], $buy['title'], $buy['sub'], true) ?>
<div class="container article-wrap" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [$buy['crumb'], '']]) ?>

  <div class="article-body">
    <?php foreach ($buy['intro'] as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
  </div>

  <div class="steps"><?php foreach (tr('steps') as $i => $s): ?>
    <div class="step reveal"><div class="step-n">0<?= $i + 1 ?></div><h3><?= e($s['t']) ?></h3><p><?= e($s['d']) ?></p></div>
  <?php endforeach; ?></div>

  <div class="article-section">
    <h2><?= e($buy['s2_title']) ?></h2>
    <?php foreach ($buy['s2'] as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
  </div>

  <div class="article-section">
    <h2><?= e($buy['s3_title']) ?></h2>
    <?php foreach ($buy['s3'] as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
  </div>

  <?php /* v6.5.0: rekening resmi — satu sumber kebenaran dari config.php, anti-fraud */ ?>
  <?= sp_pay_block() ?>

  <div class="checklist">
    <div class="check-item"><span class="p-chip">✓</span><?= e(t('advs.1.t')) ?></div>
    <div class="check-item"><span class="p-chip">✓</span><?= e(t('faqs.3.q')) ?></div>
    <div class="check-item"><span class="p-chip">✓</span><?= e(t('steps.3.t')) ?></div>
  </div>

  <div class="load-wrap" style="margin-top:10px"><a class="btn btn-gold" href="<?= e(url('/katalog')) ?>"><?= e(t('nav.catalog')) ?> →</a></div>
  <?php /* v4.47.0 (Hari 47): kanal pembayaran QRIS resmi */ ?>
  <div class="load-wrap" style="margin-top:8px"><a class="link-btn" href="<?= e(url('/qris')) ?>">→ <?= e(t('qris.title')) ?></a></div>
</div>
<?= cta_box() ?>
<?php
$ld = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => t('nav.home'), 'item' => canonical_url('/')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => $buy['crumb'], 'item' => canonical_url('/cara-pembelian')],
]];
echo '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
layout_footer($page);
