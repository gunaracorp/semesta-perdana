<?php
/* ============================================================
   SEMESTA PERDANA — v14.0.0 "NEXUS COMMAND"
   includes/sp_nexus.php — MESIN ANALITIK & VISUAL DASHBOARD OWNER.

   Satu sumber kebenaran untuk semua kartu dashboard futuristik
   (/cms/dashboard, /cms/absensi papan skor, /admin, /nametag):

   - sp_nexus_sales_series($n)  : penjualan/biaya/labu per hari N hari
     terakhir dari mesin keuangan (jujur nol bila store mati).
   - sp_nexus_kpi()             : KPI sekali jalan (hari, bulan, bulan
     lalu, delta %, laba, unit, rata, hari terbaik, streak penjualan).
   - sp_nexus_target()          : target bulan berjalan (config
     nexus.target_bulanan; 0 = otomatis 110% bulan lalu; null = belum
     bisa dihitung) + progres %.
   - sp_nexus_attendance_matrix($bulan) : matriks karyawan × hari untuk
     heatmap kehadiran + ringkasan per hari.
   - sp_nexus_leaderboard($bulan)      : skor kinerja per karyawan
     (hadir, telat, alpha, jam kerja, streak 🔥) — papan skor.
   - sp_nexus_streak($kid)      : rentetan hari HADIR terakhir.
   - sp_nexus_timeline($n)      : aktivitas terbaru gabungan 4 audit
     (absensi, keuangan, database, WA) — satu garis waktu.
   - sp_nexus_health()          : status semua mesin (store, log, WA,
     foto, tmp, booking, versi) untuk panel Status Mesin.
   - sp_nexus_svg_area() / sp_nexus_svg_donut() / sp_nexus_svg_bars()
     : renderer SVG murni (tanpa lib luar) dengan animasi SMIL —
     garis "menggambar diri", titik muncul berurutan, donat berputar.

   Aturan yang tidak berubah:
   - Baca dari store utama; semua query ber-parameter; agregasi PHP
     (dialek-netral); kegagalan = nilai kosong yang jujur, tidak
     pernah fatal; tanpa layanan luar; tanpa data pribadi.
   - Animasi SMIL singkat (≤1.2 dtk) — halus, tidak menghalangi data.
   ============================================================ */

if (!function_exists('sp_fin_report_harian')) {
    require_once SP_BASE_DIR . '/includes/sp_finance.php';
}
if (!function_exists('sp_abs_rekap')) {
    require_once SP_BASE_DIR . '/includes/sp_absensi.php';
}
/* v16: renderer pie memakai pemformat ringkas Rp dari mesin kalender */
if (!function_exists('sp_kalender_pendek')) {
    require_once SP_BASE_DIR . '/includes/sp_kalender.php';
}

/* ---------- data: seri penjualan N hari ---------- */
function sp_nexus_sales_series($days = 30, $nowTs = null) {
    $ts = $nowTs === null ? time() : (int)$nowTs;
    $days = max(1, min(120, (int)$days));
    $d1 = date('Y-m-d', $ts - ($days - 1) * 86400);
    $d2 = date('Y-m-d', $ts);
    $rows = sp_fin_rows_range($d1, $d2); /* [] bila store mati — jujur */
    $acc = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $d = date('Y-m-d', $ts - $i * 86400);
        $acc[$d] = ['tanggal' => $d, 'penjualan' => 0, 'biaya' => 0, 'laba' => 0, 'unit' => 0];
    }
    foreach ($rows as $r) {
        $d = (string)$r['tanggal'];
        if (!isset($acc[$d])) continue;
        $h = (int)$r['harga'];
        if ((string)$r['jenis'] === 'BIAYA') { $acc[$d]['biaya'] += $h; $acc[$d]['laba'] -= $h; continue; }
        $acc[$d]['penjualan'] += $h; $acc[$d]['unit']++;
        $acc[$d]['laba'] += $h - (int)$r['modal'];
    }
    return array_values($acc);
}

/* ---------- data: KPI sekali jalan ---------- */
function sp_nexus_kpi($nowTs = null) {
    $ts = $nowTs === null ? time() : (int)$nowTs;
    $bulan = date('Y-m', $ts);
    $prev = date('Y-m', strtotime($bulan . '-01 -1 month'));
    $cur = sp_fin_report_bulanan($bulan);   /* null bila bulan tak sah — selalu sah di sini */
    $prv = sp_fin_report_bulanan($prev);
    $hari = sp_fin_report_harian(date('Y-m-d', $ts));
    $d1 = $ts - 6 * 86400;
    $rows7 = sp_fin_rows_range(date('Y-m-d', $d1), date('Y-m-d', $ts));
    $pen7 = 0; $unit7 = 0;
    foreach ($rows7 as $r) if ((string)$r['jenis'] === 'PENJUALAN') { $pen7 += (int)$r['harga']; $unit7++; }
    $best = ['tanggal' => '', 'penjualan' => 0];
    foreach ((array)($cur['per_hari'] ?? []) as $d => $v) {
        if ((int)($v['penjualan'] ?? 0) > $best['penjualan']) $best = ['tanggal' => (string)$d, 'penjualan' => (int)$v['penjualan']];
    }
    $penCur = (int)($cur['penjualan'] ?? 0); $penPrv = (int)($prv['penjualan'] ?? 0);
    $delta = $penPrv > 0 ? (int)round(($penCur - $penPrv) / $penPrv * 100) : null;
    /* hari berturut-turut ada penjualan (terhitung dari kemarin; hari ini boleh belum) */
    $streak = 0;
    for ($i = 1; $i <= 90; $i++) {
        $d = date('Y-m-d', $ts - $i * 86400);
        $h = sp_fin_report_harian($d);
        if ((int)($h['penjualan'] ?? 0) > 0) $streak++; else break;
    }
    return [
        'hari_penjualan' => (int)($hari['penjualan'] ?? 0), 'hari_unit' => (int)($hari['unit'] ?? 0),
        'hari_biaya' => (int)($hari['biaya'] ?? 0), 'hari_laba' => (int)($hari['laba_bersih'] ?? 0),
        'bulan_penjualan' => $penCur, 'bulan_unit' => (int)($cur['unit'] ?? 0),
        'bulan_biaya' => (int)($cur['biaya'] ?? 0), 'bulan_laba' => (int)($cur['laba_bersih'] ?? 0),
        'bulan_rata' => (int)($cur['rata'] ?? 0),
        'prev_penjualan' => $penPrv, 'prev_unit' => (int)($prv['unit'] ?? 0),
        'delta_pct' => $delta, 'best' => $best,
        'pen7' => $pen7, 'unit7' => $unit7, 'rata7' => $unit7 > 0 ? (int)round($pen7 / $unit7) : 0,
        'streak_jual' => $streak,
        'top5' => (array)($cur['top5'] ?? []),
    ];
}

/* ---------- target bulan berjalan (config atau otomatis) ---------- */
function sp_nexus_target($nowTs = null) {
    $ts = $nowTs === null ? time() : (int)$nowTs;
    $bulan = date('Y-m', $ts);
    $cfg = (array)($GLOBALS['CFG']['nexus'] ?? []);
    $t = max(0, (int)($cfg['target_bulanan'] ?? 0));
    $mode = 'otomatis';
    if ($t > 0) {
        $mode = 'dipasang';
    } else {
        $prev = sp_fin_report_bulanan(date('Y-m', strtotime($bulan . '-01 -1 month')));
        $p = (int)($prev['penjualan'] ?? 0);
        if ($p <= 0) return null; /* jujur: belum ada dasar target */
        $t = (int)(round($p * 1.1 / 10000) * 10000); /* +10%, dibulatkan ke 10 rb */
    }
    $cur = sp_fin_report_bulanan($bulan);
    $tercapai = (int)($cur['penjualan'] ?? 0);
    $pct = $t > 0 ? min(999, (int)round($tercapai / $t * 100)) : 0;
    $hariBulan = (int)date('t', strtotime($bulan . '-01'));
    $hariJalan = (int)date('j', $ts);
    $sisa = max(0, $t - $tercapai);
    $perHariSisa = $hariBulan > $hariJalan ? (int)ceil($sisa / ($hariBulan - $hariJalan)) : $sisa;
    return ['target' => $t, 'tercapai' => $tercapai, 'pct' => $pct, 'mode' => $mode,
            'hari_bulan' => $hariBulan, 'hari_jalan' => $hariJalan,
            'sisa' => $sisa, 'per_hari_sisa' => $perHariSisa];
}

/* ---------- matriks kehadiran karyawan × hari (heatmap) ---------- */
function sp_nexus_attendance_matrix($bulan, $maksHari = 31, $nowTs = null) {
    if (!sp_nexus_bulan_ok((string)$bulan)) return null;
    $ts = $nowTs === null ? time() : (int)$nowTs;
    $pri = sp_stock_primary();
    if ($pri === null || !sp_abs_ensure($pri)) return null;
    $pdo = sp_stock_pdo_for($pri);
    $hari = [];
    $jml = (int)date('t', strtotime($bulan . '-01'));
    if ($bulan === date('Y-m', $ts)) $jml = min($jml, (int)date('j', $ts));
    $jml = min($jml, $maksHari);
    for ($i = 1; $i <= $jml; $i++) $hari[] = sprintf('%02d', $i);
    $kry = []; $huru = [];
    try {
        foreach ((array)$pdo->query('SELECT id, kode, nama, aktif FROM sp_karyawan ORDER BY aktif DESC, nama ASC')->fetchAll() as $k) {
            $kry[(int)$k['id']] = ['id' => (int)$k['id'], 'kode' => (string)$k['kode'], 'nama' => (string)$k['nama'], 'aktif' => (int)$k['aktif']];
        }
        $q = $pdo->prepare('SELECT karyawan_id, tanggal, status FROM sp_absensi WHERE tanggal LIKE ?');
        $q->execute([$bulan . '-%']);
        foreach ((array)$q->fetchAll() as $r) {
            $d = substr((string)$r['tanggal'], 8, 2);
            $huru[(int)$r['karyawan_id']][$d] = (string)$r['status'];
        }
    } catch (Throwable $e) { sp_abs_log('nexus matrix: ' . $e->getMessage()); return null; }
    if (!$kry) return null;
    $perHari = [];
    foreach ($hari as $d) {
        $c = ['HADIR' => 0, 'IZIN' => 0, 'SAKIT' => 0, 'CUTI' => 0, 'ALPHA' => 0];
        foreach ($kry as $k) { $st = $huru[$k['id']][$d] ?? ''; if ($st !== '' && isset($c[$st])) $c[$st]++; }
        $perHari[$d] = $c;
    }
    return ['bulan' => $bulan, 'hari' => $hari, 'karyawan' => array_values($kry), 'sel' => $huru, 'per_hari' => $perHari];
}

/* ---------- papan skor kinerja karyawan ---------- */
function sp_nexus_leaderboard($bulan, $nowTs = null) {
    if (!sp_nexus_bulan_ok((string)$bulan)) return [];
    $ts = $nowTs === null ? time() : (int)$nowTs;
    $rep = sp_abs_rekap($bulan);
    $hariJalan = ($bulan === date('Y-m', $ts)) ? max(1, (int)date('j', $ts)) : (int)date('t', strtotime($bulan . '-01'));
    $out = [];
    foreach ((array)$rep as $r) {
        $hadir = (int)$r['HADIR']; $alpha = (int)$r['ALPHA']; $telat = (int)$r['telat_kali'];
        $menit = (int)$r['kerja_menit'];
        $pct = (int)round($hadir / max(1, $hariJalan) * 100);
        /* skor 0–100: kehadiran 60 + jam kerja 25 (target 8j×hari) − penalti */
        $jamTarget = $hariJalan * 480;
        $jamPct = min(100.0, $jamTarget > 0 ? 100.0 * $menit / $jamTarget : 0.0);
        $skor = 0.60 * $pct + 0.25 * $jamPct - $alpha * 4 - $telat * 1.5;
        $out[] = ['kode' => (string)$r['kode'], 'nama' => (string)$r['nama'], 'jabatan' => (string)$r['jabatan'],
                  'hadir' => $hadir, 'pct' => $pct, 'telat_kali' => $telat, 'telat_menit' => (int)$r['telat_menit'],
                  'izin' => (int)$r['IZIN'], 'sakit' => (int)$r['SAKIT'], 'cuti' => (int)$r['CUTI'], 'alpha' => $alpha,
                  'jam' => round($menit / 60, 1), 'skor' => max(0, min(100, (int)round($skor)))];
    }
    usort($out, function ($a, $b) { return $b['skor'] - $a['skor'] ?: $b['hadir'] - $a['hadir'] ?: strcmp($a['nama'], $b['nama']); });
    return $out;
}

/* ---------- v14.1.0: ekspor CSV papan skor (stream + exit) ----------
   Kolom lengkap utk rapat penilaian/gaji: peringkat + skor 0-100 +
   seluruh rincian kehadiran. Mengikuti pola sp_abs_export_csv. */
function sp_nexus_export_csv($bulan, $nowTs = null) {
    if (!sp_nexus_bulan_ok((string)$bulan)) $bulan = date('Y-m');
    $lead = sp_nexus_leaderboard($bulan, $nowTs);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="papan-skor-' . $bulan . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['peringkat', 'id_pegawai', 'nama', 'jabatan', 'skor', 'hadir_hari', 'kehadiran_persen', 'telat_kali', 'telat_menit', 'izin', 'sakit', 'cuti', 'alpha', 'jam_kerja_jam']);
    foreach ($lead as $ix => $l) {
        fputcsv($out, [$ix + 1, $l['kode'], $l['nama'], $l['jabatan'], $l['skor'], $l['hadir'], $l['pct'], $l['telat_kali'], $l['telat_menit'], $l['izin'], $l['sakit'], $l['cuti'], $l['alpha'], $l['jam']]);
    }
    fclose($out);
    sp_abs_audit('ekspor csv papan skor', $bulan . ' · ' . count($lead) . ' karyawan');
    exit;
}

/* ---------- rentetan hari HADIR terakhir (dihitung dari kemarin; hari ini boleh belum) ---------- */
function sp_nexus_streak($kid, $nowTs = null) {
    $ts = $nowTs === null ? time() : (int)$nowTs;
    $pri = sp_stock_primary();
    if ($pri === null || !sp_abs_ensure($pri)) return 0;
    $n = 0;
    try {
        $pdo = sp_stock_pdo_for($pri);
        $q = $pdo->prepare('SELECT tanggal, status FROM sp_absensi WHERE karyawan_id = ? AND tanggal >= ? ORDER BY tanggal DESC LIMIT 120');
        $q->execute([(int)$kid, date('Y-m-d', $ts - 120 * 86400)]);
        $by = [];
        foreach ((array)$q->fetchAll() as $r) $by[(string)$r['tanggal']] = (string)$r['status'];
        for ($i = 1; $i <= 120; $i++) {
            $d = date('Y-m-d', $ts - $i * 86400);
            $st = $by[$d] ?? '';
            if ($st === 'HADIR') $n++;
            elseif ($st === 'IZIN' || $st === 'CUTI') continue; /* tidak memutus rentetan */
            else break; /* SAKIT/ALPHA/tanpa catatan memutus */
        }
    } catch (Throwable $e) { sp_abs_log('nexus streak: ' . $e->getMessage()); }
    return $n;
}

/* ---------- garis waktu aktivitas gabungan (4 audit, tanpa data pribadi) ---------- */
function sp_nexus_timeline($n = 12, $nowTs = null) {
    $src = [
        ['f' => 'fin-audit.jsonl', 's' => 'Keuangan', 'i' => '💰'],
        ['f' => 'abs-audit.jsonl', 's' => 'Absensi', 'i' => '🧾'],
        ['f' => 'db-audit.jsonl',  's' => 'Database', 'i' => '🗄'],
        ['f' => 'wa-audit.jsonl',  's' => 'Otomasi',  'i' => '🤖'],
        /* v16: dua mesin baru — tugas (kanban) & obrolan tim */
        ['f' => 'tugas-audit.jsonl', 's' => 'Tugas',   'i' => '✔'],
        ['f' => 'pesan-audit.jsonl', 's' => 'Pesan',   'i' => '✉'],
    ];
    $items = [];
    foreach ($src as $s) {
        $f = SP_BASE_DIR . '/data/tmp/' . $s['f'];
        if (!is_file($f)) continue;
        $lines = @file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        foreach (array_slice($lines, -30) as $ln) {
            $j = json_decode((string)$ln, true);
            if (!is_array($j)) continue;
            $ts = isset($j['t']) ? strtotime((string)$j['t']) : 0;
            if (!$ts) continue;
            $aksi = (string)($j['a'] ?? ($j['aksi'] ?? '?'));
            $det = (string)($j['d'] ?? ($j['detail'] ?? ''));
            $items[] = ['ts' => $ts, 'waktu' => date('d-m H:i', $ts), 'sumber' => $s['s'], 'ikon' => $s['i'], 'aksi' => $aksi, 'detail' => mb_substr($det, 0, 90)];
        }
    }
    usort($items, function ($a, $b) { return $b['ts'] - $a['ts']; });
    return array_slice($items, 0, max(1, (int)$n));
}

/* ---------- status mesin (panel kesehatan) ---------- */
function sp_nexus_health() {
    $cfg = $GLOBALS['CFG'] ?? [];
    [$mok, $mwhy] = function_exists('sp_stock_mysql_ok') ? sp_stock_mysql_ok() : [false, ''];
    $logN = function_exists('sp_log_tail') ? count(sp_log_tail(200)) : 0;
    $tmpKb = 0;
    foreach ((glob(SP_BASE_DIR . '/data/tmp/*') ?: []) as $f) { if (is_file($f)) $tmpKb += (int)(@filesize($f) / 1024); }
    $wa = ['aktif' => 0, 'provider' => '—'];
    if (is_file(SP_BASE_DIR . '/includes/sp_wa.php')) {
        require_once SP_BASE_DIR . '/includes/sp_wa.php';
        $sW = sp_wa_settings();
        $wa = ['aktif' => (int)$sW['aktif'], 'provider' => (string)$sW['provider']];
    }
    $fotoN = 0;
    foreach ((glob(SP_BASE_DIR . '/data/karyawan-foto/*') ?: []) as $f) if (is_file($f)) $fotoN++;
    $src = (string)($GLOBALS['SP_SRC'] ?? 'csv');
    $srcLbl = ['sqlite' => 'SQLite (utama)', 'mysql' => 'MySQL', 'csv-full' => 'CSV penuh (jaring)', 'csv' => 'CSV 600 (FALLBACK!)'][$src] ?? $src;
    return [
        'versi' => (string)($cfg['app_version'] ?? '?'),
        'php' => PHP_VERSION,
        'storage' => (string)($cfg['storage'] ?? 'auto'),
        'src' => $src, 'src_lbl' => $srcLbl,
        'sqlite_ok' => function_exists('sp_stock_sqlite_ok') ? sp_stock_sqlite_ok() : false,
        'mysql_ok' => $mok, 'mysql_why' => $mwhy,
        'log_err' => $logN, 'tmp_kb' => $tmpKb,
        'wa_aktif' => $wa['aktif'], 'wa_provider' => $wa['provider'],
        'foto' => $fotoN,
        'booking' => function_exists('sp_bookings_active') ? count(sp_bookings_active()) : 0,
        'waktu' => date('d-m-Y H:i'),
    ];
}

/* ============================================================
   RENDERER SVG MURNI (animasi SMIL singkat, tanpa JavaScript)
   ============================================================ */

function sp_nexus_hari_pendek($Ymd) {
    $ar = ['Mon' => 'Sen', 'Tue' => 'Sel', 'Wed' => 'Rab', 'Thu' => 'Kam', 'Fri' => 'Jum', 'Sat' => 'Sab', 'Sun' => 'Min'];
    return $ar[date('D', strtotime($Ymd))] ?? date('D', strtotime($Ymd));
}

/* v14.0.0: validator bulan (YYYY-MM, bulan 01–12) — input GET bulan bebas dari URL */
function sp_nexus_bulan_ok($bulan) {
    return is_string($bulan) && preg_match('/^\d{4}-\d{2}$/', $bulan) && checkdate((int)substr($bulan, 5, 2), 1, (int)substr($bulan, 0, 4));
}

/* grafik area garis penjualan — garis "menggambar diri" + titik tooltip */
function sp_nexus_svg_area(array $ser, $w = 760, $h = 200, $uid = 'nxa', $ink = 'currentColor') {
    if (!$ser) return '';
    $n = count($ser);
    $vals = array_map(function ($r) { return (int)$r['penjualan']; }, $ser);
    $max = max(1, max($vals));
    $padL = 8; $padR = 8; $padT = 14; $padB = 22;
    $gw = $w - $padL - $padR; $gh = $h - $padT - $padB;
    $pts = []; $dots = [];
    $i = 0;
    foreach ($ser as $r) {
        $x = $n === 1 ? $padL + $gw / 2 : $padL + $gw * $i / ($n - 1);
        $y = $padT + $gh - (int)round($gh * $vals[$i] / $max);
        $pts[] = round($x, 1) . ',' . round($y, 1);
        $dots[] = ['x' => $x, 'y' => $y, 'v' => $vals[$i], 'd' => (string)$r['tanggal']];
        $i++;
    }
    $line = implode(' ', $pts);
    $area = 'M' . $pts[0] . ' L' . implode(' L', array_slice($pts, 1)) . ' L' . round($padL + $gw, 1) . ',' . ($padT + $gh) . ' L' . $padL . ',' . ($padT + $gh) . ' Z';
    $pathLen = (int)ceil(($gw + $gh) * 1.4); /* pendekatan panjang — cukup utk dash draw */
    $o = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" style="width:100%;height:auto;display:block" role="img" aria-label="Grafik penjualan harian" preserveAspectRatio="none">';
    $o .= '<defs><linearGradient id="' . $uid . 'g" x1="0" y1="0" x2="0" y2="1">'
        . '<stop offset="0%" stop-color="' . $ink . '" stop-opacity="0.34"/><stop offset="100%" stop-color="' . $ink . '" stop-opacity="0.02"/></linearGradient></defs>';
    /* garis bantu 3 tingkat + label maks */
    for ($g = 1; $g <= 3; $g++) {
        $gy = $padT + $gh - (int)round($gh * $g / 3);
        $o .= '<line x1="' . $padL . '" y1="' . $gy . '" x2="' . ($padL + $gw) . '" y2="' . $gy . '" stroke="currentColor" stroke-opacity="0.10" stroke-width="1"/>';
    }
    $o .= '<text x="' . ($padL + 2) . '" y="' . ($padT + 8) . '" font-size="9" fill="currentColor" opacity="0.55">puncak Rp ' . number_format($max, 0, ',', '.') . '</text>';
    $o .= '<path d="' . $area . '" fill="url(#' . $uid . 'g)" stroke="none"><animate attributeName="opacity" from="0" to="1" dur="0.7s" begin="0.25s" fill="freeze"/></path>';
    $o .= '<polyline points="' . $line . '" fill="none" stroke="' . $ink . '" stroke-width="2.4" stroke-linejoin="round" stroke-linecap="round" '
        . 'stroke-dasharray="' . $pathLen . '" stroke-dashoffset="' . $pathLen . '">'
        . '<animate attributeName="stroke-dashoffset" from="' . $pathLen . '" to="0" dur="1.1s" begin="0.1s" fill="freeze"/></polyline>';
    $i = 0;
    foreach ($dots as $d) {
        $tip = sp_nexus_hari_pendek($d['d']) . ' ' . date('d-m', strtotime($d['d'])) . ' · Rp ' . number_format($d['v'], 0, ',', '.');
        $o .= '<circle cx="' . round($d['x'], 1) . '" cy="' . round($d['y'], 1) . '" r="0" fill="' . $ink . '">'
            . '<title>' . e($tip) . '</title>'
            . '<animate attributeName="r" from="0" to="' . ($d['v'] === max($vals) ? 4.2 : 2.6) . '" dur="0.3s" begin="' . (0.55 + $i * 0.02) . 's" fill="freeze"/></circle>';
        $i++;
    }
    /* label awal & akhir */
    $o .= '<text x="' . $padL . '" y="' . ($h - 6) . '" font-size="9" fill="currentColor" opacity="0.6">' . e(date('d-m', strtotime($ser[0]['tanggal']))) . '</text>';
    $o .= '<text x="' . ($w - $padR) . '" y="' . ($h - 6) . '" font-size="9" fill="currentColor" opacity="0.6" text-anchor="end">' . e(date('d-m', strtotime($ser[$n - 1]['tanggal']))) . '</text>';
    $o .= '</svg>';
    return $o;
}

/* donat progres — ring "mengembang" + angka tengah */
function sp_nexus_svg_donut($pct, $size = 120, $uid = 'nxd', $ink = 'currentColor', $label = '') {
    $pct = max(0, min(100, (int)$pct));
    $r = $size / 2 - 11; $c = 2 * M_PI * $r;
    $off = $c * (1 - $pct / 100);
    $o = '<svg viewBox="0 0 ' . $size . ' ' . $size . '" style="width:' . $size . 'px;height:' . $size . 'px;display:block" role="img" aria-label="Progres ' . $pct . '%">';
    $o .= '<circle cx="' . ($size / 2) . '" cy="' . ($size / 2) . '" r="' . $r . '" fill="none" stroke="currentColor" stroke-opacity="0.14" stroke-width="11"/>';
    $o .= '<circle cx="' . ($size / 2) . '" cy="' . ($size / 2) . '" r="' . $r . '" fill="none" stroke="' . $ink . '" stroke-width="11" stroke-linecap="round" '
        . 'stroke-dasharray="' . round($c, 1) . '" stroke-dashoffset="' . round($c, 1) . '" transform="rotate(-90 ' . ($size / 2) . ' ' . ($size / 2) . ')">'
        . '<animate attributeName="stroke-dashoffset" from="' . round($c, 1) . '" to="' . round($off, 1) . '" dur="1.0s" begin="0.15s" fill="freeze"/></circle>';
    $o .= '<text x="50%" y="47%" text-anchor="middle" font-size="' . round($size / 5.4) . '" font-weight="800" fill="currentColor" font-family="inherit">' . $pct . '%</text>';
    if ($label !== '') $o .= '<text x="50%" y="63%" text-anchor="middle" font-size="9" fill="currentColor" opacity="0.65">' . e($label) . '</text>';
    $o .= '</svg>';
    return $o;
}

/* bar mini — batang tumbuh berurutan */
function sp_nexus_svg_bars(array $vals, $w = 240, $h = 64, $uid = 'nxb', $ink = 'currentColor') {
    if (!$vals) return '';
    $n = count($vals);
    $max = max(1, max($vals));
    $gap = 3; $bw = ($w - ($n - 1) * $gap) / $n;
    $o = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" style="width:100%;height:auto;display:block" role="img" aria-label="Diagram batang">';
    $i = 0;
    foreach ($vals as $v) {
        $bh = max(2, (int)round(($h - 10) * $v / $max));
        $x = round($i * ($bw + $gap), 1);
        $y = $h - $bh - 4;
        $o .= '<rect x="' . $x . '" y="' . $h . '" width="' . round($bw, 1) . '" height="0" rx="' . round(min(4, $bw / 2), 1) . '" fill="' . $ink . '" fill-opacity="0.85">'
            . '<title>' . e(number_format((float)$v, 0, ',', '.')) . '</title>'
            . '<animate attributeName="height" from="0" to="' . $bh . '" dur="0.4s" begin="' . (0.1 + $i * 0.05) . 's" fill="freeze"/>'
            . '<animate attributeName="y" from="' . $h . '" to="' . $y . '" dur="0.4s" begin="' . (0.1 + $i * 0.05) . 's" fill="freeze"/></rect>';
        $i++;
    }
    $o .= '</svg>';
    return $o;
}

/* v16: pie/donat multi-segmen (pola chart.js AdminLTE/Gentelella, SVG murni)
   $segs = [[label, nilai, warna], ...] — tiap segmen busur stroke-dasharray. */
function sp_nexus_svg_pie(array $segs, $size = 150, $uid = 'nxp', $ketebalan = 18) {
    $segs = array_values(array_filter($segs, function ($s) { return is_array($s) && isset($s[1]) && (float)$s[1] > 0; }));
    if (!$segs) return '<p class="hint">Belum ada data.</p>';
    $total = array_sum(array_map(function ($s) { return (float)$s[1]; }, $segs));
    $r = $size / 2 - $ketebalan / 2 - 2; $c = 2 * M_PI * $r; $cx = $size / 2;
    $o = '<svg viewBox="0 0 ' . $size . ' ' . $size . '" style="width:' . $size . 'px;height:' . $size . 'px;display:block" role="img" aria-label="Diagram lingkaran">';
    $off = 0; $i = 0;
    foreach ($segs as $s) {
        $len = $c * ((float)$s[1] / $total);
        $o .= '<circle cx="' . $cx . '" cy="' . $cx . '" r="' . round($r, 1) . '" fill="none" stroke="' . e((string)$s[2]) . '" stroke-width="' . (int)$ketebalan . '" '
            . 'stroke-dasharray="0 ' . round($c, 2) . '" stroke-dashoffset="-' . round($off, 2) . '" transform="rotate(-90 ' . $cx . ' ' . $cx . ')" stroke-linecap="butt">'
            . '<title>' . e((string)$s[0] . ': ' . number_format((float)$s[1], 0, ',', '.') . ' (' . (int)round(100 * (float)$s[1] / $total) . '%)') . '</title>'
            . '<animate attributeName="stroke-dasharray" to="' . round($len, 2) . ' ' . round($c - $len, 2) . '" dur="0.6s" begin="' . (0.05 * $i) . 's" fill="freeze"/></circle>';
        $off += $len; $i++;
    }
    $o .= '<text x="50%" y="51%" text-anchor="middle" font-size="' . round($size / 9) . '" font-weight="800" fill="currentColor">' . e(sp_kalender_pendek($total)) . '</text></svg>';
    return $o;
}

/* sel heatmap kehadiran → warna + huruf */
function sp_nexus_abs_cell($st) {
    $map = ['HADIR' => ['#16a34a', 'rgba(34,197,94,.82)', 'H'], 'IZIN' => ['#d97706', 'rgba(245,158,11,.82)', 'I'],
            'SAKIT' => ['#2563eb', 'rgba(59,130,246,.82)', 'S'], 'CUTI' => ['#7c3aed', 'rgba(139,92,246,.82)', 'C'],
            'ALPHA' => ['#dc2626', 'rgba(239,68,68,.82)', 'A']];
    return $map[$st] ?? [null, 'rgba(127,127,127,.10)', ''];
}
