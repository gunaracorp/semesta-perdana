<?php
/* Halaman: Sistem Warna PRISMA NUSA (/warna) — v10.0.0 "AMETHIS IMPERIUM"
   Mahakarya warna Semesta Perdana: seluruh token warna situs ditampilkan
   hidup dengan hex, kontras WCAG 2.1 yang DIHITUNG NYATA (sp_contrast),
   dan prinsip pakai. v9.1.0: SATU tema gelap kontras absolut — setiap
   teks diuji terhadap latar TUNGGAL (#04060f); teks terang hanya di
   latar gelap, teks gelap hanya di latar terang (tombol amethis).
   Transparansi penuh ala design system publik — klik swatch = salin hex. */
$page = [
    'title' => t('warna.title') . ' — ' . $CFG['site_name'],
    'desc'  => t('warna.sub'),
    'path'  => '/warna', 'nav' => '', 'body_class' => 'page-warna',
];
layout_header($page);

$DARK_BG  = '#0a0616'; $DARK_INK = '#f1edfa';
$BRAND = ['acc2' => '#e6d9ff', 'acc' => '#c39bff', 'acc-deep' => '#9b74ff'];
$OPS = [
    'TELKOMSEL' => '#ff5c7a', 'XL' => '#4d9fff', 'AXIS' => '#c76bff',
    'INDOSAT' => '#ffc44d', 'TRI' => '#3fd6c8', 'SMARTFREN' => '#ff9d5c',
    'LAINNYA' => '#a8b4c4',
];
$STATUS = [['ok', '#3fd69a'], ['warn', '#f0b429'], ['bad', '#e2606c'], ['hide', '#8891a8']];

/* hitungan kategori dari inventaris NYATA (chip menampilkan jumlah) */
$catCounts = [];
foreach ($GLOBALS['INDEX'] as $x) {
    if ($x['s'] !== 'AVAILABLE') continue;
    foreach ($x['cats'] as $c) $catCounts[$c] = ($catCounts[$c] ?? 0) + 1;
}

/** kartu swatch v9.1.0: warna live pada latar gelap TUNGGAL + kontras dihitung nyata */
function warna_swatch($name, $code, $hex, $count = null, $note = '') {
    $dBg = '#0a0616';
    $c = sp_contrast($hex, $dBg);
    $wc = $c >= 4.5 ? 'AA' : ($c >= 3 ? 'AA-B' : 'LOW');
    $onHex = sp_contrast('#0a0616', $hex) >= 4.5 ? '#0a0616' : '#1c1143';
    $h = '<div class="sw-card reveal" data-copy="' . e(strtoupper($hex)) . '" tabindex="0" role="button" aria-label="' . e($name . ' — salin hex ' . $hex) . '">'
        . '<div class="sw-view" style="background:' . e($hex) . '"><span class="sw-sample" style="color:' . e($onHex) . ';text-shadow:none">Aa 0812</span></div>'
        . '<div class="sw-body"><div class="sw-name">' . e($name) . ($code !== '' ? ' <span class="sw-code">' . e($code) . '</span>' : '') . '</div>'
        . '<div class="sw-hex"><span class="sw-hex-d" data-copy="' . e(strtoupper($hex)) . '">' . e($hex) . '</span></div>'
        . '<div class="sw-wc">WCAG ' . e($wc) . ' ' . number_format($c, 1, ',', '.') . ':1 · di latar ' . e($dBg)
        . ($count !== null ? ' · <b>' . e(fmt_num($count)) . '</b>' : '')
        . ($note !== '' ? '<br><span class="sw-note">' . e($note) . '</span>' : '') . '</div>'
        . '</div></div>';
    return $h;
}
echo page_hero(t('warna.kicker'), t('warna.title'), t('warna.sub'), true);
?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('warna.title'), '']]) ?>

  <?php /* ---- 1. INTI BRAND — emas imperial di atas kosmos ---- */ ?>
  <section class="sec" style="padding-block:34px 10px">
    <div class="sec-head reveal"><span class="sec-k"><?= e(t('warna.core_k')) ?></span>
      <h2 class="sec-t"><?= e(t('warna.core_t')) ?></h2>
      <p class="sec-s"><?= e(t('warna.core_s')) ?></p></div>
    <div class="grid cards">
      <?php
      $bgD = sp_contrast($DARK_INK, $DARK_BG);
      echo '<div class="sw-card reveal"><div class="sw-view" style="background:linear-gradient(135deg,#0a0616,#110a22)"><span class="sw-sample" style="color:#f1edfa">Aa 0812</span></div><div class="sw-body"><div class="sw-name">' . e(t('warna.core_bg')) . ' <span class="sw-code">60%</span></div><div class="sw-hex"><span class="sw-hex-d">' . e($DARK_BG) . '</span></div><div class="sw-wc">WCAG ink ' . number_format($bgD, 1, ',', '.') . ':1 · teks ink di latar kosmos</div></div></div>';
      foreach ($BRAND as $k => $hex) {
        $nm = ['acc2' => t('warna.core_gold2'), 'acc' => t('warna.core_gold'), 'acc-deep' => t('warna.core_golddeep')][$k];
        echo warna_swatch($nm, '30%', $hex);
      }
      echo '<div class="sw-card reveal"><div class="sw-view" style="background:linear-gradient(135deg,#5ee7d0,#ff8fc0,#82d4ff)"><span class="sw-sample" style="color:#04060f">Prisma</span></div><div class="sw-body"><div class="sw-name">' . e(t('warna.core_accent')) . ' <span class="sw-code">10%</span></div><div class="sw-hex"><span class="sw-hex-d">31 token</span></div><div class="sw-wc">' . e(t('warna.core_accent_s')) . '</div></div></div>';
      ?>
    </div>
  </section>

  <?php /* ---- 2. SPEKTRUM 31 KATEGORI — jantung kejelasan v9 ---- */ ?>
  <section class="sec" style="padding-block:26px 10px">
    <div class="sec-head reveal"><span class="sec-k"><?= e(t('warna.cat_k')) ?></span>
      <h2 class="sec-t"><?= e(t('warna.cat_t')) ?></h2>
      <p class="sec-s"><?= e(t('warna.cat_s')) ?></p></div>
    <div class="grid cards">
      <?php foreach (sp_cat_meta() as $k => $m): ?>
      <?= warna_swatch(t('cats.' . $k), $m['code'], $m['c'], $catCounts[$k] ?? 0) ?>
      <?php endforeach; ?>
    </div>
  </section>

  <?php /* ---- 3. SPEKTRUM OPERATOR ---- */ ?>
  <section class="sec" style="padding-block:26px 10px">
    <div class="sec-head reveal"><span class="sec-k"><?= e(t('warna.op_k')) ?></span>
      <h2 class="sec-t"><?= e(t('warna.op_t')) ?></h2>
      <p class="sec-s"><?= e(t('warna.op_s')) ?></p></div>
    <div class="grid cards">
      <?php foreach ($OPS as $op => $hex): ?>
      <?= warna_swatch($op, '', $hex) ?>
      <?php endforeach; ?>
    </div>
  </section>

  <?php /* ---- 4. WARNA STATUS ---- */ ?>
  <section class="sec" style="padding-block:26px 10px">
    <div class="sec-head reveal"><span class="sec-k"><?= e(t('warna.st_k')) ?></span>
      <h2 class="sec-t"><?= e(t('warna.st_t')) ?></h2></div>
    <div class="grid cards">
      <?php foreach ($STATUS as [$k, $hex]): $lbl = ['ok' => 'AVAILABLE', 'warn' => 'RESERVED', 'bad' => 'SOLD', 'hide' => 'HIDDEN'][$k]; ?>
      <?= warna_swatch(t('statuses.' . $lbl), '', $hex) ?>
      <?php endforeach; ?>
    </div>
  </section>

  <?php /* ---- 5. HUKUM PAKAI (60-30-10 + aksesibilitas) ---- */ ?>
  <section class="sec" style="padding-block:26px 10px">
    <div class="sec-head reveal"><span class="sec-k"><?= e(t('warna.rule_k')) ?></span>
      <h2 class="sec-t"><?= e(t('warna.rule_t')) ?></h2></div>
    <div class="prose reveal">
      <ul>
        <?php foreach (['rule1', 'rule2', 'rule3', 'rule4', 'rule5'] as $rk): if (tr('warna.' . $rk) === null) continue; ?>
        <li><?= e(t('warna.' . $rk)) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>

  <p class="m-note" style="margin:8px 0 30px"><?= e(t('warna.note')) ?></p>
</div>
<?php layout_footer($page); ?>
