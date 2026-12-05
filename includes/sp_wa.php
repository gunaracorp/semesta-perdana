<?php
/* ============================================================
   SEMESTA PERDANA — v13.0.0 "FUTURA 2045"
   includes/sp_wa.php — MESIN OTOMASI WHATSAPP ("KORIR 2045")
   untuk CMS Perdana (/cms/otomasi).

   Fitur:
   - GATEWAY AGNOSTIK: Fonnte / Wablas / CallMeBot / Webhook custom
     (curl, timeout 20 detik) + MODE UJI (tanpa internet — pesan
     dicatat ke data/tmp/wa-uji.jsonl untuk QA/dev).
   - REKAP BULANAN OTOMATIS: pada tanggal jadwal (default 1),
     rekap kehadiran bulan SEBELUMNYA dikirim ke WA tiap karyawan
     (dari kolom WA yang sudah ada) + laporan ringkas tim ke WA
     pemilik. Sekali per bulan, terkunci file-state + lock.
   - SENTINEL PAGI: sekali per hari setelah jam yang diatur (default
     09:00), bila ada karyawan aktif yang belum absen MASUK, pemilik
     menerima daftarnya via WA.
   - TICK MURAH: dipanggil index.php tiap permintaan; langkah pertama
     membaca state file hari — bila hari ini sudah dicek, 0 baca DB.
   - Pengaturan disimpan di data/wa-gateway.php (RAHASIA: di-gitignore,
     tak pernah ikut Git/ZIP kredensial).
   - Pesan = WhatsApp markdown (*tebal*), emoji, tanpa HTML.
   Aturan tetap: tanpa kredensial di repo; audit ke data/tmp/wa-audit.
   ============================================================ */

if (!function_exists('sp_stock_primary')) {
    require_once SP_BASE_DIR . '/includes/sp_stock.php';
}
if (!function_exists('sp_abs_karyawan_list')) {
    require_once SP_BASE_DIR . '/includes/sp_absensi.php';
}
if (!function_exists('sp_fin_report_bulanan')) {
    require_once SP_BASE_DIR . '/includes/sp_finance.php';
}

/* ---------- audit ---------- */
function sp_wa_audit($aksi, $detail = '') {
    $f = SP_BASE_DIR . '/data/tmp/wa-audit.jsonl';
    if (!is_dir(SP_BASE_DIR . '/data/tmp')) @mkdir(SP_BASE_DIR . '/data/tmp', 0775, true);
    @file_put_contents($f, json_encode(['t' => date('c'), 'aksi' => (string)$aksi, 'detail' => (string)$detail], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
}

/* ---------- pengaturan (file runtime) ----------
   $muatUlang=true dipakai setelah save agar cache statis tidak basi. */
function sp_wa_settings($muatUlang = false) {
    static $s = null;
    if ($s !== null && !$muatUlang) return $s;
    $def = ['aktif' => 0, 'provider' => 'uji', 'token' => '', 'url_webhook' => '',
            'wa_pemilik' => '', 'jadwal_rekap' => 1, 'jam_sentinel' => '09:00',
            'sentinel' => 1, 'rekap' => 1, 'disimpan' => ''];
    $s = $def;
    $f = SP_BASE_DIR . '/data/wa-gateway.php';
    if (is_file($f)) {
        $d = @include $f;
        if (is_array($d)) $s = array_merge($def, $d);
    }
    return $s;
}
function sp_wa_save(array $in) {
    $prov = (string)($in['provider'] ?? 'uji');
    if (!in_array($prov, ['uji', 'fonnte', 'wablas', 'callmebot', 'webhook'], true)) $prov = 'uji';
    $jam = (string)($in['jam_sentinel'] ?? '09:00');
    if (!preg_match('/^(\d{1,2}):(\d{2})$/', $jam, $m)) $jam = '09:00';
    else $jam = sprintf('%02d:%02d', min(23, (int)$m[1]), (int)$m[2]);
    $out = [
        'aktif' => ((int)($in['aktif'] ?? 0) === 1) ? 1 : 0,
        'provider' => $prov,
        'token' => mb_substr(trim((string)($in['token'] ?? '')), 0, 200),
        'url_webhook' => filter_var(trim((string)($in['url_webhook'] ?? '')), FILTER_VALIDATE_URL) ?: '',
        'wa_pemilik' => mb_substr(preg_replace('/\D/', '', (string)($in['wa_pemilik'] ?? '')), 0, 16),
        'jadwal_rekap' => min(28, max(1, (int)($in['jadwal_rekap'] ?? 1))),
        'jam_sentinel' => $jam,
        'sentinel' => ((int)($in['sentinel'] ?? 0) === 1) ? 1 : 0,
        'rekap' => ((int)($in['rekap'] ?? 0) === 1) ? 1 : 0,
        'disimpan' => date('Y-m-d H:i'),
    ];
    $php = "<?php\n/* v13.0.0 OTOMASI — pengaturan gateway WhatsApp (RAHASIA: di-gitignore, tak pernah ke Git) */\nreturn " . var_export($out, true) . ";\n";
    $ok = @file_put_contents(SP_BASE_DIR . '/data/wa-gateway.php', $php, LOCK_EX) !== false;
    if ($ok) {
        sp_wa_settings(true); /* segarkan cache statis — save langsung berlaku */
        sp_wa_audit('simpan pengaturan', $out['provider'] . ' · aktif=' . $out['aktif'] . ' · rekap=' . $out['rekap'] . ' · sentinel=' . $out['sentinel']);
    }
    return [$ok, $ok ? 'Pengaturan otomasi tersimpan.' : 'Gagal menulis data/wa-gateway.php — cek izin folder data/.'];
}

/* ---------- pengirim: 4 provider + mode uji ---------- */
function sp_wa_send($wa, $pesan) {
    $wa = preg_replace('/\D/', '', (string)$wa);
    $pesan = trim((string)$pesan);
    if ($wa === '' || $pesan === '') return [false, 'Nomor/pesan kosong.'];
    if (mb_strlen($pesan) > 4000) $pesan = mb_substr($pesan, 0, 4000) . '…';
    $s = sp_wa_settings();
    if ((int)$s['aktif'] !== 1) return [false, 'Gateway WA belum diaktifkan (tab 🤖 Otomasi).'];
    if ($s['provider'] === 'uji') {
        $f = SP_BASE_DIR . '/data/tmp/wa-uji.jsonl';
        if (!is_dir(dirname($f))) @mkdir(dirname($f), 0775, true);
        @file_put_contents($f, json_encode(['t' => date('c'), 'wa' => $wa, 'pesan' => $pesan], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
        return [true, 'Terkirim (mode UJI — tercatat di data/tmp/wa-uji.jsonl)'];
    }
    $url = ''; $post = null; $hdr = [];
    if ($s['provider'] === 'fonnte') {
        $url = 'https://api.fonnte.com/send';
        $post = http_build_query(['target' => $wa, 'message' => $pesan]);
        $hdr = ['Authorization: ' . $s['token']];
    } elseif ($s['provider'] === 'wablas') {
        $url = 'https://console.wablas.com/api/send-message?token=' . rawurlencode($s['token']);
        $post = http_build_query(['target' => $wa, 'message' => $pesan]);
    } elseif ($s['provider'] === 'callmebot') {
        $url = 'https://api.callmebot.com/whatsapp.php?phone=' . rawurlencode($wa) . '&text=' . rawurlencode($pesan) . '&apikey=' . rawurlencode($s['token']);
    } elseif ($s['provider'] === 'webhook') {
        $url = (string)$s['url_webhook'];
        $post = json_encode(['target' => $wa, 'message' => $pesan], JSON_UNESCAPED_UNICODE);
        $hdr = ['Content-Type: application/json'];
    } else {
        return [false, 'Provider tidak dikenal.'];
    }
    if ($url === '') return [false, 'URL/token gateway belum diisi.'];
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_HTTPHEADER => $hdr, CURLOPT_USERAGENT => 'SemestaPerdana/13',
    ]);
    if ($post !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    $res = curl_exec($ch);
    $err = (string)curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $ok = ($res !== false && $code >= 200 && $code < 300);
    sp_wa_audit('kirim WA', $s['provider'] . ' · +' . substr($wa, 0, 8) . '… · HTTP ' . $code . ($err !== '' ? ' · ' . $err : ''));
    return [$ok, $ok ? 'Terkirim ke +' . $wa . ' (HTTP ' . $code . ').' : 'GAGAL ke +' . $wa . ' — HTTP ' . $code . ($err !== '' ? ' · ' . $err : ' — cek token/provider di tab Otomasi')];
}

/* ---------- komposer pesan ---------- */
function sp_wa_pesan_rekap($bulan, $k, $rep = null) {
    if ($rep === null) $rep = sp_abs_rekap($bulan);
    $row = null;
    foreach ((array)$rep as $r) if ((string)$r['kode'] !== '' && (string)$r['kode'] === (string)$k['kode']) { $row = $r; break; }
    if ($row === null) return null;
    $nm = (string)$k['nama'];
    $telatTxt = ((int)$row['telat_kali'] > 0) ? ((int)$row['telat_kali'] . '× (' . (int)$row['telat_menit'] . ' menit)') : '0× — tepat waktu, bagus!';
    $t = "*REKAP KEHADIRAN $bulan*\n*SEMESTA PERDANA* — kartu " . $k['kode'] . "\n\n"
        . "Halo *$nm*, ini rekap kehadiranmu bulan $bulan:\n\n"
        . "✅ Hadir: " . (int)$row['HADIR'] . " hari\n"
        . "⏰ Telat: $telatTxt\n"
        . "📄 Izin: " . (int)$row['IZIN'] . " hari\n"
        . "🤒 Sakit: " . (int)$row['SAKIT'] . " hari\n"
        . "🌴 Cuti: " . (int)$row['CUTI'] . " hari\n"
        . "❌ Alpha: " . (int)$row['ALPHA'] . " hari\n"
        . "⌛ Total jam kerja: " . number_format((int)$row['kerja_menit'] / 60, 1, ',', '.') . " jam\n\n"
        . "Angka otomatis dari mesin absensi — kurang pas? Bilang admin, koreksi manual bisa kapan pun.\n"
        . "Terima kasih atas kerjamu bulan ini 🙏 *SEMESTA PERDANA — SATU CAHAYA*";
    return ['pesan' => $t, 'row' => $row];
}
function sp_wa_pesan_rekap_pemilik($bulan, $rep = null) {
    if ($rep === null) $rep = sp_abs_rekap($bulan);
    if (!$rep) return null;
    $tot = ['HADIR' => 0, 'IZIN' => 0, 'SAKIT' => 0, 'CUTI' => 0, 'ALPHA' => 0];
    $menit = 0;
    foreach ((array)$rep as $r) { foreach ($tot as $s2 => $v) $tot[$s2] += (int)$r[$s2]; $menit += (int)$r['kerja_menit']; }
    $t = "*REKAP TIM — $bulan*\n*SEMESTA PERDANA*\n\n";
    foreach ((array)$rep as $r) {
        $t .= '• ' . $r['kode'] . ' ' . $r['nama'] . ': ✅' . (int)$r['HADIR'] . ' ⏰' . (int)$r['telat_kali'] . ' 📄' . (int)$r['IZIN'] . ' 🤒' . (int)$r['SAKIT'] . ' 🌴' . (int)$r['CUTI'] . ' ❌' . (int)$r['ALPHA'] . ' · ' . number_format((int)$r['kerja_menit'] / 60, 1, ',', '.') . "j\n";
    }
    $t .= "\nTotal: hadir " . $tot['HADIR'] . ", izin " . $tot['IZIN'] . ", sakit " . $tot['SAKIT'] . ", cuti " . $tot['CUTI'] . ", alpha " . $tot['ALPHA'] . " · jam kerja tim " . number_format($menit / 60, 1, ',', '.') . " jam.\n— dikirim otomatis oleh mesin Otomasi 2045";
    return $t;
}
function sp_wa_pesan_sentinel($tgl, $nowTs = null) {
    $pri = sp_stock_primary();
    if ($pri === null || !sp_abs_ensure($pri)) return null;
    $pdo = sp_stock_pdo_for($pri);
    $baris = [];
    try {
        $kry = sp_abs_karyawan_list(true);
        if (!$kry) return null;
        $q = $pdo->prepare('SELECT karyawan_id FROM sp_absensi WHERE tanggal = ? AND jam_masuk != \'\'');
        $q->execute([(string)$tgl]);
        foreach ((array)$q->fetchAll() as $r) $baris[(int)$r['karyawan_id']] = true;
    } catch (Throwable $e) { sp_wa_audit('sentinel err', $e->getMessage()); return null; }
    $kry = sp_abs_karyawan_list(true);
    $belum = [];
    foreach ((array)$kry as $k) if (!isset($baris[(int)$k['id']])) $belum[] = (string)$k['kode'] . ' ' . (string)$k['nama'];
    if (!$belum) return null;
    $jamSekarang = date('H:i', $nowTs === null ? time() : (int)$nowTs);
    $t = "🌅 *SENTINEL PAGI — $tgl*\nBelum absen MASUK per $jamSekarang:\n\n";
    foreach ($belum as $b) $t .= "• $b\n";
    $t .= "\nCek /cms/absensi — mungkin mereka terlambat, mungkin lupa absen 😅\n— mesin Otomasi 2045";
    return ['pesan' => $t, 'belum' => $belum];
}

/* ---------- kirim rekap bulan (tick otomatis + tombol manual) ---------- */
function sp_wa_kirim_rekap_bulan($bulan, $otomatis = false) {
    $s = sp_wa_settings();
    if ((int)$s['aktif'] !== 1) return ['kirim' => 0, 'sukses' => 0, 'gagal' => 0, 'ringkas' => 'Gateway nonaktif — aktifkan di tab 🤖 Otomasi.', 'detail' => []];
    $dirS = SP_BASE_DIR . '/data/tmp/wa-state';
    if (!is_dir($dirS)) @mkdir($dirS, 0775, true);
    $lockF = $dirS . '/rekap-' . $bulan . '.lock';
    if (is_file($lockF) && (time() - (int)@filemtime($lockF)) < 600) {
        return ['kirim' => 0, 'sukses' => 0, 'gagal' => 0, 'ringkas' => 'Masih berjalan / baru saja dijalankan (kunci 10 menit).', 'detail' => []];
    }
    @file_put_contents($lockF, date('c'), LOCK_EX);
    $rep = sp_abs_rekap($bulan);
    $kry = sp_abs_karyawan_list(true);
    $sukses = 0; $gagal = 0; $kirim = 0; $detail = [];
    foreach ((array)$kry as $k) {
        $wa = (string)($k['wa'] ?? '');
        if ($wa === '') continue;
        $p = sp_wa_pesan_rekap($bulan, $k, $rep);
        if ($p === null) continue;
        $kirim++;
        [$ok, $msg] = sp_wa_send($wa, $p['pesan']);
        if ($ok) $sukses++; else $gagal++;
        $detail[] = (string)$k['kode'] . ': ' . ($ok ? 'OK' : $msg);
    }
    if ($s['wa_pemilik'] !== '') {
        $pl = sp_wa_pesan_rekap_pemilik($bulan, $rep);
        if ($pl !== null) { $kirim++; [$ok, $msg] = sp_wa_send($s['wa_pemilik'], $pl); $ok ? $sukses++ : $gagal++; }
    }
    sp_wa_audit($otomatis ? 'rekap otomatis' : 'rekap manual', $bulan . ' · sukses ' . $sukses . ' · gagal ' . $gagal);
    return ['kirim' => $kirim, 'sukses' => $sukses, 'gagal' => $gagal, 'ringkas' => $sukses . ' terkirim, ' . $gagal . ' gagal', 'detail' => $detail];
}

/* ---------- TICK: panggil dari index.php tiap permintaan ----------
   Langkah pertama = baca state hari (murah). $nowTs utk pengujian. */
function sp_wa_tick($nowTs = null) {
    $now = $nowTs === null ? time() : (int)$nowTs;
    $dirS = SP_BASE_DIR . '/data/tmp/wa-state';
    if (!is_dir($dirS)) @mkdir($dirS, 0775, true);
    $fHari = $dirS . '/hari.json';
    $hari = date('Y-m-d', $now);
    $stH = @json_decode((string)@file_get_contents($fHari), true);
    if (is_array($stH) && ($stH['hari'] ?? '') === $hari) return; /* hari ini sudah dicek — 0 biaya */
    $s = sp_wa_settings();
    $dilakukan = [];
    /* 1) SENTINEL PAGI — sekali per hari, permintaan pertama setelah jam_sentinel */
    if ((int)$s['aktif'] === 1 && (int)$s['sentinel'] === 1 && $s['wa_pemilik'] !== '' && date('H:i', $now) >= $s['jam_sentinel']) {
        $sent = sp_wa_pesan_sentinel(date('Y-m-d', $now), $now);
        if ($sent !== null) {
            [$ok, $p] = sp_wa_send($s['wa_pemilik'], $sent['pesan']);
            $dilakukan[] = 'sentinel: ' . ($ok ? 'terkirim (' . count($sent['belum']) . ' orang)' : $p);
        } else {
            $dilakukan[] = 'sentinel: semua karyawan aktif sudah absen masuk / belum ada karyawan';
        }
    }
    /* 2) REKAP BULANAN — mulai tanggal jadwal, untuk bulan sebelumnya, sekali per bulan */
    if ((int)$s['aktif'] === 1 && (int)$s['rekap'] === 1 && (int)date('j', $now) >= (int)$s['jadwal_rekap']) {
        $bulan = date('Y-m', $now - 86400);
        $stR = @json_decode((string)@file_get_contents($dirS . '/rekap.json'), true);
        if (!is_array($stR) || ($stR['bulan'] ?? '') !== $bulan) {
            $h = sp_wa_kirim_rekap_bulan($bulan, true);
            @file_put_contents($dirS . '/rekap.json', json_encode(['bulan' => $bulan, 'ringkas' => $h['ringkas'], 'detail' => $h['detail'], 't' => date('c', $now)], JSON_UNESCAPED_UNICODE), LOCK_EX);
            $dilakukan[] = 'rekap ' . $bulan . ': ' . $h['ringkas'];
        }
    }
    @file_put_contents($fHari, json_encode(['hari' => $hari, 'aksi' => $dilakukan, 't' => date('c', $now)], JSON_UNESCAPED_UNICODE), LOCK_EX);
}
