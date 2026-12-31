<?php
/* ============================================================
   SEMESTA PERDANA — CMS PERDANA (/cms) — v10.0.0 "AMETHIS IMPERIUM"
   Panel kelola ala WordPress untuk pemilik: edit pengaturan situs,
   harga & status nomor, artikel JSON, warna aksen, sandi, log.
   Keamanan:
   - Login session (cookie HttpOnly, SameSite=Lax) + regenerate id saat login
   - Password bcrypt di data/cms_auth.php (password_verify; asli tak pernah disimpan)
   - Rate limit login 5 percobaan / 10 menit (sp_rate_limit)
   - Token CSRF di SEMUA form (hash_equals)
   - Semua tulisan config/artikel lewat backup + validasi (include uji) —
     gagal validasi = tidak pernah menimpa berkas asli
   - Fail-closed: kredensial tidak ada / salah → form login saja
   Tab: dashboard | pengaturan | nomor | stok | database | absensi | keuangan | artikel | tampilan | sandi | log
   UI internal pemilik — bahasa Indonesia (tidak masuk switcher 10 bahasa).
   ============================================================ */

if (session_status() === PHP_SESSION_NONE) {
    session_name('SPCMS');
    @session_start([
        'cookie_httponly' => '1',
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => '1',
    ]);
}
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

/* ---------- primitif keamanan ---------- */
function sp_cms_csrf() {
    if (empty($_SESSION['cms_csrf'])) $_SESSION['cms_csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['cms_csrf'];
}
function sp_cms_csrf_ok($t) { return is_string($t) && !empty($_SESSION['cms_csrf']) && hash_equals($_SESSION['cms_csrf'], $t); }
function sp_cms_auth_file() { return SP_BASE_DIR . '/data/cms_auth.php'; }
function sp_cms_logged() { return !empty($_SESSION['cms_ok']); }
function sp_cms_h($s) { return e($s); }
/* v16.0.0 IMPERIUM: keamanan akses (kunci layar + 2FA), kit UI CMS, dan
   dispatcher aksi/AJAX v16 (dipisah ke includes/cms/ agar berkas ini tetap ramping). */
require_once SP_BASE_DIR . '/includes/sp_auth.php';
require_once SP_BASE_DIR . '/includes/sp_ui.php';
require_once SP_BASE_DIR . '/includes/cms/v16.php';

/* backup + tulis berkas dengan validasi (PHP include / JSON decode);
   balik [ok, pesan]. Gagal validasi = berkas asli TIDAK pernah tersentuh. */
function sp_cms_write_php($path, $content, $label, $kind = 'php') {
    $dir = SP_BASE_DIR . '/data/tmp/backups';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $ext = $kind === 'json' ? '.new.json' : '.new.php';
    $tmp = SP_BASE_DIR . '/data/tmp/' . basename($path) . $ext;
    if (@file_put_contents($tmp, $content) === false) return [false, 'Gagal menulis berkas sementara (izin folder data/tmp?)'];
    if ($kind === 'json') {
        $chk = json_decode((string)@file_get_contents($tmp), true);
        if (!is_array($chk)) { @unlink($tmp); return [false, 'Validasi JSON gagal — berkas asli TIDAK diubah.']; }
    } else {
        $chk = @include $tmp;
        if (!is_array($chk)) { @unlink($tmp); return [false, 'Validasi PHP gagal — berkas asli TIDAK diubah.']; }
    }
    if (is_file($path)) @copy($path, $dir . '/' . basename($path) . '-' . date('Ymd-His') . '.bak');
    if (!@rename($tmp, $path)) { @unlink($tmp); return [false, 'Gagal menimpa berkas (izin?) — berkas asli aman.']; }
    @chmod($path, 0644);
    if (function_exists('sp_log_error')) sp_log_error('cms: ' . $label . ' disimpan');
    return [true, $label . ' tersimpan.'];
}

/* ---------- v16: titik AJAX (JSON) — sesi wajib; layar terkunci = HTTP 423 ---------- */
if (sp_cms_logged() && isset($_GET['ajax'])) { sp_cms16_ajax(); /* keluar dengan JSON */ }

/* ---------- STOK v11.3.0 + DATABASE v11.6.0: ekspor CSV (sebelum output apa pun) ---------- */
if (sp_cms_logged() && isset($_GET['export'])) {
    require_once SP_BASE_DIR . '/includes/sp_stock.php';
    if (in_array((string)$_GET['export'], ['tersedia', 'terjual', 'semua'], true)) {
        sp_stock_export_csv((string)$_GET['export']); /* streams CSV lalu exit */
    }
    /* v11.6.0 DATABASE: ekspor CSV hasil filter penjelajah database */
    if ((string)$_GET['export'] === 'db') {
        $f = sp_db_filters_from($_GET);
        sp_db_export($f); /* streams CSV lalu exit */
    }
    /* v12.0.0 MESIN OPS: ekspor CSV absensi (rekap bulan) & keuangan (pembukuan) */
    if ((string)$_GET['export'] === 'absensi') {
        require_once SP_BASE_DIR . '/includes/sp_absensi.php';
        sp_abs_export_csv((string)($_GET['bulan'] ?? date('Y-m')));
    }
    if ((string)$_GET['export'] === 'keuangan') {
        require_once SP_BASE_DIR . '/includes/sp_finance.php';
        sp_fin_export_csv(sp_fin_filters_from($_GET));
    }
    /* v14.1.0 NEXUS: ekspor CSV papan skor (rank + skor 0-100 + detail kinerja) */
    if ((string)$_GET['export'] === 'skor') {
        require_once SP_BASE_DIR . '/includes/sp_nexus.php';
        sp_nexus_export_csv((string)($_GET['bulan'] ?? date('Y-m')));
    }
    /* v16: ekspor tugas CSV, kalender iCal, unduh cadangan */
    if ((string)$_GET['export'] === 'tugas') {
        require_once SP_BASE_DIR . '/includes/sp_tugas.php';
        sp_tugas_export_csv();
    }
    if ((string)$_GET['export'] === 'kalender') {
        require_once SP_BASE_DIR . '/includes/sp_kalender.php';
        sp_kalender_kirim_ics((string)($_GET['bulan'] ?? date('Y-m')));
    }
    if ((string)$_GET['export'] === 'backup') {
        $bkX = basename((string)($_GET['f'] ?? ''));
        $bkF = SP_BASE_DIR . '/data/tmp/backups/' . $bkX;
        if ($bkX !== '' && strpos($bkX, '..') === false && is_file($bkF)) {
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . $bkX . '.bak"');
            header('Content-Length: ' . (string)(int)filesize($bkF));
            readfile($bkF);
        } else { http_response_code(404); echo 'Cadangan tidak ditemukan.'; }
        exit;
    }
}

/* ---------- PROSES AKSI POST (dulu, sebelum output apa pun) ---------- */
$msg = ''; $err = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['cms_action'])) {
    $act = (string)$_POST['cms_action'];
    if ($act === 'login') {
        if (!sp_cms_csrf_ok($_POST['csrf'] ?? '')) { $err = 'Sesi kedaluwarsa — coba lagi.'; }
        elseif (!sp_rate_limit('cms-login', 5, 600)) { $err = 'Terlalu banyak percobaan — tunggu 10 menit.'; }
        else {
            $auth = is_file(sp_cms_auth_file()) ? @include sp_cms_auth_file() : null;
            $u = (string)($_POST['cms_user'] ?? ''); $p = (string)($_POST['cms_pass'] ?? '');
            if (is_array($auth) && !empty($auth['user']) && !empty($auth['hash'])
                && hash_equals((string)$auth['user'], $u) && password_verify($p, (string)$auth['hash'])) {
                /* v16: 2FA aktif? → sandi benar baru setengah jalan: minta kode
                   autentikator (langkah kedua) sebelum sesi diakui penuh */
                $fa16 = sp_auth_2fa();
                if ($fa16['aktif']) {
                    session_regenerate_id(true);
                    $_SESSION['cms_pre'] = 1; $_SESSION['cms_pre_at'] = time();
                    unset($_SESSION['cms_csrf']);
                    header('Location: ' . url('/cms?otp=1')); exit;
                }
                session_regenerate_id(true);
                $_SESSION['cms_ok'] = 1; $_SESSION['cms_at'] = time();
                unset($_SESSION['cms_csrf']);
                header('Location: ' . url('/cms/dashboard')); exit;
            }
            $err = 'Username atau password salah.';
            if (function_exists('sp_log_error')) sp_log_error('cms: login gagal (' . strlen($p) . ' kar)');
        }
    } elseif ($act === 'setup') {
        /* v11.2.1: PEMASANGAN PERTAMA — hanya aktif saat data/cms_auth.php TIDAK ada.
           Berkas kredensial kini TIDAK lagi ikut repositori (deploy tidak pernah
           menimpa sandi pemilik lagi — satu keluarga dengan config-local.php);
           pemasangan baru membuat kredensial lewat form ini, sekali saja. */
        if (is_file(sp_cms_auth_file())) {
            $err = 'Kredensial sudah ada — silakan masuk lewat form di bawah.';
        } elseif (!sp_cms_csrf_ok($_POST['csrf'] ?? '')) {
            $err = 'Sesi kedaluwarsa — coba lagi.';
        } elseif (!sp_rate_limit('cms-setup', 5, 600)) {
            $err = 'Terlalu banyak percobaan — tunggu 10 menit.';
        } else {
            $u = trim((string)($_POST['cms_user'] ?? ''));
            $p = (string)($_POST['cms_pass'] ?? '');
            $p2 = (string)($_POST['cms_pass2'] ?? '');
            if ($u === '' || strlen($u) > 32 || !preg_match('/^[A-Za-z0-9._-]+$/', $u)) {
                $err = 'Username 1–32 karakter (huruf, angka, titik, garis bawah).';
            } elseif (strlen($p) < 8) {
                $err = 'Password minimal 8 karakter.';
            } elseif ($p !== $p2) {
                $err = 'Ulangi password tidak sama.';
            } else {
                [$okS, $pesanS] = sp_cms_write_php(sp_cms_auth_file(),
                    "<?php\n/* SEMESTA PERDANA — kredensial CMS — pemasangan pertama " . date('d-m-Y H:i') . " */\nreturn "
                    . var_export(['user' => $u, 'hash' => password_hash($p, PASSWORD_BCRYPT, ['cost' => 12])], true) . ";\n",
                    'Kredensial CMS');
                if ($okS) {
                    session_regenerate_id(true);
                    $_SESSION['cms_ok'] = 1; $_SESSION['cms_at'] = time();
                    unset($_SESSION['cms_csrf']);
                    header('Location: ' . url('/cms/dashboard')); exit;
                }
                $err = $pesanS;
            }
        }
    } elseif ($act === 'login_otp') {
        /* v16: langkah kedua login (2FA) — hanya sah bila sandi baru saja benar */
        if (empty($_SESSION['cms_pre']) || time() - (int)($_SESSION['cms_pre_at'] ?? 0) > 600) {
            unset($_SESSION['cms_pre'], $_SESSION['cms_pre_at']);
            $err = 'Sesi verifikasi kedaluwarsa — masuk ulang dari awal.';
        } elseif (!sp_cms_csrf_ok($_POST['csrf'] ?? '')) {
            $err = 'Sesi kedaluwarsa — coba lagi.';
        } elseif (!sp_rate_limit('cms-otp', 10, 600)) {
            $err = 'Terlalu banyak percobaan — tunggu 10 menit.';
        } else {
            $fa16 = sp_auth_2fa();
            if (!$fa16['aktif'] || sp_auth_totp_verify($fa16['secret'], (string)($_POST['cms_otp'] ?? ''))) {
                unset($_SESSION['cms_pre'], $_SESSION['cms_pre_at'], $_SESSION['cms_csrf']);
                $_SESSION['cms_ok'] = 1; $_SESSION['cms_at'] = time();
                header('Location: ' . url('/cms/dashboard')); exit;
            }
            if (function_exists('sp_log_error')) sp_log_error('cms: kode 2FA salah');
            $err = 'Kode 6 digit tidak cocok — cek jam HP/app autentikator lalu coba lagi.';
        }
    } elseif ($act === 'unlock') {
        /* v16: buka kunci layar (sesi tetap; sandi wajib) */
        [$okU16, $pU16] = sp_auth_unlock((string)($_POST['cms_pass'] ?? ''));
        if ($okU16) { header('Location: ' . url('/cms/dashboard')); exit; }
        $err = $pU16;
    } elseif ($act === 'lock') {
        /* v16: kunci layar (tombol/navbar atau skrip idle) — tanpa mengakhiri sesi */
        if (sp_cms_logged() && sp_cms_csrf_ok($_POST['csrf'] ?? '')) sp_auth_lock((string)($_POST['sumber'] ?? 'manual') === 'idle' ? 'idle' : 'manual');
        header('Location: ' . url('/cms/dashboard')); exit;
    } elseif (!sp_cms_logged()) {
        $err = 'Sesi habis — silakan login lagi.';
    } elseif (!sp_cms_csrf_ok($_POST['csrf'] ?? '')) {
        $err = 'Token form tidak sah — muat ulang halaman.';
    } elseif ($act === 'logout') {
        /* keluar tetap boleh walau layar terkunci (tombol "Keluar" di layar kunci) */
        $_SESSION = []; @session_destroy();
        header('Location: ' . url('/cms')); exit;
    } elseif (sp_auth_locked()) {
        $err = 'Layar TERKUNCI — masukkan sandi untuk melanjutkan.';
    } elseif (sp_cms16_action($act, $msg, $err)) {
        /* v16: aksi tugas/pesan/notifikasi/keamanan/pemeliharaan — ditangani includes/cms/v16.php */
    } elseif ($act === 'clear_cache') {
        $n = 0;
        foreach ((glob(SP_BASE_DIR . '/data/tmp/cache/*.html') ?: []) as $f) { @unlink($f); $n++; }
        $msg = 'Cache halaman dibersihkan (' . $n . ' berkas).';
    } elseif ($act === 'clear_log') {
        @unlink(SP_BASE_DIR . '/data/tmp/logs/errors.log');
        $msg = 'Log error dibersihkan.';
    } elseif ($act === 'save_config') {
        $new = $GLOBALS['CFG'];
        $t = function ($k, $def = '') { $v = trim((string)($_POST[$k] ?? $def)); return $v; };
        $i = function ($k, $def = 0, $min = 0, $max = 99999) { $v = (int)($_POST[$k] ?? $def); return max($min, min($max, $v)); };
        $new['site_name'] = mb_substr($t('site_name'), 0, 60) ?: 'SEMESTA PERDANA';
        $new['tagline'] = mb_substr($t('tagline'), 0, 120);
        $wa = preg_replace('/\D/', '', $t('wa_admin'));
        if (strlen($wa) < 9) { $err = 'Nomor WhatsApp admin tidak sah (pakai format 62…).'; }
        else $new['wa_admin'] = $wa;
        $cb = $t('canonical_base');
        if ($cb !== '' && !preg_match('#^https?://[a-z0-9.\-]+#i', $cb)) { $err = 'Canonical base harus berbentuk https://domain'; }
        else $new['canonical_base'] = rtrim($cb, '/');
        if ($err === '') {
            $new['per_page'] = $i('per_page', 12, 4, 48);
            /* v14.1.0 NEXUS: target penjualan bulanan kini bisa diedit pemilik
               langsung dari CMS (0 = otomatis 110% bulan lalu) */
            $new['nexus']['target_bulanan'] = max(0, min(9999999999, (int)($_POST['nexus_target'] ?? 0)));
            $new['live']['enabled'] = isset($_POST['live_enabled']);
            $new['live']['checkout'] = isset($_POST['live_checkout']);
            $new['live']['floor'] = $i('live_floor', 0, 0, 999);
            $new['seo']['google_site_verification'] = $t('seo_google');
            $new['seo']['bing_site_verification'] = $t('seo_bing');
            $new['seo']['yandex_site_verification'] = $t('seo_yandex');
            $new['seo']['indexnow_key'] = preg_replace('/[^a-z0-9\-]/i', '', $t('seo_indexnow'));
            $ak = $t('admin_key');
            if ($ak !== '' && strlen($ak) < 12) { $err = 'Kunci /admin minimal 12 karakter (atau kosongkan untuk mematikan /admin).'; }
            else $new['admin_key'] = $ak;
        }
        if ($err === '') {
            $new['markup']['default'] = $i('markup_default', 0, 0, 50);
            $mc = [];
            foreach (['ekor88', 'kembar', 'pasangan', 'berurutan', 'tahun'] as $ck) $mc[$ck] = $i('markup_' . $ck, 0, 0, 90);
            $new['markup']['cats'] = $mc;
            $cps = [];
            foreach (preg_split('/\r?\n/', (string)($_POST['coupons'] ?? '')) as $ln) {
                $ln = trim($ln); if ($ln === '') continue;
                $x = array_map('trim', explode('|', $ln));
                if (count($x) >= 2 && preg_match('/^[A-Z0-9]{3,32}$/i', $x[0]) && is_numeric($x[1])) {
                    $cps[] = ['code' => strtoupper($x[0]), 'pct' => (int)$x[1],
                              'until' => isset($x[2]) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $x[2]) ? $x[2] : '2027-12-31',
                              'min' => isset($x[3]) && is_numeric($x[3]) ? (int)$x[3] : 0,
                              'note' => isset($x[4]) ? mb_substr($x[4], 0, 80) : ''];
                }
            }
            $new['coupons'] = $cps;
            $refs = [];
            foreach (preg_split('/\r?\n/', (string)($_POST['referrals'] ?? '')) as $ln) {
                $ln = trim($ln); if ($ln === '') continue;
                $x = array_map('trim', explode('|', $ln));
                if (count($x) >= 2 && preg_match('/^[A-Za-z0-9]{2,32}$/', $x[0])) $refs[] = ['code' => strtoupper($x[0]), 'label' => mb_substr($x[1], 0, 80)];
            }
            $new['referrals'] = $refs;
            $sc = preg_split('/[\s,;]+/', $t('store_codes'));
            $scClean = [];
            foreach ($sc as $c) { $c = preg_replace('/[^A-Za-z0-9]/', '', $c); if ($c !== '') $scClean[] = $c; }
            if (count($scClean) >= 5) $new['store_codes'] = array_values($scClean);
            $bk = [];
            foreach (preg_split('/\r?\n/', (string)($_POST['bank_accounts'] ?? '')) as $ln) {
                $ln = trim($ln); if ($ln === '') continue;
                $x = array_map('trim', explode('|', $ln));
                if (count($x) >= 2) $bk[] = ['number' => mb_substr($x[0], 0, 30), 'holder' => mb_substr($x[1], 0, 40), 'primary' => (isset($x[2]) && $x[2] === '1')];
            }
            if ($bk) $new['bank_accounts'] = $bk;
            foreach (['tiktokshop', 'shopee', 'tokopedia', 'lazada'] as $mk) {
                $u2 = trim((string)($_POST['mk_' . $mk] ?? ''));
                if ($u2 !== '' && !preg_match('#^https://#i', $u2)) $u2 = '';
                if (isset($new['marketplace'][$mk])) $new['marketplace'][$mk]['url'] = $u2;
            }
            $acc = strtolower(ltrim($t('brand_accent'), '#'));
            $new['brand_accent'] = preg_match('/^[0-9a-f]{6}$/', $acc) ? '#' . $acc : '';
            $content = "<?php\n/** SEMESTA PERDANA — konfigurasi situs\n * v10.0.0 — diedit lewat CMS pada " . date('d-m-Y H:i') . ".\n * Komentar lengkap & dokumentasi setiap kunci: lihat config.php di repositori\n * (https://github.com/gunaracorp/semesta-perdana). Tipe & struktur kunci\n * dipertahankan persis — aplikasi membaca kunci-kunci ini di seluruh situs.\n */\nreturn " . var_export($new, true) . ";\n";
            [$ok, $pesan] = sp_cms_write_php(SP_BASE_DIR . '/config.php', $content, 'Pengaturan situs');
            $ok ? $msg = $pesan : $err = $pesan;
            if ($ok) { sp_cms_redirect('/cms/pengaturan'); }
        }
    } elseif ($act === 'save_number') {
        $id = (int)($_POST['num_id'] ?? 0);
        $harga = (int)($_POST['num_harga'] ?? -1);
        $st = strtoupper(trim((string)($_POST['num_status'] ?? '')));
        $kt = preg_replace('/[^A-Za-z0-9]/', '', (string)($_POST['num_kode'] ?? ''));
        if ($id <= 0 || $harga < 0 || !in_array($st, ['AVAILABLE', 'RESERVED', 'SOLD', 'HIDDEN'], true)) {
            $err = 'Data nomor tidak sah.';
        } else {
            $done = [];
            $cfgSrc = (string)($GLOBALS['CFG']['storage'] ?? 'auto');
            if (class_exists('PDO') && in_array('sqlite', PDO::getAvailableDrivers(), true) && is_file(SP_BASE_DIR . '/database/numbers.sqlite')) {
                try {
                    $pdo = new PDO('sqlite:' . SP_BASE_DIR . '/database/numbers.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                    if (in_array($cfgSrc, ['auto', 'sqlite'], true)) @$pdo->exec('PRAGMA query_only = 0');
                    else @$pdo->exec('PRAGMA query_only = 1');
                    $q = $pdo->prepare('UPDATE numbers SET harga=?, status=?, kode_toko=? WHERE id=?');
                    $q->execute([$harga, $st, $kt, $id]);
                    $done[] = 'SQLite (' . $q->rowCount() . ' baris)';
                } catch (Throwable $e2) { $err = 'SQLite gagal: ' . $e2->getMessage(); }
            }
            if ($err === '' && ($cfgSrc === 'mysql' || $cfgSrc === 'auto') && function_exists('sp_mysql_pdo') && ($pdoM = sp_mysql_pdo()) !== null) {
                try {
                    $q = $pdoM->prepare('UPDATE numbers SET harga=?, status=?, kode_toko=? WHERE id=?');
                    $q->execute([$harga, $st, $kt, $id]);
                    $done[] = 'MySQL (' . $q->rowCount() . ' baris)';
                } catch (Throwable $e3) { $done[] = 'MySQL dilewati: ' . $e3->getMessage(); }
            }
            if ($err === '' && $done) {
                foreach ((glob(SP_BASE_DIR . '/data/tmp/cache/*.html') ?: []) as $f) @unlink($f);
                $msg = 'Nomor #' . $id . ' diperbarui di ' . implode(' + ', $done) . '. Cache dibersihkan.';
                if (function_exists('sp_log_error')) sp_log_error('cms: nomor #' . $id . ' -> ' . $st . ' Rp' . $harga);
            } elseif ($err === '') {
                $err = 'Tidak ada sumber DB aktif yang bisa ditulis (mode csv hanya-baca). Nyalakan SQLite/MySQL untuk mengedit nomor.';
            }
        }
    } elseif ($act === 'stok_set') {
        /* v11.3.0 STOK: ubah status/harga satu nomor dari dashboard stok */
        require_once SP_BASE_DIR . '/includes/sp_stock.php';
        $no = preg_replace('/\D/', '', (string)($_POST['stok_nomor'] ?? ''));
        $st = strtoupper(trim((string)($_POST['stok_status'] ?? '')));
        $hRaw = trim((string)($_POST['stok_harga'] ?? ''));
        $harga = $hRaw !== '' ? max(0, (int)$hRaw) : null;
        if (strlen($no) < 9 || !in_array($st, ['AVAILABLE', 'RESERVED', 'SOLD', 'HIDDEN'], true)) {
            $err = 'Nomor atau status tidak sah.';
        } else {
            [$okS, $eS, $rep, $tot] = sp_stock_set_status([$no], $st, $harga);
            if (!$okS && $eS !== '') $err = $eS;
            elseif ($tot === 0) $err = 'Nomor tidak ditemukan di store aktif — ' . sp_stock_report_text($rep);
            else { sp_stock_clear_cache(); $msg = 'Nomor ' . fnum($no) . ' → ' . $st . ' ✓ (' . sp_stock_report_text($rep) . '). Cache halaman dibersihkan.'; }
        }
    } elseif ($act === 'stok_bulk') {
        /* v11.3.0 STOK: alat mingguan — tandai terjual/reservasi/aktif,
           restock (tambah/aktifkan ulang), atau hapus sekumpulan nomor.
           Format daftar: satu nomor per baris, opsional ",harga" / ";harga". */
        require_once SP_BASE_DIR . '/includes/sp_stock.php';
        $mode = (string)($_POST['stok_mode'] ?? '');
        $defH = max(0, (int)($_POST['stok_harga_def'] ?? 0));
        [$rows, $bad] = sp_stock_parse_numbers(preg_split('/\r?\n/', (string)($_POST['stok_lines'] ?? '')));
        if (!$rows) $err = 'Tidak ada nomor valid di daftar (satu nomor per baris, 9–13 digit; opsional ,harga).';
        elseif ($bad) $err = 'Ada baris format salah yang DILEWATI (contoh: ' . e(implode(' | ', array_slice($bad, 0, 3))) . ') — perbaiki lalu ulangi.';
        elseif (!in_array($mode, ['sold', 'reserved', 'available', 'restock', 'delete'], true)) $err = 'Mode aksi tidak dikenal.';
        else {
            if ($mode === 'restock') {
                $rows2 = array_map(function ($r) use ($defH) { return ['n' => $r['n'], 'h' => $r['h'] ?? ($defH > 0 ? $defH : null)]; }, $rows);
                [$okS, $eS, $rep, $ins, $upd] = sp_stock_upsert($rows2, 'AVAILABLE');
                if (!$okS && $eS !== '') $err = $eS;
                else { sp_stock_clear_cache(); $msg = '📦 Restock selesai: ' . count($rows2) . ' nomor diproses ✓ (' . $ins . ' insert + ' . $upd . ' update di seluruh store — ' . sp_stock_report_text($rep) . '). Katalog langsung memuat nomor baru.'; }
            } elseif ($mode === 'delete') {
                [$okS, $eS, $rep, $tot] = sp_stock_delete(array_map(function ($r) { return $r['n']; }, $rows));
                if (!$okS && $eS !== '') $err = $eS;
                elseif ($tot === 0) $err = 'Tidak ada yang terhapus (nomor tak ditemukan di store aktif) — ' . sp_stock_report_text($rep);
                else { sp_stock_clear_cache(); $msg = '🗑 ' . $tot . ' nomor dihapus dari katalog ✓ (' . sp_stock_report_text($rep) . '). Cache dibersihkan.'; }
            } else {
                $stMap = ['sold' => 'SOLD', 'reserved' => 'RESERVED', 'available' => 'AVAILABLE'];
                [$okS, $eS, $rep, $tot] = sp_stock_set_status(array_map(function ($r) { return $r['n']; }, $rows), $stMap[$mode], $mode === 'available' && $defH > 0 ? $defH : null);
                if (!$okS && $eS !== '') $err = $eS;
                elseif ($tot === 0) $err = 'Tidak ada yang berubah (nomor tak ditemukan di store aktif) — ' . sp_stock_report_text($rep);
                else {
                    sp_stock_clear_cache();
                    $lbl = ['sold' => 'TERJUAL', 'reserved' => 'RESERVASI', 'available' => 'TERSEDIA'][$mode];
                    $msg = count($rows) . ' nomor ditandai ' . $lbl . ' ✓ (' . sp_stock_report_text($rep) . '). Katalog otomatis menyesuaikan, cache dibersihkan.';
                }
            }
        }
    } elseif ($act === 'db_save') {
        /* v11.6.0 DATABASE: sunting satu nomor dari penjelajah database */
        require_once SP_BASE_DIR . '/includes/sp_stock.php';
        $id = (int)($_POST['db_id'] ?? 0);
        $fields = [];
        $st = strtoupper(trim((string)($_POST['db_status'] ?? '')));
        if (in_array($st, ['AVAILABLE', 'RESERVED', 'SOLD', 'HIDDEN'], true)) $fields['status'] = $st;
        $hRaw = trim((string)($_POST['db_harga'] ?? ''));
        if ($hRaw !== '' && (int)$hRaw >= 0) $fields['harga'] = (int)$hRaw;
        $op = preg_replace('/[^A-Za-z0-9 ]/', '', trim((string)($_POST['db_operator'] ?? '')));
        if ($op !== '') $fields['operator'] = $op;
        $cat = preg_replace('/[^a-z0-9_]/', '', strtolower(trim((string)($_POST['db_cat'] ?? ''))));
        if ($cat !== '') $fields['cat_primary'] = $cat;
        $kd = trim((string)($_POST['db_kode'] ?? ''));
        if (in_array($kd, (array)($GLOBALS['CFG']['store_codes'] ?? []), true)) $fields['kode_toko'] = $kd;
        if ($id <= 0 || !$fields) $err = 'Tidak ada perubahan yang valid untuk disimpan.';
        else {
            [$okS, $eS, $rep, $tot] = sp_db_save($id, $fields);
            if (!$okS && $eS !== '') $err = $eS;
            elseif ($tot === 0) $err = 'Nomor tidak ditemukan / tidak ada yang berubah — ' . sp_stock_report_text($rep);
            else {
                sp_stock_clear_cache();
                sp_db_audit('sunting #' . $id, implode(', ', array_keys($fields)) . ' → ' . $tot . ' baris');
                $msg = 'Perubahan tersimpan ✓ (' . sp_stock_report_text($rep) . '). Cache halaman dibersihkan.';
            }
        }
    } elseif ($act === 'db_repattern') {
        /* v11.6.0 DATABASE: hitung ulang kolom pola satu nomor (engine aplikasi) */
        require_once SP_BASE_DIR . '/includes/sp_stock.php';
        $id = (int)($_POST['db_id'] ?? 0);
        [$okS, $eS, $rep, $tot] = sp_db_repattern($id);
        if (!$okS && $eS !== '') $err = $eS;
        elseif ($tot === 0) $err = 'Tidak ada kolom pola yang berubah — ' . sp_stock_report_text($rep);
        else {
            sp_stock_clear_cache();
            sp_db_audit('hitung-ulang pola #' . $id, $tot . ' baris');
            $msg = 'Pola nomor dihitung ulang ✓ (' . sp_stock_report_text($rep) . ').';
        }
    } elseif ($act === 'db_delete1') {
        /* v11.6.0 DATABASE: hapus satu nomor langsung dari penjelajah */
        require_once SP_BASE_DIR . '/includes/sp_stock.php';
        $id = (int)($_POST['db_id'] ?? 0);
        $row = sp_db_row($id);
        if (!$row) $err = 'Nomor tidak ditemukan di database.';
        else {
            [$okS, $eS, $rep, $tot] = sp_stock_delete([(string)$row['nomor']]);
            if (!$okS && $eS !== '') $err = $eS;
            elseif ($tot === 0) $err = 'Tidak ada yang terhapus — ' . sp_stock_report_text($rep);
            else {
                sp_stock_clear_cache();
                sp_db_audit('hapus #' . $id, (string)$row['nomor']);
                $msg = 'Nomor ' . fnum((string)$row['nomor']) . ' dihapus dari katalog ✓ (' . sp_stock_report_text($rep) . ').';
            }
        }
    } elseif ($act === 'db_bulk') {
        /* v11.6.0 DATABASE: aksi massal atas HASIL FILTER penjelajah —
           berbatas aman 20.000 nomor/run + konfirmasi manual "YA" + audit */
        require_once SP_BASE_DIR . '/includes/sp_stock.php';
        $fB = sp_db_filters_from($_POST);
        $modeB = (string)($_POST['db_bulk_mode'] ?? '');
        $valB = trim((string)($_POST['db_bulk_value'] ?? ''));
        $confirmB = strtoupper(trim((string)($_POST['db_bulk_confirm'] ?? '')));
        if ($confirmB !== 'YA') $err = 'Konfirmasi wajib: ketik YA pada kotak konfirmasi sebelum menjalankan aksi massal.';
        elseif (!in_array($modeB, ['status', 'harga_set', 'harga_pct', 'delete'], true)) $err = 'Mode aksi massal tidak dikenal.';
        elseif ($modeB === 'status' && !in_array($valB, ['AVAILABLE', 'RESERVED', 'SOLD', 'HIDDEN'], true)) $err = 'Status massal tidak sah.';
        elseif ($modeB === 'harga_set' && (int)$valB < 0) $err = 'Harga massal tidak boleh negatif.';
        elseif ($modeB === 'harga_pct' && ((int)$valB < -95 || (int)$valB > 300)) $err = 'Persentase harga di luar batas (-95 s.d. 300).';
        else {
            [$okS, $eS, $rep, $tot] = sp_db_bulk($fB, $modeB, $valB);
            if (!$okS && $eS !== '') $err = $eS;
            elseif ($tot === 0) $err = 'Tidak ada nomor yang terdampak — ' . sp_stock_report_text($rep);
            else {
                sp_stock_clear_cache();
                sp_db_audit('massal ' . $modeB, $tot . ' nomor · filter: ' . substr(json_encode($fB, JSON_UNESCAPED_UNICODE), 0, 140));
                $msg = 'Aksi massal ' . ['status' => 'ubah status', 'harga_set' => 'pasang harga', 'harga_pct' => 'sesuaikan harga ±%', 'delete' => 'hapus'][$modeB] . ' selesai: ' . number_format((int)$tot, 0, ',', '.') . ' nomor terdampak ✓ (' . sp_stock_report_text($rep) . '). Cache dibersihkan.';
            }
        }
    } elseif ($act === 'abs_karyawan_add') {
        /* v12.0.0 MESIN OPS — absensi: tambah karyawan */
        require_once SP_BASE_DIR . '/includes/sp_absensi.php';
        [$okA, $pA] = sp_abs_karyawan_add((string)($_POST['abs_nama'] ?? ''), (string)($_POST['abs_jabatan'] ?? ''), (string)($_POST['abs_wa'] ?? ''), (string)($_POST['abs_kode'] ?? ''));
        $okA ? $msg = $pA : $err = $pA;
    } elseif ($act === 'abs_karyawan_set') {
        /* v12.0.0 MESIN OPS — absensi: ubah data / aktif-nonaktif karyawan */
        require_once SP_BASE_DIR . '/includes/sp_absensi.php';
        $fields = [];
        if (isset($_POST['abs_nama'])) $fields['nama'] = (string)$_POST['abs_nama'];
        if (isset($_POST['abs_jabatan'])) $fields['jabatan'] = (string)$_POST['abs_jabatan'];
        if (isset($_POST['abs_wa'])) $fields['wa'] = (string)$_POST['abs_wa'];
        if (isset($_POST['abs_kode'])) $fields['kode'] = (string)$_POST['abs_kode'];
        /* v15.2.0 NAMETAG SOSIAL: link media sosial — array sudah bersih dari
           sp_clean_input (rekursif); tiap kunci dirapikan & di-whitelist di
           mesin sp_abs_sosmed_* sebelum masuk kolom JSON */
        if (isset($_POST['abs_sosmed']) && is_array($_POST['abs_sosmed'])) {
            $fields['sosmed'] = $_POST['abs_sosmed'];
        }
        $fields['aktif'] = isset($_POST['abs_aktif']) ? 1 : 0;
        [$okA, $pA] = sp_abs_karyawan_set((int)($_POST['abs_id'] ?? 0), $fields);
        $okA ? $msg = $pA : $err = $pA;
    } elseif ($act === 'abs_karyawan_del') {
        require_once SP_BASE_DIR . '/includes/sp_absensi.php';
        [$okA, $pA] = sp_abs_karyawan_del((int)($_POST['abs_id'] ?? 0));
        $okA ? $msg = $pA : $err = $pA;
    } elseif ($act === 'abs_set') {
        /* v12.0.0 MESIN OPS — absensi: simpan kehadiran satu karyawan satu hari
           (keterlambatan dihitung otomatis dari batas 08:00) */
        require_once SP_BASE_DIR . '/includes/sp_absensi.php';
        [$okA, $pA] = sp_abs_mark(['tanggal' => (string)($_POST['abs_tanggal'] ?? ''), 'karyawan_id' => (int)($_POST['abs_id'] ?? 0),
                                   'status' => (string)($_POST['abs_status'] ?? ''), 'jam_masuk' => (string)($_POST['abs_masuk'] ?? ''),
                                   'jam_keluar' => (string)($_POST['abs_keluar'] ?? ''), 'catatan' => (string)($_POST['abs_catatan'] ?? '')]);
        $okA ? $msg = $pA : $err = $pA;
    } elseif ($act === 'abs_all_hadir') {
        /* v12.0.0 MESIN OPS — absensi: tandai SEMUA karyawan aktif HADIR */
        require_once SP_BASE_DIR . '/includes/sp_absensi.php';
        $mAll = trim((string)($_POST['abs_masuk'] ?? ''));
        [$okA, $pA] = sp_abs_mark_all((string)($_POST['abs_tanggal'] ?? ''), $mAll !== '' ? $mAll : sp_abs_jam_masuk());
        $okA ? $msg = $pA : $err = $pA;
    } elseif ($act === 'abs_scan') {
        /* v12.1.0 NAMETAG — absen cepat: ketik ID Pegawai / scan QR nametag (USB scanner) */
        require_once SP_BASE_DIR . '/includes/sp_absensi.php';
        [$okA, $pA] = sp_abs_scan((string)($_POST['abs_input'] ?? ''));
        $okA ? $msg = $pA : $err = $pA;
    } elseif ($act === 'abs_token_regen') {
        /* v12.1.0 NAMETAG — buat token tautan pribadi baru (tautan lama mati) */
        require_once SP_BASE_DIR . '/includes/sp_absensi.php';
        [$okA, $pA] = sp_abs_token_regen((int)($_POST['abs_id'] ?? 0));
        $okA ? $msg = $pA : $err = $pA;
    } elseif ($act === 'abs_foto_upload') {
        /* v13.0.0 FUTURA — foto profil karyawan (tampil di nametag elektronik) */
        require_once SP_BASE_DIR . '/includes/sp_absensi.php';
        [$okA, $pA] = sp_abs_foto_save((int)($_POST['abs_id'] ?? 0), $_FILES['abs_foto'] ?? null);
        $okA ? $msg = $pA : $err = $pA;
    } elseif ($act === 'abs_foto_del') {
        /* v13.0.0 FUTURA — hapus foto profil (kembali ke inisial) */
        require_once SP_BASE_DIR . '/includes/sp_absensi.php';
        [$okA, $pA] = sp_abs_foto_del((int)($_POST['abs_id'] ?? 0));
        $okA ? $msg = $pA : $err = $pA;
    } elseif ($act === 'wa_save') {
        /* v13.0.0 FUTURA — pengaturan gateway WhatsApp (file runtime rahasia) */
        require_once SP_BASE_DIR . '/includes/sp_wa.php';
        [$okA, $pA] = sp_wa_save($_POST);
        $okA ? $msg = $pA : $err = $pA;
    } elseif ($act === 'wa_test') {
        /* v13.0.0 FUTURA — pesan uji ke WA pemilik */
        require_once SP_BASE_DIR . '/includes/sp_wa.php';
        $sW = sp_wa_settings();
        if ($sW['wa_pemilik'] === '') {
            $err = 'Isi dulu "WA pemilik" lalu tekan Simpan Pengaturan.';
        } else {
            [$okA, $pA] = sp_wa_send($sW['wa_pemilik'], "🤖 *TES OTOMASI 2045*\nGateway berjalan — dari sini rekap bulanan & Sentinel Pagi akan dikirim.\n— *SEMESTA PERDANA*");
            $okA ? $msg = $pA : $err = $pA;
        }
    } elseif ($act === 'wa_kirim') {
        /* v13.0.0 FUTURA — kirim rekap bulanan SEKARANG (manual) */
        require_once SP_BASE_DIR . '/includes/sp_wa.php';
        $bW = (string)($_POST['wa_bulan'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}$/', $bW)) {
            $err = 'Bulan tidak sah.';
        } else {
            $hW = sp_wa_kirim_rekap_bulan($bW, false);
            $msg = 'Kirim rekap ' . $bW . ': ' . $hW['ringkas'] . ($hW['detail'] ? ' · ' . implode(' · ', array_slice($hW['detail'], 0, 5)) : '');
        }
    } elseif ($act === 'fin_add') {
        /* v12.0.0 MESIN OPS — keuangan: input manual penjualan / biaya */
        require_once SP_BASE_DIR . '/includes/sp_finance.php';
        [$okF, $pF] = sp_fin_add(['tanggal' => (string)($_POST['fin_tanggal'] ?? ''), 'jenis' => (string)($_POST['fin_jenis'] ?? 'PENJUALAN'),
                                  'nomor' => (string)($_POST['fin_nomor'] ?? ''), 'keterangan' => (string)($_POST['fin_ket'] ?? ''),
                                  'operator' => (string)($_POST['fin_op'] ?? ''), 'kode_toko' => (string)($_POST['fin_kode'] ?? ''),
                                  'metode' => (string)($_POST['fin_metode'] ?? 'Transfer'), 'harga' => (int)preg_replace('/\D/', '', (string)($_POST['fin_harga'] ?? '0')),
                                  'modal' => (int)preg_replace('/\D/', '', (string)($_POST['fin_modal'] ?? '0'))]); /* v16: masker ribuan → angka murni */
        $okF ? $msg = $pF : $err = $pF;
    } elseif ($act === 'fin_del') {
        require_once SP_BASE_DIR . '/includes/sp_finance.php';
        [$okF, $pF] = sp_fin_delete((int)($_POST['fin_id'] ?? 0));
        $okF ? $msg = $pF : $err = $pF;
    } elseif ($act === 'save_article') {
        $judul = trim((string)($_POST['art_judul'] ?? ''));
        $slugRaw = trim((string)($_POST['art_slug'] ?? ''));
        $slug = preg_replace('/[^a-z0-9\-]/', '', strtolower($slugRaw !== '' ? $slugRaw : $judul));
        $slug = trim(preg_replace('/-+/', '-', $slug), '-');
        $tgl = (string)($_POST['art_tgl'] ?? date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) $tgl = date('Y-m-d');
        $ringkas = trim((string)($_POST['art_ringkas'] ?? ''));
        $par = [];
        foreach (preg_split('/\r?\n\s*\r?\n/', (string)($_POST['art_paragraf'] ?? '')) as $pgh) {
            $pgh = trim(preg_replace('/\s+/', ' ', $pgh));
            if ($pgh !== '') $par[] = mb_substr($pgh, 0, 4000);
        }
        $kk = trim((string)($_POST['art_kata'] ?? ''));
        if ($judul === '' || $slug === '' || count($par) === 0) {
            $err = 'Judul, slug, dan minimal 1 paragraf wajib diisi.';
        } else {
            $j = ['slug' => $slug, 'judul' => mb_substr($judul, 0, 120), 'tgl' => $tgl,
                  'ringkas' => mb_substr($ringkas, 0, 300),
                  'paragraf' => array_slice($par, 0, 40),
                  'kata_kunci' => array_values(array_filter(array_map('trim', explode(',', mb_substr($kk, 0, 300))))),
                  'data' => null, 'dibuat' => date('Y-m-d'), 'oleh' => 'CMS v10'];
            $fpath = SP_BASE_DIR . '/data/artikel/' . $slug . '.json';
            [$ok, $pesan] = sp_cms_write_php($fpath, json_encode($j, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n", 'Artikel "' . $slug . '"', 'json');
            if ($ok) {
                sp_cms_reindex_artikel();
                $msg = 'Artikel tersimpan: ' . $slug;
                sp_cms_redirect('/cms/artikel');
            } else $err = $pesan;
        }
    } elseif ($act === 'delete_article') {
        $slug = preg_replace('/[^a-z0-9\-]/', '', (string)($_POST['art_slug_del'] ?? ''));
        $f = SP_BASE_DIR . '/data/artikel/' . $slug . '.json';
        if ($slug !== '' && is_file($f)) {
            @copy($f, SP_BASE_DIR . '/data/tmp/backups/' . $slug . '-' . date('Ymd-His') . '.json.bak');
            @unlink($f);
            sp_cms_reindex_artikel();
            $msg = 'Artikel dihapus: ' . $slug;
        } else $err = 'Artikel tidak ditemukan.';
    } elseif ($act === 'save_accent') {
        $acc = strtolower(ltrim(trim((string)($_POST['accent'] ?? '')), '#'));
        $new = $GLOBALS['CFG'];
        $new['brand_accent'] = preg_match('/^[0-9a-f]{6}$/', $acc) ? '#' . $acc : '';
        $content = "<?php\n/** SEMESTA PERDANA — konfigurasi situs\n * v10.0.0 — diedit lewat CMS pada " . date('d-m-Y H:i') . ".\n * Komentar lengkap & dokumentasi setiap kunci: lihat config.php di repositori.\n */\nreturn " . var_export($new, true) . ";\n";
        [$ok, $pesan] = sp_cms_write_php(SP_BASE_DIR . '/config.php', $content, 'Warna aksen');
        $ok ? $msg = $pesan : $err = $pesan;
        if ($ok) { sp_cms_redirect('/cms/tampilan'); }
    } elseif ($act === 'save_pass') {
        $old = (string)($_POST['pass_old'] ?? '');
        $n1 = (string)($_POST['pass_new'] ?? '');
        $n2 = (string)($_POST['pass_new2'] ?? '');
        $auth = is_file(sp_cms_auth_file()) ? @include sp_cms_auth_file() : null;
        $uNew = trim((string)($_POST['cms_user_new'] ?? ''));
        if (!is_array($auth) || !password_verify($old, (string)($auth['hash'] ?? ''))) {
            $err = 'Password lama salah.';
        } elseif (strlen($n1) < 8) {
            $err = 'Password baru minimal 8 karakter.';
        } elseif ($n1 !== $n2) {
            $err = 'Konfirmasi password tidak sama.';
        } else {
            $t2 = ['user' => ($uNew !== '' ? mb_substr($uNew, 0, 40) : (string)$auth['user']), 'hash' => password_hash($n1, PASSWORD_DEFAULT)];
            [$ok, $pesan] = sp_cms_write_php(sp_cms_auth_file(), "<?php\n/* SEMESTA PERDANA — kredensial CMS — diganti lewat CMS pada " . date('d-m-Y H:i') . " */\nreturn " . var_export($t2, true) . ";\n", 'Kredensial CMS');
            $ok ? $msg = $pesan : $err = $pesan;
        }
    }
}

function sp_cms_reindex_artikel() {
    $dir = SP_BASE_DIR . '/data/artikel';
    $items = [];
    foreach ((glob($dir . '/*.json') ?: []) as $f) {
        $j = json_decode((string)file_get_contents($f), true);
        if (is_array($j) && !empty($j['slug'])) $items[] = ['slug' => $j['slug'], 'judul' => (string)($j['judul'] ?? $j['slug']), 'tgl' => (string)($j['tgl'] ?? ''), 'ringkas' => (string)($j['ringkas'] ?? '')];
    }
    usort($items, function ($a, $b) { return strcmp($b['tgl'], $a['tgl']); });
    @file_put_contents($dir . '/index.json', json_encode(['artikel' => $items], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
}

/* v10.0.1: separator query aman utk redirect — url() bisa punya ?lang= (bahasa non-default)
   atau tidak (default) → '&' pada URL tanpa '?' membuat /cms/pengaturan&saved=1 tak cocok
   dengan regex rute (404 setelah simpan). Kini pemilihan ?/& otomatis. */
function sp_cms_redirect($path, $savedKey = 'saved') {
    $u = url($path);
    $u .= (strpos($u, '?') === false ? '?' : '&') . $savedKey . '=1';
    header('Location: ' . $u);
    exit;
}
/* ---------- RENDER ---------- */
$spTab = isset($GLOBALS['matches'][1]) ? (string)$GLOBALS['matches'][1] : 'dashboard';
if (!sp_cms_logged()) $spTab = 'login';
$spTabs = [
    'dashboard' => ['Dashboard', '⌂'],
    'pengaturan' => ['Pengaturan Situs', '⚙'],
    'nomor' => ['Nomor & Harga', '☰'],
    'stok' => ['Stok Mingguan', '📦'],
    'database' => ['Database', '🗄'],
    'absensi' => ['Absensi', '🧾'],
    'keuangan' => ['Keuangan', '💰'],
    'otomasi' => ['Otomasi 2045', '🤖'],
    'artikel' => ['Artikel', '✎'],
    'tampilan' => ['Warna Aksen', '◍'],
    'sandi' => ['Sandi & Akses', '★'],
    'log' => ['Log & Pemeliharaan', '❢'],
    /* v16.0.0 IMPERIUM: tab baru (pola AdminLTE v4 × Gentelella) */
    'tugas' => ['Tugas & Kanban', '✔'], 'kalender' => ['Kalender', '▦'], 'pesan' => ['Obrolan Tim', '✉'],
    'notifikasi' => ['Notifikasi', '🔔'], 'cari' => ['Pencarian Global', '🔍'],
];
if (!isset($spTabs[$spTab]) && $spTab !== 'login') $spTab = 'dashboard';
if (sp_cms_logged() && sp_auth_locked()) $spTab = 'lock'; /* v16: layar kunci */

$page = ['title' => 'CMS — ' . $CFG['site_name'], 'desc' => 'Panel kelola konten & data', 'path' => '/cms', 'nav' => '', 'body_class' => 'page-cms', 'noindex' => true,
         'head' => sp_ui_head()]; /* v16: kit UI + anti-kilat preferensi */
layout_header($page);
?>
<style>
  .cms-wrap{max-width:1060px;margin:0 auto}
  .cms-tabs{display:flex;gap:8px;flex-wrap:wrap;margin:18px 0 22px}
  .cms-tab{display:inline-flex;gap:7px;align-items:center;padding:9px 16px;border-radius:999px;border:1px solid var(--line2);color:var(--muted);font-weight:600;font-size:.86rem;background:var(--glass)}
  .cms-tab.cur{color:var(--acc-ink);background:linear-gradient(135deg,var(--acc-hi),var(--acc) 55%,var(--acc-deep));border-color:transparent}
  .cms-card{background:var(--panel);border:1px solid var(--line2);border-radius:var(--r-lg);padding:22px;margin-bottom:18px}
  .cms-card h3{font-family:var(--font-d);font-size:1.05rem;color:var(--acc2);margin-bottom:4px}
  .cms-card .hint{font-size:.78rem;color:var(--dim);margin-bottom:14px}
  .cms-form{display:grid;gap:12px}
  .cms-row{display:grid;grid-template-columns:230px 1fr;gap:12px;align-items:start}
  .cms-row>label{font-size:.84rem;color:var(--muted);padding-top:9px;font-weight:600}
  .cms-row .inp,.cms-row textarea,.cms-row select{width:100%;max-width:640px;background:var(--glass);border:1px solid var(--line2);border-radius:11px;color:var(--ink);padding:9px 12px;font-size:.9rem;font-family:inherit}
  .cms-row textarea{min-height:88px;font-family:ui-monospace,monospace;font-size:.82rem}
  .cms-acts{display:flex;gap:10px;flex-wrap:wrap;margin-top:16px}
  .cms-msg{border-radius:12px;padding:11px 16px;font-size:.88rem;font-weight:600;margin-bottom:16px;border:1px solid}
  .cms-msg.ok{color:var(--sp-ok);border-color:rgba(74,222,128,.4);background:rgba(74,222,128,.08)}
  .cms-msg.bad{color:var(--sp-bad);border-color:rgba(248,113,113,.4);background:rgba(248,113,113,.08)}
  .cms-kv{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin:6px 0 4px}
  .cms-kv>div{background:rgba(9,6,24,.5);border:1px solid var(--line2);border-radius:14px;padding:12px 14px}
  .cms-kv b{display:block;font-size:1.25rem;color:var(--acc2);font-family:var(--font-d)}
  .cms-kv span{font-size:.72rem;color:var(--dim);letter-spacing:.5px;text-transform:uppercase}
  .cms-table{width:100%;border-collapse:collapse;font-size:.85rem}
  .cms-table th,.cms-table td{border-bottom:1px solid var(--line2);padding:8px 10px;text-align:start}
  .cms-table th{color:var(--acc2);font-size:.72rem;text-transform:uppercase;letter-spacing:1px}
  .cms-login{max-width:420px;margin:4vh auto 0}
  @media(max-width:700px){.cms-row{grid-template-columns:1fr}.cms-row>label{padding-top:0}}
</style>
<?php if (!sp_cms_logged()): ?>
<div class="container"><div class="cms-wrap">
  <?php if (isset($_GET['batal'])) { unset($_SESSION['cms_pre'], $_SESSION['cms_pre_at']); header('Location: ' . url('/cms')); exit;} /* v16: batalkan langkah 2FA */ ?>
  <?php /* v14.0.0 NEXUS COMMAND — gerbang login futuristik: aurora berputar
     + medan bintang CSS murni (tanpa JS, hormat prefers-reduced-motion) */ ?>
  <style>
    .nx-gate{position:relative;max-width:424px;margin:7vh auto 0;border-radius:24px;padding:2px;background:linear-gradient(130deg,rgba(139,92,246,.75),rgba(37,99,235,.35) 40%,rgba(14,165,133,.45) 70%,rgba(139,92,246,.75));background-size:300% 300%;animation:nxGate 7s ease infinite}
    @keyframes nxGate{0%,100%{background-position:0% 50%}50%{background-position:100% 50%}}
    .nx-gate .cms-card{margin:0;border-radius:22px;position:relative;overflow:hidden;max-width:none}
    .nx-gate .cms-card::before{content:'';position:absolute;inset:0;background-image:radial-gradient(1.4px 1.4px at 18% 22%,rgba(139,92,246,.5) 50%,transparent 51%),radial-gradient(1.2px 1.2px at 70% 15%,rgba(255,255,255,.45) 50%,transparent 51%),radial-gradient(1.6px 1.6px at 82% 62%,rgba(14,165,133,.4) 50%,transparent 51%),radial-gradient(1px 1px at 32% 74%,rgba(255,255,255,.35) 50%,transparent 51%),radial-gradient(1.3px 1.3px at 55% 45%,rgba(139,92,246,.35) 50%,transparent 51%);animation:nxStars 3.4s ease-in-out infinite alternate;pointer-events:none}
    @keyframes nxStars{from{opacity:.45;transform:translateY(0)}to{opacity:1;transform:translateY(-3px)}}
    .nx-gate .cms-card>*{position:relative}
    .nx-gate h3{letter-spacing:.5px}
    .nx-gate .nt-nx{font-size:.6rem;letter-spacing:4px;text-transform:uppercase;color:var(--acc2)}
    @media(prefers-reduced-motion:reduce){.nx-gate{animation:none}.nx-gate .cms-card::before{animation:none}}
  </style>
  <?php /* v16: LANGKAH 2/2 login — kode 2FA (pola verify_2fa Gentelella) */ if (!empty($_SESSION['cms_pre'])): ?>
  <div class="nx-gate">
  <div class="cms-login cms-card" data-tools="off" style="margin-top:0">
    <p class="nt-nx">◆ NEXUS GATE 2145 · LANGKAH 2/2</p>
    <h3 style="font-size:1.3rem;display:flex;align-items:center;gap:8px"><?= sp_icon('shield', 22) ?> Verifikasi dua langkah</h3>
    <p class="hint">Sandi benar. Masukkan <b>kode 6 digit</b> dari aplikasi autentikator (Google Authenticator / Authy / 1Password) untuk akun <b><?= e(sp_auth_2fa()['user']) ?></b>.</p>
    <?php if ($err !== ''): ?><div class="cms-msg bad"><?= e($err) ?></div><?php endif; ?>
    <form method="post" action="<?= e(url('/cms')) ?>" class="cms-form" autocomplete="off">
      <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
      <input type="hidden" name="cms_action" value="login_otp">
      <div class="cms-row"><label>Kode 6 digit</label><input class="inp sp-otp" name="cms_otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code" placeholder="000000" aria-label="Kode 6 digit dari aplikasi autentikator"></div>
      <div class="cms-acts"><button class="btn btn-gold" type="submit">Verifikasi &amp; Masuk</button><a class="btn btn-ghost" href="<?= e(url('/cms?batal=1')) ?>">Batal — masuk ulang</a></div>
    </form>
    <p class="hint" style="margin-top:10px">Kode berubah tiap 30 detik. HP jam-nya meleset ±30 dtk masih diterima.</p>
  </div>
  </div>
  <?php else: ?>
  <div class="nx-gate">
  <div class="cms-login cms-card" data-tools="off" style="margin-top:0">
    <p class="nt-nx">◆ NEXUS GATE 2145</p>
    <h3 style="font-size:1.3rem">CMS Perdana</h3>
    <p class="hint">Panel kelola situs — khusus pemilik. <?= e($CFG['site_name']) ?> · v<?= e($CFG['app_version'] ?? '10.0.0') ?></p>
    <?php if ($err !== ''): ?><div class="cms-msg bad"><?= e($err) ?></div><?php endif; ?>
    <?php if (!is_file(sp_cms_auth_file())): ?>
    <?php /* v11.2.1: PEMASANGAN PERTAMA — kredensial tidak lagi ikut repo (deploy
       tidak pernah menimpa sandi pemilik); pemasangan baru membuatnya di sini. */ ?>
    <div class="cms-msg">Pemasangan pertama: kredensial CMS belum ada di server ini. Buat <b>username &amp; password</b> sekarang — sekali saja, tersimpan di server dan tidak pernah ditimpa deploy.</div>
    <form method="post" action="<?= e(url('/cms')) ?>" class="cms-form">
      <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
      <input type="hidden" name="cms_action" value="setup">
      <div class="cms-row"><label>Username</label><input class="inp" type="text" name="cms_user" required maxlength="32" autocomplete="username" autofocus></div>
      <div class="cms-row"><label>Password (min. 8)</label><input class="inp" type="password" name="cms_pass" required minlength="8" autocomplete="new-password"></div>
      <div class="cms-row"><label>Ulangi password</label><input class="inp" type="password" name="cms_pass2" required minlength="8" autocomplete="new-password"></div>
      <div class="cms-acts"><button class="btn btn-gold" type="submit">Buat Kredensial & Masuk</button>
      <a class="btn btn-ghost" href="<?= e(url('/')) ?>">Kembali ke situs</a></div>
    </form>
    <?php else: ?>
    <form method="post" action="<?= e(url('/cms')) ?>" class="cms-form">
      <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
      <input type="hidden" name="cms_action" value="login">
      <div class="cms-row"><label>Username</label><input class="inp" type="text" name="cms_user" required autocomplete="username" autofocus></div>
      <div class="cms-row"><label>Password</label><input class="inp" type="password" name="cms_pass" required autocomplete="current-password"></div>
      <div class="cms-acts"><button class="btn btn-gold" type="submit">Masuk CMS</button>
      <a class="btn btn-ghost" href="<?= e(url('/')) ?>">Kembali ke situs</a></div>
    </form>
    <?php endif; ?>
  </div>
  </div>
  <?php endif; ?>
</div></div>
<?php /* v16.0.0 IMPERIUM: kerangka CMS ala AdminLTE — sidebar + navbar + konten.
   Pesan/kesalahan ditampilkan sebagai alert oleh sp_ui_shell_open(). */ elseif (sp_auth_locked()): ?>
  <?php require SP_BASE_DIR . '/includes/cms/lock.php'; /* layar kunci (pola lockscreen) */ ?>
<?php else: ?>
  <?php sp_ui_shell_open($spTab, $msg, $err); ?>

<?php if (in_array($spTab, ['tugas', 'kalender', 'pesan', 'notifikasi', 'cari'], true)):
  /* v16: tab baru hidup di includes/cms/tab_*.php */
  require SP_BASE_DIR . '/includes/cms/tab_' . $spTab . '.php'; ?>
<?php elseif ($spTab === 'dashboard'):
  /* v14.0.0 NEXUS COMMAND — Command Center pemilik: satu layar untuk uang,
     tim, stok, dan mesin. Semua angka dihitung langsung dari mesin internal
     (sp_nexus.php) — tanpa layanan luar; store mati = kartu jujur kosong. */
  require_once SP_BASE_DIR . '/includes/sp_nexus.php';
  $idxAll = $GLOBALS['INDEX']; $total = count($idxAll);
  $src = $GLOBALS['SP_SRC'] ?? 'csv';
  $srcLbl = ['sqlite' => 'SQLite (utama)', 'mysql' => 'MySQL', 'csv-full' => 'CSV Penuh (jaring pengaman)', 'csv' => 'CSV 600 (FALLBACK!)'][$src] ?? $src;
  $srcBad = ($src === 'csv');
  $avail = 0; foreach ($idxAll as $x) if ($x['s'] === 'AVAILABLE') $avail++;
  $bkAktif = count(sp_bookings_active());
  $logN = count(sp_log_tail(200));
  /* inti NEXUS: KPI + seri 30 hari + target + kesehatan + garis waktu */
  $nx = sp_nexus_kpi();
  $nxSer = sp_nexus_sales_series(30);
  $nxTgt = sp_nexus_target();
  $nxH = sp_nexus_health();
  $nxTl = sp_nexus_timeline(10);
  $nxLead = sp_nexus_leaderboard(date('Y-m'));
  /* AURA: prediksi akhir bulan (regresi) + skor kesehatan 3 pilar */
  require_once SP_BASE_DIR . '/includes/sp_aura.php';
  $auPred = sp_aura_prediksi();
  $ser7 = array_slice(array_column($nxSer, 'penjualan'), -7);
  $rata7 = count($ser7) ? array_sum($ser7) / 7 : 0.0;
  $dayNx = sp_abs_day(date('Y-m-d'));
  $totAu = 0; $hAu = 0; $alAu = 0; $blAu = 0;
  foreach ($dayNx as $dAu) {
      if ((int)$dAu['aktif'] !== 1) continue;
      $totAu++;
      $stAu2 = (string)($dAu['status'] ?? '');
      if ($stAu2 === 'HADIR') $hAu++;
      elseif ($stAu2 === 'ALPHA') $alAu++;
      elseif ($stAu2 === '') $blAu++;
  }
  $khAu = $totAu > 0 ? 100 * $hAu / $totAu : 0.0;
  $auSkor = sp_aura_skor($khAu, $nx['hari_penjualan'], $rata7, $total > 0 ? 100 * $avail / $total : 0.0);
  $bulanNx = date('Y-m');
  $jamGreet = (int)date('G');
  $salamNx = $jamGreet < 11 ? 'Selamat pagi' : ($jamGreet < 15 ? 'Selamat siang' : ($jamGreet < 19 ? 'Selamat sore' : 'Selamat malam'));
  $hariIDNx = ['Sun' => 'Minggu', 'Mon' => 'Senin', 'Tue' => 'Selasa', 'Wed' => 'Rabu', 'Thu' => 'Kamis', 'Fri' => 'Jumat', 'Sat' => 'Sabtu'];
  $tglFullNx = ($hariIDNx[date('D')] ?? date('D')) . ', ' . date('d-m-Y');
?>
  <style>
    .nx-hero{position:relative;overflow:hidden;border-radius:20px;padding:20px 22px;margin-bottom:18px;background:linear-gradient(120deg,rgba(109,40,217,.14),rgba(37,99,235,.10) 45%,rgba(14,165,133,.10));border:1px solid var(--line2)}
    .nx-hero::before{content:'';position:absolute;inset:-40%;background:conic-gradient(from 0deg,transparent 0 78%,rgba(139,92,246,.13) 84%,transparent 90% 100%);animation:nxSpin 9s linear infinite;pointer-events:none}
    @keyframes nxSpin{to{transform:rotate(360deg)}}
    .nx-hero h2{font-family:var(--font-d);font-size:1.3rem;margin:2px 0 4px;letter-spacing:.5px}
    .nx-hero p{margin:0;font-size:.84rem;color:var(--muted)}
    .nx-chips{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
    .nx-chip{display:inline-flex;gap:6px;align-items:center;font-size:.74rem;font-weight:700;padding:5px 12px;border-radius:999px;border:1px solid var(--line2);background:var(--glass);color:var(--muted)}
    .nx-chip b{font-variant-numeric:tabular-nums;color:var(--ink)}
    .nx-ok{color:var(--sp-ok);border-color:rgba(34,197,94,.4);background:rgba(34,197,94,.08)}
    .nx-bad{color:var(--sp-bad);border-color:rgba(239,68,68,.4);background:rgba(239,68,68,.07)}
    .nx-warn{color:var(--sp-warn);border-color:rgba(245,158,11,.4);background:rgba(245,158,11,.08)}
    .nx-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(165px,1fr));gap:12px;margin-bottom:18px}
    .nx-kpi{position:relative;background:var(--panel);border:1px solid var(--line2);border-radius:16px;padding:14px 16px;overflow:hidden;opacity:0;transform:translateY(10px);animation:nxUp .5s ease forwards}
    .nx-kpi:nth-child(2){animation-delay:.05s}.nx-kpi:nth-child(3){animation-delay:.1s}.nx-kpi:nth-child(4){animation-delay:.15s}.nx-kpi:nth-child(5){animation-delay:.2s}.nx-kpi:nth-child(6){animation-delay:.25s}
    @keyframes nxUp{to{opacity:1;transform:none}}
    .nx-kpi b{display:block;font-size:1.25rem;font-variant-numeric:tabular-nums;color:var(--ink)}
    .nx-kpi span{font-size:.66rem;text-transform:uppercase;letter-spacing:1px;color:var(--muted)}
    .nx-kpi .nx-sub{font-size:.72rem;font-weight:600;margin-top:2px}
    .nx-kpi::after{content:'';position:absolute;left:0;top:0;height:100%;width:3px;background:linear-gradient(180deg,var(--acc),transparent)}
    .nx-anim{opacity:0;transform:translateY(10px);animation:nxUp .5s ease forwards}
    .nx-bar{height:10px;border-radius:999px;background:rgba(127,127,127,.16);overflow:hidden;margin-top:8px}
    .nx-bar i{display:block;height:100%;width:0;border-radius:999px;background:linear-gradient(90deg,var(--acc),var(--acc2));animation:nxBar 1s .25s ease forwards}
    @keyframes nxBar{to{width:var(--w)}}
    .nx-grid2{display:grid;grid-template-columns:1.6fr 1fr;gap:14px;align-items:stretch}
    @media(max-width:820px){.nx-grid2{grid-template-columns:1fr}}
    .nx-pilar{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}
    .nx-pilar div{flex:1;min-width:84px;background:var(--glass);border:1px solid var(--line2);border-radius:12px;padding:7px 9px;text-align:center}
    .nx-pilar b{display:block;font-size:1rem;font-variant-numeric:tabular-nums}
    .nx-pilar span{font-size:.62rem;text-transform:uppercase;letter-spacing:.5px;color:var(--muted)}
    .nx-ava{width:34px;height:34px;border-radius:50%;object-fit:cover;border:2px solid var(--line2)}
    .nx-ava-ini{display:inline-flex;width:34px;height:34px;border-radius:50%;align-items:center;justify-content:center;background:linear-gradient(135deg,var(--acc-hi),var(--acc-deep));color:#fff;font-weight:800;font-size:.9rem}
    .nx-abs{display:grid;grid-template-columns:repeat(auto-fill,minmax(155px,1fr));gap:8px}
    .nx-abs a{display:flex;gap:8px;align-items:center;background:var(--glass);border:1px solid var(--line2);border-radius:12px;padding:7px 10px;color:var(--ink);text-decoration:none}
    .nx-abs .st{font-size:.6rem;font-weight:800;padding:2px 8px;border-radius:999px;letter-spacing:.5px}
    .nx-tl{position:relative;margin:6px 0 0;padding-left:18px}
    .nx-tl::before{content:'';position:absolute;left:5px;top:4px;bottom:4px;width:2px;background:linear-gradient(180deg,var(--acc),transparent)}
    .nx-tl div{position:relative;padding:5px 0 5px 6px;font-size:.8rem;color:var(--muted)}
    .nx-tl div::before{content:'';position:absolute;left:-17px;top:11px;width:8px;height:8px;border-radius:50%;background:var(--acc)}
    .nx-tl b{color:var(--ink)}
    .nx-qa{display:flex;gap:8px;flex-wrap:wrap}
    @media(prefers-reduced-motion:reduce){.nx-kpi,.nx-anim{animation:none!important;opacity:1!important;transform:none!important}.nx-hero::before{animation:none!important}.nx-bar i{animation:none!important;width:var(--w)!important}}
  </style>
  <div class="nx-hero nx-anim">
    <p style="font-size:.7rem;letter-spacing:2.5px;text-transform:uppercase;color:var(--acc2);margin:0"><?= e($salamNx) ?>, Pemilik — <?= e($tglFullNx) ?></p>
    <h2>⌘ NEXUS COMMAND — Pusat Komando Pemilik</h2>
    <p>Satu layar untuk uang, tim, stok, dan mesin. Semua angka dihitung langsung dari mesin internal — bukan klaim. Situs v<?= e($CFG['app_version'] ?? '14.0.0') ?>.</p>
    <div class="nx-chips">
      <span class="nx-chip <?= $srcBad ? 'nx-bad' : 'nx-ok' ?>">Sumber data: <b><?= e($srcLbl) ?></b></span>
      <span class="nx-chip">Stok tersedia: <b><?= fmt_num($avail) ?></b></span>
      <span class="nx-chip">Booking aktif: <b><?= (int)$bkAktif ?></b></span>
      <span class="nx-chip <?= $logN > 0 ? 'nx-warn' : 'nx-ok' ?>">Log error: <b><?= (int)$logN ?></b></span>
      <span class="nx-chip <?= (int)$nxH['wa_aktif'] === 1 ? 'nx-ok' : '' ?>">Gateway WA: <b><?= (int)$nxH['wa_aktif'] === 1 ? 'AKTIF · ' . e($nxH['wa_provider']) : 'nonaktif' ?></b></span>
    </div>
  </div>
  <div class="nx-kpis">
    <div class="nx-kpi"><span>Penjualan hari ini</span><b class="nx-num" data-count="<?= (int)$nx['hari_penjualan'] ?>" data-pre="Rp ">Rp 0</b><div class="nx-sub" style="color:var(--muted)"><?= (int)$nx['hari_unit'] ?> unit terjual</div></div>
    <div class="nx-kpi"><span>Penjualan bulan ini</span><b class="nx-num" data-count="<?= (int)$nx['bulan_penjualan'] ?>" data-pre="Rp ">Rp 0</b><div class="nx-sub" style="color:<?= ($nx['delta_pct'] ?? 0) >= 0 ? 'var(--sp-ok)' : 'var(--sp-bad)' ?>"><?= $nx['delta_pct'] === null ? '— vs bulan lalu' : (($nx['delta_pct'] >= 0 ? '▲ +' : '▼ ') . (int)$nx['delta_pct'] . '% vs bulan lalu') ?></div></div>
    <div class="nx-kpi"><span>Laba bersih bulan ini</span><b class="nx-num" data-count="<?= (int)$nx['bulan_laba'] ?>" data-pre="Rp ">Rp 0</b><div class="nx-sub" style="color:var(--muted)">biaya Rp <?= number_format($nx['bulan_biaya'], 0, ',', '.') ?></div></div>
    <div class="nx-kpi"><span>Unit terjual bulan ini</span><b class="nx-num" data-count="<?= (int)$nx['bulan_unit'] ?>">0</b><div class="nx-sub" style="color:var(--muted)">rata Rp <?= number_format($nx['bulan_rata'], 0, ',', '.') ?>/nomor</div></div>
    <div class="nx-kpi"><span>Hari terbaik bulan ini</span><b class="nx-num" data-count="<?= (int)$nx['best']['penjualan'] ?>" data-pre="Rp ">Rp 0</b><div class="nx-sub" style="color:var(--muted)"><?= $nx['best']['tanggal'] !== '' ? e(sp_nexus_hari_pendek($nx['best']['tanggal']) . ' ' . date('d-m', strtotime($nx['best']['tanggal']))) : '—' ?></div></div>
    <div class="nx-kpi"><span>Streak penjualan</span><b><?= (int)$nx['streak_jual'] ?> hari 🔥</b><div class="nx-sub" style="color:var(--muted)">berturut-turut ada penjualan</div></div>
  </div>
  <div class="cms-card nx-anim" style="animation-delay:.1s">
    <h3>📈 Radar Penjualan 30 Hari · Target · Prediksi</h3>
    <p class="hint">Garis = penjualan per hari (30 hari terakhir) dari pembukuan nyata. Arahkan kursor ke titik untuk detail harian. Belum ada transaksi? Grafik jujur tampil datar.</p>
    <div class="nx-grid2">
      <div style="color:var(--acc)">
        <?= sp_nexus_svg_area($nxSer, 760, 210, 'nxmain') ?>
        <p class="hint" style="margin:6px 0 0">7 hari terakhir: <b>Rp <?= number_format((int)$nx['pen7'], 0, ',', '.') ?></b> · <?= (int)$nx['unit7'] ?> unit · rata <b>Rp <?= number_format((int)round($rata7), 0, ',', '.') ?></b>/hari</p>
        <div style="margin-top:8px;color:var(--acc2);max-width:300px">
          <?= sp_nexus_svg_bars(array_slice(array_column($nxSer, 'unit'), -7), 300, 52, 'nxunit') ?>
          <p class="hint" style="margin:4px 0 0">Unit terjual — 7 hari terakhir (batang per hari)</p>
        </div>
      </div>
      <div>
        <div style="display:flex;gap:14px;align-items:center">
          <span style="color:var(--acc);flex-shrink:0"><?= sp_nexus_svg_donut($nxTgt ? $nxTgt['pct'] : 0, 112, 'nxtgt', 'currentColor', 'progres') ?></span>
          <div style="flex:1;min-width:0">
            <b style="font-size:.95rem">Target <?= e($bulanNx) ?></b>
            <p class="hint" style="margin:2px 0"><?= $nxTgt ? 'Rp ' . number_format($nxTgt['tercapai'], 0, ',', '.') . ' / Rp ' . number_format($nxTgt['target'], 0, ',', '.') . ' (' . e($nxTgt['mode']) . ')' : 'Belum bisa dihitung — butuh data penjualan bulan lalu.' ?></p>
            <?php if ($nxTgt): ?>
            <p class="hint" style="margin:2px 0">Sisa Rp <?= number_format($nxTgt['sisa'], 0, ',', '.') ?> → ± Rp <?= number_format($nxTgt['per_hari_sisa'], 0, ',', '.') ?>/hari.</p>
            <div class="nx-bar" style="--w:<?= min(100, (int)$nxTgt['pct']) ?>%"><i></i></div>
            <?php endif; ?>
          </div>
        </div>
        <div style="display:flex;gap:14px;align-items:center;margin-top:16px">
          <span style="color:var(--acc2);flex-shrink:0"><?= sp_nexus_svg_donut((int)$auSkor['skor'], 112, 'nxskr', 'currentColor', 'sehat') ?></span>
          <div style="flex:1;min-width:0">
            <b style="font-size:.95rem">Skor kesehatan toko — <?= (int)$auSkor['skor'] ?>/100</b>
            <div class="nx-pilar">
              <div><b><?= (int)$auSkor['kehadiran'] ?>%</b><span>Kehadiran</span></div>
              <div><b><?= (int)$auSkor['penjualan'] ?>%</b><span>Penjualan</span></div>
              <div><b><?= (int)$auSkor['stok'] ?>%</b><span>Stok</span></div>
            </div>
            <?php $trenTxtNx = ''; if ($auPred) { $trenTxtNx = ' · tren ' . (($auPred['tren_harian'] >= 0) ? '▲ +' : '▼ ') . number_format(abs((float)$auPred['tren_harian']), 0, ',', '.') . '/hari'; } ?>
            <p class="hint" style="margin:6px 0 0">Prediksi akhir <?= e($bulanNx) ?>: <b><?= $auPred ? 'Rp ' . number_format($auPred['prediksi_akhir'], 0, ',', '.') : '—' ?></b><?= e($trenTxtNx) ?></p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="cms-card nx-anim" style="animation-delay:.15s">
    <h3>🧑‍🚀 Tim Hari Ini — kehadiran &amp; papan skor</h3>
    <p class="hint">Kehadiran langsung dari mesin absensi; klik kartu karyawan untuk membuka tab Absensi. Papan skor = kinerja bulan berjalan (skor 0–100: kehadiran 60% + jam kerja 25% − penalti telat/alpha).</p>
    <?php if ($totAu > 0): ?>
    <p class="hint" style="margin-bottom:8px">Hadir <b style="color:var(--sp-ok)"><?= $hAu ?>/<?= $totAu ?></b><?= $blAu > 0 ? ' · <b style="color:var(--sp-warn)">' . (int)$blAu . ' belum absen</b>' : '' ?><?= $alAu > 0 ? ' · <b style="color:var(--sp-bad)">' . (int)$alAu . ' alpha</b>' : '' ?> · batas jam masuk <?= e(sp_abs_jam_masuk()) ?></p>
    <div class="nx-abs">
      <?php foreach ($dayNx as $dAu): if ((int)$dAu['aktif'] !== 1) continue; $stNx = (string)$dAu['status'];
        $stBgNx = ['HADIR' => 'rgba(34,197,94,.14);color:var(--sp-ok)', 'IZIN' => 'rgba(245,158,11,.16);color:var(--sp-warn)', 'SAKIT' => 'rgba(59,130,246,.14);color:var(--sp-info)', 'CUTI' => 'rgba(139,92,246,.16);color:var(--sp-vio)', 'ALPHA' => 'rgba(239,68,68,.14);color:var(--sp-bad)'][$stNx] ?? 'rgba(127,127,127,.14);color:var(--muted)'; ?>
      <a href="<?= e(url('/cms/absensi?v=hari')) ?>">
        <?php $fuNx = sp_abs_foto_data_uri((int)$dAu['id'], true, 120000); ?>
        <?php if ($fuNx !== ''): ?><img class="nx-ava" src="<?= $fuNx ?>" alt=""><?php else: ?><span class="nx-ava-ini"><?= e(mb_strtoupper(mb_substr((string)$dAu['nama'], 0, 1))) ?></span><?php endif; ?>
        <span style="flex:1;min-width:0"><b style="font-size:.82rem;display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e((string)$dAu['nama']) ?></b><span style="font-size:.68rem;color:var(--muted)"><?= e((string)$dAu['kode']) ?></span></span>
        <span class="st" style="background:<?= e($stBgNx) ?>"><?= e($stNx !== '' ? $stNx : '—') ?></span>
      </a>
      <?php endforeach; ?>
    </div>
    <?php else: ?><p class="m-note">Belum ada karyawan aktif — tambahkan di tab 🧾 Absensi › Karyawan.</p><?php endif; ?>
    <?php if ($nxLead): ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;margin-top:14px">
      <?php $podNx = array_slice($nxLead, 0, 3); $medNx = ['🥇', '🥈', '🥉']; $iNx = 0; foreach ($podNx as $pNx): ?>
      <div style="background:var(--glass);border:1px solid var(--line2);border-radius:14px;padding:10px 12px">
        <b><?= $medNx[$iNx] ?> <?= e($pNx['nama']) ?></b>
        <p class="hint" style="margin:3px 0 0">Skor <b><?= (int)$pNx['skor'] ?>/100</b> · hadir <?= (int)$pNx['hadir'] ?> hari · telat <?= (int)$pNx['telat_kali'] ?>× · <?= e(number_format((float)$pNx['jam'], 1, ',', '.')) ?> jam</p>
        <div class="nx-bar" style="--w:<?= min(100, (int)$pNx['pct']) ?>%"><i></i></div>
      </div>
      <?php $iNx++; endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="nx-qa" style="margin-top:12px">
      <a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/absensi?v=skor')) ?>">🏆 Papan skor lengkap</a>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/absensi?v=hari')) ?>">🧾 Absen hari ini</a>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/keuangan')) ?>">💰 Pembukuan</a>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/stok')) ?>">📦 Kelola stok</a>
    </div>
  </div>

  <div class="nx-grid2" style="margin-bottom:18px">
    <div class="cms-card nx-anim" style="animation-delay:.2s;margin-bottom:0">
      <h3>⏱ Garis waktu aktivitas</h3>
      <p class="hint">Gabungan audit keuangan, absensi, database &amp; otomasi — 10 kejadian terakhir (tanpa data pribadi).</p>
      <?php /* v16: timeline bergaya AdminLTE — node ikon per sumber + pemisah hari */ ?>
      <?= sp_ui_timeline($nxTl, 'Belum ada aktivitas tercatat — mulai dengan mengabsen tim atau mencatat transaksi.') ?>
    </div>
    <div class="cms-card nx-anim" style="animation-delay:.25s;margin-bottom:0">
      <h3>🩺 Status mesin</h3>
      <p class="hint">Kondisi nyata semua lapisan pada <?= e($nxH['waktu']) ?>. Bila sumber data merah, buka <a href="<?= e(url('/status')) ?>" style="color:var(--acc2)">/status</a> untuk langkah perbaikan.</p>
      <div class="nx-chips" style="margin-top:0">
        <span class="nx-chip <?= $nxH['sqlite_ok'] ? 'nx-ok' : 'nx-bad' ?>">SQLite: <b><?= $nxH['sqlite_ok'] ? 'SIAP' : 'MATI' ?></b></span>
        <span class="nx-chip <?= $nxH['mysql_ok'] ? 'nx-ok' : '' ?>">MySQL: <b><?= $nxH['mysql_ok'] ? 'TERSAMBUNG' : 'belum tersambung' ?></b></span>
        <span class="nx-chip">Mode storage: <b><?= e($nxH['storage']) ?></b></span>
        <span class="nx-chip <?= $nxH['log_err'] > 0 ? 'nx-warn' : 'nx-ok' ?>">Log error: <b><?= (int)$nxH['log_err'] ?></b></span>
        <span class="nx-chip">Foto karyawan: <b><?= (int)$nxH['foto'] ?></b></span>
        <span class="nx-chip">data/tmp: <b><?= (int)$nxH['tmp_kb'] ?> KB</b></span>
        <span class="nx-chip">PHP: <b><?= e($nxH['php']) ?></b></span>
        <span class="nx-chip">Versi: <b>v<?= e($nxH['versi']) ?></b></span>
      </div>
      <div class="nx-qa" style="margin-top:14px">
        <form method="post" action="<?= e(url('/cms/dashboard')) ?>"><input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>"><input type="hidden" name="cms_action" value="clear_cache"><button class="btn btn-ghost btn-sm" type="submit">Bersihkan cache halaman</button></form>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/status')) ?>">Buka /status</a>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/katalog')) ?>">Buka katalog</a>
      </div>
      <p class="hint" style="margin-top:12px">Rantai sumber: SQLite → MySQL → CSV penuh 177.855 → CSV 600. Turun ke 600 butuh EMPAT kegagalan sekaligus — dan tetap dengan banner darurat, bukan diam-diam.</p>
    </div>
  </div>
  <?php require SP_BASE_DIR . '/includes/cms/part_dash_widgets.php'; /* v16: tugas terdekat + kalender mini + obrolan (pola dashboard AdminLTE) */ ?>
  <script>
  (function () {
    /* angka KPI: hitung naik halus (count-up easing) */
    document.querySelectorAll('.nx-num[data-count]').forEach(function (el) {
      var target = parseInt(el.getAttribute('data-count'), 10) || 0, pre = el.getAttribute('data-pre') || '', t0 = null, dur = 1000;
      function fmt(v) { return pre + Math.round(v).toLocaleString('id-ID'); }
      if (!target) { el.textContent = fmt(0); return; }
      function step(ts) { if (!t0) t0 = ts; var p = Math.min(1, (ts - t0) / dur), e2 = 1 - Math.pow(1 - p, 3); el.textContent = fmt(target * e2); if (p < 1) requestAnimationFrame(step); }
      requestAnimationFrame(step);
    });
  })();
  </script>

<?php elseif ($spTab === 'pengaturan'): $C = $GLOBALS['CFG']; ?>
  <div class="cms-card">
    <h3>Pengaturan umum</h3>
    <p class="hint">Tersimpan ke config.php dengan cadangan otomatis + validasi (gagal = tak berubah). Cache halaman dibersihkan otomatis setelah simpan.</p>
    <form method="post" action="<?= e(url('/cms/pengaturan')) ?>" class="cms-form">
      <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
      <input type="hidden" name="cms_action" value="save_config">
      <div class="cms-row"><label>Nama situs</label><input class="inp" type="text" name="site_name" value="<?= e($C['site_name']) ?>" maxlength="60"></div>
      <div class="cms-row"><label>Tagline</label><input class="inp" type="text" name="tagline" value="<?= e($C['tagline']) ?>" maxlength="120"></div>
      <div class="cms-row"><label>WA admin (62…)</label><input class="inp" type="text" name="wa_admin" value="<?= e($C['wa_admin']) ?>" maxlength="16"></div>
      <div class="cms-row"><label>Domain kanonik</label><input class="inp" type="text" name="canonical_base" value="<?= e($C['canonical_base']) ?>" placeholder="https://domain"></div>
      <div class="cms-row"><label>Nomor per halaman</label><input class="inp" type="number" name="per_page" value="<?= (int)$C['per_page'] ?>" min="4" max="48"></div>
      <div class="cms-row"><label>Target penjualan bulanan<br><span style="font-weight:400;font-size:.72rem">Rupiah · 0 = otomatis (110% bulan lalu) · tampil di dashboard NEXUS</span></label>
        <input class="inp" type="number" name="nexus_target" value="<?= (int)($C['nexus']['target_bulanan'] ?? 0) ?>" min="0" max="9999999999" step="100000" style="max-width:240px" inputmode="numeric"></div>
      <div class="cms-row"><label>Widget pengunjung live</label>
        <span style="display:flex;gap:18px;align-items:center;padding-top:8px;flex-wrap:wrap">
          <label class="sp-switch"><input type="checkbox" name="live_enabled" <?= !empty($C['live']['enabled']) ? 'checked' : '' ?>><span class="sp-sw"></span>aktif</label>
          <label class="sp-switch"><input type="checkbox" name="live_checkout" <?= !empty($C['live']['checkout']) ? 'checked' : '' ?>><span class="sp-sw"></span>notifikasi checkout</label>
          <span>Floor: <input type="number" name="live_floor" value="<?= (int)($C['live']['floor'] ?? 0) ?>" min="0" max="999" style="width:80px;background:var(--glass);border:1px solid var(--line2);border-radius:9px;color:var(--ink);padding:6px 10px"></span>
        </span></div>
      <div class="cms-row"><label>Markup harga (%)</label>
        <span style="display:flex;gap:10px;flex-wrap:wrap;padding-top:6px">
          <?php /* v11.2.3a FIX BUG CMS: array_merge+array_map dulu menghilangkan kunci
             string kategori (ekor88/kembar/...) → form merender name="markup_0..4"
             sementara handler membaca markup_ekor88 dst → markup kategori tak
             pernah tersimpan & nilai tersimpan tak tampil. Sekarang kunci dipertahankan. */ ?>
          <?php foreach (array_merge(['default' => 'Default'], array_combine(array_keys($C['markup']['cats']), array_map(function ($k) { return t('cats.' . $k); }, array_keys($C['markup']['cats'])))) as $mk => $ml): ?>
          <span style="font-size:.8rem;color:var(--muted)"><?= e(is_string($ml) ? $ml : $ml) ?>: <input type="number" name="markup_<?= e($mk) ?>" value="<?= (int)($mk === 'default' ? $C['markup']['default'] : ($C['markup']['cats'][$mk] ?? 0)) ?>" min="0" max="90" style="width:70px;background:var(--glass);border:1px solid var(--line2);border-radius:9px;color:var(--ink);padding:6px 8px"></span>
          <?php endforeach; ?>
        </span></div>
      <div class="cms-row"><label>Kupon<br><span style="font-weight:400;font-size:.72rem">kode|persen|sd-YYYY-MM-DD|min|catatan</span></label>
        <textarea name="coupons"><?php foreach (($C['coupons'] ?? []) as $cp) echo e($cp['code'] . '|' . $cp['pct'] . '|' . $cp['until'] . '|' . $cp['min'] . '|' . ($cp['note'] ?? '')) . "\n"; ?></textarea></div>
      <div class="cms-row"><label>Kode referral<br><span style="font-weight:400;font-size:.72rem">kode|label</span></label>
        <textarea name="referrals"><?php foreach (($C['referrals'] ?? []) as $rf) echo e($rf['code'] . '|' . $rf['label']) . "\n"; ?></textarea></div>
      <div class="cms-row"><label>Kode toko<br><span style="font-weight:400;font-size:.72rem">pisah koma (min. 5)</span></label>
        <input class="inp" type="text" name="store_codes" value="<?= e(implode(',', (array)($C['store_codes'] ?? []))) ?>"></div>
      <div class="cms-row"><label>Rekening resmi<br><span style="font-weight:400;font-size:.72rem">nomor|pemilik|1 utk utama</span></label>
        <textarea name="bank_accounts"><?php foreach (($C['bank_accounts'] ?? []) as $ba) echo e($ba['number'] . '|' . $ba['holder'] . '|' . (!empty($ba['primary']) ? '1' : '0')) . "\n"; ?></textarea></div>
      <div class="cms-row"><label>Marketplace URL<br><span style="font-weight:400;font-size:.72rem">kosong = chip "Segera"</span></label>
        <span class="cms-form" style="gap:8px">
          <?php foreach (['tiktokshop' => 'TikTok Shop', 'shopee' => 'Shopee', 'tokopedia' => 'Tokopedia', 'lazada' => 'Lazada'] as $mk => $ml): ?>
          <input class="inp" type="url" name="mk_<?= e($mk) ?>" placeholder="<?= e($ml) ?> — https://…" value="<?= e($C['marketplace'][$mk]['url'] ?? '') ?>" style="max-width:640px">
          <?php endforeach; ?>
        </span></div>
      <div class="cms-row"><label>SEO verifikasi</label>
        <span class="cms-form" style="gap:8px">
          <input class="inp" type="text" name="seo_google" placeholder="Google Search Console" value="<?= e($C['seo']['google_site_verification'] ?? '') ?>">
          <input class="inp" type="text" name="seo_bing" placeholder="Bing Webmaster" value="<?= e($C['seo']['bing_site_verification'] ?? '') ?>">
          <input class="inp" type="text" name="seo_yandex" placeholder="Yandex Webmaster" value="<?= e($C['seo']['yandex_site_verification'] ?? '') ?>">
          <input class="inp" type="text" name="seo_indexnow" placeholder="Kunci IndexNow" value="<?= e($C['seo']['indexnow_key'] ?? '') ?>">
        </span></div>
      <div class="cms-row"><label>Kunci /admin<br><span style="font-weight:400;font-size:.72rem">min. 12 kar; kosong = /admin mati</span></label>
        <input class="inp" type="text" name="admin_key" value="<?= e($C['admin_key'] ?? '') ?>" autocomplete="off"></div>
      <div class="cms-acts"><button class="btn btn-gold" type="submit">Simpan Pengaturan</button></div>
    </form>
  </div>

<?php elseif ($spTab === 'nomor'): ?>
  <?php
    $q = preg_replace('/\D/', '', (string)($_GET['q'] ?? ''));
    $res = [];
    if (class_exists('PDO') && in_array('sqlite', PDO::getAvailableDrivers(), true) && is_file(SP_BASE_DIR . '/database/numbers.sqlite')) {
      try {
        $pdo = new PDO('sqlite:' . SP_BASE_DIR . '/database/numbers.sqlite', null, null, [PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        if ($q !== '') { $stq = $pdo->prepare('SELECT id, nomor, harga, status, kode_toko FROM numbers WHERE nomor LIKE ? ORDER BY nomor LIMIT 15'); $stq->execute(['%' . $q . '%']); }
        else { $stq = $pdo->query('SELECT id, nomor, harga, status, kode_toko FROM numbers WHERE status = "AVAILABLE" ORDER BY id DESC LIMIT 15'); }
        $res = $stq ? $stq->fetchAll() : [];
      } catch (Throwable $e5) { $res = []; }
    }
  ?>
  <div class="cms-card">
    <h3>Cari & edit nomor</h3>
    <p class="hint">Ubah harga (Rp, angka), status, dan kode toko. Tersimpan langsung ke SQLite (dan MySQL bila aktif); cache halaman otomatis dibersihkan. Mode CSV 600 hanya-baca.</p>
    <form method="get" action="<?= e(url('/cms/nomor')) ?>" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px">
      <input class="inp" type="text" name="q" value="<?= e($q) ?>" placeholder="Cari potongan nomor, mis. 8881" style="max-width:280px;background:var(--glass);border:1px solid var(--line2);border-radius:11px;color:var(--ink);padding:9px 12px">
      <button class="btn btn-ghost btn-sm" type="submit">Cari</button>
    </form>
    <?php if ($res): ?>
    <div class="sp-table-wrap"><table class="cms-table sp-table">
      <tr><th>Nomor</th><th data-sort="off">Status</th><th data-sort="t">Harga</th><th>Toko</th><th data-sort="off">Aksi</th></tr>
      <?php foreach ($res as $r): ?>
      <tr>
        <form method="post" action="<?= e(url('/cms/nomor')) ?>">
        <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
        <input type="hidden" name="cms_action" value="save_number">
        <input type="hidden" name="num_id" value="<?= (int)$r['id'] ?>">
        <td style="direction:ltr"><b><?= e(fnum($r['nomor'])) ?></b> <span style="color:var(--dim);font-size:.72rem">#<?= (int)$r['id'] ?></span></td>
        <td><select name="num_status" style="background:var(--glass);border:1px solid var(--line2);border-radius:9px;color:var(--ink);padding:6px 8px">
          <?php foreach (['AVAILABLE', 'RESERVED', 'SOLD', 'HIDDEN'] as $opt): ?>
          <option value="<?= $opt ?>" <?= $r['status'] === $opt ? 'selected' : '' ?>><?= $opt ?></option>
          <?php endforeach; ?>
        </select></td>
        <td><input type="number" name="num_harga" value="<?= (int)$r['harga'] ?>" min="0" step="1000" style="width:130px;background:var(--glass);border:1px solid var(--line2);border-radius:9px;color:var(--ink);padding:6px 8px"></td>
        <td><input type="text" name="num_kode" value="<?= e($r['kode_toko']) ?>" maxlength="8" style="width:80px;background:var(--glass);border:1px solid var(--line2);border-radius:9px;color:var(--ink);padding:6px 8px"></td>
        <td><button class="btn btn-gold btn-sm" type="submit">Simpan</button></td>
        </form>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <?php else: ?><p class="m-note">Tidak ada hasil / SQLite tidak aktif.</p><?php endif; ?>
  </div>

<?php elseif ($spTab === 'stok'):
  /* v11.3.0 STOK MINGGUAN — dashboard kelola stok nomor pemilik */
  require_once SP_BASE_DIR . '/includes/sp_stock.php';
  $sqGrep = preg_replace('/\D/', '', (string)($_GET['q'] ?? ''));
  $sst = (string)($_GET['st'] ?? '');
  if (!in_array($sst, ['AVAILABLE', 'RESERVED', 'SOLD', 'HIDDEN'], true)) $sst = '';
  $hal = max(1, (int)($_GET['hal'] ?? 1));
  $per = 25;
  [$srows, $stotal, $spri] = sp_stock_search($sqGrep, $sst, $per, ($hal - 1) * $per);
  $stat = sp_stock_stats();
  [$mok, $mwhy] = sp_stock_mysql_ok();
  $spages = max(1, (int)ceil($stotal / $per));
  $recent = sp_stock_recent(10);
  $skChip = ['AVAILABLE' => 'sk-avail', 'RESERVED' => 'sk-resv', 'SOLD' => 'sk-sold', 'HIDDEN' => 'sk-hid'];
  $skLbl = ['AVAILABLE' => 'TERSEDIA', 'RESERVED' => 'RESERVASI', 'SOLD' => 'TERJUAL', 'HIDDEN' => 'SEMBUNYI'];
?>
  <style>
    .stok-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:14px 0 4px}
    .stok-stat{background:var(--panel);border:1px solid var(--line2);border-radius:16px;padding:14px 16px;opacity:0;transform:translateY(10px);animation:stokUp .5s ease forwards}
    .stok-stat:nth-child(2){animation-delay:.06s}.stok-stat:nth-child(3){animation-delay:.12s}.stok-stat:nth-child(4){animation-delay:.18s}.stok-stat:nth-child(5){animation-delay:.24s}
    @keyframes stokUp{to{opacity:1;transform:none}}
    .stok-stat b{display:block;font-size:1.5rem;font-variant-numeric:tabular-nums;color:var(--ink)}
    .stok-stat span{font-size:.72rem;text-transform:uppercase;letter-spacing:1px;color:var(--muted)}
    .sk-chip{display:inline-block;padding:3px 10px;border-radius:999px;font-size:.7rem;font-weight:700;letter-spacing:.5px}
    .sk-avail{background:rgba(34,197,94,.16);color:var(--sp-ok)}.sk-resv{background:rgba(245,158,11,.18);color:var(--sp-warn)}
    .sk-sold{background:rgba(239,68,68,.16);color:var(--sp-bad)}.sk-hid{background:rgba(113,113,122,.2);color:#71717a}
    .stok-src{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
    .stok-src span{font-size:.74rem;padding:5px 12px;border-radius:999px;border:1px solid var(--line2);color:var(--muted)}
    .stok-src .on{color:var(--sp-ok);border-color:rgba(34,197,94,.4);background:rgba(34,197,94,.08)}
    .stok-src .off{color:var(--sp-bad);border-color:rgba(239,68,68,.35);background:rgba(239,68,68,.06)}
    .stok-rows tr{animation:stokUp .35s ease forwards;opacity:0}
    .stok-rows tr:nth-child(1){animation-delay:.02s}.stok-rows tr:nth-child(2){animation-delay:.05s}.stok-rows tr:nth-child(3){animation-delay:.08s}.stok-rows tr:nth-child(4){animation-delay:.11s}.stok-rows tr:nth-child(5){animation-delay:.14s}.stok-rows tr:nth-child(6){animation-delay:.17s}.stok-rows tr:nth-child(7){animation-delay:.2s}.stok-rows tr:nth-child(8){animation-delay:.23s}.stok-rows tr:nth-child(9){animation-delay:.26s}.stok-rows tr:nth-child(10){animation-delay:.29s}.stok-rows tr:nth-child(n+11){animation-delay:.3s}
    .btn.busy{opacity:.55;pointer-events:none}
    .cms-msg.ok,.cms-msg.bad{animation:stokUp .4s ease}
  </style>
  <div class="cms-card">
    <h3>📦 Kondisi stok saat ini</h3>
    <p class="hint">Angka dihitung langsung dari store aktif<?= $stat['primary'] === 'mysql' ? ' (MySQL)' : ($stat['primary'] === 'sqlite' ? ' (SQLite)' : ' (CSV hanya-baca — nyalakan SQLite/MySQL untuk mengedit)') ?>. Katalog otomatis menyembunyikan nomor TERJUAL dari etalase; nomor terjual tetap bisa dilihat lewat filter status katalog.</p>
    <div class="stok-stats">
      <div class="stok-stat"><span>Total stok</span><b class="stok-num" data-count="<?= (int)$stat['total'] ?>">0</b></div>
      <div class="stok-stat"><span>Tersedia</span><b class="stok-num" data-count="<?= (int)$stat['AVAILABLE'] ?>" style="color:var(--sp-ok)">0</b></div>
      <div class="stok-stat"><span>Reservasi</span><b class="stok-num" data-count="<?= (int)$stat['RESERVED'] ?>" style="color:var(--sp-warn)">0</b></div>
      <div class="stok-stat"><span>Terjual</span><b class="stok-num" data-count="<?= (int)$stat['SOLD'] ?>" style="color:var(--sp-bad)">0</b></div>
      <div class="stok-stat"><span>Nilai katalog tersedia</span><b class="stok-num" data-count="<?= (int)$stat['nilai_avail'] ?>" style="font-size:1.05rem">Rp 0</b></div>
    </div>
    <div class="stok-src">
      <span class="<?= sp_stock_sqlite_ok() ? 'on' : 'off' ?>">SQLite v9: <?= sp_stock_sqlite_ok() ? 'TERSEDIA' : 'tidak aktif' ?></span>
      <span class="<?= $mok ? 'on' : 'off' ?>" title="<?= e($mwhy) ?>">MySQL semestaperdana_database: <?= $mok ? 'TERSAMBUNG ✓' : 'belum tersambung — ' . mb_substr($mwhy, 0, 70) ?></span>
      <span>Kredensial dibaca dari config-local.php (aman dari deploy)</span>
    </div>
    <p class="hint" style="margin-top:12px"><b>Alur mingguan 3 langkah:</b> ① stok baru datang → kartu <b>Restock</b> di bawah, tempel daftar <code>nomor,harga</code> → langsung live. ② ada yang laku → tandai TERJUAL (satu-satu di tabel cari, atau tempel daftar laku sekaligus) → etalase otomatis bersih. ③ tutup minggu → unduh CSV Tersedia/Terjual untuk pembukuan.</p>
    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:8px">
      <a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/stok?export=tersedia')) ?>">⬇ Unduh CSV tersedia</a>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/stok?export=terjual')) ?>">⬇ Unduh CSV terjual</a>
    </div>
  </div>
  <div class="cms-card">
    <h3>⚙ Alat mingguan — sekali tempel, beres</h3>
    <p class="hint">Satu nomor per baris. Boleh <code>0812xxxx</code> saja atau <code>0812xxxx,150000</code> (harga sumber). Semua aksi menulis ke SEMUA store yang tersambung (SQLite + MySQL sekaligus = tersinkron) dan membersihkan cache halaman otomatis.</p>
    <?php /* v16: WIZARD 3 langkah — tempel → periksa → jalankan (pola form wizard AdminLTE/Gentelella).
       Tanpa JS ketiga panel tetap terlihat & formulir tetap bekerja. */ ?>
    <form method="post" action="<?= e(url('/cms/stok')) ?>" id="stokWizard" data-validate>
      <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
      <input type="hidden" name="cms_action" value="stok_bulk">
      <ol class="sp-steps" aria-label="Langkah alat mingguan"><li><b>1</b>Tempel</li><li><b>2</b>Periksa</li><li><b>3</b>Jalankan</li></ol>
      <fieldset class="sp-wz-panel" data-step="1">
        <p class="hint"><b>Langkah 1 — tempel daftar atau unggah berkas.</b> Satu nomor per baris. Boleh <code>0812xxxx</code> saja atau <code>0812xxxx,150000</code> (harga sumber).</p>
        <div class="cms-row"><label>Daftar nomor</label>
          <textarea name="stok_lines" id="stokLines" style="min-height:130px;font-family:monospace" placeholder="081311666616,1000000&#10;081299990001&#10;082133322200;750000"></textarea></div>
        <div class="sp-zone" id="stokDrop"><?= sp_icon('upload', 18) ?> Tarik &amp; lepas berkas <b>.txt / .csv</b> ke sini (maks 2 MB), atau
          <label style="cursor:pointer;text-decoration:underline">pilih berkas<input type="file" id="stokFile" accept=".txt,.text,.csv" style="display:block;margin:8px auto 0;font-size:.76rem;max-width:100%"></label>
          <small style="display:block;margin-top:4px">Berkas dibaca di perangkat Anda — tidak diunggah ke server.</small></div>
      </fieldset>
      <fieldset class="sp-wz-panel" data-step="2">
        <p class="hint"><b>Langkah 2 — periksa daftar &amp; pilih aksi.</b></p>
        <div class="sp-preview" id="wzCount">Tekan “Periksa →” untuk menghitung.</div>
        <pre class="sp-preview" id="wzList" style="direction:ltr;max-height:200px;overflow:auto;font-size:.74rem;white-space:pre-wrap;font-family:ui-monospace,monospace"></pre>
        <div class="cms-row"><label>Aksi</label>
          <span style="display:flex;gap:16px;flex-wrap:wrap;padding-top:6px">
            <label style="display:inline-flex;gap:6px;align-items:center"><input type="radio" name="stok_mode" value="sold" checked> 🏷 Tandai TERJUAL</label>
            <label style="display:inline-flex;gap:6px;align-items:center"><input type="radio" name="stok_mode" value="reserved"> ⏳ Tandai RESERVASI</label>
            <label style="display:inline-flex;gap:6px;align-items:center"><input type="radio" name="stok_mode" value="available"> ✅ Aktifkan TERSEDIA</label>
            <label style="display:inline-flex;gap:6px;align-items:center"><input type="radio" name="stok_mode" value="restock"> 📦 RESTOCK — tambah/aktifkan ulang</label>
            <label style="display:inline-flex;gap:6px;align-items:center"><input type="radio" name="stok_mode" value="delete"> 🗑 HAPUS dari katalog</label>
          </span></div>
        <div class="cms-row"><label>Harga default (Rp)<br><span style="font-weight:400;font-size:.72rem">utk restock/aktif bila baris tanpa harga; 0 = pertahankan harga lama</span></label>
          <input class="inp" type="number" name="stok_harga_def" value="0" min="0" step="1000" style="max-width:180px"></div>
      </fieldset>
      <fieldset class="sp-wz-panel" data-step="3">
        <p class="hint"><b>Langkah 3 — jalankan.</b> Aksi ditulis ke SEMUA store yang tersambung (SQLite + MySQL) dan cache halaman dibersihkan otomatis.</p>
        <div class="sp-preview" id="wzSum">—</div>
      </fieldset>
      <div class="sp-wz-nav">
        <button class="btn btn-ghost btn-sm sp-wz-prev" type="button" data-prev hidden>← Kembali</button>
        <button class="btn btn-ghost btn-sm sp-wz-next" type="button" data-next hidden>Periksa →</button>
        <button class="btn btn-gold" type="submit">Jalankan Aksi</button>
      </div>
    </form>
  </div>
  <div class="cms-card">
    <h3>🔎 Cari & ubah nomor cepat</h3>
    <form method="get" action="<?= e(url('/cms/stok')) ?>" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:14px">
      <input class="inp" type="text" name="q" value="<?= e($sqGrep) ?>" placeholder="Cari potongan nomor, mis. 6666" style="max-width:240px;background:var(--glass);border:1px solid var(--line2);border-radius:11px;color:var(--ink);padding:9px 12px">
      <select name="st" style="background:var(--glass);border:1px solid var(--line2);border-radius:11px;color:var(--ink);padding:9px 12px">
        <option value="">Semua status</option>
        <?php foreach (['AVAILABLE', 'RESERVED', 'SOLD', 'HIDDEN'] as $opt): ?><option value="<?= $opt ?>" <?= $sst === $opt ? 'selected' : '' ?>><?= $skLbl[$opt] ?></option><?php endforeach; ?>
      </select>
      <button class="btn btn-ghost btn-sm" type="submit">Cari</button>
    </form>
    <?php if (is_array($srows) && $srows): ?>
    <p class="hint"><?= number_format($stotal, 0, ',', '.') ?> nomor cocok<?= $spages > 1 ? ' — halaman ' . $hal . '/' . $spages : '' ?></p>
    <div style="overflow-x:auto"><table class="cms-table stok-rows">
      <tr><th>Nomor</th><th>Status</th><th>Harga sumber</th><th>Harga jual</th><th>Aksi</th></tr>
      <?php foreach ($srows as $r): $catsArr = $r['cats'] === '' ? [] : explode('|', (string)$r['cats']); ?>
      <tr>
        <td style="direction:ltr"><b><?= e(fnum($r['nomor'])) ?></b> <span style="color:var(--dim);font-size:.72rem">#<?= (int)$r['id'] ?></span><br><span style="color:var(--muted);font-size:.7rem"><?= e($r['operator']) ?><?= $r['cat_primary'] ? ' · ' . e($r['cat_primary']) : '' ?></span></td>
        <td><span class="sk-chip <?= $skChip[$r['status']] ?? '' ?>"><?= $skLbl[$r['status']] ?? e($r['status']) ?></span></td>
        <td style="direction:ltr">Rp <?= number_format((int)$r['harga'], 0, ',', '.') ?></td>
        <td style="direction:ltr">Rp <?= number_format(sp_display_price(['p' => (float)$r['harga'], 'cats' => $catsArr]), 0, ',', '.') ?></td>
        <td>
          <form method="post" action="<?= e(url('/cms/stok')) ?>" style="display:flex;gap:6px;flex-wrap:wrap;align-items:center">
            <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
            <input type="hidden" name="cms_action" value="stok_set">
            <input type="hidden" name="stok_nomor" value="<?= e($r['nomor']) ?>">
            <select name="stok_status" style="background:var(--glass);border:1px solid var(--line2);border-radius:9px;color:var(--ink);padding:6px 8px">
              <?php foreach (['AVAILABLE', 'RESERVED', 'SOLD', 'HIDDEN'] as $opt): ?><option value="<?= $opt ?>" <?= $r['status'] === $opt ? 'selected' : '' ?>><?= $skLbl[$opt] ?></option><?php endforeach; ?>
            </select>
            <input type="number" name="stok_harga" value="<?= (int)$r['harga'] ?>" min="0" step="1000" title="Kosongkan = harga tak diubah" style="width:120px;background:var(--glass);border:1px solid var(--line2);border-radius:9px;color:var(--ink);padding:6px 8px">
            <button class="btn btn-gold btn-sm" type="submit">Simpan</button>
          </form>
          <form method="post" action="<?= e(url('/cms/stok')) ?>" data-confirm="Hapus nomor <?= e($r['nomor']) ?> secara PERMANEN dari katalog?" style="margin-top:5px">
            <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
            <input type="hidden" name="cms_action" value="stok_bulk">
            <input type="hidden" name="stok_mode" value="delete">
            <input type="hidden" name="stok_lines" value="<?= e($r['nomor']) ?>">
            <input type="hidden" name="stok_harga_def" value="0">
            <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--sp-bad)">🗑 Hapus</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <?php if ($spages > 1): ?>
    <p style="margin-top:10px;display:flex;gap:8px;align-items:center">
      <?php if ($hal > 1): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/stok?q=' . $sqGrep . '&st=' . $sst . '&hal=' . ($hal - 1))) ?>">← Sebelumnya</a><?php endif; ?>
      <span style="color:var(--muted);font-size:.8rem">Halaman <?= $hal ?>/<?= $spages ?></span>
      <?php if ($hal < $spages): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/stok?q=' . $sqGrep . '&st=' . $sst . '&hal=' . ($hal + 1))) ?>">Berikutnya →</a><?php endif; ?>
    </p>
    <?php endif; ?>
    <?php else: ?><p class="m-note">Tidak ada hasil / store aktif tidak terbaca.</p><?php endif; ?>
  </div>
  <div class="cms-card">
    <h3>🆕 10 nomor terakhir masuk</h3>
    <p class="hint">Bukti restock — nomor paling baru ditambah/aktifkan ulang lewat alat mingguan tampil di sini (dan di urutan awal katalog sortir "Terbaru").</p>
    <?php if ($recent): ?>
    <div style="overflow-x:auto"><table class="cms-table">
      <tr><th>Nomor</th><th>Harga sumber</th><th>Status</th></tr>
      <?php foreach ($recent as $r): ?>
      <tr><td style="direction:ltr"><b><?= e(fnum($r['nomor'])) ?></b></td><td style="direction:ltr">Rp <?= number_format((int)$r['harga'], 0, ',', '.') ?></td><td><span class="sk-chip <?= $skChip[$r['status']] ?? '' ?>"><?= $skLbl[$r['status']] ?? e($r['status']) ?></span></td></tr>
      <?php endforeach; ?>
    </table></div>
    <?php else: ?><p class="m-note">Belum ada data.</p><?php endif; ?>
  </div>
  <script>
  (function () {
    /* angka statistik: hitung naik halus (count-up easing) */
    document.querySelectorAll('.stok-num[data-count]').forEach(function (el) {
      var target = parseInt(el.getAttribute('data-count'), 10) || 0, t0 = null, dur = 900;
      var rp = el.textContent.indexOf('Rp') === 0;
      function fmt(v) { return (rp ? 'Rp ' : '') + Math.round(v).toLocaleString('id-ID'); }
      if (!target) { el.textContent = fmt(0); return; }
      function step(ts) {
        if (!t0) t0 = ts;
        var p = Math.min(1, (ts - t0) / dur), e = 1 - Math.pow(1 - p, 3);
        el.textContent = fmt(target * e);
        if (p < 1) requestAnimationFrame(step);
      }
      requestAnimationFrame(step);
    });
    /* v16: konfirmasi dialog & tombol sibik kini ditangani sp-ui.js (global) */
  })();
  </script>

<?php elseif ($spTab === 'database'):
  /* v11.6.0 "DATABASE" — penjelajah & pengelola SELURUH stok langsung di CMS:
     filter multi-dimensi + sort + halaman atas 177 ribu nomor, sunting per
     baris (status/harga/operator/kategori/toko — dual-store), aksi massal
     atas HASIL FILTER (batas aman 20.000 + konfirmasi YA + audit), ekspor
     CSV terfilter, riwayat perubahan, dan info tabel. Tanpa phpMyAdmin. */
  require_once SP_BASE_DIR . '/includes/sp_stock.php';
  $v = (string)($_GET['v'] ?? '');
  $f = sp_db_filters_from($_GET);
  $pri = sp_stock_primary();
  $stat = sp_stock_stats();
  [$mok, $mwhy] = sp_stock_mysql_ok();
  $opsList = $pri !== null ? sp_db_distinct('operator') : [];
  $storeCodes = (array)($GLOBALS['CFG']['store_codes'] ?? []);
  $dbChip = ['AVAILABLE' => 'sk-avail', 'RESERVED' => 'sk-resv', 'SOLD' => 'sk-sold', 'HIDDEN' => 'sk-hid'];
  $dbLbl = ['AVAILABLE' => 'TERSEDIA', 'RESERVED' => 'RESERVASI', 'SOLD' => 'TERJUAL', 'HIDDEN' => 'SEMBUNYI'];
  $qsArr = array_filter(['q' => $f['q'], 'op' => $f['op'], 'cat' => $f['cat'], 'st' => $f['st'], 'pmin' => $f['pmin'], 'pmax' => $f['pmax'], 'kd' => $f['kd'], 'sort' => $f['sort'] !== 'baru' ? $f['sort'] : '']);
  $qs = http_build_query($qsArr);
  $hal = max(1, (int)($_GET['hal'] ?? 1));
?>
  <style>
    .db-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:12px;margin:14px 0 4px}
    .db-stat{background:var(--panel);border:1px solid var(--line2);border-radius:16px;padding:14px 16px}
    .db-stat b{display:block;font-size:1.4rem;font-variant-numeric:tabular-nums;color:var(--ink)}
    .db-stat span{font-size:.72rem;text-transform:uppercase;letter-spacing:1px;color:var(--muted)}
    .db-subnav{display:flex;gap:8px;flex-wrap:wrap;margin:14px 0 18px}
    .db-subnav a{padding:8px 16px;border-radius:999px;border:1px solid var(--line2);color:var(--muted);font-weight:600;font-size:.85rem;background:var(--glass)}
    .db-subnav a.cur{color:var(--acc-ink);background:linear-gradient(135deg,var(--acc-hi),var(--acc) 55%,var(--acc-deep));border-color:transparent}
    .sk-chip{display:inline-block;padding:3px 10px;border-radius:999px;font-size:.7rem;font-weight:700;letter-spacing:.5px}
    .sk-avail{background:rgba(34,197,94,.16);color:var(--sp-ok)}.sk-resv{background:rgba(245,158,11,.18);color:var(--sp-warn)}
    .sk-sold{background:rgba(239,68,68,.16);color:var(--sp-bad)}.sk-hid{background:rgba(113,113,122,.2);color:#71717a}
    .stok-src{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
    .stok-src span{font-size:.74rem;padding:5px 12px;border-radius:999px;border:1px solid var(--line2);color:var(--muted)}
    .stok-src .on{color:var(--sp-ok);border-color:rgba(34,197,94,.4);background:rgba(34,197,94,.08)}
    .stok-src .off{color:var(--sp-bad);border-color:rgba(239,68,68,.35);background:rgba(239,68,68,.06)}
  </style>
<?php if ($v === 'edit'):
    $row = sp_db_row((int)($_GET['id'] ?? 0));
    if (!$row): ?>
  <div class="cms-card">
    <h3>Nomor tidak ditemukan</h3>
    <p class="hint">ID tidak ada di store aktif — mungkin sudah dihapus.</p>
    <p><a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/database')) ?>">← Kembali ke penjelajah</a></p>
  </div>
  <?php else:
    $catsArr = (string)$row['cats'] === '' ? [] : explode('|', (string)$row['cats']);
    $jual = sp_display_price(['p' => (float)$row['harga'], 'cats' => $catsArr]);
    $curCat = (string)$row['cat_primary'];
    $curKd = (string)$row['kode_toko'];
  ?>
  <div class="cms-card">
    <h3>✎ Sunting nomor <span style="direction:ltr"><?= e(fnum((string)$row['nomor'])) ?></span> <span style="color:var(--dim);font-size:.8rem">#<?= (int)$row['id'] ?></span></h3>
    <p class="hint">Perubahan ditulis ke SEMUA store yang tersambung (SQLite + MySQL sekaligus = tersinkron), lalu cache halaman dibersihkan otomatis. Kolom pola (kembaran, ekor, dll) tidak disunting manual — gunakan tombol <b>Hitung Ulang Pola</b> di bawah.</p>
    <form method="post" action="<?= e(url('/cms/database')) ?>">
      <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
      <input type="hidden" name="cms_action" value="db_save">
      <input type="hidden" name="db_id" value="<?= (int)$row['id'] ?>">
      <div class="cms-row"><label>Status katalog</label>
        <select name="db_status" style="max-width:220px">
          <?php foreach ($dbLbl as $k => $lbl): ?><option value="<?= e($k) ?>" <?= (string)$row['status'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?>
        </select></div>
      <div class="cms-row"><label>Harga sumber (Rp)<br><span style="font-weight:400;font-size:.72rem">harga mentah dataset; harga jual etalase dihitung mesin markup</span></label>
        <input class="inp" type="number" name="db_harga" value="<?= (int)$row['harga'] ?>" min="0" step="1000" style="max-width:200px"></div>
      <div class="cms-row"><label>Operator</label>
        <input class="inp" type="text" name="db_operator" value="<?= e((string)$row['operator']) ?>" list="dbOpsList" maxlength="16" style="max-width:200px">
        <datalist id="dbOpsList"><?php foreach ($opsList as $o): ?><option value="<?= e((string)$o['v']) ?>"><?php endforeach; ?></datalist></div>
      <div class="cms-row"><label>Kategori utama</label>
        <select name="db_cat" style="max-width:240px">
          <?php foreach (sp_cat_meta() as $k => $m): ?><option value="<?= e($k) ?>" <?= $curCat === $k ? 'selected' : '' ?>><?= e(t('cats.' . $k)) ?> (<?= e($k) ?>)</option><?php endforeach; ?>
        </select></div>
      <div class="cms-row"><label>Kode toko</label>
        <select name="db_kode" style="max-width:200px">
          <?php foreach ($storeCodes as $kc): ?><option value="<?= e($kc) ?>" <?= $curKd === $kc ? 'selected' : '' ?>><?= e($kc) ?></option><?php endforeach; ?>
        </select></div>
      <div class="cms-acts"><button class="btn btn-gold" type="submit">💾 Simpan Perubahan</button>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/database')) ?>">← Kembali</a></div>
    </form>
  </div>
  <div class="cms-card">
    <h3>⚙ Pola &amp; aksi lain</h3>
    <p class="hint">Nilai berikut dihitung mesin analisis nomor — angka hanya referensi.</p>
    <div style="overflow-x:auto"><table class="cms-table">
      <tr><th>Pola</th><th>Nilai</th></tr>
      <tr><td>Kategori (cats lengkap)</td><td><?= e(str_replace('|', ' · ', (string)$row['cats'])) ?: '—' ?></td></tr>
      <tr><td>Kembaran berjalan (run_d / run_len)</td><td style="direction:ltr"><?= e((string)$row['run_d']) ?: '—' ?> / <?= (int)$row['run_len'] ?></td></tr>
      <tr><td>Serial / deret (serial_len)</td><td><?= (int)$row['serial_len'] ?></td></tr>
      <tr><td>Ekor</td><td style="direction:ltr"><?= e((string)($row['ekor'] ?? '')) ?: '—' ?></td></tr>
      <tr><td>Umur hari (sejak masuk)</td><td><?= (int)$row['umur_hari'] ?></td></tr>
      <tr><td>Harga jual etalase saat ini</td><td style="direction:ltr">Rp <?= number_format((int)$jual, 0, ',', '.') ?></td></tr>
    </table></div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:12px">
      <form method="post" action="<?= e(url('/cms/database')) ?>">
        <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
        <input type="hidden" name="cms_action" value="db_repattern">
        <input type="hidden" name="db_id" value="<?= (int)$row['id'] ?>">
        <button class="btn btn-ghost btn-sm" type="submit">🔄 Hitung Ulang Pola</button>
      </form>
      <form method="post" action="<?= e(url('/cms/database')) ?>" data-confirm="Hapus nomor <?= e(fnum((string)$row['nomor'])) ?> secara PERMANEN dari SEMUA store?">
        <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
        <input type="hidden" name="cms_action" value="db_delete1">
        <input type="hidden" name="db_id" value="<?= (int)$row['id'] ?>">
        <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--sp-bad)">🗑 Hapus nomor ini</button>
      </form>
    </div>
  </div>
  <?php endif; ?>
<?php elseif ($v === 'log'): ?>
  <div class="db-subnav">
    <a href="<?= e(url('/cms/database')) ?>">Jelajah stok</a>
    <a class="cur" href="<?= e(url('/cms/database?v=log')) ?>">Riwayat perubahan</a>
    <a href="<?= e(url('/cms/database?v=info')) ?>">Info tabel</a>
  </div>
  <div class="cms-card">
    <h3>❢ Riwayat perubahan database</h3>
    <p class="hint">Catatan otomatis setiap aksi lewat tab ini dan tab Stok Mingguan — suntingan, aksi massal, restock terkait, ekspor. Berkas audit: <code>data/tmp/db-audit.jsonl</code> (tanpa data pribadi).</p>
    <?php $log = sp_db_log_tail(60); if ($log): ?>
    <div class="sp-table-wrap"><table class="cms-table sp-table" data-table="bare">
      <tr><th style="width:150px">Waktu</th><th style="width:220px">Aksi</th><th>Detail</th></tr>
      <?php foreach ($log as $ln): $j = json_decode((string)$ln, true); $j = is_array($j) ? $j : []; ?>
      <tr><td style="direction:ltr;color:var(--muted);font-size:.78rem"><?= e((string)($j['t'] ?? '?')) ?></td>
          <td><b><?= e((string)($j['a'] ?? '?')) ?></b></td>
          <td style="color:var(--muted)"><?= e((string)($j['d'] ?? '')) ?></td></tr>
      <?php endforeach; ?>
    </table></div>
    <?php else: ?><p class="m-note">Belum ada perubahan tercatat sejak berkas audit dibuat.</p><?php endif; ?>
  </div>
<?php elseif ($v === 'info'):
    $ext = sp_db_stats_ext();
?>
  <div class="db-subnav">
    <a href="<?= e(url('/cms/database')) ?>">Jelajah stok</a>
    <a href="<?= e(url('/cms/database?v=log')) ?>">Riwayat perubahan</a>
    <a class="cur" href="<?= e(url('/cms/database?v=info')) ?>">Info tabel</a>
  </div>
  <div class="cms-card">
    <h3>📊 Sebaran database</h3>
    <?php if ($ext): ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:14px;margin-top:10px">
      <div>
        <p class="hint" style="margin-bottom:6px"><b>Operator</b> (top <?= count($ext['operators']) ?>)</p>
        <table class="cms-table"><tr><th>Operator</th><th>Jumlah</th><th>Tersedia</th></tr>
        <?php foreach ($ext['operators'] as $r): ?><tr><td><?= e((string)$r['v']) ?></td><td><?= number_format((int)$r['c'], 0, ',', '.') ?></td><td><?= number_format((int)$r['a'], 0, ',', '.') ?></td></tr><?php endforeach; ?>
        </table>
      </div>
      <div>
        <p class="hint" style="margin-bottom:6px"><b>Kategori utama</b></p>
        <table class="cms-table"><tr><th>Kategori</th><th>Jumlah</th><th>Tersedia</th></tr>
        <?php foreach ($ext['cats'] as $r): ?><tr><td><?= e(t('cats.' . (string)$r['v'])) ?></td><td><?= number_format((int)$r['c'], 0, ',', '.') ?></td><td><?= number_format((int)$r['a'], 0, ',', '.') ?></td></tr><?php endforeach; ?>
        </table>
      </div>
      <div>
        <p class="hint" style="margin-bottom:6px"><b>Sebaran harga</b> · <b><?= number_format($ext['baru7'], 0, ',', '.') ?></b> nomor masuk ≤7 hari</p>
        <table class="cms-table"><tr><th>Rentang</th><th>Jumlah</th></tr>
        <?php foreach ($ext['harga'] as $r): ?><tr><td><?= e((string)$r['b']) ?></td><td><?= number_format((int)$r['c'], 0, ',', '.') ?></td></tr><?php endforeach; ?>
        </table>
      </div>
    </div>
    <?php else: ?><p class="m-note">Store database tidak aktif.</p><?php endif; ?>
  </div>
  <div class="cms-card">
    <h3>🗺 Peta 13 kolom tabel <code>numbers</code></h3>
    <p class="hint">Inilah "database" yang dimaksud — satu tabel tunggal berisi seluruh stok. Semua kolom pola dihitung mesin; yang bisa disunting lewat CMS ditandai ✓.</p>
    <div style="overflow-x:auto"><table class="cms-table">
      <tr><th>Kolom</th><th>Arti</th><th>Sunting?</th></tr>
      <tr><td><code>id</code></td><td>Kunci utama baris</td><td>— (otomatis)</td></tr>
      <tr><td><code>nomor</code></td><td>Nomor ponsel (unik, 9–13 digit)</td><td>— (kunci identitas)</td></tr>
      <tr><td><code>harga</code></td><td>Harga sumber; harga jual = mesin markup per kategori</td><td>✓ (editor &amp; massal)</td></tr>
      <tr><td><code>status</code></td><td>AVAILABLE / RESERVED / SOLD / HIDDEN</td><td>✓ (editor, massal, alat mingguan)</td></tr>
      <tr><td><code>umur_hari</code></td><td>Umur nomor sejak masuk (hari)</td><td>— (otomatis saat restock)</td></tr>
      <tr><td><code>operator</code></td><td>Telkomsel / Indosat / XL dst (deteksi prefiks)</td><td>✓ (editor)</td></tr>
      <tr><td><code>cat_primary</code></td><td>Kategori utama (ekor88, kembar, …)</td><td>✓ (editor)</td></tr>
      <tr><td><code>cats</code></td><td>Semua kategori yang cocok, dipisah |</td><td>— (mesin pola)</td></tr>
      <tr><td><code>run_d</code> · <code>run_len</code></td><td>Kembaran berjalan: digit &amp; panjangnya</td><td>— (mesin pola)</td></tr>
      <tr><td><code>serial_len</code></td><td>Panjang deret/serial</td><td>— (mesin pola)</td></tr>
      <tr><td><code>ekor</code></td><td>Pola ekor spesial</td><td>— (mesin pola)</td></tr>
      <tr><td><code>kode_toko</code></td><td>Kode toko pemilik nomor (GN dst)</td><td>✓ (editor)</td></tr>
    </table></div>
  </div>
<?php else: /* ---------- jelajah ---------- */
  $per = 50;
  [$drows, $dtotal, $dpri] = sp_db_search($f, $per, ($hal - 1) * $per);
  $dpages = max(1, (int)ceil($dtotal / $per));
  if ($hal > $dpages) $hal = $dpages;
?>
  <div class="db-subnav">
    <a class="cur" href="<?= e(url('/cms/database')) ?>">Jelajah stok</a>
    <a href="<?= e(url('/cms/database?v=log')) ?>">Riwayat perubahan</a>
    <a href="<?= e(url('/cms/database?v=info')) ?>">Info tabel</a>
  </div>
  <div class="cms-card">
    <h3>🗄 Penjelajah database — <?= number_format((int)$stat['total'], 0, ',', '.') ?> nomor</h3>
    <p class="hint">Semua stok bisa dilihat, disaring, disunting, dan diekspor dari sini — tanpa phpMyAdmin. Angka dihitung langsung dari store aktif.</p>
    <div class="db-stats">
      <div class="db-stat"><span>Total stok</span><b><?= number_format((int)$stat['total'], 0, ',', '.') ?></b></div>
      <div class="db-stat"><span>Tersedia</span><b style="color:var(--sp-ok)"><?= number_format((int)$stat['AVAILABLE'], 0, ',', '.') ?></b></div>
      <div class="db-stat"><span>Reservasi</span><b style="color:var(--sp-warn)"><?= number_format((int)$stat['RESERVED'], 0, ',', '.') ?></b></div>
      <div class="db-stat"><span>Terjual</span><b style="color:var(--sp-bad)"><?= number_format((int)$stat['SOLD'], 0, ',', '.') ?></b></div>
      <div class="db-stat"><span>Nilai katalog tersedia</span><b style="font-size:1rem">Rp <?= number_format((int)$stat['nilai_avail'], 0, ',', '.') ?></b></div>
    </div>
    <div class="stok-src">
      <span class="<?= sp_stock_sqlite_ok() ? 'on' : 'off' ?>">SQLite v9: <?= sp_stock_sqlite_ok() ? 'TERSEDIA' : 'tidak aktif' ?></span>
      <span class="<?= $mok ? 'on' : 'off' ?>" title="<?= e($mwhy) ?>">MySQL semestaperdana_database: <?= $mok ? 'TERSAMBUNG ✓' : 'belum tersambung' ?></span>
      <span>Setiap perubahan ditulis ke SEMUA store sekaligus</span>
    </div>
  </div>
  <div class="cms-card">
    <h3>🔎 Filter &amp; sortir</h3>
    <form method="get" action="<?= e(url('/cms/database')) ?>" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
      <div class="cms-row" style="margin:0"><label>Potongan nomor</label>
        <input class="inp" type="text" name="q" value="<?= e($f['q']) ?>" placeholder="mis. 6666" inputmode="numeric" style="max-width:160px;background:var(--glass);border:1px solid var(--line2);border-radius:11px;color:var(--ink);padding:9px 12px"></div>
      <div class="cms-row" style="margin:0"><label>Operator</label>
        <select name="op" style="background:var(--glass);border:1px solid var(--line2);border-radius:11px;color:var(--ink);padding:9px 12px">
          <option value="">Semua</option>
          <?php foreach ($opsList as $o): ?><option value="<?= e((string)$o['v']) ?>" <?= $f['op'] === (string)$o['v'] ? 'selected' : '' ?>><?= e((string)$o['v']) ?> (<?= number_format((int)$o['c'], 0, ',', '.') ?>)</option><?php endforeach; ?>
        </select></div>
      <div class="cms-row" style="margin:0"><label>Kategori</label>
        <select name="cat" style="background:var(--glass);border:1px solid var(--line2);border-radius:11px;color:var(--ink);padding:9px 12px">
          <option value="">Semua</option>
          <?php foreach (sp_cat_meta() as $k => $m): ?><option value="<?= e($k) ?>" <?= $f['cat'] === $k ? 'selected' : '' ?>><?= e(t('cats.' . $k)) ?></option><?php endforeach; ?>
        </select></div>
      <div class="cms-row" style="margin:0"><label>Status</label>
        <select name="st" style="background:var(--glass);border:1px solid var(--line2);border-radius:11px;color:var(--ink);padding:9px 12px">
          <option value="">Semua</option>
          <?php foreach ($dbLbl as $k => $lbl): ?><option value="<?= e($k) ?>" <?= $f['st'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?>
        </select></div>
      <div class="cms-row" style="margin:0"><label>Rentang harga (Rp)</label>
        <span style="display:flex;gap:6px;align-items:center">
          <input class="inp" type="number" name="pmin" value="<?= $f['pmin'] > 0 ? (int)$f['pmin'] : '' ?>" placeholder="min" min="0" step="50000" style="width:130px;background:var(--glass);border:1px solid var(--line2);border-radius:11px;color:var(--ink);padding:9px 12px">
          <span style="color:var(--muted)">—</span>
          <input class="inp" type="number" name="pmax" value="<?= $f['pmax'] > 0 ? (int)$f['pmax'] : '' ?>" placeholder="maks" min="0" step="50000" style="width:130px;background:var(--glass);border:1px solid var(--line2);border-radius:11px;color:var(--ink);padding:9px 12px">
        </span></div>
      <div class="cms-row" style="margin:0"><label>Kode toko</label>
        <select name="kd" style="background:var(--glass);border:1px solid var(--line2);border-radius:11px;color:var(--ink);padding:9px 12px">
          <option value="">Semua</option>
          <?php foreach ($storeCodes as $kc): ?><option value="<?= e($kc) ?>" <?= $f['kd'] === $kc ? 'selected' : '' ?>><?= e($kc) ?></option><?php endforeach; ?>
        </select></div>
      <div class="cms-row" style="margin:0"><label>Sortir</label>
        <select name="sort" style="background:var(--glass);border:1px solid var(--line2);border-radius:11px;color:var(--ink);padding:9px 12px">
          <?php foreach (['baru' => 'Terbaru masuk', 'lama' => 'Terlama', 'nomor' => 'Nomor A→Z', 'mahal' => 'Termahal', 'murah' => 'Termurah'] as $sk => $sl): ?><option value="<?= e($sk) ?>" <?= $f['sort'] === $sk ? 'selected' : '' ?>><?= e($sl) ?></option><?php endforeach; ?>
        </select></div>
      <div class="cms-acts" style="margin:0"><button class="btn btn-gold btn-sm" type="submit">Terapkan Filter</button>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/database')) ?>">Reset</a></div>
    </form>
  </div>
  <div class="cms-card">
    <h3>⚡ Aksi massal pada hasil filter</h3>
    <p class="hint">Mengubah banyak nomor sekaligus TANPA menempel daftar: pasang filter di atas sampai jumlahnya pas, lalu pilih aksi di sini. Batas aman <b>20.000 nomor per aksi</b>; wajib ketik <code>YA</code>; setiap aksi tercatat di <a href="<?= e(url('/cms/database?v=log')) ?>">riwayat</a>.</p>
    <form method="post" action="<?= e(url('/cms/database')) ?>">
      <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
      <input type="hidden" name="cms_action" value="db_bulk">
      <?php foreach (['q', 'op', 'cat', 'st', 'pmin', 'pmax', 'kd'] as $fk): ?><input type="hidden" name="<?= e($fk) ?>" value="<?= e((string)$f[$fk]) ?>"><?php endforeach; ?>
      <p class="hint" style="margin:8px 0">Filter saat ini cocok dengan <b style="color:var(--acc2)"><?= number_format((int)$dtotal, 0, ',', '.') ?> nomor</b><?= $dtotal > 20000 ? ' — <b style="color:var(--sp-bad)">melebihi batas aman, perkecil filter</b>' : '' ?>.</p>
      <div class="cms-row"><label>Aksi</label>
        <span style="display:flex;gap:16px;flex-wrap:wrap;padding-top:6px">
          <label style="display:inline-flex;gap:6px;align-items:center"><input type="radio" name="db_bulk_mode" value="status" checked> 🏷 Ubah status</label>
          <label style="display:inline-flex;gap:6px;align-items:center"><input type="radio" name="db_bulk_mode" value="harga_set"> 💰 Pasang harga sama</label>
          <label style="display:inline-flex;gap:6px;align-items:center"><input type="radio" name="db_bulk_mode" value="harga_pct"> 📈 Sesuaikan harga ±%</label>
          <label style="display:inline-flex;gap:6px;align-items:center"><input type="radio" name="db_bulk_mode" value="delete"> 🗑 Hapus dari katalog</label>
        </span></div>
      <div class="cms-row"><label>Nilai aksi<br><span style="font-weight:400;font-size:.72rem">ubah status → AVAILABLE / RESERVED / SOLD / HIDDEN · pasang harga → angka rupiah · sesuaikan harga → -95 s.d. 300 (%)</span></label>
        <input class="inp" type="text" name="db_bulk_value" placeholder="mis. SOLD  ·  1500000  ·  -10" style="max-width:260px;background:var(--glass);border:1px solid var(--line2);border-radius:11px;color:var(--ink);padding:9px 12px"></div>
      <div class="cms-row"><label>Konfirmasi — ketik YA</label>
        <input class="inp" type="text" name="db_bulk_confirm" placeholder="YA" style="max-width:120px;background:var(--glass);border:1px solid var(--line2);border-radius:11px;color:var(--ink);padding:9px 12px"></div>
      <div class="cms-acts"><button class="btn btn-gold" type="submit">Jalankan Aksi Massal</button></div>
    </form>
  </div>
  <div class="cms-card">
    <h3>📋 Hasil — <?= number_format((int)$dtotal, 0, ',', '.') ?> nomor cocok<?= $dpages > 1 ? ' (halaman ' . $hal . '/' . $dpages . ')' : '' ?></h3>
    <?php if ($qs !== ''): ?><p><a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/database?export=db&' . $qs)) ?>">⬇ Ekspor CSV hasil filter</a></p><?php endif; ?>
    <?php if ($drows): ?>
    <div class="sp-table-wrap"><table class="cms-table sp-table">
      <tr><th>Nomor</th><th>Status</th><th data-sort="t">Harga sumber</th><th data-sort="t">Harga jual</th><th>Umur</th><th>Toko</th><th data-sort="off">Aksi</th></tr>
      <?php foreach ($drows as $r): $rCats = (string)$r['cats'] === '' ? [] : explode('|', (string)$r['cats']); ?>
      <tr>
        <td style="direction:ltr"><b><?= e(fnum((string)$r['nomor'])) ?></b> <span style="color:var(--dim);font-size:.72rem">#<?= (int)$r['id'] ?></span><br><span style="color:var(--muted);font-size:.7rem"><?= e((string)$r['operator']) ?><?= (string)$r['cat_primary'] !== '' ? ' · ' . e((string)$r['cat_primary']) : '' ?></span></td>
        <td><span class="sk-chip <?= $dbChip[$r['status']] ?? '' ?>"><?= e($dbLbl[$r['status']] ?? (string)$r['status']) ?></span></td>
        <td style="direction:ltr">Rp <?= number_format((int)$r['harga'], 0, ',', '.') ?></td>
        <td style="direction:ltr">Rp <?= number_format((int)sp_display_price(['p' => (float)$r['harga'], 'cats' => $rCats]), 0, ',', '.') ?></td>
        <td><?= (int)$r['umur_hari'] ?> hr</td>
        <td><?= e((string)$r['kode_toko']) ?></td>
        <td><a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/database?v=edit&id=' . (int)$r['id'])) ?>">✎ Sunting</a></td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <?php if ($dpages > 1): ?>
    <p style="margin-top:10px;display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      <?php if ($hal > 1): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/database?' . ($qs ? $qs . '&' : '') . 'hal=' . ($hal - 1))) ?>">← Sebelumnya</a><?php endif; ?>
      <span style="color:var(--muted);font-size:.8rem">Halaman <?= $hal ?>/<?= $dpages ?></span>
      <?php if ($hal < $dpages): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/database?' . ($qs ? $qs . '&' : '') . 'hal=' . ($hal + 1))) ?>">Berikutnya →</a><?php endif; ?>
    </p>
    <?php endif; ?>
    <?php else: ?><p class="m-note">Tidak ada nomor yang cocok dengan filter — longgarkan filter lalu terapkan lagi.</p><?php endif; ?>
  </div>
<?php endif; ?>
<?php elseif ($spTab === 'absensi' && (string)($_GET['v'] ?? '') === 'profil'):
  require SP_BASE_DIR . '/includes/cms/tab_profil.php'; /* v16: PROFIL KARYAWAN (pola profile AdminLTE/Gentelella) */ ?>
<?php elseif ($spTab === 'absensi'):
  /* v12.0.0 "MESIN OPS" — MESIN ABSENSI: daftar karyawan, absen harian
     (status + jam + telat otomatis dari batas 08:00), rekap bulanan per
     karyawan, ekspor CSV. Tabel sp_karyawan & sp_absensi dibuat otomatis
     di store aktif; tulis ke SEMUA store yang tersambung. */
  require_once SP_BASE_DIR . '/includes/sp_absensi.php';
  require_once SP_BASE_DIR . '/includes/sp_nexus.php';
  $vA = (string)($_GET['v'] ?? 'hari');
  if (!in_array($vA, ['karyawan', 'hari', 'rekap', 'skor', 'profil'], true)) $vA = 'hari';
  $tglA = (string)($_GET['tgl'] ?? date('Y-m-d'));
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglA)) $tglA = date('Y-m-d');
  $bulanA = (string)($_GET['bulan'] ?? date('Y-m'));
  if (!preg_match('/^\d{4}-\d{2}$/', $bulanA)) $bulanA = date('Y-m');
  $hlabel = ['HADIR' => 'Hadir', 'IZIN' => 'Izin', 'SAKIT' => 'Sakit', 'CUTI' => 'Cuti', 'ALPHA' => 'Alpha'];
  $absBg = ['HADIR' => 'rgba(34,197,94,.16)', 'IZIN' => 'rgba(245,158,11,.18)', 'SAKIT' => 'rgba(59,130,246,.16)', 'CUTI' => 'rgba(139,92,246,.18)', 'ALPHA' => 'rgba(239,68,68,.16)'];
  $absInk = ['HADIR' => 'var(--sp-ok)', 'IZIN' => 'var(--sp-warn)', 'SAKIT' => 'var(--sp-info)', 'CUTI' => 'var(--sp-vio)', 'ALPHA' => 'var(--sp-bad)'];
?>
  <style>
    .abs-subnav{display:flex;gap:8px;flex-wrap:wrap;margin:14px 0 18px}
    .abs-subnav a{padding:8px 16px;border-radius:999px;border:1px solid var(--line2);color:var(--muted);font-weight:600;font-size:.85rem;background:var(--glass)}
    .abs-subnav a.cur{color:var(--acc-ink);background:linear-gradient(135deg,var(--acc-hi),var(--acc) 55%,var(--acc-deep));border-color:transparent}
    .abs-chip{display:inline-block;padding:3px 10px;border-radius:999px;font-size:.7rem;font-weight:700;letter-spacing:.5px}
    .abs-inp{background:var(--glass);border:1px solid var(--line2);border-radius:9px;color:var(--ink);padding:6px 8px;font-family:inherit;font-size:.85rem}
    .ops-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:14px 0 4px}
    .ops-stat{background:var(--panel);border:1px solid var(--line2);border-radius:16px;padding:14px 16px}
    .ops-stat b{display:block;font-size:1.4rem;font-variant-numeric:tabular-nums;color:var(--ink)}
    .ops-stat span{font-size:.72rem;text-transform:uppercase;letter-spacing:1px;color:var(--muted)}
  </style>
  <div class="abs-subnav">
    <a class="<?= $vA === 'karyawan' ? 'cur' : '' ?>" href="<?= e(url('/cms/absensi?v=karyawan')) ?>">👥 Karyawan</a>
    <a class="<?= $vA === 'hari' ? 'cur' : '' ?>" href="<?= e(url('/cms/absensi?v=hari')) ?>">🗓 Absen Hari Ini</a>
    <a class="<?= $vA === 'rekap' ? 'cur' : '' ?>" href="<?= e(url('/cms/absensi?v=rekap')) ?>">📊 Rekap Bulanan</a>
    <a class="<?= $vA === 'skor' ? 'cur' : '' ?>" href="<?= e(url('/cms/absensi?v=skor')) ?>">🏆 Papan Skor</a>
  </div>
<?php if ($vA === 'karyawan'): $kry = sp_abs_karyawan_list(false); ?>
  <div class="cms-card">
    <h3>👥 Daftar karyawan — <?= count($kry) ?> orang</h3>
    <p class="hint">Tiap karyawan otomatis mendapat <b>ID Pegawai</b> unik (K001, K002, … — boleh custom, mis. SP-1) dan <b>nametag elektronik</b>: klik <b>🏷️</b> untuk melihat/mencetak kartu QR-nya — karyawan bisa <b>absen mandiri</b> (masuk &amp; pulang) dari tautan itu di HP-nya. Tombol <b>📷</b> mengunggah <b>foto profil</b> yang tampil di kartu (tanpa foto: inisial). Tombol 🔄 membuat tautan baru bila HP karyawan hilang. Menghapus karyawan TIDAK menghapus riwayat absensinya.</p>
    <form method="post" action="<?= e(url('/cms/absensi')) ?>" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;margin-bottom:16px">
      <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
      <input type="hidden" name="cms_action" value="abs_karyawan_add">
      <div class="cms-row" style="margin:0"><label>Nama</label><input class="inp" type="text" name="abs_nama" required maxlength="40" placeholder="mis. Budi" style="max-width:170px"></div>
      <div class="cms-row" style="margin:0"><label>ID Pegawai</label><input class="inp" type="text" name="abs_kode" maxlength="12" placeholder="kosong = otomatis" style="max-width:140px;text-transform:uppercase"></div>
      <div class="cms-row" style="margin:0"><label>Jabatan</label><input class="inp" type="text" name="abs_jabatan" maxlength="60" placeholder="mis. Sales" style="max-width:140px"></div>
      <div class="cms-row" style="margin:0"><label>WA (62…)</label><input class="inp" type="text" name="abs_wa" maxlength="16" placeholder="62812…" style="max-width:140px;direction:ltr"></div>
      <div class="cms-acts" style="margin:0"><button class="btn btn-gold btn-sm" type="submit">+ Tambah Karyawan</button></div>
    </form>
    <?php if ($kry): ?>
    <div class="sp-table-wrap"><table class="cms-table sp-table">
      <tr><th data-sort="off">Foto</th><th>Nama</th><th>ID Pegawai</th><th>Jabatan</th><th>WhatsApp</th><th data-sort="off">Sosmed</th><th>Status</th><th data-sort="off">Aksi</th></tr>
      <?php foreach ($kry as $k): ?>
      <tr>
        <td style="white-space:nowrap">
          <?php $furiK = sp_abs_foto_data_uri((int)$k['id'], true, 200000); ?>
          <?php if ($furiK !== ''): ?><img src="<?= $furiK ?>" alt="" style="width:38px;height:38px;border-radius:50%;object-fit:cover;border:2px solid var(--line2);vertical-align:middle">
          <?php else: ?><span style="display:inline-flex;width:38px;height:38px;border-radius:50%;align-items:center;justify-content:center;background:linear-gradient(135deg,var(--acc-hi),var(--acc-deep));color:#fff;font-weight:800;vertical-align:middle"><?= e(mb_strtoupper(mb_substr((string)$k['nama'], 0, 1))) ?></span><?php endif; ?>
          <form method="post" action="<?= e(url('/cms/absensi')) ?>" enctype="multipart/form-data" style="display:inline">
            <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
            <input type="hidden" name="cms_action" value="abs_foto_upload">
            <input type="hidden" name="abs_id" value="<?= (int)$k['id'] ?>">
            <input type="file" name="abs_foto" accept="image/jpeg,image/png,image/webp" style="display:none" onchange="this.form.submit()">
            <button class="btn btn-ghost btn-sm" type="button" onclick="this.previousElementSibling.click()" title="Unggah foto profil">📷</button>
          </form>
          <?php if ($furiK !== ''): ?>
          <form method="post" action="<?= e(url('/cms/absensi')) ?>" style="display:inline" data-confirm="Hapus foto profil ini?">
            <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
            <input type="hidden" name="cms_action" value="abs_foto_del">
            <input type="hidden" name="abs_id" value="<?= (int)$k['id'] ?>">
            <button class="btn btn-ghost btn-sm" type="submit" title="Hapus foto">🗑</button>
          </form>
          <?php endif; ?>
        </td>
        <form method="post" action="<?= e(url('/cms/absensi')) ?>">
        <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
        <input type="hidden" name="cms_action" value="abs_karyawan_set">
        <input type="hidden" name="abs_id" value="<?= (int)$k['id'] ?>">
        <td><input class="inp" type="text" name="abs_nama" value="<?= e((string)$k['nama']) ?>" maxlength="40" required style="max-width:160px"></td>
        <td><input class="inp" type="text" name="abs_kode" value="<?= e((string)$k['kode']) ?>" maxlength="12" style="max-width:90px;text-transform:uppercase"></td>
        <td><input class="inp" type="text" name="abs_jabatan" value="<?= e((string)$k['jabatan']) ?>" maxlength="60" style="max-width:130px"></td>
        <td><input class="inp" type="text" name="abs_wa" value="<?= e((string)$k['wa']) ?>" maxlength="16" style="max-width:120px;direction:ltr"></td>
        <?php /* v15.2.0 NAMETAG SOSIAL: editor link media sosial per karyawan —
           terlipat (details) agar tabel tetap rapih; ikut terkirim oleh tombol
           💾 karena berada di dalam form abs_karyawan_set. Isi boleh @username
           atau URL penuh; mesin sp_abs_sosmed_* merapikan & mem-whitelist. */ ?>
        <?php $smdK = sp_abs_sosmed_decode((string)($k['sosmed'] ?? '')); ?>
        <td style="max-width:170px">
          <details class="cms-sosmed-edit">
            <summary title="Media sosial karyawan (tampil di nametag)">
              <?= count($smdK) ?> tautan<?= count($smdK) ? '' : ' — isi' ?>
            </summary>
            <?php foreach (sp_abs_sosmed_meta() as $sKey => $sMeta): ?>
            <label style="display:flex;align-items:center;gap:6px;margin:3px 0;font-size:.72rem;color:var(--muted,#71717a)">
              <span style="width:16px;flex-shrink:0;color:var(--acc2,#6d28d9)"><?= sp_abs_sosmed_icon($sKey) ?></span>
              <input class="inp" type="text" name="abs_sosmed[<?= e($sKey) ?>]" value="<?= e((string)($smdK[$sKey] ?? '')) ?>" placeholder="<?= e($sMeta['label']) ?>" style="max-width:150px;height:26px;font-size:.74rem;padding:2px 8px" maxlength="200">
            </label>
            <?php endforeach; ?>
          </details>
        </td>
        <td><label class="sp-switch"><input type="checkbox" name="abs_aktif" <?= (int)$k['aktif'] === 1 ? 'checked' : '' ?>><span class="sp-sw"></span>aktif</label></td>
        <td style="white-space:nowrap"><button class="btn btn-gold btn-sm" type="submit" title="Simpan perubahan">💾</button>
        </form>
          <a class="btn btn-ghost btn-sm" href="<?= e(sp_cms16_u('/cms/absensi', 'v=profil&id=' . (int)$k['id'])) ?>" title="Profil karyawan (v16)"><?= sp_icon('user', 13) ?></a>
          <a class="btn btn-ghost btn-sm" href="<?= e(url('/nametag?t=' . urlencode((string)$k['token']))) ?>" target="_blank" rel="noopener" title="Buka nametag elektronik">🏷️</a>
          <form method="post" action="<?= e(url('/cms/absensi')) ?>" style="display:inline" data-confirm="Buat token baru? Tautan nametag LAMA tidak berlaku lagi.">
            <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
            <input type="hidden" name="cms_action" value="abs_token_regen">
            <input type="hidden" name="abs_id" value="<?= (int)$k['id'] ?>">
            <button class="btn btn-ghost btn-sm" type="submit" title="Tautan nametag baru">🔄</button>
          </form>
          <form method="post" action="<?= e(url('/cms/absensi')) ?>" style="display:inline" data-confirm="Hapus karyawan <?= e((string)$k['nama']) ?>? Riwayat absensinya tetap tersimpan.">
            <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
            <input type="hidden" name="cms_action" value="abs_karyawan_del">
            <input type="hidden" name="abs_id" value="<?= (int)$k['id'] ?>">
            <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--sp-bad)" title="Hapus karyawan">🗑</button>
          </form></td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <?php else: ?><p class="m-note">Belum ada karyawan — tambahkan di atas untuk mulai absensi.</p><?php endif; ?>
  </div>
<?php elseif ($vA === 'rekap'):
    $rekap = sp_abs_rekap($bulanA);
    $totA = ['HADIR' => 0, 'IZIN' => 0, 'SAKIT' => 0, 'CUTI' => 0, 'ALPHA' => 0]; $totTelat = 0; $totMenit = 0;
    foreach ($rekap as $rk) {
        foreach ($totA as $sk => $sv) $totA[$sk] += (int)$rk[$sk];
        $totTelat += (int)$rk['telat_kali']; $totMenit += (int)$rk['kerja_menit'];
    }
?>
  <div class="cms-card">
    <h3>📊 Rekap bulanan — <?= e($bulanA) ?></h3>
    <p class="hint">Ringkasan kehadiran per karyawan bulan terpilih — dasar pembukuan &amp; gaji. <b>Jam kerja</b> = jumlah (jam pulang − jam masuk) dari baris yang terisi lengkap. <b>Telat</b> dihitung otomatis dari batas jam masuk <?= e(sp_abs_jam_masuk()) ?>.</p>
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;margin-bottom:14px">
      <form method="get" action="<?= e(url('/cms/absensi')) ?>" style="display:flex;gap:8px;align-items:flex-end">
        <input type="hidden" name="v" value="rekap">
        <div class="cms-row" style="margin:0"><label>Bulan</label><input class="inp" type="month" name="bulan" value="<?= e($bulanA) ?>"></div>
        <button class="btn btn-ghost btn-sm" type="submit">Tampilkan</button>
      </form>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/absensi?export=absensi&bulan=' . $bulanA)) ?>">⬇ Unduh CSV rekap</a>
    </div>
    <div class="ops-stats" style="margin-bottom:14px">
      <div class="ops-stat"><span>Hadir</span><b style="color:var(--sp-ok)"><?= number_format($totA['HADIR'], 0, ',', '.') ?></b></div>
      <div class="ops-stat"><span>Telat (kali)</span><b style="color:var(--sp-warn)"><?= number_format($totTelat, 0, ',', '.') ?></b></div>
      <div class="ops-stat"><span>Izin</span><b><?= number_format($totA['IZIN'], 0, ',', '.') ?></b></div>
      <div class="ops-stat"><span>Sakit</span><b><?= number_format($totA['SAKIT'], 0, ',', '.') ?></b></div>
      <div class="ops-stat"><span>Cuti</span><b><?= number_format($totA['CUTI'], 0, ',', '.') ?></b></div>
      <div class="ops-stat"><span>Alpha</span><b style="color:var(--sp-bad)"><?= number_format($totA['ALPHA'], 0, ',', '.') ?></b></div>
      <div class="ops-stat"><span>Total jam kerja</span><b><?= number_format(round($totMenit / 60, 1), 1, ',', '.') ?> jam</b></div>
    </div>
    <?php if ($rekap): ?>
    <div class="sp-table-wrap"><table class="cms-table sp-table">
      <tr><th>ID</th><th>Karyawan</th><th>Hadir</th><th>Telat</th><th>Izin</th><th>Sakit</th><th>Cuti</th><th>Alpha</th><th>Jam kerja</th></tr>
      <?php foreach ($rekap as $rk): ?>
      <tr>
        <td style="color:var(--muted);font-size:.78rem"><?= e((string)$rk['kode']) ?></td>
        <td><b><?= e((string)$rk['nama']) ?></b><?= (string)$rk['jabatan'] !== '' ? '<br><span style="color:var(--muted);font-size:.72rem">' . e((string)$rk['jabatan']) . '</span>' : '' ?></td>
        <td style="color:var(--sp-ok);font-weight:700"><?= (int)$rk['HADIR'] ?></td>
        <td><?= (int)$rk['telat_kali'] ?>× · <?= (int)$rk['telat_menit'] ?> mnt</td>
        <td><?= (int)$rk['IZIN'] ?></td>
        <td><?= (int)$rk['SAKIT'] ?></td>
        <td><?= (int)$rk['CUTI'] ?></td>
        <td style="color:<?= (int)$rk['ALPHA'] > 0 ? 'var(--sp-bad)' : 'inherit' ?>"><?= (int)$rk['ALPHA'] ?></td>
        <td><?= number_format(round((int)$rk['kerja_menit'] / 60, 1), 1, ',', '.') ?> jam</td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <?php else: ?><p class="m-note">Belum ada data absensi untuk <?= e($bulanA) ?> — isi absen di sub-tab <b>Absen Hari Ini</b>.</p><?php endif; ?>
  </div>
<?php elseif ($vA === 'skor'):
    /* v14.0.0 NEXUS COMMAND — papan skor kinerja + heatmap kehadiran */
    $bulanS = (string)($_GET['bulan'] ?? date('Y-m'));
    if (!preg_match('/^\d{4}-\d{2}$/', $bulanS)) $bulanS = date('Y-m');
    $lead = sp_nexus_leaderboard($bulanS);
    $mat = sp_nexus_attendance_matrix($bulanS);
    $pod = array_slice($lead, 0, 3);
    $medS = ['🥇', '🥈', '🥉'];
    $podBg = ['rgba(201,185,104,.14)', 'rgba(148,163,184,.14)', 'rgba(180,83,9,.12)'];
?>
  <style>
    .nx-bar{height:10px;border-radius:999px;background:rgba(127,127,127,.16);overflow:hidden;margin-top:8px}
    .nx-bar i{display:block;height:100%;width:0;border-radius:999px;background:linear-gradient(90deg,var(--acc),var(--acc2));animation:nxBarAbs 1s .25s ease forwards}
    @keyframes nxBarAbs{to{width:var(--w)}}
    @media(prefers-reduced-motion:reduce){.nx-bar i{animation:none!important;width:var(--w)!important}}
    .sk-podium{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;margin:14px 0 18px}
    .sk-podium>div{border:1px solid var(--line2);border-radius:16px;padding:14px 16px;background:var(--glass);position:relative;overflow:hidden;opacity:0;transform:translateY(10px);animation:skUp .5s ease forwards}
    .sk-podium>div:nth-child(2){animation-delay:.07s}.sk-podium>div:nth-child(3){animation-delay:.14s}
    @keyframes skUp{to{opacity:1;transform:none}}
    @media(prefers-reduced-motion:reduce){.sk-podium>div{animation:none!important;opacity:1!important;transform:none!important}}
    .sk-podium .med{font-size:1.5rem}
    .sk-podium b{display:block;font-size:1.02rem;margin-top:2px}
    .sk-podium .skor{font-size:1.7rem;font-variant-numeric:tabular-nums;color:var(--acc2);font-family:var(--font-d)}
    .sk-heat{overflow-x:auto}
    /* v14.0.1 FIX: baris-per-div dengan template kolom identik — grid tunggal
       15 kolom rusak saat hari < 14 (auto-flow melompat kolom) */
    .sk-hgrid{display:grid;grid-template-columns:150px repeat(14,26px);gap:3px;width:max-content}
    .sk-hgrid + .sk-hgrid{margin-top:3px}
    .sk-hcell{width:26px;height:26px;border-radius:7px;display:flex;align-items:center;justify-content:center;font-size:.62rem;font-weight:800;color:#fff}
    .sk-hname{font-size:.76rem;color:var(--muted);display:flex;align-items:center;padding-right:8px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .sk-hday{text-align:center;font-size:.6rem;color:var(--dim);height:16px;display:flex;align-items:flex-end;justify-content:center}
    .sk-leg{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px;font-size:.72rem;color:var(--muted)}
    .sk-leg span{display:inline-flex;gap:5px;align-items:center}
    .sk-leg i{width:12px;height:12px;border-radius:4px;display:inline-block}
    @media(max-width:640px){.sk-hgrid{grid-template-columns:110px repeat(14,24px)}.sk-hcell{width:24px}}
  </style>
  <div class="cms-card">
    <h3>🏆 Papan skor — <?= e($bulanS) ?></h3>
    <p class="hint">Kinerja tim bulan berjalan/terpilih dalam satu skor 0–100: kehadiran 60% + jam kerja 25% − penalti alpha (4/poin hari) &amp; telat (1,5/kali). Motivasi tim + dasar penilaian objektif.</p>
    <form method="get" action="<?= e(url('/cms/absensi')) ?>" style="display:flex;gap:8px;align-items:flex-end;margin-bottom:6px">
      <input type="hidden" name="v" value="skor">
      <div class="cms-row" style="margin:0"><label>Bulan</label><input class="inp" type="month" name="bulan" value="<?= e($bulanS) ?>"></div>
      <button class="btn btn-ghost btn-sm" type="submit">Tampilkan</button>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/absensi?export=skor&bulan=' . $bulanS)) ?>">⬇ CSV</a>
    </form>
    <?php if ($pod): ?>
    <div class="sk-podium">
      <?php $iS = 0; foreach ($pod as $pS): ?>
      <div style="background:<?= $podBg[$iS] ?>">
        <span class="med"><?= $medS[$iS] ?></span><span class="skor" style="float:right"><?= (int)$pS['skor'] ?></span>
        <b><?= e($pS['nama']) ?></b>
        <span style="font-size:.72rem;color:var(--muted)"><?= e($pS['kode']) ?><?= $pS['jabatan'] !== '' ? ' · ' . e($pS['jabatan']) : '' ?></span>
        <p class="hint" style="margin:6px 0 0">Hadir <?= (int)$pS['hadir'] ?> hari (<?= (int)$pS['pct'] ?>%) · telat <?= (int)$pS['telat_kali'] ?>× · alpha <?= (int)$pS['alpha'] ?> · <?= e(number_format((float)$pS['jam'], 1, ',', '.')) ?> jam</p>
        <div class="nx-bar" style="--w:<?= min(100, (int)$pS['pct']) ?>%"><i></i></div>
      </div>
      <?php $iS++; endforeach; ?>
    </div>
    <div class="sp-table-wrap"><table class="cms-table sp-table">
      <tr><th>#</th><th>Karyawan</th><th>Skor</th><th>Hadir</th><th>Telat</th><th>Izin</th><th>Sakit</th><th>Cuti</th><th>Alpha</th><th>Jam kerja</th><th>Kehadiran</th></tr>
      <?php $rS = 1; foreach ($lead as $lS): ?>
      <tr>
        <td><?= (int)$rS ?></td>
        <td><b><?= e($lS['nama']) ?></b><br><span style="color:var(--muted);font-size:.72rem"><?= e($lS['kode']) ?></span></td>
        <td><b style="color:<?= $rS === 1 ? 'var(--acc2)' : 'inherit' ?>"><?= (int)$lS['skor'] ?></b></td>
        <td style="color:var(--sp-ok);font-weight:700"><?= (int)$lS['hadir'] ?></td>
        <td><?= (int)$lS['telat_kali'] ?>× · <?= (int)$lS['telat_menit'] ?> mnt</td>
        <td><?= (int)$lS['izin'] ?></td>
        <td><?= (int)$lS['sakit'] ?></td>
        <td><?= (int)$lS['cuti'] ?></td>
        <td style="color:<?= (int)$lS['alpha'] > 0 ? 'var(--sp-bad)' : 'inherit' ?>"><?= (int)$lS['alpha'] ?></td>
        <td><?= e(number_format((float)$lS['jam'], 1, ',', '.')) ?> jam</td>
        <td style="min-width:120px"><div class="nx-bar" style="margin:0;--w:<?= min(100, (int)$lS['pct']) ?>%"><i></i></div></td>
      </tr>
      <?php $rS++; endforeach; ?>
    </table></div>
    <?php else: ?><p class="m-note">Belum ada data absensi <?= e($bulanS) ?> — isi absen di sub-tab <b>Absen Hari Ini</b> dulu.</p><?php endif; ?>
  </div>
  <div class="cms-card">
    <h3>🔥 Heatmap kehadiran — 14 hari terakhir <?= e($bulanS) ?></h3>
    <p class="hint">Satu kotak = satu hari satu karyawan. Pola warna langsung terlihat: hijau = hadir, biru = sakit, kuning = izin, ungu = cuti, merah = alpha, kelabu = tanpa catatan.</p>
    <?php if ($mat): ?>
    <?php $hariTampil = array_slice($mat['hari'], -14); ?>
    <div class="sk-heat">
      <div class="sk-hgrid">
        <div class="sk-hname"></div>
        <?php foreach ($hariTampil as $hS): ?><div class="sk-hday"><?= (int)$hS ?></div><?php endforeach; ?>
      </div>
      <?php foreach ($mat['karyawan'] as $kS): ?>
      <div class="sk-hgrid">
        <div class="sk-hname" title="<?= e($kS['nama']) ?>"><?= e(mb_substr($kS['nama'], 0, 18)) ?></div>
        <?php foreach ($hariTampil as $hS): $stH = $mat['sel'][(int)$kS['id']][$hS] ?? ''; [$inkH, $bgH, $lbH] = sp_nexus_abs_cell($stH); ?>
        <div class="sk-hcell" style="background:<?= $bgH ?>;<?= $inkH === null ? 'color:var(--dim)' : '' ?>" title="<?= e($kS['nama']) ?> · <?= e($bulanS) ?>-<?= e($hS) ?> · <?= e($stH !== '' ? $stH : 'tanpa catatan') ?>"><?= e($lbH) ?></div>
        <?php endforeach; ?>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="sk-leg">
      <span><i style="background:rgba(34,197,94,.82)"></i> Hadir</span>
      <span><i style="background:rgba(245,158,11,.82)"></i> Izin</span>
      <span><i style="background:rgba(59,130,246,.82)"></i> Sakit</span>
      <span><i style="background:rgba(139,92,246,.82)"></i> Cuti</span>
      <span><i style="background:rgba(239,68,68,.82)"></i> Alpha</span>
      <span><i style="background:rgba(127,127,127,.10)"></i> Tanpa catatan</span>
    </div>
    <?php else: ?><p class="m-note">Belum ada karyawan / store absensi belum siap.</p><?php endif; ?>
  </div>
<?php else: $day = sp_abs_day($tglA); ?>
  <div class="cms-card">
    <h3>⏱ Absen cepat — ketik ID / scan nametag</h3>
    <p class="hint">Ketik <b>ID Pegawai</b> (mis. <b>K001</b>) atau scan QR nametag karyawan dengan <b>USB scanner</b> ke kolom ini, lalu tekan Enter. Mesin otomatis mencatat <b>MASUK</b> (bila belum absen) atau <b>PULANG</b> (bila sudah masuk); keterlambatan dihitung dari <?= e(sp_abs_jam_masuk()) ?>.</p>
    <form method="post" action="<?= e(url('/cms/absensi')) ?>" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end">
      <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
      <input type="hidden" name="cms_action" value="abs_scan">
      <div class="cms-row" style="margin:0"><label>ID Pegawai / QR</label><input class="inp" type="text" name="abs_input" maxlength="120" placeholder="K001 — atau scan QR nametag" style="max-width:230px" autofocus></div>
      <div class="cms-acts" style="margin:0"><button class="btn btn-gold btn-sm" type="submit">⏱ Absen Sekarang</button></div>
    </form>
  </div>
  <div class="cms-card">
    <h3>🗓 Absensi <?= e($tglA) ?></h3>
    <p class="hint">Pilih status lalu simpan. Isi <b>jam masuk &amp; pulang</b> untuk status Hadir — keterlambatan dihitung OTOMATIS dari batas <?= e(sp_abs_jam_masuk()) ?> (maks. 480 menit). Status selain Hadir mengabaikan jam. Tombol <b>Semua HADIR</b> mengisi semua karyawan aktif sekaligus.</p>
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;margin-bottom:14px">
      <form method="get" action="<?= e(url('/cms/absensi')) ?>" style="display:flex;gap:8px;align-items:flex-end">
        <input type="hidden" name="v" value="hari">
        <div class="cms-row" style="margin:0"><label>Tanggal</label><input class="inp" type="date" name="tgl" value="<?= e($tglA) ?>"></div>
        <button class="btn btn-ghost btn-sm" type="submit">Tampilkan</button>
      </form>
      <form method="post" action="<?= e(url('/cms/absensi')) ?>">
        <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
        <input type="hidden" name="cms_action" value="abs_all_hadir">
        <input type="hidden" name="abs_tanggal" value="<?= e($tglA) ?>">
        <input type="hidden" name="abs_masuk" value="<?= e(sp_abs_jam_masuk()) ?>">
        <button class="btn btn-gold btn-sm" type="submit">✅ Semua HADIR (<?= e(sp_abs_jam_masuk()) ?>)</button>
      </form>
    </div>
    <?php if ($day): ?>
    <div class="sp-table-wrap"><table class="cms-table sp-table" data-table="bare">
      <tr><th>Karyawan</th><th>Status kini</th><th>Status</th><th>Jam masuk</th><th>Jam pulang</th><th>Catatan</th><th></th></tr>
      <?php foreach ($day as $d): $isAktif = (int)$d['aktif'] === 1 && (int)$d['id'] > 0; ?>
      <tr>
        <td><b><?= e((string)$d['nama']) ?></b><?= (string)$d['kode'] !== '' ? ' <span style="color:var(--muted);font-size:.72rem;direction:ltr">' . e((string)$d['kode']) . '</span>' : '' ?><?= (string)$d['jabatan'] !== '' ? '<br><span style="color:var(--muted);font-size:.72rem">' . e((string)$d['jabatan']) . '</span>' : '' ?><?= !$isAktif ? ' <span class="abs-chip" style="background:rgba(113,113,122,.2);color:#71717a">nonaktif</span>' : '' ?>
        <?php if ((int)$d['telat_menit'] > 0): ?><br><span class="abs-chip" style="background:rgba(245,158,11,.18);color:var(--sp-warn)">telat <?= (int)$d['telat_menit'] ?> mnt</span><?php endif; ?></td>
        <td><?php if ((string)$d['status'] !== ''): ?><span class="abs-chip" style="background:<?= e($absBg[(string)$d['status']] ?? 'rgba(113,113,122,.2)') ?>;color:<?= e($absInk[(string)$d['status']] ?? '#71717a') ?>"><?= e($hlabel[(string)$d['status']] ?? (string)$d['status']) ?></span><?php else: ?><span style="color:var(--dim);font-size:.75rem">belum diabsen</span><?php endif; ?></td>
        <?php if ($isAktif): ?>
        <form method="post" action="<?= e(url('/cms/absensi')) ?>">
        <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
        <input type="hidden" name="cms_action" value="abs_set">
        <input type="hidden" name="abs_id" value="<?= (int)$d['id'] ?>">
        <input type="hidden" name="abs_tanggal" value="<?= e($tglA) ?>">
        <td><select name="abs_status" class="abs-inp">
          <option value="">— pilih —</option>
          <?php foreach ($hlabel as $sk => $sl): ?><option value="<?= e($sk) ?>" <?= (string)$d['status'] === $sk ? 'selected' : '' ?>><?= e($sl) ?></option><?php endforeach; ?>
        </select></td>
        <td><input class="inp" type="time" name="abs_masuk" value="<?= e((string)$d['jam_masuk']) ?>" style="max-width:110px"></td>
        <td><input class="inp" type="time" name="abs_keluar" value="<?= e((string)$d['jam_keluar']) ?>" style="max-width:110px"></td>
        <td><input class="inp" type="text" name="abs_catatan" value="<?= e((string)$d['catatan']) ?>" maxlength="120" placeholder="opsional" style="max-width:150px"></td>
        <td><button class="btn btn-gold btn-sm" type="submit">Simpan</button></td>
        </form>
        <?php else: ?>
        <td><?= e($hlabel[(string)$d['status']] ?? (string)$d['status']) ?></td>
        <td style="direction:ltr"><?= e((string)$d['jam_masuk']) ?></td>
        <td style="direction:ltr"><?= e((string)$d['jam_keluar']) ?></td>
        <td><?= e((string)$d['catatan']) ?></td>
        <td></td>
        <?php endif; ?>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <?php else: ?><p class="m-note">Belum ada karyawan — buka sub-tab <b>Karyawan</b> dulu.</p><?php endif; ?>
  </div>
  <div class="cms-card">
    <h3>❢ Riwayat aksi absensi</h3>
    <p class="hint">Catatan otomatis tanpa data pribadi: <code>data/tmp/abs-audit.jsonl</code>.</p>
    <?php $absLog = sp_abs_log_tail(20); if ($absLog): ?>
    <div style="overflow-x:auto"><table class="cms-table">
      <?php foreach ($absLog as $ln): $jA = json_decode((string)$ln, true); $jA = is_array($jA) ? $jA : []; ?>
      <tr><td style="width:150px;color:var(--muted);font-size:.78rem;direction:ltr"><?= e((string)($jA['t'] ?? '?')) ?></td><td><b><?= e((string)($jA['a'] ?? '?')) ?></b></td><td style="color:var(--muted)"><?= e((string)($jA['d'] ?? '')) ?></td></tr>
      <?php endforeach; ?>
    </table></div>
    <?php else: ?><p class="m-note">Belum ada aksi tercatat.</p><?php endif; ?>
  </div>
<?php endif; ?>

<?php elseif ($spTab === 'keuangan' && (string)($_GET['v'] ?? '') === 'kuitansi'):
  require SP_BASE_DIR . '/includes/cms/tab_kuitansi.php'; /* v16: KUITANSI CETAK (pola invoice AdminLTE/Gentelella) */ ?>
<?php elseif ($spTab === 'keuangan'):
  /* v12.0.0 "MESIN OPS" — MESIN KEUANGAN: pembukuan penjualan & biaya
     dari hulu ke hilir. Hulu: nomor ditandai TERJUAL di tab Database/Stok
     otomatis masuk sini + input manual. Hilir: dashboard, laporan harian,
     laporan bulanan (per hari/operator/toko/metode), laba, ekspor CSV. */
  require_once SP_BASE_DIR . '/includes/sp_finance.php';
  $vF = (string)($_GET['v'] ?? 'dashboard');
  if (!in_array($vF, ['dashboard', 'transaksi', 'harian', 'bulanan'], true)) $vF = 'dashboard';
  /* v16: sub-tab 'kuitansi' ditangani cabang tersendiri di atas */
  $fF = sp_fin_filters_from($_GET);
  $tglF = (string)($_GET['tgl'] ?? date('Y-m-d'));
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglF)) $tglF = date('Y-m-d');
  $bulanF = (string)($_GET['bulan'] ?? date('Y-m'));
  if (!preg_match('/^\d{4}-\d{2}$/', $bulanF)) $bulanF = date('Y-m');
  $halF = max(1, (int)($_GET['hal'] ?? 1));
  $dashF = sp_fin_dashboard();
  $metodes = ['Transfer', 'QRIS', 'Tunai', 'E-Wallet', 'Marketplace'];
  $finJenisBg = ['PENJUALAN' => 'rgba(34,197,94,.16)', 'BIAYA' => 'rgba(239,68,68,.16)'];
  $finJenisInk = ['PENJUALAN' => 'var(--sp-ok)', 'BIAYA' => 'var(--sp-bad)'];
?>
  <style>
    .fin-subnav{display:flex;gap:8px;flex-wrap:wrap;margin:14px 0 18px}
    .fin-subnav a{padding:8px 16px;border-radius:999px;border:1px solid var(--line2);color:var(--muted);font-weight:600;font-size:.85rem;background:var(--glass)}
    .fin-subnav a.cur{color:var(--acc-ink);background:linear-gradient(135deg,var(--acc-hi),var(--acc) 55%,var(--acc-deep));border-color:transparent}
    .fin-chip{display:inline-block;padding:3px 10px;border-radius:999px;font-size:.7rem;font-weight:700;letter-spacing:.5px}
    .fin-inp{background:var(--glass);border:1px solid var(--line2);border-radius:9px;color:var(--ink);padding:9px 12px;font-family:inherit;font-size:.9rem}
    .ops-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:14px 0 4px}
    .ops-stat{background:var(--panel);border:1px solid var(--line2);border-radius:16px;padding:14px 16px}
    .ops-stat b{display:block;font-size:1.4rem;font-variant-numeric:tabular-nums;color:var(--ink)}
    .ops-stat span{font-size:.72rem;text-transform:uppercase;letter-spacing:1px;color:var(--muted)}
  </style>
  <div class="fin-subnav">
    <a class="<?= $vF === 'dashboard' ? 'cur' : '' ?>" href="<?= e(url('/cms/keuangan')) ?>">⌂ Dashboard</a>
    <a class="<?= $vF === 'transaksi' ? 'cur' : '' ?>" href="<?= e(url('/cms/keuangan?v=transaksi')) ?>">🧾 Transaksi</a>
    <a class="<?= $vF === 'harian' ? 'cur' : '' ?>" href="<?= e(url('/cms/keuangan?v=harian')) ?>">☀ Laporan Harian</a>
    <a class="<?= $vF === 'bulanan' ? 'cur' : '' ?>" href="<?= e(url('/cms/keuangan?v=bulanan')) ?>">📆 Laporan Bulanan</a>
  </div>
<?php if ($vF === 'dashboard'):
    $dH = $dashF['hari']; $dB = $dashF['bulan']; $dBp = (array)($dB['prev'] ?? []);
    $deltaB = (int)($dBp['penjualan'] ?? 0) > 0 ? round((((int)($dB['penjualan'] ?? 0)) - ((int)$dBp['penjualan'])) / ((int)$dBp['penjualan']) * 100) : null;
    $finLog = sp_fin_log_tail(25);
?>
  <div class="cms-card">
    <h3>💰 Hari ini — <?= e(date('d-m-Y')) ?></h3>
    <p class="hint">Angka dihitung langsung dari pembukuan (tabel sp_transaksi) — bukan klaim.</p>
    <?php /* v16: small-box (pola AdminLTE v4) — angka hitung-naik + tautan laporan */ ?>
    <div class="sp-sb-grid">
      <?= sp_ui_smallbox(['t' => 'vio', 'ikon' => 'trending-up', 'label' => 'Penjualan hari ini', 'nilai' => (int)($dH['penjualan'] ?? 0), 'pre' => 'Rp ', 'sub' => (int)($dH['unit'] ?? 0) . ' unit terjual', 'url' => sp_cms16_u('/cms/keuangan', 'v=harian&tgl=' . date('Y-m-d')), 'more' => 'Laporan harian']) ?>
      <?= sp_ui_smallbox(['t' => 'info', 'ikon' => 'credit-card', 'label' => 'Biaya hari ini', 'nilai' => (int)($dH['biaya'] ?? 0), 'pre' => 'Rp ', 'sub' => 'pengeluaran operasional', 'url' => sp_cms16_u('/cms/keuangan', 'v=transaksi&jenis=BIAYA'), 'more' => 'Daftar biaya']) ?>
      <?= sp_ui_smallbox(['t' => 'ok', 'ikon' => 'check-circle', 'label' => 'Laba bersih hari ini', 'nilai' => (int)($dH['laba_bersih'] ?? 0), 'pre' => 'Rp ', 'sub' => 'penjualan − modal − biaya', 'progress' => ((int)($dH['penjualan'] ?? 0) > 0 ? min(100, (int)round(100 * (int)$dH['laba_bersih'] / max(1, (int)$dH['penjualan']))) : 0), 'url' => sp_cms16_u('/cms/keuangan', 'v=bulanan'), 'more' => 'Laporan bulanan']) ?>
    </div>
  </div>
  <div class="cms-card">
    <h3>📅 Bulan ini — <?= e(date('m-Y')) ?></h3>
    <div class="ops-stats">
      <div class="ops-stat"><span>Penjualan bulan ini</span><b style="direction:ltr">Rp <?= number_format((int)($dB['penjualan'] ?? 0), 0, ',', '.') ?></b></div>
      <div class="ops-stat"><span>Unit</span><b><?= (int)($dB['unit'] ?? 0) ?></b></div>
      <div class="ops-stat"><span>Rata-rata / nomor</span><b style="direction:ltr">Rp <?= number_format((int)($dB['rata'] ?? 0), 0, ',', '.') ?></b></div>
      <div class="ops-stat"><span>Biaya bulan ini</span><b style="direction:ltr;color:var(--sp-bad)">Rp <?= number_format((int)($dB['biaya'] ?? 0), 0, ',', '.') ?></b></div>
      <div class="ops-stat"><span>Laba bersih</span><b style="direction:ltr;color:var(--sp-ok)">Rp <?= number_format((int)($dB['laba_bersih'] ?? 0), 0, ',', '.') ?></b></div>
      <div class="ops-stat"><span>Bulan lalu (<?= e(date('m-Y', strtotime($bulanF . '-01 -1 month'))) ?>)</span><b style="direction:ltr">Rp <?= number_format((int)($dBp['penjualan'] ?? 0), 0, ',', '.') ?><?= $deltaB !== null ? ($deltaB >= 0 ? ' <span style="font-size:.8rem;color:var(--sp-ok)">▲ ' . $deltaB . '%</span>' : ' <span style="font-size:.8rem;color:var(--sp-bad)">▼ ' . abs((int)$deltaB) . '%</span>') : '' ?></b></div>
    </div>
    <?php /* v16: donat sebaran metode pembayaran (SVG murni) */ $pieF = (array)($dB['per_metode'] ?? []); $totPieF = array_sum($pieF); ?>
    <?php if ($totPieF > 0): $wPie = ['#7c3aed', '#2563eb', '#0b7d4f', '#b45309', '#e0526e', '#64748b']; $segsF = []; $iF = 0; foreach ($pieF as $kF => $vF) { $segsF[] = [(string)$kF, (int)$vF, $wPie[$iF % count($wPie)]]; $iF++; } ?>
    <div style="display:flex;gap:20px;align-items:center;flex-wrap:wrap;margin-top:14px;padding-top:12px;border-top:1px solid var(--line2)">
      <span style="color:var(--acc2)"><?= sp_nexus_svg_pie($segsF, 150, 'fxpie') ?></span>
      <div style="flex:1;min-width:180px">
        <p class="hint" style="margin:0 0 6px"><b>Metode pembayaran bulan ini</b></p>
        <div class="nx-chips" style="margin:0"><?php $jF = 0; foreach ($segsF as $sgF): ?><span class="nx-chip"><i style="display:inline-block;width:10px;height:10px;border-radius:3px;background:<?= e($sgF[2]) ?>;margin-inline-end:4px"></i><?= e($sgF[0]) ?> <b>Rp <?= number_format($sgF[1], 0, ',', '.') ?></b> (<?= (int)round(100 * $sgF[1] / max(1, $totPieF)) ?>%)</span><?php endforeach; ?></div>
      </div>
    </div>
    <?php endif; ?>
    <p class="hint" style="margin-top:10px"><b>Alur hulu → hilir:</b> ① nomor laku di tab <b>🗄 Database</b> / <b>📦 Stok Mingguan</b> → otomatis masuk pembukuan (dedup per nomor). ② catat biaya &amp; penjualan non-katalog lewat input manual di bawah. ③ lihat <b>Laporan Harian / Bulanan</b>, unduh CSV untuk pembukuan.</p>
  </div>
  <div class="cms-card">
    <h3>➕ Input manual — penjualan / biaya</h3>
    <p class="hint">Untuk penjualan di luar katalog (WA langsung, Marketplace) atau biaya operasional (pulsa, kirim, sewa). <b>Modal</b> = harga beli nomor (opsional) untuk menghitung laba. Tersimpan ke SEMUA store sekaligus.</p>
    <form method="post" action="<?= e(url('/cms/keuangan')) ?>" class="cms-form" data-validate>
      <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
      <input type="hidden" name="cms_action" value="fin_add">
      <div class="cms-row"><label>Jenis</label>
        <span style="display:flex;gap:16px;padding-top:8px">
          <label style="display:inline-flex;gap:6px;align-items:center"><input type="radio" name="fin_jenis" value="PENJUALAN" checked> 💜 Penjualan</label>
          <label style="display:inline-flex;gap:6px;align-items:center"><input type="radio" name="fin_jenis" value="BIAYA"> 🧾 Biaya</label>
        </span></div>
      <div class="cms-row"><label>Tanggal</label><input class="inp" type="date" name="fin_tanggal" value="<?= e(date('Y-m-d')) ?>" style="max-width:180px"></div>
      <div class="cms-row"><label>Nomor (opsional)</label><input class="inp" type="text" name="fin_nomor" inputmode="numeric" placeholder="mis. 081311666616" maxlength="13" style="max-width:220px;direction:ltr"></div>
      <div class="cms-row"><label>Nominal (Rp)</label><input class="inp" type="text" name="fin_harga" data-mask="rupiah" inputmode="numeric" required style="max-width:200px" placeholder="1.500.000"></div>
      <div class="cms-row"><label>Modal (Rp)<br><span style="font-weight:400;font-size:.72rem">khusus penjualan; untuk hitung laba</span></label><input class="inp" type="text" name="fin_modal" data-mask="rupiah" inputmode="numeric" value="0" style="max-width:200px"></div>
      <div class="cms-row"><label>Metode</label>
        <select name="fin_metode" class="fin-inp" style="max-width:200px">
          <?php foreach ($metodes as $md): ?><option value="<?= e($md) ?>"><?= e($md) ?></option><?php endforeach; ?>
        </select></div>
      <div class="cms-row"><label>Operator / Toko<br><span style="font-weight:400;font-size:.72rem">opsional — untuk laporan per operator &amp; toko</span></label>
        <span style="display:flex;gap:8px;flex-wrap:wrap">
          <input class="inp" type="text" name="fin_op" maxlength="16" placeholder="Telkomsel" style="max-width:150px">
          <input class="inp" type="text" name="fin_kode" maxlength="12" placeholder="Kode toko" style="max-width:150px">
        </span></div>
      <div class="cms-row"><label>Keterangan</label><input class="inp" type="text" name="fin_ket" maxlength="160" placeholder="mis. bonus ekor 88 via WA" style="max-width:420px"></div>
      <div class="cms-acts"><button class="btn btn-gold" type="submit">💾 Catat Transaksi</button></div>
    </form>
  </div>
  <div class="cms-card">
    <h3>❢ Riwayat aksi keuangan</h3>
    <p class="hint">Berkas audit: <code>data/tmp/fin-audit.jsonl</code> (tanpa data pribadi).</p>
    <?php if ($finLog): ?>
    <div style="overflow-x:auto"><table class="cms-table">
      <?php foreach ($finLog as $ln): $jF2 = json_decode((string)$ln, true); $jF2 = is_array($jF2) ? $jF2 : []; ?>
      <tr><td style="width:150px;color:var(--muted);font-size:.78rem;direction:ltr"><?= e((string)($jF2['t'] ?? '?')) ?></td><td><b><?= e((string)($jF2['a'] ?? '?')) ?></b></td><td style="color:var(--muted)"><?= e((string)($jF2['d'] ?? '')) ?></td></tr>
      <?php endforeach; ?>
    </table></div>
    <?php else: ?><p class="m-note">Belum ada aksi tercatat.</p><?php endif; ?>
  </div>
<?php elseif ($vF === 'transaksi'):
    [$rowsF, $totF] = sp_fin_list($fF, 50, ($halF - 1) * 50);
    $fpages = max(1, (int)ceil($totF / 50));
    $qsF = http_build_query(array_filter(['d1' => $fF['d1'], 'd2' => $fF['d2'], 'jenis' => $fF['jenis'], 'metode' => $fF['metode'], 'q' => $fF['q']]));
?>
  <div class="cms-card">
    <h3>🧾 Daftar transaksi — <?= number_format((int)$totF, 0, ',', '.') ?> baris</h3>
    <p class="hint">Semua catatan penjualan &amp; biaya. Sumber "stok" = otomatis saat nomor ditandai TERJUAL; "manual" = diinput tangan. Nominal penjualan memakai harga jual etalase (mesin markup) saat dicatat.</p>
    <form method="get" action="<?= e(url('/cms/keuangan')) ?>" style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;margin-bottom:14px">
      <input type="hidden" name="v" value="transaksi">
      <div class="cms-row" style="margin:0"><label>Dari</label><input class="inp" type="date" name="d1" value="<?= $fF['d1'] !== '' ? e($fF['d1']) : '' ?>" style="max-width:150px"></div>
      <div class="cms-row" style="margin:0"><label>Sampai</label><input class="inp" type="date" name="d2" value="<?= $fF['d2'] !== '' ? e($fF['d2']) : '' ?>" style="max-width:150px"></div>
      <div class="cms-row" style="margin:0"><label>Jenis</label>
        <select name="jenis" class="fin-inp"><option value="">Semua</option>
          <option value="PENJUALAN" <?= $fF['jenis'] === 'PENJUALAN' ? 'selected' : '' ?>>Penjualan</option>
          <option value="BIAYA" <?= $fF['jenis'] === 'BIAYA' ? 'selected' : '' ?>>Biaya</option>
        </select></div>
      <div class="cms-row" style="margin:0"><label>Metode</label>
        <select name="metode" class="fin-inp"><option value="">Semua</option>
          <?php foreach ($metodes as $md): ?><option value="<?= e($md) ?>" <?= $fF['metode'] === $md ? 'selected' : '' ?>><?= e($md) ?></option><?php endforeach; ?>
        </select></div>
      <div class="cms-row" style="margin:0"><label>Nomor</label><input class="inp" type="text" name="q" inputmode="numeric" value="<?= e($fF['q']) ?>" placeholder="potongan nomor" style="max-width:150px"></div>
      <button class="btn btn-ghost btn-sm" type="submit">Filter</button>
      <?php /* v16: rentang cepat tanggal (pola daterangepicker) */ ?>
      <span class="sp-chips" style="gap:4px"><button class="sp-chip-btn" type="button" data-range="hari">Hari ini</button><button class="sp-chip-btn" type="button" data-range="7">7 hari</button><button class="sp-chip-btn" type="button" data-range="bulan">Bulan ini</button><button class="sp-chip-btn" type="button" data-range="bulanlalu">Bulan lalu</button><button class="sp-chip-btn" type="button" data-range="tahun">Tahun ini</button></span>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/keuangan?export=keuangan' . ($qsF !== '' ? '&' . $qsF : ''))) ?>">⬇ CSV</a>
    </form>
    <?php if ($rowsF): ?>
    <div class="sp-table-wrap"><table class="cms-table sp-table">
      <tr><th>Tanggal</th><th>Jenis</th><th>Nomor</th><th>Keterangan</th><th>Op / Toko</th><th>Metode</th><th data-sort="t">Nominal</th><th data-sort="t">Modal</th><th data-sort="off"></th></tr>
      <?php foreach ($rowsF as $rF): ?>
      <tr>
        <td style="direction:ltr;color:var(--muted)"><?= e((string)$rF['tanggal']) ?></td>
        <td><span class="fin-chip" style="background:<?= e($finJenisBg[(string)$rF['jenis']] ?? 'rgba(113,113,122,.2)') ?>;color:<?= e($finJenisInk[(string)$rF['jenis']] ?? '#71717a') ?>"><?= e((string)$rF['jenis']) ?></span></td>
        <td style="direction:ltr"><b><?= e((string)$rF['nomor'] !== '' ? fnum((string)$rF['nomor']) : '—') ?></b></td>
        <td style="color:var(--muted)"><?= e((string)$rF['keterangan'] !== '' ? $rF['keterangan'] : '—') ?></td>
        <td><?= e((string)$rF['operator'] !== '' ? $rF['operator'] : '—') ?><?= (string)$rF['kode_toko'] !== '' ? ' · ' . e((string)$rF['kode_toko']) : '' ?></td>
        <td><?= e((string)$rF['metode']) ?></td>
        <td style="direction:ltr" data-t="<?= (int)$rF['harga'] ?>"><b>Rp <?= number_format((int)$rF['harga'], 0, ',', '.') ?></b></td>
        <td style="direction:ltr;<?= (int)$rF['modal'] > 0 ? '' : 'color:var(--dim)' ?>" data-t="<?= (int)$rF['modal'] ?>">Rp <?= number_format((int)$rF['modal'], 0, ',', '.') ?></td>
        <td style="white-space:nowrap">
          <a class="btn btn-ghost btn-sm" href="<?= e(sp_cms16_u('/cms/keuangan', 'v=kuitansi&id=' . (int)$rF['id'])) ?>" title="Cetak kuitansi" target="_blank" rel="noopener"><?= sp_icon('printer', 13) ?></a>
        <form method="post" action="<?= e(url('/cms/keuangan')) ?>" style="display:inline" data-confirm="Hapus transaksi #<?= (int)$rF['id'] ?> (Rp <?= number_format((int)$rF['harga'], 0, ',', '.') ?>)?">
          <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
          <input type="hidden" name="cms_action" value="fin_del">
          <input type="hidden" name="fin_id" value="<?= (int)$rF['id'] ?>">
          <button class="btn btn-ghost btn-sm" type="submit" style="color:var(--sp-bad)" title="Hapus transaksi">🗑</button>
        </form></td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <?php if ($fpages > 1): ?>
    <p style="margin-top:10px;display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      <?php if ($halF > 1): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/keuangan?v=transaksi' . ($qsF !== '' ? '&' . $qsF : '') . '&hal=' . ($halF - 1))) ?>">← Sebelumnya</a><?php endif; ?>
      <span style="color:var(--muted);font-size:.8rem">Halaman <?= $halF ?>/<?= $fpages ?></span>
      <?php if ($halF < $fpages): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/keuangan?v=transaksi' . ($qsF !== '' ? '&' . $qsF : '') . '&hal=' . ($halF + 1))) ?>">Berikutnya →</a><?php endif; ?>
    </p>
    <?php endif; ?>
    <?php else: ?><p class="m-note">Belum ada transaksi — tandai nomor TERJUAL di tab Database/Stok, atau input manual di Dashboard Keuangan.</p><?php endif; ?>
  </div>
<?php elseif ($vF === 'harian'):
    $rH = sp_fin_report_harian($tglF);
?>
  <div class="cms-card">
    <h3>☀ Laporan harian — <?= e($tglF) ?></h3>
    <form method="get" action="<?= e(url('/cms/keuangan')) ?>" style="display:flex;gap:8px;align-items:flex-end;margin-bottom:14px">
      <input type="hidden" name="v" value="harian">
      <div class="cms-row" style="margin:0"><label>Tanggal</label><input class="inp" type="date" name="tgl" value="<?= e($tglF) ?>"></div>
      <button class="btn btn-ghost btn-sm" type="submit">Tampilkan</button>
    </form>
    <?php if ($rH !== null): ?>
    <div class="ops-stats" style="margin-bottom:14px">
      <div class="ops-stat"><span>Penjualan</span><b style="direction:ltr">Rp <?= number_format((int)($rH['penjualan'] ?? 0), 0, ',', '.') ?></b></div>
      <div class="ops-stat"><span>Unit terjual</span><b><?= (int)($rH['unit'] ?? 0) ?></b></div>
      <div class="ops-stat"><span>Rata-rata</span><b style="direction:ltr">Rp <?= number_format((int)($rH['rata'] ?? 0), 0, ',', '.') ?></b></div>
      <div class="ops-stat"><span>Biaya</span><b style="direction:ltr;color:var(--sp-bad)">Rp <?= number_format((int)($rH['biaya'] ?? 0), 0, ',', '.') ?></b></div>
      <div class="ops-stat"><span>Laba bersih</span><b style="direction:ltr;color:var(--sp-ok)">Rp <?= number_format((int)($rH['laba_bersih'] ?? 0), 0, ',', '.') ?></b></div>
    </div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:14px">
      <div><p class="hint" style="margin-bottom:6px"><b>Per metode</b></p>
        <table class="cms-table"><tr><th>Metode</th><th>Nominal</th></tr>
        <?php foreach (($rH['per_metode'] ?? []) as $k => $v): ?><tr><td><?= e((string)$k) ?></td><td style="direction:ltr">Rp <?= number_format((int)$v, 0, ',', '.') ?></td></tr><?php endforeach; ?>
        </table></div>
      <div><p class="hint" style="margin-bottom:6px"><b>Per operator</b></p>
        <table class="cms-table"><tr><th>Operator</th><th>Nominal</th></tr>
        <?php foreach (($rH['per_op'] ?? []) as $k => $v): ?><tr><td><?= e((string)$k) ?></td><td style="direction:ltr">Rp <?= number_format((int)$v, 0, ',', '.') ?></td></tr><?php endforeach; ?>
        </table></div>
      <div><p class="hint" style="margin-bottom:6px"><b>Per toko</b></p>
        <table class="cms-table"><tr><th>Toko</th><th>Nominal</th></tr>
        <?php foreach (($rH['per_toko'] ?? []) as $k => $v): ?><tr><td><?= e((string)$k) ?></td><td style="direction:ltr">Rp <?= number_format((int)$v, 0, ',', '.') ?></td></tr><?php endforeach; ?>
        </table></div>
    </div>
    <?php if ($rH['rows']): ?>
    <h3 style="margin-top:18px">Detail transaksi hari ini</h3>
    <div style="overflow-x:auto"><table class="cms-table">
      <tr><th>Jenis</th><th>Nomor</th><th>Keterangan</th><th>Metode</th><th>Nominal</th></tr>
      <?php foreach ($rH['rows'] as $rF): ?>
      <tr>
        <td><span class="fin-chip" style="background:<?= e($finJenisBg[(string)$rF['jenis']] ?? 'rgba(113,113,122,.2)') ?>;color:<?= e($finJenisInk[(string)$rF['jenis']] ?? '#71717a') ?>"><?= e((string)$rF['jenis']) ?></span></td>
        <td style="direction:ltr"><b><?= e((string)$rF['nomor'] !== '' ? fnum((string)$rF['nomor']) : '—') ?></b></td>
        <td style="color:var(--muted)"><?= e((string)$rF['keterangan'] !== '' ? $rF['keterangan'] : '—') ?></td>
        <td><?= e((string)$rF['metode']) ?></td>
        <td style="direction:ltr">Rp <?= number_format((int)$rF['harga'], 0, ',', '.') ?></td>
      </tr>
      <?php endforeach; ?>
    </table></div>
    <?php else: ?><p class="m-note">Belum ada transaksi pada tanggal ini.</p><?php endif; ?>
    <?php else: ?><p class="m-note">Tanggal tidak sah.</p><?php endif; ?>
  </div>
<?php else:
    $rB = sp_fin_report_bulanan($bulanF);
    $rBp = is_array($rB) ? (array)($rB['prev'] ?? []) : [];
    $dBul = (is_array($rB) && (int)($rBp['penjualan'] ?? 0) > 0) ? round((((int)($rB['penjualan'] ?? 0)) - ((int)$rBp['penjualan'])) / ((int)$rBp['penjualan']) * 100) : null;
?>
  <div class="cms-card">
    <h3>📆 Laporan bulanan — <?= e($bulanF) ?></h3>
    <form method="get" action="<?= e(url('/cms/keuangan')) ?>" style="display:flex;gap:8px;align-items:flex-end;margin-bottom:14px;flex-wrap:wrap">
      <input type="hidden" name="v" value="bulanan">
      <div class="cms-row" style="margin:0"><label>Bulan</label><input class="inp" type="month" name="bulan" value="<?= e($bulanF) ?>"></div>
      <button class="btn btn-ghost btn-sm" type="submit">Tampilkan</button>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/keuangan?export=keuangan&d1=' . $bulanF . '-01&d2=' . date('Y-m-t', strtotime($bulanF . '-01')))) ?>">⬇ Unduh CSV bulan ini</a>
    </form>
    <?php if ($rB !== null): ?>
    <div class="ops-stats" style="margin-bottom:14px">
      <div class="ops-stat"><span>Penjualan</span><b style="direction:ltr">Rp <?= number_format((int)($rB['penjualan'] ?? 0), 0, ',', '.') ?></b></div>
      <div class="ops-stat"><span>Unit</span><b><?= (int)($rB['unit'] ?? 0) ?></b></div>
      <div class="ops-stat"><span>Modal</span><b style="direction:ltr">Rp <?= number_format((int)($rB['modal'] ?? 0), 0, ',', '.') ?></b></div>
      <div class="ops-stat"><span>Biaya</span><b style="direction:ltr;color:var(--sp-bad)">Rp <?= number_format((int)($rB['biaya'] ?? 0), 0, ',', '.') ?></b></div>
      <div class="ops-stat"><span>Laba bersih</span><b style="direction:ltr;color:var(--sp-ok)">Rp <?= number_format((int)($rB['laba_bersih'] ?? 0), 0, ',', '.') ?></b></div>
      <div class="ops-stat"><span>vs <?= e(date('m-Y', strtotime($bulanF . '-01 -1 month'))) ?></span><b style="direction:ltr">Rp <?= number_format((int)($rBp['penjualan'] ?? 0), 0, ',', '.') ?><?= $dBul !== null ? ($dBul >= 0 ? ' <span style="font-size:.8rem;color:var(--sp-ok)">▲ ' . (int)$dBul . '%</span>' : ' <span style="font-size:.8rem;color:var(--sp-bad)">▼ ' . abs((int)$dBul) . '%</span>') : '' ?></b></div>
    </div>
    <h3>Per hari</h3>
    <div style="overflow-x:auto"><table class="cms-table">
      <tr><th>Tanggal</th><th>Unit</th><th>Penjualan</th><th>Biaya</th><th>Laba hari itu</th></tr>
      <?php foreach (($rB['per_hari'] ?? []) as $d => $v): ?>
      <tr><td style="direction:ltr"><?= e(date('d-m', strtotime((string)$d))) ?></td><td><?= (int)($v['unit'] ?? 0) ?></td>
      <td style="direction:ltr">Rp <?= number_format((int)($v['penjualan'] ?? 0), 0, ',', '.') ?></td>
      <td style="direction:ltr;color:<?= (int)($v['biaya'] ?? 0) > 0 ? 'var(--sp-bad)' : 'inherit' ?>">Rp <?= number_format((int)($v['biaya'] ?? 0), 0, ',', '.') ?></td>
      <td style="direction:ltr">Rp <?= number_format(((int)($v['penjualan'] ?? 0)) - ((int)($v['biaya'] ?? 0)), 0, ',', '.') ?></td></tr>
      <?php endforeach; ?>
      <tr><td><b>Total <?= e($bulanF) ?></b></td><td><b><?= (int)($rB['unit'] ?? 0) ?></b></td>
      <td style="direction:ltr"><b>Rp <?= number_format((int)($rB['penjualan'] ?? 0), 0, ',', '.') ?></b></td>
      <td style="direction:ltr"><b>Rp <?= number_format((int)($rB['biaya'] ?? 0), 0, ',', '.') ?></b></td>
      <td style="direction:ltr"><b>Rp <?= number_format((int)($rB['laba_bersih'] ?? 0), 0, ',', '.') ?></b></td></tr>
    </table></div>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:14px;margin-top:16px">
      <div><p class="hint" style="margin-bottom:6px"><b>Per operator</b></p>
        <table class="cms-table"><tr><th>Operator</th><th>Nominal</th></tr>
        <?php foreach (($rB['per_op'] ?? []) as $k => $v): ?><tr><td><?= e((string)$k) ?></td><td style="direction:ltr">Rp <?= number_format((int)$v, 0, ',', '.') ?></td></tr><?php endforeach; ?>
        </table></div>
      <div><p class="hint" style="margin-bottom:6px"><b>Per toko</b></p>
        <table class="cms-table"><tr><th>Toko</th><th>Nominal</th></tr>
        <?php foreach (($rB['per_toko'] ?? []) as $k => $v): ?><tr><td><?= e((string)$k) ?></td><td style="direction:ltr">Rp <?= number_format((int)$v, 0, ',', '.') ?></td></tr><?php endforeach; ?>
        </table></div>
      <div><p class="hint" style="margin-bottom:6px"><b>Per metode</b></p>
        <table class="cms-table"><tr><th>Metode</th><th>Nominal</th></tr>
        <?php foreach (($rB['per_metode'] ?? []) as $k => $v): ?><tr><td><?= e((string)$k) ?></td><td style="direction:ltr">Rp <?= number_format((int)$v, 0, ',', '.') ?></td></tr><?php endforeach; ?>
        </table></div>
      <div><p class="hint" style="margin-bottom:6px"><b>5 nomor termahal bulan ini</b></p>
        <table class="cms-table"><tr><th>Nomor</th><th>Harga jual</th></tr>
        <?php foreach (($rB['top5'] ?? []) as $rT): ?><tr><td style="direction:ltr"><b><?= e(fnum((string)$rT['nomor'])) ?></b></td><td style="direction:ltr">Rp <?= number_format((int)$rT['harga'], 0, ',', '.') ?></td></tr><?php endforeach; ?>
        </table></div>
    </div>
    <?php else: ?><p class="m-note">Bulan tidak sah.</p><?php endif; ?>
  </div>
<?php endif; ?>

<?php elseif ($spTab === 'otomasi'):
  /* v13.0.0 FUTURA 2045 — MESIN OTOMASI: gateway WhatsApp (Fonnte/Wablas/
     CallMeBot/Webhook/Mode UJI), rekap bulanan otomatis ke WA karyawan,
     Sentinel Pagi ke pemilik, pratinjau & kirim manual, riwayat audit. */
  require_once SP_BASE_DIR . '/includes/sp_wa.php';
  $sW = sp_wa_settings();
  $bulanW = (string)($_GET['bulan'] ?? date('Y-m', time() - 86400));
  if (!preg_match('/^\d{4}-\d{2}$/', $bulanW)) $bulanW = date('Y-m', time() - 86400);
  $repW = sp_abs_rekap($bulanW);
  $kryW = sp_abs_karyawan_list(true);
  $stHariW = @json_decode((string)@file_get_contents(SP_BASE_DIR . '/data/tmp/wa-state/hari.json'), true);
  $stRekapW = @json_decode((string)@file_get_contents(SP_BASE_DIR . '/data/tmp/wa-state/rekap.json'), true);
  $fotoN = 0; foreach ($kryW as $kW) if (sp_abs_foto_ada((int)$kW['id'])) $fotoN++;
  $riwayatW = is_file(SP_BASE_DIR . '/data/tmp/wa-audit.jsonl') ? array_reverse(array_slice(file(SP_BASE_DIR . '/data/tmp/wa-audit.jsonl', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES), -12)) : [];
?>
  <div class="cms-card">
    <h3>🤖 Gateway WhatsApp — pengaturan otomasi</h3>
    <p class="hint">Pilih provider sesuai layanan yang kamu langganan (Fonnte / Wablas / CallMeBot / Webhook). Token disimpan di <b>data/wa-gateway.php</b> — rahasia, tidak pernah ikut Git/ZIP. <b>Mode UJI</b> tidak butuh internet: pesan hanya dicatat ke file, aman untuk percobaan.</p>
    <form method="post" action="<?= e(url('/cms/otomasi')) ?>" class="cms-form">
      <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
      <input type="hidden" name="cms_action" value="wa_save">
      <div class="cms-row"><label>Gateway</label><select class="inp" name="provider">
        <?php foreach (['uji' => 'Mode UJI (tanpa kirim nyata)', 'fonnte' => 'Fonnte', 'wablas' => 'Wablas', 'callmebot' => 'CallMeBot (per nomor, gratis)', 'webhook' => 'Webhook custom (JSON)'] as $pk => $pl): ?><option value="<?= e($pk) ?>" <?= $sW['provider'] === $pk ? 'selected' : '' ?>><?= e($pl) ?></option><?php endforeach; ?>
      </select></div>
      <div class="cms-row"><label>Token / API key</label><input class="inp" type="text" name="token" value="<?= e((string)$sW['token']) ?>" maxlength="200" style="direction:ltr"></div>
      <div class="cms-row"><label>URL webhook</label><input class="inp" type="text" name="url_webhook" value="<?= e((string)$sW['url_webhook']) ?>" maxlength="200" style="direction:ltr" placeholder="https://… (khusus provider webhook)"></div>
      <div class="cms-row"><label>WA pemilik (62…)</label><input class="inp" type="text" name="wa_pemilik" value="<?= e((string)$sW['wa_pemilik']) ?>" maxlength="16" style="direction:ltr" placeholder="62812…"></div>
      <div class="cms-row"><label>Jadwal rekap (tanggal)</label><input class="inp" type="number" name="jadwal_rekap" min="1" max="28" value="<?= (int)$sW['jadwal_rekap'] ?>" style="max-width:90px"></div>
      <div class="cms-row"><label>Jam Sentinel (HH:MM)</label><input class="inp" type="text" name="jam_sentinel" value="<?= e((string)$sW['jam_sentinel']) ?>" maxlength="5" style="max-width:90px"></div>
      <div class="cms-row"><label>&nbsp;</label><span style="display:inline-flex;gap:16px;flex-wrap:wrap;font-size:.85rem">
        <label class="sp-switch"><input type="checkbox" name="aktif" value="1" <?= (int)$sW['aktif'] === 1 ? 'checked' : '' ?>><span class="sp-sw"></span><b>Gateway AKTIF</b></label>
        <label class="sp-switch"><input type="checkbox" name="rekap" value="1" <?= (int)$sW['rekap'] === 1 ? 'checked' : '' ?>><span class="sp-sw"></span>Rekap bulanan otomatis</label>
        <label class="sp-switch"><input type="checkbox" name="sentinel" value="1" <?= (int)$sW['sentinel'] === 1 ? 'checked' : '' ?>><span class="sp-sw"></span>Sentinel Pagi</label>
      </span></div>
      <div class="cms-acts"><button class="btn btn-gold btn-sm" type="submit">💾 Simpan Pengaturan</button></div>
    </form>
    <form method="post" action="<?= e(url('/cms/otomasi')) ?>" style="margin-top:10px">
      <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
      <input type="hidden" name="cms_action" value="wa_test">
      <button class="btn btn-ghost btn-sm" type="submit">📣 Kirim pesan TES ke WA pemilik</button>
    </form>
  </div>

  <div class="cms-card">
    <h3>📡 Status mesin otomasi</h3>
    <div class="cms-kv">
      <div><b style="color:<?= (int)$sW['aktif'] === 1 ? 'var(--sp-ok)' : 'var(--sp-bad)' ?>"><?= (int)$sW['aktif'] === 1 ? 'AKTIF' : 'NONAKTIF' ?></b><span>Gateway (<?= e((string)$sW['provider']) ?>)</span></div>
      <div><b><?= $kryW ? count($kryW) . ' orang' : '—' ?></b><span>Karyawan aktif</span></div>
      <div><b><?= $fotoN ? $fotoN . ' berfoto' : 'belum ada' ?></b><span>Foto profil nametag</span></div>
      <div><b><?= e((string)($stHariW['hari'] ?? '—')) ?></b><span>Tick otomasi terakhir dijalankan</span></div>
      <div><b style="color:<?= (int)$sW['sentinel'] === 1 ? 'var(--sp-ok)' : 'inherit' ?>"><?= (int)$sW['sentinel'] === 1 ? e((string)$sW['jam_sentinel']) : 'mati' ?></b><span>Sentinel Pagi (jam mulai cek)</span></div>
      <div><b style="color:<?= (int)$sW['rekap'] === 1 ? 'var(--sp-ok)' : 'inherit' ?>"><?= e((string)($stRekapW['bulan'] ?? '—')) ?></b><span>Rekap otomatis terakhir<?= ($stRekapW['ringkas'] ?? '') !== '' ? ' · ' . e((string)$stRekapW['ringkas']) : '' ?></span></div>
    </div>
  </div>

  <div class="cms-card">
    <h3>💬 Rekap WhatsApp — pratinjau &amp; kirim manual</h3>
    <p class="hint">Ini persis pesan yang dikirim otomatis pada tanggal <?= (int)$sW['jadwal_rekap'] ?> tiap bulan (rekap bulan SEBELUMNYA). Karyawan tanpa nomor WA dilewati; pemilik selalu menerima ringkasan tim.</p>
    <form method="get" action="<?= e(url('/cms/otomasi')) ?>" style="display:flex;gap:8px;align-items:flex-end;margin-bottom:12px">
      <div class="cms-row" style="margin:0"><label>Bulan rekap</label><input class="inp" type="month" name="bulan" value="<?= e($bulanW) ?>"></div>
      <button class="btn btn-ghost btn-sm" type="submit">Tampilkan pratinjau</button>
    </form>
    <?php $plW = sp_wa_pesan_rekap_pemilik($bulanW, $repW); ?>
    <div style="display:grid;gap:10px">
      <?php foreach ($kryW as $kW): $prW = sp_wa_pesan_rekap($bulanW, $kW, $repW); if ($prW === null) continue; ?>
      <div style="background:rgba(0,0,0,.05);border:1px solid var(--line2);border-radius:12px;padding:12px 14px">
        <b style="font-size:.8rem"><?= e((string)$kW['kode'] . ' · ' . (string)$kW['nama']) ?></b><?= (string)$kW['wa'] !== '' ? ' <span style="color:var(--muted);font-size:.72rem">→ +' . e((string)$kW['wa']) . '</span>' : ' <span style="color:var(--sp-warn);font-size:.72rem">· tanpa nomor WA</span>' ?>
        <pre style="white-space:pre-wrap;font-size:.72rem;margin:6px 0 0;font-family:inherit"><?= e($prW['pesan']) ?></pre>
      </div>
      <?php endforeach; ?>
      <?php if ($plW !== null): ?>
      <div style="background:rgba(201,185,104,.08);border:1px solid var(--line2);border-radius:12px;padding:12px 14px">
        <b style="font-size:.8rem">👤 Ringkasan tim → WA pemilik</b>
        <pre style="white-space:pre-wrap;font-size:.72rem;margin:6px 0 0;font-family:inherit"><?= e($plW) ?></pre>
      </div>
      <?php endif; ?>
    </div>
    <form method="post" action="<?= e(url('/cms/otomasi')) ?>" style="margin-top:12px" data-confirm="Kirim rekap <?= e($bulanW) ?> ke semua karyawan (yang punya WA) + pemilik SEKARANG?">
      <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
      <input type="hidden" name="cms_action" value="wa_kirim">
      <input type="hidden" name="wa_bulan" value="<?= e($bulanW) ?>">
      <button class="btn btn-gold btn-sm" type="submit">🚀 Kirim rekap <?= e($bulanW) ?> sekarang</button>
    </form>
  </div>

  <div class="cms-card">
    <h3>📜 Riwayat otomasi (12 terakhir)</h3>
    <?php if ($riwayatW): ?><div class="sp-table-wrap"><table class="cms-table sp-table" data-table="bare"><?php foreach ($riwayatW as $rw): $jW = @json_decode((string)$rw, true); if (!is_array($jW)) continue; ?>
      <tr><td style="white-space:nowrap;color:var(--muted);font-size:.72rem"><?= e(mb_substr((string)($jW['t'] ?? ''), 0, 16)) ?></td><td style="white-space:nowrap"><b><?= e((string)($jW['aksi'] ?? '')) ?></b></td><td style="font-size:.8rem"><?= e(mb_substr((string)($jW['detail'] ?? ''), 0, 120)) ?></td></tr>
    <?php endforeach; ?></table></div><?php else: ?><p class="m-note">Belum ada riwayat — jalankan pesan TES atau kirim manual untuk mulai.</p><?php endif; ?>
  </div>
<?php elseif ($spTab === 'artikel'): ?>
  <?php
    $editSlug = preg_replace('/[^a-z0-9\-]/', '', (string)($_GET['edit'] ?? ''));
    $art = null;
    if ($editSlug !== '' && is_file(SP_BASE_DIR . '/data/artikel/' . $editSlug . '.json')) $art = json_decode((string)file_get_contents(SP_BASE_DIR . '/data/artikel/' . $editSlug . '.json'), true);
  ?>
  <div class="cms-card">
    <h3><?= $art ? 'Edit artikel' : 'Tulis artikel baru' ?></h3>
    <p class="hint">Artikel JSON tampil otomatis di /artikel dan feed situs. Paragraf dipisahkan BARIS KOSONG. Slug jadi URL: /artikel/<?= e($art ? $editSlug : 'slug-artikel') ?></p>
    <form method="post" action="<?= e(url('/cms/artikel')) ?>" class="cms-form">
      <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
      <input type="hidden" name="cms_action" value="save_article">
      <div class="cms-row"><label>Judul</label><input class="inp" type="text" name="art_judul" id="artJudul" value="<?= e($art['judul'] ?? '') ?>" maxlength="120" required></div>
      <div class="cms-row"><label>Slug URL</label><input class="inp" type="text" name="art_slug" id="artSlug" value="<?= e($art['slug'] ?? '') ?>" placeholder="kosongkan = dari judul" style="direction:ltr"></div>
      <div class="cms-row"><label>Tanggal</label><input class="inp" type="date" name="art_tgl" value="<?= e($art['tgl'] ?? date('Y-m-d')) ?>"></div>
      <div class="cms-row"><label>Ringkasan</label><textarea name="art_ringkas" style="min-height:64px"><?= e($art['ringkas'] ?? '') ?></textarea></div>
      <div class="cms-row"><label>Paragraf<br><span style="font-weight:400;font-size:.72rem">pisahkan dengan baris kosong</span></label>
        <span><textarea name="art_paragraf" id="artParagraf" style="min-height:200px"><?= e(implode("\n\n", (array)($art['paragraf'] ?? []))) ?></textarea>
        <?php /* v16: penghitung editor (pola editors AdminLTE/Gentelella) */ ?>
        <div class="sp-counter" aria-live="polite"><span>Kata <b id="artWords">0</b></span><span>Karakter <b id="artChars">0</b></span><span>Baca ± <b id="artTime">1 mnt</b></span></div></span></div>
      <div class="cms-row"><label>Kata kunci<br><span style="font-weight:400;font-size:.72rem">pisah koma</span></label><input class="inp" type="text" name="art_kata" value="<?= e(implode(', ', (array)($art['kata_kunci'] ?? []))) ?>"></div>
      <div class="cms-acts"><button class="btn btn-gold" type="submit"><?= $art ? 'Simpan Perubahan' : 'Terbitkan Artikel' ?></button>
        <?php if ($art): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/artikel')) ?>">Batal (tulis baru)</a><?php endif; ?></div>
    </form>
  </div>
  <div class="cms-card">
    <h3>Artikel terbit</h3>
    <table class="cms-table">
      <tr><th>Judul</th><th>Tanggal</th><th>Aksi</th></tr>
      <?php foreach (sp_article_auto() as $s => $a): ?>
      <tr>
        <td><b><?= e($a['title']) ?></b><br><span style="color:var(--dim);font-size:.72rem"><?= e($s) ?></span></td>
        <td><?= e(date('d-m-Y', $a['ts'])) ?></td>
        <td style="white-space:nowrap">
          <a class="btn btn-ghost btn-sm" href="<?= e(url('/artikel/' . $s)) ?>">Lihat</a>
          <a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/artikel') . '&edit=' . rawurlencode($s)) ?>">Edit</a>
          <form method="post" action="<?= e(url('/cms/artikel')) ?>" style="display:inline" data-confirm="Hapus artikel '<?= e($s) ?>' permanen?">
            <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>"><input type="hidden" name="cms_action" value="delete_article"><input type="hidden" name="art_slug_del" value="<?= e($s) ?>">
            <button class="btn btn-ghost btn-sm" type="submit">Hapus</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>

<?php elseif ($spTab === 'tampilan'): $accCur = (string)($GLOBALS['CFG']['brand_accent'] ?? ''); ?>
  <div class="cms-card">
    <h3>Warna aksen situs</h3>
    <p class="hint">Mengganti aksen brand (tombol, chip, judul gradient, glow) di SELURUH situs tanpa sentuh CSS. Bawaan v11: <b>#6d28d9</b> (Aurora Imperium). Kosongkan lalu simpan untuk kembali ke bawaan.</p>
    <?php /* v16: kustomisasi tampilan (pola layout-customizer AdminLTE v4 + theme Gentelella) */ ?>
    <p class="nx-qa" style="margin:0 0 16px">
      <button class="btn btn-gold btn-sm" type="button" onclick="document.getElementById('spCfgBtn').click()"><?= sp_icon('sliders', 15) ?> Kustomisasi tampilan (mode gelap, sidebar, tata letak)</button>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('/warna')) ?>"><?= sp_icon('globe', 14) ?> Audit kontras situs</a>
    </p>
    <form method="post" action="<?= e(url('/cms/tampilan')) ?>" style="display:flex;gap:14px;align-items:center;flex-wrap:wrap">
      <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
      <input type="hidden" name="cms_action" value="save_accent">
      <span class="sp-swatches" style="margin:0"><?php foreach (['#6d28d9' => 'Aurora', '#4c1d95' => 'Imperium', '#0e7490' => 'Samudra', '#047857' => 'Zamrud', '#b45309' => 'Amber', '#be123c' => 'Rubin', '#1d4ed8' => 'Safir'] as $hp => $np): ?>
        <button class="sp-swatch<?= strtolower($accCur) === $hp || ($accCur === '' && $hp === '#6d28d9') ? ' on' : '' ?>" type="submit" name="accent" value="<?= e($hp) ?>" style="--sw:<?= e($hp) ?>" title="Aksen <?= e($np) ?>" aria-label="Aksen <?= e($np) ?> <?= e($hp) ?>"></button><?php endforeach; ?></span>
      <input type="color" name="accent" value="<?= e($accCur !== '' ? $accCur : '#6d28d9') ?>" aria-label="Warna aksen kustom" style="width:70px;height:44px;border-radius:12px;border:1px solid var(--line2);background:rgba(27,18,64,.06);padding:4px">
      <span style="color:var(--muted);font-size:.84rem">Hex: <code style="color:var(--acc2)"><?= e($accCur !== '' ? $accCur : 'bawaan (#6d28d9)') ?></code></span>
      <button class="btn btn-gold btn-sm" type="submit">Simpan Warna</button>
    </form>
    <p class="hint" style="margin-top:10px">Preset: Aurora (bawaan) · Imperium · Samudra · Zamrud · Amber · Rubin · Safir. Aksen diterapkan ke seluruh situs — mode gelap CMS memakai varian aksen yang lebih terang agar kontras tetap terjaga.</p>
  </div>

<?php elseif ($spTab === 'sandi'): $authCur = is_file(sp_cms_auth_file()) ? @include sp_cms_auth_file() : []; ?>
  <div class="cms-card">
    <h3>Username & password CMS</h3>
    <p class="hint">Password disimpan sebagai HASH bcrypt — password asli tidak pernah tersimpan. Password baru minimal 8 karakter.</p>
    <form method="post" action="<?= e(url('/cms/sandi')) ?>" class="cms-form">
      <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
      <input type="hidden" name="cms_action" value="save_pass">
      <div class="cms-row"><label>Password lama</label><input class="inp" type="password" name="pass_old" required autocomplete="current-password"></div>
      <div class="cms-row"><label>Username baru<br><span style="font-weight:400;font-size:.72rem">kosongkan = tetap "<?= e($authCur['user'] ?? '-') ?>"</span></label><input class="inp" type="text" name="cms_user_new" autocomplete="username"></div>
      <div class="cms-row"><label>Password baru</label><input class="inp" type="password" name="pass_new" minlength="8" required autocomplete="new-password"></div>
      <div class="cms-row"><label>Ulangi password baru</label><input class="inp" type="password" name="pass_new2" minlength="8" required autocomplete="new-password"></div>
      <div class="cms-acts"><button class="btn btn-gold" type="submit">Ganti Kredensial</button></div>
    </form>
  </div>
  <?php require SP_BASE_DIR . '/includes/cms/part_sandi_keamanan.php'; /* v16: auto-kunci + 2FA */ ?>

<?php elseif ($spTab === 'log'): ?>
  <div class="cms-card">
    <h3>Log error (tanpa data pribadi)</h3>
    <p class="hint">Maks 200 baris terakhir. Kosong = situs sehat.</p>
    <?php $tail = sp_log_tail(50); ?>
    <?php if (!$tail): ?><p class="m-note">Log kosong — tidak ada kejadian.</p><?php else: ?>
    <div style="background:var(--panel);border:1px solid var(--line2);border-radius:12px;padding:12px;max-height:340px;overflow:auto">
      <?php foreach ($tail as $ln): ?><div style="font-family:ui-monospace,monospace;font-size:.74rem;color:var(--muted);padding:2px 0"><?= e($ln) ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="cms-acts">
      <form method="post" action="<?= e(url('/cms/log')) ?>"><input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>"><input type="hidden" name="cms_action" value="clear_log"><button class="btn btn-ghost btn-sm" type="submit">Bersihkan log</button></form>
      <form method="post" action="<?= e(url('/cms/log')) ?>"><input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>"><input type="hidden" name="cms_action" value="clear_cache"><button class="btn btn-ghost btn-sm" type="submit">Bersihkan cache halaman</button></form>
    </div>
  </div>
  <?php require SP_BASE_DIR . '/includes/cms/part_log_pemeliharaan.php'; /* v16: mode pemeliharaan + manajer cadangan */ ?>
<?php endif; ?>

<?php sp_ui_shell_close(); ?>
<?php endif; ?>
<?php layout_footer($page); ?>
