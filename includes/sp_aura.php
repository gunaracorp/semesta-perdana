<?php
/* ============================================================
   SEMESTA PERDANA — v13.0.0 "FUTURA 2045"
   includes/sp_aura.php — ORAKEL & AURA (analitik murni PHP,
   tanpa layanan luar, tanpa API berbayar):

   - sp_aura_harian_14() : penjualan 14 hari terakhir → sparkline SVG
     di dashboard (data nyata dari mesin keuangan).
   - sp_aura_prediksi()  : prediksi penjualan AKHIR BULAN memakai
     regresi linear sederhana atas bulan-berjalan (bulanan.per_hari);
     kembali null bila data < 3 hari (jujur: belum bisa diprediksi).
   - sp_aura_skor()      : skor kesehatan toko 0–100, 3 pilar:
     kehadiran hari ini (bobot 40) + penjualan hari ini vs rata-7
     (bobot 30) + stok tersedia (bobot 30). Fungsi murni — masukan
     dari data nyata CMS, mudah diuji di harness.
   ============================================================ */

if (!function_exists('sp_fin_report_harian')) {
    require_once SP_BASE_DIR . '/includes/sp_finance.php';
}
if (!function_exists('sp_abs_day')) {
    require_once SP_BASE_DIR . '/includes/sp_absensi.php';
}

/* penjualan 14 hari terakhir (dari hari ini mundur) */
function sp_aura_harian_14($nowTs = null) {
    $ts = $nowTs === null ? time() : (int)$nowTs;
    $out = [];
    for ($i = 13; $i >= 0; $i--) {
        $d = date('Y-m-d', $ts - $i * 86400);
        $h = sp_fin_report_harian($d);
        $out[] = ['tanggal' => $d, 'penjualan' => (int)($h['penjualan'] ?? 0), 'unit' => (int)($h['unit'] ?? 0)];
    }
    return $out;
}

/* prediksi akhir bulan: regresi linear atas penjualan per hari bulan-berjalan */
function sp_aura_prediksi($bulan = null, $nowTs = null) {
    $ts = $nowTs === null ? time() : (int)$nowTs;
    $bulan = $bulan === null ? date('Y-m', $ts) : (string)$bulan;
    $rep = sp_fin_report_bulanan($bulan);
    $ph = (array)($rep['per_hari'] ?? []);
    ksort($ph);
    $n = count($ph);
    if ($n < 3) return null;
    $sumX = $sumY = $sumXY = $sumX2 = 0.0;
    $i = 0; $tot = 0;
    foreach ($ph as $p) {
        $x = $i + 1;
        $y = (float)($p['penjualan'] ?? 0);
        $sumX += $x; $sumY += $y; $sumXY += $x * $y; $sumX2 += $x * $x;
        $tot += $y; $i++;
    }
    $den = $n * $sumX2 - $sumX * $sumX;
    if ($den == 0) return null;
    $slope = ($n * $sumXY - $sumX * $sumY) / $den;
    $inter = ($sumY - $slope * $sumX) / $n;
    $akhir = (int)date('t', strtotime($bulan . '-01'));
    $pred = 0.0;
    for ($d = $n + 1; $d <= $akhir; $d++) $pred += max(0.0, $inter + $slope * $d);
    return ['bulan' => $bulan, 'sejauh_ini' => (int)$tot, 'prediksi_akhir' => (int)$pred,
            'tren_harian' => (int)round($slope), 'hari_data' => $n];
}

/* skor kesehatan toko 0–100 — fungsi murni (pilar dikirim dari CMS) */
function sp_aura_skor($kehadiranPct, $penjualanHari, $rata7, $stokPct) {
    $k = max(0.0, min(100.0, (float)$kehadiranPct));
    if ($rata7 > 0) $p = min(100.0, 100.0 * (float)$penjualanHari / (float)$rata7);
    elseif ((float)$penjualanHari > 0) $p = 100.0;
    else $p = 0.0;
    $s = max(0.0, min(100.0, (float)$stokPct));
    return ['skor' => (int)round(0.40 * $k + 0.30 * $p + 0.30 * $s),
            'kehadiran' => (int)round($k), 'penjualan' => (int)round($p), 'stok' => (int)round($s)];
}
