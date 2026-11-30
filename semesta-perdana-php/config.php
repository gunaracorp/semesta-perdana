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
    /* v6.0.0 — "SUPER APP SEMESTA PERDANA": nama PT mengikuti NPWP resmi
       (PT Solusi Digital Manajemen Internasional), mode siang bebas hitam →
       tema ungu royal, footer upgrade, kode toko tersamakan dengan induk.
       v6.5.0 — rilis bisnis nyata: tanpa mode demo, rekening resmi & marketplace.
/* v8.0.0 — "MAHAKARYA": gabungan 10 fitur terkaya industri nomor cantik Indonesia
       (Skor Cantik, /peruntukan, e-sertifikat, cicilan, tawar harga, ticker LIVE,
       pattern builder, urgensi stok nyata, ItemList JSON-LD, image sitemap)
       + animasi ringan CSS-first. v7.0.0 — SEO FULL POWER + pengunjung live. */
    'app_version' => '8.5.3',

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

    /* ---------- SUMBER DATA ----------
       'csv'   = default aman (600 premium dari data/numbers.csv, tanpa DB)
       'mysql' = SEMUA nomor dari database MySQL (seluruh 177.855).
                 Syarat: impor database/numbers-mysql-full.sql lewat phpMyAdmin,
                 lalu isi kredensial di bawah (dari cPanel → MySQL Databases).
                 Bila koneksi/impornya gagal, situs OTOMATIS jatuh ke CSV —
                 tidak pernah patah. Lihat docs/panduan-deploy-cpanel-v6.pdf. */
    'storage' => 'mysql',
    /* v8.5.3 — KREDENSIAL WAJIB SAMA dengan cPanel kamu (cPanel → MySQL Databases):
       prefix di sini = "semestaperdana_" (sesuai cPanel + screenshot phpMyAdmin).
       Database yang sudah diimpor 177.855 baris = semestaperdana_database.
       Yang wajib KAMU cek/isi: 'user' (harus sudah diberi ALL PRIVILEGES ke DB itu)
       dan 'pass' (password user MySQL yang kamu buat sendiri).
       Salah satu salah → /status menampilkan MERAH + alasan persisnya (tidak
       diam-diam lagi). Situs tetap aman: jatuh sementara ke CSV 600. */
    'mysql' => [
        'host'    => 'localhost',                 // di hampir semua cPanel tetap 'localhost'
        'port'    => 3306,
        'name'    => 'semestaperdana_database',   // ← persis seperti phpMyAdmin kamu
        'user'    => 'semestaperdana_database',   // ← cek cPanel → MySQL Databases → Current Users
        'pass'    => 'GANTI_DENGAN_PASSWORD_DB',  // ← WAJIB GANTI: password user MySQL kamu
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
