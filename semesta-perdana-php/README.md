# SEMESTA PERDANA — v4.99 (Worklog-99 Hari 99) 🏆

**Dunia Nomor Cantik dalam Satu Semesta.**

Aplikasi PHP murni untuk jual-beli nomor cantik: tanpa database wajib, tanpa
Composer, tanpa build step — upload ke shared hosting Indonesia dan langsung
jalan. 40 halaman, 10 bahasa, PWA, pencarian instan client-side, admin
health-panel berkunci, analitik self-host tanpa IP/kuki, dan dokumentasi
lengkap (`docs/`).

## Instalasi (cPanel / hosting shared apa pun)

1. Upload isi folder ini ke `public_html/` (atau zip → extract).
2. Pastikan PHP ≥ 7.4 (tanpa ekstensi wajib; `pdo_sqlite` opsional).
3. `.htaccess` sudah terisi (URL cantik, kompresi, cache).
4. Akses domain → aplikasi jalan. Tanpa langkah build.

### Pengembangan lokal

```bash
php -S localhost:8080 router-dev.php   # router dev (bukan produksi)
python3 scripts/sp_regression.py       # uji regresi statis (136 cek)
python3 scripts/check_i18n.py          # audit i18n ×10
python3 scripts/sp_audit_keamanan.py   # audit OWASP otomatis
```

## Konfigurasi (`config.php` — satu-satunya berkas yang diedit)

| Kunci | Wajib? | Isi |
|---|---|---|
| `site_name`, `canonical_base` | ✅ | Nama brand + domain produksi (canonical/sitemap/hreflang) |
| `wa_admin` | ✅ | Nomor WhatsApp admin (format `628…`, tanpa `+`) |
| `admin_key` | ✅ go-live | Kunci akses `/admin?key=…` — **kosong = halaman admin mati (fail-closed)**. Isi acak ≥24 karakter (`openssl rand -hex 16`), jaga rahasia |
| `telegram_bot_token`, `telegram_chat_id` | opsional | Notifikasi booking; pelanggan butuh token juga (broadcaster) |
| `markup` | ✅ | `{default: %, cats: {ekor88: %, …}}` — harga jual dari harga sumber |
| `coupons`, `referrals` | opsional | Kupon aktif (dipakai client-side) + kode referral resmi |
| `langs_enabled`, `default_lang` | ✅ | Bahasa aktif (10 tersedia) |
| `demo` | dev | `true` = data demo; `false` = data produksi |
| `per_page` | opsional | Ukuran halaman katalog (default 24) |

> Rahasia (token/kunci) hanya di `config.php` di hosting — tidak pernah di
> repositori. Rotasi berkala: `docs/dr-runbook.md`.

## Operasional harian/mingguan

| Tugas | Cara | Frekuensi |
|---|---|---|
| Sinkronisasi stok | workflow GitHub `update-dataset.yml` ATAU `scripts/sp_sync.php` di hosting | mingguan |
| Cek kesehatan | `/admin?key=…` (statistik, booking, metrik, share) | harian |
| Baca pesanan | WA admin (semua tombol WA membawa konteks halaman asal) | realtime |
| Booking manual | `/admin` → form booking (hold 24–48 jam, kedaluwarsa otomatis) | sesuai pesanan |
| Artikel otomatis | `python3 scripts/sp_build_artikel.py <tgl>` + commit | mingguan |
| Kartu OG baru | `python3 scripts/sp_build_og.py` (nomor unggulan berubah) | mingguan |
| Newsletter | `python3 scripts/sp_build_newsletter.py` → kirim manual | bulanan |
| Broadcast Telegram | `SP_TG_TOKEN=… python3 scripts/sp_broadcast_tg.py` | pasca-sync |
| Backup & DR | `docs/dr-runbook.md` (backup → restore → rotasi token) | mingguan uji, bulanan penuh |
| Audit | 4 skrip audit + `docs/regresi.md` | tiap rilis |

## Arsitektur data

```
numbers.csv (sumber tunggal)            # id,nomor,harga,status,umur_hari
   ├── sp_build_index()  → INDEX in-memory (pola, kategori, harga jual markup)
   ├── scripts/sp_build_search.py → assets/search/*.json (pencarian client-side, chunked)
   ├── scripts/sp_build_sqlite.py → database/numbers.sqlite (opsional, query_only)
   └── pages/sitemap.php → sitemap chunked (≤20k URL/chunk)
```

- **Harga jual = harga sumber + markup berjenjang** (`config.markup`);
  harga sumber SELALU tampil di halaman nomor (transparan, Hari 51).
- **Status**: `AVAILABLE` → beli; `RESERVED` (booking aktif) → menunggu;
  `SOLD` → arsip.
- **Runtime anonim** (`data/tmp/`, gitignore): bookings, views, clicks,
  searches, shares, referrals, subscribers — tanpa IP/kuki (`docs/analitik.md`).
- **Fallback**: SQLite opsional → CSV/JSON → halaman 500 ber-branding; PWA
  offline (`offline.php`).

## Halaman utama

`/` beranda · `/katalog` mesin pencari · `/nomor/{id}/{slug}` detail ·
`/kategori/{slug}` · `/operator` + `/operator/{slug}` · `/statistik-harga` ·
`/promo` · `/korporat` · `/bandingkan` · `/spin` · `/lencana` (device-only) ·
`/trending` · `/langganan` (Telegram) · `/tasikmalaya` (lokal) · `/artikel` ·
`/qris` · `/invoice` · `/status` · `/admin` (berkunci) · `/sitemap.xml` ·
`/robots.txt` + PWA (`manifest`, `sw.js`, `/offline`).

## Dokumentasi lengkap (`docs/`)

`arsitektur.md` · `audit-keamanan.md` · `audit-seo.md` ·
`audit-performa-a11y.md` · `analitik.md` · `ab-test.md` · `benchmark-fase5.md`
· `load-test.md` · `feed-reseller.md` · `newsletter/` · `SOP-wa.md` ·
`SOP.md` (operasional) · `handover.md` · `dr-runbook.md` · `uat.md` ·
`biaya.md` · `legal-konten.md` · `regresi.md` · `strategi-growth.md`

## Keamanan ringkas

CSP + headers, admin fail-closed berkunci, tanpa upload/session, rate limit 6
titik, honeypot, prepared statements, audit OWASP otomatis 21/21
(`docs/audit-keamanan.md`).

## Lisensi

Kode & konten: milik PT Solusi Digital Manajemen Internasional (lihat
`docs/legal-konten.md` untuk atribusi font/data).
