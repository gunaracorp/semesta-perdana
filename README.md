<div align="center">

<img src=".github/assets/banner.svg" alt="SEMESTA PERDANA — Dunia Nomor Cantik dalam Satu Semesta" width="100%" />

# ✨ SEMESTA PERDANA

**Dunia Nomor Cantik dalam Satu Semesta** — marketplace nomor premium Indonesia
yang dibangun dari **data nyata 177.855 nomor**, bukan tempelan.

[![Database](https://img.shields.io/endpoint?url=https%3A%2F%2Fraw.githubusercontent.com%2Fgunaracorp%2Fsemesta-perdana%2Fmain%2F.github%2Fassets%2Fstats.json&style=for-the-badge)](.github/assets/stats.json)
[![Auto-Update](https://img.shields.io/github/actions/workflow/status/gunaracorp/semesta-perdana/update-dataset.yml?branch=main&label=auto-update&style=for-the-badge)](.github/workflows/update-dataset.yml)
[![Terakhir commit](https://img.shields.io/github/last-commit/gunaracorp/semesta-perdana/main?style=for-the-badge&label=update)](https://github.com/gunaracorp/semesta-perdana/commits/main)

![Ukuran repo](https://img.shields.io/github/repo-size/gunaracorp/semesta-perdana?style=flat-square&color=B8860B)
![File ter-track](https://img.shields.io/badge/file-1.807%2B-0d1117?style=flat-square&color=B8860B)
![PHP](https://img.shields.io/badge/PHP-%E2%89%A57.4-777bb4?style=flat-square&logo=php&logoColor=white)
![Python](https://img.shields.io/badge/Python-3.12-3776ab?style=flat-square&logo=python&logoColor=white)
![Bahasa situs](https://img.shields.io/badge/bahasa-10-E8B23A?style=flat-square)
![Halaman pratinjau](https://img.shields.io/badge/pratinjau-824%20halaman-E8B23A?style=flat-square)

<br/>

<a href="#-database-nyata"><img height="170" src="https://github-readme-stats.vercel.app/api?username=gunaracorp&show_icons=true&theme=radical&hide_border=true&bg_color=0d1117&title_color=f3d98b&icon_color=d9b45b&text_color=c9c9c9" alt="stats"/></a>
<a href="#-database-nyata"><img height="170" src="https://streak-stats.demolab.com?user=gunaracorp&theme=radical&hide_border=true&background=0D1117&ring=d9b45b&fire=f3d98b&currStreakLabel=f3d98b" alt="streak"/></a>
<a href="#-peta-repository"><img height="170" src="https://github-readme-stats.vercel.app/api/top-langs/?username=gunaracorp&layout=compact&theme=radical&hide_border=true&bg_color=0d1117&title_color=f3d98b&text_color=c9c9c9" alt="langs"/></a>

</div>

---

## 🌟 Apa yang Ada di Sini

| | |
|:---|:---|
| 🚀 **Rilis bisnis nyata (v6.5.0)** | Tanpa jejak demo; rekening resmi RAHMADINI (persis induk basmallahperdana.com) tampil di /cara-pembelian & /kontak + panduan anti-fraud; modul marketplace TikTok Shop/Shopee/Tokopedia/Lazada siap aktif (isi `url` di config); SEO full-engine v6.5 — hreflang self-referencing, JSON-LD diperkaya NPWP & grup, verifikasi Google/Bing/Yandex siap tempel, robots per-bot, sitemap hreflang |
| 🏪 **Situs marketplace lengkap** | PHP murni (tanpa framework berat), 13 halaman, 10 bahasa (ID/EN/ZH/JA/KO/MS/AR/HI/ES/TH), URL cantik, SEO-ready (JSON-LD, sitemap, hreflang), jalan di shared hosting cPanel biasa |
| 🗃️ **Database nomor raksasa** | **177.855 nomor** hasil pengumpulan data katalog publik — CSV, JSON, dan dump MySQL siap impor |
| 🗄️ **Mode MySQL penuh (v5.1.0)** | `storage: 'mysql'` di config → **seluruh 177.855 nomor live** dari database (pola praterkomputasi saat impor, katalog ber-cache, sitemap 9 chunk); gagal koneksi → fallback CSV otomatis. Panduan: `docs/panduan-deploy-cpanel-v6` (DOCX+PDF) |
| 🧠 **Mesin deteksi pola** | 9 pola khusus terdeteksi otomatis dari **angka asli** (tidak pernah diubah): kembar, pasangan, berurutan, AA BB, AB BA, ekor-88, ekor-00, tahun, simetris |
| 💎 **Kurasi premium** | 600 nomor terbaik (Rp 150rb–10jt) aktif di situs — subset ringan yang tetap nyata dan cepat |
| 🤖 **Auto-update mingguan** | GitHub Actions scrape ulang sumber tiap Senin 09.00 WIB, refresh CSV + SQL + badge + grafik README **otomatis** |
| 👁️ **Pratinjau offline** | 824 halaman statis hasil render PHP asli — buka tanpa install apa pun |
| 🐍 **Kontribusi hidup** | Animasi snake contribution graph yang ikut segar tiap minggu |

---

## 📊 Database Nyata

> Semua angka di bawah **dihitung ulang otomatis dari CSV** oleh
> [`scripts/readme_stats.py`](scripts/readme_stats.py) setiap minggu — bukan tulisan tangan.

### 🛰️ Distribusi Operator — 177.855 nomor

| Operator | Nomor | Porsi | | Operator | Nomor | Porsi |
|---|---:|---:|---|---|---:|---:|
| **TELKOMSEL** | 138.351 | 77,8% | | **AXIS** | 8.631 | 4,9% |
| **XL** | 16.702 | 9,4% | | **TRI** | 1.634 | 0,9% |
| **INDOSAT** | 11.124 | 6,3% | | **SMARTFREN** | 1.413 | 0,8% |

<div align="center"><img src=".github/assets/chart-operator.svg" alt="Grafik distribusi operator" width="680" /></div>

### 🔣 Pola Khusus — 168.586 nomor berkurasi (94,8% dari seluruh database!)

| Pola | Arti | Jumlah | Porsi |
|---|---|---:|---:|
| 🥇 Kembar | digit beruntun ×2+ (`0812 55**55**`) | 97.215 | 57,7% |
| 🥈 Tahun | berakhiran 1950–2035 (`…20**24**`) | 20.786 | 12,3% |
| 🥉 Pasangan | blok kembar `ABCD ABCD` | 19.201 | 11,4% |
| AA BB | pasangan kembar `0852 **55 44**` | 11.328 | 6,7% |
| Berurutan | naik/turun `1234` / `4321` | 5.751 | 3,4% |
| Ekor 88 | penutup keberuntungan `×88` | 5.398 | 3,2% |
| Ekor 00 | penutup `×00` | 4.998 | 3,0% |
| AB BA | simetri terbalik `AB BA` | 3.741 | 2,2% |
| Simetris | palindrom 6-digit | 168 | 0,1% |

<div align="center"><img src=".github/assets/chart-pola.svg" alt="Grafik distribusi pola" width="680" /></div>

### 💰 Sisi Harga (harga sumber, terverifikasi)

| Metrik | Seluruh database | Subset premium (600) |
|---|---:|---:|
| Median | Rp 500.000 | **Rp 5.001.000** |
| Tertinggi | Rp 10.000.000 | **Rp 10.000.000** |
| Terendah (premium) | — | Rp 150.000 |
| **Nilai total inventaris** | — | **Rp 2.961.567.000** |

<details>
<summary><b>🔬 Bagaimana pola dideteksi? (teknis)</b></summary>

Mesin pola di [`includes/helpers.php`](semesta-perdana-php/includes/helpers.php) menganalisis
digit **asli tanpa mengubah nomor**: run maksimum digit kembar, pencocokan blok kembar 2–4 digit
di akhir (pasangan), pola AA BB / AB AB / AB BA pada 4 digit terakhir, deret naik-turun 4 digit
di 8 digit terakhir, akhiran tahun 1950–2035, ekor 88/00, dan palindrom 6 digit. Prioritas
primary: `pasangan > abab > aabb > abba > berurutan > tahun > ekor > simetris > kembar`.
Implementasi Python identik di [`scripts/bp_finalize.py`](scripts/bp_finalize.py) — hasil di
CSV 100% konsisten dengan yang tampil di situs.
</details>

---

## ⚙️ Pipeline Data — dari Web ke Situs, Sepenuhnya Otomatis

```mermaid
flowchart LR
    subgraph sumber["🌐 Sumber"]
        A["basmallahperdana.com<br/>katalog publik"]
    end
    subgraph ekstraksi["⛏️ Ekstraksi (etis)"]
        B["bp_scraper.py<br/>rate-limit sopan +<br/>checkpoint resume"]
    end
    subgraph olah["🧠 Pengolahan"]
        C["bp_finalize.py<br/>dedupe • validasi •<br/>mesin pola 9 jenis"]
        D["sp_build_premium.py<br/>kurasi subset premium"]
    end
    subgraph hasil["📦 Hasil"]
        E["basmallah-numbers-full.csv<br/>177.855 nomor"]
        F["basmallah-numbers-kurasi-pattern.csv<br/>168.586 nomor berpola"]
        G["database-numbers.sql<br/>dump MySQL siap impor"]
        H["data/numbers.csv<br/>600 premium aktif situs"]
    end
    subgraph keluar["🚀 Distribusi"]
        I["Situs PHP<br/>13 halaman · 10 bahasa"]
        J["Pratinjau statis<br/>824 halaman"]
        K["README + badge<br/>+ grafik otomatis"]
    end
    A --> B --> C
    C --> E & F
    C -->|listings-full.json| D --> H
    C -->|bp_deliver.py| G
    E & F & G & H --> I
    I --> J
    F & H --> K
```

<details>
<summary><b>🗃️ Skema MySQL mode penuh (klik untuk buka)</b></summary>

Tabel `numbers` (lihat [`semesta-perdana-php/database/schema.sql`](semesta-perdana-php/database/schema.sql)):
`id` BIGINT PK · `nomor` VARCHAR(15) UNIQUE · `operator` VARCHAR(20) · `harga` INT ·
`status` ENUM(AVAILABLE/SOLD/HIDDEN) · `pola` VARCHAR(20) · `cats` VARCHAR(120) ·
`umur_hari` TINYINT · `updated_at` TIMESTAMP.

Impor via phpMyAdmin: **Import → `schema.sql` → `numbers-full-177855.sql`** (batch 1.000
baris per INSERT, satu transaksi). Untuk refresh mingguan, versi terbaru selalu tersedia di
`semesta-perdana-php/database/numbers-full-latest.sql` (dibuat otomatis oleh workflow).
</details>

---

## 🚀 Mulai dalam 60 Detik

### A. Upload ke hosting (produksi)

```bash
# 1. Unduh paket siap-upload dari repo ini
semesta-perdana-upload.zip
# 2. cPanel → File Manager → public_html → Upload → Extract
# 3. Selesai — PHP 7.4+, tanpa database wajib, tanpa composer
```

Lalu edit satu file — [`semesta-perdana-php/config.php`](semesta-perdana-php/config.php):

```php
'wa_admin'       => '62…',                       // ← WhatsApp asli (WAJIB)
'canonical_base' => 'https://domain-kamu.com',   // ← domain final
'demo'           => false,                       // ← hanya setelah stok resmi terhubung
```

### B. Lihat pratinjau offline (tanpa install apa pun)

```bash
git clone https://github.com/gunaracorp/semesta-perdana.git
# buka preview-semesta-perdana/index.html di browser — 824 halaman bisa diklik
```

### C. Mode database penuh 177.855 nomor (MySQL)

```bash
# phpMyAdmin → Import → schema.sql → numbers-full-177855.sql
# lalu arahkan sp_load_numbers() di includes/helpers.php ke PDO
```

---

## 🗂️ Peta Repository

```
semesta-perdana/
├── 🏪 semesta-perdana-php/        # SITUS siap-upload (PHP 7.4+)
│   ├── index.php                  # front controller + router 13 halaman
│   ├── config.php                 # satu-satunya file yang perlu diedit
│   ├── assets/                    # CSS + JS (dark-gold premium theme)
│   ├── lang/                      # 10 file bahasa (id,en,zh,ja,ko,ms,ar,hi,es,th)
│   ├── pages/                     # home, katalog, nomor, kategori, operator, artikel…
│   ├── data/numbers.csv           # inventaris aktif: 600 premium
│   └── database/                  # schema.sql + dump penuh 177.855 nomor
├── 🗃️ basmallah-scraper/          # seluruh data mentah + hasil
│   ├── basmallah-numbers-full.csv # 177.855 baris, 10 kolom
│   ├── basmallah-numbers-kurasi-pattern.csv  # 168.586 baris berpola
│   ├── listings-full.json         # JSON penuh (51 MB)
│   ├── raw_pages/                 # 28 snapshot halaman (checkpoint)
│   ├── database-numbers.sql       # SQL dump siap impor
│   └── laporan-scraping.md        # laporan metodologi & verifikasi
├── 👁️ preview-semesta-perdana/    # pratinjau statis 824 halaman + screenshots/
├── 🧪 scripts/                    # scraper, finalizer, kurasi, statistik README
│   └── preview/render.mjs         # renderer PHP→HTML (PHP 8.2 via WebAssembly!)
├── 📦 semesta-perdana-upload.zip  # paket siap-upload hosting
└── 🤖 .github/workflows/          # auto-update mingguan + snake
```

---

## 🤖 Auto-Update Mingguan

**Tidak perlu sentuh apa pun.** Tiap **Senin 09.00 WIB** ([`update-dataset.yml`](.github/workflows/update-dataset.yml)):

1. ⛏️ Scrape ulang katalog publik (etis: delay sopan antar-request + jitter, hanya halaman publik, resume via checkpoint kalau terputus)
2. 🧠 Dedupe + validasi + re-analisis pola → CSV/JSON/SQL baru
3. 💎 Subset premium 600 nomor baru → data situs
4. 📊 Hitung ulang statistik → badge `database` + grafik README ikut berganti
5. 📦 Commit otomatis `[skip ci]` — sejarah dataset terdokumentasi rapi
6. 🐍 Snake contribution ikut segar

**Pemicu manual:** tab **Actions → Auto-Update Dataset → Run workflow**.
Status: badge `auto-update` di atas. Jika situs sumber berubah/blokir, job tetap hijau
(`continue-on-error`) dan dataset lama tetap utuh — tidak pernah ada commit rusak.

<div align="center">
<img src="https://raw.githubusercontent.com/gunaracorp/semesta-perdana/output/github-contribution-grid-snake.svg" alt="snake contribution" width="100%" />
</div>

---

## ⚖️ Etika & Batasan (penting)

- **Sumber:** snapshot katalog **publik** basmallahperdana.com — hanya halaman pencarian
  yang bisa diakses siapa pun; tanpa login, tanpa bypass proteksi apa pun.
- **Sopan:** delay antar-request + jitter, User-Agent browser normal, `robots.txt` sumber
  tidak melarang. **Stok & harga situs sumber bergerak harian** — anggap dataset ini
  inventaris awal/pembanding, bukan garansi stok.
- **Angka asli:** nomor tidak pernah diubah/di-rekayasa; pola hanya dideteksi, tidak diciptakan.
- **Mode demo jujur:** banner demo situs menyala sampai sumber inventaris resmi terhubung.

<div align="center">

**Dibuat dengan 🔥 oleh [gunaracorp](https://github.com/gunaracorp) — 27 November 2026**
*dataset 177.855 nomor · 6 operator · 9 pola · 10 bahasa · 1 semesta*

<img src=".github/assets/footer.svg" alt="footer" width="80%" />

</div>

