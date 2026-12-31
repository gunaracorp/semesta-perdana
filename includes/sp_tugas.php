<?php
/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   includes/sp_tugas.php — MESIN TUGAS (papan kanban + daftar tugas,
   pola AdminLTE v4 kanban/todo-list & Gentelella projects).

   - Tugas punya judul, catatan, penugasan ke karyawan (0 = tanpa),
     prioritas (RENDAH/SEDANG/TINGGI), status papan (ANTRIAN/KERJAKAN/
     SELESAI), jatuh tempo (opsional).
   - Dipakai: CMS › Tugas & Kanban (papan seret-lepas + formulir),
     nametag karyawan "Tugasku" (mulai / tandai selesai, ber-token),
     pusat notifikasi (lewat jatuh tempo / segera), kalender (jatuh tempo).
   - Ekspor CSV.

   Aturan yang tidak berubah dari aplikasi:
   - Tabel dibuat otomatis saat pertama dipakai (DDL dua dialek).
   - Tulis ke SEMUA store yang bisa ditulis (SQLite + MySQL).
   - Prepared statement; whitelist nilai enum; validasi tanggal kalender.
   - Audit JSONL tanpa data pribadi; kegagalan tidak pernah fatal.
   ============================================================ */

if (!function_exists('sp_stock_primary')) {
    require_once SP_BASE_DIR . '/includes/sp_stock.php';
}

function sp_tugas_tables_sqlite() {
    return [
        "CREATE TABLE IF NOT EXISTS sp_tugas (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            judul TEXT NOT NULL,
            catatan TEXT DEFAULT '',
            karyawan_id INTEGER NOT NULL DEFAULT 0,
            prioritas TEXT NOT NULL DEFAULT 'SEDANG',
            status TEXT NOT NULL DEFAULT 'ANTRIAN',
            jatuh_tempo TEXT DEFAULT '',
            dibuat TEXT DEFAULT '',
            diubah TEXT DEFAULT '',
            selesai_at TEXT DEFAULT ''
        )",
        "CREATE INDEX IF NOT EXISTS ix_tugas_status ON sp_tugas(status)",
        "CREATE INDEX IF NOT EXISTS ix_tugas_kid ON sp_tugas(karyawan_id)",
        "CREATE INDEX IF NOT EXISTS ix_tugas_jt ON sp_tugas(jatuh_tempo)",
    ];
}
function sp_tugas_tables_mysql() {
    return [
        "CREATE TABLE IF NOT EXISTS sp_tugas (
            id INT AUTO_INCREMENT PRIMARY KEY,
            judul VARCHAR(120) NOT NULL,
            catatan VARCHAR(500) DEFAULT '',
            karyawan_id INT NOT NULL DEFAULT 0,
            prioritas VARCHAR(8) NOT NULL DEFAULT 'SEDANG',
            status VARCHAR(10) NOT NULL DEFAULT 'ANTRIAN',
            jatuh_tempo VARCHAR(10) DEFAULT '',
            dibuat VARCHAR(16) DEFAULT '',
            diubah VARCHAR(16) DEFAULT '',
            selesai_at VARCHAR(16) DEFAULT ''
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE INDEX ix_tugas_status ON sp_tugas(status)",
        "CREATE INDEX ix_tugas_kid ON sp_tugas(karyawan_id)",
        "CREATE INDEX ix_tugas_jt ON sp_tugas(jatuh_tempo)",
    ];
}
function sp_tugas_ensure($store) {
    static $done = [];
    if (isset($done[$store])) return true;
    $ddl = $store === 'mysql' ? sp_tugas_tables_mysql() : sp_tugas_tables_sqlite();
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
        sp_tugas_log('DDL ' . $store . ' gagal: ' . $e->getMessage());
        return false;
    }
}
function sp_tugas_stores() {
    $out = [];
    foreach (['sqlite', 'mysql'] as $store) {
        if ($store === 'sqlite' && !sp_stock_sqlite_ok()) continue;
        if ($store === 'mysql') { [$mok] = sp_stock_mysql_ok(); if (!$mok) continue; }
        if (sp_tugas_ensure($store)) $out[$store] = sp_stock_pdo_for($store);
    }
    return $out;
}
function sp_tugas_log($m) { if (function_exists('sp_log_error')) sp_log_error('tugas: ' . $m); }
function sp_tugas_audit($action, $detail) {
    $dir = SP_BASE_DIR . '/data/tmp';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $line = json_encode(['t' => date('Y-m-d H:i'), 'a' => (string)$action, 'd' => (string)$detail], JSON_UNESCAPED_UNICODE);
    if ($line) @file_put_contents($dir . '/tugas-audit.jsonl', $line . "\n", FILE_APPEND);
}
function sp_tugas_log_tail($n = 40) {
    $f = SP_BASE_DIR . '/data/tmp/tugas-audit.jsonl';
    if (!is_file($f)) return [];
    $lines = @file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    return array_slice(array_reverse($lines), 0, (int)$n);
}
function sp_tugas_prioritas() { return ['RENDAH', 'SEDANG', 'TINGGI']; }
function sp_tugas_status_list() { return ['ANTRIAN', 'KERJAKAN', 'SELESAI']; }
/* label status ramah-baca (dipakai papan, profil, kalender, pencarian global) */
function sp_tugas_label($st) { return ['ANTRIAN' => 'Antrian', 'KERJAKAN' => 'Dikerjakan', 'SELESAI' => 'Selesai'][$st] ?? (string)$st; }
function sp_tugas_tgl_ok($t) {
    return is_string($t) && $t !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $t)
        && checkdate((int)substr($t, 5, 2), (int)substr($t, 8, 2), (int)substr($t, 0, 4));
}
/* nama karyawan (snapshot utk tampilan cepat) — '' bila tak ada */
function sp_tugas_nama_karyawan($kid) {
    $kid = (int)$kid; if ($kid <= 0) return '';
    $pri = sp_stock_primary(); if ($pri === null) return '';
    try {
        $q = sp_stock_pdo_for($pri)->prepare('SELECT nama FROM sp_karyawan WHERE id = ?');
        $q->execute([$kid]);
        return (string)$q->fetchColumn();
    } catch (Throwable $e) { return ''; }
}

/* $t = [judul, karyawan_id, prioritas, jatuh_tempo, catatan] → [ok, pesan, id] */
function sp_tugas_add(array $t) {
    $judul = trim((string)($t['judul'] ?? ''));
    if ($judul === '' || mb_strlen($judul) > 120) return [false, 'Judul tugas 1–120 karakter.', 0];
    $kid = max(0, (int)($t['karyawan_id'] ?? 0));
    if ($kid > 0 && sp_tugas_nama_karyawan($kid) === '') return [false, 'Karyawan yang ditugaskan tidak ditemukan.', 0];
    $pr = strtoupper(trim((string)($t['prioritas'] ?? 'SEDANG')));
    if (!in_array($pr, sp_tugas_prioritas(), true)) $pr = 'SEDANG';
    $jt = trim((string)($t['jatuh_tempo'] ?? ''));
    if ($jt !== '' && !sp_tugas_tgl_ok($jt)) return [false, 'Tanggal jatuh tempo tidak sah.', 0];
    $cat = mb_substr(trim((string)($t['catatan'] ?? '')), 0, 500);
    $stores = sp_tugas_stores(); if (!$stores) return [false, 'Tidak ada store siap (SQLite/MySQL mati).', 0];
    $ok = false; $idBaru = 0; $pri = sp_stock_primary();
    foreach ($stores as $name => $pdo) {
        try {
            $q = $pdo->prepare('INSERT INTO sp_tugas (judul, catatan, karyawan_id, prioritas, status, jatuh_tempo, dibuat, diubah, selesai_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $q->execute([$judul, $cat, $kid, $pr, 'ANTRIAN', $jt, date('Y-m-d H:i'), date('Y-m-d H:i'), '']);
            $ok = true;
            if ($name === $pri || $idBaru === 0) $idBaru = (int)$pdo->lastInsertId();
        } catch (Throwable $e) { sp_tugas_log('add: ' . $e->getMessage()); }
    }
    if ($ok) sp_tugas_audit('tambah tugas', '#' . $idBaru . ' · ' . $judul . ($kid > 0 ? ' → karyawan #' . $kid : '') . ($jt !== '' ? ' · tempo ' . $jt : ''));
    return [$ok, $ok ? 'Tugas "' . $judul . '" dibuat di ' . count($stores) . ' store.' : 'Semua store gagal.', $idBaru];
}
function sp_tugas_get($id) {
    $id = (int)$id; if ($id <= 0) return null;
    $pri = sp_stock_primary(); if ($pri === null || !sp_tugas_ensure($pri)) return null;
    try {
        $q = sp_stock_pdo_for($pri)->prepare('SELECT * FROM sp_tugas WHERE id = ?');
        $q->execute([$id]);
        $r = $q->fetch();
        return $r ? (array)$r : null;
    } catch (Throwable $e) { sp_tugas_log('get: ' . $e->getMessage()); return null; }
}
/* $fields whitelist: judul, catatan, karyawan_id, prioritas, status, jatuh_tempo */
function sp_tugas_set($id, array $fields) {
    $id = (int)$id;
    $row = sp_tugas_get($id);
    if (!$row) return [false, 'Tugas tidak ditemukan.'];
    $allowed = [];
    if (isset($fields['judul'])) { $j = trim((string)$fields['judul']); if ($j === '' || mb_strlen($j) > 120) return [false, 'Judul tugas 1–120 karakter.']; $allowed['judul'] = $j; }
    if (isset($fields['catatan'])) $allowed['catatan'] = mb_substr(trim((string)$fields['catatan']), 0, 500);
    if (array_key_exists('karyawan_id', $fields)) {
        $kid = max(0, (int)$fields['karyawan_id']);
        if ($kid > 0 && sp_tugas_nama_karyawan($kid) === '') return [false, 'Karyawan yang ditugaskan tidak ditemukan.'];
        $allowed['karyawan_id'] = $kid;
    }
    if (isset($fields['prioritas'])) { $pr = strtoupper(trim((string)$fields['prioritas'])); if (!in_array($pr, sp_tugas_prioritas(), true)) return [false, 'Prioritas tidak sah.']; $allowed['prioritas'] = $pr; }
    if (isset($fields['jatuh_tempo'])) { $jt = trim((string)$fields['jatuh_tempo']); if ($jt !== '' && !sp_tugas_tgl_ok($jt)) return [false, 'Tanggal jatuh tempo tidak sah.']; $allowed['jatuh_tempo'] = $jt; }
    if (isset($fields['status'])) {
        $st = strtoupper(trim((string)$fields['status']));
        if (!in_array($st, sp_tugas_status_list(), true)) return [false, 'Status tugas tidak sah.'];
        $allowed['status'] = $st;
        $allowed['selesai_at'] = $st === 'SELESAI' ? (($row['selesai_at'] ?? '') !== '' ? (string)$row['selesai_at'] : date('Y-m-d H:i')) : '';
    }
    if (!$allowed) return [false, 'Tidak ada perubahan yang valid.'];
    $allowed['diubah'] = date('Y-m-d H:i');
    $stores = sp_tugas_stores(); $ok = false;
    $set = implode(', ', array_map(function ($c) { return $c . ' = ?'; }, array_keys($allowed)));
    foreach ($stores as $pdo) {
        try {
            $q = $pdo->prepare('UPDATE sp_tugas SET ' . $set . ' WHERE id = ?');
            $q->execute(array_merge(array_values($allowed), [$id]));
            if ($q->rowCount()) $ok = true;
        } catch (Throwable $e) { sp_tugas_log('set: ' . $e->getMessage()); }
    }
    if ($ok) sp_tugas_audit(isset($fields['status']) ? 'pindah tugas #' . $id : 'ubah tugas #' . $id, implode(', ', array_keys($allowed)));
    return [$ok, $ok ? 'Tugas diperbarui (' . implode(', ', array_keys($fields)) . ').' : 'Tidak ada yang berubah.'];
}
/* pindah kolom papan (kanban) */
function sp_tugas_move($id, $status) {
    $status = strtoupper(trim((string)$status));
    if (!in_array($status, sp_tugas_status_list(), true)) return [false, 'Status tugas tidak sah.'];
    return sp_tugas_set($id, ['status' => $status]);
}
function sp_tugas_del($id) {
    $id = (int)$id; if ($id <= 0) return [false, 'ID tidak sah.'];
    $stores = sp_tugas_stores(); $ok = false;
    foreach ($stores as $pdo) {
        try { $q = $pdo->prepare('DELETE FROM sp_tugas WHERE id = ?'); $q->execute([$id]); if ($q->rowCount()) $ok = true; }
        catch (Throwable $e) { sp_tugas_log('del: ' . $e->getMessage()); }
    }
    if ($ok) sp_tugas_audit('hapus tugas', '#' . $id);
    return [$ok, $ok ? 'Tugas #' . $id . ' dihapus.' : 'Tidak ada yang terhapus.'];
}
/* baris → tampilan aman (nama karyawan + label) */
function sp_tugas_hias(array $r) {
    return [
        'id' => (int)$r['id'], 'judul' => (string)$r['judul'], 'catatan' => (string)$r['catatan'],
        'karyawan_id' => (int)$r['karyawan_id'], 'karyawan' => (int)$r['karyawan_id'] > 0 ? sp_tugas_nama_karyawan((int)$r['karyawan_id']) : '',
        'prioritas' => (string)$r['prioritas'], 'status' => (string)$r['status'],
        'jatuh_tempo' => (string)($r['jatuh_tempo'] ?? ''), 'dibuat' => (string)($r['dibuat'] ?? ''),
        'diubah' => (string)($r['diubah'] ?? ''), 'selesai_at' => (string)($r['selesai_at'] ?? ''),
        'terlambat' => (string)($r['jatuh_tempo'] ?? '') !== '' && (string)$r['status'] !== 'SELESAI' && (string)$r['jatuh_tempo'] < date('Y-m-d'),
    ];
}
/* papan: 3 kolom (SELESAI dibatasi 30 terbaru) */
function sp_tugas_board($limitSelesai = 30) {
    $pri = sp_stock_primary(); if ($pri === null || !sp_tugas_ensure($pri)) return [];
    $out = ['ANTRIAN' => [], 'KERJAKAN' => [], 'SELESAI' => []];
    try {
        $rows = (array)sp_stock_pdo_for($pri)->query('SELECT * FROM sp_tugas ORDER BY status ASC, CASE prioritas WHEN \'TINGGI\' THEN 0 WHEN \'SEDANG\' THEN 1 ELSE 2 END, COALESCE(jatuh_tempo, \'9999-12-31\') ASC, id DESC')->fetchAll();
        $nSelesai = 0;
        foreach ($rows as $r) {
            $st = (string)$r['status'];
            if (!isset($out[$st])) $out[$st] = [];
            if ($st === 'SELESAI') { if (++$nSelesai > (int)$limitSelesai) continue; $out[$st][] = sp_tugas_hias((array)$r); }
            else $out[$st][] = sp_tugas_hias((array)$r);
        }
    } catch (Throwable $e) { sp_tugas_log('board: ' . $e->getMessage()); }
    return $out;
}
function sp_tugas_open_count() {
    $pri = sp_stock_primary(); if ($pri === null || !sp_tugas_ensure($pri)) return 0;
    try {
        $q = sp_stock_pdo_for($pri)->query("SELECT COUNT(*) FROM sp_tugas WHERE status != 'SELESAI'");
        return (int)$q->fetchColumn();
    } catch (Throwable $e) { return 0; }
}
/* tugas TERBUKA milik satu karyawan (nametag "Tugasku") */
function sp_tugas_untuk_karyawan($kid) {
    $kid = (int)$kid; if ($kid <= 0) return [];
    $pri = sp_stock_primary(); if ($pri === null || !sp_tugas_ensure($pri)) return [];
    try {
        $q = sp_stock_pdo_for($pri)->prepare("SELECT * FROM sp_tugas WHERE karyawan_id = ? AND status != 'SELESAI' ORDER BY CASE prioritas WHEN 'TINGGI' THEN 0 WHEN 'SEDANG' THEN 1 ELSE 2 END, COALESCE(jatuh_tempo, '9999-12-31') ASC, id DESC");
        $q->execute([$kid]);
        return array_map('sp_tugas_hias', (array)$q->fetchAll());
    } catch (Throwable $e) { sp_tugas_log('untuk: ' . $e->getMessage()); return []; }
}
/* tugas terlambat & segera jatuh tempo (utk notifikasi & kalender) */
function sp_tugas_due($hariSegera = 3, $nowTs = null) {
    $ts = $nowTs === null ? time() : (int)$nowTs;
    $pri = sp_stock_primary(); if ($pri === null || !sp_tugas_ensure($pri)) return ['terlambat' => [], 'segera' => []];
    $out = ['terlambat' => [], 'segera' => []];
    try {
        $q = sp_stock_pdo_for($pri)->prepare("SELECT * FROM sp_tugas WHERE status != 'SELESAI' AND jatuh_tempo != '' AND jatuh_tempo <= ?");
        $q->execute([date('Y-m-d', $ts + max(0, (int)$hariSegera) * 86400)]);
        foreach ((array)$q->fetchAll() as $r) {
            if ((string)$r['jatuh_tempo'] < date('Y-m-d', $ts)) $out['terlambat'][] = sp_tugas_hias((array)$r);
            else $out['segera'][] = sp_tugas_hias((array)$r);
        }
    } catch (Throwable $e) { sp_tugas_log('due: ' . $e->getMessage()); }
    return $out;
}
/* tugas jatuh tempo pada satu bulan (kalender) */
function sp_tugas_bulan($Ym) {
    if (!preg_match('/^\d{4}-\d{2}$/', (string)$Ym)) return [];
    $pri = sp_stock_primary(); if ($pri === null || !sp_tugas_ensure($pri)) return [];
    try {
        $q = sp_stock_pdo_for($pri)->prepare("SELECT * FROM sp_tugas WHERE jatuh_tempo LIKE ? ORDER BY jatuh_tempo ASC, id ASC");
        $q->execute([$Ym . '-%']);
        return array_map('sp_tugas_hias', (array)$q->fetchAll());
    } catch (Throwable $e) { sp_tugas_log('bulan: ' . $e->getMessage()); return []; }
}
function sp_tugas_export_csv() {
    $pri = sp_stock_primary();
    $rows = [];
    if ($pri !== null && sp_tugas_ensure($pri)) {
        try { $rows = (array)sp_stock_pdo_for($pri)->query('SELECT * FROM sp_tugas ORDER BY status ASC, id DESC')->fetchAll(); } catch (Throwable $e) {}
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="tugas-' . date('Ymd-Hi') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['id', 'judul', 'prioritas', 'status', 'ditugaskan_ke', 'jatuh_tempo', 'dibuat', 'selesai_at', 'catatan']);
    foreach ($rows as $r) { $h = sp_tugas_hias((array)$r); fputcsv($out, [$h['id'], $h['judul'], $h['prioritas'], $h['status'], $h['karyawan'], $h['jatuh_tempo'], $h['dibuat'], $h['selesai_at'], $h['catatan']]); }
    fclose($out);
    sp_tugas_audit('ekspor csv', count($rows) . ' tugas');
    exit;
}
