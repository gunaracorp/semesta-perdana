# Regresi Penuh & Feature Freeze — SEMESTA PERDANA (v4.97.0, Hari 97 Worklog-99)

**FEATURE FREEZE berlaku** (penanda di `config.php`): sejak Hari 97 tidak ada
fitur baru sampai rilis v4.99 — hanya perbaikan bug yang wajib disertai uji.

## Hasil regresi penuh (Hari 97, semua dieksekusi nyata)

| # | Suite | Cakupan | Hasil | Exit |
|---|---|---|---|---|
| 1 | Regresi statis (`sp_regression.py`) | 136 cek — seluruh fase 1–7 (fitur, i18n, PWA, cache, a11y, dokumen) | **SEMUA LOLOS** | 0 |
| 2 | Audit keamanan (`sp_audit_keamanan.py`) | 21 butir OWASP | **0 temuan** | 0 |
| 3 | Audit SEO (`sp_audit_seo.py`) | 8 butir (canonical/hreflang/sitemap/robots/yatim) | **0 temuan** | 0 |
| 4 | Audit performa & a11y (`sp_audit_perf.py`) | 17 butir | **0 temuan** | 0 |
| 5 | Scanner i18n (`check_i18n.py`) | 62 grup, 311 pemakaian ×10 bahasa | **LOLOS** | 0 |
| 6 | Verifikasi grup i18n (`verify_i18n_groups.py`) | 25 grup blok penuh ×10 | **LOLOS** | 0 |
| 7 | Dead code (`sp_deadcode_scan.py`) | 93 fungsi | **0 mati** | 0 |
| 8 | E2E Fase 6 (`sp_phase6_e2e.py`) | 13 kasus alur pengunjung | **SEMUA LOLOS** | 0 |
| 9 | UAT 5 persona (`sp_uat_5persona.py`) | 5 alur utama | **0 gesekan** | 0 |
| 10 | Simulasi DR (`sp_restore_test.py`) | backup→korupsi→restore→hash | **LOLOS** | 0 |

**Total asersi otomatis: ± 250+** — semuanya dijalankan ulang pada Hari 97,
semuanya hijau. Skrip uji per fase (blog/operator/share/telegram/badge/
trending/newsletter/analitik/AB) berada di `scripts/` dan tetap bisa dijalankan
satu per satu.

## Alur utama yang diperiksa manual statik (checklist freeze)

- [x] Cari → detail → WA (konteks halaman terkirim)
- [x] Booking hold 48 jam → chip di katalog → kedaluwarsa otomatis
- [x] QRIS → invoice (halaman tersedia; QR = placeholder — WAJIB diganti, `docs/legal-konten.md` §4)
- [x] Favorit → lencana (device-only) → share
- [x] Langganan kata kunci → broadcaster (jujur tanpa token = tidak mengirim)
- [x] Landing operator → katalog terfilter → CTA WA (perbaikan Hari 94)
- [x] /admin berkunci (fail-closed) → metrik & share kanal
- [x] PWA install → offline fallback
- [x] 10 bahasa + RTL + hreflang ×11

## Bekukan apa saja

- **Bekukan**: fitur baru, perubahan i18n (kecuali perbaikan), penambahan
  route, perubahan `config.markup`.
- **Boleh sampai v4.99**: perbaikan bug nyata (dengan uji), polish visual
  (Hari 98), dokumen.
- **Prosedur bug pasca-freeze**: 1 temuan → 1 perbaikan → 1 uji → 1 commit
  yang menyebut nomor temuan.

## Tanda tangan rilis

| Peran | Nama | Tanggal |
|---|---|---|
| Engineering | (Worklog-99 otomasi) | 04-03-2027 |
| Pemilik produk | PT Solusi Digital Manajemen Internasional | ☐ tanda tangan di handover.md |
