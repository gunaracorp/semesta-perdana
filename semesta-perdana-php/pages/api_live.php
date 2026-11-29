<?php
/**
 * /api/live — v7.0.0: hitungan pengunjung online (widget badge hijau).
 * Sesi anonim: cookie acak `sp_live` (tanpa IP, tanpa data pribadi) dicatat
 * ber-stempel waktu di data/tmp/live.json (file runtime, di luar repositori).
 * Sesinya dianggap online selama 'live'['window_sec'] (default 180 detik).
 * Respons JSON: {"online": N, "ts": unixtime} — N = sesi nyata + 'floor' config.
 */
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, max-age=0');
header('X-Robots-Tag: noindex');

$cfg = isset($CFG['live']) && is_array($CFG['live']) ? $CFG['live'] : [];
if (empty($cfg['enabled'])) {
    echo json_encode(['online' => 0, 'ts' => time()]);
    exit;
}
if (!sp_rate_limit('live', 60, 60)) {
    http_response_code(429);
    echo json_encode(['online' => 0, 'ts' => time(), 'retry' => 60]);
    exit;
}

$win = max(30, (int)($cfg['window_sec'] ?? 180));
$floor = max(0, (int)($cfg['floor'] ?? 0));

/* identitas sesi anonim: cookie acak dibuat sekali, dipakai ulang */
$sid = isset($_COOKIE['sp_live'])
    ? preg_replace('/[^a-f0-9]/', '', substr((string)$_COOKIE['sp_live'], 0, 32))
    : '';
if ($sid === '') {
    try { $sid = bin2hex(random_bytes(8)); } catch (Exception $e) { $sid = bin2hex(openssl_random_pseudo_bytes(8)); }
    $opt = ['expires' => time() + 86400 * 365, 'path' => $GLOBALS['BASE_COOKIE'] ?? '/', 'samesite' => 'Lax', 'httponly' => true];
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') $opt['secure'] = true;
    if (!headers_sent()) setcookie('sp_live', $sid, $opt);
}

/* tulis stempel waktu sesi — satu file JSON, kunci = id sesi */
$f = sp_track_file('live');
$now = time();
$live = json_decode((string)@file_get_contents($f), true);
if (!is_array($live)) $live = [];
$live[$sid] = $now;
foreach ($live as $k => $ts) {
    if (!is_int($ts) || $ts < $now - $win || !is_string($k) || strlen($k) < 4 || strlen($k) > 32) unset($live[$k]);
}
@file_put_contents($f, json_encode($live), LOCK_EX);

echo json_encode(['online' => count($live) + $floor, 'ts' => $now], JSON_UNESCAPED_SLASHES);
