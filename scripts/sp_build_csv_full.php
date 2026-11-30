<?php
/**
 * SEMESTA PERDANA — builder CSV PENUH (v10.0.0)
 * Ekspor database/numbers.sqlite (skema v9, 13 kolom) menjadi
 * data/numbers-full.csv — JARING PENGAMAN ANTI-BUG-600.
 * Urutan kolom PERSIS sama dengan SELECT rantai v9:
 * id, nomor, harga, status, umur_hari, operator, cat_primary, cats,
 * run_d, run_len, serial_len, ekor, kode_toko
 * Jalankan: php scripts/sp_build_csv_full.php
 */
$base = dirname(__DIR__);
$fSql = $base . '/database/numbers.sqlite';
$fCsv = $base . '/data/numbers-full.csv';

if (!class_exists('PDO') || !in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    fwrite(STDERR, "Ekstensi pdo_sqlite tidak ada.\n"); exit(1);
}
if (!is_file($fSql)) { fwrite(STDERR, "database/numbers.sqlite tidak ada.\n"); exit(1); }

$pdo = new PDO('sqlite:' . $fSql, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$ver = $pdo->query("SELECT v FROM meta WHERE k='version'")->fetchColumn();
if ((string)$ver !== '9') { fwrite(STDERR, "Skema sqlite bukan v9 ($ver).\n"); exit(1); }

$st = $pdo->query('SELECT id, nomor, harga, status, umur_hari, operator, cat_primary, cats, run_d, run_len, serial_len, ekor, kode_toko FROM numbers ORDER BY id');
$out = fopen($fCsv, 'w');
fputcsv($out, ['id','nomor','harga','status','umur_hari','operator','cat_primary','cats','run_d','run_len','serial_len','ekor','kode_toko']);
$n = 0;
while ($r = $st->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($out, [
        $r['id'], $r['nomor'], $r['harga'], $r['status'], $r['umur_hari'],
        $r['operator'], $r['cat_primary'], $r['cats'], $r['run_d'],
        $r['run_len'], $r['serial_len'], $r['ekor'], $r['kode_toko'],
    ]);
    $n++;
}
fclose($out);
echo "CSV penuh ditulis: $fCsv — $n baris — " . round(filesize($fCsv) / 1048576, 1) . " MB\n";
