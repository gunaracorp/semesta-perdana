<?php
/* ============================================================
   SEMESTA PERDANA — v12.0.0 "MESIN OPS"
   includes/sp_absensi.php — MESIN ABSENSI (kehadiran karyawan)
   untuk CMS Perdana (/cms/absensi).

   Fitur:
   - Daftar karyawan (nama, jabatan, WhatsApp, aktif/nonaktif)
   - Absen harian per karyawan: HADIR / IZIN / SAKIT / CUTI / ALPHA
     + jam masuk & jam pulang; keterlambatan dihitung otomatis
     (batas jam masuk 08:00) dalam menit.
   - Tombol cepat "Semua HADIR hari ini" (upsert per orang).
   - Rekap bulanan per karyawan: hadir, telat (kali & menit), izin,
     sakit, cuti, alpha, total jam kerja — dihitung PHP (dialek-netral).
   - Ekspor CSV rekap bulanan untuk pembukuan/gaji.

   Aturan yang tidak berubah:
   - Tabel dibuat otomatis saat pertama dipakai (DDL dua dialek).
   - Tulis ke SEMUA store yang bisa ditulis (SQLite + MySQL).
   - Upsert = SELECT id dulu, lalu INSERT/UPDATE (dialek-netral).
   - Snapshot nama disimpan di baris absensi agar riwayat tetap
     terbaca walau karyawan dihapus.
   ============================================================ */

/* v12.0.0a FIX QA: mesin ini bergantung pada probe store (sp_stock_*).
   sp_stock.php TIDAK dimuat index.php secara global (hanya per-tab) —
   tanpa guard ini, /cms/absensi fatal "Call to undefined function
   sp_stock_primary()" dan halaman terpotong diam-diam. */
if (!function_exists('sp_stock_primary')) {
    require_once SP_BASE_DIR . '/includes/sp_stock.php';
}

function sp_abs_tables_sqlite() {
    return [
        "CREATE TABLE IF NOT EXISTS sp_karyawan (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            nama TEXT NOT NULL,
            jabatan TEXT DEFAULT '',
            wa TEXT DEFAULT '',
            aktif INTEGER NOT NULL DEFAULT 1,
            dibuat TEXT DEFAULT ''
        )",
        "CREATE TABLE IF NOT EXISTS sp_absensi (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            karyawan_id INTEGER NOT NULL,
            nama TEXT DEFAULT '',
            tanggal TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'HADIR',
            jam_masuk TEXT DEFAULT '',
            jam_keluar TEXT DEFAULT '',
            telat_menit INTEGER NOT NULL DEFAULT 0,
            catatan TEXT DEFAULT '',
            dibuat TEXT DEFAULT '',
            UNIQUE (karyawan_id, tanggal)
        )",
        "CREATE INDEX IF NOT EXISTS ix_abs_tgl ON sp_absensi(tanggal)",
    ];
}
function sp_abs_tables_mysql() {
    return [
        "CREATE TABLE IF NOT EXISTS sp_karyawan (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(60) NOT NULL,
            jabatan VARCHAR(60) DEFAULT '',
            wa VARCHAR(16) DEFAULT '',
            aktif INT NOT NULL DEFAULT 1,
            dibuat VARCHAR(16) DEFAULT ''
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE TABLE IF NOT EXISTS sp_absensi (
            id INT AUTO_INCREMENT PRIMARY KEY,
            karyawan_id INT NOT NULL,
            nama VARCHAR(60) DEFAULT '',
            tanggal VARCHAR(10) NOT NULL,
            status VARCHAR(10) NOT NULL DEFAULT 'HADIR',
            jam_masuk VARCHAR(5) DEFAULT '',
            jam_keluar VARCHAR(5) DEFAULT '',
            telat_menit INT NOT NULL DEFAULT 0,
            catatan VARCHAR(120) DEFAULT '',
            dibuat VARCHAR(16) DEFAULT '',
            UNIQUE KEY ua_karyawan_tgl (karyawan_id, tanggal)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE INDEX ix_abs_tgl ON sp_absensi(tanggal)",
    ];
}
function sp_abs_ensure($store) {
    static $done = [];
    if (isset($done[$store])) return true;
    $ddl = $store === 'mysql' ? sp_abs_tables_mysql() : sp_abs_tables_sqlite();
    try {
        foreach ($ddl as $sql) {
            try { $pdo = sp_stock_pdo_for($store); $pdo->exec($sql); }
            catch (Throwable $e) {
                if ($store === 'mysql' && (strpos($e->getMessage(), 'Duplicate key name') !== false || strpos($e->getMessage(), 'already exists') !== false)) continue;
                throw $e;
            }
        }
        $done[$store] = true;
        return true;
    } catch (Throwable $e) {
        sp_abs_log('DDL ' . $store . ' gagal: ' . $e->getMessage());
        return false;
    }
}
function sp_abs_stores() {
    $out = [];
    foreach (['sqlite', 'mysql'] as $store) {
        if ($store === 'sqlite' && !sp_stock_sqlite_ok()) continue;
        if ($store === 'mysql') { [$mok] = sp_stock_mysql_ok(); if (!$mok) continue; }
        if (sp_abs_ensure($store)) $out[$store] = sp_stock_pdo_for($store);
    }
    return $out;
}
function sp_abs_log($m) { if (function_exists('sp_log_error')) sp_log_error('absensi: ' . $m); }
function sp_abs_audit($action, $detail) {
    $dir = SP_BASE_DIR . '/data/tmp';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $line = json_encode(['t' => date('Y-m-d H:i'), 'a' => (string)$action, 'd' => (string)$detail], JSON_UNESCAPED_UNICODE);
    if ($line) @file_put_contents($dir . '/abs-audit.jsonl', $line . "\n", FILE_APPEND);
}
function sp_abs_log_tail($n = 40) {
    $f = SP_BASE_DIR . '/data/tmp/abs-audit.jsonl';
    if (!is_file($f)) return [];
    $lines = @file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    return array_slice(array_reverse($lines), 0, (int)$n);
}
/* batas jam masuk — keterlambatan dihitung dari sini */
function sp_abs_jam_masuk() { return '08:00'; }
function sp_abs_status_list() { return ['HADIR', 'IZIN', 'SAKIT', 'CUTI', 'ALPHA']; }

/* ---------- karyawan ---------- */
function sp_abs_karyawan_list($aktifOnly = false) {
    $pri = sp_stock_primary();
    if ($pri === null || !sp_abs_ensure($pri)) return [];
    $pdo = sp_stock_pdo_for($pri);
    try {
        $q = $pdo->query('SELECT * FROM sp_karyawan ' . ($aktifOnly ? 'WHERE aktif = 1 ' : '') . 'ORDER BY aktif DESC, nama ASC');
        return (array)$q->fetchAll();
    } catch (Throwable $e) { sp_abs_log('list karyawan: ' . $e->getMessage()); return []; }
}
function sp_abs_karyawan_add($nama, $jabatan, $wa) {
    $nama = trim((string)$nama); $jabatan = mb_substr(trim((string)$jabatan), 0, 60);
    $wa = preg_replace('/\D/', '', (string)$wa);
    if ($nama === '' || mb_strlen($nama) > 40) return [false, 'Nama 1–40 karakter.'];
    $stores = sp_abs_stores(); if (!$stores) return [false, 'Tidak ada store siap (SQLite/MySQL mati).'];
    $ok = false;
    foreach ($stores as $pdo) {
        try {
            $q = $pdo->prepare('INSERT INTO sp_karyawan (nama, jabatan, wa, aktif, dibuat) VALUES (?, ?, ?, 1, ?)');
            $q->execute([$nama, $jabatan, mb_substr($wa, 0, 16), date('Y-m-d H:i')]);
            $ok = true;
        } catch (Throwable $e) { sp_abs_log('add karyawan: ' . $e->getMessage()); }
    }
    if ($ok) sp_abs_audit('tambah karyawan', $nama . ($jabatan !== '' ? ' · ' . $jabatan : ''));
    return [$ok, $ok ? 'Karyawan ' . $nama . ' ditambahkan (' . count($stores) . ' store).' : 'Semua store gagal.'];
}
/* $fields whitelist: nama, jabatan, wa, aktif */
function sp_abs_karyawan_set($id, array $fields) {
    $id = (int)$id;
    $allowed = [];
    if (isset($fields['nama'])) { $n = trim((string)$fields['nama']); if ($n === '' || mb_strlen($n) > 40) return [false, 'Nama 1–40 karakter.']; $allowed['nama'] = $n; }
    if (isset($fields['jabatan'])) $allowed['jabatan'] = mb_substr(trim((string)$fields['jabatan']), 0, 60);
    if (isset($fields['wa'])) $allowed['wa'] = mb_substr(preg_replace('/\D/', '', (string)$fields['wa']), 0, 16);
    if (isset($fields['aktif'])) $allowed['aktif'] = ((int)$fields['aktif'] === 1) ? 1 : 0;
    if ($id <= 0 || !$allowed) return [false, 'Tidak ada perubahan yang valid.'];
    $stores = sp_abs_stores(); $ok = false;
    $set = implode(', ', array_map(function ($c) { return $c . ' = ?'; }, array_keys($allowed)));
    foreach ($stores as $pdo) {
        try {
            $q = $pdo->prepare('UPDATE sp_karyawan SET ' . $set . ' WHERE id = ?');
            $q->execute(array_merge(array_values($allowed), [$id]));
            if ($q->rowCount()) $ok = true;
        } catch (Throwable $e) { sp_abs_log('set karyawan: ' . $e->getMessage()); }
    }
    if ($ok) sp_abs_audit('ubah karyawan #' . $id, implode(', ', array_keys($allowed)));
    return [$ok, $ok ? 'Data karyawan diperbarui.' : 'Tidak ada yang berubah.'];
}
function sp_abs_karyawan_del($id) {
    $id = (int)$id;
    if ($id <= 0) return [false, 'ID tidak sah.'];
    $stores = sp_abs_stores(); $ok = false;
    foreach ($stores as $pdo) {
        try {
            $q = $pdo->prepare('DELETE FROM sp_karyawan WHERE id = ?');
            $q->execute([$id]);
            if ($q->rowCount()) $ok = true;
        } catch (Throwable $e) { sp_abs_log('del karyawan: ' . $e->getMessage()); }
    }
    if ($ok) sp_abs_audit('hapus karyawan #' . $id, 'riwayat absensi dipertahankan');
    return [$ok, $ok ? 'Karyawan dihapus (riwayat absensi tetap tersimpan).' : 'Tidak ada yang terhapus.'];
}

/* ---------- absen harian ---------- */
/* $t = [tanggal, karyawan_id, status, jam_masuk, jam_keluar, catatan] */
function sp_abs_mark(array $t) {
    $tgl = (string)($t['tanggal'] ?? '');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)) return [false, 'Tanggal tidak sah.'];
    $kid = (int)($t['karyawan_id'] ?? 0);
    if ($kid <= 0) return [false, 'Karyawan tidak sah.'];
    $st = strtoupper(trim((string)($t['status'] ?? '')));
    if (!in_array($st, sp_abs_status_list(), true)) return [false, 'Status absensi tidak sah.'];
    $masuk = trim((string)($t['jam_masuk'] ?? ''));
    $keluar = trim((string)($t['jam_keluar'] ?? ''));
    $hm = function ($s) { return preg_match('/^\d{2}:\d{2}$/', $s) ? $s : ''; };
    $masuk = $hm($masuk); $keluar = $hm($keluar);
    if ($st !== 'HADIR') { $masuk = ''; $keluar = ''; }
    /* keterlambatan otomatis: masuk > 08:00 (maks 480 menit) */
    $telat = 0;
    if ($st === 'HADIR' && $masuk !== '') {
        $d = strtotime('1970-01-01T' . $masuk . ':00') - strtotime('1970-01-01T' . sp_abs_jam_masuk() . ':00');
        if ($d > 0) $telat = min(480, (int)round($d / 60));
    }
    if ($keluar !== '' && $masuk !== '' && strtotime('1970-01-01T' . $keluar . ':00') <= strtotime('1970-01-01T' . $masuk . ':00')) $keluar = '';
    $cat = mb_substr(trim((string)($t['catatan'] ?? '')), 0, 120);
    $stores = sp_abs_stores(); if (!$stores) return [false, 'Tidak ada store siap (SQLite/MySQL mati).'];
    $nama = '';
    foreach ($stores as $pdo) {
        try {
            if ($nama === '') {
                $qn = $pdo->prepare('SELECT nama FROM sp_karyawan WHERE id = ?');
                $qn->execute([$kid]);
                $nama = (string)$qn->fetchColumn();
            }
            if ($nama === '') return [false, 'Karyawan tidak ditemukan.'];
            $qe = $pdo->prepare('SELECT id FROM sp_absensi WHERE karyawan_id = ? AND tanggal = ?');
            $qe->execute([$kid, $tgl]);
            $ex = $qe->fetchColumn();
            if ($ex) {
                $q = $pdo->prepare('UPDATE sp_absensi SET status = ?, jam_masuk = ?, jam_keluar = ?, telat_menit = ?, catatan = ?, nama = ? WHERE id = ?');
                $q->execute([$st, $masuk, $keluar, $telat, $cat, $nama, (int)$ex]);
            } else {
                $q = $pdo->prepare('INSERT INTO sp_absensi (karyawan_id, nama, tanggal, status, jam_masuk, jam_keluar, telat_menit, catatan, dibuat) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $q->execute([$kid, $nama, $tgl, $st, $masuk, $keluar, $telat, $cat, date('Y-m-d H:i')]);
            }
        } catch (Throwable $e) { sp_abs_log('mark: ' . $e->getMessage()); return [false, 'Gagal menyimpan: ' . $e->getMessage()]; }
    }
    sp_abs_audit('absen ' . $st, $tgl . ' · ' . $nama . ($telat > 0 ? ' · telat ' . $telat . ' mnt' : ''));
    return [true, $nama . ' → ' . $st . ($telat > 0 ? ' (telat ' . $telat . ' menit)' : '') . ' tersimpan.'];
}
/* tandai SEMUA karyawan aktif HADIR (jam masuk default 08:00) */
function sp_abs_mark_all($tgl, $masuk = '08:00') {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$tgl)) return [false, 'Tanggal tidak sah.'];
    $kry = sp_abs_karyawan_list(true);
    if (!$kry) return [false, 'Belum ada karyawan aktif.'];
    $n = 0;
    foreach ($kry as $k) {
        [$ok] = sp_abs_mark(['tanggal' => $tgl, 'karyawan_id' => (int)$k['id'], 'status' => 'HADIR',
                             'jam_masuk' => $masuk, 'jam_keluar' => '', 'catatan' => '']);
        if ($ok) $n++;
    }
    if ($n > 0) sp_abs_audit('semua hadir', $tgl . ' · ' . $n . ' karyawan');
    return [$n > 0, $n . ' karyawan ditandai HADIR (' . $tgl . ').'];
}
/* grid satu hari: semua karyawan aktif + karyawan nonaktif yang punya baris hari itu */
function sp_abs_day($tgl) {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$tgl)) return [];
    $pri = sp_stock_primary();
    if ($pri === null || !sp_abs_ensure($pri)) return [];
    $pdo = sp_stock_pdo_for($pri);
    $out = [];
    try {
        $kry = [];
        foreach ((array)$pdo->query('SELECT * FROM sp_karyawan ORDER BY aktif DESC, nama ASC')->fetchAll() as $k) $kry[(int)$k['id']] = $k;
        $q = $pdo->prepare('SELECT * FROM sp_absensi WHERE tanggal = ?');
        $q->execute([$tgl]);
        $rows = [];
        foreach ((array)$q->fetchAll() as $r) $rows[(int)$r['karyawan_id']] = $r;
        foreach ($kry as $id => $k) {
            $r = $rows[$id] ?? null;
            $out[] = ['id' => (int)$k['id'], 'nama' => (string)$k['nama'], 'jabatan' => (string)$k['jabatan'],
                      'aktif' => (int)$k['aktif'],
                      'status' => $r ? (string)$r['status'] : '',
                      'jam_masuk' => $r ? (string)$r['jam_masuk'] : '',
                      'jam_keluar' => $r ? (string)$r['jam_keluar'] : '',
                      'telat_menit' => $r ? (int)$r['telat_menit'] : 0,
                      'catatan' => $r ? (string)$r['catatan'] : ''];
        }
        /* karyawan yang sudah dihapus tapi punya riwayat hari ini tetap tampil */
        foreach ($rows as $kid => $r) {
            if (!isset($kry[(int)$kid])) {
                $out[] = ['id' => 0, 'nama' => (string)$r['nama'] . ' (dihapus)', 'jabatan' => '', 'aktif' => 0,
                          'status' => (string)$r['status'], 'jam_masuk' => (string)$r['jam_masuk'],
                          'jam_keluar' => (string)$r['jam_keluar'], 'telat_menit' => (int)$r['telat_menit'],
                          'catatan' => (string)$r['catatan']];
            }
        }
    } catch (Throwable $e) { sp_abs_log('day: ' . $e->getMessage()); }
    return $out;
}

/* ---------- rekap bulanan (agregasi PHP) ---------- */
function sp_abs_rekap($bulan) {
    if (!preg_match('/^\d{4}-\d{2}$/', (string)$bulan)) return [];
    $pri = sp_stock_primary();
    if ($pri === null || !sp_abs_ensure($pri)) return [];
    $pdo = sp_stock_pdo_for($pri);
    try {
        $kry = [];
        foreach ((array)$pdo->query('SELECT * FROM sp_karyawan ORDER BY nama ASC')->fetchAll() as $k) $kry[(int)$k['id']] = $k;
        $q = $pdo->prepare('SELECT karyawan_id, nama, status, jam_masuk, jam_keluar, telat_menit FROM sp_absensi WHERE tanggal LIKE ?');
        $q->execute([$bulan . '-%']);
        $acc = [];
        foreach ((array)$q->fetchAll() as $r) {
            $kid = (int)$r['karyawan_id'];
            if (!isset($acc[$kid])) {
                $acc[$kid] = ['nama' => (isset($kry[$kid]) ? (string)$kry[$kid]['nama'] : (string)$r['nama']),
                              'jabatan' => isset($kry[$kid]) ? (string)$kry[$kid]['jabatan'] : '',
                              'HADIR' => 0, 'IZIN' => 0, 'SAKIT' => 0, 'CUTI' => 0, 'ALPHA' => 0,
                              'telat_kali' => 0, 'telat_menit' => 0, 'kerja_menit' => 0];
            }
            $st = (string)$r['status'];
            if (isset($acc[$kid][$st])) $acc[$kid][$st]++;
            $t = (int)$r['telat_menit'];
            if ($t > 0) { $acc[$kid]['telat_kali']++; $acc[$kid]['telat_menit'] += $t; }
            $mi = (string)$r['jam_masuk']; $mo = (string)$r['jam_keluar'];
            if ($mi !== '' && $mo !== '') {
                $d = strtotime('1970-01-01T' . $mo . ':00') - strtotime('1970-01-01T' . $mi . ':00');
                if ($d > 0) $acc[$kid]['kerja_menit'] += (int)round($d / 60);
            }
        }
        /* urutkan: terbanyak hadir dulu */
        usort($acc, function ($a, $b) { return $b['HADIR'] - $a['HADIR'] ?: strcmp($a['nama'], $b['nama']); });
        return array_values($acc);
    } catch (Throwable $e) { sp_abs_log('rekap: ' . $e->getMessage()); return []; }
}
/* ekspor CSV rekap bulanan (stream + exit) */
function sp_abs_export_csv($bulan) {
    if (!preg_match('/^\d{4}-\d{2}$/', (string)$bulan)) $bulan = date('Y-m');
    $rows = sp_abs_rekap($bulan);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="absensi-' . $bulan . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['nama', 'jabatan', 'hadir', 'telat_kali', 'telat_menit', 'izin', 'sakit', 'cuti', 'alpha', 'jam_kerja_jam']);
    foreach ($rows as $r) fputcsv($out, [$r['nama'], $r['jabatan'], $r['HADIR'], $r['telat_kali'], $r['telat_menit'], $r['IZIN'], $r['SAKIT'], $r['CUTI'], $r['ALPHA'], round($r['kerja_menit'] / 60, 1)]);
    fclose($out);
    sp_abs_audit('ekspor csv rekap', $bulan . ' · ' . count($rows) . ' karyawan');
    exit;
}
