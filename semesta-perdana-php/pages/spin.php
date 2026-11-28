<?php
/* Halaman: Spin Semesta (/spin) — v4.20.0 Hari 20
   Pilih satu nomor AVAILABLE acak sesuai anggaran (opsional ?max=idr)
   lalu arahkan ke halaman detailnya dengan penanda ?spin=1.
   Tanpa penyimpanan apa pun — murni keberuntungan sesaat. */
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
