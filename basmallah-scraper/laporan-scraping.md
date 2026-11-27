# Laporan Scraping Katalog basmallahperdana.com

**Tanggal proses:** 2026-11-27 · **Status: SELESAI 100% — 177.855 / 177.855 nomor, nol yang terlewat.**

---

## 1. Ringkasan Hasil

| Metrik | Nilai |
| --- | --- |
| Total nomor ter-scrape (unik) | **177.855** |
| Angka yang dijanjikan situs ("nomor ditemukan") | 177.855 |
| Selisih | **0** |
| Duplikat | 0 |
| Halaman katalog diproses | 890 / 890 (200 item/halaman) |
| Harga minimum / maksimum | Rp 11 (placeholder reseller GN) / Rp 10.000.000 |
| Nomor dengan pola khusus terdeteksi | 168.586 (93,9%) |
| Operator berbeda | 10 label sumber → 6 kelompok operator |

### Distribusi per operator (hasil crawl vs angka live situs — semuanya cocok)

| Operator (sumber) | Kanonik | Live situs | Hasil crawl | Match |
| --- | --- | --- | --- | --- |
| SIMPATI | TELKOMSEL | 136.307 | 136.307 | ✅ |
| XL | XL | 15.974 | 15.974 | ✅ |
| INDOSAT | INDOSAT | 10.998 | 10.998 | ✅ |
| AXIS | AXIS | 8.631 | 8.631 | ✅ |
| AS | TELKOMSEL | 2.044 | 2.044 | ✅ |
| THREE | TRI | 1.634 | 1.634 | ✅ |
| SMARTFREN | SMARTFREN | 1.413 | 1.413 | ✅ |
| LOOP | XL | 728 | 728 | ✅ |
| HALO | INDOSAT | 125 | 125 | ✅ |
| MATRIX | INDOSAT | 1 | 1 | ✅ |
| **Total** | | **177.855** | **177.855** | **10/10 ✅** |

### Distribusi per kategori resmi situs (jumlah live per filter — kategori saling tumpang tindih, jadi tidak dijumlahkan)

TAHUN 24.737 · DIGIT12 128.731 · DIGIT11 41.701 · DIGIT10 7.176 · DOUBLE 29.997 · TRIPLE 11.296 ·
ABAB 13.202 · AABB 11.368 · ABBA 4.390 · DELAPANDELAPAN (ekor 88) 5.719 · NOLNOL (ekor 00) 4.909 ·
KWARTET 1.575 · ABCABC 1.327 · ABCDABCD 835 · AAABBB 832 · ABABCDCD 537 · ABABAB 532 ·
PANCA 331 · HEXA 93 · SEPTA 20 · OCTA 4.

Deteksi pola versi SEMESTA PERDANA (mesin `includes/helpers.php`): kembar 97.215 · tahun 20.786 ·
pasangan 19.201 · aabb 11.328 · berurutan 5.751 · ekor88 5.398 · ekor00 4.998 · abba 3.741 ·
tanpa-pola 9.269 · simetris 168.

---

## 2. Metodologi (etis, tanpa bypass apa pun)

1. **Reconnaissance resmi:** `robots.txt` situs **kosong** (HTTP 200, 0 byte — tidak melarang jalur apa pun),
   `sitemap.xml` kosong, `wp-json` 404 (situs aplikasi kustom, bukan CMS). Tidak ada login, CAPTCHA,
   atau proteksi yang dilewati — semua data diambil dari halaman pencarian publik yang sama yang
   dilihat pengunjung biasa.
2. **Pemetaan sumber:** filter resmi situs = operator (10), kategori (21), posisi, rentang harga,
   reseller (19). Katalog lengkap = endpoint `GET /search` tanpa filter, pagination `page=1..890&take=200`.
3. **Crawl:** 890 request berurutan, delay 0,45–0,70 detik + jitter per request (±24 req/menit — jauh
   di bawah beban normal pengunjung), User-Agent browser normal, retry ber-backoff, checkpoint
   per halaman (`raw_pages/page_NNNN.json`) sehingga hasil bisa dilanjutkan bila terputus.
   Durasi total 39 menit.
4. **Ekstraksi per item:** nomor + harga (dari tooltip resmi item) + kode operator (ikon kartu) +
   kode reseller + ID internal item. Nomor **tidak diubah sama sekali** — disimpan persis seperti
   tampil di situs.

---

## 3. Bukti Kelengkapan ("tanpa ada yang terlewat 1 pun")

1. **Total crawl = total yang dijanjikan situs:** 177.855 = 177.855 (teks "177855 nomor ditemukan"
   yang ditampilkan situs pada hasil pencarian tanpa filter).
2. **Partition operator sempurna:** jumlah count per 10 operator menurut situs = 177.855 persis
   (tidak ada nomor di luar label operator mana pun), dan **hasil crawl cocok 10/10** dengan count
   live tersebut — diverifikasi ulang lewat 10 request filter `&operator=` setelah crawl selesai.
3. **Halaman habis tepat:** halaman 890 berisi 55 item (889 × 200 + 55 = 177.855); halaman 891 kosong.
4. **Duplikat 0** pada 177.855 nomor unik.
5. **Kategori resmi situs** terekam seluruhnya (21 nilai) sebagai referensi silang tambahan.

### 5 anomali format sumber (tetap disertakan, tidak dibuang)

Sumber memiliki 5 entri dengan ketikan tidak standar; semuanya **ikut dipindahkan apa adanya**
dengan kolom `catatan=format-sumber-anomali` + kolom `nomor_bersih` (pembersihan nol depan ganda):

| Seperti tampil di situs | nomor_bersih | Operator | Harga |
| --- | --- | --- | --- |
| 0083 898989 389 | 083898989389 | AXIS | Rp 600.000 |
| 0 0 82233226784 | 082233226784 | SIMPATI | Rp 362.000 |
| 0 0813 11 666616 | 081311666616 | SIMPATI | Rp 1.000.000 |
| 0 0813 11 666660 | 081311666660 | SIMPATI | Rp 1.000.000 |
| 081 905 999 | 081905999 (terpotong di sumber) | HALO | Rp 15.001 |

Catatan kecil lain: 8 entri reseller `GN` menampilkan harga placeholder "Rp 11" —
disimpan apa adanya (harga = 11).

---

## 4. File Deliverable (folder `download/basmallah-scraper/`)

| File | Isi | Ukuran |
| --- | --- | --- |
| `basmallah-numbers-full.csv` | 177.855 baris: nomor (apa adanya), nomor_bersih, harga, operator_raw, operator kanonik, reseller, pola, catatan, hash | 15 MB |
| `basmallah-numbers-kurasi-pattern.csv` | 168.586 baris berpola khusus + kolom `cats` (semua kategori deteksi) | 7,9 MB |
| `site-data-numbers.csv` | Format siap pakai situs SEMESTA PERDANA (`id,nomor,harga,status,umur_hari`) | 6,3 MB |
| `database-numbers.sql` | Dump INSERT (batch 1000) untuk `database/schema.sql` — fase MySQL | 6,7 MB |
| `listings-full.json` | Data mentah lengkap (JSON array) | 50 MB |
| `stats.json` | Statistik & hasil cross-check | 1 KB |
| `raw_pages/` (890 file) + `items.jsonl` + `crawl.log` | Bukti checkpoint per halaman | ±120 MB |

## 5. Cara Pakai & Catatan Penting

- **Untuk situs SEMESTA PERDANA (PHP/CSV):** jangan langsung menukar `data/numbers.csv` dengan
  177.855 baris — setiap kunjungan halaman akan memuat & menganalisis seluruh CSV dan membuat situs
  lambat di shared hosting. Jalur yang disarankan:
  1. **Fase sekarang:** pakai subset premium (mis. hasil filter `basmallah-numbers-kurasi-pattern.csv`
     dengan harga ≥ Rp 100.000) sebagai `data/numbers.csv` — tetap ringan.
  2. **Fase MySQL:** impor `database/schema.sql` lalu `database-numbers.sql` via phpMyAdmin
     (± 178 statement, transaksi tunggal), lalu ganti loader `sp_load_numbers()` di
     `includes/helpers.php` dari CSV ke PDO — seluruh mesin pola/kategori sudah tersedia.
- **Data adalah snapshot 2026-11-27:** stok dan harga di situs sumber bergerak setiap hari.
  Jalankan ulang `scripts/bp_scraper.py` (otomatis resume lewat checkpoint) kapan pun ingin refresh.
- **Legalitas/etika:** hanya data publik, tanpa bypass proteksi, robots.txt dihormati (kosong),
  rate-limit sopan. Data ini untuk referensi pencarian pembanding; label "inventaris" di situs
  SEMESTA PERDANA tetap harus mencerminkan stok yang benar-benar Anda pegang (mode demo jangan
  dimatikan sebelum sumber resmi terhubung).
- Hak atas data aslinya milik BASMALLAH PERDANA; gunakan sebagai bahan komparasi/penelitian pasar.
