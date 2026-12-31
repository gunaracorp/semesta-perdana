<?php
/** SEMESTA PERDANA — konfigurasi situs
 * v10.0.0 — diedit lewat CMS pada 02-12-2026 19:55.
 * Komentar lengkap & dokumentasi setiap kunci: lihat config.php di repositori
 * (https://github.com/gunaracorp/semesta-perdana). Tipe & struktur kunci
 * dipertahankan persis — aplikasi membaca kunci-kunci ini di seluruh situs.
 */
return array (
  'app_version' => '16.0.0',
  /* v14.0.0 NEXUS COMMAND — pengaturan pusat komando pemilik.
     nexus.target_bulanan: target penjualan bulanan (Rupiah).
     0 = otomatis (110% penjualan bulan lalu, dibulatkan ke 10 ribu);
     null bila belum ada dasar — dashboard menampilkan "belum bisa dihitung". */
  'nexus' =>
  array (
    'target_bulanan' => 0,
  ),
  'live' => 
  array (
    'enabled' => true,
    'window_sec' => 180,
    'floor' => 7,
    'checkout' => true,
  ),
  'storage' => 'mysql',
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
    'default' => 12,
    'cats' => 
    array (
      'ekor88' => 18,
      'kembar' => 15,
      'pasangan' => 15,
      'berurutan' => 15,
      'tahun' => 10,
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
  /* v16.0.0 IMPERIUM */
  'keamanan' =>
  array (
    'auto_lock_menit' => 15,
  ),
  'maintenance' =>
  array (
    'aktif' => 0,
    'pesan' => '',
    'diperbarui' => '',
  ),
);
