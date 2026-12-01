<?php
/* ---------- v5.1.0: lapisan MySQL opsional — SEMUA nomor tampil dari database ----------
   Prinsip yang sama dengan sp_db.php (SQLite percepatan): TIDAK ADA jalur yang
   bergantung pada DB. Bila config.storage = 'mysql' tapi kredensial salah /
   ekstensi pdo_mysql tidak ada / server mati → aplikasi jatuh ke CSV (600
   premium) secara diam + mencatat ke log observabilitas. Situs tidak pernah
   patah hanya karena database tidak bisa dihubungi.

   Kolom pola (operator, cat_primary, cats, run_d, run_len, serial_len, ekor)
   PRA-TERKOMPUTASI saat impor (scripts/sp_make_mysql_full.py, memakai port
   engine yang sama dengan aplikasi) sehingga tidak ada analisis 177 ribu baris
   per permintaan — analisis penuh hanya untuk nomor yang benar-benar tampil
   (analisis malas via sp_ensure_a di helpers.php). */

/* mode aktif? storage='mysql' ATAU 'auto' (v9: auto juga mencoba MySQL
   sebagai sumber kedua bila SQLite gagal) di config.php */
function sp_mysql_mode() {
    $m = (string)($GLOBALS['CFG']['storage'] ?? 'csv');
    return $m === 'mysql' || $m === 'auto';
}

/* v8.5.3: alasan kegagalan terakhir (ditampilkan di /status — TIDAK diam lagi).
   null = belum ada kegagalan. String = pesan berbahasa manusia tanpa kredensial. */
function sp_mysql_last_error() {
    return $GLOBALS['SP_MYSQL_ERR'] ?? null;
}
function sp_mysql_fail(string $why) {
    $GLOBALS['SP_MYSQL_ERR'] = $why;
    if (function_exists('sp_log_error')) sp_log_error('mysql: ' . $why);
}

/* koneksi PDO baca-saja (memo per permintaan); null = gagal → pemanggil fallback */
function sp_mysql_pdo() {
    static $pdo = false; /* false = belum dicoba, null = gagal, objek = siap */
    if ($pdo !== false) return $pdo;
    if (!class_exists('PDO') || !in_array('mysql', PDO::getAvailableDrivers(), true)) {
        sp_mysql_fail('ekstensi pdo_mysql TIDAK tersedia di PHP aktif (PHP ' . PHP_VERSION . ') — obat: cPanel → Select PHP Version → pilih PHP 8.3 (di PHP 8.5 pdo_mysql belum tersedia/stabil), lalu centang ekstensi pdo_mysql');
        $pdo = null;
        return null;
    }
    $c = (array)($GLOBALS['CFG']['mysql'] ?? []);
    try {
        if (getenv('SP_MYSQL_TEST_DSN') !== false && getenv('SP_MYSQL_TEST_DSN') !== '') {
            /* HANYA untuk pengujian lokal (DSN sqlite dsb.) — di hosting biarkan kosong */
            $pdo = new PDO((string)getenv('SP_MYSQL_TEST_DSN'), null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } else {
            $dsn = 'mysql:host=' . ($c['host'] ?? 'localhost')
                . ';port=' . (int)($c['port'] ?? 3306)
                . ';dbname=' . ($c['name'] ?? '')
                . ';charset=' . ($c['charset'] ?? 'utf8mb4');
            $pdo = new PDO($dsn, (string)($c['user'] ?? ''), (string)($c['pass'] ?? ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                /* tanpa buffer: 177 ribu baris dibaca mengalir — hemat memori */
                PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => false,
            ]);
        }
    } catch (Throwable $e) {
        /* v8.5.3: terjemahkan pesan PDO umum jadi petunjuk yang bisa dieksekusi pemilik */
        $m = $e->getMessage();
        $why = $m;
        if (str_contains($m, 'Access denied')) {
            $why = 'Access denied — user/password MySQL di config.php salah (cek cPanel → MySQL Databases → Current Users, lalu ADD USER TO DATABASE bila user belum diberi akses)';
        } elseif (str_contains($m, 'Unknown database')) {
            $why = 'Database "' . ($c['name'] ?? '') . '" tidak ada di hosting — buat di cPanel → MySQL Databases atau betulkan \'name\' di config.php';
        } elseif (str_contains($m, 'Connection refused') || str_contains($m, 'getaddrinfo')) {
            $why = 'Server MySQL tidak bisa dihubungi — host harus "localhost" di hampir semua cPanel';
        } elseif (str_contains($m, 'could not find driver') || str_contains($m, 'Undefined constant PDO')) {
            /* v11.2.2: laporan pemilik — hosting memakai PHP 8.5 yang belum punya pdo_mysql */
            $why = 'Driver pdo_mysql tidak tersedia di PHP aktif (PHP ' . PHP_VERSION . ') — obat: cPanel → Select PHP Version → pilih PHP 8.3 (di PHP 8.5 pdo_mysql belum tersedia), lalu aktifkan pdo_mysql';
        }
        sp_mysql_fail($why);
        $pdo = null;
    }
    return $pdo;
}

/* tanda dataset (jumlah baris + updated_at terbaru) untuk kunci cache halaman —
   berubah otomatis setiap re-impor → cache lama kedaluwarsa sendiri */
function sp_mysql_sig() {
    static $sig = null;
    if ($sig !== null) return $sig;
    $f = SP_BASE_DIR . '/data/tmp/cache/mysql-sig.json';
    if (is_file($f) && time() - (int)@filemtime($f) < 60) {
        $j = json_decode((string)@file_get_contents($f), true);
        if (is_array($j) && isset($j['sig'])) return (string)$j['sig'];
    }
    $sig = 'mysql0';
    $pdo = sp_mysql_pdo();
    if ($pdo !== null) {
        try {
            $r = $pdo->query("SELECT COUNT(*) AS c, COALESCE(MAX(updated_at), '') AS m FROM numbers")->fetch();
            if ($r) $sig = 'mysql' . (int)$r['c'] . '-' . substr(md5((string)$r['m']), 0, 6);
        } catch (Throwable $e) {
            if (function_exists('sp_log_error')) sp_log_error('mysql sig: ' . $e->getMessage());
        }
    }
    @mkdir(dirname($f), 0775, true);
    @file_put_contents($f, json_encode(['sig' => $sig]), LOCK_EX);
    return $sig;
}

/* baris statistik dataset untuk /admin & /status (jumlah, umur sinkron) */
function sp_mysql_info() {
    $pdo = sp_mysql_pdo();
    if ($pdo === null) return null;
    try {
        $r = $pdo->query("SELECT COUNT(*) AS c, SUM(status = 'AVAILABLE') AS avail, COALESCE(MAX(updated_at), '') AS m FROM numbers")->fetch();
        if (!$r) return null;
        return ['total' => (int)$r['c'], 'avail' => (int)$r['avail'], 'synced' => (string)$r['m']];
    } catch (Throwable $e) {
        return null;
    }
}
