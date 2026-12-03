<?php
/**
 * SEMESTA PERDANA — v9.0.0 BUILDER SQLITE PENUH (arsip provenance v9.1.0)
 * Membangun database/numbers.sqlite (skema v9: pola lengkap + kode toko)
 * dari snapshot MySQL-format "test-mysql-schema.sqlite" (177.855 baris).
 *
 * v9.1.0 "SATU CAHAYA": snapshot sumber DIHAPUS dari repo (deduplikasi —
 * dataset kini TUNGGAL: database/numbers.sqlite). Script ini disimpan sebagai
 * ARSIP provenance — bagaimana numbers.sqlite dibangun pada 2026-11-30
 * (paritas builder↔aplikasi terjamin konstruksi). Bila kelak perlu rebuild:
 * letakkan snapshot MySQL-format kembali di database/ ATAU gunakan opsi
 * --src=<file> di bawah.
 *
 * JANTUNG PARITAS: analisis kategori memakai FUNGSI YANG SAMA PERSIS dengan
 * aplikasi (includes/helpers.php::analyze_number) — builder dan aplikasi
 * tidak mungkin beda hasil karena mesinnya satu file.
 *
 * Pemakaian (CLI):  php scripts/sp_build_sqlite_v9.php [--src=<file.sqlite>]
 * Keluaran:         database/numbers.sqlite (atomic rename dari .tmp)
 *                   + tabel meta (version='9', built_at, source, rows)
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit("CLI saja\n"); }
error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('memory_limit', '1G');

define('SP_BASE_DIR', dirname(__DIR__));
$CFG = require SP_BASE_DIR . '/config.php';
require SP_BASE_DIR . '/includes/helpers.php';

/* v9.1.0: sumber dapat dioverride --src=<file> (snapshot lama tidak lagi ikut repo) */
$SRC = SP_BASE_DIR . '/database/test-mysql-schema.sqlite';
foreach ($_SERVER['argv'] ?? [] as $argvi) {
    if (strpos($argvi, '--src=') === 0) $SRC = substr($argvi, 6);
}
$OUT = SP_BASE_DIR . '/database/numbers.sqlite';
$TMP = $OUT . '.tmp';

$t0 = microtime(true);
echo "== SEMESTA PERDANA v9 — builder SQLite penuh ==\n";
echo "sumber : $SRC\n";

if (!is_file($SRC)) { fwrite(STDERR, "FATAL: sumber tidak ada — taruh test-mysql-schema.sqlite di database/\n"); exit(1); }
if (!class_exists('PDO') || !in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    fwrite(STDERR, "FATAL: ekstensi pdo_sqlite tidak tersedia\n"); exit(1);
}

$src = new PDO('sqlite:' . $SRC, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$st = $src->query('SELECT id, nomor, harga, status, umur_hari, operator, run_d, run_len, serial_len, ekor, kode_toko FROM numbers ORDER BY id');

/* bangun keluaran v9 (atomic: .tmp → rename) */
if (is_file($TMP)) @unlink($TMP);
$out = new PDO('sqlite:' . $TMP);
$out->exec('PRAGMA journal_mode = MEMORY');
$out->exec('PRAGMA synchronous = OFF');
$out->exec('CREATE TABLE numbers (
    id INTEGER PRIMARY KEY,
    nomor TEXT NOT NULL,
    harga REAL,
    status TEXT,
    umur_hari INTEGER,
    operator TEXT,
    cat_primary TEXT,
    cats TEXT,
    run_d TEXT,
    run_len INTEGER,
    serial_len INTEGER,
    ekor TEXT,
    kode_toko TEXT
)');
$out->exec('CREATE INDEX idx_nomor ON numbers(nomor)');
$out->exec('CREATE INDEX idx_status ON numbers(status)');
$out->exec('CREATE INDEX idx_primary ON numbers(cat_primary)');
$out->exec('CREATE TABLE meta (k TEXT PRIMARY KEY, v TEXT)');

$ins = $out->prepare('INSERT INTO numbers (id, nomor, harga, status, umur_hari, operator, cat_primary, cats, run_d, run_len, serial_len, ekor, kode_toko)
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
$insM = $out->prepare('INSERT INTO meta (k, v) VALUES (?, ?)');

$catCount = []; $priCount = []; $opMismatch = 0; $ktFill = 0; $n = 0; $statusCount = [];
$out->exec('BEGIN');
while ($r = $st->fetch()) {
    $nomor = preg_replace('/\D/', '', (string)$r['nomor']);
    if ($nomor === '') continue;
    /* v9: kategori dihitung dengan mesin yang SAMA dengan aplikasi */
    $a = analyze_number($nomor);
    $cats = implode('|', $a['cats']);
    $pri  = (string)$a['primary'];
    /* validasi operator: bandingkan sumber vs deteksi awalan aplikasi */
    if (detect_operator($nomor) !== (string)$r['operator']) $opMismatch++;
    $kt = trim((string)$r['kode_toko']);
    if ($kt === '') { $kt = sp_kode_toko($nomor); $ktFill++; }
    foreach ($a['cats'] as $c) $catCount[$c] = ($catCount[$c] ?? 0) + 1;
    $priCount[$pri] = ($priCount[$pri] ?? 0) + 1;
    $s = trim((string)$r['status']); if ($s === '') $s = 'AVAILABLE';
    $statusCount[$s] = ($statusCount[$s] ?? 0) + 1;
    $ins->execute([
        (int)$r['id'], $nomor, (float)$r['harga'], $s, (int)$r['umur_hari'],
        (string)$r['operator'], $pri, $cats, (string)$r['run_d'],
        (int)$r['run_len'], (int)$r['serial_len'], (string)$r['ekor'], $kt,
    ]);
    $n++;
    if ($n % 20000 === 0) { echo "  ... $n baris\n"; }
}
$out->exec('COMMIT');

$insM->execute(['version', '9']);
$insM->execute(['built_at', gmdate('c')]);
$insM->execute(['source', 'database/test-mysql-schema.sqlite']);
$insM->execute(['rows', (string)$n]);
$insM->execute(['engine', 'analyze_number() helpers.php (mesin aplikasi)']);
$out = null;

/* atomic replace */
$old = $OUT . '.old';
if (is_file($OUT)) @rename($OUT, $old);
if (!@rename($TMP, $OUT)) { fwrite(STDERR, "FATAL: rename gagal\n"); exit(1); }
if (is_file($old)) @unlink($old);

$dt = round(microtime(true) - $t0, 1);
echo "\n== SELESAI dalam $dt dtk — $n baris ditulis ke database/numbers.sqlite ==\n";
echo "validasi operator sumber vs deteksi aplikasi: beda = $opMismatch\n";
echo "kode_toko diisi ulang (kosong di sumber): $ktFill\n";
echo "\n-- distribusi status --\n";
arsort($statusCount);
foreach ($statusCount as $k => $v) echo sprintf("  %-12s %s\n", $k, number_format($v, 0, ',', '.'));
echo "\n-- distribusi kategori v9 (multi-keanggotaan) --\n";
arsort($catCount);
foreach ($catCount as $k => $v) echo sprintf("  %-12s %s\n", $k, number_format($v, 0, ',', '.'));
echo "\n-- distribusi kategori utama (primary) --\n";
arsort($priCount);
foreach ($priCount as $k => $v) echo sprintf("  %-12s %s\n", $k === '' ? '(kosong)' : $k, number_format($v, 0, ',', '.'));

/* sanity akhir: buka ulang hasil + uji sampel deterministik */
$chk = new PDO('sqlite:' . $OUT);
$c = $chk->query('SELECT COUNT(*) FROM numbers')->fetchColumn();
$ver = $chk->query("SELECT v FROM meta WHERE k='version'")->fetchColumn();
$samp = $chk->query("SELECT nomor, cat_primary, cats, kode_toko FROM numbers WHERE nomor='081311666616'")->fetch();
echo "\n-- sanity --\n  jumlah baris : " . number_format((int)$c, 0, ',', '.') . "\n  versi meta   : $ver\n";
echo "  sampel 081311666616: " . json_encode($samp, JSON_UNESCAPED_UNICODE) . "\n";
$pal = $chk->query("SELECT COUNT(*) FROM numbers WHERE cats LIKE '%palindrom%'")->fetchColumn();
$hok = $chk->query("SELECT COUNT(*) FROM numbers WHERE cats LIKE '%hoki%'")->fetchColumn();
$oct = $chk->query("SELECT COUNT(*) FROM numbers WHERE cats LIKE '%octa%'")->fetchColumn();
echo "  palindrom=$pal hoki=$hok octa=$oct\n";
if ((int)$c !== $n) { fwrite(STDERR, "FATAL: jumlah tidak konsisten\n"); exit(1); }
echo "\nOK — database/numbers.sqlite v9 siap (sumber aplikasi mode 'auto').\n";
