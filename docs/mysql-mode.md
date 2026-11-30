# Sumber Data — Dari Mode MySQL ke Rantai AUTO v9 (177.855 Nomor)

> **v9.0.0 "PRISMA NUSA" — BACA INI DULU:** bug "situs hanya 600" sudah dibunuh
> secara struktural. `config.php` kini `'storage' => 'auto'` — rantai sumber
> **SQLite penuh (database/numbers.sqlite v9, 177.855 nomor, ikut repo, TANPA
> setup apa pun) → MySQL (opsional) → CSV 600 (jaring aman)**. Upload repo ke
> hosting → langsung 177.855. Semua keputusan sumber tampil keras di **/status**.
> Dokumen di bawah tetap valid untuk Anda yang ingin sumber MySQL live.

Sumber data resmi: **dataset nomor induk basmallahperdana.com** — dump penuh
`database/numbers-mysql-full.sql` (177.855 nomor, kolom pola praterkomputasi:
`operator, cat_primary, cats, run_d, run_len, serial_len, ekor`) ATAU — sejak
v9 — `database/numbers.sqlite` (skema v9, dibangun `php scripts/sp_build_sqlite_v9.php`,
menggunakan mesin kategori aplikasi yang sama).

## Kenapa situs bisa "hanya 600" (dan kenapa itu tidak akan terjadi lagi di v9)?

Pada v8, `config.php` memakai `'storage' => 'mysql'`. Bila koneksi/tabel MySQL **gagal**
(impornya belum dilakukan, kredensial salah, atau ekstensi `pdo_mysql` mati),
aplikasi **jatuh diam-diam ke CSV 600 premium** agar situs tidak patah. Ini
desain anti-crash v5.1.0 — bukan bug, tapi jebakan.

v9 menghapus jebakan itu: mode `auto` mencoba SQLite dulu (file ikut repo — tidak
bisa "belum diimpor"), lalu MySQL, lalu CSV — dan **tidak pernah diam**: panel
**/status** menampilkan baris ① SQLite, ② MySQL, ③ CSV beserta alasan manusiawi
dan langkah perbaikan bila fallback terjadi.

## Impor via phpMyAdmin (cPanel) — 3 langkah

1. Buat database + user (mis. `semestaperdana_webid`) dan beri ALL PRIVILEGES.
2. Isi kredensial di `config.php` → blok `'mysql' => [...]` (host hampir selalu `localhost`).
3. phpMyAdmin → pilih database → tab **Import** → pilih SATU berkas:
   a. **(UTAMAKAN, v10)** `database/numbers-mysql-bundle.sql.gz` — 1 file
      lengkap: 5 tabel skema + tabel `toko` (28 kode unik + statistik) +
      177.855 baris, transaksi tunggal, idempoten (aman diimpor ulang);
   b. (alternatif lama) `database/schema.sql` lalu
      `database/numbers-mysql-full.sql.gz` (±2 MB).
4. Verifikasi: buka **/admin** → baris MySQL harus menampilkan 177.855; beranda
   memuat "Nomor Terdaftar 177.855"; sitemap nomor menjadi 9 chunk
   (`/sitemap-nomor.xml`).

## Wajib: memory_limit ≥ 512M

Mode MySQL memuat index per permintaan (desain v5.1.0 — pola praterkomputasi,
buffer refcount). Set di **MultiPHP INI Editor cPanel**: `memory_limit = 512M`.
Untuk mod_php, `.htaccess` v8.2.0 sudah menyetel otomatis.

## Troubleshooting cepat

| Gejala | Sebab | Solusi |
|---|---|---|
| Admin: "CSV fallback" | DB belum diimpor | Ikuti 4 langkah di atas |
| Admin: koneksi gagal | Kredensial/prefix user salah | Samakan persis dgn cPanel (user DB sering berprefix) |
| Admin: pdo_mysql tidak ada | Ekstensi mati | cPanel → Select PHP Version → centang pdo_mysql |
| Halaman 500 / kosong | memory_limit rendah | 512M (MultiPHP INI) |
| Pencarian instan masih 600 | cache aset lama | Aset memakai `?v=` — SW v8.2.0 network-first; Ctrl+F5 |

## Import selalu gagal di phpMyAdmin? (v8.5.1 dump berbatch)

Dump lama menyimpan 177.855 baris sebagai SATU statement INSERT ~17 MB — di
banyak shared cPanel melebihi `max_allowed_packet` (umumnya 16M) dan memicu
`1153 packet bigger` / `2006 gone away` / timeout. Dump v8.5.1 ditulis ulang
menjadi **178 statement × 1.000 baris (max ±95 KB)** — lolos di host mana pun:
- `database/numbers-mysql-bundle.sql.gz` — **IMPOR SEKALI v10 (UTAMAKAN)**: skema lengkap 5 tabel + tabel baru `toko` (28 kode unik + statistik nyata) + 177.855 baris dalam SATU transaksi; idempoten (drop dulu, aman diulang). Diuji impor nyata MySQL 8.0.44: sukses 3,5 detik; SELECT 13 kolom aplikasi & UPDATE ala CMS terverifikasi.
- `database/numbers-mysql-full.sql.gz` — **SKEMA + DATA, SEKALI impor** (v9.1.0: satu file = schema.sql + 177.855 baris skema v9 13 kolom — ber-id, cat_primary 31 kategori, kode_toko).
- Penyebab gagal lain + arti tiap pesan error: PANDUAN-DEPLOY-v8.5.0.md bagian
  "Tabel arti error import phpMyAdmin" (termasuk 1046 "No database selected":
  klik nama database dulu sebelum Import).

## Sudah punya database versi 5? Upgrade tanpa re-import

Jalankan `database/upgrade-v5-ke-v85.sql` di phpMyAdmin (pilih database → tab
SQL): menambah kolom `kode_toko` + index lalu mengisi 28 kode via
`ELT(CRC32(nomor) % 28 + 1, …)` — hasil **identik** dengan perhitungan
aplikasi. Data tidak disentuh, tidak ada re-import. Database masih versi 5
dan ingin mulai bersih? Impor `numbers-mysql-bundle.sql.gz` di atas (sudah
menyertakan seluruh skema v9 + kode_toko + tabel toko).

## Uji lokal tanpa MySQL (untuk pengembang)

`includes/sp_mysql.php` membaca `SP_MYSQL_TEST_DSN` (PDO DSN apa pun, mis.
sqlite) sebelum kredensial produksi:

```bash
# v9.1.0: salinan dataset pengujian dihapus — dataset TUNGGAL. Uji DSN sqlite
# memakai numbers.sqlite sendiri (smoke test lokal, baca-saja):
SP_MYSQL_TEST_DSN="sqlite:$PWD/database/numbers.sqlite" \
  php -d memory_limit=1024M -S 127.0.0.1:8099 router-dev.php
```

Seluruh jalur MySQL (katalog, detail nomor, skor, sitemap 9 chunk, statistik)
lalu berjalan dengan 177.855 nomor identik produksi.

## Rebuild artefak data (jika dataset diperbarui)

```bash
python3 scripts/sp_build_mysql_bundle_v10.py  # bundel impor-sekali v10 → database/numbers-mysql-bundle.sql(.gz)
python3 scripts/sp_build_mysql_full.py   # dump MySQL v9 (data saja) → database/numbers-mysql-full.sql.gz
python3 scripts/sp_build_search.py       # 89 chunk pencarian instan → assets/search/
python3 scripts/sp_gen_css_v9.py         # chip CSS warna kategori dark-only
```
