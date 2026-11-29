# Benchmark & Hasil Uji FASE 5 — SEMESTA PERDANA (v4.70.0, Hari 70 Worklog-99)

## Benchmark sebelum/sesudah (simulasi port engine, 600 nomor demo)

Dijalankan via `scripts/sp_load_test.py` (logika identik dengan PHP; lihat
peringatan metodologi di `docs/load-test.md`):

| Jalur | Sebelum cache (render penuh) | Sesudah cache (HIT) | Δ |
|---|---|---|---|
| Latensi 1 permintaan katalog | 0,10 ms | **0,000 ms** | ~100× lebih ringan |
| Kerja CPU per permintaan berulang | filter 600 + bangun 12 kartu | baca berkas + echo | hampir nol |
| 400 permintaan serentak (8 pekerja) | 0,04 s (≈ 9.000 rps simulasi) | lebih cepat lagi | — |

**Batas aman produksi:** rate limit halaman 240/menit (Hari 65) menahan bot;
API 30/menit; feed 60/menit. Pencarian instan (Hari 60) memindahkan beban
pencarian ke klien: **< 100 ms bahkan pada simulasi 177.000 nomor (8,3 ms)**.

## Ringkasan Fase 5 — Teknologi & Performa (Hari 57–70)

| Hari | Upgrade | Uji |
|---|---|---|
| 57 | Cache layer katalog (invalidasi otomatis via sidik jari data) | 6/6 |
| 58 | API publik `/api/nomor` + docs/api.md | 8/8 |
| 59 | PWA: manifest, ikon 192/512, service worker, halaman offline | validasi |
| 60 | Pencarian instan client-side (chunked, siap 177 ribu) | 10/10 |
| 61 | SQLite opsional + fallback CSV "jangan patah" | 8/8 |
| 62 | Auto-deploy workflow (jujur: secrets kosong = lewati) | 7/7 |
| 63 | Observabilitas: log error + seksi Kesehatan di /admin | 7/7 |
| 64 | Security headers + sanitasi input | 9/9 |
| 65 | Rate limit halaman 240/menit + anti-bot UA | 8/8 |
| 66 | Uji beban ringan + metodologi ab/k6 | 6/6 |
| 67 | Aksesibilitas: kontras WCAG dihitung (dim 4,36 → 5,37), focus emas, reduced-motion | 12/12 |
| 68 | Light mode (9 warna AA dihitung 4,94–14,0:1) + toggle | 13/13 |
| 69 | Mobile: bottom-nav, tap ≥44px, header ringkas | 8/8 |
| 70 | Rilis stabil + benchmark + regresi diperluas | lihat bawah |

**Jumlah asersi uji port Fase 5: 112 (semua LOLOS).** Regresi statis proyek
naik dari 97 → seluruh Fase 5 tercakup (section 10). `app_version` → **4.70.0**.

## Keputusan teknis penting (jujur)

1. **Cache kunci memuat sidik jari data** (mtime CSV + bookings + versi) —
   sync mingguan otomatis membatalkan cache; data lama mustahil tersaji.
2. **SQLite = percepatan opsional, bukan ketergantungan** — aplikasi berjalan
   penuh dari CSV; paritas csv↔sqlite dipantau live di /admin.
3. **CSP masih mengizinkan inline script** (SP_L10N, JSON-LD, tombol cetak) —
   tradeoff tercatat; nonce menyusul bila dibutuhkan.
4. **Tema default tetap gelap** (identitas); light mode hanya bila pengguna
   memilih atau OS-nya prefers-light pada kunjungan pertama.
5. **Angka benchmark adalah simulasi logika**, bukan server PHP asli —
   perbandingan sebelum/sesudah valid, angka absolut bukan janji.
