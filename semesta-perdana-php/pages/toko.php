<?php
/* Halaman: Kode Toko (/toko, /toko/{kode}) — v9.0.0
   Direktori resmi 28 kode toko grup basmallahperdana.com (persis daftar
   dropdown "Kode" di situs induk) dengan hitungan NYATA dari inventaris:
   jumlah nomor tersedia, harga termurah, tautan katalog terfilter, dan
   sampel kartu per toko. Setiap kode toko = halaman SEO sendiri —
   keunggulan v9: induk hanya punya dropdown, kita punya direktori hidup. */
global $CFG;
$kodeParam = isset($matches[1]) ? (string)$matches[1] : '';
$codes = $CFG['store_codes'] ?? [];

/* statistik toko dari inventaris nyata (hanya AVAILABLE = bisa dibeli) */
$tokStats = [];
foreach ($GLOBALS['INDEX'] as $x) {
    if ($x['s'] !== 'AVAILABLE') continue;
    $k = $x['kode'] ?? sp_kode_toko($x['n']);
    if ($k === '') continue;
    $p = (int)sp_display_price($x);
    $tokStats[$k]['n'] = ($tokStats[$k]['n'] ?? 0) + 1;
    $tokStats[$k]['min'] = min($tokStats[$k]['min'] ?? PHP_INT_MAX, $p);
    $tokStats[$k]['top'][] = $x;
}

if ($kodeParam !== '') {
    /* ---------- halaman satu toko /toko/{kode} ---------- */
    if (!in_array($kodeParam, $codes, true)) {
        http_response_code(404);
        require SP_BASE_DIR . '/pages/404.php';
        return;
    }
    $r = $tokStats[$kodeParam] ?? ['n' => 0, 'min' => 0, 'top' => []];
    $page = [
        'title' => t('toko.one.title', ['k' => $kodeParam]) . ' — ' . $CFG['site_name'],
        'desc'  => t('toko.one.desc', ['k' => $kodeParam, 'n' => fmt_num($r['n'] ?? 0)]),
        'path'  => '/toko/' . rawurlencode($kodeParam), 'nav' => 'catalog',
        'body_class' => 'page-toko',
    ];
    layout_header($page);
    echo page_hero(t('toko.kicker'), t('toko.one.title', ['k' => $kodeParam]), t('toko.one.desc', ['k' => $kodeParam, 'n' => fmt_num($r['n'] ?? 0)]), false);
    echo '<div class="container" style="padding-top:6px">';
    echo crumb_html([[t('nav.home'), '/'], [t('toko.title'), url('/toko')], [$kodeParam, '']]);
    echo '<div class="cat-quick">';
    foreach ($codes as $kc) {
        echo '<a class="h-chip' . ($kc === $kodeParam ? ' cur' : '') . '" href="' . e(url('/toko/' . rawurlencode($kc))) . '">' . e($kc) . '</a>';
    }
    echo '</div>';
    echo '<div class="results-head"><p>' . e(t('toko.one.count', ['k' => $kodeParam, 'n' => fmt_num($r['n'] ?? 0)]));
    if (($r['n'] ?? 0) > 0) echo ' · ' . e(t('toko.one.min')) . ' <b>' . e(fmt_idr($r['min'])) . '</b>';
    echo '</p></div>';
    echo '<div class="grid cards" style="margin-top:16px">';
    foreach (array_slice($r['top'] ?? [], 0, 8) as $x) echo card_html($x);
    echo '</div>';
    echo '<div style="margin:22px 0 34px"><a class="btn btn-gold" href="' . e(url('/katalog?kode=' . rawurlencode($kodeParam))) . '">' . e(t('toko.one.cta', ['k' => $kodeParam])) . ' →</a></div>';
    echo '</div>';
    layout_footer($page);
    return;
}

/* ---------- direktori semua toko /toko ---------- */
$totalKode = count($codes);
$page = [
    'title' => t('toko.title') . ' — ' . $CFG['site_name'],
    'desc'  => t('toko.sub', ['n' => (string)$totalKode]),
    'path'  => '/toko', 'nav' => 'catalog', 'body_class' => 'page-toko',
];
layout_header($page);
echo page_hero(t('toko.kicker'), t('toko.title'), t('toko.sub', ['n' => (string)$totalKode]), true);
echo '<div class="container" style="padding-top:6px">';
echo crumb_html([[t('nav.home'), '/'], [t('toko.title'), '']]);
echo '<div class="grid cards" style="margin-top:22px">';
foreach ($codes as $kc) {
    $r = $tokStats[$kc] ?? null;
    $n = $r['n'] ?? 0;
    echo '<article class="num-card reveal toko-card"><div class="nc-top">'
        . '<span class="kode-chip toko-code">🏪 ' . e($kc) . '</span>'
        . '<span class="status-chip st-available">' . e(fmt_num($n)) . ' ' . e(t('toko.n_num')) . '</span></div>'
        . '<div class="toko-meta">' . ($n > 0
            ? e(t('toko.card_min')) . ' <b>' . e(fmt_idr($r['min'])) . '</b>'
            : e(t('toko.card_empty'))) . '</div>'
        . '<div class="price-row">'
        . '<a class="btn btn-ghost btn-sm" href="' . e(url('/toko/' . rawurlencode($kc))) . '">' . e(t('toko.card_open')) . '</a>'
        . '<a class="btn btn-gold btn-sm" href="' . e(url('/katalog?kode=' . rawurlencode($kc))) . '">' . e(t('toko.card_catalog')) . ' →</a>'
        . '</div></article>';
}
echo '</div>';
/* JSON-LD ItemList — mesin pencari membaca direktori toko */
$jl = ['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => t('toko.title'), 'itemListElement' => []];
$i = 1;
foreach ($codes as $kc) {
    $jl['itemListElement'][] = ['@type' => 'ListItem', 'position' => $i++, 'name' => 'Kode Toko ' . $kc,
        'url' => canonical_url('/toko/' . rawurlencode($kc))];
}
echo '<script type="application/ld+json">' . json_encode($jl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
echo '<p class="m-note" style="margin:14px 0 30px">' . e(t('toko.note')) . '</p>';
echo '</div>';
layout_footer($page);
