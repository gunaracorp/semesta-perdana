<?php
/* Halaman: Trending (/trending) — v4.77.0 Hari 77
   'Nomor paling dicari minggu ini' dari pencarian nyata katalog (anonim).
   Tanpa data → keadaan kosong jujur, TANPA data demo palsu. */
$page = ['title' => t('tr.kicker') . ' — ' . $CFG['site_name'], 'desc' => t('tr.sub'), 'path' => '/trending', 'nav' => 'catalog', 'body_class' => 'page-trending'];
layout_header($page);
echo page_hero(t('tr.kicker'), t('tr.title'), t('tr.sub'), true);
echo '<div class="container" style="padding-top:6px">' . crumb_html([[t('nav.home'), '/'], [t('tr.title'), '']]);
$top = sp_search_top(7, 10);
$total = array_sum($top);
echo '<div class="m-meta reveal" style="margin-top:20px"><div>' . e(t('tr.queries')) . '<b>' . number_format(count($top), 0, ',', '.') . '</b></div><div>' . e(t('tr.searches')) . '<b>' . number_format($total, 0, ',', '.') . '</b></div><div>' . e(t('tr.window')) . '<b>7 ' . e(t('tr.days')) . '</b></div></div>';
if (!$top) {
    echo '<div class="empty reveal" style="margin-top:20px"><h3>' . e(t('tr.empty_title')) . '</h3><p>' . e(t('tr.empty_sub')) . '</p></div>';
} else {
    echo '<ol class="reveal" style="margin-top:18px;max-width:760px">';
    $rank = 0;
    foreach ($top as $q => $n) {
        $rank++;
        /* nomor terbaik yang cocok (AVAILABLE, urutan katalog) */
        $best = null;
        foreach ($GLOBALS['INDEX'] as $x) {
            if ($x['s'] === 'AVAILABLE' && strpos($x['n'], $q) !== false) { $best = $x; break; }
        }
        echo '<li style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 0;border-bottom:1px solid var(--line2)">'
            . '<span><b style="color:var(--gold2)">#' . $rank . '</b> · <a style="color:var(--ink)" href="' . e(url('/katalog?q=' . rawurlencode($q))) . '"><code>' . e($q) . '</code></a></span>'
            . '<span class="m-note">' . number_format($n, 0, ',', '.') . '× · '
            . ($best ? '<a href="' . e(url($best['path'])) . '">' . e(fnum($best['n'])) . ' →</a>' : e(t('tr.no_match'))) . '</span></li>';
    }
    echo '</ol>';
}
echo '<p class="m-note reveal" style="font-size:.75rem;margin-top:14px">' . e(t('tr.privacy')) . '</p>';
echo '</div>';
layout_footer($page);
