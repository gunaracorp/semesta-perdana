<?php
/* Feed reseller JSON (/feed.json) — v4.55.0 Hari 55
   Stok & harga utk mitra grup basmallahperdana. Harga sumber & harga jual
   keduanya terbuka (reseller tahu margin katalog). Rate limit 60/menit. */
if (!sp_rate_limit('feed', 60, 60)) { http_response_code(429); exit('rate limited'); }
sp_bot_guard(); /* v4.65.0 (Hari 65): UA wajib */
header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
/* v5.1.0: mode MySQL — feed dibatasi 5000 baris teratas (reseller memakai
   /api/nomor & /katalog untuk pencarian lengkap 177 ribu; JSON 25 MB di
   stream bukan pola pakai mitra). Mode CSV tetap utuh (600). */
$cap = (($CFG['storage'] ?? 'csv') === 'mysql') ? 5000 : 0;
$items = [];
foreach ($GLOBALS['INDEX'] as $x) {
    if ($cap && count($items) >= $cap) break;
    $items[] = [
        'id' => (int)$x['id'],
        'nomor' => $x['n'],
        'operator' => $x['op'],
        'kategori' => array_values($x['cats']),
        'status' => $x['s'],
        'harga_sumber' => (int)$x['p'],
        'harga_jual' => (int)sp_display_price($x),
        'url' => canonical_url($x['path']),
    ];
}
echo json_encode([
    'meta' => [
        'site' => $CFG['site_name'],
        'versi' => $CFG['app_version'],
        'dibuat' => date('c'),
        'mata_uang' => 'IDR',
        'jumlah' => count($items),
        'kontak_wa' => $CFG['wa_admin'],
    ] + (($cap && count($GLOBALS['INDEX']) > $cap) ? [
        'catatan' => 'Feed dibatasi ' . $cap . ' baris — gunakan /api/nomor untuk seluruh katalog',
    ] : []),
    'items' => $items,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
