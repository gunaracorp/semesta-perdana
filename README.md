# SEMESTA PERDANA — v13.0.0 🤖 FUTURA 2045

**Dunia Nomor Cantik dalam Satu Semesta.**
Marketplace nomor cantik premium Indonesia — PHP murni, tanpa database wajib,
tanpa Composer, tanpa build step. Upload ke shared hosting Indonesia dan
langsung jalan — kini lengkap dengan **CMS Perdana** untuk pemilik.

> Status: **produksi v13.0.0 "FUTURA 2045"** — mesin **Otomasi**: 📷 **foto profil** di nametag karyawan, 📬 **rekap kehadiran otomatis ke WhatsApp** tiap karyawan di akhir bulan (Fonnte/Wablas/CallMeBot/Webhook + Mode UJI, tanpa cron), 🌅 **Sentinel Pagi** (siapa belum absen → laporan WA ke pemilik), 🔮 **Aura 2045** (sparkline 14 hari, prediksi penjualan akhir bulan via regresi, skor kesehatan toko 3 pilar). Warisan **v12.1.0 "NAMETAG"**: ID Pegawai (K001, …) + kartu QR `/nametag?t=…` + absen mandiri & absen cepat scanner. Warisan **v12.0.0 "MESIN OPS"**: 🧾 Absensi (rekap bulanan) & 💰 Keuangan (penjualan otomatis dari nomor TERJUAL, laporan hulu-hilir, laba, CSV). Pewaris **v11.6.0 "DATABASE"** — **SELURUH DATABASE STOK KINI DIATUR DARI CMS,
> TANPA PHPMYADMIN** (permintaan pemilik): tab baru **🗄 Database** (`/cms/database`) dengan
> **penjelajah 177.855 nomor** (filter 6 dimensi: potongan nomor/operator/kategori/status/
> rentang harga/kode toko + 5 sortir + 3.558 halaman), **sunting per baris** (status, harga,
> operator, kategori, kode toko + Hitung Ulang Pola dengan engine analisis nomor aplikasi),
> **aksi massal atas hasil filter** (ubah status / pasang harga / sesuaikan ±% / hapus —
> batas aman 20.000 nomor per aksi, konfirmasi manual ketik YA), **ekspor CSV hasil filter**,
> **riwayat perubahan otomatis** (audit JSONL tanpa data pribadi), dan **info tabel** (peta
> 13 kolom). Setiap penulisan masuk ke **SQLite dan MySQL sekaligus** dalam transaksi
> (laporan per store) lalu cache halaman dibersihkan — diuji nyata 14 langkah QA. Pewaris
> **v11.5 "ROBOT SEO"** (ping IndexNow otomatis + tombol ping di /admin + RSS `/rss.xml`),
> **v11.4 "MENU RAPIH"** (menu & kartu footer rapih), **v11.3 "STOK MINGGUAN"** (alat mingguan
> restock/tandai laku + ekspor CSV + pencarian cepat di CMS), **v11.2 "SUPER SEARCH"** (filter
> posisi depan/tengah/belakang + per-halaman 12/24/48/96 + pita rentang harga berhitungan
> nyata), **v11.1 "PARITAS PLUS"** (menu pasangan 4–8 digit + statistik kelas bisnis), dan
> **v11.0 "AURORA IMPERIUM"** — tema terang final: porselen aurora (`#f7f5fc`) + tinta
> indigo (`#1b1240`) + violet kekaisaran (`#6d28d9`), kontras teks terukur WCAG AA ≥ 4,5:1.
> Riwayat v10 — **produksi v10.0.0 FINAL "AMETHIS IMPERIUM"** — permintaan pemilik terpenuhi:
> warna branding diganti TOTAL (emas → amethis imperium, tetap satu tema gelap tanpa
> mode siang/malam), semua bug diperburu, dan **CMS Perdana (/cms)** menghadirkan
> panel kelola ala WordPress. Bug "600 nomor" dimusnahkan DUA LAPIS:
>
> 1. **JARING PENGAMAN CSV PENUH (BARU v10)** — `data/numbers-full.csv` (177.855 baris,
>    skema 13 kolom v9) ikut repo dan menjadi SUMBER 3 rantai 'auto':
>    **SQLite → MySQL → CSV PENUH → CSV 600**. Jatuh ke 600 kini butuh 4 kegagalan
>    sekaligus — diuji nyata: SQLite dihilangkan + MySQL mati → situs tetap PENUH 177.855.
> 2. **CMS PERDANA (/cms)** — login session + CSRF + bcrypt; 7 tab: Dashboard
>    kesehatan data, Pengaturan (config.php aman via backup+validasi), Nomor & Harga
>    (edit langsung DB), Artikel (CRUD JSON), Warna Aksen (ganti aksen seluruh situs),
>    Sandi, Log. Semua simpanan dibackup otomatis.
> 3. **CI SEJAK AWAL DIPERBAIKI** — `deploy.yml` memuat `branches: [main]` (korup sejak
>    lahir → semua run failure 0-job); kini `branches: [main]` + verifikasi CSV penuh.
> 4. **REBRAND AMETHIS IMPERIUM** — token warna, aurora, ikon PWA, kartu OG, favicon,
>    offline, manifest, /warna (kontras dihitung ulang ≥ 4,5:1), 10 bahasa;
>    31 warna kategori Prisma Nusa dipertahankan sebagai kode warna data.
> — Riwayat v9.1: status produksi sebelumnya "SEMUA BISA DIKLIK" — laporan pemilik v9.0: tombol malam
> 🌙 tidak bisa diklik, widget WhatsApp tidak terlihat, FAQ tidak bisa diklik, situs live masih
> menampilkan "600 nomor". v9.1.0 → v9.1.2 menghabiskan semuanya dari AKAR:
>
> 1. **FIX AKAR BUG "600" DI LIVE** — akar sesungguhnya bukan di kode aplikasi
>    (kode v9 sudah benar) melainkan di **`.cpanel.yml` era v5.1.2 yang
>    menghapus folder `database/` di public_html setiap deploy**. SQLite
>    177.855 nomor ikut terhapus tiap "Update from Remote" → aplikasi jatuh
>    diam-diam ke CSV 600. Kini `database/` **TETAP ADA** di public_html.
> 2. **SATU TEMA, KONTRAS ABSOLUT** — mode siang/malam DIHAPUS TOTAL
>    (permintaan pemilik): tombol 🌙, localStorage, dan 97 blok CSS light
>    dibuang. Hukum warna: **teks terang HANYA di latar gelap, teks gelap
>    HANYA di latar terang (tombol amethis)** — teks putih di atas putih dan
>    teks gelap di atas gelap mustahil lagi, diuji WCAG per pasangan.
> 3. **WIDGET WHATSAPP SELALU TERLIHAT & AKTIF** — FAB berlogo WhatsApp z-index
>    9999 + di atas bottom-nav mobile (bottom 84px; panel chat 150px); panel
>    chat patuh tombol tutup (`.wac-panel[hidden]`); tanpa JS pun FAB tetap
>    membuka wa.me admin (fallback `<a>` asli).
> 4. **SEMUA TOMBOL & JAWABAN HIDUP (v9.1.1 + v9.1.2)** — akordeon FAQ diperbaiki
>    (`b.closest('.acc-item')`), judul `/toko/{kode}` tidak lagi menampilkan
>    kunci mentah `toko.one.title` (resolver tr() kini memahami kunci literal
>    ber-titik di 10 bahasa), teks WA cicilan tidak lagi dobel "Rp Rp",
>    back-to-top ponsel dinaikkan di atas FAB (tidak tertelan klik), dropdown
>    filter memakai teks yang benar, field harga min–max tidak menumpuk.
> 5. **REPO TANPA DUPLIKAT** — aplikasi kini di ROOT repo; folder pratinjau
>    (600+ berkas), 2 zip 30MB, folder build, scripts era lama, worklog lama,
>    dan data scraper mentah 166MB dihapus; dataset kini TUNGGAL
>    (`numbers.sqlite` + dump MySQL skema v9 yang diregenerasi); audit link
>    222 jalur internal nihil halaman kosong/matian.
>
> QA rilis v9.1.2: lint PHP 70/70 OK, node OK, audit i18n 768 kunci × 10 bahasa
> nihil gap, 25 pasangan kontras WCAG dihitung script (0 FAIL), FAQ + widget WA
> + backtop dipandu browser nyata 1280px & 390px (semua tombol hidup),
> beranda/katalog 177.855 tanpa "dari 600", /status hijau PENUH.

---

## ⚡ Ringkasan

| | |
|---|---|
| Stack | PHP 8.3 murni (tanpa framework; hindari 8.5 — pdo_mysql belum ada), CSS & JS vanilla, PWA |
| Data | **Rantai AUTO v10 (4 lapis): SQLite penuh 177.855** (`database/numbers.sqlite` skema v9, ikut repo, TANPA setup) → MySQL opsional (`database/numbers-mysql-bundle.sql.gz` v10 — 1 file: skema + 177.855 baris + tabel `toko`) → **CSV PENUH 177.855 (`data/numbers-full.csv`, BARU v10 — anti bug "600")** → CSV 600 premium; keputusan sumber tampil keras di `/status` + CMS Dashboard |
| Tema | **SATU tema terang AURORA** (porselen aurora + tinta indigo + violet kekaisaran) — tanpa mode siang/malam; aksen dapat diganti dari CMS tanpa sentuh CSS |
| Kelola (CMS) | **11 tab di `/cms`**: Dashboard · Pengaturan Situs · Nomor & Harga · Stok Mingguan (alat mingguan + ekspor) · **🗄 Database (v11.6 — penjelajah & editor 177.855 nomor, aksi massal, ekspor CSV, riwayat audit — tanpa phpMyAdmin)** · Artikel · Warna Aksen · Sandi & Akses · Log & Pemeliharaan · **🧾 Absensi (v12)** · **💰 Keuangan (v12: pembukuan otomatis dari nomor terjual, laporan harian/bulanan, laba, CSV)** |
| Bahasa | 10: Indonesia, Inggris, 中文, 日本語, 한국어, Melayu, العربية (RTL), हिन्दी, Español, ไทย |
| Kategori | **31 kategori pola** (semua kategori induk + eksklusif v9) — masing-masing berwarna + halaman SEO sendiri |
| Halaman | 23 rute halaman (incl. `/toko`, `/warna`) + 28 halaman kode toko + sitemap berchunk + API mini |
| SEO | JSON-LD (Organization, WebSite+SearchAction, ItemList, Product, FAQ, Breadcrumb), OG/Twitter card per halaman, hreflang × 10, image sitemap, canonical, noindex presisi |
| Keamanan | Output escaping menyeluruh (`e()`), rate-limit per-IP, admin panel berkunci + logout, analitik tanpa IP/kuki |
| Animasi | 12 grup CSS-first, semua hormat `prefers-reduced-motion` |

---

## ✨ Fitur lengkap

### 🗄 v11.6.0 "DATABASE" — seluruh stok diatur dari CMS, tanpa phpMyAdmin

- **Tab 🗄 Database di `/cms/database`** — tiga sub-tampilan: **Jelajah stok**,
  **Riwayat perubahan**, **Info tabel**.
- **Penjelajah 177.855 nomor** — filter potongan nomor, operator (top-40 berhitung
  nyata), kategori, status, rentang harga, kode toko; 5 sortir (terbaru/terlama/
  A→Z/termahal/termurah); 50 baris per halaman sampai 3.558 halaman.
- **Sunting per baris** — status, harga, operator, kategori utama, kode toko;
  panel pola baca-saja (kembaran, serial, ekor, harga jual mesin markup); tombol
  **Hitung Ulang Pola** menjalankan ulang engine `analyze_number` aplikasi.
- **Aksi massal atas hasil filter** — ubah status / pasang harga sama / sesuaikan
  harga ±% (−95 s.d. 300) / hapus. Jaring pengaman tiga lapis: batas **20.000
  nomor per aksi**, konfirmasi manual ketik **YA**, audit otomatis.
- **Ekspor CSV hasil filter** sekali klik + **riwayat perubahan** (`data/tmp/db-audit.jsonl`,
  tanpa data pribadi) + **info tabel** (peta 13 kolom + sebaran operator/kategori/harga).
- **Dual-store transaksional** — setiap penulisan ke SQLite **dan** MySQL sekaligus
  (chunk ≤500, laporan per store, cache dibersihkan); MySQL dilewati anggun dengan
  pesan jelas bila belum tersambung. Mesin: 14 fungsi `sp_db_*` di `includes/sp_stock.php`.
- QA nyata 14 langkah PASS; data asli dipulihkan utuh pasca-uji; 24 warna gelap
  peninggalan tema gelap di CMS diganti token tema (form putih bersih di AURORA).

### 📦 v11.3–v11.5 "STOK MINGGUAN · MENU RAPIH · ROBOT SEO" — ringkas

- **v11.3 Stok Mingguan** — alat mingguan 5 mode (tandai laku/reservasi/aktifkan/
  restock/hapus) + ekspor CSV + pencarian cepat + statistik kategori di CMS.
- **v11.4 Menu Rapih** — nav & kartu footer ditata ulang; label harga sortir katalog
  tak bertumpuk lagi (v11.5.1).
- **v11.5 Robot SEO** — ping **IndexNow** otomatis tiap perubahan + tombol ping di
  `/admin` + cron mingguan + **RSS `/rss.xml`**; Google ditarik via sitemap lastmod
  dinamis (jujur didokumentasikan: Google tak mengikuti IndexNow).

### 💜 v10.0.0 FINAL "AMETHIS IMPERIUM" — rebrand total + CMS + anti-600

- **Rebrand warna total** (emas → amethis imperium) di seluruh situs + aset gambar (ikon PWA, kartu OG, favicon) — 31 warna kategori & warna WhatsApp tetap.
- **CMS Perdana `/cms`** — panel pemilik ala WordPress (login, CSRF, bcrypt cost 12, backup+validasi otomatis untuk setiap simpanan).
- **Rantai data 4 lapis anti "600"** + panel /status 4 baris + CMS Dashboard kesehatan data.
- **Fix CI sejak lahir** (`branches: [main]`) + verifikasi CSV penuh di CI.
- **Fix klik "Salin"** (ReferenceError spToast di main.js).
- CSS v22 · JS v33 · SW sp-v10.0.0 · config 10.0.0.

### ✅ v9.1.2 "SEMUA BISA DIKLIK II" — resolver i18n, Rp Rp, backtop
- **Resolver tr() paham kunci literal ber-titik** — `'toko' => ['one.title' => …]`
  kini terbaca; judul/hero/CTA `/toko/{kode}` tampil "Toko GN — …" di 10 bahasa
  (sebelumnya kunci mentah `toko.one.title`).
- **Teks WA cicilan profesional** — "(Rp 1.680.000)" bukan "(Rp Rp …)" di
  seluruh 10 bahasa.
- **Back-to-top ponsel hidup lagi** — naik ke 146px di atas WA FAB.
- Kebersihan repo: manifest backup menggantung dihapus, mode file 644,
  cache runtime dibersihkan; kunci IndexNow dijaga.

### 🔧 v9.1.1 "SEMUA BISA DIKLIK" — FAQ & interaksi
- **Akordeon FAQ hidup total** di semua halaman (`b.closest('.acc-item')`).
- **/operator/lainnya** ber-meta lengkap (3 nomor operator LAINNYA).
- Dropdown "Min angka kembar/berurutan" memakai teks benar (`fields2.any`, 10 bahasa).
- Field harga min–max 264px — tidak saling menumpuk di ponsel.

### 🔆 v9.1.0 "SATU CAHAYA" — satu tema & habisnya bug warna/deploy
- **Satu tema gelap kontras absolut** — identitas emas imperial di atas kosmos
  malam. Seluruh teks diuji WCAG 2.1 terhadap latar tunggal `#04060f`; tombol
  emas memakai teks gelap (bertolak belakang, 8,8:1). Tidak ada lagi toggle
  tema, tidak ada localStorage tema, tidak ada kemungkinan teks tak kontras.
- **Deploy tidak pernah menghapus database lagi** — `.cpanel.yml` v9.1.0
  mempertahankan `database/` di public_html dan hanya membuang berkas dev.
- **Widget WhatsApp selalu di atas** — FAB hijau selalu terlihat di desktop
  dan ponsel (di atas bottom-nav mobile), panel chat tidak menutupi tombolnya.
- **/warna dark-only** — swatch + kontras WCAG dihitung nyata per token;
  hukum pakai warna kini mencakup aturan kontras absolut 10 bahasa.
- **Satu dataset, satu README, satu WORKLOG** — deduplikasi total repo.

### 🎨 v9.0.0 "PRISMA NUSA" — warna & kategori (warisan)
- **Rantai sumber AUTO** — `config.storage = 'auto'`: SQLite penuh (177.855 nomor,
  pola praterkomputasi, ikut repo) → MySQL (opsional, bila diimpor) → CSV 600 (jaring aman).
- **31 kategori pola** — paritas penuh dengan induk basmallahperdana.com (Triple ×3,
  Kwartet ×4, Panca ×5, Hexa ×6, Septa ×7, Octa ×8, Pasangan ABCD ABCD, ABC ABC,
  AB AB AB, ABAB CDCD, AAA BBB, 10/11/12 Digit) **plus eksklusif v9**: Palindrom
  penuh, Ekor Kembar, Ekor Hoki 68/78/99, Nomor Hoki (168/888/999), Super Cantik ★90+.
- **Sistem warna PRISMA NUSA** — 31 token warna kategori + 7 warna operator,
  kontras WCAG 2.1 dihitung nyata (fungsi `sp_contrast`), chip kategori berwarna
  di setiap kartu, titik warna di grid beranda.
- **/toko — direktori 28 kode toko induk** (persis basmallahperdana.com) dengan
  hitungan nyata + harga mulai + halaman per toko `/toko/{kode}` + JSON-LD ItemList.

### Katalog & pencarian
- **177.855 nomor dari rantai sumber v9** (dataset induk basmallahperdana.com; Telkomsel, XL, AXIS, Indosat, TRI, Smartfren) — pola praterkomputasi + **KODE TOKO di kolom `kode_toko`** (28 kode reseller induk, chip 🏪 di katalog/detail/instan); CSV 600 premium hanya sebagai jaring aman terakhir. SOP MySQL opsional: `docs/mysql-mode.md`; upgrade DB lama v5: `database/upgrade-v5-ke-v85.sql`.
- **Pencarian instan 177.855 nomor client-side** — 89 chunk lazy-load + kode toko + kategori utama per baris, pola wildcard `*8888*`, `0812*`, `*1212*`, `*88` tanpa round-trip server.
- **Pattern Builder visual** — 4 slot digit + penempatan awalan/tengah/ekoran, query wildcard dibangun live.
- **Filter & sort lengkap** — operator, kategori pola (31), kode toko (28), rentang harga, status; sort `Paling Cantik` (skor), harga, terbaru.
- **Halaman kategori & operator** dengan meta SEO sendiri (judul, deskripsi, intro panjang).

### 💬 Widget WhatsApp Live Chat (v8.1.0 + fix v9.1.0)
- FAB melayang kanan-bawah (gradien hijau WhatsApp, ring pulse, badge unread) → panel chat:
  header admin "Online — balasan < 5 menit", gelembung sapaan + jam,
  **5 chip pertanyaan cepat** (harga / budget / cicilan & tawar / korporat / hadiah),
  input bebas + indikator mengetik 3 titik → membuka `wa.me` admin dengan pesan prefilled.
- **Konteks otomatis**: dibuka dari halaman nomor → pesan WA menyertakan
  *"Nomor yang saya lihat: 0812-5465-46 — URL halaman"*; admin langsung tahu nomor mana yang dilihat customer.
- **v9.1.0**: FAB = `<a href="wa.me…">` (berfungsi walau JS mati), z-index 9999,
  posisi mobile di atas bottom-nav — tidak pernah tersembunyi lagi.
- RTL mirror ke kiri, i18n penuh × 10 bahasa.

### Halaman nomor (konversi maksimal)
- **Skor Cantik 0–100** deterministik: run kembar, urutan, palindrom, ekor 88, kelangkaan digit, tahun — badge ★ di semua kartu.
- **Peruntukan numerologi** — life-path × angka nomor, 3 aspek (rezeki, karier, jodoh) + rekomendasi 3 nomor tersedia nyata.
- **Simulasi cicilan** tenor 3/6/12 realtime — tanpa bunga tersembunyi, WA prefilled.
- **Tawar harga** dengan batas jujur 90% — WA prefilled.
- **E-sertifikat keaslian** A4 print-ready ber-seri + blok legal PT/NPWP — tombol 🏅 per nomor.
- Galeri chip pola (kembar, pasangan, berurutan, unik), status stok real, riwayat harga.

### Sosial bukti & engagement
- **Ticker live sitewide** — checkout nyata + pengunjung online (refresh 45 detik, marquee CSS-only).
- **Urgensi stok nyata** — "{n} tersisa" dari index real + "Dilihat Nx" dari analitik anonim.
- **Lencana pembeli** (bronze → mahkota) dari jumlah checkout.
- **Testimoni** + statistik beranda count-up.
- **Share WA** per nomor dengan pesan lokal.

### Transaksi & info
- **Cara pembelian** langkah-demi-langkah + QRIS + korporat + promo + statistik harga.
- **Legal** — kebijakan privasi, ketentuan, izin; kontak; tentang; FAQ (JSON-LD FAQPage).
- **Artikel SEO** (peta harga operator, tren pasar, rahasia ekor 88, dll).
- **Riwayat versi** publik — changelog lengkap aplikasi.

### PWA & UX
- Manifest + **service worker sp-v10.0.0** (`sw.js`): halaman **network-first** (deploy baru langsung tampil — tak ada lagi fitur "tidak jalan" karena cache basi), aset berversi stale-while-revalidate, `offline.html` berbranding, cache lama dihapus otomatis.
- 10 bahasa (menu selector), bottom-nav mobile (tap target ≥44px), back-to-top, breadcrumb, RTL penuh untuk العربية.
- Tabel & panel responsif; widget chat panel full-width di ponsel.

### 🎬 Animasi (12 grup, semua CSS-first, hormat reduced-motion)
1. Scroll progress bar emas sitewide.
2. Count-up statistik beranda (IntersectionObserver + easing cubic, fallback statis no-JS).
3. Reveal-on-scroll berjenjang (`.reveal[data-d]`).
4. Tilt 3D kartu hero (pointer-fine only).
5. Orbit planet pada visual hero.
6. Pulse dot "online" + ring pulse FAB WhatsApp.
7. Marquee ticker live (pause on hover).
8. Indikator mengetik 3 titik widget chat.
9. Panel chat masuk (translateY + scale, cubic).
10. Hover kartu nomor (angkat + glow emas).
11. Shimmer CTA utama.
12. Back-to-top fade/slide.

---

## 🏗️ Arsitektur

```
/  (ROOT repo — satu aplikasi, tanpa duplikat)
├── index.php              # router produksi (regex → page), rate-limit, SEO global
├── config.php             # satu sumber konfigurasi (site, WA admin, versi, dsb)
├── includes/
│   ├── helpers.php        # e(), t(), url(), fmt, skor cantik, numerologi,
│   │                      # rate-limit, analitik anonim, sitemap meta…
│   ├── sp_db.php          # sumber SQLite v9 + mapper bersama
│   ├── sp_mysql.php       # mode MySQL opsional + pesan diagnosis manusiawi
│   ├── layout/header.php  # <head> SEO+OG+hreflang+JSON-LD, nav, lang switch
│   └── layout/footer.php  # footer, bottom-nav, widget WA chat, script tags
├── pages/                 # 23 halaman (home, katalog, nomor, warna, toko,
│   │                      # peruntukan, sertifikat, kontak, FAQ, versi, legal…)
│   ├── sitemap.php        # sitemap index + segmen + chunk nomor 20 rb URL
│   └── api_live.php       # JSON pengunjung online (dipakai ticker)
├── assets/
│   ├── css/style.css      # satu file — SATU tema gelap, komponen, animasi, print
│   ├── js/main.js         # satu file — PWA UI, pencarian instan, widget chat,
│   │                      # count-up, tilt, ticker refresh, favorit, dsb.
│   ├── search/            # 89 chunk pencarian instan (177.855 nomor)
│   ├── og/                # kartu OG 1200×630 (image sitemap)
│   └── img/               # PWA icons, QRIS
├── database/
│   ├── numbers.sqlite          # SATU dataset kanonik 177.855 nomor (runtime)
│   ├── numbers-mysql-bundle.sql.gz # IMPOR SEKALI v10 — utamakan ini (skema lengkap + data + tabel toko, idempoten)
│   ├── schema.sql              # skema MySQL resmi
│   ├── upgrade-v5-ke-v85.sql   # upgrade DB v5 lama (tambah kode_toko)
│   └── .htaccess               # "Require all denied" — proteksi download
├── data/
│   ├── checkout-dummy.php # 100 pesanan untuk ticker/bukti sosial
│   ├── artikel/ …         # artikel & meta
│   └── tmp/               # rate-limit bucket & analitik anonim (runtime, tak ikut repo)
├── lang/                  # 10 file bahasa — paritas diaudit
├── scripts/               # build tools (regen sqlite/mysql dump/chunk/CSS warna)
├── basmallah-scraper/     # laporan + statistik provenance scraping induk
├── docs/                  # dokumentasi teknis (mysql-mode, SOP, audit…)
├── sw.js                  # service worker network-first (sp-v9.1.2)
└── .cpanel.yml            # deploy cPanel — database/ TIDAK dihapus (fix bug 600)
```

**Alur permintaan**: `index.php` mencocokkan path dengan tabel regex →
`sp_rate_limit('page', 240/60dtk per-IP)` → header SEO global → page render →
footer (widget chat + JS v=30). Sitemap berchunk streaming agar dataset
177 ribu URL tetap aman memori.

**Tanpa build step**: CSS/JS di-edit langsung, cache-busting via query versi
(`style.css?v=20`, `main.js?v=30`).

---

## 🌍 Internasionalisasi

- Semua teks via `t('grup.kunci')` — tidak ada string UI hard-coded.
- Paritas 10 file bahasa diaudit otomatis (auditor `scripts/sp_audit_i18n_v9.php`).
- RTL penuh untuk العربية (`html[dir=rtl]` di seluruh komponen, termasuk widget chat).
- hreflang × 10 + x-default di sitemap dan `<head>`.

---

## 🔒 Keamanan & privasi

- **Escaping menyeluruh** — semua output dinamis lewat `e()`; audit refleksi XSS nihil.
- **Rate limit per-IP** (240 halaman/menit) dengan halaman 429 rapi.
- **Analitik self-host tanpa IP & tanpa kuki** — hit anonim agregat.
- **Admin panel** berkunci (kunci di `config.php`), sesi + logout.
- `database/.htaccess` menutup akses publik ke berkas data.
- Sitemap tidak dikenal → **404 bersih sebelum output** (tidak ada XML rusak).

---

## 🚀 Deploy (cPanel / shared hosting)

1. Repo ini **adalah aplikasinya** (root) — di cPanel Git Version Control cukup
   tekan **"Update from Remote"**; `.cpanel.yml` menyalin semuanya ke
   `public_html/` **termasuk `database/numbers.sqlite`** (fix bug 600) dan
   membuang berkas dev.
2. **PHP 8.3** (produksi teruji — hindari 8.5: ekstensi `pdo_mysql` belum
   tersedia/stabil di banyak hosting cPanel). Ekstensi: `json`, `mbstring`,
   `pdo_sqlite` (bawaan) + `pdo_mysql` bila memakai MySQL.
3. `config.php`: sudah siap produksi — cukup cek `wa_admin`, domain kanonik,
   dan kunci admin panel. **MySQL opsional**: impor
   `database/numbers-mysql-bundle.sql.gz` via phpMyAdmin (IMPOR SEKALI v10 =
   skema lengkap + data + tabel `toko`), isi kredensial di `config['mysql']`, lalu `storage` boleh dibiarkan
   `'auto'` (SQLite dipakai lebih dulu). Tanpa menyentuh phpMyAdmin pun tidak apa — stok bisa diatur penuh dari CMS lewat tab **🗄 Database** (v11.6).
4. **Setelah deploy**: buka `https://domainmu/status` — wajib menampilkan
   `✅ SQLite — SEMUA 177.855 nomor`. Bila menampilkan CSV 600, berarti
   `database/numbers.sqlite` tidak ikut (cek kembali `.cpanel.yml`).
5. PWA & SSL: pastikan HTTPS aktif (manifest + SW butuh secure context).
6. Submit `https://domainmu/sitemap.xml` ke Google Search Console.
7. **Panduan super lengkap untuk pemilik** (2 jalur: ZIP sekali-import & Git
   cPanel dari nol + checklist verifikasi + troubleshooting + glosarium):
   **docs/PANDUAN-DEPLOY.md**. ZIP situs siap-upload dibangun dengan
   `python3 scripts/sp_pack_site_zip.py` — isinya persis hasil deploy Git
   plus `BACA-DULU.txt`. Kredensial CMS tidak lagi ikut repo (v11.2.1):
   pemasangan baru lewat `/cms` → form Pemasangan pertama.

**Dev lokal**: `php -S 127.0.0.1:8099 router-dev.php` → langsung 177.855 nomor.
Regenerasi data: `python3 scripts/sp_build_mysql_bundle_v10.py` (bundel impor
MySQL sekali-jalan dari SQLite), `python3 scripts/sp_build_search.py` (chunk instan), `python3
scripts/sp_gen_css_v9.py` (chip warna). Pengujian jalur MySQL: `SP_MYSQL_TEST_DSN=…`
(lihat `docs/mysql-mode.md`).

---

## 🎨 Sistem warna v9.1.0 (satu tema, kontras absolut)

| Token | HEX | Fungsi | Aturan |
|---|---|---|---|
| Page Background | `#04060f` | Latar kosmos | 60% dominan |
| Surface | `rgba(13,19,42,.55)` | Kartu/panel | Konten |
| Heading / Body Text | `#f3efe3` | Semua teks utama | 14,7:1 vs latar |
| Muted | `#aab2c8` | Teks sekunder | 9,5:1 |
| Dim | `#828cab` | Teks tersier | 6,4:1 |
| Gold (brand) | `#e6c268` | Identitas, judul aksen | 9,6:1 |
| Gold Light | `#f6df9e` | Emas cahaya | 12,7:1 |
| CTA Primary | gradien `#f9ecc0→#e6c268→#b8912e` | Tombol utama | teks `#1a1408` 8,8:1 (gelap di atas terang) |
| Success | `#3fd69a` | AVAILABLE | 9,4:1 |
| Warning | `#f0b429` | RESERVED | 9,8:1 |
| Error | `#e2606c` | SOLD | 7,0:1 |
| WhatsApp FAB | `#25D366→#128C7E` | Widget chat | ikon putih ≥ 3,2:1 (non-teks) |
| 31 token kategori | `/warna` | Chip kategori | semua ≥ 4,5:1 |

Hukum kontras absolut: latar gelap → teks terang; latar terang (tombol emas,
swatch) → teks gelap. Dilarang: putih-di-putih, gelap-di-gelap. Semua pasangan
dihitung dengan script (lihat QA) — bukan perkiraan mata.

---

## ✅ QA rilis v9.1.0

- Lint PHP seluruh file (lang, includes, pages, root), `node --check` JS.
- Audit rute penuh: halaman, sort, pencarian, pagination, sitemap semua
  segmen, API, robots — status benar, nihil PHP warning.
- **Kontras WCAG 21 pasangan dihitung script** — semua ≥ 4,5:1 (teks normal)
  atau ≥ 3:1 (non-teks/large); laporan di WORKLOG v9.1.0.
- Sisa referensi tema siang/malam: **0** (grep `data-theme|themeBtn|sp_theme`).
- Sisa duplikat: **0** — satu dataset, satu README, satu WORKLOG, satu folder
  aplikasi (root).
- Screenshot desktop + mobile (beranda, katalog, kontak) diverifikasi visual:
  FAB WhatsApp terlihat di atas bottom-nav, satu tema gelap, nav jelas.
- `/status` hijau: SQLite 177.855 nomor (bukan CSV 600).

---

## 📜 Lisensi & kredit

Kode aplikasi milik **SEMESTA PERDANA** (PT Solusi Digital Manajemen
Internasional, Tasikmalaya). Grup induk [basmallahperdana.com](https://basmallahperdana.com).
Riwayat pengembangan lengkap di [WORKLOG.md](WORKLOG.md).
