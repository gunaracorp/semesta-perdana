# Data Inventaris — SEMESTA PERDANA

Terakhir diperbarui: **27 November 2026**

## Dua jalur data yang tersedia

### 1. Mode CSV (aktif sekarang) — `data/numbers.csv`
- **600 nomor premium** hasil kurasi katalog pembanding (pola khusus, harga Rp 150rb–10jt),
  seimbang di 6 operator (TELKOMSEL/XL/INDOSAT/AXIS/TRI/SMARTFREN) dan 9 pola
  (pasangan, AA BB, AB AB, AB BA, berurutan, ekor-88, ekor-00, tahun, simetris).
- 600 baris ini aman untuk shared hosting biasa: setiap kunjungan halaman membaca seluruh CSV
  dan menganalisis polanya dalam < 0,05 detik.
- Format kolom: `id,nomor,harga,status,umur_hari` (status: AVAILABLE/SOLD/HIDDEN).

### 2. Mode MySQL (untuk katalog penuh 177.855 nomor) — `database/`
- `schema.sql` → struktur tabel (jalankan dulu).
- `numbers-full-177855.sql` → **seluruh 177.855 nomor** hasil scrape 27-11-2026, batch 1.000
  baris per INSERT dalam satu transaksi (± 6,7 MB).
- Impor via phpMyAdmin: pilih database → tab Import → unggah kedua file berurutan.
- Setelah itu arahkan loader data ke PDO (ganti `sp_load_numbers()` di
  `includes/helpers.php` untuk membaca tabel `numbers`).

## Sebelum go-live — checklist
1. `config.php`: isi `wa_admin` dengan nomor WhatsApp asli (format 62…).
2. `config.php`: set `'demo' => false` **hanya setelah** sumber inventaris resmi terhubung
   (banner "Mode Demo" akan hilang).
3. `config.php`: `canonical_base` sudah diarahkan ke `https://semestaperdana.web.id` —
   sesuaikan bila domain berubah.
4. Halaman `/cara-pembelian` dan `/kontak`: sesuaikan rekening/metode pembayaran.

## Sumber & pembaruan data
- Dataset berasal dari snapshot katalog publik basmallahperdana.com (27-11-2026, 177.855 nomor,
  terverifikasi 10/10 operator). Gunakan sebagai inventaris awal/pembanding; stok & harga situs
  sumber bergerak harian.
- Untuk refresh: jalankan ulang `scripts/bp_scraper.py` (resume otomatis via checkpoint) lalu
  `scripts/bp_finalize.py` dan `scripts/sp_build_premium.py`.
- Detail lengkap: `download/basmallah-scraper/laporan-scraping.md`.
