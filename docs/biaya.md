# Optimasi Biaya — SEMESTA PERDANA (v4.95.0, Hari 95 Worklog-99)

> Kejujuran: sandbox tidak punya akses tagihan hosting → angka di bawah adalah
> **estimasi pasar umum hosting shared Indonesia (2027)**, ditandai `≈` — bukan
> tagihan nyata. Isi nilai sebenarnya saat review pertama di cPanel (kolom
> "aktual" disediakan kosong).

## 1. Kebutuhan sumber daya aplikasi (dari audit nyata)

| Komponen | Ukuran/kebutuhan | Implikasi biaya |
|---|---|---|
| Kode + aset | ~3,6 MB (zip) | paket hosting terkecil cukup |
| `data/` runtime | ~2 MB (CSV demo; produksi CSV 177rb baris ≈ 8–12 MB) | disk bukan pemicu harga |
| Puncak CPU | pencarian = client-side; server = render PHP + cache (benchmark Fase 5: p95 < 150 ms) | tanpa VPS |
| Bandwidth | halaman ≈ 90 KB HTML+aset gzipped (tanpa pihak ketiga) | tergantung trafik, bukan tarif dasar |
| Cron | sync mingguan + backup mingguan | fitur cron standar cPanel |

**Kesimpulan kebutuhan**: paket shared hosting kelas terendah yang menyediakan
PHP 8.3 (hindari 8.5 — pdo_mysql belum tersedia), cron, dan SSL gratis sudah cukup sampai trafik ribuan pengunjung/hari.

## 2. Struktur biaya tahunan (estimasi)

| Item | ≈ Estimasi/tahun | Aktual |
|---|---|---|
| Hosting shared (juraganwebsite, paket dasar+) | Rp 300–600 rb | — |
| Domain `.web.id` | Rp 0–20 rb (ada promo gratis) | — |
| Domain cadangan `.com` (opsional, anti salah ketik) | Rp 150–250 rb | — |
| SSL | Rp 0 (Let's Encrypt / auto SSL hosting) | — |
| **Total inti** | **≈ Rp 0,5–0,9 jt** | — |

## 3. Opsi CDN — kapan baruna perlu

| Opsi | Biaya | Kapan | Catatan |
|---|---|---|---|
| **Tanpa CDN** | Rp 0 | < ~10 rb pengunjung/hari | aset kecil (26 KB gz), cache `.htaccess` aktif — CDN jarang terasa |
| Cloudflare free | Rp 0 | trafik naik / butuh filter bot | set proxy; cache `assets/*` — perubahan CSP harus dicermati (header dari app bisa tertimpa sebagian) |
| CDN gambar/bandwidth berbayar | Rp 50–300 rb/bln | OG image dinilai lambat di luar negeri | prioritas RENDAH: OG hanya dibaca scraper |

**Rekomendasi**: mulai tanpa CDN; aktifkan Cloudflare free hanya bila
Cloudflare bench menunjukkan latensi > 300 ms untuk pengunjung Jawa.

## 4. Lima hemat nyata (tanpa menurunkan mutu)

1. **Tanpa layanan berbayar yang bisa self-host** — analitik self-host (bukan
   GA berbayar), newsletter statis (bukan Mailchimp bulan pertama), notifikasi
   Telegram (bukan SMS gateway). Estimasi hemat ≈ Rp 1–2 jt/tahun.
2. **Tetap tanpa database** — hemat upgrade MySQL/VPS; CSV + SQLite opsional.
3. **Aset mungil** (87 KB mentah / ≈26 KB gzip) — bandwidth termurah di kelasnya.
4. **Satu cron gabungan** — sync+backup+builder dalam satu jadwal (hemat
   kuuota entry processes).
5. **Domain sekunder opsional saja** — `.com` disimpan passively (forward),
   tanpa email/dns berbayar.

## 5. Pemicu upgrade (kapan harus naik paket)

- P95 server > 500 ms berulang (cek `/status` + benchmark) → paket RAM lebih.
- CPU limit throttling di cPanel metrics → pertimbangkan LiteSpeed/Node? TIDAK:
  pindah ke paket dengan `mod_lsapi` atau VPS kecil (≈ Rp 50–100 rb/bln).
- Trafik unduh feed > 10 GB/bln → aktifkan Cloudflare cache untuk `/feed.*`.

## 6. Langkah review pertama (pengelola, di cPanel)

- [ ] Catat paket + harga nyata di tabel §2
- [ ] Cek penggunaan CPU/entry process 30 hari (Metrics Editor)
- [ ] Cek bandwidth 30 hari
- [ ] Putuskan CDN: default TIDAK dulu; review ulang saat trafik 1k/hari
