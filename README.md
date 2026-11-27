# SEMESTA PERDANA — Dunia Nomor Cantik dalam Satu Semesta

Marketplace nomor cantik premium Indonesia. Repository ini berisi **seluruh** hasil kerja
per 27 November 2026: situs siap-upload, dataset hasil pengumpulan data, pratinjau statis,
dan skrip pembangkitnya.

## Struktur repo

| Folder / file | Isi |
| --- | --- |
| `semesta-perdana-php/` | **Situs PHP siap-upload** (front controller + 13 halaman, 10 bahasa, i18n, mode CSV/MySQL, `.htaccess` Apache/cPanel) |
| `semesta-perdana-php/data/numbers.csv` | Inventaris aktif: **600 nomor premium** hasil kurasi (9 pola × 6 operator, Rp 150rb–10jt) |
| `semesta-perdana-php/database/` | `schema.sql` + `numbers-full-177855.sql` — **dump seluruh 177.855 nomor** untuk mode MySQL |
| `basmallah-scraper/` | Data mentah & hasil: `basmallah-numbers-full.csv`, `basmallah-numbers-kurasi-pattern.csv`, `data-premium-subset.csv`, `listings-full.json`, `items.jsonl`, `raw_pages/` (28 snapshot JSON), `crawl.log`, `database-numbers.sql`, `laporan-scraping.md` |
| `preview-semesta-perdana/` | **Pratinjau statis 824 halaman** hasil render PHP 8.2 (bisa dibuka offline: klik dua kali `index.html`) + 5 tangkapan layar di `screenshots/` |
| `semesta-perdana/` | Versi HTML statis awal (satu file, tanpa server) |
| `semesta-perdana-upload.zip` | Paket siap-upload ke hosting (situs + data 600 nomor + dump MySQL) |
| `scripts/` | Skrip pembangkit: scraper (`bp_scraper.py`, `bp_finalize.py`, `bp_deliver.py`), pembangun dataset premium (`sp_build_premium.py`), renderer pratinjau (`preview/render.mjs`), validator (`preview/validate.py`) |

## Ringkasan data

- **Sumber:** snapshot katalog publik basmallahperdana.com, 27-11-2026
- **Total nomor terkumpul:** 177.855 — terverifikasi 10/10 operator & 9 pola utama
- **Kurasi berpola:** 11.328 nomor khusus (`basmallah-numbers-kurasi-pattern.csv`)
- **Subset premium aktif di situs:** 600 nomor (aman untuk shared hosting mode CSV)
- **Mode MySQL:** seluruh 177.855 nomor siap impor via phpMyAdmin

## Cara pakai

1. **Upload ke hosting:** ekstrak `semesta-perdana-upload.zip` ke `public_html`
   (PHP 7.4+, tanpa ekstensi tambahan, tanpa database wajib). Panduan:
   `semesta-perdana-php/README-DATA.md`.
2. **Lihat pratinjau offline:** buka `preview-semesta-perdana/index.html` di browser.
   Petunjuk: `preview-semesta-perdana/CARA-MELIHAT-PREVIEW.txt`.
3. **Sebelum go-live:** isi `wa_admin` (format 62…) di `config.php`, cek `canonical_base`,
   dan set `'demo' => false` setelah sumber inventaris resmi terhubung.
4. **Refresh data:** jalankan ulang `scripts/bp_scraper.py` (resume otomatis via checkpoint)
   → `scripts/bp_finalize.py` → `scripts/sp_build_premium.py`.

## Catatan

- Banner "Mode Demo" pada situs sengaja aktif: data adalah hasil kurasi katalog pembanding,
  bukan stok resmi toko.
- Katalog situs sumber bergerak harian; anggap dataset ini inventaris awal/pembanding.
