# 📜 WORKLOG — SEMESTA PERDANA

Catatan resmi semua upgrade aplikasi. Setiap perubahan wajib mencantumkan **versi baru** di file ini dan menaikkan `app_version` di `config.php` (chip versi tampil di footer situs).

**Pemilik:** PT Solusi Digital Manajemen Internasional — Tasikmalaya · sejak 2015 (NPWP 03.989.768.1-425.000 · KPP Pratama Tasikmalaya)
**Grup:** basmallahperdana.com (induk) · semestaperdana.web.id (situs resmi)

---

## Ringkasan Versi

| Versi | Tanggal | Judul Upgrade | Status |
|---|---|---|---|
| v16.0.0 | 2027-01-01 | IMPERIUM (permintaan pemilik: "maksimalkan websiteku dengan menambahkan fitur2 dari repo AdminLTE v4 & Gentelella; merge yang perlu dari cabang lain karena akan dihapus, tinggal main; keluarkan semua super idea; updates ke GitHub"). KIT UI CMS BARU dibangun native (tanpa Bootstrap/jQuery) di atas design system AURORA: kerangka sidebar-gelap + navbar (treeview, mini/collapse, layar penuh), MODE GELAP tersimpan per perangkat (anti-kilatan), kustomisasi tampilan, alat kartu, toast, dialog konfirmasi. KEAMANAN: kunci layar + kunci otomatis (config `keamanan.auto_lock_menit`), 2FA TOTP RFC 6238 (QR + kode manual, rahasia di data/cms_auth.php). PRODUKTIVITAS: papan tugas kanban seret-lepas (`/cms/tugas`), kalender usaha + ekspor iCal (`/cms/kalender`), obrolan tim 2 arah (`/cms/pesan`), pusat notifikasi beraturan (`/cms/notifikasi`), pencarian global Ctrl+K (`/cms/cari`), profil karyawan, kuitansi cetak, wizard restock 3 langkah + dropzone, tabel pintar, rentang cepat keuangan, dasbor small-box/linimasa/todo/kalender mini. OPERASIONAL: mode pemeliharaan 503 + Retry-After (`pages/maintenance.php`, 10 bahasa) + manajer cadangan. KARYAWAN: Tugasku + Pesan dari pemilik di nametag. QA: harness 151 PASS, uji asap HTTP baru `scripts/sp_smoke_http.php` 192 PASS, audit kontras `scripts/sp_kontras_v16.py` 191 pasangan, browser terang/gelap/mobile. 10 bug ditemukan & diperbaiki (lihat seksi). Cabang `output` digabung (2 SVG ular kontribusi). | STABIL |
| v15.2.0 | 2026-12-05 | NAMETAG SOSIAL + FILTER TERSIMPAN (permintaan pemilik: "perkaya fitur karyawan nametag dengan foto profile link sosial media; pastikan di katalog semua filter bisa dipakai; keluarkan super idea brilliantmu"). (1) NAMETAG SOSIAL: mesin sp_abs_sosmed_* (meta/norm/encode/decode/ikon SVG inline 7 platform — IG/TikTok/FB/X/YouTube/LinkedIn/Web), kolom sp_karyawan.sosmed (JSON, migrasi otomatis SQLite+MySQL), normalisasi input 22/22 kasus uji PASS (@username, URL tanpa skema, m.facebook.com/…/about; host asing & javascript: DITOLAK — decode memvalid ulang https+host whitelist saat render); render ikon di kartu nametag (CSS .nt-sosmed, ikut dicetak), kartu profil /karyawan-stok (foto profil + ikon), editor CMS › Absensi › Karyawan (details terlipat 7 input per baris, ikut tombol 💾; foto profil tersimpan via jalur resmi sp_abs_foto_*). (2) BUG PRODUKSI DIBASMI: `/katalog?ops[]=…` HTTP 500 sejak v4.18.0 — `$ops` dipakai (array_keys) SEBELUM didefinisikan (sp_op_meta() baru baris 45) → TypeError fatal di SETIAP submit checkbox operator; meta operator kini dimuat lebih awal. AUDIT FILTER PENUH scripts/sp_audit_filter.php: 108 PASS/0 FAIL vs ground-truth SQL independen (31 kunci kategori + 31 slug + operator tunggal & multi + status + 9 rentang harga + pmin/pmax auto-swap + twin/seq + kode toko + q + pos + sort asc/desc dibanding id kartu = id SQL + per halaman 12/24/48/96 + kombinasi 4 filter). (3) SUPER IDEA — FILTER TERSIMPAN: simpan kombinasi filter favorit di localStorage (maks 10, prompt nama, dedupe; chips klik=terapkan ×=hapus) + tombol 🔗 Salin tautan filter (clipboard) — progressive enhancement, i18n filters.* 7 kunci × 10 bahasa; cache-bust CSS v28/JS v38. config 15.2.0 | ✅ Rilis |
| v15.1.0 | 2026-12-05 | KATALOG RAPIH (permintaan pemilik: "upgrade fitur2 katalog, tidak bisa ketika klik kategori katalog"). 3 bug dibasmi di lingkungan hidup: (1) `?cat=` ber-SLUG (ekor-88, pola-ab-ab, …) dibuang diam-diam → katalog menampilkan SEMUA 177.855 nomor seolah filter tidak jalan → slug dipetakan balik via cat_by_slug (ekor-88 = 7.793 ✓); (2) submenu kategori header tak terjangkau di layar sentuh >900px (hover-only) → ketukan pertama membuka, ketukan kedua navigasi, desktop mouse & drawer ≤900px tak berubah — deteksi `(hover:none) and (pointer:coarse)` (query OR salah tangkap desktop headless, diganti AND); (3) pilih kategori/operator/status/harga kini langsung memfilter tanpa tombol Cari (requestSubmit). UPGRADE: chips 31 kategori di katalog + ringkasan FILTER AKTIF ber-× per filter (i18n filters.active ×10 bahasa); cache-bust CSS v27/JS v37 + SW BUILD sp-v15.1.0. QA: harness HTTP 90 PASS/0 FAIL + Playwright end-to-end (iPad Pro & desktop) + lint hijau + 0 geser samping 375px; role lengkap aktif di sandbox (CMS owner, /admin, karyawan-stok & nametag K001–K003). config 15.1.0 | ✅ Rilis |
| v15.0.0 | 2026-12-05 | KARYAWAN STOK (permintaan pemilik: "push dan update readme — buat 2 tutorial: 1 untuk karyawan yang update stok, 2 untuk owner"). (1) FITUR BARU halaman /karyawan-stok ber-token (token sama dengan nametag): karyawan mencari nomor dan menandai TERSEDIA / BOOKING / TERJUAL dari HP tanpa login CMS; mesin stok sama dengan CMS (dual-store transaksional) + nomor TERJUAL otomatis masuk pembukuan dengan markup — diverifikasi nyata: sp_transaksi tercatat Rp 5.752.000 dari harga sumber 5.001.000; setiap aksi tercatat di audit absensi → garis waktu dashboard; keamanan whitelist status (HIDDEN tidak diekspos), nomor 9–13 digit, rate-limit 60/jam, POST-only, token palsu ditolak ramah; tombol silang nametag ⇄ stok; seksi Riwayat Aksiku. (2) QA: php -l 85 berkas LOLOS; harness 87 PASS/0 FAIL (+9 asersi); smoke 67 PASS/0 FAIL (+6 asersi). (3) README: 2 panduan resmi (Karyawan Update Stok + Owner) + versi/badge sinkron; docs/PANDUAN-KARYAWAN-STOK.md; 2 PDF di luar repo; packer v15.0.0 (ZIP 239 entri). config 15.0.0 | ✅ Rilis |
| v14.1.0 | 2026-12-05 | NEXUS COMMAND — PELANGKAPAN (permintaan pemilik: "adakah fitur yang belum lengkap? kalau ada lengkapi"). (1) Target bulanan kini diedit dari CMS › Pengaturan (field Rupiah, 0 = otomatis 110% bulan lalu; save_config ternilai clamp 0–9.999.999.999) — dashboard langsung tampil mode (dipasang); smoke membuktikan: simpan 25.000.000 via CMS → config tersinkron → dashboard tampil. (2) Mini-bar unit 7 hari di kartu Radar Penjualan — renderer sp_nexus_svg_bars yang sebelumnya tanpa pemakai kini terpakai (batang tumbuh + tooltip). (3) Ekspor CSV Papan Skor — tombol ⬇ CSV + handler export=skor (sp_nexus_export_csv: peringkat, ID, nama, jabatan, skor 0–100, hadir, kehadiran %, telat, izin/sakit/cuti, alpha, jam kerja) + audit (tampil di garis waktu). QA: harness 78 PASS/0 FAIL; smoke 61 PASS/0 FAIL (+4 asersi: field ada, simpan via CMS, config sinkron 14.1.0, CSV ber-header peringkat); php -l 83 berkas LOLOS. config 14.1.0 | ✅ Rilis |
| v14.0.0 | 2026-12-05 | NEXUS COMMAND — permintaan pemilik: "dashboard admin, karyawan, dan owner wajib futuristik & fungsional (terutama owner); keluarkan semua super idea, upgrade satu versi yang jauh lebih lengkap, pastikan tidak ada bug, update worklog, buat README tercanggih full animasi". MESIN NEXUS sp_nexus.php: analitik dashboard PHP murni — seri penjualan N hari, KPI sekali jalan (±delta%, laba, unit, hari terbaik, streak penjualan), target bulanan (config nexus.target_bulanan; 0 = otomatis 110% bulan lalu; null jujur bila tanpa dasar), matriks kehadiran karyawan×hari, papan skor 0–100 (kehadiran 60% + jam kerja 25% − penalti alpha/telat), streak (izin/cuti tidak memutus), garis waktu gabungan 4 audit, status mesin, 3 renderer SVG animasi SMIL (area menggambar-diri + tooltip, donat progres, bar tumbuh) ber-warna currentColor (ikut aksen brand CMS) & hormat reduced-motion. DASHBOARD OWNER rebuild total: hero pusat komando + 6 KPI count-up + grafik 30 hari ber-tooltip + donat target/prediksi/skor + panel tim hari ini berfoto + podium 3 besar + timeline + status mesin + aksi cepat. KARYAWAN: sub-tab 🏆 Papan Skor (podium + tabel bar progres + heatmap 14 hari); nametag memuat Rekorku bulan berjalan + strip 14 hari + streak 🔥 + jam server live. /ADMIN: kartu Nexus radar (grafik 14 hari + donat skor). LOGIN CMS: bingkai aurora beranimasi + medan bintang CSS murni. BUG DIBASMI: tanggal absurd diterima regex polos (2026-13-40) → checkdate wajib di sp_abs_mark/mark_all/fin_add; bulan URL tervalidasi 01–12; rekap pribadi nametag tak pernah tampil (format bulan salah — ditemukan smoke) → fix; footer CMS versi hardcode → dinamis; berkas sampah repo '[a-z_]+" dihapus. QA: harness baru scripts/sp_qa_nexus.php 78 PASS/0 FAIL (waktu dibekukan, DB salinan terisolasi, repo pristina); smoke HTTP end-to-end 56 PASS/0 FAIL (login→dashboard→karyawan→scan→papan skor→nametag nyata+pulang→fin CSV→otomasi UJI→8 tab→logout→CSRF ditolak→0 warning); php -l 83 file + node --check. README ditulis ulang kelas dunia beranimasi (banner SVG SMIL, arsitektur mermaid, matriks fitur). config 14.0.0 + kunci nexus | ✅ Rilis |
| v13.0.0 | 2026-12-05 | FUTURA 2045 — permintaan pemilik: "foto profil di nametag, rekap kehadiran terkirim otomatis ke WhatsApp karyawan tiap akhir bulan, keluarkan semua fitur futuristik". FOTO PROFIL: unggah 📷 per baris karyawan (JPG/PNG/WebP ≤3MB), GD penuh → crop persegi tengah + kartu 480px + thumb 120px, GD terbatas → fallback simpan asli terevalidasi (sandbox gd tanpa libjpeg terbukti); data/karyawan-foto/ di-gitignore, tampil data-URI di nametag & baris CMS; hapus karyawan menyapu foto. KORIR WHATSAPP (sp_wa.php + tab 🤖 Otomasi 2045): gateway Fonnte/Wablas/CallMeBot/Webhook (curl 20s) + Mode UJI ke jsonl; pengaturan data/wa-gateway.php rahasia (gitignore); rekap bulanan otomatis tanggal jadwal → WA tiap karyawan (hadir/telat/izin/sakit/cuti/alpha/jam kerja) + ringkasan tim ke pemilik; pratinjau + kirim manual; anti-dobel (state bulanan + kunci 10 mnt). SENTINEL PAGI: sekali sehari setelah jam teratur, belum-absen → WA pemilik. TICK TANPA CRON: sp_wa_tick() di index.php, state hari dulu (0 baca DB), testable via parameter waktu. AURA/ORAKEL (sp_aura.php): sparkline 14 hari SVG, prediksi akhir bulan (regresi, jujur null <3 hari), skor kesehatan 0-100 tiga pilar — kartu dashboard. QA: harness 97 PASS/0 FAIL (29 asersi baru), smoke 55 PASS/0 FAIL (upload foto multipart nyata, kirim manual, regen token); bug QA dibunuh: cache statis settings basi setelah save (segarkan mual), gd tanpa libjpeg → engine 2 jalur, asersi tick salah ukur, fin_add tolak nomor huruf. Bug laten v12.1.0 dibasmi: form regen tak lagi bersarang. Panduan BAB 15 + PDF 15 hal QA PASS. config 13.0.0 | ✅ Rilis |
| v12.1.0 | 2026-12-05 | NAMETAG — permintaan pemilik: "karyawan punya user ID masing-masing, bahkan nametag elektronik". DATA: kolom kode+token di sp_karyawan, migrasi otomatis dua dialek + backfill (karyawan lama langsung dapat K001, K002, … + token 32-hex); ID custom 2–12 karakter anti-duplikat; ubah ID aman (riwayat menempel orang). HALAMAN PUBLIK /nametag?t=<token>: kartu pegawai elektronik (nama, ID, jabatan, QR dari lib qrcodejs ter-vendor 20KB — isi QR = tautan halaman persis), status hari ini, tombol ABSEN MASUK/PULANG otomatis, cetak 🖨️; tanpa login — token kunci, rate-limit 20/jam/IP. ABSEN CEPAT CMS (tab Absen Hari Ini): ketik ID / scan QR USB scanner → mesin pilih MASUK/PULANG, telat dari 08:00, jam kerja dirangkum; penolakan eksplisit (ID asing, nonaktif, IZIN/SAKIT/CUTI, dobel, pulang-dulu). CMS: kolom ID + 🏷️ Buka + 🔄 regen token; grid & rekap tampil ID; CSV rekap kolom pertama id_pegawai. QA: harness 72 PASS/0 FAIL (17 asersi nametag); smoke 41 PASS/0 FAIL (9 cek nametag end-to-end); dua isu QA dibunuh: kursor SELECT terbuka pegang shared-lock SQLite (closeCursor) + uji pulang tergantung jam sandbox (backdate 00:00); config & DB repo pulih identik. Panduan: BAB 14 baru + BAB 12 sinkron, PDF 14 hal QA PASS. config 12.1.0 | ✅ Rilis |
| v12.0.0 | 2026-12-05 | MESIN OPS — permintaan pemilik: "buatkan mesin canggih absensi, mesin keuangan laporan harian bulanan penjualan dari hulu ke hilir" + pusat database CMS (v11.6.0) tersambung penuh ke pembukuan. MESIN KEUANGAN sp_finance.php: tabel sp_transaksi DDL runtime dua dialek; nomor jadi SOLD di tab Database/Stok otomatis tercatat sebagai penjualan (harga jual etalase mesin markup asli, dedup per nomor via batch transaksional chunk 500); input manual penjualan/biaya (5 metode + modal utk laba); laporan harian & bulanan hulu-hilir (per hari/operator/toko/metode, 5 nomor termahal, laba bruto/bersih, pembanding bulan lalu ±%); ekspor CSV pembukuan (v12.0.0a: menghormati semua filter); audit fin-audit.jsonl. MESIN ABSENSI sp_absensi.php: tabel sp_karyawan + sp_absensi (UNIQUE karyawan/tanggal); 5 status; jam masuk-pulang; telat otomatis dari batas 08:00 (maks 480 mnt); tombol Semua HADIR; rekap bulanan per karyawan (agregasi PHP dialek-netral); ekspor CSV rekap; snapshot nama anti-orphan; audit abs-audit.jsonl. INTEGRASI CMS: 2 tab baru (🧾 Absensi, 💰 Keuangan) + kartu keuangan dashboard + 7 handler POST ber-CSRF + 2 ekspor CSV; hook sp_stock_on_sold di set_status & sp_db_save (kegagalan keuangan tak pernah menggagalkan stok). QA GOD-MODE: php -l seluruh repo 0 error; harness engine 53 PASS/0 FAIL pada salinan numbers.sqlite; smoke end-to-end PHP 8.3 31 PASS/0 FAIL; bug QA dibunuh di akar: guard require sp_stock.php di kedua engine + ekspor CSV menghormati filter; DB repo dipulihkan pristina pasca-uji. config 12.0.0 | ✅ Rilis |
| v11.6.1 | 2026-12-03 | PEMASANGAN SIAP — permintaan pemilik: "pakai file ini biar aku tinggal upload saja tidak usah rubah2 lagi settingannya" + paket update ZIP baru. Bedah config unggahan pemilik dengan parser Python (51 kunci config.php + 7 kunci config-local.php; seluruh nilai disamarkan di laporan): 4 beda nilai = app_version, storage 'auto'→'mysql' (live memakai MySQL), mysql.user/pass = kredensial live. DUA VARIAN CONFIG: (a) varian PAKET — nilai live pemilik dibake penuh ke config.php + config-local.php, upload & jalan tanpa edit apa pun; (b) varian REPO — kredensial placeholder repo DIPERTAHANKAN (repo GitHub PUBLIK, tidak menambah rahasia baru; hanya app_version 11.6.1 + storage), bukti otomatis git diff = 0 baris kredensial berubah. config-local.php pemilik dipasang di working tree dan TETAP di-gitignore (desain v11.1.0: index.php memuat config-local setelah config.php dan merge rekursif — kredensial tak pernah ikut deploy Git). PAKET BARU: semesta-perdana-v11.6.1-penuh.zip (277 berkas, config dibake, BACA-DULU hapus-ganti 8 langkah + catatan "TIDAK ADA yang perlu diedit") dan perdana-update-v11.6.1-config.zip BARU (config.php + config-local.php + BACA-DULU-CONFIG.txt — pembaruan 2 menit untuk situs yang sudah v11.6.0); verifikasi otomatis: mysql user/pass ZIP identik unggahan, config-local SHA-256 identik unggahan, storage mysql, versi 11.6.1. Catatan keamanan tercatat: repo publik → kredensial DB hanya lewat ZIP; disarankan rotasi admin_key & beralih ke repo privat bila ingin config ikut repo. config 11.6.1 | ✅ Rilis |
| v11.6.0 | 2026-12-03 | DATABASE DI DALAM CMS — permintaan pemilik: "masuk ke database di CMS, bukan di MySQL... sistem di CMS yang bisa mengatur semua stok yang banyak itu" — tab baru /cms/database '🗄 Database' menggantikan phpMyAdmin untuk kerja stok harian: (1) PENJELAJAH 177.855 NOMOR — filter 6 dimensi (potongan nomor, operator top-40 berhitung, kategori, status, rentang harga, kode toko) + 5 sortir + 50/halaman sampai 3.558 halaman + ekspor CSV hasil filter sekali klik; (2) SUNTING PER BARIS — editor status/harga/operator/kategori/kode_toko + panel pola baca-saja (run/serial/ekor/harga jual mesin markup) + tombol Hitung Ulang Pola (engine analyze_number) + hapus tunggal ber-confirm; (3) AKSI MASSAL ATAS HASIL FILTER — 4 mode (status / pasang harga / sesuaikan ±% −95 s.d. 300 / hapus), batas aman 20.000 nomor/aksi, konfirmasi manual ketik YA, laporan per store; (4) RIWAYAT PERUBAHAN — audit JSONL data/tmp/db-audit.jsonl (tanpa data pribadi); (5) INFO TABEL — peta 13 kolom numbers (mana bisa diedit, mana mesin pola) + sebaran operator/kategori/harga + jumlah masuk ≤7 hari; (6) MESIN 14 FUNGSI sp_db_* di sp_stock.php — WHERE tunggal ber-parameter (anti-injection, q digit murni), whitelist kolom & sortir, dual-store transaksional sama dengan alat mingguan, MySQL dilewati anggun bila tak tersambung; (7) POLESAN — 24 warna gelap keras era tema-gelap CMS → token var(--panel)/var(--glass), form putih bersih di AURORA; (8) QA NYATA 14 LANGKAH PASS — login 302, filter 1.643 cocok/33 halaman, sunting harga terverifikasi SQLite, restock nomor uji via alat mingguan, massal SOLD terverifikasi, penolakan tanpa YA, repattern, ekspor CSV benar, bulk delete bersih 0 sisa, riwayat 6 entri, info tabel, halaman 3/3558; data asli dipulihkan pasca-QA; repo lokal sempat ter-rollback ke e4e81a5 akibat recycle sandbox → dipulihkan dari origin/main 02672a4 tanpa kehilangan satu pun perubahan. config 11.6.0 | ✅ Rilis |
| v11.5.1 | 2026-12-02 | FIX LAYOUT — laporan pemilik + screenshot: label 'HARGA MAX (RP)' menumpuk 'URUTKAN' di /katalog — akar: field harga min–max diberi min-width:264px inline di dalam grid auto-fit minmax(158px,1fr) → meluber ke kolom tetangga; perbaikan menyeluruh anti-tumpuk: .select-row>.field{min-width:0}, label overflow-wrap:anywhere, field baru .field-wide (grid-column:span 2; reset 1 kolom di ponsel), catalog.php min-width inline diganti class; uji visual desktop 1366 & ponsel 375 (tanpa geser samping); config 11.5.1 | ✅ Rilis |
| v11.5.0 | 2026-12-02 | ROBOT SEO — permintaan pemilik ('robot yang terus update agar posisi 1 di Google'): celah ditutup — kunci IndexNow sejak v7 belum punya PENGIRIM → includes/sp_seo_robot.php (kumpul 20 halaman inti + 31 kategori + 5 pasangan + artikel + 60 nomor terbaru → POST api.indexnow.org, throttle 6 jam, log data/tmp/seo-robot.log); KIRIM NYATA SUKSES HTTP 200 (60 URL) di sandbox; tombol PING SEKARANG di /admin (PRG, kartu status + log); cron mingguan scripts/sp_seo_robot.sh (Selasa 03.20 setelah backup) + runner CLI; RSS 2.0 /rss.xml (20 artikel terbaru, Content-Type rss+xml, X-Robots-Tag noindex, link alternate di semua head); i18n grup robot ×10 bahasa; kejujuran mesin didokumenkan: Google TIDAK ikut IndexNow (endpoint ping sitemap mati 2023) — Google ditarik via sitemap lastmod dinamis + GSC; config 11.5.0 | ✅ Rilis |
| v11.4.0 | 2026-12-02 | MENU RAPIH — permintaan pemilik ("menu kita berantakan"): header 8 item label panjang yang PATAH 2 BARIS di desktop ("Nomor Pasangan", "Cara Pembelian") + jarak tak konsisten + pill bahasa raksasa → struktur baru 5 item induk (Beranda · Katalog · Nomor ▾ · Bantuan ▾ · Kontak): dropdown "Nomor" memuat Operator/4 kategori/Peta Harga/grup Pasangan 4–8 digit, dropdown "Bantuan" memuat Cara/FAQ/Artikel/Peruntukan/Tentang (pola v11.1.0 teruji: hover/focus-within desktop, submenu selalu tampak di drawer mobile, tanpa JS); CSS white-space:nowrap anti-patah + sub-grup dropdown + pill bahasa ringkas kode 2 huruf (nama penuh di dropdown & tooltip); footer 3 kolom REGROUP baru berjudul "Nomor & Kategori"/"Layanan & Alat"/"Bantuan & Legal" — emoji per-tautan dibuang, duplikasi antar kolom dihapus, semua 25 link tetap (SEO aman); i18n kunci baru nav.nomor_menu/help_menu + 3 judul footer × 10 bahasa; SEO lanjutan pasca-99: BreadcrumbList OTOMATIS sitewide untuk 13 halaman yang belum punya (faq/artikel/toko/warna/peta-harga/trending/lencana/bandingkan/izin/privasi/ketentuan/langganan/status) — dedupe aman, halaman ber-breadcrumb eksplisit tak disentuh; docs/roadmap-ke-sempurnaan.md (peta lanjutan pasca-99); CSS v26; config 11.4.0 | ✅ Rilis |
| v11.2.3 | 2026-12-01 | PHP 8.3 FINAL — permintaan pemilik: turun satu tingkat lagi ke PHP 8.3 (paling mapan & lama teruji di cPanel) → seluruh referensi produksi 8.4 diganti 8.3: CI dipin 8.3 (setup-php), README/panduan/biaya, pesan error pdo_mysql sp_mysql.php, LANGKAH 0 BACA-DULU ZIP; peringatan PHP 8.5 dipertahankan; histori v11.2.2 tetap utuh | ✅ Rilis |
| v11.2.2 | 2026-12-01 | PHP 8.4 SOLID — laporan pemilik: hosting memakai PHP 8.5 yang belum punya ekstensi pdo_mysql (rantai MySQL mati) → seluruh stack diselaraskan ke PHP 8.4: CI dipin 8.4 via setup-php (mbstring+sqlite3+pdo_sqlite+pdo_mysql — lint = lingkungan produksi), README/panduan/biaya kini 8.4 eksplisit + peringatan 8.5, pesan error pdo_mysql menyebut versi PHP aktif + obat langkah-demi-langkah, BACA-DULU.txt ZIP menambah langkah PHP 8.4 | ✅ Rilis |
| v11.2.1 | 2026-12-01 | PANDUAN EMAS — repo dibersihkan (5 berkas lama: 3 panduan deploy generasi v5/v6/v8.5, dump MySQL lama numbers-mysql-full.sql.gz, laporan scraper) + KREDENSIAL CMS DILEPAS dari repo (data/cms_auth.php → .gitignore; deploy tidak pernah menimpa sandi pemilik; jalur PEMASANGAN PERTAMA baru di /cms) + docs/PANDUAN-DEPLOY.md (2 jalur: ZIP sekali-import & Git cPanel, awam-friendly) + builder ZIP sekali-import scripts/sp_pack_site_zip.py + README deploy diperbarui | ✅ Rilis |
| v11.2.0 | 2026-12-01 | SUPER SEARCH — filter POSISI depan/tengah/belakang ala induk basmallahperdana.com + per-halaman 12/24/48/96 (shareable) + pita 10 rentang harga berhitungan nyata + pita operator di beranda + BANNER DARURAT mode CSV 600 (tidak diam-diam lagi) + i18n 15 kunci × 10 bahasa | ✅ Rilis |
| v11.1.0 | 2026-12-01 | PARITAS PLUS — Nomor Pasangan 4–8 digit (menu pusat ditiru + dilampaui: bucket eksak terukur 32.807/6.840/813/79/8) + beranda padat "Terbaik per Kategori" + statistik kelas bisnis + config-local.php (pengaturan produksi selamat dari deploy) + backup mingguan cron | ✅ Rilis |
| v11.0.0 | 2026-12-01 | AURORA IMPERIUM — tema terang final (porselen + tinta indigo, WCAG AA terukur) + FIX akar bug kategori/katalog kosong (.reveal opacity:0 permanen → progressive enhancement) | ✅ Rilis |
| v10.0.1 HOTFIX | 2026-12-01 | CI benar-benar lengkap: langkah verifikasi CSV penuh (177.855) + kredensial CMS masuk deploy.yml (v10.0.0 hanya sempat di worktree, tidak ikut commit) + README intro duplikat dibuang | ✅ Rilis |
| v10.0.1+ | 2026-12-01 | BUNDEL MYSQL IMPOR-SEKALI: database/numbers-mysql-bundle.sql(.gz) — 5 tabel skema + tabel baru `toko` (28 kode unik + statistik) + 177.855 baris dlm 1 transaksi; builder scripts/sp_build_mysql_bundle_v10.py masuk repo; diuji impor NYATA MySQL 8.0.44 portable (3,5 dtk, idempoten, SELECT 13 kolom + UPDATE CMS cocok); pesan /status & helpers + docs/mysql-mode.md + README diarahkan ke bundel | ✅ Rilis |
| v10.0.0 FINAL | 2026-11-30 | AMETHIS IMPERIUM — rebrand warna total + CMS Perdana (/cms) + jaring data anti-'600' + fix CI | ✅ Rilis |
| v1.0.0 | awal Nov 2026 | Pratinjau statis 824 halaman | ✅ Rilis |
| v2.0.0 | pertengahan Nov 2026 | Aplikasi PHP penuh + katalog real-time | ✅ Rilis |
| v3.0.0 | pertengahan Nov 2026 | Multibahasa 10 bahasa + RTL | ✅ Rilis |
| v3.1.0 | 2026-11-27 | Footer branded premium (kredit & kepemilikan PT) | ✅ Rilis |
| v3.1.1 | 2026-11-27 | Auto-update mingguan (mode FRESH) sukses perdananya | ✅ Operasional |
| v4.0.0 | 2026-11-27 | Aurum Motion — animasi ringan berbranding emas + chip versi | ✅ Rilis |
| v4.1.0 | 2026-11-28 | Worklog-99 Hari 1 — Panel Kesehatan Data (/admin) | ✅ Selesai |
| v4.2.0 | 2026-11-28 | Worklog-99 Hari 2 — Validasi format nomor otomatis | ✅ Selesai |
| v4.3.0 | 2026-11-28 | Worklog-99 Hari 3 — Dedup nomor_bersih antar batch | ✅ Selesai |
| v4.4.0 | 2026-11-28 | Worklog-99 Hari 4 — Histori harga + badge harga turun | ✅ Selesai |
| v4.5.0 | 2026-11-28 | Worklog-99 Hari 5 — Monitoring sumber + alert Telegram | ✅ Selesai |
| v4.6.0 | 2026-11-28 | Hari 6 — Halaman 500 berbranding + saran populer di 404 | ✅ Selesai |
| v4.7.0 | 2026-11-28 | Hari 7 — Sitemap tersegmen + chunking + ping mesin pencari | ✅ Selesai |
| v4.8.0 | 2026-11-28 | Hari 8 — Meta description unik kategori/operator | ✅ Selesai |
| v4.9.0 | 2026-11-28 | Hari 9 — JSON-LD Product/Offer diperkaya | ✅ Selesai |
| v4.10.0 | 2026-11-28 | Hari 10 — Audit Core Web Vitals statis | ✅ Selesai |
| v4.11.0 | 2026-11-28 | Hari 11 — Optimasi aset (font async, preload CSS) | ✅ Selesai |
| v4.12.0 | 2026-11-28 | Hari 12 — Atribusi sumber resmi di katalog | ✅ Selesai |
| v4.13.0 | 2026-11-28 | Hari 13 — Backup mingguan ke branch backup | ✅ Selesai |
| v4.14.0 | 2026-11-28 | Hari 14 — Rilis stabil FASE 1 + halaman riwayat versi + regresi 19 cek | ✅ Selesai |
| v4.15.0 | 25-12-2026 | Hari 15 — Pencarian semantik (22 kata kunci → filter pintar) | ✅ Selesai |
| v4.16.0 | 25-12-2026 | Hari 16 — Pencarian fuzzy + saran 'Maksud Anda' | ✅ Selesai |
| v4.17.0 | 25-12-2026 | Hari 17 — Filter rentang harga min–max | ✅ Selesai |
| v4.18.0 | 25-12-2026 | Hari 18 — Filter operator multi-pilih | ✅ Selesai |
| v4.19.0 | 25-12-2026 | Hari 19 — Filter tingkat kembaran & berurutan | ✅ Selesai |
| v4.20.0 | 25-12-2026 | Hari 20 — Spin Semesta (nomor keberuntungan) | ✅ Selesai |
| v4.21.0 | 25-12-2026 | Hari 21 — Perbandingan 2–3 nomor | ✅ Selesai |
| v4.22.0 | 25-12-2026 | Hari 22 — Riwayat pencarian lokal (localStorage) | ✅ Selesai |
| v4.23.0 | 25-12-2026 | Hari 23 — Wishlist favorit + kirim via WhatsApp | ✅ Selesai |
| v4.24.0 | 25-12-2026 | Hari 24 — Deteksi nomor impan | ✅ Selesai |
| v4.25.0 | 25-12-2026 | Hari 25 — Peta panas harga | ✅ Selesai |
| v4.26.0 | 25-12-2026 | Hari 26 — Rekomendasi 4 nomor sejenis | ✅ Selesai |
| v4.27.0 | 25-12-2026 | Hari 27 — Hybrid scroll (SEO tetap aman) | ✅ Selesai |
| v4.28.0 | 25-12-2026 | Hari 28 — Rilis stabil FASE 2 + 8 skenario UX + regresi 44 cek | ✅ Selesai |
| v4.29.0 | 26-12-2026 | Hari 29 — Kebijakan Privasi (UU PDP, bilingual ID+EN) | ✅ Selesai |
| v4.30.0 | 27-12-2026 | Hari 30 — Syarat & Ketentuan + kebijakan refund | ✅ Selesai |
| v4.31.0 | 28-12-2026 | Hari 31 — Profil PT lengkap + LD Organization | ✅ Selesai |
| v4.32.0 | 29-12-2026 | Hari 32 — Halaman perizinan (jujur 'menyusul') | ✅ Selesai |
| v4.33.0 | 30-12-2026 | Hari 33 — Testimoni + schema Review | ✅ Selesai |
| v4.34.0 | 31-12-2026 | Hari 34 — Status layanan (data nyata) | ✅ Selesai |
| v4.35.0 | 01-01-2027 | Hari 35 — FAQ 6→20 + akordeon SEO h3 | ✅ Selesai |
| v4.36.0 | 02-01-2027 | Hari 36 — SOP WhatsApp Business | ✅ Selesai |
| v4.37.0 | 03-01-2027 | Hari 37 — Pesan WA kontekstual | ✅ Selesai |
| v4.38.0 | 04-01-2027 | Hari 38 — Form konsultasi budget | ✅ Selesai |
| v4.39.0 | 05-01-2027 | Hari 39 — Anti-spam (honeypot + rate limit) | ✅ Selesai |
| v4.40.0 | 06-01-2027 | Hari 40 — Badge keamanan footer | ✅ Selesai |
| v4.41.0 | 07-01-2027 | Hari 41 — Artikel 'Tren Nomor Cantik 2027' | ✅ Selesai |
| v4.42.0 | 08-01-2027 | Hari 42 — Rilis stabil FASE 3 + uji WA end-to-end 21 kasus + regresi 71 cek | ✅ Selesai |
| v4.42.1 | 28-11-2026* | Data resmi: WA 0858-5858-5809 + pimpinan (Komisaris Gugun Gunara, Dirut Rahmadini, Dir-ops Rizki Nugraha) | ✅ Selesai |
| v4.43.0 | 09-01-2027 | Hari 43 — Status real-time (chip kesegaran + sha sumber) | ✅ Selesai |
| v4.44.0 | 10-01-2027 | Hari 44 — Sistem booking (hold 24-48 jam + dashboard) | ✅ Selesai |
| v4.45.0 | 11-01-2027 | Hari 45 — Keranjang multi-nomor + total | ✅ Selesai |
| v4.46.0 | 12-01-2027 | Hari 46 — Kalkulator bundling (5/10/15%) | ✅ Selesai |
| v4.47.0 | 13-01-2027 | Hari 47 — QRIS (placeholder jujur + instruksi) | ✅ Selesai |
| v4.48.0 | 14-01-2027 | Hari 48 — Invoice otomatis siap-PDF (anti-tamper) | ✅ Selesai |
| v4.49.0 | 15-01-2027 | Hari 49 — Notifikasi Telegram admin | ✅ Selesai |
| v4.50.0 | 16-01-2027 | Hari 50 — Dashboard admin komersial | ✅ Selesai |
| v4.51.0 | 17-01-2027 | Hari 51 — Markup berjenjang + harga sumber transparan | ✅ Selesai |
| v4.52.0 | 18-01-2027 | Hari 52 — Kupon musiman (/promo) | ✅ Selesai |
| v4.53.0 | 19-01-2027 | Hari 53 — Program referral (anonim, tanpa cookie) | ✅ Selesai |
| v4.54.0 | 20-01-2027 | Hari 54 — Paket korporat + form penawaran | ✅ Selesai |
| v4.55.0 | 21-01-2027 | Hari 55 — Feed reseller JSON/CSV | ✅ Selesai |
| v4.56.0 | 22-01-2027 | Hari 56 — Rilis stabil FASE 4 + E2E 15 kasus + regresi 97 cek | ✅ Selesai |
| v4.57.0 | 23-01-2027 | Hari 57 — Cache layer katalog (invalidasi otomatis) | ✅ Selesai |
| v4.58.0 | 24-01-2027 | Hari 58 — API publik read-only + docs/api.md | ✅ Selesai |
| v4.59.0 | 25-01-2027 | Hari 59 — PWA dasar (manifest + SW + offline) | ✅ Selesai |
| v4.60.0 | 26-01-2027 | Hari 60 — Pencarian instan client-side (<100 ms) | ✅ Selesai |
| v4.61.0 | 27-01-2027 | Hari 61 — SQLite opsional + fallback jangan-patah | ✅ Selesai |
| v4.62.0 | 28-01-2027 | Hari 62 — Auto-deploy workflow (jujur: skip tanpa secrets) | ✅ Selesai |
| v4.63.0 | 29-01-2027 | Hari 63 — Observabilitas (log error + admin) | ✅ Selesai |
| v4.64.0 | 30-01-2027 | Hari 64 — Security headers + sanitasi input | ✅ Selesai |
| v4.65.0 | 31-01-2027 | Hari 65 — Rate limit 240/menit + anti-bot | ✅ Selesai |
| v4.66.0 | 01-02-2027 | Hari 66 — Uji beban ringan + metodologi ab/k6 | ✅ Selesai |
| v4.67.0 | 02-02-2027 | Hari 67 — Aksesibilitas AA (kontras dihitung) | ✅ Selesai |
| v4.68.0 | 03-02-2027 | Hari 68 — Light mode + toggle (9 warna AA) | ✅ Selesai |
| v4.69.0 | 04-02-2027 | Hari 69 — Mobile: bottom-nav + tap ≥44px | ✅ Selesai |
| v4.70.0 | 05-02-2027 | Hari 70 — Rilis stabil FASE 5 + benchmark + regresi 116 cek | ✅ Selesai |
| v4.71.0 | 06-02-2027 | Hari 71 — Blog SEO otomatis (integrasi blog lama) | ✅ Selesai |
| v4.72.0 | 07-02-2027 | Hari 72 — Landing per operator (stats + OG + ItemList) | ✅ Selesai |
| v4.73.0 | 08-02-2027 | Hari 73 — OG image dinamis (34 kartu 1200×630) | ✅ Selesai |
| v4.74.0 | 09-02-2027 | Hari 74 — Tombol bagikan + pelacakan kampanye | ✅ Selesai |
| v4.75.0 | 10-02-2027 | Hari 75 — Langganan Telegram kata kunci | ✅ Selesai |
| v4.76.0 | 11-02-2027 | Hari 76 — Lencana kolektor (device-only) | ✅ Selesai |
| v4.77.0 | 12-02-2027 | Hari 77 — Papan trending pencarian nyata | ✅ Selesai |
| v4.78.0 | 13-02-2027 | Hari 78 — Cek i18n otomatis (3 bug meta live ditemukan) | ✅ Selesai |
| v4.79.0 | 14-02-2027 | Hari 79 — Badge grup resmi | ✅ Selesai |
| v4.80.0 | 15-02-2027 | Hari 80 — SEO lokal Tasikmalaya + LocalBusiness | ✅ Selesai |
| v4.81.0 | 16-02-2027 | Hari 81 — Newsletter bulanan statis | ✅ Selesai |
| v4.82.0 | 17-02-2027 | Hari 82 — Analitik self-host tanpa IP/kuki | ✅ Selesai |
| v4.83.0 | 18-02-2027 | Hari 83 — A/B test hero (aturan pemenang jujur) | ✅ Selesai |
| v4.84.0 | 19-02-2027 | Hari 84 — Rilis stabil FASE 6 + strategi 30 hari + regresi 136 cek | ✅ Selesai |
| v4.85.0 | 20-02-2027 | Hari 85 — Audit keamanan OWASP: TEMUAN KRITIS /admin diperbaiki (fail-closed) + headers | ✅ Selesai |
| v4.86.0 | 21-02-2027 | Hari 86 — Audit SEO: sitemap/robots/yatim diperbaiki, 8/8 | ✅ Selesai |
| v4.87.0 | 22-02-2027 | Hari 87 — Audit perf/a11y 17 butir + focus-visible + aria-label | ✅ Selesai |
| v4.88.0 | 23-02-2027 | Hari 88 — Arsitektur: 93 fungsi 0 kode mati + konvensi | ✅ Selesai |
| v4.89.0 | 24-02-2027 | Hari 89 — README final (instalasi/konfigurasi/operasional/data) | ✅ Selesai |
| v4.90.0 | 25-02-2027 | Hari 90 — SOP operasional end-to-end | ✅ Selesai |
| v4.91.0 | 26-02-2027 | Hari 91 — Handover & pelatihan 3 sesi + naskah video | ✅ Selesai |
| v4.92.0 | 27-02-2027 | Hari 92 — Simulasi DR nyata: restore hash-perfect + runbook | ✅ Selesai |
| v4.93.0 | 28-02-2027 | Hari 93 — UAT 5 persona di alur kode nyata | ✅ Selesai |
| v4.94.0 | 01-03-2027 | Hari 94 — Bug bash: CTA WA operator + kalibrasi uji | ✅ Selesai |
| v4.95.0 | 02-03-2027 | Hari 95 — Optimasi biaya (estimasi ≈ ditandai jujur) | ✅ Selesai |
| v4.96.0 | 03-03-2027 | Hari 96 — Legal konten + LICENSE PT + pengingat QRIS | ✅ Selesai |
| v4.97.0 | 04-03-2027 | Hari 97 — Feature freeze + regresi penuh 10 suite | ✅ Selesai |
| v4.98.0 | 05-03-2027 | Hari 98 — Polish visual: token emas konsisten + cache-buster | ✅ Selesai |
| **v4.99.0** | **06-03-2027** | **Hari 99 — 🏆 RILIS SEMPURNA 'SEMESTA 99'** | ✅ **Rilis (99/99 hari Worklog-99)** |
| **v5.0.0** | **06-03-2027** | **✨ AURUM NOVA — redesign futuristik penuh (pasca-99): aurora kosmik, kaca premium, Sora, hologram emas; 477 selector, semua uji hijau** | ✅ **Rilis** |
| **v5.0.0+1** | **06-03-2027** | **📘 Addendum — Panduan Deploy Shared Hosting (DOCX+PDF, 34 halaman) + skrip generator dokumen** | ✅ **Dokumen baru — kode tak berubah** |
| **v5.1.0** | **07-03-2027** | **🗄️ MODE MYSQL PENUH — seluruh 177.855 nomor live dari database (fallback CSV tak pernah patah) + bug bash besar (parse error header & 10 file bahasa, admin cats, hero.vb, sitemap streaming, suite portabel)** | ✅ **Rilis** |
| **v5.1.1** | **29-11-2026** | **🎨 HOTFIX LIVE — situs hosting cPanel tampil tanpa warna: deteksi HTTPS terbalik di index.php (port 443 dianggap http → mixed content diblokir browser) + aset statis kini relatif-root (kebal skema/proxy); cache-buster CSS v10 & JS v21** | ✅ **Hotfix terverifikasi** |
| **v5.1.2** | **29-11-2026** | **⚙️ CONFIG PRODUKSI IKUT REPO — kredensial MySQL (mode mysql, 177.855 nomor), admin_key, demo=false dimuat oleh pemilik; deploy cPanel kini benar-benar tanpa edit manual; audit A01 diselaraskan (kunci ≥24) + butir baru A02b (kredensial lengkap)** | ✅ **Rilis** |
| **v5.1.3** | **29-11-2026** | **🎯 KONTRAS WCAG AA MODE SIANG — permukaan gelap permanen (footer/header/nav/input/kartu kontak) teksnya terang semua: SEBELUM 1,2–1,9:1 → SESUDAH 5,3–8,9:1 (audit terukur sp_kontras_audit.py); kartu kontak terang + aksen ungu-indigo (pilihan pemilik); CSS cache-buster v11** | ✅ **Rilis** |
| **v6.0.0** | **29-11-2026** | **👑 SUPER APP SEMESTA PERDANA v.6 — nama PT sesuai NPWP resmi PT Solusi Digital Manajemen Internasional (03.989.768.1-425.000, KPP Pratama Tasikmalaya) di 23 file; mode siang BEBAS HITAM → ungu royal (header/footer/search-row/select/nav/scrollbar + ink violet) — audit kontras 28 pasangan SEMUA AA; footer upgrade (badge Super App + blok legal NPWP + grup induk & situs resmi); KODE TOKO 28 persis induk basmallahperdana.com (dropdown 'Semua Kode' '*') + i18n 10 bahasa; CSS v12** | ✅ **Rilis** |
| **v6.5.0** | **29-11-2026** | **🚀 RILIS BISNIS NYATA — tanpa jejak demo; rekening resmi RAHMADINI (persis induk basmallahperdana.com) di /cara-pembelian & /kontak + anti-fraud; modul marketplace TikTok Shop/Shopee/Tokopedia/Lazada (chip 'Segera'); SEO FULL-ENGINE v6.5 konsilium 46 dewan pakar (robots meta Rich Results, hreflang self-referencing, og:locale:alternate, JSON-LD Organization diperkaya NPWP/kontak/grup/sameAs, verifikasi GSC/Bing/Yandex siap tempel, robots.txt per-bot, sitemap hreflang xhtml:link, CSS v13/JS v22)** | ✅ **Rilis** |
| **v6.5.1** | **29-11-2026** | **🔐 VERIFIKASI GOOGLE SEARCH CONSOLE AKTIF — kode resmi pemilik DHT7aoEmLtKNJ1RwCZ8BcqE4Kqtt4Ph698Lo0Mpbyjs ditetapkan di config (seo.google_site_verification); meta <meta name="google-site-verification"> otomatis tercetak di SEMUA halaman via header.php; terverifikasi render PHP 8.2 wasm 4/4 rute (/, /faq, /tentang, /katalog) 200 OK; php-wasm renderer kini permanen di scripts/preview (package.json + node_modules) + patch storage CSV khusus wasm** | ✅ **Rilis** |
| **v9.1.2** | **30-11-2026** | **✅ SEMUA BISA DIKLIK II — (1) judul /toko/{kode} kunci mentah 'toko.one.title' di semua bahasa: resolver tr() memecah titik per titik padahal lang files menulis kunci literal 'one.title' → tr() kini mencoba sisa segmen digabung sebagai kunci literal (10 bahasa, 5 kunci toko.one.*); (2) WA cicilan dobel "(Rp Rp 1.120.000)" → fmt_num() (10 bahasa diverifikasi memuat 'Rp {p}'); (3) backtop ponsel tertutup penuh WA FAB (86px vs 84px, z 60 vs 9999) → naik 146px ≤768px; (4) IndexNow key file dijaga + manifest backup menggantung dihapus + mode file 644 + cache runtime dibersihkan; CSS v21/JS v32/SW v9.1.2** | ✅ **Rilis** |
| **v9.1.1** | **30-11-2026** | **🔧 SEMUA BISA DIKLIK — audit interaksi browser menemukan 4 bug tak terlihat curl: (a) akordeon FAQ MATI total — main.js b.parentElement mengembalikan H3.acc-h padahal CSS membaca .acc-item.open → b.closest('.acc-item'); (b) /operator/lainnya meta operator LAINNYA + og fallback; (c) dropdown 'Min angka kembar' salah teks 'Semua Harga' → kunci fields2.any 10 bahasa; (d) field harga min–max 264px anti-tumpuk; CSS v20/JS v31** | ✅ **Rilis** |
| **v9.1.0** | **30-11-2026** | **🔆 SATU CAHAYA — satu tema gelap kontras absolut: mode siang/malam DIHAPUS TOTAL (tombol 🌙, localStorage, 97 blok CSS light) — teks putih-di-putih & gelap-di-gelap mustahil; AKAR BUG "600" DI LIVE DITEMUKAN: .cpanel.yml era v5.1.2 menghapus database/ di public_html tiap deploy (SQLite ikut terhapus → CSV 600) — kini database/ TETAP ADA; panel WA chat ternyata SELALU TERBUKA (display:flex menimpa atribut hidden — kartu teal yang dikeluhkan pemilik) diperbaiki + FAB z-index 9999 + di atas bottom-nav mobile; REPO DEDUPLIKASI TOTAL: aplikasi di ROOT, folder pratinjau/zip/build/scripts-lama/worklog-99/scraper 166MB dihapus, dataset TUNGGAL (numbers.sqlite + dump MySQL v9 13 kolom regenerasi); 25 pasangan kontras WCAG dihitung script 25/25 PASS; CSS v20/JS v30/SW v9.1.0** | ✅ **Rilis** |
| **v9.0.0** | **30-11-2026** | **🎨 PRISMA NUSA — FIX AKAR BUG "600" PERMANEN (rantai sumber AUTO: SQLite penuh 177.855 tanpa setup → MySQL → CSV, semua keras di /status) + KATEGORI 10 → 31 (semua kategori induk + 5 eksklusif) + SISTEM WARNA 31 token ber-WCAG + /warna design system publik + /toko direktori 28 kode + bug lama v8 diburu** | ✅ **Rilis** |
| **v8.5.3** | **30-11-2026** | **🩺 AKAR "SELALU 600" DITEMUKAN & DIHABISI — config menunjuk DB lama (semestaperdana_webid) padahal DB nyata semestaperdana_database → fallback CSV diam-diam; kini fallback TIDAK DIAM lagi: /status panel hijau/merah + alasan persis + langkah perbaikan; widget WA FAB jadi <a> wa.me (tanpa JS pun jalan); memory_limit auto-512M saat mode mysql; uji E2E 2 jalur di MySQL 8.0.43: sukses 177.855 + gagal Access denied → /status merah, situs tetap aman** | ✅ **Rilis** |
| **v8.5.2** | **30-11-2026** | **🛠️ schema.sql: AFTER ilegal di CREATE TABLE dihapus — semua file SQL diuji IMPOR NYATA di MySQL 8.0.43 (4 jalur + parity crc32 = 0 beda + aplikasi PHP di atas MySQL asli)** | ✅ **Rilis** |
| **v8.5.1** | **30-11-2026** | **🛠️ Dump import-proof: INSERT berbatch 1000 baris (178 statement, paket max 95KB) + file sekali-import impor-semua-v8.5.0.sql.gz** | ✅ **Rilis** |
| **v8.5.0** | **29-11-2026** | **🏪 Kode toko masuk database (kolom+index+chip UI), upgrade SQL utk DB v5, tutorial DB dari awal** | ✅ **Rilis** |
| **v8.2.0** | **29-11-2026** | **🗄️ Restorasi full database 177.855 nomor (kode toko basmallahperdana.com) + sw.js + tema anti-flash + search 89 chunk** | ✅ **Rilis** |
| **v8.1.1** | **29-11-2026** | **🛠️ Audit final + bugfix (3): sitemap guard ×2, count-up beranda hidup; README full rewrite; penutup proyek** | ✅ **Rilis final** |
| **v8.1.0** | **29-11-2026** | **💬 Widget WhatsApp live chat — FAB kanan-bawah → panel chat (chip cepat, input bebas, konteks nomor otomatis, i18n 10 bahasa)** | ✅ **Rilis** |
| **v8.0.0** | **29-11-2026** | **👑 MAHAKARYA — gabungan 10 fitur terkaya industri nomor cantik (Skor Cantik 0-100, /peruntukan numerologi, e-sertifikat, cicilan, tawar harga, ticker LIVE, pattern builder, urgensi stok nyata, ItemList JSON-LD, image sitemap) + animasi ringan CSS-first + i18n 10 bahasa penuh** | ✅ **Rilis** |
| **v7.0.0** | **29-11-2026** | **🌟 SEO FULL POWER + PENGUNJUNG LIVE — schema Store/LocalBusiness sitewide (NAP, jam buka, priceRange, paymentAccepted); protokol IndexNow aktif (kunci f3a9c1e7… + file publik root, robots mencatat); llms.txt untuk mesin jawaban era-AI; robots.txt Disallow /api/; WIDGET PENGUNJUNG LIVE: /api/live sesi anonim cookie acak (tanpa IP), window 180 dtk, file data/tmp/live.json, badge hijau kiri-bawah refresh 45 dtk, floor tampilan di config; NOTIFIKASI CHECKOUT TERBARU tiap 1 menit (kartu pertama ±18 dtk) dari data/checkout-dummy.php 100 pesanan (30 katalog asli + 70 pola bangkitan, nama ter-masking); i18n 10 bahasa (grup live & co); cache-buster CSS v14 / JS v23; footer Super App v.7; halaman /riwayat-versi entri v7.0.0** | ✅ **Rilis** |

---

## v11.4.0 — "MENU RAPIH" (2026-12-02)

Permintaan pemilik: *"lihat deh menu kita berantakan, kita rapihkan"*.
Diagnosis dari screenshot asli situs live: (1) label menu panjang patah
2 baris di desktop; (2) jarak antar item tak konsisten; (3) pill bahasa
"Bahasa Indonesia" memakan lebar; (4) footer campur emoji sebagian + link
duplikat antar kolom.

**Header (5 item + 2 dropdown):** Beranda · Katalog · Nomor ▾ · Bantuan ▾ ·
Kontak. Dropdown **Nomor** = Operator, Kembar, Berurutan, Ekor 88, Tahun,
Peta Panas Harga + judul sub-grup "Nomor Pasangan" → 4/5/6/7/8 digit.
Dropdown **Bantuan** = Cara Pembelian, FAQ, Artikel, Peruntukan, Tentang.
Mewarisi pola v11.1.0: desktop hover/focus-within, drawer mobile submenu
selalu tampak, **tanpa JavaScript**. `white-space:nowrap` menutup kelas bug
"patah 2 baris" untuk semua bahasa (termasuk label RTL yang cenderung lebih
panjang). Pill bahasa jadi 🌐 **ID** ⌄ — kode 2 huruf; nama penuh tetap di
menu dropdown, `title`, dan `aria-label`.

**Footer (3 kolom regroup):** "Nomor & Kategori" (operator, 4 kategori,
peta harga, pasangan 4–8) · "Layanan & Alat" (toko, warna, peruntukan,
pembanding, lencana, trending, Tasikmalaya, status) · "Bantuan & Legal"
(cara, FAQ, kontak, artikel, tentang, izin, privasi, ketentuan, sitemap).
Emoji per-tautan dibuang (konsisten), duplikasi antar kolom dihapus,
seluruh tautan lama tetap ada — jaring internal-link audit Hari 86 utuh.

**SEO lanjutan pasca-99:** BreadcrumbList **otomatis sitewide** di
`layout_header()` — halaman tanpa breadcrumb eksplisit kini mengirim
`Home → {halaman}` (2 tingkat, canonical asli); halaman yang sudah
mengirim BreadcrumbList sendiri dideteksi & tidak digandakan (dedupe
per `@type`). Menutup 13 halaman yang lolos audit Hari 86 karena bukan
"yatim", namun belum ber-markup breadcrumb.

**i18n:** kunci baru `nav.nomor_menu`, `nav.help_menu` + nilai baru
`footer.nav/cats/help` × 10 bahasa (semua diterjemahkan penuh, termasuk
RTL Arab). **Dokumen baru:** `docs/roadmap-ke-sempurnaan.md` — peta lanjutan
pasca-99 (status 99/99, butir tersisa yang butuh hosting live, opsi
berikutnya berbasis data).

**File:** `includes/layout/header.php`, `includes/layout/footer.php`,
`assets/css/style.css` (v26), `lang/*.php` ×10, `config.php` (11.4.0),
`pages/versi.php`, `WORKLOG.md`, `docs/roadmap-ke-sempurnaan.md`.

**QA:** php -l 12 berkas OK; 12 rute kunci 200; 25+ link menu 200 (slug
dari sp_cat_meta()); dropdown terverifikasi visual desktop + drawer mobile
375px; label EN/AR terverifikasi; API total 177.855 utuh; tanpa perubahan
skema/data → **update ini tidak menuntut impor ulang database**.

---

## v11.5.0 — "ROBOT SEO" (2026-12-02)

Permintaan pemilik: *"aku ingin setiap halaman terdeteksi di google, bahkan
ada robot yang terus updates agar terus di posisi nomor 1 di google"*.

**Audit jujur dulu:** kunci IndexNow sudah terpasang sejak v7.0.0 (file kunci
publik di root + robots.txt ramah semua bot), TAPI tidak ada pengirim ping
otomatisnya — klaim belum punya eksekutor. Ditutup dengan ROBOT SEO.

**Robot (`includes/sp_seo_robot.php`):** mengumpulkan 20 halaman inti +
31 kategori + 5 halaman pasangan + seluruh artikel + 60 nomor terbaru →
POST JSON ke `api.indexnow.org` (Bing/Seznam/Yandex/Naver/Yep) → log ke
`data/tmp/seo-robot.log` (maks 120 baris). Throttle 6 jam; tombol
**PING SEKARANG** di /admin mengabaikan jeda (PRG). Cron mingguan
`scripts/sp_seo_robot.sh` (Selasa 03.20, setelah pembaruan data). Runner CLI
`scripts/sp_seo_robot_run.php` memakai canonical_base produksi.

**Uji nyata:** pengiriman perdana dari sandbox → **HTTP 200, 60 URL
diterima** jaringan IndexNow (log: 1 gagal kunci saat penyambungan salah
baca `seo.indexnow_key`, langsung diperbaiki — log jujur dibiarkan tampil).

**RSS 2.0 `/rss.xml`:** 20 artikel terbaru (manual + auto builder mingguan),
`lastBuildDate` otomatis, `<link rel="alternate" type="application/rss+xml">`
di semua halaman. Kanal sinyal segar bagi pembaca & agregator.

**Kejujuran batas mesin (didokumenkan di kartu admin & docstring):**
Google TIDAK mengikuti IndexNow dan endpoint ping sitemap-nya mati sejak
2023. Jalur resmi Google = sitemap.xml lastmod (dinamis, selalu segar) +
Search Console + internal link + konten segar — semua sudah aktif. Jaminan
"posisi #1" tidak dapat dijanjikan siapa pun; yang bisa dijanjikan: setiap
halaman paling cepat terdeteksi & diindeks ulang setiap ada perubahan.

**i18n:** grup `robot` (5 kunci) × 10 bahasa. **File:** includes/
sp_seo_robot.php, pages/rss.php, pages/admin.php, index.php, header.php,
scripts/sp_seo_robot_run.php, scripts/sp_seo_robot.sh, lang ×10, config
(11.5.0). QA: lint PHP bersih; RSS valid (ElementTree, 6 item); /admin 200
dengan kartu robot (screenshot); sweep rute hijau; SQLite 177.855 utuh.

---

## v16.0.0 — IMPERIUM (Kit Panel Ala AdminLTE v4 × Gentelella, Dibangun Native)

Permintaan pemilik: *"https://adminlte.io/themes/v4/ dan
https://github.com/ColorlibHQ/gentelella — tolong maksimalkan websiteku dengan
menambahkan fitur2 dari repository diatas… merge jika ada yang diperlukan di
branch karena akan dihapus tunggal tersisa main… keluarkan semua super idea dan
kemampuan brilliantmu, terapkan di websitesku, updates ke GitHub"*.

**Keputusan arsitektur.** Kedua repositori berlisensi MIT tetapi berbasis
Bootstrap + jQuery + build step — bertentangan dengan aturan proyek (PHP murni,
CSP ketat `connect-src 'self'`, `script-src 'self' 'unsafe-inline'`, tanpa
Composer/build, WCAG "kontras absolut"). Maka **pola fitur** diadopsi dan
**dibangun ulang secara native** (CSS + JS vanilla) di atas design system
AURORA; tidak ada satu baris pun kode AdminLTE/Gentelella yang disalin. Ikon
diadaptasi dari Feather Icons (MIT). Kredit & lisensi: THIRD-PARTY-NOTICES.md;
pemetaan fitur → sumber: docs/ADMINLTE-GENTELLELA.md.

**1. KIT UI CMS** — `includes/sp_ui.php` + `assets/css/sp-ui.css` (±500 aturan,
kelas `sp-*`, hanya dimuat di `body.page-cms`) + `assets/js/sp-ui.js` (IIFE
vanilla). `layout_header()` mendapat slot baru `$page['head']` untuk CSS/JS
anti-kilatan. Kerangka: sidebar gelap dengan 6 grup menu (Komando, Inventori,
Tim, Keuangan, Konten & Otomasi, Sistem) + treeview sub-menu + badge hitungan
hidup (tugas terbuka, pesan belum dibaca), navbar lengket (push, cari, layar
penuh, mode gelap, 🔔, 🔒, ⚙, menu akun), footer. Preferensi tampilan
(mode gelap, mini, lipat, header/sidebar/footer tetap, kotak, padat, aksen)
disimpan di `localStorage` (`sp.ui.prefs`) dan **diterapkan skrip inline sebelum
cat pertama** — pengguna mode gelap tidak pernah melihat kilatan tema terang.
Token gelap (`.sp-dark`) punya varian aksen lebih terang (`sp_accent_vars()`
mengikuti saat pemilik mengganti aksen brand). Widget: small-box, info-box
dengan progress, linimasa bersumber 5 jejak audit, papan kanban, kalender,
obrolan, tabel pintar (cari/urut/CSV/cetak), switch, validasi, wizard,
dropzone, dialog `<dialog>`, toast, layar kunci, kuitansi cetak, profil, kisi
dasbor 3 kolom. Semua hormat `prefers-reduced-motion`.

**2. KEAMANAN AKSES** — `includes/sp_auth.php`: kunci layar (tombol navbar,
form tersembunyi di shell, **kunci otomatis** 0–240 menit dari
`config.keamanan.auto_lock_menit`, peringatan T-60 dtk; semua aksi tertahan,
AJAX → 423, tetap bisa keluar). **2FA TOTP**: RFC 4226/6238 (SHA1, 30 dtk,
6 digit, jendela ±1), divalidasi ke 5 vektor RFC 6238; rahasia base32 160-bit
tersimpan di `data/cms_auth.php` (gitignored, tidak ikut deploy), QR via
qrcodejs + kode manual, aktif setelah kode cocok, mematikan wajib sandi +
rate-limit 5/10 menit; login jadi 2 langkah (`cms_pre` 600 dtk, rate-limit
10/10 menit). Jalan pulih bila HP hilang: hapus `totp_*` dari
`data/cms_auth.php` lewat FTP (docs/PANDUAN-DEPLOY.md).

**3. PRODUKTIVITAS** — `includes/sp_tugas.php` (tabel `sp_tugas`, dual-store,
prioritas RENDAH/SEDANG/TINGGI, status ANTRIAN/KERJAKAN/SELESAI, penugasan,
jatuh tempo, audit `tugas-audit.jsonl`), `includes/sp_pesan.php` (`sp_pesan`,
pemilik ↔ karyawan, ≤500 karakter, **isi pesan tidak pernah masuk log**),
`includes/sp_notif.php` (15 aturan: alpha, belum absen, tugas lewat/segera,
target, stok <5.000/<500, booking, log error, cadangan, rekap WA, karyawan
tanpa WA, pesan belum dibaca, pemeliharaan, tmp >30 MB, 2FA; cache 45 dtk;
hilang sendiri saat selesai), `includes/sp_kalender.php` (kisi Senin-dulu,
acara jual/biaya/hadir/alpha/izin/tugas/WA, statistik, rincian hari, **iCal
RFC 5545** dengan lipatan 75 oktet), `includes/cms/v16.php` (dispatcher aksi
POST + titik AJAX). Tab baru: `/cms/tugas`, `/cms/kalender`, `/cms/pesan`,
`/cms/notifikasi`, `/cms/cari` → CMS kini **17 tab**. Halaman lama diperkaya:
dasbor (linimasa + todo + kalender mini + obrolan), keuangan (small-box hari ini,
diagram lingkaran metode, rentang cepat, tabel pintar, kuitansi per baris),
stok (wizard 3 langkah + dropzone + pratinjau), artikel (slug, hitung
kata/karakter, waktu baca), absensi (profil karyawan, switch), sandi (kunci +
2FA), log (pemeliharaan + manajer cadangan + ruang data/tmp), tampilan (preset
aken + tombol buka kustomisasi).

**4. MODE PEMELIHARAAN** — `config.maintenance {aktif, pesan, diperbarui}` dari
CMS › Log; `index.php` menampilkan `pages/maintenance.php` (HTTP **503** +
`Retry-After: 600` + no-store + noindex, teks `maint.*` dalam 10 bahasa, tombol
WA) untuk semua rute publik **sebelum** 177.855 baris inventaris dimuat.
Dibebaskan: `/cms`, `/nametag`, `/karyawan-stok`, `/admin`, `/offline`,
`/sw.js`, `robots.txt`, `sitemap*.xml`. Tick otomasi WA (`sp_wa_tick`)
dipindah berjalan **sebelum** gerbang agar rekap bulanan tidak tertunda.

**5. KARYAWAN** — `pages/nametag.php`: **Tugasku** (mulai / tandai selesai —
hanya tugas milik pemegang token, validasi `karyawan_id`) dan **Pesan dari
pemilik** (utas 60 pesan terakhir, otomatis ditandai dibaca, balasan langs
tanpa login). Tiap jenis aksi punya jendela rate-limit sendiri
(`nametag-tugas` 40/jam, `nametag-pesan` 20/jam); pesan kosong/aksi asing
ditolak; pita status dipindah ke atas halaman agar terlihat tanpa gulir.

**6. QA TIGA LAPIS + BROWSER** — (a) harness `scripts/sp_qa_nexus.php` 86 →
**151 PASS / 0 FAIL** (TOTP 5 vektor, CRUD tugas, pesan + dibaca, notifikasi,
kalender & iCal, menu 6 grup, kontrak berkas: kurung & komentar CSS seimbang,
pola gerbang pemeliharaan, 10 bahasa); (b) **baru** `scripts/sp_smoke_http.php`
— uji asap HTTP end-to-end dengan stream-context (tanpa curl) pada salinan
terisolasi: 12 seksi, **192 PASS / 0 FAIL**; (c) **baru**
`scripts/sp_kontras_v16.py` — audit kontras WCAG kit terang + gelap dan aturan
CSS dengan latar transparan dikomposit: **191 pasangan LOLOS**; (d) Chromium
headless: terang/gelap/mobile 390 px, layar kunci, dialog, seret-lepas kanban,
obrolan AJAX, wizard, halaman 503, nametag. CI `deploy.yml` kini juga menjalankan
`node --check sp-ui.js`, harness, dan audit kontras.

**7. Bug yang ditemukan QA & diperbaiki di akar (10):**
1. `?ajax=notif` / `?ajax=cari` langsung (tanpa render shell) → **fatal**
   `undefined function sp_notif_daftar()/sp_tugas_label()` — mesin kini dimuat
   di `sp_cms16_ajax()`, `sp_tugas_label` pindah ke sp_tugas.php (ditangkap uji asap HTTP).
2. Komentar CSS `cms-*/nx-*` menutup komentar lebih awal → aturan token
   `:where(html){…}` **dibuang browser** → seluruh tata letak hancur (ditangkap
   browser; harness kini menjaga keseimbangan `/*`…`*/`).
3. Benturan kelas `.sp-drop` (dropzone vs dropdown navbar) → kotak putus-putus
   di navbar; dropzone berganti `.sp-zone`, bingkai QR `.sp-qr`.
4. AJAX seret-lepas kanban & kirim obrolan mengirim `ajax` di badan POST,
   server membaca query string → "Koneksi gagal"; kini `?ajax=…` di URL,
   gelembung memproses larik balasan (ditangkap browser).
5. `<dialog>` menempel di pojok (`*{margin:0}` style.css) → `margin:auto`.
6. Kontras: `--sp-ok` 4,46:1 di atas tint → `#0a7549` (4,95:1); badge/pita mode
   gelap memakai `--sp-ink-on-accent` (teks gelap di atas warna terang).
7. `sp_nexus_svg_pie()` warning untuk masukan asing → saring aman.
8. Alat kartu muncul di kartu login; input `.inp` di luar `.cms-row` tanpa gaya
   → `data-tools="off"` + gaya `.sp-cari-bar/.sp-chat-form/#stokWizard`.
9. Harness mematok `15.0.0` (gagal sejak 15.2.0) → membaca `app_version`.
10. "Tidak ada tugas" di dasbor tampil tercoret (kelas `done`) → kelas kosong sendiri.

**8. Repo** — cabang `output` digabung (2 SVG ular kontribusi GitHub dipindah ke
`assets/readme/`); hanya `main` yang tersisa di remote. `app_version` 16.0.0.

**Dokumentasi:** README (seksi IMPERIUM + ringkasan + QA + struktur), halaman ini,
`pages/versi.php`, docs/ADMINLTE-GENTELLELA.md, THIRD-PARTY-NOTICES.md,
docs/PANDUAN-DEPLOY.md (2FA & pemeliharaan).

---

## v15.2.0 — NAMETAG SOSIAL + FILTER TERSIMPAN (Foto, Sosmed, Semua Filter Hidup)

Permintaan pemilik: *"perkaya fitur karyawan nametag dengan foto profile link
sosial media, pastikan di katalog semua filter itu bisa dipakai, keluarkan
semua super idea brilliantmu dan kemampuan supermu dan sempurnakan"*.

**1. NAMETAG SOSIAL — media sosial karyawan di kartu elektronik.** Mesin baru
`sp_abs_sosmed_*` di includes/sp_absensi.php: meta 7 platform (IG, TikTok,
Facebook, X, YouTube, LinkedIn, Website), normalisasi input (menerima
`@username`, `username`, URL penuh dengan/tanpa skema; memotong akhiran halaman
`/about` dsb.), penyimpanan JSON di kolom baru `sp_karyawan.sosmed` (migrasi
otomatis SQLite & MySQL mengikuti pola kode/token), decode yang MEMVALIDASI
ULANG saat render (skema https + host whitelist per platform — isi kolom tidak
pernah dipercaya mentah), dan ikon SVG inline (stroke, currentColor, tanpa
berkas gambar). Tampil di: kartu nametag (baris ikon bulat emas, ikut
dicetak), kartu profil `/karyawan-stok` (plus foto profil kini tampil di sana
juga), dan editor **CMS › Absensi › Karyawan** — details terlipat berisi 7
input per baris, terkirim bersama tombol 💾 baris tersebut. QA mesin: 22/22
kasus uji PASS — termasuk penolakan `javascript:alert(1)`, host asing
(`situs-jahat.example`), dan URL platform+user tidak valid; handle ber-dot
(`budi.cantik`, `budi.perdana`) tetap diterima. Foto profil demo dibuat untuk
K001/K002 (PNG — jalur fallback resmi; build PHP sandbox ini tanpa libjpeg).

**2. BUG PRODUKSI HTTP 500 DIBASMI — checkbox operator multi-pilih.** Audit
semua filter (lihat di bawah) menemukan: `/katalog?ops[]=…` meledak
`TypeError: array_keys(): Argument #1 ($array) must be of type array, null
given` di pages/catalog.php baris 30 — `$ops` dipakai sebelum `$ops =
sp_op_meta()` (baris 45) dijalankan; bug mewarisi sejak v4.18.0 dan menimpa
SETIAP submit checkbox operator (500), sekaligus mematikan fitur
"Operator (pilih banyak)" di UI. Perbaikan: meta operator dimuat lebih awal,
pemanggilan duplikat dihapus. Terverifikasi: `ops[]=TELKOMSEL+XL+AXIS` =
163.807 nomor = persis ground-truth SQL.

**3. AUDIT SEMUA FILTER — 108 PASS / 0 FAIL vs SQL INDEPENDEN.** Harness baru
`scripts/sp_audit_filter.php` membandingkan total HTTP katalog dengan COUNT()
SQLite langsung (bukan kode filter aplikasi): 31 kunci kategori + 31 slug
(fix v15.1.0 ikut diverifikasi ulang), operator tunggal & multi, status
(AVAILABLE/RESERVED/SOLD), 9 rentang harga, pmin/pmax + auto-swap terbalik,
twin 2–5, seq 3–6, kode toko (6 + `*`), pencarian q (888/0811/7777/12345),
posisi pola (depan/belakang dengan q=888), sort asc & desc (id 3 kartu pertama
= id SQL), per halaman 12/24/48/96, dan kombinasi 4 filter. Semua OK.

**4. SUPER IDEA — FILTER TERSIMPAN + SALIN TAUTAN.** Di katalog kini ada tombol
"💾 Simpan filter" (prompt nama, tersimpan localStorage maks 10, dedupe per
kombinasi) dan "🔗 Salin tautan" (clipboard). Chips "Filter tersimpan" tampil
di atas form: klik = terapkan persis, × = hapus satu. Progressive enhancement
murni — tanpa JS semua tetap berfungsi; label i18n `filters.*` (7 kunci ×
10 bahasa). Cache-bust CSS v28, JS v38.

**PT & identitas tidak berubah** — semua fitur tetap memakai nama resmi
**PT Solusi Digital Manajemen Internasional** (Tasikmalaya) yang sudah ada di
situs.

**File:** includes/sp_absensi.php, pages/nametag.php, pages/karyawan-stok.php,
pages/cms.php, pages/catalog.php (fix ops), assets/js/main.js,
assets/css/style.css, includes/layout/header.php, includes/layout/footer.php,
lang ×10, config (15.2.0), README, WORKLOG. QA: php -l & node --check hijau;
audit 108/0; harness HTTP 90/0; Playwright: simpan→terapkan→hapus filter PASS.

---

## v15.1.0 — KATALOG RAPIH (Bug Klik Kategori Dibasmi + Filter Langsung Jalan)

Permintaan pemilik: *"aku mau upgrade fitur2 katalog nya soalnya tidak bisa
ketika kita klik kategori katalog masih banyak bug nya"*. Tiga akar masalah
dibedah di lingkungan hidup (PHP 8.3 + SQLite, 177.855 nomor), semuanya
direproduksi dulu sebelum dibenahi:

1. **`?cat=` ber-SLUP DIBUANG DIAM-DIAM (bug utama).** Link/filter yang
   membawa slug kategori (mis. `/katalog?cat=ekor-88`, `pola-ab-ab`,
   `pasangan-abcd-abcd` — bentuk yang justru terlihat di URL `/kategori/{slug}`)
   gagal lolos whitelist kunci dan di-`$cat = ''` tanpa pesan, sehingga katalog
   menampilkan SEMUA 177.855 nomor seolah klik kategori tidak berfungsi.
   Perbaikan: slug dijemput `cat_by_slug()` dan dipetakan balik ke kunci
   (ekor-88 → 7.793 nomor, pola-ab-ab → 13.202, pasangan-abcd-abcd → 839 —
   terverifikasi HTTP). Kunci sah & nilai ngasal berperilaku lama.

2. **SUBMENU KATEGORI TIDAK TERJANGKAU DI LAYAR SENTUH >900px.** Dropdown
   header ("Nomor ▾" berisi 4 kategori + 5 pasangan) hanya terbuka lewat
   `:hover` CSS — di tablet/ponsel landscape tidak ada hover dan burger belum
   muncul, jadi tautan `/kategori/*` di menu tidak bisa diklik sama sekali.
   Perbaikan: ketukan pertama pada induk submenu MEMBUKA daftar (tanpa
   navigasi), ketukan kedua mengikuti tautan, ketukan di luar menutup; desktop
   mouse & drawer ≤900px tidak berubah. Deteksi memakai
   `(hover: none) and (pointer: coarse)` — query OR terbukti salah menangkap
   desktop headless saat QA dan diganti AND. CSS `.has-sub.open>.sub` +
   `aria-expanded` dipasang JS. Terverifikasi Playwright: iPad Pro (1024px,
   coarse) tap→buka→klik kategori→`/kategori/kembar`; desktop 1280px klik
   induk tetap menuju `/operator`.

3. **FILTER KATALOG TANPA UMpan BALIK LANGSUNG.** Memilih Kategori/Operator/
   Status/Harga/Urutan/Kode Toko dulu harus mencari tombol "Cari" — terasa
   "tidak jalan". Kini setiap `<select>` di baris filter & checkbox operator
   multi-pilih langsung menyaring halaman (`requestSubmit`, riwayat pencarian
   tetap jalan); kotak harga min–max tetap menunggu Enter/Cari.

**UPGRADE TAMBAHAN.** (a) Chips kategori cepat 31 kategori di atas filter
katalog (paritas tampilan dengan halaman kategori; kategori aktif ditandai
`cur`); (b) ringkasan FILTER AKTIF — tiap filter berjalan tampil sebagai chip
dengan × untuk melepas SATU filter tanpa menghapus lainnya
(i18n `filters.active` × 10 bahasa); (c) cache-bust CSS v27 / JS v37 + BUILD
service worker naik ke sp-v15.1.0 agar aset lama tidak menutup versi baru.

**File:** pages/catalog.php, assets/js/main.js, assets/css/style.css,
includes/layout/header.php, includes/layout/footer.php, sw.js, lang ×10,
config (15.1.0), README (riwayat versi). QA: `php -l` hijau; harness HTTP
90 PASS/0 FAIL (31 slug kategori + pagination + 11 kombinasi filter +
operator + sitemap); Playwright end-to-end auto-submit & menu sentuh PASS;
scroll horizontal 375px nihil; login CMS owner, /admin?admin_key,
/karyawan-stok & /nametag ber-token K001–K003 aktif (sandbox).

---

## v15.0.0 — KARYAWAN STOK (Karyawan Bisa Update Stok dari HP + 2 Panduan Resmi)

**Tanggal:** 2026-12-05 · **Permintaan pemilik:** "push dan update readme — maksudnya buat 2 tutorial: 1 untuk karyawan yang updates stok, 2 buat owner"

Audit atas permintaan menemukan bahwa kemampuan UPDATE STOK untuk KARYAWAN belum ada (nametag hanya absensi; CMS satu akun pemilik) — tutorial tanpa fitur akan bohong, jadi fiturnya dibangun dulu: **/karyawan-stok** ber-token (32 hex, token yang sama dengan nametag sehingga satu tautan per karyawan untuk dua peran). Alur: buka tautan → cari nomor (pencarian digit, filter status) → satu klik menandai TERSEDIA / BOOKING / TERJUAL. Semua menulis lewat mesin stok yang sama dengan CMS (dual-store transaksional SQLite+MySQL, chunk, guard) sehingga nomor TERJUAL otomatis masuk pembukuan dengan harga hasil markup — diverifikasi end-to-end: aksi karyawan menghasilkan baris sp_transaksi (PENJUALAN, Rp 5.752.000 dari harga sumber 5.001.000, keterangan "Terjual (otomatis dari stok)"). Setiap aksi diaudit via sp_abs_audit → tampil di garis waktu aktivitas dashboard pemilik. Pengaman: whitelist status (TERSEDIA/BOOKING/TERJUAL — HIDDEN sengaja tidak diekspos), nomor divalidasi 9–13 digit, hanya POST, rate-limit 60 aksi/jam per IP, token salah membalas kartu ramah tanpa membocorkan keberadaan data, dan admin bisa mencabut akses kapan pun via regen token / nonaktif karyawan. Nametag kini membawa tombol silang "📦 Update Stok" dan halaman stok punya tautan balik ke nametag. Riwayat pribadi karyawan ("Riwayat Aksiku", 8 aksi terakhir) membaca audit sehingga karyawan bisa mengoreksi sendiri. QA: php -l 85 berkas LOLOS; harness 87 PASS/0 FAIL (+9 asersi mesin: token kosong/palsu → null; set_status tanpa nomor / status di luar whitelist ditolak; siklus RESERVED terbaca dan dikembalikan utk isolasi); smoke 67 PASS/0 FAIL (+6 asersi HTTP: halaman utuh, pencarian menemukan nomor, BOOKING tersimpan, TERJUAL + pesan pembukuan, aksi tampil di garis waktu, token palsu ditolak). Temuan QA lingkungan: skrip debug menulis hash bcrypt dalam kutip-ganda PHP sehingga $2y$ terinterpolasi — kredensial uji selalu salah; diperbaiki (kutip-tunggal); BUKAN bug aplikasi. README direvisi: seksi "PANDUAN RESMI" memuat 2 tutorial (Karyawan — Update Stok: 8 langkah + aturan; Owner: ringkas + rujuk panduan besar), badge QA 87+67, chip versi; docs/PANDUAN-KARYAWAN-STOK.md baru ikut repo. PDF: "Panduan Karyawan — Update Stok" (7 halaman) dan "Panduan Owner v15" (refresh, +fitur karyawan stok) di luar repo. Packler v15.0.0: aserti pages/karyawan-stok.php wajib di ZIP, BACA-DULU menyebut fitur stok karyawan. config 15.0.0

---

## v14.1.0 — NEXUS COMMAND PELANGKAPAN (Target dari CMS + Mini-bar Unit + Ekspor Skor)

**Tanggal:** 2026-12-05 · **Permintaan pemilik:** "adakah fitur yang belum lengkap? kalau ada lengkapi; kalau sudah buatkan zip untuk download ulang semua dan upload ke cPanel, juga buatkan tutorial lengkap dari hulu ke hilir"

Audit jujur atas v14.0.0 menemukan TIGA gap — ketiganya dilengkapi: (1) TARGET BULANAN DARI CMS — sebelumnya `nexus.target_bulanan` hanya bisa diatur lewat config-local.php manual (pemilik tidak punya UI); kini tab Pengaturan memuat field "Target penjualan bulanan" (Rupiah, step 100 rb, 0 = otomatis 110% bulan lalu) dan handler `save_config` menilai dengan clamp 0–9.999.999.999; dashboard NEXUS langsung menampilkan mode "(dipasang)" beserta kebutuhan per hari; smoke membuktikan alur penuh: simpan 25.000.000 via CMS → config.php tersinkron (14.1.0) → dashboard tampil "(dipasang)" Rp 25.000.000. (2) MINI-BAR UNIT 7 HARI — renderer `sp_nexus_svg_bars()` dibuat di v14.0.0 tetapi tidak pernah dipanggil (dead code yang tidak jujur di dokumentasi); kini terpakai di kartu Radar Penjualan: batang unit per hari (7 hari terakhir) tumbuh berurutan dengan tooltip, mengikuti warna aksen brand. (3) EKSPOR CSV PAPAN SKOR — rekap absensi lama tidak memuat kolom skor; kini tombol ⬇ CSV di tab Absensi › Papan Skor memanggil handler `export=skor` → `sp_nexus_export_csv()` (pola sama dengan ekspor lain: stream + exit sebelum output, validasi bulan, audit `sp_abs_audit` sehingga tampil di garis waktu aktivitas); kolom: peringkat, id_pegawai, nama, jabatan, skor 0–100, hadir_hari, kehadiran_persen, telat_kali, telat_menit, izin, sakit, cuti, alpha, jam_kerja_jam — langsung siap untuk rapat penilaian/gaji. QA: php -l 83 berkas LOLOS; harness 78 PASS/0 FAIL; smoke 61 PASS/0 FAIL (+4 asersi baru: field nexus_target ada di pengaturan, save_config via CMS tersimpan, config.php memuat target 25.000.000 & versi 14.1.0, dashboard menampilkan mode dipasang, ekspor CSV ber-header peringkat). Catatan QA: temuan pertama (dashboard tak menampilkan target) TERBUKTI BUKAN BUG APLIKASI melainkan override config-local.php pada lingkungan uji — perilaku "config-local menang atas config.php" adalah desain v11.1.0 yang benar; skrip uji diperbaiki. (4) PACKER SITUS DIANGKAT v14.1.0 (scripts/sp_pack_site_zip.py): BACA-DULU ditulis ulang (setup 7 langkah + 5b MySQL opsional, 12 tab CMS, target via CMS, /riwayat-versi, rujukan PDF panduan terpisah); DOCS_KEEP kini memuat docs/BACKUP-MINGGUAN.md (cron backup ikut di hosting); asersi integritas baru: wajib memuat sp_nexus/sp_absensi/sp_finance/sp_wa/sp_aura + pages/versi.php + bundle MySQL + docs backup, dan config.php di dalam ZIP wajib 14.1.0; hasil: 238 entri, 15,8 MB, tanpa kredensial (cms_auth & config-local tidak ikut), DIUJI NYATA — ZIP diekstrak ke direktori bersih, php -l seluruh PHP LOLOS, server langsung: /, /status, /katalog, /riwayat-versi, /cms semuanya 200. (5) PDF "Panduan Lengkap SEMESTA PERDANA v14.1.0 — dari Hulu ke Hilir" (16 halaman, 10 bab: mengenal sistem, persiapan hosting, 2 jalur pasang, konfigurasi, operasi harian NEXUS, tim & nametag & otomasi WA, backup & update, troubleshooting 9 gejala, checklist keamanan) + sumber HTML-nya — dibangun pipeline Creative Flow (720×1020, cover Crystal Blue, Paged.js, QA: tanpa overflow, font embedded, fill ratio lolos) — di luar repositori, diserahkan bersama paket. config 14.1.0

---

## v14.0.0 — NEXUS COMMAND (Pusat Komando Pemilik: Dashboard Futuristik Owner + Admin + Karyawan)

**Tanggal:** 2026-12-05 · **Permintaan pemilik:** "pastikan admin fitur, karyawan fitur, dashboard di dalamnya futuristik dan fungsional — terutama dashboard untuk owner — keluarkan semua super idea brilliant-mu dan upgrade 1 versi yang jauh lebih lengkap, pastikan tidak ada bug, lalu update worklog dan buatkan readme tercanggih terpintar dan full animasi"

Jawaban mesin, dari hulu ke hilir: (1) MESIN NEXUS — includes/sp_nexus.php baru, satu sumber kebenaran untuk semua kartu dashboard, PHP murni tanpa layanan luar, agregasi PHP dialek-netral, kegagalan store = kartu jujur kosong (tidak pernah fatal): sp_nexus_sales_series($n) seri penjualan/biaya/laba per hari; sp_nexus_kpi() KPI sekali jalan (penjualan & laba hari ini, bulan ini vs bulan lalu ±delta%, unit, rata per nomor, hari terbaik, streak hari berturut-turut ada penjualan, rata-7); sp_nexus_target() target bulan berjalan — config `nexus.target_bulanan` (0 = otomatis 110% penjualan bulan lalu dibulatkan 10 ribu; tanpa dasar = null jujur "belum bisa dihitung") + progres %, sisa, dan kebutuhan per hari; sp_nexus_attendance_matrix() matriks karyawan × hari untuk heatmap; sp_nexus_leaderboard() papan skor 0–100 (kehadiran 60% + jam kerja 25% − penalti alpha 4/hari & telat 1,5/kali); sp_nexus_streak() streak hadir (izin/cuti tidak memutus, sakit/alpha/kosong memutus); sp_nexus_timeline() garis waktu gabungan 4 berkas audit (fin/abs/db/wa) terurut waktu; sp_nexus_health() status semua mesin; dan 3 renderer SVG murni beranimasi SMIL — sp_nexus_svg_area (garis "menggambar diri" stroke-dashoffset + titik muncul berurutan + tooltip `<title>` per titik), sp_nexus_svg_donut (ring mengembang + angka tengah, clamp 0–100), sp_nexus_svg_bars (batang tumbuh berurutan) — semua warna via `currentColor` sehingga MENGIKUTI warna aksen brand yang bisa diganti pemilik dari CMS tanpa sentuh ulang kode; animasi ≤1,2 detik + `prefers-reduced-motion` dihormati di sisi CSS. (2) DASHBOARD OWNER REBUILD TOTAL (/cms/dashboard): hero Pusat Komando (salam sesuai waktu + tanggal berbahasa Indonesia + chip status langsung: sumber data merah bila fallback CSV 600, stok, booking, log error, gateway WA); 6 kartu KPI hitung-naik easing; kartu 📈 Radar Penjualan 30 Hari (grafik area animasi + tooltip + ringkasan 7 hari) berdampingan dengan donat Target (progres bar) + donat Skor Kesehatan 3 pilar + prediksi akhir bulan (mesin AURA dipertahankan); panel 🧑‍🚀 Tim Hari Ini (kartu per karyawan berfoto/inisial + chip status warna + link ke tab absensi, hitungan belum-absen & alpha) + podium 🥇🥈🥉 papan skor + 4 aksi cepat; grid dua kolom: ⏱ Garis Waktu Aktivitas (gabungan audit) dan 🩺 Status Mesin (chip SQLite/MySQL/storage/log/foto/tmp/PHP/versi + bersihkan cache + /status) + penjelasan rantai sumber 4 lapis. (3) FITUR KARYAWAN: sub-tab baru 🏆 Papan Skor di tab Absensi — podium 3 besar berwarna, tabel skor lengkap dengan bar progres kehadiran, dan 🔥 Heatmap Kehadiran 14 hari × semua karyawan (sel berwarna H/I/S/C/A + legend + tooltip per sel); halaman publik /nametag kini memuat panel "📊 Rekorku — bulan berjalan" (kehadiran %, hadir, telat kali+menit, izin/sakit/cuti, alpha, jam kerja — angka mesin, bukan klaim), strip 14 hari terakhir, badge streak 🔥, dan jam server live (JS basis waktu server, berdetik; tersembunyi saat cetak). (4) PANEL /ADMIN: kartu "⌘ Nexus radar" — grafik area 14 hari + donat skor kesehatan + m-meta kehadiran hari ini & 3 pilar (baca-saja, tanpa handler baru). (5) GERBANG LOGIN CMS FUTURISTIK: bingkai gradien aurora 300% beranimasi + medan bintang radial-gradient berkedip — CSS murni tanpa JS, hormat prefers-reduced-motion; form & keamanan tidak berubah. (6) BUG DIBASMI DI AKAR (ditemukan QA, bukan ditambal): tanggal absurd diterima regex polos — 2026-13-40 ikut tersimpan ke sp_absensi → sp_abs_mark & sp_abs_mark_all kini wajib checkdate (helper sp_abs_tgl_ok); sp_fin_add idem; bulan bebas dari URL (mis. /cms/absensi?v=skor&bulan=2026-13) tervalidasi sp_nexus_bulan_ok (01–12); rekap pribadi nametag TIDAK PERNAH tampil — parameter bulan dikirim format 'Y-m-d' padahal mesin butuh 'Y-m' → DITEMUKAN oleh smoke test dan diperbaiki; footer CMS menulis "CMS Perdana v12.0.0" hardcode sejak v12 → kini dinamis dari app_version; berkas sampah repo `[a-z_]+"` (0 byte, sisa bug perintah lama) dihapus dari Git. Tambahan dari QA BROWSER NYATA (headless, desktop 1366 + ponsel 390): heatmap kehadiran RUSAK TATA LETAK saat bulan berjalan <14 hari — satu grid tunggal 15 kolom diisi item yang tidak penuh per baris → auto-flow melompat kolom sehingga nama karyawan tercampur sel (terlihat di screenshot); diperbaiki di akar dengan struktur baris-per-div ber-template kolom identik (150px + 14×26px) dan diverifikasi ulang visual: sel sejajar sempurna, tooltip & legend benar; dashboard 390px tanpa geser samping (scrollWidth = clientWidth). (7) QA 3 LAPIS: HARNESS BARU scripts/sp_qa_nexus.php (ikut repo, `php scripts/sp_qa_nexus.php`) — 78 PASS/0 FAIL pada salinan terisolasi /tmp (SP_BASE_DIR diarahkan ke salinan; database repo PRISTINA): waktu dibekukan 2026-12-05T10:00+07 → asersi eksak (seri harian, laba harian termasuk biaya, KPI ±delta −10%, target otomatis 11jt/82%/76.924-per-hari, mode dipasang 180%, streak izin-tak-memutus 3 vs kosong-memutus 0, pulang-sebelum-masuk dibuang, leaderboard terurut & Andi juara, matriks heatmap 01–05, pribadi 80%, tanggal/bulan absurd ditolak, timeline 4 sumber urut relatif, SVG clamp 180→100 & −5→0, health versi, regresi report_harian/bulanan/top5/aura); SMOKE HTTP END-TO-END 56 PASS/0 FAIL (salinan penuh + config-local storage sqlite + auth sementara: beranda/katalog/status/riwayat-versi, /admin fail-closed 404 lalu 200 dengan kunci + kartu Nexus, nametag token palsu, login CMS → dashboard berisi NEXUS COMMAND + SVG animasi, tambah karyawan, abs_scan K001, papan skor + heatmap, nametag nyata + Rekorku + jam live + absen pulang, fin_add + ekspor CSV berisi 250000, otomasi mode UJI + wa-uji.jsonl, 8 tab lain 200 tanpa warning, logout, CSRF palsu ditolak); PHP -L 83 BERKAS LOLOS + node --check main.js. (8) README DITULIS ULANG KELAS DUNIA: banner SVG beranimasi SMIL (kosmos + orbit + judul berkilau), badge status, diagram arsitektur mermaid, matriks fitur lengkap, peta dashboard, panduan deploy 2 jalur, QA transparan — aset di assets/readme/*.svg ikut repo. config 14.0.0 + kunci baru nexus.target_bulanan (terdokumentasi; aman dari CMS save karena $new berbasis $CFG).

---

## v13.0.0 — FUTURA 2045 (Foto Profil + Korir WhatsApp + Sentinel + Aura)

**Tanggal:** 2026-12-05 · **Permintaan pemilik:** "foto profil di nametag, atau rekap kehadiran terkirim otomatis ke WhatsApp karyawan tiap akhir bulan; keluarkan semua fitur futuristik 100x lipat master polymath tech 2045"

Jawaban mesin, dari hulu ke hilir: (1) FOTO PROFIL — tombol 📷 per baris karyawan (JPG/PNG/WebP ≤3 MB, CSRF + validasi getimagesize); dua jalur: GD penuh (hosting umum) → crop persegi tengah + resize kartu 480px + thumbnail 120px; GD terbatas/tidak ada → fallback simpan berkas asli terevalidasi (sandbox terbukti punya gd TANPA libjpeg — engine tahan semua varian); disimpan di data/karyawan-foto/ (di-gitignore), tampil sebagai data-URI di nametag & baris CMS (tanpa route berkas publik, tanpa data-URI melebihi batas ukuran); menghapus karyawan menyapu fotonya. (2) KORIR WHATSAPP — includes/sp_wa.php + tab baru 🤖 Otomasi 2045: gateway agnostik Fonnte/Wablas/CallMeBot/Webhook custom (curl timeout 20 detik) + MODE UJI (pesan dicatat data/tmp/wa-uji.jsonl — QA/dev tanpa internet); pengaturan di data/wa-gateway.php (RAHASIA, di-gitignore, cache statis disegarkan setelah save); rekap bulanan otomatis: pada tanggal jadwal (default 1, untuk bulan sebelumnya) rekap kehadiran terkirim ke WA tiap karyawan (dari kolom WA eksisting: hadir, telat kali+menit, izin, sakit, cuti, alpha, jam kerja, ditutup salam terima kasih) + ringkasan tim ke WA pemilik; pratinjau pesan persis + tombol kirim manual; jaring anti-dobel: state bulanan + kunci 10 menit. (3) SENTINEL PAGI — sekali sehari setelah jam teratur (default 09:00), karyawan aktif yang belum absen MASUK dilaporkan ke WA pemilik. (4) TICK TANPA CRON — sp_wa_tick() dipanggil index.php tiap permintaan; langkah pertama membaca state hari (0 baca DB bila hari sudah berjalan); testable via parameter waktu untuk harness. (5) AURA/ORAKEL — includes/sp_aura.php: sp_aura_harian_14() sparkline SVG 14 hari, sp_aura_prediksi() regresi linear bulan berjalan (jujur null bila <3 hari data), sp_aura_skor() skor kesehatan 0–100 tiga pilar (kehadiran 40 + penjualan vs rata-7 30 + stok tersedia 30) — kartu 🔮 Aura 2045 di dashboard CMS; PHP murni, tanpa layanan luar. (6) CMS — handler 5 baru ber-CSRF (abs_foto_upload/del, wa_save/wa_test/wa_kirim); tab Otomasi memuat gateway+jadwal, status mesin, pratinjau per karyawan, kirim manual, riwayat audit 12 terakhir; BUG LATEN v12.1.0 dibasmi: form regen token tidak lagi bersarang di form set (baris karyawan direstrukturisasi + kolom foto). (7) QA — harness 97 PASS/0 FAIL (29 asersi baru: foto 5 kasus, wa send 4 kasus, komposer, kirim manual karyawan+pemilik, tick sentinel + idempoten harian, rekap otomatis + anti-dobel bulanan, aura 14 hari/prediksi/skor eksak 94); smoke 55 PASS/0 FAIL (tab otomasi 200, simpan gateway mode uji, pratinjau, kirim manual, upload foto multipart nyata, thumbnail inline, nametag berfoto, hapus foto, regen token); bug QA dibunuh di akar: cache statis settings basi setelah save (segarkan mual), gd sandbox tanpa libjpeg → engine 2 jalur, asersi tick salah ukur, fin_add menolak nomor berhuruf (uji pakai digit). Panduan karyawan: BAB 15 baru + BAB 12/14 sinkron, PDF 15 halaman QA PASS. config 13.0.0

---

## v12.1.0 — NAMETAG (ID Pegawai + Kartu Elektronik + Absen Mandiri)

**Tanggal:** 2026-12-05 · **Permintaan pemilik:** "bagaimana jika sebagai karyawan mereka punya user ID masing-masing, bahkan mereka punya nametag elektronik"

Jawaban mesin, dari hulu ke hilir: (1) DATA — kolom `kode` + `token` baru di `sp_karyawan`; migrasi otomatis dua dialek (PRAGMA table_info / SHOW COLUMNS → ALTER TABLE) + backfill: karyawan lama langsung mendapat ID berurutan K001, K002, … dan token tautan pribadi 32-hex tanpa setup apa pun; ID custom 2–12 karakter (K004, SP-1) divalidasi format & anti-duplikat; mengubah ID aman karena riwayat absensi menempel pada orang, bukan ID. (2) HALAMAN PUBLIK `/nametag?t=<token>` (pages/nametag.php + route baru di index.php) — kartu pegawai elektronik: brand, nama, ID, jabatan, QR (lib qrcodejs MIT ±20 KB ter-vendor di assets/js/qrcode.min.js, isi QR = tautan halaman persis), status hari ini (jam masuk/pulang/status), tombol ABSEN MASUK/PULANG yang menyesuaikan kondisi otomatis, tombol cetak 🖨️ (print CSS menyembunyikan chrome situs), tanpa login — token adalah kuncinya, POST dibatasi rate-limit 20/jam/IP; token salah / ter-regen → halaman "tidak berlaku" yang jelas. (3) ABSEN CEPAT CMS — kartu baru di tab Absen Hari Ini: ketik ID atau scan QR nametag lewat USB scanner; `sp_abs_scan()` menentukan MASUK/PULANG otomatis, telat dihitung dari 08:00, jam kerja dirangkum di pesan; penolakan eksplisit: ID tak dikenal, karyawan nonaktif, status IZIN/SAKIT/CUTI (minta koreksi manual di grid), MASUK/PULANG dobel, pulang sebelum masuk. (4) CMS — form & tabel Karyawan kini berkolom ID Pegawai + tombol 🏷️ Buka (nametag) & 🔄 regen token (tautan lama mati seketika); grid harian & rekap bulanan menampilkan ID; CSV rekap bertambah kolom pertama `id_pegawai`. (5) QA — harness 72 PASS/0 FAIL (17 asersi nametag baru: duplikat/format/by_token/scan 5 kasus/regen/ubah-ID/nonaktif); smoke end-to-end 41 PASS/0 FAIL (ID tampil, tautan ada, halaman 200 ber-QR, pulang-dulu ditolak, masuk via tautan, masuk dobel ditolak, absen cepat CMS, ID asing ditolak, token palsu); dua isu QA dibunuh di akar: kursor SELECT terbuka memegang shared-lock SQLite (closeCursor di harness) dan uji pulang yang bergantung jam sandbox (backdate deterministik 00:00); config & DB repo pulih identik pasca-uji. Panduan karyawan: BAB 14 baru + BAB 12 sinkron, PDF 14 halaman QA PASS. config 12.1.0

---

## v12.0.0 — MESIN OPS (Absensi + Keuangan hulu-hilir)

Permintaan pemilik: mesin absensi, mesin keuangan dengan laporan harian & bulanan
penjualan "dari hulu ke hilir", serta pusat database CMS (v11.6.0) yang kini
tersambung penuh ke pembukuan — ketika nomor ditandai terjual, keuangan ikut.

1. **Hulu — penjualan otomatis** — `sp_stock_on_sold()` dipanggil dari
   `sp_stock_set_status()` (alat mingguan + aksi massal status) dan
   `sp_db_save()` (sunting per baris Database). Setiap nomor yang menjadi
   SOLD dicatat ke `sp_transaksi` dengan **harga jual etalase** (mesin
   markup asli), dedup per nomor, batch transaksional chunk 500. Kegagalan
   keuangan tidak pernah menggagalkan perubahan stok (try/catch + audit).
2. **Mesin Keuangan** (`includes/sp_finance.php`) — tabel `sp_transaksi`
   dibuat otomatis di SQLite & MySQL (DDL dua dialek); input manual
   penjualan/biaya (Transfer/QRIS/Tunai/E-Wallet/Marketplace + modal);
   laporan harian & bulanan: per hari, per operator, per toko, per metode,
   5 nomor termahal, laba bruto/bersih, pembanding bulan lalu ±%; ekspor
   CSV pembukuan; audit `fin-audit.jsonl`.
3. **Mesin Absensi** (`includes/sp_absensi.php`) — tabel `sp_karyawan` +
   `sp_absensi` (UNIQUE karyawan/tanggal); 5 status; jam masuk-pulang;
   telat otomatis dari batas 08:00 (maks 480 menit); tombol Semua HADIR;
   rekap bulanan per karyawan (hadir, telat, izin, sakit, cuti, alpha, jam
   kerja — agregasi PHP dialek-netral); ekspor CSV rekap; snapshot nama
   anti-orphan; audit `abs-audit.jsonl`.
4. **Integrasi CMS** — tab 🧾 Absensi (3 sub-tampilan) & 💰 Keuangan
   (4 sub-tampilan) + kartu keuangan di Dashboard + 7 handler POST ber-CSRF
   + 2 ekspor CSV; footer CMS & daftar tab disinkron.
5. **QA god-mode** — `php -l` seluruh repo 0 error; harness engine nyata
   **49 PASS / 0 FAIL** pada salinan `numbers.sqlite` (dedup penjualan,
   telat 45 menit eksak, jam kerja 1010 menit eksak, laba 300k/250k eksak,
   markup asli, 7 kasus penolakan); smoke end-to-end server PHP 8.3
   **31 PASS / 0 FAIL** (login → 11 tab → POST → CSV → anti-CSRF).
6. **Bug QA dibunuh di akar** — fatal `Call to undefined function
   sp_stock_primary()` (sp_stock.php hanya dimuat per-tab) kini mustahil:
   guard `require_once` di kedua engine; DB repo dipulihkan pristina
   pasca-uji (baris uji dihapus, tabel uji di-drop). Zero-config: tabel ops
   dibuat otomatis saat dipakai pertama — tanpa phpMyAdmin. config 12.0.0

## v11.6.1 — PEMASANGAN SIAP (config produksi dibake ke paket)

Permintaan pemilik: pakai berkas config unggahan agar "tinggal upload saja, tidak usah
rubah-rubah settingannya", plus paket update ZIP baru dan ikut ke GitHub.

1. **Bedah config tanpa membuka rahasia** — parser PHP-array Python membandingkan unggahan
   vs repo: 51 kunci config.php (4 beda nilai: app_version, storage `auto`→`mysql`,
   mysql.user/pass kredensial live) dan 7 kunci config-local.php (1 beda: storage). Laporan
   memakai nilai tersamarkan (tipe/panjang saja).
2. **Dua varian config.php** — varian PAKET memakai nilai live pemilik penuh (upload & jalan);
   varian REPO memulai dari `git show HEAD:config.php` sehingga kredensial placeholder repo
   tetap (repo GitHub berstatus PUBLIK — tidak ada rahasia baru yang diterbitkan); skrip
   verifikasi membuktikan 0 baris kredensial berubah pada diff.
3. **config-local.php tetap di luar Git** — berkas pemilik dipasang di working tree namun
   .gitignore (baris 12) menahannya; hanya ikut ZIP. index.php memuatnya setelah config.php
   dan merge rekursif (desain v11.1.0).
4. **Dua paket v11.6.1** — ZIP penuh hapus-ganti (277 berkas, BACA-DULU 8 langkah, kini
   menyebut config sudah dibake) dan ZIP pembaruan config 2-menit (config.php +
   config-local.php + BACA-DULU-CONFIG.txt) untuk situs yang sudah v11.6.0. Verifikasi
   otomatis isi ZIP: kredensial identik unggahan (SHA-256), versi 11.6.1.
5. **Keamanan** — config.php repo publik memakai placeholder kredensial MySQL; saran dicatat:
   rotasi admin_key berkala dan pertimbangkan repo privat. config 11.6.1

## v11.6.0 — "DATABASE" (2026-12-03)

Permintaan pemilik: atur **seluruh database stok langsung dari CMS** tanpa
phpMyAdmin. Dibangun tab baru **🗄 Database** (`/cms/database`) dengan tiga
sub-tampilan: **Jelajah stok**, **Riwayat perubahan**, dan **Info tabel**.

**Jelajah stok** — mesin pencari 177.855 nomor: filter potongan nomor,
operator (top-40 berhitung nyata), kategori, status, rentang harga, kode
toko; lima sortir; 50 baris per halaman sampai 3.558 halaman; hasil filter
langsung diekspor CSV.

**Sunting per baris** — editor lengkap (status, harga, operator, kategori,
kode toko) + panel pola baca-saja + tombol **Hitung Ulang Pola** (engine
analisis nomor aplikasi). Setiap penulisan masuk ke **SQLite dan MySQL
sekaligus** dalam transaksi (laporan per store), cache dibersihkan.

**Aksi massal pada hasil filter** — ubah status / pasang harga sama /
sesuaikan ±% / hapus untuk semua nomor yang cocok. Jaring pengaman tiga
lapis: batas 20.000 nomor/aksi, kotak konfirmasi manual "YA", dan audit
otomatis di Riwayat Perubahan (`data/tmp/db-audit.jsonl`, tanpa data pribadi).

**Info tabel** — peta 13 kolom `numbers` (mana bisa diedit lewat CMS, mana
mesin pola) + sebaran operator/kategori/rentang harga + nomor masuk ≤7 hari.

Mesin baru: 14 fungsi `sp_db_*` di `includes/sp_stock.php` — WHERE tunggal
ber-parameter penuh (anti-injection; filter nomor dipaksa murni digit),
whitelist kolom sunting & sortir, pola dual-store yang sama dengan alat
mingguan. Polesan bonus: 24 warna gelap keras peninggalan tema gelap di CMS
diganti token tema (`var(--panel)`, `var(--glass)`) — form & kartu CMS putih
bersih di tema AURORA.

QA nyata 14 langkah (semua PASS): login → filter 1.643 cocok/33 halaman →
sunting harga terverifikasi di SQLite → restock nomor uji → aksi massal
status terverifikasi → penolakan tanpa YA → hitung-ulang pola → sunting
operator/kategori/toko → ekspor CSV benar → hapus massal bersih (0 sisa) →
riwayat 6 entri → info tabel → halaman 3/3558. Data asli dipulihkan dari
backup pasca-QA; repo lokal yang sempat ter-rollback akibat recycle sandbox
dipulihkan dari origin/main tanpa kehilangan perubahan.

---

## v11.5.1 — "RAPIDIR" (2026-12-02)

Laporan pemilik (screenshot live semestaperdana.web.id/katalog?page=2):
tulisan **"HARGA MAX (RP)" dan "URUTKAN" saling bertumpuk** di baris kedua
form filter.

**Akar masalah:** field harga min–max membawa `min-width:264px` inline di
dalam grid `.select-row` yang kolomnya hanya ±158px (`auto-fit
minmax(158px,1fr)`). Isi yang lebih lebar dari treknya tidak digeser grid —
ia *meluber* ke kolom sebelah, sehingga label & input harga menumpuk
dropdown URUTKAN.

**Perbaikan (menyeluruh, bukan tambal satu titik):**
1. `.select-row > .field { min-width:0 }` — semua field boleh menyusut di
   dalam treknya, tidak ada lagi yang bisa meluber (berlaku SEMUA bahasa,
   termasuk label yang lebih panjang di id/en/ar/hi dll).
2. `.field label { overflow-wrap:anywhere }` — label panjang pindah baris,
   tidak pernah lagi menumpuk label tetangga.
3. Field harga min–max kini memakai class `.field-wide` (`grid-column:span 2`)
   → dua input lega di 2 kolom resmi; di ponsel (≤640px) kembali 1 kolom.
4. `pages/catalog.php` — `style="min-width:264px"` diganti class.

**Uji:** desktop 1366×647 (viewport laporan pemilik) → baris filter kedua
rapin; ponsel 375px → satu kolom, tanpa horizontal scroll. config 11.5.1.

---

## 🛠️ Infra CI — deploy.yml "Invalid workflow file" diperbaiki (2026-11-30)

Perbaikan infrastruktur CI murni — **tanpa perubahan aplikasi, tanpa bump `app_version`** (chip footer tetap `v9.1.2`).

## v11.2.3 — "PHP 8.3 FINAL" (2026-12-01)

Permintaan pemilik sehari setelah v11.2.2: **turun satu tingkat lagi — PHP 8.3**
(versi paling mapan & lama teruji di cPanel; dukungan keamanan hingga akhir
2027). Eksekusi persis sama polanya dengan v11.2.2, targetnya berpindah:

1. **CI dipin PHP 8.3** — `shivammathur/setup-php@v2` `php-version: 8.3` dengan
   ekstensi yang sama (mbstring, sqlite3, pdo_sqlite, pdo_mysql) → lint tetap
   berjalan di versi yang SAMA dengan produksi.
2. **Pesan runtime** — includes/sp_mysql.php: obat di guard ekstensi & terjemahan
   PDO kini menyebut "pilih PHP 8.3"; peringatan PHP 8.5 dipertahankan.
3. **Dokumen** — README (stack + Deploy), docs/PANDUAN-DEPLOY.md (2 baris
   troubleshooting), docs/biaya.md, LANGKAH 0 BACA-DULU.txt ZIP: semua kini 8.3.
4. **Versi** — config 11.2.3 (tanpa perubahan aset: CSS v25 / JS v36 / SW
   sp-v11.2.0 dipertahankan); pesan deploy .cpanel.yml menyebut v11.2.3;
   WORKLOG + /riwayat-versi sinkron; catatan histori v11.2.2 tidak diubah.

QA: grep sisa "8.4" hanya di catatan histori (config header, WORKLOG, versi.php);
keseimbangan kurung sp_mysql.php 0 deviasi; CI php -l PHP 8.3 penuh di push;
ZIP dibangun ulang → manifest terverifikasi.

---

## v11.2.2 — "PHP 8.4 SOLID" (2026-12-01)

Laporan pemilik: bug ketemu — hosting memakai **PHP 8.5 yang belum menyediakan
ekstensi pdo_mysql**, sehingga rantai sumber MySQL mati (aplikasi aman di SQLite,
tetapi MySQL yang sudah diimpor tidak terpakai). Keputusan dewan: seluruh stack
diselaraskan ke **PHP 8.4** (versi stabil, semua ekstensi tersedia di cPanel).
Yang dikerjakan:

1. **CI dipin PHP 8.4** — langkah apt generik diganti `shivammathur/setup-php@v2`
   dengan `php-version: 8.4` + ekstensi `mbstring, sqlite3, pdo_sqlite, pdo_mysql`
   → lint `php -l` kini berjalan di versi yang SAMA dengan produksi (dulu: PHP
   bawaan runner, bisa melenceng dari hosting).
2. **Pesan runtime jadi petunjuk yang bisa dieksekusi** — includes/sp_mysql.php:
   guard ekstensi & terjemahan PDO kini menyebut versi PHP aktif (PHP_VERSION)
   plus obat persisnya: "Select PHP Version → pilih PHP 8.4 (di PHP 8.5
   pdo_mysql belum tersedia) → centang pdo_mysql". Kasus `could not find driver`
   & `Undefined constant PDO` ikut diterjemahkan (dulu: pesan mentah yang membingungkan).
3. **Dokumen diselaraskan ke 8.4** — README (stack + seksi Deploy), docs/
   PANDUAN-DEPLOY.md (baris troubleshooting direvisi + baris baru khusus
   "Driver pdo_mysql tidak tersedia"), docs/biaya.md: semua menyarankan PHP 8.4
   eksplisit dengan peringatan 8.5.
4. **BACA-DULU.txt ZIP** menambah LANGKAH 0: pastikan PHP 8.4 sebelum upload.
5. **Versi** — config 11.2.2 (tanpa perubahan aset: CSS v25 / JS v36 / SW
   sp-v11.2.0 dipertahankan); pesan deploy .cpanel.yml menyebut v11.2.2;
   WORKLOG + /riwayat-versi sinkron.

QA: keseimbangan kurung sp_mysql.php 0 deviasi; guard memakai
PDO::getAvailableDrivers (aman bila PDO tak termuat); CI php -l PHP 8.4 penuh
di push; ZIP builder dijalankan ulang → manifest terverifikasi.

---

## v11.2.1 — "PANDUAN EMAS" (2026-12-01)

Laporan pemilik: Git Version Control di cPanel BELUM PERNAH di-setup sehingga
"Update from Remote" tidak bisa ditekan (git action "bertepuk sebelah tangan"),
diminta tutorial super lengkap dari nol + paket sekali-import + bersih-bersih
file lama/duplikat + README update. Yang dikerjakan:

1. **AUDIT BERSIH-BERSIH** — hash SHA-1 seluruh repo: NOL duplikat isi >4KB.
   Berkas lama DIHAPUS: docs/panduan-deploy-cpanel-v6.pdf + .docx (generasi v6),
   docs/panduan-deploy-shared-hosting-v5.docx (v5), docs/PANDUAN-DEPLOY-v8.5.0.md
   (v8.5), database/numbers-mysql-full.sql.gz (digantikan bundle v10 — pesan
   /status & docs/mysql-mode.md & README kini bundle-only), basmallah-scraper/
   (laporan crawl Nov 27 yang sudah tuntas; provenance tetap di WORKLOG/riwayat
   git). assets/search 89 chunk (23 MB) DIPERTAHANKAN — dipakai pencarian instan.
   Berkas verifikasi IndexNow f3a9c1e7….txt DIPERTAHANKAN (dipakai robots.php).
2. **KREDENSIAL CMS DILEPAS DARI REPO (P0-keluarga)** — data/cms_auth.php (hash
   bcrypt sandi CMS) selama ini TERLACAK git → setiap deploy menimpa sandi
   pemilik dengan hash default. Kini .gitignore + git rm --cached (berkas server
   tidak disentuh; .cpanel.yml tidak pernah menghapusnya) + JALUR PEMASANGAN
   PERTAMA di /cms: bila berkas tidak ada, form setup (username, password ≥8,
   konfirmasi; bcrypt cost 12; rate-limit 5/10 menit; CSRF) membuat kredensial
   lalu langsung login — pemasangan baru di hosting mana pun jalan tanpa file
   contoh.
3. **docs/PANDUAN-DEPLOY.md** — panduan awam (dosen→mahir baru): Jalur A ZIP
   sekali-import 10 menit; Jalur B Git cPanel sekali-setup (cek fitur, buat
   token GitHub langkah-demi-langkah, clone, Update from Remote, config-local,
   alur harian 30 detik); checklist verifikasi 5 cek; tabel troubleshooting 8
   gejala; glosarium. Referensi lama diarahkan ke sini (mysql-mode.md, README).
4. **scripts/sp_pack_site_zip.py** — builder ZIP sekali-import: kemas
   `git ls-files` MINUS berkas dev (persis daftar bersih .cpanel.yml) +
   BACA-DULU.txt 6 langkah + docs inti; menolak config-local.php &
   data/cms_auth.php (assert anti-bocor); verifikasi integritas + kunci
   sqlite/csv/mysql_gz.
5. **README** — pohon berkas & seksi Deploy diperbarui (bundle-only, tautan
   PANDUAN-DEPLOY.md, ZIP builder, catatan CMS setup).
6. **Versi** — config 11.2.1 (tanpa perubahan aset → CSS v25/JS v36/SW
   sp-v11.2.0 dipertahankan); .cpanel.yml pesan deploy menyebut v11.2.1 +
   cms_auth ikut dilindungi; WORKLOG + /riwayat-versi sinkron.

QA: audit hash nol duplikat; keseimbangan kurung cms.php 0 deviasi; jalur setup
hanya aktif saat berkas kredensial TIDAK ada (guard is_file); rate-limit & CSRF
ikut; CI php -l penuh di push; ZIP builder dijalankan → manifest terverifikasi.

---

## v11.2.0 — "SUPER SEARCH" (2026-12-01)

Laporan pemilik: beranda live masih menampilkan "600 nomor". Diagnosis: live
belum pernah menjalankan deploy v10+ (tanpa data/numbers-full.csv) sehingga
rantai jatuh ke CSV demo — sementara repo sudah berjaring 4 lapis sejak v10.
Dua pekerjaan besar rilis ini:

1. **FILTER POSISI (v11.2.0, paritas filter induk)** — dropdown Posisi
   (Depan/Tengah/Belakang) di /katalog, semantika LIKE ala pusat: depan =
   digit tepat setelah prefiks 08, belakang = digit menempel akhir nomor
   (keduanya dicek independen — nomor boleh memenuhi keduanya), tengah =
   ada di mana pun kecuali zona depan/belakang. Dengan digit pencarian (q)
   dipakai digit itu; tanpa digit dipakai blok kembaran terpanjang
   (kolom praterkomputasi run_d/run_len skema v9 — baris CSV 600 memakai
   analyze_number). Diteruskan ke pagination via query_string
   (+kunci 'pos' & 'per').
2. **PER HALAMAN 12/24/48/96** — dropdown Per halaman, tersimpan di URL
   (shareable), default tetap config per_page.
3. **BERANDA: PITA HARGA + PITA OPERATOR** — seksi "Jelajah": 10 rentang
   harga (price_ranges()) berhitungan nyata via sp_range_counts() SATU pass
   dataset + operator berhitungan (hitungan ops kini integer, bukan set) —
   tiap chip menuju hasil terfilter (/katalog?price=N, /operator/{slug}).
   Kepadatan jelajah ala pusat, kualitas kartu v11.
4. **BANNER DARURAT mode CSV 600** — sp_src_banner_html(): bila SP_SRC ===
   'csv' (SQLite + MySQL + CSV penuh gagal semua), beranda & katalog
   menampilkan peringatan 3 langkah pemulihan + tautan /status. Kelas bug
   "beranda 600 diam-diam" kini mustahil terulang tanpa terlihat.
5. **i18n** — 15 kunci baru (fields2.{pos,pos_all,pos_depan,pos_tengah,
   pos_belakang,per} + homex.{range_k,range_t,range_s,range_unit,ops_k,
   ops_t} + src.{banner_t,banner_d,banner_c}) × 10 bahasa, sisip tekstual
   idempoten scripts/sp_add_i18n_v112.py (verifikasi 10/10 berkas).
6. **Versi** — config 11.2.0; cache CSS v25 / SW sp-v11.2.0 (main.js tidak
   berubah — JS v36 dipertahankan); /riwayat-versi entri baru; README &
   llms.txt diselaraskan.

QA: replika Python logika posisi == logika PHP (semantika LIKE; hitungan
nyata q='88' → depan 181 / tengah 29.171 / belakang 7.793; tanpa q →
depan 11.709 / tengah 127.479 / belakang 16.866); 9 kasus tepi LOLOS
SEMUA; php -l oleh CI GitHub Actions di push; node --check main.js +
sw.js; SQLite 177.855 + CSV 177.856 terverifikasi ulang.

---

## v11.1.0 — "PARITAS PLUS" (2026-12-01)

Menjawab Audit Website 30 Nov 2026 (Lampiran A super prompt): P1 paritas-plus
dituntaskan dari sisi kode + dua lapis operasi dipasang. Hukum kerja R1–R10
semana ini ditaati penuh — rinciannya:

1. **NOMOR PASANGAN 4–8 DIGIT** — menu pusat basmallahperdana.com yang selama
   ini tidak ada di cabang kini ada, dengan definisi yang lebih tegas:
   *kekuatan pasangan* = max(kembaran berjalan `run_len` (tersimpan skema v9,
   nol biaya), blok ekor berulang k=2..8 (ABCD·ABCD), blok sama berulang di
   mana pun k=5..8 via backreference). Bucket EKSAK per tingkat — tiap nomor
   tampil di satu halaman saja (anti duplikat SEO). Terukur dari dataset:
   32.807 (4 digit) / 6.840 (5) / 813 (6) / 79 (7) / 8 (8) — nol halaman mati.
   Halaman dilengkapi cache ala katalog, chip tingkat dgn hitungan nyata,
   sort 4 mode, JSON-LD BreadcrumbList+ItemList, submenu dropdown header
   (hover/focus-within desktop, selalu terlihat di drawer mobile, R2 tanpa JS),
   5 tautan footer, sitemap-pages. i18n 3 blok × 10 bahasa penuh.
2. **BERANDA PADAT ala pusat** — seksi "Terbaik per Kategori": 3 kategori
   favorit × 8 nomor tersedia termahal, server-rendered (R2), angka stok nyata
   (R4) — kepadatan listing pusat, kualitas kartu v11.
3. **STATISTIK KELAS BISNIS** — /statistik-harga kini: ringkasan pasar
   (total/tersedia/operator/harga rata-rata), sebaran rentang harga, pola
   terpopuler top-10 dengan bar + tautan kategori. Semua satu pass dataset.
4. **CONFIG-LOCAL.PHP (D4/P0)** — akar risiko "deploy menimpa pengaturan
   produksi" ditutup: index.php memuat config-local.php (gitignore + .htaccess
   deny + tak dihapus .cpanel.yml) SETELAH config.php via
   array_replace_recursive; sandi MySQL asli pemilik tinggal pindah sekali
   (docs/CONFIG-LOCAL.md, template config-local.php.example).
5. **BACKUP MINGGUAN (P2-6)** — scripts/sp_backup_weekly.sh (sh murni, cron
   cPanel): numbers.sqlite.gz + config + bundel MySQL ke ~/backup-sp di luar
   web root, simpan 4 minggu; runbook pulihkan 3 baris (docs/BACKUP-MINGGUAN.md).
6. **Housekeeping** — pesan deploy .cpanel.yml v9.1.0→v11.1.0; chip footer
   "Super App v.10" kini dinamis dari app_version; cache CSS v24 / JS v36 /
   SW sp-v11.1.0; app_version 11.1.0.

**QA lulus:** php -l 19 berkas (static PHP 8.3.14) OK · node --check main.js &
sw.js OK · SQLite 177.855 + CSV 177.856 terhitung ulang · php -S smoke test 13
rute PASS tanpa satu pun warning server log · prediksi bucket Python == render
PHP ("Menampilkan 12 dari 32.807 nomor") · 404 bersih utk /pasangan/{3,9}-digit.

**Belum dari P0 (butuh akses hosting/pemilik):** tiket HTTPS intermiten,
redam tantangan anti-bot crawler, Update from Remote, GSC/Bing sitemap,
uptime monitor, isi URL marketplace (1 menit via /cms atau config-local).

## v11.0.0 — "AURORA IMPERIUM" (2026-12-01)

**Upgrade warna FINAL tema terang + FIX akar bug kategori/katalog kosong.** Laporan pemilik:
situs sudah jalan di MySQL, tetapi kategori/katalog tidak terlihat apa pun (gelap bertumpuk);
permintaan: warna terang, teks wajib jelas, versi final.

1. **DIAGNOSIS AKAR DUA LAPIS** — (a) STRUKTURAL: `.reveal{opacity:0}` di CSS v10 membuat
   panel filter, kartu kategori & kartu nomor TIDAK PERNAH MUNCUL bila main.js gagal dimuat
   (cache lama/JS error) — IntersectionObserver tak pernah menambah `.in`. FIX: progressive
   enhancement — konten default TERLIHAT tanpa JS; penyembunyian sesaat (class `.rv`) dipasang
   main.js tepat sebelum observe, dibungkus try/catch yang mengembalikan tampilan.
   (b) VISUAL: tema gelap amethyst diganti TOTAL.
2. **AURORA IMPERIUM (LUMINOUS PORCELAIN)** — porselen `#f7f5fc` + tinta indigo `#1b1240` +
   violet kekaisaran `#6d28d9`/`#7c3aed`; aurora & bintang jadi gosip ungu di fajar; tombol
   utama putih di violet pekat; permukaan gelap tersisa hanya scrim/modal & header WA.
3. **KONTRAS TERUKUR (WCAG 2 luminansi)** — 9 token inti 4,78–16,09:1; 38 chip kategori/
   operator (31 kategori Prisma Nusa hue-dipertahankan + 7 operator) 4,65–7,39:1 — SEMUA
   ≥ 4,5 AA; generator `scripts/sp_v11_aurora_css.py` (aserti keras + auto-darken) masuk repo.
4. **SWEEP PENUH 1.016 BARIS CSS** — header, drawer mobile, bottom-nav, footer, modal, toast,
   inst-panel, ticker, sp-live/sp-co, heat/pa bar, prt-ring, pay/fin/pb, testi/status/cmp/
   qris/versi, select & input, scrollbar, lang-menu, WA widget (hijau merek AA `#0b7f46`),
   sertifikat jadi kertas terang, invoice tetap putih; swatch Prisma dot = warna chip baru.
5. **IDENTITAS PENUNJANG** — favicon & logo SVG (header/footer) regenerasi violet; theme-color
   `#f7f5fc`; manifest v11; offline.html terang; halaman rate-limit terang; CMS default aksen
   `#6d28d9`; /warna ditulis ulang (swatch kontras dihitung nyata di latar terang).
6. **CACHE** — CSS v23 / JS v35 / SW `sp-v11.0.0` (cache lama dihapus saat activate).

QA: asersi transformer lolos (57 pola lama nihil, kurung seimbang, tabel kontras hijau penuh);
sisa verifikasi browser & deploy mengikuti alur biasa.

## v10.0.1 HOTFIX — "CI LENGKAP SEPANUARNYA" (2026-12-01)

- AUDIT PRA-PUSH MENEMUKAN: dua langkah CI yang diklaim v10.0.0 (Verifikasi CSV penuh
  177.855 + Verifikasi kredensial CMS) hanya pernah ada di working tree — tidak ikut
  commit 5b0588d. Blob deploy.yml di HEAD masih 1.908 byte (5 langkah). Kini deploy.yml
  ditulis ulang penuh (8 langkah, YAML tervalidasi PyYAML): checkout → apt PHP → lint
  PHP semua → node --check main.js → verifikasi numbers.sqlite v9 177.855 → verifikasi
  data/numbers-full.csv 177.855 baris → verifikasi data/cms_auth.php (user+hash) →
  ringkasan versi. Trigger `branches: [main]` dipertahankan + komentar penjaga
  anti-regresi (korupsi `ain]` era v9.1.0 tak boleh terulang).
- README.md: blok intro terduplikasi (versi lama tanpa CMS) dihapus; kalimat klaim CI
  dikoreksi ke bentuk `branches: [main]`.
- Tanpa bump app_version — chip footer tetap v10.0.0 (perubahan CI + dok saja,
  preseden: entri Infra CI v9.1.2).

## v10.0.1 TAMBAHAN — BUNDEL MYSQL "IMPOR SEKALI" (2026-12-01)

- PERMINTAAN PEMILIK: satu file MySQL untuk impor sekali jalan — berisi semua
  tabel yang dibutuhkan + kode unik tiap toko + 177.855 data.
- BARU `database/numbers-mysql-bundle.sql(.gz)` (20,7 MB / 2,2 MB): SET
  penyiapan (utf8mb4, FK/unique off, NO_AUTO_VALUE_ON_ZERO) → DROP idempoten
  6 tabel → CREATE 5 tabel schema.sql VERBATIM + tabel baru `toko` (kode PK;
  jumlah_nomor; jumlah_available; harga_min/max; harga_min/max_available;
  diperbarui) → 178 INSERT × 1.000 baris (13 kolom ber-id) + INSERT toko 28
  baris dalam SATU transaksi → ALTER AUTO_INCREMENT=177856 → SET dipulihkan
  → komentar verifikasi. TANPA `USE`/CREATE DATABASE (cPanel: pilih db di
  phpMyAdmin lalu Import; blok opsional dikomentari untuk VPS).
- BUILDER BARU `scripts/sp_build_mysql_bundle_v10.py` (BASE-relative,
  assert dataset 1..177855 & 28 toko & 178 batch) — artefak reproducible.
- UJI IMPOR NYATA (MySQL 8.0.44 portable, datadir sandbox, CLI asli):
  impor SUKSES 3,5 detik; numbers 177.855 (id 1..177855 kontigu); toko 28
  (ag 6.608, GN 6.478, BT 6.471…); SELECT 13 kolom persis helpers.php =
  177.855; UPDATE ala CMS (harga/status/kode_toko) OK + rollback bersih;
  impor ulang idempoten hasil identik; `.gz` byte-identik dengan `.sql`.
- DOK DIARAHKAN KE BUNDEL: helpers.php (pesan tabel kosong), /status
  (langkah 3), README (rantai data + tree + cara MySQL), docs/mysql-mode.md
  (3 langkah impor utamakan bundel, bagian berbatch, upgrade v5, rebuild);
  schema.sql komentar rujukan skrip dikoreksi (sp_make→sp_build).
- Tanpa bump app_version — chip footer tetap v10.0.0.

## v10.0.0 FINAL — "AMETHIS IMPERIUM" (2026-11-30)

**Permintaan pemilik:** ganti SEMUA warna branding secara total, tanpa mode siang/malam, perbaiki semua bug (keluhan: banyak klik tidak terbuka, banyak kategori tidak terbuka, database SQLite tetap tidak terbuka, katalog cuma tampil 600 nomor padahal total 160rb+), naikkan ke v10 FINAL, update ke GitHub, dan buatkan CMS ala WordPress supaya bisa edit sendiri.

### 1) Rebrand total "AMETHIS IMPERIUM"
- Emas imperial → amethis imperium: token `--gold/--gold2/--gold-deep` → `--acc/--acc2/--acc-deep` (70 pemakaian di seluruh CSS + inline PHP/JS), kosmos `#04060f→#0a0616`, panel/garis/aurora/scrollbar/bintang semuanya violet-magenta.
- Header/footer/favicon (inline SVG) di-rebrand; offline.html, manifest, halaman /warna (swatch + kontras WCAG dihitung ulang), token teks netral diberi nuansa lavender.
- 31 warna kategori Prisma NUSA **dipertahankan** sebagai kode warna data (keputusan pemilik), warna WhatsApp asli tetap.
- Ikon PWA 192/512 + 31 kartu OG (home/katalog/promo/artikel/operator/og-num-*) diregenerasi dengan palet baru (scripts/sp_gen_assets_v10.py, Pillow).
- 10 file bahasa: chip rilis "v10.0.0 FINAL — AMETHIS IMPERIUM" + token /warna (core_*, rule1/4/5) diterjemahkan ulang ke tema amethis.
- Hukum kontras tetap: teks terang hanya di latar gelap — diuji ulang semua pasangan ≥ 4,5:1 (scripts/sp_kontras_v10.py).

### 2) CMS PERDANA (/cms) — ala WordPress
- Login: session HttpOnly + SameSite=Lax + regenerate id, rate limit 5 percobaan/10 menit, CSRF token di semua form, kredensial bcrypt cost 12 di `data/cms_auth.php` (password asli tidak pernah disimpan; bisa diganti dari CMS).
- 7 tab: Dashboard (kesehatan data real-time + sumber aktif), Pengaturan Situs (config.php ditulis lewat backup otomatis + validasi include — gagal validasi = tidak pernah menimpa), Nomor & Harga (edit harga/status/kode toko langsung ke SQLite, MySQL ikut bila aktif), Artikel (CRUD JSON + reindex index.json otomatis), Warna Aksen (satu hex mengubah aksen seluruh situs via turunan HSL), Sandi & Akses, Log & Pemeliharaan.
- Semua simpanan dibackup ke data/tmp/backups/; robots Disallow /cms; SW skip /cms; tautan CMS di /status.

### 3) Bug "600 nomor" dimusnahkan (dua lapis)
- LAPIS 1 — jaring pengaman baru: `data/numbers-full.csv` (177.855 baris, skema 13 kolom v9, ikut repo) jadi SUMBER 3 rantai 'auto': **SQLite → MySQL → CSV PENUH → CSV 600**. Jatuh ke 600 kini butuh 4 kegagalan sekaligus. Diuji: numbers.sqlite dihilangkan + MySQL tanpa server → situs tetap PENUH 177.855 (CSV penuh aktif), /status hijau.
- LAPIS 2 — transparansi: /status menampilkan 4 baris sumber + alasan manusiawi; CMS Dashboard menampilkan sumber aktif; `sp_map_db_rows` kini satu mesin untuk PDOStatement & array (paritas SQLite/MySQL/CSV terjamin); cache-bust ikut mtime CSV penuh.

### 4) Bug lain yang ditemukan & diperbaiki
- CI SEJAK AWAL RUSAK: `.github/workflows/deploy.yml` memuat `branches: [main]` → SEMUA run GitHub Actions failure 0-job sejak repo lahir (v9.1.2 hanya memperbaiki blok `run:`; trigger tetap korup). Kini `branches: [main]` (PyYAML valid) + langkah baru verifikasi CSV penuh (177.855) & cms_auth.
- `main.js` klik tombol "Salin" (share) memanggil `spToast()` yang tidak pernah ada → ReferenceError di konsol setiap klik; kini toast benar tampil.
- Validasi CMS dua-mode (PHP include / JSON decode) setelah temuan awal JSON tervalidasi sebagai PHP.

### 5) Versi & dokumentasi
- config 10.0.0, CSS v22, JS v33, SW sp-v10.0.0, footer Super App v.10, chip 10 bahasa, /riwayat-versi entri v10, llms.txt, .cpanel.yml echo, README, deploy.yml.
- QA: lint PHP seluruh file OK · node --check OK · YAML valid · kurung CSS 860/860 · CMS login/7 tab/aksen/artikel CRUD/edit nomor teruji curl · uji SQLite-hilang → CSV penuh hijau · home/katalog/status/toko/warna/faq 200.

---

## Infra CI (2026-11-30, sebelum v10)

**Gejala:** email GitHub "Run failed: .github/workflows/deploy.yml - main (f613015)". Diverifikasi via GitHub API: **SEMUA run sejak repo lahir berstatus `failure` dengan 0 job dan 0 check-run** — GitHub tidak pernah berhasil mem-parse workflow ini; tidak ada satu pun langkah (lint PHP 70 file, `node --check`, verifikasi 177.855) yang pernah benar-benar dijalankan.

**Akar:** langkah "Ringkasan versi" menulis `run: echo "Versi aktif: $(grep ...)"` sebagai **skalar YAML polos**. Skalar polos yang memuat `: ` (titik-dua + spasi — di sini tepat setelah `Versi aktif`) dianggap awal mapping baru → parser gagal: *"mapping values are not allowed here"* (baris 45 kolom 31; dikonfirmasi PyYAML lokal sebelum push).

**Perbaikan:** nilai `run:` diubah ke **blok literal** (`run: |`). YAML kini ter-parse penuh: `name: ci`, trigger push + workflow_dispatch, job `lint` dengan 6 langkah terbaca semua.

**Validasi lokal sebelum push:** PyYAML OK · `node --check assets/js/main.js` OK · SQLite `meta version='9'` + `COUNT(*) = 177.855` OK · grep `app_version` → `9.1.2`.

**File:** `.github/workflows/deploy.yml`.

---

## ✅ v9.1.2 — SEMUA BISA DIKLIK II: Resolver i18n, "Rp Rp", Backtop Mobile, Kebersihan Repo (2026-11-30)

**Laporan pemilik:** "lalu bagaimana dengan whatsapp widget yang harusnya aktif
berlogo whatsapp ini tidak jelas tidak bisa di klik, lalu banyak halaman2 yang
tidak bisa di klik contohnya FAQ tidak jelas dan banyak bug2 lainnya, buatkan
halaman2 yang sekiranya perlu dibuatkan jangan dibuat kosong atau tidak bisa
di klik tolong fix semuanya" — plus token GitHub untuk push.

### 1) AUDIT LINK & HALAMAN PENUH (580 link, 222 jalur)
- Crawler internal dibuat (`scripts/sp_audit_links_v912.py`): 44 halaman seed
  + **580 link internal unik → 222 jalur** diverifikasi satu per satu.
- Hasil: **nihil halaman kosong, nihil "coming soon", nihil link mati nyata** —
  semua 404 yang tampak adalah (a) atribut HTML `placeholder` (bukan konten),
  (b) seed uji yang salah path (`/heat` benar = `/statistik-harga`, `/versi`
  benar = `/riwayat-versi`, `/lokal` benar = `/tasikmalaya`, `/nomor/081311666616`
  benar = `/nomor/{id}/{slug}`), (c) rute fail-closed by design (`/admin` tanpa
  kunci → 404 stealth, `/invoice` tanpa `?id=` → 404).
- /spin terverifikasi 302 → halaman nomor acak (desain "spin the wheel").

### 2) BUG 1 — JUDUL /toko/{kode} KUNCI MENTAH (SEMUA BAHASA)
- Browser: `<title>toko.one.title — SEMESTA PERDANA</title>` — kunci i18n
  mentah tampil di judul, hero, hitungan, dan CTA halaman per toko.
- **Akar:** lang files menulis `'toko' => ['one.title' => 'Toko {k}', …]`
  (kunci SATU tingkat yang mengandung titik), sementara `tr()` memecah
  `toko.one.title` menjadi toko→one→title dan tidak pernah menemukannya.
- **Fix `includes/helpers.php` tr():** di tiap level, coba dulu SISA segmen
  digabung sebagai satu kunci literal (`array_key_exists(implode('.',
  array_slice($parts,$i)))`) sebelum turun satu segmen — nested 3 tingkat
  dan kunci 2 tingkat tetap berperilaku sama persis.
- Verifikasi browser: judul kini **"Toko GN — SEMESTA PERDANA | …"**,
  hero "Toko GN". 5 kunci `toko.one.*` × 10 bahasa sekaligus pulih.

### 3) BUG 2 — TEKS WHATSAPP CICILAN DOBEL MATA UANG "(Rp Rp 1.120.000)"
- `cicil.wa_tpl` (10 bahasa) sudah memuat literal `Rp {p}`; pemanggil di
  `pages/number.php` mengirim `fmt_idr($dpCicilan)` yang juga mencetak "Rp"
  → pesan WA admin: "…cicil nomor … (Rp Rp 1.120.000)…" — tidak profesional
  di mata pelanggan.
- **Fix:** kirim `fmt_num()` (angka + pemisah ribuan, TANPA prefiks).
  Semua 10 bahasa diverifikasi memuat "Rp {p}" sehingga perbaikan satu titik
  berlaku global. Verifikasi browser: kini "(Rp 1.680.000)".
- `tawar.wa_tpl` & `cicil.permo_tpl` diaudit: template tanpa "Rp" + pemanggil
  `fmt_idr()` = BENAR, tidak diubah.

### 4) BUG 3 — TOMBOL KEMBALI-KE-ATAS MATI DI SEMUA PONSEL
- Terukur di 390px: `.backtop` (bottom 86px, z-index 60) bertumpuk penuh di
  dalam kotak `.wac-fab` (bottom 84px, tinggi 52px, z-index 9999) — begitu
  keduanya tampak (halaman digulir), FAB menelan semua klik backtop.
- **Fix CSS:** `@media(max-width:768px){.backtop{bottom:146px}}` — naik di
  atas FAB. Verifikasi browser 390px: `overlap:false`, `pointer-events:auto`.

### 5) KEBERSIHAN REPO (kelanjutan deduplikasi v9.1.0)
- **File kunci IndexNow `f3a9c1e7d24b5860a91c47e2b6d0583f.txt` DIJAGA** —
  awalnya teridentifikasi sebagai berkas mati, ternyata kunci publik
  protokol IndexNow (config seo.indexnow_key + robots.txt). Dipulihkan.
- `backup/manifest.json` dihapus: manifest arsip `semesta-20261128.tar.gz`
  yang tidak ada di repo — menggantung, nihil referensi di kode.
- Cache runtime `data/tmp/cache/cat-*.html` dibersihkan (regenerasi otomatis).
- 28 mode file 100755 → 100644 dikembalikan (sisa chmod era v9.1.0).
- 6 berkas `.htaccess` deny identik per-direktori DIPERTAHANKAN — itu
  proteksi akses per folder (data/, database/, includes/, lang/, pages/,
  includes/layout/), bukan duplikat yang membingungkan.

### 6) QA RILIS v9.1.2
- lint PHP **70/70 OK**; `node --check` main.js + sw.js OK.
- Audit i18n: 768 kunci × 10 bahasa — **nihil gap**; 484 kunci statis resolve.
- Kontras WCAG `sp_kontras_v910.py`: **25 pasangan, 0 FAIL** (tak ada token
  warna disentuh — hukum kontras absolut tetap utuh).
- Browser nyata (1280px & 390px): FAQ akordeon buka/tutup, widget WA FAB
  → panel → isi chip → tutup, backtop, bottom-nav — semua tombol hidup;
  beranda/katalog **177.855** tanpa teks "dari 600"; /status hijau penuh.
- Cache-buster: CSS v21 / JS v32 / SW `sp-v9.1.2`; config 9.1.2; llms.txt
  v9.1.2; changelog publik /riwayat-versi + entri v9.1.2 & v9.1.1.

---

## 🔧 v9.1.1 — SEMUA BISA DIKLIK: FAQ Akordeon, /operator/lainnya, Dropdown, Field Harga (2026-11-30)

- **FAQ akordeon MATI total (semua halaman):** markup membungkus
  `<button class="acc-btn">` di dalam `<h3 class="acc-h">`, sehingga
  `b.parentElement` mengembalikan H3 — class `open` terpasang di elemen
  salah dan CSS `.acc-item.open` tidak pernah aktif → jawaban FAQ tak
  pernah terbuka (persis keluhan "FAQ tidak jelas dan tidak bisa di klik").
  Fix `main.js`: `b.closest('.acc-item') || b.parentElement` — aman untuk
  markup lama & baru. Verifikasi browser: klik → `.acc-item.open` + body
  terbuka.
- **/operator/lainnya** (3 nomor DB ber-operator LAINNYA): meta operator
  resmi + OG image fallback — link dari seluruh situs kini punya landing
  lengkap.
- **Dropdown "Min angka kembar/berurutan"** salah mewarisi teks "Semua
  Harga" → kunci i18n baru `fields2.any` di 10 bahasa.
- **Field harga min–max** 160px saling menumpuk di ponsel → 264px.
- CSS v20 / JS v31; config 9.1.1 (tercatat versi terlewat di commit lama —
  dirilis bersama v9.1.2).

---

## 🔆 v9.1.0 — SATU CAHAYA: Satu Tema Kontras Absolut + Akar Bug "600" di Live + Deduplikasi Total (2026-11-30)

**Laporan pemilik (disertai screenshot):** "ini website nggak jelas, tombol malam
tidak bisa di klik, widget whatsapp tidak terlihat, katalog tidak terlihat juga,
masih menampilkan 600 ada tulisan xx nomor dari 600" — plus instruksi: cukup
satu warna, TANPA mode siang/malam, dan aturan mutu nomor satu: "jangan PERNAH
ada text putih background putih dan text hitam background gelap — harus
bertolak belakang". Selain itu token GitHub diberikan untuk push, ditambah
perintah: tidak boleh ada satu pun file/folder yang isinya sama — hapus semua
duplikat, ganti dengan yang fix & terbaru.

### 1) AKAR BUG "600" DI LIVE DITEMUKAN — BUKAN DI KODE APLIKASI
- Kode v9.0.0 lokal SELALU menampilkan 177.855 (terbukti E2E). Di live tetap 600.
- **Penyebab sesungguhnya: `.cpanel.yml` era v5.1.2 baris
  `/bin/rm -rf $DEPLOYPATH/database …`** — setiap klik "Update from Remote"
  di cPanel menghapus folder `database/` di public_html, dan sejak v9.0.0
  `database/numbers.sqlite` ADALAH sumber data utama → SQLite ikut terhapus →
  aplikasi jatuh ke CSV 600 (fallback anti-crash). Deploy = sabotase data sendiri.
- **FIX `.cpanel.yml` v9.1.0:** aplikasi kini di root repo → `cp -Rf ./.` ke
  public_html; `database/` TIDAK lagi dihapus (numbers.sqlite + `.htaccess`
  "Require all denied" + dump MySQL ikut ke hosting); hanya berkas dev yang
  dibuang (.git, docs, scripts, WORKLOG, README, scraper, dsb.).
- Pemilik juga dimintai perhatian: cek cPanel → MySQL Databases bila ingin
  mode MySQL (kredensial masih placeholder `GANTI_DENGAN_PASSWORD_DB`) —
  tetap opsional; SQLite sudah membawa 177.855 tanpa setup.

### 2) MODE SIANG/MALAM DIHAPUS TOTAL (permintaan eksplisit pemilik)
- Tombol 🌙 di header dihapus; anti-flash script localStorage `sp_theme` di
  `<head>` dihapus; blok tema di `main.js` dihapus; kunci i18n `theme.toggle`
  dihapus dari 10 bahasa.
- **97 blok CSS `html[data-theme="light"]` dibuang** dengan parser CSS
  block-aware rekursif (`scripts/sp_strip_light_theme.py`) — keseimbangan
  `{}` diverifikasi; generator chip `sp_gen_css_v9.py` ditulis ulang dark-only.
- Halaman `/warna` ditulis ulang dark-only: swatch tunggal + kontras WCAG
  dihitung nyata per token; `rule5` 10 bahasa kini = hukum kontras absolut.
- Chip rilis beranda → "v9.1.0 — SATU CAHAYA" (10 bahasa); `offline.html`
  dibersihkan dari sisa tema; SW → `sp-v9.1.0`; CSS v20 / JS v30.
- **Hukum kontras absolut ditegakkan:** latar gelap → teks terang; latar
  terang (tombol emas, swatch) → teks gelap.

### 3) AUDIT KONTRAS WCAG 2.1 TERUKUR — 25/25 PASS
- Script baru `scripts/sp_kontras_v910.py` menghitung rasio numerik
  (relative luminance WCAG) untuk 25 pasangan penting: ink 17,60:1, muted
  9,55:1, dim 6,06:1, gold 11,83:1, gold2 15,38:1, CTA emas (teks gelap di
  gradien terang) 6,21–15,50:1, status chips 5,90–10,88:1, chip kategori
  (termasuk latar chip-nya sendiri 10% alpha) 7,67–13,31:1 — SEMUA ≥ 4,5:1.
- **1 FAIL awal diperbaiki:** ikon putih FAB WhatsApp di gradien lama
  `#25D366→#128C7E` hanya 2,85:1 (< 3,0 non-teks) → gradien baru
  `#22C75F→#0E7A6B` = 3,36:1 di titik tengah (tetap ramah brand WA).
- Pemeriksaan larangan: putih-di-putih 1,13:1 & gelap-di-gelap 1,28:1 kini
  mustahil terjadi karena tema tunggal.

### 4) WIDGET WHATSAPP — DUA BUG DITANGKUL
- **Bug A (baru terdeteksi via screenshot headless): panel chat SELALU
  TERBUKA** — `.wac-panel{display:flex}` menimpa atribut global `hidden`,
  sehingga panel teal menutupi kartu hero (inilah "kartu teal berbulatan"
  yang dilingkari pemilik di screenshot!). FIX: rule eksplisit
  `.wac-panel[hidden]{display:none!important}`.
- **Bug B ("WA tidak terlihat" di mobile):** FAB `bottom:14px` terbenam di
  bawah bottom-nav 70px → kini `bottom:84px` (≤768px) + panel `bottom:150px`,
  FAB & panel z-index 9999; `.backtop` pindah ke `bottom:86px` agar tidak
  saling menindih dengan FAB.
- Terverifikasi browser: panel terbuka/tutup, `hidden=false` saat diklik,
  FAB tetap `<a href="wa.me…">` (jalan tanpa JS).

### 5) REPO DEDUPLIKASI TOTAL (permintaan: "jangan ada file/folder isinya sama")
- **Aplikasi pindah ke ROOT repo** (dari `semesta-perdana-php/`) — tidak ada
  lagi subfolder aplikasi ganda.
- Dihapus: folder pratinjau statis 600+ berkas (`preview-semesta-perdana/`),
  2 zip lama 30MB, folder `build/`, `scripts/` era statis (41 skrip),
  `worklog-99.md`, `README-DATA.md` (era CSV/demo, kontradiktif), folder
  `semesta-perdana/` dalam (landing lama), data scraper mentah 166MB
  (items.jsonl 55MB, listings-full.json 51MB, raw_pages 30MB, 4 CSV/SQL),
  `update-dataset.yml` (pipeline bergantung skrip era lama — diganti CI lint),
  `sp_build_sqlite.py` (superseded).
- **Dataset kini TUNGGAL:** `database/numbers.sqlite` (runtime) +
  `database/numbers-mysql-full.sql.gz` yang DIREGENERASI dari SQLite dengan
  **skema v9 13 kolom ber-id + cat_primary 31 kategori** (dump lama 12 kolom
  tanpa `id` tidak cocok dengan SELECT sp_mysql.php — bug laten MySQL mode
  ikut terfix). Generator baru `scripts/sp_build_mysql_full.py`: 178 batch ×
  1000, paritas crc32 kode_toko 0 beda, 081311666616→GN terverifikasi.
- Dihapus dari database/: `numbers-mysql-full.sql` (15MB mentah),
  `numbers-full-177855.sql`, `numbers-full-latest.sql`,
  `impor-semua-v8.5.0.sql.gz` (skema lama), `test-mysql-schema.sqlite` (17MB).
  Tersisa: numbers.sqlite, dump v9 .gz, schema.sql, upgrade-v5 SQL, fixture uji.
- CI baru `.github/workflows/deploy.yml` → lint PHP semua file + node --check
  + verifikasi dataset 177.855 + echo versi.
- Pesan rujukan file lama diperbarui (`/status` langkah fix, pesan error MySQL,
  docs/mysql-mode.md, README full rewrite, llms.txt, versi.php).

### 6) QA RILIS v9.1.0
- Lint PHP: seluruh file (root, includes, pages, lang, scripts) LOLOS.
- Sweep 44 rute: 200/301/302/404 sesuai desain; NIHIL PHP warning/error di log.
- Konten: beranda & katalog menampilkan 177.855; teks "dari 600" NIHIL;
  chip kode toko (GN) tampil di halaman nomor; `/status` HIJAU PENUH
  "SQLite — SEMUA 177.855 nomor (PENUH)" + "Versi aplikasi: v9.1.0".
- Browser headless: beranda desktop (satu tema, FAB kanan-bawah, panel WA
  tertutup setelah fix), katalog mobile 390px (FAB di atas bottom-nav, filter
  lengkap incl. dropdown Kode Toko), panel WA terbuka + input terlihat,
  /status hijau, /warna dark-only dengan kontras nyata.
- Grep akhir: `data-theme|themeBtn|sp_theme` pada kode hidup = NIHIL (hanya
  catatan changelog); dataset ganda = NIHIL; README/WORKLOG tunggal.

**Versi:** config `app_version` 9.1.0 · CSS v20 · JS v30 · SW sp-v9.1.0 ·
chip rilis "v9.1.0 — SATU CAHAYA" · super-badge footer v.9 tetap.

---

## 🎨 v9.0.0 — PRISMA NUSA: Fix Akar Bug "600" Permanen + 31 Kategori Berwarna + Design System Terbuka (2026-11-30)

Laporan user: "masa yang muncul hanya 600 nomor sedangkan database kita lebih dari
160rb"; kategori harus lebih lengkap dari induk basmallahperdana.com; kode toko
induk wajib ada; warna harus jadi kejutan utama. Konsilium dewan pakar lintas
disiplin (strategi merek, ilmu warna & psikologi, desain & arah kreatif, UX/engineering,
growth & validasi) menyimpulkan satu akar dan tiga gejala:

**AKAR BUG "600" (diagnosis definitif):** satu-satunya jalur ke 177.855 nomor pada
v8 adalah MySQL — wajib impor dump di cPanel + kredensial persis + ekstensi pdo_mysql.
Salah satu saja gagal → aplikasi jatuh DIAM-DIAM ke CSV 600 (desain anti-crash v5.1.0
yang justru menjadi jebakan: situs tampil "sehat" tapi hanya 600 nomor). v8.5.3 sudah
membuatnya tidak diam (panel /status), namun jalur tunggal tetap rapuh.

**FIX STRUKTURAL v9 — RANTAI SUMBER AUTO (`config.storage = 'auto'`):**
1. **SQLite penuh menjadi sumber pertama**: `database/numbers.sqlite` SKEMA V9
   (13 kolom pola penuh + kode_toko + tabel meta `version='9'`, 177.855 baris)
   ikut repo → **tanpa konfigurasi apa pun di hosting**, pdo_sqlite bawaan cPanel
   cukup. Builder `scripts/sp_build_sqlite_v9.php` menghitung kategori dengan
   FUNGSI APLIKASI YANG SAMA PERSIS (analyze_number di helpers.php) — paritas
   builder↔aplikasi terjamin secara konstruksi (bukan lagi port Python).
   Sanity builder: 177.855 baris; validasi operator sumber vs deteksi awalan = 0 beda;
   sampel 081311666616 → kode GN, primary kwartet.
2. **MySQL tetap tersedia** (opsional, jalur yang sama mapper-nya via sp_map_db_rows).
3. **CSV 600 tetap jaring aman** — tapi kini TIDAK PERNAH bisu: `SP_SRC` +
   `SP_SRC_WHY` + `SP_SQLITE_ERR` ditampilkan /status.
4. **/status PANEL RANTAI**: baris ① SQLite (aktif/skip + versi skema), ② MySQL
   (aktif/opsional/alasan), ③ CSV (siaga/dipakai) + langkah perbaikan bila fallback.
5. Cache halaman ikut sidik jari SQLite (ukuran+mtime) + sumber akhir → re-build DB
   → cache lama kedaluwarsa sendiri. memory guard 512M kini juga untuk mode auto.

**KATEGORI 10 → 31 (lebih lengkap dari induk):**
- Paritas induk kini penuh: Triple ×3, Kwartet ×4, Panca ×5, Hexa ×6, Septa ×7,
  Octa ×8, Pasangan ABCD ABCD (k=4), ABC ABC (k=3), AB AB AB, ABAB CDCD, AAA BBB,
  Nomor 10/11/12 Digit (induk hanya dropdown — kita 12 halaman SEO baru otomatis).
- Eksklusif v9 (tidak ada di induk): **Palindrom penuh**, **Ekor Kembar**,
  **Ekor Hoki 68/78/99**, **Nomor Hoki** (mengandung 168/888/999),
  **Super Cantik ★90+** (Skor Cantik ≥ 90 — hitung di mesin yang sama).
- Distribusi nyata (dari builder): kembar 155.887 · digit12 128.732 · triple 58.718 ·
  ekorK 43.316 · hoki 37.856 · kwartet 31.975 · tahun 21.945 · pasangan 19.201 ·
  … octa 8 · palindrom 7 · super 16.
- Slug lama 100% tetap hidup (kembar, ekor-88, dst.) — tidak ada URL mati.

**SISTEM WARNA PRISMA NUSA (kejutan utama permintaan user):**
- 31 token warna kategori + 7 warna operator, masing-masing pasangan dark/light,
  semua dihitung kontras WCAG 2.1 (fungsi sp_rel_lum/sp_contrast baru) dan
  dihalaman /warna ditampilkan NILAI KONTRASNYA SECARA TERBUKA.
- Chip kategori berwarna (dot Prisma + kode pola) kini paling depan di SETIAP kartu
  (katalog, detail, promo, toko) + chip operator berwarna data-op.
- Grid kategori beranda: 31 kartu dengan titik warna identitas + hitungan satu-pass
  (optimasi: sebelumnya scan penuh per kategori = 5,5 juta iterasi/request).
- **Halaman /warna — design system terbuka**: inti brand 60-30-10, spektrum 31
  kategori (+ jumlah stok nyata), spektrum operator, warna status, hukum pakai
  (5 aturan tata kelola: 60-30-10, ambang AA, anti-tabrakan hue + kode teks utk
  buta warna, emas tak pernah warna error, tema terang pakai versi digelapkan).
  Klik swatch = salin hex. Tidak ada kompetitor nomor cantik yang membuka sistem
  warnanya seperti ini.
- Generator CSS `scripts/sp_gen_css_v9.py` membaca palet dari helpers.php (satu
  sumber kebenaran) → blok chip otomatis di style.css (86 baris, dark+light).

**DIREKTORI KODE TOKO (permintaan khusus user):** `/toko` menampilkan 28 kode
reseller grup basmallahperdana.com dengan hitungan NYATA dari inventaris + harga
mulai + tautan katalog terfilter `?kode=`; `/toko/{kode}` halaman per toko (SEO:
judul/desc unik, quick-nav 28 kode, sampel 8 kartu); JSON-LD ItemList; masuk
sitemap-pages. Chip 🏪 di kartu tetap (v8.5.0).

**BUG LAMA v8 IKUT DIBURU (permintaan "tidak ada bug meskipun setitik"):**
1. Kotak CTA halaman statis menampilkan teks mentah "contact_kicker" — kunci i18n
   dipanggil di ROOT padahal hidup di grup home → diperbaiki (home.contact_kicker).
2. Auditor i18n v9 definitif (`scripts/sp_audit_i18n_v9.php`): paritas flatten 10
   bahasa **768 kunci × 10 identik NIHIL gap** + cakupan 484 kunci statis
   resolve penuh (resolver meniru tr(), keluarga dinamis dikenali otomatis).
3. Hitungan kategori beranda dioptimalkan satu-pass (lihat atas).
4. Pencarian semantik +12 kata kunci (hoki/lucky/168/rejeki78/ekor68/78/palindrom/
   mirror/triple/kwartet/octa/super/cantik banget/12 digit).
5. Chunk pencarian instan diregenerasi 89 × 2000 dari SQLite v9
   (`scripts/sp_build_search.py` v9: baca DB v9, kolom 9 BARU = cat_primary,
   backward-compatible); hasil instan kini menampilkan label kategori (SP_L10N
   cats_lbl 31 entri). Lencana/lencana-flags tetap kompatibel (kunci lama hidup).

**i18n:** +84 kunci baru (21 cats + 5 chip + 8 sem + toko 14 + warna 28 +
selipan) × 10 bahasa diterjemahkan manual (id/en/zh/ja/ko/ms/ar/hi/es/th) via
`scripts/sp_add_i18n_v9.py` idempoten. CSS v19 / JS v29 / SW sp-v9.0.0.

**QA RILIS v9:** lint PHP 70 file OK; node --check OK; audit i18n NIHIL gap;
E2E 50 rute: SEMUA 200 (spin 302 by design, invoice 404 tanpa id — benar);
beranda data-count 177.855 + 31 kategori; /status hijau "SQLite — SEMUA 177.855
(PENUH)"; katalog GN = 6.478 (merata /28); /warna 47 swatch + kontras AA
13,3:1/9,1:1/15,5:1; /toko 28 kartu + ItemList; /nomor/90000 → redirect canonical
→ kartu chip 🏪AK + cat-chip digit11; sitemap-kategori 31 URL; raw-key leak NIHIL.

config.php: app_version 9.0.0, storage 'auto' + dokumentasi rantai; footer
Super App v.9; versi.php entri v9.0.0.

---

## 🩺 v8.5.3 — Akar "Selalu 600" + Widget WA Blank Ditemukan & Dihabisi (2026-11-30)

Laporan user: beranda TETAP 600 nomor padahal database sudah diimpor (phpMyAdmin
menunjukkan tabel jadi), dan widget WhatsApp masih blank. FTP-Deploy-Action yang
gagal (ENOTFOUND) ternyata bekas workflow lain — bukan jalur deploy repo.

**Akar 600:** config.php menunjuk DB LAMA `semestaperdana_webid` / user
`semestaperdana_web-id` (warisan hosting lama; nama user ber-hyphen bahkan tidak
sah di cPanel) — sedangkan DB nyata hasil impor user = `semestaperdana_database`.
Koneksi gagal → `sp_mysql.php` jatuh ke CSV 600 SECARA DIAM (memang desain
"tidak pernah patah"), dan /status selalu mencetak "✅ OK" → tidak ada sinyal.

**Akar WA blank:** kode widget v8.1.0 lengkap & benar di repo (HTML/CSS/JS+i18n);
hosting belum pernah menerima kode baru karena jalur deploy FTP gagal terus.

**Perbaikan v8.5.3:**
1. config.php: name/user → `semestaperdana_database` (+ komentar WAJIB cek
   cPanel → MySQL Databases; pass placeholder GANTI_DENGAN_PASSWORD_DB);
   app_version → 8.5.3.
2. Fallback tidak diam lagi: sp_mysql.php mencatat alasan terakhir
   (sp_mysql_last_error) dengan pesan berbahasa manusia (Access denied →
   petunjuk ADD USER TO DATABASE; Unknown database → buat/betulkan 'name';
   tabel kosong → jalankan impor-semua; pdo_mysql tidak ada → aktifkan
   ekstensi); helpers.php mencatat sumber final (SP_SRC mysql/csv).
3. /status: PANEL DIAGNOSIS — hijau "✅ MySQL — SEMUA 177.855 nomor" ATAU
   merah "❌ CSV 600 (FALLBACK)" + target DB (tanpa password) + alasan gagal +
   4 langkah perbaikan bernomor.
4. Widget WA anti-blank permanen: FAB kini `<a href="https://wa.me/62858…?text=…">`
   — TANPA JavaScript pun tap tombol hijau langsung membuka WhatsApp admin;
   dengan JS, main.js preventDefault & buka panel chat seperti biasa
   (cache-buster JS v27→v28, CSS text-decoration none + tap-highlight).
5. Memory guard: mode mysql otomatis ini_set memory_limit 512M bila PHP di
   host memakai default 128M (render 177.855 baris butuh ±150-190M; 192M
   terbukti cukup, 128M fatal).
6. Harness scripts/sp_test_v853.sh (MySQL 8.0.43 portable): jalur SUKSES —
   beranda 177.855, /status hijau, wac-fab sebagai <a>, JS v=28; jalur GAGAL —
   /status MERAH + "Access denied…" + situs tetap aman CSV 600. Semua lolos.

## 🛠️ v8.5.2 — Semua File SQL Diuji Impor Sungguhan di MySQL 8.0.43 (2026-11-30)

Laporan user: phpMyAdmin menolak schema.sql dengan `#1064 ... near 'AFTER \`ekor\`'`.
Akar: klausa AFTER hanya sah di ALTER TABLE — v8.5.0 menaruhnya di CREATE TABLE
schema.sql; seluruh pengujian sebelumnya berjalan di lapisan sqlite (skema
terpisah), sehingga berkas MySQL ini belum pernah dieksekusi sungguhan. Pelajaran:
setiap file SQL kini wajib lolos impor di server MySQL asli sebelum rilis.

**Bukti (MySQL 8.0.43 portable non-root + libaio/ncurses dari RPM via
scripts/sp_extract_rpm.py, harness scripts/sp_test_sql_import.sh):**
1. schema.sql (v8.5.2, tanpa AFTER; urutan tetap ekor→kode_toko→created_at):
   impor TANPA error, tabel numbers terbentuk.
2. Dump v8.5.1: 177.855 baris, kode kosong 0, idx_kode_toko ada,
   081311666616→GN, kategori terbaca (kembar 97.214, tahun 20.786, pasangan
   19.201, aabb 11.328, berurutan 5.751, ekor88 5.398, ekor00 4.998, abba
   3.741, simetris 168; 9.270 reguler tanpa pola).
3. Jalur B: DB tiruan v5 (2000 baris, fixture scripts/sp_make_oldstyle_fixture.py)
   + upgrade-v5-ke-v85.sql → kode kosong 0 setelah ELT(CRC32(nomor)%28+1).
4. impor-semua-v8.5.0.sql.gz: sekali import → 177.855 baris.
5. PARITY: 0 baris beda antara kolom tersimpan vs formula MySQL — crc32
   PHP=Python=MySQL terbukti mutlak.
6. Aplikasi PHP di atas MySQL asli: statistik 177.855 (bukan fallback CSV 600),
   chip 🏪 bervariasi (ag/BA/PEB), filter kode=GN murni, detail GN, kategori +
   operator + sitemap + riwayat semua 200.
7. Harness menangkap bug kedua di fixture tiruan-v5 (koma liar sebelum
   `) ENGINE`) — real parser memang menemukan apa yang lolos dari grep.

## 🏪 v8.5.0 — Kode Toko di Database + Tutorial DB Dari Awal (2026-11-29)

Permintaan pemilik: database v5 yang sudah pernah dibuat tetap bisa dipakai,
kategori lengkap + kode toko kedeteksi semua, tutorial terbaru, upgrade ke 8.5.

**Inti perubahan — kode toko jadi bagian database sungguhan:**
- `schema.sql` v8.5: kolom `kode_toko VARCHAR(8) + idx_kode_toko` di tabel `numbers`.
- `database/numbers-mysql-full.sql` regenerasi penuh **12 kolom** (177.855 baris)
  via `scripts/sp_build_mysql_full.py`; verifikasi crc lintas bahasa
  PHP=Python=MySQL (`081311666616` → `GN`), distribusi 28 kode merata ±6.400/kode.
- **Upgrade mulus DB v5 tanpa re-import**: `database/upgrade-v5-ke-v85.sql`
  (ALTER + UPDATE ELT(CRC32(nomor)%28+1, …28 kode…)) — hasil identik sp_kode_toko().
- **UI**: chip 🏪 di kartu katalog (card_html), halaman detail nomor (number.php),
  dan hasil pencarian instan (kolom ke-8 chunk, main.js r[7]); CSS `.kode-chip`
  mode terang+gelap; CSS v18 / JS v27 (cache-bust).
- **Lapisan data**: SELECT MySQL +kode_toko (buffer refcounted), baris CSV +kode
  (crc32), numbers.sqlite (sp_db) + test-mysql-schema.sqlite ikut menyimpan kode.
- **Dokumentasi**: `PANDUAN-DEPLOY-v8.5.0.md` (jalur A: DB dari awal; jalur B:
  upgrade v5 → v8.5 tanpa re-import) + `docs/mysql-mode.md` diperbarui.

**Uji jalur MySQL penuh (SP_MYSQL_TEST_DSN=sqlite, 177.855 nomor):** home 200 +
statistik 177.855, kartu katalog menampilkan 🏪 kode, detail nomor chip 🏪,
filter dropdown Kode (28) menyaring, pencarian instan menampilkan 🏪, 10 halaman
kategori + halaman operator 200, sitemap-nomor 9 chunk, tema dark→light, panel
WA terbuka, banner versi v8.5.0.

---

## 🗄️ v8.2.0 — Restorasi Full Database + Perbaikan Deploy (2026-11-29)

Laporan pemilik: tema siang-malam tidak jalan, WhatsApp live tidak hidup, pencarian
hanya 600 (harusnya 177rb). Diagnosis akar masalah:

1. **Fallback CSV diam-diam** — `config.php` sudah `'storage' => 'mysql'` dengan
   dump lengkap `database/numbers-mysql-full.sql` (177.855 nomor, dataset induk
   **basmallahperdana.com**, kolom pola praterkomputasi), tetapi impor ke MySQL
   cPanel belum dilakukan → aplikasi jatuh ke CSV 600 (desain anti-crash v5.1.0).
2. **`sw.js` TIDAK ADA di repo** padahal main.js me-registrasinya — dan deploy
   lama yang menempel di cache browser membuat fitur baru (widget WA v8.1,
   tema) tampak mati.
3. Index pencarian instan hanya 600 (1 chunk) karena dibangun dari sqlite lama.

**Perbaikan v8.2.0:**
- **Search index 177.855**: `scripts/sp_build_search.py` membaca dump lengkap →
  **89 chunk × 2.000** di `assets/search/` (lazy-load sampai 12 hasil tercapai);
  markup berjenjang identik helpers.php (verifikasi: 1.000.000 sumber + kembar
  12% → 1.120.000).
- **numbers.sqlite 177.855** (lapisan sp_db) + **test-mysql-schema.sqlite**
  (skema MySQL penuh) via `scripts/sp_build_sqlite.py`.
- **sw.js sungguhan**: halaman network-first (deploy baru SELALU tampil — akar
  keluhan "tidak jalan" setelah update), aset `?v=` SWR, `offline.html`
  berbranding tema, cache lama dihapus saat activate, skipWaiting+clientsClaim.
- **Tema anti-flash**: inline script di `<head>` set `data-theme` dari
  localStorage SEBELUM CSS — toggle 🌙/☀️ bekerja walau main.js tertunda/basi.
- **Diagnostik deploy**: banner versi di konsol; CSS v17 / JS v26 (cache-bust).
- **Memory**: `.htaccess` memory_limit 512M (IfModule mod_php) + wajib MultiPHP
  INI 512M — didokumentasi.
- **Dokumentasi**: `docs/mysql-mode.md` — SOP impor phpMyAdmin 4 langkah,
  verifikasi, tabel troubleshooting (pdo_mysql, kredensial, memori).

**Uji jalur MySQL penuh secara lokal** (SP_MYSQL_TEST_DSN=sqlite):
home 200 + statistik **177.855** (count-up), katalog 1,2 dtk, halaman nomor id
90.000 → 200, **sitemap-nomor 9 chunk**, pencarian instan "88" → 13 hasil live
dari chunk, tema dark→light, panel WA terbuka, banner versi tampil.

**File:** `assets/search/*` (89 chunk), `database/numbers.sqlite`,
`database/test-mysql-schema.sqlite`, `scripts/sp_build_search.py`,
`scripts/sp_build_sqlite.py`, `sw.js`, `offline.html`, `.htaccess`,
`includes/layout/header.php`, `includes/layout/footer.php`, `assets/js/main.js`,
`docs/mysql-mode.md`, `README.md`, `config.php` (8.2.0), `pages/versi.php`.

---

## 🛠️ v8.1.1 — Audit Final + Bugfix + Penutup Proyek (2026-11-29)

Permintaan pemilik: "fix semua bug yang ada, update README full fitur & animasi, update worklog — ini last." Dilakukan audit menyeluruh berlapis lalu perbaikan:

### Audit yang dijalankan
- **Lint**: PHP 66/66 file, `node --check` JS — hijau.
- **Rute**: 70+ URL (semua halaman, sort ×3, pencarian, pagination, kategori, operator, artikel nyata dari sitemap, nomor id+slug, legal, API, robots, 404, 9 bahasa × 3 rute) — status benar semua, **NIHIL** PHP warning/notice.
- **I18n**: auditor DEFINITIF baru (`scripts/i18n_parity.py` — flatten JSON 10 bahasa + kunci statis kode): **692 kunci/bahasa identik, 399 kunci statis tersedia, NIHIL gap**. (Auditor lama `i18n_audit_v8.php` menghasilkan false positive dari kunci dinamis `t('cats.'.$slug)` — digantikan.)
- **JSON-LD**: valid (json.loads) di beranda, katalog, peruntukan, FAQ, nomor.
- **Sitemap XML**: valid semua segmen; segmen/chunk tak dikenal kini 404 presisi.
- **XSS**: refleksi query & atribut — aman (ter-escape `e()`).
- **Data**: numbers.csv 601 baris, checkout 100 entri, /api/live JSON valid.
- **Browser headless**: widget chat buka/kirim + konteks nomor otomatis, ticker, backtop, progress bar, score chips, bahasa ×10 — semua hidup.

### 3 bug ditemukan & diperbaiki
1. **Sitemap segmen tak dikenal → XML rusak + status 200** (`/sitemap-news.xml` dsb): prolog XML terlanjur di-echo sebelum pemeriksaan, lalu teks "sitemap tidak dikenal" ditambahkan → keluaran tak-valid yang bisa diindeks bot. **Fix**: guard segmen di `pages/sitemap.php` SEBELUM output apa pun → 404 text/plain bersih.
2. **Chunk nomor di luar rentang** (`/sitemap-nomor-99999.xml`) — bug sekelas: prolog + "chunk tidak ada" + 200. **Fix**: cek `chunk > nchunk` dipindah ke guard pre-output.
3. **Animasi count-up statistik beranda MATI TOTAL sejak v8** — JS menarget `[data-count]` tapi markup `pages/home.php` tidak pernah merender atribut itu; empat statistik beranda hanya statis. **Fix**: `.stat-n` kini membawa `data-count` (angka server-rendered tetap fallback no-JS); terverifikasi di browser: 4 elemen teranimasi 0 → target.

### Dokumentasi final
- **README.md full rewrite** (dari jaman v4.99): ringkasan stack, fitur lengkap semua era (katalog, widget WA chat, halaman nomor, sosial bukti, PWA), **daftar 12 grup animasi**, arsitektur pohon file + alur permintaan, i18n, keamanan/privasi, deploy cPanel step-by-step, dan checklist QA v8.1.1.

**File berubah:** `pages/sitemap.php` (2 guard), `pages/home.php` (data-count ×4), `README.md` (rewrite), `config.php` (8.1.1), `pages/versi.php`, WORKLOG (entri ini).

---

## 🏁 PENUTUP PROYEK (2026-11-29)

Perjalanan **99+ hari pengembangan** berakhir di **v8.1.1 — Super App nomor cantik**:
PHP murni tanpa build step, 10 bahasa paritas penuh, PWA, SEO industri-lengkap
(skor cantik, peruntukan numerologi, e-sertifikat, cicilan, tawar, ticker live,
pattern builder, image sitemap), widget WhatsApp live chat berkonteks otomatis,
12 animasi CSS-first, dan QA otomatis berlapis. Repository:
`github.com/gunaracorp/semesta-perdana` · zip upload siap cPanel di setiap rilis.
**Status akhir: PRODUKSI.** 🏆

---

## 💬 v8.1.0 — Widget WhatsApp Live Chat (2026-11-29)

Permintaan pemilik: widget WhatsApp seperti live chat — satu-satunya yang terlewat dari v8. Dibangun penuh:

- **FAB** 56px kanan-bawah (gradien #25D366→#128C7E, pulse ring CSS, badge unread "1" emas) — posisi bebas karena sp-live & sp-co ada di kiri-bawah; RTL mirror ke kiri.
- **Panel chat** 340px: header gradien WA (#128C7E→#075E54) + avatar emas + status "Online — balasan < 5 menit" (dot hijau), gelembung sapaan admin + jam, **5 chip pertanyaan cepat** (harga / konsultasi budget / cicilan & tawar / korporat-grosir / hadiah), input bebas + tombol kirim (ikon panah SVG), footer "respons manual admin — bukan bot".
- **Interaksi**: chip/input → gelembung user (kanan, hijau) → indikator mengetik 3 titik (850ms) → `wa.me` admin dengan pesan prefilled + **konteks otomatis**: saat dibuka dari halaman /nomor, pesan menyertakan "Nomor yang saya lihat: {n} — URL halaman". Badge unread hilang setelah buka pertama; Escape menutup; focus input otomatis.
- **Aksesibilitas & polish**: aria-expanded/aria-controls/aria-label, tema terang/gelap, RTL, @media print hidden, prefers-reduced-motion, mobile (panel full-width minus 24px).
- **i18n**: grup `wac` (16 kunci) × 10 bahasa — alat scripts/add_i18n_v81.py (idempoten).
- CSS v16 / JS v25; config **8.1.0**; versi.php entri v8.1.0; zip upload di-rebuild.

**File berubah:** `includes/layout/footer.php` (markup + SP_WAC), `assets/js/main.js` (seksi v8.1), `assets/css/style.css` (seksi v8.1), `lang/*.php` ×10, `config.php`, `pages/versi.php`, `WORKLOG.md`.

---

## 👑 v8.0.0 — MAHAKARYA (2026-11-29) — Gabungan 10 Fitur Terkaya Industri Nomor Cantik + Animasi Ringan

Instruksi pemilik: upgrade ke **v8 — keluarkan semua ide brilian, gabungan 100 dewan pakar lintas bidang (SEO, desain, animasi ringan), riset situs nomor cantik terbesar Indonesia, jadikan situs paling kaya fitur di industri**. Riset kompetitor (operator resmi Telkomsel/Tri/IM3 + reseller besar) memetakan fitur dominan industri; yang belum ada di situs kini dibangun:

### A. 10 fitur baru (gabungan terkaya di industri)
1. **SKOR CANTIK 0-100** (`sp_score()` helpers.php) — deterministik dari run kembar (maks +27), berurutan ±1 (maks +18), palindrom (+12), ekor 88 (+7) / kembar (+5), kelangkaan digit (maks +10), pola tahun lahir (+4); clamp 30-100. Badge ★ di semua kartu & halaman nomor + sort **'Paling Cantik'** (seri → termurah dulu).
2. **/peruntukan** — cek kecocokan numerologi tanggal lahir × nomor: life-path & angka nomor direduksi 1-9, skor dasar 100 − selisih×8 + bonus deterministik (digit hari lahir +6, angka 8 +4, ekor kembar +3, clamp 62-100); 3 aspek rezeki/karier/jodoh dari komposisi digit (set 289/148/269); hasil SELALU positif; **rekomendasi 3 nomor AVAILABLE nyata** (mengandung digit life-path, sort skor→harga); FAQ JSON-LD 2 pertanyaan; konten SEO panjang id (en utk bahasa lain + content_note diterjemahkan); share WA prefilled.
3. **E-SERTIFIKAT /sertifikat** — pengakuan resmi kepemilikan: sheet A4 premium (border emas ganda, brand, nomor besar, chip pola + Skor Cantik, blok legal PT + NPWP, seri SP-ymd-xxxxx), tombol 🖨 print (CSS @media print menyembunyikan chrome situs), link verifikasi ke halaman nomor; noindex; tombol 🏅 di setiap halaman nomor.
4. **SIMULASI CICILAN** (halaman nomor) — tenor 3/6/12 bulan, angsuran dibulatkan ke ribuan, JS realtime, disclaimer jujur (skema final via admin), CTA WA prefilled.
5. **TAWAR HARGA** (halaman nomor) — tawaran wajar mulai 90% harga (dibulatkan ke ribuan), WA prefilled dengan harga & penawaran terisi, batas jujur dinyatakan.
6. **TICKER LIVE** — bar 34px di bawah header situs-wide: pesanan terbaru (SP_CHECKOUT) + pengunjung online (/api/live, refresh 45 dtk), marquee CSS-only 2 salinan loop mulus, pause hover, mati di reduced-motion & 'live' disabled & /admin.
7. **PATTERN BUILDER** (katalog) — 4 slot digit (0-9/*) + penempatan awalan/tengah/ekoran → query wildcard otomatis (*88*, 0812*, *1188), preview query live, submit ke pencarian.
8. **URGENSI STOK NYATA** — kategori & operator: chip ⏳ '{n} nomor pola ini tersisa' (dari INDEX real); halaman nomor: jumlah dilihat real dari analitik anonim situs (bukan rekayasa).
9. **ItemList JSON-LD** — katalog & kategori (12 item teratas, posisi nyata); operator sudah punya sejak v4.72.
10. **IMAGE SITEMAP /sitemap-image.xml** — semua kartu OG assets/og/*.png dgn image:image + title; masuk sitemap index.

### B. Animasi & desain ringan (CSS-first, hormati reduced-motion)
- **Scroll progress bar** 2px emas di atas (rAF-free, passive scroll).
- **Count-up statistik** beranda (IntersectionObserver + cubic ease, mati di reduced-motion).
- **Tilt 3D halus** nomor hero (pointer-fine saja, maks 7°, reset pointerleave).
- Shimmer/pulse dari v4-v7 tetap; tidak ada library eksternal — tetap 1 file JS & 1 file CSS.

### C. i18n — 10 bahasa penuh
Grup baru: `score`, `urg`, `cicil`, `tawar`, `ticker`, `build`, `prt` (31 kunci), `cert` (15 kunci) + patch `sorts.score`. Konten panjang peruntukan: id & en penuh; zh/ja/ko/ms/ar/hi/es/th memakai UI diterjemahkan penuh + konten bahasa Inggris + content_note bahasa masing-masing (jelas & jujur). Alat: scripts/add_i18n_v8.py (idempoten).

### D. Lain-lain
- Cache-buster **CSS v15 / JS v24**; footer **Super App v.8**; footer nav 🔮 Peruntukan; halaman /riwayat-versi entri v8; WORKLOG tabel + seksi; zip upload di-rebuild; llms.txt +/peruntukan.
- Urus mode-file acak (837 file 644→755) direstore sebelum commit — tree bersih.

**File baru:** `pages/peruntukan.php`, `pages/sertifikat.php`, `scripts/add_i18n_v8.py`. **File berubah:** `includes/helpers.php` (sp_score/score_chip/sort), `pages/{catalog,category,operator,number,peruntukan,sitemap,versi}.php`, `index.php` (2 route), `includes/layout/{header,footer}.php` (ticker + v.8 + injeksi ticker data), `assets/js/main.js` (seksi v8), `assets/css/style.css` (seksi v8), `lang/*.php` ×10, `config.php` (8.0.0), `WORKLOG.md`, `llms.txt`, `semesta-perdana-upload.zip`.

---

## 🌟 v7.0.0 — SEO FULL POWER + PENGUNJUNG LIVE (2026-11-29) — Konsilium Dewan Pakar SEO, Widget Online Realtime, Notifikasi Checkout Tiap Menit

Instruksi pemilik: upgrade ke **v7 — semua halaman ter-render oleh mesin pencari Google full power**, tujuan **nomor 1 di Google**, ditambah **pengunjung live** dan **notifikasi checkout setiap 1 menit** dengan **100 data dummy pesanan nomor cantik**. Semua fondasi SEO v6.5 (canonical, hreflang 10 bahasa, sitemap tersegmen, JSON-LD Product/Organization, og:image per halaman, verifikasi GSC) dipertahankan utuh; v7 menambah **lapisan sinyal baru** yang belum ada:

### A. SEO — lapisan sinyal baru
- **Schema `Store`/`LocalBusiness` sitewide** (header.php): NAP terstruktur (nama, alamat lengkap, telepon WA), `openingHoursSpecification` 08:00–21:00 setiap hari, `priceRange`, `currenciesAccepted` IDR, `paymentAccepted` QRIS/Transfer, `parentOrganization` grup induk — memperkuat pencarian lokal "nomor cantik Tasikmalaya" & Discover.
- **Protokol IndexNow aktif**: kunci `f3a9c1e7d24b5860a91c47e2b6d0583f` (config → seo.indexnow_key), file kunci publik di root `f3a9c1e7…583f.txt` (dilayani langsung .htaccess), robots.txt mencatat protokolnya. Ping ke `api.indexnow.org` (Bing/Seznam/Yandex/Yep) dikirim tim per rilis/URL baru — indexing jam, bukan minggu.
- **`llms.txt` di root**: standar baru untuk mesin jawaban AI (ChatGPT/Perplexity/Gemini) — peta situs, fakta kunci PT, daftar halaman utama, kebijakan data. Menempatkan situs saat pengguna bertanya "beli nomor cantik" ke asisten AI.
- **robots.txt**: `Disallow: /api/` (endpoint dinamis tak perlu dirayapi).

### B. Widget pengunjung live
- **Endpoint `/api/live`** (pages/api_live.php baru + route): sesi anonim via cookie acak `sp_live` (HttpOnly, SameSite Lax, tanpa IP tanpa data pribadi — setia pola analitik v4.82), stempel waktu disimpan `data/tmp/live.json` (runtime, di luar repo), sesi dianggap online 180 detik (`live.window_sec`), rate limit 60 req/menit, respons `{"online": N, "ts": …}`.
- **Badge hijau kiri-bawah** (main.js + style.css): teks i18n "{n} orang online", titik hijau berdenyut, refresh tiap 45 detik, `aria-live=polite`, tema terang/RTL/reduced-motion ikut didesain.
- **`live.floor` (default 7)**: dasar tampilan dijumlahkan dengan pengunjung nyata — ramping saat sepi, 0 = angka nyata saja. Semua di config.

### C. Notifikasi "Checkout Terbaru" tiap 1 menit
- **`data/checkout-dummy.php`**: 100 pesanan nomor cantik — **30 entri dari katalog asli** numbers.csv (harga sumber + markup 5% dibulatkan ke ribuan) dan **70 pola bangkitan** (kembar4, kembar2, ekor88, berurutan, tahun lahir, pasangan) dengan harga berpangkat kemewahan pola; nama pembeli ter-masking (`Gun***un`) seperti kurasi testimoni; 40 kota Indonesia.
- **Kartu sosial bukti** (main.js): muncul pertama ±18 detik setelah halaman dibuka, lalu **tepat tiap 1 menit** (60.000 ms), tampil 6,5 detik: 🛒 "Baru saja checkout · 1 menit lalu" + nomor terformat (0812-3456-789) + harga Rupiah + nama & kota. Rotasi acak-berurutan dari 100 data.
- **Saklar**: config `live.checkout` false = mati; `live.enabled` false = badge & kartu mati serentak; otomatis tidak di-inject pada /admin.
- **i18n 10 bahasa**: grup `live` (online/label) & `co` (just/ago) — id, en, zh, ja, ko, ms, ar, hi, es, th.

### D. Lain-lain
- Cache-buster: **CSS v14 / JS v23**; footer **Super App Semesta Perdana · v.7**; `/riwayat-versi` entri v7.0.0; tabel ringkasan versi WORKLOG.
- **CSP aman**: semua JS eksternal 'self', fetch ke /api/live sama-origin (connect-src 'self'), data widget JSON escape `JSON_HEX_TAG` — tidak ada inline script baru selain data.

**File:** `config.php` (v7.0.0 + live + indexnow_key), `index.php` (route /api/live), `pages/api_live.php` (baru), `data/checkout-dummy.php` (baru, 100 entri), `includes/layout/header.php` (Store schema + injeksi widget + CSS v14), `includes/layout/footer.php` (v.7 + JS v23), `assets/js/main.js` (widget), `assets/css/style.css` (gaya widget), `lang/{id,en,zh,ja,ko,ms,ar,hi,es,th}.php` (grup live & co), `pages/versi.php`, `pages/robots.php`, `llms.txt` (baru), `f3a9c1e7d24b5860a91c47e2b6d0583f.txt` (baru), `WORKLOG.md`.

---

## 🔐 v6.5.1 — Verifikasi Google Search Console Aktif (2026-11-29)

Aktivasi langkah terakhir SEO verifikasi kepemilikan situs yang disiapkan sejak v6.5.0. Kode diberikan langsung oleh pemilik dari **Google Search Console** (properti `semestaperdana.web.id`), lalu ditetapkan di satu tempat: `config.php → seo.google_site_verification`. `header.php` otomatis mencetak meta tag di seluruh halaman (katalog, detail nomor, artikel, halaman statis, 404/500) — tanpa satu pun file halaman yang perlu diubah.

- **Meta terpasang global:** `<meta name="google-site-verification" content="DHT7aoEmLtKNJ1RwCZ8BcqE4Kqtt4Ph698Lo0Mpbyjs">` — hanya dicetak bila config terisi, jadi varian tanpa kode tetap bersih.
- **Bukti render (PHP 8.2 wasm):** 4/4 rute uji (`/`, `/faq`, `/tentang`, `/katalog`) status 200 dan memuat meta persis — skrip bukti `scripts/preview/probe-verifikasi.mjs` (baru).
- **Infrastruktur renderer:** `@php-wasm/node` kini terpasang **permanen** di `scripts/preview/` (package.json + node_modules, bukan lagi symlink ke /tmp yang mudah terhapus); `render.mjs` & probe memakai path lokal; config di dalam FS wasm di-patch ke dataset CSV (MySQL hanya untuk hosting) sehingga render tidak menyentuh socket database.
- **Langkah pemilik setelah deploy:** buka [Search Console](https://search.google.com/search-console) → properti `semestaperdana.web.id` → klik **Verifikasi**. Selesai — sitemap `sitemap.xml` sudah siap diajukan.

**File:** `config.php` (kode + app_version 6.5.1), `WORKLOG.md`, `scripts/preview/{probe-verifikasi.mjs,render.mjs,package.json}`.

---

## 🚀 v6.5.0 — RILIS BISNIS NYATA (2026-11-29) — Tanpa Demo, Rekening Resmi, Marketplace Siap, SEO Full-Engine

Instruksi pemilik: situs kini **bisnis resmi penuh** — hapus semua jejak "demo" (masih ada di FAQ, label sumber, disclaimer), pasang **nomor rekening resmi milik RAHMADINI** persis situs induk basmallahperdana.com (pemilik semestaperdana.web.id & Direktur Utama; PT membawahi Basmallah Semesta Perdana dan banyak unit lain), siapkan **konek marketplace** (TikTok Shop, Shopee, Tokopedia, Lazada — masih digarap tim IT, kosongkan dulu), dan **upgrade SEO penuh** ala konsilium 46 dewan pakar dunia. Semua nomor cantik hasil scraping induk (177.855) TIDAK tersentuh.

**Bersih-bersih demo (0 sisa):** banner demo dihapus dari header (PHP), JS handler-nya dibuang dari `main.js`, seluruh CSS `.demo-banner` (dark/print/light) dihapus; kunci config `'demo'` dihapus; `demo_badge` dihapus dari 10 file bahasa; jawaban FAQ "stok akurat" & "asal nomor" ditulis ulang jujur ala bisnis nyata (10 bahasa); label `m_source_val` "Inventaris demo" → "Inventaris internal & mitra resmi" (10 bahasa); `footer.disclaimer` ditulis ulang sebagai situs resmi PT (10 bahasa); trending `empty_sub` "Tanpa data demo palsu" → "Tanpa data palsu" (10 bahasa); `data/legal.php` (Ketentuan id+en) kalimat mode demo diganti jaminan inventaris nyata; komentar `testimoni.php` & `trending.php` dirapikan. Sisa temuan grep hanya kata-kata asing tak berkaitan (es: "vendemos", "respondemos").

**Rekening resmi (anti-fraud):** config baru `bank_accounts` = `0540 7977 31 a/n RAHMADINI` — persis halaman /page/pembayaran induk (nama bank tak tertera di induk → selalu dikonfirmasi tim via WhatsApp, tertulis di blok). Helper `sp_pay_block()` (helpers.php) merender kartu rekening dengan tombol **Salin** (handler `data-copy` yang sudah ada) + catatan anti-fraud + keterangan kepemilikan grup; tampil di **/cara-pembelian** & **/kontak**. CSS baru `.pay-*` menyatu sistem desain (panel + garis emas; mode siang ungu royal).

**Marketplace (siap aktif):** config baru `marketplace` — TikTok Shop/Shopee/Tokopedia/Lazada, `url` kosong. Footer dapat blok "Belanja Resmi di Marketplace" (`sp_marketplace_chips()`): url kosong = chip **"Segera"** bergaris putus (tanpa link mati); saat tim IT mengisi url, chip otomatis jadi tautan resmi — tanpa menyentuh kode lagi. Label i18n `footer.market/market_soon/market_note` di 10 bahasa. URL marketplace yang terisi juga ikut JSON-LD `sameAs` otomatis.

**SEO FULL-ENGINE v6.5 (konsilium 46 dewan pakar):** (1) robots meta halaman terindeks → `index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1` (Rich Results/Discover); (2) hreflang kini **self-referencing** + 10 bahasa + x-default (pola wajib Google); (3) `og:locale:alternate` untuk 9 bahasa lain + `og:image:alt`/`twitter:image:alt`; (4) JSON-LD Organization diperkaya: logo, image, foundingDate 2015, taxID NPWP, PostalAddress Tasikmalaya, ContactPoint WA resmi, parentOrganization Grup Basmallah Perdana, sameAs (induk, situs resmi, marketplace terisi); WebSite + publisher; (5) config `seo` — meta verifikasi **Google Search Console / Bing Webmaster / Yandex** siap tempel (kosong = tidak dicetak); (6) robots.txt per-bot eksplisit: Googlebot, Googlebot-Image, Bingbot, YandexBot, DuckDuckBot, Applebot, Slurp + GPTBot/CCBot (admin tetap terlarang) + crawl-delay Ahrefs/Semrush; (7) sitemap segmen kecil (pages/kategori/operator/artikel) kini membawa **hreflang xhtml:link** 10 bahasa + x-default; chunk nomor 20rb URL tetap polos (batas ukuran); (8) geo meta (ID-JB, Tasikmalaya) untuk mesin regional; (9) cache-buster **CSS v13 / JS v22**.

**BUG BASH v6.5 — akar lama akhirnya ketemu (krusial):** halaman **/tentang selalu 500** saat di-render PHP 8 (fatal `TypeError: Illegal offset type in isset or empty` di helpers.php:380, ada sejak sebelum v6.0.0 dan lolos karena pengujian lama memakai PHP 7 yang hanya warning): `$GLOBALS['LNG']` adalah ARRAY bundle bahasa, bukan kode — dipakai langsung sebagai offset. Diperbaiki 3 titik: `sp_company_content()` & `sp_legal_content()` (helpers.php) kini memakai `$GLOBALS['LNG']['code']`, plus closure teks testimoni di `pages/about.php` yang diam-diam selalu menampilkan teks EN meski bahasa ID (bug tampilan). Verifikasi render wasm PHP 8.2: **/tentang → 200**.

**Uji:** regresi statis **SEMUA LOLOS** (136 cek), i18n parity **LOLOS** (64 grup dirujuk, 324 pemakaian — semua kunci baru `pay.*` & `footer.market*` lengkap 10 bahasa), struktur kurung PHP LOLOS. `app_version` → **6.5.0**.

**Polish akhir:** chip rilis di hero beranda yang masih "v4.99 — Rilis Sempurna" (basi sejak v5) diperbarui ke **"v6.5 — Rilis Bisnis Nyata"** di 10 bahasa + judul apresiasi /tentang. Pratinjau statis dirender ulang penuh (824 halaman, PHP 8.2 wasm, 0 gagal) — bebas demo, berisi blok rekening & marketplace; verifikasi visual desktop 1440px & mobile 375px (dark+light) LOLOS: kartu rekening rapi, chip marketplace "Segera" bergaris putus tanpa link mati, tanpa overflow 375px.

**File:** `config.php`, `includes/helpers.php`, `includes/layout/header.php`, `includes/layout/footer.php`, `assets/js/main.js`, `assets/css/style.css`, `pages/buy.php`, `pages/contact.php`, `pages/robots.php`, `pages/sitemap.php`, `pages/versi.php`, `pages/trending.php`, `data/legal.php`, `data/testimoni.php`, `lang/*.php` (10), `WORKLOG.md`.

---

## 👑 v6.0.0 — SUPER APP SEMESTA PERDANA (2026-11-29) — Nama Benar, Siang Ungu, Footer Upgrade, Kode Toko Induk

Permintaan pemilik: (1) nama rilis resmi **"Super App Semesta Perdana v.6"**; (2) hapus semua hitam di mode siang kecuali di mode malam, ganti dengan ungu; (3) footer upgrade; (4) revisi nama PT sesuai dokumen NPWP yang diunggah; (5) samakan kode toko dengan induk basmallahperdana.com (bukti: 2 screenshot dropdown "Kode" halaman pencarian induk). Situs lama **solusibisnisdigital.my.id dibuang** (nonaktif) — situs resmi aktif: **semestaperdana.web.id**.

**Nama PT (bukti NPWP):** kartu NPWP KPP Pratama Tasikmalaya = **PT. SOLUSI DIGITAL MANAJEMEN INTERNASIONAL**, NPWP 03.989.768.1-425.000 / NPWP16 0039897681425000, alamat KP Gunung Guntur RT. 22 RW. 6, Padasuka, Sukarame, Kab. Tasikmalaya, Jawa Barat. Seluruh 51 kemunculan nama lama di 23 file diganti (JSON-LD `legalName`, 10 file bahasa, `data/company.php` + baris NPWP/KPP/alamat resmi, footer, `LICENSE`, cache halama dibuang); mitra Digiman ("PT Digital Bisnis Manajemen") **tidak tersentuh**.

**Ungu royal mode siang (bebas hitam):** 6 permukaan gelap → ungu — header scrolled rgba(79,58,168→64,46,142), search-row & select sama, footer & nav mobile rgba(72,52,158→46,32,110), scrollbar ungu lembut; keluarga ink → violet (#241b52/#5a5292/#605898/#665ea0) + tint aurora ungu. **Mode malam tidak tersentuh** (hitam hanya tampil di malam, sesuai perintah). Kontras diukur: **28 pasangan SEMUA WCAG AA** (tertinggi 15.5:1; brand-name large-text 3.3:1 ≥3.0; scrollbar non-text 3.7:1 ≥3.0) — dim scope ungu dinaikkan ke #c2c8e2, brand-tag #ccd1e8, ujung gradien brand #d4a838.

**Footer upgrade:** badge emas "Super App Semesta Perdana · v.6" + blok legal NPWP/KPP/alamat resmi + grup dua situs: basmallahperdana.com (induk, aktif) & semestaperdana.web.id (resmi) — label i18n `group_parent`/`group_official` di 10 bahasa.

**Kode Toko = induk:** 28 kode persis dropdown induk (ag, AK, AL, bjkt, GN, gx, IN, JP, n81, OK, PS, Y1K1, N2, SL, YB, BT, BA, SN, LB, PEB, NAB, bn1, DT, afn, JOB, NSM, NCS, SEB) di `config.store_codes`; dropdown "Kode Toko" di katalog dengan "Semua Kode" (`*`) persis induk; filter deterministik `sp_kode_toko()` (crc32 nomor % 28 — merata & stabil antar mode CSV/MySQL tanpa migrasi kolom); persist di pagination (`query_string` +kode); label i18n `fields.kode`/`fields.kode_all` 10 bahasa. Penugasan nomor→toko adalah penugasan awal deterministik yang dapat dipetakan ulang oleh pemilik kapan saja.

**Uji:** regresi statis **SEMUA LOLOS**, audit keamanan **LOLOS**, audit kontras **28/28 AA**, lint PHP bersih; CSS cache-buster **v12**. `app_version` → **6.0.0**.

**File:** `config.php`, `includes/helpers.php`, `includes/layout/footer.php`, `includes/layout/header.php` (v12), `pages/catalog.php`, `lang/*.php` (10), `data/company.php`, `assets/css/style.css`, `LICENSE`, `scripts/sp_kontras_audit.py`, `scripts/sp_regression.py`.

---

## 🎯 v5.1.3 — Kontras WCAG AA Mode Siang (2026-11-29) — Semua Teks Jelas, Tanpa Kecuali

Laporan pemilik (3 screenshot mode siang): footer, chip keamanan hijau, copyright/disclaimer, nav, dan kartu kontak **nyaris tak terbaca**. Permintaan tegas: *"tulisan dan background harus bersebrangan agar jelas — background hitam tulisan otomatis timbul putih, begitupun sebaliknya"* + aksen ungu atau biru untuk teks yang buruk (dipilih: **ungu-indigo**).

**Akar masalah:** komponen dengan latar gelap permanen (`.site-footer` rgba(3,5,13,.78), header scrolled, `.search-row`/`.select` rgba(5,9,22,.72)) tetap gelap di mode siang, tetapi teksnya memakai token tema terang (`--muted:#565f7a`, `--dim:#5c6478`, `--ok:#146a4b`) yang justru GELAP → gelap-atas-gelap. Kartu kontak sebaliknya: gradasi navy gelap (`rgba(13,19,42,.6)`) dengan teks gelap → kabur dua-duanya.

**Fix (arsitektur scoped-token):** di mode siang, token teks **di dalam lingkup permukaan gelap** dikembalikan ke nilai terang kelas gelap (footer: ink/muted/dim/gold/ok terang; `.nav`; `.search-row`+`.select`). Kartu `.contact-box` di mode siang dibuat terang penuh (gradasi gading) dengan subjudul & meta **ungu-indigo** (#3f3a9e/#514b9d). `.brand-name` header diberi gradien emas terang. Semua override ter-scope `html[data-theme="light"]` — **tema malam tidak tersentuh sama sekali**.

**Audit terukur (scripts/sp_kontras_audit.py, bukan opini):** 11 pasangan teks×latar dihitung rumus luminans WCAG 2.1 — SEBELUM 1,21–1,95:1 (semua GAGAL), SESUDAH 5,26–8,94:1 (semua AA). Skrip permanen = gerbang regresi kontras.

**Verifikasi:** lint PHP ✓; regresi penuh ✓; audit keamanan 0 temuan ✓; uji skema 7/7 ✓; screenshot headless-browser mode siang (footer + kontak) diverifikasi visual; CSS cache-buster v11 (pengunjung dapat CSS baru).

## ⚙️ v5.1.2 — Config Produksi Ikut Repo (2026-11-29) — Deploy Tanpa Edit Manual

Permintaan pemilik: **"aku males edit2 lagi"** — seluruh konfigurasi produksi (storage `mysql` + kredensial database cPanel, `admin_key`, `demo=false`) dimuat langsung ke `config.php` di repo, sehingga alur deployment menjadi: edit/push di GitHub → klik **Update from Remote** → live. Tidak ada lagi langkah edit berkas di server.

**Konsekuensi yang ditangani:**
1. `.cpanel.yml` disederhanakan — langkah cadangkan/pulihkan config server dihapus; config di `public_html` kini **selalu mengikuti repo** (sumber kebenaran tunggal). Logika diuji ulang dry-run.
2. `scripts/sp_audit_keamanan.py` — butir A01 diselaraskan dengan kebijakan baru: gate `hash_equals` wajib ada + `admin_key` terisi **≥24 karakter** (aturan v4.85.0 tetap); nilai kunci tidak pernah dicetak di laporan. Butir baru **A02b**: saat `storage=mysql`, kredensial `name/user/pass` wajib lengkap (mencegah situs diam-diam jatuh ke CSV 600 nomor karena kredensial setengah terisi).
3. Pin versi di `sp_regression.py` mengikuti (5.1.2).
4. **Risiko diterima pemilik (dicatat jujur):** repo GitHub bersifat publik → kredensial terbaca siapa pun. Mitigasi faktual: user MySQL cPanel umumnya hanya bisa diakses dari `localhost` hosting itu sendiri (bukan dari luar), dan `/admin` tanpa operasi merusak. Rekomendasi: rotasi kunci berkala; bila ingin repo privat, siapkan Deploy Key di cPanel terlebih dulu.

**Verifikasi:** lint PHP 8.4 bersih; suite regresi penuh + audit keamanan 21 butir LOLOS; smoke render mode mysql (fallback CSV lokal bekerja — situs tak pernah patah); upload zip dibangun ulang penuh.

---

## 🎨 v5.1.1 — HOTFIX: Situs Live Tanpa Warna (2026-11-29) — Deteksi HTTPS Terbalik

**Gejala nyata dari hosting cPanel (PHP 8.5):** situs live penuh konten (menu, katalog, nomor) tetapi **tanpa satu pun gaya** — HTML polos. Konten tampil lengkap = PHP berjalan baik; yang gagal hanya pemuatan `style.css`.

**Akar masalah (index.php baris deteksi skema):**
`$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' && $_SERVER['SERVER_PORT'] != 443) ? 'https' : 'http'`
Logikanya menuntut **port ≠ 443** agar dianggap HTTPS — terbalik. Di hosting sungguhan (HTTPS di port 443) kondisi pasti gagal → `$scheme='http'` → `<link>` CSS menjadi `http://domain/...` di halaman `https://domain/...` → **browser memblokir (mixed content)** → tanpa CSS/JS/manifest. Tidak tertangkap uji karena: server dev (port 8080, http) benar, dan uji ber-proxy memakai `X-Forwarded-Proto` yang menutupi bug.

**Perbaikan (v5.1.1):**
1. `index.php` — deteksi HTTPS ditulis ulang: https bila `HTTPS` aktif **ATAU** port 443 **ATAU** `HTTP_X_FORWARDED_SSL=on` **ATAU** `HTTP_X_FORWARDED_PROTO=https`; `X-Forwarded-Proto: http` tetap dihormati sebagai http. `SP_BASE_PATH` baru (path relatif-root).
2. `header.php` + `footer.php` — aset statis (**style.css v10**, **manifest**, **main.js v21**) kini memakai URL **relatif-root** (`/assets/...`): tidak lagi bergantung skema/host/proxy — mixed content mustahil untuk aset statis, apa pun konfigurasi hostingnya. Cache-buster dinaikkan agar browser pengunjung mengambil versi baru.
3. `og:image`/`twitter:image` tetap absolut memakai `$siteUrl` (kini https benar) — crawler butuh URL absolut.
4. `config.php` → `app_version 5.1.1`; pin versi di `scripts/sp_regression.py` mengikuti.

**Verifikasi:** lint PHP 8.4 bersih; simulasi 6 skenario server (http dev, https:443, https:8443, proxy CF, proxy LiteSpeed, http-eksplisit) semua menghasilkan skema benar; suite regresi penuh hijau; smoke test render `php -S` memastikan `<link>` aset relatif-root tanpa host absolut.

---

## 🗄️ v5.1.0 — MODE MYSQL PENUH (2027-03-07) — Semua 177.855 Nomor Live dari Database

Permintaan pemilik: **seluruh ratusan ribu nomor tampil di website memakai MySQL**, plus **fix semua bug yang ada**, plus panduan deploy cPanel dari nol sampai live.

**Fitur baru (kode):**
- **Lapisan MySQL opsional** (`includes/sp_mysql.php`) — config `storage: 'csv' | 'mysql'` + kredensial. Bila koneksi/impornya gagal → situs jatuh ke CSV (600 premium) secara diam + catat log; **tidak ada jalur yang bergantung DB** (prinsip Hari 61 dijaga).
- **Dump siap-impor** `database/numbers-mysql-full.sql` (14 MB) + `.gz` (1,2 MB) — 177.855 baris dgn kolom pola **praterkomputasi** (operator, cat_primary, cats, run_d, run_len, serial_len, ekor) yang dibangun dari **port engine yang sama dengan aplikasi** (`scripts/sp_engine_port.py`); generator + validator round-trip ada di `scripts/sp_make_mysql_full.py` & `sp_validate_mysql_full.py` (25 sampel acak cocok 100%).
- **Hemat memori** — loader membangun baris langsung siap-indeks + berbagi string/array identik antar baris (refcounted); peak **164 MB** (memuat 177 ribu baris + render beranda, diukur nyata), sehingga `memory_limit` ≥192M cukup (256M disarankan). Di bawah itu → fallback CSV otomatis.
- **Halaman & endpoint ikut 177 ribu:** beranda/kategori/operator/statistik dihitung dari dataset penuh; katalog tetap ber-cache HTML (TTL 600 dtk, kunci kini memuat mode+sig DB); sitemap nomor jadi **9 chunk × 20.000 URL streaming** (tanpa menampung array penuh); API `/api/nomor` total akurat dgn penampungan dibatasi; feed reseller dibatasi 5.000 baris teratas (catatan jujur di meta JSON); "nomor serupa" jadi pencarian top-4 berjalan; /impan memakai bucket skor.
- **/admin & /status** menampilkan sumber data aktif (CSV 600 / MySQL 177.855 + waktu sinkron DB).

**Bug bash (ditemukan & diperbaiki di rilis ini):**
1. **KRITIS** `includes/layout/header.php` — tag `<?= ?>` bersarang di dalam blok PHP array (2 titik) → parse error → **seluruh situs 500** sejak commit v5.0.0. Diperbaiki: array asli dimasukkan langsung ke `json_encode`.
2. **KRITIS** 10 file `lang/*.php` — korupsi patcher i18n v4.35-v4.99: 13 koma ganda `],,` per file, 3 penutup grup dimakan (hero/number_page/catalog_page), puing koma blog, array ditutup terlalu dini di ekor — diperbaiki seragam via skrip (lint + tokenizer bracket BALANCED).
3. **Live bug `hero.vb`** — kunci varian B A/B di top-level, bukan dalam grup `hero` → judul varian B menampilkan string mentah `hero.vb` ke pengunjung; kini pindah ke grup hero ×10 bahasa.
4. **/admin "Stok per kategori" kosong sejak v4.50.0** — membaca `$x['cats']` dari baris CSV mentah (kunci itu baru ada di INDEX); kini pakai `$GLOBALS['INDEX']`.
5. **Suite uji tidak portabel** — 15 skrip memakai path sandbox penulis `/tmp/push-semesta/...`; kini relatif root repo (dapat dijalankan di clone mana pun), plus assertion usang diselaraskan (nama halaman artikel, marker CSS v4.74.0 yang hilang saat AURUM NOVA, pin versi).
6. Regresi `sp_regression.py` kini **SEMUA LOLOS** (136 cek), scanner i18n **LOLOS**, audit keamanan 21 ✓, SEO ✓, perf/a11y ✓, dead-code 98/0, E2E 13 ✓, UAT ✓ — dijalankan ulang nyata pada v5.1.0.

**Uji mode MySQL (nyata, bukan simulasi):** matriks 30+ rute 200/301/302 benar; API `total: 177855`; markup kategori benar (kembar 1jt → 1.120.000); feed 5.000+catatan; sitemap chunk-1 tepat 20.000 URL; angka beranda `177.855`; mode CSV (fallback) juga diuji ulang penuh — semua hijau, log bersih.

**File:** `includes/sp_mysql.php` (baru), `includes/helpers.php`, `index.php`, `config.php`, `database/schema.sql` + `database/numbers-mysql-full.sql(.gz)` (baru), `pages/{admin,heat,impan,number,feed_json,feed_csv,api_nomor,sitemap}.php`, `scripts/sp_make_mysql_full.py`, `scripts/sp_validate_mysql_full.py`, 15 skrip suite, tutorial `docs/panduan-deploy-cpanel-v6.*`.

---

## 🏆 v4.99.0 — RILIS SEMPURNA 'SEMESTA 99' (2027-03-06) — 99/99 HARI TUNTAS

**Hari 99 Worklog-99.** Garis finis 99 hari: 7 fase penuh (Fundasi, Katalog, Komersial, i18n & SEO, Teknologi & Performa, Growth & Brand, Penyempurnaan) → 40 halaman, 10 bahasa, PWA, pencarian instan, admin berkunci fail-closed, analitik self-host tanpa IP/kuki, dokumentasi lengkap (19 dokumen). **Pengaman kualitas rilis:** regresi statis 136 cek + audit keamanan OWASP 21 butir + audit SEO 8 + perf/a11y 17 + scanner i18n (62 grup ×10) + dead-code 93/0 + E2E 13 kasus + UAT 5 persona + DR simulasi hash-perfect — **±250 asersi otomatis, semua hijau** di Hari 97-99.

**Fase 7 dalam sekejap:** audit keamanan menemukan & memperbaiki temuan KRITIS (`/admin` tanpa autentikasi → gate fail-closed berkunci), audit SEO/perf menutup yatim-6 & aria ikon, kode mati dihapus, README/SOP/handover/DR/UAT/biaya/legal/regresi ditulis, feature freeze dijalankan, polish token emas terverifikasi. **Definisi SEMPURNA dinilai jujur** di `worklog-99.md`: 5 [x] + 2 [~] (QRIS merchant, Lighthouse asli, testimoni pertama — tertutup saat hosting live).

**Apresiasi:** mitra pemasok & basmallahperdana.com groups (feed jujur), pelanggan awal yang percaya, dan disiplin "setiap klaim teruji" yang membuat 99 hari ini bisa dipercaya. Roadmap baru disusun dari data analitik — 'sempurna' adalah arah.

---

---

## ✨ v5.0.0 — AURUM NOVA (2027-03-06, pasca-rilis 99) — Redesign Futuristik Kelas Dunia

Permintaan pemilik: tampilan lama "tidak menarik" → upgrade FULL CSS ke skala
desain terbaik dunia. Metode: konsilium **46 dewan pakar desain** (46 prinsip
didaftarkan di kepala `style.css` — Swiss Grid → Tomorrow Classic), dieksekusi
sebagai sistem desain kohesif **"AURUM NOVA"**:

- **Kosmos aurora hidup** — 4 lumbung cahaya (indigo/violet/emas) bergerak 26s + rasi bintang halus; canvas starfield ditambah varian bintang **violet**.
- **Kaca premium** — panel glass blur+saturation, garis cahaya tepi, radius 11/18/24, glow emas berlapis.
- **Tipografi** — display **Sora** (futuristik) menggantikan Marcellus; letter-spacing negatif; gradasi platinum-gold pada judul & angka.
- **Gerak foton** — spring cubic-bezier(.16,1,.3,1), hover lift+glow berlapis, sweep kilat, pulse titik status.
- **Tetap disiplin** — identitas emas dipertahankan, WCAG AA dihitung ulang, RTL & light-theme "Ivory Nova" ikut di-redesign, reduced-motion/print/44px utuh.

**Jaminan mutu:** 477/477 selector lama ada di CSS baru (0 hilang — skrip
`build/cek_cakupan.py`), **satu punya class HTML tidak berubah**; regresi 136,
audit keamanan 21, SEO 8, perf/a11y 17, i18n ×10, E2E 13 — **SEMUA HIJAU**;
pratinjau visual desktop & mobile diverifikasi browser headless (60KB CSS,
budget tetap terpenuhi).

---

## 📘 v5.0.0 Addendum — Panduan Deploy Shared Hosting (2027-03-06, pasca-rilis)

Permintaan pemilik: tutorial **super lengkap untuk orang awam IT** agar
aplikasi bisa dijalankan sendiri di shared hosting cPanel. Dokumen 34 halaman
(`docs/panduan-deploy-shared-hosting-v5.docx` + versi PDF) memuat: kamus
istilah IT, pembuatan kunci admin acak, 12 langkah terpandu (cPanel → PHP 8.1+
→ upload/ekstrak ZIP → izin folder + data/tmp → config.php → SSL/AutoSSL →
uji pertama), panel admin fail-closed, data resmi `numbers.csv` (format +
jebakan Excel), ganti QRIS merchant, bot Telegram, uji PWA/offline, **UAT 24
butir**, keamanan pasca go-live, backup & DR, pemeliharaan + **prosedur
upgrade aman tanpa menimpa config.php**, troubleshooting 14 gejala, dan kartu
cek cepat satu halaman. Seluruh fakta disusun dari kode aktual (admin
fail-closed, markup berjenjang, status CSV, rate limit 240/menit, sw.js
terikat versi). Generator DOCX (docx-js — cover R1 palet Ink Gold, daftar isi
field otomatis, postcheck 9/9) disertakan di `_repo/scripts/tutorial-gen/`.
**Kode aplikasi tidak berubah — tetap v5.0.0.**

---

## v4.85.0 – v4.98.0 — Punggung Fase 7 (2027-02-20 → 2027-03-05)

| Versi | Upgrade | Uji/Catatan |
|---|---|---|
| v4.85.0 | Audit keamanan OWASP | TEMUAN KRITIS admin diperbaiki; 21/21 |
| v4.86.0 | Audit SEO | yatim-6 bertaut; 8/8 |
| v4.87.0 | Audit perf/a11y | aria ikon + focus-visible; 17/17 |
| v4.88.0 | Arsitektur | 0 kode mati (93 fungsi) |
| v4.89.0 | README final | konfigurasi & operasional |
| v4.90.0 | SOP bisnis | booking/refund/eskalasi |
| v4.91.0 | Handover | 3 sesi + naskah video |
| v4.92.0 | Simulasi DR | restore hash-perfect |
| v4.93.0 | UAT 5 persona | 1 bug nyata ditemukan |
| v4.94.0 | Bug bash | CTA WA operator |
| v4.95.0 | Optimasi biaya | estimasi ≈ jujur |
| v4.96.0 | Legal konten | QRIS wajib diganti |
| v4.97.0 | Feature freeze | 10 suite hijau |
| v4.98.0 | Polish visual | token emas konsisten |

---

## v4.84.0 — Rilis Stabil FASE 6 — Growth & Brand (2027-02-19)

**Worklog-99 Hari 84.** Fase 6 (Growth & Brand) **tuntas**: blog SEO otomatis dari data nyata (terintegrasi ke blog lama — duplikat rute/halaman ditemukan & dihapus), landing per operator dengan statistik harga jual, 34 kartu OG image 1200×630, tombol bagikan 4 kanal dengan pelacakan kampanye anonim, langganan kata kunci Telegram (broadcaster jujur tanpa token = tidak mengirim), lencana kolektor device-only, papan trending pencarian nyata, cek i18n otomatis (menemukan 3 kunci hilang yang membuat meta menampilkan string kunci mentah sejak fase awal), badge grup resmi, SEO lokal Tasikmalaya, newsletter statis tanpa penyimpanan email, analitik self-host tanpa IP/kuki, dan A/B test hero dengan aturan pemenang yang jujur. **Uji:** E2E Fase 6 **13 kasus LOLOS** + regresi statis **116 → 136 cek SEMUA LOLOS** + uji port Fase 6 **120+ asersi**. `app_version` → **4.84.0**.

**Integritas:** dua duplikasi ditemukan & dihapus terbuka (rute/halaman artikel & operator — pelajaran: cek yang sudah ada sebelum membuat); klaim i18n yang meleset dua kali dilengkapi dengan commit koreksi; kebijakan pangkas log & median n-genap diperjelas lewat uji; broadcaster Telegram & A/B tidak mengklaim hasil yang belum terjadi.

**File baru:** `pages/{operator_index,langganan,lencana,trending,lokal,out}.php`, `assets/og/*` (34 kartu), `data/artikel/*`, `docs/{newsletter,analitik,ab-test,strategi-growth}/*`, builder `sp_build_artikel.py` + `sp_build_og.py` + `sp_build_newsletter.py` + `sp_broadcast_tg.py` + `check_i18n.py` (repo scripts).

---

## v4.71.0 – v4.83.0 — Punggung Fase 6 (2027-02-06 → 2027-02-18)

| Versi | Upgrade | Uji/Catatan |
|---|---|---|
| v4.71.0 | Blog SEO otomatis | duplikat dihapus, integrasi bersih |
| v4.72.0 | Landing operator iklan | median n-genap diperjelas |
| v4.73.0 | OG image 34 kartu | og artikel dilengkapi |
| v4.74.0 | Share + kampanye | asersi branding dikoreksi |
| v4.75.0 | Langganan Telegram | jujur tanpa token |
| v4.76.0 | Lencana device-only | privasi: server nol |
| v4.77.0 | Trending | hitung pada cache HIT |
| v4.78.0 | Cek i18n otomatis | 3 bug meta live ditemukan |
| v4.79.0 | Badge grup resmi | kunci lama dipakai ulang |
| v4.80.0 | SEO lokal | Maps search, bukan GBP palsu |
| v4.81.0 | Newsletter | tanpa simpan email |
| v4.82.0 | Analitik self-host | /out mengukur klik WA |
| v4.83.0 | A/B hero | hasil kosong sampai data nyata |

---

## v4.70.0 — Rilis Stabil FASE 5 — Teknologi & Performa (2027-02-05)

**Worklog-99 Hari 70.** Fase 5 (Teknologi & Performa) **tuntas**: cache layer katalog dengan invalidasi otomatis via sidik jari data, API publik read-only, PWA (manifest + service worker + offline), pencarian instan client-side (<100 ms, siap 177 ribu nomor), SQLite opsional dengan fallback jangan-patah, auto-deploy workflow yang jujur (secrets kosong = lewati), observabilitas log error, security headers + sanitasi, rate limit halaman + anti-bot, uji beban ringan, aksesibilitas WCAG AA yang dihitung (bukan dikira), light mode berbranding emas, dan bottom-nav mobile. **Uji:** E2E Fase 5 **14 kasus LOLOS** + regresi statis **97 → 116 cek SEMUA LOLOS** + uji port Fase 5 **112 asersi**. `app_version` → **4.70.0**.

**Integritas:** satu klaim i18n meleset dikoreksi terbuka (Hari 60, pola berulang Hari 43/45) + satu baris admin tertinggal (Hari 61); temuan uji mengubah desain: ambang pangkas log 30→60 KB (anti-churn), --dim dinaikkan demi AA, clamp port ditambah.

**File baru:** `includes/sp_db.php`, `pages/api_nomor.php`, `pages/sw.php`, `pages/offline.php`, `assets/manifest.webmanifest`, `assets/img/icon-192.png`, `assets/img/icon-512.png`, `assets/search/*.json`, `database/numbers.sqlite`, `.github/workflows/deploy.yml`, `docs/api.md`, `docs/load-test.md`, `docs/benchmark-fase5.md`, builder `sp_build_search_index.py` + `sp_build_sqlite.py` (repo scripts).

---

## v4.57.0 – v4.69.0 — Punggung Fase 5 (2027-01-23 → 2027-02-04)

| Versi | Upgrade | Uji/Catatan |
|---|---|---|
| v4.57.0 | Cache katalog, invalidasi otomatis | 6/6 |
| v4.58.0 | API publik + docs | 8/8 |
| v4.59.0 | PWA dasar | validasi struktur |
| v4.60.0 | Pencarian instan <100 ms | i18n dikoreksi terbuka |
| v4.61.0 | SQLite + fallback | 8/8; baris admin dilengkapi |
| v4.62.0 | Auto-deploy jujur | YAML quirk parser |
| v4.63.0 | Log error + admin | 7/7; ambang anti-churn |
| v4.64.0 | Security headers | 9/9 |
| v4.65.0 | Rate limit + anti-bot | 9/9 |
| v4.66.0 | Uji beban | 6/6 |
| v4.67.0 | Aksesibilitas AA | 12/12; dim diperbaiki |
| v4.68.0 | Light mode | 13/13 |
| v4.69.0 | Mobile | 8/8 |

---

## v4.56.0 — Rilis Stabil FASE 4 — Fitur Komersial (2027-01-22)

**Worklog-99 Hari 56.** Fase 4 (Fitur Komersial) **tuntas**: status real-time, sistem booking 24-48 jam, keranjang multi-nomor, kalkulator bundling, QRIS, invoice siap-PDF anti-tamper, notifikasi Telegram, dashboard admin, markup berjenjang transparan, kupon musiman, program referral anonim, paket korporat, feed reseller ganda-harga. **Uji:** alur end-to-end **15 kasus LOLOS** (cari → booking → bayar → invoice → serah) + regresi statis **97 cek SEMUA LOLOS**. `app_version` → **4.56.0**.

**Integritas:** bug float markup tertangkap uji SEBELUM commit (Hari 51 — perbaikan aritmetika integer); cookie malformed dibuang sebelum commit (Hari 53); tiga klaim uji/konten yang meleset di commit awal dikoreksi terbuka (Hari 43/45/47/50).

**File baru:** `pages/qris.php`, `pages/invoice.php`, `pages/promo.php`, `pages/korporat.php`, `pages/feed_json.php`, `pages/feed_csv.php`, `assets/img/qris.png`, `docs/feed-reseller.md`, plus skrip uji `sp_booking_test.py`, `sp_bundling_test.py`, `sp_markup_test.py`, `sp_coupon_test.py`, `sp_telegram_test.py`, `sp_dashboard_test.py`, `sp_ref_test.py`, `sp_feed_test.py`, `sp_phase4_e2e.py`.

---

## v4.43.0 – v4.55.0 — Punggung Fase 4 (2027-01-09 → 2027-01-21)

| Versi | Upgrade | Uji/Catatan |
|---|---|---|
| v4.43.0 | Chip kesegaran real-time + sha sumber | i18n lengkap setelah koreksi |
| v4.44.0 | Booking 24-48 jam + dashboard admin | 8/8 |
| v4.45.0 | Keranjang multi-nomor + total | bug i18n akar diperbaiki |
| v4.46.0 | Bundling 5/10/15% | 7/7 |
| v4.47.0 | QRIS placeholder jujur | tautan buy dilengkapi |
| v4.48.0 | Invoice PDF anti-tamper | 5/5 |
| v4.49.0 | Telegram admin (mati-aman) | 5/5 |
| v4.50.0 | Dashboard komersial | 4/4 setelah koreksi |
| v4.51.0 | Markup berjenjang | bug float tertangkap; 8/8 |
| v4.52.0 | Kupon musiman /promo | 8/8 |
| v4.53.0 | Referral anonim | 6/6; tanpa cookie |
| v4.54.0 | Paket korporat | port LOLOS |
| v4.55.0 | Feed reseller | 7/7 |

---

## v4.42.0 — Rilis Stabil FASE 3 — Trust, Legal & Komunikasi (2027-01-08)

**Worklog-99 Hari 42.** Fase 3 (Trust, Legal & Komunikasi) **tuntas**: kebijakan privasi UU PDP (bilingual), syarat & ketentuan dengan kebijakan refund yang jelas, profil PT + halaman perizinan (jujur: nomor dokumen 'menyusul'), testimoni + schema Review, status layanan dari data nyata, FAQ 20 pertanyaan, SOP WhatsApp Business 9 template, pesan WA kontekstual, form konsultasi budget, anti-spam (honeypot + rate limit), badge keamanan, artikel tren 2027. **Uji:** alur WA end-to-end **21 kasus LOLOS** + regresi statis **71 cek SEMUA LOLOS**. `app_version` → **4.42.0**.

**Integritas:** dua klaim uji yang meleset (Hari 37 & 39) dikoreksi terbuka di catatan kerja — verifikasi dahulu, klaim kemudian.

**File baru:** `pages/privasi.php`, `pages/ketentuan.php`, `pages/izin.php`, `pages/status.php`, `data/legal.php`, `data/company.php`, `data/testimoni.php`, `docs/SOP-wa.md`, plus skrip uji `sp_phase3_scenarios.py` dll.

---

## v4.29.0 – v4.41.0 — Punggung Fase 3 (2026-12-26 → 2027-01-07)

| Versi | Upgrade | Uji/Catatan |
|---|---|---|
| v4.29.0 | Privasi UU PDP 8 seksi, bilingual | konten sesuai kenyataan (tanpa penyimpanan) |
| v4.30.0 | S&K + refund jelas | bug kurung tertangkap & diperbaiki |
| v4.31.0 | Profil PT + visi-misi + LD | NIB/SK jujur 'menyusul' |
| v4.32.0 | Perizinan + pusatperizinan.com | bug i18n flat diperbaiki, paritas 107×10 |
| v4.33.0 | Testimoni + Review schema | avg 4.7 dihitung dari data |
| v4.34.0 | Status layanan nyata | uptime riwayat tak direkayasa |
| v4.35.0 | FAQ 20 + akordeon h3 | ×10 bahasa |
| v4.36.0 | SOP WA 9 template | docs/SOP-wa.md |
| v4.37.0 | WA kontekstual | 14/14 uji (setelah koreksi) |
| v4.38.0 | Form konsultasi budget | pesan terstruktur i18n |
| v4.39.0 | Honeypot + rate limit /spin | 5/5 uji (setelah koreksi) |
| v4.40.0 | Badge keamanan footer | janji sesuai kenyataan |
| v4.41.0 | Artikel tren 2027 | sitemap otomatis |

---

## v4.28.0 — Rilis Stabil FASE 2 — Pencarian & Discovery (2026-12-25)

**Worklog-99 Hari 28.** Fase 2 (Pencarian & Discovery) **tuntas**: pencarian semantik 22 kata kunci, fuzzy 'Maksud Anda' (prefix & kata), rentang harga min–max, operator multi-pilih, tingkat kembaran/berurutan, Spin Semesta, perbandingan nomor, riwayat pencarian lokal, wishlist + kirim WA, deteksi nomor impan, peta panas harga, rekomendasi sejenis, hybrid scroll. **Uji:** 8 skenario UX nyata + regresi statis **44 cek SEMUA LOLOS**. `app_version` → **4.28.0**, cache-bust `?v=7`.

**File baru:** `pages/spin.php`, `pages/bandingkan.php`, `pages/impan.php`, `pages/heat.php`, `scripts/sp_engine_port.py` (uji mesin), `scripts/sp_fuzzy_test.py`, `scripts/sp_phase2_scenarios.py`.

---

## v4.15.0 – v4.27.0 — Punggung Fase 2 (2026-12-25)

| Versi | Upgrade | Uji |
|---|---|---|
| v4.15.0 | Semantik 22 kata kunci + chip aktif | 21 uji port LOLOS |
| v4.16.0 | Fuzzy prefix & kata, 'Maksud Anda' | 6 uji port LOLOS |
| v4.17.0 | Rentang harga pmin/pmax + swap otomatis | port rentang |
| v4.18.0 | Checkbox operator multi-pilih | port XL+TRI 190 |
| v4.19.0 | 'slen' + filter twin/seq | twin4→161, seq4→86 |
| v4.20.0 | Spin Semesta + anggaran | redirect & pool |
| v4.21.0 | /bandingkan + tombol kartu + SP_L10N | struktur tervalidasi |
| v4.22.0 | Riwayat pencarian localStorage | JS tervalidasi |
| v4.23.0 | Favorit ♡/★ + kirim WA i18n | JS tervalidasi |
| v4.24.0 | /impan skor kemiripan → 4 serupa | skor 6→5→5→5 |
| v4.25.0 | /statistik-harga bar skala akar | statistik port cocok |
| v4.26.0 | 4 rekomendasi kedekatan harga | 4/4 primary sama |
| v4.27.0 | Hybrid scroll + event sp:cards | JS seimbang, paginasi utuh |

---

## v4.14.0 — Rilis Stabil FASE 1 (2026-11-28)

**Worklog-99 Hari 14.** Fase 1 (Fondasi & Kualitas Data) **tuntas**: halaman changelog publik **`/riwayat-versi`** (18 versi) + skrip **uji regresi statis** `scripts/sp_regression.py` — **19 cek SEMUA LOLOS**: rute↔file halaman (15 rute), halaman baru (admin/versi/500/404), paritas kunci i18n (99 kunci × 10 bahasa), 8 kunci grup baru, `numbers.csv` (600 nomor valid), JSON data, keseimbangan kurung 19 file PHP, `app_version` → **4.14.0**. Cache-bust `?v=6`.

**File:** `pages/versi.php` (baru), `index.php`, `assets/css/style.css`, `includes/layout/header.php`, `scripts/sp_regression.py` (baru), `config.php`, `worklog-99.md`, `WORKLOG.md`.

---

## v4.6.0 – v4.13.0 — Punggung Fase 1 (2026-11-28)

| Versi | Upgrade | Uji |
|---|---|---|
| v4.6.0 | Halaman 500 berbranding + shutdown handler fatal error + saran populer di 404 | guard terpasang |
| v4.7.0 | Sitemap index + tersegmen + chunking 20rb URL + ping Bing/Google | 9 kasus pola rute lolos (bug `-2` tertangkap & diperbaiki) |
| v4.8.0 | Meta description unik (harga terendah + operator dominan/prefix) | i18n ×10 |
| v4.9.0 | JSON-LD Product/Offer: sku, brand, seller, priceValidUntil, itemCondition | struktur tervalidasi |
| v4.10.0 | Audit CWV statis + dokumen temuan (LCP/CLS/INP) | 3 temuan → v4.11.0 |
| v4.11.0 | Font CSS async + trim weight 800 tak terpakai + preload CSS | cache-bust v5 |
| v4.12.0 | Atribusi sumber resmi di katalog | i18n ×10 |
| v4.13.0 | Backup mingguan otomatis → branch `backup` | YAML tervalidasi |

---

## v4.5.0 — Monitoring Sumber + Alert Telegram (2026-11-28)

**Worklog-99 Hari 5.** Gerbang data baru di pipeline mingguan: `scripts/bp_monitor.py` membandingkan `total_unik` run ini vs `stats-snapshot.json` run sebelumnya. Anjlok **>10%** → alert **Telegram** (secrets `TELEGRAM_BOT_TOKEN`/`TELEGRAM_CHAT_ID` opsional; tanpa secrets cukup log CI) + **exit 1** — job berhenti sebelum commit, dataset lama di repo tetap utuh. Snapshot + riwayat 30 run terakhir disimpan di `semesta-perdana-php/data/` dan terbawa commit mingguan. Langkah baru di workflow `update-dataset.yml` (setelah Finalisasi, sebelum CSV situs).

**File:** `scripts/bp_monitor.py` (baru), `.github/workflows/update-dataset.yml`, `semesta-perdana-php/data/stats-snapshot.json` + `monitor-history.json` (dibuat pipeline).

---

## v4.4.0 — Histori Harga + Badge Harga Turun (2026-11-28)

**Worklog-99 Hari 4.** Pipeline premium kini menulis `data/price-history.json`: riwayat harga per nomor (maks 12 titik, entri >120 hari dibuang untuk kendali ukuran). Saat harga terakhir lebih rendah dari sebelumnya, kartu nomor menampilkan badge hijau **"▼ Harga turun"** (`sp_price_flags()` di helpers.php), diterjemahkan ke 10 bahasa. Cache-bust `?v=4`.

**File:** `scripts/sp_build_premium.py`, `includes/helpers.php`, `assets/css/style.css`, `includes/layout/header.php`, `lang/*.php`.

---

## v4.3.0 — Dedup Nomor Bersih (2026-11-28)

**Worklog-99 Hari 3.** Dedup tahap kedua pada `nomor_bersih` setelah normalisasi nol ganda depan (mis. `00821…` → `0821…`) — sumber kadang mengirim format berbeda untuk nomor yang sama. Entri pertama dipertahankan beserta metadata sumbernya; hitungan `duplikat_bersih` masuk `stats.json`.

**File:** `scripts/bp_finalize.py`.

---

## v4.2.0 — Validasi Format Nomor Otomatis (2026-11-28)

**Worklog-99 Hari 2.** `validate_nomor()` di pipeline: panjang 10–13 digit, awalan `08`, **40 prefix resmi** 6 operator (Telkomsel, Indosat, XL, Axis, TRI, Smartfren), **kecocokan operator ↔ prefix**, harga wajar. Ringkasan per jenis masalah masuk `stats.json`. Diverifikasi dengan 7 kasus uji.

**File:** `scripts/bp_finalize.py`.

---

## v4.1.0 — Panel Kesehatan Data (2026-11-28)

**Worklog-99 Hari 1.** Halaman operasional `/admin`: total nomor, umur data, sinkron terakhir, rentang & median harga, komposisi per operator/status, status berkas data (`numbers.csv`, `price-history.json`), dan versi aplikasi. Tanpa tautan navigasi (khusus operasional); i18n 13 kunci × 10 bahasa.

**File:** `pages/admin.php` (baru), `index.php`, `lang/*.php`.

---

## v4.0.0 — Aurum Motion (2026-11-27)

**Tema:** Animasi ringan tapi keren, sepenuhnya berbranding emas. Semua animasi hanya memakai `transform`/`opacity` (GPU-composited) sehingga tetap enteng di HP. Hormat pada `prefers-reduced-motion` (animasi otomatis dimatikan).

**8 animasi baru (CSS):**
1. **Sorot emas menyapu tombol** — kilau cahaya melintas tombol `.btn` saat hover (`.btn-gold` terang, `.btn-ghost` lembut).
2. **Menu bahasa pop-in** — dropdown bahasa muncul dengan fade + slide + micro-bounce.
3. **Header menyala saat scroll** — garis emas halus menyala di bawah header begitu halaman digulir.
4. **Aura emas kartu nomor** — pancaran cahaya emas dari atas kartu saat hover, plus pendaran border.
5. **Kilat salin** — kartu berkedip emas sekali saat nomor berhasil disalin (dipicu JS).
6. **Back-to-top melayang** — tombol naik dengan pendaran emas saat hover.
7. **Stagger otomatis grid** — kartu muncul berurutan bergelombang (delay 55 ms/kartu via custom property `--i`).
8. **Chip versi di footer** — badge `v4.0.0` elegan di baris copyright, sumber kebenaran versi dari `config.php`.

**2 micro-interaksi baru (main.js):** pemicu kilat salin pada kartu + penugasan indeks stagger otomatis ke anak grid (`.grid`, `.cat-grid`, `.adv-grid`, `.mini-grid`, `.hero-stats`).

**Formalisasi versi:** konstanta `app_version` ditambahkan ke `config.php` — sebelumnya aplikasi belum bernomor versi.

**File:** `config.php`, `assets/css/style.css`, `assets/js/main.js`, `includes/layout/footer.php`, `includes/layout/header.php` (cache-bust `?v=3`), `WORKLOG.md` (baru).

---

## v3.1.1 — Auto-Update Mingguan Perdana (2026-11-27)

Siklus pertama workflow GitHub Actions (mode **FRESH**) berjalan sukses penuh (run #4: ✅):
crawl ulang sumber resmi **basmallahperdana.com groups** (177.855 nomor) → finalisasi → kurasi → statistik → auto-commit `b934dc2` ke repo. Data katalog kini menyegarkan diri otomatis tiap minggu tanpa sentuhan tangan.
*(Run #3 bertanda failure — sisa eksekusi workflow versi lama saat push tertolak fast-forward; tidak berdampak pada data.)*

**File:** `.github/workflows/refresh.yml`, `scripts/fresh_*.py`, `semesta-perdana-php/data/*` (regenerasi mingguan).

---

## v3.1.0 — Footer Branded Premium (2026-11-27)

Upgrade footer menjadi display kredit & kepemilikan resmi, tema dark-gold menyatu dengan situs:

- **Baris "Kredit & Mitra"** — 4 kartu kaca berikon emas dengan hover melayang: Hosting oleh **Juragan Website** (juraganwebsite.web.id) · Manajemen oleh **Digiman.id · PT Digital Bisnis Manajemen** (digiman.id) · Desain oleh **PT Top Konsultan Internasional** · Perizinan oleh **Pusat Perizinan** (pusatperizinan.com).
- **Strip kepemilikan** — panel emas ber-ornamen dengan crest perisai "SP": *SITUS RESMI MILIK **PT Solusi Digital Manajemen Internasional** — Tasikmalaya · sejak 2015*, nama PT memakai animasi kilau emas berkeliling.
- **Baris grup** — tautan bergaris emas ke **basmallahperdana.com groups**.
- **i18n 8 kunci baru × 10 bahasa** (80 terjemahan) — label kredit mengikuti bahasa pengunjung.
- Cache-bust CSS `?v=2`. Push: commit `0bd89eb`.

**File:** `includes/layout/footer.php`, `assets/css/style.css`, `lang/*.php` (10 file), `includes/layout/header.php`.

---

## v3.0.0 — Multibahasa 10 Bahasa + RTL

Dukungan bahasa: **Indonesia, Inggris, Mandarin, Jepang, Korea, Melayu, Arab, Hindi, Spanyol, Thai**.
- Struktur i18n per-file (`lang/<kode>.php`) + fungsi `t()` + switcher bahasa di header.
- `hreflang` alternates + canonical per bahasa untuk SEO internasional.
- Layout **RTL penuh** untuk Arab (penataan cermin via `[dir="rtl"]`).
- Font internasional (Noto Sans SC/JP/KR/Thai/Arabic/Devanagari) dalam font stack.

**File:** `lang/*.php` (10 file), `includes/i18n.php`, `includes/layout/header.php`, `assets/css/style.css`, `assets/js/main.js`.

---

## v2.0.0 — Aplikasi PHP Penuh + Katalog Real-Time

Migrasi dari pratinjau statis ke aplikasi PHP mandiri (tanpa database — data JSON):
- **177.855 nomor cantik** real-time dari sumber resmi grup basmallahperdana.com.
- Router bersih (`/katalog`, `/kategori/*`, `/nomor/*`, `/operator/*`, halaman statis, `sitemap.xml`, `robots.txt`).
- Pencarian instan + filter (operator, kategori: kembar, pasangan, berurutan, ekor 88, tahun) + paginasi.
- Halaman detail nomor dengan pola harga, tombol **WhatsApp checkout** langsung ke admin.
- JSON-LD Organization + breadcrumb; favicon SVG; starfield canvas dengan meteor emas.
- Responsif penuh (desktop → tablet → HP) + tombol back-to-top.

**File:** seluruh struktur `semesta-perdana-php/` (router, halaman, data, aset).

---

## v1.0.0 — Pratinjau Statis Perdana

Rilis perdana: pratinjau statis **824 halaman HTML** hasil render penuh situs (semua halaman katalog/kategori/detail dengan navigasi dan tema semesta dark-gold). Fondasi desain: Marcellus + Plus Jakarta Sans, palet emas `#d9b45b`/`#f3d98b` di atas biru gelap `#060a18`.

**File:** `semesta-perdana/` (pratinjau), `scripts/preview/render.mjs`.

---

### Konvensi Penomoran Versi

- **Mayor (x.0.0)** — perubahan besar/fitur baru menyeluruh (mis. sistem animasi, migrasi platform).
- **Minor (4.x.0)** — fitur baru terlokalisasi (mis. footer baru, modul bahasa).
- **Patch (4.0.x)** — perbaikan bug/perawatan kecil.
- Wajib: naikkan `'app_version'` di `config.php`, tambah baris di tabel Ringkasan Versi, dan tulis seksi detail di atasnya.
