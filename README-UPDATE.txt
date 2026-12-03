==========================================================
SEMESTA PERDANA — PAKET UPDATE v11.3.0 "STOK MINGGUAN"
Dashboard kelola stok nomor + sinkronisasi MySQL pemilik
==========================================================

ISI PAKET (upload ke public_html, JANGAN di-rename):
  includes/sp_stock.php          (v11.6.0: mesin stok + 14 fungsi penjelajah database sp_db_*)
  includes/helpers.php           (fix bug bahasa + katalog sembunyikan terjual)
  includes/layout/header.php     (fix menu bahasa)
  pages/cms.php                  (v11.6.0: tab "Stok Mingguan" + tab "Database" — atur 177.855 nomor tanpa phpMyAdmin)
  pages/home.php                 (beranda: seksi terbaru hanya nomor tersedia)
  config-local.php               (kredensial MySQL ANDA — sudah terisi, lihat bawah)
  includes/layout/footer.php     (footer: 3 kolom menu diregroup rapi)
  assets/css/style.css           (anti-wrap menu + judul sub-grup dropdown)
  lang/*.php                     (10 bahasa: kunci menu baru + judul kolom footer)
  includes/sp_seo_robot.php      (BARU v11.5.0: ROBOT SEO pengumum IndexNow)
  pages/rss.php                  (BARU v11.5.0: kanal RSS /rss.xml)
  pages/admin.php                (tombol PING SEKARANG + kartu status robot)
  index.php                      (rute /rss.xml)
  scripts/sp_seo_robot_run.php   (runner CLI robot)
  scripts/sp_seo_robot.sh        (cron mingguan — pasang 1 baris di cPanel)

PERBAIKAN MENU (v11.4.0 "MENU RAPIH" — permintaan pemilik):
  Sebelum: 8 item header dengan label panjang yang PATAH 2 BARIS di desktop
  ("Nomor Pasangan", "Cara Pembelian"), jarak antar item tak konsisten, pill
  bahasa raksasa, footer campur emoji + link duplikat antar kolom.
  Sesudah:
  - Header: Beranda · Katalog · Nomor ▾ · Bantuan ▾ · Kontak — satu baris
    rapi di semua desktop; dropdown "Nomor" memuat Operator, 4 kategori,
    Peta Harga, dan Pasangan 4–8 digit; dropdown "Bantuan" memuat Cara
    Pembelian, FAQ, Artikel, Peruntukan, Tentang Kami.
  - Pill bahasa jadi ringkas: 🌐 ID (nama penuh tetap di menu & tooltip).
  - Footer: 3 kolom baru berjudul "Nomor & Kategori" / "Layanan & Alat" /
    "Bantuan & Legal" — tanpa emoji campur, tanpa duplikat; semua link lama
    tetap ada (SEO aman), disusun menurut fungsi.
  - Mobile: drawer & bottom-nav sama sekali tak berubah perilakunya.

CARA PASANG di cPanel (5 menit):
  1. cPanel → File Manager → masuk public_html.
  2. Upload perdana-update-stok.zip → klik kanan → Extract.
     Struktur folder di dalam zip sudah persis menimpa file lama.
  3. Selesai. Buka https://domainanda/status — harus tetap tertulis
     "177.855 nomor (PENUH)".
  4. Login CMS: https://domainanda/cms (user: admin, sandi yang sudah Anda
     buat — wajib diganti di tab "Sandi & Akses" bila belum).

TENTANG config-local.php (PENTING):
  - Berkas ini berisi kredensial MySQL Anda:
      database : semestaperdana_database
      user     : semestaperdana_user
      host     : localhost (standar cPanel)
  - File ini TIDAK PERNAH ditimpa deploy Git "Update from Remote"
    dan TIDAK ikut git (aman). Sudah dilindungi .htaccess.
  - Mode 'auto': situs MEMBACA dari SQLite (cepat, ikut repo) dan
    MENULIS ke SQLite + MySQL sekaligus setiap ada perubahan stok
    → keduanya selalu sinkron. Tidak perlu ganti apa pun.

AGAR MYSQL IKUT PENUH (opsional tapi disarankan, sekali saja):
  1. cPanel → phpMyAdmin → pilih database semestaperdana_database.
  2. Import berkas: database/numbers-mysql-bundle.sql.gz (ada di repo,
     1 file berisi skema + 177.855 nomor).
  3. Setelah itu MySQL = cermin sempurna SQLite. Dashboard stok akan
     menulis ke KEDUANYA pada setiap aksi (laporan per store muncul di
     pesan hijau CMS).
  Catatan: bila bundle belum diimpor, MySQL masih kosong — situs TETAP
  normal (SQLite), tulisan stok ke MySQL akan "0 baris" untuk nomor lama
  dan mulai mengisi nomor baru. Status koneksi selalu terlihat di badge
  dashboard stok.

DASHBOARD STOK MINGGUAN — di mana & cara pakai:
  /cms → tab "📦 Stok Mingguan". Berisi:
  - Kartu statistik hidup: total / tersedia / reservasi / terjual /
    nilai katalog tersedia (angka animasi hitung-naik).
  - ALAT MINGGUAN (sekali tempel):
      · 🏷 Tandai TERJUAL   → nomor laku, etalase otomatis bersih
      · ⏳ Tandai RESERVASI → di-booking pembeli
      · ✅ Aktifkan TERSEDIA→ nomor kembali dijual (bisa sekalian ganti harga)
      · 📦 RESTOCK         → tambah nomor baru / aktifkan ulang
        format daftar: satu nomor per baris; boleh "nomor" saja atau
        "nomor,harga" (contoh: 081311666616,1000000)
      · 🗑 HAPUS           → keluarkan nomor dari katalog permanen
  - CARI & UBAH CEPAT: cari potongan nomor, filter status, ubah
    status/harga per baris, tombol Hapus dengan konfirmasi.
  - 10 NOMOR TERAKHIR MASUK: bukti restock mingguan.
  - Unduh CSV tersedia / terjual: untuk pembukuan tiap akhir minggu.

RITME MINGGUAN YANG DISARANKAN (3 langkah, ±10 menit):
  1. Stok baru datang → ALAT MINGGUAN → mode RESTOCK → tempel daftar
     "nomor,harga" → Jalankan. Nomor langsung live di katalog & bisa dicari.
  2. Sepanjang minggu, setiap ada yang laku → tandai TERJUAL (satu-satu
     di tabel cari, atau kumpulkan lalu tempel sekali di akhir hari).
  3. Akhir minggu → unduh CSV terjual + tersedia → cek statistik kartu.

YANG OTOMATIS TERJADI DI BELAKANG LAYAR:
  - Setiap aksi stok menulis ke SQLite DAN MySQL (yang tersambung),
    membersihkan cache halaman (etalase langsung berubah), dan mencatat
    ke log observabilitas (data/tmp/logs/errors.log, awalan "stok:").
  - Nomor TERJUAL otomatis disembunyikan dari beranda & katalog; masih
    bisa dilihat lewat filter "Terjual" di katalog; halaman detailnya
    tetap hidup (link lama tidak mati — SEO aman).
  - Nomor BARU dari restock mendapat kolom pola lengkap (operator,
    kategori, kembaran, ekor, kode toko) dihitung engine aplikasi —
    langsung muncul di semua filter SUPER SEARCH.
  - SQLite diberi indeks unik uq_nomor otomatis (sekali, di aksi stok
    pertama) sebagai pelindung duplikat restock.

PERBAIKAN LAIN YANG SUDAH TERMASUK DI PAKET INI:
  1. Bug pemilih bahasa (cookie sp_lang membuat bahasa "macet") — kini
     semua opsi bahasa selalu berganti & filter katalog ikut terbawa.
  2. Bug CMS: markup harga per kategori tidak pernah tersimpan — kini
     tersimpan & tampil benar di form Pengaturan Situs.
  3. Markup aktif sekarang: default 12%, kembar/pasangan/berurutan 15%,
     ekor88 18%, tahun 10% (bisa diubah kapan pun di CMS → Pengaturan).

CATATAN UJI:
  - Jalur MySQL diuji di sandbox memakai skema identik
    (SP_MYSQL_TEST_DSN, metode resmi repo). Di hosting, koneksi memakai
    MySQL asli via PDO pdo_mysql yang sudah diuji sendiri oleh repo
    (sp_mysql.php). Bila kredensial salah, badge dashboard akan
    menampilkan penyebabnya dalam bahasa manusia + obatnya.
==========================================================
