<?php
/* ============================================================
   SEMESTA PERDANA — v12.0.0 "MESIN OPS"
   includes/sp_finance.php — MESIN KEUANGAN (laporan harian & bulanan,
   dari hulu ke hilir) untuk CMS Perdana (/cms/keuangan).

   Hulu  = sumber data: nomor ditandai TERJUAL dari tab Database/Stok
           (OTOMATIS masuk transaksi) + input manual penjualan & biaya.
   Hilir = laporan: dashboard, harian, bulanan (per hari, per operator,
           per toko, per metode), laba (harga jual - modal - biaya),
           dan ekspor CSV pembukuan.

   Aturan yang tidak berubah dari aplikasi:
   - Penulisan selalu ke SEMUA store yang bisa ditulis (SQLite + MySQL)
     lewat prepared statement + transaksi + chunk ≤500.
   - Query dialek-netral: upsert = SELECT id dulu, lalu INSERT/UPDATE.
   - Tabel dibuat otomatis saat pertama dipakai (CREATE TABLE IF NOT
     EXISTS — dua dialek, dua kalimat DDL) sehingga pasang baru pun
     langsung jalan tanpa impor apa pun.
   - Gagal keuangan TIDAK PERNAH menggagalkan penulisan stok — semua
     fungsi hook ditangani try/catch + audit.
   ============================================================ */

/* v12.0.0a FIX QA: bergantung pada probe store (sp_stock_*). sp_stock.php
   TIDAK dimuat index.php secara global (hanya per-tab) — tanpa guard ini,
   /cms/keuangan fatal "Call to undefined function sp_stock_sqlite_ok()"
   dan halaman terpotong diam-diam. */
if (!function_exists('sp_stock_primary')) {
    require_once SP_BASE_DIR . '/includes/sp_stock.php';
}

/* ---------- DDL per dialek + koneksi ---------- */
function sp_fin_tables_sqlite() {
    return [
        "CREATE TABLE IF NOT EXISTS sp_transaksi (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tanggal TEXT NOT NULL,
            jenis TEXT NOT NULL DEFAULT 'PENJUALAN',
            nomor TEXT DEFAULT '',
            keterangan TEXT DEFAULT '',
            operator TEXT DEFAULT '',
            kategori TEXT DEFAULT '',
            kode_toko TEXT DEFAULT '',
            metode TEXT DEFAULT 'Transfer',
            harga INTEGER NOT NULL DEFAULT 0,
            harga_sumber INTEGER NOT NULL DEFAULT 0,
            modal INTEGER NOT NULL DEFAULT 0,
            sumber TEXT DEFAULT 'manual',
            dibuat TEXT DEFAULT ''
        )",
        "CREATE INDEX IF NOT EXISTS ix_fin_tgl ON sp_transaksi(tanggal)",
        "CREATE INDEX IF NOT EXISTS ix_fin_nomor ON sp_transaksi(nomor)",
    ];
}
function sp_fin_tables_mysql() {
    return [
        "CREATE TABLE IF NOT EXISTS sp_transaksi (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tanggal VARCHAR(10) NOT NULL,
            jenis VARCHAR(16) NOT NULL DEFAULT 'PENJUALAN',
            nomor VARCHAR(16) DEFAULT '',
            keterangan VARCHAR(160) DEFAULT '',
            operator VARCHAR(16) DEFAULT '',
            kategori VARCHAR(24) DEFAULT '',
            kode_toko VARCHAR(12) DEFAULT '',
            metode VARCHAR(16) DEFAULT 'Transfer',
            harga INT NOT NULL DEFAULT 0,
            harga_sumber INT NOT NULL DEFAULT 0,
            modal INT NOT NULL DEFAULT 0,
            sumber VARCHAR(12) DEFAULT 'manual',
            dibuat VARCHAR(16) DEFAULT ''
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        "CREATE INDEX ix_fin_tgl ON sp_transaksi(tanggal)",
        "CREATE INDEX ix_fin_nomor ON sp_transaksi(nomor)",
    ];
}
/* pastikan tabel ada di store tsb; statis per store agar DDL 1x/request */
function sp_fin_ensure($store) {
    static $done = [];
    if (isset($done[$store])) return true;
    $ddl = $store === 'mysql' ? sp_fin_tables_mysql() : sp_fin_tables_sqlite();
    try {
        foreach ($ddl as $sql) {
            try { $pdo = sp_stock_pdo_for($store); $pdo->exec($sql); }
            catch (Throwable $e) {
                /* MySQL: indeks sudah ada = bukan masalah */
                if ($store === 'mysql' && strpos($e->getMessage(), 'Duplicate key name') !== false) continue;
                throw $e;
            }
        }
        $done[$store] = true;
        return true;
    } catch (Throwable $e) {
        sp_fin_log('DDL ' . $store . ' gagal: ' . $e->getMessage());
        return false;
    }
}
/* daftar store yang siap ditulis untuk keuangan: [store => pdo] */
function sp_fin_stores() {
    $out = [];
    foreach (['sqlite', 'mysql'] as $store) {
        if ($store === 'sqlite' && !sp_stock_sqlite_ok()) continue;
        if ($store === 'mysql') { [$mok] = sp_stock_mysql_ok(); if (!$mok) continue; }
        if (sp_fin_ensure($store)) $out[$store] = sp_stock_pdo_for($store);
    }
    return $out;
}
function sp_fin_log($m) { if (function_exists('sp_log_error')) sp_log_error('keuangan: ' . $m); }
function sp_fin_audit($action, $detail) {
    $dir = SP_BASE_DIR . '/data/tmp';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $line = json_encode(['t' => date('Y-m-d H:i'), 'a' => (string)$action, 'd' => (string)$detail], JSON_UNESCAPED_UNICODE);
    if ($line) @file_put_contents($dir . '/fin-audit.jsonl', $line . "\n", FILE_APPEND);
}
function sp_fin_log_tail($n = 60) {
    $f = SP_BASE_DIR . '/data/tmp/fin-audit.jsonl';
    if (!is_file($f)) return [];
    $lines = @file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    return array_slice(array_reverse($lines), 0, (int)$n);
}

/* ---------- HULU 1: catat penjualan OTOMATIS dari stok ----------
   Dipanggil mesin stok saat nomor ditandai SOLD (tab Database/Stok).
   Anti-duplikat: satu nomor hanya dicatat sekali (cek nomor yang sudah
   ada sebagai PENJUALAN). Balik [ok, sudahAdaAtauBaru, teks]. */
function sp_fin_record_sale($nomor, $row = null, $metode = 'Transfer') {
    $nomor = preg_replace('/\D/', '', (string)$nomor);
    if ($nomor === '' || strlen($nomor) < 9) return [false, 'nomor tidak sah'];
    $stores = sp_fin_stores();
    if (!$stores) return [false, 'tidak ada store siap'];
    $harga  = 0;
    $hargaSrc = 0;
    $op = ''; $cat = ''; $kd = '';
    if (is_array($row)) {
        $hargaSrc = max(0, (int)$row['harga']);
        $cats = (string)$row['cats'] === '' ? [] : explode('|', (string)$row['cats']);
        $harga = function_exists('sp_display_price') ? (int)sp_display_price(['p' => (float)$row['harga'], 'cats' => $cats]) : $hargaSrc;
        $op = (string)$row['operator']; $cat = (string)$row['cat_primary']; $kd = (string)$row['kode_toko'];
    }
    $ok = false; $dup = false;
    foreach ($stores as $pdo) {
        try {
            $q = $pdo->prepare("SELECT id FROM sp_transaksi WHERE jenis = 'PENJUALAN' AND nomor = ? LIMIT 1");
            $q->execute([$nomor]);
            if ($q->fetch()) { $dup = true; continue; }
            $q = $pdo->prepare('INSERT INTO sp_transaksi (tanggal, jenis, nomor, keterangan, operator, kategori, kode_toko, metode, harga, harga_sumber, modal, sumber, dibuat)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)');
            $q->execute([date('Y-m-d'), 'PENJUALAN', $nomor, 'Terjual (otomatis dari stok)', $op, $cat, $kd,
                         mb_substr($metode, 0, 16), $harga, $hargaSrc, 'stok', date('Y-m-d H:i')]);
            $ok = true;
        } catch (Throwable $e) { sp_fin_log('record_sale ' . $nomor . ': ' . $e->getMessage()); }
    }
    if ($ok) sp_fin_audit('penjualan otomatis', $nomor . ' → Rp' . number_format($harga, 0, ',', '.'));
    return [$ok || $dup, $dup ? 'sudah tercatat' : ($ok ? 'tercatat' : 'gagal')];
}

/* versi BATCH untuk aksi massal (ribuan nomor sekaligus) — transaksi per
   chunk ≤500 baris, dedup satu query per chunk. Balik jumlah tercatat. */
function sp_fin_record_sales(array $rows) {
    $stores = sp_fin_stores();
    if (!$stores || !$rows) return 0;
    $n = 0;
    foreach ($stores as $pdo) {
        $c = 0;
        try {
            $pdo->beginTransaction();
            foreach (array_chunk($rows, 500) as $ch) {
                $qDup = $pdo->prepare("SELECT nomor FROM sp_transaksi WHERE jenis = 'PENJUALAN' AND nomor IN (" . implode(',', array_fill(0, count($ch), '?')) . ")");
                $qDup->execute(array_map(function ($r) { return (string)$r['nomor']; }, $ch));
                $sudah = [];
                foreach ((array)$qDup->fetchAll() as $x) $sudah[(string)$x['nomor']] = 1;
                $qIns = $pdo->prepare('INSERT INTO sp_transaksi (tanggal, jenis, nomor, keterangan, operator, kategori, kode_toko, metode, harga, harga_sumber, modal, sumber, dibuat)
                                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)');
                foreach ($ch as $r) {
                    if (isset($sudah[(string)$r['nomor']])) continue;
                    $cats = (string)$r['cats'] === '' ? [] : explode('|', (string)$r['cats']);
                    $harga = function_exists('sp_display_price') ? (int)sp_display_price(['p' => (float)$r['harga'], 'cats' => $cats]) : (int)$r['harga'];
                    $qIns->execute([date('Y-m-d'), 'PENJUALAN', (string)$r['nomor'], 'Terjual (otomatis dari stok)',
                                    (string)$r['operator'], (string)$r['cat_primary'], (string)$r['kode_toko'],
                                    'Transfer', $harga, (int)$r['harga'], 'stok', date('Y-m-d H:i')]);
                    $c++;
                }
            }
            $pdo->commit();
            $n += $c;
        } catch (Throwable $e) {
            @$pdo->rollBack();
            sp_fin_log('batch: ' . $e->getMessage());
        }
    }
    if ($n) sp_fin_audit('penjualan massal otomatis', $n . ' nomor tercatat');
    return $n;
}

/* ---------- HULU 2: input manual (penjualan / biaya) ----------
   $t = [tanggal, jenis, nomor, keterangan, operator, kode_toko, metode, harga, modal] */
function sp_fin_add(array $t) {
    $jenis = strtoupper(trim((string)($t['jenis'] ?? 'PENJUALAN')));
    if (!in_array($jenis, ['PENJUALAN', 'BIAYA'], true)) return [false, 'Jenis harus PENJUALAN atau BIAYA.'];
    $tgl = (string)($t['tanggal'] ?? date('Y-m-d'));
    /* v14.0.0 FIX BUG LATEN: regex polos menerima 2026-13-40 — wajib tanggal kalender nyata */
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl) || !checkdate((int)substr($tgl, 5, 2), (int)substr($tgl, 8, 2), (int)substr($tgl, 0, 4))) return [false, 'Tanggal tidak sah (YYYY-MM-DD).'];
    $harga = max(0, (int)($t['harga'] ?? 0));
    if ($harga <= 0) return [false, 'Nominal harus lebih dari 0.'];
    $nomor = preg_replace('/\D/', '', (string)($t['nomor'] ?? ''));
    if ($nomor !== '' && (strlen($nomor) < 9 || strlen($nomor) > 13)) return [false, 'Nomor 9–13 digit (kosongkan bila bukan nomor ponsel).'];
    $metode = ['Transfer', 'QRIS', 'Tunai', 'E-Wallet', 'Marketplace'][(int)array_search((string)($t['metode'] ?? 'Transfer'), ['Transfer', 'QRIS', 'Tunai', 'E-Wallet', 'Marketplace'], true) ?: 0];
    $stores = sp_fin_stores();
    if (!$stores) return [false, 'Tidak ada store siap (SQLite/MySQL mati).'];
    $ket = mb_substr(trim((string)($t['keterangan'] ?? '')), 0, 160);
    $op = mb_substr(trim((string)($t['operator'] ?? '')), 0, 16);
    $kd = mb_substr(trim((string)($t['kode_toko'] ?? '')), 0, 12);
    $modal = $jenis === 'PENJUALAN' ? max(0, (int)($t['modal'] ?? 0)) : 0;
    $ok = false;
    foreach ($stores as $pdo) {
        try {
            $q = $pdo->prepare('INSERT INTO sp_transaksi (tanggal, jenis, nomor, keterangan, operator, kategori, kode_toko, metode, harga, harga_sumber, modal, sumber, dibuat)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $q->execute([$tgl, $jenis, $nomor, $ket, $op, '', $kd, $metode, $harga, $harga, $modal, 'manual', date('Y-m-d H:i')]);
            $ok = true;
        } catch (Throwable $e) { sp_fin_log('add: ' . $e->getMessage()); }
    }
    if ($ok) sp_fin_audit($jenis . ' manual', $tgl . ' · Rp' . number_format($harga, 0, ',', '.') . ($nomor !== '' ? ' · ' . $nomor : ''));
    return [$ok, $ok ? 'Tersimpan ke ' . count($stores) . ' store.' : 'Semua store gagal.'];
}
function sp_fin_delete($id) {
    $id = (int)$id;
    if ($id <= 0) return [false, 'ID tidak sah.'];
    $stores = sp_fin_stores(); $ok = false;
    foreach ($stores as $pdo) {
        try { $q = $pdo->prepare('DELETE FROM sp_transaksi WHERE id = ?'); $q->execute([$id]); if ($q->rowCount()) $ok = true; }
        catch (Throwable $e) { sp_fin_log('delete: ' . $e->getMessage()); }
    }
    if ($ok) sp_fin_audit('hapus transaksi', '#' . $id);
    return [$ok, $ok ? 'Transaksi #' . $id . ' dihapus.' : 'Tidak ada yang terhapus.'];
}

/* v16: satu baris transaksi utk kuitansi — null bila tidak ada */
function sp_fin_row($id) {
    $id = (int)$id; if ($id <= 0) return null;
    $pri = sp_stock_primary(); if ($pri === null || !sp_fin_ensure($pri)) return null;
    try {
        $q = sp_stock_pdo_for($pri)->prepare('SELECT * FROM sp_transaksi WHERE id = ?');
        $q->execute([$id]);
        $r = $q->fetch();
        return $r ? (array)$r : null;
    } catch (Throwable $e) { sp_fin_log('row: ' . $e->getMessage()); return null; }
}
function sp_fin_metode_list() { return ['Transfer', 'QRIS', 'Tunai', 'E-Wallet', 'Marketplace']; }

/* ---------- filter daftar ---------- */
function sp_fin_where(array $f, array &$par) {
    $w = [];
    if (!empty($f['d1'])) { $w[] = 'tanggal >= ?'; $par[] = $f['d1']; }
    if (!empty($f['d2'])) { $w[] = 'tanggal <= ?'; $par[] = $f['d2']; }
    if (!empty($f['jenis']) && in_array($f['jenis'], ['PENJUALAN', 'BIAYA'], true)) { $w[] = 'jenis = ?'; $par[] = $f['jenis']; }
    if (!empty($f['metode'])) { $w[] = 'metode = ?'; $par[] = $f['metode']; }
    if (!empty($f['q'])) { $w[] = 'nomor LIKE ?'; $par[] = '%' . preg_replace('/\D/', '', $f['q']) . '%'; }
    return $w ? ('WHERE ' . implode(' AND ', $w)) : '';
}
function sp_fin_filters_from(array $g) {
    $f = [];
    $d1 = (string)($g['d1'] ?? ''); $d2 = (string)($g['d2'] ?? '');
    $f['d1'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $d1) ? $d1 : '';
    $f['d2'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $d2) ? $d2 : '';
    $j = strtoupper(trim((string)($g['jenis'] ?? '')));
    $f['jenis'] = in_array($j, ['PENJUALAN', 'BIAYA'], true) ? $j : '';
    $f['metode'] = trim((string)($g['metode'] ?? ''));
    $f['q'] = preg_replace('/\D/', '', substr((string)($g['q'] ?? ''), 0, 14));
    return $f;
}
function sp_fin_list(array $f, $limit = 50, $offset = 0) {
    $pri = sp_stock_primary();
    if ($pri === null) return [[], 0];
    $pdo = sp_stock_pdo_for($pri);
    if (!sp_fin_ensure($pri)) return [[], 0];
    $par = [];
    $w = sp_fin_where($f, $par);
    try {
        $qc = $pdo->prepare('SELECT COUNT(*) c FROM sp_transaksi ' . $w);
        $qc->execute($par);
        $total = (int)$qc->fetchColumn();
        $qs = $pdo->prepare('SELECT * FROM sp_transaksi ' . $w . ' ORDER BY tanggal DESC, id DESC LIMIT ' . (int)$limit . ' OFFSET ' . (int)$offset);
        $qs->execute($par);
        return [(array)$qs->fetchAll(), $total];
    } catch (Throwable $e) { sp_fin_log('list: ' . $e->getMessage()); return [[], 0]; }
}
/* baris mentah untuk agregasi PHP (laporan) — tanpa LIMIT luar rasional, dibatasi 1 hari/1 bulan */
function sp_fin_rows_range($d1, $d2) {
    $pri = sp_stock_primary();
    if ($pri === null || !sp_fin_ensure($pri)) return [];
    $pdo = sp_stock_pdo_for($pri);
    try {
        $q = $pdo->prepare('SELECT * FROM sp_transaksi WHERE tanggal >= ? AND tanggal <= ? ORDER BY tanggal ASC, id ASC LIMIT 100000');
        $q->execute([$d1, $d2]);
        return (array)$q->fetchAll();
    } catch (Throwable $e) { sp_fin_log('rows: ' . $e->getMessage()); return []; }
}

/* ---------- HILIR: agregasi di PHP (dialek-netral) ---------- */
function sp_fin_aggregate(array $rows) {
    $t = ['unit' => 0, 'penjualan' => 0, 'modal' => 0, 'biaya' => 0,
          'per_op' => [], 'per_metode' => [], 'per_toko' => [], 'per_hari' => []];
    foreach ($rows as $r) {
        $h = (int)$r['harga']; $m = (int)$r['modal'];
        if ((string)$r['jenis'] === 'BIAYA') {
            $t['biaya'] += $h;
            $d = (string)$r['tanggal'];
            $t['per_hari'][$d] = $t['per_hari'][$d] ?? ['unit' => 0, 'penjualan' => 0, 'biaya' => 0, 'laba' => 0];
            $t['per_hari'][$d]['biaya'] += $h;
            continue;
        }
        $t['unit']++; $t['penjualan'] += $h; $t['modal'] += $m;
        $op = (string)$r['operator'] !== '' ? (string)$r['operator'] : 'Lainnya';
        $md = (string)$r['metode'] !== '' ? (string)$r['metode'] : 'Lainnya';
        $kd = (string)$r['kode_toko'] !== '' ? (string)$r['kode_toko'] : 'Langsung';
        $d = (string)$r['tanggal'];
        $t['per_op'][$op] = ($t['per_op'][$op] ?? 0) + $h;
        $t['per_metode'][$md] = ($t['per_metode'][$md] ?? 0) + $h;
        $t['per_toko'][$kd] = ($t['per_toko'][$kd] ?? 0) + $h;
        $t['per_hari'][$d] = $t['per_hari'][$d] ?? ['unit' => 0, 'penjualan' => 0, 'biaya' => 0, 'laba' => 0];
        $t['per_hari'][$d]['unit']++; $t['per_hari'][$d]['penjualan'] += $h;
    }
    $t['laba_bruto'] = $t['penjualan'] - $t['modal'];
    $t['laba_bersih'] = $t['laba_bruto'] - $t['biaya'];
    arsort($t['per_op']); arsort($t['per_metode']); arsort($t['per_toko']);
    ksort($t['per_hari']);
    $t['rata'] = $t['unit'] > 0 ? (int)round($t['penjualan'] / $t['unit']) : 0;
    return $t;
}
function sp_fin_report_harian($tanggal) {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$tanggal)) return null;
    $rows = sp_fin_rows_range($tanggal, $tanggal);
    $agg = sp_fin_aggregate($rows);
    $agg['rows'] = $rows;
    return $agg;
}
/* laporan bulanan + pembanding bulan sebelumnya */
function sp_fin_report_bulanan($bulan) {
    if (!preg_match('/^\d{4}-\d{2}$/', (string)$bulan)) return null;
    $d1 = $bulan . '-01';
    $d2 = date('Y-m-t', strtotime($d1));
    $rows = sp_fin_rows_range($d1, $d2);
    $agg = sp_fin_aggregate($rows);
    /* bulan sebelumnya (pembanding) */
    $prev = date('Y-m', strtotime($d1 . ' -1 month'));
    $agg['bulan'] = $bulan;
    $agg['prev'] = sp_fin_aggregate(sp_fin_rows_range($prev . '-01', date('Y-m-t', strtotime($prev . '-01'))));
    $agg['prev_bulan'] = $prev;
    /* nomor termahal bulan ini */
    $mahal = [];
    foreach ($rows as $r) if ((string)$r['jenis'] === 'PENJUALAN') $mahal[] = $r;
    usort($mahal, function ($a, $b) { return ((int)$b['harga']) - ((int)$a['harga']); });
    $agg['top5'] = array_slice($mahal, 0, 5);
    return $agg;
}
function sp_fin_dashboard() {
    $today = date('Y-m-d');
    $harian = sp_fin_report_harian($today);
    $bulan = date('Y-m');
    $bulanan = sp_fin_report_bulanan($bulan);
    return ['hari' => $harian, 'bulan' => $bulanan];
}
/* ekspor CSV pembukuan (stream + exit) — v12.0.0a: menghormati SEMUA filter
   (tanggal, jenis, metode, nomor) persis daftar di tab Transaksi */
function sp_fin_export_csv(array $f) {
    $pri = sp_stock_primary();
    $rows = [];
    if ($pri !== null && sp_fin_ensure($pri)) {
        $par = [];
        $w = sp_fin_where($f, $par);
        try {
            $q = sp_stock_pdo_for($pri)->prepare('SELECT * FROM sp_transaksi ' . $w . ' ORDER BY tanggal ASC, id ASC LIMIT 100000');
            $q->execute($par);
            $rows = (array)$q->fetchAll();
        } catch (Throwable $e) { sp_fin_log('export: ' . $e->getMessage()); }
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="keuangan-' . date('Ymd-Hi') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['tanggal', 'jenis', 'nomor', 'keterangan', 'operator', 'kode_toko', 'metode', 'harga', 'harga_sumber', 'modal', 'sumber']);
    foreach ($rows as $r) fputcsv($out, [$r['tanggal'], $r['jenis'], $r['nomor'], $r['keterangan'], $r['operator'], $r['kode_toko'], $r['metode'], (int)$r['harga'], (int)$r['harga_sumber'], (int)$r['modal'], $r['sumber']]);
    fclose($out);
    $fl = [];
    foreach (['d1' => $f['d1'] ?? '', 'd2' => $f['d2'] ?? '', 'jenis' => $f['jenis'] ?? '', 'metode' => $f['metode'] ?? '', 'q' => $f['q'] ?? ''] as $fk => $fv) if ((string)$fv !== '') $fl[] = $fk . '=' . $fv;
    sp_fin_audit('ekspor csv', ($fl ? implode(' · ', $fl) : 'semua') . ' · ' . count($rows) . ' baris');
    exit;
}
