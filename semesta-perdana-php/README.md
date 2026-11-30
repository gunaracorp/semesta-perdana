# SEMESTA PERDANA — v8.1.1 👑💬

**Dunia Nomor Cantik dalam Satu Semesta.**
Marketplace nomor cantik premium Indonesia — PHP murni, tanpa database wajib,
tanpa Composer, tanpa build step. Upload ke shared hosting Indonesia dan
langsung jalan.

> Status: **produksi v8.5.0** — 10 bahasa penuh (692 kunci/bahasa, paritas
> terverifikasi otomatis), **177.855 nomor via MySQL** (pencarian instan 89 chunk,
> sitemap 9 chunk × 20rb) dengan fallback CSV 600 anti-crash, PWA + service worker
> network-first + offline shell, widget WhatsApp live chat,
> skor kecantikan numerik, e-sertifikat, dan 12 animasi CSS-first.
> QA rilis: lint 66/66, 70+ rute hijau, i18n NIHIL gap, JSON-LD valid,
> XSS aman, sitemap XML valid.

---

## ⚡ Ringkasan

| | |
|---|---|
| Stack | PHP 7.4+ murni (tanpa framework), CSS & JS vanilla, PWA |
| Data | **MySQL mode: 177.855 nomor** (`database/numbers-mysql-full.sql` — dataset induk basmallahperdana.com, pola praterkomputasi) + fallback CSV 600 premium anti-crash + `data/checkout-dummy.php` |
| Bahasa | 10: Indonesia, Inggris, 中文, 日本語, 한국어, Melayu, العربية (RTL), हिन्दी, Español, ไทย |
| Halaman | 21 rute halaman + sitemap berchunk + API mini |
| SEO | JSON-LD (Organization, WebSite+SearchAction, ItemList, Product, FAQ, Breadcrumb), OG/Twitter card per halaman, hreflang × 10, image sitemap, canonical, noindex presisi |
| Keamanan | Output escaping menyeluruh (`e()`), rate-limit per-IP, admin panel berkunci + logout, analitik tanpa IP/kuki |
| Animasi | 12 grup CSS-first, semua hormat `prefers-reduced-motion` |

---

## ✨ Fitur lengkap

### Katalog & pencarian
- **177.855 nomor dari MySQL** (dataset induk basmallahperdana.com; Telkomsel, XL, AXIS, Indosat, TRI, Smartfren) — pola praterkomputasi saat impor + **KODE TOKO tersimpan di kolom `kode_toko`** (28 kode reseller induk, terindeks, chip 🏪 di katalog/detail/instan); fallback CSV 600 premium bila DB gagal (situs tak pernah patah). SOP: `docs/mysql-mode.md` + `PANDUAN-DEPLOY-v8.5.0.md`; upgrade DB lama v5: `database/upgrade-v5-ke-v85.sql`.
- **Pencarian instan 177.855 nomor client-side** — 89 chunk lazy-load + kode toko per baris, pola wildcard `*8888*`, `0812*`, `*1212*`, `*88` tanpa round-trip server.
- **Pattern Builder visual** — 4 slot digit + penempatan awalan/tengah/ekoran, query wildcard dibangun live.
- **Filter & sort lengkap** — operator, kategori pola, rentang harga, status; sort `Paling Cantik` (skor), harga, terbaru.
- **Halaman kategori & operator** dengan meta SEO sendiri (judul, deskripsi, intro panjang).

### 💬 Widget WhatsApp Live Chat (v8.1.0)
- FAB melayang kanan-bawah (gradien hijau WhatsApp, ring pulse, badge unread) → panel chat:
  header admin "Online — balasan < 5 menit", gelembung sapaan + jam,
  **5 chip pertanyaan cepat** (harga / budget / cicilan & tawar / korporat / hadiah),
  input bebas + indikator mengetik 3 titik → membuka `wa.me` admin dengan pesan prefilled.
- **Konteks otomatis**: dibuka dari halaman nomor → pesan WA menyertakan
  *"Nomor yang saya lihat: 0812-5465-46 — URL halaman"*; admin langsung tahu nomor mana yang dilihat customer.
- Posisi bebas konflik (badge live & toast checkout di kiri; RTL mirror ke kiri), i18n 16 kunci × 10 bahasa.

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
- Manifest + **service worker v8.2.0** (`sw.js`): halaman **network-first** (deploy baru langsung tampil — tak ada lagi fitur "tidak jalan" karena cache basi), aset berversi stale-while-revalidate, `offline.html` berbranding, cache lama dihapus otomatis.
- Tema **gelap/terang** + 10 bahasa (menu selector), pengaturan tersimpan.
- Bottom-nav mobile (tap target ≥44px), back-to-top, breadcrumb, RTL penuh untuk العربية.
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
10. Transisi tema gelap/terang halus.
11. Hover kartu nomor (angkat + glow emas).
12. Back-to-top fade/slide.

---

## 🏗️ Arsitektur

```
semesta-perdana-php/
├── index.php              # router produksi (regex → page), rate-limit, SEO global
├── config.php             # satu sumber konfigurasi (site, WA admin, versi, dsb)
├── includes/
│   ├── helpers.php        # e(), t(), url(), fmt, skor cantik, numerologi,
│   │                      # rate-limit, analitik anonim, sitemap meta…
│   ├── layout/header.php  # <head> SEO+OG+hreflang+JSON-LD, nav, theme/lang switch
│   └── layout/footer.php  # footer, bottom-nav, widget WA chat, script tags
├── pages/                 # 21 halaman (home, katalog, nomor, peruntukan,
│   │                      # sertifikat, kontak, FAQ, artikel, versi, legal…)
│   ├── sitemap.php        # sitemap index + segmen + chunk nomor 20 rb URL
│   └── api-live.php       # JSON pengunjung online (dipakai ticker)
├── assets/
│   ├── css/style.css      # satu file — tema, komponen, 12 grup animasi, print
│   ├── js/main.js         # satu file — PWA UI, pencarian instan, widget chat,
│   │                      # count-up, tilt, ticker refresh, favorit, dsb.
│   ├── og/                # 600 kartu OG 1200×630 (image sitemap)
│   └── icons/ …           # PWA icons, favicon
├── data/
│   ├── numbers.csv        # dataset nomor (id,nomor,harga,status,umur_hari)
│   ├── checkout-dummy.php # 100 pesanan untuk ticker/bukti sosial
│   ├── artikel/ …         # artikel & meta
│   └── tmp/               # rate-limit bucket & analitik anonim (runtime)
├── lang/                  # 10 file bahasa — 692 kunci per bahasa, paritas diaudit
├── sw.js + manifest.json  # PWA
├── router-dev.php         # server dev PHP built-in (routing identik produksi)
└── docs/                  # dokumentasi teknis lengkap per era
```

**Alur permintaan**: `index.php` mencocokkan path dengan tabel regex →
`sp_rate_limit('page', 240/60dtk per-IP)` → header SEO global → page render →
footer (widget chat + JS v=25). Sitemap berchunk streaming agar dataset
177 ribu URL tetap aman memori.

**Tanpa build step**: CSS/JS di-edit langsung, cache-busting via query versi
(`style.css?v=16`, `main.js?v=25`).

---

## 🌍 Internasionalisasi

- Semua teks via `t('grup.kunci')` — tidak ada string UI hard-coded.
- **Paritas diaudit otomatis**: 10 file bahasa identik (692 kunci), semua
  399 kunci statis yang dipakai kode tersedia di 10 bahasa (auditor
  flatten JSON lintas-bahasa — nol false positive).
- RTL penuh untuk العربية (`html[dir=rtl]` di seluruh komponen, termasuk widget chat).
- hreflang × 10 + x-default di sitemap dan `<head>`.

---

## 🔒 Keamanan & privasi

- **Escaping menyeluruh** — semua output dinamis lewat `e()`; audit refleksi
  XSS (query & atribut) nihil.
- **Rate limit per-IP** (240 halaman/menit) dengan halaman 429 rapi.
- **Analitik self-host tanpa IP & tanpa kuki** — hit anonim agregat.
- **Admin panel** berkunci (kunci di `config.php`), sesi + logout.
- `robots.txt` menutup `includes/`, `lang/`, `data/`, `pages/`, `admin`.
- Sitemap tidak dikenal → **404 bersih sebelum output** (tidak ada XML rusak).

---

## 🚀 Deploy (cPanel / shared hosting)

1. Upload `semesta-perdana-php/` (atau zip dari [releases](https://github.com/gunaracorp/semesta-perdana/releases)) ke `public_html/`.
2. PHP 7.4+ (tuntas di 8.x). Ekstensi wajib: `json`, `mbstring`. **Tanpa DB.**
3. Edit `config.php`: nama situs, `wa_admin` (nomor WhatsApp admin), domain
   kanonik, kunci admin panel, jumlah cicilan bila perlu.
4. Data: ganti `data/numbers.csv` dengan dataset Anda (header sama:
   `id,nomor,harga,status,umur_hari`). Kartu OG dibuat sekali via skrip `docs/`.
5. PWA & SSL: pastikan HTTPS aktif (manifest + SW butuh secure context).
6. Submit `https://domainmu/sitemap.xml` ke Google Search Console.

**Dev lokal + uji DB penuh tanpa MySQL**: `php -S 127.0.0.1:8099 router-dev.php`; untuk memainkan seluruh 177.855 nomor: `python3 scripts/sp_build_sqlite.py` lalu `SP_MYSQL_TEST_DSN=sqlite:$PWD/database/test-mysql-schema.sqlite php -d memory_limit=1024M -S 127.0.0.1:8099 router-dev.php` (lihat `docs/mysql-mode.md`).

---

## ✅ QA rilis v8.1.1

- Lint PHP 66/66 file, `node --check` JS.
- Audit rute: 70+ URL × status benar (200 / 404 presisi) — halaman, sort,
  pencarian, pagination, 9 bahasa × 3 rute, sitemap semua segmen, API, robots.
- I18n: paritas penuh 10 bahasa (auditor `scripts/i18n_parity.py`), nihil kunci hilang.
- JSON-LD valid di beranda, katalog, peruntukan, FAQ, nomor (Python json.loads).
- Sitemap XML valid semua segmen; segmen/chunk tak dikenal → 404 bersih.
- XSS refleksi: aman (teks & atribut).
- Browser headless: widget chat buka/kirim + konteks nomor otomatis terverifikasi,
  count-up beranda teranimasi, ticker hidup, tema & bahasa berfungsi.
- Bugfix rilis ini: 3 (lihat [WORKLOG.md](WORKLOG.md) v8.1.1).

---

## 📜 Lisensi & kredit

Kode aplikasi milik **SEMESTA PERDANA**. Dibangun bersama agen z.ai —
riwayat 99+ hari pengembangan terdokumentasi di [WORKLOG.md](WORKLOG.md)
(dari MVP v1 hingga Super App v8.1.1).
