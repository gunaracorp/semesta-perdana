# SEMESTA PERDANA — v15.0.0 📦 KARYAWAN STOK

<p align="center">
  <img src="assets/readme/banner.svg" alt="SEMESTA PERDANA — banner beranimasi" width="100%"/>
</p>

**Dunia Nomor Cantik dalam Satu Semesta.**
Marketplace nomor cantik premium Indonesia — PHP murni tanpa framework, tanpa
Composer, tanpa build step. Upload ke shared hosting Indonesia dan langsung
jalan. Sejak v14, situs ini punya **⌘ NEXUS COMMAND**: pusat komando pemilik
dengan dashboard owner futuristik & fungsional, papan skor karyawan, nametag
elektronik pintar, dan mesin otomasi WhatsApp — semuanya murni PHP + SVG
animasi, tanpa layanan berbayar.

<p align="center">
  <a href="#-nexus-command--v1400"><img alt="dashboard" src="https://img.shields.io/badge/Dashboard-NEXUS%20COMMAND-8b5cf6?style=for-the-badge"/></a>
  <a href="https://github.com/gunaracorp/semesta-perdana/actions/workflows/deploy.yml"><img alt="CI" src="https://img.shields.io/github/actions/workflow/status/gunaracorp/semesta-perdana/deploy.yml?branch=main&style=for-the-badge&label=CI"/></a>
  <img alt="PHP" src="https://img.shields.io/badge/PHP-8.3-777bb4?style=for-the-badge&logo=php&logoColor=white"/>
  <img alt="dataset" src="https://img.shields.io/badge/Dataset-177.855%20nomor-22d3ee?style=for-the-badge"/>
  <img alt="bahasa" src="https://img.shields.io/badge/Bahasa-10%20(1%20RTL)-fbbf24?style=for-the-badge"/>
  <img alt="QA" src="https://img.shields.io/badge/QA-87%2B67%20PASS%2F0%20FAIL-34d399?style=for-the-badge"/>
</p>

<p align="center">
  <img src="assets/readme/nexus-preview.svg" alt="Pratinjau animasi dashboard NEXUS COMMAND" width="100%"/>
</p>

> **Status: produksi v15.0.0 "KARYAWAN STOK"** — permintaan pemilik
> *"push dan update readme — buat 2 tutorial: 1 untuk karyawan yang updates
> stok, 2 buat owner"* — terpenuhi dengan fitur baru **/karyawan-stok**
> (karyawan memperbarui stok dari HP ber-token, nomor TERJUAL otomatis masuk
> pembukuan dengan markup, tiap aksi terlihat di garis waktu pemilik),
> **2 panduan resmi** di README ini (Karyawan + Owner), dan QA tiga lapis
> (87 + 67 asersi, 0 gagal).

---

## Isi

1. [KARYAWAN STOK — v15.0.0 + 2 panduan resmi](#karyawan-stok--v1500--2-panduan-resmi)
2. [NEXUS COMMAND — v14.0.0](#nexus-command--v1400)
3. [Ringkasan](#ringkasan)
4. [Fitur lengkap](#fitur-lengkap)
5. [Arsitektur](#arsitektur)
6. [Deploy](#deploy)
7. [Keamanan](#keamanan)
8. [QA](#qa--tiga-lapis-semua-terukur)
9. [Design system](#design-system)
10. [Struktur repo](#struktur-repo)
11. [Riwayat versi](#riwayat-versi)

---

## 📦 KARYAWAN STOK — v15.0.0 + 2 panduan resmi

Permintaan pemilik: **2 tutorial — 1 untuk karyawan yang update stok, 2 untuk
owner**. Audit menemukan kemampuan update stok untuk karyawan **belum ada** —
maka fiturnya dibangun dulu (tutorial tanpa fitur = bohong), lalu kedua
panduan ditulis resmi di bawah dan versi lengkapnya tersimpan di repo.

**Fitur `/karyawan-stok`** (ber-token 32 hex, token sama dengan nametag — satu
tautan untuk dua peran): karyawan membuka tautan pribadi di HP → cari nomor →
satu klik menandai **TERSEDIA / BOOKING / TERJUAL**. Menulis lewat **mesin stok
yang sama dengan CMS** (dual-store transaksional SQLite+MySQL); nomor TERJUAL
**otomatis masuk pembukuan** dengan harga hasil markup — terverifikasi:
aksi karyawan menghasilkan transaksi `PENJUALAN Rp 5.752.000` dari harga sumber
`Rp 5.001.000`. Setiap aksi tercatat di audit → **tampil di garis waktu**
dashboard pemilik. Pengaman: whitelist status (HIDDEN tidak diekspos), nomor
9–13 digit, POST-only, rate-limit 60/jam, token bisa dicabut kapan pun (🔄).
Panduan versi PDF: *Panduan Karyawan — Update Stok* & *Panduan Owner v15*
(dikirim bersama paket rilis).

### 📦 Tutorial 1 — untuk KARYAWAN (update stok)

**Panduan super lengkap:** [docs/PANDUAN-KARYAWAN-STOK.md](docs/PANDUAN-KARYAWAN-STOK.md)
· versi cetak: PDF *Panduan Karyawan* (7 halaman, siap dibagikan ke tim).

1. **Minta tautanmu** — pemilik membuka CMS › Absensi › Karyawan → tekan 🏷 di
   barismu → tautan seperti `https://situs/karyawan-stok?t=abcd1234…` dikirim ke
   WhatsApp-mu. **Simpan** (Chrome → ⋮ → *Tambahkan ke Layar Utama*).
2. **Buka tautan** — kartu identitasmu di atas, kotak **🔍 Cari nomor** di tengah.
3. **Cari nomor** — ketik sebagian angka (mis. `8123456`) → **Cari** (maks. 25 hasil;
   bisa difilter status).
4. **Baca kartu nomor** — angka besar + kategori + harga + status sekarang
   (🟢 tersedia · 🟡 booking · 🔴 terjual).
5. **Tekan status yang benar** — `TERSEDIA` siap dijual · `BOOKING` ditahan untuk
   calon pembeli · `TERJUAL` sudah dibayar lunas.
6. **Konfirmasi** — pesan hijau "Tersimpan. Nomor … → Terjual ✓ — otomatis masuk
   pembukuan." + laporan store (SQLite OK · MySQL OK). Pesan merah = coba lagi,
   tetap merah → screenshot ke pemilik.
7. **Cek ulang** — cari nomornya lagi: status baru harus terbaca.
8. **Cek Riwayat Aksiku** — 8 aksi terakhirmu tercatat dengan jam.

**3 aturan emas:** TERJUAL hanya setelah uang diterima · satu nomor satu status
(perubahan terakhir menang) · jangan bagikan tautanmu. Salah tekan? Tandai ulang
dengan status benar dan kabari pemilik — semua tercatat, tidak ada drama.

### 👑 Tutorial 2 — untuk OWNER (kelola semesta)

**Panduan super lengkap:** PDF *Panduan Owner v15* (16 halaman, hulu ke hilir)
+ `docs/PANDUAN-DEPLOY.md` (teknis) + `docs/PANDUAN-KARYAWAN-STOK.md` (yang
dibagikan ke tim).

1. **Harian — dashboard NEXUS** (`/cms/dashboard`): chip status mesin, 6 KPI,
   radar 30 hari, donat target (Target Bulanan kini diatur dari **CMS ›
   Pengaturan**), skor kesehatan, tim hari ini, garis waktu — termasuk aksi
   stok karyawan.
2. **Tim — buat karyawan** (`CMS › Absensi › Karyawan`): isi nama/jabatan/WA →
   ID Pegawai otomatis (K001…) → tekan 🏷 kirim tautan (nametag + stok) via WA;
   🔄 untuk mencabut akses lama.
3. **Stok** (`CMS › Stok` / `CMS › Database`): bulk import, set massal, ekspor
   CSV — dan kini **delegasi harian ke karyawan** lewat `/karyawan-stok` dengan
   jejak audit.
4. **Keuangan** (`CMS › Keuangan`): penjualan dari stok otomatis (markup dari
   pengaturan); input manual untuk biaya & penjualan luar etalase; laporan
   harian/bulanan + CSV.
5. **Otomasi WhatsApp** (`CMS › Otomasi`): gateway (Fonnte/Wablas/CallMeBot/
   Webhook/Mode UJI), Sentinel Pagi, rekap bulanan anti-dobel.
6. **Pemeliharaan**: backup mingguan (`scripts/sp_backup_weekly.sh` via cron),
   update 2 jalur (ZIP / Git cPanel *Update from Remote*), kesehatan di
   `/status`, riwayat di `/riwayat-versi`.

## NEXUS COMMAND — v14.0.0

Satu mesin baru — `includes/sp_nexus.php` — menjadi otak di balik semua kartu
dashboard: analitik PHP murni (tanpa layanan luar), agregasi dialek-netral
(SQLite **dan** MySQL), kegagalan store = kartu jujur kosong, dan **3 renderer
SVG beranimasi SMIL** (grafik garis "menggambar diri" dengan tooltip per titik,
donat progres, bar tumbuh). Warna grafik mengikuti **aksen brand** yang bisa
diganti pemilik dari CMS (`currentColor`) — ganti warna situs, seluruh grafik
ikut berganti tanpa sentuh kode.

**Dan sejak v15, karyawan bisa bekerja makin mandiri:** satu tautan pribadi
(token yang sama dengan nametag) membuka halaman stok — cari nomor, tandai
TERSEDIA / BOOKING / TERJUAL, pembukuan ikut otomatis.

### 🧑‍💼 Untuk OWNER — dashboard `/cms/dashboard` dibangun ulang total

| Kartu | Isi |
|---|---|
| 🚀 Hero Pusat Komando | Salam sesuai waktu + tanggal Indonesia + chip status langsung (sumber data, stok, booking, log error, gateway WA) |
| 💳 6 KPI hitung-naik | Penjualan hari ini · bulan ini ±delta% vs bulan lalu · laba bersih · unit · hari terbaik · streak penjualan 🔥 |
| 📈 Radar Penjualan 30 Hari | Grafik area animasi + tooltip harian + ringkasan 7 hari |
| 🎯 Target & Prediksi | Donat target bulan berjalan (`nexus.target_bulanan`; `0` = otomatis 110% bulan lalu) + kebutuhan per hari + prediksi akhir bulan (regresi AURA) |
| 🩺 Skor Kesehatan Toko | Donat 0–100 tiga pilar: kehadiran 40% + penjualan vs rata-7 30% + stok 30% |
| 🧑‍🚀 Tim Hari Ini | Kartu per karyawan (foto/inisial + chip status warna + klik ke absensi) + podium 🥇🥈🥉 papan skor + 4 aksi cepat |
| ⏱ Garis Waktu Aktivitas | Gabungan 4 audit (keuangan, absensi, database, WA) — 10 kejadian terakhir |
| 🩺 Status Mesin | Chip SQLite/MySQL/storage/log/foto/tmp/PHP/versi + bersihkan cache + link /status |

### 👥 Untuk KARYAWAN — absensi naik kelas

- **🏆 Papan Skor** (sub-tab baru): podium 3 besar, tabel skor 0–100 dengan bar
  progres, formula transparan — kehadiran 60% + jam kerja 25% − penalti alpha &
  telat. Motivasi tim + dasar penilaian objektif.
- **🔥 Heatmap Kehadiran**: 14 hari × semua karyawan dalam satu grid berwarna
  (H hijau · I kuning · S biru · C ungu · A merah) + legend + tooltip per sel.
- **🏷️ Nametag elektronik pintar** (`/nametag?t=<token>`): kartu QR + absen
  mandiri masuk/pulang + kini bertambah **📊 Rekorku** — rekap bulan berjalan
  pribadi (kehadiran %, telat, izin/sakit/cuti, alpha, jam kerja), **strip 14
  hari terakhir**, **badge streak 🔥** (izin/cuti tidak memutus rentetan), dan
  **jam server live** berdetik.

### 🛡️ Untuk ADMIN — panel kesehatan `/admin` makin tajam

- Kartu **⌘ Nexus Radar**: grafik penjualan 14 hari + donat skor kesehatan +
  kehadiran hari ini — tetap baca-saja dan fail-closed (tanpa kunci = 404).
- Gerbang login CMS berbingkai **aurora beranimasi** + medan bintang — CSS
  murni tanpa JS, hormat `prefers-reduced-motion`.

### 🐛 Bug yang dibasmi di akar (ditemukan QA, bukan ditambal)

1. **Tanggal absurd diterima** — regex polos `^\d{4}-\d{2}-\d{2}$` menerima
   `2026-13-40` dan menyimpannya. Kini `sp_abs_mark`, `sp_abs_mark_all`, dan
   `sp_fin_add` wajib `checkdate()`; bulan dari URL tervalidasi `01–12`.
2. **Rekap pribadi nametag tidak pernah tampil** — parameter bulan dikirim
   format `Y-m-d` padahal mesin butuh `Y-m`. Ditemukan smoke test HTTP,
   diperbaiki, teruji ulang.
3. **Footer CMS hardcode** "v12.0.0" sejak era v12 → kini dinamis dari
   `app_version`. Plus: berkas sampah repo `[a-z_]+"` (0 byte) dihapus.

---

## Ringkasan

| | |
|---|---|
| Stack | PHP 8.3 murni (tanpa framework; hindari 8.5 — `pdo_mysql` belum ada), CSS & JS vanilla, PWA |
| Data | **Rantai AUTO 4 lapis:** SQLite penuh 177.855 (`database/numbers.sqlite`, ikut repo, tanpa setup) → MySQL opsional (`database/numbers-mysql-bundle.sql.gz`) → CSV penuh 177.855 (`data/numbers-full.csv`) → CSV 600 premium; keputusan tampil keras di `/status` + dashboard |
| Kelola | **12 tab di `/cms`**: ⌘ Dashboard NEXUS · Pengaturan · Nomor & Harga · 📦 Stok Mingguan · 🗄 Database (tanpa phpMyAdmin) · 🧾 Absensi + 🏆 Papan Skor · 💰 Keuangan · 🤖 Otomasi 2045 · Artikel · Warna Aksen · Sandi · Log |
| Karyawan | ID Pegawai (K001…) · nametag QR + absen mandiri · absen cepat scanner USB · heatmap · papan skor · rekorku pribadi |
| Otomasi | Rekap bulanan otomatis ke WhatsApp tiap karyawan + ringkasan tim ke pemilik · Sentinel Pagi (belum absen → WA pemilik) · tick tanpa cron |
| Keuangan | Penjualan otomatis dari nomor TERJUAL (dedup per nomor) + input manual · laporan harian/bulanan per hari/operator/toko/metode · laba bruto/bersih · CSV |
| Bahasa | 10: Indonesia, Inggris, 中文, 日本語, 한국語, Melayu, العربية (RTL), हिन्दी, Español, ไทย |
| Kategori | 31 kategori pola berwarna, masing-masing halaman SEO sendiri |
| SEO | JSON-LD lengkap, OG/Twitter card, hreflang ×10, sitemap berchunk, IndexNow otomatis + RSS |
| Keamanan | bcrypt cost 12, CSRF di semua form, rate-limit, fail-closed, security headers, analitik tanpa IP/kuki |
| Animasi | Grafik SMIL + animasi CSS — semua hormat `prefers-reduced-motion` |

---

## Fitur lengkap

<details open>
<summary><b>⌘ v14.0.0 NEXUS COMMAND — pusat komando (baru)</b></summary>

- Mesin analitik `sp_nexus.php`: seri penjualan, KPI sekali jalan, target
  otomatis/dipasang, matriks kehadiran, papan skor, streak, timeline gabungan,
  status mesin — dan 3 renderer SVG animasi.
- Dashboard owner 8 kartu (lihat tabel di atas), papan skor + heatmap absensi,
  nametag Rekorku + streak + jam live, Nexus radar di `/admin`, gerbang login
  aurora, 3 bug dibasmi, harness QA baru `scripts/sp_qa_nexus.php` (78 asersi).
- v14.1.0: Target Bulanan kini diedit langsung dari CMS › Pengaturan · mini-bar unit 7 hari di kartu Radar · ekspor CSV Papan Skor (⬇ CSV).
- Kunci config: `nexus.target_bulanan` (Rupiah; `0` = otomatis).
</details>

<details>
<summary><b>🤖 v13.0.0 FUTURA 2045 — foto profil + korir WhatsApp + Aura</b></summary>

- 📷 Foto profil karyawan (GD penuh → kartu 480px + thumb 120px; fallback
  simpan asli terevalidasi) — tampil di nametag & CMS.
- 📬 KORIR WHATSAPP — gateway Fonnte/Wablas/CallMeBot/Webhook + **Mode UJI**
  (tanpa internet); rekap kehadiran bulanan otomatis ke WA tiap karyawan +
  ringkasan tim ke pemilik; pratinjau + kirim manual; anti-dobel.
- 🌅 Sentinel Pagi — karyawan belum absen → WA pemilik, sekali sehari.
- 🔮 AURA — sparkline 14 hari, prediksi akhir bulan (regresi linear, jujur
  `null` bila <3 hari data), skor kesehatan 3 pilar.
- Tick tanpa cron: `sp_wa_tick()` dipanggil tiap permintaan, state hari dulu.
</details>

<details>
<summary><b>🏷️ v12.1.0 NAMETAG + ⚙️ v12.0.0 MESIN OPS</b></summary>

- ID Pegawai unik (K001… atau custom) + token tautan pribadi + QR (qrcodejs
  ter-vendor 20 KB) — karyawan absen mandiri dari HP-nya.
- Absen cepat CMS: ketik ID / scan QR USB scanner → masuk/pulang otomatis,
  telat dihitung dari 08:00, penolakan eksplisit (dobel, pulang dulu, asing).
- Mesin absensi: 5 status, jam masuk/pulang, rekap bulanan, ekspor CSV.
- Mesin keuangan: nomor SOLD → otomatis tercatat (harga jual mesin markup,
  dedup batch transaksional chunk 500) + input manual + laporan hulu-hilir +
  laba + CSV.
</details>

<details>
<summary><b>🗄️ v11.x — DATABASE di CMS · Stok Mingguan · Robot SEO · Menu Rapih</b></summary>

- **v11.6 Database** — penjelajah 177.855 nomor (filter 6 dimensi + 5 sortir +
  3.558 halaman), sunting per baris, aksi massal berbatas aman (20.000/aksi +
  konfirmasi YA + audit), ekspor CSV, info tabel — tanpa phpMyAdmin.
- **v11.3 Stok Mingguan** — alat mingguan restock/tandai laku + CSV.
- **v11.5 Robot SEO** — ping IndexNow otomatis + tombol di `/admin` + RSS;
  kejujuran didokumentasikan: Google tidak mengikuti IndexNow (ditarik via
  sitemap lastmod dinamis + Search Console).
- **v11.4 Menu Rapih** — nav 5 item + dropdown tanpa JS + footer regroup.
- **v11.2 Super Search** — filter posisi depan/tengah/belakang + per-halaman
  12/24/48/96 + pita rentang harga berhitungan nyata.
- **v11.1/v11.0** — pasangan 4–8 digit, tema terang AURORA IMPERIUM
  (kontras WCAG AA terukur), fix akar bug kategori/katalog kosong.
</details>

<details>
<summary><b>💜 v10 dan sebelumnya — CMS lahir, bug "600" dimusnahkan</b></summary>

- **v10.0.0 AMETHIS IMPERIUM** — rebrand total + CMS Perdana `/cms` +
  jaring data anti-"600" (CSV penuh 177.855 masuk rantai) + fix CI yang korup
  sejak lahir (`branches: ain]`).
- **v9 PRISMA NUSA** — 31 kategori berwarna + `/warna` + direktori toko.
- **v8 MAHAKARYA** — skor cantik 0–100, /peruntukan numerologi, e-sertifikat,
  cicilan, tawar, ticker live, pattern builder.
- **v7/v6/v5/v4/v3/v2/v1** — SEO full power + pengunjung live; rebrand;
  MySQL penuh; Aurum Motion; 10 bahasa; aplikasi PHP penuh; pratinjau statis.
</details>

---

## Arsitektur

```mermaid
flowchart LR
    subgraph Publik
        V[Pengunjung / Karyawan] --> R{Front controller\nindex.php}
    end
    subgraph Panel
        O[Pemilik] --> CMS["/cms — 12 tab (session + CSRF + bcrypt)"]
        A[Admin] --> ADM["/admin?key (fail-closed)"]
        K[Karyawan] --> NT["/nametag?t (token 32-hex)"]
    end
    R --> P[pages/*.php — 45+ rute]
    P --> H[includes/helpers.php — 90+ fungsi]
    P --> N[sp_nexus.php — analitik & SVG animasi]
    CMS --> ST[sp_stock.php — dual-store]
    CMS --> AB[sp_absensi.php — absensi]
    CMS --> FI[sp_finance.php — pembukuan]
    CMS --> WA[sp_wa.php — otomasi WA]
    N --> AB & FI
    ST & AB & FI & WA --> DB[(SQLite\n177.855)]
    ST & AB & FI & WA --> MY[(MySQL opsional)]
    WA --> GW[Gateway: Fonnte/Wablas/\nCallMeBot/Webhook/Mode UJI]
    H --> CSV[data/numbers-full.csv — jaring 4 lapis]
```

**Aturan tetap yang tidak pernah dilanggar:** tulis ke SEMUA store yang bisa
ditulis (SQLite + MySQL sekaligus, transaksional, chunk ≤500) · query
dialek-netral (SELECT-dulu-lalu-INSERT/UPDATE, tanpa `ON DUPLICATE KEY`) ·
prepared statement di semua query · kegagalan mesin sekunder (keuangan/WA)
tidak pernah menggagalkan aksi utama · audit JSONL tanpa data pribadi.

---

## Deploy

### Jalur A — ZIP sekali-import (±10 menit, paling awam)

1. Unduh ZIP rilis terbaru (`BACA-DULU.txt` di dalamnya memandu 6 langkah).
2. Pastikan hosting memakai **PHP 8.3** (cPanel → *Select PHP Version*) —
   hindari 8.5 karena `pdo_mysql` belum tersedia di banyak hosting.
3. Ekstensi: `json`, `mbstring`, `pdo_sqlite` (bawaan) + `pdo_mysql` bila
   memakai MySQL.
4. Upload & ekstrak ke `public_html` → situs langsung jalan dengan SQLite
   177.855 (tanpa impor apa pun).
5. Buka `/cms` → **Pemasangan pertama** membuat username & password pemilik
   (bcrypt cost 12, tersimpan `data/cms_auth.php` yang tidak pernah ikut
   deploy).
6. (Opsional, disarankan) Impor `database/numbers-mysql-bundle.sql.gz` sekali
   via phpMyAdmin → set `storage` di `config-local.php` → kecepatan & kapasitas
   naik; SQLite tetap jaga-jaga.

### Jalur B — Git cPanel (update 1 klik selamanya)

1. cPanel → *Git Version Control* → clone
   `https://github.com/gunaracorp/semesta-perdana.git`
2. Setiap rilis: tekan **Update from Remote** — `.cpanel.yml` menyalin berkas
   ke `public_html` sambil **melindungi** `database/` (SQLite tidak pernah
   terhapus lagi) dan `config-local.php` + `data/cms_auth.php` +
   `data/wa-gateway.php` (kredensial pemilik tidak pernah ditimpa deploy).
3. Pengaturan produksi pemilik tinggal di `config-local.php` (lihat
   `config-local.php.example` + `docs/CONFIG-LOCAL.md`).

**Pengaturan v14:** target bulanan dashboard — kini cukup dari **CMS › Pengaturan** (field Target Penjualan Bulanan), atau via `config-local.php`:

```php
'nexus' => array('target_bulanan' => 25000000), // 0 = otomatis (110% bulan lalu)
```

Dokumentasi lengkap: [`docs/PANDUAN-DEPLOY.md`](docs/PANDUAN-DEPLOY.md) ·
[`docs/mysql-mode.md`](docs/mysql-mode.md) · [`docs/CONFIG-LOCAL.md`](docs/CONFIG-LOCAL.md).

---

## Keamanan

| Lapis | Praktik |
|---|---|
| Login CMS | bcrypt cost 12 · session HttpOnly SameSite=Lax · regenerate id saat login · rate-limit 5/10 menit · pemasangan pertama lewat form (kredensial **tidak** di repo) |
| Semua form | Token CSRF (`hash_equals`) di **setiap** POST + anti klik-ganda + confirm untuk aksi merusak |
| `/admin` | Fail-closed — tanpa `admin_key` yang cocok = 404, tanpa session |
| `/nametag` | Token 32-hex sebagai kunci + rate-limit 20/jam/IP + regen sekali klik |
| Data | Prepared statement menyeluruh · whitelist kolom/sortir di penjelajah DB · escaping `e()` di semua output · batas aman 20.000 nomor/aksi massal + konfirmasi manual YA |
| Headers | CSP + nosniff + SAMEORIGIN + Referrer-Policy + Permissions-Policy |
| Privasi | Analitik tanpa IP/kuki pelacak · audit JSONL tanpa data pribadi · foto karyawan di luar Git |
| Kredensial | `config-local.php`, `data/cms_auth.php`, `data/wa-gateway.php` — semuanya gitignored & dilindungi deploy |

---

## QA — tiga lapis, semua terukur

```text
1. LINT           php -l 85 berkas PHP  +  node --check main.js        → LOLOS (CI)
2. HARNESS ENGINE php scripts/sp_qa_nexus.php                           → 87 PASS / 0 FAIL
   (waktu dibekukan 2026-12-05T10:00+07 → asersi eksak: seri harian, laba
   termasuk biaya, KPI ±delta%, target otomatis 110% & mode dipasang, streak
   izin-tak-memutus, papan skor terurut, heatmap, timeline 4 sumber, SVG
   clamp, tanggal/bulan absurd ditolak, regresi fungsi lama; v15: token kosong/
   palsu ditolak, set_status tanpa nomor/status liar ditolak, siklus RESERVED;
   dijalankan pada SALINAN DB terisolasi — repo pristina)
3. SMOKE HTTP     end-to-end PHP 8.3 built-in server                    → 67 PASS / 0 FAIL
   (login CMS → dashboard NEXUS → tambah karyawan → absen scan → papan skor
   → nametag nyata + Rekorku + pulang → KARYAWAN STOK: cari nomor, BOOKING,
   TERJUAL + pembukuan, garis waktu, token palsu ditolak → fin_add + CSV →
   simpan Target via CMS → ekspor CSV skor → otomasi Mode UJI → 8 tab →
   logout → CSRF ditolak → 0 warning)
```

CI (`deploy.yml`) menjalankan lint di **versi PHP yang sama dengan produksi
(8.3)** + verifikasi dataset kanonik (SQLite = CSV = 177.855) + penjaga
kredensial (cms_auth tidak boleh masuk repo).

---

## Design system

- **AURORA IMPERIUM** — porselen `#f7f5fc` + tinta indigo `#1b1240` + violet
  kekaisaran `#6d28d9`; kontras terukur WCAG AA (laporan di `/warna`).
- **31 warna kategori Prisma Nusa** tetap sebagai kode warna data.
- **Aksen brand bisa diganti dari CMS** (tab ◍ Warna Aksen) — turunan HSL
  `--acc/--acc2/--acc-deep/--acc-hi` di seluruh situs, dan sejak v14 grafik
  dashboard ikut berganti (SVG `currentColor`).
- Hukum kontras absolut: teks terang hanya di latar gelap, teks gelap hanya di
  latar terang.
- Animasi: CSS-first + SMIL singkat (≤1,2 dtk), semua hormat
  `prefers-reduced-motion`; cetak nametag tetap bersih.

---

## Struktur repo

```text
├── index.php               # front controller + router + security headers
├── config.php              # konfigurasi (diedit aman dari CMS; backup+validasi)
├── config-local.php.example# template pengaturan produksi pemilik (gitignored)
├── pages/                  # 45+ halaman (cms.php, admin.php, nametag.php, …)
├── includes/
│   ├── helpers.php         # 90+ fungsi inti
│   ├── sp_nexus.php        # v14 — mesin analitik & renderer SVG animasi
│   ├── sp_absensi.php      # mesin absensi + nametag + rekorku
│   ├── sp_finance.php      # mesin keuangan hulu-hilir
│   ├── sp_wa.php           # otomasi WhatsApp + Sentinel Pagi
│   ├── sp_stock.php        # dual-store stok + mesin sp_db_*
│   ├── sp_aura.php         # prediksi regresi + skor kesehatan
│   └── …
├── assets/
│   ├── readme/banner.svg   # README banner beranimasi
│   └── readme/nexus-preview.svg
├── database/numbers.sqlite # dataset kanonik 177.855 (ikut repo)
├── data/                   # CSV penuh, artikel, (runtime: tmp/, foto — gitignored)
├── scripts/sp_qa_nexus.php # harness QA engine v14 (php scripts/sp_qa_nexus.php)
├── docs/                   # deploy, SOP, audit, roadmap, biaya
├── .cpanel.yml             # deploy cPanel — melindungi database/ + kredensial
└── WORKLOG.md              # sumber kebenaran seluruh riwayat
```

---

## Riwayat versi

Riwayat lengkap, transparan, satu sumber kebenaran: **[WORKLOG.md](WORKLOG.md)**
(publik di `/riwayat-versi`). Ringkasan puncak:

| Versi | Judul | 
|---|---|
| **v15.2.0** | 🏷️ **NAMETAG SOSIAL + FILTER TERSIMPAN** — foto profil & link sosmed di nametag, bug 500 ops[] dibasmi, audit filter 108 PASS |
| **v15.1.0** | 🧭 **KATALOG RAPIH** — fix bug kategori (slug diabaikan, menu sentuh, filter tanpa klik Cari) + chips kategori & filter aktif |
| **v15.0.0** | 📦 **KARYAWAN STOK** — karyawan update stok ber-token, pembukuan otomatis, 2 panduan resmi |
| **v14.1.0** | ⌘ **NEXUS PELANGKAPAN** — target bulanan dari CMS, mini-bar unit, ekspor CSV papan skor |
| **v14.0.0** | ⌘ **NEXUS COMMAND** — pusat komando pemilik, papan skor karyawan, nametag pintar, 3 bug dibasmi |
| v13.0.0 | 🤖 FUTURA 2045 — foto profil, korir WhatsApp, Sentinel Pagi, Aura |
| v12.1.0 | 🏷️ NAMETAG — ID Pegawai + kartu QR + absen mandiri |
| v12.0.0 | ⚙️ MESIN OPS — mesin absensi + mesin keuangan hulu-hilir |
| v11.6.0 | 🗄 DATABASE — seluruh stok diatur dari CMS, tanpa phpMyAdmin |
| v10.0.0 | 💜 AMETHIS IMPERIUM — CMS lahir + bug "600" dimusnahkan dua lapis |

Konvensi: **Mayor (x.0.0)** perubahan menyeluruh · **Minor (x.y.0)** fitur baru ·
**Patch (x.y.z)** bugfix. Setiap rilis wajib menaikkan `app_version`, menulis
baris di Ringkasan Versi + seksi detail WORKLOG, dan sinkron dengan
`/riwayat-versi`.

---

## ⚖️ Lisensi & kredit

Kode aplikasi milik **SEMESTA PERDANA** —
**PT Solusi Digital Manajemen Internasional**, Tasikmalaya (NPWP
03.989.768.1-425.000). Grup induk [basmallahperdana.com](https://basmallahperdana.com)
· situs resmi [semestaperdana.web.id](https://semestaperdana.web.id).

Dibangun dengan PHP murni, CSS & JS vanilla, dan SVG — tanpa framework,
tanpa Composer, tanpa langkah build. Grafik dashboard dianimasikan dengan
SMIL; diagram di atas dirender GitHub dari kode mermaid. Terima kasih tim &
mitra atas 14 versi kerja sama yang luar biasa. 🚀
