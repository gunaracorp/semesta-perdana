# Arsitektur & Konvensi Kode — SEMESTA PERDANA (v4.88.0, Hari 88 Worklog-99)

## Struktur

```
semesta-perdana-php/
├── index.php            ← bootstrap + router (regex tabel ROUTES) + headers
├── config.php           ← satu-satunya tempat konfigurasi (tanpa rahasia hard-coded)
├── includes/
│   ├── helpers.php      ← semua helper (format, i18n glue, fitur sp_*)
│   ├── i18n.php         ← pemilihan bahasa + cookie
│   ├── sp_db.php        ← SQLite opsional (fallback JSON = default)
│   └── layout/{header,footer}.php
├── pages/               ← satu berkas per halaman (menerima $matches)
├── lang/{id,en,zh,ja,ko,ms,ar,hi,es,th}.php
├── data/                ← numbers.csv + artikel + tmp/ (runtime, gitignore)
├── assets/{css,js,og}/  ← 1 CSS + 1 JS + 34 kartu OG (builder)
└── scripts/ (repo)      ← builder + audit + uji port (Python)
```

## Konvensi penamaan (dipatuankan; nama legacy dipertahankan & didokumenkan)

| Pola | Makna | Contoh |
|---|---|---|
| `sp_*` | fitur aplikasi (fungsi helper) | `sp_booking_add`, `sp_share_html` |
| `sp_*_meta` | metadata statis (kategori/operator) | `sp_cat_meta` |
| `t()` / `tr()` | terjemahan string / grup | `t('blog.title')` |
| `fmt_*`, `fnum`, `fdate` | formatter tampilan | `fmt_idr`, `fnum` |
| `e()` | escape output (wajib sebelum echo) | — |
| nama legacy tanpa prefix (`is_palin`, `trimr`, `chip_labels`) | helper analisis pola dari fase awal — **tidak diganti massal** menjelang rilis (risiko > nilai); dicatat di sini sebagai kontrak | — |

## Komentar

- Setiap blok fitur membawa **stempel versi & hari**: `/* v4.82.0 (Hari 82): ... */` — jejak asal-usul untuk handover (Hari 91).
- Komentar menjelaskan MENGAPA (keputusan), bukan APA (kode bicara).

## Kebijakan kode mati (enforcement)

- `scripts/sp_deadcode_scan.py`: fungsi didefinisikan di `includes/` dengan
  **total pemanggilan ≤ 1** (hanya definisi) = kandidat mati → hapus atau wire.
- Hasil rilis v4.88.0: **93 fungsi, 0 mati**. Yang dihapus hari ini:
  `sp_coupon_find()` (validasi kupon ternyata berjalan client-side di
  `main.js` — server copy tak pernah dipanggil).
- Kebijakan: audit ini dijalankan tiap rilis; fungsi baru wajib langsung dipakai.

## Lapisan fallback (prinsip tak patah)

```
SQLite (opsional) → CSV/JSON (default) → pesan error ber-branding (500.php)
PWA: SW cache → offline.php
Pencarian: indeks chunked client-side → fallback server /katalog?q=
```

## Batas keputusan (apa yang sengaja TIDAK dilakukan)

- **Tidak ada rename massal** nama legacy — risiko regresi menjelang rilis
  > nilai estetika. Renaman menyusul bila diminta, satu per satu, dengan uji.
- **Tidak ada framework** (Laravel/Symfony) — stack PHP murni dipilih untuk
  hosting shared + audit permukaan kecil (lihat audit-keamanan A04).
- **Tidak ada ORM** — data berkas + SQLite opsional sudah menutup kebutuhan.
