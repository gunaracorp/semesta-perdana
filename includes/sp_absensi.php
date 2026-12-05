<?php
/* ============================================================
   SEMESTA PERDANA — v12.1.0 "NAMETAG"
   includes/sp_absensi.php — MESIN ABSENSI (kehadiran karyawan)
   untuk CMS Perdana (/cms/absensi).

   Fitur:
   - Daftar karyawan (ID Pegawai, nama, jabatan, WhatsApp, aktif/nonaktif)
   - v12.1.0: ID Pegawai unik per karyawan (K001, K002, … atau custom
     2–12 huruf/angka) + token tautan pribadi → KARTU NAMETAG ELEKTRONIK
     (halaman publik /nametag?t=…): kartu digital dgn QR yang bisa
     dicetak / dibuka di HP karyawan, dan ABSEN MANDIRI masuk & pulang.
     CMS juga dapat ABSEN CEPAT: ketik ID atau scan QR via USB scanner.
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
            kode TEXT DEFAULT '',
            token TEXT DEFAULT '',
            jabatan TEXT DEFAULT '',
            wa TEXT DEFAULT '',
            aktif INTEGER NOT NULL DEFAULT 1,
            dibuat TEXT DEFAULT ''
        )",
        "CREATE INDEX IF NOT EXISTS ix_kar_kode ON sp_karyawan(kode)",
        "CREATE INDEX IF NOT EXISTS ix_kar_token ON sp_karyawan(token)",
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
            kode VARCHAR(16) DEFAULT '',
            token VARCHAR(64) DEFAULT '',
            jabatan VARCHAR(60) DEFAULT '',
            wa VARCHAR(16) DEFAULT '',
            aktif INT NOT NULL DEFAULT 1,
            dibuat VARCHAR(16) DEFAULT ''
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE INDEX ix_kar_kode ON sp_karyawan(kode)",
        "CREATE INDEX ix_kar_token ON sp_karyawan(token)",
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
        /* v12.1.0: migrasi kolom kode+token utk instalasi lama, lalu
           backfill ID Pegawai & token bagi baris yang belum punya */
        sp_abs_migrate_columns($store, sp_stock_pdo_for($store));
        $done[$store] = true;
        return true;
    } catch (Throwable $e) {
        sp_abs_log('DDL ' . $store . ' gagal: ' . $e->getMessage());
        return false;
    }
}
/* ---------- v12.1.0 migrasi: kolom kode + token + backfill ---------- */
function sp_abs_migrate_columns($store, $pdo) {
    try {
        $have = [];
        if ($store === 'sqlite') {
            foreach ((array)$pdo->query('PRAGMA table_info(sp_karyawan)')->fetchAll() as $c) $have[(string)$c['name']] = true;
        } else {
            foreach ((array)$pdo->query('SHOW COLUMNS FROM sp_karyawan')->fetchAll() as $c) $have[(string)$c['Field']] = true;
        }
        if (empty($have)) return;
        if (!isset($have['kode']))  $pdo->exec($store === 'sqlite' ? "ALTER TABLE sp_karyawan ADD COLUMN kode TEXT DEFAULT ''" : "ALTER TABLE sp_karyawan ADD COLUMN kode VARCHAR(16) DEFAULT ''");
        if (!isset($have['token'])) $pdo->exec($store === 'sqlite' ? "ALTER TABLE sp_karyawan ADD COLUMN token TEXT DEFAULT ''" : "ALTER TABLE sp_karyawan ADD COLUMN token VARCHAR(64) DEFAULT ''");
        foreach ((array)$pdo->query("SELECT id FROM sp_karyawan WHERE kode IS NULL OR kode = '' OR token IS NULL OR token = '' ORDER BY id")->fetchAll() as $r) {
            $q = $pdo->prepare('UPDATE sp_karyawan SET kode = ?, token = ? WHERE id = ?');
            $q->execute([sp_abs_next_kode($pdo), bin2hex(random_bytes(16)), (int)$r['id']]);
        }
    } catch (Throwable $e) { sp_abs_log('migrasi kolom: ' . $e->getMessage()); }
}
/* ID Pegawai berikutnya: K001, K002, … (angka terbesar + 1) */
function sp_abs_next_kode($pdo) {
    $max = 0;
    foreach ((array)$pdo->query("SELECT kode FROM sp_karyawan WHERE kode LIKE 'K%'")->fetchAll() as $r) {
        if (preg_match('/^K(\d+)$/i', (string)$r['kode'], $m)) $max = max($max, (int)$m[1]);
    }
    return 'K' . str_pad((string)($max + 1), 3, '0', STR_PAD_LEFT);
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
function sp_abs_karyawan_add($nama, $jabatan, $wa, $kode = '') {
    $nama = trim((string)$nama); $jabatan = mb_substr(trim((string)$jabatan), 0, 60);
    $wa = preg_replace('/\D/', '', (string)$wa);
    if ($nama === '' || mb_strlen($nama) > 40) return [false, 'Nama 1–40 karakter.'];
    $kodeIn = strtoupper(trim((string)$kode));
    if ($kodeIn !== '' && !preg_match('/^[A-Z0-9\-]{2,12}$/', $kodeIn)) return [false, 'ID Pegawai: 2–12 huruf/angka/tanda minus (mis. K004 atau SP-1).'];
    $pri = sp_stock_primary();
    if ($pri === null || !sp_abs_ensure($pri)) return [false, 'Tidak ada store siap (SQLite/MySQL mati).'];
    $pdoPri = sp_stock_pdo_for($pri);
    if ($kodeIn !== '') {
        try {
            $q = $pdoPri->prepare('SELECT id FROM sp_karyawan WHERE UPPER(kode) = ?'); $q->execute([$kodeIn]);
            if ($q->fetchColumn()) return [false, 'ID Pegawai ' . $kodeIn . ' sudah dipakai karyawan lain.'];
        } catch (Throwable $e) { sp_abs_log('cek kode: ' . $e->getMessage()); }
    } else {
        $kodeIn = sp_abs_next_kode($pdoPri);
    }
    $tok = bin2hex(random_bytes(16));
    $stores = sp_abs_stores(); if (!$stores) return [false, 'Tidak ada store siap (SQLite/MySQL mati).'];
    $ok = false;
    foreach ($stores as $pdo) {
        try {
            $q = $pdo->prepare('INSERT INTO sp_karyawan (nama, kode, token, jabatan, wa, aktif, dibuat) VALUES (?, ?, ?, ?, ?, 1, ?)');
            $q->execute([$nama, $kodeIn, $tok, $jabatan, mb_substr($wa, 0, 16), date('Y-m-d H:i')]);
            $ok = true;
        } catch (Throwable $e) { sp_abs_log('add karyawan: ' . $e->getMessage()); }
    }
    if ($ok) sp_abs_audit('tambah karyawan', $kodeIn . ' · ' . $nama . ($jabatan !== '' ? ' · ' . $jabatan : ''));
    return [$ok, $ok ? 'Karyawan ' . $nama . ' ditambahkan — ID Pegawai ' . $kodeIn . ' (' . count($stores) . ' store).' : 'Semua store gagal.'];
}
/* $fields whitelist: nama, kode, jabatan, wa, aktif */
function sp_abs_karyawan_set($id, array $fields) {
    $id = (int)$id;
    $allowed = [];
    if (isset($fields['nama'])) { $n = trim((string)$fields['nama']); if ($n === '' || mb_strlen($n) > 40) return [false, 'Nama 1–40 karakter.']; $allowed['nama'] = $n; }
    if (isset($fields['kode'])) {
        $kk = strtoupper(trim((string)$fields['kode']));
        if ($kk !== '' && !preg_match('/^[A-Z0-9\-]{2,12}$/', $kk)) return [false, 'ID Pegawai: 2–12 huruf/angka/tanda minus.'];
        if ($kk !== '') {
            $pri = sp_stock_primary();
            if ($pri !== null && sp_abs_ensure($pri)) {
                try { $q = sp_stock_pdo_for($pri)->prepare('SELECT id FROM sp_karyawan WHERE UPPER(kode) = ? AND id != ?'); $q->execute([$kk, $id]);
                      if ($q->fetchColumn()) return [false, 'ID Pegawai ' . $kk . ' sudah dipakai karyawan lain.']; }
                catch (Throwable $e) { sp_abs_log('cek kode set: ' . $e->getMessage()); }
            }
        }
        $allowed['kode'] = $kk;
    }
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
/* ---------- v13.0.0 FOTO PROFIL (nametag elektronik) ----------
   Dua jalur: (1) GD lengkap (hosting umum) → crop persegi tengah +
   resize: kartu 480px JPEG + thumbnail 120px utk CMS; (2) GD terbatas
   (mis. build tanpa libjpeg) / tidak ada → berkas asli disimpan apa
   adanya (maks 3 MB, tervalidasi getimagesize). Folder data/karyawan-
   foto/ di-gitignore — tak pernah ke Git. */
function sp_abs_foto_dir() { return SP_BASE_DIR . '/data/karyawan-foto'; }
function sp_abs_foto_path($id, $thumb = false) {
    return sp_abs_foto_dir() . '/' . (int)$id . ($thumb ? '-t' : '') . '.jpg';
}
/* berkas foto yang benar-benar ada (bisa .jpg/.png/.webp pada jalur fallback) */
function sp_abs_foto_file($id) {
    foreach (['jpg', 'png', 'webp'] as $e) {
        $f = sp_abs_foto_dir() . '/' . (int)$id . '.' . $e;
        if (is_file($f)) return $f;
    }
    return null;
}
function sp_abs_foto_ada($id) {
    return sp_abs_foto_file($id) !== null || is_file(sp_abs_foto_path($id, true));
}
/* data-URI utk <img> di nametag & baris CMS (tanpa route berkas publik);
   $maks: batas ukuran sumber agar halaman tak membengkak ('' bila melebihi) */
function sp_abs_foto_data_uri($id, $thumb = false, $maks = 3145728) {
    $f = $thumb ? sp_abs_foto_path($id, true) : sp_abs_foto_file($id);
    if ($thumb && !is_file($f)) $f = sp_abs_foto_file($id);
    if ($f === null || !is_file($f)) return '';
    $uk = (int)@filesize($f);
    if ($uk <= 0 || $uk > $maks) return '';
    $mime = (string)(@getimagesize($f)['mime'] ?? '');
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) return '';
    return 'data:' . $mime . ';base64,' . base64_encode((string)file_get_contents($f));
}
function sp_abs_foto_save($id, $file) {
    $id = (int)$id;
    if ($id <= 0) return [false, 'ID tidak sah.'];
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return [false, 'Upload bermasalah (kode ' . (int)($file['error'] ?? -1) . ').'];
    if ((int)$file['size'] > 3 * 1048576) return [false, 'Foto maksimal 3 MB.'];
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) return [false, 'Format harus JPG / PNG / WebP.'];
    $dir = sp_abs_foto_dir();
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $ext = $info[2] === IMAGETYPE_PNG ? 'png' : ($info[2] === IMAGETYPE_WEBP ? 'webp' : 'jpg');
    /* GD penuh tersedia? (imagejpeg bisa hilang pada gd tanpa libjpeg) */
    $gdOk = function_exists('imagecreatetruecolor') && function_exists('imagejpeg')
        && (($info[2] === IMAGETYPE_JPEG && function_exists('imagecreatefromjpeg'))
            || ($info[2] === IMAGETYPE_PNG && function_exists('imagecreatefrompng'))
            || ($info[2] === IMAGETYPE_WEBP && function_exists('imagecreatefromwebp')));
    if ($gdOk) {
        if ($info[2] === IMAGETYPE_JPEG) $im = @imagecreatefromjpeg($file['tmp_name']);
        elseif ($info[2] === IMAGETYPE_PNG) $im = @imagecreatefrompng($file['tmp_name']);
        else { $raw = @file_get_contents($file['tmp_name']); $im = $raw !== false ? @imagecreatefromstring($raw) : false; }
        if ($im) {
            $w = imagesx($im); $h = imagesy($im);
            $side = min($w, $h);
            $srcX = (int)(($w - $side) / 2); $srcY = (int)(($h - $side) / 2);
            $okAll = true;
            foreach ([[480, sp_abs_foto_path($id, false), 86], [120, sp_abs_foto_path($id, true), 80]] as $sz) {
                $cv = imagecreatetruecolor($sz[0], $sz[0]);
                imagecopyresampled($cv, $im, 0, 0, $srcX, $srcY, $sz[0], $sz[0], $side, $side);
                $okAll = imagejpeg($cv, $sz[1], $sz[2]) && $okAll;
                imagedestroy($cv);
            }
            imagedestroy($im);
            if ($okAll) {
                sp_abs_audit('foto karyawan #' . $id, 'diperbarui (kartu 480 + thumb 120)');
                return [true, 'Foto profil diperbarui — langsung tampil di nametag elektronik.'];
            }
        }
    }
    /* fallback: simpan berkas asli apa adanya (sudah tervalidasi getimagesize) */
    $dest = $dir . '/' . $id . '.' . $ext;
    $ok = (is_uploaded_file($file['tmp_name']) ? @move_uploaded_file($file['tmp_name'], $dest) : @copy($file['tmp_name'], $dest));
    if ($ok) sp_abs_audit('foto karyawan #' . $id, 'diperbarui (fallback asli ' . $ext . ')');
    return [$ok, $ok ? 'Foto profil diperbarui — langsung tampil di nametag elektronik.' : 'Gagal menulis berkas foto — cek izin folder data/.'];
}
function sp_abs_foto_del($id) {
    $id = (int)$id;
    $ada = sp_abs_foto_ada($id);
    foreach (glob(sp_abs_foto_dir() . '/' . $id . '.*') ?: [] as $f) @unlink($f);
    if ($ada) sp_abs_audit('foto karyawan #' . $id, 'dihapus');
    return [$ada, $ada ? 'Foto profil dihapus — nametag memakai inisial.' : 'Tidak ada foto untuk karyawan ini.'];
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
    if ($ok) {
        sp_abs_audit('hapus karyawan #' . $id, 'riwayat absensi dipertahankan');
        /* v13.0.0: foto profil ikut dibersihkan (file, bukan DB) */
        foreach (glob(sp_abs_foto_dir() . '/' . $id . '.*') ?: [] as $f) @unlink($f);
    }
    return [$ok, $ok ? 'Karyawan dihapus (riwayat absensi tetap tersimpan).' : 'Tidak ada yang terhapus.'];
}

/* ---------- v12.1.0 NAMETAG: token tautan pribadi & absen mandiri ---------- */
/* cari karyawan AKTIF berdasar token tautan pribadi (32 hex) */
function sp_abs_karyawan_by_token($token) {
    $token = strtolower(trim((string)$token));
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) return null;
    $pri = sp_stock_primary(); if ($pri === null || !sp_abs_ensure($pri)) return null;
    try {
        $q = sp_stock_pdo_for($pri)->prepare('SELECT * FROM sp_karyawan WHERE token = ? AND aktif = 1');
        $q->execute([$token]);
        $r = $q->fetch();
        return $r ? (array)$r : null;
    } catch (Throwable $e) { sp_abs_log('by_token: ' . $e->getMessage()); return null; }
}
/* buat token baru (tautan nametag lama mati) */
function sp_abs_token_regen($id) {
    $id = (int)$id;
    if ($id <= 0) return [false, 'ID tidak sah.'];
    $tok = bin2hex(random_bytes(16));
    $stores = sp_abs_stores(); $ok = false;
    foreach ($stores as $pdo) {
        try {
            $q = $pdo->prepare('UPDATE sp_karyawan SET token = ? WHERE id = ?');
            $q->execute([$tok, $id]);
            if ($q->rowCount()) $ok = true;
        } catch (Throwable $e) { sp_abs_log('regen: ' . $e->getMessage()); }
    }
    if ($ok) sp_abs_audit('regen token karyawan #' . $id, 'tautan nametag lama tidak berlaku');
    return [$ok, $ok ? 'Token baru dibuat — tautan nametag lama tidak berlaku lagi.' : 'Tidak ada yang berubah.'];
}
/* resolve input bebas → karyawan: "K001", "k1", URL nametag (token diekstrak), token polos */
function sp_abs_resolve_input($input) {
    $s = trim((string)$input);
    if ($s === '') return null;
    if (preg_match('/([a-f0-9]{32})/i', $s, $m)) {
        $k = sp_abs_karyawan_by_token($m[1]);
        if ($k) return $k;
    }
    $kode = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', $s));
    if ($kode === '') return null;
    $pri = sp_stock_primary(); if ($pri === null || !sp_abs_ensure($pri)) return null;
    try {
        $q = sp_stock_pdo_for($pri)->prepare('SELECT * FROM sp_karyawan WHERE UPPER(kode) = ?');
        $q->execute([$kode]);
        $r = $q->fetch();
        return $r ? (array)$r : null;
    } catch (Throwable $e) { sp_abs_log('resolve: ' . $e->getMessage()); return null; }
}
/* baris absensi hari ini di store utama (utk halaman nametag) */
function sp_abs_today_row($kid) {
    $pri = sp_stock_primary(); if ($pri === null || !sp_abs_ensure($pri)) return null;
    try {
        $q = sp_stock_pdo_for($pri)->prepare('SELECT * FROM sp_absensi WHERE karyawan_id = ? AND tanggal = ?');
        $q->execute([(int)$kid, date('Y-m-d')]);
        $r = $q->fetch();
        return $r ? (array)$r : null;
    } catch (Throwable $e) { sp_abs_log('today_row: ' . $e->getMessage()); return null; }
}
/* ABSEN via scan/ketik: aksi 'masuk' | 'pulang' | '' (dipilih otomatis) */
function sp_abs_scan($input, $aksi = '') {
    $k = sp_abs_resolve_input($input);
    if (!$k) return [false, 'ID Pegawai / tautan nametag tidak dikenal.'];
    if ((int)$k['aktif'] !== 1) return [false, 'Karyawan ' . $k['nama'] . ' berstatus NONAKTIF — aktifkan dulu di tab Karyawan.'];
    $tgl = date('Y-m-d'); $now = date('H:i'); $kid = (int)$k['id'];
    $row = sp_abs_today_row($kid);
    $masuk = (string)($row['jam_masuk'] ?? '');
    $keluar = (string)($row['jam_keluar'] ?? '');
    $status = (string)($row['status'] ?? '');
    $cat = (string)($row['catatan'] ?? '');
    if ($aksi !== 'masuk' && $aksi !== 'pulang') $aksi = ($masuk === '') ? 'masuk' : 'pulang';
    if ($aksi === 'masuk') {
        if ($status !== '' && $status !== 'HADIR') return [false, $k['nama'] . ' hari ini sudah dicatat ' . $status . ' — ubah manual di tab Absen Hari Ini bila keliru.'];
        if ($masuk !== '') return [false, $k['nama'] . ' sudah absen MASUK jam ' . $masuk . ' hari ini.'];
        [$ok, $p] = sp_abs_mark(['tanggal' => $tgl, 'karyawan_id' => $kid, 'status' => 'HADIR', 'jam_masuk' => $now, 'jam_keluar' => '', 'catatan' => $cat !== '' ? $cat : 'Absen masuk (nametag)']);
        if (!$ok) return [false, $p];
        sp_abs_audit('scan masuk', $tgl . ' · ' . $k['kode'] . ' · ' . $k['nama'] . ' · ' . $now);
        $telat = strtotime('1970-01-01T' . $now . ':00') > strtotime('1970-01-01T' . sp_abs_jam_masuk() . ':00');
        return [true, $k['nama'] . ' — absen MASUK ' . $now . ' tersimpan' . ($telat ? ' (telat dihitung otomatis dari ' . sp_abs_jam_masuk() . ')' : '') . '.'];
    }
    if ($masuk === '') return [false, $k['nama'] . ' belum absen MASUK hari ini — tidak bisa absen pulang.'];
    if ($keluar !== '') return [false, $k['nama'] . ' sudah absen PULANG jam ' . $keluar . ' hari ini.'];
    [$ok, $p] = sp_abs_mark(['tanggal' => $tgl, 'karyawan_id' => $kid, 'status' => 'HADIR', 'jam_masuk' => $masuk, 'jam_keluar' => $now, 'catatan' => $cat]);
    if (!$ok) return [false, $p];
    $min = strtotime('1970-01-01T' . $now . ':00') - strtotime('1970-01-01T' . $masuk . ':00');
    $dur = $min > 0 ? ' · jam kerja ' . floor($min / 60) . ' jam ' . ($min % 60) . ' menit' : '';
    sp_abs_audit('scan pulang', $tgl . ' · ' . $k['kode'] . ' · ' . $k['nama'] . ' · ' . $now);
    return [true, $k['nama'] . ' — absen PULANG ' . $now . ' tersimpan' . $dur . '.'];
}

/* ---------- absen harian ---------- */
/* v14.0.0 FIX BUG LATEN: regex \d{4}-\d{2}-\d{2} saja MENERIMA tanggal
   absurd (2026-13-40 ikut tersimpan). Kini wajib tanggal kalender nyata. */
function sp_abs_tgl_ok($tgl) {
    return is_string($tgl) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl)
        && checkdate((int)substr($tgl, 5, 2), (int)substr($tgl, 8, 2), (int)substr($tgl, 0, 4));
}
/* $t = [tanggal, karyawan_id, status, jam_masuk, jam_keluar, catatan] */
function sp_abs_mark(array $t) {
    $tgl = (string)($t['tanggal'] ?? '');
    if (!sp_abs_tgl_ok($tgl)) return [false, 'Tanggal tidak sah.'];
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
    if (!sp_abs_tgl_ok((string)$tgl)) return [false, 'Tanggal tidak sah.'];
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
            $out[] = ['id' => (int)$k['id'], 'kode' => (string)$k['kode'], 'nama' => (string)$k['nama'], 'jabatan' => (string)$k['jabatan'],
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
                $out[] = ['id' => 0, 'kode' => '', 'nama' => (string)$r['nama'] . ' (dihapus)', 'jabatan' => '', 'aktif' => 0,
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
                $acc[$kid] = ['kode' => isset($kry[$kid]) ? (string)$kry[$kid]['kode'] : '',
                              'nama' => (isset($kry[$kid]) ? (string)$kry[$kid]['nama'] : (string)$r['nama']),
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
    fputcsv($out, ['id_pegawai', 'nama', 'jabatan', 'hadir', 'telat_kali', 'telat_menit', 'izin', 'sakit', 'cuti', 'alpha', 'jam_kerja_jam']);
    foreach ($rows as $r) fputcsv($out, [$r['kode'], $r['nama'], $r['jabatan'], $r['HADIR'], $r['telat_kali'], $r['telat_menit'], $r['IZIN'], $r['SAKIT'], $r['CUTI'], $r['ALPHA'], round($r['kerja_menit'] / 60, 1)]);
    fclose($out);
    sp_abs_audit('ekspor csv rekap', $bulan . ' · ' . count($rows) . ' karyawan');
    exit;
}

/* ============================================================
   v14.0.0 "NEXUS COMMAND" — DATA PRIBADI KARYAWAN
   Dipakai halaman /nametag (kartu pegawai elektronik): rekap
   bulan berjalan pribadi + riwayat N hari terakhir utk heatmap
   mini. Baca-saja dari store utama; gagal = null/[] yang jujur.
   ============================================================ */

/* rekap SATU karyawan utk satu bulan — [statistik|null] */
function sp_abs_riwayat_pribadi($kid, $bulan, $nowTs = null) {
    if (!preg_match('/^\d{4}-\d{2}$/', (string)$bulan)) return null;
    $ts = $nowTs === null ? time() : (int)$nowTs;
    $bulanBerjalan = ($bulan === date('Y-m', $ts));
    $hariJalan = $bulanBerjalan ? max(1, (int)date('j', $ts)) : (int)date('t', strtotime($bulan . '-01'));
    $pri = sp_stock_primary();
    if ($pri === null || !sp_abs_ensure($pri)) return null;
    try {
        $pdo = sp_stock_pdo_for($pri);
        $q = $pdo->prepare('SELECT status, jam_masuk, jam_keluar, telat_menit FROM sp_absensi WHERE karyawan_id = ? AND tanggal LIKE ?');
        $q->execute([(int)$kid, $bulan . '-%']);
        $acc = ['HADIR' => 0, 'IZIN' => 0, 'SAKIT' => 0, 'CUTI' => 0, 'ALPHA' => 0,
                'telat_kali' => 0, 'telat_menit' => 0, 'kerja_menit' => 0, 'hari_catat' => 0];
        foreach ((array)$q->fetchAll() as $r) {
            $st = (string)$r['status'];
            if (isset($acc[$st])) $acc[$st]++;
            $acc['hari_catat']++;
            $t = (int)$r['telat_menit'];
            if ($t > 0) { $acc['telat_kali']++; $acc['telat_menit'] += $t; }
            $mi = (string)$r['jam_masuk']; $mo = (string)$r['jam_keluar'];
            if ($mi !== '' && $mo !== '') {
                $d = strtotime('1970-01-01T' . $mo . ':00') - strtotime('1970-01-01T' . $mi . ':00');
                if ($d > 0) $acc['kerja_menit'] += (int)round($d / 60);
            }
        }
        $acc['bulan'] = $bulan;
        $acc['hari_jalan'] = $hariJalan;
        $acc['pct'] = (int)round($acc['HADIR'] / max(1, $hariJalan) * 100);
        return $acc;
    } catch (Throwable $e) { sp_abs_log('riwayat pribadi: ' . $e->getMessage()); return null; }
}

/* riwayat N hari terakhir satu karyawan — [['tanggal','status','jam_masuk','jam_keluar']] */
function sp_abs_hari_terakhir($kid, $n = 14, $nowTs = null) {
    $ts = $nowTs === null ? time() : (int)$nowTs;
    $n = max(1, min(60, (int)$n));
    $pri = sp_stock_primary();
    if ($pri === null || !sp_abs_ensure($pri)) return [];
    try {
        $pdo = sp_stock_pdo_for($pri);
        $q = $pdo->prepare('SELECT tanggal, status, jam_masuk, jam_keluar FROM sp_absensi WHERE karyawan_id = ? AND tanggal >= ? ORDER BY tanggal ASC');
        $q->execute([(int)$kid, date('Y-m-d', $ts - ($n - 1) * 86400)]);
        $by = [];
        foreach ((array)$q->fetchAll() as $r) $by[(string)$r['tanggal']] = $r;
        $out = [];
        for ($i = $n - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', $ts - $i * 86400);
            $r = $by[$d] ?? null;
            $out[] = ['tanggal' => $d, 'status' => $r ? (string)$r['status'] : '',
                      'jam_masuk' => $r ? (string)$r['jam_masuk'] : '', 'jam_keluar' => $r ? (string)$r['jam_keluar'] : ''];
        }
        return $out;
    } catch (Throwable $e) { sp_abs_log('hari terakhir: ' . $e->getMessage()); return []; }
}
