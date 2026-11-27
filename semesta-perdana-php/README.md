# SEMESTA PERDANA — Versi PHP Multi-Halaman (Shared Hosting)

**Dunia Nomor Cantik dalam Satu Semesta.**

Aplikasi PHP murni tanpa database, tanpa Composer, tanpa build step — dibuat khusus
agar bisa di-upload langsung ke shared hosting Indonesia (cPanel) dan langsung jalan.

## Struktur

```
semesta-perdana-php/
├── index.php            ← front controller + router (semua URL masuk di sini)
├── config.php           ← SATU-SATUNYA file yang perlu diedit sebelum go-live
├── .htaccess            ← URL cantik, cache, kompresi, header keamanan
├── router-dev.php       ← hanya untuk pengujian lokal (php -S), tidak wajib di hosting
├── includes/
│   ├── helpers.php      ← mesin pola, pencarian, format Rupiah/tanggal, pagination
│   ├── i18n.php         ← pemilih bahasa (?lang= / cookie)
│   └── layout/          ← header & footer global (meta SEO, JSON-LD, nav, footer)
├── lang/                ← 10 bahasa: id en zh ja ko ms ar hi es th (default: id)
├── data/
│   └── numbers.csv      ← inventaris demo (id, nomor, harga, status, umur_hari)
├── pages/               ← 14 halaman: home, katalog, nomor, kategori, operator,
│                          buy, about, faq, articles, article, contact, 404,
│                          sitemap.xml, robots.txt
├── assets/              ← style.css + main.js (vanilla, tanpa dependensi)
└── database/schema.sql  ← skema MySQL untuk fase backend berikutnya (opsional)
```

## Halaman yang tersedia (± 85 URL)

| URL | Isi |
| --- | --- |
| `/` | Beranda: hero + pencarian, statistik live, 10 kategori, unggulan, terbaru, langkah, keunggulan, FAQ, artikel, CTA |
| `/katalog` | Mesin pencari penuh: `?q=`, `op`, `cat`, `status`, `price`, `sort`, `page` — semua server-side, SEO-friendly |
| `/nomor/{id}/{slug}` | Halaman detail per nomor (59 halaman) — pola, harga, status, nomor serupa, JSON-LD Product/Offer |
| `/kategori/{slug}` | 10 halaman kategori pola (kembar, pasangan, berurutan, ekor-88, ekor-00, pola-ab-ab, pola-aa-bb, pola-ab-ba, tahun, simetris) |
| `/operator/{slug}` | 6 halaman operator (telkomsel, xl, axis, indosat, tri, smartfren) + prefix chips |
| `/cara-pembelian` `/tentang` `/faq` `/kontak` | Halaman statis lengkap per bahasa |
| `/artikel` + `/artikel/{slug}` | 3 artikel penuh (3–4 paragraf per bahasa) + JSON-LD Article |
| `/sitemap.xml` `/robots.txt` | Dinamis, memuat semua 85 URL |
| 404 | Halaman ramah + link kembali |

Semua halaman mendapat: canonical, hreflang (10 bahasa + x-default), Open Graph,
JSON-LD sesuai konten (Organization, WebSite, FAQPage, Product, Article, BreadcrumbList).

## Fitur

- **10 bahasa penuh** — switcher di header, tersimpan di cookie 30 hari; Arab otomatis RTL.
- **Pencarian server-side** — awalan/akhiran/mengandung, filter, urutan, pagination
  (tanpa JavaScript, tahan di hosting apa pun).
- **Deteksi pola otomatis** di PHP — chip label ikut bahasa aktif (PASANGAN ×4, TAHUN 2025, dll.).
- **Desain & animasi** yang sama dengan versi statis: starfield, orbit, reveal, count-up style.
- **Tanpa ekstensi PHP khusus** — tidak butuh intl/mbstring (pakai number_format & nama bulan per bahasa).
- **Keamanan dasar** — output di-escape (`e()`), folder internal diblokir .htaccess,
  header nosniff/frame-options/referrer-policy, `display_errors` mati.
- **Mode demo** — banner + label "inventaris demo"; matikan lewat config setelah sumber resmi aktif.

## Deploy ke shared hosting (cPanel)

1. Zip seluruh isi folder ini, upload ke `public_html` (atau subfolder), extract.
2. Edit `config.php`:
   - `wa_admin` → nomor WhatsApp admin asli (format 62…),
   - `canonical_base` → domain final (mis. `https://semestaperdana.web.id`),
   - `demo` → `false` hanya setelah inventaris resmi terhubung.
3. Selesai — tidak ada command, migration, atau setup lain. PHP 7.4+ cukup.
4. Uji cepat setelah upload: buka `/`, `/katalog?q=*8888`, `/sitemap.xml`.

## Mengelola inventaris

Edit `data/numbers.csv` (bisa lewat File Manager cPanel):

```csv
id,nomor,harga,status,umur_hari
1,081188888888,125000000,AVAILABLE,30
```

- `status`: `AVAILABLE` / `RESERVED` / `SOLD` (`HIDDEN` untuk sembunyikan).
- `umur_hari`: umur data — dipakai untuk tanggal "Diperbarui" dan urutan "Terbaru".
- Tambah/hapus baris → sitemap, katalog, halaman nomor, dan semua hitungan ikut berubah otomatis.

## Pengujian lokal

```bash
php -S 127.0.0.1:8088 router-dev.php   # dari folder ini
```

Buka `http://127.0.0.1:8088/`. Di hosting Apache, `router-dev.php` tidak dibutuhkan —
`.htaccess` yang mengatur semua rewrite.

## Catatan desain (kenapa CSV, bukan MySQL)

Inventaris demo diputar dari CSV agar aplikasi **langsung jalan** di shared hosting
tanpa membuat database. Untuk fase backend (dashboard admin, import otomatis, locking
pemesanan, audit log), skema MySQL lengkap sudah disiapkan di `database/schema.sql` —
cukup impor lewat phpMyAdmin dan ganti loader di `includes/helpers.php` (`sp_load_numbers`)
dari CSV ke PDO. Struktur data CSV identik dengan kolom tabel.

## Versi statis

Folder `../semesta-perdana/` masih berisi versi satu-file HTML (pratinjau cepat).
Untuk produksi di shared hosting dengan banyak halaman, gunakan folder PHP ini.
