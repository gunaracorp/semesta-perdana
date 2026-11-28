# Audit SEO Menyeluruh — SEMESTA PERDANA (v4.86.0, Hari 86 Worklog-99)

Pemeriksaan otomatis: `scripts/sp_audit_seo.py` (8 butir, hasil rilis
**8/8 LOLOS**). Baseline untuk Search Console: seluruh infrastruktur
teknis SEO diverifikasi dari kode, bukan asumsi.

## Hasil

| Butir | Status | Bukti |
|---|---|---|
| Canonical | ✅ | `<link rel="canonical">` di semua halaman dari `$page['path']` (header.php:25) |
| Hreflang | ✅ | loop 10 bahasa + `x-default` per halaman (runtime ×11) |
| Sitemap | ✅ | index → pages/kategori/operator/artikel + chunk nomor (≤20k/chunk); **perbaikan audit ini: 4 halaman Fase 6 masuk** (`/tasikmalaya` 0.7, `/trending`, `/langganan`, `/lencana`) |
| Robots.txt | ✅ | **perbaikan: `Disallow: /admin` + `Disallow: /out/`**; folder internal diblokir; referensi sitemap |
| Internal link | ✅ DIPERBAIKI | 6 halaman yatim kini bertaut dari footer: `/operator`, `/statistik-harga`, `/trending`, `/lencana`, `/bandingkan`, `/tasikmalaya` |
| noindex konsisten | ✅ | halaman `noindex` tidak bocor ke sitemap |
| Judul unik | ✅ | setiap halaman punya kunci judul template sendiri |
| Klaim data | ✅ | angka di halaman = data katalog nyata (audit uji paritas Fase 5/6) |

## Panduan Search Console (pengelola, di luar sandbox)

1. **Property**: daftarkan `semestaperdana.web.id` (domain property) → verifikasi
   DNS. Kirim sitemap: `/sitemap.xml`.
2. **Coverage**: pantau "Excluded — Crawled, not indexed" untuk halaman tool
   (`/langganan`, `/lencana`) — wajar bila lambat terindeks.
3. **Hreflang**: report di GSC menampilkan ×11 per URL — tidak boleh ada
   "no returning tag"; loop header menjamin.
4. **Core Web Vitals**: lihat `docs/audit-cwv-2026-11-28.md` (baseline CWV)
   + `docs/benchmark-fase5.md`.
5. **Struktur internal link**: footer = jaringan masuk semua halaman utama;
   artikel auto menautkan katalog (`/katalog`) dan kartu menautkan detail
   nomor — jejak crawl satu klik dari beranda untuk semua segmen sitemap.

## Perbaikan riwayat (Hari 86)

| # | Temuan | Perbaikan |
|---|---|---|
| 1 | 4 halaman Fase 6 tak ada di sitemap | ditambahkan dgn prioritas |
| 2 | `/admin` & `/out/` tak di-Disallow | robots diperketat |
| 3 | 6 halaman yatim (tanpa tautan masuk) | footer nav/help bertaut semua |

## Kejujuran

- Audit statik di sandbox **tidak menggantikan** Search Console asli:
  coverage & klik nyata butuh akses GSC di hosting (masuk SOP Hari 90).
- Sitemap `lastmod` halaman statis = tanggal hari ini per build — wajar
  untuk sitemap dinamis; nomor memakai tanggal `added` asli.
