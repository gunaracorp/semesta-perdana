<?php
/* Halaman: Admin — Panel Kesehatan Data (Worklog 99 Hari 1, v4.1.0)
   Statistik sinkronisasi inventaris: total, umur data, per operator/status,
   rentang harga, berkas data, versi aplikasi. Tanpa data pribadi siapa pun. */
$page = [
    'title' => t('admin.title'), 'desc' => t('admin.sub'), 'path' => '/admin',
    'nav' => '', 'body_class' => 'page-admin',
];
layout_header($page);
$CFGg = $GLOBALS['CFG'];
$nums = sp_load_numbers();
$total = count($nums);
$prices = [];
$perOp = [];
$perSt = [];
foreach ($nums as $x) {
    $prices[] = $x['p'];
    $op = detect_operator($x['n']);
    $perOp[$op] = ($perOp[$op] ?? 0) + 1;
    $perSt[$x['s']] = ($perSt[$x['s']] ?? 0) + 1;
}
sort($prices);
$min = $total ? $prices[0] : 0;
$max = $total ? $prices[$total - 1] : 0;
$med = $total ? $prices[(int)floor(($total - 1) / 2)] : 0;
$mt = @filemtime(SP_BASE_DIR . '/data/numbers.csv');
$age = $mt ? max(0, (int)floor((time() - $mt) / 86400)) : null;
$fhist = SP_BASE_DIR . '/data/price-history.json';
$histOk = is_readable($fhist);
ksort($perOp);
?>
<?= page_hero(t('admin.kicker'), t('admin.title'), t('admin.sub'), true) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('admin.title'), '']]) ?>
  <div class="m-meta reveal">
    <div><?= e(t('admin.total')) ?><b><?= number_format($total, 0, ',', '.') ?></b></div>
    <div><?= e(t('admin.age')) ?><b><?= $age === null ? '—' : e((string)$age) . ' hari' ?></b></div>
    <div><?= e(t('admin.updated')) ?><b><?= $mt ? e(date('d-m-Y H:i', $mt)) : '—' ?></b></div>
    <div><?= e(t('admin.version')) ?><b>v<?= e($CFGg['app_version'] ?? '4.0.0') ?></b></div>
    <div><?= e(t('admin.range')) ?><b><?= $total ? e(fmt_idr($min)) . ' – ' . e(fmt_idr($max)) : '—' ?></b></div>
    <div>Median<b><?= $total ? e(fmt_idr($med)) : '—' ?></b></div>
    <div><?= e(t('admin.files')) ?> · numbers.csv<b><?= e(t('admin.ok')) ?></b></div>
    <div><?= e(t('admin.files')) ?> · price-history.json<b><?= $histOk ? e(t('admin.ok')) : e(t('admin.no')) ?></b></div>
  </div>
  <div class="reveal" style="margin-top:26px">
    <h4 style="font-size:.78rem;letter-spacing:2px;text-transform:uppercase;color:var(--gold);margin-bottom:12px"><?= e(t('admin.per_op')) ?></h4>
    <div class="cat-quick"><?php foreach ($perOp as $op => $c): ?>
      <span class="h-chip cur"><?= e($op) ?> · <?= (int)$c ?></span>
    <?php endforeach; ?></div>
  </div>
  <div class="reveal" style="margin-top:22px">
    <h4 style="font-size:.78rem;letter-spacing:2px;text-transform:uppercase;color:var(--gold);margin-bottom:12px"><?= e(t('admin.per_status')) ?></h4>
    <div class="cat-quick"><?php foreach ($perSt as $st => $c): ?>
      <span class="p-chip"><?= e($st) ?> · <?= (int)$c ?></span>
    <?php endforeach; ?></div>
  </div>
  <div class="reveal" style="margin-top:26px">
    <p class="m-note">Pipeline mingguan: scrape → gerbang integritas → finalisasi (validasi + dedup) → premium subset → monitoring. Data disegarkan otomatis oleh GitHub Actions; panel ini hanya membaca berkas data lokal.</p>
  </div>
</div>
<?php layout_footer($page); ?>
