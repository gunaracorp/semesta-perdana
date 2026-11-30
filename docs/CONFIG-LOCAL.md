# CONFIG-LOCAL — Pengaturan Produksi yang Selamat dari Deploy

**Masalah yang diselesaikan (v11.1.0).** Selama ini `config.php` disalin
penuh dari repositori ke `public_html` setiap kali tombol **Update from
Remote** ditekan. Akibatnya pengaturan produksi yang Anda edit langsung di
server (mode MySQL + sandi asli setelah perbaikan November) **tertimpa
kembali menjadi placeholder** di deploy berikutnya — situs lalu diam-diam
kembali ke SQLite. Kelas bug yang sama dengan "600 nomor" era lama: lapisan
deploy menimpa state produksi tanpa suara.

**Solusi.** `index.php` kini memuat `config-local.php` (bila ada) SETELAH
`config.php`, dan meng-merge-nya rekursif. Berkas ini:

- tidak ada di repositori (`.gitignore`), jadi tidak pernah ikut deploy;
- tidak pernah dihapus `.cpanel.yml` (tidak termasuk daftar pembersihan);
- diblokir `.htaccess` (`Require all denied`) — tidak bisa dibuka browser;
- boleh berisi sandi asli tanpa melanggar hukum kerja R7 (tidak pernah
  dikirim ke chat / dikommit).

## Cara pakai (sekali saja, 2 menit)

1. Di cPanel → File Manager → `public_html`, buat berkas `config-local.php`
   (atau salin dari `config-local.php.example` yang ada di repositori).
2. Isi persis seperti contoh di dalam berkas — bagian paling penting:

```php
<?php
return array(
    'storage' => 'auto', /* atau 'mysql' sesuai pilihan Anda */
    'mysql' => array(
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'semestaperdana_database',
        'user' => 'semestaperdana_database',
        'pass' => 'PASSWORD_MYSQL_ASLI',
        'charset' => 'utf8mb4',
    ),
    'marketplace' => array(
        'tokopedia' => array('url' => 'https://www.tokopedia.com/TOKO-ASLI'),
        'lazada'    => array('url' => 'https://www.lazada.co.id/shop/TOKO-ASLI'),
        'shopee'    => array('url' => 'https://shopee.co.id/TOKO-ASLI'),
        'tiktokshop'=> array('url' => 'https://www.tiktok.com/@TOKO-ASLI'),
    ),
);
```

3. Simpan. Buka `/status` — kolom MySQL harus hijau bila diisi benar.

> **Pindahan pengaturan Anda yang sekarang:** karena Anda sudah edit
> `config.php` di server (mode mysql + sandi asli), sekali saja pindahkan
> kedua nilai itu ke `config-local.php`, lalu biarkan deploy berikutnya
> menimpa `config.php` dengan versi repositori — tidak ada lagi yang hilang.

## Urutan kebenaran pengaturan (lama dipakai = menang terakhir)

```
config.php (repositori)  →  config-local.php (pemilik)  →  CMS /cms (runtime)
```

CMS tetap berfungsi mengedit `config.php`; nilai `config-local.php` selalu
menang di atasnya untuk kunci yang disebut. Jadi: sandi MySQL & URL
marketplace di `config-local.php`, pengaturan harian lewat `/cms`.
