# 📖 TUTORIAL TERBARU v8.5.0 — SEMESTA PERDANA
## Database Dari Awal / Upgrade dari Database v5 · Kategori Lengkap · Kode Toko · 177.855 Nomor

> **Jawaban atas pertanyaan Anda:** database v5 yang dulu dibuat **tetap bisa dipakai**
> lewat file upgrade (Jalur B) — tapi kalau ingin mulai bersih dan paling dijamin
> kedeteksi semua, **buat database dari awal** (Jalur A). Dua jalur sama-sama
> menghasilkan: 177.855 nomor + **28 kode toko tersimpan di database** + 10 kategori
> + pencarian instan + tema + widget WhatsApp.

---

## JALUR A — Database dari awal (paling bersih, ±15 menit)

**A1. Buat database baru** — cPanel → *MySQL® Databases*:
   - Kolom *Create New Database*: `semestaperdana85` → Create.
   - *MySQL Users*: buat user baru (mis. `sp85_user`) + password kuat → Create.
   - *Add User To Database*: pilih keduanya → **ALL PRIVILEGES** → Save.
   - Catat persis: nama DB & user **berprefix cPanel** (mis. `semesta_semestaperdana85`).

**A2. Isi kredensial di `config.php`** (baris ~43):
```php
'mysql' => [
    'host' => 'localhost',
    'port' => 3306,
    'name' => 'ISI_NAMA_DATABASE',   // persis dari A1
    'user' => 'ISI_NAMA_USER',       // persis dari A1
    'pass' => 'ISI_PASSWORD',
    'charset' => 'utf8mb4',
],
```
(`'storage' => 'mysql'` sudah benar — jangan diubah.)

**A3. Impor 2 file via phpMyAdmin** (pilih database baru → tab **Import**):
   1. `database/schema.sql` — membuat tabel `numbers` (v8.5: sudah ada kolom `kode_toko` + index).
   2. `database/numbers-mysql-full.sql.gz` — 177.855 nomor **dengan kode toko**.
   Bila upload ditolak karena ukuran: pakai versi `.gz` (1,6 MB) atau naikkan *upload_max_filesize* di MultiPHP INI.

**A4. Upload kode v8.5.0** — File Manager → `public_html`:
   - Backup lama (seleksi → Compress), hapus file PHP lama, upload `semesta-perdana-v8.5.0.zip`, Extract, pastikan `index.php` & `sw.js` langsung di root.

**A5. MultiPHP INI Editor** → domain Anda → `memory_limit = 512M`.

**A6. Ctrl+F5** di situs → lanjut ke tabel VERIFIKASI di bawah.

## JALUR B — Upgrade database v5 yang sudah ada (tanpa re-import, ±2 menit)

1. Upload kode v8.5.0 seperti A4 (data tak disentuh).
2. phpMyAdmin → pilih database v5 lama Anda → tab **SQL** → tempel seluruh isi
   `database/upgrade-v5-ke-v85.sql` → **Go**.
   (File ini: menambah kolom `kode_toko` + index, lalu mengisi 28 kode via
   `ELT(CRC32(nomor) % 28 + 1, …)` — hasilnya **identik** dengan perhitungan situs.)
3. Pastikan kredensial `config.php` menunjuk database v5 lama itu → memory_limit 512M → Ctrl+F5.

---

## ✅ VERIFIKASI (jalankan setelah Jalur A atau B)

| # | Cek | Cara | Hasil wajib |
|---|-----|------|-------------|
| 1 | Versi | Buka `/riwayat-versi`, atau F12 → Console | **v8.5.0** |
| 2 | Full database | Beranda → statistik | **177.855** |
| 3 | Kode toko di database | phpMyAdmin → `SELECT COUNT(*) FROM numbers WHERE kode_toko=''` | **0** |
| 4 | Kode toko di UI | `/katalog` → kartu nomor | chip hijau **🏪 kode** (ag, AK, GN…) |
| 5 | Filter kode | Dropdown **Kode** di katalog → pilih salah satu | Hanya nomor kode itu |
| 6 | Kode di pencarian instan | `/katalog` ketik `88` | Hasil memuat `· 🏪 kode` |
| 7 | Kategori lengkap | Buka 10 halaman `/kategori/…` (kembar, pasangan, berurutan, ekor-88, ekor-00, pola-ab-ab, pola-aa-bb, pola-ab-ba, tahun, simetris) | Semua berisi nomor |
| 8 | Operator | `/operator/telkomsel` dst. | Berisi nomor |
| 9 | Tema | Klik 🌙/☀️ | Terang↔Gelap langsung |
| 10 | WhatsApp | Ikon WA pojok kanan bawah | Panel terbuka |
| 11 | Sitemap | `/sitemap-nomor.xml` | **9 chunk** |
| 12 | PWA | Buka `/sw.js` | File JS (bukan HTML) |
| 13 | MySQL aktif | `/admin` → blok Penyimpanan | MySQL 177.855, bukan CSV |

## 🚑 Kalau ada yang tidak kedeteksi

- **Masih 600?** → `/admin` baca pesannya: kredensial salah / pdo_mysql mati / tabel kosong. Cek A1 catatan prefix, `Select PHP Version` → centang **pdo_mysql**.
- **Kode toko kosong di chip?** → DB belum menjalankan upgrade SQL (Jalur B langkah 2) atau dump lama tanpa kolom — aplikasi otomatis menghitung crc32, jadi tetap tampil; untuk menyimpan sungguhan jalankan upgrade SQL / impor dump v8.5.
- **500 / kosong?** → memory_limit belum 512M.
- Detail penuh + troubleshooting: `docs/mysql-mode.md` di dalam zip.
