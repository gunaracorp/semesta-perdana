<?php
/* Halaman: Sistem Warna PRISMA NUSA (/warna) — v9.0.0
   Mahakarya warna Semesta Perdana: seluruh token warna situs ditampilkan
   hidup dengan hex, kontras WCAG 2.1 yang DIHITUNG NYATA (sp_contrast),
   dan prinsip pakai. Transparansi penuh ala design system publik —
   pembeda industri: tidak ada pesaing nomor cantik yang membuka
   sistem warnanya seperti ini. Klik swatch = salin hex (main.js). */
$page = [
    'title' => t('warna.title') . ' — ' . $CFG['site_name'],
    'desc'  => t('warna.sub'),
    'path'  => '/warna', 'nav' => '', 'body_class' => 'page-warna',
];
layout_header($page);

$DARK_BG  = '#04060f'; $DARK_INK = '#f3efe3';
$LIGHT_BG = '#f4f1ea'; $LIGHT_INK = '#1a2237';
$BRAND = ['gold2' => '#f6df9e', 'gold' => '#e6c268', 'gold-deep' => '#b8912e'];
$OPS = [
    'TELKOMSEL' => ['#ff5c7a', '#a8233c'], 'XL' => ['#4d9fff', '#1a56a8'],
    'AXIS' => ['#c76bff', '#7a2fb0'], 'INDOSAT' => ['#ffc44d', '#8a6a00'],
    'TRI' => ['#3fd6c8', '#0a6e64'], 'SMARTFREN' => ['#ff9d5c', '#a04a18'],
    'LAINNYA' => ['#a8b4c4', '#47566a'],
];
$STATUS = [['ok', '#3fd69a', '#146a4b'], ['warn', '#f0b429', '#7a5400'], ['bad', '#e2606c', '#a8323e'], ['hide', '#8891a8', '#61687a']];

/* hitungan kategori dari inventaris NYATA (chip menampilkan jumlah) */
$catCounts = [];
foreach ($GLOBALS['INDEX'] as $x) {
    if ($x['s'] !== 'AVAILABLE') continue;
    foreach ($x['cats'] as $c) $catCounts[$c] = ($catCounts[$c] ?? 0) + 1;
}

/** kartu swatch: warna live + hex dark/light + kontras dihitung vs bg tema masing-masing
    v9.0.0 — bg/ink tema dikirim eksplisit (function scope, tanpa global) */
function warna_swatch($name, $code, $dark, $light, $dBg, $lBg, $count = null, $note = '') {
    $cD = sp_contrast($dark, $dBg);
    $cL = sp_contrast($light, $lBg);
    $wcD = $cD >= 4.5 ? 'AA' : ($cD >= 3 ? 'AA-B' : 'LOW');
    $wcL = $cL >= 4.5 ? 'AA' : ($cL >= 3 ? 'AA-B' : 'LOW');
    $h = '<div class="sw-card reveal" data-copy="' . e(strtoupper($dark)) . '" tabindex="0" role="button" aria-label="' . e($name . ' — salin hex ' . $dark) . '">'
        . '<div class="sw-view" style="background:linear-gradient(135deg,' . e($dark) . ',' . e($light) . ')"><span class="sw-sample" style="color:' . e($dark) . ';text-shadow:none">Aa 0812</span></div>'
        . '<div class="sw-body"><div class="sw-name">' . e($name) . ($code !== '' ? ' <span class="sw-code">' . e($code) . '</span>' : '') . '</div>'
        . '<div class="sw-hex"><span class="sw-hex-d" data-copy="' . e(strtoupper($dark)) . '">' . e($dark) . '</span><span class="sw-hex-l" data-copy="' . e(strtoupper($light)) . '">' . e($light) . '</span></div>'
        . '<div class="sw-wc">WCAG ' . e($wcD) . ' ' . number_format($cD, 1, ',', '.') . ':1 · terang ' . e($wcL) . ' ' . number_format($cL, 1, ',', '.') . ':1'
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
      $bgD = sp_contrast($DARK_INK, $DARK_BG); $bgL = sp_contrast($LIGHT_INK, $LIGHT_BG);
      echo '<div class="sw-card reveal"><div class="sw-view" style="background:linear-gradient(135deg,#04060f,#070b1a)"><span class="sw-sample" style="color:#f3efe3">Aa 0812</span></div><div class="sw-body"><div class="sw-name">' . e(t('warna.core_bg')) . ' <span class="sw-code">60%</span></div><div class="sw-hex"><span class="sw-hex-d">' . e($DARK_BG) . '</span><span class="sw-hex-l">' . e($LIGHT_BG) . '</span></div><div class="sw-wc">WCAG ink ' . number_format($bgD, 1, ',', '.') . ':1 · terang ' . number_format($bgL, 1, ',', '.') . ':1</div></div></div>';
      foreach ($BRAND as $k => $hex) {
        $nm = ['gold2' => t('warna.core_gold2'), 'gold' => t('warna.core_gold'), 'gold-deep' => t('warna.core_golddeep')][$k];
        $lb = ['gold2' => '#f6df9e', 'gold' => '#7a5f12', 'gold-deep' => '#5c4706'][$k];
        $cD = sp_contrast($hex, $DARK_BG); $cL = sp_contrast($lb, $LIGHT_BG);
        echo '<div class="sw-card reveal" data-copy="' . e(strtoupper($hex)) . '" tabindex="0" role="button"><div class="sw-view" style="background:linear-gradient(135deg,' . e($hex) . ',' . e($lb) . ')"><span class="sw-sample" style="color:' . e($k === 'gold2' ? '#120d04' : '#1a1408') . '">Aa 0812</span></div><div class="sw-body"><div class="sw-name">' . e($nm) . ' <span class="sw-code">30%</span></div><div class="sw-hex"><span class="sw-hex-d">' . e($hex) . '</span><span class="sw-hex-l">' . e($lb) . '</span></div><div class="sw-wc">WCAG ' . number_format($cD, 1, ',', '.') . ':1 · terang ' . number_format($cL, 1, ',', '.') . ':1</div></div></div>';
      }
      echo '<div class="sw-card reveal"><div class="sw-view" style="background:linear-gradient(135deg,#5ee7d0,#ff8fc0,#82d4ff)"><span class="sw-sample" style="color:#04060f">Prisma</span></div><div class="sw-body"><div class="sw-name">' . e(t('warna.core_accent')) . ' <span class="sw-code">10%</span></div><div class="sw-hex"><span class="sw-hex-d">31 token</span><span class="sw-hex-l">31 token</span></div><div class="sw-wc">' . e(t('warna.core_accent_s')) . '</div></div></div>';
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
      <?= warna_swatch(t('cats.' . $k), $m['code'], $m['c'], $m['cl'], $DARK_BG, $LIGHT_BG, $catCounts[$k] ?? 0) ?>
      <?php endforeach; ?>
    </div>
  </section>

  <?php /* ---- 3. SPEKTRUM OPERATOR ---- */ ?>
  <section class="sec" style="padding-block:26px 10px">
    <div class="sec-head reveal"><span class="sec-k"><?= e(t('warna.op_k')) ?></span>
      <h2 class="sec-t"><?= e(t('warna.op_t')) ?></h2>
      <p class="sec-s"><?= e(t('warna.op_s')) ?></p></div>
    <div class="grid cards">
      <?php foreach ($OPS as $op => [$d, $l]): ?>
      <?= warna_swatch($op, '', $d, $l, $DARK_BG, $LIGHT_BG) ?>
      <?php endforeach; ?>
    </div>
  </section>

  <?php /* ---- 4. WARNA STATUS ---- */ ?>
  <section class="sec" style="padding-block:26px 10px">
    <div class="sec-head reveal"><span class="sec-k"><?= e(t('warna.st_k')) ?></span>
      <h2 class="sec-t"><?= e(t('warna.st_t')) ?></h2></div>
    <div class="grid cards">
      <?php foreach ($STATUS as [$k, $d, $l]): $lbl = ['ok' => 'AVAILABLE', 'warn' => 'RESERVED', 'bad' => 'SOLD', 'hide' => 'HIDDEN'][$k]; ?>
      <?= warna_swatch(t('statuses.' . $lbl), '', $d, $l, $DARK_BG, $LIGHT_BG) ?>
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
