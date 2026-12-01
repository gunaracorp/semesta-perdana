<?php
/** SEMESTA PERDANA — konfigurasi situs
 * v11.2.3 "PHP 8.3 FINAL" — permintaan pemilik: turun satu tingkat lagi ke
 *     PHP 8.3 (paling mapan & lama teruji di cPanel; dukungan keamanan s.d.
 *     akhir 2027). Seluruh referensi produksi diganti 8.3: CI dipin 8.3,
 *     README & docs/PANDUAN-DEPLOY.md & docs/biaya.md, pesan error pdo_mysql
 *     sp_mysql.php, LANGKAH 0 BACA-DULU.txt ZIP. Peringatan PHP 8.5 (pdo_mysql
 *     belum tersedia) dipertahankan; histori v11.2.2 tetap utuh;
 * v11.2.2 "PHP 8.4 SOLID" — laporan pemilik: hosting memakai PHP 8.5 yang
 *     BELUM menyediakan ekstensi pdo_mysql → rantai MySQL mati. Penyesuaian
 *     penuh ke PHP 8.4: CI dipin 8.4 (setup-php: mbstring+sqlite3+pdo_sqlite+
 *     pdo_mysql), README & docs/PANDUAN-DEPLOY.md & docs/biaya.md kini
 *     menyarankan 8.4 eksplisit dengan peringatan 8.5, pesan error pdo_mysql
 *     di sp_mysql.php menyebut PHP aktif + obat (Select PHP Version → 8.4),
 *     BACA-DULU.txt ZIP menambah langkah PHP 8.4; WORKLOG + /riwayat-versi
 *     + pesan deploy .cpanel.yml sinkron;
 * v11.2.1 "PANDUAN EMAS" — (1) repo dibersihkan: 3 panduan deploy generasi lama
 *     (v5/v6/v8.5) + dump numbers-mysql-full.sql.gz (kini digantikan bundle v10)
 *     + laporan scraper dihapus; (2) KREDENSIAL CMS dilepas dari repo —
 *     data/cms_auth.php kini .gitignore (deploy tidak pernah menimpa sandi
 *     pemilik) dengan jalur PEMASANGAN PERTAMA baru di /cms; (3) docs/
 *     PANDUAN-DEPLOY.md: 2 jalur setup awam (ZIP sekali-import & Git cPanel) +
 *     builder scripts/sp_pack_site_zip.py; (4) README deploy diperbarui;
 * v11.2.0 "SUPER SEARCH" — (1) FILTER POSISI (depan/tengah/belakang) ala induk
 *     basmallahperdana.com di /katalog — semantika LIKE: dengan digit
 *     pencarian dipakai digit itu; tanpa digit: blok kembaran terpanjang
 *     (run_d/run_len skema v9); depan/belakang dicek independen, tengah =
 *     kecuali zona depan/belakang; (2) PER HALAMAN 12/24/48/96 shareable URL;
 * (3) BERANDA: pita 10 rentang harga berhitungan nyata (satu pass dataset)
 *     + pita operator berhitungan — kepadatan jelajah pusat, kualitas v11;
 * (4) BANNER DARURAT mode CSV 600 di beranda & katalog — kondisi "beranda
 *     600 nomor" tidak pernah diam-diam lagi (3 langkah pemulihan tampil);
 * (5) i18n 15 kunci baru × 10 bahasa; cache CSS v25 / SW sp-v11.2.0;
 * v11.1.0 "PARITAS PLUS" — (1) NOMOR PASANGAN 4–8 digit (paritas menu situs
 *     induk basmallahperdana.com): bucket eksak kekuatan pasangan, halaman
 *     /pasangan/{n}-digit + submenu header + sitemap + i18n 10 bahasa;
 * (2) BERANDA PADAT ala pusat: terbaik per kategori server-rendered;
 * (3) STATISTIK KELAS BISNIS di /statistik-harga (ringkasan pasar, sebaran
 *     harga, pola terpopuler); (4) config-local.php: pengaturan produksi
 *     pemilik (sandi MySQL, marketplace) selamat dari deploy — lihat
 *     docs/CONFIG-LOCAL.md; (5) backup mingguan: scripts/sp_backup_weekly.sh;
 *     cache CSS v24 / JS v36 / SW sp-v11.1.0;
 * v11.0.0 "AURORA IMPERIUM" — (1) tema terang total: porselen aurora +
 *     tinta indigo, kontras WCAG AA dihitung penuh (token inti + 38 chip
 *     kategori/operator); (2) FIX akar bug "kategori/katalog kosong":
 *     .reveal tidak lagi opacity:0 permanen — konten terlihat tanpa JS,
 *     penyembunyian sesaat hanya saat JS siap (.rv oleh main.js);
 *     (3) cache CSS v23 / JS v35 / SW sp-v11.0.0;
 * v10.0.0 FINAL "AMETHIS IMPERIUM" — (1) rebrand warna total emas→amethis;
 * (2) CMS Perdana /cms (login session+CSRF; edit pengaturan/nomor/artikel/
 *     warna aksen/sandi — setiap simpanan dibackup & divalidasi otomatis;
 *     nilai config kini bisa diedit lewat CMS tanpa sentuh berkas ini);
 * (3) jaring pengaman data BARU: data/numbers-full.csv 177.855 baris ikut
 *     repo — rantai 'auto' kini 4 lapis: SQLite → MySQL → CSV penuh →
 *     CSV 600; bug "600 nomor" mustahil kembali; (4) CI diperbaiki
 *     (branches [main] rusak sejak lahir) + verifikasi CSV penuh.
 * Dokumentasi lengkap tiap kunci: README.md & docs/ di repositori
 * https://github.com/gunaracorp/semesta-perdana
 */
return array (
  'app_version' => '11.2.3',
  'live' => 
  array (
    'enabled' => true,
    'window_sec' => 180,
    'floor' => 7,
    'checkout' => true,
  ),
  'storage' => 'auto',
  'mysql' => 
  array (
    'host' => 'localhost',
    'port' => 3306,
    'name' => 'semestaperdana_database',
    'user' => 'semestaperdana_database',
    'pass' => 'GANTI_DENGAN_PASSWORD_DB',
    'charset' => 'utf8mb4',
  ),
  'site_name' => 'SEMESTA PERDANA',
  'tagline' => 'Dunia Nomor Cantik dalam Satu Semesta.',
  'store_codes' => 
  array (
    0 => 'ag',
    1 => 'AK',
    2 => 'AL',
    3 => 'bjkt',
    4 => 'GN',
    5 => 'gx',
    6 => 'IN',
    7 => 'JP',
    8 => 'n81',
    9 => 'OK',
    10 => 'PS',
    11 => 'Y1K1',
    12 => 'N2',
    13 => 'SL',
    14 => 'YB',
    15 => 'BT',
    16 => 'BA',
    17 => 'SN',
    18 => 'LB',
    19 => 'PEB',
    20 => 'NAB',
    21 => 'bn1',
    22 => 'DT',
    23 => 'afn',
    24 => 'JOB',
    25 => 'NSM',
    26 => 'NCS',
    27 => 'SEB',
  ),
  'canonical_base' => 'https://semestaperdana.web.id',
  'wa_admin' => '6285858585809',
  'telegram_bot_token' => '',
  'telegram_chat_id' => '',
  'markup' => 
  array (
    'default' => 5,
    'cats' => 
    array (
      'ekor88' => 0,
      'kembar' => 0,
      'pasangan' => 0,
      'berurutan' => 0,
      'tahun' => 0,
    ),
  ),
  'coupons' => 
  array (
    0 => 
    array (
      'code' => 'TAHUNBARU27',
      'pct' => 10,
      'until' => '2027-01-31',
      'min' => 300000,
      'note' => 'Promo tahun baru 2027',
    ),
    1 => 
    array (
      'code' => 'RAMADAN27',
      'pct' => 7,
      'until' => '2027-03-25',
      'min' => 500000,
      'note' => 'Promo Ramadan 1448',
    ),
  ),
  'referrals' => 
  array (
    0 => 
    array (
      'code' => 'GUGUN',
      'label' => 'Mitra — Gugun Gunara (Komisaris)',
    ),
    1 => 
    array (
      'code' => 'RAHMADINI',
      'label' => 'Rahmadini (Direktur Utama)',
    ),
    2 => 
    array (
      'code' => 'RIZKIOPS',
      'label' => 'Rizki Nugraha (Direktur Operasional)',
    ),
    3 => 
    array (
      'code' => 'BASMALLAH',
      'label' => 'Grup basmallahperdana',
    ),
  ),
  'per_page' => 12,
  'default_lang' => 'id',
  'langs_enabled' => 
  array (
    0 => 'id',
    1 => 'en',
    2 => 'zh',
    3 => 'ja',
    4 => 'ko',
    5 => 'ms',
    6 => 'ar',
    7 => 'hi',
    8 => 'es',
    9 => 'th',
  ),
  'admin_key' => 'V9#qL2@xR7!mK4$pT8&amp;zN5^cW3*yH6@b',
  'bank_accounts' => 
  array (
    0 => 
    array (
      'number' => '0540 7977 31',
      'holder' => 'RAHMADINI',
      'primary' => true,
    ),
  ),
  'marketplace' => 
  array (
    'tiktokshop' => 
    array (
      'label' => 'TikTok Shop',
      'url' => '',
      'handle' => '@semestaperdana',
    ),
    'shopee' => 
    array (
      'label' => 'Shopee',
      'url' => '',
      'handle' => 'semestaperdana',
    ),
    'tokopedia' => 
    array (
      'label' => 'Tokopedia',
      'url' => '',
      'handle' => 'semestaperdana',
    ),
    'lazada' => 
    array (
      'label' => 'Lazada',
      'url' => '',
      'handle' => 'semestaperdana',
    ),
  ),
  'seo' => 
  array (
    'google_site_verification' => 'DHT7aoEmLtKNJ1RwCZ8BcqE4Kqtt4Ph698Lo0Mpbyjs',
    'bing_site_verification' => '',
    'yandex_site_verification' => '',
    'indexnow_key' => 'f3a9c1e7d24b5860a91c47e2b6d0583f',
  ),
  'brand_accent' => '',
);
