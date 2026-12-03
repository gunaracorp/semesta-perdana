<?php
/**
 * SEMESTA PERDANA — v11.5.0 "ROBOT SEO"
 * -------------------------------------
 * Robot pengumum perubahan ke mesin pencari. Selama ini kunci IndexNow sudah
 * terpasang (config.indexnow_key + file kunci publik di root) dan robots.txt
 * sudah ramah semua bot, tapi BELUM ADA pengirim ping otomatisnya — klaim
 * v7.0.0 belum punya eksekutor. File ini menutup celah itu.
 *
 * Cara kerja jujur (pahami batas tiap mesin):
 *  - IndexNow (api.indexnow.org) = protokol resmi Bing/Seznam/Yandex/Naver/Yep.
 *    URL baru/berubah dikirim seketika — crawl dalam hitungan menit–jam.
 *  - Google TIDAK mengikuti IndexNow dan endpoint "ping sitemap"-nya sudah
 *    DINONAKTIFKAN sejak 2023. Jalan resmi Google: sitemap.xml (lastmod),
 *    Search Console, internal link, dan konten segar — semua sudah ada di
 *    aplikasi ini. Robot ini mempercepat SEMUA mesin selain Google, dan
 *    menyegarkan lastmod Google lewat sitemap dinamis yang selalu up-to-date.
 *
 * Jalur eksekusi:
 *  1) Tombol "PING SEKARANG" di /admin (POST seo_action=ping, kunci admin).
 *  2) Cron mingguan via scripts/sp_seo_robot.sh → scripts/sp_seo_robot_run.php
 *     (otomatis setelah pembaruan data mingguan).
 * Log: data/tmp/seo-robot.log — tanpa data pribadi, dipangkas otomatis.
 */

if (!defined('SP_BASE_DIR')) exit('Aplikasi saja');

function sp_seo_robot_urls($maxNum = 60) {
    /* Kumpulan URL yang layak diumumkan: halaman inti + kategori + pasangan +
       artikel + N nomor terbaru. Urutan = prioritas (halaman inti dulu). */
    $paths = ['/', '/katalog', '/operator', '/statistik-harga', '/trending',
              '/toko', '/warna', '/peruntukan', '/bandingkan', '/lencana',
              '/cara-pembelian', '/faq', '/artikel', '/kontak', '/tentang',
              '/tasikmalaya', '/promo', '/langganan', '/status', '/riwayat-versi'];
    foreach (sp_cat_meta() as $ck) {
        $paths[] = '/kategori/' . $ck['slug'];
    }
    foreach ([4, 5, 6, 7, 8] as $lv) $paths[] = '/pasangan/' . $lv . '-digit';
    foreach (array_keys((array)tr('articles')) as $slug) {
        $paths[] = '/artikel/' . $slug;
    }
    $urls = [];
    foreach ($paths as $p) $urls[] = canonical_url($p);
    /* N nomor terbaru — hanya bila lumbung PDO aktif; gagal = diam saja */
    try {
        $store = sp_stock_primary();
        $pdo = sp_stock_pdo_for($store);
        if ($pdo) {
            $col = 'added';
            try { $pdo->query('SELECT added FROM numbers LIMIT 1'); }
            catch (Throwable $e) { $col = 'updated_at'; }
            $st = $pdo->query('SELECT id, nomor FROM numbers WHERE status <> "SOLD" ORDER BY ' . $col . ' DESC LIMIT ' . (int)$maxNum);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                /* pola URL resmi halaman nomor: /nomor/{id}/{slug-nomor} (persis kartu katalog) */
                $urls[] = canonical_url('/nomor/' . (int)$r['id'] . '/' . number_slug((string)$r['nomor']));
            }
        }
    } catch (Throwable $e) { /* lumbung mati → nomor dilewati, halaman tetap dikirim */ }
    return array_values(array_unique($urls));
}

function sp_seo_robot_send(array $urls) {
    $cfg = $GLOBALS['CFG'] ?? [];
    $key = (string)($cfg['seo']['indexnow_key'] ?? ($cfg['indexnow_key'] ?? ''));
    if ($key === '' || !$urls) return ['ok' => false, 'http' => 0, 'detail' => 'kunci kosong / tanpa URL'];
    $host = (string)(parse_url(SP_CANONICAL, PHP_URL_HOST) ?: '');
    $payload = json_encode([
        'host' => $host,
        'key' => $key,
        'keyLocation' => SP_CANONICAL . '/' . $key . '.txt',
        'urlList' => array_values($urls),
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $ok = false; $http = 0; $detail = '';
    if (function_exists('curl_init')) {
        $ch = curl_init('https://api.indexnow.org/indexnow');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_CONNECTTIMEOUT => 8,
        ]);
        curl_exec($ch);
        $http = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        $ok = $http >= 200 && $http < 300;
        $detail = $err !== '' ? $err : ('HTTP ' . $http);
    } else {
        $ctx = stream_context_create(['http' => [
            'method' => 'POST', 'header' => "Content-Type: application/json; charset=utf-8\r\n",
            'content' => $payload, 'timeout' => 15, 'ignore_errors' => true,
        ]]);
        $res = @file_get_contents('https://api.indexnow.org/indexnow', false, $ctx);
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})/', $http_response_header[0], $m)) $http = (int)$m[1];
        $ok = $http >= 200 && $http < 300;
        $detail = $http ? ('HTTP ' . $http) : 'stream gagal';
    }
    return ['ok' => $ok, 'http' => $http, 'detail' => $detail];
}

function sp_seo_robot_log($msg) {
    $f = SP_BASE_DIR . '/data/tmp/seo-robot.log';
    @is_dir(dirname($f)) || @mkdir(dirname($f), 0755, true);
    $lines = (array)(@file($f, FILE_IGNORE_NEW_LINES) ?: []);
    $lines[] = date('Y-m-d H:i') . ' — ' . $msg;
    if (count($lines) > 120) $lines = array_slice($lines, -120);
    @file_put_contents($f, implode("\n", $lines) . "\n", LOCK_EX);
}

function sp_seo_robot_log_tail($n = 6) {
    $f = SP_BASE_DIR . '/data/tmp/seo-robot.log';
    if (!is_readable($f)) return [];
    $lines = (array)file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    return array_slice($lines, -$n);
}

/* Jalankan robot. $force=true abaikan jeda 6 jam (tombol admin / cron paksa).
   Return ringkasan untuk UI/log. */
function sp_seo_robot_run($force = false) {
    $stFile = SP_BASE_DIR . '/data/tmp/seo-robot.last';
    if (!$force && is_file($stFile) && (time() - (int)@filemtime($stFile)) < 6 * 3600) {
        return ['ok' => true, 'sent' => 0, 'detail' => 'baru saja berjalan (<6 jam) — dilewati'];
    }
    $urls = sp_seo_robot_urls();
    if (count($urls) > 200) $urls = array_slice($urls, 0, 200); /* batas wajar IndexNow */
    $res = sp_seo_robot_send($urls);
    @touch($stFile);
    $line = 'IndexNow ' . count($urls) . ' URL → ' . ($res['ok'] ? 'OK ' : 'GAGAL ') . $res['detail'];
    sp_seo_robot_log($line);
    return ['ok' => $res['ok'], 'sent' => count($urls), 'detail' => $res['detail'], 'line' => $line];
}
