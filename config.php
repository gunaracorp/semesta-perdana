<?php
/**
 * SEMESTA PERDANA — konfigurasi situs
 * v6.5.0: RILIS BISNIS NYATA — seluruh jejak "demo" dibersihkan dari situs
 * (banner, FAQ, label, disclaimer, CSS/JS). Situs kini 100% bisnis resmi:
 * rekening resmi terpasang, modul marketplace disiapkan, SEO full-engine.
 * Repo = sumber kebenaran tunggal: deploy via cPanel tidak perlu edit apa pun.
 */
return [
    // Versi aplikasi (tampil sebagai chip di footer; catat setiap upgrade di WORKLOG.md)
    /* v9.1.2 — "SEMUA BISA DIKLIK II": kelanjutan audit interaksi —
       (a) judul /toko/{kode} menampilkan kunci mentah "toko.one.title" di
       SEMUA bahasa — resolver tr() memecah titik per titik (toko→one→title)
       padahal lang files menulis kunci literal 'one.title' satu tingkat →
       tr() kini mencoba sisa segmen digabung sebagai kunci literal;
       (b) teks WhatsApp cicilan dobel mata uang "(Rp Rp 1.120.000)" —
       cicil.wa_tpl sudah memuat "Rp {p}" sementara pemanggil mengirim
       fmt_idr() yang juga berprefiks Rp → kini fmt_num();
       (c) tombol kembali-ke-atas (.backtop) di ponsel tertutup penuh oleh
       WA FAB (keduanya duduk bottom 86px vs 84px) → backtop naik ke
       146px di ≤768px — SEMUA elemen interaktif kini bebas tumpang-tindih;
       (d) repo dibersihkan: berkas verifikasi mati + manifest backup
       menggantung dihapus, mode file kembali 644. */
    /* v9.1.1 — "SEMUA BISA DIKLIK": audit interaksi nyata browser menemukan
       (a) akordeon FAQ (semua halaman) MATI total — main.js memakai
       b.parentElement (H3.acc-h) padahal CSS membaca .acc-item.open → kini
       b.closest('.acc-item'); (b) link mati /operator/lainnya (3 nomor DB
       ber-operator LAINNYA tanpa meta) → meta resmi + og fallback; (c) dropdown
       "Min angka kembar/berurutan" salah teks "Semua Harga" → kunci baru
       fields2.any 10 bahasa; (d) field harga min–max sempit menumpuk → 264px. */
    /* v9.1.0 — "SATU CAHAYA": satu tema gelap kontras absolut —
   mode siang/malam DIHAPUS TOTAL (tombol 🌙, localStorage sp_theme, seluruh
   blok CSS data-theme="light"); mustahil lagi ada teks putih di atas putih
   atau teks gelap di atas gelap. WA FAB dinaikkan di atas bottom-nav mobile
   (fix "WA tidak terlihat"); .cpanel.yml TIDAK lagi menghapus database/ —
   akar bug "600 nomor" di live (SQLite ikut terhapus setiap deploy).
       v9.0.0 — "PRISMA NUSA": 31 kategori berwarna + rantai sumber AUTO —
   FIX AKAR BUG "600": bila MySQL cPanel belum diimpor, situs TIDAK lagi
   jatuh diam-diam ke CSV 600, karena SQLite penuh (177.855 nomor) ikut
   repo dan jadi sumber pertama tanpa konfigurasi apa pun.
       v6.0.0 — "SUPER APP SEMESTA PERDANA": nama PT mengikuti NPWP resmi
       (PT Solusi Digital Manajemen Internasional), footer upgrade, kode toko tersamakan dengan induk.
       v6.5.0 — rilis bisnis nyata: tanpa mode demo, rekening resmi & marketplace.
       v8.0.0 — "MAHAKARYA": gabungan 10 fitur terkaya industri nomor cantik Indonesia
       + animasi ringan CSS-first. v7.0.0 — SEO FULL POWER + pengunjung live. */
    'app_version' => '9.1.2',

    /* v7.0.0: PENGUNJUNG LIVE + NOTIFIKASI CHECKOUT — sosial bukti di semua halaman.
       - /api/live  : hitungan pengunjung online (sesi anonim 3 menit terakhir,
                      file JSON tanpa IP tanpa data pribadi) + widget badge hijau.
       - 'floor'    : dasar tampilan online yang dijumlahkan dgn pengunjung nyata
                      (0 = tampil angka nyata saja).
       - 'checkout' : notifikasi "Checkout Terbaru" tiap 1 menit dari
                      data/checkout-dummy.php (100 pesanan nomor cantik). */
    'live' => [
        'enabled'    => true,
        'window_sec' => 180, /* sesi dianggap online selama 3 menit terakhir */
        'floor'      => 7,   /* dasar tampilan — naikkan/turunkan sesuai ramai sepi */
        'checkout'   => true,
    ],

    /* ---------- SUMBER DATA (v9.0.0: RANTAI CERDAS) ----------
       'auto'   = DEFAULT v9 — coba berurutan: SQLite penuh (database/
                  numbers.sqlite ikut repo, 177.855 nomor, TANPA setup)
                  → MySQL (bila sudah diimpor & kredensial benar)
                  → CSV 600 premium (jaring penyelamat, TIDAK PERNAH diam:
                    /status selalu menunjukkan sumber akhir + alasan).
       'sqlite' = paksa SQLite saja.  'mysql' = paksa MySQL saja.
       'csv'    = paksa CSV saja.
       Mode MySQL tetap tersedia utk hosting yang mau sinkron live:
       impor database/numbers-mysql-full.sql lewat phpMyAdmin, lalu isi
       kredensial di bawah (dari cPanel → MySQL Databases).
       Lihat docs/panduan-deploy-cpanel-v6.pdf & docs/mysql-mode.md. */
    'storage' => 'auto',
    /* v9.0.0: MySQL kini OPSIONAL (SQLite sudah membawa 177.855 nomor).
       Isi HANYA bila ingin sumber MySQL live: cek cPanel → MySQL Databases,
       user harus diberi ALL PRIVILEGES ke DB, lalu impor SQL dump penuh.
       Salah satu salah → /status menampilkan baris MySQL MERAH + alasan
       persisnya; situs tetap sehat dari SQLite (bukan CSV 600 lagi). */
    'mysql' => [
        'host'    => 'localhost',                 // di hampir semua cPanel tetap 'localhost'
        'port'    => 3306,
        'name'    => 'semestaperdana_database',   // ← persis seperti phpMyAdmin kamu
        'user'    => 'semestaperdana_database',   // ← cek cPanel → MySQL Databases → Current Users
        'pass'    => 'GANTI_DENGAN_PASSWORD_DB',  // ← WAJIB GANTI bila memakai MySQL
        'charset' => 'utf8mb4',
    ],

    // Nama situs (dipakai di title, JSON-LD, footer)
    'site_name' => 'SEMESTA PERDANA',
    'tagline'   => 'Dunia Nomor Cantik dalam Satu Semesta.',

    /* v6.0.0: KODE TOKO — persis daftar reseller induk basmallahperdana.com
       (dropdown "Kode" halaman pencarian induk, terkunci 28 kode; '*' = Semua Kode).
       Penugasan nomor→toko deterministik via sp_kode_toko() di helpers.php. */
    'store_codes' => ['ag','AK','AL','bjkt','GN','gx','IN','JP','n81','OK','PS','Y1K1',
                      'N2','SL','YB','BT','BA','SN','LB','PEB','NAB','bn1','DT','afn',
                      'JOB','NSM','NCS','SEB'],

    // Domain final untuk canonical / sitemap / hreflang.
    // Jika masih tahap dev, biarkan kosong ('') — canonical memakai URL saat itu.
    'canonical_base' => 'https://semestaperdana.web.id',

    // Nomor WhatsApp resmi perusahaan (0858-5858-5809 — Telkomsel, pola 58×4 + 09).
    // Nomor ini milik PT, BUKAN produk katalog — tidak dijual.
    'wa_admin' => '6285858585809',

    // Notifikasi booking via Telegram (v4.49.0 Hari 49).
    // Isi token bot (@BotFather) + chat id admin; KOSONG = notifikasi mati (aman).
    'telegram_bot_token' => '',
    'telegram_chat_id' => '',

    // Markup harga berjenjang (v4.51.0 Hari 51) — aturan terpusat, persen.
    // Harga tampil = harga sumber × (1 + markup), dibulatkan KE ATAS ke ribuan.
    // Kategori yang cocok: pakai persen kategori (prio daftar di bawah); sisanya default.
    // Markup tampil transparan: halaman nomor selalu menampilkan harga sumber.
    'markup' => [
        'default' => 5,
        'cats' => ['ekor88' => 20, 'kembar' => 12, 'pasangan' => 10, 'berurutan' => 8, 'tahun' => 6],
    ],

    // Kupon musiman (v4.52.0 Hari 52) — kode via WA/promo; masa aktif tegas.
    // Diskon % dihitung DARI total setelah diskon bundling. until = tanggal terakhir berlaku.
    'coupons' => [
        ['code' => 'TAHUNBARU27', 'pct' => 10, 'until' => '2027-01-31', 'min' => 300000, 'note' => 'Promo tahun baru 2027'],
        ['code' => 'RAMADAN27', 'pct' => 7, 'until' => '2027-03-25', 'min' => 500000, 'note' => 'Promo Ramadan 1448'],
    ],

    // Kode referral (v4.53.0 Hari 53) — tautan unik per mitra/pelanggan:
    // https://semestaperdana.web.id/?ref=KODE → dicatat anonim (hitungan saja,
    // tanpa data pribadi) & ditambahkan "Ref: KODE" ke pesan WhatsApp pembeli.
    'referrals' => [
        ['code' => 'GUGUN', 'label' => 'Mitra — Gugun Gunara (Komisaris)'],
        ['code' => 'RAHMADINI', 'label' => 'Rahmadini (Direktur Utama)'],
        ['code' => 'RIZKIOPS', 'label' => 'Rizki Nugraha (Direktur Operasional)'],
        ['code' => 'BASMALLAH', 'label' => 'Grup basmallahperdana'],
    ],

    // Jumlah nomor per halaman pada katalog / kategori / operator
    'per_page' => 12,

    // Bahasa default & daftar bahasa aktif (urutan menentukan switcher)
    'default_lang' => 'id',
    'langs_enabled' => ['id', 'en', 'zh', 'ja', 'ko', 'ms', 'ar', 'hi', 'es', 'th'],

    /* v4.85.0 (Hari 85): kunci akses /admin — KOSONG = halaman admin MATI (fail-closed).
       v5.1.2: terisi (keputusan pemilik) — kunci >=24 karakter, simpan rahasia,
       rotasi berkala. /admin hanya mengampilkan kesehatan data, tanpa operasi merusak. */
    'admin_key' => 'V9#qL2@xR7!mK4$pT8&zN5^cW3*yH6@b',

    /* v6.5.0: REKENING PEMBAYARAN RESMI — persis halaman Pembayaran situs induk
       basmallahperdana.com (/page/pembayaran). Pemilik rekening: RAHMADINI,
       Direktur Utama — pemilik semestaperdana.web.id dan grup basmallahperdana.
       Nama bank tidak tertera di situs induk: selalu dikonfirmasi tim via WhatsApp
       sebelum transfer (anti-fraud). Tampil di /cara-pembelian & /kontak. */
    'bank_accounts' => [
        ['number' => '0540 7977 31', 'holder' => 'RAHMADINI', 'primary' => true],
    ],

    /* v6.5.0: MARKETPLACE RESMI — TikTok Shop · Shopee · Tokopedia · Lazada.
       Status: MASIH DIGARAP TIM IT. 'url' = '' → situs menampilkan chip "Segera"
       (tanpa link mati). Saat toko resmi aktif, tim IT cukup mengisi 'url' di sini —
       footer, halaman kontak, dan JSON-LD sameAs otomatis mengikuti. */
    'marketplace' => [
        'tiktokshop' => ['label' => 'TikTok Shop', 'url' => '', 'handle' => '@semestaperdana'],
        'shopee'     => ['label' => 'Shopee',      'url' => '', 'handle' => 'semestaperdana'],
        'tokopedia'  => ['label' => 'Tokopedia',   'url' => '', 'handle' => 'semestaperdana'],
        'lazada'     => ['label' => 'Lazada',      'url' => '', 'handle' => 'semestaperdana'],
    ],

    /* v6.5.0: SEO FULL-ENGINE — meta verifikasi mesin pencari.
       Isi dari Google Search Console / Bing Webmaster Tools / Yandex Webmaster;
       KOSONG = meta tidak dicetak (aman). Tim IT tinggal menempelkan kodenya. */
    'seo' => [
        /* v6.5.1: KODE VERIFIKASI RESMI — diberikan langsung oleh pemilik dari
           Google Search Console (properti semestaperdana.web.id). Meta
           <meta name="google-site-verification"> otomatis tercetak di semua halaman. */
        'google_site_verification' => 'DHT7aoEmLtKNJ1RwCZ8BcqE4Kqtt4Ph698Lo0Mpbyjs',
        'bing_site_verification'   => '',
        'yandex_site_verification' => '',
        /* v7.0.0: KUNCI INDEXNOW — protokol ping resmi Bing/Seznam/Yandex/Yep.
           File kunci publik {key}.txt ada di root repo; ping dikirim tim ke
           https://api.indexnow.org/indexnow?url=URL&key=KUNCI setiap rilis. */
        'indexnow_key' => 'f3a9c1e7d24b5860a91c47e2b6d0583f',
    ],
];
