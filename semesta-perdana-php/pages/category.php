<?php
/* Halaman: Kategori pola (/kategori/{slug}) */
global $CFG;
$catKey = cat_by_slug($matches[1]);
if (!$catKey) { http_response_code(404); require SP_BASE_DIR . '/pages/404.php'; return; }
$catMeta = sp_cat_meta();
$catLabel = t('cats.' . $catKey);

$avail = [];
foreach ($GLOBALS['INDEX'] as $x) {
    if ($x['s'] === 'AVAILABLE' && in_array($catKey, $x['cats'], true)) $avail[] = $x;
}
usort($avail, function ($a, $b) { return $b['added'] <=> $a['added']; });
$perPage = (int)$CFG['per_page'];
$total = count($avail);
$pageno = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$pages = max(1, (int)ceil($total / $perPage));
$pageno = min($pageno, $pages);
$shown = array_slice($avail, ($pageno - 1) * $perPage, $perPage);
$basePath = '/kategori/' . $catMeta[$catKey]['slug'];

/* v4.8.0 (Hari 8): deskripsi unik per halaman — harga terendah + operator dominan */
$minPrice = $total ? min(array_map(function ($x) { return $x['p']; }, $avail)) : 0;
$opCount = [];
foreach ($avail as $x) { $opCount[$x['op']] = ($opCount[$x['op']] ?? 0) + 1; }
arsort($opCount);
$topOp = $opCount ? (string)array_key_first($opCount) : '';
$desc = t('category_page.desc_tpl', ['cat' => $catLabel, 'n' => fmt_num($total)])
      . ' ' . t('desc_min', ['min' => fmt_idr($minPrice)])
      . ' ' . t('ops_top', ['ops' => $topOp !== '' ? $topOp : 'WhatsApp']);

$page = [
    'title' => ($pageno > 1 ? t('pager.page', ['n' => fmt_num($pageno)]) . ' — ' : '') . t('category_page.title_tpl', ['cat' => $catLabel]),
    'desc'  => $desc,
    'path'  => $basePath . ($pageno > 1 ? '?page=' . $pageno : ''),
    'nav'   => 'categories',
    'body_class' => 'page-category',
];
layout_header($page);
?>
<?= page_hero(t('home.cat_kicker'), t('category_page.title_tpl', ['cat' => $catLabel]), t('category_page.desc_tpl', ['cat' => $catLabel, 'n' => fmt_num($total)]), false) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('category_page.crumb'), ''], [$catLabel, '']]) ?>
  <div class="cat-quick">
    <?php foreach ($catMeta as $k => $m): ?>
    <a class="h-chip<?= $k === $catKey ? ' cur' : '' ?>" href="<?= e(url('/kategori/' . $m['slug'])) ?>"><?= e(t('cats.' . $k)) ?></a>
    <?php endforeach; ?>
  </div>
  <div class="results-head">
    <p><?= e(t('category_page.count_tpl', ['n' => fmt_num($total)])) ?>
    <?php /* v8.0.0: urgensi stok NYATA — jumlah ketersediaan pola ini di katalog */ ?>
    <?php if ($total > 0): ?><span class="urg-chip" title="<?= e(t('urg.tip')) ?>">⏳ <?= e(t('urg.left_tpl', ['n' => fmt_num($total)])) ?></span><?php endif; ?>
    </p>
  </div>
  <?php if ($total === 0): ?>
  <div class="empty">
    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.5" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5M8.5 11h5"/></svg>
    <h3><?= e(t('results.empty_title')) ?></h3>
    <p><?= e(t('results.empty_sub')) ?></p>
  </div>
  <?php else: ?>
  <div class="grid"><?php foreach ($shown as $x) echo card_html($x); ?></div>
  <?php endif; ?>
  <?= pagination_html($total, $perPage, $pageno, $basePath) ?>
</div>
<?php
$ld = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => t('nav.home'), 'item' => canonical_url('/')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => t('category_page.crumb'), 'item' => canonical_url('/kategori/kembar')],
    ['@type' => 'ListItem', 'position' => 3, 'name' => $catLabel, 'item' => canonical_url($basePath)],
]];
echo '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
/* v8.0.0: ItemList JSON-LD — 12 nomor teratas kategori ini */
$ilItems = [];
foreach (array_slice($shown, 0, 12) as $ix => $item) {
    $ilItems[] = ['@type' => 'ListItem', 'position' => $ix + 1,
        'url' => canonical_url($item['path']), 'name' => 'Nomor ' . fnum($item['n'])];
}
if ($ilItems) {
    $ilLd = ['@context' => 'https://schema.org', '@type' => 'ItemList',
        'name' => t('category_page.title_tpl', ['cat' => $catLabel]),
        'numberOfItems' => count($ilItems), 'itemListElement' => $ilItems];
    echo '<script type="application/ld+json">' . json_encode($ilLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
}
layout_footer($page);
