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
