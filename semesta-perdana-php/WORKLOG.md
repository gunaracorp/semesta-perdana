# 📜 WORKLOG — SEMESTA PERDANA

Catatan resmi semua upgrade aplikasi. Setiap perubahan wajib mencantumkan **versi baru** di file ini dan menaikkan `app_version` di `config.php` (chip versi tampil di footer situs).

**Pemilik:** PT Solusi Digital Bisnis Manajemen — Tasikmalaya · sejak 2015
**Grup:** basmallahperdana.com groups

---

## Ringkasan Versi

| Versi | Tanggal | Judul Upgrade | Status |
|---|---|---|---|
| v1.0.0 | awal Nov 2026 | Pratinjau statis 824 halaman | ✅ Rilis |
| v2.0.0 | pertengahan Nov 2026 | Aplikasi PHP penuh + katalog real-time | ✅ Rilis |
| v3.0.0 | pertengahan Nov 2026 | Multibahasa 10 bahasa + RTL | ✅ Rilis |
| v3.1.0 | 2026-11-27 | Footer branded premium (kredit & kepemilikan PT) | ✅ Rilis |
| v3.1.1 | 2026-11-27 | Auto-update mingguan (mode FRESH) sukses perdananya | ✅ Operasional |
| **v4.0.0** | **2026-11-27** | **Aurum Motion — animasi ringan berbranding emas + chip versi** | ✅ **Rilis (versi aktif)** |

---

## v4.0.0 — Aurum Motion (2026-11-27) 🔥 VERSI AKTIF

**Tema:** Animasi ringan tapi keren, sepenuhnya berbranding emas. Semua animasi hanya memakai `transform`/`opacity` (GPU-composited) sehingga tetap enteng di HP. Hormat pada `prefers-reduced-motion` (animasi otomatis dimatikan).

**8 animasi baru (CSS):**
1. **Sorot emas menyapu tombol** — kilau cahaya melintas tombol `.btn` saat hover (`.btn-gold` terang, `.btn-ghost` lembut).
2. **Menu bahasa pop-in** — dropdown bahasa muncul dengan fade + slide + micro-bounce.
3. **Header menyala saat scroll** — garis emas halus menyala di bawah header begitu halaman digulir.
4. **Aura emas kartu nomor** — pancaran cahaya emas dari atas kartu saat hover, plus pendaran border.
5. **Kilat salin** — kartu berkedip emas sekali saat nomor berhasil disalin (dipicu JS).
6. **Back-to-top melayang** — tombol naik dengan pendaran emas saat hover.
7. **Stagger otomatis grid** — kartu muncul berurutan bergelombang (delay 55 ms/kartu via custom property `--i`).
8. **Chip versi di footer** — badge `v4.0.0` elegan di baris copyright, sumber kebenaran versi dari `config.php`.

**2 micro-interaksi baru (main.js):** pemicu kilat salin pada kartu + penugasan indeks stagger otomatis ke anak grid (`.grid`, `.cat-grid`, `.adv-grid`, `.mini-grid`, `.hero-stats`).

**Formalisasi versi:** konstanta `app_version` ditambahkan ke `config.php` — sebelumnya aplikasi belum bernomor versi.

**File:** `config.php`, `assets/css/style.css`, `assets/js/main.js`, `includes/layout/footer.php`, `includes/layout/header.php` (cache-bust `?v=3`), `WORKLOG.md` (baru).

---

## v3.1.1 — Auto-Update Mingguan Perdana (2026-11-27)

Siklus pertama workflow GitHub Actions (mode **FRESH**) berjalan sukses penuh (run #4: ✅):
crawl ulang sumber resmi **basmallahperdana.com groups** (177.855 nomor) → finalisasi → kurasi → statistik → auto-commit `b934dc2` ke repo. Data katalog kini menyegarkan diri otomatis tiap minggu tanpa sentuhan tangan.
*(Run #3 bertanda failure — sisa eksekusi workflow versi lama saat push tertolak fast-forward; tidak berdampak pada data.)*

**File:** `.github/workflows/refresh.yml`, `scripts/fresh_*.py`, `semesta-perdana-php/data/*` (regenerasi mingguan).

---

## v3.1.0 — Footer Branded Premium (2026-11-27)

Upgrade footer menjadi display kredit & kepemilikan resmi, tema dark-gold menyatu dengan situs:

- **Baris "Kredit & Mitra"** — 4 kartu kaca berikon emas dengan hover melayang: Hosting oleh **Juragan Website** (juraganwebsite.web.id) · Manajemen oleh **Digiman.id · PT Digital Bisnis Manajemen** (digiman.id) · Desain oleh **PT Top Konsultan Internasional** · Perizinan oleh **Pusat Perizinan** (pusatperizinan.com).
- **Strip kepemilikan** — panel emas ber-ornamen dengan crest perisai "SP": *SITUS RESMI MILIK **PT Solusi Digital Bisnis Manajemen** — Tasikmalaya · sejak 2015*, nama PT memakai animasi kilau emas berkeliling.
- **Baris grup** — tautan bergaris emas ke **basmallahperdana.com groups**.
- **i18n 8 kunci baru × 10 bahasa** (80 terjemahan) — label kredit mengikuti bahasa pengunjung.
- Cache-bust CSS `?v=2`. Push: commit `0bd89eb`.

**File:** `includes/layout/footer.php`, `assets/css/style.css`, `lang/*.php` (10 file), `includes/layout/header.php`.

---

## v3.0.0 — Multibahasa 10 Bahasa + RTL

Dukungan bahasa: **Indonesia, Inggris, Mandarin, Jepang, Korea, Melayu, Arab, Hindi, Spanyol, Thai**.
- Struktur i18n per-file (`lang/<kode>.php`) + fungsi `t()` + switcher bahasa di header.
- `hreflang` alternates + canonical per bahasa untuk SEO internasional.
- Layout **RTL penuh** untuk Arab (penataan cermin via `[dir="rtl"]`).
- Font internasional (Noto Sans SC/JP/KR/Thai/Arabic/Devanagari) dalam font stack.

**File:** `lang/*.php` (10 file), `includes/i18n.php`, `includes/layout/header.php`, `assets/css/style.css`, `assets/js/main.js`.

---

## v2.0.0 — Aplikasi PHP Penuh + Katalog Real-Time

Migrasi dari pratinjau statis ke aplikasi PHP mandiri (tanpa database — data JSON):
- **177.855 nomor cantik** real-time dari sumber resmi grup basmallahperdana.com.
- Router bersih (`/katalog`, `/kategori/*`, `/nomor/*`, `/operator/*`, halaman statis, `sitemap.xml`, `robots.txt`).
- Pencarian instan + filter (operator, kategori: kembar, pasangan, berurutan, ekor 88, tahun) + paginasi.
- Halaman detail nomor dengan pola harga, tombol **WhatsApp checkout** langsung ke admin.
- JSON-LD Organization + breadcrumb; favicon SVG; starfield canvas dengan meteor emas.
- Responsif penuh (desktop → tablet → HP) + tombol back-to-top.

**File:** seluruh struktur `semesta-perdana-php/` (router, halaman, data, aset).

---

## v1.0.0 — Pratinjau Statis Perdana

Rilis perdana: pratinjau statis **824 halaman HTML** hasil render penuh situs (semua halaman katalog/kategori/detail dengan navigasi dan tema semesta dark-gold). Fondasi desain: Marcellus + Plus Jakarta Sans, palet emas `#d9b45b`/`#f3d98b` di atas biru gelap `#060a18`.

**File:** `semesta-perdana/` (pratinjau), `scripts/preview/render.mjs`.

---

### Konvensi Penomoran Versi

- **Mayor (x.0.0)** — perubahan besar/fitur baru menyeluruh (mis. sistem animasi, migrasi platform).
- **Minor (4.x.0)** — fitur baru terlokalisasi (mis. footer baru, modul bahasa).
- **Patch (4.0.x)** — perbaikan bug/perawatan kecil.
- Wajib: naikkan `'app_version'` di `config.php`, tambah baris di tabel Ringkasan Versi, dan tulis seksi detail di atasnya.
