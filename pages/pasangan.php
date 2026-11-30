<?php
/* Halaman: NOMOR PASANGAN {n}-digit — v11.1.0
   Paritas menu "Nomor Pasangan 4–8 digit" situs induk basmallahperdana.com.
   Bucket EKSAK dari kekuatan pasangan (sp_pasangan_strength — helpers.php):
   run digit sama berjalan (run_len tersimpan skema v9), blok ekor berulang
   (ABCD ABCD), atau blok sama berulang di mana pun ((\d{k})\1, k=5..8).
   Semua angka dihitung dari dataset (R4) — tanpa satu pun hardcode. */

$spN = isset($matches[1]) ? (int)$matches[1] : 4;
if ($spN < 4 || $spN > 8) { http_response_code(404); require SP_BASE_DIR . '/pages/404.php'; return; }

/* cache statis — pola persis katalog: GET saja, tanpa ?ref=, invalidasi otomatis */
$spCacheOn = (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') && !isset($_GET['ref']);
$spCacheKey = '';
if ($spCacheOn) {
    $spUri = (string)($_SERVER['REQUEST_URI'] ?? '/pasangan/' . $spN . '-digit');
    $spUri = preg_replace('/([?&])ref=[^&]*/', '$1', $spUri);
    $spCacheKey = 'psg-' . $spN . '-' . sha1($spUri . '|' . ($GLOBALS['LNG']['code'] ?? 'id') . '|' . sp_cache_bust());
    $spHit = sp_cache_get($spCacheKey);
    if ($spHit !== null) { echo $spHit; return; }
    ob_start();
}

global $CFG;
$sort = isset($_GET['sort']) ? (string)$_GET['sort'] : 'desc';
if (!in_array($sort, ['new', 'asc', 'desc', 'score'], true)) $sort = 'desc';
$pageno = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

/* SATU pass dataset: bucket eksak tingkat 4–8 (hitung semua utk chip tab) */
$buckets = [4 => [], 5 => [], 6 => [], 7 => [], 8 => []];
foreach ($GLOBALS['INDEX'] as $spX) {
    $spStg = sp_pasangan_strength($spX);
    if ($spStg >= 4) $buckets[$spStg][] = $spX;
}
$list = $buckets[$spN];

/* sortir — skor praterhitung sekali per nomor (bukan per pembanding) */
if ($sort === 'desc') usort($list, function ($a, $b) { return $b['p'] <=> $a['p']; });
elseif ($sort === 'asc') usort($list, function ($a, $b) { return $a['p'] <=> $b['p']; });
elseif ($sort === 'new') usort($list, function ($a, $b) { return $b['added'] <=> $a['added']; });
elseif ($sort === 'score') {
    $spScored = array_map(function ($x) { return [$x, sp_score($x['n'])]; }, $list);
    usort($spScored, function ($a, $b) { return $b[1] <=> $a[1]; });
    $list = array_map(function ($r) { return $r[0]; }, $spScored);
}

$total = count($list);
$perPage = (int)$CFG['per_page'];
$pages = max(1, (int)ceil($total / $perPage));
$pageno = min($pageno, $pages);
$shown = array_slice($list, ($pageno - 1) * $perPage, $perPage);
$basePath = '/pasangan/' . $spN . '-digit';

$page = [
    'title' => t('psg.n_tpl', ['n' => fmt_num($spN)]),
    'desc'  => t('psg.sub', ['n' => fmt_num($spN)]),
    'path'  => $basePath,
    'nav'   => 'pasangan',
    'psg_level' => $spN, /* v11.1.0: tandai submenu header level aktif */
    'body_class' => 'page-pasangan',
];
layout_header($page);
?>
<?= page_hero(t('psg.kicker'), t('psg.n_tpl', ['n' => fmt_num($spN)]), t('psg.sub', ['n' => fmt_num($spN)]), false) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('nav.catalog'), '/katalog'], [t('psg.crumb'), '/pasangan/4-digit'], [t('psg.n_tpl', ['n' => fmt_num($spN)]), '']]) ?>

  <?php /* definisi tingkat pasangan — transparansi penuh (gaya /warna) */ ?>
  <div class="pb-box psg-about">
    <div class="pb-head"><span class="pb-ico" aria-hidden="true">🤝</span>
      <div><div class="pb-title"><?= e(t('psg.about_t', ['n' => fmt_num($spN)])) ?></div>
      <div class="pb-sub"><?= e(t('psg.about', ['n' => fmt_num($spN)])) ?></div></div>
    </div>
  </div>

  <?php /* chip tingkat pasangan 4–8 — hitungan nyata per tingkat */ ?>
  <div class="cat-quick" style="margin-top:12px">
    <span class="own-label"><?= e(t('psg.tabs')) ?></span>
    <?php foreach ([4, 5, 6, 7, 8] as $lv): ?>
    <a class="h-chip<?= $lv === $spN ? ' cur' : '' ?>" href="<?= e(url('/pasangan/' . $lv . '-digit')) ?>"><?= e(t('psg.n_tpl', ['n' => fmt_num($lv)])) ?> · <?= e(fmt_num(count($buckets[$lv]))) ?></a>
    <?php endforeach; ?>
  </div>

  <form class="select-row" method="get" action="<?= e(url($basePath)) ?>" style="margin-top:14px;max-width:340px">
    <div class="field"><label for="fPsgSort"><?= e(t('fields.sort')) ?></label>
      <select class="select" id="fPsgSort" name="sort">
        <?php foreach (['desc', 'asc', 'new', 'score'] as $sk): ?><option value="<?= e($sk) ?>"<?= $sk === $sort ? ' selected' : '' ?>><?= e(t('sorts.' . $sk)) ?></option><?php endforeach; ?>
      </select></div>
    <div class="field" style="align-self:end"><button class="btn btn-gold" type="submit"><?= e(t('actions.search')) ?></button></div>
  </form>

  <div class="results-head">
    <p id="resCount"><?= $total > 0 ? t('results.showing', ['a' => fmt_num(count($shown)), 'b' => fmt_num($total)]) : '' ?></p>
    <?php /* kesegaran data — chip yang sama dengan katalog */ $fr = sp_data_freshness(); ?>
    <span class="fresh-chip" title="sha1 sumber: <?= e($fr['sha']) ?>">● <?= e($fr['age'] !== null && $fr['age'] < 1 ? t('fresh.now') : t('fresh.ago', ['m' => fmt_num($fr['age'] ?? 0)])) ?></span>
  </div>

  <?php if ($total === 0): ?>
  <div class="empty">
    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.5" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5M8.5 11h5"/></svg>
    <h3><?= e(t('psg.empty')) ?></h3>
    <p><a class="link-btn" href="<?= e(url('/katalog')) ?>"><?= e(t('nav.catalog')) ?> →</a></p>
  </div>
  <?php else: ?>
  <div class="grid"><?php foreach ($shown as $x) echo card_html($x); ?></div>
  <?php endif; ?>
  <?= pagination_html($total, $perPage, $pageno, $basePath) ?>
  <p class="m-note" style="text-align:center;margin-top:18px"><?= e(t('psg.note')) ?></p>
</div>
<?php
/* JSON-LD BreadcrumbList + ItemList — pola katalog */
$psgLd = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => t('nav.home'), 'item' => canonical_url('/')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => t('nav.catalog'), 'item' => canonical_url('/katalog')],
    ['@type' => 'ListItem', 'position' => 3, 'name' => t('psg.crumb'), 'item' => canonical_url('/pasangan/4-digit')],
    ['@type' => 'ListItem', 'position' => 4, 'name' => t('psg.n_tpl', ['n' => fmt_num($spN)]), 'item' => canonical_url($basePath)],
]];
echo '<script type="application/ld+json">' . json_encode($psgLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
$psgItems = [];
foreach (array_slice($shown, 0, 12) as $ix => $item) {
    $psgItems[] = ['@type' => 'ListItem', 'position' => $ix + 1,
        'url' => canonical_url($item['path']),
        'name' => 'Nomor ' . fnum($item['n'])];
}
if ($psgItems) {
    $psgIl = ['@context' => 'https://schema.org', '@type' => 'ItemList',
        'name' => t('psg.n_tpl', ['n' => fmt_num($spN)]) . ' — ' . $CFG['site_name'],
        'numberOfItems' => count($psgItems), 'itemListElement' => $psgItems];
    echo '<script type="application/ld+json">' . json_encode($psgIl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
}
layout_footer($page);

if ($spCacheOn && $spCacheKey !== '') {
    $spHtml = ob_get_clean();
    sp_cache_save($spCacheKey, $spHtml);
    echo $spHtml;
}
