<?php
/* Halaman: Cek Peruntukan (/peruntukan) — v8.0.0
   Fitur andalan industri nomor cantik: kecocokan numerologi nomor & tanggal lahir.
   Deterministik & transparan (rumus dijelaskan di halaman — bukan ramalan misterius);
   hasil selalu positif + rekomendasi 3 nomor NYATA dari katalog yang cocok.
   SEO: konten panjang id (pasar utama), FAQ JSON-LD, interlink ke /nomor/{id}. */
global $CFG;

$dob = isset($_GET['dob']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$_GET['dob']) ? (string)$_GET['dob'] : '';
$num = isset($_GET['num']) ? preg_replace('/\D/', '', (string)$_GET['num']) : '';
$done = ($dob !== '');
$ts = str_replace('-', '', $dob);

/* ---------- numerologi deterministik ---------- */
function sp_dsum($s) { $r = str_split($s); return array_sum(array_map('intval', $r)); }
function sp_reduce9($n) { $n = (int)$n; while ($n > 9) $n = sp_dsum((string)$n); return max(1, $n); }
$life = $done ? sp_reduce9(sp_dsum($ts)) : 0;                      /* life-path 1-9 */
$nDig = preg_replace('/\D/', '', $num);
$nMas = ($nDig !== '') ? sp_reduce9(sp_dsum($nDig)) : 0;           /* angka nomor 1-9 */
$match = ($done && $nMas > 0) ? 100 - abs($life - $nMas) * 8 : 0;  /* dasar kecocokan */
if ($match > 0) {
    /* bonus deterministik: digit hari lahir ada di nomor, angka 8 makmur, ekor kembar */
    if (strpos($nDig, (string)(int)substr($ts, 6, 2)) !== false) $match += 6;
    if (strpos($nDig, '8') !== false) $match += 4;
    $tail2 = substr($nDig, -2);
    if ($tail2 !== '' && strlen($nDig) >= 8 && $tail2[0] === $tail2[1]) $match += 3;
    $match = max(62, min(100, $match));
}
/* tiga aspek dari komposisi digit (transparan & stabil) */
$cnt = function ($digits) { $c = count_chars($digits, 1); return function ($set) use ($c) { $t = 0; foreach (str_split($set) as $ch) $t += $c[ord($ch)] ?? 0; return $t; }; };
if ($nDig !== '') {
    $cc = $cnt($nDig);
    $rez  = max(60, min(100, 70 + $cc('289') * 4 + (strpos($nDig, '88') !== false ? 8 : 0)));
    $kar  = max(60, min(100, 70 + $cc('148') * 4 + (strpos($nDig, '11') !== false ? 8 : 0)));
    $jod  = max(60, min(100, 70 + $cc('269') * 4 + ($nDig === strrev($nDig) ? 8 : 0)));
    $lvl = function ($v) { return $v >= 90 ? 'hi' : ($v >= 75 ? 'md' : 'lo'); };
    $aspek = [
        ['k' => 'rezeki', 'v' => $rez, 'l' => $lvl($rez)],
        ['k' => 'karier', 'v' => $kar, 'l' => $lvl($kar)],
        ['k' => 'jodoh',  'v' => $jod, 'l' => $lvl($jod)],
    ];
} else $aspek = [];

/* rekomendasi 3 nomor NYATA: mengandung digit life-path / angka nomor,
   skor tertinggi lalu termurah — real products, bukan lintasan kosong */
$recs = [];
if ($done) {
    $want = (string)$life;
    foreach ($GLOBALS['INDEX'] as $x) {
        if ($x['s'] !== 'AVAILABLE') continue;
        if ($want !== '' && strpos($x['n'], $want) === false) continue;
        $recs[] = $x;
    }
    usort($recs, function ($a, $b) { return sp_score($b['n']) <=> sp_score($a['n']) ?: $a['p'] <=> $b['p']; });
    $recs = array_slice($recs, 0, 3);
}

$page = [
    'title' => t('prt.title'),
    'desc'  => t('prt.desc'),
    'path'  => '/peruntukan',
    'nav'   => '',
    'body_class' => 'page-prt',
];
layout_header($page);
?>
<?= page_hero(t('prt.kicker'), t('prt.h1'), t('prt.sub'), false) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('prt.crumb'), '']]) ?>
  <div class="prt-grid">
    <div class="prt-form reveal">
      <form method="get" action="<?= e(url('/peruntukan')) ?>" class="prt-form-in">
        <div class="field"><label for="prtDob"><?= e(t('prt.dob')) ?></label>
          <input class="select" type="date" id="prtDob" name="dob" min="1940-01-01" max="<?= date('Y-m-d') ?>" required value="<?= e($dob) ?>"></div>
        <div class="field"><label for="prtNum"><?= e(t('prt.num')) ?></label>
          <input class="select" type="text" id="prtNum" name="num" inputmode="numeric" placeholder="0812-8888-…" value="<?= e($num) ?>" pattern="[0-9 \-]{8,16}" title="<?= e(t('prt.num_ph')) ?>"></div>
        <button class="btn btn-gold" type="submit">✨ <?= e(t('prt.btn')) ?></button>
        <p class="pb-sub" style="margin-top:10px"><?= e(t('prt.privacy')) ?></p>
      </form>
    </div>
    <div class="prt-result reveal" aria-live="polite">
    <?php if (!$done): ?>
      <div class="prt-empty"><div class="prt-empty-ico" aria-hidden="true">🔮</div><p><?= e(t('prt.empty')) ?></p></div>
    <?php else: ?>
      <?php $scoreLvl = $match >= 90 ? 'hi' : ($match >= 75 ? 'md' : 'lo'); ?>
      <div class="prt-score prt-<?= $scoreLvl ?>">
        <div class="prt-ring"><span><?= $match ?></span><small>/100</small></div>
        <div class="prt-headline">
          <div class="prt-verdict"><?= e(t('prt.v_' . $scoreLvl)) ?></div>
          <div class="prt-life"><?= e(t('prt.life', ['l' => $life, 'm' => $nMas])) ?></div>
        </div>
      </div>
      <div class="prt-aspek">
        <?php foreach ($aspek as $a): ?>
        <div class="prt-aspek-row">
          <div class="pa-name"><?= e(t('prt.' . $a['k'])) ?><span class="pa-val"><?= (int)$a['v'] ?></span></div>
          <div class="pa-bar"><span style="width:<?= (int)$a['v'] ?>%"></span></div>
          <div class="pa-txt"><?= e(t('prt.' . $a['k'] . '_' . $a['l'])) ?></div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php if ($recs): ?>
      <div class="prt-rec">
        <div class="pb-title" style="margin-top:6px"><?= e(t('prt.rec')) ?></div>
        <div class="prt-rec-grid">
          <?php foreach ($recs as $r): ?>
          <a class="prt-rec-card" href="<?= e(url($r['path'])) ?>">
            <span class="rr-num"><?= e(fnum($r['n'])) ?></span>
            <span class="rr-meta"><?= e(fmt_idr(sp_display_price($r))) ?> · <?= e(t('score.lbl')) ?> <?= sp_score($r['n']) ?></span>
          </a>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
      <a class="btn btn-ghost btn-sm" href="https://wa.me/<?= e($CFG['wa_admin']) ?>?text=<?= e(rawurlencode(t('prt.wa', ['d' => $dob, 'n' => $nDig !== '' ? fnum($nDig) : '—', 's' => $match]))) ?>" target="_blank" rel="noopener"><?= e(t('prt.share')) ?></a>
      <details class="prt-how"><summary><?= e(t('prt.how')) ?></summary>
        <div class="prt-how-body"><?= t('prt.how_body') /* diizinkan: konten terkendali dari lang file (HTML aman) */ ?></div>
      </details>
    <?php endif; ?>
    </div>
  </div>

  <?php /* SEO: konten edukasi panjang — keyword "cek peruntukan nomor cantik" */ ?>
  <section class="sec" style="padding-top:34px">
    <div class="sec-head reveal"><span class="sec-k"><?= e(t('prt.kicker')) ?></span></div>
    <?php if (!in_array($GLOBALS['LNG']['code'] ?? 'id', ['id', 'en'], true) && !empty(t('prt.content_note'))): ?>
    <p class="pb-sub reveal"><?= e(t('prt.content_note')) ?></p>
    <?php endif; ?>
    <div class="prt-prose reveal">
      <h2><?= e(t('prt.seo_h2a')) ?></h2>
      <p><?= t('prt.seo_pa') ?></p>
      <h2><?= e(t('prt.seo_h2b')) ?></h2>
      <p><?= t('prt.seo_pb') ?></p>
      <ul>
        <li><b>2, 8, 9</b> — <?= e(t('prt.set_rez')) ?></li>
        <li><b>1, 4, 8</b> — <?= e(t('prt.set_kar')) ?></li>
        <li><b>2, 6, 9</b> — <?= e(t('prt.set_jod')) ?></li>
      </ul>
      <p><?= t('prt.seo_pc') ?></p>
    </div>
  </section>
</div>
<?php
$ld = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => t('nav.home'), 'item' => canonical_url('/')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => t('prt.crumb'), 'item' => canonical_url('/peruntukan')],
]];
echo '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
$faqLd = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => [
    ['@type' => 'Question', 'name' => t('prt.q1'), 'acceptedAnswer' => ['@type' => 'Answer', 'name' => t('prt.a1')]],
    ['@type' => 'Question', 'name' => t('prt.q2'), 'acceptedAnswer' => ['@type' => 'Answer', 'name' => t('prt.a2')]],
]];
echo '<script type="application/ld+json">' . json_encode($faqLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
layout_footer($page);
