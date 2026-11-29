<?php
/* Feed reseller CSV (/feed.csv) — v4.55.0 Hari 55
   Kolom: id;nomor;operator;kategori;status;harga_sumber;harga_jual (pemisah ;). */
if (!sp_rate_limit('feed', 60, 60)) { http_response_code(429); exit('rate limited'); }
sp_bot_guard(); /* v4.65.0 (Hari 65): UA wajib */
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: inline; filename="semesta-perdana-feed.csv"');
echo "id;nomor;operator;kategori;status;harga_sumber;harga_jual\n";
/* v5.1.0: mode MySQL — feed dibatasi 5000 baris teratas (lihat feed_json);
   mode CSV tetap utuh (600) */
$cap = (($CFG['storage'] ?? 'csv') === 'mysql') ? 5000 : 0;
$n = 0;
foreach ($GLOBALS['INDEX'] as $x) {
    if ($cap && $n >= $cap) break;
    $n++;
    echo implode(';', [
        (int)$x['id'],
        $x['n'],
        $x['op'],
        implode('|', $x['cats']),
        $x['s'],
        (int)$x['p'],
        (int)sp_display_price($x),
    ]) . "\n";
}
