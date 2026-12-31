<?php
/**
 * SEMESTA PERDANA — helper global
 * Format angka/tanggal tanpa ekstensi intl (aman untuk semua shared hosting).
 */

/* ---------- escaping & lookup ---------- */
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

/** ambil nilai nested via dot: tr('hero.badge') — return null jika tidak ada
 *  v9.1.2: dukung kunci literal ber-titik di dalam array induk — lang files
 *  menulis 'toko' => ['one.title' => 'Toko {k}'] (kunci SATU tingkat yang
 *  mengandung titik), sedangkan tr() lama memecah 'toko.one.title' menjadi
 *  toko→one→title dan TIDAK PERNAH menemukannya → halaman /toko/{kode}
 *  menampilkan kunci mentah "toko.one.title" di judul & hero. Kini tiap
 *  level mencoba dulu sisa segmen digabung sebagai satu kunci literal. */
function tr($key) {
    global $L;
    $cur = $L;
    $parts = explode('.', (string)$key);
    $i = 0;
    while ($i < count($parts)) {
        if (!is_array($cur)) return null;
        /* 1) sisa segmen digabung sebagai kunci literal (mis. 'one.title') */
        $rest = implode('.', array_slice($parts, $i));
        if (array_key_exists($rest, $cur)) return $cur[$rest];
        /* 2) turun satu segmen seperti biasa (nested 3 tingkat tetap jalan) */
        $p = $parts[$i];
        if (array_key_exists($p, $cur)) { $cur = $cur[$p]; $i++; continue; }
        return null;
    }
    return $cur;
}

/** terjemahan string + substitusi {var} */
function t($key, $vars = []) {
    $v = tr($key);
    if ($v === null) return $key;
    if (!is_string($v)) return $v;
    foreach ($vars as $k => $val) $v = str_replace('{' . $k . '}', (string)$val, $v);
    return $v;
}

/* ---------- format ---------- */
function fmt_num($n) { return number_format((float)$n, 0, ',', '.'); }
function fmt_idr($n) { return 'Rp ' . fmt_num($n); }

/** ringkas: 45000 → 45rb, 5200000 → 5,2jt, 125000000 → 125jt */
function fmt_compact($n) {
    $n = (float)$n;
    if ($n >= 1000000000) return trimr(number_format($n / 1000000000, 1, ',', '.')) . ' M';
    if ($n >= 1000000)    return trimr(number_format($n / 1000000, 1, ',', '.')) . 'jt';
    if ($n >= 1000)       return trimr(number_format($n / 1000, 1, ',', '.')) . 'rb';
    return fmt_num($n);
}
function trimr($s) { $s = rtrim($s, '0'); return rtrim($s, ','); }

/** tanggal "27 Nov 2026" / waktu "27 Nov 2026 13.50" memakai nama bulan per bahasa */
function fdate($ts, $withTime = false) {
    global $L;
    $months = isset($L['months']) && is_array($L['months']) ? $L['months'] : ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
    $d = date('j', $ts); $m = $months[(int)date('n', $ts) - 1]; $y = date('Y', $ts);
    $s = $d . ' ' . $m . ' ' . $y;
    if ($withTime) $s .= ' ' . date('H.i', $ts);
    return $s;
}
function sp_now_updated() { return fdate(time(), true); }

/* ---------- URL ---------- */
/** URL halaman (menyertakan ?lang= jika bukan bahasa default) */
function url($path = '/', $langCode = null) {
    global $CFG;
    $l = $langCode === null ? $GLOBALS['LNG']['code'] : $langCode;
    $u = SP_BASE_URL . '/' . ltrim($path, '/');
    if ($l !== $CFG['default_lang']) {
        $u .= (strpos($u, '?') === false ? '?' : '&') . 'lang=' . $l;
    }
    return $u;
}
/** URL canonical tanpa parameter bahasa */
function canonical_url($path = '/') {
    return SP_CANONICAL . '/' . ltrim($path, '/');
}
/* v11.2.3a FIX BUG PEMILIH BAHASA: link menu bahasa kini SELALU membawa
   ?lang=<kode> — termasuk bahasa default (id). Sebelumnya link "Bahasa
   Indonesia" dibangun polos (tanpa ?lang=id) agar URL bersih; akibatnya
   begitu pengguna memilih bahasa lain (cookie sp_lang aktif 30 hari),
   klik "Bahasa Indonesia" tidak pernah menimpa cookie → situs "macet" di
   bahasa terakhir dan tombol bahasa terasa mati. Parameter bahasa lain
   (?per, ?pos, dsb.) pada URL sekarang tetap dipertahankan saat ganti
   bahasa — filter katalog tidak hilang. */
function sp_lang_switch_url($langCode) {
    global $CFG;
    $enabled = $CFG['langs_enabled'] ?? [];
    if (!in_array($langCode, $enabled, true)) $langCode = $CFG['default_lang'];
    $parts = parse_url($_SERVER['REQUEST_URI'] ?? '/');
    $path  = $parts['path'] ?? '/';
    $q = [];
    if (!empty($parts['query'])) parse_str($parts['query'], $q);
    unset($q['lang']);
    $q['lang'] = $langCode;
    return SP_BASE_URL . $path . '?' . http_build_query($q);
}

/* ---------- operator & prefix ---------- */
function sp_op_meta() {
    return [
        'TELKOMSEL' => ['prefixes' => ['0811','0812','0813','0821','0822','0823','0851','0852','0853'], 'slug' => 'telkomsel'],
        'XL'        => ['prefixes' => ['0817','0818','0819','0859','0877','0878'], 'slug' => 'xl'],
        'AXIS'      => ['prefixes' => ['0831','0832','0833','0838'], 'slug' => 'axis'],
        'INDOSAT'   => ['prefixes' => ['0814','0815','0816','0855','0856','0857','0858'], 'slug' => 'indosat'],
        'TRI'       => ['prefixes' => ['0895','0896','0897','0898','0899'], 'slug' => 'tri'],
        'SMARTFREN' => ['prefixes' => ['0881','0882','0883','0886','0887','0888','0889'], 'slug' => 'smartfren'],
        /* v9.1.1: LAINNYA punya meta resmi — 3 nomor di DB ber-operator LAINNYA
           (prefix di luar 6 operator utama). Tanpa meta ini kartu di /operator
           menghasilkan link /operator/lainnya → 404 (link mati). */
        'LAINNYA'   => ['prefixes' => [], 'slug' => 'lainnya'],
    ];
}
function detect_operator($num) {
    foreach (sp_op_meta() as $op => $meta) {
        if (in_array(substr($num, 0, 4), $meta['prefixes'], true)) return $op;
    }
    return 'LAINNYA';
}

/* ---------- kategori pola ---------- */
/* v9.0.0 "PRISMA NUSA": 10 → 31 kategori — SEMUA kategori induk
   basmallahperdana.com kini terwakili (Triple…Octa, ABC ABC, ABCD ABCD,
   ABAB CDCD, AAA BBB, 10–12 digit) PLUS kategori eksklusif yang TIDAK ada
   di induk (Palindrom, Ekor Hoki 68/78/99, Ekor Kembar, Angka Hoki,
   Super Cantik). Satu sumber kebenaran untuk slug, kode, warna & ikon —
   dipakai katalog, kategori, kartu, sitemap, dan /warna. Warna = token
   "Prisma Nusa" (pasangan dark/light dihitung WCAG, lihat /warna). */
function sp_cat_meta() {
    return [
        /* --- 10 kategori warisan (slug & kunci TIDAK berubah — URL lama aman) --- */
        'kembar'    => ['slug' => 'kembar',       'code' => '×2',         'g' => 'run',  'c' => '#5ee7d0', 'cl' => '#0c7d69'],
        'pasangan'  => ['slug' => 'pasangan',     'code' => 'ABCD ABCD',  'g' => 'pas',  'c' => '#ff8b9e', 'cl' => '#a42840'],
        'berurutan' => ['slug' => 'berurutan',    'code' => '1234 ↑',     'g' => 'run',  'c' => '#ffe066', 'cl' => '#8a7000'],
        'ekor88'    => ['slug' => 'ekor-88',      'code' => '×88',        'g' => 'ekor', 'c' => '#f2cd72', 'cl' => '#7a5f12'],
        'ekor00'    => ['slug' => 'ekor-00',      'code' => '×00',        'g' => 'ekor', 'c' => '#d5dfe8', 'cl' => '#4c5866'],
        'abab'      => ['slug' => 'pola-ab-ab',   'code' => 'AB AB',      'g' => 'pola', 'c' => '#4fd8f0', 'cl' => '#0a6c80'],
        'aabb'      => ['slug' => 'pola-aa-bb',   'code' => 'AA BB',      'g' => 'pola', 'c' => '#7db4ff', 'cl' => '#1d5cb8'],
        'abba'      => ['slug' => 'pola-ab-ba',   'code' => 'AB BA',      'g' => 'pola', 'c' => '#9aaaff', 'cl' => '#3548b8'],
        'tahun'     => ['slug' => 'tahun',        'code' => '20XX',       'g' => 'lain', 'c' => '#66e39a', 'cl' => '#167a45'],
        'simetris'  => ['slug' => 'simetris',     'code' => 'AB BA AB',   'g' => 'pola', 'c' => '#a8b6ff', 'cl' => '#3c4fc4'],
        /* --- kategori tingkat kembaran (paritas induk) --- */
        'triple'    => ['slug' => 'triple',       'code' => '×3',         'g' => 'run',  'c' => '#6fc3ff', 'cl' => '#0b5e8f'],
        'kwartet'   => ['slug' => 'kwartet',      'code' => '×4',         'g' => 'run',  'c' => '#b39aff', 'cl' => '#5a3fb8'],
        'panca'     => ['slug' => 'panca',        'code' => '×5',         'g' => 'run',  'c' => '#ff8fc0', 'cl' => '#a4296b'],
        'hexa'      => ['slug' => 'hexa',         'code' => '×6',         'g' => 'run',  'c' => '#ffc66b', 'cl' => '#8a5a0c'],
        'septa'     => ['slug' => 'septa',        'code' => '×7',         'g' => 'run',  'c' => '#b8e986', 'cl' => '#4a7a1c'],
        'octa'      => ['slug' => 'octa',         'code' => '×8',         'g' => 'run',  'c' => '#e6c268', 'cl' => '#7a5f12'],
        /* --- pasangan & pola gabungan (paritas induk) --- */
        'pasangan4' => ['slug' => 'pasangan-abcd-abcd', 'code' => 'ABCD ABCD', 'g' => 'pas', 'c' => '#ff6b81', 'cl' => '#961f35'],
        'ababab'    => ['slug' => 'pola-ab-ab-ab','code' => 'AB AB AB',   'g' => 'pola', 'c' => '#43e3cf', 'cl' => '#0b7a6d'],
        'abcabc'    => ['slug' => 'pola-abc-abc', 'code' => 'ABC ABC',    'g' => 'pas',  'c' => '#4be0a4', 'cl' => '#0e7a52'],
        'ababcdcd'  => ['slug' => 'pola-abab-cdcd','code' => 'ABAB CDCD', 'g' => 'pola', 'c' => '#d29aff', 'cl' => '#6a2fb0'],
        'aaabbb'    => ['slug' => 'pola-aaa-bbb', 'code' => 'AAA BBB',    'g' => 'pola', 'c' => '#ffab6b', 'cl' => '#994b0c'],
        /* --- panjang nomor (paritas induk) --- */
        'digit10'   => ['slug' => 'nomor-10-digit','code' => '10 digit',  'g' => 'digit','c' => '#a8b4c4', 'cl' => '#47566a'],
        'digit11'   => ['slug' => 'nomor-11-digit','code' => '11 digit',  'g' => 'digit','c' => '#d4b34a', 'cl' => '#7a6210'],
        'digit12'   => ['slug' => 'nomor-12-digit','code' => '12 digit',  'g' => 'digit','c' => '#8fb8f7', 'cl' => '#2c5aa0'],
        /* --- kategori eksklusif v9 (TIDAK ada di induk) --- */
        'palindrom' => ['slug' => 'palindrom',    'code' => '123321',     'g' => 'pola', 'c' => '#d8b4fe', 'cl' => '#6b28b8'],
        'ekorK'     => ['slug' => 'ekor-kembar',  'code' => '×XX',        'g' => 'ekor', 'c' => '#ecd9a8', 'cl' => '#8a6d1d'],
        'ekor68'    => ['slug' => 'ekor-68',      'code' => '×68',        'g' => 'ekor', 'c' => '#52e6b4', 'cl' => '#0c7a55'],
        'ekor78'    => ['slug' => 'ekor-78',      'code' => '×78',        'g' => 'ekor', 'c' => '#f0a878', 'cl' => '#94501a'],
        'ekor99'    => ['slug' => 'ekor-99',      'code' => '×99',        'g' => 'ekor', 'c' => '#f27fb5', 'cl' => '#a42f6e'],
        'hoki'      => ['slug' => 'hoki',         'code' => '168/888',    'g' => 'lain', 'c' => '#ff8f7d', 'cl' => '#a83226'],
        'super'     => ['slug' => 'super-cantik', 'code' => '★90+',       'g' => 'lain', 'c' => '#82d4ff', 'cl' => '#1063a8'],
    ];
}
/* v9.0.0: palet "PRISMA NUSA" — hex dark (default) & light per kategori.
   sp_cat_colors() dipakai halaman /warna & generator CSS; jangan duplikat
   nilai hex di tempat lain. */
function sp_cat_colors() {
    $out = [];
    foreach (sp_cat_meta() as $k => $m) { $out[$k] = ['dark' => $m['c'], 'light' => $m['cl']]; }
    return $out;
}
/* v9.0.0: hex → rgb array (untuk rgba border/background chip di /warna) */
function sp_hex_rgb($hex) {
    $hex = ltrim((string)$hex, '#');
    if (strlen($hex) !== 6 || !ctype_xdigit($hex)) return [0, 0, 0];
    return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
}
/* v9.0.0: kontras WCAG 2.1 relatif luminansi — dipakai halaman /warna
   untuk MENJAMIN setiap token lolos ambang AA pada teks normal/besar. */
function sp_rel_lum($hex) {
    $rgb = sp_hex_rgb($hex);
    $lin = [];
    foreach ($rgb as $v) { $v /= 255; $lin[] = $v <= 0.03928 ? $v / 12.92 : pow(($v + 0.055) / 1.055, 2.4); }
    return 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
}
function sp_contrast($a, $b) {
    $l1 = sp_rel_lum($a); $l2 = sp_rel_lum($b);
    $hi = max($l1, $l2); $lo = min($l1, $l2);
    return ($hi + 0.05) / ($lo + 0.05);
}
function cat_by_slug($slug) {
    foreach (sp_cat_meta() as $key => $meta) {
        if ($meta['slug'] === $slug) return $key;
    }
    return null;
}

/* ---------- format nomor ---------- */
function fnum($n) {
    if (strlen($n) === 12) return substr($n, 0, 4) . ' ' . substr($n, 4, 4) . ' ' . substr($n, 8);
    if (strlen($n) === 11) return substr($n, 0, 4) . ' ' . substr($n, 4, 3) . ' ' . substr($n, 7);
    return preg_replace('/(\d{4})(?=\d)/', '$1 ', $n);
}
function number_slug($n) { return str_replace(' ', '-', fnum($n)); }

/* ---------- mesin pola v9 (nomor asli tidak pernah diubah) ----------
   v9.0.0: satu-satunya sumber kategori untuk SEMUA mode data (CSV, SQLite,
   MySQL) — script builder SQLite memakai fungsi ini persis, jadi paritas
   builder↔aplikasi terjamin secara konstruksi. Komponen baru: tingkat
   kembaran granular (×3…×8), pasangan 8-digit (ABCD ABCD), ABC ABC,
   AB AB AB, ABAB CDCD, AAA BBB, panjang 10/11/12 digit, palindrom penuh,
   ekor kembar & ekor hoki (68/78/99), angka hoki (168/888/999), dan
   Super Cantik (Skor Cantik ≥ 90). */
function max_run($s) {
    $best = ['d' => $s[0], 'len' => 1]; $cur = 1;
    $len = strlen($s);
    for ($i = 1; $i < $len; $i++) {
        if ($s[$i] === $s[$i - 1]) { $cur++; if ($cur > $best['len']) $best = ['d' => $s[$i], 'len' => $cur]; }
        else $cur = 1;
    }
    return $best;
}
function serial_dir($s, $i, $len) {
    $asc = true; $desc = true;
    for ($k = $i + 1; $k < $i + $len; $k++) {
        if ((int)$s[$k] !== (int)$s[$k - 1] + 1) $asc = false;
        if ((int)$s[$k] !== (int)$s[$k - 1] - 1) $desc = false;
    }
    if ($asc) return 'asc';
    if ($desc) return 'desc';
    return null;
}
function is_palin($s) {
    $j = strlen($s) - 1; $i = 0;
    while ($i < $j) { if ($s[$i] !== $s[$j]) return false; $i++; $j--; }
    return true;
}
/** struktur pola + daftar kategori; priority primary: pasangan > pat > serial > tahun > ekor > simetris > kembar */
function analyze_number($num) {
    $cats = [];
    $run = max_run($num);
    if ($run['len'] >= 2) $cats[] = 'kembar';
    $pas = null;
    for ($k = 4; $k >= 2; $k--) {
        if (substr($num, -$k) === substr($num, -2 * $k, -$k)) { $pas = $k; break; }
    }
    if ($pas === 4) $cats[] = 'pasangan';
    elseif ($pas === 3) $cats[] = 'pasangan';
    elseif ($pas === 2) $cats[] = 'pasangan';
    $l4 = substr($num, -4); $l6 = substr($num, -6);
    $a = $l4[0]; $b = $l4[1]; $c = $l4[2]; $d = $l4[3];
    $pat = null;
    if ($l6[0] === $l6[2] && $l6[2] === $l6[4] && $l6[1] === $l6[3] && $l6[3] === $l6[5] && $l6[0] !== $l6[1]) {
        $pat = 'ababab'; $cats[] = 'abab';
        /* v9.0.0: AB AB AB kini kategori sendiri (paritas kategori induk) */
        $cats[] = 'ababab';
    } elseif ($a === $b && $c === $d && $b !== $c) { $pat = 'aabb'; $cats[] = 'aabb'; }
    elseif ($a === $c && $b === $d && $a !== $b) { $pat = 'abab'; $cats[] = 'abab'; }
    elseif ($a === $d && $b === $c && $a !== $b) { $pat = 'abba'; $cats[] = 'abba'; }
    $serial = null;
    $start = max(0, strlen($num) - 8);
    for ($i = $start; $i < strlen($num) - 3; $i++) {
        $dir = serial_dir($num, $i, 4);
        if ($dir !== null) { $serial = $dir; $cats[] = 'berurutan'; break; }
    }
    /* v4.19.0 (Hari 19): panjang run berurutan terpanjang dalam jendela 8 digit terakhir */
    $slen = 1; $curdir = null; $curlen = 1;
    $w = substr($num, $start);
    for ($k = 1; $k < strlen($w); $k++) {
        $d = (int)$w[$k] - (int)$w[$k - 1];
        $nd = $d === 1 ? 'asc' : ($d === -1 ? 'desc' : null);
        if ($nd !== null && $nd === $curdir) { $curlen++; }
        elseif ($nd !== null) { $curdir = $nd; $curlen = 2; }
        else { $curdir = null; $curlen = 1; }
        if ($curlen > $slen) $slen = $curlen;
    }
    $tahun = null;
    $y = (int)substr($num, -4);
    if ($y >= 1950 && $y <= 2035) { $tahun = $y; $cats[] = 'tahun'; }
    $ekor = null;
    if (substr($num, -2) === '88') { $ekor = '88'; $cats[] = 'ekor88'; }
    elseif (substr($num, -2) === '00') { $ekor = '00'; $cats[] = 'ekor00'; }
    elseif (substr($num, -2) === '68') { $ekor = '68'; $cats[] = 'ekor68'; }
    elseif (substr($num, -2) === '78') { $ekor = '78'; $cats[] = 'ekor78'; }
    elseif (substr($num, -2) === '99') { $ekor = '99'; $cats[] = 'ekor99'; }
    /* v9.0.0: ekor kembar — dua digit terakhir identik (88/00/68/… masuk sini) */
    $l2 = substr($num, -2);
    if ($l2[0] === $l2[1]) $cats[] = 'ekorK';
    /* v9.0.0: tingkat kembaran granular ×3…×8 (paritas kategori induk) */
    if ($run['len'] >= 8) $cats[] = 'octa';
    elseif ($run['len'] === 7) $cats[] = 'septa';
    elseif ($run['len'] === 6) $cats[] = 'hexa';
    elseif ($run['len'] === 5) $cats[] = 'panca';
    elseif ($run['len'] === 4) $cats[] = 'kwartet';
    elseif ($run['len'] === 3) $cats[] = 'triple';
    /* v9.0.0: pasangan granular — ABCD ABCD (×4) & ABC ABC (×3) sudah dihitung
       di $pas (k=4 tail 8 digit, k=3 tail 6 digit); pas k=2 = pola AB AB ekor. */
    if ($pas === 4) $cats[] = 'pasangan4';
    if ($pas === 3) $cats[] = 'abcabc';
    /* v9.0.0: ABAB CDCD — dua pasangan berbeda di 8 digit terakhir */
    $l8 = substr($num, -8);
    if (strlen($num) >= 8 && $l8[0] === $l8[2] && $l8[1] === $l8[3]
        && $l8[4] === $l8[6] && $l8[5] === $l8[7]
        && $l8[0] !== $l8[4] && $l8[0] !== $l8[5] && $l8[1] !== $l8[4] && $l8[1] !== $l8[5]) {
        $cats[] = 'ababcdcd';
    }
    /* v9.0.0: AAA BBB — triple ganda berbeda di 6 digit terakhir */
    if (strlen($num) >= 6 && $l6[0] === $l6[1] && $l6[1] === $l6[2]
        && $l6[3] === $l6[4] && $l6[4] === $l6[5] && $l6[0] !== $l6[3]) {
        $cats[] = 'aaabbb';
    }
    /* v9.0.0: panjang nomor 10/11/12 digit (paritas induk) */
    $ln = strlen($num);
    if ($ln === 10) $cats[] = 'digit10';
    elseif ($ln === 11) $cats[] = 'digit11';
    elseif ($ln === 12) $cats[] = 'digit12';
    /* v9.0.0: palindrom penuh — seluruh nomor terbaca sama dua arah */
    $palindrom = $ln >= 6 && is_palin($num);
    if ($palindrom) $cats[] = 'palindrom';
    /* v9.0.0: angka hoki — mengandung 168 (jalan beruntung), 888 (triple kemaknaan)
       atau 999 (kemajuan) di bagian mana pun — ikonologi populer pasar Indonesia */
    $hoki = strpos($num, '168') !== false || strpos($num, '888') !== false || strpos($num, '999') !== false;
    if ($hoki) $cats[] = 'hoki';
    $simetris = is_palin($l6) && !in_array('abab', $cats, true) && !in_array('pasangan', $cats, true);
    if ($simetris) $cats[] = 'simetris';
    /* v9.0.0: Super Cantik — Skor Cantik ≥ 90 (persentile atas pasar) */
    $superScore = sp_score($num);
    if ($superScore >= 90) $cats[] = 'super';
    /* v9.0.0: prioritas primary diperluas — pola paling spesifik menang */
    $priority = ['pasangan4','aaabbb','ababab','abcabc','ababcdcd','octa','septa','hexa','panca','kwartet','pasangan','abab','aabb','abba','palindrom','berurutan','ekor88','ekor68','ekor78','ekor99','ekor00','tahun','hoki','triple','digit12','digit11','digit10','simetris','ekorK','super','kembar'];
    $primary = null;
    foreach ($priority as $p) { if (in_array($p, $cats, true)) { $primary = $p; break; } }
    return [
        'run' => $run, 'pas' => $pas, 'pat' => $pat, 'serial' => $serial,
        'tahun' => $tahun, 'ekor' => $ekor, 'simetris' => $simetris,
        'slen' => $slen, /* v4.19.0 */
        'palindrom' => $palindrom, 'hoki' => $hoki, 'score' => $superScore, /* v9.0.0 */
        'cats' => $cats, 'primary' => $primary,
    ];
}
/* v5.1.0: analisis malas — baris MySQL menyimpan pola ringkas saat impor;
   struktur 'a' penuh dihitung HANYA untuk nomor yang benar-benar tampil
   (kartu katalog, detail nomor, impan) lalu disimpan kembali di baris itu. */
function sp_ensure_a(&$x) {
    if (isset($x['a']) && is_array($x['a'])) return $x['a'];
    if (!isset($x['n'])) return null;
    $x['a'] = analyze_number($x['n']);
    return $x['a'];
}

/* ---------- v11.1.0: KEKUATAN PASANGAN (pasangan 4–8 digit) ----------
   Angka N terbesar sehingga nomor memuat pengulangan kuat setara N digit,
   dari TIGA sumber pola (murni string nomor — identik utk SQLite/MySQL/CSV):
     (1) RUN digit sama berjalan — kolom run_len sudah tersimpan di baris
         DB/CSV (skema v9), nol biaya komputasi (contoh 1111 → N=4);
     (2) BLOK EKOR berulang — N digit terakhir = N digit sebelumnya
         (contoh ABCD ABCD → N=4; 900900 → N=3);
     (3) BLOK BERULANG di mana pun, berdekatan — backreference (\d{k})\1
         untuk k=8..5, k terbesar menang (contoh 12345 12345 → N=5).
   Bucket halaman /pasangan/{n}-digit EKSAK (== n) — tiap nomor tampil di
   TEPAT satu tingkat, tiap halaman konten unik (anti duplikat SEO). */
function sp_pasangan_strength($x) {
    $n = (string)$x['n'];
    $len = strlen($n);
    $stg = (int)($x['run_len'] ?? 1);
    if ($stg >= 8) return 8; /* jembatan kecepatan: tak ada blok >8 di halaman */
    /* (2) blok ekor berulang — k terbesar dulu, berhenti di kecocokan pertama */
    $maxK = (int)floor($len / 2);
    if ($maxK > 8) $maxK = 8;
    for ($k = $maxK; $k >= 2; $k--) {
        if (substr($n, -$k) === substr($n, -$k * 2, -$k)) { if ($k > $stg) $stg = $k; break; }
    }
    /* (3) blok berulang berdekatan di mana pun (hanya k besar — k≤4 pada ekor
        sudah tercakup (2); di tengah nomor jarang & tetap dihitung) */
    if ($stg < 8 && $len >= 10) {
        for ($k = min(8, (int)floor($len / 2)); $k >= 5; $k--) {
            if (preg_match('/(\d{' . $k . '})\1/', $n)) { if ($k > $stg) $stg = $k; break; }
        }
    }
    return $stg < 4 ? 0 : $stg; /* tingkat 1–3 tidak berhalaman — normalisasi 0 */
}

/* ---------- v8.0.0: SKOR CANTIK — skor kemewahan pola 0–100 (deterministik)
   Komponen: kembaran (run), berurutan (±1), palindrom, ekor 88/kembar,
   kelangkaan digit, pola tahun lahir. Murni dari string nomor — bekerja
   identik untuk mode CSV maupun MySQL. */
function sp_score($n) {
    $d = preg_replace('/\D/', '', (string)$n);
    $len = strlen($d);
    if ($len < 6) return 50;
    $score = 35;
    /* kembaran: run digit sama terpanjang */
    $maxRun = 1; $run = 1;
    for ($i = 1; $i < $len; $i++) {
        if ($d[$i] === $d[$i - 1]) { $run++; if ($run > $maxRun) $maxRun = $run; }
        else $run = 1;
    }
    $score += min(27, ($maxRun - 1) * 9);
    /* berurutan naik/turun terpanjang */
    $maxSeq = 1; $seq = 1;
    for ($i = 1; $i < $len; $i++) {
        $delta = ord($d[$i]) - ord($d[$i - 1]);
        if ($delta === 1 || $delta === -1) { $seq++; if ($seq > $maxSeq) $maxSeq = $seq; }
        else $seq = 1;
    }
    $score += max(0, min(18, ($maxSeq - 1) * 6));
    /* palindrom penuh */
    if ($d === strrev($d)) $score += 12;
    /* ekor: 88 klasik (+7), ekor kembar lain (+5) */
    $tail2 = substr($d, -2);
    if ($tail2 === '88') $score += 7;
    elseif ($tail2[0] === $tail2[1]) $score += 5;
    /* kelangkaan digit: semakin sedikit digit berbeda semakin langka (maks 10) */
    $uniq = count(str_split(count_chars($d, 3)));
    $score += max(0, 10 - ($uniq - 1) * 2);
    /* tahun lahir 19xx/20xx di dalam nomor */
    if (preg_match('/(19|20)\d{2}/', $d)) $score += 4;
    return max(30, min(100, $score));
}
/** chip skor siap render (badge bintang di kartu & halaman nomor) */
function score_chip($n) {
    $s = sp_score($n);
    return '<span class="score-chip" title="' . e(t('score.tip')) . '">★ ' . e(t('score.lbl')) . ' ' . $s . '</span>';
}

/** label chip siap tampil (teks mengikuti bahasa aktif)
    v9.0.0: chip kategori baru (pasangan4, ABC ABC, ABAB CDCD, AAA BBB,
    palindrom, ekor 68/78/99, hoki, super) mengikuti bahasa aktif */
function chip_labels($x) {
    $a = sp_ensure_a($x);
    if (!$a || !is_array($a)) return [];
    $chips = [];
    $run = $a['run'];
    if ($run['len'] >= 2) $chips[] = $run['d'] . '×' . $run['len'];
    if ($a['pas'] === 4) $chips[] = t('chip.pas4');
    elseif ($a['pas'] === 3) $chips[] = t('chip.pas3');
    elseif ($a['pas'] === 2) $chips[] = t('chip.pas2');
    if ($a['pat']) $chips[] = t('chip.' . $a['pat']);
    if (in_array('ababcdcd', $a['cats'], true)) $chips[] = t('chip.ababcdcd');
    if (in_array('aaabbb', $a['cats'], true)) $chips[] = t('chip.aaabbb');
    if ($a['serial']) $chips[] = $a['serial'] === 'asc' ? '1234 ↑' : '4321 ↓';
    if ($a['tahun']) $chips[] = t('chip.tahun', ['y' => $a['tahun']]);
    if ($a['ekor']) $chips[] = t('chip.ekor' . $a['ekor']);
    if ($a['simetris']) $chips[] = t('chip.simetris');
    if (!empty($a['palindrom'])) $chips[] = t('chip.palindrom');
    if (!empty($a['hoki'])) $chips[] = t('chip.hoki');
    if (!empty($a['score']) && $a['score'] >= 90) $chips[] = t('chip.super');
    return $chips;
}
/* v9.0.0: kategori utama nomor (untuk chip berwarna di kartu — PALET PRISMA)
   Baris DB sudah membawa 'primary'; baris CSV dihitung via analyze_number. */
function sp_primary_cat($x) {
    if (!empty($x['primary'])) return (string)$x['primary'];
    $a = sp_ensure_a($x);
    return is_array($a) && !empty($a['primary']) ? (string)$a['primary'] : null;
}
/* v9.0.0: chip kategori utama berwarna (dot Prisma + ikon kode + label) */
function cat_chip_html($x) {
    $cat = sp_primary_cat($x);
    if ($cat === null || !isset($GLOBALS['CATS'])) return '';
    $meta = $GLOBALS['CATS'][$cat];
    return '<span class="p-chip cat-chip" data-cat="' . e($cat) . '">'
        . '<i class="cat-dot" aria-hidden="true"></i>' . e($meta['code']) . '</span>';
}

/* ---------- data inventaris (v9: rantai sumber SQLite → MySQL → CSV) ----------
   v9.0.0 FIX AKAR BUG "600": sebelumnya satu-satunya jalur 177.855 nomor
   adalah MySQL (wajib impor cPanel + kredensial); bila gagal → jatuh DIAM
   ke CSV 600. Kini config.storage = 'auto' (default) mencoba dulu
   database/numbers.sqlite (ikut repo, tanpa konfigurasi apa pun), lalu
   MySQL, lalu CSV — dan SEMUA keputusan tercatat keras di /status.
   Mapper baris dipakai bersama SQLite & MySQL (paritas terjamin). */
function sp_map_db_rows($st, $now) {
    $rows = [];
    /* nilai berulang (operator, primary, kategori, status, dsb.) dibagi satu
       buffer refcounted — bukan salinan per baris; memuat 177 ribu baris
       tetap dalam batas memori */
    $opBuf = []; $priBuf = []; $catsBuf = []; $sBuf = []; $rdBuf = []; $ekBuf = []; $ktBuf = [];
    /* v10.0.0: terima PDOStatement ATAU array baris (dari CSV penuh) —
       SATU mesin pemetaan untuk SQLite/MySQL/CSV-penuh, paritas terjamin */
    if (is_array($st)) {
        $it = $st;
    } else {
        $it = null;
    }
    while (true) {
        if ($it === null) { $r = $st->fetch(PDO::FETCH_ASSOC); if ($r === false) break; }
        else { $r = current($it); if ($r === false) break; next($it); }
        $spN = preg_replace('/\D/', '', (string)$r['nomor']);
        if ($spN === '') continue;
        $spOp = (string)$r['operator'];
        $spOp = $opBuf[$spOp] ?? ($opBuf[$spOp] = $spOp);
        $spPri = (string)$r['cat_primary'];
        $spPri = $priBuf[$spPri] ?? ($priBuf[$spPri] = $spPri);
        $spCats = (string)$r['cats'];
        if ($spCats === '') $spCats = [];
        else $spCats = $catsBuf[$spCats] ?? ($catsBuf[$spCats] = explode('|', $spCats));
        $spS = trim((string)$r['status']);
        if ($spS === '') $spS = 'AVAILABLE';
        $spS = $sBuf[$spS] ?? ($sBuf[$spS] = $spS);
        $spRd = (string)$r['run_d'];
        $spRd = $rdBuf[$spRd] ?? ($rdBuf[$spRd] = $spRd);
        $spEk = (string)$r['ekor'];
        $spEk = $spEk === '' ? null : ($ekBuf[$spEk] ?? ($ekBuf[$spEk] = $spEk));
        /* v8.5.0: kode toko TERSEDITA DI DATABASE (kolom kode_toko);
           bila kolom kosong/belum ada (DB lama v5) → crc32 deterministik */
        $spKt = trim((string)($r['kode_toko'] ?? ''));
        if ($spKt === '') $spKt = sp_kode_toko($spN);
        $spKt = $ktBuf[$spKt] ?? ($ktBuf[$spKt] = $spKt);
        $rows[] = [
            'id' => (int)$r['id'],
            'n'  => $spN,
            'p'  => (float)$r['harga'],
            's'  => $spS,
            'd'  => (int)$r['umur_hari'],
            'op'       => $spOp,
            'primary'  => $spPri,
            'cats'     => $spCats,
            'run_d'    => $spRd,
            'run_len'  => (int)$r['run_len'],
            'slen'     => (int)$r['serial_len'],
            'ekor'     => $spEk,
            'kode'     => $spKt,
            'a'        => null,
            'added'    => $now - ((int)$r['umur_hari']) * 86400,
            'path'     => '/nomor/' . (int)$r['id'] . '/' . number_slug($spN),
        ];
    }
    return $rows;
}
/* ---------- v10.0.0: SUMBER 3 — CSV PENUH 13 KOLOM (anti-bug-600) ----------
   data/numbers-full.csv (skema persis DB v9, ikut repo) menjadi lapisan baru
   di rantai 'auto': bila SQLite TIDAK tersedia (pdo_sqlite dimatikan hosting,
   berkas hilang, open_basedir) DAN MySQL belum diimpor — situs TETAP memuat
   177.855 nomor dari CSV penuh. Jatuh ke CSV 600 kini butuh EMPAT kegagalan
   sekaligus; mustahil lagi katalog menyusut diam-diam. */
function sp_csv_full_rows($now) {
    $f = SP_BASE_DIR . '/data/numbers-full.csv';
    if (!is_file($f)) {
        $GLOBALS['SP_CSVFULL_ERR'] = 'berkas data/numbers-full.csv tidak ada — bangun dengan: php scripts/sp_build_csv_full.php';
        return [];
    }
    try {
        $h = fopen($f, 'r');
        if ($h === false) { $GLOBALS['SP_CSVFULL_ERR'] = 'CSV penuh tidak bisa dibuka (izin berkas?)'; return []; }
        $head = fgetcsv($h);
        if (!is_array($head) || count($head) < 13 || (string)$head[6] !== 'cat_primary') {
            fclose($h);
            $GLOBALS['SP_CSVFULL_ERR'] = 'header CSV penuh bukan skema 13 kolom v9 — jalankan ulang scripts/sp_build_csv_full.php';
            return [];
        }
        $raw = [];
        while ($r = fgetcsv($h)) {
            if (count($r) < 13 || trim($r[1]) === '') continue;
            $raw[] = [
                'id' => $r[0], 'nomor' => $r[1], 'harga' => $r[2], 'status' => $r[3],
                'umur_hari' => $r[4], 'operator' => $r[5], 'cat_primary' => $r[6],
                'cats' => $r[7], 'run_d' => $r[8], 'run_len' => $r[9],
                'serial_len' => $r[10], 'ekor' => $r[11], 'kode_toko' => $r[12],
            ];
        }
        fclose($h);
        $rows = sp_map_db_rows($raw, $now);
        if (!$rows) {
            $GLOBALS['SP_CSVFULL_ERR'] = 'CSV penuh ada tapi 0 baris valid — jalankan ulang scripts/sp_build_csv_full.php';
            return [];
        }
        return $rows;
    } catch (Throwable $e) {
        $GLOBALS['SP_CSVFULL_ERR'] = 'CSV penuh gagal: ' . $e->getMessage();
        if (function_exists('sp_log_error')) sp_log_error('csv full: ' . $e->getMessage());
        return [];
    }
}
function sp_load_numbers() {
    static $rows = null;
    if ($rows !== null) return $rows;
    $rows = [];
    $now = time();
    /* v9.0.0: mode sumber data — 'auto' (default) = rantai cerdas; nilai lain
       memaksa satu sumber ('sqlite'/'mysql'/'csv') untuk kebutuhan khusus */
    $mode = (string)($GLOBALS['CFG']['storage'] ?? 'auto');
    $GLOBALS['SP_SRC'] = null;
    $GLOBALS['SP_SRC_WHY'] = null;
    $GLOBALS['SP_MYSQL_ERR'] = null;
    $GLOBALS['SP_SQLITE_ERR'] = null;

    /* --- Sumber 1: SQLite penuh (database/numbers.sqlite, ikut repo) --- */
    if ($mode === 'auto' || $mode === 'sqlite') {
        $rows = sp_sqlite_full_rows($now);
        if ($rows) {
            $GLOBALS['SP_SRC'] = 'sqlite';
            return $rows;
        }
        if ($mode === 'sqlite') {
            $GLOBALS['SP_SRC_WHY'] = 'storage "sqlite" dipaksa namun SQLite gagal: '
                . (string)($GLOBALS['SP_SQLITE_ERR'] ?? 'tidak diketahui');
        }
        $rows = []; /* lanjut ke sumber berikut */
    }

    /* --- Sumber 2: MySQL penuh (mode 'mysql' = wajib; 'auto' = opsional) --- */
    if ($rows === [] && ($mode === 'mysql' || $mode === 'auto') && function_exists('sp_mysql_mode') && sp_mysql_mode()) {
        $pdo = sp_mysql_pdo();
        if ($pdo !== null) {
            try {
                $st = $pdo->query('SELECT id, nomor, harga, status, umur_hari, operator, cat_primary, cats, run_d, run_len, serial_len, ekor, kode_toko FROM numbers ORDER BY id');
                $rows = sp_map_db_rows($st, $now);
                unset($opBuf, $priBuf, $catsBuf, $sBuf, $rdBuf, $ekBuf);
                $st->closeCursor();
                if ($rows) {
                    $GLOBALS['SP_SRC'] = 'mysql';
                    $GLOBALS['SP_MYSQL_ERR'] = null;
                    return $rows;
                }
                $GLOBALS['SP_MYSQL_ERR'] = 'koneksi OK tapi tabel numbers KOSONG (0 baris) — data belum diimpor: impor database/numbers-mysql-bundle.sql.gz (1 file lengkap v10: skema + 177.855 baris + tabel toko) di phpMyAdmin';
                if (function_exists('sp_log_error')) sp_log_error('mysql load: tabel numbers kosong — fallback sumber berikutnya');
            } catch (Throwable $e) {
                $GLOBALS['SP_MYSQL_ERR'] = 'query numbers gagal: ' . $e->getMessage();
                if (function_exists('sp_log_error')) sp_log_error('mysql load: ' . $e->getMessage());
            }
            $rows = []; /* jatuh ke sumber berikutnya */
        }
        if ($mode === 'mysql' && $rows === []) {
            $GLOBALS['SP_SRC_WHY'] = 'storage "mysql" dipaksa namun MySQL gagal: '
                . (string)($GLOBALS['SP_MYSQL_ERR'] ?? 'tidak diketahui');
        }
    }

    /* --- Sumber 3 (v10.0.0): CSV PENUH 13 kolom — jaring pengaman anti "600" --- */
    if ($rows === [] && ($mode === 'auto' || $mode === 'csv-full' || $mode === 'csv')) {
        $GLOBALS['SP_CSVFULL_ERR'] = null;
        $rows = sp_csv_full_rows($now);
        if ($rows) {
            $GLOBALS['SP_SRC'] = 'csv-full';
            return $rows;
        }
        $rows = []; /* lanjut ke sumber terakhir */
    }

    /* --- Sumber 4: CSV premium 600 (fallback terakhir — SELALU hidup) --- */
    $file = SP_BASE_DIR . '/data/numbers.csv';
    if (($h = fopen($file, 'r')) !== false) {
        fgetcsv($h); // header
        while ($r = fgetcsv($h)) {
            if (count($r) < 5 || trim($r[0]) === '') continue;
            $spN = preg_replace('/\D/', '', $r[1]);
            $rows[] = [
                'id' => (int)$r[0],
                'n'  => $spN,
                'p'  => (float)$r[2],
                's'  => trim($r[3]) !== '' ? trim($r[3]) : 'AVAILABLE',
                'd'  => (int)$r[4],
                /* v8.5.0: kode toko selalu ada di baris (crc32 deterministik utk CSV) */
                'kode' => sp_kode_toko($spN),
            ];
        }
        fclose($h);
    }
    /* v10.0.0: sumber final + alasan (panel /status menampilkan keduanya) */
    if ($GLOBALS['SP_SRC'] === null) {
        $GLOBALS['SP_SRC'] = 'csv';
        if ($GLOBALS['SP_SRC_WHY'] === null) {
            $GLOBALS['SP_SRC_WHY'] = 'mode "auto": SQLite gagal '
                . '(' . (string)($GLOBALS['SP_SQLITE_ERR'] ?? '-') . ')'
                . ', MySQL tidak dipakai '
                . '(' . (string)($GLOBALS['SP_MYSQL_ERR'] ?? 'opsional, dilewati') . ')'
                . ', dan CSV penuh gagal '
                . '(' . (string)($GLOBALS['SP_CSVFULL_ERR'] ?? '-') . ')';
        }
        if (function_exists('sp_log_error')) sp_log_error('data fallback CSV — ' . $GLOBALS['SP_SRC_WHY']);
    }
    return $rows;
}
/* v4.4.0 (Hari 4): penanda histori harga — nomor dengan harga terakhir turun */
function sp_price_flags() {
    static $map = null;
    if ($map !== null) return $map;
    $map = [];
    $f = SP_BASE_DIR . '/data/price-history.json';
    if (is_readable($f)) {
        $j = json_decode((string)file_get_contents($f), true);
        if (is_array($j)) foreach ($j as $n => $v) $map[(string)$n] = !empty($v['turun']);
    }
    return $map;
}
function sp_build_index() {
    $index = [];
    foreach (sp_load_numbers() as $x) {
        if (isset($x['path']) && isset($x['cats'])) {
            /* v5.1.0: baris MySQL sudah siap-indeks (pola praterkomputasi +
               added + path dihitung saat memuat) — pass-through tanpa salinan */
        } else {
            $a = analyze_number($x['n']);
            $x['op'] = detect_operator($x['n']);
            $x['added'] = time() - $x['d'] * 86400;
            $x['cats'] = $a['cats'];
            $x['primary'] = $a['primary'];
            $x['a'] = $a;
            $x['path'] = '/nomor/' . $x['id'] . '/' . number_slug($x['n']);
        }
        $index[] = $x;
    }
    return $index;
}

/* ---------- pencarian & filter ---------- */
function make_matcher($raw) {
    $q = preg_replace('/[\s\-\.]+/', '', (string)$raw);
    if ($q === '' || $q === null) return null;
    $digits = str_replace('*', '', $q);
    if ($digits === '' || !preg_match('/\d/', $digits)) return null;
    $lead = $q[0] === '*';
    $trail = substr($q, -1) === '*';
    if ($lead && $trail) return function ($n) use ($digits) { return strpos($n, $digits) !== false; };
    if ($lead) return function ($n) use ($digits) { return substr($n, -strlen($digits)) === $digits; };
    if ($trail) return function ($n) use ($digits) { return strpos($n, $digits) === 0; };
    return function ($n) use ($digits) { return strpos($n, $digits) !== false; };
}
/* ---------- v4.39.0 (Hari 39): pembatas laju sederhana (file-based) ----------
   Jendela geser: maks $max kejadian per $window detik per kunci+IP.
   Penyimpanan: data/tmp/ratelimit/*.json (tidak di-commit, bukan data pribadi —
   hanya stempel waktu anonim). Nilai balik: true = boleh lewat. */
function sp_rate_limit($key, $max = 30, $window = 60) {
    $dir = SP_BASE_DIR . '/data/tmp/ratelimit';
    if (!is_dir($dir)) { @mkdir($dir, 0775, true); }
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'cli';
    $file = $dir . '/' . hash('sha256', $key . '|' . $ip) . '.json';
    $now = time();
    $hits = [];
    if (is_file($file)) {
        $hits = json_decode((string)file_get_contents($file), true);
        if (!is_array($hits)) $hits = [];
    }
    $hits = array_values(array_filter($hits, function ($t) use ($now, $window) { return $t >= $now - $window; }));
    if (count($hits) >= $max) return false;
    $hits[] = $now;
    @file_put_contents($file, json_encode($hits), LOCK_EX);
    return true;
}

/* ---------- v4.31.0 (Hari 31): profil PT bilingual ----------
   data/company.php berisi ID + EN; bahasa lain fallback EN. */
function sp_company_content() {
    static $data = null;
    if ($data === null) $data = require SP_BASE_DIR . '/data/company.php';
    /* v6.5.0 BUGFIX: $GLOBALS['LNG'] adalah ARRAY bundle bahasa — ambil ['code'], bukan array itu sendiri (TypeError 'Illegal offset type' di PHP 8 → /tentang & halaman legal 500) */
    $l = isset($GLOBALS['LNG']['code']) ? $GLOBALS['LNG']['code'] : 'id';
    if (isset($data[$l]) && is_array($data[$l]) && $data[$l]) return [$data[$l], false];
    return [$data['en'], true];
}

/* ---------- v4.29.0 (Hari 29): konten legal bilingual ----------
   data/legal.php berisi ID + EN penuh; bahasa lain memakai EN + pemberitahuan.
   Nilai balik: [konten, apakahFallback] */
function sp_legal_content($doc) {
    static $data = null;
    if ($data === null) $data = require SP_BASE_DIR . '/data/legal.php';
    /* v6.5.0 BUGFIX: $GLOBALS['LNG'] adalah ARRAY bundle bahasa — ambil ['code'], bukan array itu sendiri (TypeError 'Illegal offset type' di PHP 8 → /tentang & halaman legal 500) */
    $l = isset($GLOBALS['LNG']['code']) ? $GLOBALS['LNG']['code'] : 'id';
    if (isset($data[$doc][$l]) && is_array($data[$doc][$l]) && $data[$doc][$l]) {
        return [$data[$doc][$l], false];
    }
    return [$data[$doc]['en'], true];
}

/* ---------- v4.16.0 (Hari 16): saran koreksi fuzzy ----------
   Koreksi prefix salah ketik (jarak 1) + koreksi kata kunci (jarak ≤2). */
function sp_op_prefix_index() {
    static $idx = null;
    if ($idx !== null) return $idx;
    $idx = [];
    foreach (sp_op_meta() as $op => $m) foreach ($m['prefixes'] as $pf) $idx[$pf] = $op;
    return $idx;
}
function sp_suggest($q) {
    $q = strtolower(trim((string)$q));
    if ($q === '' || !function_exists('levenshtein')) return [];
    $out = [];
    $digits = preg_replace('/\D/', '', $q);
    /* 1) prefix 4 digit hampir benar → sarankan prefix resmi */
    if (strlen($digits) === 4 && !isset(sp_op_prefix_index()[$digits])) {
        foreach (sp_op_prefix_index() as $pf => $op) {
            if (levenshtein($digits, $pf) === 1) $out[] = ['q' => $pf, 'text' => $pf . ' — ' . $op];
        }
    }
    /* 2) kata hampir benar → sarankan istilah semantik/kategori/operator */
    $dict = [];
    foreach (sp_semantic_map() as $kw => $rule) $dict[$kw] = t($rule['label']);
    foreach (sp_cat_meta() as $k => $m) $dict[$k] = t('cats.' . $k);
    foreach (array_keys(sp_op_meta()) as $o) $dict[strtolower($o)] = $o;
    foreach ($dict as $term => $text) {
        if ($term === $q || strlen($term) < 4) continue;
        if (levenshtein($term, $q) <= 2) $out[] = ['q' => $term, 'text' => $text];
    }
    /* unik per query, maksimal 3 */
    $seen = []; $res = [];
    foreach ($out as $o) {
        if (isset($seen[$o['q']])) continue;
        $seen[$o['q']] = 1; $res[] = $o;
        if (count($res) >= 3) break;
    }
    return $res;
}

/* ---------- v4.15.0 (Hari 15): pencarian semantik ----------
   Kata kunci populer pengunjung → filter pintar otomatis.
   Nomor asli tidak pernah diubah; hanya penyaring lebih cerdas. */
function sp_semantic_map() {
    return [
        /* rejeki/pencaharian: ekor 88 — tradisi populer "nomor gajian" */
        'gajian'   => ['cats' => ['ekor88'],       'label' => 'sem.gajian'],
        'gaji'     => ['cats' => ['ekor88'],       'label' => 'sem.gajian'],
        'payday'   => ['cats' => ['ekor88'],       'label' => 'sem.gajian'],
        'rejeki'   => ['cats' => ['ekor88'],       'label' => 'sem.gajian'],
        /* kelas premium: harga atas */
        'bos'      => ['min' => 1000000,           'label' => 'sem.bos'],
        'boss'     => ['min' => 1000000,           'label' => 'sem.bos'],
        'mewah'    => ['min' => 10000000,          'label' => 'sem.mewah'],
        'luxe'     => ['min' => 10000000,          'label' => 'sem.mewah'],
        'premium'  => ['min' => 1000000,           'label' => 'sem.bos'],
        /* kelas hemat */
        'murah'    => ['max' => 100000,            'label' => 'sem.murah'],
        'hemat'    => ['max' => 100000,            'label' => 'sem.murah'],
        'cheap'    => ['max' => 100000,            'label' => 'sem.murah'],
        /* pola langsung sesuai kategori — v9.0.0 diperluas ke 31 kategori */
        'kembar'   => ['cats' => ['kembar'],       'label' => 'sem.kembar'],
        'twin'     => ['cats' => ['kembar'],       'label' => 'sem.kembar'],
        'urut'     => ['cats' => ['berurutan'],    'label' => 'sem.urut'],
        'berurutan' => ['cats' => ['berurutan'],   'label' => 'sem.urut'],
        'seri'     => ['cats' => ['berurutan'],    'label' => 'sem.urut'],
        'pasangan' => ['cats' => ['pasangan'],     'label' => 'sem.pas'],
        'couple'   => ['cats' => ['pasangan'],     'label' => 'sem.pas'],
        'simetris' => ['cats' => ['simetris'],     'label' => 'sem.simetris'],
        'lahir'    => ['cats' => ['tahun'],        'label' => 'sem.tahun'],
        'tahun lahir' => ['cats' => ['tahun'],     'label' => 'sem.tahun'],
        /* v9.0.0: kata kunci kategori baru — makin banyak pintu masuk pencarian */
        'hoki'     => ['cats' => ['hoki'],         'label' => 'sem.hoki'],
        'lucky'    => ['cats' => ['hoki'],         'label' => 'sem.hoki'],
        '168'      => ['cats' => ['hoki'],         'label' => 'sem.hoki'],
        'rejeki78' => ['cats' => ['ekor78'],       'label' => 'sem.rezeki'],
        'ekor78'   => ['cats' => ['ekor78'],       'label' => 'sem.rezeki'],
        'ekor68'   => ['cats' => ['ekor68'],       'label' => 'sem.hoki'],
        'palindrom' => ['cats' => ['palindrom'],   'label' => 'sem.palindrom'],
        'mirror'   => ['cats' => ['palindrom'],    'label' => 'sem.palindrom'],
        'triple'   => ['cats' => ['triple'],       'label' => 'sem.triple'],
        'kwartet'  => ['cats' => ['kwartet'],      'label' => 'sem.kuartet'],
        'octa'     => ['cats' => ['octa'],         'label' => 'sem.octa'],
        'super'    => ['cats' => ['super'],        'label' => 'sem.super'],
        'cantik banget' => ['cats' => ['super'],   'label' => 'sem.super'],
        '12 digit' => ['cats' => ['digit12'],      'label' => 'sem.digit'],
    ];
}
/** deteksi kata kunci semantik pada query (batas kata, tak ikut angka) */
function sp_semantic_detect($q) {
    $low = strtolower(trim((string)$q));
    if ($low === '') return [];
    $found = [];
    foreach (sp_semantic_map() as $kw => $rule) {
        if (preg_match('/(^|[^a-z0-9])' . preg_quote($kw, '/') . '([^a-z0-9]|$)/u', $low)) $found[$kw] = $rule;
    }
    return $found;
}
/** rentang harga (index = nilai select) */
function price_ranges() {
    return [
        ['max' => 50000],
        ['min' => 50000,   'max' => 100000],
        ['min' => 100000,  'max' => 200000],
        ['min' => 200000,  'max' => 500000],
        ['min' => 500000,  'max' => 1000000],
        ['min' => 1000000, 'max' => 5000000],
        ['min' => 5000000, 'max' => 10000000],
        ['min' => 10000000, 'max' => 50000000],
        ['min' => 50000000, 'max' => 100000000],
        ['min' => 100000000],
    ];
}
/** v11.2.0: HITUNGAN per rentang harga — satu pass dataset, dasar pita
 *  "Jelajah per Harga" di beranda (angka nyata, R4 tanpa hardcode). */
function sp_range_counts() {
    global $INDEX;
    $ranges = price_ranges();
    $out = array_fill(0, count($ranges), 0);
    foreach ($INDEX as $x) {
        if ($x['s'] === 'HIDDEN') continue;
        foreach ($ranges as $i => $r) {
            if (isset($r['min']) && $x['p'] < $r['min']) continue;
            if (isset($r['max']) && $x['p'] >= $r['max']) continue;
            $out[$i]++;
        }
    }
    return $out;
}
/** v11.2.0: BANNER DARURAT mode CSV 600 — bug "beranda 600 nomor" kini
 *  TIDAK PERNAH diam-diam lagi: bila rantai sumber jatuh ke CSV demo 600
 *  (SQLite + MySQL + CSV penuh gagal semua), beranda & katalog menampilkan
 *  peringatan pemilik berisi tiga langkah pemulihan. Pengunjung tetap bisa
 *  melihat isi, tetapi keadaan darurat terlihat jelas (R2 server-rendered). */
function sp_src_banner_html() {
    if (($GLOBALS['SP_SRC'] ?? null) !== 'csv') return '';
    return '<div class="src-banner" role="alert">'
        . '<div class="src-banner-t">⚠️ ' . e(t('src.banner_t')) . '</div>'
        . '<p class="src-banner-d">' . e(t('src.banner_d')) . '</p>'
        . '<a class="btn btn-ghost btn-sm" href="' . e(url('/status')) . '">' . e(t('src.banner_c')) . '</a>'
        . '</div>';
}
/** v6.0.0 (Super App): KODE TOKO — penyamaan dengan induk basmallahperdana.com.
 *  Penugasan nomor→toko deterministik (crc32 % 28): merata, stabil antar mode
 *  data (CSV/MySQL), tanpa migrasi kolom. Pemilik dapat memetakan ulang nanti. */
function sp_kode_toko($nomor) {
    global $CFG;
    $codes = $CFG['store_codes'] ?? [];
    if (!$codes) return '';
    return $codes[crc32((string)$nomor) % count($codes)];
}
function filter_numbers($filters) {
    global $INDEX, $CFG;
    $list = [];
    /* v4.15.0: aturan semantik dari query (gajian/bos/kembar/...) */
    $semCats = []; $semMin = null; $semMax = null;
    if (!empty($filters['q'])) {
        foreach (sp_semantic_detect($filters['q']) as $rule) {
            if (!empty($rule['cats'])) $semCats = array_merge($semCats, $rule['cats']);
            if (isset($rule['min'])) $semMin = max($semMin ?? 0, $rule['min']);
            if (isset($rule['max'])) $semMax = min($semMax ?? PHP_FLOAT_MAX, $rule['max']);
        }
    }
    /* v4.18.0: daftar operator terpilih (multi-pilih) menang atas op tunggal */
    $opsList = isset($filters['ops']) && is_array($filters['ops']) ? array_values(array_filter($filters['ops'], 'strlen')) : [];
    foreach ($INDEX as $x) {
        if ($x['s'] === 'HIDDEN') continue;
        if (!empty($filters['q'])) {
            $m = make_matcher($filters['q']);
            if ($m && !$m($x['n'])) continue;
        }
        if ($semCats && count(array_intersect($semCats, $x['cats'])) === 0) continue;
        if ($semMin !== null && $x['p'] < $semMin) continue;
        if ($semMax !== null && $x['p'] > $semMax) continue;
        if ($opsList && !in_array($x['op'], $opsList, true)) continue;
        if (!empty($filters['op']) && $x['op'] !== $filters['op']) continue;
        if (!empty($filters['cat']) && !in_array($filters['cat'], $x['cats'], true)) continue;
        if (!empty($filters['status']) && $x['s'] !== $filters['status']) continue;
        /* v11.3.0 STOK MINGGUAN: tanpa filter status eksplisit, nomor SOLD
           disembunyikan dari katalog (etalase selalu bisa dibeli — persis
           marketplace pada umumnya). Nomor terjual TETAP bisa dilihat lewat
           filter "Terjual" (transparan) dan halaman detailnya tetap hidup (SEO). */
        if (empty($filters['status']) && $x['s'] === 'SOLD') continue;
        /* v6.0.0: kode toko — '*' = Semua Kode (persis induk basmallahperdana.com) */
        if (!empty($filters['kode']) && $filters['kode'] !== '*'
            && in_array($filters['kode'], $CFG['store_codes'] ?? [], true)
            && sp_kode_toko($x['n']) !== $filters['kode']) continue;
        if (isset($filters['price']) && $filters['price'] !== '') {
            $ranges = price_ranges();
            $i = (int)$filters['price'];
            if (isset($ranges[$i])) {
                $r = $ranges[$i];
                if (isset($r['min']) && $x['p'] < $r['min']) continue;
                if (isset($r['max']) && $x['p'] >= $r['max']) continue;
            }
        }
        /* v4.17.0: rentang harga bebas min–max */
        if (isset($filters['pmin']) && $filters['pmin'] !== '' && $x['p'] < (float)$filters['pmin']) continue;
        if (isset($filters['pmax']) && $filters['pmax'] !== '' && $x['p'] > (float)$filters['pmax']) continue;
        /* v4.19.0: tingkat kembaran & keberurutan minimal
           v5.1.0: baris MySQL memakai kolom praterkomputasi run_len/slen
           (tanpa 'a' penuh) — kedua mode menghasilkan filter yang sama */
        if (isset($filters['twin']) && $filters['twin'] !== '' && (int)$filters['twin'] > 1) {
            $xRunLen = isset($x['a']) && is_array($x['a']) ? ($x['a']['run']['len'] ?? 0) : ($x['run_len'] ?? 0);
            if ($xRunLen < (int)$filters['twin']) continue;
        }
        if (isset($filters['seq']) && $filters['seq'] !== '' && (int)$filters['seq'] > 2) {
            $xSeqLen = isset($x['a']) && is_array($x['a']) ? ($x['a']['slen'] ?? 0) : ($x['slen'] ?? 0);
            if ($xSeqLen < (int)$filters['seq']) continue;
        }
        /* v11.2.0: POSISI pola (depan/tengah/belakang) — filter khas induk
           basmallahperdana.com, semantika LIKE: depan = digit tepat setelah
           prefiks 08, belakang = digit menempel akhir nomor (keduanya dicek
           independen — nomor boleh memenuhi keduanya, tergantung pilihan
           filter), tengah = ada di mana pun kecuali zona depan/belakang.
           Dengan digit pencarian (q) dipakai digit itu; tanpa digit dipakai
           blok kembaran terpanjang (run_d/run_len skema v9, atau analisis
           saat memuat untuk baris CSV). */
        if (!empty($filters['pos']) && in_array($filters['pos'], ['depan', 'tengah', 'belakang'], true)) {
            $posDig = str_replace('*', '', preg_replace('/[\s\-\.]+/', '', (string)($filters['q'] ?? '')));
            if ($posDig !== '' && preg_match('/\d/', $posDig)) {
                $posLen = strlen($posDig);
                $posIsDepan = (substr($x['n'], 2, $posLen) === $posDig);
                $posIsBelakang = (substr($x['n'], -$posLen) === $posDig);
                $posAda = (strpos($x['n'], $posDig) !== false);
            } else {
                $posRd = $x['run_d'] ?? (isset($x['a']) && is_array($x['a']) ? ($x['a']['run']['d'] ?? null) : null);
                $posRl = (int)($x['run_len'] ?? (isset($x['a']) && is_array($x['a']) ? ($x['a']['run']['len'] ?? 0) : 0));
                if ($posRd === null || $posRl < 2) continue; /* tanpa blok pola jelas */
                $posPat = str_repeat((string)$posRd, $posRl);
                $posIsDepan = (substr($x['n'], 2, $posRl) === $posPat);
                $posIsBelakang = (substr($x['n'], -$posRl) === $posPat);
                $posAda = (strpos($x['n'], $posPat) !== false);
            }
            if ($filters['pos'] === 'depan' && !$posIsDepan) continue;
            if ($filters['pos'] === 'belakang' && !$posIsBelakang) continue;
            if ($filters['pos'] === 'tengah' && (!$posAda || $posIsDepan || $posIsBelakang)) continue;
        }
        $list[] = $x;
    }
    $sort = isset($filters['sort']) ? $filters['sort'] : 'new';
    if ($sort === 'asc') usort($list, function ($a, $b) { return $a['p'] <=> $b['p']; });
    elseif ($sort === 'desc') usort($list, function ($a, $b) { return $b['p'] <=> $a['p']; });
    elseif ($sort === 'score') usort($list, function ($a, $b) { /* v8.0.0: paling cantik dulu; seri → termurah dulu */
        return sp_score($b['n']) <=> sp_score($a['n']) ?: $a['p'] <=> $b['p']; });
    else usort($list, function ($a, $b) { return $b['added'] <=> $a['added']; });
    return $list;
}
function query_string($overrides = []) {
    $base = ['q','op','cat','status','price','sort','pmin','pmax','ops','twin','seq','kode','pos','per','page']; /* v4.17.0-v4.19.0: +6 kunci · v6.0.0: +kode toko · v11.2.0: +posisi +per halaman */
    $out = [];
    foreach ($base as $k) {
        $v = isset($overrides[$k]) ? $overrides[$k] : (isset($_GET[$k]) ? $_GET[$k] : '');
        if (is_array($v)) { $v = array_values(array_filter($v, 'strlen')); if (!$v) continue; } /* v4.18.0: dukung ops[] */
        if ($v !== '' && $v !== null) $out[$k] = $v;
    }
    return $out ? '?' . http_build_query($out) : '';
}

/* ---------- komponen UI ---------- */
function status_class($s) { return 'st-' . strtolower($s); }
function status_label($s) { return t('statuses.' . $s); }

function card_html($x) {
    /* v4.51.0 (Hari 51): harga jual = sumber + markup berjenjang (terpusat di config) */
    $dp = sp_display_price($x);
    $dps = e(fmt_idr($dp));
    $chips = '';
    foreach (array_slice(chip_labels($x), 0, 3) as $c) {
        $chips .= '<span class="p-chip">' . e($c) . '</span>';
    }
    $label = status_label($x['s']);
    $wa = e(wa_link($x));
    /* v4.44.0 (Hari 44): badge booking aktif untuk nomor ini */
    $bkMap = sp_bookings_map();
    $bkChip = isset($bkMap[$x['n']]) ? '<span class="bk-chip">⏳ ' . e(t('book.until', ['d' => date('d-m H:i', $bkMap[$x['n']])])) . '</span>' : '';
    return '<article class="num-card">'
        . '<div class="nc-top"><span class="op-chip" data-op="' . e($x['op']) . '">' . e($x['op']) . '</span>'
        /* v8.5.0: chip kode toko reseller induk di setiap kartu */
        . '<span class="kode-chip" title="Kode toko reseller induk">🏪 ' . e($x['kode'] ?? sp_kode_toko($x['n'])) . '</span>'
        . '<span class="status-chip ' . status_class($x['s']) . '">' . e($label) . '</span>' . $bkChip . '</div>'
        . '<div class="num">' . e(fnum($x['n'])) . '</div>'
        /* v8.0.0: badge Skor Cantik — kemewahan pola 0-100, pembeda industri
           v9.0.0: chip kategori utama berwarna (PRISMA NUSA) paling depan */
        . '<div class="pat">' . cat_chip_html($x) . $chips . score_chip($x['n']) . '</div>'
        . '<div class="price-row"><div><div class="price-lbl">' . e(t('card.price')) . '</div>'
        . '<div class="price">' . $dps . (!empty(sp_price_flags()[$x['n']]) ? ' <span class="drop-chip">▼ ' . e(t('chip_drop')) . '</span>' : '') . '</div></div></div>'
        . '<div class="nc-actions">'
        . '<a class="btn btn-gold btn-sm" href="' . e(url('/out/' . (int)$x['id'])) . '" target="_blank" rel="noopener">' . e(t('card.wa')) . '</a>'
        . '<a class="btn btn-ghost btn-sm" href="' . e(url($x['path'])) . '">' . e(t('card.detail')) . '</a>'
        . '</div>'
        /* v4.21.0 (Hari 21): tombol banding — daftar di localStorage, halaman /bandingkan merender */
        /* v4.23.0 (Hari 23): tombol favorit — wishlist lokal + kirim daftar via WA */
        . '<div class="card-tools">'
        . '<button type="button" class="cmp-btn" data-cmp="' . (int)$x['id'] . '" data-n="' . e(fnum($x['n'])) . '" data-p="' . $dps . '">' . e(t('cmp.add')) . '</button>'
        . '<button type="button" class="cart-btn" aria-label="' . e(t('cart.add')) . '" data-cart="' . (int)$x['id'] . '" data-n="' . e(fnum($x['n'])) . '" data-p="' . $dps . '" data-pn="' . (int)$dp . '" data-path="' . e($x['path']) . '">+</button>'
        . '<button type="button" class="fav-btn" aria-label="' . e(t('fav.add')) . '" data-fav="' . (int)$x['id'] . '" data-n="' . e(fnum($x['n'])) . '" data-p="' . $dps . '" data-path="' . e($x['path']) . '">♡</button>'
        . '</div>'
        . '</article>';
}

function wa_link($x, $src = null) {
    $msg = t('number_page.wa_text', ['n' => fnum($x['n']), 'p' => fmt_idr(sp_display_price($x))]);
    /* v4.37.0 (Hari 37): konteks halaman asal → admin tahu nomor ditemukan di mana */
    $u = canonical_url($src !== null ? $src : $x['path']);
    $msg .= "\n" . t('wa3.src_line', ['u' => $u]);
    global $CFG;
    return 'https://wa.me/' . $CFG['wa_admin'] . '?text=' . rawurlencode($msg);
}

/** breadcrumb */
function crumb_html($crumbs) {
    $out = '<nav class="breadcrumb" aria-label="Breadcrumb"><ol>';
    $last = count($crumbs) - 1;
    foreach ($crumbs as $i => $c) {
        $out .= '<li>';
        if ($i < $last && !empty($c[1])) $out .= '<a href="' . e(url($c[1])) . '">' . e($c[0]) . '</a>';
        else $out .= '<span aria-current="page">' . e($c[0]) . '</span>';
        $out .= '</li>';
    }
    $out .= '</ol></nav>';
    return $out;
}

/* ---------- ikon keunggulan (inline SVG) ---------- */
function sp_icons() {
    return [
        '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6z"/><path d="M9 12l2 2 4-4"/></svg>',
        '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13 2L5 13h5l-1 9 9-12h-6z"/></svg>',
        '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>',
        '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M18.5 16.5l.8 2.2 2.2.8-2.2.8-.8 2.2-.8-2.2-2.2-.8 2.2-.8z"/></svg>',
        '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>',
        '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a8 8 0 1 0-3.1 6.3L21 20l-.8-3.2A8 8 0 0 0 21 12z"/><path d="M8.5 11.5h.01M12 11.5h.01M15.5 11.5h.01"/></svg>',
    ];
}
/** hero kecil untuk halaman statis */
function page_hero($kicker, $title, $sub, $withCanvas = false) {
    $c = $withCanvas ? '<canvas id="stars" aria-hidden="true"></canvas>' : '';
    echo '<section class="page-hero">' . $c . '<div class="container">'
        . '<span class="sec-k">' . e($kicker) . '</span>'
        . '<h1 class="sec-title">' . e($title) . '</h1>'
        . ($sub !== '' ? '<p class="sec-sub">' . e($sub) . '</p>' : '')
        . '</div></section>';
}
/** kotak CTA akhir halaman statis
    v9.0.0 FIX BUG v8: kunci contact_kicker & contact_wa dipanggil di
    ROOT padahal hidup di grup 'home' — semua halaman statis menampilkan
    teks mentah "contact_kicker". Kini lewat jalur home.*. */
function cta_box() {
    global $CFG;
    $msg = rawurlencode(t('buy.cta_sub'));
    echo '<section class="sec" style="padding-top:0"><div class="container"><div class="contact-box reveal">'
        . '<span class="sec-k">' . e(t('home.contact_kicker')) . '</span>'
        . '<h2 class="sec-title">' . e(t('buy.cta_title')) . '</h2>'
        . '<p class="sec-sub">' . e(t('buy.cta_sub')) . '</p>'
        . '<div class="contact-actions"><a class="btn btn-gold" href="https://wa.me/' . e($CFG['wa_admin']) . '?text=' . e($msg) . '" target="_blank" rel="noopener">' . e(t('home.contact_wa')) . '</a></div>'
        . '</div></div></section>';
}

/* ---------- v4.65.0 (Hari 65): rate limit halaman + anti-bot ringan ----------
   Halaman biasa: 240 permintaan/menit per pengunjung (jauh di atas manusia,
   jauh di bawah bot). Feed/API: wajib User-Agent. Tanpa tantangan berat —
   honeypot di form (Hari 39/54) tetap lini pertama. */
function sp_429_page() {
    http_response_code(429);
    header('Content-Type: text/html; charset=UTF-8');
    header('Retry-After: 60');
    echo '<!doctype html><meta charset="utf-8"><title>429 — Terlalu banyak permintaan</title>'
        . '<meta name="robots" content="noindex">'
        . '<body style="font-family:sans-serif;background:#f7f5fc;color:#4c1d95;display:grid;place-items:center;height:100vh;margin:0">'
        . '<div style="text-align:center"><p style="font-size:2rem">🚦</p>'
        . '<p>Terlalu banyak permintaan — coba lagi dalam 1 menit.</p>'
        . '<p><a href="' . e(url('/katalog')) . '" style="color:#6d28d9">' . e(t('nav.catalog')) . '</a></p></div>';
    exit;
}
function sp_bot_guard() {
    if (trim((string)($_SERVER['HTTP_USER_AGENT'] ?? '')) === '') {
        http_response_code(403);
        header('Content-Type: application/json; charset=UTF-8');
        exit('{"error":"UA required"}');
    }
}

/* ---------- v10.0.0 CMS: turunkan var warna aksen dari satu hex ----------
: turunkan var turunan dari satu hex ---------- */
function sp_accent_vars($hex) {
    $hex = ltrim((string)$hex, '#');
    if (!preg_match('/^[0-9a-fA-F]{6}$/', $hex)) return '';
    $r = hexdec(substr($hex, 0, 2)) / 255; $g = hexdec(substr($hex, 2, 2)) / 255; $b = hexdec(substr($hex, 4, 2)) / 255;
    $mx = max($r, $g, $b); $mn = min($r, $g, $b); $l = ($mx + $mn) / 2;
    $d = $mx - $mn;
    $h = 0; $s = $d == 0 ? 0 : $d / (1 - abs(2 * $l - 1));
    if ($d != 0) {
        if ($mx === $r) $h = fmod((($g - $b) / $d), 6);
        elseif ($mx === $g) $h = (($b - $r) / $d) + 2;
        else $h = (($r - $g) / $d) + 4;
        $h *= 60; if ($h < 0) $h += 360;
    }
    $out = function ($hh, $ss, $ll) {
        $c = (1 - abs(2 * $ll - 1)) * $ss; $x = $c * (1 - abs(fmod($hh / 60, 2) - 1)); $m = $ll - $c / 2;
        $rgb = [$c, $x, 0];
        if ($hh < 60) $rgb = [$c, $x, 0]; elseif ($hh < 120) $rgb = [$x, $c, 0];
        elseif ($hh < 180) $rgb = [0, $c, $x]; elseif ($hh < 240) $rgb = [0, $x, $c];
        elseif ($hh < 300) $rgb = [$x, 0, $c]; else $rgb = [$c, 0, $x];
        return sprintf('#%02x%02x%02x', (int)round(($rgb[0] + $m) * 255), (int)round(($rgb[1] + $m) * 255), (int)round(($rgb[2] + $m) * 255));
    };
    /* v16.0.0 IMPERIUM: turunan HSL yang sama kini juga menerbitkan (1) --acc-brand
       = hue aksen ASLI (untuk swatch/pemilih warna CMS) dan (2) blok .sp-dark =
       varian lebih terang untuk MODE GELAP CMS (teks terang hanya di latar gelap —
       hukum kontras tetap dijaga saat aksen brand diganti pemilik). Situs publik
       tidak pernah memakai kelas .sp-dark → aturan itu tak berpengaruh di sana. */
    $brand = strtolower($hex);
    return ':root{--acc:' . $out($h, $s, max(0.62, $l)) . ';--acc2:' . $out($h, max(.3, $s * .8), .88)
        . ';--acc-deep:' . $out($h, $s, .52) . ';--acc-hi:' . $out($h, max(.2, $s * .7), .95)
        . ';--acc-ink:' . $out($h, .6, .12) . ';--acc-brand:#' . $brand . '}'
        . '.sp-dark{--acc:' . $out($h, max(.35, $s), max(0.74, $l)) . ';--acc2:' . $out($h, max(.3, $s * .8), max(0.80, $l))
        . ';--acc-deep:' . $out($h, $s, .62) . ';--acc-hi:' . $out($h, .5, .26) . ';--acc-ink:' . $out($h, .6, .12) . '}';
}

/* ---------- v4.64.0 (Hari 64): security headers + sanitasi input ----------
   CSP pragmatis: inline style/script masih diizinkan (SP_L10N, JSON-LD,
   tombol cetak invoice) — dikomentari jujur sebagai tradeoff; yang kuat:
   frame-ancestors none (X-Frame-Options DENY), nosniff, referrer-policy,
   permissions-policy. Sanitasi: kontrol karakter dibuang dari GET/POST. */
function sp_security_headers() {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; script-src 'self' 'unsafe-inline'; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
}
function sp_clean_input(&$arr) {
    foreach ($arr as $k => $v) {
        if (is_string($v)) {
            $arr[$k] = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $v));
        } elseif (is_array($v)) {
            sp_clean_input($arr[$k]);
        }
    }
}

/* ---------- v4.63.0 (Hari 63): observabilitas — log error ringkas ----------
   data/tmp/logs/errors.log (gitignore): stempel waktu + pesan, TANPA data
   pribadi/IP. Dibatasi 200 baris terakhir. Admin menampilkan ekor log. */
function sp_log_error($msg) {
    $dir = SP_BASE_DIR . '/data/tmp/logs';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $f = $dir . '/errors.log';
    $line = date('d-m H:i:s') . ' ' . preg_replace('/\s+/', ' ', (string)$msg) . "\n";
    @file_put_contents($f, $line, FILE_APPEND | LOCK_EX);
    /* pangkas: sisakan 200 baris terakhir (200×~230 byte ≈ 46 KB < ambang 60 KB
       agar pangkas stabil — tidak mengulang setiap panggilan) */
    if (is_file($f) && filesize($f) > 60000) {
        $all = @file($f, FILE_IGNORE_NEW_LINES);
        if (is_array($all) && count($all) > 200) {
            @file_put_contents($f, implode("\n", array_slice($all, -200)) . "\n", LOCK_EX);
        }
    }
}
function sp_log_tail($n = 10) {
    $f = SP_BASE_DIR . '/data/tmp/logs/errors.log';
    if (!is_file($f)) return [];
    $all = @file($f, FILE_IGNORE_NEW_LINES);
    return is_array($all) ? array_slice($all, -$n) : [];
}

/* ---------- v4.57.0 (Hari 57): cache layer halaman katalog ----------
   HTML hasil render disimpan di data/tmp/cache/ (gitignore). Kunci memuat
   URI (tanpa ref), kode bahasa, dan SIDIK JARI DATA (mtime CSV + bookings +
   versi) — saat sync mingguan mengubah CSV, kunci berubah → cache lama
   tak pernah disajikan (invalidasi otomatis). TTL 10 menit, GET saja. */
function sp_cache_bust() {
    $csv = @filemtime(SP_BASE_DIR . '/data/numbers.csv') ?: 0;
    /* v10.0.0: CSV penuh ikut sidik jari — rebuild → cache halaman menyegarkan sendiri */
    $csvFull = @filemtime(SP_BASE_DIR . '/data/numbers-full.csv') ?: 0;
    $csv .= '|' . $csvFull;
    $bk = @filemtime(SP_BASE_DIR . '/data/tmp/bookings.json') ?: 0;
    /* v5.1.0: mode penyimpanan ikut jadi sidik jari — ganti CSV↔MySQL atau
       re-impor dataset (sig berubah) → cache lama kedaluwarsa otomatis
       v9.0.0: SQLite (sig ukuran+mtime) & SUMBER AKHIR (SP_SRC) ikut sidik
       jari — rebuild database v9 → semua cache halaman menyegarkan sendiri */
    $mode = (string)($GLOBALS['CFG']['storage'] ?? 'auto');
    $sig = '';
    if (function_exists('sp_sqlite_sig')) $sig .= '|' . sp_sqlite_sig();
    if ($mode === 'mysql' && function_exists('sp_mysql_sig')) $sig .= '|' . sp_mysql_sig();
    if (isset($GLOBALS['SP_SRC'])) $sig .= '|' . $GLOBALS['SP_SRC'];
    return substr(sha1($csv . '|' . $bk . '|' . $mode . $sig . '|' . ($GLOBALS['CFG']['app_version'] ?? '')), 0, 10);
}
function sp_cache_fname($key) {
    return SP_BASE_DIR . '/data/tmp/cache/' . preg_replace('/[^a-z0-9_-]/i', '', $key) . '.html';
}
function sp_cache_get($key, $ttl = 600) {
    $f = sp_cache_fname($key);
    if (!is_file($f)) return null;
    if (time() - (int)filemtime($f) > $ttl) return null;
    $c = @file_get_contents($f);
    return $c === false ? null : $c;
}
function sp_cache_save($key, $html) {
    $dir = SP_BASE_DIR . '/data/tmp/cache';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    @file_put_contents(sp_cache_fname($key), $html, LOCK_EX);
}

/* ---------- v4.82.0 (Hari 82): analitik privasi-friendly (self-host) ----------
   Yang dicatat: hitungan tampilan per path + klik WA per nomor — FILE JSON
   anonim (tanpa IP, tanpa kuki, tanpa fingerprint, tanpa JS pihak ketiga).
   Yang TIDAK dicatat: identitas siapa pun. Untuk keputusan fitur, bukan
   pengawasan. Cap 100 path / 300 nomor (terlama dipangkas). */
function sp_track_file($kind) { return SP_BASE_DIR . '/data/tmp/' . $kind . '.json'; }
function sp_track_bump($kind, $key, $cap) {
    $f = sp_track_file($kind);
    $d = json_decode((string)@file_get_contents($f), true);
    if (!is_array($d)) $d = [];
    if (isset($d[$key])) $d[$key]++;
    else {
        if (count($d) >= $cap) {
            asort($d);
            $d = array_slice($d, $cap - 1, null, true);
        }
        $d[$key] = 1;
    }
    @file_put_contents($f, json_encode($d), LOCK_EX);
}
function sp_track_view($path) {
    $path = parse_url((string)$path, PHP_URL_PATH) ?: '/';
    if (strlen($path) > 120) $path = substr($path, 0, 120);
    sp_track_bump('views', $path, 100);
}
function sp_track_click($id) { sp_track_bump('clicks', (string)(int)$id, 300); }
function sp_views() { $d = json_decode((string)@file_get_contents(sp_track_file('views')), true); return is_array($d) ? $d : []; }
function sp_clicks() { $d = json_decode((string)@file_get_contents(sp_track_file('clicks')), true); return is_array($d) ? $d : []; }

/* ---------- v4.77.0 (Hari 77): papan peringkat pencarian ----------
   Query digit (≥3) dari katalog dicatat anonim (tanpa IP/kuki) di
   data/tmp/searches.json: {q: {n: jumlah, ts: terakhir}} — maks 300 kunci
   (terlama dipangkas). /trending menampilkan top 10 dalam 7 hari terakhir. */
function sp_search_file() { return SP_BASE_DIR . '/data/tmp/searches.json'; }
function sp_search_hit($q) {
    $q = preg_replace('/[^0-9]/', '', (string)$q);
    if (strlen($q) < 3) return;
    $f = sp_search_file();
    $d = json_decode((string)@file_get_contents($f), true);
    if (!is_array($d)) $d = [];
    if (isset($d[$q])) { $d[$q]['n']++; $d[$q]['ts'] = time(); }
    else {
        if (count($d) >= 300) { /* pangkas: buang yang terlama dicari */
            uasort($d, fn($a, $b) => $a['ts'] <=> $b['ts']);
            $d = array_slice($d, -299, null, true);
        }
        $d[$q] = ['n' => 1, 'ts' => time()];
    }
    @file_put_contents($f, json_encode($d), LOCK_EX);
}
function sp_search_top($hari = 7, $top = 10) {
    $d = json_decode((string)@file_get_contents(sp_search_file()), true);
    if (!is_array($d)) return [];
    $batas = time() - $hari * 86400;
    $out = [];
    foreach ($d as $q => $r) if (($r['ts'] ?? 0) >= $batas) $out[$q] = $r['n'];
    arsort($out);
    return array_slice($out, 0, $top, true);
}

/* ---------- v4.75.0 (Hari 75): langganan Telegram pelanggan ----------
   Pelanggan memasang kata kunci (maks 3) + chat_id; saat sync menemukan
   nomor baru yang cocok, broadcaster (scripts/sp_broadcast_tg.py) mengabari.
   Penyimpanan: data/tmp/tg_subscribers.json (gitignore; chat_id + kata
   kunci saja — tanpa nama/IP). Konfirmasi langsung hanya bila token bot
   aktif; tanpa token, pendaftaran tetap tersimpan (jujur). */
function sp_tg_send($chat, $msg) {
    $cfg = $GLOBALS['CFG'] ?? [];
    $token = $cfg['telegram_bot_token'] ?? '';
    if ($token === '' || trim((string)$chat) === '') return false;
    $url = 'https://api.telegram.org/bot' . rawurlencode($token) . '/sendMessage'
        . '?chat_id=' . rawurlencode((string)$chat) . '&text=' . rawurlencode($msg);
    $ctx = stream_context_create(['http' => ['timeout' => 5]]);
    $res = @file_get_contents($url, false, $ctx);
    return $res !== false;
}
function sp_tg_subs_file() { return SP_BASE_DIR . '/data/tmp/tg_subscribers.json'; }
function sp_tg_subs() {
    $c = json_decode((string)@file_get_contents(sp_tg_subs_file()), true);
    return is_array($c) ? $c : [];
}
function sp_tg_subscribe($chat, $keys) {
    $chat = preg_replace('/[^0-9-]/', '', trim((string)$chat));
    if ($chat === '' || strlen($chat) > 16) return 'chat';
    if (!is_array($keys)) $keys = explode(',', (string)$keys);
    $clean = [];
    foreach ($keys as $k) {
        $k = trim(preg_replace('/[^0-9a-zA-Z ]/', '', (string)$k));
        if ($k !== '' && mb_strlen($k) >= 2) $clean[] = mb_substr($k, 0, 12);
        if (count($clean) >= 3) break;
    }
    if (!$clean) return 'keys';
    $subs = sp_tg_subs();
    foreach ($subs as $s) if ($s['chat'] === $chat) { $s['keys'] = $clean; $s['t'] = time(); }
    else $subs[] = ['chat' => $chat, 'keys' => $clean, 't' => time()];
    /* hapus duplikat chat lama */
    $seen = []; $uniq = [];
    foreach ($subs as $s) { if (!isset($seen[$s['chat']])) { $seen[$s['chat']] = 1; $uniq[] = $s; } }
    @file_put_contents(sp_tg_subs_file(), json_encode($uniq), LOCK_EX);
    return true;
}

/* ---------- v4.74.0 (Hari 74): tombol bagikan + pelacakan kampanye ----------
   Tautan bagikan membawa ?ref=share-{kanal}; saat TAUTAN dibuka orang lain,
   hitungan per kanal naik (anonim, tanpa IP) di data/tmp/shares.json —
   terpisah dari referral resmi (kode terdaftar config). */
function sp_share_log($ch) {
    $ch = preg_replace('/[^a-z]/', '', strtolower((string)$ch));
    if ($ch === '' || strlen($ch) > 12) return;
    $dir = SP_BASE_DIR . '/data/tmp';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $f = $dir . '/shares.json';
    $c = json_decode((string)@file_get_contents($f), true) ?: [];
    $c[$ch] = ($c[$ch] ?? 0) + 1;
    @file_put_contents($f, json_encode($c), LOCK_EX);
}
function sp_share_counts() {
    $c = json_decode((string)@file_get_contents(SP_BASE_DIR . '/data/tmp/shares.json'), true);
    return is_array($c) ? $c : [];
}
function sp_share_html($url, $text) {
    $msg = rawurlencode($text . ' — ' . ($GLOBALS['CFG']['site_name'] ?? 'SEMESTA PERDANA'));
    $row  = '<div class="share-row" role="group" aria-label="' . e(t('share.title')) . '">';
    $row .= '<span class="share-lbl">' . e(t('share.title')) . ':</span>';
    $row .= '<a class="share-btn" target="_blank" rel="noopener" aria-label="WhatsApp" href="https://wa.me/?text=' . $msg . '%20' . rawurlencode($url . '?ref=share-wa') . '">WA</a>';
    $row .= '<a class="share-btn" target="_blank" rel="noopener" aria-label="Facebook" href="https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($url . '?ref=share-fb') . '">FB</a>';
    $row .= '<a class="share-btn" target="_blank" rel="noopener" aria-label="X" href="https://twitter.com/intent/tweet?text=' . $msg . '&url=' . rawurlencode($url . '?ref=share-x') . '">X</a>';
    $row .= '<a class="share-btn" target="_blank" rel="noopener" aria-label="Telegram" href="https://t.me/share/url?url=' . rawurlencode($url . '?ref=share-tg') . '&text=' . $msg . '">TG</a>';
    $row .= '<button type="button" class="share-btn copy" data-copy="' . e($url) . '">' . e(t('share.copy')) . '</button>';
    $row .= '</div>';
    return $row;
}

/* ---------- v4.53.0 (Hari 53): pelacakan referral sederhana ----------
   Hanya hitungan per kode (anonim, tanpa IP/pemilihan perangkat) di
   data/tmp/referrals.json. Kode harus terdaftar di config.referrals. */
function sp_ref_log($code) {
    $code = strtoupper(trim((string)$code));
    $valid = [];
    foreach (($GLOBALS['CFG']['referrals'] ?? []) as $r) $valid[] = strtoupper((string)$r['code']);
    if (!in_array($code, $valid, true)) return null;
    $dir = SP_BASE_DIR . '/data/tmp';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    $f = $dir . '/referrals.json';
    $d = is_file($f) ? json_decode((string)file_get_contents($f), true) : [];
    if (!is_array($d)) $d = [];
    $d[$code] = ((int)($d[$code] ?? 0)) + 1;
    $d['_updated'] = time();
    @file_put_contents($f, json_encode($d), LOCK_EX);
    return (int)$d[$code];
}
function sp_ref_counts() {
    $f = SP_BASE_DIR . '/data/tmp/referrals.json';
    $d = is_file($f) ? json_decode((string)file_get_contents($f), true) : [];
    if (!is_array($d)) $d = [];
    unset($d['_updated']);
    arsort($d);
    return $d;
}

/* ---------- v4.52.0 (Hari 52): kupon musiman ----------
   Validasi terpusat: kode tak peka huruf besar-kecil, berlaku s/d 'until',
   minimum belanja 'min' (dihitung dari total SETELAH diskon bundling). */
function sp_coupons_active() {
    $today = date('Y-m-d');
    $out = [];
    foreach (($GLOBALS['CFG']['coupons'] ?? []) as $c) {
        if (($c['until'] ?? '') >= $today) $out[] = $c;
    }
    return $out;
}

/* ---------- v4.51.0 (Hari 51): harga dinamis berjenjang ----------
   Aturan markup terpusat dari config. Harga sumber SELALU ditampilkan
   di halaman nomor (transparan) — markup hanya memengaruhi harga jual. */
function sp_markup_pct($x) {
    $cfg = $GLOBALS['CFG']['markup'] ?? ['default' => 0, 'cats' => []];
    foreach (($cfg['cats'] ?? []) as $cat => $pct) {
        if (in_array($cat, $x['cats'] ?? [], true)) return (int)$pct;
    }
    return (int)($cfg['default'] ?? 0);
}
function sp_display_price($x) {
    $pct = sp_markup_pct($x);
    if ($pct <= 0) return (int)$x['p'];
    /* aritmetika integer: (p × (100+pct) / 100) dibulatkan KE ATAS ke ribuan
       — hindari jebakan float PHP (100000×1.12 = 112000.00000000001 → ceil 113) */
    return (int)(ceil($x['p'] * (100 + $pct) / 100000) * 1000);
}

/* ---------- v4.49.0 (Hari 49): notifikasi Telegram admin ----------
   Token/chat id dari config; kosong = fitur mati (tidak crash, return false).
   Tanpa menyimpan data pribadi — hanya membaca config. */
function sp_telegram_notify($msg) {
    $cfg = $GLOBALS['CFG'] ?? [];
    $token = $cfg['telegram_bot_token'] ?? '';
    $chat = $cfg['telegram_chat_id'] ?? '';
    if ($token === '' || $chat === '') return false;
    $url = 'https://api.telegram.org/bot' . rawurlencode($token) . '/sendMessage'
        . '?chat_id=' . rawurlencode($chat) . '&text=' . rawurlencode($msg);
    $ctx = stream_context_create(['http' => ['timeout' => 5]]);
    $res = @file_get_contents($url, false, $ctx);
    return $res !== false;
}

/* ---------- v4.44.0 (Hari 44): sistem booking nomor (file-based) ----------
   Hold 24–48 jam via WA, dicatat di data/tmp/bookings.json (runtime,
   gitignore, bukan data pribadi permanen). Kedaluwarsa dipangkas otomatis
   setiap kali data dibaca; nomor yang sama tidak bisa dobel-booking. */
function sp_bookings_all() {
    static $c = null;
    if ($c === null) {
        $f = SP_BASE_DIR . '/data/tmp/bookings.json';
        $c = is_file($f) ? json_decode((string)file_get_contents($f), true) : [];
        if (!is_array($c)) $c = [];
    }
    return $c;
}
function sp_bookings_save(array $b) {
    $dir = SP_BASE_DIR . '/data/tmp';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    @file_put_contents(SP_BASE_DIR . '/data/tmp/bookings.json', json_encode(array_values($b), JSON_UNESCAPED_UNICODE), LOCK_EX);
}
function sp_booking_add($n, $wa, $hours = 48) {
    $now = time();
    $b = sp_bookings_all();
    $b = array_values(array_filter($b, function ($r) use ($now, $n) {
        return isset($r['until']) && $r['until'] > $now && isset($r['n']) && $r['n'] !== (string)$n;
    }));
    $b[] = ['n' => (string)$n, 'wa' => (string)$wa, 'created' => $now, 'until' => $now + 3600 * max(24, min(48, (int)$hours))];
    sp_bookings_save($b);
    /* v4.49.0 (Hari 49): kirim notifikasi Telegram ke admin (diam bila belum diset) */
    sp_telegram_notify('[Booking] Nomor ' . fnum($n) . ' di-hold untuk WA +' . $wa
        . ' sampai ' . date('d-m-Y H:i', $now + 3600 * max(24, min(48, (int)$hours))) . ' WIB (48 jam).');
    return true;
}
function sp_booking_release($n) {
    $now = time();
    $b = sp_bookings_all();
    $b = array_values(array_filter($b, function ($r) use ($now, $n) {
        return isset($r['until']) && $r['until'] > $now && isset($r['n']) && $r['n'] !== (string)$n;
    }));
    sp_bookings_save($b);
    return true;
}
function sp_bookings_active() {
    $now = time();
    $act = array_values(array_filter(sp_bookings_all(), function ($r) use ($now) {
        return isset($r['until']) && $r['until'] > $now;
    }));
    usort($act, function ($a, $b) { return $a['until'] <=> $b['until']; });
    return $act;
}
function sp_bookings_map() {
    static $m = null;
    if ($m === null) {
        $m = [];
        foreach (sp_bookings_active() as $r) $m[$r['n']] = $r['until'];
    }
    return $m;
}

/* ---------- v4.43.0 (Hari 43): kesegaran data sumber ----------
   Status real-time berarti jujur soal umur data: umur file CSV (menit)
   + sidik jari isinya (sha1 8 karakter) — pengunjung tahu kapan sumber
   terakhir berubah. Dipakai katalog, halaman nomor, dan /status. */
function sp_data_freshness() {
    $csv = SP_BASE_DIR . '/data/numbers.csv';
    if (!is_file($csv)) return ['mtime' => 0, 'age' => null, 'sha' => '—'];
    $mtime = (int)filemtime($csv);
    $age = max(0, (int)round((time() - $mtime) / 60));
    return ['mtime' => $mtime, 'age' => $age, 'sha' => substr(sha1_file($csv) ?: '—', 0, 8)];
}

/** tanggal terbit artikel (unix ts) — dipakai halaman artikel & indeks */
function sp_article_meta() {
    $m = [
        'apa-itu-nomor-cantik' => 1767844800,       // 2026-01-08
        'memilih-nomor-untuk-bisnis' => 1771046400, // 2026-02-14
        'rahasia-ekor-88' => 1772688000,            // 2026-03-05
        'tren-nomor-cantik-2027' => 1798516800,     // 2026-12-29 (v4.41.0 Hari 41)
    ];
    /* v4.71.0 (Hari 71): artikel OTOMATIS dari data/artikel/*.json (builder
       mingguan, isi bahasa Indonesia dari data katalog nyata) digabung ke
       SATU blog yang sama — tanpa halaman duplikat. */
    foreach (sp_article_auto() as $s => $a) $m[$s] = $a['ts'];
    arsort($m);
    return $m;
}

/** baca artikel otomatis; $slug=null → semua; $slug → satu atau null */
function sp_article_auto($slug = null) {
    $dir = SP_BASE_DIR . '/data/artikel';
    $out = [];
    foreach (is_dir($dir) ? (glob($dir . '/*.json') ?: []) : [] as $f) {
        $j = json_decode((string)file_get_contents($f), true);
        if (!is_array($j) || !isset($j['slug'], $j['judul'], $j['paragraf'])) continue;
        $s = preg_replace('/[^a-z0-9-]/', '', $j['slug']);
        $item = ['title' => $j['judul'], 'excerpt' => $j['ringkas'] ?? '', 'body' => $j['paragraf'],
                 'ts' => strtotime($j['tgl'] ?? '') ?: 0, 'auto' => true];
        if ($slug !== null) { if ($s === $slug) return $item; continue; }
        $out[$s] = $item;
    }
    return $out;
}

/** pagination server-side */
function pagination_html($total, $perPage, $current, $basePath) {
    $pages = max(1, (int)ceil($total / $perPage));
    if ($pages <= 1) return '';
    $out = '<nav class="pagination" aria-label="Pagination"><ol>';
    $link = function ($p, $label, $cls = '', $rel = '') use ($basePath) {
        $href = $p <= 1 ? e(url($basePath . query_string(['page' => '']))) : e(url($basePath . query_string(['page' => $p])));
        return '<li class="' . $cls . '"><a href="' . $href . '"' . ($rel ? ' rel="' . $rel . '"' : '') . '>' . e($label) . '</a></li>';
    };
    if ($current > 1) $out .= $link($current - 1, '←', 'pg-prev', 'prev');
    $win = 2;
    for ($p = 1; $p <= $pages; $p++) {
        if ($p === $current) $out .= '<li class="pg-cur" aria-current="page"><span>' . $p . '</span></li>';
        elseif ($p <= $win || $p > $pages - $win || abs($p - $current) <= $win) $out .= $link($p, (string)$p);
        else { if ($p === $win + 1 && $current > $win + 2) $out .= '<li class="pg-dots"><span>…</span></li>'; }
    }
    if ($current < $pages) $out .= $link($current + 1, '→', 'pg-next', 'next');
    $out .= '</ol></nav>';
    return $out;
}

/* v6.5.0: blok REKENING RESMI — satu sumber kebenaran dari config.php
   (persis halaman Pembayaran situs induk basmallahperdana.com).
   Dipakai di /cara-pembelian & /kontak; tombol Salin memakai handler data-copy. */
function sp_pay_block() {
    $accs = $GLOBALS['CFG']['bank_accounts'] ?? [];
    if (!$accs) return '';
    $out = '<div class="pay-block reveal" id="rekening-resmi">';
    $out .= '<h2 class="pay-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="3"/><path d="M2 10h20M6 15h4"/></svg>' . e(t('pay.title')) . '</h2>';
    $out .= '<p class="pay-sub">' . e(t('pay.sub')) . '</p>';
    $out .= '<div class="pay-grid">';
    foreach ($accs as $acc) {
        $plain = preg_replace('/\s+/', '', $acc['number']);
        $out .= '<div class="pay-card">';
        $out .= '<span class="pay-label">' . e(t('pay.acc')) . '</span>';
        $out .= '<span class="pay-num">' . e($acc['number']) . '<button type="button" class="pay-copy" data-copy="' . e($plain) . '">' . e(t('pay.copy')) . '</button></span>';
        $out .= '<span class="pay-label">' . e(t('pay.holder')) . '</span>';
        $out .= '<span class="pay-holder">' . e($acc['holder']) . '</span>';
        $out .= '</div>';
    }
    $out .= '</div>';
    $out .= '<p class="pay-note">' . e(t('pay.note')) . '</p>';
    $out .= '<p class="pay-sameas">' . e(t('pay.sameas')) . '</p>';
    $out .= '</div>';
    return $out;
}

/* v6.5.0: blok MARKETPLACE RESMI untuk footer — 'url' kosong = chip "Segera"
   tanpa link mati; saat tim IT mengisi config, chip otomatis menjadi tautan. */
function sp_marketplace_chips() {
    $mks = $GLOBALS['CFG']['marketplace'] ?? [];
    if (!$mks) return '';
    $bag = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M6 7h12l1 13H5L6 7z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>';
    $out = '<div class="mkt-row">';
    foreach ($mks as $mk) {
        if (!empty($mk['url'])) {
            $out .= '<a class="mkt-chip" href="' . e($mk['url']) . '" target="_blank" rel="noopener">' . $bag . '<span>' . e($mk['label']) . '</span></a>';
        } else {
            $out .= '<span class="mkt-chip soon">' . $bag . '<span>' . e($mk['label']) . '</span><span class="mkt-soon">' . e(t('footer.market_soon')) . '</span></span>';
        }
    }
    $out .= '</div>';
    $out .= '<p class="mkt-note">' . e(t('footer.market_note')) . '</p>';
    return $out;
}
