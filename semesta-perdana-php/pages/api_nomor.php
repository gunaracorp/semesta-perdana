<?php
/* Endpoint: GET /api/nomor — v4.58.0 Hari 58 (API publik read-only)
   Filter: q (substring digit), op, cat, status, limit (1-50), page.
   Tanpa data pribadi; rate limit 30/menit; UA kosong ditolak (anti-bot). */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') { http_response_code(405); exit('{"error":"GET only"}'); }
if (trim((string)($_SERVER['HTTP_USER_AGENT'] ?? '')) === '') { http_response_code(403); exit('{"error":"UA required"}'); }
if (!sp_rate_limit('api', 30, 60)) { http_response_code(429); exit('{"error":"rate limited"}'); }
header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

$q = isset($_GET['q']) ? preg_replace('/[^0-9]/', '', (string)$_GET['q']) : '';
$op = isset($_GET['op']) ? (string)$_GET['op'] : '';
$cat = isset($_GET['cat']) ? (string)$_GET['cat'] : '';
$status = isset($_GET['status']) ? strtoupper((string)$_GET['status']) : '';
$limit = max(1, min(50, (int)($_GET['limit'] ?? 20)));
$page = max(1, (int)($_GET['page'] ?? 1));

$ops = array_keys(sp_op_meta());
$catKeys = array_keys(sp_cat_meta());
/* v5.1.0: total dihitung penuh, baris ditampung maks 5000 pertama (dipotong
   per halaman dari itu) — memori tetap terkendali untuk dataset 177 ribu */
$STORE_CAP = 5000;
$items = [];
$total = 0;
foreach ($GLOBALS['INDEX'] as $x) {
    if ($q !== '' && strpos($x['n'], $q) === false) continue;
    if ($op !== '' && in_array($op, $ops, true) && $x['op'] !== $op) continue;
    if ($cat !== '' && in_array($cat, $catKeys, true) && !in_array($cat, $x['cats'], true)) continue;
    if (in_array($status, ['AVAILABLE', 'RESERVED', 'SOLD'], true) && $x['s'] !== $status) continue;
    $total++;
    if (count($items) < $STORE_CAP) $items[] = $x;
}
$items = array_slice($items, ($page - 1) * $limit, $limit);
$out = [];
foreach ($items as $x) {
    $out[] = [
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
        'site' => $CFG['site_name'], 'versi' => $CFG['app_version'],
        'total' => $total, 'page' => $page, 'limit' => $limit,
        'mata_uang' => 'IDR', 'kontak_wa' => $CFG['wa_admin'],
        'lisensi' => 'Atribusi wajib: SEMESTA PERDANA (docs/api.md)',
    ],
    'items' => $out,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
