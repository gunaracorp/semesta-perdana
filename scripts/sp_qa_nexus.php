<?php
/* ============================================================
   SEMESTA PERDANA — QA HARNESS v15.0.0 "KARYAWAN STOK" (CLI)
   Uji mesin analitik & dashboard pada salinan terisolasi:
   scripts/sp_qa_nexus.php — php scripts/sp_qa_nexus.php

   Isolasi: salinan includes/ + config.php + database/numbers.sqlite
   ke folder sementara di luar repo (SP_BASE_DIR diarahkan ke sana)
   → repo TIDAK tersentuh sama sekali (database pristina).

   Waktu dibekukan (fixed timestamp) → semua asersi deterministik.
   Exit code 0 = semua PASS; 1 = ada FAIL.
   ============================================================ */

error_reporting(E_ALL);
ini_set('display_errors', '1');
ini_set('memory_limit', '512M');

$REPO = dirname(__DIR__);
$QA = sys_get_temp_dir() . '/sp-qa-nexus-' . getmypid();

/* ---------- siapkan salinan terisolasi ---------- */
function sp_qa_rr($d) { foreach ((glob($d . '/*') ?: []) as $f) { is_dir($f) ? sp_qa_rr($f) : @unlink($f); } @rmdir($d); }
sp_qa_rr($QA);
@mkdir($QA . '/database', 0775, true);
@mkdir($QA . '/data', 0775, true);
foreach (['includes', 'lang'] as $d) {
    @mkdir($QA . '/' . $d, 0775, true);
    foreach ((glob($REPO . '/' . $d . '/*.php') ?: []) as $f) @copy($f, $QA . '/' . $d . '/' . basename($f));
}
@copy($REPO . '/config.php', $QA . '/config.php');
@copy($REPO . '/database/numbers.sqlite', $QA . '/database/numbers.sqlite');

define('SP_BASE_DIR', $QA);
$GLOBALS['CFG'] = require $QA . '/config.php';
$GLOBALS['CFG']['storage'] = 'sqlite';      /* uji lewat SQLite salinan */
$GLOBALS['CFG']['nexus']['target_bulanan'] = 0; /* target otomatis */

require SP_BASE_DIR . '/includes/helpers.php';
require SP_BASE_DIR . '/includes/sp_stock.php';
require SP_BASE_DIR . '/includes/sp_absensi.php';
require SP_BASE_DIR . '/includes/sp_finance.php';
require SP_BASE_DIR . '/includes/sp_nexus.php';

/* ---------- bekukan waktu: 2026-12-05 10:00 WIB-ish (UTC server) ---------- */
$NOW = strtotime('2026-12-05T10:00:00+07:00');

/* ---------- runner ---------- */
$PASS = 0; $FAIL = 0; $FAILS = [];
function ok($cond, $label) {
    global $PASS, $FAIL, $FAILS;
    if ($cond) { $PASS++; echo "PASS  $label\n"; }
    else { $FAIL++; $FAILS[] = $label; echo "FAIL  $label\n"; }
}
function sama($a, $b, $label) { ok($a === $b, $label . ' (' . var_export($a, true) . ' === ' . var_export($b, true) . ')'); }

echo "== QA NEXUS COMMAND v14.0.0 ==\n";
ok(sp_stock_primary() === 'sqlite', 'store utama = sqlite (salinan)');

/* ---------- 1. KEUANGAN: data deterministik Desember + November ---------- */
/* Desember 2026: 1 Des (2 juta), 3 Des (3 juta), 5 Des 4 juta + biaya 500 rb,
   4 Des TANPA transaksi (menguji streak/flat) */
sama(sp_fin_add(['tanggal' => '2026-12-01', 'jenis' => 'PENJUALAN', 'nomor' => '081200000001', 'keterangan' => 'uji', 'operator' => 'Telkomsel', 'kode_toko' => 'GN', 'metode' => 'Transfer', 'harga' => 2000000, 'modal' => 1500000])[0], true, 'fin_add 1 Des 2jt');
sama(sp_fin_add(['tanggal' => '2026-12-03', 'jenis' => 'PENJUALAN', 'nomor' => '081200000002', 'keterangan' => 'uji', 'operator' => 'XL', 'kode_toko' => '', 'metode' => 'QRIS', 'harga' => 3000000, 'modal' => 2400000])[0], true, 'fin_add 3 Des 3jt');
sama(sp_fin_add(['tanggal' => '2026-12-05', 'jenis' => 'PENJUALAN', 'nomor' => '081200000003', 'keterangan' => 'uji', 'operator' => 'Indosat', 'kode_toko' => 'GN', 'metode' => 'Tunai', 'harga' => 4000000, 'modal' => 3100000])[0], true, 'fin_add 5 Des 4jt');
sama(sp_fin_add(['tanggal' => '2026-12-05', 'jenis' => 'BIAYA', 'nomor' => '', 'keterangan' => 'sewa', 'operator' => '', 'kode_toko' => '', 'metode' => 'Transfer', 'harga' => 500000, 'modal' => 0])[0], true, 'fin_add biaya 500rb');
/* November 2026: total 10 juta (dasar target otomatis 11 juta) */
sama(sp_fin_add(['tanggal' => '2026-11-10', 'jenis' => 'PENJUALAN', 'nomor' => '081200000011', 'keterangan' => 'uji', 'operator' => 'XL', 'kode_toko' => '', 'metode' => 'Transfer', 'harga' => 6000000, 'modal' => 5000000])[0], true, 'fin_add Nov 6jt');
sama(sp_fin_add(['tanggal' => '2026-11-20', 'jenis' => 'PENJUALAN', 'nomor' => '081200000012', 'keterangan' => 'uji', 'operator' => 'XL', 'kode_toko' => '', 'metode' => 'Tunai', 'harga' => 4000000, 'modal' => 3300000])[0], true, 'fin_add Nov 4jt');

/* seri 7 hari: 29 Nov..5 Des → hanya 1 Des (2jt), 3 Des (3jt), 5 Des (4jt) */
$ser = sp_nexus_sales_series(7, $NOW);
sama(count($ser), 7, 'sales_series(7) panjang 7');
$pen = array_column($ser, 'penjualan');
sama($pen, [0, 0, 2000000, 0, 3000000, 0, 4000000], 'sales_series nilai harian eksak (29Nv,30Nv,1Ds,2Ds,3Ds,4Ds,5Ds)');
$lab = array_column($ser, 'laba');
sama($lab[6], 400000, 'laba 5 Des = 4jt - 3.1jt modal - 500rb biaya = 400rb');

/* KPI */
$kpi = sp_nexus_kpi($NOW);
sama($kpi['hari_penjualan'], 4000000, 'KPI penjualan hari ini 4jt');
sama($kpi['hari_laba'], 400000, 'KPI laba hari ini (4jt-3.1jt modal-500rb biaya) = 400rb');
sama($kpi['bulan_penjualan'], 9000000, 'KPI penjualan Des = 9jt');
sama($kpi['bulan_biaya'], 500000, 'KPI biaya Des = 500rb');
sama($kpi['bulan_unit'], 3, 'KPI unit Des = 3');
sama($kpi['prev_penjualan'], 10000000, 'KPI penjualan Nov = 10jt');
sama($kpi['delta_pct'], -10, 'KPI delta Nov→Des = -10%');
sama($kpi['best']['penjualan'], 4000000, 'KPI hari terbaik 4jt');
sama($kpi['best']['tanggal'], '2026-12-05', 'KPI hari terbaik tanggal 5 Des');
sama($kpi['streak_jual'], 0, 'KPI streak = 0 (kemarin 4 Des kosong memutus)');
sama($kpi['rata7'], 3000000, 'KPI rata per-unit 7 hari = 9jt/3 unit');

/* TARGET otomatis: 110% × 10jt = 11jt; tercapai 9jt → 82% */
$tgt = sp_nexus_target($NOW);
ok($tgt !== null, 'target terhitung (ada dasar bulan lalu)');
sama($tgt['target'], 11000000, 'target otomatis = 11jt (110% × 10jt, kelipatan 10rb)');
sama($tgt['tercapai'], 9000000, 'tercapai 9jt');
sama($tgt['pct'], 82, 'progres 82%');
sama($tgt['sisa'], 2000000, 'sisa 2jt');
sama($tgt['per_hari_sisa'], 76924, 'butuh 76.924/hari (sisa 2jt / 26 hari, ceil)');
/* target dipasang: override config */
$GLOBALS['CFG']['nexus']['target_bulanan'] = 5000000;
$tgt2 = sp_nexus_target($NOW);
sama($tgt2['mode'], 'dipasang', 'mode target dipasang');
sama($tgt2['pct'], 180, 'progres 180% vs target 5jt (clamp donat 100 di SVG)');
$GLOBALS['CFG']['nexus']['target_bulanan'] = 0;

/* ---------- 2. ABSENSI + LEADERBOARD + STREAK ---------- */
sama(sp_abs_karyawan_add('Andi Uji', 'Sales', '628111000001', '')[0], true, 'karyawan_add Andi (K001)');
sama(sp_abs_karyawan_add('Budi Uji', 'Kasir', '628111000002', '')[0], true, 'karyawan_add Budi (K002)');
sama(sp_abs_karyawan_add('Citra Uji', 'Sales', '', '')[0], true, 'karyawan_add Citra (K003)');
$kry = sp_abs_karyawan_list(false);
sama(count($kry), 3, '3 karyawan terdaftar');
$idA = (int)$kry[0]['id']; $idB = (int)$kry[1]['id']; $idC = (int)$kry[2]['id'];
/* Andi: hadir 4 hari (1-5 Des kecuali 4) — 2 telat */
sama(sp_abs_mark(['tanggal' => '2026-12-01', 'karyawan_id' => $idA, 'status' => 'HADIR', 'jam_masuk' => '08:10', 'jam_keluar' => '17:00', 'catatan' => ''])[0], true, 'Andi hadir 1 Des (telat 10m)');
sama(sp_abs_mark(['tanggal' => '2026-12-02', 'karyawan_id' => $idA, 'status' => 'HADIR', 'jam_masuk' => '07:55', 'jam_keluar' => '17:00', 'catatan' => ''])[0], true, 'Andi hadir 2 Des');
sama(sp_abs_mark(['tanggal' => '2026-12-03', 'karyawan_id' => $idA, 'status' => 'HADIR', 'jam_masuk' => '08:30', 'jam_keluar' => '17:00', 'catatan' => ''])[0], true, 'Andi hadir 3 Des (telat 30m)');
sama(sp_abs_mark(['tanggal' => '2026-12-05', 'karyawan_id' => $idA, 'status' => 'HADIR', 'jam_masuk' => '07:58', 'jam_keluar' => '17:30', 'catatan' => ''])[0], true, 'Andi hadir 5 Des');
/* Budi: hadir 2 hari + 1 alpha + 1 izin */
sp_abs_mark(['tanggal' => '2026-12-01', 'karyawan_id' => $idB, 'status' => 'HADIR', 'jam_masuk' => '08:00', 'jam_keluar' => '16:00', 'catatan' => '']);
sp_abs_mark(['tanggal' => '2026-12-02', 'karyawan_id' => $idB, 'status' => 'ALPHA', 'jam_masuk' => '', 'jam_keluar' => '', 'catatan' => '']);
sp_abs_mark(['tanggal' => '2026-12-03', 'karyawan_id' => $idB, 'status' => 'IZIN', 'jam_masuk' => '', 'jam_keluar' => '', 'catatan' => '']);
sp_abs_mark(['tanggal' => '2026-12-05', 'karyawan_id' => $idB, 'status' => 'HADIR', 'jam_masuk' => '08:01', 'jam_keluar' => '17:00', 'catatan' => '']);
/* Citra: pulang sebelum masuk → jam pulang dibuang; sakit 1 hari */
sp_abs_mark(['tanggal' => '2026-12-02', 'karyawan_id' => $idC, 'status' => 'HADIR', 'jam_masuk' => '09:00', 'jam_keluar' => '08:00', 'catatan' => 'uji pulang dulu']);
sp_abs_mark(['tanggal' => '2026-12-05', 'karyawan_id' => $idC, 'status' => 'SAKIT', 'jam_masuk' => '', 'jam_keluar' => '', 'catatan' => '']);
$rowC = sp_abs_day('2026-12-02');
foreach ($rowC as $r) if ((int)$r['id'] === $idC) sama((string)$r['jam_keluar'], '', 'pulang-sebelum-masuk dibuang otomatis');
/* telat eksak */
sama(sp_abs_rekap('2026-12')[0]['telat_menit'] >= 40, true, 'Andi telat total ≥40 menit (10+30)');
$lead = sp_nexus_leaderboard('2026-12', $NOW);
sama(count($lead), 3, 'leaderboard 3 baris');
ok($lead[0]['skor'] >= $lead[1]['skor'] && $lead[1]['skor'] >= $lead[2]['skor'], 'leaderboard terurut skor desc');
sama($lead[0]['nama'], 'Andi Uji', 'Andi juara 1');
ok($lead[0]['skor'] > $lead[1]['skor'], 'skor Andi > Budi (alpha & telat menghukum)');
$skA = sp_nexus_streak($idA, $NOW);
sama($skA, 0, 'streak Andi = 0 (4 Des kosong memutus; dihitung dari kemarin)');
/* izin/cuti TIDAK memutus: beri 4 Des IZIN — hitung mundur dari kemarin: 4 Des izin (skip), 3/2/1 Des hadir (+3), 30 Nov kosong (berhenti) */
sp_abs_mark(['tanggal' => '2026-12-04', 'karyawan_id' => $idA, 'status' => 'IZIN', 'jam_masuk' => '', 'jam_keluar' => '', 'catatan' => 'izin resmi']);
sama(sp_nexus_streak($idA, $NOW), 3, 'streak Andi = 3 (izin 4 Des tidak memutus; hadir 3,2,1 Des; 30 Nov kosong berhenti)');
/* matriks heatmap */
$mat = sp_nexus_attendance_matrix('2026-12', 31, $NOW);
ok($mat !== null, 'matriks kehadiran terbentuk');
sama($mat['hari'], array_map(function ($i) { return sprintf('%02d', $i); }, range(1, 5)), 'matriks hari 01-05 (bulan berjalan)');
sama($mat['sel'][$idA]['01'], 'HADIR', 'matriks Andi 01 = HADIR');
sama($mat['sel'][$idB]['02'], 'ALPHA', 'matriks Budi 02 = ALPHA');
sama($mat['per_hari']['05']['HADIR'], 2, 'per hari 5 Des: 2 hadir');
/* data pribadi (nametag) */
$pri = sp_abs_riwayat_pribadi($idA, '2026-12', $NOW);
sama($pri['HADIR'], 4, 'pribadi Andi: 4 hadir');
sama($pri['telat_kali'], 2, 'pribadi Andi: 2 kali telat');
sama($pri['pct'], 80, 'pribadi Andi: kehadiran 80% (4 hadir / 5 hari berjalan)');
$last = sp_abs_hari_terakhir($idA, 7, $NOW);
sama(count($last), 7, 'hari_terakhir 7 baris');
sama($last[6]['status'], 'HADIR', 'hari_terakhir terbaru = 5 Des hadir');
/* penolakan validasi tetap jalan */
sama(sp_abs_mark(['tanggal' => '2026-12-05', 'karyawan_id' => $idA, 'status' => 'JAMBO', 'jam_masuk' => '', 'jam_keluar' => '', 'catatan' => ''])[0], false, 'status absurd ditolak');
sama(sp_abs_mark(['tanggal' => '2026-13-40', 'karyawan_id' => $idA, 'status' => 'HADIR', 'jam_masuk' => '', 'jam_keluar' => '', 'catatan' => ''])[0], false, 'tanggal absurd ditolak');

/* ---------- 3. TIMELINE gabungan ---------- */
@file_put_contents(SP_BASE_DIR . '/data/tmp/fin-audit.jsonl', json_encode(['t' => '2026-12-05 09:59', 'a' => 'uji fin', 'd' => 'x']) . "\n", FILE_APPEND);
@file_put_contents(SP_BASE_DIR . '/data/tmp/abs-audit.jsonl', json_encode(['t' => '2026-12-05 10:00', 'a' => 'uji abs', 'd' => 'y']) . "\n", FILE_APPEND);
@file_put_contents(SP_BASE_DIR . '/data/tmp/wa-audit.jsonl', json_encode(['t' => date('c', $NOW - 60), 'aksi' => 'uji wa', 'detail' => 'z']) . "\n", FILE_APPEND);
@file_put_contents(SP_BASE_DIR . '/data/tmp/db-audit.jsonl', json_encode(['t' => '2026-12-04 08:00', 'a' => 'uji db', 'd' => 'w']) . "\n", FILE_APPEND);
/* catatan: aksi harness (fin_add/abs_mark) menulis entri audit dgn jam NYATA —
   jadi asersi dibuat berbasis penanda + urutan RELATIF antar penanda */
$tl = sp_nexus_timeline(50, $NOW);
$posM = [];
foreach ($tl as $ix => $it) $posM[$it['aksi']] = $ix;
ok(isset($posM['uji abs']) && isset($posM['uji fin']) && isset($posM['uji wa']) && isset($posM['uji db']), 'timeline keempat sumber tergabung (marker fin/abs/wa/db ada)');
ok($posM['uji abs'] < $posM['uji fin'] && $posM['uji abs'] < $posM['uji wa'], 'urutan relatif benar (abs 10:00 di atas fin/wa 09:59)');
ok($posM['uji db'] > $posM['uji fin'], 'uji db (kemarin) di bawah entri hari ini');
$byAksi = [];
foreach ($tl as $it) $byAksi[$it['aksi']] = $it;
ok(isset($byAksi['uji abs']['ikon']) && $byAksi['uji abs']['ikon'] !== '' && isset($byAksi['uji wa']['ikon']) && $byAksi['uji wa']['ikon'] !== '', 'timeline membawa ikon sumber (abs & wa)');

/* ---------- 4. RENDERER SVG ---------- */
$svgA = sp_nexus_svg_area($ser, 400, 120, 'ujiA');
ok(strpos($svgA, '<svg') === 0, 'svg_area menghasilkan <svg');
ok(strpos($svgA, 'animate') !== false, 'svg_area beranimasi (SMIL)');
ok(strpos($svgA, 'Rp ' . number_format(4000000, 0, ',', '.')) !== false, 'svg_area tooltip memuat nilai maks');
$svgD = sp_nexus_svg_donut(180, 100, 'ujiD');
ok(strpos($svgD, '100%') !== false, 'svg_donut clamp 180→100%');
ok(strpos(sp_nexus_svg_donut(-5, 100, 'ujiD2'), '0%') !== false, 'svg_donut clamp -5→0%');
$svgB = sp_nexus_svg_bars([1, 2, 3], 120, 40, 'ujiB');
ok(strpos($svgB, '<rect') !== false, 'svg_bars menghasilkan rect');
ok(sp_nexus_svg_area([], 100, 60) === '', 'svg_area kosong = string kosong (jujur)');
[$ink, $bg, $lb] = sp_nexus_abs_cell('HADIR');
sama($lb, 'H', 'abs_cell HADIR → huruf H');
[$ink2, $bg2, $lb2] = sp_nexus_abs_cell('DILARANG');
sama($lb2, '', 'abs_cell status asing → kosong');

/* ---------- 5. HEALTH ---------- */
$h = sp_nexus_health();
sama($h['versi'], '15.0.0', 'health membaca versi 15.0.0');
sama($h['sqlite_ok'], true, 'health sqlite OK');
ok(isset($h['log_err']) && isset($h['tmp_kb']) && isset($h['php']), 'health membawa log/tmp/php');

/* ---------- 6. REGRESI: fungsi lama tetap benar ---------- */
$rH = sp_fin_report_harian('2026-12-05');
sama((int)$rH['penjualan'], 4000000, 'regresi: report_harian 5 Des 4jt');
sama((int)$rH['laba_bersih'], 400000, 'regresi: laba bersih 5 Des 400rb');
$rB = sp_fin_report_bulanan('2026-12');
sama((int)$rB['prev']['penjualan'], 10000000, 'regresi: pembanding bulan lalu 10jt');
sama(count($rB['top5']), 3, 'regresi: top5 Des = 3 penjualan');
ok(function_exists('sp_aura_prediksi') === false || sp_aura_prediksi('2026-12', $NOW) !== null, 'regresi: aura prediksi Des tetap jalan');

/* ---------- v15.0.0 KARYAWAN STOK: mesin stok ber-token ---------- */
ok(function_exists('sp_abs_karyawan_by_token'), 'v15: helper token karyawan tersedia');
sama(sp_abs_karyawan_by_token(''), null, 'v15: token kosong ditolak (null)');
sama(sp_abs_karyawan_by_token(str_repeat('0', 32)), null, 'v15: token palsu 32-hex ditolak (null)');
[$badS] = sp_stock_set_status([], 'SOLD');
ok($badS === false, 'v15: set_status tanpa nomor ditolak');
[, $msgS] = sp_stock_set_status(['081234567890'], 'MATI');
ok($msgS !== '', 'v15: status di luar whitelist ditolak dengan pesan');
[$q1, $t1, $p1] = sp_stock_search('0812', '', 5, 0);
ok(is_array($q1) && count($q1) > 0, 'v15: pencarian stok menemukan nomor (salinan QA)');
if (is_array($q1) && count($q1) > 0) {
    $nomQ = (string)$q1[0]['nomor'];
    $sebelumQ = (string)$q1[0]['status'];
    [$okQ, , , $affQ] = sp_stock_set_status([$nomQ], 'RESERVED');
    ok($okQ && $affQ >= 1, 'v15: set RESERVED via mesin stok = ok');
    [$q2] = sp_stock_search($nomQ, '', 1, 0);
    sama((string)($q2[0]['status'] ?? ''), 'RESERVED', 'v15: status terbaca RESERVED setelah set');
    [$okQ2, , , $affQ2] = sp_stock_set_status([$nomQ], $sebelumQ === '' ? 'AVAILABLE' : $sebelumQ);
    ok($okQ2, 'v15: status dikembalikan ke semula (isolasi QA)');
    if ($sebelumQ === 'SOLD') { ok(true, 'v15: catatan — nomor QA aslinya SOLD (pembukuan regresi tak terganggu karena dikembalikan)'); }
}

echo "\n== HASIL: $PASS PASS / $FAIL FAIL ==\n";
if ($FAIL) { echo "Gagal:\n" . implode("\n", array_map(function ($f) { return ' - ' . $f; }, $FAILS)) . "\n"; }
sp_qa_rr($QA);
exit($FAIL ? 1 : 0);
