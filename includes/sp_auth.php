<?php
/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   includes/sp_auth.php — KEAMANAN AKSES CMS: LAYAR KUNCI + 2FA TOTP
   (pola lockscreen AdminLTE v4 & verify_2fa Gentelella).

   LAYAR KUNCI: pemilik (atau skrip idle otomatis, menit dari config
   keamanan.auto_lock_menit) mengunci layar tanpa keluar — semua aksi
   POST ditolak & halaman CMS diganti layar kunci sampai sandi dimasukkan
   kembali (rate-limit 8 / 10 menit). Menutup jendela tetap = logout
   biasa (tidak ada sesi permanen).

   2FA TOTP (RFC 4226 / 6238, SHA-1, 30 dtk, 6 digit): opsional;
   rahasia disimpan di data/cms_auth.php (gitignored) — kredensial yang
   sama dengan sandi. Saat login, sandi benar → minta kode 6 digit dari
   aplikasi autentikator (window ±1 langkah, rate-limit 10 / 10 menit).
   Lupa autentikator? Hapus kunci totp_* dari data/cms_auth.php lewat
   FTP (dokumentasi CMS) — jalan pulang yang jujur, tanpa email.
   ============================================================ */

/* ---------- LAYAR KUNCI ---------- */
function sp_auth_locked() { return !empty($_SESSION['cms_locked']); }
function sp_auth_lock($sumber = 'manual') {
    if (session_status() === PHP_SESSION_NONE) return false;
    if (!empty($_SESSION['cms_locked'])) return false;
    $_SESSION['cms_locked'] = time();
    $_SESSION['cms_locked_dari'] = (string)$sumber;
    if (function_exists('sp_log_error')) sp_log_error('cms: layar dikunci (' . $sumber . ')');
    return true;
}
/* sandi → [ok, pesan] (membuka kunci) */
function sp_auth_unlock($pass) {
    if (!sp_auth_locked()) return [false, 'Layar tidak sedang terkunci.'];
    if (!sp_rate_limit('cms-unlock', 8, 600)) return [false, 'Terlalu banyak percobaan — tunggu 10 menit.'];
    $auth = is_file(SP_BASE_DIR . '/data/cms_auth.php') ? @include SP_BASE_DIR . '/data/cms_auth.php' : null;
    if (!is_array($auth) || empty($auth['hash']) || !is_string($pass) || !password_verify($pass, (string)$auth['hash'])) {
        if (function_exists('sp_log_error')) sp_log_error('cms: buka kunci gagal');
        return [false, 'Sandi salah — coba lagi.'];
    }
    unset($_SESSION['cms_locked'], $_SESSION['cms_locked_dari']);
    if (function_exists('sp_log_error')) sp_log_error('cms: layar dibuka');
    return [true, 'Layar dibuka.'];
}
function sp_auth_auto_lock_menit() {
    $m = (int)($GLOBALS['CFG']['keamanan']['auto_lock_menit'] ?? 15);
    return max(0, min(240, $m));
}

/* ---------- TOTP / HOTP ---------- */
function sp_auth_b32_encode($raw) {
    $a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $o = ''; $v = 0; $b = 0;
    for ($i = 0; $i < strlen($raw); $i++) {
        $v = ($v << 8) | ord($raw[$i]); $b += 8;
        while ($b >= 5) { $b -= 5; $o .= $a[($v >> $b) & 31]; }
    }
    if ($b > 0) { $v <<= 5 - $b; $o .= $a[$v & 31]; }
    while (strlen($o) % 8 !== 0) $o .= '=';
    return $o;
}
function sp_auth_b32_decode($b32) {
    $a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $o = ''; $v = 0; $b = 0;
    foreach (str_split(strtoupper(preg_replace('/[^A-Z2-7]/', '', (string)$b32)), 1) as $ch) {
        $v = ($v << 5) | strpos($a, $ch); $b += 5;
        if ($b >= 8) { $b -= 8; $o .= chr(($v >> $b) & 255); }
    }
    return $o;
}
function sp_auth_hotp($keyRaw, $counter, $digits = 6) {
    $c = pack('N', 0) . pack('N', (int)$counter);        // 8 byte big-endian
    $h = hash_hmac('sha1', $c, $keyRaw, true);
    $off = ord($h[19]) & 0x0f;
    $n = ((ord($h[$off]) & 0x7f) << 24) | (ord($h[$off + 1]) << 16) | (ord($h[$off + 2]) << 8) | ord($h[$off + 3]);
    return str_pad((string)($n % (10 ** (int)$digits)), (int)$digits, '0', STR_PAD_LEFT);
}
function sp_auth_totp_code($secretB32, $ts = null, $digits = 6, $step = 30) {
    $ts = $ts === null ? time() : (int)$ts;
    return sp_auth_hotp(sp_auth_b32_decode($secretB32), intdiv($ts, (int)$step), $digits);
}
/* kode 6 digit valid? (window ±1 langkah = ±30 dtk, menampung jam yang meleset) */
function sp_auth_totp_verify($secretB32, $code, $ts = null, $window = 1) {
    $code = preg_replace('/\D/', '', (string)$code);
    if (strlen($code) !== 6 || $secretB32 === '') return false;
    $ts = $ts === null ? time() : (int)$ts;
    for ($o = -(int)$window; $o <= (int)$window; $o++) {
        if (hash_equals(sp_auth_totp_code($secretB32, $ts + $o * 30), $code)) return true;
    }
    return false;
}
function sp_auth_totp_secret() { return sp_auth_b32_encode(random_bytes(20)); }
function sp_auth_totp_uri($user, $secret, $issuer = 'SEMESTA PERDANA') {
    return 'otpauth://totp/' . rawurlencode($issuer . ':' . (string)$user) . '?secret=' . rawurlencode((string)$secret)
        . '&issuer=' . rawurlencode($issuer) . '&algorithm=SHA1&digits=6&period=30';
}
/* status 2FA dari berkas kredensial: [aktif, secret, user] */
function sp_auth_2fa() {
    $auth = is_file(SP_BASE_DIR . '/data/cms_auth.php') ? @include SP_BASE_DIR . '/data/cms_auth.php' : null;
    $auth = is_array($auth) ? $auth : [];
    return ['aktif' => !empty($auth['totp_aktif']), 'secret' => (string)($auth['totp_secret'] ?? ''), 'user' => (string)($auth['user'] ?? '')];
}
/* tulis kredensial (hash tetap) + kunci 2FA — backup dulu, validasi include, atomik */
function sp_auth_write(array $auth) {
    $path = SP_BASE_DIR . '/data/cms_auth.php';
    $dir = SP_BASE_DIR . '/data/tmp/backups';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $tmp = SP_BASE_DIR . '/data/tmp/cms_auth.new.php';
    $content = "<?php\n/* SEMESTA PERDANA — kredensial CMS — diperbarui " . date('d-m-Y H:i') . " (v16 keamanan) */\nreturn " . var_export($auth, true) . ";\n";
    if (@file_put_contents($tmp, $content) === false) return [false, 'Gagal menulis berkas sementara.'];
    $chk = @include $tmp;
    if (!is_array($chk) || empty($chk['user']) || empty($chk['hash'])) { @unlink($tmp); return [false, 'Validasi kredensial gagal — berkas asli tidak diubah.']; }
    if (is_file($path)) @copy($path, $dir . '/cms_auth.php-' . date('Ymd-His') . '.bak');
    if (!@rename($tmp, $path)) { @unlink($tmp); return [false, 'Gagal menimpa berkas kredensial (izin?).']; }
    @chmod($path, 0644);
    return [true, 'Kredensial tersimpan.'];
}
