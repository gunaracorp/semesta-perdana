<?php
/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   scripts/sp_smoke_http.php — UJI ASAP HTTP (lapisan QA ke-3)

   Menjalankan alur NYATA lewat HTTP (tanpa browser) terhadap salinan
   situs yang berjalan, dengan DB TERISOLASI — jangan arahkan ke produksi:
   skrip ini membuat/menghapus data uji, menyalakan lalu mematikan
   mode pemeliharaan, 2FA, dan mengunci/membuka layar.

   Yang diuji: rute publik, gerbang masuk CMS, kerangka IMPERIUM, CSRF,
   tugas (kanban), pesan, nametag (Tugasku + Pesan), kunci layar, 2FA
   TOTP (RFC 6238), mode pemeliharaan 503, ekspor, keamanan akses.

   Pakai:
     php -S 127.0.0.1:8088 router-dev.php          (di salinan uji)
     php scripts/sp_smoke_http.php --base=http://127.0.0.1:8088 \
          --user=pemilik --pass=katasandi8 [--log=/tmp/server.log] [--fast]

   Keluar 0 bila semua lolos, 1 bila ada yang gagal, 2 bila argumen kurang.
   ============================================================ */

$opt = getopt('', ['base::', 'user::', 'pass::', 'log::', 'fast']);
$BASE = rtrim((string)($opt['base'] ?? getenv('SP_SMOKE_BASE') ?: 'http://127.0.0.1:8088'), '/');
$USER = (string)($opt['user'] ?? getenv('SP_SMOKE_USER') ?: 'pemilik');
$PASS = (string)($opt['pass'] ?? getenv('SP_SMOKE_PASS') ?: '');
$LOG = (string)($opt['log'] ?? '');
$FAST = isset($opt['fast']);
if ($PASS === '') { fwrite(STDERR, "Sandi CMS wajib: --pass=... (atau SP_SMOKE_PASS)\n"); exit(2); }

/* ---------- klien HTTP mini (stream context + topi cookie) ---------- */
final class SpSmokeHttp {
    private string $base;
    /** @var array<string,string> */
    private array $jar = [];
    /** @var array<string,string> */
    public array $hdr = [];
    public int $lastMs = 0;
    /** UA dikirim seperti browser; kosongkan utk menguji penjaga bot */
    public string $ua = 'Mozilla/5.0 (compatible; SpSmokeHttp/16; uji-asap)';

    function __construct(string $base) { $this->base = $base; }
    private function cookieLine(): string { $o = []; foreach ($this->jar as $k => $v) $o[] = $k . '=' . $v; return implode('; ', $o); }
    private function eatCookie(string $sc): void {
        $nv = explode('=', trim(explode(';', $sc)[0]), 2);
        if (count($nv) < 2) return;
        if ($nv[1] === '' || stripos($sc, 'expires=Thu, 01 Jan 1970') !== false) unset($this->jar[$nv[0]]); else $this->jar[$nv[0]] = $nv[1];
    }
    /* satu permintaan, TANPA mengikuti redirect */
    function raw(string $path, string $method = 'GET', ?array $data = null, array $extra = []): array {
        $body = null; $h = ['Accept-Language: id', 'Connection: close'];
        if ($this->ua !== '') $h[] = 'User-Agent: ' . $this->ua;
        if ($data !== null) { $body = http_build_query($data); $h[] = 'Content-Type: application/x-www-form-urlencoded'; }
        $ck = $this->cookieLine(); if ($ck !== '') $h[] = 'Cookie: ' . $ck;
        foreach ($extra as $k => $v) $h[] = $k . ': ' . $v;
        $ctx = stream_context_create(['http' => ['method' => $method, 'header' => implode("\r\n", $h), 'content' => $body,
            'ignore_errors' => true, 'timeout' => 240, 'follow_location' => 0, 'max_redirects' => 0]]);
        $t0 = microtime(true);
        $resp = @file_get_contents($this->base . $path, false, $ctx);
        $this->lastMs = (int)round((microtime(true) - $t0) * 1000);
        $lines = isset($http_response_header) && is_array($http_response_header) ? $http_response_header : [];
        $status = 0; $loc = ''; $this->hdr = [];
        foreach ($lines as $ln) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $ln, $m)) { $status = (int)$m[1]; continue; }
            $p = strpos($ln, ':'); if ($p === false) continue;
            $k = strtolower(substr($ln, 0, $p)); $v = trim(substr($ln, $p + 1));
            if ($k === 'location') $loc = $v;
            if ($k === 'set-cookie') $this->eatCookie($v);
            $this->hdr[$k] = $v;
        }
        return [$status, (string)$resp, $loc];
    }
    /* ikuti redirect 301/302/303 (sebagai GET, seperti browser) maksimal 4 */
    function go(string $path, string $method = 'GET', ?array $data = null): array {
        $n = 0; $chain = [];
        do {
            [$s, $b, $l] = $this->raw($path, $method, $data);
            $chain[] = $s . ' ' . preg_replace('/[?&]t=[0-9a-f]{32}/', '?t=…', $path);
            if ($s < 300 || $s > 399 || $l === '') break;
            $path = $this->toPath($l); $method = 'GET'; $data = null; $n++;
        } while ($n <= 4);
        return [$s, $b, $chain];
    }
    private function toPath(string $loc): string {
        if (preg_match('#^https?://#i', $loc)) { $u = parse_url($loc); return ($u['path'] ?? '/') . (isset($u['query']) ? '?' . $u['query'] : ''); }
        return $loc;
    }
    function header(string $k): string { return (string)($this->hdr[strtolower($k)] ?? ''); }
    function get(string $p): array { return $this->go($p); }
    function post(string $p, array $d): array { return $this->go($p, 'POST', $d); }
    function resetCookies(): void { $this->jar = []; }
}

/* ---------- rerangka uji ---------- */
$np = 0; $nf = 0; $fails = [];
function chk(bool $cond, string $label, string $detail = ''): bool {
    global $np, $nf, $fails;
    if ($cond) { $np++; echo "  PASS  $label\n"; return true; }
    $nf++; $fails[] = $label . ($detail !== '' ? ' — ' . mb_substr($detail, 0, 300) : '');
    echo "  FAIL  $label" . ($detail !== '' ? "\n        ↳ " . mb_substr(str_replace("\n", ' ', $detail), 0, 300) : '') . "\n";
    return false;
}
function phpErr(string $b): string {
    if (preg_match('/<b>(?:Warning|Notice|Deprecated|Fatal error|Parse error)<\/b>|<br \/>\s*(?:Warning|Notice|Deprecated|Fatal error)\s*(?:\(|:)/i', $b, $m)) {
        $p = strpos($b, $m[0]);
        return trim(preg_replace('/\s+/', ' ', strip_tags(mb_substr($b, max(0, $p - 80), 260))));
    }
    return '';
}
function csrfOf(string $html): string { return preg_match('/name="csrf" value="([a-f0-9]{32})"/', $html, $m) ? $m[1] : ''; }
function jsonOf(string $b): array { $j = json_decode($b, true); return is_array($j) ? $j : []; }

/* ---------- TOTP mandiri (untuk uji 2FA) + swa-verifikasi vektor RFC 6238 ---------- */
function b32dec(string $s): string {
    $bits = '';
    foreach (str_split(strtoupper(rtrim($s, '='))) as $c) { $v = strpos('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567', $c); if ($v !== false) $bits .= str_pad(decbin($v), 5, '0', STR_PAD_LEFT); }
    $out = ''; foreach (str_split($bits, 8) as $byte) if (strlen($byte) === 8) $out .= chr(bindec($byte));
    return $out;
}
function totpAt(string $secret, int $ts): string {
    $bin = pack('N', 0) . pack('N', intdiv($ts, 30));
    $h = hash_hmac('sha1', $bin, b32dec($secret), true);
    $o = ord($h[19]) & 0x0F;
    $code = ((ord($h[$o]) & 0x7F) << 24) | (ord($h[$o + 1]) << 16) | (ord($h[$o + 2]) << 8) | ord($h[$o + 3]);
    return str_pad((string)($code % 1000000), 6, '0', STR_PAD_LEFT);
}

$tAll = microtime(true);
$logStart = $LOG !== '' && is_file($LOG) ? (int)filesize($LOG) : 0;
$C = new SpSmokeHttp($BASE);
$UNIK = substr(strtolower(bin2hex(random_bytes(3))), 0, 5);
$csrf = '';

/* token CSRF selalu diambil dari halaman terbaru (berubah setelah login/regenerasi sesi) */
function refreshCsrf(SpSmokeHttp $c): string {
    [, $b] = $c->get('/cms/cari');
    return csrfOf($b);
}

echo "SEMESTA PERDANA — uji asap HTTP v16 → $BASE\n";

/* ================= 1. PUBLIK ================= */
echo "\n[1] Halaman publik (tanpa login)\n";
[$s, $b] = $C->get('/');
chk($s === 200, 'beranda HTTP 200', "HTTP $s");
chk(strpos($b, '<html') !== false && strpos($b, 'SEMESTA PERDANA') !== false, 'beranda ter-render');
chk(strpos($C->header('content-security-policy'), "script-src 'self'") !== false, 'CSP diterbitkan');
chk(stripos($C->header('x-frame-options'), 'sameorigin') !== false, 'X-Frame-Options: SAMEORIGIN');
chk(phpErr($b) === '', 'beranda tanpa pesan error PHP', phpErr($b));
chk(strpos($b, 'sp-ui.css') === false, 'kit CMS (sp-ui) tidak dimuat di halaman publik');
if (!$FAST) {
    foreach (['/tentang', '/faq', '/kontak', '/artikel', '/cara-pembelian', '/riwayat-versi', '/statistik-harga', '/pasangan/4-digit',
        '/operator', '/warna', '/peruntukan', '/qris', '/promo', '/korporat', '/langganan', '/lencana', '/trending',
        '/tasikmalaya', '/privasi', '/ketentuan', '/izin', '/status', '/spin', '/bandingkan', '/sertifikat', '/toko',
        '/feed.json', '/rss.xml', '/sitemap.xml', '/robots.txt', '/sw.js', '/offline'] as $p) {
        [$s, $b] = $C->get($p); $bad = phpErr($b);
        chk($s === 200 && $bad === '', "publik $p → 200", "HTTP $s $bad");
    }
    /* tanpa parameter wajib → 4xx sah (bukan error server) */
    foreach (['/katalog', '/api/nomor', '/api/live', '/invoice', '/nomor/1'] as $p) {
        [$s, $b] = $C->get($p); $bad = phpErr($b);
        chk($s === 200 || ($s >= 400 && $s < 500), "publik $p tanpa error server", "HTTP $s $bad");
    }
}
[$s] = $C->get('/halaman-tidak-ada-' . $UNIK);
chk($s === 404, 'rute tak dikenal → 404', "HTTP $s");
/* penjaga bot: feed menolak klien tanpa User-Agent (v4.65.0) — kirim dengan UA kosong */
$C->ua = '';
[$s, $b] = $C->raw('/feed.json');
$C->ua = 'Mozilla/5.0 (compatible; SpSmokeHttp/16; uji-asap)';
chk($s === 403 && strpos($b, 'UA required') !== false, 'penjaga bot /feed.json tanpa UA → 403', "HTTP $s");
[$s, $b] = $C->get('/assets/css/sp-ui.css');
chk($s === 200 && strpos($b, '.sp-dark') !== false, 'aset sp-ui.css tersaji');
[$s, $b] = $C->get('/assets/js/sp-ui.js');
chk($s === 200 && strpos($b, 'spToast') !== false, 'aset sp-ui.js tersaji');

/* ================= 2. GERBANG MASUK ================= */
echo "\n[2] Gerbang masuk CMS\n";
[$s, $b] = $C->get('/cms');
chk($s === 200 && strpos($b, 'name="cms_user"') !== false, '/cms tanpa login → form masuk');
chk(strpos($b, 'sp-sidebar') === false, 'kerangka CMS tidak bocor ke pengunjung');
[, $b] = $C->get('/cms/dashboard');
chk(strpos($b, 'name="cms_user"') !== false, '/cms/dashboard tanpa login → form masuk');
[, $b] = $C->get('/cms?ajax=notif');
chk(strpos($b, '"unread"') === false, 'AJAX tanpa login tidak membocorkan data');
$csrf = csrfOf($b);
[, $b] = $C->post('/cms', ['cms_action' => 'login', 'csrf' => $csrf, 'cms_user' => $USER, 'cms_pass' => 'salah-sandi-8']);
chk(strpos($b, 'Username atau password salah') !== false, 'sandi salah ditolak');
if (strpos($b, 'Terlalu banyak') !== false) echo "  (catatan: batas percobaan login tercapai — hapus data/tmp/ratelimit di salinan uji)\n";
$csrf = csrfOf($b);
[$s, $b, $chain] = $C->post('/cms', ['cms_action' => 'login', 'csrf' => $csrf, 'cms_user' => $USER, 'cms_pass' => $PASS]);
chk($s === 200 && strpos($b, 'sp-sidebar') !== false, 'login benar → dasbor', implode(' → ', $chain) . ' ' . strip_tags(mb_substr($b, 0, 0)) . phpErr($b));
if (strpos($b, 'name="cms_user"') !== false) { echo "\nAba: login gagal — hentikan uji.\n"; exit(1); }
foreach (['id="spCfg"', 'id="spCfgBtn"', 'id="spLockForm"', 'id="spToasts"', 'id="spSearchDlg"', 'id="spDialog"', 'id="spNotifDrop"', 'id="spUserDrop"', 'window.SP_UI'] as $id) {
    chk(strpos($b, $id) !== false, "kerangka: $id hadir");
}
chk(strpos($b, 'sp-tl') !== false && strpos($b, 'sp-dash-3') !== false, 'dasbor: linimasa + 3 widget (todo, kalender mini, obrolan)');
chk((int)preg_match_all('/<script[^>]+src=/', $b) >= 1 && strpos($b, 'sp-ui.js') !== false, 'sp-ui.js dimuat');
$csrf = csrfOf($b);
chk($csrf !== '', 'token CSRF tersedia');

/* ================= 3. SAPU SEMUA TAB ================= */
echo "\n[3] Sapu semua tab CMS\n";
$tabs = ['dashboard', 'keuangan', 'stok', 'database', 'nomor', 'absensi', 'artikel', 'pengaturan', 'otomasi', 'tampilan', 'sandi', 'log',
         'tugas', 'kalender', 'pesan', 'notifikasi', 'cari'];
$berat = [];
foreach ($tabs as $t) {
    [$s, $b] = $C->get('/cms/' . $t); $bad = phpErr($b);
    chk($s === 200 && $bad === '' && strpos($b, 'sp-navbar') !== false, "tab /cms/$t → 200 + kerangka", "HTTP $s $bad");
    if ($C->lastMs > 2500) $berat[] = "$t {$C->lastMs}ms";
}
if ($berat) echo '  (waktu respon > 2,5 detik: ' . implode(', ', $berat) . ")\n";
[, $b] = $C->get('/cms/absensi?v=karyawan');
chk(strpos($b, 'name="cms_action" value="abs_karyawan_add"') !== false, 'daftar karyawan + form tambah');
[, $b] = $C->get('/cms/sandi');
chk(strpos($b, 'Kunci layar otomatis') !== false && strpos($b, 'Verifikasi dua langkah') !== false, 'tab Sandi: auto-kunci + 2FA');
[, $b] = $C->get('/cms/log');
chk(strpos($b, 'Mode pemeliharaan situs') !== false && strpos($b, 'Manajer cadangan') !== false, 'tab Log: pemeliharaan + manajer cadangan + ruang');
[, $b] = $C->get('/cms/tampilan');
chk(strpos($b, 'id="spCfgBtn"') !== false && strpos($b, 'name="accent"') !== false, 'tab Tampilan: preset aksen + buka customizer');
[, $b] = $C->get('/cms/keuangan?v=transaksi');
chk(strpos($b, 'data-range="bulan"') !== false && strpos($b, 'data-range="bulanlalu"') !== false, 'keuangan: tombol rentang cepat');
[, $b] = $C->get('/cms/keuangan?v=harian');
chk(strpos($b, 'sp-navbar') !== false, 'keuangan: laporan harian ter-render');
[, $b] = $C->get('/cms/keuangan?v=bulanan');
chk(strpos($b, 'sp-navbar') !== false, 'keuangan: laporan bulanan ter-render');
[, $b] = $C->get('/cms/kalender?bulan=' . date('Y-m'));
chk(strpos($b, 'sp-cal-day') !== false && strpos($b, 'export=kalender') !== false, 'kalender: kisi hari + tautan iCal');
[, $b] = $C->get('/cms/kalender?tgl=' . date('Y-m-d'));
chk(strpos($b, date('d-m-Y')) !== false, 'kalender: rincian hari');
[, $b] = $C->get('/cms/notifikasi?lvl=tinggi');
chk(strpos($b, 'name="cms_action" value="notif_baca"') !== false, 'notifikasi: filter tinggi + tandai dibaca');
[, $b] = $C->get('/cms/cari?q=0812');
chk(strpos($b, '<main') !== false || strpos($b, 'id="spKonten"') !== false, 'cari: halaman hasil tanpa-JS');

/* ---- ekspor ---- */
[$s, $b] = $C->get('/cms/tugas?export=tugas');
chk($s === 200 && stripos($C->header('content-type'), 'csv') !== false, 'ekspor tugas CSV', "HTTP $s " . $C->header('content-type'));
[$s, $b] = $C->get('/cms/kalender?export=kalender&bulan=' . date('Y-m'));
chk($s === 200 && strpos($b, 'BEGIN:VCALENDAR') !== false && stripos($C->header('content-type'), 'calendar') !== false, 'ekspor kalender iCal', "HTTP $s " . $C->header('content-type'));
[$s] = $C->get('/cms/log?export=backup&f=berkas-tak-ada');
chk($s === 404, 'ekspor cadangan tak dikenal → 404', "HTTP $s");
[$s] = $C->get('/cms/log?export=backup&f=' . rawurlencode('../../config.php'));
chk($s === 404, 'ekspor cadangan traversal → ditolak', "HTTP $s");

/* ================= 4. CSRF ================= */
echo "\n[4] Perlindungan CSRF\n";
[, $b] = $C->post('/cms/tugas', ['cms_action' => 'tugas_add', 'csrf' => str_repeat('0', 32), 'tugas_judul' => 'Serangan CSRF ' . $UNIK, 'tugas_pr' => 'TINGGI']);
chk(strpos($b, 'Token form tidak sah') !== false, 'POST token palsu ditolak');
chk(strpos($b, 'Serangan CSRF ' . $UNIK) === false, 'tidak ada data tersimpan dari POST palsu');
[$s, $b] = $C->raw('/cms/tugas?ajax=tugas_move', 'POST', ['ajax' => 'tugas_move', 'csrf' => 'salah', 'tugas_id' => 1, 'status' => 'SELESAI']);
$j = jsonOf($b);
chk($s === 403 && array_key_exists('ok', $j) && !$j['ok'], 'AJAX POST token palsu → 403 JSON', "HTTP $s " . mb_substr($b, 0, 120));
[, $b] = $C->post('/cms/log', ['cms_action' => 'maintenance_set', 'csrf' => 'salah', 'mt_aktif' => '1']);
[$s] = $C->get('/halaman-apa-aja-' . $UNIK);
[$s2] = $C->get('/');
chk($s2 !== 503, 'pemeliharaan TIDAK menyala dari POST tanpa CSRF', "HTTP $s2");

/* ================= 5. TUGAS (KANBAN) ================= */
echo "\n[5] Tugas / kanban\n";
$csrf = refreshCsrf($C);
$judul = 'Tugas uji asap ' . $UNIK;
[, $b, $chain] = $C->post('/cms/tugas', ['cms_action' => 'tugas_add', 'csrf' => $csrf, 'tugas_judul' => $judul, 'tugas_kid' => 0,
    'tugas_pr' => 'TINGGI', 'tugas_tempo' => date('Y-m-d', time() + 86400), 'tugas_catatan' => 'catatan uji']);
chk(implode(',', $chain) === '200 /cms/tugas' && strpos($b, $judul) !== false, 'tambah tugas → muncul di papan', implode(' → ', $chain));
[$s, $b] = $C->get('/cms/tugas?export=tugas');
chk(strpos($b, $judul) !== false, 'tugas baru ikut dalam ekspor CSV');
[, $b] = $C->get('/cms/tugas');
$pos = strpos($b, $judul);
$seg = $pos !== false ? substr($b, max(0, $pos - 6000), 7000) : '';
preg_match_all('/name="tugas_id" value="(\d+)"/', $seg, $mId);
$tid = (int)(count($mId[1]) ? end($mId[1]) : 0);
/* pilih ID yang kartunya memuat judul: cari form pindah SETELAH judul */
if ($pos !== false) { $after = substr($b, $pos, 9000); if (preg_match('/name="tugas_id" value="(\d+)"/', $after, $mm)) $tid = (int)$mm[1]; }
chk($tid > 0, "ID tugas terbaca dari papan (#$tid)");
if ($tid <= 0) { echo "\nAba: ID tugas tidak ditemukan — hentikan uji.\n"; exit(1); }
[, $b] = $C->get('/cms/kalender');
chk(strpos($b, 'Tugas') !== false && strpos($b, 'sp-cal-legend') !== false, 'kalender memuat legenda + tugas');
[$s, $b] = $C->raw('/cms/tugas?ajax=tugas_move', 'POST', ['ajax' => 'tugas_move', 'csrf' => $csrf, 'tugas_id' => $tid, 'status' => 'KERJAKAN']);
$j = jsonOf($b);
chk($s === 200 && !empty($j['ok']), 'AJAX pindah kolom → KERJAKAN', "HTTP $s " . mb_substr($b, 0, 200));
[$s, $b] = $C->raw('/cms/tugas?ajax=tugas_move', 'POST', ['ajax' => 'tugas_move', 'csrf' => $csrf, 'tugas_id' => $tid, 'status' => 'BOGUS']);
$j = jsonOf($b);
chk($s === 422 && empty($j['ok']), 'AJAX status tak sah → 422', "HTTP $s");
$csrf = refreshCsrf($C);
[, $b] = $C->post('/cms/tugas', ['cms_action' => 'tugas_set', 'csrf' => $csrf, 'tugas_id' => $tid, 'tugas_judul' => $judul . ' (diedit)', 'tugas_pr' => 'RENDAH']);
chk(strpos($b, $judul . ' (diedit)') !== false, 'ubah tugas (judul/prioritas)');
$YmJt = date('Y-m', time() + 86400); /* bulan jatuh tempo tugas uji (besok) */
[$s, $b] = $C->get('/cms/kalender?export=kalender&bulan=' . $YmJt);
chk(substr_count($b, 'BEGIN:VEVENT') >= 1 && substr($b, 0, 15) === 'BEGIN:VCALENDAR', 'iCal memuat peristiwa tugas', "HTTP $s " . substr_count($b, 'BEGIN:VEVENT') . ' VEVENT');
[, $b] = $C->get('/cms/kalender?bulan=' . $YmJt);
chk(strpos($b, $judul) !== false, 'kalender bulan jatuh tempo memuat tugas');
[, $b] = $C->get('/cms/cari?ajax=cari&q=' . rawurlencode($UNIK));
$j = jsonOf($b);
chk(!empty($j['ok']) && !empty($j['hasil']['tugas']), 'pencarian global menemukan tugas', mb_substr($b, 0, 200));
[, $b] = $C->get('/cms/cari?ajax=cari&q=' . rawurlencode('sand'));
$j = jsonOf($b);
chk(!empty($j['ok']) && !empty($j['hasil']['menu']), 'pencarian global menemukan menu');
[, $b] = $C->get('/cms/cari?ajax=cari&q=a');
$j = jsonOf($b);
chk(!empty($j['ok']) && empty($j['hasil']['menu']) && array_sum(array_map('count', $j['hasil'])) === 0, 'pencarian < 2 karakter → kosong');
$csrf = refreshCsrf($C);
[, $b] = $C->post('/cms/tugas', ['cms_action' => 'tugas_del', 'csrf' => $csrf, 'tugas_id' => $tid]);
chk(strpos($b, $judul . ' (diedit)') === false, 'hapus tugas');
[, $b] = $C->get('/cms/tugas');
chk(strpos($b, 'tugas-audit') !== false || strpos($b, 'pindah tugas') !== false || strpos($b, 'Riwayat') !== false, 'papan memuat jejak audit tugas');

/* ================= 6. KARYAWAN + PESAN ================= */
echo "\n[6] Karyawan & pesan\n";
$csrf = refreshCsrf($C);
$namaK = 'Uji Asap ' . $UNIK;
[, $b] = $C->post('/cms/absensi', ['cms_action' => 'abs_karyawan_add', 'csrf' => $csrf, 'abs_nama' => $namaK, 'abs_jabatan' => 'Uji', 'abs_wa' => '', 'abs_kode' => '']);
chk(strpos($b, $namaK) !== false, 'tambah karyawan uji');
[, $b] = $C->get('/cms/absensi?v=karyawan');
$pos = strpos($b, $namaK);
$kid = 0; $ktok = '';
if ($pos !== false) {
    $after = substr($b, $pos, 9000); $before = substr($b, max(0, $pos - 3000), 3000);
    if (preg_match('/v=profil&(?:amp;)?id=(\d+)/', $after . $before, $mk)) $kid = (int)$mk[1];
    if (preg_match('/nametag\?(?:amp;)?t=([0-9a-f]{32})/', $after . $before, $mt)) $ktok = $mt[1];
}
chk($kid > 0, "ID karyawan terbaca (#$kid)");
chk($ktok !== '', 'token nametag terbaca dari daftar');
if ($kid <= 0 || $ktok === '') { echo "\nAba: karyawan uji tidak terbaca — hentikan uji.\n"; exit(1); }
[, $b] = $C->get('/cms/absensi?v=profil&id=' . $kid);
chk(strpos($b, 'sp-pcard') !== false && strpos($b, $namaK) !== false, 'profil karyawan ter-render');
[$s, $b] = $C->get('/cms/keuangan?v=kuitansi&id=0');
chk($s === 200 && phpErr($b) === '', 'kuitansi ID 0 tidak fatal', "HTTP $s " . phpErr($b));
[, $b] = $C->get('/cms/pesan?kid=' . $kid);
chk(strpos($b, 'id="spChatThread"') !== false && strpos($b, 'data-kid="' . $kid . '"') !== false, 'tab Pesan: utas terbuka');
[, $b] = $C->get('/cms/pesan?ajax=pesan&kid=' . $kid . '&since=0');
$j = jsonOf($b);
chk(!empty($j['ok']) && isset($j['pesan']) && isset($j['unread']), 'AJAX pesan: utas + jumlah belum dibaca', mb_substr($b, 0, 200));
$csrf = refreshCsrf($C);
[$s, $b, $chain] = $C->post('/cms/pesan', ['cms_action' => 'pesan_kirim', 'csrf' => $csrf, 'kid' => $kid, 'isi' => 'Halo ' . $namaK . ', toko buka pukul 08.00 ya.']);
$terkirim = implode(' → ', $chain);
chk(strpos($terkirim, 'kid=' . $kid) !== false && strpos($terkirim, 'terkirim=1') !== false, 'kirim pesan (non-AJAX) → kembali ke utas', $terkirim);
[$s, $b] = $C->raw('/cms/pesan?ajax=pesan', 'POST', ['ajax' => 'pesan', 'csrf' => $csrf, 'cms_action' => 'pesan_kirim', 'kid' => $kid, 'isi' => 'Pesan kedua dari uji.']);
$j = jsonOf($b);
chk($s === 200 && !empty($j['ok']) && !empty($j['pesan']), 'kirim pesan (AJAX) → gelembung instan', mb_substr($b, 0, 200));
[, $b] = $C->get('/cms/pesan?ajax=pesan&kid=' . $kid . '&since=0');
$j = jsonOf($b);
chk(count($j['pesan'] ?? []) === 2 && ($j['pesan'][0]['dari'] ?? '') === 'pemilik', 'utas memuat 2 pesan dari pemilik');
$csrf = refreshCsrf($C);
[, $b] = $C->post('/cms/pesan', ['cms_action' => 'pesan_kirim', 'csrf' => $csrf, 'kid' => $kid, 'isi' => str_repeat('x', 501)]);
chk(strpos($b, '500') !== false || strpos($b, 'terlalu panjang') !== false || strpos($b, 'karakter') !== false, 'pesan > 500 karakter ditolak');

/* ================= 7. NAMETAG: TUGASKU + PESAN ================= */
echo "\n[7] Nametag karyawan (token)\n";
[, $b] = $C->get('/nametag?t=' . $ktok);
chk(strpos($b, $namaK) !== false && strpos($b, 'id="tugasku"') !== false && strpos($b, 'id="pesanku"') !== false, 'nametag: kartu + Tugasku + Pesan');
chk(strpos($b, 'Halo ' . $namaK) !== false && strpos($b, 'nt-them') !== false && strpos($b, 'Pemilik') !== false, 'pesan pemilik tampil sebagai gelembung');
[, $b] = $C->get('/cms/pesan?ajax=pesan&kid=' . $kid . '&since=0');
$j = jsonOf($b);
chk(!empty($j['pesan']) && (int)$j['pesan'][0]['dibaca'] === 1, 'pesan ditandai dibaca setelah karyawan membuka kartu');
[, $b] = $C->get('/nametag?t=' . $ktok . '-salah');
chk(strpos($b, 'tidak berlaku') !== false, 'token salah → kartu tidak berlaku');
[$s, $b, $chain] = $C->post('/nametag?t=' . $ktok, ['t' => $ktok, 'aksi' => 'pesan', 'isi' => 'Baik pemilik, saya catat.']);
chk($s === 200 && strpos($b, 'Pesan terkirim') !== false && strpos($b, 'Baik pemilik, saya catat.') !== false && strpos($b, 'nt-me') !== false, 'karyawan membalas pesan', implode(' → ', $chain));
[, $b] = $C->get('/cms/pesan?ajax=pesan');
$j = jsonOf($b);
chk(($j['unread'] ?? 0) >= 1, 'balasan karyawan terhitung belum dibaca pemilik');
[, $b] = $C->get('/cms?ajax=notif');
$j = jsonOf($b);
chk(!empty($j['ok']) && isset($j['daftar'], $j['unread']) && count($j['daftar']) >= 1, 'notifikasi: daftar + jumlah');
[, $b] = $C->post('/nametag?t=' . $ktok, ['t' => $ktok, 'aksi' => 'pesan', 'isi' => '']);
chk(strpos($b, 'Pesan terkirim') === false, 'pesan kosong ditolak');
[, $b] = $C->post('/nametag?t=' . $ktok, ['t' => $ktok, 'aksi' => 'entah']);
chk(strpos($b, 'Aksi tidak dikenal') !== false, 'aksi tak dikenal ditolak');
/* tugas untuk karyawan */
$csrf = refreshCsrf($C);
$judulK = 'Rapikan etalase ' . $UNIK;
[, $b] = $C->post('/cms/tugas', ['cms_action' => 'tugas_add', 'csrf' => $csrf, 'tugas_judul' => $judulK, 'tugas_kid' => $kid, 'tugas_pr' => 'SEDANG', 'tugas_tempo' => date('Y-m-d', time() + 3 * 86400), 'tugas_catatan' => '']);
chk(strpos($b, $judulK) !== false, 'pemilik menugaskan karyawan');
[, $b] = $C->get('/cms/absensi?v=profil&id=' . $kid);
chk(strpos($b, $judulK) !== false, 'profil karyawan memuat tugasnya');
[, $b] = $C->get('/nametag?t=' . $ktok);
chk(strpos($b, $judulK) !== false && strpos($b, '1 terbuka') !== false, 'Tugasku memuat tugas baru (1 terbuka)');
$after = substr($b, strpos($b, $judulK), 3000);
preg_match('/name="tugas_id" value="(\d+)"/', $after, $mk2);
$tidK = (int)($mk2[1] ?? 0);
chk($tidK > 0, "ID tugas karyawan terbaca (#$tidK)");
[$s, $b, $chain] = $C->post('/nametag?t=' . $ktok, ['t' => $ktok, 'aksi' => 'tugas_mulai', 'tugas_id' => $tidK]);
chk(strpos($b, 'Tugas mulai dikerjakan') !== false && strpos($b, 'Dikerjakan') !== false, 'karyawan memulai tugas → KERJAKAN', implode(' → ', $chain));
[, $b] = $C->get('/cms/tugas');
chk(strpos($b, 'KERJAKAN') !== false, 'papan pemilik mencerminkan status KERJAKAN');
$csrf = refreshCsrf($C);
[, $b] = $C->post('/cms/tugas', ['cms_action' => 'tugas_add', 'csrf' => $csrf, 'tugas_judul' => 'Tugas orang lain ' . $UNIK, 'tugas_kid' => 0, 'tugas_pr' => 'RENDAH', 'tugas_tempo' => '', 'tugas_catatan' => '']);
$after = substr($b, strpos($b, 'Tugas orang lain'), 6000);
preg_match('/name="tugas_id" value="(\d+)"/', $after, $mo);
$tidLain = (int)($mo[1] ?? 0);
[, $b] = $C->post('/nametag?t=' . $ktok, ['t' => $ktok, 'aksi' => 'tugas_selesai', 'tugas_id' => $tidLain]);
chk(strpos($b, 'bukan tugas Anda') !== false, 'karyawan TIDAK bisa menuntaskan tugas orang lain');
[$s, $b] = $C->post('/nametag?t=' . $ktok, ['t' => $ktok, 'aksi' => 'tugas_selesai', 'tugas_id' => $tidK]);
chk(strpos($b, 'Tugas ditandai selesai') !== false && strpos($b, $judulK) === false, 'karyawan menuntaskan tugas → hilang dari Tugasku');
if ($tidLain > 0) { $csrf = refreshCsrf($C); $C->post('/cms/tugas', ['cms_action' => 'tugas_del', 'csrf' => $csrf, 'tugas_id' => $tidLain]); }
[, $b] = $C->get('/nametag?t=' . $ktok);
chk(strpos($b, 'Tidak ada tugas terbuka') !== false, 'Tugasku kosong kembali');

/* ================= 8. KUNCI LAYAR ================= */
echo "\n[8] Kunci layar\n";
$csrf = refreshCsrf($C);
[, $b, $chain] = $C->post('/cms/dashboard', ['cms_action' => 'lock', 'csrf' => $csrf]);
chk(strpos(implode(' → ', $chain), '200 /cms/dashboard') !== false && strpos($b, 'id="spLockTitle"') !== false && strpos($b, 'name="cms_action" value="unlock"') !== false, 'kunci layar → layar kunci', implode(' → ', $chain));
chk(strpos($b, 'name="cms_action" value="tugas_add"') === false, 'layar kunci tidak memuat form aksi');
[$s, $b] = $C->get('/cms?ajax=notif');
chk($s === 423, 'AJAX saat terkunci → 423', "HTTP $s");
$csrf = refreshCsrf($C);
[, $b] = $C->post('/cms/tugas', ['cms_action' => 'tugas_add', 'csrf' => $csrf, 'tugas_judul' => 'Bobol kunci ' . $UNIK, 'tugas_pr' => 'RENDAH']);
chk(strpos($b, 'TERKUNCI') !== false, 'POST saat terkunci tertahan');
[, $b] = $C->post('/cms/dashboard', ['cms_action' => 'unlock', 'cms_pass' => 'salah-sandi-8']);
chk(strpos($b, 'id="spLockTitle"') !== false, 'sandi salah: tetap terkunci');
[, $b, $chain] = $C->post('/cms/dashboard', ['cms_action' => 'unlock', 'cms_pass' => $PASS]);
chk(strpos(implode(' → ', $chain), '30') !== false && strpos($b, 'sp-navbar') !== false && strpos($b, 'id="spLockTitle"') === false, 'sandi benar: layar terbuka', implode(' → ', $chain));

/* ================= 9. 2FA TOTP ================= */
echo "\n[9] Verifikasi dua langkah (2FA)\n";
chk(totpAt('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 59) === '287082', 'swa-uji TOTP = vektor RFC 6238 (SHA1, t=59)');
$csrf = refreshCsrf($C);
[, $b] = $C->post('/cms/sandi', ['cms_action' => 't2fa_gen', 'csrf' => $csrf]);
chk(strpos($b, '2FA NONAKTIF') !== false && preg_match('/data-copy="([A-Z2-7]{16,})"/', $b, $ms) === 1, 'buat rahasia 2FA → QR + kode manual');
$secret = $ms[1] ?? '';
if ($secret === '') { echo "\nAba: rahasia 2FA tidak terbaca — hentikan uji.\n"; exit(1); }
$csrf = refreshCsrf($C);
[, $b] = $C->post('/cms/sandi', ['cms_action' => 't2fa_aktif', 'csrf' => $csrf, 't2fa_kode' => '000000']);
chk(strpos($b, 'tidak cocok') !== false && strpos($b, '2FA NONAKTIF') !== false, 'kode 2FA salah ditolak');
$csrf = refreshCsrf($C);
[, $b, $chain] = $C->post('/cms/sandi', ['cms_action' => 't2fa_aktif', 'csrf' => $csrf, 't2fa_kode' => totpAt($secret, time())]);
chk(strpos($b, '2FA AKTIF') !== false, 'kode 2FA benar → aktif', implode(' → ', $chain));
[, $b] = $C->get('/cms/sandi');
chk(strpos($b, 'Matikan 2FA') !== false && strpos($b, 't2fa_matikan') !== false, 'tab Sandi: form matikan 2FA (konfirmasi sandi)');
$csrf = csrfOf($b);
[, $b, $chain] = $C->post('/cms/sandi', ['cms_action' => 'logout', 'csrf' => $csrf]);
chk(strpos($b, 'name="cms_user"') !== false, 'keluar → form masuk');
$csrf = csrfOf($b);
[, $b, $chain] = $C->post('/cms', ['cms_action' => 'login', 'csrf' => $csrf, 'cms_user' => $USER, 'cms_pass' => $PASS]);
chk(strpos(implode(' → ', $chain), '/cms?otp=1') !== false && strpos($b, 'name="cms_action" value="login_otp"') !== false, 'login 2 langkah: sandi benar → minta kode OTP', implode(' → ', $chain));
chk(strpos($b, 'sp-sidebar') === false, 'dasbor belum dibuka sebelum OTP');
$csrf = csrfOf($b);
[, $b] = $C->post('/cms', ['cms_action' => 'login_otp', 'csrf' => $csrf, 'cms_otp' => '000000']);
chk(strpos($b, 'tidak cocok') !== false && strpos($b, 'sp-sidebar') === false, 'OTP salah ditolak');
$csrf = csrfOf($b);
[, $b, $chain] = $C->post('/cms', ['cms_action' => 'login_otp', 'csrf' => $csrf, 'cms_otp' => totpAt($secret, time())]);
chk(strpos($b, 'sp-sidebar') !== false, 'OTP benar → dasbor', implode(' → ', $chain));
[$s, $b] = $C->get('/cms/sandi');
$csrf = csrfOf($b);
[, $b] = $C->post('/cms/sandi', ['cms_action' => 't2fa_matikan', 'csrf' => $csrf, 'pass_konfirm' => 'salah-sandi-8']);
chk(strpos($b, '2FA AKTIF') !== false, 'matikan 2FA dengan sandi salah ditolak');
$csrf = csrfOf($b);
[, $b, $chain] = $C->post('/cms/sandi', ['cms_action' => 't2fa_matikan', 'csrf' => $csrf, 'pass_konfirm' => $PASS]);
chk(strpos($b, '2FA NONAKTIF') !== false, '2FA dimatikan dengan konfirmasi sandi', implode(' → ', $chain));

/* ================= 10. MODE PEMELIHARAAN ================= */
echo "\n[10] Mode pemeliharaan (503)\n";
[, $b] = $C->get('/cms/log');
$csrf = csrfOf($b);
[, $b, $chain] = $C->post('/cms/log', ['cms_action' => 'maintenance_set', 'csrf' => $csrf, 'mt_aktif' => '1', 'mt_pesan' => 'Sedang perawatan uji ' . $UNIK]);
chk(strpos(implode(' → ', $chain), '/cms/log') !== false && strpos($b, 'MODE PEMELIHARAAN AKTIF') !== false, 'nyalakan pemeliharaan dari CMS', implode(' → ', $chain));
[$s, $b] = $C->get('/');
chk($s === 503, 'beranda publik → HTTP 503', "HTTP $s");
chk($C->header('retry-after') === '600', 'header Retry-After: 600', $C->header('retry-after'));
chk(stripos($C->header('cache-control'), 'no-store') !== false, 'Cache-Control: no-store');
chk(strpos($b, 'Sedang perawatan uji ' . $UNIK) !== false, 'pesan kustom tampil');
chk(strpos($b, '<link rel="stylesheet"') !== false && strpos($b, 'sp-ui.css') === false, 'halaman 503 ringan (style.css saja)');
[$s] = $C->get('/katalog');
chk($s === 503, '/katalog → 503', "HTTP $s");
[$s] = $C->get('/halaman-tak-ada');
chk($s === 503, 'rute tak dikenal saat pemeliharaan → 503 (bukan 404)', "HTTP $s");
[$s] = $C->get('/robots.txt');
chk($s === 200, '/robots.txt tetap dilayani', "HTTP $s");
[$s] = $C->get('/sitemap.xml');
chk($s === 200, '/sitemap.xml tetap dilayani', "HTTP $s");
[$s, $b] = $C->get('/cms/dashboard');
chk($s === 200 && strpos($b, 'sp-navbar') !== false, 'CMS tetap bisa dibuka (untuk mematikan)', "HTTP $s");
[$s] = $C->get('/nametag?t=' . $ktok);
chk($s === 200, 'nametag tetap bisa dibuka', "HTTP $s");
[$s] = $C->get('/karyawan-stok?t=' . $ktok);
chk($s === 200, 'karyawan-stok tetap bisa dibuka', "HTTP $s");
$X = new SpSmokeHttp($BASE);
[$s] = $X->get('/');
chk($s === 503, 'pengunjung tanpa cookie juga melihat 503', "HTTP $s");
[, $b] = $C->get('/cms/log');
chk(strpos($b, 'name="cms_action" value="maintenance_set"') !== false, 'tab Log tetap memuat form pemeliharaan');
$csrf = csrfOf($b);
[, $b, $chain] = $C->post('/cms/log', ['cms_action' => 'maintenance_set', 'csrf' => $csrf, 'mt_pesan' => '']);
[$s] = $C->get('/');
chk(strpos(implode(' → ', $chain), '/cms/log') !== false && $s === 200, 'matikan pemeliharaan → situs normal (200)', "HTTP $s");

/* ================= 11. KEAMANAN AKSES + CADANGAN ================= */
echo "\n[11] Keamanan akses & manajer cadangan\n";
[, $b] = $C->get('/cms/sandi');
$csrf = csrfOf($b);
[, $b] = $C->post('/cms/sandi', ['cms_action' => 'keamanan_set', 'csrf' => $csrf, 'auto_lock_menit' => '7']);
chk(preg_match('/name="auto_lock_menit" value="7"/', $b) === 1, 'ubah auto-kunci → 7 menit (tersimpan di config)');
chk(strpos($b, 'lockMenit:7') !== false, ' nilai terkirim ke skrip idle-lock (window.SP_UI)');
[, $b] = $C->get('/cms/log');
chk(strpos($b, 'Manajer cadangan') !== false && preg_match('/export=backup&(?:amp;)?f=[A-Za-z0-9._-]+/', $b) === 1, 'manajer cadangan: daftar .bak hasil simpanan');
if (preg_match('/export=backup&(?:amp;)?f=([A-Za-z0-9._-]+)/', $b, $mb) === 1) {
    [$s, $b2] = $C->get('/cms/log?export=backup&f=' . rawurlencode($mb[1]));
    chk($s === 200 && stripos($C->header('content-type'), 'octet-stream') !== false && strlen($b2) > 10, 'unduh cadangan .bak', "HTTP $s");
}
$csrf = csrfOf($b);
[, $b] = $C->post('/cms/sandi', ['cms_action' => 'keamanan_set', 'csrf' => $csrf, 'auto_lock_menit' => '15']);
chk(preg_match('/name="auto_lock_menit" value="15"/', $b) === 1, 'kembalikan auto-kunci → 15 menit');
[, $b] = $C->get('/cms/notifikasi');
$csrf = csrfOf($b);
[, $b, $chain] = $C->post('/cms/notifikasi', ['cms_action' => 'notif_baca', 'csrf' => $csrf, 'notif_id' => 'semua']);
chk(strpos(implode(' → ', $chain), 'dibaca=1') !== false && strpos($b, 'dibaca') !== false, 'notifikasi tandai dibaca', implode(' → ', $chain));
[, $b] = $C->get('/cms/notifikasi?ajax=notif');
$j = jsonOf($b);
chk(!empty($j['ok']) && (int)($j['unread'] ?? -1) === 0, 'semua notifikasi terbaca setelah ditandai', mb_substr($b, 0, 200));
[, $b] = $C->get('/cms/pesan?ajax=pesan&kid=' . $kid . '&since=0');
chk(strpos($b, '"dibaca":1') !== false, 'balasan karyawan terbaca setelah utas dibuka pemilik');

/* ================= 12. BERSIH-BERSIH + KELUAR ================= */
echo "\n[12] Beres-beres & keluar\n";
$csrf = refreshCsrf($C);
[, $b] = $C->post('/cms/pesan', ['cms_action' => 'pesan_hapus', 'csrf' => $csrf, 'kid' => $kid]);
chk(strpos($b, 'Pesan kedua dari uji.') === false, 'hapus utas pesan uji');
$csrf = refreshCsrf($C);
[, $b] = $C->post('/cms/absensi', ['cms_action' => 'abs_karyawan_del', 'csrf' => $csrf, 'abs_id' => $kid]);
[, $b2] = $C->get('/cms/absensi?v=karyawan');
chk(strpos($b2, 'nametag?t=' . $ktok) === false && strpos($b2, 'id=' . $kid . '"') === false, 'hapus karyawan uji (hilang dari daftar & token)');
[, $b] = $C->get('/nametag?t=' . $ktok);
chk(strpos($b, 'tidak berlaku') !== false, 'nametag karyawan terhapus tidak berlaku');
$csrf = refreshCsrf($C);
[, $b, $chain] = $C->post('/cms/dashboard', ['cms_action' => 'logout', 'csrf' => $csrf]);
chk(strpos(implode(' → ', $chain), '200 /cms') !== false && strpos($b, 'name="cms_user"') !== false, 'keluar → form masuk', implode(' → ', $chain));
[, $b] = $C->get('/cms/dashboard');
chk(strpos($b, 'name="cms_user"') !== false, 'sesi benar-benar berakhir');
[$s] = $C->get('/');
chk($s === 200, 'situs publik normal (200)', "HTTP $s");

/* ================= RINGKASAN ================= */
echo "\n" . str_repeat('─', 64) . "\n";
$dt = round(microtime(true) - $tAll, 1);
if ($LOG !== '' && is_file($LOG)) {
    $fs = fopen($LOG, 'rb'); fseek($fs, $logStart); $baru = (string)fread($fs, 8 * 1024 * 1024); fclose($fs);
    $nErr = preg_match_all('/PHP (?:Warning|Notice|Deprecated|Fatal error|Parse error|Uncaught)/', $baru, $me);
    if ($nErr > 0) { $nf += 1; $fails[] = "$nErr pesan error PHP baru di log server — " . mb_substr(trim(str_replace("\n", ' | ', $me[0][0] ?? '') . ' ' . ($me[0][1] ?? '')), 0, 200); }
    echo "Log server: $nErr pesan error PHP baru.\n";
}
echo ($nf === 0 ? "LULUS: $np pemeriksaan" : "GAGAL: $nf dari " . ($np + $nf) . " pemeriksaan") . " • {$dt}s\n";
foreach ($fails as $f) echo "  ✗ $f\n";
exit($nf === 0 ? 0 : 1);
