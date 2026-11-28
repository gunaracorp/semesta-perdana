// ================= BAB 20–22 + LAMPIRAN + PERAKITAN =================

// ---------- BAB 20: Backup & DR ----------
add(
  bab("Backup & Pemulihan Bencana"),
  lead("Backup adalah polis asuransi situs Anda: murah, jarang dipakai, tapi mengubah bencana menjadi insiden kecil."),
  para("Kabar baiknya, kebutuhan backup aplikasi ini ringan: karena tidak ada database, seluruh \u201cnegara bagian\u201d situs Anda berupa file dan folder \u2014 dan cPanel punya alat khusus untuk mengemas semuanya sekali klik. Dokumentasi teknis aplikasi juga menyertakan runbook pemulihan bencana (docs/dr-runbook.md) untuk tingkat yang lebih dalam, tapi untuk harian Anda hanya perlu rutinitas di bawah ini."),
  h2("Rutinitas backup mingguan (10 menit)"),
  ...steps([
    [t("Di pencarian cPanel ketik "), mono("Backup"), t(" dan buka \u2192 klik "), t("Download a Full Account Backup", { bold: true }), t(" \u2192 pilih destination Home Directory \u2192 "), t("Generate Backup", { bold: true }), t(".")],
    ["Tunggu proses selesai (hosting mengirim tanda), lalu klik nama file backup untuk mengunduhnya ke komputer Anda. Simpan dengan pola nama yang memuat tanggal: backup-situssaya-2026-12-01.tar.gz."],
    [t("Simpan SALINAN KEDUA di luar komputer itu \u2014 Google Drive pribadi, atau flashdisk yang disimpan aman. Aturan dua tempat melindungi Anda dari hard disk rusak dan laptop hilang sekaligus.")],
    [t("Kelola kebersihan: simpan maksimal 4 backup terakhir di hosting agar kuota tidak membengkak (hosting biasanya menaruhnya di folder "), mono("/home/akunanda/"), t(", di luar public_html \u2014 biarkan di situ, itu lokasi aman yang tidak bisa diakses publik).")],
    [t("Karena katalog berubah mingguan, salin juga versi terbaru "), mono("data/numbers.csv"), t(" dan file config.php ke folder Drive yang sama \u2014 dua file paling bernilai di seluruh situs.")],
  ]),
  h2("Jika suatu hari sesuatu rusak"),
  ...steps([
    ["Tenang dulu. Situs file-based tidak bisa \u201chancur parsial\u201d seperti database \u2014 file lama menggantikan file baru dan semua kembali."],
    [t("Perbaikan cepat file tunggal: punya salinan config.php atau numbers.csv kemarin? Unggah kembali menimpa file yang salah \u2014 selesai dalam satu menit.")],
    [t("Perbaikan penuh: cPanel \u2192 Backup Wizard \u2192 Restore \u2192 pilih file backup mingguan terakhir \u2192 hosting mengembalikan seluruh akun. Situs kembali persis seperti saat backup dibuat.")],
    [t("Setelah pulih, catat kronologi singkat di catatan Anda: apa yang rusak, apa penyebabnya, berapa lama pulih. Dokumen itu menjadi harta untuk mencegah kejadian kedua.")],
  ]),
  callout("ok", "\u2705 Uji backup sekali saja (sangat disarankan)", [
    t("Backup yang belum pernah diuji adalah mitos. Sekali saja, buat backup penuh lalu ikutkan proses restore di akun hosting yang tenang, dan pastikan situs kembali normal. Anda baru saja membuktikan polisnya benar-benar membayar \u2014 dan tidur lebih nyenyak seumur hidup situs ini."),
  ]),
);

// ---------- BAB 21: Pemeliharaan & upgrade ----------
add(
  bab("Pemeliharaan Mingguan, Bulanan & Upgrade Versi"),
  lead("Situs yang sehat butuh dua puluh menit per minggu dan satu ritual kecil per bulan. Semua yang Anda lakukan ternyata sudah dirancang mudah."),
  h2("Ritme mingguan \u2014 sinkronisasi stok & konten"),
  ...steps([
    [t("Ganti stok: siapkan numbers.csv terbaru dari sumber resmi (sesuai format Bab Langkah 9), unggah menimpa ke "), mono("data/numbers.csv"), t(". Lencana \u201cbaru\u201d, statistik harga, dan pencarian instan otomatis mengikuti \u2014 tidak ada langkah keempat belas yang tersembunyi.")],
    [t("Cek admin harian (1 menit): buka panel admin \u2014 lihat booking berjalan, metrik kunjungan, dan pastikan galat kosong.")],
    [t("Jawab pesanan via WhatsApp secepatnya \u2014 seluruh tombol WA di situs membawa konteks halaman asal, jadi Anda selalu tahu pelanggan datang dari mana.")],
    [t("Catat tanggal sinkron di catatan Anda. Aplikasi juga menampilkan stempel \u201cDiperbarui\u201d di beranda yang mengikuti data \u2014 pelanggan menghargai kejujuran kesegaran ini.")],
  ]),
  h2("Ritme bulanan \u2014 backup penuh + review"),
  para("Jalankan backup penuh (Bab 20) sekali sebulan atau setiap kali sebelum upgrade besar. Manfaatkan untuk meninjau: kupon di config.php masih relevan (ada tanggal habis masa berlaku untuk masing-masing), testimoni perlu ditambah pembeli baru, dan artikel blog cukup tersegar. Empat puluh menit, situs tetap terasa hidup."),
  h2("Memasang versi baru aplikasi dengan aman"),
  para("Suatu hari pengembang (atau Anda sendiri lewat GitHub) merilis versi lebih baru \u2014 misal v5.1.0. Aturan emasnya satu: config.php di hosting adalah milik Anda dan JANGAN pernah ditimpa versi baru, karena di sanalah kunci admin, token Telegram, dan markup harga Anda hidup. Berikut urutan amannya:"),
  ...steps([
    [t("Backup penuh dulu (Bab 20). Ini seatbelt Anda.")],
    [t("Di public_html, buat folder sementara bernama "), mono("upgrade"), t(" \u2014 klik \u201c+ Folder\u201d di toolbar.")],
    [t("Unggah ZIP versi baru ke folder "), mono("upgrade"), t(" itu dan ekstrak di sana \u2014 public_html utama tidak tersentuh dulu.")],
    [t("Salin (Move/Copy) SEMUA isi folder upgrade ke public_html \u2014 memilih semuanya lalu Copy ke /public_html \u2014 KECUALI dua hal: file "), mono("config.php"), t(" dan folder "), mono("data/"), t(" (bagian data Anda lebih sah daripada bawaan paket). Setelah tersalin dan ditimpa, hapus folder upgrade dan ZIP-nya.")],
    [t("Buka situs, muat ulang paksa (Ctrl+F5), dan pastikan chip versi di footer menunjukkan versi baru. Kalau ada halaman yang bersikap aneh, halaman offline/cache pelanggan akan menyusul sendiri dalam satu kunjungan berikutnya karena cache service worker terikat versi aplikasi \u2014 inilah mengapa penomoran versi itu penting.")],
    [t("Perbarui nilai "), mono("app_version"), t(" di config.php sesuai versi yang baru dipasang agar chip footer jujur.")],
  ]),
  callout("warn", "\u26A0 Jangan pernah menimpa config.php lama dengan bawaan paket baru", [
    t("Bawaan paket berisi "), mono("'admin_key' => ''"), t(" (pintu admin mati) dan token kosong. Menimpanya berarti kunci Anda hilang, notifikasi mati, markup kembali ke bawaan \u2014 situs \u201cjalan\u201d tapi ingatan bisnisnya kosong. Selalu salin file baru kecuali config.php dan data/, atau salin dulu config lama ke komputer dan bandingkan manual bila struktur kunci berubah (biasanya changelog versi menjelaskan kunci baru yang perlu diisi)."),
  ]),
);

// ---------- BAB 22: Troubleshooting ----------
add(
  bab("Troubleshooting: Gejala \u2192 Penyebab \u2192 Obat"),
  lead("Empat belas masalah paling mungkin, semua sudah dikenal penyakit dan obatnya. Cari gejalanya di kolom pertama, ikuti obatnya, selesai."),
  tbl(["Gejala", "Penyebab paling mungkin", "Obatnya"], [
    ["Halaman putih kosong", "Kesalahan ketik di config.php (kutip/koma hilang)", "Buka config.php, cocokkan baris yang disentuh dengan Bab Langkah 5; periksa kutip satu dan koma di akhir baris"],
    ["Galat 500 Internal Server Error", "Versi PHP terlalu tua ATAU izin file salah", "Set PHP 8.1+ (Langkah 2); pastikan file 644, folder 755 (Langkah 4)"],
    ["Beranda jalan, tautan lain 404 semua", ".htaccess tidak terunggah ATAU mod_rewrite hosting mati", "Nyalakan Show Hidden Files; unggah ulang .htaccess; jika tetap, minta hosting mengaktifkan mod_rewrite (standar, pasti diizinkan)"],
    ["Tampilan berantakan tanpa gaya (putih polos)", "ZIP diekstrak bersarang (isi masuk subfolder) ATAU cache browser lama", "Periksa struktur (Langkah 3C); muat ulang paksa Ctrl+F5"],
    ["Font/judul terlihat beda dari desain", "Google Fonts terblokir jaringan/jaringan lambat", "Tunggu atau coba jaringan lain; situs tetap berfungsi dengan font cadangan"],
    ["Halaman /admin menjawab 404", "admin_key masih kosong (by design) ATAU kunci salah ketik", "Isi kunci di config.php (Langkah 5); cek alamat: /admin?key=KUNCI tanpa spasi"],
    ["Banner demo masih tampil padahal data resmi", "demo masih true", "Ubah 'demo' => false di config.php"],
    ["Katalog kosong setelah ganti CSV", "Baris pertama tidak persis ATAU pemisah titik-koma ATAU status salah ejaan", "Cocokkan header id,nomor,harga,status,umur_hari; simpan CSV koma; ikuti ejaan AVAILABLE/RESERVED/SOLD/UNAVAILABLE/HIDDEN"],
    ["Nomor tampil notasi ilmiah (8.77E+11)", "Excel mengubah kolom nomor jadi angka", "Format kolom nomor sebagai Teks sebelum menempel; atau pakai Google Sheets"],
    ["QR tidak tampil di /qris", "Nama file salah ATAU upload belum menimpa", "Pastikan assets/img/qris.png persis nama itu; upload dengan overwrite; Ctrl+F5"],
    ["Notifikasi Telegram tidak datang", "Bot belum ditekan Start ATAU token/chat id salah ATAU config belum disimpan", "Tekan Start di chat bot; periksa kedua baris config; ulangi uji booking"],
    ["Situs lambat untuk Anda sendiri", "Cache browser/lapisan lokal", "Ctrl+F5; cek dari HP dengan koneksi berbeda; hosting umumnya sudah menyala kompresi+cache dari .htaccess"],
    ["Halaman offline muncul padahal online", "Service worker cache versi lama di perangkat Anda", "Muat ulang sekali lagi \u2014 cache otomatis terbarui karena terikat versi; atau bersihkan data situs di browser HP"],
    ["Anda membuka situs, terbaca pesan \u201ctoo many requests\u201d", "Anda (atau alat) memuat halaman lebih dari 240 permintaan/menit", "Itu rate limit bekerja \u2014 tunggu 1 menit; kalau sering muncul untuk pengunjung biasa, naikkan batas bersama pengembang"],
  ], [24, 30, 46]),
  callout("note", "Pola menyelamatkan diri yang selalu bekerja", [
    t("Kalau tidak yakin penyebabnya: buka panel admin \u2192 baca 10 baris terakhir galat; kalau terkait file \u2192 kembalikan file itu dari backup; kalau terkait pengaturan \u2192 cocokkan dengan bab panduan ini. Dan jika semua jalan buntu, screenshot gejala + jam kejadian + apa yang baru Anda ubah sangat mempercepat siapa pun yang membantu \u2014 itu adab investigasi yang baik."),
  ]),
);

// ---------- LAMPIRAN A ----------
add(
  lampiran("A", "Struktur File Lengkap di Hosting"),
  lead("Peta lengkap public_html setelah instalasi \u2014 untuk dibuka saat Anda penasaran \u201catu folder itu isinya apa\u201d."),
  tbl(["Lokasi", "Peran"], [
    ["public_html/", "Akar situs \u2014 semua di bawah ini berada di sini"],
    ["index.php", "Front controller: setiap permintaan halaman masuk lewat sini; memuat config, helper, i18n, lalu mengarahkan ke halaman yang tepat"],
    ["config.php", "Konfigurasi tunggal yang Anda edit: identitas, domain, WA admin, kunci admin, markup, kupon, referral, bahasa"],
    [".htaccess", "Aturan Apache: URL cantik ke index.php, blokir folder internal, kompresi gzip, cache aset 7\u201330 hari, header keamanan"],
    ["assets/", "css/style.css (desain AURUM NOVA v5.0.0), js/main.js (starfield, pencarian instan, favorit, keranjang), img (ikon PWA, og-card, qris.png), manifest.webmanifest"],
    ["data/", "numbers.csv (katalog), artikel/ (JSON artikel + index), company.php, legal.php, testimoni.php, tmp/ (dibuat otomatis: ratelimit, cache, logs)"],
    ["includes/", "helpers.php (mesin bantu: keamanan, cache, analitik, WA), sp_db.php (lapisan baca CSV), i18n.php (10 bahasa), layout/header.php + footer.php (kerangka setiap halaman)"],
    ["lang/", "Kamus terjemahan 10 bahasa (id, en, zh, ja, ko, ms, ar, hi, es, th)"],
    ["pages/", "39 halaman: home, catalog, number, heat, trending, articles, faq, contact, langganan, qris, invoice, admin, sitemap, robots, sw (service worker), offline, 404, 500, dan lainnya"],
    ["database/", "SQLite + skema + dump penuh \u2014 material pengembangan; hosting tidak memakainya"],
    ["docs/, WORKLOG.md, worklog-99.md", "Dokumentasi teknis, changelog publik, riwayat 99 hari \u2014 bisa ikut diunggah (tidak diakses publik via URL karena bukan halaman)"],
    ["_repo/", "Skrip audit/regresi Python untuk komputer pengembang \u2014 TIDAK dipakai hosting, aman untuk tidak diunggah"],
  ], [34, 66]),
  para("Satu fakta keamanan yang layak Anda ketahui dari tabel di atas: folder berat internal (includes, lang, data, pages, database) sudah diblokir akses HTTP langsung oleh aturan pertama di .htaccess \u2014 pengunjung yang mencoba membuka URL ke file di sana menerima blokir akses, bukan isi file. Yang bisa diakses publik hanya yang memang harus: index.php, aset di assets/, dan halaman-halaman lewat URL cantik."),
);

// ---------- LAMPIRAN B ----------
add(
  lampiran("B", "Format data/numbers.csv \u2014 Referensi Menyeluruh"),
  lead("Satu halaman ini cukup untuk membuat Anda ahli CSV katalog \u2014 termasuk cara-cara memperbaikinya saat berubah bentuk."),
  tblTitle("Contoh isi file (5 baris pertama dari paket)"),
  tbl(["id", "nomor", "harga", "status", "umur_hari"], [
    ["1", "087711181188", "5001000", "AVAILABLE", "2"],
    ["2", "083825559888", "1000000", "AVAILABLE", "3"],
    ["3", "...", "...", "...", "..."],
  ], [12, 28, 20, 22, 18], { zebra: true }),
  para([t("Baris pertama adalah header dan harus persis: "), mono("id,nomor,harga,status,umur_hari"), t(". Setelah itu tiap baris satu nomor. Nilai status yang diakui sistem: "), mono("AVAILABLE"), t(" (siap jual, chip hijau), "), mono("RESERVED"), t(" (dihold pembeli, chip kuning), "), mono("SOLD"), t(" (terjual, chip merah), "), mono("UNAVAILABLE"), t(" dan "), mono("HIDDEN"), t(" (tidak dijual/arsip, chip abu). Harga di kolom adalah harga sumber; harga jual tampil otomatis setelah markup config.php \u2014 dan halaman nomor selalu menampilkan harga sumbernya apa adanya sebagai prinsip transparansi aplikasi.")]),
  tblTitle("Aturan emas menyunting CSV"),
  tbl(["Aturan", "Penjelasan"], [
    ["Header tidak boleh diubah", "Sistem membaca kolom berdasar nama di baris pertama; mengubah ejaan header membuat kolom tidak terbaca"],
    ["Digit polos di kolom nomor", "Tanpa spasi/strip/+62. Format tampilan di situs dipercantik otomatis oleh aplikasi"],
    ["Harga angka penuh", "5001000, bukan 5.001.000 \u2014 pemisah ribuan merusak pembacaan"],
    ["Pemisah kolom: koma", "Simpan dari Google Sheets, atau Excel tipe CSV Comma delimited; hindari CSV titik-koma"],
    ["id unik dan naik", "Kunci internal baris; id ganda membuat baris saling menimpa"],
    ["Encoding UTF-8", "Standar simpanan Google Sheets/Excel modern; menjaga karakter aman"],
    ["Ukuran wajar", "Puluhan ribu baris tetap ringan untuk mesin ini; namun unggah via File Manager lebih lancar di bawah ~8 MB per file"],
  ], [30, 70]),
  para("Cara kerja di balik layar, untuk memuaskan rasa ingin tahu Anda: front controller memanggil lapisan data (includes/sp_db.php) yang membaca CSV, membangun indeks di memori, lalu halaman katalog/kategori/operator/detail menyalurkannya dengan filter dan pagination. Tidak ada mekanisme lain yang perlu Anda jalankan \u2014 mengganti file adalah seluruh proses sinkronisasi di tingkat hosting."),
);

// ---------- LAMPIRAN C ----------
add(
  lampiran("C", "Kartu Cek Cepat untuk Dicetak"),
  lead("Ringkasan satu-halaman dari seluruh panduan. Cetak, tempel di dekat meja kerja \u2014 cukup ini untuk operasional harian."),
  tblTitle("Instalasi ulang / pindah hosting (urutan 8 langkah)"),
  tbl(["#", "Langkah", "Bab rujukan"], [
    ["1", "Masuk cPanel, buka File Manager (centang Show Hidden Files)", "Langkah 1"],
    ["2", "PHP 8.1+ di Select PHP Version", "Langkah 2"],
    ["3", "Bersihkan public_html default; Upload ZIP; Extract; hapus ZIP", "Langkah 3"],
    ["4", "Pastikan .htaccess ada; folder 755; buat data/tmp", "Langkah 4"],
    ["5", "Edit config.php: admin_key (wajib), demo, sisanya cek", "Langkah 5"],
    ["6", "SSL/TLS Status \u2192 Run AutoSSL \u2192 Redirect HTTPS", "Langkah 6"],
    ["7", "Buka domain \u2014 uji 24 butir UAT", "Langkah 7, Bab 18"],
    ["8", "Ganti qris.png; aktifkan Telegram (opsional); backup pertama", "Langkah 10\u201311, Bab 20"],
  ], [8, 62, 30]),
  tblTitle("Rutinitas berkala"),
  tbl(["Frekuensi", "Pekerjaan", "Waktu"], [
    ["Harian (opsional)", "Buka /admin?key=KUNCI \u2014 booking, metrik, galat", "1 menit"],
    ["Mingguan", "Unggah numbers.csv terbaru; jawab WA; catat tanggal", "15 menit"],
    ["Bulanan", "Backup penuh (2 tempat); review kupon & testimoni", "40 menit"],
    ["Per rilis baru", "Upgrade aman: tanpa menimpa config.php & data/", "30 menit"],
    ["Bila kunci diduga bocor", "Kunci baru di config.php \u2014 pintu lama mati seketika", "5 menit"],
  ], [22, 56, 22]),
  para("Alamat-alamat penting yang Anda pegang: situs di https://semestaperdana.web.id; admin di /admin?key=KUNCI-ANDA; cPanel sesuai penyedia hosting; repositori kode di GitHub gunaracorp/semesta-perdana. Dengan panduan ini, aplikasi 40 halaman berbahasa 10 dunia itu kini sepenuhnya ada di tangan Anda \u2014 selamat mengelola semesta Anda sendiri."),
);

// ============================================================
// PERAKITAN DOKUMEN — 3 seksi (cover / daftar isi / isi)
// ============================================================
const pgSize = { width: 11906, height: 16838 };
const pgMargin = { top: 1440, bottom: 1440, left: 1701, right: 1417 };

function pageHeader() {
  return new Header({ children: [new Paragraph({
    alignment: AlignmentType.CENTER, spacing: { after: 60 },
    border: { bottom: { style: BorderStyle.SINGLE, size: 2, color: P.table.innerLine, space: 4 } },
    children: [new TextRun({ text: "Panduan Go-Live Shared Hosting \u2014 SEMESTA PERDANA v5.0.0", size: 16, color: P.secondary, font: FONT })],
  })] });
}
function pageFooter() {
  return new Footer({ children: [new Paragraph({
    alignment: AlignmentType.CENTER,
    children: [new TextRun({ children: [PageNumber.CURRENT], size: 18, color: P.secondary, font: FONT })],
  })] });
}

const coverConfig = {
  title: "Panduan Go-Live Shared Hosting",
  subtitle: "Dari nol sampai online \u2014 upload, konfigurasi, SSL, data resmi, panel admin, uji penerimaan, keamanan, backup, dan pemeliharaan \u2014 ditulis untuk pemula total.",
  englishLabel: "SEMESTA PERDANA \u00b7 DEPLOYMENT GUIDE",
  metaLines: [
    "Aplikasi: SEMESTA PERDANA v5.0.0 \u201cAURUM NOVA\u201d \u2014 40 halaman, 10 bahasa, PWA",
    "Target pembaca: pemula total yang baru mengenal hosting (dan pintar!)",
    "Metode: cPanel + File Manager \u2014 tanpa FTP, tanpa coding, tanpa database",
    "Estimasi waktu: 60\u201390 menit untuk go-live penuh",
    "Edisi: 28 November 2026 \u2014 cocok untuk paket semesta-perdana-upload.zip (3,7 MB)",
  ],
  footerLeft: "PT SOLUSI DIGITAL BISNIS MANAJEMEN",
  footerRight: "Edisi 11-2026 \u00b7 v5.0.0",
  palette: { bg: P.bg, accent: P.accent, titleColor: P.cover.titleColor,
    subtitleColor: P.cover.subtitleColor, metaColor: P.cover.metaColor, footerColor: P.cover.footerColor },
};

const doc = new Document({
  creator: "PT Solusi Digital Bisnis Manajemen",
  title: "Panduan Go-Live Shared Hosting \u2014 SEMESTA PERDANA v5.0.0",
  styles: {
    default: {
      document: { run: { font: FONT, size: 24, color: P.body }, paragraph: { spacing: { line: 312 } } },
      heading1: { run: { font: FONT, size: 32, bold: true, color: P.primary }, paragraph: { spacing: { before: 400, after: 180, line: 380 }, outlineLevel: 0 } },
      heading2: { run: { font: FONT, size: 27, bold: true, color: P.primary }, paragraph: { spacing: { before: 260, after: 120, line: 340 }, outlineLevel: 1 } },
      heading3: { run: { font: FONT, size: 24, bold: true, color: "3A3A3A" }, paragraph: { spacing: { before: 200, after: 100, line: 312 }, outlineLevel: 2 } },
    },
  },
  numbering: { config: NUMBERING },
  sections: [
    // ── Seksi 1: SAMPUL — margin 0, tanpa header/footer ──
    { properties: { page: { size: pgSize, margin: { top: 0, bottom: 0, left: 0, right: 0 } } },
      children: buildCoverR1(coverConfig) },
    // ── Seksi 2: DAFTAR ISI — angka Romawi ──
    { properties: { type: SectionType.NEXT_PAGE,
        page: { size: pgSize, margin: pgMargin, pageNumbers: { start: 1, formatType: NumberFormat.UPPER_ROMAN } } },
      headers: { default: pageHeader() }, footers: { default: pageFooter() },
      children: [
        new Paragraph({ alignment: AlignmentType.CENTER, spacing: { before: 480, after: 360 },
          children: [new TextRun({ text: "DAFTAR ISI", bold: true, size: 32, color: P.primary, font: FONT })] }),
        new TableOfContents("Daftar Isi", { hyperlink: true, headingStyleRange: "1-3" }),
        new Paragraph({ spacing: { before: 200 },
          children: [new TextRun({
            text: "Catatan: Daftar isi ini dibuat dengan field otomatis. Setelah Anda mengedit dokumen, klik kanan daftar isi lalu pilih \u201cUpdate Field\u201d agar nomor halaman selalu akurat.",
            italics: true, size: 18, color: "888888", font: FONT })] }),
      ] },
    // ── Seksi 3: ISI — angka Arab mulai 1 ──
    { properties: { type: SectionType.NEXT_PAGE,
        page: { size: pgSize, margin: pgMargin, pageNumbers: { start: 1, formatType: NumberFormat.DECIMAL } } },
      headers: { default: pageHeader() }, footers: { default: pageFooter() },
      children: BODY },
  ],
});

const OUT = "/home/z/my-project/download/Panduan-Deploy-Shared-Hosting-SEMESTA-PERDANA-v5.docx";
Packer.toBuffer(doc).then(buf => {
  fs.writeFileSync(OUT, buf);
  console.log("OK tersimpan:", OUT, "| bab:", BAB, "| paragraf:", BODY.length, "| daftar bernomor:", LIST_N);
});
