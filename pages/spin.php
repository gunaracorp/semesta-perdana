<?php
/* Halaman: Spin Semesta (/spin) — v4.20.0 Hari 20
   Pilih satu nomor AVAILABLE acak sesuai anggaran (opsional ?max=idr)
   lalu arahkan ke halaman detailnya dengan penanda ?spin=1.
   Tanpa penyimpanan apa pun — murni keberuntungan sesaat. */

/* v4.39.0 (Hari 39): pembatas laju — 30 spin per menit per pengunjung */
if (!sp_rate_limit('spin', 30, 60)) {
    http_response_code(429);
    header('Content-Type: text/html; charset=UTF-8');
    header('Retry-After: 60');
    echo '<!doctype html><meta charset="utf-8"><title>429</title>'
        . '<body style="font-family:sans-serif;background:#0a0616;color:#cbaaff;display:grid;place-items:center;height:100vh;margin:0">'
        . '<div style="text-align:center"><p style="font-size:2rem">🎰</p>'
        . '<p>' . e(t('ratelim.msg')) . '</p>'
        . '<p><a href="' . e(url('/katalog')) . '" style="color:#cbaaff">' . e(t('nav.catalog')) . '</a></p></div>';
    exit;
}

$max = isset($_GET['max']) && preg_match('/^\d+$/', (string)$_GET['max']) ? (float)$_GET['max'] : 0;
$pool = [];
foreach ($GLOBALS['INDEX'] as $x) {
    if ($x['s'] !== 'AVAILABLE') continue;
    if ($max > 0 && $x['p'] > $max) continue;
    $pool[] = $x;
}
if (!$pool) {
    /* anggaran terlalu kecil → longgarkan ke semua AVAILABLE */
    foreach ($GLOBALS['INDEX'] as $x) { if ($x['s'] === 'AVAILABLE') $pool[] = $x; }
}
if (!$pool) { header('Location: ' . url('/katalog'), true, 302); exit; }
$pick = $pool[array_rand($pool)];
header('Location: ' . url($pick['path']) . '?spin=1', true, 302);
exit;
