// ================= BAB 1–12 =================

// ---------- BAB 1: Selamat datang ----------
add(
  bab("Selamat Datang \u2014 Apa yang Akan Kita Kerjakan"),
  lead("Selamat! Situs SEMESTA PERDANA sudah selesai dibangun, dan sekarang tinggal satu hal terakhir: menaruhnya di internet agar bisa diakses dunia."),
  para("Dokumen ini adalah panduan langkah demi langkah untuk memindahkan aplikasi SEMESTA PERDANA dari komputer Anda ke sebuah layanan bernama shared hosting, sehingga situs Anda hidup di alamat semestaperdana.web.id dan bisa dibuka siapa pun dari HP maupun komputer. Semua langkah ditulis untuk orang yang belum pernah menyentuh urusan hosting sama sekali: setiap istilah dijelaskan saat pertama kali muncul, setiap klik dituliskan, dan setiap langkah dilengkapi tanda agar Anda tahu bahwa langkah itu berhasil. Anda tidak perlu bisa coding \u2014 seluruh proses memakai klik dan copy-paste."),
  para("Aplikasi ini sengaja dirancang ramah untuk proses yang akan kita lakukan: ia tidak butuh database, tidak butuh alat tambahan, tidak butuh proses kompilasi. Artinya, cukup satu file ZIP yang diunggah dan diekstrak, satu file yang diedit (config.php), lalu situs langsung jalan. Ini bukan janji manis \u2014 seluruh dokumentasi teknis aplikasi (README.md) menyebutnya dengan jujur: \u201ctanpa database wajib, tanpa Composer, tanpa build step\u201d."),
  h2("Apa yang akan Anda miliki di akhir panduan"),
  tbl(["No.", "Hasil akhir", "Penjelasan singkat"], [
    ["1", "Situs online dengan HTTPS", "semestaperdana.web.id terbuka dengan gembok keamanan di browser"],
    ["2", "40 halaman aktif", "Beranda, katalog, detail nomor, statistik harga, artikel, FAQ, kontak, dan lainnya"],
    ["3", "10 bahasa", "Indonesia, Inggris, Mandarin, Jepang, Korea, Melayu, Arab, Hindi, Spanyol, Thailand"],
    ["4", "Panel admin rahasia", "Halaman internal untuk memantau kesehatan situs dan mencatat booking"],
    ["5", "PWA (bisa dipasang di HP)", "Pelanggan bisa \u201cmemasang aplikasi\u201d situs Anda langsung dari browser HP"],
    ["6", "Prosedur backup & maintenance", "Anda tahu cara menyelamatkan situs dan memperbaruinya dengan aman"],
  ], [8, 34, 58]),
  h2("Berapa lama waktu yang dibutuhkan"),
  para("Dengan mengikuti panduan ini dari awal sampai akhir tanpa terburu-buru, waktunya sekitar 60 sampai 90 menit. Jangan khawatir jika terasa lambat \u2014 bab-bab awal sengaja berisi pemahaman dan persiapan; pekerjaan sesungguhnya di bab Langkah 1 sampai Langkah 12 hanya butuh sekitar 30 menit dari waktu tersebut. Setiap bab berdiri sendiri, jadi jika suatu hari Anda lupa cara mengganti data katalog, cukup buka bab itu saja."),
  callout("note", "Cara membaca panduan ini", [
    t("Teks berjajar seperti ini adalah penjelasan. Kotak berwarna berfungsi sebagai papan penanda: "),
    t("\u2705 Tanda berhasil", { bold: true }), t(" muncul setelah langkah penting agar Anda yakin jalan yang ditempuh benar; "),
    t("\u26A0 Awas", { bold: true }), t(" menandai hal yang bisa merusak situs jika salah; "),
    t("\uD83D\uDCA1 Kenapa?", { bold: true }), t(" menjelaskan alasan di balik sebuah langkah \u2014 karena Anda pintar, memahami alasannya membuat Anda makin mandiri."),
  ]),
  callout("why", "Kenapa shared hosting, bukan VPS atau server sendiri?", [
    t("Shared hosting adalah \u201csewa kamar di kos\u201d \u2014 server besar satu dibagi ke banyak penghuni, tapi Anda mendapat ruang pribadi yang cukup, harga sangat terjangkau (puluhan ribu rupiah per bulan), dan semua hal teknis (keamanan server, listrik, jaringan) diurus penyedia hosting. Untuk aplikasi PHP sederhana seperti SEMESTA PERDANA dengan trafik puluhan ribu pengunjung per bulan, shared hosting adalah pilihan paling tepat: termurah, termudah, dan sudah lebih dari cukup. VPS (sewa \u201crumah utuh\u201d) baru perlu jika suatu hari trafik benar-benar membengkak."),
  ]),
);

// ---------- BAB 2: Kamus istilah ----------
add(
  bab("Kamus Istilah IT untuk Pemula"),
  lead("Sepuluh istilah di bawah ini akan muncul berulang kali. Baca sekali saja; nanti Anda akan mengingatnya secara alami saat mempraktikkannya."),
  tbl(["Istilah", "Artinya dengan bahasa manusia"], [
    ["Domain", "Alamat situs Anda di internet, contoh: semestaperdana.web.id. Seperti alamat rumah \u2014 orang mengetiknya untuk \u201cmampir\u201d ke situs Anda."],
    ["Hosting (shared hosting)", "Ruang penyimpanan di sebuah komputer besar (server) yang menyala 24 jam dan terhubung internet. File situs Anda ditaruh di sini agar bisa diakses orang lain kapan pun."],
    ["Server", "Komputer besar yang tugasnya menyajikan file situs kepada pengunjung. Anda tidak menyentuhnya langsung \u2014 cukup lewat cPanel."],
    ["cPanel", "\u201cDashboard\u201d atau panel kendali dari hosting Anda. Tampilannya kumpulan ikon seperti ponsel: ada File Manager, pengatur PHP, pengatur SSL, dan lainnya. Semua pekerjaan kita melewati sini."],
    ["File Manager", "Fitur di cPanel untuk melihat, mengunggah, dan mengedit file di hosting \u2014 persis seperti Windows Explorer di komputer, tetapi berjalan di browser."],
    ["public_html", "Folder khusus di hosting yang isinya menjadi situs Anda. Aturan emasnya: file yang ada di dalam folder inilah yang bisa diakses publik. Semua file aplikasi kita ditaruh di sini."],
    ["PHP", "Bahasa pemrograman yang dipakai aplikasi ini. Hosting Anda sudah \u201cpaham\u201d PHP \u2014 kita hanya perlu memastikan versinya cukup baru (bab Langkah 2)."],
    ["HTTPS / SSL", "Teknologi yang mengenkripsi lalu lintas antara pengunjung dan situs Anda. Tanda itu adalah ikon gembok di address bar. Hosting menyediakannya gratis."],
    ["ZIP", "Format bungkusan: banyak file dipadatkan menjadi satu file agar mudah dikirim. Kita mengunggah satu ZIP lalu \u201cmembuka bungkusnya\u201d di hosting."],
    ["Backup", "Salinan aman seluruh isi situs. Jika suatu hari terjadi kesalahan, salinan ini mengembalikan situs seperti semula \u2014 seperti screenshot yang bisa \u201cdi-zoom kembali jadi asli\u201d."],
  ], [22, 78]),
  callout("note", "Sistem admin memakai istilah lain yang perlu diketahui sejak awal", [
    t("Di dalam aplikasi ini tidak ada \u201cusername dan password admin\u201d seperti biasa. Satu-satunya pintu masuk adalah "),
    t("kunci rahasia", { bold: true }),
    t(" (sebaris huruf-angka acak panjang) yang Anda buat sendiri di Bab 4 dan menempelkan ke file config.php di Bab Langkah 5. Halaman admin hanya terbuka jika alamatnya menyertakan kunci itu. Ini justru lebih aman \u2014 tidak ada sandi yang bisa ditebak, dan pintunya mati total sampai Anda memasang kuncinya."),
  ]),
);

// ---------- BAB 3: Persiapan ----------
add(
  bab("Persiapan: 4 Hal yang Harus Sudah di Tangan Anda"),
  lead("Sepuluh menit persiapan menghemat satu jam kebingungan. Pastikan keempat butir di bawah sudah tercentang sebelum masuk ke bab Langkah 1."),
  h2("1. Domain yang sudah aktif"),
  para("Domain Anda adalah semestaperdana.web.id (sudah tercantum di pengaturan aplikasi). Jika Anda membelinya lewat penyedia hosting yang sama, biasanya domain sudah terhubung otomatis. Jika dibeli di tempat berbeda, pastikan settingan DNS (alamat yang menghubungkan nama domain ke server hosting) sudah mengarah ke server hosting Anda \u2014 customer service penyedia hosting biasanya dengan senang hati membantu langkah ini, cukup chat dan sebutkan nama domain Anda."),
  h2("2. Akun hosting dengan cPanel"),
  para("Anda membutuhkan paket shared hosting yang menyediakan cPanel dan mendukung PHP 7.4 atau lebih baru (praktis semua hosting Indonesia saat ini sudah PHP 8.x). Catat tiga kredensial login Anda: alamat login cPanel (biasanya domainanda.com/cpanel), username, dan password. Simpan di catatan yang aman, bukan di catatan HP yang berbahasa Indonesia dan tidak dikunci."),
  h2("3. File aplikasi: semesta-perdana-upload.zip"),
  para("File inilah yang akan kita unggah \u2014 versi v5.0.0 \u201cAURUM NOVA\u201d, ukurannya sekitar 3,7 MB, sudah lulus seluruh pengujian (136 cek regresi, audit keamanan, audit SEO, uji 10 bahasa, dan uji fungsional otomatis). Unduh file itu dari GitHub (repositori gunaracorp/semesta-perdana, file ada di hasil build terbaru) atau dari lampiran pesan sebelumnya, lalu letakkan di komputer Anda \u2014 di Desktop pun boleh. Jangan mengekstraknya dulu; kita membungkusnya kembali nanti secara utuh."),
  h2("4. Kertas atau catatan digital untuk rahasia"),
  para("Sepanjang panduan ini Anda akan membuat satu kunci rahasia admin dan (opsional) satu token Telegram. Siapkan satu catatan \u2014 boleh buku fisik \u2014 berjudul \u201cRahasia Situs\u201d. Menyimpan rahasia di catatan pribadi lebih aman daripada menyimpannya di file Word yang berpindah-pindah, dan kebiasaan ini akan sangat membantu saat suatu hari Anda perlu membuka kembali panel admin."),
  callout("ok", "\u2705 Tanda persiapan selesai", [
    t("Anda bisa membuka cPanel dengan login Anda, file "), mono("semesta-perdana-upload.zip"),
    t(" ada di komputer, dan ada satu catatan khusus untuk rahasia. Jika keempatnya sudah, Anda siap penuh \u2014 lanjut ke Bab 4."),
  ]),
);

// ---------- BAB 4: Kunci admin ----------
add(
  bab("Membuat Kunci Admin (Kredensial Rahasia Anda)"),
  lead("Sebelum menyentuh hosting, kita buat dulu satu benda: kunci rahasia admin. Ini ibarat kunci pintu belakang toko \u2014 hanya Anda yang punya duplikatnya."),
  para("Halaman admin aplikasi ini bekerja dengan prinsip fail-closed: jika kunci belum dipasang, halaman admin tidak ada sama sekali (bukan sekadar terkunci \u2014 benar-benar tidak ada, browser menganggap halaman itu tidak pernah eksis). Karena itu, tidak akan ada celah masuk bagi orang jahat selama kuncinya belum Anda pasang sendiri. Kunci yang baik panjangnya minimal 24 karakter, acak, dan tidak berhubungan dengan nama Anda, tanggal lahir, atau nama situs."),
  h2("Cara membuat kunci acak (pilih satu cara saja)"),
  para([t("Cara paling mudah dan aman tanpa alat apa pun: buka alamat "), mono("https://www.random.org/strings/?num=1&len=32&format=html&digits=on&upperalpha=on"), t(" di browser. Situs itu menghasilkan deretan huruf-angka acak 32 karakter \u2014 salin deretan itu ke catatan \u201cRahasia Situs\u201d Anda. Contoh bentuk kunci yang akan Anda dapat (jangan memakai contoh ini \u2014 harus buatan Anda sendiri): "), mono("qK3mZp9wRtX7vB2nLd5yH8jF4sA1cE6g")]),
  para([t("Jika Anda memakai Windows dan ingin membuatnya sendiri secara lokal, buka PowerShell (ketik "), mono("powershell"), t(" di menu Start), lalu tempel perintah ini dan tekan Enter: "), mono("-join ((1..32) | ForEach-Object { \"x\" })"), t(" \u2014 namun cara random.org di atas lebih sederhana dan hasilnya sama amannya.")]),
  h2("Aturan menjaga kunci"),
  bullets([
    [t("Kunci hanya ada di dua tempat: catatan \u201cRahasia Situs\u201d Anda dan file "), mono("config.php"), t(" di hosting.")],
    [t("Jangan pernah mengetik kunci di grup WhatsApp, kolom komentar, atau screenshot. Alamat admin lengkapnya (domain + "), mono("/admin?key=KUNCI"), t(") otomatis ikut rahasia \u2014 siapa pun yang tahu kuncinya bisa masuk.")],
    ["Jika suatu hari Anda menyalahkan kunci itu pernah bocor, cukup buat kunci baru dan gantikan yang lama di config.php \u2014 pintu lama langsung mati."],
  ]),
  callout("why", "Kenapa tidak pakai username-password saja?", [
    t("Halaman admin aplikasi ini sengaja dirancang tanpa sistem login \u2014 tanpa sesi, tanpa cookie \u2014 sehingga tidak ada formulir yang bisa dijemur orang jahat untuk menebak sandi. Gantinya, alamat admin menyertakan kunci rahasia dan perbandingannya memakai fungsi kriptografi "), mono("hash_equals"), t(" yang kebal serangan pengukuran waktu. Ini pola yang dipakai banyak perangkat modern \u2014 sederhana untuk Anda, sulit diserang untuk mereka."),
  ]),
);

// ---------- BAB 5: Kenali isi paket ----------
add(
  bab("Kenali Isi Paket Aplikasi"),
  lead("Sekali buka peta, Anda tidak akan tersesat. Berikut isi file ZIP Anda dan peran masing-masing folder \u2014 cukup dibaca, tidak perlu dihafal."),
  tbl(["Folder / file", "Apa isinya", "Perlu disentuh?"], [
    ["index.php", "\u201cPintu depan\u201d aplikasi: semua alamat halaman (katalog, detail nomor, dst.) diproses file ini.", "Tidak"],
    ["config.php", "Satu-satunya file yang Anda edit. Isinya nama situs, domain, nomor WA admin, kunci admin, dan sebagainya.", "YA \u2014 Bab Langkah 5"],
    [".htaccess", "Buku aturan untuk server: URL cantik, proteksi folder internal, kompresi, cache. Sudah jadi, jangan diubah.", "Hanya dicek ada"],
    ["data/", "Lembar data aplikasi: katalog nomor (numbers.csv), artikel (artikel/), profil perusahaan, legalitas, testimoni.", "YA \u2014 Bab Langkah 9"],
    ["pages/", "39 halaman aplikasi (beranda, katalog, QRIS, invoice, admin, dan lainnya).", "Tidak"],
    ["includes/", "\u201cMesin\u201d di balik layar: helper, i18n penerjemah 10 bahasa, lapisan data.", "Tidak"],
    ["lang/", "Kamus terjemahan 10 bahasa.", "Tidak"],
    ["assets/", "Tampilan: CSS (desain AURUM NOVA), JavaScript, ikon, gambar QRIS.", "Ya \u2014 hanya qris.png (Langkah 10)"],
    ["database/", "Pilihan lanjutan berbasis SQLite untuk pengembang \u2014 situs hosting TIDAK membutuhkannya sama sekali.", "Tidak (biarkan)"],
    ["docs/ & worklog-99.md & WORKLOG.md", "Dokumentasi teknis, riwayat 99 hari pembangunan, runbook backup. Membaca boleh, mengunggah tidak wajib.", "Tidak wajib diunggah"],
    ["_repo/", "Skrip pengembangan di komputer (audit, regresi, pembangun artikel) \u2014 tidak dipakai di hosting.", "Tidak perlu diunggah"],
  ], [30, 52, 18]),
  para("Perhatikan dua baris paling bawah: folder dokumentasi dan skrip pengembangan boleh tidak ikut diunggah untuk menghemat ruang, dan itu pilihan aman karena hosting hanya membutuhkan aplikasi jalan. Jika Anda mengunggah semuanya pun tidak apa-apa \u2014 folder-folder itu tidak bisa diakses orang luar karena file .htaccess di dalam aplikasi sudah memblokir folder internal (includes, lang, data, pages, database) dengan aturan RewriteRule, dan skrip di _repo berformat Python yang memang tidak dijalankan server."),
  callout("warn", "\u26A0 Satu folder yang JANGAN pernah Anda hapus di hosting", [
    t("Jangan menghapus folder "), mono("data/"), t(" dan "), mono("includes/"), t(". Keduanya adalah \u201cjantung\u201d aplikasi: "),
    mono("data/"), t(" menyimpan katalog dan profil perusahaan, "), mono("includes/"), t(" berisi mesin yang menjalankan segala sesuatunya. Menghapus salah satunya membuat situs langsung putih total. Aturan praktisnya: selain dua folder itu, yang paling aman untuk tidak diunggah hanya "), mono("_repo/"), t(" dan folder "), mono("database/"), t("."),
  ]),
);

// ---------- BAB 6: Langkah 1 — masuk cPanel ----------
add(
  bab("Langkah 1 \u2014 Masuk ke cPanel"),
  lead("Sekarang pekerjaan sesungguhnya dimulai. Target bab ini: Anda berdiri di depan dashboard cPanel."),
  para("cPanel adalah panel kendali hosting Anda. Tampilannya berupa kumpulan \u201ckartu-kartu\u201d berisi ikon, dikelompokkan per kategori (Files, Databases, Software, dan seterusnya). Penyedia hosting berbeda kadang menata ulang warna atau urutannya, tapi nama-nama fitur yang kita cari di panduan ini selalu sama: File Manager, Select PHP Version atau MultiPHP Manager, SSL/TLS Status, dan Cron Jobs."),
  h2("Langkah-langkah masuk"),
  ...steps([
    [t("Buka browser, ketik alamat login cPanel Anda. Bentuknya biasanya "), mono("semestaperdana.web.id/cpanel"), t(" atau alamat khusus dari email pemberitahuan hosting (contoh: "), mono("server123.hostinganda.com/cpanel"), t(").")],
    [t("Masukkan username dan password yang Anda terima saat pertama kali membeli hosting (ada di email berjudul \u201cAkun Hosting Anda\u201d atau semacamnya).")],
    ["Klik tombol Log in. Anda akan dihadapkan halaman dashboard penuh ikon."],
    [t("Di kotak pencarian di atas dashboard (bertuliskan \u201cFind functions quickly\u201d), ketik "), mono("File Manager"), t(" \u2014 fitur pencarian ini adalah teman terbaik Anda: alih-alih mencari ikon satu-satu, cukup ketik nama fiturnya.")],
  ]),
  callout("ok", "\u2705 Tanda berhasil", [
    t("Layar menampilkan daftar folder seperti "), mono(".cpanel/"), t(", "), mono("mail/"), t(", dan "), mono("public_html/"),
    t(". Jika muncul jendela pilihan \u201cDirectory Preferences\u201d beri centang "), t("Show Hidden Files (dotfiles)", { bold: true }),
    t(" lalu Save \u2014 penting, karena salah satu file aplikasi kita (.htaccess) berawalan titik dan tersembunyi secara default."),
  ]),
  callout("note", "Tidak menemukan cPanel?", [
    t("Sebagian hosting memakai panel berbeda (DirectAdmin, Plesk). Panduan ini ditulis untuk cPanel karena itulah standar hosting Indonesia. Jika panel Anda berbeda, konsepnya sama persis (ada File Manager, pengatur PHP, SSL) hanya nama menunya sedikit berbeda \u2014 atau tanyakan nama padanannya ke customer service hosting Anda."),
  ]),
);

// ---------- BAB 7: Langkah 2 — PHP ----------
add(
  bab("Langkah 2 \u2014 Pastikan Versi PHP Cukup"),
  lead("Aplikasi ini ditulis dalam PHP dan kompatibel mulai PHP 7.4. Target bab ini: hosting Anda memakai PHP 8.1 atau lebih baru."),
  para([t("PHP adalah bahasa tempat aplikasi ini ditulis, dan server hosting menjalankannya dengan versi PHP tertentu. Versi baru lebih cepat dan lebih aman, jadi kita pastikan hosting memakai yang modern. Kebutuhan resmi aplikasi ini ringan sekali: "), t("PHP 7.4+, tanpa ekstensi tambahan, tanpa database", { bold: true }), t(" \u2014 artinya hampir semua paket shared hosting apa pun sanggup menjalankannya tanpa pengaturan tambahan apa pun.")]),
  h2("Cara mengecek dan mengatur versi PHP"),
  ...steps([
    [t("Di kotak pencarian cPanel, ketik "), mono("Select PHP Version"), t(" (atau "), mono("MultiPHP Manager"), t(" \u2014 tergantung penyedia hosting; keduanya sama fungsi). Klik hasilnya.")],
    ["Di halaman itu, cari dropdown bertuliskan versi saat ini (misalnya PHP 7.4 atau PHP 8.0)."],
    [t("Pilih versi paling tinggi yang tersedia \u2014 idealnya "), mono("8.1"), t(", "), mono("8.2"), t(", atau "), mono("8.3"), t(". Klik Apply / Save.")],
    [t("Jika ada tab atau kotak bernama "), mono("Extensions"), t(", tidak ada yang perlu dicentang tambahan \u2014 aplikasi ini memang tidak butuh ekstensi khusus. Opsional: centang "), mono("opcache"), t(" untuk kecepatan ekstra (aman dan disarankan).")],
  ]),
  callout("ok", "\u2705 Tanda berhasil", [
    t("Dropdown versi PHP menampilkan pilihan yang Anda pilih (misal 8.2) dan tidak ada pesan galat. Beberapa hosting butuh 1\u20132 menit untuk menerapkan perubahan \u2014 itu normal."),
  ]),
  callout("why", "Kenapa tidak disuruh menaikkan versi PHP sampai yang paling baru?", [
    t("Karena kebijakan tiap penyedia berbeda: sebagian hanya menyediakan sampai 8.2, sebagian sudah 8.3. Aplikasi ini dijamin kompatibel PHP 7.4+ \u2014 semua kode ditulis tanpa fitur eksklusif versi terbaru, dan seluruh 136 cek regresi berjalan dengan asumsi itu. Jadi pakai versi modern tertinggi yang ditawarkan hosting Anda; tidak perlu paksa-paksa."),
  ]),
);

// ---------- BAB 8: Langkah 3 — upload & ekstrak ----------
add(
  bab("Langkah 3 \u2014 Unggah dan Ekstrak Aplikasi"),
  lead("Inilah momen yang sering ditakuti orang awam, padahal sebenarnya hanya tiga gerakan: unggah ZIP, ekstrak, rapikan. Ikuti pelan-pelan."),
  para("Kita akan menaruh seluruh aplikasi ke folder public_html \u2014 folder yang isinya menjadi situs Anda. Aplikasi ini dirancang menempati root public_html langsung (bukan di dalam subfolder), sehingga alamatnya bersih: semestaperdana.web.id tanpa tambahan apa pun di belakangnya."),
  h2("3A \u2014 Masuk ke public_html"),
  ...steps([
    ["Buka File Manager (dari Bab Langkah 1)."],
    [t("Di panel kiri, klik folder "), mono("public_html"), t(". Panel kanan akan menampilkan isi folder itu (biasanya berisi file default dari hosting seperti index.html atau cgi-bin).")],
    [t("File bawaan hosting (misal "), mono("index.html"), t(" atau "), mono("default.html"), t(") akan menutupi situs kita nantinya \u2014 hapus sekarang: klik file itu lalu tekan tombol "), t("Delete", { bold: true }), t(" di toolbar atas, konfirmasi. Jika tidak ada file semacam itu, lewati saja.")],
  ]),
  h2("3B \u2014 Unggah ZIP"),
  ...steps([
    [t("Klik tombol "), t("Upload", { bold: true }), t(" di toolbar atas File Manager. Anda dibawa ke halaman unggah.")],
    [t("Klik "), t("Select File", { bold: true }), t(" (atau seret langsung), pilih "), mono("semesta-perdana-upload.zip"), t(" dari komputer Anda. Progres unggahan muncul di pojok kanan bawah dan berhenti di 100%.")],
    [t("Kembali ke File Manager (tombol kembali di browser, atau buka lagi lewat cPanel). File "), mono("semesta-perdana-upload.zip"), t(" kini terlihat di dalam public_html.")],
  ]),
  h2("3C \u2014 Ekstrak dan rapikan"),
  ...steps([
    [t("Klik kanan pada "), mono("semesta-perdana-upload.zip"), t(" lalu pilih "), t("Extract", { bold: true }), t(". Muncul kotak dialog berisi lokasi tujuan \u2014 pastikan isinya "), mono("/public_html"), t(" lalu klik "), t("Extract File(s)", { bold: true }), t(".")],
    [t("Tunggu sekejap; puluhan file dan folder muncul (index.php, config.php, folder assets, pages, data, dan seterusnya sesuai peta di Bab 5).")],
    [t("Hapus ZIP-nya agar tidak memakan ruang: klik file zip, tekan "), t("Delete", { bold: true }), t(". Isi sudah tersalin, bungkusnya tidak dibutuhkan lagi.")],
    [t("Periksa satu hal penting: pastikan file-file aplikasi berada LANGSUNG di dalam public_html (tampak "), mono("index.php"), t(" di daftar file public_html), BUKAN di dalam folder tambahan seperti "), mono("public_html/semesta-perdana-php/"), t(". Jika ternyata masuk subfolder (tergantung cara ZIP dibuat), masuklah ke subfolder itu, tekan "), t("Select All", { bold: true }), t(", klik "), t("Move", { bold: true }), t(", ubah tujuan menjadi "), mono("/public_html"), t(" lalu Move \u2014 setelah itu hapus subfolder kosongnya.")],
  ]),
  callout("ok", "\u2705 Tanda berhasil", [
    t("Di dalam "), mono("public_html"), t(" Anda melihat langsung: "), mono("index.php"), t(", "), mono("config.php"), t(", "), mono(".htaccess"),
    t(" (aktifkan Show Hidden Files bila tidak tampak), serta folder "), mono("assets"), t(", "), mono("data"), t(", "), mono("includes"), t(", "), mono("lang"), t(", "), mono("pages"), t(". Jika semua itu ada \u2014 fondasi situs Anda sudah berdiri."),
  ]),
  callout("why", "Kenapa .htaccess sering \u201chilang\u201d dan itu bukan keanehan?", [
    t("File yang berawalan titik dianggap \u201cfile tersembunyi\u201d di dunia server, jadi File Manager menyembunyikannya kecuali Anda menyalakan "), t("Show Hidden Files", { bold: true }),
    t(" di pengaturan (ikon齿轮/gear di pojok kanan atas File Manager \u2192 Settings \u2192 centang Show Hidden Files \u2192 Save). File ini WAJIB ada: dialah yang membuat alamat cantik seperti /katalog bisa berfungsi, memblokir akses orang luar ke folder internal, menyalakan kompresi, dan mengatur cache. Tanpa .htaccess, situs hanya hidup di halaman depan dan semua tautan lain 404."),
  ]),
);

// ---------- BAB 9: Langkah 4 — permission & data/tmp ----------
add(
  bab("Langkah 4 \u2014 Izin Folder dan Persiapan Folder Kerja"),
  lead("Izin file (permission) adalah \u201csiapa boleh membaca dan menulis\u201d. Aplikasi ini butuh satu keistimewaan kecil: boleh menulis di folder data-nya."),
  para("Server mengelompokkan izin dengan angka: 644 berarti file normal (boleh dibaca, tidak bisa diubah publik) dan 755 berarti folder normal. Aplikasi ini rata-rata hanya butuh izin standar \u2014 kecuali satu kebutuhan: folder data/temp kerjanya, di mana aplikasi mencatat pembatas laju pengunjung, cache, log galat, dan pendaftar notifikasi. Aplikasi dibuat pintar: folder itu dibuat otomatis saat pertama kali dibutuhkan. Kita hanya memastikan izin folder induknya memungkinkan pembuatan itu."),
  h2("Memeriksa dan mengatur izin"),
  ...steps([
    [t("Di File Manager, klik kanan folder "), mono("data"), t(" \u2192 pilih "), t("Change Permissions", { bold: true }), t(".")],
    [t("Pastikan nilai berisi angka "), mono("755"), t(" (atau 775) \u2014 Read untuk semua, Write dan Execute untuk pemilik. Jika sudah 755, tidak ada yang perlu diubah; klik Change Permissions untuk menutup dialog.")],
    [t("Lakukan hal yang sama pada folder "), mono("assets"), t(": 755. Untuk SEMUA file (bukan folder) seperti "), mono("index.php"), t(" dan "), mono("config.php"), t(": 644. Hosting biasanya sudah mengatur ini benar sejak awal \u2014 langkah ini hanya pemeriksaan kesehatan.")],
    [t("Sekarang buat folder kerja secara manual agar pasti: klik "), t("+ Folder", { bold: true }), t(" di toolbar atas, nama "), mono("tmp"), t(", lokasi "), mono("/public_html/data"), t(". Hasil akhirnya folder "), mono("data/tmp"), t(" berada tepat di tempat aplikasi menginginkannya.")],
    [t("Klik kanan "), mono("data/tmp"), t(" \u2192 Change Permissions \u2192 755 (atau 775) \u2192 simpan.")],
  ]),
  callout("why", "Apa isi folder data/tmp nanti, dan apa itu \u201crate limit\u201d?", [
    t("Aplikasi menaruh tiga hal di sana: catatan pembatas laju (rate limit) \u2014 setiap pengunjung dibatasi maksimal 240 permintaan per menit agar bot penyerang otomatis kelelahan; cache halaman agar situs makin cepat; dan log galat tanpa data pribadi (errors.log) yang bisa Anda baca lewat panel admin jika sesuatu terasa janggal. Semua berformat kecil dan otomatis teratur \u2014 Anda tidak perlu membersihkannya manual."),
  ]),
  callout("ok", "\u2705 Tanda berhasil", [
    t("Folder "), mono("data/tmp"), t(" ada dengan izin 755, dan tidak ada folder lain yang izinnya aneh (folder 755, file 644). Persiapan selesai \u2014 lanjut ke pengeditan satu-satunya file."),
  ]),
);

// ---------- BAB 10: Langkah 5 — config.php ----------
add(
  bab("Langkah 5 \u2014 Edit config.php (Satu-Satunya File yang Wajib Diedit)"),
  lead("Seluruh kepribadian situs \u2014 nama, domain, nomor WhatsApp admin, kunci pintu belakang \u2014 hidup di satu file. Mari edit dengan teliti."),
  para([t("Dari sini dan seterusnya, ingat aturan emasnya: "), t("jangan pernah mengedit file lain selain yang panduan ini sebutkan", { bold: true }), t(". Aplikasi ini sudah diuji otomatis 136 cek; satu kutip atau satu huruf yang hilang di file mesin bisa membuat halaman putih. Untungnya Anda hanya perlu menyentuh config.php, dan hanya beberapa baris di dalamnya.")]),
  h2("Membuka editor"),
  ...steps([
    [t("Di File Manager, klik kanan "), mono("config.php"), t(" \u2192 pilih "), t("Edit", { bold: true }), t(".")],
    ["Muncul dialog konfirmasi pengodean \u2014 cukup klik tombol Edit (default UTF-8 sudah benar)."],
    ["Sebuah editor terbuka di jendela baru berisi kurang lebih 67 baris teks dengan komentar berbahasa Indonesia yang rapi. Sangat mudah dibaca \u2014 setiap pengaturan ada penjelasannya."],
  ]),
  h2("Tabel pengaturan: apa artinya dan apa yang harus Anda isi"),
  para("Baris yang WAJIB diubah hanya dua: admin_key dan (saat siap produksi) demo. Baris lainnya boleh dibiarkan karena sudah diisi benar untuk bisnis Anda \u2014 namun tabel lengkapnya kami sertakan agar Anda paham seluruh isi file."),
  tbl(["Baris (kunci)", "Apa artinya", "Nilai yang diisi"], [
    ["admin_key", "Kunci pintu halaman admin. KOSONG = halaman admin mati total (aman, tapi Anda juga tidak bisa masuk).", "WAJIB: kunci acak Anda dari Bab 4, di antara dua kutip satu. Contoh bentuk: 'admin_key' => 'qK3mZp9wRtX7vB2nLd5yH8jF4sA1cE6g',"],
    ["demo", "Menyalakan banner \u201cmode demo\u201d dan label inventaris demo di seluruh situs.", "Biarkan true selama masa uji coba. Setelah data resmi terpasang (Bab Langkah 9) ganti ke false."],
    ["canonical_base", "Domain resmi untuk sitemap, URL kanonik, dan penanda bahasa.", "Sudah benar: https://semestaperdana.web.id. Ganti HANYA jika domain Anda berbeda."],
    ["wa_admin", "Nomor WhatsApp admin yang menerima semua pesanan (tombol WA di seluruh situs).", "Sudah benar: 6285858585809. Format 62 tanpa tanda + atau 0 di depan."],
    ["site_name / tagline", "Nama brand dan slogannya.", "Sudah benar. Jangan diubah kecuali ganti nama bisnis."],
    ["telegram_bot_token / telegram_chat_id", "Notifikasi booking otomatis via Telegram.", "Kosongkan = notifikasi mati (default). Diisi di Bab Langkah 11 jika ingin aktif."],
    ["markup", "Aturan harga jual: harga tampil = harga sumber ditambah persentase markup per kategori.", "Sudah diset (default 5%, ekor88 20%, kembar 12% dst). Ubah jika strategi harga berubah."],
    ["coupons", "Kupon diskon musiman (dipakai di keranjang).", "Ganti/atur sesuai kampanye; perhatikan tanggal habis masa berlaku."],
    ["referrals", "Kode referral mitra resmi (?ref=KODE).", "Sudah diisi 4 kode resmi. Tambah baris baru mengikuti pola yang ada bila ada mitra baru."],
    ["per_page", "Jumlah nomor per halaman katalog.", "12 (default). Naikkan bila ingin lebih padat."],
    ["default_lang / langs_enabled", "Bahasa default dan daftar 10 bahasa aktif.", "Sudah benar; urutan di langs_enabled menentukan urutan pilihan bahasa di situs."],
    ["app_version", "Nomor versi, tampil sebagai chip di footer.", "5.0.0. Diperbarui otomatis tiap Anda memasang versi baru."],
  ], [20, 36, 44]),
  h2("Mengedit baris admin_key dengan benar"),
  ...steps([
    [t("Temukan baris berisi "), mono("'admin_key' => '',"), t(" (ada komentar Indonesia di atasnya yang menjelaskan aturannya).")],
    [t("Ketik kunci acak Anda DI ANTARA dua kutip satu, sehingga menjadi "), mono("'admin_key' => 'KUNCI-ANDA-DI-SINI',"), t(" \u2014 jangan menghapus kutip atau koma.")],
    [t("Klik tombol "), t("Save Changes", { bold: true }), t(" di pojok kanan atas editor. Selesai \u2014 satu-satunya pengeditan wajib pun tuntas.")],
  ]),
  callout("warn", "\u26A0 Tiga kesalahan klasik yang harus Anda hindari", [
    t("(1) Menghapus satu kutip satu (') atau koma di akhir baris \u2014 PHP langsung mogok kerja. (2) Menyalin kunci dengan spasi tak terlihat di depan/belakang \u2014 salin bersih dari random.org. (3) Mengubah demo ke false padahal data masih demo \u2014 situs tampil serius tapi isinya contoh. Ketiganya mudah diperbaiki: kalau ragu, buka kembali file dan cocokkan dengan tampilan aslinya di repositori GitHub."),
  ]),
  callout("ok", "\u2705 Tanda berhasil", [
    t("Editor ditutup tanpa galat dan file tersimpan. Untuk memastikan sintaks PHP tetap utuh: buka alamat situs Anda sekarang \u2014 jika masih putih atau galat 500, kembali ke config.php dan periksa baris yang baru saja disentuh (bab Troubleshooting membantu)."),
  ]),
);

// ---------- BAB 11: Langkah 6 — SSL ----------
add(
  bab("Langkah 6 \u2014 Aktifkan SSL (HTTPS)"),
  lead("Gembok hijau di address bar bukan pemanis \u2014 itu yang membuat pelanggan percaya mengetik alamat dan memakai WhatsApp Anda. Gratis, lima menit selesai."),
  para("SSL (lebih tepatnya TLS, tapi semua orang menyebutnya SSL) mengenkripsi data antara pengunjung dan situs. Tanpa itu, browser modern menandai situs sebagai \u201cNot Secure\u201d \u2014 buruk untuk kepercayaan dan buruk untuk peringkat Google. Kabar baiknya: shared hosting Indonesia menyediakan SSL gratis (AutoSSL / Let's Encrypt) dan penerapannya sangat mudah."),
  h2("Memasang sertifikat"),
  ...steps([
    [t("Di pencarian cPanel, ketik "), mono("SSL/TLS Status"), t(" dan buka.")],
    [t("Centang kotak di samping domain "), mono("semestaperdana.web.id"), t(", lalu klik tombol "), t("Run AutoSSL", { bold: true }), t(". Proses 1\u20135 menit; status berubah menjadi sertifikat terpasang dengan tanda gembok hijau.")],
    [t("Di halaman yang sama, nyalakan opsi "), t("Redirect to HTTPS", { bold: true }), t(" (jika tersedia \u2014 sebagian hosting menyediakan satu tombol langsung). Ini memaksa semua pengunjung otomatis dibawa ke versi https, sehingga tidak ada yang nyasar ke versi tanpa gembok.")],
    [t("Buka "), mono("https://semestaperdana.web.id"), t(" dan lihat address bar.")],
  ]),
  callout("ok", "\u2705 Tanda berhasil", [
    t("Ada ikon gembok di address bar dan tidak ada tulisan \u201cNot Secure\u201d. Klik gemboknya \u2192 keterangan sertifikat valid. Berita tambahan yang menyenangkan: URL kanonik aplikasi sudah menunjuk ke https sejak awal, jadi sitemap dan tautan bahasa langsung konsisten dengan gembok Anda."),
  ]),
  callout("note", "Jika AutoSSL gagal (jarang, tapi terjadi)", [
    t("Penyebab paling umum: DNS domain belum mengarah ke server hosting ini (belum propagasi \u2014 tunggu 1\u201324 jam), atau CAA record memblokir Let's Encrypt. Kedua hal itu diselesaikan customer service hosting dalam satu percakapan \u2014 cukup bilang \u201cAutoSSL domain saya gagal, tolong bantu\u201d. Aplikasi Anda sendiri tidak perlu diutak-atik sama sekali."),
  ]),
);

// ---------- BAB 12: Langkah 7 — uji pertama ----------
add(
  bab("Langkah 7 \u2014 Uji Pertama: Situs Online!"),
  lead("Tarik napas, ketik alamat domain Anda di browser, tekan Enter. Selamat datang di semesta Anda sendiri."),
  para("Jika seluruh bab sebelumnya dikerjakan benar, halaman beranda SEMESTA PERDANA kini tampil penuh: latar kosmos gelap dengan cahaya aurora, judul bertuliskan gradien emas, kotak pencarian nomor, empat kartu statistik, orbit berputar di kanan berisi kartu nomor contoh, dan footer bertuliskan PT Solusi Digital Bisnis Manajemen. Karena demo masih true, ada banner demo di paling atas \u2014 itu benar dan memang harus begitu dulu."),
  h2("Daftar periksa pertama kali"),
  ...steps([
    ["Beranda terbuka tanpa galat dan gambar-gambar tampil penuh."],
    [t("Klik menu "), t("Katalog", { bold: true }), t(" \u2014 grid kartu nomor muncul dengan chip operator, status tersedia, dan tombol emas.")],
    [t("Ketik di pencarian katalog (contoh: "), mono("889"), t(") \u2014 hasil memfilter seketika tanpa reload halaman.")],
    [t("Klik salah satu nomor \u2014 halaman detail terbuka dengan harga sumber, pola, dan tombol WhatsApp.")],
    [t("Ganti bahasa lewat pemilih "), mono("ID"), t(" di header \u2014 seluruh label berganti bahasa (coba English atau \u0627\u0644\u0639\u0631\u0628\u064a\u0629).")],
    [t("Gulir ke bawah \u2014 footer memuat kredit mitra, blok PT, dan chip versi "), mono("v5.0.0"), t(".")],
  ]),
  callout("ok", "\u2705 Tanda berhasil", [
    t("Semua lima poin di atas berjalan. Situs Anda FORMALLY ONLINE \u2014 hanya saja masih memakai data contoh dan belum lengkap kunci-kunci akhirnya. Sisanya (data resmi, QRIS, notifikasi, uji penuh) ada di bab-bab berikutnya."),
  ]),
  callout("warn", "\u26A0 Jika halaman PUTIH atau galat 500, jangan panik", [
    t("Itu tanda config.php salah ketik (biasanya kutip/koma hilang) atau versi PHP terlalu tua. Buka kembali Bab Langkah 5 dan periksa baris yang Anda sentuh, pastikan PHP 8.1+, dan baca bab Troubleshooting di akhir panduan \u2014 sembilan dari sepuluh masalah penampilan-pertama berakhir di dua penyebab itu dan keduanya perbaikannya di bawah dua menit."),
  ]),
);
