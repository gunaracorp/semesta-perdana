<?php
/* Halaman: Peta panas harga (/statistik-harga) — v4.25.0 Hari 25
   Statistik harga nyata (min/median/avg/max/jumlah) per kategori pola & operator,
   digambar sebagai bar CSS murni (skala akar untuk rentang harga yang lebar). */
$page = [
    'title' => t('heat.title'), 'desc' => t('heat.sub'),
    'path' => '/statistik-harga', 'nav' => '', 'body_class' => 'page-heat',
];
layout_header($page);
/* v5.1.0: satu pass tanpa menyalin baris (hemat memori untuk dataset 177 ribu —
   hanya harga (int) yang dikumpulkan per kategori/operator; render sama persis) */
$maxP = 0;
$byCat = [];
$byOp = [];
foreach ($GLOBALS['INDEX'] as $x) {
    if ($x['s'] !== 'AVAILABLE') continue;
    if ($x['p'] > $maxP) $maxP = $x['p'];
    foreach ($x['cats'] as $k) $byCat[$k][] = $x['p'];
    $byOp[$x['op']][] = $x['p'];
}
/* statistik satu kelompok harga */
$stats = function (array $ps) {
    if (!$ps) return null;
    sort($ps);
    $n = count($ps);
    $med = $n % 2 ? $ps[intdiv($n, 2)] : ($ps[intdiv($n, 2) - 1] + $ps[intdiv($n, 2)]) / 2;
    return ['min' => $ps[0], 'max' => $ps[$n - 1], 'med' => $med, 'avg' => array_sum($ps) / $n, 'n' => $n];
};
$w = function ($p) use ($maxP) { return $maxP > 0 ? max(2, (int)round(sqrt($p / $maxP) * 100)) : 2; };
$heatRow = function ($label, $s) use ($w) {
    ?>
  <div class="heat-row">
    <div class="heat-top"><span><?= e($label) ?></span><b><?= e(fmt_idr($s['min'])) ?> – <?= e(fmt_idr($s['max'])) ?></b></div>
    <div class="heat-bar"><i style="width:<?= $w($s['max']) ?>%"></i><i class="med" style="left:<?= min(98, $w($s['med'])) ?>%"></i></div>
    <div class="heat-meta">
      <span><?= e(t('heat.kmin')) ?>: <?= e(fmt_idr($s['min'])) ?></span>
      <span><?= e(t('heat.kmed')) ?>: <?= e(fmt_idr($s['med'])) ?></span>
      <span><?= e(t('heat.kavg')) ?>: <?= e(fmt_idr($s['avg'])) ?></span>
      <span><?= e(t('heat.kmax')) ?>: <?= e(fmt_idr($s['max'])) ?></span>
      <span><?= e(t('heat.knum')) ?>: <?= e(fmt_num($s['n'])) ?></span>
    </div>
  </div>
<?php
};
?>
<?= page_hero(t('heat.title'), t('heat.title'), t('heat.sub'), true) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('heat.title'), '']]) ?>

  <?php /* ---- per kategori pola ---- */ ?>
  <div class="versi-list reveal" style="margin-top:16px">
    <div style="padding:12px 14px"><span class="sec-k"><?= e(t('heat.cat_title')) ?></span></div>
    <?php foreach (sp_cat_meta() as $k => $m): $s = $stats($byCat[$k] ?? []); if ($s) $heatRow(t('cats.' . $k), $s); endforeach; ?>
  </div>

  <?php /* ---- per operator ---- */ ?>
  <div class="versi-list reveal" style="margin-top:22px">
    <div style="padding:12px 14px"><span class="sec-k"><?= e(t('heat.op_title')) ?></span></div>
    <?php foreach (array_keys(sp_op_meta()) as $op): $s = $stats($byOp[$op] ?? []); if ($s) $heatRow($op, $s); endforeach; ?>
  </div>

  <p class="m-note" style="margin-top:20px"><?= e(t('heat.note')) ?></p>
</div>
<?php layout_footer($page); ?>
