<?php
/* ============================================================
   SEMESTA PERDANA — v11.3.0 "STOK MINGGUAN"
   Lapisan tulis & pantau stok nomor untuk dashboard pemilik
   (/cms/stok). Prinsip yang sama dengan sisa aplikasi:
   - TIDAK ADA jalur yang bergantung pada satu DB: probe mendeteksi
     store yang benar-benar bisa ditulis (SQLite v9 / MySQL), CSV
     selalu hanya-baca (jaring pengaman, bukan tempat edit).
   - Penulisan selalu Lewat prepared statement + chunk IN (≤500)
     + transaksi; laporan per store diembalikan ke pemanggil.
   - Semua query dialek-Netral (berlaku di SQLite & MySQL tanpa
     ON DUPLICATE KEY / ON CONFLICT): naikkan data = SELECT id
     dulu, lalu INSERT atau UPDATE per baris.
   - Kolom pola (operator, cat_primary, cats, run_d, run_len,
     serial_len, ekor, kode_toko) nomor BARU dihitung dengan
     engine aplikasi sendiri (analyze_number/detect_operator/
     sp_kode_toko) — hasil identik dengan dataset repo.
   ============================================================ */

/* ---------- probe: store mana yang benar-benar bisa ditulis ---------- */
function sp_stock_sqlite_ok() {
    if (!class_exists('PDO') || !in_array('sqlite', PDO::getAvailableDrivers(), true)) return false;
    $f = SP_BASE_DIR . '/database/numbers.sqlite';
    if (!is_file($f)) return false;
    try {
        $pdo = sp_stock_sqlite_pdo();
        $q = $pdo->query("SELECT v FROM meta WHERE k = 'version'");
        $ver = $q ? $q->fetchColumn() : false;
        return (string)$ver === '9';
    } catch (Throwable $e) { return false; }
}
/* koneksi SQLite TULIS (beda dari sp_db.php yang query_only=1) */
function sp_stock_sqlite_pdo() {
    static $pdo = null;
    if ($pdo !== null) return $pdo;
    $pdo = new PDO('sqlite:' . SP_BASE_DIR . '/database/numbers.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    @$pdo->exec('PRAGMA busy_timeout = 5000');
    /* v11.3.0: pelindung duplikat — dataset repo tidak punya UNIQUE pada nomor;
       tanpa ini, restock ganda (klik dua / sinkron paralel) bisa menduplikasi
       baris di SQLite (MySQL sudah aman lewat uq_nomor). Sekali buat, permanen. */
    try { @$pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS uq_nomor ON numbers(nomor)'); }
    catch (Throwable $e) { sp_stock_log('uq_nomor: ' . $e->getMessage()); }
    return $pdo;
}
/* [bisa_tulis, alasan_jika_tidak] untuk MySQL — mengikuti mode storage */
function sp_stock_mysql_ok() {
    $m = (string)($GLOBALS['CFG']['storage'] ?? 'auto');
    if ($m !== 'mysql' && $m !== 'auto') return [false, 'mode storage "' . $m . '" tidak memakai MySQL'];
    if (!function_exists('sp_mysql_pdo')) return [false, 'modul sp_mysql tidak termuat'];
    $pdo = sp_mysql_pdo();
    if ($pdo === null) return [false, (string)(sp_mysql_last_error() ?? 'koneksi gagal')];
    try {
        $pdo->query('SELECT 1 FROM numbers LIMIT 1');
        return [true, ''];
    } catch (Throwable $e) {
        return [false, 'tabel numbers belum siap di MySQL (impor bundle dulu): ' . $e->getMessage()];
    }
}
/* sumber utama baca-saat-ini (tempat edit dihitung): sqlite → mysql */
function sp_stock_primary() {
    [$mok] = sp_stock_mysql_ok();
    $mode = (string)($GLOBALS['CFG']['storage'] ?? 'auto');
    if ($mode === 'mysql') return $mok ? 'mysql' : null;
    if (sp_stock_sqlite_ok()) return 'sqlite';
    return $mok ? 'mysql' : null;
}
function sp_stock_pdo_for($store) {
    return $store === 'mysql' ? sp_mysql_pdo() : sp_stock_sqlite_pdo();
}

/* ---------- kolom pola nomor baru — engine aplikasi sendiri ---------- */
function sp_stock_pattern($n) {
    $a = analyze_number($n);
    return [
        'operator'    => detect_operator($n),
        'cat_primary' => (string)($a['primary'] ?? ''),
        'cats'        => implode('|', (array)($a['cats'] ?? [])),
        'run_d'       => (string)($a['run']['d'] ?? ''),
        'run_len'     => (int)($a['run']['len'] ?? 1),
        'serial_len'  => (int)($a['slen'] ?? 1),
        'ekor'        => $a['ekor'] ?? null,
        'kode_toko'   => sp_kode_toko($n),
    ];
}

/* ---------- util ---------- */
function sp_stock_clear_cache() {
    foreach ((glob(SP_BASE_DIR . '/data/tmp/cache/*.html') ?: []) as $f) @unlink($f);
}
function sp_stock_log($m) { if (function_exists('sp_log_error')) sp_log_error('stok: ' . $m); }
function sp_stock_chunks(array $a, $n = 500) { return array_chunk($a, $n); }
/* nomor valid: 9–13 digit murni (ponsel Indonesia); balik [daftar, daftar_ditolak] */
function sp_stock_parse_numbers(array $lines) {
    $ok = []; $bad = [];
    foreach ($lines as $ln) {
        $ln = trim($ln);
        if ($ln === '') continue;
        if (preg_match('/^(\d{9,13})(?:\s*[,;]\s*(\d+))?$/', $ln, $m)) $ok[] = ['n' => $m[1], 'h' => isset($m[2]) ? (int)$m[2] : null];
        else $bad[] = mb_substr($ln, 0, 40);
    }
    /* dedup, jaga urutan */
    $seen = []; $out = [];
    foreach ($ok as $r) { if (!isset($seen[$r['n']])) { $seen[$r['n']] = 1; $out[] = $r; } }
    return [$out, $bad];
}
function sp_stock_store_report($store, $affected, $why = '') {
    return ['store' => $store, 'ok' => $why === '', 'affected' => (int)$affected, 'why' => $why];
}
/* ringkas laporan per store jadi satu baris manusiawi utk pesan CMS */
function sp_stock_report_text(array $reports) {
    $parts = [];
    foreach ($reports as $r) {
        $nm = $r['store'] === 'sqlite' ? 'SQLite' : 'MySQL';
        $parts[] = $r['ok'] ? $nm . ': ' . (int)$r['affected'] . ' baris'
                            : $nm . ' dilewati (' . mb_substr((string)$r['why'], 0, 60) . ')';
    }
    return implode(' · ', $parts);
}

/* ---------- AKSI 1: ubah status (± harga) sekumpulan nomor ---------- */
function sp_stock_set_status(array $nomors, $status, $harga = null) {
    $nomors = array_values(array_unique(array_map(function ($n) { return preg_replace('/\D/', '', (string)$n); }, $nomors)));
    $nomors = array_values(array_filter($nomors, function ($n) { return strlen($n) >= 9 && strlen($n) <= 13; }));
    if (!$nomors) return [false, 'Tidak ada nomor valid untuk diubah.', [], 0];
    if (!in_array($status, ['AVAILABLE', 'RESERVED', 'SOLD', 'HIDDEN'], true)) return [false, 'Status tidak sah.', [], 0];
    $reports = [];
    $total = 0;
    foreach (['sqlite', 'mysql'] as $store) {
        if ($store === 'sqlite' && !sp_stock_sqlite_ok()) { $reports[] = sp_stock_store_report('sqlite', 0, 'SQLite v9 tidak tersedia'); continue; }
        if ($store === 'mysql') { [$mok, $mwhy] = sp_stock_mysql_ok(); if (!$mok) { $reports[] = sp_stock_store_report('mysql', 0, $mwhy); continue; } }
        $pdo = sp_stock_pdo_for($store);
        try {
            $aff = 0;
            $pdo->beginTransaction();
            $sql = $harga === null
                ? 'UPDATE numbers SET status = ? WHERE nomor IN (%IDS%)'
                : 'UPDATE numbers SET status = ?, harga = ? WHERE nomor IN (%IDS%)';
            foreach (sp_stock_chunks($nomors) as $ch) {
                $ph = implode(',', array_fill(0, count($ch), '?'));
                if ($harga === null) {
                    $st = $pdo->prepare(str_replace('%IDS%', $ph, $sql));
                    $st->execute(array_merge([$status], $ch));
                } else {
                    $st = $pdo->prepare(str_replace('%IDS%', $ph, $sql));
                    $st->execute(array_merge([$status, $harga], $ch));
                }
                $aff += $st->rowCount();
            }
            $pdo->commit();
            $reports[] = sp_stock_store_report($store, $aff);
            $total += $aff;
        } catch (Throwable $e) {
            @$pdo->rollBack();
            $reports[] = sp_stock_store_report($store, 0, $e->getMessage());
        }
    }
    $ok = (bool)array_filter($reports, function ($r) { return $r['ok'] && $r['affected'] > 0; });
    sp_stock_log($status . ' ' . count($nomors) . ' nomor (terdampak ' . $total . ')');
    return [$ok, '', $reports, $total];
}

/* ---------- AKSI 2: restock — tambah baru / aktifkan kembali ---------- */
function sp_stock_upsert(array $rows, $status = 'AVAILABLE') {
    /* $rows: [['n'=>,'h'=>harga|null], ...] */
    if (!in_array($status, ['AVAILABLE', 'RESERVED'], true)) $status = 'AVAILABLE';
    $reports = []; $ins = 0; $upd = 0;
    foreach (['sqlite', 'mysql'] as $store) {
        if ($store === 'sqlite' && !sp_stock_sqlite_ok()) { $reports[] = sp_stock_store_report('sqlite', 0, 'SQLite v9 tidak tersedia'); continue; }
        if ($store === 'mysql') { [$mok, $mwhy] = sp_stock_mysql_ok(); if (!$mok) { $reports[] = sp_stock_store_report('mysql', 0, $mwhy); continue; } }
        $pdo = sp_stock_pdo_for($store);
        try {
            $pdo->beginTransaction();
            $qIns = $pdo->prepare('INSERT INTO numbers (nomor, harga, status, umur_hari, operator, cat_primary, cats, run_d, run_len, serial_len, ekor, kode_toko) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
            $qUpd = $pdo->prepare('UPDATE numbers SET harga = ?, status = ?, umur_hari = 0, operator = ?, cat_primary = ?, cats = ?, run_d = ?, run_len = ?, serial_len = ?, ekor = ?, kode_toko = ? WHERE nomor = ?');
            $ni = 0; $nu = 0;
            foreach (sp_stock_chunks($rows) as $ch) {
                $qSel = $pdo->prepare('SELECT id, nomor FROM numbers WHERE nomor IN (' . implode(',', array_fill(0, count($ch), '?')) . ')');
                $qSel->execute(array_map(function ($r) { return $r['n']; }, $ch));
                $ex = [];
                foreach ((array)$qSel->fetchAll() as $r) $ex[$r['nomor']] = (int)$r['id'];
                foreach ($ch as $r) {
                    $pat = sp_stock_pattern($r['n']);
                    $harga = $r['h'] !== null && $r['h'] > 0 ? $r['h'] : null;
                    if (isset($ex[$r['n']])) {
                        /* sudah ada → hidupkan kembali; harga null = biarkan lama */
                        if ($harga === null) {
                            $qUpd2 = $pdo->prepare('UPDATE numbers SET status = ?, umur_hari = 0, operator = ?, cat_primary = ?, cats = ?, run_d = ?, run_len = ?, serial_len = ?, ekor = ?, kode_toko = ? WHERE nomor = ?');
                            $qUpd2->execute(array_merge([$status], array_values($pat), [$r['n']]));
                            $nu += $qUpd2->rowCount();
                        } else {
                            /* v11.3.0a FIX: parameter WAJIB datar — array_merge
                               sebelumnya menumpuk array_values($pat) sebagai SATU
                               elemen bertingkat → WHERE nomor='Array' → 0 baris. */
                            $qUpd->execute(array_merge([$harga, $status], array_values($pat), [$r['n']]));
                            $nu += $qUpd->rowCount();
                        }
                    } else {
                        $qIns->execute(array_merge([$r['n'], $harga ?? 0, $status, 0], array_values($pat)));
                        $ni += $qIns->rowCount();
                    }
                }
            }
            $pdo->commit();
            $ins += $ni; $upd += $nu;
            $reports[] = ['store' => $store, 'ok' => true, 'affected' => $ni + $nu, 'ins' => $ni, 'upd' => $nu, 'why' => ''];
        } catch (Throwable $e) {
            @$pdo->rollBack();
            $reports[] = sp_stock_store_report($store, 0, $e->getMessage());
        }
    }
    $ok = (bool)array_filter($reports, function ($r) { return $r['ok']; });
    sp_stock_log('restock ' . count($rows) . ' nomor (baru ' . $ins . ', aktif ulang ' . $upd . ')');
    return [$ok, '', $reports, $ins, $upd];
}

/* ---------- AKSI 3: hapus nomor dari katalog ---------- */
function sp_stock_delete(array $nomors) {
    $nomors = array_values(array_unique(array_map(function ($n) { return preg_replace('/\D/', '', (string)$n); }, $nomors)));
    $nomors = array_values(array_filter($nomors, function ($n) { return strlen($n) >= 9 && strlen($n) <= 13; }));
    if (!$nomors) return [false, 'Tidak ada nomor valid untuk dihapus.', [], 0];
    $reports = []; $total = 0;
    foreach (['sqlite', 'mysql'] as $store) {
        if ($store === 'sqlite' && !sp_stock_sqlite_ok()) { $reports[] = sp_stock_store_report('sqlite', 0, 'SQLite v9 tidak tersedia'); continue; }
        if ($store === 'mysql') { [$mok, $mwhy] = sp_stock_mysql_ok(); if (!$mok) { $reports[] = sp_stock_store_report('mysql', 0, $mwhy); continue; } }
        $pdo = sp_stock_pdo_for($store);
        try {
            $aff = 0;
            $pdo->beginTransaction();
            foreach (sp_stock_chunks($nomors) as $ch) {
                $q = $pdo->prepare('DELETE FROM numbers WHERE nomor IN (' . implode(',', array_fill(0, count($ch), '?')) . ')');
                $q->execute($ch);
                $aff += $q->rowCount();
            }
            $pdo->commit();
            $reports[] = sp_stock_store_report($store, $aff);
            $total += $aff;
        } catch (Throwable $e) {
            @$pdo->rollBack();
            $reports[] = sp_stock_store_report($store, 0, $e->getMessage());
        }
    }
    $ok = (bool)array_filter($reports, function ($r) { return $r['ok'] && $r['affected'] > 0; });
    sp_stock_log('hapus ' . count($nomors) . ' nomor (terdampak ' . $total . ')');
    return [$ok, '', $reports, $total];
}

/* ---------- PANTAU: statistik, cari, terbaru ---------- */
function sp_stock_stats() {
    $st = ['total' => 0, 'AVAILABLE' => 0, 'RESERVED' => 0, 'SOLD' => 0, 'HIDDEN' => 0,
           'nilai_avail' => 0, 'primary' => null, 'live' => false];
    $pri = sp_stock_primary();
    if ($pri === null) {
        /* mode CSV hanya-baca: hitung dari INDEX yang sudah dimuat */
        foreach (($GLOBALS['INDEX'] ?? []) as $x) {
            $st['total']++;
            $s = (string)$x['s'];
            if (isset($st[$s])) $st[$s]++;
            if ($s === 'AVAILABLE') $st['nilai_avail'] += (int)$x['p'];
        }
        $st['primary'] = 'csv';
        return $st;
    }
    $pdo = sp_stock_pdo_for($pri);
    try {
        $rows = $pdo->query('SELECT status, COUNT(*) c, COALESCE(SUM(harga), 0) v FROM numbers GROUP BY status')->fetchAll();
        foreach ((array)$rows as $r) {
            $s = (string)$r['status'];
            $st['total'] += (int)$r['c'];
            if (isset($st[$s])) $st[$s] = (int)$r['c'];
            if ($s === 'AVAILABLE') $st['nilai_avail'] = (int)$r['v'];
        }
        $st['primary'] = $pri;
        $st['live'] = true;
    } catch (Throwable $e) { /* biarkan nilai default */ }
    return $st;
}
function sp_stock_search($q, $status, $limit = 25, $offset = 0) {
    $pri = sp_stock_primary();
    if ($pri === null) return [null, 0, 'csv'];
    $pdo = sp_stock_pdo_for($pri);
    $where = []; $par = [];
    if ($q !== '') { $where[] = 'nomor LIKE ?'; $par[] = '%' . $q . '%'; }
    if ($status !== '' && in_array($status, ['AVAILABLE', 'RESERVED', 'SOLD', 'HIDDEN'], true)) { $where[] = 'status = ?'; $par[] = $status; }
    $w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    try {
        $qc = $pdo->prepare('SELECT COUNT(*) c FROM numbers ' . $w);
        $qc->execute($par);
        $total = (int)$qc->fetchColumn();
        $qs = $pdo->prepare('SELECT id, nomor, harga, status, umur_hari, operator, cat_primary, cats, kode_toko FROM numbers ' . $w . ' ORDER BY id DESC LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset);
        $qs->execute($par);
        return [(array)$qs->fetchAll(), $total, $pri];
    } catch (Throwable $e) {
        return [null, 0, $pri];
    }
}
function sp_stock_recent($limit = 10) {
    $pri = sp_stock_primary();
    if ($pri === null) return [];
    $pdo = sp_stock_pdo_for($pri);
    try {
        return (array)$pdo->query('SELECT id, nomor, harga, status FROM numbers ORDER BY id DESC LIMIT ' . (int)$limit)->fetchAll();
    } catch (Throwable $e) { return []; }
}
/* ---------- ekspor CSV stok (tersedia / terjual / semua) ---------- */
function sp_stock_export_csv($what) {
    $pri = sp_stock_primary();
    $rows = [];
    if ($pri !== null) {
        $pdo = sp_stock_pdo_for($pri);
        $w = $what === 'terjual' ? "WHERE status = 'SOLD'" : ($what === 'tersedia' ? "WHERE status = 'AVAILABLE'" : '');
        $rows = (array)$pdo->query('SELECT nomor, harga, status, operator, cat_primary FROM numbers ' . $w . ' ORDER BY nomor')->fetchAll();
    } else {
        foreach (($GLOBALS['INDEX'] ?? []) as $x) {
            if ($what === 'terjual' && $x['s'] !== 'SOLD') continue;
            if ($what === 'tersedia' && $x['s'] !== 'AVAILABLE') continue;
            $rows[] = ['nomor' => $x['n'], 'harga' => $x['p'], 'status' => $x['s'], 'operator' => $x['op'] ?? '', 'cat_primary' => ''];
        }
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="stok-' . preg_replace('/[^a-z]/', '', $what) . '-' . date('Ymd-Hi') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['nomor', 'harga_sumber', 'status', 'operator', 'kategori']);
    foreach ($rows as $r) fputcsv($out, [$r['nomor'], (int)$r['harga'], $r['status'], $r['operator'], $r['cat_primary']]);
    fclose($out);
    exit;
}
