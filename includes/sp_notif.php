<?php
/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   includes/sp_notif.php — PUSAT NOTIFIKASI (pola navbar "Notifications"
   AdminLTE v4 & halaman notifications Gentelella).

   Aturan dihitung LANGSUNG dari data nyata (tanpa tabel aturan, tanpa
   layanan luar): kehadiran, tugas, target, stok, booking, log, cadangan,
   otomasi WA, pesan, pemeliharaan. Setiap butir punya ID stabil —
   "sudah dibaca" disimpan per ID di data/tmp/notif-dilihat.json, sehingga
   butir yang sudah selesai otomatis hilang dan butir BARU muncul lagi
   sebagai belum-dibaca. Hasil hitung di-cache 45 detik (navbar murah).

   Keamanan: tidak ada data pribadi di teks (nama karyawan tidak disebut).
   ============================================================ */

if (!function_exists('sp_stock_primary')) {
    require_once SP_BASE_DIR . '/includes/sp_stock.php';
}

function sp_notif_level() { return ['kritis' => 'Kritis', 'peringatan' => 'Peringatan', 'info' => 'Info', 'sukses' => 'Sukses']; }
function sp_notif_file_lihat() { return SP_BASE_DIR . '/data/tmp/notif-dilihat.json'; }
function sp_notif_file_cache() { return SP_BASE_DIR . '/data/tmp/notif-cache.json'; }
function sp_notif_cache_detik() { return 45; }

/* kumpulan aturan → daftar [id, level, ikon, judul, teks, url] */
function sp_notif_hitung($ts) {
    require_once SP_BASE_DIR . '/includes/sp_absensi.php';
    require_once SP_BASE_DIR . '/includes/sp_nexus.php';
    require_once SP_BASE_DIR . '/includes/sp_tugas.php';
    if (is_file(SP_BASE_DIR . '/includes/sp_wa.php')) require_once SP_BASE_DIR . '/includes/sp_wa.php';
    if (is_file(SP_BASE_DIR . '/includes/sp_pesan.php')) require_once SP_BASE_DIR . '/includes/sp_pesan.php';
    $cfg = $GLOBALS['CFG'] ?? [];
    $hari = date('Y-m-d', $ts);
    $out = [];
    $u = function ($p) { return url($p); };

    /* 1) kehadiran hari ini */
    $day = sp_abs_day($hari);
    $tot = 0; $h = 0; $al = 0;
    foreach ($day as $d) {
        if ((int)$d['aktif'] !== 1 || (int)$d['id'] <= 0) continue;
        $tot++;
        $st = (string)$d['status'];
        if ($st === 'HADIR') $h++;
        elseif ($st === 'ALPHA') $al++;
    }
    if ($al > 0) $out[] = ['id' => 'alpha-' . $hari, 'level' => 'kritis', 'ikon' => 'alert', 'judul' => $al . ' karyawan ALPHA hari ini', 'teks' => 'Ada ' . $al . ' catatan ALPHA pada ' . date('d-m-Y', $ts) . ' — konfirmasi & tindak lanjuti (potong upah / panggil).', 'url' => '/cms/absensi?v=hari'];
    $sW = function_exists('sp_wa_settings') ? sp_wa_settings() : ['jam_sentinel' => '09:00'];
    $jamCek = preg_match('/^\d{2}:\d{2}$/', (string)($sW['jam_sentinel'] ?? '')) ? (string)$sW['jam_sentinel'] : '09:00';
    if ($tot > 0 && $h + $al < $tot && date('H:i', $ts) >= $jamCek) {
        $out[] = ['id' => 'belum-' . $hari . '-' . ($tot - $h - $al), 'level' => 'peringatan', 'ikon' => 'clock', 'judul' => ($tot - $h - $al) . ' dari ' . $tot . ' karyawan belum absen', 'teks' => 'Sudah lewat jam ' . $jamCek . ' — kirim pengingat lewat nametag/WA atau absen-kan dari CMS.', 'url' => '/cms/absensi?v=hari'];
    }

    /* 2) tugas */
    $due = sp_tugas_due(3, $ts);
    if ($due['terlambat']) $out[] = ['id' => 'tugas-lewat-' . count($due['terlambat']), 'level' => 'kritis', 'ikon' => 'flag', 'judul' => count($due['terlambat']) . ' tugas melewati jatuh tempo', 'teks' => 'Tugas terbuka yang sudah lewat tanggal — geser ke SELESAI atau perbarui jatuh tempo.', 'url' => '/cms/tugas'];
    if ($due['segera']) $out[] = ['id' => 'tugas-segera-' . count($due['segera']), 'level' => 'peringatan', 'ikon' => 'check-square', 'judul' => count($due['segera']) . ' tugas jatuh tempo ≤ 3 hari', 'teks' => 'Segera tuntas — butir ini hilang otomatis saat tugas selesai.', 'url' => '/cms/tugas'];

    /* 3) target bulanan (tren vs jadwal) */
    $tgt = sp_nexus_target($ts);
    if ($tgt !== null) {
        if ((int)$tgt['pct'] >= 100) $out[] = ['id' => 'target-capai-' . date('Y-m', $ts), 'level' => 'sukses', 'ikon' => 'award', 'judul' => 'Target ' . date('M Y', $ts) . ' tercapai (' . (int)$tgt['pct'] . '%)', 'teks' => 'Penjualan Rp ' . number_format((int)$tgt['tercapai'], 0, ',', '.') . ' dari target Rp ' . number_format((int)$tgt['target'], 0, ',', '.') . ' (' . (string)$tgt['mode'] . ').', 'url' => '/cms/dashboard'];
        else {
            $rasio = (int)$tgt['hari_bulan'] > 0 ? 100 * (int)$tgt['hari_jalan'] / (int)$tgt['hari_bulan'] : 0;
            if ((int)$tgt['pct'] + 15 < $rasio) $out[] = ['id' => 'target-tren-' . (int)$tgt['pct'], 'level' => 'peringatan', 'ikon' => 'trending-down', 'judul' => 'Progres target ' . (int)$tgt['pct'] . '% — tertinggal dari jadwal', 'teks' => 'Hari ke-' . (int)$tgt['hari_jalan'] . ' dari ' . (int)$tgt['hari_bulan'] . ' seharusnya ±' . (int)round($rasio) . '%. Butuh Rp ' . number_format((int)$tgt['per_hari_sisa'], 0, ',', '.') . '/hari untuk sisa bulan.', 'url' => '/cms/dashboard'];
        }
    }

    /* 4) stok & booking */
    $stok = sp_stock_stats();
    $avail = (int)($stok['AVAILABLE'] ?? 0);
    if ($avail > 0 && $avail < 500) $out[] = ['id' => 'stok-kritis', 'level' => 'kritis', 'ikon' => 'box', 'judul' => 'Stok tersisa ' . number_format($avail, 0, ',', '.') . ' nomor', 'teks' => 'Di bawah 500 tersedia — restock segera lewat CMS › Stok Mingguan.', 'url' => '/cms/stok'];
    elseif ($avail > 0 && $avail < 5000) $out[] = ['id' => 'stok-rendah', 'level' => 'peringatan', 'ikon' => 'box', 'judul' => 'Stok tersedia tinggal ' . number_format($avail, 0, ',', '.') . ' nomor', 'teks' => 'Di bawah 5.000 — siapkan restock.', 'url' => '/cms/stok'];
    if (function_exists('sp_bookings_active')) {
        $bk = count(sp_bookings_active());
        if ($bk > 0) $out[] = ['id' => 'booking-' . $bk, 'level' => 'info', 'ikon' => 'tag', 'judul' => $bk . ' booking aktif menunggu pembayaran', 'teks' => 'Booking kedaluwarsa lepas otomatis; konfirmasi & kirim invoice dari panel /admin.', 'url' => '/cms/dashboard'];
    }

    /* 5) kesehatan sistem */
    $logN = function_exists('sp_log_tail') ? count(sp_log_tail(200)) : 0;
    if ($logN > 0) $out[] = ['id' => 'log-' . ($logN > 20 ? 'banyak' : 'sedikit'), 'level' => $logN > 20 ? 'kritis' : 'peringatan', 'ikon' => 'file-text', 'judul' => $logN . ' entri di log error', 'teks' => 'Periksa pesan terakhir — bisa sekadar catatan simpanan, bisa kegagalan store.', 'url' => '/cms/log'];
    $bakDir = SP_BASE_DIR . '/data/tmp/backups';
    $terbaru = 0;
    foreach ((glob($bakDir . '/*.bak') ?: array_merge((glob($bakDir . '/*') ?: []))) as $f) if (is_file($f)) $terbaru = max($terbaru, (int)@filemtime($f));
    if (!is_dir($bakDir) || $terbaru === 0) $out[] = ['id' => 'backup-belum', 'level' => 'peringatan', 'ikon' => 'archive', 'judul' => 'Belum ada cadangan otomatis', 'teks' => 'Setiap simpanan CMS membuat .bak di data/tmp/backups — belum ada berkas di sana.', 'url' => '/cms/log'];
    elseif ($ts - $terbaru > 7 * 86400) $out[] = ['id' => 'backup-lama', 'level' => 'peringatan', 'ikon' => 'archive', 'judul' => 'Cadangan terakhir ' . (int)floor(($ts - $terbaru) / 86400) . ' hari lalu', 'teks' => 'Jalankan backup mingguan (scripts/sp_backup_weekly.sh) atau simpan pengaturan sekali.', 'url' => '/cms/log'];

    /* 6) otomasi & tim */
    if (function_exists('sp_wa_settings')) {
        if ((int)$sW['aktif'] === 1 && (int)$sW['rekap'] === 1 && (int)date('j', $ts) >= (int)$sW['jadwal_rekap']) {
            $blnLalu = date('Y-m', $ts - 86400);
            $stR = @json_decode((string)@file_get_contents(SP_BASE_DIR . '/data/tmp/wa-state/rekap.json'), true);
            if (!is_array($stR) || (string)($stR['bulan'] ?? '') !== $blnLalu) $out[] = ['id' => 'rekap-wa-' . $blnLalu, 'level' => 'peringatan', 'ikon' => 'zap', 'judul' => 'Rekap WA bulan ' . $blnLalu . ' belum terkirim', 'teks' => 'Jadwal tgl ' . (int)$sW['jadwal_rekap'] . ' tiap bulan — kirim manual dari CMS › Otomasi bila gateway lambat.', 'url' => '/cms/otomasi'];
        }
        $kry = sp_abs_karyawan_list(true); $tanpa = 0;
        foreach ($kry as $k) if (trim((string)$k['wa']) === '') $tanpa++;
        if ($tanpa > 0) $out[] = ['id' => 'karyawan-wa-' . $tanpa, 'level' => 'info', 'ikon' => 'smartphone', 'judul' => $tanpa . ' karyawan aktif tanpa nomor WA', 'teks' => 'Rekap bulanan & Sentinel tak bisa menjangkau mereka — lengkapi di CMS › Absensi › Karyawan.', 'url' => '/cms/absensi?v=karyawan'];
    }
    if (function_exists('sp_pesan_unread_pemilik')) {
        $un = (int)sp_pesan_unread_pemilik();
        if ($un > 0) $out[] = ['id' => 'pesan-' . $un, 'level' => 'info', 'ikon' => 'message', 'judul' => $un . ' pesan belum dibaca dari tim', 'teks' => 'Balas dari CMS › Obrolan Tim.', 'url' => '/cms/pesan'];
    }
    if (!empty($cfg['maintenance']['aktif'])) $out[] = ['id' => 'maintenance', 'level' => 'kritis', 'ikon' => 'power', 'judul' => 'SITUS DALAM MODE PEMELIHARAAN', 'teks' => 'Pengunjung melihat halaman pemeliharaan (HTTP 503). Matikan setelah selesai dari CMS › Log & Pemeliharaan.', 'url' => '/cms/log'];
    $kb = 0;
    foreach ((glob(SP_BASE_DIR . '/data/tmp/*') ?: []) as $f) if (is_file($f)) $kb += (int)(@filesize($f) / 1024);
    if ($kb > 30720) $out[] = ['id' => 'tmp-besar-' . (int)floor($kb / 1024), 'level' => 'info', 'ikon' => 'folder', 'judul' => 'data/tmp ' . (int)floor($kb / 1024) . ' MB', 'teks' => 'Bersihkan cache/log dari CMS › Log bila perlu.', 'url' => '/cms/log'];
    if (is_file(SP_BASE_DIR . '/data/cms_auth.php')) {
        $auth = @include SP_BASE_DIR . '/data/cms_auth.php';
        if (is_array($auth) && empty($auth['totp_aktif'])) $out[] = ['id' => '2fa-nonaktif', 'level' => 'info', 'ikon' => 'shield', 'judul' => 'Verifikasi 2 langkah (2FA) belum aktif', 'teks' => 'Disarankan: tambahkan kode dari aplikasi autentikator saat login CMS.', 'url' => '/cms/sandi'];
    }

    /* urut: kritis → peringatan → info → sukses */
    $ord = ['kritis' => 0, 'peringatan' => 1, 'info' => 2, 'sukses' => 3];
    usort($out, function ($a, $b) use ($ord) { return $ord[$a['level']] <=> $ord[$b['level']] ?: strcmp($a['id'], $b['id']); });
    foreach ($out as &$it) $it['url'] = $u($it['url']);
    unset($it);
    return $out;
}
/* daftar lengkap (cache 45 dtk) — $paksa = hitung ulang */
function sp_notif_daftar($paksa = false, $nowTs = null) {
    if ($nowTs !== null) return sp_notif_hitung((int)$nowTs);
    $fc = sp_notif_file_cache();
    if (!$paksa && is_file($fc) && (time() - (int)@filemtime($fc)) < sp_notif_cache_detik()) {
        $j = json_decode((string)@file_get_contents($fc), true);
        if (is_array($j)) return $j;
    }
    $list = sp_notif_hitung(time());
    if (!is_dir(SP_BASE_DIR . '/data/tmp')) @mkdir(SP_BASE_DIR . '/data/tmp', 0755, true);
    @file_put_contents($fc, json_encode($list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    return $list;
}
function sp_notif_dilihat() {
    $j = @json_decode((string)@file_get_contents(sp_notif_file_lihat()), true);
    return is_array($j) && isset($j['ids']) && is_array($j['ids']) ? $j['ids'] : [];
}
function sp_notif_unread() {
    $lihat = sp_notif_dilihat();
    $n = 0;
    foreach (sp_notif_daftar() as $it) if (!isset($lihat[$it['id']])) $n++;
    return $n;
}
/* tandai satu / semua butir saat ini dibaca; buang ID yang sudah tak ada */
function sp_notif_tandai_baca($ids = null) {
    $semua = false;
    if ($ids === null) { $semua = true; $ids = []; }
    if (!is_array($ids)) $ids = [$ids];
    $ids = array_map('strval', $ids);
    $cur = [];
    foreach (sp_notif_daftar(true) as $it) $cur[$it['id']] = 1;
    $simpan = $semua ? $cur : array_intersect_key(array_merge(sp_notif_dilihat(), array_fill_keys($ids, 1)), $cur);
    /* buang ID basi */
    foreach ($simpan as $id => $v) if (!isset($cur[$id])) unset($simpan[$id]);
    if (!is_dir(SP_BASE_DIR . '/data/tmp')) @mkdir(SP_BASE_DIR . '/data/tmp', 0755, true);
    @file_put_contents(sp_notif_file_lihat(), json_encode(['ids' => $simpan, 't' => date('c')], JSON_UNESCAPED_UNICODE), LOCK_EX);
    return count($simpan);
}
function sp_notif_reset() { @unlink(sp_notif_file_lihat()); }
function sp_notif_hapus_cache() { @unlink(sp_notif_file_cache()); }
