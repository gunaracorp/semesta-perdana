<?php
/* ---------- v4.61.0 (Hari 61): SQLite opsional — fallback JSON, jangan patah ----------
   Lapisan DB opsional: bila ekstensi pdo_sqlite ADA dan berkas
   database/numbers.sqlite dibangun (scripts/sp_build_sqlite.py), query kompleks
   bisa lewat SQLite. Bila TIDAK, semua jalur tetap berjalan dari CSV/JSON —
   fallback adalah default; SQLite hanya percepatan. Prinsip: tak ada jalur
   yang bergantung pada DB. */
function sp_db_available() {
    if (!class_exists('PDO') || !in_array('sqlite', PDO::getAvailableDrivers(), true)) return false;
    return is_file(SP_BASE_DIR . '/database/numbers.sqlite');
}
/* Jalankan SELECT baca-saja; bila DB tak tersedia/gagal → null (pemanggil fallback). */
function sp_db_query($sql, $params = []) {
    static $pdo = null;
    if (!sp_db_available()) return null;
    try {
        if ($pdo === null) {
            $pdo = new PDO('sqlite:' . SP_BASE_DIR . '/database/numbers.sqlite', null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            @$pdo->exec('PRAGMA query_only = 1');
        }
        $st = $pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll();
    } catch (Throwable $e) {
        if (function_exists('sp_log_error')) sp_log_error('db: ' . $e->getMessage());
        $pdo = null;
        return null;
    }
}
/* ---------- v9.0.0: SUMBER DATA UTAMA — SQLite penuh 177.855 baris ----------
   Akar fix bug "600": file database/numbers.sqlite (ikut repo, pola penuh
   praterkomputasi oleh scripts/sp_build_sqlite_v9.php) kini sumber pertama
   pada mode 'auto' — TANPA konfigurasi apa pun di hosting. Syarat sah:
   tabel meta harus membawa version='9' (skema kolom pola lengkap); SQLite
   lama v8 (8 kolom, tanpa pola) DITOLAK dan rantai lanjut ke MySQL/CSV
   dengan alasan keras di /status — tidak pernah jatuh diam-diam. */
function sp_sqlite_full_rows($now) {
    if (!class_exists('PDO') || !in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        $GLOBALS['SP_SQLITE_ERR'] = 'ekstensi pdo_sqlite tidak tersedia di PHP hosting — aktifkan pdo_sqlite (umumnya bawaan cPanel)';
        return [];
    }
    $f = SP_BASE_DIR . '/database/numbers.sqlite';
    if (!is_file($f)) {
        $GLOBALS['SP_SQLITE_ERR'] = 'berkas database/numbers.sqlite tidak ada — bangun dengan: php scripts/sp_build_sqlite_v9.php';
        return [];
    }
    static $pdo = null;
    try {
        if ($pdo === null) {
            $pdo = new PDO('sqlite:' . $f, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            @$pdo->exec('PRAGMA query_only = 1');
        }
        /* kontrak skema v9: versi WAJIB '9' — bila bukan, tolak (bukan diam) */
        $ver = null;
        try {
            $q = $pdo->query("SELECT v FROM meta WHERE k = 'version'");
            $ver = $q ? $q->fetchColumn() : false;
        } catch (Throwable $e) { $ver = false; }
        if ((string)$ver !== '9') {
            $GLOBALS['SP_SQLITE_ERR'] = 'skema numbers.sqlite bukan v9 (versi: ' . ((string)$ver === false ? 'tidak ada' : (string)$ver) . ') — jalankan ulang scripts/sp_build_sqlite_v9.php';
            $pdo = null;
            return [];
        }
        $st = $pdo->query('SELECT id, nomor, harga, status, umur_hari, operator, cat_primary, cats, run_d, run_len, serial_len, ekor, kode_toko FROM numbers ORDER BY id');
        $rows = sp_map_db_rows($st, $now);
        $st->closeCursor();
        if (!$rows) {
            $GLOBALS['SP_SQLITE_ERR'] = 'numbers.sqlite v9 ada tapi 0 baris — jalankan ulang scripts/sp_build_sqlite_v9.php';
            $pdo = null;
            return [];
        }
        return $rows;
    } catch (Throwable $e) {
        $GLOBALS['SP_SQLITE_ERR'] = 'SQLite gagal: ' . $e->getMessage();
        if (function_exists('sp_log_error')) sp_log_error('sqlite full: ' . $e->getMessage());
        $pdo = null;
        return [];
    }
}
/* v9.0.0: sidik jari dataset SQLite (ukuran + mtime) untuk kunci cache —
   re-build database → cache halaman lama kedaluwarsa otomatis */
function sp_sqlite_sig() {
    static $sig = null;
    if ($sig !== null) return $sig;
    $f = SP_BASE_DIR . '/database/numbers.sqlite';
    $sig = is_file($f) ? 'sq' . (int)(filesize($f) / 1024) . '-' . (int)filemtime($f) : 'sq0';
    return $sig;
}
/* Statistik ringkas; sumber utama CSV, SQLite hanya percepat bila ada.
   Kedua jalur WAJIB menghasilkan angka yang sama (diuji Hari 61). */
function sp_db_stats() {
    $st = ['total' => 0, 'AVAILABLE' => 0, 'RESERVED' => 0, 'SOLD' => 0, 'sumber' => 'csv'];
    $rows = sp_db_query('SELECT status, COUNT(*) AS n FROM numbers GROUP BY status');
    if ($rows === null) {
        foreach ($GLOBALS['INDEX'] as $x) {
            $st['total']++;
            if (isset($st[$x['s']])) $st[$x['s']]++;
        }
        return $st;
    }
    $st['sumber'] = 'sqlite';
    foreach ($rows as $r) {
        $st['total'] += (int)$r['n'];
        if (isset($st[$r['status']])) $st[$r['status']] = (int)$r['n'];
    }
    return $st;
}
