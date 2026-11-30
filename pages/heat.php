<?php
/* Halaman: Peta panas harga (/statistik-harga) — v4.25.0 Hari 25
   Statistik harga nyata (min/median/avg/max/jumlah) per kategori pola & operator,
   digambar sebagai bar CSS murni (skala akar untuk rentang harga yang lebar).
   v11.1.0 (P1-6): STATISTIK KELAS BISNIS — ringkasan pasar (total, tersedia,
   operator, harga rata-rata & median), sebaran rentang harga, dan pola
   terpopuler — SEMUA dihitung live dari dataset (R4, tanpa hardcode). */
$page = [
    'title' => t('heat.title'), 'desc' => t('heat.sub'),
    'path' => '/statistik-harga', 'nav' => '', 'body_class' => 'page-heat',
];
layout_header($page);
/* v5.1.0: satu pass tanpa menyalin baris (hemat memori untuk dataset 177 ribu —
   hanya harga (int) yang dikumpulkan per kategori/operator; render sama persis)
   v11.1.0: pass yang sama juga menghitung distribusi rentang + pola populer. */
$maxP = 0;
$byCat = [];
$byOp = [];
$bands = [];      /* v11.1.0: [index rentang] => jumlah tersedia */
$topPri = [];     /* v11.1.0: primary cat => jumlah tersedia */
$sumP = 0.0;
$nAvail = 0;
$priceRanges = price_ranges();
$nb = count($priceRanges);
foreach ($GLOBALS['INDEX'] as $x) {
    if ($x['s'] !== 'AVAILABLE') continue;
    $nAvail++;
    $p = (float)$x['p'];
    $sumP += $p;
    if ($p > $maxP) $maxP = $p;
    foreach ($x['cats'] as $k) $byCat[$k][] = $x['p'];
    $byOp[$x['op']][] = $x['p'];
    $pri = (string)$x['primary'];
    $topPri[$pri] = ($topPri[$pri] ?? 0) + 1;
    /* peta rentang harga — indeks band pertama yang memuat harga */
    for ($bi = 0; $bi < $nb; $bi++) {
        $r = $priceRanges[$bi];
        if (isset($r['min']) && $p < (float)$r['min']) continue;
        if (isset($r['max']) && $p > (float)$r['max']) continue;
        $bands[$bi] = ($bands[$bi] ?? 0) + 1;
        break;
    }
}
$opsCount = count($byOp);
$avgP = $nAvail > 0 ? $sumP / $nAvail : 0;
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
/* bar distribusi sederhana — lebar % dari kelompok terbesar */
$bandLabels = function ($r) {
    if (!isset($r['min'])) return t('price_range.below', ['v' => fmt_compact($r['max'])]);
    if (!isset($r['max'])) return t('price_range.above', ['v' => fmt_compact($r['min'])]);
    return t('price_range.between', ['a' => fmt_compact($r['min']), 'b' => fmt_compact($r['max'])]);
};
arsort($topPri);
$topPri = array_slice($topPri, 0, 10, true);
$maxBand = $bands ? max($bands) : 0;
$maxPri = $topPri ? max($topPri) : 0;
?>
<?= page_hero(t('heat.title'), t('heat.title'), t('heat.sub'), true) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('heat.title'), '']]) ?>

  <?php /* ---- v11.1.0: RINGKASAN PASAR ---- */ ?>
  <div class="versi-list reveal" style="margin-top:16px">
    <div style="padding:12px 14px"><span class="sec-k"><?= e(t('heatx.sum_k')) ?></span></div>
    <div class="heat-sum">
      <div class="hs-item"><div class="hs-n"><?= e(fmt_num(count($GLOBALS['INDEX']))) ?></div><div class="hs-l"><?= e(t('heatx.ktotal')) ?></div></div>
      <div class="hs-item"><div class="hs-n"><?= e(fmt_num($nAvail)) ?></div><div class="hs-l"><?= e(t('heatx.kavail')) ?></div></div>
      <div class="hs-item"><div class="hs-n"><?= e(fmt_num($opsCount)) ?></div><div class="hs-l"><?= e(t('heatx.kops')) ?></div></div>
      <div class="hs-item"><div class="hs-n"><?= e(fmt_idr((int)round($avgP))) ?></div><div class="hs-l"><?= e(t('heatx.kavgp')) ?></div></div>
    </div>
  </div>

  <?php /* ---- v11.1.0: SEBARAN RENTANG HARGA (nomor tersedia) ---- */ ?>
  <div class="versi-list reveal" style="margin-top:22px">
    <div style="padding:12px 14px"><span class="sec-k"><?= e(t('heatx.dist_t')) ?></span></div>
    <?php foreach ($priceRanges as $bi => $r): $c = $bands[$bi] ?? 0; ?>
    <div class="heat-row">
      <div class="heat-top"><span><?= e($bandLabels($r)) ?></span><b><?= e(fmt_num($c)) ?></b></div>
      <div class="heat-bar"><i style="width:<?= $maxBand > 0 ? max(2, (int)round(sqrt($c / $maxBand) * 100)) : 2 ?>%"></i></div>
    </div>
    <?php endforeach; ?>
  </div>

  <?php /* ---- v11.1.0: POLA TERPOPULER (kategori utama, top 10) ---- */ ?>
  <div class="versi-list reveal" style="margin-top:22px">
    <div style="padding:12px 14px"><span class="sec-k"><?= e(t('heatx.top_t')) ?></span></div>
    <?php foreach ($topPri as $pk => $pc): $pm = sp_cat_meta()[$pk] ?? null; ?>
    <div class="heat-row">
      <div class="heat-top"><span><?php if ($pm): ?><a class="link-btn" href="<?= e(url('/kategori/' . $pm['slug'])) ?>"><?= e(t('cats.' . $pk)) ?></a><?php else: ?><?= e($pk !== '' ? $pk : '—') ?><?php endif; ?></span><b><?= e(fmt_num($pc)) ?></b></div>
      <div class="heat-bar"><i style="width:<?= $maxPri > 0 ? max(2, (int)round(sqrt($pc / $maxPri) * 100)) : 2 ?>%"></i></div>
    </div>
    <?php endforeach; ?>
  </div>

  <?php /* ---- per kategori pola ---- */ ?>
  <div class="versi-list reveal" style="margin-top:22px">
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
