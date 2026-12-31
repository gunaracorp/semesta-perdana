<?php
/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   includes/sp_pesan.php — MESIN OBROLAN TIM (pola direct-chat
   AdminLTE v4 & chat Gentelella): pemilik ↔ karyawan, satu utas per
   karyawan.

   - CMS › Obrolan Tim: daftar kontak (belum-dibaca per karyawan),
     utas pesan, kirim. Jajak pesan baru lewat ?ajax=pesan.
   - Nametag karyawan (/nametag?t=…): membaca & membalas dari HP
     (ber-token, rate-limit). Membuka nametag menandai pesan pemilik
     sebagai dibaca.
   - Teks polos (selalu di-escape saat render), 1–500 karakter.
     Audit JSONL mencatat pengirim & panjang — TIDAK PERNAH isi pesan.

   Aturan yang tidak berubah: tabel otomatis dua dialek, tulis ke
   SEMUA store, prepared statement, kegagalan tidak fatal.
   ============================================================ */

if (!function_exists('sp_stock_primary')) {
    require_once SP_BASE_DIR . '/includes/sp_stock.php';
}
if (!function_exists('sp_abs_karyawan_list')) {
    require_once SP_BASE_DIR . '/includes/sp_absensi.php';
}

function sp_pesan_tables_sqlite() {
    return [
        "CREATE TABLE IF NOT EXISTS sp_pesan (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            karyawan_id INTEGER NOT NULL,
            pengirim TEXT NOT NULL,
            isi TEXT NOT NULL,
            dibaca INTEGER NOT NULL DEFAULT 0,
            dibuat TEXT DEFAULT ''
        )",
        "CREATE INDEX IF NOT EXISTS ix_pesan_kid ON sp_pesan(karyawan_id)",
        "CREATE INDEX IF NOT EXISTS ix_pesan_dibaca ON sp_pesan(dibaca)",
    ];
}
function sp_pesan_tables_mysql() {
    return [
        "CREATE TABLE IF NOT EXISTS sp_pesan (
            id INT AUTO_INCREMENT PRIMARY KEY,
            karyawan_id INT NOT NULL,
            pengirim VARCHAR(10) NOT NULL,
            isi VARCHAR(500) NOT NULL,
            dibaca INT NOT NULL DEFAULT 0,
            dibuat VARCHAR(16) DEFAULT ''
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE INDEX ix_pesan_kid ON sp_pesan(karyawan_id)",
        "CREATE INDEX ix_pesan_dibaca ON sp_pesan(dibaca)",
    ];
}
function sp_pesan_ensure($store) {
    static $done = [];
    if (isset($done[$store])) return true;
    $ddl = $store === 'mysql' ? sp_pesan_tables_mysql() : sp_pesan_tables_sqlite();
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
        sp_pesan_log('DDL ' . $store . ' gagal: ' . $e->getMessage());
        return false;
    }
}
function sp_pesan_stores() {
    $out = [];
    foreach (['sqlite', 'mysql'] as $store) {
        if ($store === 'sqlite' && !sp_stock_sqlite_ok()) continue;
        if ($store === 'mysql') { [$mok] = sp_stock_mysql_ok(); if (!$mok) continue; }
        if (sp_pesan_ensure($store)) $out[$store] = sp_stock_pdo_for($store);
    }
    return $out;
}
function sp_pesan_log($m) { if (function_exists('sp_log_error')) sp_log_error('pesan: ' . $m); }
function sp_pesan_audit($action, $detail) {
    $dir = SP_BASE_DIR . '/data/tmp';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $line = json_encode(['t' => date('Y-m-d H:i'), 'a' => (string)$action, 'd' => (string)$detail], JSON_UNESCAPED_UNICODE);
    if ($line) @file_put_contents($dir . '/pesan-audit.jsonl', $line . "\n", FILE_APPEND);
}
function sp_pesan_log_tail($n = 40) {
    $f = SP_BASE_DIR . '/data/tmp/pesan-audit.jsonl';
    if (!is_file($f)) return [];
    $lines = @file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    return array_slice(array_reverse($lines), 0, (int)$n);
}
function sp_pesan_pdo() {
    $pri = sp_stock_primary();
    if ($pri === null || !sp_pesan_ensure($pri)) return null;
    return sp_stock_pdo_for($pri);
}
/* karyawan aktif berdasarkan ID (null bila tidak ada/nonaktif) */
function sp_pesan_karyawan($kid) {
    $kid = (int)$kid; if ($kid <= 0) return null;
    $pri = sp_stock_primary(); if ($pri === null || !sp_abs_ensure($pri)) return null;
    try {
        $q = sp_stock_pdo_for($pri)->prepare('SELECT id, nama, kode, jabatan, wa, aktif FROM sp_karyawan WHERE id = ?');
        $q->execute([$kid]);
        $r = $q->fetch();
        return $r ? (array)$r : null;
    } catch (Throwable $e) { sp_pesan_log('karyawan: ' . $e->getMessage()); return null; }
}
/* kirim satu pesan → [ok, pesan, baris_pesan] */
function sp_pesan_kirim($kid, $pengirim, $isi) {
    $kid = (int)$kid;
    $pengirim = strtolower(trim((string)$pengirim));
    if ($pengirim !== 'pemilik' && $pengirim !== 'karyawan') return [false, 'Pengirim tidak sah.', null];
    $isi = trim(preg_replace('/[\r\n\t]+/', ' ', (string)$isi));
    $isi = preg_replace('/\s+/u', ' ', $isi);
    if ($isi === '' || mb_strlen($isi) > 500) return [false, 'Pesan 1–500 karakter.', null];
    $k = sp_pesan_karyawan($kid);
    if (!$k) return [false, 'Karyawan tidak ditemukan.', null];
    if ($pengirim === 'karyawan' && (int)$k['aktif'] !== 1) return [false, 'Karyawan nonaktif.', null];
    $stores = sp_pesan_stores(); if (!$stores) return [false, 'Tidak ada store siap (SQLite/MySQL mati).', null];
    $ok = false; $idBaru = 0; $pri = sp_stock_primary(); $now = date('Y-m-d H:i');
    foreach ($stores as $name => $pdo) {
        try {
            $q = $pdo->prepare('INSERT INTO sp_pesan (karyawan_id, pengirim, isi, dibaca, dibuat) VALUES (?, ?, ?, 0, ?)');
            $q->execute([$kid, $pengirim, $isi, $now]);
            $ok = true;
            if ($name === $pri || $idBaru === 0) $idBaru = (int)$pdo->lastInsertId();
        } catch (Throwable $e) { sp_pesan_log('kirim: ' . $e->getMessage()); }
    }
    if ($ok) sp_pesan_audit('pesan ' . $pengirim, ($pengirim === 'pemilik' ? 'ke ' : 'dari ') . (string)$k['kode'] . ' · ' . mb_strlen($isi) . ' kar');
    return [$ok, $ok ? 'Pesan terkirim ke ' . (string)$k['nama'] . '.' : 'Semua store gagal.',
            $ok ? ['id' => $idBaru, 'karyawan_id' => $kid, 'dari' => $pengirim, 'isi' => $isi, 'waktu' => date('H:i', strtotime($now)), 'dibaca' => 0] : null];
}
/* utas satu karyawan (id > $since), terurut naik */
function sp_pesan_thread($kid, $since = 0, $limit = 200) {
    $pdo = sp_pesan_pdo(); if ($pdo === null) return [];
    try {
        $q = $pdo->prepare('SELECT * FROM sp_pesan WHERE karyawan_id = ? AND id > ? ORDER BY id ASC LIMIT ' . (int)$limit);
        $q->execute([(int)$kid, (int)$since]);
        $out = [];
        foreach ((array)$q->fetchAll() as $r) $out[] = sp_pesan_hias((array)$r);
        return $out;
    } catch (Throwable $e) { sp_pesan_log('thread: ' . $e->getMessage()); return []; }
}
/* N pesan TERAKHIR satu karyawan, urut naik (dipakai kartu pegawai/nametag) */
function sp_pesan_terakhir($kid, $limit = 60) {
    $pdo = sp_pesan_pdo(); if ($pdo === null) return [];
    $limit = max(1, min(200, (int)$limit));
    try {
        $q = $pdo->prepare('SELECT * FROM sp_pesan WHERE karyawan_id = ? ORDER BY id DESC LIMIT ' . $limit);
        $q->execute([(int)$kid]);
        return array_reverse(array_map('sp_pesan_hias', (array)$q->fetchAll()));
    } catch (Throwable $e) { sp_pesan_log('terakhir: ' . $e->getMessage()); return []; }
}
function sp_pesan_hias(array $r) {
    return ['id' => (int)$r['id'], 'karyawan_id' => (int)$r['karyawan_id'], 'dari' => (string)$r['pengirim'],
            'isi' => (string)$r['isi'], 'waktu' => substr((string)($r['dibuat'] ?? ''), 11, 5) ?: '--:--',
            'tanggal' => substr((string)($r['dibuat'] ?? ''), 0, 10), 'dibaca' => (int)$r['dibaca']];
}
/* jumlah pesan BELUM dibaca pemilik (dari karyawan) */
function sp_pesan_unread_pemilik() {
    $pdo = sp_pesan_pdo(); if ($pdo === null) return 0;
    try {
        $q = $pdo->query("SELECT COUNT(*) FROM sp_pesan WHERE pengirim = 'karyawan' AND dibaca = 0");
        return (int)$q->fetchColumn();
    } catch (Throwable $e) { return 0; }
}
/* jumlah pesan belum dibaca satu karyawan (dari pemilik) */
function sp_pesan_unread_karyawan($kid) {
    $pdo = sp_pesan_pdo(); if ($pdo === null) return 0;
    try {
        $q = $pdo->prepare("SELECT COUNT(*) FROM sp_pesan WHERE karyawan_id = ? AND pengirim = 'pemilik' AND dibaca = 0");
        $q->execute([(int)$kid]);
        return (int)$q->fetchColumn();
    } catch (Throwable $e) { return 0; }
}
/* tandai dibaca: $siapa = 'pemilik' (penerima pesan karyawan) atau 'karyawan' */
function sp_pesan_tandai($kid, $siapa) {
    $kid = (int)$kid; if ($kid <= 0) return 0;
    $dari = $siapa === 'pemilik' ? 'karyawan' : 'pemilik';
    $n = 0;
    foreach (sp_pesan_stores() as $pdo) {
        try {
            $q = $pdo->prepare('UPDATE sp_pesan SET dibaca = 1 WHERE karyawan_id = ? AND pengirim = ? AND dibaca = 0');
            $q->execute([$kid, $dari]);
            $n = max($n, (int)$q->rowCount());
        } catch (Throwable $e) { sp_pesan_log('tandai: ' . $e->getMessage()); }
    }
    return $n;
}
/* daftar kontak utk CMS: karyawan (aktif dulu) + belum-dibaca + pesan terakhir */
function sp_pesan_kontak() {
    $kry = sp_abs_karyawan_list(false);
    $pdo = sp_pesan_pdo();
    $stat = [];
    if ($pdo !== null) {
        try {
            foreach ((array)$pdo->query('SELECT karyawan_id, COUNT(*) c, SUM(CASE WHEN pengirim = \'karyawan\' AND dibaca = 0 THEN 1 ELSE 0 END) u, MAX(id) m FROM sp_pesan GROUP BY karyawan_id')->fetchAll() as $s) $stat[(int)$s['karyawan_id']] = ['c' => (int)$s['c'], 'u' => (int)$s['u'], 'm' => (int)$s['m']];
        } catch (Throwable $e) { sp_pesan_log('kontak: ' . $e->getMessage()); }
    }
    $last = [];
    if ($pdo !== null && $stat) {
        try {
            $ids = array_column($stat, 'm');
            $q = $pdo->query('SELECT id, karyawan_id, pengirim, isi, dibuat FROM sp_pesan WHERE id IN (' . implode(',', array_map('intval', $ids)) . ')');
            foreach ((array)$q->fetchAll() as $r) $last[(int)$r['karyawan_id']] = $r;
        } catch (Throwable $e) {}
    }
    $out = [];
    foreach ($kry as $k) {
        $id = (int)$k['id'];
        $out[] = ['id' => $id, 'nama' => (string)$k['nama'], 'kode' => (string)$k['kode'], 'jabatan' => (string)$k['jabatan'], 'aktif' => (int)$k['aktif'],
                  'total' => (int)($stat[$id]['c'] ?? 0), 'unread' => (int)($stat[$id]['u'] ?? 0),
                  'last' => isset($last[$id]) ? (string)$last[$id]['isi'] : '', 'last_dari' => isset($last[$id]) ? (string)$last[$id]['pengirim'] : '',
                  'last_waktu' => isset($last[$id]) ? substr((string)$last[$id]['dibuat'], 0, 16) : ''];
    }
    /* karyawan terhapus yang masih punya utas → tampil di bawah */
    foreach ($stat as $id => $s) {
        $ada = false; foreach ($out as $o) if ($o['id'] === $id) { $ada = true; break; }
        if (!$ada) $out[] = ['id' => (int)$id, 'nama' => 'Karyawan #' . (int)$id . ' (dihapus)', 'kode' => '', 'jabatan' => '', 'aktif' => 0, 'total' => (int)$s['c'], 'unread' => (int)$s['u'], 'last' => '', 'last_dari' => '', 'last_waktu' => ''];
    }
    return $out;
}
function sp_pesan_hapus($kid) {
    $kid = (int)$kid; if ($kid <= 0) return [false, 'ID tidak sah.'];
    $stores = sp_pesan_stores(); $ok = false;
    foreach ($stores as $pdo) {
        try { $q = $pdo->prepare('DELETE FROM sp_pesan WHERE karyawan_id = ?'); $q->execute([$kid]); if ($q->rowCount()) $ok = true; }
        catch (Throwable $e) { sp_pesan_log('hapus: ' . $e->getMessage()); }
    }
    if ($ok) sp_pesan_audit('hapus utas', 'karyawan #' . $kid);
    return [$ok, $ok ? 'Utas obrolan dihapus.' : 'Tidak ada yang terhapus.'];
}
