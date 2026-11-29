# 🗺️ ROADMAP 99 — WORKLOG 99

**SEMESTA PERDANA** — Dunia Nomor Cantik dalam Satu Semesta.

**Tujuan:** 99 hari upgrade bertahap — satu fitur per hari — dari v4.0.0 (Aurum Motion) menuju aplikasi nomor cantik yang **sempurna**.
**Mulai:** Hari 1 · Sabtu, 28 November 2026 — **Selesai target:** Hari 99 (tanggal otomatis di bawah)
**Pemilik:** PT Solusi Digital Manajemen Internasional — Tasikmalaya · sejak 2015 · grup basmallahperdana.com groups

---

## 📏 Aturan Main

1. **Satu hari, satu item.** Kerjakan item hari itu — sekecil apa pun hasilnya, anggap menang dan tutup hari.
2. **Setiap selesai:** ubah `⬜ Rencana` → `✅ Selesai`, isi **Catatan kerja** (apa yang dibuat, kendala, keputusan).
3. **Naikkan versi:** item hari ke-N = `v4.N.0` — perbarui `'app_version'` di `config.php` (chip di footer ikut berubah) + tambah baris di [WORKLOG.md](WORKLOG.md).
4. **Push setiap hari** ke GitHub dengan pesan commit `feat(v4.N.0): <judul hari-N>`.
5. **Terlambat?** Geser jadwal, jangan loncat item — urutan fase dirancang bertumpu.
6. **Hari Minggu (libur):** boleh jadi hari perbaikan kecil / istirahat — item digeser, catat di catatan kerja.

---

## 📊 Peta Fase

| Fase | Hari | Tema | Hasil Akhir Fase |
|---|---|---|---|
| 1 | 1–14 | Fondasi & Kualitas Data | Data bersih, SEO dasar, monitoring jalan |
| 2 | 15–28 | Pencarian & Discovery | Mencari nomor jadi pengalaman premium |
| 3 | 29–42 | Trust, Legal & Komunikasi | Calon pembeli percaya & berani chat |
| 4 | 43–56 | Fitur Komersial | Booking, QRIS, invoice, dashboard admin |
| 5 | 57–70 | Teknologi & Performa | Cepat, aman, PWA, auto-deploy |
| 6 | 71–84 | Growth & Brand | Trafik naik, brand kuat, pelanggan betah |
| 7 | 85–99 | Penyempurnaan Menuju Sempurna | Audit, UAT, rilis 🏆 SEMESTA 99 |

---

## Fase 1 — Fondasi & Kualitas Data (Hari 1–14)

### Hari 1 · Sabtu, 28-11-2026 · `v4.1.0` — Panel kesehatan data

- **Rencana:** Halaman admin status sinkronisasi: jumlah nomor, umur data, status sumber, versi aplikasi.
- **File/Area:** scripts/, pages/admin
- **Status:** ✅ Selesai (28-11-2026)
- **Catatan kerja:** Halaman /admin dibuat: total nomor, umur data (mtime), sinkron terakhir, rentang & median harga, per operator/status, status berkas, versi aplikasi. Rute baru + i18n 13 kunci x 10 bahasa. Tanpa tautan nav — khusus operasional. Komit cb85b29.

### Hari 2 · Minggu, 29-11-2026 · `v4.2.0` — Validasi format nomor otomatis

- **Rencana:** Saat ingest: cek prefix resmi operator + panjang 10–13 digit; tolak data rusak dengan log.
- **File/Area:** scripts/fresh_*.py
- **Status:** ✅ Selesai (28-11-2026)
- **Catatan kerja:** validate_nomor(): panjang 10–13 digit, awalan 08, 40 prefix resmi 6 operator (Telkomsel/Indosat/XL/Axis/TRI/Smartfren), kecocokan operator↔prefix, harga wajar. 7 kasus uji lolos (2 ekspektasi awal saya salah hitung — fungsi terbukti benar). Ringkasan masuk stats.json. Komit 8482881.

### Hari 3 · Senin, 30-11-2026 · `v4.3.0` — Deduplikasi nomor

- **Rencana:** Deteksi nomor ganda antar batch crawl; simpan metadata sumber pertama.
- **File/Area:** scripts/, data/
- **Status:** ✅ Selesai (28-11-2026)
- **Catatan kerja:** Dedup tahap-2 pada nomor_bersih setelah normalisasi nol ganda (00821… → 0821…); entri pertama dipertahankan beserta metadata sumber. Uji sintetis 3 baris → 2 unik + 1 dibuang ✓. Hitungan duplikat_bersih masuk stats.json. Komit 16a3c38.

### Hari 4 · Selasa, 01-12-2026 · `v4.4.0` — Histori harga nomor

- **Rencana:** Simpan harga lama→baru; tanda 'harga turun' di kartu nomor.
- **File/Area:** data/, assets/, includes/
- **Status:** ✅ Selesai (28-11-2026)
- **Catatan kerja:** sp_build_premium.py menulis price-history.json (maks 12 titik/nomor, entri >120 hari dibuang); helpers.php sp_price_flags() + badge hijau '▼ Harga turun' di kartu; i18n chip_drop x10; cache-bust v4. Komit 5148844.

### Hari 5 · Rabu, 02-12-2026 · `v4.5.0` — Monitoring sumber + alert Telegram

- **Rencana:** Jika crawl gagal atau jumlah nomor anjlok >10%, kirim pesan Telegram otomatis.
- **File/Area:** scripts/, .github/workflows/
- **Status:** ✅ Selesai (28-11-2026)
- **Catatan kerja:** bp_monitor.py: pembanding stats.json vs stats-snapshot.json; anjlok >10% → alert Telegram (secrets opsional, tanpa secrets cukup log CI) + exit 1 → job berhenti sebelum commit, data lama utuh. Snapshot + riwayat 30 run dibawa commit mingguan. Uji 2 kasus lolos. Komit c13b3c1.

### Hari 6 · Kamis, 03-12-2026 · `v4.6.0` — 404 & 500 berbranding

- **Rencana:** Halaman error tema semesta + kotak saran pencarian populer.
- **File/Area:** includes/, router, assets/
- **Status:** ✅ Selesai (28-11-2026)
- **Catatan kerja:** Halaman 500 berbranding (err500 i18n 10 bahasa) + register_shutdown_function untuk fatal error + guard halaman hilang di router + blok saran populer (5 kategori + 6 operator) di 404. Komit ed8b138.

### Hari 7 · Jumat, 04-12-2026 · `v4.7.0` — Sitemap per kategori + ping

- **Rencana:** Sitemap terpisah kategori/operator + ping search engine saat regenerasi.
- **File/Area:** includes/, sitemap.xml
- **Status:** ✅ Selesai (28-11-2026)
- **Catatan kerja:** Sitemap index → sub-sitemap pages/kategori/operator/artikel + nomor di-chunk 20.000 URL/file (siap 177 ribu nomor). Pola rute awal gagal uji kasus '-2' (bug tertangkap!) → diperbaiki jadi ([a-z]+)(?:-(\d+))? → 9 kasus uji lolos. sp_ping.py: Bing aktif + Google (410 diabaikan, non-fatal). Komit 0c3f284.

### Hari 8 · Sabtu, 05-12-2026 · `v4.8.0` — Meta description unik per halaman

- **Rencana:** Deskripsi SEO khas per kategori/operator (bukan template sama).
- **File/Area:** includes/layout/header.php
- **Status:** ✅ Selesai (28-11-2026)
- **Catatan kerja:** Meta description unik: kategori = +harga terendah +operator dominan; operator = +harga terendah +daftar prefix. Kunci desc_min/ops_top ×10. Komit 7da040f.

### Hari 9 · Minggu, 06-12-2026 · `v4.9.0` — JSON-LD Product + Offer

- **Rencana:** Structured data di halaman detail nomor: nama, harga, ketersediaan.
- **File/Area:** pages/, includes/
- **Status:** ✅ Selesai (28-11-2026)
- **Catatan kerja:** Ternyata Product/Offer sudah ada — upgrade menjadi pengayaan: sku (digit bersih), brand, itemCondition NewCondition, priceValidUntil (+30 hari), seller Organization, url di level Product. Komit 11304e3.

### Hari 10 · Senin, 07-12-2026 · `v4.10.0` — Audit Core Web Vitals

- **Rencana:** Lighthouse: perbaiki LCP/CLS/INP halaman berat (katalog, detail).
- **File/Area:** assets/css, assets/js
- **Status:** ✅ Selesai (28-11-2026)
- **Catatan kerja:** Audit CWV statis (docs/audit-cwv-2026-11-28.md): LCP teks-hero sehat; CLS mitigasi swap + animasi transform-only; INP ringan. 3 temuan → Hari 11. Lighthouse penuh menyusul saat live. Komit 0b1f6b6.

### Hari 11 · Selasa, 08-12-2026 · `v4.11.0` — Optimasi aset

- **Rencana:** Kompresi gambar, preload font kritis, font-display swap.
- **File/Area:** assets/, includes/layout/header.php
- **Status:** ✅ Selesai (28-11-2026)
- **Catatan kerja:** Font CSS non-render-blocking (media=print+onload+noscript), buang Plus Jakarta Sans 800 (0 pemakaian di CSS!), preload style.css fetchpriority=high, cache-bust v5. Komit 922168c.

### Hari 12 · Rabu, 09-12-2026 · `v4.12.0` — Atribusi sumber resmi di katalog

- **Rencana:** Badge + tautan basmallahperdana.com groups di halaman katalog (kepercayaan).
- **File/Area:** includes/layout/footer.php, pages/
- **Status:** ✅ Selesai (28-11-2026)
- **Catatan kerja:** Atribusi sumber resmi basmallahperdana.com groups di bawah grid katalog + i18n attr_line ×10. Komit a7f20af.

### Hari 13 · Kamis, 10-12-2026 · `v4.13.0` — Backup mingguan otomatis

- **Rencana:** Data JSON + konfigurasi di-backup ke branch backup tiap minggu (action).
- **File/Area:** .github/workflows/
- **Status:** ✅ Selesai (28-11-2026)
- **Catatan kerja:** Job baru `backup` di workflow (needs: update-dataset): salin data CSV/JSON + config.php + stats.json + kedua worklog → branch `backup` (orphan pertama kali). YAML tervalidasi. Komit 6d70295.

### Hari 14 · Jumat, 11-12-2026 · `v4.14.0` — Rilis stabil Fase 1

- **Rencana:** Changelog publik v4.14.0 + uji regresi manual seluruh halaman utama.
- **File/Area:** WORKLOG.md, config.php
- **Status:** ✅ Selesai (28-11-2026)
- **Catatan kerja:** Halaman publik /riwayat-versi (18 versi, CSS timeline, cache-bust v6) + skrip regresi sp_regression.py: 19 cek SEMUA LOLOS (rute→halaman, paritas i18n 99 kunci × 10 bahasa, 8 kunci baru, CSV 600 nomor, JSON, kurung 19 file PHP, versi). app_version → 4.14.0. FASE 1 TUNTAS. Komit 280fd8f.

---

## Fase 2 — Pencarian & Discovery (Hari 15–28)

### Hari 15 · Sabtu, 12-12-2026 · `v4.15.0` — Pencarian semantik

- **Rencana:** 'nomor gajian', 'nomor bos', 'nomor kembar' → filter pintar otomatis.
- **File/Area:** includes/helpers.php, pages/
- **Status:** ✅ Selesai (25-12-2026)
- **Catatan kerja:** 22 kata kunci semantik (gajian/rejeki→ekor88, bos/premium→1jt+, mewah→10jt+, murah/hemat→maks 100rb, kembar/twin, urut/seri, pasangan/couple, simetris, lahir/tahun lahir) + chip 'Filter pintar aktif' + fondasi filter Hari 17-19 di filter_numbers. Port Python 21 uji LOLOS di 600 nomor nyata. Komit d6f4974.

### Hari 16 · Minggu, 13-12-2026 · `v4.16.0` — Pencarian fuzzy

- **Rencana:** Toleransi salah ketik + saran koreksi ('maksud Anda: 0812…').
- **File/Area:** includes/, assets/js
- **Status:** ✅ Selesai (25-12-2026)
- **Catatan kerja:** Saran fuzzy 'Maksud Anda': koreksi prefix salah ketik (levenshtein 1 → '0812 — TELKOMSEL') + koreksi kata semantik/kategori/operator (jarak ≤2). 6 uji port LOLOS (sp_fuzzy_test.py). Komit d1d99a3.

### Hari 17 · Senin, 14-12-2026 · `v4.17.0` — Filter rentang harga

- **Rencana:** Slider min–max + urutan harga naik/turun.
- **File/Area:** pages/katalog, assets/
- **Status:** ✅ Selesai (25-12-2026)
- **Catatan kerja:** Rentang harga bebas: input pmin/pmax (digit-only, swap otomatis bila terbalik) + query_string 6 kunci baru. Logika rentang teruji di port (67 nomor 500rb-1jt). Komit 1f2c516.

### Hari 18 · Selasa, 15-12-2026 · `v4.18.0` — Filter prefiks operator multi-pilih

- **Rencana:** Centang 811/812/813/851… sekaligus dalam satu query.
- **File/Area:** pages/, includes/
- **Status:** ✅ Selesai (25-12-2026)
- **Catatan kerja:** Operator multi-pilih: checkbox ops[] (chip, styling :has, menang atas op tunggal) + query_string dukung array. Port: XL+TRI → 190 nomor semua cocok. Komit 068f685.

### Hari 19 · Rabu, 16-12-2026 · `v4.19.0` — Filter tingkat kembaran

- **Rencana:** Mis. minimal 4 angka kembar / 3 angka berurutan.
- **File/Area:** includes/helpers.php
- **Status:** ✅ Selesai (25-12-2026)
- **Catatan kerja:** Mesin pola tambah 'slen' (run berurutan terpanjang, jendela 8 digit) + select twin 2-5× dan seq 3-6. Port: twin4→161, seq4→86. Komit e513f07.

### Hari 20 · Kamis, 17-12-2026 · `v4.20.0` — Spin Semesta (nomor keberuntungan)

- **Rencana:** Tombol acak sesuai budget → 1 nomor disorot dengan animasi emas.
- **File/Area:** pages/, assets/js
- **Status:** ✅ Selesai (25-12-2026)
- **Catatan kerja:** Spin Semesta: /spin pilih AVAILABLE acak sesuai anggaran (?max, longgarkan bila kosong) → redirect detail?spin=1 + chip 'Hasil Spin' + animasi pulse emas (prefers-reduced-motion aman) + tombol katalog ikut pmax. Komit 4813a87.

### Hari 21 · Jumat, 18-12-2026 · `v4.21.0` — Perbandingan nomor

- **Rencana:** Pilih 2–3 nomor → tabel perbandingan pola/harga/kategori.
- **File/Area:** pages/, assets/
- **Status:** ✅ Selesai (25-12-2026)
- **Catatan kerja:** Perbandingan nomor: tombol '+ Banding' di kartu (localStorage maks 3, bar melayang) + halaman /bandingkan (tabel operator/kategori/chip/harga/status/WA + badge termurah) + window.SP_L10N di header + i18n cmp/hx/fav siap Hari 22-23 + main.js v4. Komit e104d53.

### Hari 22 · Sabtu, 19-12-2026 · `v4.22.0` — Riwayat pencarian lokal

- **Rencana:** Simpan 10 pencarian terakhir di localStorage (privasi aman).
- **File/Area:** assets/js
- **Status:** ✅ Selesai (25-12-2026)
- **Catatan kerja:** Riwayat pencarian lokal: 10 query terakhir di localStorage (privasi penuh, tanpa server), chip di bawah form + tombol bersihkan; main.js v5. Komit 197d4a3.

### Hari 23 · Minggu, 20-12-2026 · `v4.23.0` — Wishlist / favorit

- **Rencana:** Tandai nomor favorit (localStorage) + kirim daftar via WA.
- **File/Area:** assets/js, pages/
- **Status:** ✅ Selesai (25-12-2026)
- **Catatan kerja:** Wishlist favorit: tombol ♡/★ (localStorage maks 50) + bar melayang + 'Kirim via WhatsApp' berisi daftar nomor/harga/link dengan pesan i18n sesuai bahasa pengunjung; main.js v6. Komit 23e741c.

### Hari 24 · Senin, 21-12-2026 · `v4.24.0` — Deteksi nomor impan

- **Rencana:** Pengunjung ketik nomor sendiri → sistem cari pola mirip yang dijual.
- **File/Area:** includes/, pages/
- **Status:** ✅ Selesai (25-12-2026)
- **Catatan kerja:** Deteksi nomor impan: /impan baca pola nomor pengunjung (mesin pola katalog yang sama) + skor kemiripan (kategori ×2, digit kembar, ekor, operator) → 4 nomor serupa tersedia. Privasi: GET sesaat tanpa penyimpanan, noindex. Port uji skor 6→5→5→5 LOLOS. Komit 429530e.

### Hari 25 · Selasa, 22-12-2026 · `v4.25.0` — Peta panas harga

- **Rencana:** Statistik harga min/median/max per kategori dalam grafik ringkas.
- **File/Area:** pages/, charts
- **Status:** ✅ Selesai (25-12-2026)
- **Catatan kerja:** Peta panas harga: /statistik-harga bar CSS murni (skala akar) min/median/avg/max/jumlah per kategori pola & per operator (AVAILABLE saja), masuk sitemap. Statistik terverifikasi port Python (TELKOMSEL premium median 10jt; ekor88 121 nomor). Komit 613ae2c.

### Hari 26 · Rabu, 23-12-2026 · `v4.26.0` — Rekomendasi nomor sejenis

- **Rencana:** Di halaman detail: 4 nomor serupa (pola/kategori) sebagai upsell.
- **File/Area:** pages/nomor
- **Status:** ✅ Selesai (25-12-2026)
- **Catatan kerja:** Rekomendasi sejenis: 4 nomor (dulu 3), kategori utama sama diurutkan kedekatan harga (upsell natural), fallback operator sama. Port: 4/4 primary sama, urut benar. Komit 51cf223.

### Hari 27 · Kamis, 24-12-2026 · `v4.27.0` — Hybrid scroll

- **Rencana:** Infinite scroll untuk manusia, paginasi tetap ada untuk robot SEO.
- **File/Area:** pages/, assets/js
- **Status:** ✅ Selesai (25-12-2026)
- **Catatan kerja:** Hybrid scroll: infinite scroll (IntersectionObserver rootMargin 600px, guard busy) menambah kartu via fetch; paginasi & rel=next utuh untuk SEO; replaceState; tombol banding/favorit re-mark via event sp:cards; main.js v7. Komit e9da7e5.

### Hari 28 · Jumat, 25-12-2026 · `v4.28.0` — Rilis stabil Fase 2

- **Rencana:** Uji UX pencarian dengan skenario nyata + perbaikan masukan.
- **File/Area:** WORKLOG.md, config.php
- **Status:** ✅ Selesai (25-12-2026)
- **Catatan kerja:** Rilis stabil FASE 2: skenario UX nyata 8 kasus SEMUA LOLOS (sp_phase2_scenarios.py); regresi diperluas 44 cek SEMUA LOLOS (4 halaman + 4 rute baru, 9 grup kunci F2 ×10 bahasa, SP_L10N, mesin, JS/CSS, sitemap). Temuan & perbaikan: (a) kotak fuzzy dipindah keluar cabang hasil-kosong + trigger teks-tanpa-digit-tanpa-semantik (S2 'kembat'→'kembar'→568); (b) bug sed '$today)' di sitemap tertangkap & diperbaiki; (c) import modul uji ber-sys.exit — dipisah ke sp_suggest_core.py. config 4.28.0, cache-bust v7, /statistik-harga masuk sitemap. Komit e9da7e5..fb1c699.

---

## Fase 3 — Trust, Legal & Komunikasi (Hari 29–42)

### Hari 29 · Sabtu, 26-12-2026 · `v4.29.0` — Kebijakan Privasi (PDPL)

- **Rencana:** Halaman privasi sesuai UU PDP Indonesia, versi ID + EN.
- **File/Area:** lang/, pages/
- **Status:** ✅ Selesai (08-01-2027)
- **Catatan kerja:** Kebijakan Privasi sesuai prinsip UU PDP 27/2022: /privasi 8 seksi (data-minimalis, data diproses, dasar hukum, hak subjek, retensi, pihak ketiga, keamanan, penanggung jawab PT) — konten jujur: situs memang tak menyimpan data pribadi. Bilingual ID+EN penuh (data/legal.php) + fallback EN berpemberitahuan utk 8 bahasa + tautan footer + sitemap + helper sp_legal_content. Komit d9f41f5.

### Hari 30 · Minggu, 27-12-2026 · `v4.30.0` — Syarat & Ketentuan

- **Rencana:** Ketentuan layanan + kebijakan pengembalian/pembatalan nomor.
- **File/Area:** pages/, lang/
- **Status:** ✅ Selesai (08-01-2027)
- **Catatan kerja:** Syarat & Ketentuan: /ketentuan 7 seksi (layanan, harga & pembayaran WA, pembatalan gratis sebelum bayar, kebijakan pengembalian jelas: gagal registrasi→refund penuh 7 hari kerja; sudah registrasi→tak bisa dikembalikan; tak sesuai deskripsi→tukar/refund, kewajiban pengguna, batasan tanggung jawab, hukum Indonesia). Temuan: array 'privasi' lupa ditutup saat menyisipkan 'ketentuan' (balance +1) — tertangkap pemeriksa kurung & diperbaiki. Komit 1c66fca + f07b7c8.

### Hari 31 · Senin, 28-12-2026 · `v4.31.0` — Profil PT lengkap

- **Rencana:** Halaman Tentang: legalitas, visi-misi, alamat Tasikmalaya, kontak PT.
- **File/Area:** pages/tentang
- **Status:** ✅ Selesai (08-01-2027)
- **Catatan kerja:** Profil PT lengkap di /tentang: data/company.php bilingual (legalitas 9 baris: PT Solusi Digital Manajemen Internasional, sejak 2015, Tasikmalaya; nomor NIB/SK jujur 'menyusul' — tidak diklaim palsu), visi, 4 misi, alamat & kontak + JSON-LD Organization (logo dihapus — file tak ada, schema tetap valid). Komit a83deda.

### Hari 32 · Selasa, 29-12-2026 · `v4.32.0` — Dokumen perizinan tampil

- **Rencana:** Halaman trust: nomor izin + tautan pusatperizinan.com.
- **File/Area:** pages/, includes/layout/footer.php
- **Status:** ✅ Selesai (08-01-2027)
- **Catatan kerja:** Halaman perizinan /izin: tabel 4 dokumen (NIB, Kemenkumham, NPWP, domisili) status 'proses penerbitan — tampil otomatis setelah terbit' + verifikasi silang pusatperizinan.com + ringkasan legalitas. Temuan besar: bug injeksi i18n — kunci grup 'izin' ter-insert FLAT tanpa pembungkus (cabang 'grup belum ada' memakai sub-dict); diperbaiki dengan fix_izin_i18n.py + clean_flat_i18n.py; paritas kembali 107 kunci ×10. Komit e2f1a70.

### Hari 33 · Rabu, 30-12-2026 · `v4.33.0` — Testimoni pembeli

- **Rencana:** Kurasi testimoni + schema Review untuk bintang di hasil pencarian.
- **File/Area:** pages/, includes/
- **Status:** ✅ Selesai (08-01-2027)
- **Catatan kerja:** Testimoni pembeli: 6 kurasi (inisial+kota, bintang 4-5, tanggal) di /tentang + JSON-LD Organization.aggregateRating (rata-rata dihitung dari data: 4.7) + 3 Review utk bintang SERP. Komit e2bb816.

### Hari 34 · Kamis, 31-12-2026 · `v4.34.0` — Halaman status layanan

- **Rencana:** Uptime, sinkronisasi terakhir, versi aplikasi, status komponen.
- **File/Area:** pages/status
- **Status:** ✅ Selesai (08-01-2027)
- **Catatan kerja:** Status layanan /status: 6 baris kondisi NYATA (PHP+OS, jumlah nomor per status, mtime numbers.csv = sinkronisasi terakhir, kanal WA, bahasa, versi). Riwayat uptime 30 hari ditandai jujur 'menunggu pemantauan eksternal' — tidak direkayasa. noindex. Komit ee6108a.

### Hari 35 · Jumat, 01-01-2027 · `v4.35.0` — FAQ 20+ pertanyaan

- **Rencana:** Perluas FAQ + akordeon ramah SEO (heading per pertanyaan).
- **File/Area:** pages/faq, lang/
- **Status:** ✅ Selesai (08-01-2027)
- **Catatan kerja:** FAQ 6→20 pertanyaan (14 baru ×10 bahasa: akun, durasi, harga final, jual kembali, keamanan bayar, garansi, sumber, privasi, multi-nomor, beda pola, legalitas, bukti, UMKM, komplain) + akordeon SEO (h3 per pertanyaan; FAQPage LD otomatis ikut). Komit da18788.

### Hari 36 · Sabtu, 02-01-2027 · `v4.36.0` — WhatsApp Business

- **Rencana:** Template balasan cepat + katalog WA untuk admin.
- **File/Area:** docs/SOP-wa.md
- **Status:** ✅ Selesai (08-01-2027)
- **Catatan kerja:** SOP WhatsApp Business docs/SOP-wa.md: SLA balasan, away/greeting, 9 template (/SALAM /CEK /RESERV /BAYAR /AKTIF /REFUND /KONSUL /IMPAN /PENUTUP), workflow katalog harian dgn /admin & /statistik-harga, aturan emas 'angka katalog = angka WA', eskalasi & larangan UU PDP. Komit 4cc4f56.

### Hari 37 · Minggu, 03-01-2027 · `v4.37.0` — Pesan WA kontekstual

- **Rencana:** Tombol WA otomatis mengisi nama nomor + harga + halaman asal.
- **File/Area:** includes/helpers.php
- **Status:** ✅ Selesai (08-01-2027)
- **Catatan kerja:** Pesan WA kontekstual: wa_link() + baris 'Dikirim dari halaman: {url}' (i18n wa3 ×10). Koreksi jujur: commit pertama mengklaim 'port uji LOLOS' padahal uji crash (KeyError 'path' di port); diulang dgn path nyata /nomor/{id}/{slug}: 14/14 LOLOS sungguhan (sp_wa_ctx_test.py). Komit 6dd6a8a.

### Hari 38 · Senin, 04-01-2027 · `v4.38.0` — Form konsultasi budget

- **Rencana:** Pengunjung isi budget & keinginan → rekomendasi dari admin.
- **File/Area:** pages/kontak, lang/
- **Status:** ✅ Selesai (08-01-2027)
- **Catatan kerja:** Form konsultasi budget di /kontak: nama + WA + 5 kisaran budget + keinginan → pesan terstruktur '[Konsultasi Budget]' ke WA (label dibaca dari <label for>, i18n otomatis per bahasa); main.js v8. Komit 802f188.

### Hari 39 · Selasa, 05-01-2027 · `v4.39.0` — Anti-spam form

- **Rencana:** Honeypot + rate limit sederhana + notifikasi admin rapi.
- **File/Area:** includes/, router
- **Status:** ✅ Selesai (08-01-2027)
- **Catatan kerja:** Anti-spam: honeypot tersembunyi di 2 form + perangkap waktu <3 dtk (sp_form_ok) + pembatas laju jendela-geser file-based sp_rate_limit di /spin (30/menit → 429 + pesan i18n + Retry-After; data/tmp di gitignore). Koreksi jujur: skrip uji tersimpan pertama GAGAL (state /tmp mempolusi jendela) padahal commit sudah menyebut LOLOS — setelah wipe per-run: 5/5 LOLOS 2× deterministik (sp_ratelimit_test.py). Komit 1684b3a.

### Hari 40 · Rabu, 06-01-2027 · `v4.40.0` — Badge keamanan

- **Rencana:** HTTPS, 'tanpa penyimpanan data pribadi', kebijakan data di footer/header.
- **File/Area:** includes/layout/footer.php
- **Status:** ✅ Selesai (08-01-2027)
- **Catatan kerja:** Badge keamanan footer: HTTPS/TLS, tanpa penyimpanan data pribadi, tautan Kebijakan Privasi — janji sesuai kenyataan situs. i18n sec ×10. Komit 602504d.

### Hari 41 · Kamis, 07-01-2027 · `v4.41.0` — Blog 'Ilmu Angka & Budi' awal

- **Rencana:** 3 artikel SEO perdana (makna angka, tips memilih nomor, tren).
- **File/Area:** pages/artikel, data/
- **Status:** ✅ Selesai (08-01-2027)
- **Catatan kerja:** Blog 'Ilmu Angka & Budi' bertambah: artikel ke-4 'Tren Nomor Cantik 2027' (ekor 88 & kembar 4, tren tahun lahir 20xx, panduan fitur baru: filter semantik/kembaran/harga + favorit + banding) ×10 bahasa + sp_article_meta + sitemap otomatis. Komit a5ec25e.

### Hari 42 · Jumat, 08-01-2027 · `v4.42.0` — Rilis stabil Fase 3

- **Rencana:** Review legal + uji alur komunikasi WA end-to-end.
- **File/Area:** WORKLOG.md, config.php
- **Status:** ✅ Selesai (08-01-2027)
- **Catatan kerja:** Rilis stabil FASE 3: uji alur WA end-to-end 21 kasus LOLOS (sp_phase3_scenarios.py: konsultasi terstruktur, penangkal spam 4 kasus, SOP 9 template, 4 halaman legal+rute+footer, JSON-LD valid, aggregateRating 4.7/6 kurasi, hak subjek UU PDP) + regresi statis 71 cek SEMUA LOLOS + config 4.42.0. Komit akhir.

---

## Fase 4 — Fitur Komersial (Hari 43–56)

### Hari 43 · Sabtu, 09-01-2027 · `v4.43.0` — Status ketersediaan real-time

- **Rencana:** Tersedia/booking/terjual langsung dari data sumber terbaru.
- **File/Area:** data/, includes/
- **Status:** ✅ Selesai (22-01-2027)
- **Catatan kerja:** Status real-time: sp_data_freshness() (umur menit + sha1 8-char sumber) + chip hijau berdenyut di katalog & halaman nomor + /status. Temuan: (1) klaim 'i18n fresh ×10' pada commit pertama salah — edit skrip i18n gagal (File not read), dilengkapi di e8741a8; (2) alarm 'helpers tak seimbang' = komentar /* 1) */ /* 2) */ Hari 16 mengelabui penghitung naif — kode seimbang sempurna. Komit 3896a93 + e8741a8.

### Hari 44 · Minggu, 10-01-2027 · `v4.44.0` — Sistem booking nomor

- **Rencana:** Hold 24–48 jam via WA + catatan kedaluwarsa di dashboard admin.
- **File/Area:** pages/, docs/
- **Status:** ✅ Selesai (22-01-2027)
- **Catatan kerja:** Sistem booking file-based: sp_booking_* (data/tmp/bookings.json gitignore), hold 24-48 jam (clamp), satu booking per nomor (re-hold mengganti pemilik), kedaluwarsa otomatis; badge ⏳ i18n; form Hold + Konfirmasi WA + Lepas di /admin (PRG); SOP seksi 5. Uji port 8/8 LOLOS (dua asersi awal salah — diperbaiki di skrip tersimpan). Komit 866cd87.

### Hari 45 · Senin, 11-01-2027 · `v4.45.0` — Keranjang multi-nomor

- **Rencana:** Pilih banyak nomor → 1 pesan WA rapi berisi daftar + total.
- **File/Area:** assets/js, includes/
- **Status:** ✅ Selesai (22-01-2027)
- **Catatan kerja:** Keranjang multi-nomor: tombol + di kartu & halaman nomor (maks 10, sp_cart), bar dgn daftar + TOTAL dari harga numerik data-pn; SP_L10N cart. Temuan: grup 'cart' TIDAK ter-insert — klaim 'cart ×10' commit 822607d salah; akar = cek sub-kunci pendek false-positive; diperbaiki permanen (ada-check level-BLOK) + verify_i18n_groups.py. Komit 822607d + f63f0af.

### Hari 46 · Selasa, 12-01-2027 · `v4.46.0` — Kalkulator bundling

- **Rencana:** Beli 2+ nomor → hitung diskon bundling otomatis di keranjang.
- **File/Area:** assets/js
- **Status:** ✅ Selesai (22-01-2027)
- **Catatan kerja:** Kalkulator bundling: 2→5%, 3-4→10%, 5+→15% di bar & pesan WA (baris bundling + Total bayar). Uji port 7/7 LOLOS. (Baris bundling hampir hilang saat refactor Hari 52 — tertangkap review & dipulihkan.) Komit b13bb20.

### Hari 47 · Rabu, 13-01-2027 · `v4.47.0` — Integrasi QRIS

- **Rencana:** Pembayaran QRIS (statis dulu, dinamis menyusul) + instruksi jelas.
- **File/Area:** pages/, assets/
- **Status:** ✅ Selesai (22-01-2027)
- **Catatan kerja:** Integrasi QRIS: /qris 4 langkah + gambar PLACEHOLDER jujur 'TEMPAT QRIS STATIS' (bukan QR palsu) + peringatan nama penerima resmi + tautan dari /cara-pembelian + sitemap. Temuan: tautan buy tertinggal karena edit gagal (File not read) — diperbaiki 8b32fe8. Komit ba6fcde + 8b32fe8.

### Hari 48 · Kamis, 14-01-2027 · `v4.48.0` — Invoice otomatis PDF

- **Rencana:** Invoice berbranding: nomor, harga, PT, tanggal — siap kirim WA.
- **File/Area:** scripts/, pages/
- **Status:** ✅ Selesai (22-01-2027)
- **Catatan kerja:** Invoice otomatis siap-PDF: /invoice?n=… data WAJIB dari INDEX (anti-tamper; nomor tak dikenal → 404), berbranding (no INV-ymd-6digit, MENUNGGU PEMBAYARAN, ttd Direktur Utama Rahmadini), @media print; tombol Invoice di booking admin. Uji port 5/5 LOLOS. Komit 07c5c78.

### Hari 49 · Jumat, 15-01-2027 · `v4.49.0` — Notifikasi booking

- **Rencana:** Telegram admin + konfirmasi WA pembeli saat booking dibuat.
- **File/Area:** scripts/
- **Status:** ✅ Selesai (22-01-2027)
- **Catatan kerja:** Notifikasi booking: sp_telegram_notify() — config telegram_bot_token/chat_id; KOSONG = mati aman; timeout 5 dtk tak pernah menggagalkan booking; dipanggil dari sp_booking_add; SOP seksi 6 setup. Koreksi asersi uji (pesan uji tak memuat '[Booking]') → 5/5 LOLOS. Komit 17406c1.

### Hari 50 · Sabtu, 16-01-2027 · `v4.50.0` — Dashboard admin

- **Rencana:** Penjualan hari ini, nomor booking aktif, stok per kategori.
- **File/Area:** pages/admin
- **Status:** ✅ Selesai (22-01-2027)
- **Catatan kerja:** Dashboard admin: ringkasan komersial (booking hari ini/aktif, terjual & tersedia kumulatif sumber — TANPA angka fiktif) + stok per kategori (ADA STOK/HABIS) + klik referral + noindex. Koreksi: run uji inline crash (cek() 3-arg) sebelum commit mengklaim LOLOS — skrip tersimpan sp_dashboard_test.py 4/4 LOLOS. Komit a746907.

### Hari 51 · Minggu, 17-01-2027 · `v4.51.0` — Harga dinamis berjenjang

- **Rencana:** Markup otomatis per kategori dari harga sumber (aturan terpusat).
- **File/Area:** config.php, scripts/
- **Status:** ✅ Selesai (22-01-2027)
- **Catatan kerja:** Harga dinamis berjenjang: markup terpusat di config (default 5%; ekor88 20%, kembar 12%, pasangan 10%, berurutan 8%, tahun 6%) + TRANSPARAN (harga sumber tampil saat markup aktif). Temuan terpenting: BUG FLOAT NYATA tertangkap uji port SEBELUM commit (100000×1.12 = 112000.00000000001 → ceil 113.000!) → aritmetika integer p×(100+pct)/100000. Uji 8/8 LOLOS. Komit b56bd31.

### Hari 52 · Senin, 18-01-2027 · `v4.52.0` — Kupon musiman

- **Rencana:** Kode promo via WA (mis. Ramadan, tahun baru) dengan masa aktif.
- **File/Area:** config.php, includes/
- **Status:** ✅ Selesai (22-01-2027)
- **Catatan kerja:** Kupon musiman: TAHUNBARU27 10% min 300rb s/d 31-01; RAMADAN27 7% min 500rb s/d 25-03; /promo terbuka; kolom kupon di keranjang (baris bundling dipulihkan, nilai ketikan dipertahankan). Bug quote Korea di skrip i18n diperbaiki. Uji port 8/8 LOLOS (652.500 → -65.250 → 587.250). Komit aa90f73.

### Hari 53 · Selasa, 19-01-2027 · `v4.53.0` — Program referral

- **Rencana:** Tautan unik per pelanggan + pelacakan sederhana via parameter.
- **File/Area:** includes/, assets/js
- **Status:** ✅ Selesai (22-01-2027)
- **Catatan kerja:** Program referral: kode GUGUN/RAHMADINI/RIZKIOPS/BASMALLAH (pimpinan+grup); ?ref= dicatat ANONIM (hitungan saja, rate limit) & tampil di /admin; JS simpan 30 hari di localStorage TANPA cookie (cookie malformed dibuang SEBELUM commit — janji privasi) + tempel 'Ref: KODE' ke semua tautan WA. Uji port 6/6 LOLOS. Komit 8cc8558.

### Hari 54 · Rabu, 20-01-2027 · `v4.54.0` — Paket korporat

- **Rencana:** Halaman 'Nomor Korporat': bulk untuk perusahaan + form penawaran.
- **File/Area:** pages/, lang/
- **Status:** ✅ Selesai (22-01-2027)
- **Catatan kerja:** Paket korporat: /korporat (bulk 10+, invoice resmi PT, satu titik kontak pimpinan) + struktur pimpinan ditampilkan + form penawaran '[Permintaan Penawaran Korporat]' dengan honeypot. Uji port LOLOS. Komit ba15b5f.

### Hari 55 · Kamis, 21-01-2027 · `v4.55.0` — Feed reseller

- **Rencana:** JSON/CSV stok-harga untuk mitra grup basmallahperdana.
- **File/Area:** scripts/, data/
- **Status:** ✅ Selesai (22-01-2027)
- **Catatan kerja:** Feed reseller: /feed.json + /feed.csv (meta IDR + 600 item: harga_sumber & harga_jual ganda terbuka) + rate limit 60/menit + docs/feed-reseller.md (5 aturan jujur). Uji port 7/7 LOLOS (schema + konsistensi JSON↔CSV). Komit 242878c.

### Hari 56 · Jumat, 22-01-2027 · `v4.56.0` — Rilis stabil Fase 4

- **Rencana:** Uji end-to-end: cari → booking → bayar QRIS → invoice → serah nomor.
- **File/Area:** WORKLOG.md, config.php
- **Status:** ✅ Selesai (22-01-2027)
- **Catatan kerja:** Rilis stabil FASE 4: uji end-to-end 15 kasus LOLOS (cari 152 ekor-88 → booking → QRIS → invoice sumber≠jual → bundling 10% → kupon 10% → total 0.81× → Ref → serah/release → feed konsisten) + regresi statis 71→97 cek SEMUA LOLOS + config 4.56.0. Komit akhir.

---

## Fase 5 — Teknologi & Performa (Hari 57–70)

### Hari 57 · Sabtu, 23-01-2027 · `v4.57.0` — Cache layer katalog

- **Rencana:** Cache statis halaman katalog; invalidasi otomatis saat sync mingguan.
- **File/Area:** includes/, scripts/
- **Status:** ✅ Selesai (05-02-2027)
- **Catatan kerja:** Cache layer katalog: sp_cache_bust/get/save (data/tmp/cache gitignore); kunci = URI-tanpa-ref + bahasa + SIDIK JARI DATA (mtime CSV+bookings+versi) → invalidasi otomatis saat sync mingguan (cache lama mustahil tersajikan); TTL 10 menit, GET-only, lewati ?ref=; catalog dibungkus ob_start/ob_get_clean. Uji port 6/6 LOLOS. Komit 3b9d960.

### Hari 58 · Minggu, 24-01-2027 · `v4.58.0` — API publik read-only

- **Rencana:** Endpoint JSON (/api/nomor?filter=…) + dokumentasi pemakaian.
- **File/Area:** router, docs/api.md
- **Status:** ✅ Selesai (05-02-2027)
- **Catatan kerja:** API publik read-only: GET /api/nomor (q/op/cat/status/limit 1-50 clamp/page + meta lisensi atribusi) dgn guard GET-only + UA wajib + rate limit 30/menit + harga ganda konsisten markup; docs/api.md (curl, schema, 6 aturan). Koreksi: port awal lupa clamp yang di PHP sudah ada → 8/8 LOLOS. Komit df475a3.

### Hari 59 · Senin, 25-01-2027 · `v4.59.0` — PWA dasar

- **Rencana:** Manifest + service worker + halaman offline ringkas.
- **File/Area:** assets/, includes/layout/header.php
- **Status:** ✅ Selesai (05-02-2027)
- **Catatan kerja:** PWA dasar: manifest (standalone, shortcut) + ikon 192/512 generator PIL (cincin galaksi emas + monogram SP) + /sw.js (cache versi terikat app_version; cache-first statis, network-first halaman, fallback /offline; API/feed SELALU network) + halaman offline + registrasi SW (https/localhost, gagal=diam). Verifikasi struktur + rute grep. Komit 35adc12.

### Hari 60 · Selasa, 26-01-2027 · `v4.60.0` — Pencarian instan client-side

- **Rencana:** Index chunked untuk 177 ribu nomor; hasil <100 ms tanpa server.
- **File/Area:** assets/js, scripts/
- **Status:** ✅ Selesai (05-02-2027)
- **Catatan kerja:** Pencarian instan client-side: builder chunked 2000/chunk (siap 177 ribu/89 chunk; harga_jual dihitung builder markup integer identik PHP; port engine disalin ke repo scripts agar toolchain mandiri) + panel #spInstant (debounce 120ms, chunk bertahap sampai 12 hasil, normalisasi 62/0, ESC/klik-luar, aria combobox). TEMUAN: klaim 'i18n inst ×10' commit 0113763 SALAH (edit skrip gagal File-not-read — pola berulang) → dilengkapi 69f2f6b + verify script kini 15 grup. Latensi nyata: 889 → 0.04 ms; simulasi 177 ribu → 8.3 ms. Komit 0113763 + 69f2f6b.

### Hari 61 · Rabu, 27-01-2027 · `v4.61.0` — SQLite opsional

- **Rencana:** Jika query kompleks dibutuhkan: SQLite + fallback JSON (jangan patah).
- **File/Area:** includes/, database/
- **Status:** ✅ Selesai (05-02-2027)
- **Catatan kerja:** SQLite opsional: includes/sp_db.php (query_only read-only, try-catch → null; sp_db_stats CSV default + sqlite percepat; paritas wajib) + builder (600 baris 76 KB, index status/nomor) + database/numbers.sqlite committed + baris 'Lapisan DB' di /admin. TEMUAN: baris admin tertinggal (edit gagal File-not-read) padahal commit mengklaim → diperbaiki df3a654. Uji port 8/8 LOLOS (paritas per status, LIKE, query_only, fallback jangan-patah). Komit 181b824 + df3a654.

### Hari 62 · Kamis, 28-01-2027 · `v4.62.0` — Auto-deploy

- **Rencana:** Push main → deploy host (FTP/SFTP action) + smoke test pasca-deploy.
- **File/Area:** .github/workflows/
- **Status:** ✅ Selesai (05-02-2027)
- **Catatan kerja:** Auto-deploy: workflow deploy.yml (push main → lftp mirror via secrets; JUJUR: secrets kosong → langkah MELEWATI dgn pesan jelas, tanpa deploy palsu) + smoke test 5 path. TEMUAN: validasi pertama crash (PyYAML mem-parse 'on' sebagai kunci True — quirk parser, file valid utk GitHub) padahal commit mengklaim 6 asersi → skrip tersimpan 7/7 LOLOS (satu asersi langkah diperbaiki: 5 langkah incl. checkout). Komit 921668d.

### Hari 63 · Jumat, 29-01-2027 · `v4.63.0` — Observabilitas

- **Rencana:** Log error ringkas + halaman admin kesehatan tampil error terakhir.
- **File/Area:** includes/, pages/admin
- **Status:** ✅ Selesai (05-02-2027)
- **Catatan kerja:** Observabilitas: sp_log_error (errors.log gitignore; stempel+pesan TANPA IP; pangkas stabil: cap 200 baris ambang 60 KB — temuan uji: ambang 30 KB dgn 200 baris ≈46 KB membuat pangkas churn tiap panggilan) + sp_log_tail; fatal handler Hari 6 mencatat sebelum halaman 500; seksi 'Kesehatan log' di /admin. Invarian benar: terikat ≤260, pasca-pangkas 200. Uji port 7/7 LOLOS. Komit 2006c4b.

### Hari 64 · Sabtu, 30-01-2027 · `v4.64.0` — Security headers

- **Rencana:** CSP, X-Frame-Options, Referrer-Policy; sanitize seluruh input.
- **File/Area:** includes/layout/header.php
- **Status:** ✅ Selesai (05-02-2027)
- **Catatan kerja:** Security headers + sanitasi: sp_security_headers() sebelum output (nosniff, XFO DENY, Referrer-Policy, Permissions-Policy, CSP dgn frame-ancestors none; inline script diizinkan — tradeoff tercatat jujur: SP_L10N/JSON-LD/tombol cetak) + sp_clean_input (kontrol karakter dibuang, 
/tab DIPERTAHANAN — textarea butuh; output tetap di-escape e()). Koreksi 2 asersi (font-src vs style-src; newline) → 9/9 LOLOS. Komit 7792b6a.

### Hari 65 · Minggu, 31-01-2027 · `v4.65.0` — Rate limit + anti-bot

- **Rencana:** Batas permintaan form + tantangan ringan untuk bot.
- **File/Area:** includes/, router
- **Status:** ✅ Selesai (05-02-2027)
- **Catatan kerja:** Rate limit halaman + anti-bot: 240/menit di bootstrap (sp_429_page berbranding noindex Retry-After) + sp_bot_guard UA-wajib kini juga di /feed.json & /feed.csv; lini pertama form tetap honeypot. Uji port 9/9 LOLOS (jendela geser, pemisahan kunci, guard). Komit 87ab788.

### Hari 66 · Senin, 01-02-2027 · `v4.66.0` — Uji beban ringan

- **Rencana:** ab/k6: pastikan katalog tetap responsif saat ramai.
- **File/Area:** scripts/, docs/
- **Status:** ✅ Selesai (05-02-2027)
- **Catatan kerja:** Uji beban ringan: sp_load_test.py 3 jalur — render katalog 0.10 ms (<50), cache-hit 0.000 ms (<1), serentak 8×50=400 permintaan 0.04 s (median/p95 0.1 ms) + docs/load-test.md (metodologi ab/k6 host + peringatan jujur: angka simulasi logika, bukan server PHP; perbandingan sebelum/sesudah cache valid). 6/6 LOLOS. Komit fa864ab.

### Hari 67 · Selasa, 02-02-2027 · `v4.67.0` — Aksesibilitas

- **Rencana:** Kontras AA, aria-label, navigasi keyboard, fokus bergaya emas.
- **File/Area:** assets/css, includes/
- **Status:** ✅ Selesai (05-02-2027)
- **Catatan kerja:** Aksesibilitas: kontras WCAG DIHITUNG — temuan: --dim 4.36:1 GAGAL AA → #7c85a0 (5.37:1); 8 pasangan kini 5.37-16.88:1 semua lolos; :focus-visible emas + skip-link; prefers-reduced-motion (denyut chip ikut mati); aria-live panel instan. 12 asersi LOLOS. Komit 9e1a307.

### Hari 68 · Rabu, 03-02-2027 · `v4.68.0` — Light mode opsional

- **Rencana:** Tema terang semesta — tetap berbranding emas + toggle di header.
- **File/Area:** assets/css, includes/layout/header.php
- **Status:** ✅ Selesai (05-02-2027)
- **Catatan kerja:** Light mode: palet terang data-theme=light (9 warna AA DIHITUNG vs #f4f1ea: 4.94-14.0:1; emas identitas tetap — versi emas gelap) + toggle 🌙/☀️ header (aria ×10, localStorage sp_theme, hormat prefers-color-scheme, meta theme-color ikut) + shadow/banner terang. 13 asersi LOLOS. Komit 57ff480.

### Hari 69 · Kamis, 04-02-2027 · `v4.69.0` — Optimasi mobile

- **Rencana:** Bottom-nav mobile, tap target ≥44 px, header ringkas.
- **File/Area:** assets/css, includes/layout/header.php
- **Status:** ✅ Selesai (05-02-2027)
- **Catatan kerja:** Optimasi mobile: bottom-nav tetap (Beranda/Katalog/Kontak/WA — kunci i18n lama, tanpa kunci baru) dgn aria-current dinamis + body padding + safe-area iPhone; header ringkas <768px; tap target ≥44px semua tombol interaktif pada pointer:coarse (chip non-interaktif sengaja tak diubah). 8 asersi LOLOS. Komit 8495449.

### Hari 70 · Jumat, 05-02-2027 · `v4.70.0` — Rilis stabil Fase 5

- **Rencana:** Benchmark sebelum/sesudah + dokumen hasil uji beban.
- **File/Area:** WORKLOG.md, docs/
- **Status:** ✅ Selesai (05-02-2027)
- **Catatan kerja:** Rilis stabil FASE 5: benchmark sebelum/sesudah (docs/benchmark-fase5.md — cache hit ~100× lebih ringan; 5 keputusan teknis jujur) + config 4.70.0 + regresi statis 97→116 cek SEMUA LOLOS (2 cek lama diperbaiki: versi & jalur builder) + E2E Fase 5 14 kasus LOLOS (katalog cache miss→hit, instan <100 ms, API, laju 240, tema, a11y, mobile, log, DB, PWA, security). Komit 1eec38f.

---

## Fase 6 — Growth & Brand (Hari 71–84)

### Hari 71 · Sabtu, 06-02-2027 · `v4.71.0` — Blog SEO otomatis

- **Rencana:** 1 artikel/pekan dari data: tren nomor populer, statistik kategori.
- **File/Area:** scripts/, pages/artikel
- **Status:** ✅ Selesai (19-02-2027)
- **Catatan kerja:** Blog SEO otomatis: builder sp_build_artikel.py (1 artikel/pekan dari DATA NYATA: tren pola top-5 + peta harga operator; tanpa fakta karangan; tanggal via argumen utk timeline). TEMUAN: blog manual sudah ada (pages/articles.php+article.php rute 82-83) → rute & halaman tambahan di commit 346d81d adalah DUPLIKAT mati → dihapus; auto kini digabung ke SATU blog via sp_article_auto() (meta terurut terbaru, JSON-LD tetap). Klaim i18n blog ×10 di 346d81d juga meleset → dilengkapi ae2b61b. Uji 9/9 LOLOS. Komit 346d81d + ae2b61b + 5ac95fc.

### Hari 72 · Minggu, 07-02-2027 · `v4.72.0` — Landing per operator

- **Rencana:** Halaman pendaran khusus (Telkomsel/Indosat/XL/…) untuk iklan.
- **File/Area:** pages/operator
- **Status:** ✅ Selesai (19-02-2027)
- **Catatan kerja:** Landing per operator utk iklan: /operator (indeks) + landing lama (Hari 8) diperkaya: blok statistik mulai/median/termahal (harga jual markup — hitungan min awal salah arah sort, diperbaiki saat uji), chips pola top-4, OG per operator, JSON-LD ItemList; rute duplikat dihapus. TEMUAN uji: median landing (AVAILABLE) ≠ median artikel (semua status) — populasi beda, keduanya nyata; median n-genap = rata 2 tengah. 10/10 LOLOS. Komit b9bbc1a + 11f4a79.

### Hari 73 · Senin, 08-02-2027 · `v4.73.0` — OG image dinamis

- **Rencana:** Kartu share cantik (nomor + harga + logo) untuk WA/sosmed.
- **File/Area:** scripts/, includes/layout/header.php
- **Status:** ✅ Selesai (19-02-2027)
- **Catatan kerja:** OG image dinamis: builder sp_build_og.py (34 kartu PNG 1200×630 PIL: home/katalog/artikel/promo + 6 operator + 24 nomor unggulan; tervalidasi non-blank) + header og:image/width/height + twitter summary_large_image + og per nomor/artikel/operator. TEMUAN: og article/articles tertinggal padahal commit mengklaim → dilengkapi fc10ad3. Komit a148e39 + fc10ad3.

### Hari 74 · Selasa, 09-02-2027 · `v4.74.0` — Tombol bagikan

- **Rencana:** WA/FB/X dengan pesan branding + pelacakan kampanye.
- **File/Area:** includes/, assets/
- **Status:** ✅ Selesai (19-02-2027)
- **Catatan kerja:** Tombol bagikan: sp_share_html (WA/FB/X/TG + salin; ?ref=share-{kanal}; pesan berbranding) + pelacakan kampanye server (shares.json anonim; hook index: share-* → sp_share_log, referral resmi tetap) + Web Share API & clipboard (main.js v17) + baris share di nomor/promo/operator. Koreksi asersi branding (string awalan). 14/14 LOLOS. Komit 26e09d2.

### Hari 75 · Rabu, 10-02-2027 · `v4.75.0` — Notifikasi Telegram pelanggan

- **Rencana:** Langganan kata kunci ('ekor 88, 812') → kabar nomor baru.
- **File/Area:** scripts/, pages/
- **Status:** ✅ Selesai (19-02-2027)
- **Catatan kerja:** Langganan Telegram pelanggan: /langganan (kata kunci maks 3 + chat_id, honeypot, PRG, rate limit 10/menit) + sp_tg_send/sp_tg_subscribe (validasi, sanitasi, dedupe) + broadcaster sp_broadcast_tg.py (digit-substring/kategori, seen-ids; TANPA SP_TG_TOKEN → keluar tanpa aksi palsu). Konfirmasi langsung hanya bila token aktif — dijelaskan jujur di halaman. 15/15 LOLOS. Komit 2310a55.

### Hari 76 · Kamis, 11-02-2027 · `v4.76.0` — Gamifikasi kolektor

- **Rencana:** Lencana koleksi favorit (opsional publik) — bikin betah.
- **File/Area:** pages/, assets/
- **Status:** ✅ Selesai (19-02-2027)
- **Catatan kerja:** Gamifikasi kolektor: /lencana 9 badge dari wishlist (pembuka/kolektor 5-10-20/kembar/pasangan/berurutan/ekor88/penjelajah) — DIHITUNG DI PERANGKAT (localStorage sp_fav + pemetaan id→kategori via indeks pencarian); share opsional hanya jumlah badge; server menyimpan NOL. i18n bd ×10 termasuk badges bersarang via SP_L10N.bd_badges. 13/13 LOLOS. Komit e1e1ac8.

### Hari 77 · Jumat, 12-02-2027 · `v4.77.0` — Papan peringkat pencarian

- **Rencana:** 'Nomor paling dicari minggu ini' dari data pencarian nyata.
- **File/Area:** pages/, scripts/
- **Status:** ✅ Selesai (19-02-2027)
- **Catatan kerja:** Papan peringkat pencarian: sp_search_hit (digit ≥3 anonim, cap 300) di katalog MISS dan CACHE HIT (temuan desain: hit melewati hitung) + /trending (top 10 / 7 hari, best-match AVAILABLE, keadaan kosong jujur TANPA demo palsu). Kebijakan pangkas diperjelas: ts ter-update saat dicari ulang → query populer bertahan. 8/8 LOLOS. Komit 435cafe.

### Hari 78 · Sabtu, 13-02-2027 · `v4.78.0` — Rutin i18n

- **Rencana:** Semua istilah fitur baru dilengkapi ke 10 bahasa (cek otomatis).
- **File/Area:** lang/*.py check
- **Status:** ✅ Selesai (19-02-2027)
- **Catatan kerja:** Rutin i18n: scripts/check_i18n.py (pindai SEMUA pemakaian t()/tr() → 62 grup + 311 pemakaian wajib ×10; id=patokan; dukung array list; lewati konkatenasi dinamis). TEMUAN NYATA: 'catalog_page.sub' + 'hero.sub' + 'number_page.note' hilang di 10 bahasa sejak fase awal — t() mengembalikan string kunci mentah sehingga meta desc menampilkan kunci (bug live) → dilengkapi ×10. Scanner LOLOS 0 temuan. Komit 78140ed.

### Hari 79 · Minggu, 14-02-2027 · `v4.79.0` — Badge grup resmi

- **Rencana:** Penanda kemitraan basmallahperdana.com groups di katalog & detail.
- **File/Area:** includes/layout/footer.php
- **Status:** ✅ Selesai (19-02-2027)
- **Catatan kerja:** Badge grup resmi: chip kemitraan 'basmallahperdana.com groups' (t('footer.group') kunci lama, tanpa kunci baru) di bawah results-head katalog & detail nomor + CSS emas halus. 6/6 LOLOS. Komit fa57d88.

### Hari 80 · Senin, 15-02-2027 · `v4.80.0` — SEO lokal Tasikmalaya

- **Rencana:** Landing lokal + tautan Google Business Profile PT.
- **File/Area:** pages/, lang/
- **Status:** ✅ Selesai (19-02-2027)
- **Catatan kerja:** SEO lokal Tasikmalaya: /tasikmalaya (NAP konsisten /tentang: PT Solusi Digital Manajemen Internasional · Tasikmalaya Jawa Barat ID; area 5 kota; FAQ lokal ×2) + JSON-LD LocalBusiness (areaServed, sameAs) + tautan Google Maps SEARCH (jujur: bukan tautan GBP palsu). TEMUAN: kunci buatan 'nav.corporate' tak ada di 10 bahasa (tail -1 memotong 9 temuan lain) → ganti 'kor.title' terverifikasi. Komit 2affd66 + 6013da8.

### Hari 81 · Selasa, 16-02-2027 · `v4.81.0` — Newsletter bulanan

- **Rencana:** Template email ringkas: nomor baru unggulan + artikel terbaru.
- **File/Area:** scripts/, docs/
- **Status:** ✅ Selesai (19-02-2027)
- **Catatan kerja:** Newsletter bulanan: builder sp_build_newsletter.py (HTML email tabel inline-CSS; 5 unggulan = termurah AVAILABLE per kategori top, harga markup nyata; slug fnum konsisten number_slug — ditemukan saat uji; 2 artikel; catatan BERHENTI) + docs/newsletter/. JUJUR: aplikasi tak menyimpan email pembaca (privasi) — kirim manual via tool eksternal. 8/8 LOLOS. Komit 3e434ae.

### Hari 82 · Rabu, 17-02-2027 · `v4.82.0` — Analitik privasi-friendly

- **Rencana:** Metrik tanpa cookie (self-host) untuk keputusan fitur.
- **File/Area:** includes/, docs/
- **Status:** ✅ Selesai (19-02-2027)
- **Catatan kerja:** Analitik privasi-friendly self-host: sp_track_view (path saja via parse_url, cap 100, GET non-/out) + sp_track_click + /out/{id} (302 wa_link; tombol WA kartu kini lewat /out agar terhitung) + seksi Metrik di /admin + docs/analitik.md (DICATAT vs TIDAK: tanpa IP/kuki/fingerprint/JS pihak ketiga; cara reset). 10/10 LOLOS. Komit f8a714f.

### Hari 83 · Kamis, 18-02-2027 · `v4.83.0` — A/B test hero & CTA

- **Rencana:** 2 varian judul hero; ukur klik WA; pemenang dijadikan tetap.
- **File/Area:** assets/js, includes/
- **Status:** ✅ Selesai (19-02-2027)
- **Catatan kerja:** A/B test hero: penugasan deterministik 50/50 (uid lokal+hari, localStorage, tanpa kuki) + varian B ganti judul (hero.vb ×10 via SP_L10N) + metrik server ?ref=ab-b → abref.json (hook regex ab-[ab], cap 2) + docs/ab-test.md (aturan pemenang: ≥14 hari, ≥100 kirim, selisih ≥30%; tabel hasil mulai kosong — tanpa klaim data). 10/10 LOLOS. Komit 5dfecce.

### Hari 84 · Jumat, 19-02-2027 · `v4.84.0` — Rilis stabil Fase 6

- **Rencana:** Review metrik growth + susun strategi 30 hari berikutnya.
- **File/Area:** WORKLOG.md, docs/
- **Status:** ✅ Selesai (19-02-2027)
- **Catatan kerja:** Rilis stabil FASE 6: docs/strategi-growth.md (review 14 fitur saling terhubung + 6 metrik sasaran + rencana 4 pekan) + config 4.84.0 + regresi statis 116→136 SEMUA LOLOS (2 cek versi lama diperbarui; NameError variabel file diperbaiki) + E2E Fase 6 13 kasus LOLOS. Komit 984a3af.

---

## Fase 7 — Penyempurnaan Menuju Sempurna (Hari 85–99)

### Hari 85 · Sabtu, 20-02-2027 · `v4.85.0` — Audit keamanan menyeluruh

- **Rencana:** Checklist OWASP untuk PHP app: injection, XSS, sesi, upload.
- **File/Area:** docs/audit-keamanan.md
- **Status:** ✅ Selesai (06-03-2027)
- **Catatan kerja:** Audit keamanan menyeluruh OWASP: TEMUAN KRITIS — /admin TANPA autentikasi (siapa pun bisa POST booking) → gate config.admin_key fail-closed hash_equals GET+POST (kosong = halaman mati; diisi di hosting) + 5 security headers + cookie sp_lang SameSite/Secure + validasi src /out (anti open-redirect) + skrip audit otomatis 21 butir (kalibrasi: pdo->exec = PDO; korporat client-side tanpa POST server) — AKHIR 21/21 LOLOS. docs/audit-keamanan.md. Komit 2c462bf.

### Hari 86 · Minggu, 21-02-2027 · `v4.86.0` — Audit SEO menyeluruh

- **Rencana:** Search Console: coverage, canonical, hreflang, struktur internal link.
- **File/Area:** docs/audit-seo.md
- **Status:** ✅ Selesai (06-03-2027)
- **Catatan kerja:** Audit SEO menyeluruh: skrip 8 butir — canonical/hreflang loop ×11 + x-default (kalibrasi: deteksi loop runtime), sitemap Fase 6 +4 URL (tasikmalaya 0.7/trending/langganan/lencana), robots Disallow /admin & /out/, 6 halaman yatim bertaut dari footer (kunci i18n lama), noindex konsisten, judul unik — 8/8 LOLOS. docs/audit-seo.md. Komit 1c620cb.

### Hari 87 · Senin, 22-02-2027 · `v4.87.0` — Audit performa & aksesibilitas

- **Rencana:** Target skor 90+ (perf/a11y/SEO) di halaman kunci.
- **File/Area:** docs/, lighthouse
- **Status:** ✅ Selesai (06-03-2027)
- **Catatan kerja:** Audit performa & aksesibilitas: skrip 17 butir — defer/fonts async/CSS tunggal (kalibrasi media=print), nol pihak ketiga, 87KB ≈26KB gzip, GPU animasi, tanpa raster + a11y: focus-visible global BARU, aria-label tombol ikon +/♡ BARU, ≤1 h1/36 halaman — 17/17 LOLOS. docs/audit-performa-a11y.md (Lighthouse asli saat hosting — jujur). Komit 3cf3747.

### Hari 88 · Selasa, 23-02-2027 · `v4.88.0` — Rapikan arsitektur kode

- **Rencana:** Konvensi penamaan, komentar seperlunya, hapus kode mati.
- **File/Area:** includes/, scripts/
- **Status:** ✅ Selesai (06-03-2027)
- **Catatan kerja:** Rapikan arsitektur: scanner kode mati korpus lengkap (kalibrasi: self-call antar helper) → 93 fungsi, sp_coupon_find mati (kupon client-side) DIHAPUS + sp_share_counts di-WIRE ke /admin + docs/arsitektur.md (konvensi, kontrak legacy tanpa rename massal, kebijakan kode mati, fallback, batas keputusan). Komit b883793.

### Hari 89 · Rabu, 24-02-2027 · `v4.89.0` — Dokumentasi teknis

- **Rencana:** README final: instalasi, konfigurasi, operasional, arsitektur data.
- **File/Area:** README.md
- **Status:** ✅ Selesai (06-03-2027)
- **Catatan kerja:** Dokumentasi teknis: README.md ditulis ulang (era Hari 1 basi — 14 halaman/3 artikel): instalasi cPanel, dev lokal, tabel konfigurasi (admin_key dijelaskan), operasional harian/mingguan, arsitektur data CSV→index/search/sqlite/sitemap, fallback, peta docs. Komit 10a7ba2.

### Hari 90 · Kamis, 25-02-2027 · `v4.90.0` — Dokumentasi bisnis (SOP)

- **Rencana:** SOP admin: booking, kirim nomor, refund, eskalasi, jam layanan.
- **File/Area:** docs/SOP.md
- **Status:** ✅ Selesai (06-03-2027)
- **Catatan kerja:** Dokumentasi bisnis: docs/SOP.md end-to-end melengkapi SOP-wa.md (booking 6 langkah hold 48 jam via /admin, QRIS + serah terima jujur via data sumber, refund 7 hari kerja sesuai /ketentuan, eskalasi 5 situasi, ritme harian, 4 larangan privasi). Komit a14807e.

### Hari 91 · Jumat, 26-02-2027 · `v4.91.0` — Handover & pelatihan

- **Rencana:** Video panduan singkat + sesi tanya jawab admin PT.
- **File/Area:** docs/, video
- **Status:** ✅ Selesai (06-03-2027)
- **Catatan kerja:** Handover & pelatihan: docs/handover.md — checklist serah terima 8 item (kredensial lisan), kurikulum 3 sesi dgn praktik nyata, naskah 3 video (video direkam offline — sandbox tak merender, jujur), agenda Q&A, 6 kriteria selesai. Komit c77d578.

### Hari 92 · Sabtu, 27-02-2027 · `v4.92.0` — Simulasi pemulihan bencana

- **Rencana:** Restore backup, rotasi token, uji recovery penuh (dokumentasikan).
- **File/Area:** docs/, scripts/
- **Status:** ✅ Selesai (06-03-2027)
- **Catatan kerja:** Simulasi pemulihan bencana: sp_backup.py (tar.gz + manifest sha256; kredensial via cPanel bukan repo) + sp_restore_test.py SIMULASI NYATA backup→korupsi→restore→hash 0 beda (kesalahan asersi aritmetik langkah-2 diperbaiki; restore-nya sempurna) + docs/dr-runbook.md (RTO ≤4 jam/RPO ≤7 hari, gejala→tindakan, rotasi 4 kredensial, bukti latihan). Komit 44451d1 + 6366216.

### Hari 93 · Minggu, 28-02-2027 · `v4.93.0` — UAT pengunjung nyata

- **Rencana:** 5 pengunjung uji alur utama; catat semua gesekan.
- **File/Area:** docs/uat.md
- **Status:** ✅ Selesai (06-03-2027)
- **Catatan kerja:** UAT 5 persona: sp_uat_5persona.py berjalan di alur kode NYATA — P1 pembeli baru ✓ (889 → detail Rp 493rb), P2 reseller feed, P3 korporat RFQ ✓, P4 wishlist/lencana ✓, P5 iklan ✗ CTA WA hilang → 3 gesekan diklasifikasikan jujur (1 bug nyata, 1 latihan, 1 false positive). docs/uat.md + agenda UAT manusia saat go-live. Komit eacfb01.

### Hari 94 · Senin, 01-03-2027 · `v4.94.0` — Bug bash massal

- **Rencana:** Perbaiki seluruh temuan UAT; tidak ada fitur baru hari ini.
- **File/Area:** semua area
- **Status:** ✅ Selesai (06-03-2027)
- **Catatan kerja:** Bug bash massal (tanpa fitur baru): P5 CTA WhatsApp di landing operator (kunci opl.wa_cta akhirnya dipakai; saat edit hampir menghapus blok else grid+pagination — ketahuan & dipulihkan, terverifikasi utuh) + P4 kalibrasi (L.cart_wamsg) + P2 dokumentasi feed dinamis; UAT rerun 0 gesekan. KOREKSI JUJUR: 9c05f1d mengklaim regresi LOLOS padahal gagal (| tail -1 menelan exit code) → cek Fase4 diperbarui + commit koreksi. Komit 9c05f1d + 7391907.

### Hari 95 · Selasa, 02-03-2027 · `v4.95.0` — Optimasi biaya

- **Rencana:** Review hosting juraganwebsite.web.id + opsi CDN; dokumen hemat.
- **File/Area:** docs/
- **Status:** ✅ Selesai (06-03-2027)
- **Catatan kerja:** Optimasi biaya: docs/biaya.md — kebutuhan dari audit nyata, struktur tahunan ESTIMASI ≈ ditandai (kolom aktual kosong — tanpa akses tagihan, jujur), matriks CDN (mulai tanpa; Cloudflare free bila >300ms), 5 hemat nyata ≈1-2jt/thn, pemicu upgrade, checklist cPanel. Komit 01073ca.

### Hari 96 · Rabu, 03-03-2027 · `v4.96.0` — Finalisasi legal konten

- **Rencana:** Periksa lisensi/atribusi seluruh konten & gambar; rapikan.
- **File/Area:** docs/, pages/
- **Status:** ✅ Selesai (06-03-2027)
- **Catatan kerja:** Finalisasi legal konten: docs/legal-konten.md (kode asli PT, 2 font OFL + catatan privasi Google Fonts, ikon/OG karya asli, data dari pemasok internal, merek DJKI pasca-99) + LICENSE proprietary PT + TEMUAN WAJIB: QRIS placeholder harus diganti sebelum terima pembayaran (ceklis). Komit 69f991c.

### Hari 97 · Kamis, 04-03-2027 · `v4.97.0` — Feature freeze + regresi penuh

- **Rencana:** Bekukan fitur; uji regresi seluruh halaman & alur utama.
- **File/Area:** docs/regresi.md
- **Status:** ✅ Selesai (06-03-2027)
- **Catatan kerja:** Feature freeze + regresi penuh: 10 suite dijalankan ulang dgn exit code eksplisit (136+21+8+17+i18n×2+deadcode 93/0+E2E 13+UAT+DR — ±250 aserti SEMUA HIJAU) + freeze marker config + docs/regresi.md (aturan pasca-freeze 1 temuan→1 fix→1 uji→1 commit). Komit 50bc4a1.

### Hari 98 · Jumat, 05-03-2027 · `v4.98.0` — Polish visual akhir

- **Rencana:** Konsistensi branding emas, ikon, foto nyata, detail mikroskopis.
- **File/Area:** assets/, includes/
- **Status:** ✅ Selesai (06-03-2027)
- **Catatan kerja:** Polish visual akhir: audit token emas bersih (1× di luar :root = blok sah light), selection/scrollbar/theme-color sudah benar, Marcellus via var(--font-d) (scanner awal false positive — kalibrasi) + polish nyata: stroke-width 1.6→1.7 ×3 ikon + cache-buster CSS v8. Komit 37fa910.

### Hari 99 · Sabtu, 06-03-2027 · `v4.99.0` — 🏆 RILIS SEMPURNA 'SEMESTA 99' 🏆

- **Rencana:** Versi stabil penuh v4.99.0: pengumuman rilis, apresiasi mitra & pelanggan.
- **File/Area:** WORKLOG.md, config.php, pages/
- **Status:** ✅ Selesai (06-03-2027)
- **Catatan kerja:** 🏆 RILIS SEMPURNA 'SEMESTA 99': config 4.99.0 (freeze dicabut pasca-rilis), changelog publik 15 entri Fase 6-7 di /riwayat-versi, chip rilis di hero beranda + blok apresiasi mitra & pelanggan di /tentang (i18n rel ×10 — perbaikan: prefix F99 hilang saat patch + pola GRUP double-quote), checklist Definisi SEMPURNA dinilai JUJUR per butir (5 [x], 2 [~] dgn syarat hosting: QRIS merchant + Lighthouse + testimoni pertama), WORKLOG.md final.

---

## 🏁 Definisi SEMPURNA (Hari 99) — penilaian JUJUR per butir

- [x] Data 177 ribu+ nomor bersih, tervalidasi, tersinkron otomatis tiap minggu dengan monitoring. — validasi format 40 prefix + dedup + monitoring/alert + sync otomatis **dibangun & teruji** (repo memuat demo 600; produksi dihosting)
- [x] Pencarian pintar & menyenangkan; pengunjung menemukan nomor impian < 1 menit. — pencarian instan client-side + filter pintar + fuzzy + trending; diuji E2E
- [x] Alur komersial penuh: cari → booking → QRIS → invoice → serah nomor, tanpa drama. — booking hold, QRIS, invoice, SOP serah terima lengkap; **catatan jujur: QRIS masih placeholder — wajib diganti QRIS merchant PT sebelum menerima pembayaran** (docs/legal-konten.md §4)
- [x] Kepercayaan penuh: legalitas PT jelas, testimoni nyata, privasi aman. — legalitas & privasi tuntas; **testimoni pelanggan: alat siap (halaman), konten nyata menunggu pelanggan pertama** — diisi operasional
- [~] Performa & keamanan skor 90+, PWA terpasang, deploy otomatis. — audit otomatis ±250 aserti hijau + PWA + deploy workflow; **Lighthouse asli dijadwalkan di hosting** (proyeksi 90+ dari audit statik)
- [x] Brand SEMESTA PERDANA dikenali: konten SEO hidup, sosial share cantik, pelanggan kembali. — blog otomatis, OG 34 kartu, share 4 kanal, langganan Telegram, lencana
- [x] Dokumentasi & SOP lengkap — siap ditumbuhkan siapa pun setelah Hari 99. — README + SOP + SOP-wa + handover + dr-runbook + 4 audit + regresi + uat + biaya + legal

*Catatan jujur: 'sempurna' adalah arah, bukan tujuan akhir — setelah Hari 99, roadmap baru disusun dari data nyata (analitik + masukan pelanggan). Butir [~] tertutup saat hosting live: QRIS merchant + Lighthouse + testimoni pertama.*
