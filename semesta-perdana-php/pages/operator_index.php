<?php
/* Halaman: Indeks operator (/operator) — v4.72.0 Hari 72
   Pintu masuk semua landing operator (dipakai iklan): jumlah nomor tersedia,
   harga termurah & median per operator — angka dihitung dari INDEX nyata. */
$page = ['title' => t('opl.kicker') . ' — ' . $CFG['site_name'], 'desc' => t('opl.sub'), 'path' => '/operator', 'nav' => 'catalog', 'body_class' => 'page-operator'];
layout_header($page);
echo page_hero(t('opl.kicker'), t('opl.title'), t('opl.sub'), true);
$st = [];
foreach ($GLOBALS['INDEX'] as $x) {
    if ($x['s'] !== 'AVAILABLE') continue;
    $op = $x['op'];
    $p = (int)sp_display_price($x);
    $st[$op]['n'] = ($st[$op]['n'] ?? 0) + 1;
    $st[$op]['min'] = min($st[$op]['min'] ?? PHP_INT_MAX, $p);
    $st[$op]['ps'][] = $p;
}
foreach ($st as &$r) {
    sort($r['ps']);
    $r['med'] = $r['ps'][intdiv(count($r['ps']), 2)];
    unset($r['ps']);
}
unset($r);
echo '<div class="container" style="padding-top:6px">' . crumb_html([[t('nav.home'), '/'], [t('opl.title'), '']]);
echo '<div class="grid cards" style="margin-top:22px">';
foreach ($st as $op => $r) {
    $meta = sp_op_meta()[$op] ?? [];
    echo '<article class="num-card reveal"><div class="nc-top"><span class="op-chip">' . e($op) . '</span>'
        . '<span class="status-chip">' . number_format($r['n'], 0, ',', '.') . ' ' . e(t('opl.n_num')) . '</span></div>'
        . '<p class="m-note" style="font-size:.8rem;margin-top:8px">' . e(t('opl.price_from')) . ' <b>' . e(fmt_idr($r['min'])) . '</b> · ' . e(t('opl.median')) . ' <b>' . e(fmt_idr($r['med'])) . '</b></p>'
        . '<div class="price-row"><a class="btn btn-gold btn-sm" href="' . e(url('/operator/' . ($meta['slug'] ?? strtolower($op)))) . '">' . e(t('opl.open')) . ' →</a></div></article>';
}
echo '</div></div>';
layout_footer($page);
