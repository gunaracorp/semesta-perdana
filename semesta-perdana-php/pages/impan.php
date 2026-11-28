<?php
/* Halaman: Deteksi nomor impan (/impan) — v4.24.0 Hari 24
   Pengunjung mengetik nomor sendiri → pola dibaca mesin pola yang sama
   dengan katalog, lalu dicarikan nomor serupa yang benar-benar dijual.
   Nomor pengunjung tidak disimpan di mana pun (GET sesaat, tanpa log aplikasi). */
$n = isset($_GET['n']) ? preg_replace('/\D/', '', (string)$_GET['n']) : '';
$valid = $n !== '' && strlen($n) >= 8 && strlen($n) <= 13 && $n[0] === '0';
$a = null; $sim = []; $myOp = '';
if ($valid) {
    $a = analyze_number($n);
    $myOp = detect_operator($n);
    /* skor kemiripan: kategori sama ×2, digit kembar sama, ekor sama, operator sama */
    $cand = [];
    foreach ($GLOBALS['INDEX'] as $v) {
        if ($v['s'] !== 'AVAILABLE') continue;
        $score = count(array_intersect($a['cats'], $v['cats'])) * 2;
        if ($a['run']['len'] >= 2 && $a['run']['d'] === $v['a']['run']['d']) $score++;
        if ($a['ekor'] && $a['ekor'] === $v['a']['ekor']) $score++;
        if ($myOp === $v['op']) $score++;
        if ($score > 0) $cand[] = ['v' => $v, 'sc' => $score];
    }
    usort($cand, function ($x, $y) {
        return ($y['sc'] <=> $x['sc']) ?: ($x['v']['p'] <=> $y['v']['p']);
    });
    foreach (array_slice($cand, 0, 4) as $c) $sim[] = $c['v'];
}
$page = [
    'title' => t('imp.title'), 'desc' => t('imp.sub'),
    'path' => '/impan', 'nav' => '', 'body_class' => 'page-impan', 'noindex' => true,
];
layout_header($page);
?>
<?= page_hero(t('imp.title'), t('imp.title'), t('imp.sub'), true) ?>
<div class="container" style="padding-top:6px">
  <form class="filters reveal" method="get" action="<?= e(url('/impan')) ?>">
    <div class="search-row">
      <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
      <input type="search" name="n" inputmode="numeric" pattern="\d*" value="<?= e($n) ?>" placeholder="<?= e(t('imp.ph')) ?>" aria-label="<?= e(t('imp.ph')) ?>" autocomplete="off">
    </div>
    <div class="filter-submit"><button class="btn btn-gold" type="submit"><?= e(t('imp.btn')) ?></button></div>
  </form>

  <?php if ($n !== '' && !$valid): ?>
  <div class="empty"><h3><?= e(t('imp.title')) ?></h3><p><?= e(t('imp.ph')) ?></p></div>
  <?php elseif ($valid && $a): ?>
  <div class="cat-quick" style="margin-top:18px">
    <span class="own-label"><?= e(t('imp.found')) ?></span>
    <?php $lbl = chip_labels(['a' => $a]);
    if (!$lbl): ?><span class="h-chip"><?= e(t('imp.none')) ?></span><?php endif;
    foreach ($lbl as $c): ?><span class="h-chip cur"><?= e($c) ?></span><?php endforeach; ?>
  </div>
  <p class="m-note" style="margin-top:8px"><?= e(t('imp.note')) ?></p>
  <?php if ($sim): ?>
  <div class="results-head" style="margin-top:22px"><p><?= e(t('imp.similar')) ?></p></div>
  <div class="grid"><?php foreach ($sim as $v) echo card_html($v); ?></div>
  <?php endif; ?>
  <?php endif; ?>
</div>
<?php layout_footer($page); ?>
