<?php
/* Halaman: Operator (/operator/{slug}) */
global $CFG;
$slug = $matches[1];
$op = null; $prefixes = [];
foreach (sp_op_meta() as $name => $meta) { if ($meta['slug'] === $slug) { $op = $name; $prefixes = $meta['prefixes']; break; } }
if (!$op) { http_response_code(404); require SP_BASE_DIR . '/pages/404.php'; return; }

$avail = [];
foreach ($GLOBALS['INDEX'] as $x) {
    if ($x['s'] === 'AVAILABLE' && $x['op'] === $op) $avail[] = $x;
}
usort($avail, function ($a, $b) { return $b['p'] <=> $a['p']; });
$perPage = (int)$CFG['per_page'];
$total = count($avail);
$pageno = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$pages = max(1, (int)ceil($total / $perPage));
$pageno = min($pageno, $pages);
$shown = array_slice($avail, ($pageno - 1) * $perPage, $perPage);
$basePath = '/operator/' . $slug;

/* v4.8.0 (Hari 8): deskripsi unik per halaman — harga terendah + daftar prefix */
$minPrice = $total ? min(array_map(function ($x) { return $x['p']; }, $avail)) : 0;
$desc = t('operator_page.desc_tpl', ['op' => $op, 'n' => fmt_num($total)])
      . ' ' . t('desc_min', ['min' => fmt_idr($minPrice)])
      . ' Prefix: ' . implode(', ', array_slice($prefixes, 0, 5)) . '*';

$page = [
    'title' => ($pageno > 1 ? t('pager.page', ['n' => fmt_num($pageno)]) . ' — ' : '') . t('operator_page.title_tpl', ['op' => $op]),
    'desc'  => $desc,
    'path'  => $basePath . ($pageno > 1 ? '?page=' . $pageno : ''),
    'nav'   => 'catalog',
    'body_class' => 'page-operator',
];
layout_header($page);
?>
<?= page_hero(t('nav.catalog'), t('operator_page.title_tpl', ['op' => $op]), t('operator_page.desc_tpl', ['op' => $op, 'n' => fmt_num($total)]), false) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('nav.catalog'), '/katalog'], [$op, '']]) ?>
  <div class="cat-quick">
    <span class="chip"><?= e($op) ?></span>
    <?php foreach ($prefixes as $pf): ?><span class="h-chip"><?= e($pf) ?>*</span><?php endforeach; ?>
  </div>
  <p class="sec-sub" style="margin-top:14px"><?= e(t('operator_page.about_tpl', ['op' => $op])) ?></p>
  <div class="results-head" style="margin-top:18px"><p><?= e(t('category_page.count_tpl', ['n' => fmt_num($total)])) ?></p>
    <a class="link-btn" href="<?= e(url('/katalog?op=' . rawurlencode($op))) ?>"><?= e(t('home.see_all')) ?></a></div>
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
    ['@type' => 'ListItem', 'position' => 2, 'name' => t('nav.catalog'), 'item' => canonical_url('/katalog')],
    ['@type' => 'ListItem', 'position' => 3, 'name' => $op, 'item' => canonical_url($basePath)],
]];
echo '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
layout_footer($page);
