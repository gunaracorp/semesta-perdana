<?php
/* Halaman: Riwayat Versi (/riwayat-versi) — changelog publik
   Worklog 99 Hari 14, v4.14.0: rilis stabil Fase 1. */
$page = [
    'title' => t('versi.0'), 'desc' => t('versi.2'), 'path' => '/riwayat-versi',
    'nav' => '', 'body_class' => 'page-versi',
];
layout_header($page);
$vt = tr('versi'); /* [kicker, judul, sub] */

/* Data versi — sinkron dengan WORKLOG.md (sumber kebenaran) */
$riwayat = [
    ['🏪 v8.5.0', '29-11-2026', "KODE TOKO DI DATABASE + TUTORIAL DB DARI AWAL — permintaan pemilik: database v5 yang sudah dibuat tetap dipakai ATAU dibuat dari awal, asal KATEGORI LENGKAP + KODE TOKO kedeteksi semua. (1) KOLOM kode_toko BARU di skema MySQL (VARCHAR 8 + index idx_kode_toko) — 28 kode reseller induk basmallahperdana.com tersedia sungguhan di DB, bukan hitungan sesaat; dump v8.5 regenerasi penuh 12 kolom (verifikasi crc PHP=Python=MySQL: 081311666616→GN; distribusi merata ~6.400/kode); (2) UPGRADE MULUS untuk DB v5 yang sudah ada: database/upgrade-v5-ke-v85.sql (ALTER + UPDATE ELT(CRC32(nomor)%28+1,...) — tanpa re-import, tanpa data hilang); (3) CHIP 🏪 kode toko di kartu katalog, halaman detail nomor, dan hasil pencarian instan (kolom ke-8 chunk); (4) hasil instan + sqlite (sp_db) ikut membawa kode; (5) tutorial baru PANDUAN-DEPLOY-v8.5.0.md: jalur A DB dari awal (rekomendasi) dan jalur B upgrade v5; (6) regression penuh: SELECT mysql +kode_toko, kartu/detail/instan menampilkan 🏪, filter dropdown Kode, 10 kategori, tema, WA, sitemap 9 chunk. config 8.5.0"],
    ['🗄️ v8.2.0', '29-11-2026', "RESTORASI FULL DATABASE + BUGFIX DEPLOY — permintaan pemilik: kembalikan full database kode toko dari basmallahperdana.com (bukan 600). PENYEBAB AKAR ditemukan: config storage=mysql namun impornya belum dilakukan → fallback diam-diam ke CSV 600 (desain anti-crash v5.1.0), ditambah sw.js TIDAK ADA di repo sehingga registrasi SW gagal dan deploy lama menempel di cache browser — membuat tema/widget/pencarian tampak rusak. FIX: (1) search index direbuild dari dump lengkap database/numbers-mysql-full.sql = 177.855 nomor → 89 chunk × 2000 (assets/search, lazy-load sampai 12 hasil; markup berjenjang persis helpers.php — verifikasi 1.000.000→1.120.000 kembar 12%); (2) numbers.sqlite (sp_db) 177.855 + test-mysql-schema.sqlite untuk SP_MYSQL_TEST_DSN; (3) sw.js SUNGGUHAN network-first HTML + aset SWR + offline.html berbranding + hapus cache lama (deploy baru langsung tampil); (4) tema anti-flash inline di head (localStorage sebelum CSS — akar 'tema tidak jalan' di deploy basi); (5) banner versi konsol + CSS v17/JS v26; (6) .htaccess memory_limit 512M (mod_php, IfModule) + docs/mysql-mode.md SOP impor phpMyAdmin 4 langkah + troubleshooting; (7) scripts/sp_build_sqlite.py + sp_build_search.py masuk repo. UJI JALUR MYSQL PENUH LOKAL (DSN sqlite): home 200 + statistik 177.855 count-up, katalog 1,2s, /nomor/90000 200, sitemap-nomor 9 chunk, pencarian instan '88' → 13 hasil live, tema dark→light, panel WA terbuka. config 8.2.0"],
    ['🛠️ v8.1.1', '29-11-2026', "AUDIT FINAL + BUGFIX — audit menyeluruh lint/E2E/i18n/JSON-LD/XSS/data/browser menemukan & memperbaiki 3 bug: (1) sitemap segmen tak dikenal mengoutput XML rusak (prolog + teks + status 200 — bisa diindeks bot) kini 404 bersih sebelum output; (2) chunk nomor di luar rentang sama kelasnya — kini 404 pre-output; (3) animasi count-up statistik beranda v8 MATI TOTAL karena JS menarget [data-count] yang tak pernah dirender markup — kini 4 statistik beranda membawa data-count dan teranimasi 0→target saat terlihat (fallback no-JS tetap). Auditor i18n definitif (paritas 10 bahasa via JSON flatten): 692 kunci/bahasa identik, 399 kunci statis tersedia, NIHIL gap; audit rute 70+ URL + 9 bahasa × 3 rute: NIHIL error/warning; XSS 2 vektor aman; JSON-LD valid; dataset sehat. config 8.1.1; README full rewrite (arsitektur+fitur+animasi+deploy+QA); WORKLOG penutup proyek"],
    ['💬 v8.1.0', '29-11-2026', "WIDGET WHATSAPP LIVE CHAT — FAB melayang kanan-bawah (gradien hijau WA, pulse ring, badge unread) → panel chat: header admin online (gradien #128C7E→#075E54, avatar emas, dot hijau), gelembung sapaan + jam, 5 chip pertanyaan cepat (harga/budget/cicilan & tawar/korporat/hadiah), input bebas + tombol kirim (indikator mengetik 3 titik lalu buka wa.me), KONTEKS OTOMATIS: saat di halaman /nomor pesan WA otomatis menyertakan 'Nomor yang saya lihat: {n} — URL', badge unread hilang setelah buka, Escape menutup, aria-expanded/aria-label lengkap; posisi kanan-bawah bebas (sp-live & sp-co di kiri; RTL mirror ke kiri); CSS-first tanpa library, hormati prefers-reduced-motion, tema terang/gelap, print hidden; i18n grup 'wac' 10 bahasa penuh; CSS v16/JS v25; config 8.1.0"],
    ['👑 v8.0.0', '29-11-2026', "MAHAKARYA — GABUNGAN 10 FITUR TERKAYA INDUSTRI: SKOR CANTIK 0-100 (deterministik dari kembaran/urutan/ekor/kelangkaan digit, badge di kartu + halaman nomor, sort 'Paling Cantik'), /peruntukan (cek kecocokan numerologi tanggal lahir × nomor — rumus transparan, 3 aspek rezeki/karier/jodoh, rekomendasi 3 nomor NYATA katalog, FAQ JSON-LD, share WA), E-SERTIFIKAT /sertifikat (print-ready A4, seri SP-ymd-id, QR verifikasi via link, noindex), SIMULASI CICILAN (tenor 3/6/12 bulan realtime), TAWAR HARGA (WA prefilled 90%, batas jujur), TICKER LIVE (marquee pesanan terbaru di bawah header, CSS-only, pause hover, mati di reduced-motion), PATTERN BUILDER visual (slot digit awalan/tengah/ekoran → query wildcard), URGENSI STOK NYATA (kategori/operator: '{n} nomor tersisa'; nomor: jumlah dilihat real), ItemList JSON-LD katalog+kategori, IMAGE SITEMAP (semua kartu OG), footer nav 🔮 Peruntukan; ANIMASI RINGAN CSS-first: scroll progress bar emas, count-up statistik, tilt 3D kartu hero, shimmer CTA; i18n 10 bahasa penuh (grup score/urg/cicil/tawar/ticker/build/prt/cert); CSS v15/JS v24; footer Super App v.8"],
    ['🌟 v7.0.0', '29-11-2026', "SEO FULL POWER + PENGUNJUNG LIVE — konsilium dewan pakar SEO dunia: schema Store/LocalBusiness sitewide (NAP + jam buka + rentang harga utk pencarian lokal), protokol IndexNow aktif (kunci publik + ping Bing/Seznam/Yandex setiap URL baru), llms.txt utk pencarian era-AI (ChatGPT/Perplexity/Gemini membaca struktur situs), robots.txt /api/ terlarang; WIDGET PENGUNJUNG LIVE — /api/live sesi anonim 3 menit tanpa IP/kuki pelacak + badge hijau realtime kiri-bawah refresh 45 detik; NOTIFIKASI CHECKOUT TERBARU — kartu sosial bukti tiap 1 menit dari 100 data pesanan nomor cantik (30 dari katalog asli + 70 pola bangkitan, nama ter-masking), i18n penuh 10 bahasa; cache-buster CSS v14 & JS v23; semua halaman tetap terindeks penuh Google (canonical + hreflang + sitemap + og + JSON-LD Product)."],
    ['🚀 v6.5.0', '29-11-2026', "RILIS BISNIS NYATA — seluruh jejak 'demo' dibersihkan dari situs (banner, FAQ 10 bahasa, label sumber, disclaimer, CSS/JS); rekening resmi RAHMADINI (persis halaman Pembayaran basmallahperdana.com) tampil di /cara-pembelian & /kontak dengan tombol salin + panduan anti-fraud; modul marketplace TikTok Shop · Shopee · Tokopedia · Lazada disiapkan (chip 'Segera', aktif saat tim IT mengisi config); SEO FULL-ENGINE v6.5 — konsilium 46 dewan pakar: robots meta Google Rich Results (max-image-preview:large), hreflang self-referencing + x-default penuh 10 bahasa, og:locale:alternate, JSON-LD Organization diperkaya (NPWP, alamat, contactPoint WA, parentOrganization grup induk, sameAs marketplace), meta verifikasi Google Search Console & Bing Webmaster & Yandex siap tempel di config, robots.txt per-bot (Googlebot/Bingbot/Yandex/DuckDuck/Applebot + crawl-delay SEO tools), cache-buster CSS v13 & JS v22; polish warna korporat rapi — kartu rekening & marketplace menyatu dengan sistem desain; regresi + i18n + struktur LOLOS."],
    ['👑 v6.0.0', '21-11-2026', "SUPER APP SEMESTA PERDANA — nama PT mengikuti NPWP resmi (PT Solusi Digital Manajemen Internasional), mode siang bebas hitam → ungu royal (audit kontras 33/33 AA), footer upgrade (badge Super App + blok legal NPWP + grup induk & situs resmi), kode toko 28 persis induk basmallahperdana.com, i18n 10 bahasa, CSS v12."],
    ['🗄️ v5.1.0', '07-03-2027', "MODE MYSQL PENUH — seluruh 177.855 nomor tampil dari database MySQL (impor phpMyAdmin, fallback CSV otomatis tak pernah patah) + bug bash besar: parse error header & 10 file bahasa, judul A/B, panel admin, sitemap streaming, suite uji portabel. Panduan deploy cPanel v6 menyertai."],
    ['✨ v5.0.0', '06-03-2027', "AURUM NOVA — redesign futuristik penuh pasca-rilis 99: aurora kosmik hidup, kaca premium, tipografi Sora, hologram emas, fokus foton, bintang violet — 477 selector di-perbarui tanpa mengubah satu class HTML."],
    ['🏆 v4.99.0', '06-03-2027', "RILIS SEMPURNA 'SEMESTA 99' — 99 hari penuh: 40 halaman, 10 bahasa, PWA, pencarian instan, audit keamanan/SEO/performa otomatis (±250 asersi hijau), analitik tanpa IP/kuki, SOP & handover lengkap. Terima kasih mitra & pelanggan!"],
    ['v4.98.0', '05-03-2027', 'Polish visual akhir: audit konsistensi token emas + normalisasi ikon + cache-buster CSS.'],
    ['v4.97.0', '04-03-2027', 'Feature freeze + regresi penuh: 10 suite otomatis hijau (±250 asersi).'],
    ['v4.96.0', '03-03-2027', 'Legal konten: inventaris lisensi + LICENSE PT + pengingat QRIS merchant wajib.'],
    ['v4.95.0', '02-03-2027', 'Optimasi biaya: struktur tahunan + matriks CDN + 5 hemat nyata.'],
    ['v4.94.0', '01-03-2027', 'Bug bash: CTA WhatsApp di landing operator (temuan UAT) + kalibrasi uji.'],
    ['v4.93.0', '28-02-2027', 'UAT 5 persona di alur kode nyata — 3 gesekan diklasifikasikan jujur.'],
    ['v4.92.0', '27-02-2027', 'Simulasi pemulihan bencana: backup → korupsi → restore → verifikasi hash LOLOS + runbook.'],
    ['v4.91.0', '26-02-2027', 'Handover: checklist serah terima + kurikulum 3 sesi pelatihan + naskah video.'],
    ['v4.90.0', '25-02-2027', 'SOP operasional end-to-end (booking, serah terima, refund, eskalasi).'],
    ['v4.89.0', '24-02-2027', 'README final: instalasi, konfigurasi, operasional, arsitektur data.'],
    ['v4.88.0', '23-02-2027', 'Rapikan arsitektur: 93 fungsi 0 kode mati + konvensi terdokumentasi.'],
    ['v4.87.0', '22-02-2027', 'Audit performa & aksesibilitas 17 butir + focus-visible + aria-label tombol ikon.'],
    ['v4.86.0', '21-02-2027', 'Audit SEO 8 butir: sitemap Fase 6, robots /admin, 6 halaman yatim bertaut.'],
    ['v4.85.0', '20-02-2027', 'Audit keamanan OWASP: TEMUAN KRITIS /admin tanpa kunci DIPERBAIKI (fail-closed) + security headers.'],
    ['v4.84.0', '19-02-2027', 'Rilis stabil Fase 6 — Growth & Brand tuntas (14 fitur, E2E 13 kasus).'],
    ['v4.14.0', '28-11-2026', 'Rilis stabil Fase 1 — sitemap tersegmentasi, atribusi sumber, backup mingguan, halaman versi publik ini.'],
    ['v4.13.0', '28-11-2026', 'Backup mingguan otomatis ke branch backup (data, konfigurasi, worklog).'],
    ['v4.12.0', '28-11-2026', 'Atribusi sumber resmi basmallahperdana.com groups di katalog.'],
    ['v4.11.0', '28-11-2026', 'Optimasi aset: font CSS non-render-blocking, trim weight tak terpakai, preload CSS.'],
    ['v4.10.0', '28-11-2026', 'Audit Core Web Vitals statis (LCP/CLS/INP) + dokumen temuan.'],
    ['v4.9.0',  '28-11-2026', 'JSON-LD Product/Offer diperkaya: sku, brand, seller, priceValidUntil.'],
    ['v4.8.0',  '28-11-2026', 'Meta description unik per kategori & operator.'],
    ['v4.7.0',  '28-11-2026', 'Sitemap terpisah per segmen + chunking nomor + ping mesin pencari.'],
    ['v4.6.0',  '28-11-2026', 'Halaman 500 berbranding + saran pencarian populer di 404.'],
    ['v4.5.0',  '28-11-2026', 'Monitoring sumber + alert Telegram (gerbang anjlok >10%).'],
    ['v4.4.0',  '28-11-2026', 'Histori harga + badge harga turun di kartu nomor.'],
    ['v4.3.0',  '28-11-2026', 'Dedup nomor bersih antar batch.'],
    ['v4.2.0',  '28-11-2026', 'Validasi format nomor otomatis (40 prefix resmi 6 operator).'],
    ['v4.1.0',  '28-11-2026', 'Panel kesehatan data /admin.'],
    ['v4.0.0',  '27-11-2026', 'Aurum Motion — 8 animasi ringan berbranding emas + chip versi.'],
    ['v3.x',    '11-2026',    'Multibahasa 10 bahasa + footer branded premium + auto-update mingguan.'],
    ['v2.0',    '11-2026',    'Aplikasi PHP penuh + katalog real-time 177.855 nomor.'],
    ['v1.0',    '11-2026',    'Pratinjau statis 824 halaman.'],
];
?>
<?= page_hero(e($vt[0]), e($vt[1]), e($vt[2]), true) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [e($vt[0]), '']]) ?>
  <div class="versi-list reveal">
    <?php foreach ($riwayat as $r): ?>
    <div class="versi-row">
      <span class="v-chip" style="margin:0"><?= e($r[0]) ?></span>
      <span class="versi-tgl"><?= e($r[1]) ?></span>
      <span class="versi-judul"><?= e($r[2]) ?></span>
    </div>
    <?php endforeach; ?>
  </div>
  <p class="m-note" style="margin-top:22px">Detail lengkap setiap versi: <a href="<?= e(canonical_url('/riwayat-versi')) ?>" style="color:var(--gold2)">WORKLOG.md</a> di repositori — sumber kebenaran seluruh perubahan, sesuai Roadmap 99 (Hari 99: rilis SEMESTA 99).</p>
</div>
<?php layout_footer($page); ?>
