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
    /* v12.0.0 MESIN OPS: nomor jadi SOLD → otomatis masuk pembukuan keuangan
       (sp_transaksi, dedup per nomor). Kegagalan keuangan tidak menggagalkan
       perubahan stok — semua dalam try/catch di dalam hook. */
    if ($status === 'SOLD' && $total > 0) sp_stock_on_sold($nomors);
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

/* ============================================================
   v11.6.0 "DATABASE" — penjelajah & pengelola SELURUH database
   di dalam CMS (/cms/database): filter multi-dimensi atas 177
   ribu nomor, sunting per baris, aksi massal atas hasil filter,
   ekspor CSV terfilter, riwayat perubahan (audit JSONL), dan
   info tabel. Aturan tidak berubah:
   - query dialek-netral SQLite/MySQL, prepared statement penuh
   - whitelist kolom sunting & whitelist sortir
   - aksi massal berbatas aman (default 20.000 nomor/run)
   - penulisan selalu ke SEMUA store yang bisa ditulis
   ============================================================ */

/* ---------- filter penjelajah: normalisasi dari GET/POST ---------- */
function sp_db_filters_from(array $g) {
    $f = [];
    $f['q']    = preg_replace('/\D/', '', substr((string)($g['q'] ?? ''), 0, 16));
    $f['op']   = trim((string)($g['op'] ?? ''));
    $f['cat']  = trim((string)($g['cat'] ?? ''));
    $st = strtoupper(trim((string)($g['st'] ?? '')));
    $f['st']   = in_array($st, ['AVAILABLE', 'RESERVED', 'SOLD', 'HIDDEN'], true) ? $st : '';
    $f['pmin'] = max(0, (int)($g['pmin'] ?? 0));
    $f['pmax'] = max(0, (int)($g['pmax'] ?? 0));
    $f['kd']   = trim((string)($g['kd'] ?? ''));
    $so = (string)($g['sort'] ?? 'baru');
    $f['sort'] = in_array($so, ['baru', 'lama', 'nomor', 'mahal', 'murah'], true) ? $so : 'baru';
    return $f;
}
/* WHERE + parameter terikat — SATU-satunya pembangun filter (anti SQL
   injection: semua nilai lewat placeholder; q dipaksa murni digit sehingga
   tidak bisa membawa wildcard LIKE) */
function sp_db_where(array $f, array &$par) {
    $w = [];
    if ($f['q'] !== '')   { $w[] = 'nomor LIKE ?';  $par[] = '%' . $f['q'] . '%'; }
    if ($f['op'] !== '')  { $w[] = 'operator = ?';  $par[] = $f['op']; }
    if ($f['cat'] !== '') { $w[] = 'cat_primary = ?'; $par[] = $f['cat']; }
    if ($f['st'] !== '')  { $w[] = 'status = ?';   $par[] = $f['st']; }
    if ($f['pmin'] > 0)   { $w[] = 'harga >= ?';   $par[] = $f['pmin']; }
    if ($f['pmax'] > 0)   { $w[] = 'harga <= ?';   $par[] = $f['pmax']; }
    if ($f['kd'] !== '' && in_array($f['kd'], (array)($GLOBALS['CFG']['store_codes'] ?? []), true)) { $w[] = 'kode_toko = ?'; $par[] = $f['kd']; }
    return $w ? ('WHERE ' . implode(' AND ', $w)) : '';
}
function sp_db_order($sort) {
    switch ($sort) {
        case 'lama':  return 'ORDER BY id ASC';
        case 'nomor': return 'ORDER BY nomor ASC';
        case 'mahal': return 'ORDER BY harga DESC, id DESC';
        case 'murah': return 'ORDER BY harga ASC, id ASC';
        default:      return 'ORDER BY id DESC';
    }
}
function sp_db_primary_pdo_or_null() {
    $p = sp_stock_primary();
    return $p === null ? null : sp_stock_pdo_for($p);
}
/* jumlah hasil filter: [total, primary] */
function sp_db_count(array $f) {
    $pdo = sp_db_primary_pdo_or_null();
    if ($pdo === null) return [0, null];
    $par = [];
    $w = sp_db_where($f, $par);
    try {
        $q = $pdo->prepare('SELECT COUNT(*) c FROM numbers ' . $w);
        $q->execute($par);
        return [(int)$q->fetchColumn(), sp_stock_primary()];
    } catch (Throwable $e) { return [0, sp_stock_primary()]; }
}
/* pencarian halaman: [rows, total, primary] */
function sp_db_search(array $f, $limit = 50, $offset = 0) {
    $pdo = sp_db_primary_pdo_or_null();
    if ($pdo === null) return [[], 0, null];
    $par = [];
    $w = sp_db_where($f, $par);
    try {
        $qc = $pdo->prepare('SELECT COUNT(*) c FROM numbers ' . $w);
        $qc->execute($par);
        $total = (int)$qc->fetchColumn();
        $qs = $pdo->prepare('SELECT id, nomor, harga, status, umur_hari, operator, cat_primary, cats, kode_toko FROM numbers '
            . $w . ' ' . sp_db_order($f['sort']) . ' LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset);
        $qs->execute($par);
        return [(array)$qs->fetchAll(), $total, sp_stock_primary()];
    } catch (Throwable $e) { return [[], 0, sp_stock_primary()]; }
}
/* satu baris lengkap untuk editor */
function sp_db_row($id) {
    $pdo = sp_db_primary_pdo_or_null();
    if ($pdo === null || $id <= 0) return null;
    try {
        $q = $pdo->prepare('SELECT * FROM numbers WHERE id = ?');
        $q->execute([(int)$id]);
        $r = $q->fetch();
        return $r === false ? null : $r;
    } catch (Throwable $e) { return null; }
}
/* simpan suntingan satu nomor — whitelist kolom, tulis ke SEMUA store */
function sp_db_save($id, array $fields) {
    $allowed = [];
    if (isset($fields['status']) && in_array($fields['status'], ['AVAILABLE', 'RESERVED', 'SOLD', 'HIDDEN'], true)) $allowed['status'] = (string)$fields['status'];
    if (isset($fields['harga']) && $fields['harga'] >= 0) $allowed['harga'] = (float)$fields['harga'];
    if (isset($fields['operator'])) $allowed['operator'] = mb_substr(trim((string)$fields['operator']), 0, 16);
    if (isset($fields['cat_primary'])) $allowed['cat_primary'] = mb_substr(trim((string)$fields['cat_primary']), 0, 24);
    if (isset($fields['kode_toko'])) $allowed['kode_toko'] = mb_substr(trim((string)$fields['kode_toko']), 0, 12);
    if (isset($fields['umur_hari']) && $fields['umur_hari'] >= 0) $allowed['umur_hari'] = (int)$fields['umur_hari'];
    if ($id <= 0 || !$allowed) return [false, 'Tidak ada perubahan yang valid.', [], 0];
    $set = implode(', ', array_map(function ($c) { return $c . ' = ?'; }, array_keys($allowed)));
    $vals = array_values($allowed);
    $reports = []; $total = 0;
    foreach (['sqlite', 'mysql'] as $store) {
        if ($store === 'sqlite' && !sp_stock_sqlite_ok()) { $reports[] = sp_stock_store_report('sqlite', 0, 'SQLite v9 tidak tersedia'); continue; }
        if ($store === 'mysql') { [$mok, $mwhy] = sp_stock_mysql_ok(); if (!$mok) { $reports[] = sp_stock_store_report('mysql', 0, $mwhy); continue; } }
        $pdo = sp_stock_pdo_for($store);
        try {
            $pdo->beginTransaction();
            $q = $pdo->prepare('UPDATE numbers SET ' . $set . ' WHERE id = ?');
            $q->execute(array_merge($vals, [(int)$id]));
            $aff = $q->rowCount();
            $pdo->commit();
            $reports[] = sp_stock_store_report($store, $aff);
            $total += $aff;
        } catch (Throwable $e) {
            @$pdo->rollBack();
            $reports[] = sp_stock_store_report($store, 0, $e->getMessage());
        }
    }
    $ok = (bool)array_filter($reports, function ($r) { return $r['ok'] && $r['affected'] > 0; });
    sp_stock_log('db-sunset id ' . (int)$id . ': ' . implode(',', array_keys($allowed)));
    /* v12.0.0 MESIN OPS: suntingan yang menjadikan nomor SOLD → pembukuan otomatis */
    if ($ok && (($allowed['status'] ?? '') === 'SOLD')) {
        $rowS = sp_db_row($id);
        if ($rowS) sp_stock_on_sold([(string)$rowS['nomor']]);
    }
    return [$ok, '', $reports, $total];
}
/* hitung ulang kolom pola satu nomor dengan engine aplikasi sendiri */
function sp_db_repattern($id) {
    $row = sp_db_row($id);
    if (!$row) return [false, 'Nomor tidak ditemukan.', [], 0];
    $pat = sp_stock_pattern((string)$row['nomor']);
    $reports = []; $total = 0;
    foreach (['sqlite', 'mysql'] as $store) {
        if ($store === 'sqlite' && !sp_stock_sqlite_ok()) { $reports[] = sp_stock_store_report('sqlite', 0, 'SQLite v9 tidak tersedia'); continue; }
        if ($store === 'mysql') { [$mok, $mwhy] = sp_stock_mysql_ok(); if (!$mok) { $reports[] = sp_stock_store_report('mysql', 0, $mwhy); continue; } }
        $pdo = sp_stock_pdo_for($store);
        try {
            $pdo->beginTransaction();
            $q = $pdo->prepare('UPDATE numbers SET operator = ?, cat_primary = ?, cats = ?, run_d = ?, run_len = ?, serial_len = ?, ekor = ?, kode_toko = ? WHERE id = ?');
            $q->execute(array_merge(array_values($pat), [(int)$id]));
            $aff = $q->rowCount();
            $pdo->commit();
            $reports[] = sp_stock_store_report($store, $aff);
            $total += $aff;
        } catch (Throwable $e) {
            @$pdo->rollBack();
            $reports[] = sp_stock_store_report($store, 0, $e->getMessage());
        }
    }
    $ok = (bool)array_filter($reports, function ($r) { return $r['ok'] && $r['affected'] > 0; });
    sp_stock_log('db-repattern id ' . (int)$id . ' (' . (string)$row['nomor'] . ')');
    return [$ok, '', $reports, $total];
}
/* aksi massal atas HASIL FILTER — mode: status | harga_set | harga_pct | delete */
function sp_db_bulk(array $f, $mode, $value, $max = 20000) {
    [$total, $pri] = sp_db_count($f);
    if ($pri === null) return [false, 'Store database tidak aktif — pengubahan dimatikan (mode CSV hanya-baca).', [], 0];
    if ($total === 0)  return [false, 'Filter tidak cocok dengan nomor mana pun — tidak ada yang perlu diubah.', [], 0];
    if ($total > $max) return [false, 'Filter mencakup ' . number_format((int)$total, 0, ',', '.') . ' nomor — melebihi batas aman ' . number_format((int)$max, 0, ',', '.') . ' per aksi. Perkecil filter (batasi kategori/operator/rentang harga) lalu jalankan bertahap.', [], 0];
    $par = [];
    $w = sp_db_where($f, $par);
    $reports = []; $total2 = 0;
    if ($mode === 'status') {
        if (!in_array($value, ['AVAILABLE', 'RESERVED', 'SOLD', 'HIDDEN'], true)) return [false, 'Status massal tidak sah.', [], 0];
        /* kumpulkan nomor hasil filter dari primary lalu pakai mesin set_status
           (punya laporan per store + chunk + transaksi) */
        $pdo = sp_stock_pdo_for($pri);
        $q = $pdo->prepare('SELECT nomor FROM numbers ' . $w . ' LIMIT ' . (int)$max);
        $q->execute($par);
        $nomors = array_map(function ($r) { return (string)$r['nomor']; }, (array)$q->fetchAll());
        return sp_stock_set_status($nomors, (string)$value);
    }
    foreach (['sqlite', 'mysql'] as $store) {
        if ($store === 'sqlite' && !sp_stock_sqlite_ok()) { $reports[] = sp_stock_store_report('sqlite', 0, 'SQLite v9 tidak tersedia'); continue; }
        if ($store === 'mysql') { [$mok, $mwhy] = sp_stock_mysql_ok(); if (!$mok) { $reports[] = sp_stock_store_report('mysql', 0, $mwhy); continue; } }
        $pdo = sp_stock_pdo_for($store);
        try {
            $pdo->beginTransaction();
            if ($mode === 'harga_set') {
                $q = $pdo->prepare('UPDATE numbers SET harga = ? ' . $w);
                $q->execute(array_merge([max(0, (float)$value)], $par));
            } elseif ($mode === 'harga_pct') {
                $pct = (float)$value;
                if ($pct < -95 || $pct > 300) throw new Throwable('Persentase di luar batas (-95 s.d. 300).');
                $q = $pdo->prepare('UPDATE numbers SET harga = ROUND(harga * (1.0 + ? / 100.0)) ' . $w);
                $q->execute(array_merge([$pct], $par));
            } elseif ($mode === 'delete') {
                $q = $pdo->prepare('DELETE FROM numbers ' . $w);
                $q->execute($par);
            } else {
                $pdo->rollBack();
                return [false, 'Mode aksi massal tidak dikenal.', [], 0];
            }
            $aff = $q->rowCount();
            $pdo->commit();
            $reports[] = sp_stock_store_report($store, $aff);
            $total2 += $aff;
        } catch (Throwable $e) {
            @$pdo->rollBack();
            $reports[] = sp_stock_store_report($store, 0, $e->getMessage());
        }
    }
    $ok = (bool)array_filter($reports, function ($r) { return $r['ok'] && $r['affected'] > 0; });
    sp_stock_log('db-massal ' . $mode . ' (' . $total2 . ' nomor, filter: ' . substr(json_encode($f), 0, 120) . ')');
    return [$ok, '', $reports, $total2];
}
/* ekspor CSV hasil filter (stream lalu exit) */
function sp_db_export(array $f) {
    $pdo = sp_db_primary_pdo_or_null();
    $rows = [];
    if ($pdo !== null) {
        $par = [];
        $w = sp_db_where($f, $par);
        $q = $pdo->prepare('SELECT nomor, harga, status, operator, cat_primary, kode_toko FROM numbers ' . $w . ' ORDER BY nomor ASC LIMIT 200000');
        $q->execute($par);
        $rows = (array)$q->fetchAll();
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="database-filter-' . date('Ymd-Hi') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['nomor', 'harga', 'status', 'operator', 'kategori', 'kode_toko']);
    foreach ($rows as $r) fputcsv($out, [$r['nomor'], (int)$r['harga'], $r['status'], $r['operator'], $r['cat_primary'], $r['kode_toko']]);
    fclose($out);
    sp_db_audit('ekspor-csv', count($rows) . ' baris');
    exit;
}
/* daftar nilai unik kolom (whitelist) untuk dropdown filter: [[v, c], ...] */
function sp_db_distinct($col) {
    if (!in_array($col, ['operator', 'kode_toko'], true)) return [];
    $pdo = sp_db_primary_pdo_or_null();
    if ($pdo === null) return [];
    try {
        return (array)$pdo->query('SELECT ' . $col . ' v, COUNT(*) c FROM numbers WHERE ' . $col . " != '' GROUP BY " . $col . ' ORDER BY c DESC LIMIT 40')->fetchAll();
    } catch (Throwable $e) { return []; }
}
/* statistik lanjutan tab Info: operator, kategori, sebaran harga */
function sp_db_stats_ext() {
    $pdo = sp_db_primary_pdo_or_null();
    if ($pdo === null) return null;
    $out = [];
    try {
        $out['operators'] = (array)$pdo->query("SELECT operator v, COUNT(*) c, SUM(CASE WHEN status = 'AVAILABLE' THEN 1 ELSE 0 END) a FROM numbers WHERE operator != '' GROUP BY operator ORDER BY c DESC LIMIT 12")->fetchAll();
        $out['cats'] = (array)$pdo->query("SELECT cat_primary v, COUNT(*) c, SUM(CASE WHEN status = 'AVAILABLE' THEN 1 ELSE 0 END) a FROM numbers WHERE cat_primary != '' GROUP BY cat_primary ORDER BY c DESC LIMIT 12")->fetchAll();
        $out['harga'] = (array)$pdo->query("SELECT CASE WHEN harga <= 0 THEN 'Tanpa harga' WHEN harga < 250000 THEN '< 250 rb' WHEN harga < 500000 THEN '250–500 rb' WHEN harga < 1000000 THEN '500 rb – 1 jt' WHEN harga < 3000000 THEN '1 – 3 jt' ELSE '≥ 3 jt' END b, COUNT(*) c FROM numbers GROUP BY b ORDER BY c DESC")->fetchAll();
        $q = $pdo->query('SELECT COUNT(*) c FROM numbers WHERE umur_hari <= 7');
        $out['baru7'] = (int)$q->fetchColumn();
    } catch (Throwable $e) { return null; }
    return $out;
}
/* ---------- riwayat perubahan database (audit JSONL) ----------
   Berkas: data/tmp/db-audit.jsonl — satu baris JSON per aksi,
   tanpa data pribadi; ikut dibersihkan pembersih cache mingguan. */
function sp_db_audit($action, $detail) {
    $dir = SP_BASE_DIR . '/data/tmp';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $line = json_encode(['t' => date('Y-m-d H:i'), 'a' => (string)$action, 'd' => (string)$detail], JSON_UNESCAPED_UNICODE);
    if ($line) @file_put_contents($dir . '/db-audit.jsonl', $line . "\n", FILE_APPEND);
}
function sp_db_log_tail($n = 60) {
    $f = SP_BASE_DIR . '/data/tmp/db-audit.jsonl';
    if (!is_file($f)) return [];
    $lines = @file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    return array_slice(array_reverse($lines), 0, (int)$n);
}

/* ============================================================
   v12.0.0 "MESIN OPS" — jembatan stok → keuangan
   Setiap nomor yang berstatus SOLD (alat mingguan, sunting per baris
   penjelajah database, aksi massal status) otomatis masuk pembukuan
   (tabel sp_transaksi) dengan harga jual etalase (mesin markup),
   dedup per nomor. Aman: hanya baca dari store aktif; kegagalan
   keuangan tidak pernah menggagalkan perubahan stok.
   ============================================================ */
function sp_stock_on_sold(array $nomors) {
    if (!function_exists('sp_fin_record_sale')) {
        $f = SP_BASE_DIR . '/includes/sp_finance.php';
        if (is_file($f)) require_once $f;
        if (!function_exists('sp_fin_record_sale')) return 0;
    }
    $nomors = array_values(array_unique(array_filter(array_map(function ($n) { return preg_replace('/\D/', '', (string)$n); }, $nomors))));
    if (!$nomors) return 0;
    $pri = sp_stock_primary();
    if ($pri === null) return 0;
    $pdo = sp_stock_pdo_for($pri);
    $rows = [];
    try {
        foreach (sp_stock_chunks($nomors) as $ch) {
            $q = $pdo->prepare('SELECT nomor, harga, status, operator, cat_primary, cats, kode_toko FROM numbers WHERE nomor IN (' . implode(',', array_fill(0, count($ch), '?')) . ')');
            $q->execute($ch);
            foreach ((array)$q->fetchAll() as $r) $rows[] = $r;
        }
    } catch (Throwable $e) { sp_stock_log('on-sold fetch: ' . $e->getMessage()); return 0; }
    return function_exists('sp_fin_record_sales') ? sp_fin_record_sales($rows) : 0;
}
