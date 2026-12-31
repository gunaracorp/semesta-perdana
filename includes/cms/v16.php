<?php
/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   includes/cms/v16.php — dispatcher AKSI POST & AJAX CMS (dipanggil
   pages/cms.php SETELAH pemeriksaan login + CSRF + kunci layar).

   Semua aksi v16: tugas, obrolan, notifikasi, keamanan (auto-kunci,
   2FA), mode pemeliharaan, manajemen cadangan, pencarian global.
   Ditulis terpisah agar pages/cms.php tetap ramping.
   ============================================================ */

/* ---------- util ---------- */
/* url() + query string aman (memperhitungkan ?lang= pada bahasa non-default) */
function sp_cms16_u($path, $qs = '') {
    $u = url($path);
    if ($qs === '') return $u;
    return $u . (strpos($u, '?') === false ? '?' : '&') . $qs;
}
function sp_cms16_json(array $j, $kode = 200) {
    http_response_code($kode);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* ---------- CARI GLOBAL: [menu, nomor, karyawan, transaksi, tugas, artikel] ---------- */
function sp_cms16_cari($q) {
    $q = trim((string)$q);
    $out = ['menu' => [], 'nomor' => [], 'karyawan' => [], 'transaksi' => [], 'tugas' => [], 'artikel' => []];
    if (mb_strlen($q) < 2) return $out;
    $max = 6;
    /* menu & halaman */
    foreach (sp_ui_menu() as $g) foreach ($g['items'] as $it) {
        $hit = mb_stripos($it['label'], $q) !== false || mb_stripos($g['label'], $q) !== false;
        if ($hit && count($out['menu']) < $max) $out['menu'][] = ['label' => $it['label'], 'sub' => $g['label'], 'url' => url('/cms/' . $it['tab'])];
        if (!empty($it['kids']) && count($out['menu']) < $max) foreach ($it['kids'] as $kd) {
            if (mb_stripos($kd['label'], $q) !== false) $out['menu'][] = ['label' => $kd['label'], 'sub' => $it['label'] . ' — ' . $g['label'], 'url' => url($kd['url'])];
        }
    }
    /* karyawan */
    foreach (sp_abs_karyawan_list(false) as $k) {
        if (mb_stripos((string)$k['nama'], $q) !== false || stripos((string)$k['kode'], $q) !== false) $out['karyawan'][] = ['label' => (string)$k['nama'], 'sub' => (string)$k['kode'] . ((string)$k['jabatan'] !== '' ? ' · ' . (string)$k['jabatan'] : ''), 'url' => url('/cms/absensi?v=profil&id=' . (int)$k['id'])];
    }
    $out['karyawan'] = array_slice($out['karyawan'], 0, $max);
    /* nomor & transaksi — hanya bila ada digit (≥3) */
    $dg = preg_replace('/\D/', '', $q);
    if (strlen($dg) >= 3) {
        require_once SP_BASE_DIR . '/includes/sp_stock.php';
        $f = sp_db_filters_from(['q' => $dg]);
        [$rows] = sp_db_search($f, $max, 0);
        foreach ((array)$rows as $r) $out['nomor'][] = ['label' => fnum((string)$r['nomor']), 'sub' => 'Rp ' . number_format((int)$r['harga'], 0, ',', '.') . ' · ' . e($r['status']), 'url' => url('/cms/database?v=edit&id=' . (int)$r['id'])];
        require_once SP_BASE_DIR . '/includes/sp_finance.php';
        [$rowsF] = sp_fin_list(sp_fin_filters_from(['q' => $dg]), $max, 0);
        foreach ((array)$rowsF as $r) $out['transaksi'][] = ['label' => ((string)$r['nomor'] !== '' ? fnum((string)$r['nomor']) : '(tanpa nomor)') . ' · Rp ' . number_format((int)$r['harga'], 0, ',', '.'), 'sub' => (string)$r['jenis'] . ' · ' . (string)$r['tanggal'], 'url' => url('/cms/keuangan?v=kuitansi&id=' . (int)$r['id'])];
    }
    /* tugas */
    require_once SP_BASE_DIR . '/includes/sp_tugas.php';
    foreach (sp_tugas_board(30) as $kolom) foreach ($kolom as $t) if (mb_stripos($t['judul'], $q) !== false) $out['tugas'][] = ['label' => $t['judul'], 'sub' => sp_tugas_label($t['status']) . ' · ' . $t['prioritas'] . ($t['karyawan'] !== '' ? ' · ' . $t['karyawan'] : ''), 'url' => url('/cms/tugas')];
    $out['tugas'] = array_slice($out['tugas'], 0, $max);
    /* artikel */
    foreach (sp_article_auto() as $slug => $a) if (mb_stripos((string)$a['title'], $q) !== false) $out['artikel'][] = ['label' => (string)$a['title'], 'sub' => '/artikel/' . $slug, 'url' => url('/cms/artikel?edit=' . rawurlencode((string)$slug))];
    $out['artikel'] = array_slice($out['artikel'], 0, $max);
    return $out;
}

/* ---------- AJAX (keluar dengan JSON) ---------- */
function sp_cms16_ajax() {
    if (sp_auth_locked()) sp_cms16_json(['ok' => false, 'msg' => 'Layar terkunci.', 'locked' => 1], 423);
    $a = (string)$_GET['ajax'];
    $isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
    if ($isPost && !sp_cms_csrf_ok($_POST['csrf'] ?? '')) sp_cms16_json(['ok' => false, 'msg' => 'Token form tidak sah — muat ulang halaman.'], 403);
    /* v16.0.1: permintaan AJAX langsung tidak melewati kerangka → mesin wajib dimuat di sini
       (bug asap: 'notif'/'cari' fatal bila halaman dibuka langsung tanpa render shell) */
    require_once SP_BASE_DIR . '/includes/sp_absensi.php';
    require_once SP_BASE_DIR . '/includes/sp_notif.php';
    require_once SP_BASE_DIR . '/includes/sp_tugas.php';
    if ($a === 'cari') {
        $h = sp_cms16_cari((string)($_GET['q'] ?? ''));
        sp_cms16_json(['ok' => true, 'q' => (string)($_GET['q'] ?? ''), 'hasil' => $h, 'total' => array_sum(array_map('count', $h))]);
    }
    if ($a === 'pesan') {
        require_once SP_BASE_DIR . '/includes/sp_pesan.php';
        if ($isPost) {
            $msg = ''; $err = '';
            sp_cms16_action('pesan_kirim', $msg, $err, true);
            /* balikan baris terakhir utas utk gelembung instan */
            $kid = (int)($_POST['kid'] ?? 0);
            $th = $err === '' ? sp_pesan_thread($kid, (int)($_POST['after'] ?? 0)) : [];
            sp_cms16_json(['ok' => $err === '', 'msg' => $err !== '' ? $err : $msg, 'pesan' => $th]);
            return;
        }
        $kid = (int)($_GET['kid'] ?? 0);
        sp_cms16_json(['ok' => true, 'pesan' => sp_pesan_thread($kid, (int)($_GET['since'] ?? 0)), 'unread' => (int)sp_pesan_unread_pemilik()]);
    }
    if ($a === 'notif') {
        sp_cms16_json(['ok' => true, 'daftar' => array_slice(sp_notif_daftar(), 0, 8), 'unread' => (int)sp_notif_unread()]);
    }
    if ($a === 'tugas_move') {
        $msg = ''; $err = '';
        sp_cms16_action('tugas_move', $msg, $err);
        sp_cms16_json(['ok' => $err === '', 'msg' => $err !== '' ? $err : $msg], $err === '' ? 200 : 422);
    }
    sp_cms16_json(['ok' => false, 'msg' => 'Titik AJAX tidak dikenal.'], 404);
}

/* ---------- AKSI POST → true bila ditangani (isi $msg / $err byref) ---------- */
function sp_cms16_action($act, &$msg, &$err, $ajax = false) {
    require_once SP_BASE_DIR . '/includes/sp_notif.php';
    switch ((string)$act) {
        /* ---- TUGAS ---- */
        case 'tugas_add':
            require_once SP_BASE_DIR . '/includes/sp_tugas.php';
            [$ok, $p] = sp_tugas_add(['judul' => (string)($_POST['tugas_judul'] ?? ''), 'karyawan_id' => (int)($_POST['tugas_kid'] ?? 0),
                                      'prioritas' => (string)($_POST['tugas_pr'] ?? ''), 'jatuh_tempo' => (string)($_POST['tugas_tempo'] ?? ''), 'catatan' => (string)($_POST['tugas_catatan'] ?? '')]);
            $ok ? $msg = $p : $err = $p;
            return true;
        case 'tugas_set':
            require_once SP_BASE_DIR . '/includes/sp_tugas.php';
            $f = [];
            if (isset($_POST['tugas_judul'])) $f['judul'] = (string)$_POST['tugas_judul'];
            if (isset($_POST['tugas_catatan'])) $f['catatan'] = (string)$_POST['tugas_catatan'];
            if (isset($_POST['tugas_kid'])) $f['karyawan_id'] = (int)$_POST['tugas_kid'];
            if (isset($_POST['tugas_pr'])) $f['prioritas'] = (string)$_POST['tugas_pr'];
            if (isset($_POST['tugas_tempo'])) $f['jatuh_tempo'] = (string)$_POST['tugas_tempo'];
            [$ok, $p] = sp_tugas_set((int)($_POST['tugas_id'] ?? 0), $f);
            $ok ? $msg = $p : $err = $p;
            return true;
        case 'tugas_move':
            require_once SP_BASE_DIR . '/includes/sp_tugas.php';
            [$ok, $p] = sp_tugas_move((int)($_POST['tugas_id'] ?? 0), (string)($_POST['status'] ?? ''));
            $ok ? $msg = $p : $err = $p;
            return true;
        case 'tugas_del':
            require_once SP_BASE_DIR . '/includes/sp_tugas.php';
            [$ok, $p] = sp_tugas_del((int)($_POST['tugas_id'] ?? 0));
            $ok ? $msg = $p : $err = $p;
            return true;
        /* ---- OBROLAN ---- */
        case 'pesan_kirim':
            require_once SP_BASE_DIR . '/includes/sp_pesan.php';
            if (!sp_rate_limit('cms-pesan', 60, 60)) { $err = 'Terlalu cepat — jeda sebentar (maks 60 pesan/menit).'; return true; }
            [$ok, $p] = sp_pesan_kirim((int)($_POST['kid'] ?? 0), 'pemilik', (string)($_POST['isi'] ?? ''));
            $ok ? $msg = $p : $err = $p;
            if ($ok && empty($ajax)) { header('Location: ' . url('/cms/pesan?kid=' . (int)$_POST['kid']) . (strpos(url('/cms/pesan'), '?') === false ? '&' : '&') . 'terkirim=1'); exit; }
            return true;
        case 'pesan_hapus':
            require_once SP_BASE_DIR . '/includes/sp_pesan.php';
            [$ok, $p] = sp_pesan_hapus((int)($_POST['kid'] ?? 0));
            $ok ? $msg = $p : $err = $p;
            return true;
        /* ---- NOTIFIKASI ---- */
        case 'notif_baca':
            $id = (string)($_POST['notif_id'] ?? '');
            if ($id === 'semua') { $n = sp_notif_tandai_baca(); $msg = 'Semua notifikasi (' . (int)$n . ') ditandai dibaca.'; }
            else { sp_notif_tandai_baca($id); $msg = 'Notifikasi ditandai dibaca.'; }
            header('Location: ' . url('/cms/notifikasi') . (strpos(url('/cms/notifikasi'), '?') === false ? '?' : '&') . 'dibaca=1'); exit;
        /* ---- KEAMANAN: auto-kunci + 2FA ---- */
        case 'keamanan_set':
            $new = $GLOBALS['CFG'];
            $m = max(0, min(240, (int)($_POST['auto_lock_menit'] ?? 15)));
            $new['keamanan']['auto_lock_menit'] = $m;
            [$ok, $pesan] = sp_cms_write_php(SP_BASE_DIR . '/config.php', sp_cms16_config_text($new), 'Keamanan akses');
            $ok ? $msg = $pesan : $err = $pesan;
            if ($ok) sp_cms_redirect('/cms/sandi');
            return true;
        case 't2fa_gen':
            /* buat rahasia BARU (belum aktif) — diaktifkan setelah kode cocok */
            $auth = is_file(sp_cms_auth_file()) ? @include sp_cms_auth_file() : null;
            if (!is_array($auth) || empty($auth['hash'])) { $err = 'Kredensial CMS belum ada.'; return true; }
            $auth['totp_secret'] = sp_auth_totp_secret();
            $auth['totp_aktif'] = 0;
            [$ok, $pesan] = sp_auth_write($auth);
            $ok ? $msg = 'Rahasia baru dibuat — pindai QR, lalu masukkan kode 6 digit untuk mengaktifkan.' : $err = $pesan;
            return true;
        case 't2fa_aktif':
            $auth = is_file(sp_cms_auth_file()) ? @include sp_cms_auth_file() : null;
            if (!is_array($auth) || empty($auth['hash'])) { $err = 'Kredensial CMS belum ada.'; return true; }
            if (empty($auth['totp_secret'])) { $err = 'Belum ada rahasia — tekan "Buat rahasia" dulu.'; return true; }
            if (!sp_auth_totp_verify((string)$auth['totp_secret'], (string)($_POST['t2fa_kode'] ?? ''))) { $err = 'Kode 6 digit tidak cocok dengan rahasia ini — cek jam & coba lagi.'; return true; }
            $auth['totp_aktif'] = 1;
            [$ok, $pesan] = sp_auth_write($auth);
            $ok ? $msg = '2FA AKTIF — login CMS kini meminta kode dari aplikasi autentikator.' : $err = $pesan;
            if ($ok) { sp_notif_hapus_cache(); sp_cms_redirect('/cms/sandi'); }
            return true;
        case 't2fa_matikan':
            $auth = is_file(sp_cms_auth_file()) ? @include sp_cms_auth_file() : null;
            if (!sp_rate_limit('cms-2fa-off', 5, 600)) { $err = 'Terlalu banyak percobaan — tunggu 10 menit.'; return true; }
            if (!is_array($auth) || !password_verify((string)($_POST['pass_konfirm'] ?? ''), (string)($auth['hash'] ?? ''))) { $err = 'Sandi CMS salah — konfirmasi diperlukan untuk mematikan 2FA.'; return true; }
            $auth['totp_aktif'] = 0; $auth['totp_secret'] = '';
            [$ok, $pesan] = sp_auth_write($auth);
            $ok ? $msg = '2FA dimatikan — login kini cukup sandi. Simpan baik-baik.' : $err = $pesan;
            if ($ok) { sp_notif_hapus_cache(); sp_cms_redirect('/cms/sandi'); }
            return true;
        /* ---- MODE PEMELIHARAAN ---- */
        case 'maintenance_set':
            $new = $GLOBALS['CFG'];
            $new['maintenance'] = ['aktif' => isset($_POST['mt_aktif']) ? 1 : 0, 'pesan' => mb_substr(trim((string)($_POST['mt_pesan'] ?? '')), 0, 200), 'diperbarui' => date('Y-m-d H:i')];
            [$ok, $pesan] = sp_cms_write_php(SP_BASE_DIR . '/config.php', sp_cms16_config_text($new), 'Mode pemeliharaan');
            $ok ? $msg = $pesan . ($new['maintenance']['aktif'] ? ' Situs publik kini menampilkan halaman pemeliharaan (503).' : ' Situs publik kembali normal.') : $err = $pesan;
            if ($ok) { sp_notif_hapus_cache(); sp_cms_redirect('/cms/log'); }
            return true;
        /* ---- MANAJEMEN CADANGAN ---- */
        case 'backup_hapus':
            $nama = basename((string)($_POST['bak'] ?? ''));
            $f = SP_BASE_DIR . '/data/tmp/backups/' . $nama;
            if ($nama === '' || strpos($nama, '..') !== false || !is_file($f)) { $err = 'Berkas cadangan tidak ditemukan.'; return true; }
            if (@unlink($f)) { $msg = 'Cadangan ' . $nama . ' dihapus.'; if (function_exists('sp_log_error')) sp_log_error('cms: cadangan dihapus ' . $nama); } else $err = 'Gagal menghapus (izin?).';
            sp_notif_hapus_cache();
            return true;
        case 'backup_hapus_lama':
            $n = 0; $batas = time() - 30 * 86400;
            foreach ((glob(SP_BASE_DIR . '/data/tmp/backups/*') ?: []) as $f) if (is_file($f) && (int)@filemtime($f) < $batas && @unlink($f)) $n++;
            $msg = $n . ' cadangan berumur >30 hari dihapus.';
            sp_notif_hapus_cache();
            return true;
    }
    return false; /* bukan aksi v16 → lanjut ke rantai lama */
}
/* teks config.php yang ditulis ulang v16 (mengikuti pola save_config lama) */
function sp_cms16_config_text(array $new) {
    return "<?php\n/** SEMESTA PERDANA — konfigurasi situs\n * v16.0.0 — diedit lewat CMS pada " . date('d-m-Y H:i') . ".\n * Komentar lengkap & dokumentasi setiap kunci: lihat config.php di repositori\n * (https://github.com/gunaracorp/semesta-perdana). Tipe & struktur kunci\n * dipertahankan persis — aplikasi membaca kunci-kunci ini di seluruh situs.\n */\nreturn " . var_export($new, true) . ";\n";
}
