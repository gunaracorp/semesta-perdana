// ================= BAB 13–19 =================

// ---------- BAB 13: Langkah 8 — admin ----------
add(
  bab("Langkah 8 \u2014 Panel Admin Tersembunyi Anda"),
  lead("Di balik alamat yang hanya Anda ketahui, ada ruang kendali: statistik, booking, metrik, dan kesehatan situs."),
  para("Halaman admin aplikasi ini tidak terhubung menu mana pun \u2014 memang disengaja agar pengunjung biasa tidak pernah tahu keberadaannya. Anda mengaksesnya dengan mengetik alamat khusus: domain Anda, tambahkan /admin, lalu kunci rahasia Anda sebagai parameter key. Ingat lagi prinsip fail-closed-nya: tanpa kunci yang cocok, halaman itu menjawab 404 seperti halaman yang tidak pernah ada."),
  h2("Cara masuk dan isi di dalamnya"),
  ...steps([
    [t("Ketik alamat lengkap di browser: "), mono("https://semestaperdana.web.id/admin?key=KUNCI-ANDA"), t(" (ganti bagian setelah "), mono("key="), t(" dengan kunci dari Bab 4 \u2014 tanpa spasi).")],
    [t("Panel admin terbuka. Ada empat kelompok informasi utama: "), t("statistik situs", { bold: true }), t(" (jumlah nomor per status, sumber data), "), t("booking", { bold: true }), t(" (daftar hold 24\u201348 jam yang kedaluwarsa otomatis, plus form pencatatan booking manual), "), t("metrik pengunjung", { bold: true }), t(" (analitik self-host tanpa IP dan tanpa cookie), dan "), t("berita galat", { bold: true }), t(" (10 baris terakhir errors.log \u2014 kalau kosong, sehat).")],
    [t("Simpan alamat lengkap itu di catatan \u201cRahasia Situs\u201d Anda. Bookmark juga di browser pribadi (bukan di komputer kantor yang dipakai banyak orang).")],
  ]),
  callout("warn", "\u26A0 Satu hal yang paling sering menjadi lubang kebocoran", [
    t("JANGAN pernah mengetik alamat admin lengkap di grup WhatsApp, DM, atau kolom komentar \u2014 screenshot pun membawa kunci di address bar. Jika tidak sengaja terbocor, jangan panik: buat kunci baru lewat cara Bab 4, ganti nilai admin_key di config.php, dan alamat lama langsung mati. Kuncinya bisa diganti kapan pun tanpa efek samping."),
  ]),
  callout("why", "Booking otomatis itu bagaimana bekerjanya?", [
    t("Ketika calon pembeli menekan tombol booking di situs, nomor dihold otomatis selama 24\u201348 jam (jika notifikasi Telegram aktif, Anda dikabari seketika). Hold itu kedaluwarsa sendiri tanpa perlu Anda bersih-bersih \u2014 kalau pembayaran tidak jadi, nomor kembali tersedia tanpa satu klik pun dari Anda. Form booking manual di panel admin untuk kasus pembeli datang lewat WhatsApp langsung."),
  ]),
);

// ---------- BAB 14: Langkah 9 — data resmi ----------
add(
  bab("Langkah 9 \u2014 Memasang Data Katalog Resmi (numbers.csv)"),
  lead("Saat ini katalog berisi sekitar 600 nomor contoh. Bab ini menggantinya dengan inventaris resmi Anda \u2014 dan ternyata filenya sesederhana daftar belanja."),
  para("Seluruh katalog situs dibaca dari satu file: data/numbers.csv. CSV adalah format tabel paling sederhana di dunia \u2014 satu baris berarti satu nomor, kolom dipisah koma. Excel dan Google Sheets bisa membukanya, mengeditnya, dan menyimpannya kembali. Tidak ada database, tidak ada import wizard, tidak ada urutan penting lain: ganti file, situs langsung memakai data baru."),
  h2("Format yang diakui aplikasi"),
  tbl(["Kolom", "Isi", "Contoh", "Aturan"], [
    ["id", "Nomor urut unik", "1", "Angka, naik, tidak boleh kembar"],
    ["nomor", "Nomor HP lengkap", "087711181188", "Digit saja \u2014 tanpa spasi, tanpa strip, tanpa +62"],
    ["harga", "Harga sumber (rupiah penuh)", "5001000", "Angka saja, tanpa titik/koma/rp"],
    ["status", "Kondisi nomor", "AVAILABLE", "AVAILABLE / RESERVED / SOLD / UNAVAILABLE / HIDDEN"],
    ["umur_hari", "Umumnya di sumber sejak berapa hari", "2", "Angka; dipakai untuk lencana baru-lama"],
  ], [14, 30, 22, 34]),
  para([t("Baris pertama file harus persis seperti ini: "), mono("id,nomor,harga,status,umur_hari"), t(". Penampilan harga di situs dihitung otomatis dari markup yang ada di config.php, jadi kolom harga adalah harga sumber yang jujur \u2014 prinsip transparansi aplikasi menampilkannya apa adanya di halaman nomor.")]),
  h2("Cara membuat dan mengunggah CSV baru"),
  ...steps([
    [t("Buka Google Sheets (atau Excel). Buat 5 kolom dengan judul persis: "), mono("id, nomor, harga, status, umur_hari"), t(".")],
    ["Isi baris demi baris dengan inventaris resmi Anda. Status nomor yang siap dijual: AVAILABLE."],
    [t("Unduh sebagai CSV: menu File \u2192 Download \u2192 Comma Separated Values (.csv). Di Excel: File \u2192 Save As \u2192 pilih tipe CSV (Comma delimited). Pastikan pemisahnya koma, BUKAN titik-koma \u2014 Excel di komputer Indonesia kadang menyimpan titik-koma; Google Sheets selalu aman.")],
    [t("Di File Manager, masuk ke folder "), mono("data"), t(", klik "), t("Upload", { bold: true }), t(", pilih file CSV Anda. Saat ditanya menimpa (overwrite) file numbers.csv yang lama, jawab ya \u2014 data demo memang digantikan.")],
    [t("Buka katalog di situs dan muat ulang (Ctrl+F5) \u2014 inventaris baru langsung tampil.")],
    [t("Sekarang saatnya mengetik ulang config.php: ubah "), mono("'demo' => true"), t(" menjadi "), mono("'demo' => false"), t(". Banner demo hilang, situs resmi seutuhnya.")],
  ]),
  h2("Data pendukung lainnya (opsional tapi penting)"),
  para("Di folder data juga ada tiga file \u201cprofil bisnis\u201d yang berbentuk PHP sederhana dan bisa diedit lewat File Manager yang sama: company.php (profil PT, struktur, kontak untuk halaman Tentang), legal.php (legalitas, perizinan, ketentuan), dan testimoni.php (ulasan pembeli yang tampil di beranda). Masing-masing sudah diisi data resmi PT Solusi Digital Bisnis Manajemen \u2014 edit hanya jika ada perubahan bisnis. Kumpulan artikel blog ada di data/artikel/ sebagai file JSON per artikel dengan daftarnya di index.json; menambah artikel berarti menyalin pola file JSON yang sudah ada."),
  callout("warn", "\u26A0 Jebakan CSV yang paling sering terjadi", [
    t("(1) Kolom nomor terpotong jadi notasi ilmiah di Excel (tampil "), mono("8.77E+11"), t(") \u2014 hindari dengan format kolom sebagai Teks sebelum menempel data. (2) Ada koma di dalam harga \u2014 jangan, cukup angka polos. (3) Status ditulis huruf kecil \u2014 ikuti persis ejaan besar seperti tabel di atas. Jika setelah unggah katalog kosong, 99% penyebabnya adalah baris pertama tidak persis sama atau pemisahnya titik-koma."),
  ]),
  callout("ok", "\u2705 Tanda berhasil", [
    t("Katalog menampilkan nomor resmi Anda, banner demo hilang, dan chip footer tetap v5.0.0. Simpan salinan CSV terakhir Anda di komputer \u2014 itu bagian penting dari rutinitas backup di Bab 20."),
  ]),
);

// ---------- BAB 15: Langkah 10 — QRIS ----------
add(
  bab("Langkah 10 \u2014 Ganti Gambar QRIS dengan Merchant Asli"),
  lead("Halaman /qris saat ini menampilkan gambar pengganti yang jujur tertulis \u201cplaceholder\u201d. Satu langkah menggantinya dengan QR merchant resmi Anda."),
  para("Aplikasi sudah menyiapkan tempatnya: file assets/img/qris.png, berukuran persegi 320\u00d7320 piksel, ditampilkan di halaman cara bayar QRIS dan halaman invoice. Yang Anda butuhkan adalah gambar QR dari merchant QRIS resmi atas nama PT \u2014 didapat saat Anda mendaftar merchant QRIS lewat bank atau penyedia pembayaran (dalam bentuk PDF/gambar; ambil bagian QR-nya saja, simpan sebagai PNG persegi)."),
  ...steps([
    [t("Siapkan gambar QR merchant Anda dalam format PNG persegi (idealnya 320\u00d7320 sampai 600\u00d7600 piksel, nama file persis "), mono("qris.png"), t(").")],
    [t("Di File Manager, masuk ke "), mono("assets/img"), t(", klik "), t("Upload", { bold: true }), t(", pilih qris.png Anda, dan pilih overwrite/timpa file lama.")],
    [t("Buka halaman "), mono("https://semestaperdana.web.id/qris"), t(" dan muat ulang paksa (Ctrl+F5) \u2014 QR merchant Anda kini tampil dengan bingkai kaca yang elegan.")],
    [t("Uji coba ujung-ke-ujung: pilih satu nomor tersedia \u2192 tombol beli \u2192 buka halaman invoice di halaman pembayaran, lalu Ctrl+P dari browser \u2014 invoice siap-PDF dengan QR Anda memuncul dengan benar.")],
  ]),
  callout("why", "Kenapa QRIS resmi ditandai sebagai syarat go-live?", [
    t("Daftar rilis sempurna aplikasi mencantumkan dengan jujur bahwa QRIS merchant asli adalah prasyarat hosting yang harus dipenuhi pemilik \u2014 karena QR adalah instrumen penerimaan uang, dan QR yang salah alamat berarti uang pelanggan masuk ke tempat yang keliru. Cek dua kali: scan QR baru Anda sendiri dengan aplikasi bank, pastikan nama yang muncul adalah PT Solusi Digital Bisnis Manajemen sebelum situs dibuka untuk publik."),
  ]),
);

// ---------- BAB 16: Langkah 11 — Telegram ----------
add(
  bab("Langkah 11 \u2014 Notifikasi Telegram (Opsional tapi Sangat Berdaya)"),
  lead("Setiap kali ada calon pembeli booking nomor, HP Anda berdenging dalam 3 detik. Fitur ini gratis, hanya butuh satu bot kecil."),
  para("Aplikasi mendukung dua arah Telegram: (1) notifikasi ke Anda sebagai admin setiap ada booking di situs, dan (2) langganan pelanggan \u2014 mereka memasang kata kunci (maksimal 3, misal \u201cekor88\u201d) di halaman langganan, dan saat stok baru yang cocok masuk, bot mengabari mereka. Pendaftaran pelanggan tersimpan aman di file internal tanpa nama dan tanpa IP \u2014 hanya chat_id dan kata kunci, selaras dengan prinsip privasi aplikasi."),
  h2("Membuat bot dan mengambil dua kredensial"),
  ...steps([
    [t("Di Telegram, cari dan buka chat dengan "), mono("@BotFather"), t(" (akun resmi dengan tanda centang).")],
    [t("Kirim pesan "), mono("/newbot"), t(", ikuti petunjuknya: beri nama bot (misal \u201cSemesta Perdana Admin\u201d) dan username diakhiri \u201cbot\u201d (misal "), mono("semestaperdana_admin_bot"), t(").")],
    [t("BotFather membalas dengan TOKEN panjang (bentuknya seperti "), mono("123456789:AAE3x..."), t("). Salin itu ke catatan \u201cRahasia Situs\u201d \u2014 ini telegram_bot_token.")],
    [t("Sekarang dapatkan chat id Anda: cari dan buka chat "), mono("@userinfobot"), t(", tekan Start \u2014 ia langsung membalas angka Id Anda (misal "), mono("987654321"), t("). Angka itu adalah telegram_chat_id Anda.")],
    [t("PENTING: buka chat bot Anda yang baru dibuat dan tekan tombol "), t("Start", { bold: true }), t(" sekali \u2014 tanpa ini bot tidak diizinkan mengirimi Anda pesan.")],
    [t("Buka config.php di File Manager, isi kedua barisnya: "), mono("'telegram_bot_token' => 'TOKEN-ANDA',"), t(" dan "), mono("'telegram_chat_id' => '987654321',"), t(" lalu Save.")],
    ["Uji: buat satu booking dari situs (atau minta teman) \u2014 bot Anda seharusnya mengirim pesan booking dalam hitungan detik."],
  ]),
  callout("note", "Bagian pelanggan (broadcast kata kunci) berjalan dari sisi pengembang", [
    t("Notifikasi booking-ke-admin berjalan otomatis di hosting. Fitur broadcast \u201cnomor baru cocok kata kunci pelanggan\u201d dijalankan dengan skrip pembangun di sisi pengembangan (repositori GitHub) setiap dataset diperbarui \u2014 token yang sama dipakai. Untuk harian Anda, bagian otomatis yang pertama sudah cukup membuat Anda selalu tahu siapa saja yang baru memesan."),
  ]),
);

// ---------- BAB 17: Langkah 12 — PWA ----------
add(
  bab("Langkah 12 \u2014 Uji PWA di HP dan Mode Offline"),
  lead("Situs Anda bukan sekadar situs: ia bisa \u201cdipasang\u201d di layar utama HP pelanggan dengan ikon sendiri, seperti aplikasi sungguhan."),
  para("Teknologi ini disebut PWA (Progressive Web App) dan sudah dipasang lengkap dalam aplikasi: ikon 192 dan 512 piksel, manifest, dan service worker yang menyimpan aset di perangkat pelanggan. Service worker-nya pintar \u2014 versi cache-nya terikat pada nomor versi aplikasi, sehingga setiap kali Anda memasang versi baru, cache pelanggan otomatis ikut terbarui tanpa Anda perlu mengingatkan siapa pun."),
  h2("Cara menguji di HP Android (dan iPhone)"),
  ...steps([
    ["Buka situs Anda di Chrome HP (Android) atau Safari (iPhone)."],
    [t("Android: menu titik tiga di Chrome \u2192 "), t("Add to Home screen", { bold: true }), t(" (atau banner \u201cTambahkan ke layar utama\u201d). iPhone: tombol Share \u2192 "), t("Add to Home Screen", { bold: true }), t(".")],
    ["Konfirmasi \u2014 ikon aplikasi SEMESTA PERDANA muncul di layar utama; buka dari sana: tampil penuh layar tanpa bar alamat, seperti aplikasi native."],
    [t("Uji offline: buka situs dari ikon tadi, aktifkan mode pesawat, lalu buka beberapa halaman yang pernah dikunjungi \u2014 aset tampil dari cache; halaman yang belum ada koneksi menampilkan halaman offline yang rapi, bukan dinosaurus browser.")],
  ]),
  callout("ok", "\u2705 Tanda berhasil", [
    t("Ikon terpasang, tampilan penuh layar berfungsi, dan halaman offline muncul saat koneksi mati. Pelanggan Anda kini membawa situs Anda di kantong \u2014 persis pengalaman aplikasi tanpa biaya toko aplikasi dan tanpa pendaftaran apapun."),
  ]),
);

// ---------- BAB 18: UAT ----------
add(
  bab("Uji Penerimaan Akhir: 24 Pemeriksaan Sebelum Go-Live"),
  lead("Sebelum situs dipublikasikan ke dunia, jalankan daftar periksa ini sekali dari awal ke akhir. Waktunya 15 menit dan nilainya mahal: keyakinan penuh."),
  para("Cara kerjanya sederhana: kerjakan baris demi baris di kolom \u201cCaranya\u201d, lalu bandingkan dengan kolom \u201cTanda berhasil\u201d. Jika semua tanda muncul \u2014 situs siap dibuka untuk publik. Jika satu gagal, bab Troubleshooting (Bab 22) menunggu dengan obatnya. Untuk mempermudah, Anda boleh menandai kolom berkas yang khusus untuk ini."),
  tbl(["No.", "Apa diuji", "Caranya", "Tanda berhasil"], [
    ["1", "Beranda utuh", "Buka domain di browser", "Kosmos gelap + judul emas + statistik + orbit kartu"],
    ["2", "HTTPS", "Lihat address bar", "Ada gembok, tanpa \u201cNot Secure\u201d"],
    ["3", "Banner demo", "Lihat atas situs", "Tampil jika demo=true; hilang setelah false"],
    ["4", "Katalog", "Menu Katalog", "Grid kartu nomor + pagination"],
    ["5", "Pencarian instan", "Ketik 889 di pencarian katalog", "Hasil filter tanpa reload"],
    ["6", "Filter lengkap", "Kombinasi operator + kategori + harga", "Hasil sesuai kombinasi"],
    ["7", "Halaman nomor", "Klik kartu nomor", "Harga sumber + markup + pola + status"],
    ["8", "WhatsApp", "Klik tombol Beli via WA", "WhatsApp terbuka dengan pesan berisi konteks halaman"],
    ["9", "Favorit", "Klik ikon hati di kartu", "Tersimpan lokal, bar favorit muncul"],
    ["10", "Bandingkan", "Tambahkan 2 nomor ke banding", "Tabel perbandingan harga & pola"],
    ["11", "Keranjang + kupon", "Masukkan 2 nomor, isi kupon aktif", "Diskon dihitung dari total"],
    ["12", "Referral", "Buka ?ref=GUGUN", "Ref tercatat, pesan WA membawa \u201cRef: GUGUN\u201d"],
    ["13", "Statistik harga", "Menu Statistik Harga", "Peta panas + rata-rata per operator"],
    ["14", "Trending & lencana", "Menu Trending, Lencana", "Data tampil tanpa galat"],
    ["15", "Artikel", "Menu Artikel \u2192 satu artikel", "Tulisan utuh dengan heading"],
    ["16", "Langganan", "Halaman Langganan, isi kata kunci", "Konfirmasi (atau tersimpan bila token kosong)"],
    ["17", "Kontak & korporat", "Kirim form kontak", "Terkirim/tampil tanpa galat"],
    ["18", "QRIS & invoice", "Halaman /qris; invoice Ctrl+P", "QR merchant Anda; PDF invoice rapi"],
    ["19", "10 bahasa", "Ganti 3 bahasa berbeda", "Semua label berganti konsisten"],
    ["20", "Tema terang/gelap", "Klik ikon matahari/bulan", "Tema berganti, tetap terbaca"],
    ["21", "sitemap & robots", "Buka /sitemap.xml dan /robots.txt", "XML daftar URL; robots berisi aturan"],
    ["22", "Halaman 404", "Buka alamat acak yang tidak ada", "Halaman 404 berbentuk situs, bukan galat mentah"],
    ["23", "PWA & offline", "Pasang di HP, matikan koneksi", "Ikon jalan; halaman offline tampil"],
    ["24", "Admin", "Buka /admin?key=KUNCI", "Panel statistik-booking-metrik-galat; kunci salah = 404"],
  ], [7, 20, 33, 40]),
  callout("ok", "\u2705 Semua 24 tercentang?", [
    t("Selamat \u2014 Anda baru saja menyelesaikan UAT (User Acceptance Test) dengan benar, hal yang biasanya dilewati orang buru-buru. Situs Anda resmi lulus go-live. Catat tanggalnya di WORKLOG.md bila Anda menyimpan tradisi dokumentasi \u2014 aplikasi ini memang dirancang untuk dicatat."),
  ]),
);

// ---------- BAB 19: Keamanan ----------
add(
  bab("Keamanan Pasca Go-Live"),
  lead("Aplikasi ini lahir dengan banyak pertahanan sudah menyala sejak hari pertama. Bab ini memastikan pertahanan yang sisa \u2014 yang hanya bisa Anda berikan \u2014 tidak jadi titik lemahnya."),
  para("Yang sudah terpasang otomatis dan tidak perlu Anda sentuh: header keamanan di setiap halaman (anti-sniffing, anti-framing, referrer policy), pembatas laju 240 permintaan/menit per pengunjung, blokir akses langsung ke folder internal lewat .htaccess, sanitasi masukan di semua formulir, keluaran yang selalu di-escape, kunci admin dibandingkan dengan fungsi tahan-serangan, analitik tanpa IP tanpa cookie, serta CSP yang mengunci sumber skrip dan gaya. Jujur saja \u2014 level ini jarang ada di situs bisnis kecil."),
  h2("Peran Anda: lima kebiasaan aman"),
  ...steps([
    [t("Kunci admin = mata-mata profesional: minimal 24 karakter acak, hanya di catatan Anda, dan selalu ganti bila ada kecurigaan bocor. Alamat /admin?key=... diperlakukan seperti kunci rumah \u2014 tidak pernah dibagikan dalam bentuk apa pun.")],
    [t("Password cPanel dan email hosting Anda dijaga lain tingkat: kuat, unik, tidak dipakai di situs lain. Penyedia hosting menyediakan pengaturan kata sandi di area akunnya.")],
    [t("Jangan mengunggah file PHP tambahan yang berasal dari sumber tidak dikenal ke public_html. Aplikasi ini lengkap \u2014 tidak perlu \u201cpembantu\u201d dari luar.")],
    [t("Periksa panel admin seminggu sekali: bila baris galat (errors.log) mulai berisi pesan berulang, itu sinyal dini yang sebaiknya dikonfirmasi ke penyedia hosting atau pengembang.")],
    [t("Catat setiap perubahan konfigurasi di catatan Anda (tanggal, apa yang diubah). Riwayat yang baik membuat pemulihan dan audit jadi pekerjaan lima menit.")],
  ]),
  callout("why", "Kenapa tidak ada \u201clogin admin\u201d yang diacak-acak orang?", [
    t("Polanya disebut security by obscurity yang diperkuat kriptografi: halaman admin tidak menawarkan formulir login apa pun (tidak ada yang bisa dijemur bot), alamatnya butuh kunci rahasia 24+ karakter acak (bukan ditebak, bukan dicari di kamus), dan perbandingan kunci memakai hash_equals yang kebal teknik pengukuran waktu. Gabungan itu membuat halaman admin jauh lebih keras daripada form username-password biasa \u2014 plus, tanpa cookie dan sesi, tidak ada pintu yang bisa \u201cdipaksa terbuka\u201d."),
  ]),
);
