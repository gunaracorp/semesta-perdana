# SEMESTA PERDANA — Website Premium Nomor Cantik

**Dunia Nomor Cantik dalam Satu Semesta.** · https://semestaperdana.web.id

Website satu-file (single-file) siap deploy: HTML + CSS + JavaScript murni, tanpa build step,
tanpa dependensi runtime. Semua fitur di halaman benar-benar berfungsi di browser.

## Isi paket

| File | Keterangan |
| --- | --- |
| `index.html` | Website lengkap (± 171 KB) — buka langsung di browser |

## Fitur yang berfungsi (bukan dekorasi)

1. **Mesin pencari nomor instan** — awalan (`0812*`), akhiran (`*8888`), mengandung (`*1212*`),
   nomor lengkap (spasi/tanda hubung diabaikan), filter operator/kategori/status/rentang harga,
   pengurutan (terbaru, harga naik/turun), pagination "Muat Lebih Banyak".
2. **Deteksi pola otomatis** — kembar/triple/kwartet+, pasangan ×2–×4, AA BB, AB AB, AB BA,
   AB AB AB, berurutan ↑/↓, ekor 88/00, nomor tahun, nomor simetris. Nomor asli tidak pernah diubah.
3. **Statistik live** — 59 nomor terdaftar, 56 tersedia, 6 operator, 10 kategori pola
   (dihitung dari data, bukan hardcode; animasi hitung saat terlihat).
4. **10 bahasa** — Indonesia (default), English, 中文, 日本語, 한국어, Bahasa Melayu,
   العربية (RTL penuh), हिन्दी, Español, ไทย. Tersimpan di `localStorage`, `lang`/`dir`
   dokumen ikut berganti, format harga & tanggal menyesuaikan locale (mata uang tetap IDR).
5. **Detail nomor (modal)** — pola, harga, status, operator, tanggal, sumber, tombol salin,
   WhatsApp dengan pesan terisi otomatis, dan nomor serupa berdasarkan kategori utama.
6. **Ekosistem WhatsApp** — semua tombol WA membuka `wa.me` dengan teks pesan per bahasa.
7. **Animasi ringan** — starfield canvas dengan meteor, orbit, reveal on scroll, hover 3D halus;
   otomatis berhenti saat tab tidak aktif dan menghormati `prefers-reduced-motion`.
8. **SEO teknis** — title/description unik, canonical, Open Graph, Twitter card,
   JSON-LD (Organization + WebSite + FAQPage yang sesuai FAQ yang tampil), HTML semantik,
   heading hierarchy, breadcrumb visual, alt/aria, 404-free anchor navigasi.

## Konfigurasi wajib sebelum go-live

Edit bagian `CONFIG` di dalam `index.html` (cari `const CONFIG`):

```js
waAdmin: '6281234567890',  // GANTI dengan nomor WhatsApp admin asli
```

Rentang harga (`priceRanges`), jumlah item per halaman (`perPage`) juga diubah di sini.

## Menambah bahasa baru

Sistem i18n bernama `SPI18N` bekerja seperti plugin: tambahkan satu entri
`kode: { ...kunci terjemahan... }` pada objek `SPI18N` dan satu baris pada array `LANGS`
(`{c:'kode', n:'Nama Bahasa'}`) beserta `LOCALES`. Bahasa baru langsung muncul di switcher.

## Data inventaris

Seluruh nomor di `NUMBERS` (bagian atas `<script>`) adalah **DATA DEMO** — ditandai jelas oleh
banner di atas halaman, label "Inventaris demo" pada modal, dan disclaimer footer. Ini sesuai
ketentuan proyek: jangan mengklaim inventaris tersinkron sebelum integrasi resmi (API/CSV/kemitraan)
dengan pemilik sumber aktif. Setiap nomor memakai struktur `{n:'0812…', p:harga, d:umur_hari, s:'AVAILABLE'|'RESERVED'|'SOLD'}`.

## Deploy ke semestaperdana.web.id

1. **Hosting statis mana pun** (Netlify, Vercel, Cloudflare Pages, cPanel): upload `index.html`
   sebagai root domain. Karena satu file, cukup drag-and-drop.
2. **Nginx sendiri**: taruh di `/var/www/semestaperdana`, aktifkan HTTPS (Let's Encrypt),
   arahkan `server_name semestaperdana.web.id`, tambah header cache untuk aset font eksternal.
3. Setelah live: daftarkan Google Search Console + Bing Webmaster Tools, kirim sitemap
   (butuh fase produksi multi-halaman di bawah), dan pasang GA4/GTM melalui konfigurasi.

## Cakupan saat ini vs. fase produksi penuh

File ini adalah **frontend premium siap produksi** (landing + katalog + mesin pencari).
Modul pada master spec yang **membutuhkan backend** belum ada dan belum dipura-pura ada:
database PostgreSQL, dashboard `/admin` (auth Argon2id/bcrypt, role OWNER–VIEWER, audit log),
import CSV & sinkronisasi sumber, modul pemesanan dengan locking, CMS artikel, sitemap dinamis,
dan IndexNow. Semua itu memerlukan proyek full-stack terpisah (mis. Next.js + PostgreSQL)
yang tidak dapat dibangun/dijalankan sebagai deliverable di lingkungan ini.

Struktur data pada file ini (`NUMBERS`, status, kategori, operator) sudah dirancang
agar mudah dipindahkan ke skema database saat fase backend dimulai.
