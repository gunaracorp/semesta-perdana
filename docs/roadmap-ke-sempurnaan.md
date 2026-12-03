# 🧭 ROADMAP MENUJU SEMPURNA — SEMESTA PERDANA (pasca-99)

> Lanjutan resmi Worklog-99. Roadmap 99 hari **TUNTAS 99/99** (v4.99.0
> "SEMESTA 99", 7 fase, ±250 asersi otomatis hijau). Dokumen ini peta jalan
> berikutnya: apa yang sudah selesai, apa yang tertunda **karena butuh akses
> hosting/GSC live** (tidak bisa dikerjakan dari sandbox), dan opsi peningkatan
> berikutnya yang disusun dari audit + kebiasaan pemilik. Prinsip tetap sama:
> *"setiap klaim teruji"* — tidak ada klaim tanpa bukti.

## 1. Status garis finis 99 (sudah sempurna secara teknis)

| Bidang | Status |
|---|---|
| Halaman & fitur | ✅ 40+ halaman, katalog 177.855 nomor, 31 kategori, pasangan 4–8 digit |
| Bahasa | ✅ 10 bahasa + RTL, scanner i18n 62 grup ×10 hijau |
| SEO teknis | ✅ canonical, hreflang ×11, sitemap tersegmen, robots, JSON-LD lengkap (Organization/WebSite/Store/FAQ/Product/Offer/ItemList/BreadcrumbList — kini otomatis sitewide), IndexNow, llms.txt, og:image per halaman |
| Keamanan | ✅ OWASP 21/21, admin fail-closed, CSRF, rate-limit |
| Performa | ✅ CWV statis di-audit, font async, preload CSS, PWA |
| Menu & UI | ✅ v11.4.0 "MENU RAPIH" — header 5 item + 2 dropdown, footer 3 kolom regroup |
| Mode data | ✅ AUTO SQLite→MySQL→CSV + panel /status + banner darurat |

## 2. Tertunda — butuh akses LIVE (pemilik, di luar sandbox)

| # | Butir | Kenapa tertunda | Langkah pemilik |
|---|---|---|---|
| 1 | **Google Search Console** — verifikasi aktif & submit sitemap | butuh login GSC | Kode verifikasi SUDAH di config (`seo.google_site_verification`); tinggal daftar domain → verifikasi → kirim `/sitemap.xml` → pantau Coverage 2 minggu |
| 2 | **Lighthouse asli** di produksi | skor asli hanya dari URL live | PageSpeed Insights pada URL live; bandingkan dgn baseline `docs/audit-cwv-2026-11-28.md` |
| 3 | **QRIS merchant statis** | butuh nomor merchant pemilik | ganti QR di `/cara-pembelian` dari CMS/config saat merchant terbit |
| 4 | **Testimoni pertama** | butuh pelanggan nyata | kumpulkan via WA → masukkan lewat CMS |
| 5 | **Marketplace 4 chip** | butuh toko TikTok/Shopee/Tokopedia/Lazada aktif | isi URL di CMS `config.brand_marketplace` saat toko live — chip "Segera" otomatis jadi link |

## 3. Opsi peningkatan berikutnya (urut dampak ÷ usaha)

0. **ROBOT SEO (SELESAI v11.5.0)** — pengirim IndexNow otomatis + tombol PING SEKARANG di /admin + cron mingguan + RSS /rss.xml. Kunci IndexNow kini benar-benar punya eksekutor; kirim perdana teruji HTTP 200 (60 URL).
1. **Konten artikel mingguan** — mesin SEO terbaik pun tetap butuh sinyal
   konten. Template artikel sudah ada (JSON-LD Article + internal link
   otomatis ke katalog); rutinitas 1 artikel/minggu = sinyal indeks terjaga.
2. **Halaman nomor → hanya indeks yang berkualitas** — pantau GSC: bila
   ratusan ribu URL detail nomor membebani crawl budget, gunakan prioritas
   sitemap (sudah diatur) dan pertimbangkan `noindex` untuk halaman harga
   terendah (keputusan berbasis data GSC, bukan tebakan).
3. **Review/-rating schema** — setelah testimoni pertama masuk CMS, tambah
   `aggregateRating` di halaman nomor terpopuler (syarat Google: rating
   harus dari sumber nyata situs).
4. **Backlink grup** — basmallahperdana.com (induk) & semestaperdana.web.id
   sudah saling sameAs; minta satu tautan teks dari situs induk ke halaman
   kategori terbaik = sinyal otoritas terkuat yang tersisa.
5. **Email transaksional** — newsletter module ada di `docs/newsletter`;
   aktifkan setelah ada volume WA harian stabil.

## 4. Disiplin rilis (jangan berubah)

1. Setiap perubahan = versi baru + entri `WORKLOG.md` + `/riwayat-versi`
   + naikkan `app_version` di config.
2. Uji sebelum klaim: php -l, sweep rute, screenshot desktop+mobile,
   i18n ×10 bila menyentuh teks.
3. ZIP update selalu menyertakan `BACA-DULU` + tidak pernah menimpa
   `config-local.php`/`data/cms_auth.php` milik pemilik.
