# Audit Performa & Aksesibilitas — SEMESTA PERDANA (v4.87.0, Hari 87 Worklog-99)

Skrip otomatis: `scripts/sp_audit_perf.py` — hasil rilis **17/17 LOLOS**
(8 butir performa + 9 aksesibilitas). Lighthouse penuh tak tersedia di
sandbox → audit **statik terukur dari kode/aset**; Lighthouse asli
dijadwalkan saat hosting live (dilanjutkan di `docs/audit-cwv-2026-11-28.md`).

## Performa (target 90+)

| Butir | Status | Bukti / Angka |
|---|---|---|
| JS utama `defer` | ✅ | footer.php:124 — tidak memblokir render |
| Fonts non-blokir | ✅ | `media="print"` async + noscript fallback + `display=swap` + preconnect |
| CSS blokir tunggal | ✅ | `style.css` satu-satunya CSS blokir |
| Tanpa pihak ketiga runtime | ✅ | nol gtag/GTM/FB/hotjar; analitik self-host server-side |
| Animasi GPU-only + reduced-motion | ✅ | transform/opacity; `prefers-reduced-motion` dihormati |
| Bobot aset | ✅ | CSS 53 KB + JS 34 KB ≈ **26 KB gzip** — jauh di bawah anggaran |
| Tanpa gambar raster di halaman | ✅ | ikon SVG/data-URI; OG image hanya meta utk scraper |
| Canvas rAF pause | ✅ | `visibilitychange` |

**Proyeksi Lighthouse** (dari audit statik CWV sebelumnya): Perf 90+,
SEO 100, BP 100 (tanpa pihak ketiga). LCP = teks hero (cepat), CLS
termitigasi fallback font, INP ringan (1 listener delegasi).

## Aksesibilitas (target 90+)

| Butir | Status | Bukti |
|---|---|---|
| Skip-link | ✅ | header + css |
| `:focus-visible` global | ✅ DITAMBAHKAN di audit ini (outline emas 2px) |
| Tap target ≥44 px (pointer coarse) | ✅ | Hari 69 |
| Tombol ikon ber-aria-label | ✅ DIPERBAIKI | `+` (keranjang) & `♡` (favorit) kini berlabel (`t('cart.add')`, `t('fav.add')`) di kartu & halaman nomor |
| ≤1 h1 per halaman | ✅ | 0 pelanggaran di 36 halaman |
| Label form | ✅ | langganan `for`/`id`; korporat client-side |
| Kontras | ✅ | token warna `--ink`/`--muted` (pasangan teruji Fase 5) |
| `lang` + `dir` dinamis | ✅ | RTL arab otomatis |
| Ikon dekoratif `aria-hidden` | ✅ | konsisten |

## Sisa pekerjaan jujur

1. **Lighthouse asli** — jalankan di hosting (Chrome → Lighthouse, 4 halaman
   kunci: `/`, `/katalog`, `/nomor/{top}`, `/artikel`); bandingkan dgn
   proyeksi di atas; masuk SOP Hari 90.
2. Kontras pasangan warna minor (muted di dark) bisa ditingkatkan bila
   Lighthouse a11y < 100 — token sudah siap diubah satu baris.
3. `prefers-contrast` belum ditangani (niche; catat untuk pasca-99).
