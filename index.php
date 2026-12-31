<?php
/**
 * SEMESTA PERDANA — front controller & router
 * Semua URL cantik dari .htaccess masuk lewat file ini.
 * Kompatibel PHP 7.4+ (tanpa ekstensi tambahan, tanpa database).
 */
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('default_charset', 'UTF-8');

define('SP_BASE_DIR', __DIR__);

/* ---------- muat konfigurasi ---------- */
$CFG = require SP_BASE_DIR . '/config.php';

/* ---------- v11.1.0: config-local.php — pengaturan produksi PEMILIK ----------
   config.php milik repositori (sandi MySQL = placeholder). Pengaturan asli
   (pass MySQL, marketplace URL, dll.) pemilik isi di config-local.php yang
   TIDAK di-commit dan TIDAK ikut deploy — sehingga "Update from Remote"
   tidak pernah lagi menimpa pengaturan produksi (class bug "600 nomor":
   lapisan deploy menghapus/menimpa state produksi diam-diam). */
if (is_file(SP_BASE_DIR . '/config-local.php')) {
    $spLocalCfg = require SP_BASE_DIR . '/config-local.php';
    if (is_array($spLocalCfg)) {
        $CFG = array_replace_recursive($CFG, $spLocalCfg);
    }
}

/* v8.5.3: mode mysql/sqlite memuat 177.855 baris ke memori — naikkan limit bila PHP
   memakai default rendah (128M) supaya render tidak fatal di hosting ketat.
   v9.0.0: mode 'auto' (default) juga ikut — rantai auto memuat dataset penuh
   dari SQLite. Ini_set diabaikan otomatis bila host melarang (Suhosin dsb.) — aman. */
if (in_array(($CFG['storage'] ?? 'csv'), ['mysql', 'sqlite', 'auto'], true)) {
    $ml = (int)ini_get('memory_limit');
    if ($ml > 0 && $ml < 512) @ini_set('memory_limit', '512M');
}

/* ---------- dasar URL ---------- */
/* v5.1.1 FIX: deteksi HTTPS sebelumnya TERBALIK — kondisi menuntut port != 443,
   sehingga di hosting cPanel sungguhan (HTTPS di port 443) $scheme selalu 'http'
   → semua URL aset (CSS/JS/manifest) jadi http:// di halaman https:// → browser
   memblokir mixed content → situs tampil tanpa warna sama sekali.
   Kini: https bila HTTPS aktif, ATAU port 443, ATAU X-Forwarded-Ssl on,
   ATAU X-Forwarded-Proto https (proxy/Cloudflare). */
$xfp = isset($_SERVER['HTTP_X_FORWARDED_PROTO']) ? strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) : '';
$scheme = (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    || (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && $_SERVER['HTTP_X_FORWARDED_SSL'] === 'on')
    || $xfp === 'https'
) ? 'https' : 'http';
if ($xfp === 'http') $scheme = 'http';
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
$BASE = rtrim(str_replace('\\', '/', dirname(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/')), '/');
define('SP_BASE_URL', $scheme . '://' . $host . $BASE);
define('SP_BASE_PATH', $BASE); /* v5.1.1: path relatif-root utk aset statis — kebal skema & proxy */
$CANON = rtrim((string)$CFG['canonical_base'], '/');
define('SP_CANONICAL', $CANON !== '' ? $CANON . $BASE : SP_BASE_URL);
$GLOBALS['BASE_COOKIE'] = ($BASE === '' || $BASE === '/') ? '/' : $BASE;

/* ---------- helper & i18n ---------- */
require SP_BASE_DIR . '/includes/helpers.php';
require SP_BASE_DIR . '/includes/sp_db.php';
require SP_BASE_DIR . '/includes/sp_mysql.php'; /* v5.1.0: mode MySQL opsional — semua nomor via DB */
/* v4.64.0 (Hari 64): security headers sebelum output apa pun + sanitasi kontrol karakter */
sp_security_headers();
sp_clean_input($_GET);
sp_clean_input($_POST);
/* v4.65.0 (Hari 65): batas 240 permintaan/menit per pengunjung — bot jauh di atas itu */
if (!sp_rate_limit('page', 240, 60)) sp_429_page();
require SP_BASE_DIR . '/includes/i18n.php';
require SP_BASE_DIR . '/includes/layout/header.php';
require SP_BASE_DIR . '/includes/layout/footer.php';
$LNG = i18n_init($CFG);
$L = $LNG['data'];

/* ---------- tentukan path ---------- */
$route = isset($_GET['route']) ? (string)$_GET['route'] : (isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/');
$path = parse_url($route, PHP_URL_PATH);
if ($path === null || $path === false) $path = '/';
if ($BASE !== '' && strpos($path, $BASE) === 0) $path = substr($path, strlen($BASE));
$path = '/' . trim((string)$path, '/');
if ($path === '/index.php') $path = '/';

/* v13.0.0 FUTURA 2045: tick otomasi WA — rekap bulanan + Sentinel Pagi.
   Murah: langkah pertama membaca state-file hari (0 baca DB bila hari
   ini sudah berjalan). Aman untuk cron-less shared hosting.
   v16.0.0 IMPERIUM: dipanggil SEBELUM inventaris dimuat & sebelum gerbang
   pemeliharaan — otomasi tetap jalan meski situs publik sedang 503. */
if (is_file(SP_BASE_DIR . '/includes/sp_wa.php')) {
    require_once SP_BASE_DIR . '/includes/sp_wa.php';
    sp_wa_tick();
}

/* v16.0.0 IMPERIUM: MODE PEMELIHARAAN (pola maintenance AdminLTE v4 /
   Gentelella) — dinyalakan dari CMS › Log & Pemeliharaan. Semua rute
   publik menampilkan halaman 503 + Retry-After SEBELUM 177.855 baris
   inventaris dimuat (hemat memori & waktu). Yang DIBEBASKAN agar pemilik
   tetap bisa masuk & mematikannya: CMS, nametag, karyawan-stok, admin,
   offline, sw.js, robots.txt, sitemap. */
if (!empty($CFG['maintenance']['aktif'])
    && !preg_match('#^/(?:cms|nametag|karyawan-stok|admin|offline|sw\.js|robots\.txt|sitemap(?:-[a-z]+(?:-\d+)?)?\.xml)(?:/|$)#', $path)) {
    require SP_BASE_DIR . '/pages/maintenance.php';
    exit;
}

/* ---------- data inventaris (CSV atau MySQL — lihat config.storage) ---------- */
$INDEX = sp_build_index();
$CATS = sp_cat_meta();
$OPS = sp_op_meta();

/* ---------- v4.85.0 (Hari 85): security headers (audit keamanan) ----------
   CSP dgn 'unsafe-inline' untuk gaya & skrip inline (SP_L10N) — diperketat
   bertahap; fonts.googleapis/fonts.gstatic diizinkan (Google Fonts). */
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https:; connect-src 'self'; frame-ancestors 'self'");

/* ---------- v4.53.0 (Hari 53): pencatatan referral dari ?ref=KODE ----------
   Hanya hitungan anonim per kode terdaftar; dibatasi 30/menit/IP. */
if (isset($_GET['ref']) && sp_rate_limit('ref', 30, 60)) {
    $spRef = (string)$_GET['ref'];
    if (strpos($spRef, 'share-') === 0) {
        sp_share_log(substr($spRef, 6)); /* v4.74.0 (Hari 74): hitung kampanye share per kanal */
    } elseif (preg_match('/^ab-[ab]$/', $spRef)) {
        sp_track_bump('abref', substr($spRef, 3), 2); /* v4.83.0 (Hari 83): A/B hero */
    } else {
        sp_ref_log($spRef);
    }
}

/* ---------- v4.6.0 (Hari 6): halaman 500 berbranding saat fatal error ---------- */
register_shutdown_function(function () {
    $e = error_get_last();
    if (!$e || !isset($e['type'])) return;
    if (!in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) return;
    if (headers_sent()) return; /* halaman sudah terlanjur tercetak — biarkan */
    /* v4.63.0 (Hari 63): catat ke log observabilitas (tanpa IP/data pribadi) */
    if (function_exists('sp_log_error')) sp_log_error('fatal: ' . ($e['message'] ?? '?') . ' @ ' . basename($e['file'] ?? '-') . ':' . ($e['line'] ?? 0));
    http_response_code(500);
    require __DIR__ . '/pages/500.php';
});

/* (v16.0.0: perhitungan $path dipindah ke atas — lihat "tentukan path"
   sebelum tick WA & gerbang pemeliharaan) */

/* ---------- tabel routing ---------- */
$ROUTES = [
    ['#^/$#',                    'home'],
    ['#^/katalog$#',             'catalog'],
    /* v11.1.0: NOMOR PASANGAN 4–8 digit — paritas menu situs induk basmallahperdana.com */
    ['#^/pasangan/([4-8])-digit$#', 'pasangan'],
    ['#^/nomor/(\d+)(?:/([a-z0-9\-]+))?$#', 'number'],
    ['#^/kategori/([a-z0-9\-]+)$#', 'category'],
    ['#^/operator/([a-z0-9\-]+)$#', 'operator'],
    ['#^/cara-pembelian$#',      'buy'],
    ['#^/tentang$#',             'about'],
    ['#^/faq$#',                 'faq'],
    ['#^/artikel$#',             'articles'],
    ['#^/artikel/([a-z0-9\-]+)$#', 'article'],
    ['#^/kontak$#',              'contact'],
    ['#^/riwayat-versi$#',       'versi'],
    ['#^/spin$#',                'spin'],
    ['#^/bandingkan$#',          'bandingkan'],
    ['#^/impan$#',               'impan'],
    ['#^/statistik-harga$#',     'heat'],
    ['#^/privasi$#',             'privasi'],
    ['#^/ketentuan$#',           'ketentuan'],
    ['#^/izin$#',                'izin'],
    ['#^/status$#',              'status'],
    ['#^/qris$#',                'qris'],
    ['#^/invoice$#',             'invoice'],
    ['#^/promo$#',               'promo'],
    ['#^/korporat$#',            'korporat'],
    ['#^/feed\.json$#',          'feed_json'],
    ['#^/feed\.csv$#',           'feed_csv'],
    ['#^/rss\.xml$#',            'rss'], /* v11.5.0 ROBOT SEO: kanal sindikasi artikel */
    ['#^/api/nomor$#',           'api_nomor'],
    ['#^/api/live$#',            'api_live'],
    ['#^/peruntukan$#',          'peruntukan'], /* v8.0.0: cek keberuntungan numerologi */
    ['#^/sertifikat$#',          'sertifikat'], /* v8.0.0: e-sertifikat kepemilikan */
    ['#^/operator$#',            'operator_index'],
    /* v9.0.0: sistem warna PRISMA NUSA + direktori kode toko induk */
    ['#^/warna$#',               'warna'],
    ['#^/toko(?:/([A-Za-z0-9\-]+))?$#', 'toko'],
    ['#^/langganan$#',           'langganan'],
    ['#^/lencana$#',             'lencana'],
    ['#^/nametag$#',             'nametag'], /* v12.1.0: nametag elektronik karyawan + absen mandiri */
    ['#^/karyawan-stok$#',       'karyawan-stok'], /* v15.0.0: karyawan perbarui stok ber-token */
    ['#^/trending$#',            'trending'],
    ['#^/tasikmalaya$#',         'lokal'],
    ['#^/out/([0-9]+)$#',        'out'],
    ['#^/sw\.js$#',              'sw'],
    ['#^/offline$#',             'offline'],
    ['#^/admin$#',               'admin'],
    /* v10.0.0: CMS PERDANA — panel kelola pemilik (login session + CSRF) */
    ['#^/cms(?:/([a-z0-9\-]+))?$#', 'cms'],
    ['#^/sitemap(?:-([a-z]+)(?:-(\d+))?)?\.xml$#', 'sitemap'],
    ['#^/robots\.txt$#',         'robots'],
];

$pageName = null;
$matches = [];
foreach ($ROUTES as $r) {
    if (preg_match($r[0], $path, $m)) { $pageName = $r[1]; $matches = $m; break; }
}

header('Content-Type: text/html; charset=UTF-8');
header('Vary: Cookie');

/* v4.82.0 (Hari 82): hitung tampilan halaman (path saja, anonim, GET) —
   /out tidak dihitung sebagai view (itu klik, dicatat di /out) */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && $pageName !== 'out') {
    sp_track_view($path);
}

/* ---------- dispatch ---------- */
if ($pageName === null) {
    http_response_code(404);
    require SP_BASE_DIR . '/pages/404.php';
    exit;
}
if ($pageName === 'robots') { header('Content-Type: text/plain; charset=UTF-8'); require SP_BASE_DIR . '/pages/robots.php'; exit; }
if ($pageName === 'sitemap') { header('Content-Type: application/xml; charset=UTF-8'); require SP_BASE_DIR . '/pages/sitemap.php'; exit; }

/* v4.6.0: halaman berkas tidak ditemukan → 500 berbranding, bukan warning PHP */
if (!is_file(SP_BASE_DIR . '/pages/' . $pageName . '.php')) {
    http_response_code(500);
    require SP_BASE_DIR . '/pages/500.php';
    exit;
}
require SP_BASE_DIR . '/pages/' . $pageName . '.php';
