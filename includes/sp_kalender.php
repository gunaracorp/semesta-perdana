<?php
/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   includes/sp_kalender.php — KALENDER OPERASIONAL (pola calendar
   AdminLTE v4 / Gentelella): kehadiran tim, penjualan & biaya, jatuh
   tempo tugas, jadwal otomasi WA — semua dari mesin internal.

   - sp_kalender_bulan($Ym)   : grid 7 kolom (Senin duluan) + acara/hari
   - sp_kalender_hari($Ymd)   : acara satu hari (untuk detail)
   - sp_kalender_ics($Ym)     : teks iCalendar (RFC 5545, acara sepanjang
                                hari) — impor ke Google Kalender/Outlook.
   Dialek-netral, baca dari store utama, gagal = kosong yang jujur.
   ============================================================ */

if (!function_exists('sp_fin_rows_range')) {
    require_once SP_BASE_DIR . '/includes/sp_finance.php';
}
if (!function_exists('sp_abs_ensure')) {
    require_once SP_BASE_DIR . '/includes/sp_absensi.php';
}
if (!function_exists('sp_tugas_bulan')) {
    require_once SP_BASE_DIR . '/includes/sp_tugas.php';
}
if (is_file(SP_BASE_DIR . '/includes/sp_wa.php') && !function_exists('sp_wa_settings')) {
    require_once SP_BASE_DIR . '/includes/sp_wa.php';
}

function sp_kalender_bulan_ok($Ym) {
    return is_string($Ym) && preg_match('/^\d{4}-\d{2}$/', $Ym) && checkdate((int)substr($Ym, 5, 2), 1, (int)substr($Ym, 0, 4));
}
function sp_kalender_nama_bulan($Ym) {
    $m = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return ($m[(int)substr($Ym, 5, 2) - 1] ?? '') . ' ' . substr($Ym, 0, 4);
}
/* Rp 1.250.000 → "1,25 jt"; Rp 350.000 → "350 rb" */
function sp_kalender_pendek($n) {
    $n = (int)$n;
    if ($n >= 1000000000) return rtrim(rtrim(number_format($n / 1000000000, 2, ',', '.'), '0'), ',') . ' M';
    if ($n >= 1000000) return rtrim(rtrim(number_format($n / 1000000, 2, ',', '.'), '0'), ',') . ' jt';
    if ($n >= 1000) return (int)round($n / 1000) . ' rb';
    return (string)$n;
}
/* keuangan ringkas per hari: [Ymd => [jual, unit, biaya]] */
function sp_kalender_keuangan($d1, $d2) {
    $out = [];
    foreach (sp_fin_rows_range($d1, $d2) as $r) {
        $d = (string)$r['tanggal'];
        if (!isset($out[$d])) $out[$d] = ['jual' => 0, 'unit' => 0, 'biaya' => 0];
        if ((string)$r['jenis'] === 'BIAYA') $out[$d]['biaya'] += (int)$r['harga'];
        else { $out[$d]['jual'] += (int)$r['harga']; $out[$d]['unit']++; }
    }
    return $out;
}
/* absensi ringkas per hari: [Ymd => [status => jumlah]] */
function sp_kalender_absensi($d1, $d2) {
    $out = [];
    $pri = sp_stock_primary();
    if ($pri === null || !sp_abs_ensure($pri)) return $out;
    try {
        $q = sp_stock_pdo_for($pri)->prepare('SELECT tanggal, status, COUNT(*) c FROM sp_absensi WHERE tanggal >= ? AND tanggal <= ? GROUP BY tanggal, status');
        $q->execute([$d1, $d2]);
        foreach ((array)$q->fetchAll() as $r) {
            $d = (string)$r['tanggal'];
            $out[$d][(string)$r['status']] = (int)($out[$d][(string)$r['status']] ?? 0) + (int)$r['c'];
        }
    } catch (Throwable $e) { if (function_exists('sp_log_error')) sp_log_error('kalender abs: ' . $e->getMessage()); }
    return $out;
}
/* tugas jatuh tempo per hari (SEMUA tugas ber-tempo, selesai ditandai) */
function sp_kalender_tugas($Ym) {
    $out = [];
    foreach (sp_tugas_bulan($Ym) as $t) {
        if ((string)$t['jatuh_tempo'] === '') continue;
        $out[$t['jatuh_tempo']][] = $t;
    }
    return $out;
}
/* tanggal jadwal rekap otomatis WA dalam sebulan ('' bila nonaktif) */
function sp_kalender_rekap_wa($Ym) {
    if (!function_exists('sp_wa_settings')) return '';
    $sW = sp_wa_settings();
    if ((int)$sW['aktif'] !== 1 || (int)$sW['rekap'] !== 1) return '';
    $tgl = max(1, min(28, (int)$sW['jadwal_rekap']));
    return date('Y-m-d', strtotime($Ym . '-01') + ($tgl - 1) * 86400);
}

/* grid satu bulan → [bulan, judul, awal, akhir, grid:[ [tanggal, dalam, ini, acara:[...]] ], statistik] */
function sp_kalender_bulan($Ym, $nowTs = null) {
    $ts = $nowTs === null ? time() : (int)$nowTs;
    if (!sp_kalender_bulan_ok($Ym)) $Ym = date('Y-m', $ts);
    $d1 = $Ym . '-01';
    $t1 = strtotime($d1);
    $d2 = date('Y-m-t', $t1);
    $keu = sp_kalender_keuangan($d1, $d2);
    $abs = sp_kalender_absensi($d1, $d2);
    $tug = sp_kalender_tugas($Ym);
    $rek = sp_kalender_rekap_wa($Ym);
    $hariIni = date('Y-m-d', $ts);
    $dow = (int)date('N', $t1) - 1;                       /* Senin = 0 */
    $mulai = $t1 - $dow * 86400;
    $minggu = (int)ceil(($dow + (int)date('t', $t1)) / 7);
    $grid = [];
    $stat = ['jual' => 0, 'unit' => 0, 'biaya' => 0, 'hadir' => 0, 'alpha' => 0, 'tugas' => 0];
    for ($i = 0; $i < $minggu * 7; $i++) {
        $d = date('Y-m-d', $mulai + $i * 86400);
        $dalam = substr($d, 0, 7) === $Ym;
        $ev = [];
        if ($dalam) {
            if (!empty($keu[$d])) {
                if ($keu[$d]['jual'] > 0) { $ev[] = ['jenis' => 'jual', 'teks' => 'Rp ' . sp_kalender_pendek($keu[$d]['jual']) . ' · ' . (int)$keu[$d]['unit'] . ' unit', 'url' => '/cms/keuangan?v=harian&tgl=' . $d, 'detail' => 'Penjualan Rp ' . number_format($keu[$d]['jual'], 0, ',', '.') . ' · ' . (int)$keu[$d]['unit'] . ' unit']; $stat['jual'] += $keu[$d]['jual']; $stat['unit'] += $keu[$d]['unit']; }
                if ($keu[$d]['biaya'] > 0) { $ev[] = ['jenis' => 'biaya', 'teks' => 'Biaya Rp ' . sp_kalender_pendek($keu[$d]['biaya']), 'url' => '/cms/keuangan?v=harian&tgl=' . $d, 'detail' => 'Biaya Rp ' . number_format($keu[$d]['biaya'], 0, ',', '.')]; $stat['biaya'] += $keu[$d]['biaya']; }
            }
            if (!empty($abs[$d])) {
                if ((int)($abs[$d]['HADIR'] ?? 0) > 0) { $ev[] = ['jenis' => 'hadir', 'teks' => 'Hadir ' . (int)$abs[$d]['HADIR'], 'url' => '/cms/absensi?v=hari&tgl=' . $d, 'detail' => (int)$abs[$d]['HADIR'] . ' karyawan HADIR']; $stat['hadir'] += (int)$abs[$d]['HADIR']; }
                if ((int)($abs[$d]['ALPHA'] ?? 0) > 0) { $ev[] = ['jenis' => 'alpha', 'teks' => 'ALPHA ' . (int)$abs[$d]['ALPHA'], 'url' => '/cms/absensi?v=hari&tgl=' . $d, 'detail' => (int)$abs[$d]['ALPHA'] . ' karyawan ALPHA']; $stat['alpha'] += (int)$abs[$d]['ALPHA']; }
                $iz = (int)($abs[$d]['IZIN'] ?? 0) + (int)($abs[$d]['SAKIT'] ?? 0) + (int)($abs[$d]['CUTI'] ?? 0);
                if ($iz > 0) $ev[] = ['jenis' => 'izin', 'teks' => 'Izin ' . $iz, 'url' => '/cms/absensi?v=hari&tgl=' . $d, 'detail' => $iz . ' karyawan izin/sakit/cuti'];
            }
            if (!empty($tug[$d])) foreach ($tug[$d] as $t) { $ev[] = ['jenis' => 'tugas', 'teks' => 'Tugas: ' . mb_substr($t['judul'], 0, 24), 'url' => '/cms/tugas', 'detail' => 'Jatuh tempo: ' . $t['judul'] . ' (' . sp_tugas_label($t['status']) . ')']; $stat['tugas']++; }
            if ($rek === $d) $ev[] = ['jenis' => 'wa', 'teks' => 'Rekap WA otomatis', 'url' => '/cms/otomasi', 'detail' => 'Rekap bulan lalu dikirim otomatis ke WA karyawan & pemilik'];
        }
        $grid[] = ['tanggal' => $d, 'dalam' => $dalam, 'ini' => ($d === $hariIni), 'acara' => $ev];
    }
    return ['bulan' => $Ym, 'judul' => sp_kalender_nama_bulan($Ym), 'awal' => $d1, 'akhir' => $d2, 'grid' => $grid, 'statistik' => $stat];
}
/* acara satu hari → [...] */
function sp_kalender_hari($Ymd, $nowTs = null) {
    if (!function_exists('sp_abs_tgl_ok') || !sp_abs_tgl_ok((string)$Ymd)) return [];
    $kal = sp_kalender_bulan(substr((string)$Ymd, 0, 7), $nowTs);
    foreach ($kal['grid'] as $c) if ($c['tanggal'] === $Ymd && $c['dalam']) return $c['acara'];
    return [];
}
/* kirim .ics sebagai lampiran unduhan lalu keluar */
function sp_kalender_kirim_ics($Ym) {
    if (!sp_kalender_bulan_ok((string)$Ym)) $Ym = date('Y-m');
    $ics = sp_kalender_ics($Ym);
    header('Content-Type: text/calendar; charset=UTF-8');
    header('Content-Disposition: attachment; filename="semesta-kalender-' . $Ym . '.ics"');
    header('Cache-Control: no-store');
    echo $ics;
    exit;
}
/* teks iCalendar (RFC 5545) — acara sepanjang hari, satu VEVENT per hari beracara */
function sp_kalender_ics($Ym, $nowTs = null) {
    $kal = sp_kalender_bulan($Ym, $nowTs);
    $esc = function ($s) { return preg_replace(['/\\\\/', '/;/', '/,/', '/\r?\n/'], ['\\\\', '\\;', '\\,', '\\n'], (string)$s); };
    $host = preg_replace('#^https?://#', '', (string)(defined('SP_CANONICAL') ? SP_CANONICAL : 'semestaperdana.web.id'));
    $fold = function ($line) { /* RFC 5545: lipat baris > 75 oktet */
        if (strlen($line) <= 75) return $line;
        $o = ''; $cur = '';
        foreach (str_split($line, 1) as $ch) { if (strlen($cur) + strlen($ch) > ($o === '' ? 75 : 74)) { $o .= ($o === '' ? '' : "\r\n ") . $cur; $cur = ''; } $cur .= $ch; }
        return $o . ($o === '' ? '' : "\r\n ") . $cur;
    };
    $o = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//SEMESTA PERDANA//Kalender Operasional v16//ID\r\nCALSCALE:GREGORIAN\r\nMETHOD:PUBLISH\r\nX-WR-CALNAME:Kalender Operasional " . $esc($kal['judul']) . "\r\n";
    foreach ($kal['grid'] as $c) {
        if (!$c['dalam'] || !$c['acara']) continue;
        $d = (string)$c['tanggal'];
        $parts = [];
        foreach ($c['acara'] as $e) $parts[] = $e['teks'];
        $o .= "BEGIN:VEVENT\r\nUID:sp-kal-" . str_replace('-', '', $d) . '@' . $host . "\r\nDTSTAMP:" . gmdate('Ymd\THis\Z')
            . "\r\nDTSTART;VALUE=DATE:" . str_replace('-', '', $d) . "\r\nDTEND;VALUE=DATE:" . date('Ymd', strtotime($d) + 86400)
            . "\r\n" . $fold('SUMMARY:' . $esc('SP · ' . implode(' · ', array_slice($parts, 0, 4)))) . "\r\nCATEGORIES:SEMESTA PERDANA\r\nTRANSP:TRANSPARENT\r\nEND:VEVENT\r\n";
    }
    $o .= "END:VCALENDAR\r\n";
    return $o;
}
