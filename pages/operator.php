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
    /* v4.72.0 (Hari 72): OG image khusus operator utk iklan (fallback og-katalog)
       v9.1.1: file_exists guard — operator tanpa OG khusus (mis. LAINNYA)
       memakai og-katalog.png, bukan URL og-image 404. */
    'og_image' => is_file(SP_BASE_DIR . '/assets/og/og-operator-' . strtolower($op) . '.png')
        ? '/assets/og/og-operator-' . strtolower($op) . '.png'
        : '/assets/og/og-katalog.png',
];

/* v4.72.0 (Hari 72): statistik utk iklan — harga jual (markup), median & pola terpopuler */
$dispAll = array_map(fn($x) => (int)sp_display_price($x), $avail);
sort($dispAll);
$stMin = $dispAll ? min($dispAll) : 0;
$stMed = $dispAll ? $dispAll[intdiv(count($dispAll), 2)] : 0;
$stMax = $dispAll ? max($dispAll) : 0;
$catCnt = [];
foreach ($avail as $x) foreach ($x['cats'] as $c) $catCnt[$c] = ($catCnt[$c] ?? 0) + 1;
arsort($catCnt);
$stCats = array_slice($catCnt, 0, 4, true);
layout_header($page);
?>
<?= page_hero(t('nav.catalog'), t('operator_page.title_tpl', ['op' => $op]), t('operator_page.desc_tpl', ['op' => $op, 'n' => fmt_num($total)]), false) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('nav.catalog'), '/katalog'], [$op, '']]) ?>
  <div class="cat-quick">
    <span class="chip"><?= e($op) ?></span>
    <?php foreach ($prefixes as $pf): ?><span class="h-chip"><?= e($pf) ?>*</span><?php endforeach; ?>
  </div>
  <?php /* v4.72.0 (Hari 72): blok statistik iklan + pola terpopuler */ ?>
  <div class="m-meta reveal" style="margin-top:16px">
    <div><?= e(t('opl.n_num')) ?><b><?= number_format($total, 0, ',', '.') ?></b></div>
    <div><?= e(t('opl.price_from')) ?><b><?= $stMin ? e(fmt_idr($stMin)) : '—' ?></b></div>
    <div><?= e(t('opl.median')) ?><b><?= $stMed ? e(fmt_idr($stMed)) : '—' ?></b></div>
    <div><?= e(t('opl.price_to')) ?><b><?= $stMax ? e(fmt_idr($stMax)) : '—' ?></b></div>
  </div>
  <?php if ($stCats): ?>
  <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:10px" class="reveal">
    <?php foreach ($stCats as $c => $n): ?><span class="p-chip"><?= e(sp_cat_meta()[$c]['label'] ?? $c) ?> · <?= number_format($n, 0, ',', '.') ?></span><?php endforeach; ?>
  </div>
  <?php endif; ?>
  <p class="sec-sub" style="margin-top:14px"><?= e(t('operator_page.about_tpl', ['op' => $op])) ?></p>
  <div class="results-head" style="margin-top:18px"><p><?= e(t('category_page.count_tpl', ['n' => fmt_num($total)])) ?>
    <?php /* v8.0.0: urgensi stok NYATA */ ?>
    <?php if ($total > 0): ?><span class="urg-chip" title="<?= e(t('urg.tip')) ?>">⏳ <?= e(t('urg.left_tpl', ['n' => fmt_num($total)])) ?></span><?php endif; ?>
  </p>
    <a class="link-btn" href="<?= e(url('/katalog?op=' . rawurlencode($op))) ?>"><?= e(t('home.see_all')) ?></a></div>
  <?php if ($total === 0): ?>
  <div class="empty">
    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.5" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5M8.5 11h5"/></svg>
    <h3><?= e(t('results.empty_title')) ?></h3>
    <p><?= e(t('results.empty_sub')) ?></p>
  </div>
  <?php else: ?>
  <div class="grid"><?php foreach ($shown as $x) echo card_html($x); ?></div>
  <?= pagination_html($total, $perPage, $pageno, $basePath) ?>
  <?php endif; ?>
  <?php /* v4.94.0 (Hari 94): CTA WhatsApp langsung di landing operator — temuan UAT persona 5 (kunci opl.wa_cta ada sejak Hari 72, kini dipakai) */ ?>
  <div class="load-wrap reveal" style="margin-top:16px">
    <a class="btn btn-gold" href="https://wa.me/<?= e($CFG['wa_admin']) ?>?text=<?= e(rawurlencode(str_replace(['{n}', '{p}'], ['… ' . $op . ' …', '…'], t('number_page.wa_text')))) ?>" target="_blank" rel="noopener"><?= e(t('opl.wa_cta')) ?> — <?= e($op) ?></a>
    <a class="btn btn-ghost" href="<?= e(url('/katalog?op=' . rawurlencode($op))) ?>"><?= e(t('home.see_all')) ?></a>
  </div>
</div>
<?php
$ld = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => t('nav.home'), 'item' => canonical_url('/')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => t('nav.catalog'), 'item' => canonical_url('/katalog')],
    ['@type' => 'ListItem', 'position' => 3, 'name' => $op, 'item' => canonical_url($basePath)],
]];
echo '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
/* v4.72.0 (Hari 72): JSON-LD ItemList — tiga contoh nomor unggulan utk mesin pencari */
$il = ['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => 'Nomor Cantik ' . $op,
    'numberOfItems' => $total,
    'itemListElement' => array_map(fn($x) => ['@type' => 'ListItem', 'position' => $x['id'], 'url' => canonical_url($x['path'])], array_slice($shown, 0, 3))];
echo '<script type="application/ld+json">' . json_encode($il, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
echo sp_share_html(canonical_url($basePath), t('operator_page.title_tpl', ['op' => $op])); /* v4.74.0: kampanye share per operator */
layout_footer($page);
