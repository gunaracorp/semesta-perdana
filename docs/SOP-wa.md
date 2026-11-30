# SOP WhatsApp Business — SEMESTA PERDANA

> Standar Operasional Prosedur kanal WhatsApp admin. Pemilik dokumen: tim
> komunikasi PT Solusi Digital Manajemen Internasional. Versi 1.0 (Hari 36 Worklog-99).
> Prinsip dasar: **cepat, jujur, dan tidak pernah menyimpan data pribadi
> pelanggan di luar percakapan WhatsApp.**

---

## 1. Jam layanan & SLA balasan

| Kondisi | Jam | Target balasan pertama |
|---|---|---|
| Hari kerja (Sen–Sab) | 08.00–21.00 WIB | ≤ 15 menit |
| Di luar jam | otomatis | Balas pagi berikutnya ≤ 09.00 WIB |
| Pesan "konsultasi budget" | 08.00–21.00 WIB | ≤ 1 jam (butuh riset katalog) |

Gunakan fitur **away message** WhatsApp Business di luar jam:

> Halo! Terima kasih sudah menghubungi SEMESTA PERDANA 🙏
> Jam layanan kami Senin–Sabtu 08.00–21.00 WIB.
> Pesan Anda sudah masuk antrean — akan dibalas segera setelah layanan dibuka.

Dan **greeting message** untuk kontak baru:

> Selamat datang di SEMESTA PERDANA! 😊
> Saya bisa bantu carikan nomor cantik sesuai budget Anda.
> Silakan sebutkan: pola yang diinginkan (mis. ekor 88, kembar 4) atau langsung nomornya.

---

## 2. Template balasan cepat (rapid reply)

Simpan sebagai *quick replies* WhatsApp Business (label pendek, huruf kapital).

### /SALAM — pembuka percakapan
> Halo {nama}! Terima kasih sudah menghubungi SEMESTA PERDANA.
> Ada nomor cantik yang bisa saya bantu carikan hari ini? 😊

### /CEK — konfirmasi ketersediaan (saling silang dengan katalog)
> Nomor {nomor} (pola {pola}, harga {harga}) saat ini statusnya {status}.
> Data katalog diperbarui {waktu_sync}. Bila masih tertarik, saya amankan dulu yuk?
> Reservasi gratis, tanpa pembayaran di muka.

### /RESERV — reservasi nomor
> Baik, nomor {nomor} saya tandai RESERVED untuk Anda sampai {tenggat, mis. besok 21.00 WIB}.
> Setelah itu bila belum ada pembayaran, nomor otomatis dilepas ke katalog lagi.
> Tidak ada biaya reservasi dan bisa dibatalkan kapan saja sebelum bayar.

### /BAYAR — panduan pembayaran
> Pembayaran dipandu langsung di WhatsApp ini. Berikut rekening resmi kami:
> {bank} a/n {nama PT resmi} — {no_rek}
> ⚠️ Kami TIDAK PERNAH meminta transfer ke rekening pribadi lain.
> Setelah transfer, kirim bukti di chat ini — saya konfirmasi maksimal 15 menit.

### /AKTIF — setelah pembayaran
> Pembayaran {nominal} untuk nomor {nomor} sudah kami terima ✅
> Proses registrasi berjalan hari ini juga. Estimasi aktif: {estimasi 1–3 hari kerja}.
> Saya kabari langsung saat nomor sudah bisa dipindah ke nama Anda.

### /REFUND — gagal registrasi
> Mohon maaf {nama}, registrasi nomor {nomor} belum berhasil karena {alasan operator/sumber}.
> Sesuai Syarat & Ketentuan: dana kami kembalikan PENUH ke rekening pengirim,
> proses maksimal 7 hari kerja. Atau mau tukar nomor setara? Pilihan saya kirimkan. 🙏

### /KONSUL — jawaban form konsultasi budget (dari halaman Kontak)
> Halo {nama}! Terima kasih sudah mengisi konsultasi budget (kisaran {budget}).
> Dari katalog terbaru, ini 3 rekomendasi terbaik sesuai keinginan "{keinginan}":
> 1. {nomor} — {pola} — {harga}
> 2. {nomor} — {pola} — {harga}
> 3. {nomor} — {pola} — {harga}
> Semua tersedia saat ini. Mau saya amankan salah satunya?

### /IMpanPAN — balasan nomor impan (pengunjung analisis nomor sendiri)
> Wah, nomor {nomor_impan} Anda punya pola {pola} menarik! ✨
> Yang mirip sedang tersedia di katalog:
> {daftar 2–3 nomor serupa + harga}
> Mau lihat detail salah satunya? Saya kirimkan linknya.

### /PENUTUP — after sales
> Nomor {nomor} sudah aktif di nama Anda 🎉
> Simpan chat ini untuk kebutuhan kendala registrasi. Jangan lupa cek nomor:
> *Panggil 1x ke nomor sendiri, pastikan masuk.* Terima kasih sudah mempercayai
> SEMESTA PERDANA! ⭐ Skenario bintang 5 dari Anda sangat berarti.

---

## 3. Katalog WA untuk admin (workflow harian)

1. **Pagi (08.00):** buka `/admin` di situs → cek sinkronisasi terakhir & nomor RESERVED yang lewat tenggat → lepas kembali ke AVAILABLE bila perlu.
2. **Cek cepat harga:** bandingkan sumber mitra dengan `/statistik-harga` — koreksi CSV bila selisih.
3. **Siapkan stok sorotan:** pilih 5 nomor AVAILABLE paling menarik (bantu filter twin/seq) untuk ditawarkan saat percakapan masuk.
4. **Siang & sore:** ulangi cek RESERVED; jawab antrean konsultasi budget.
5. **Malam (21.00):** set away message; catat transaksi hari itu di catatan internal (tanpa menyimpan data pribadi — cukup id nomor & status).

### Aturan emas katalog WA
- Angka di katalog = angka di WA. **Jangan pernah mengubah harga/nomor secara manual** di percakapan — ambil dari `/admin` atau halaman detail, salin apa adanya.
- Nomor yang sudah dibayar → ubah status ke RESERVED/SOLD di sumber data agar katalog ikut terbarui saat sinkronisasi.
- Untuk nomor yang diminta tapi belum ada di katalog: catat pola yang dicari → gunakan `/KONSUL` dengan hasil pencarian baru.

---

## 4. Eskalasi & larangan

**Eskalasi ke pemilik PT bila:** komplain/klaim refund, permintaan data pribadi (UU PDP), nomor bermasalah lebih dari 3 hari kerja, atau indikasi penipuan mengatasnamakan SEMESTA PERDANA.

**Larangan mutlak:**
- ❌ Meminta data pribadi berlebihan (KTP sembarangan, password, OTP bank).
- ❌ Menyimpan daftar pelanggan di luar WhatsApp (catatan terpusat dilarang — prinsip tanpa penyimpanan data pribadi).
- ❌ Menjanjikan keberuntungan/rezeki dari nomor ("nomor ini pasti buat Anda kaya") — makna angka adalah budaya, bukan janji.
- ❌ Menerima pembayaran ke rekening yang tidak tercantum di /BAYAR.

**Jika ada yang mengaku dari SEMESTA PERDANA dengan nomor lain:** arahkan korban ke halaman Kontak situs resmi dan laporkan ke tim (eskalasi langsung).

---

## 5. Sistem booking (v4.44.0 — Hari 44)

**Aturan hold: 24–48 jam, gratis, tanpa pembayaran di muka.**

1. **Membuat booking:** buka `/admin` → form *Booking aktif* → isi nomor (62…), WA pembeli (62…), durasi (24–48 jam, default 48) → tombol **Hold**. Nomor yang sama tidak bisa dobel-booking.
2. **Konfirmasi pembeli:** klik **Konfirmasi WA** di baris booking — pesan otomatis berisi nomor, tenggat, dan tautan cara bayar.
3. **Di katalog:** nomor yang di-hold tampil berbadge ⏳ *Booking s/d {tanggal}* — status stok asli tetap ditampilkan.
4. **Kedaluwarsa:** otomatis dipangkas dari berkas saat panel dibaca; tidak ada tindakan manual. Bila pembeli minta perpanjangan, buat booking baru.
5. **Selesai bayar:** tekan **Lepas** setelah nomor terjual (status di sumber data diubah ke SOLD oleh alur sinkronisasi).
6. **Jangan** meng-hold nomor tanpa kesepakatan pembeli — badge mengubah persepsi ketersediaan.

---

## 6. Notifikasi Telegram (v4.49.0 — Hari 49)

**Setup sekali (5 menit):**
1. Buat bot via @BotFather di Telegram → salin **token**.
2. Kirim pesan apa pun ke bot Anda, buka `https://api.telegram.org/bot<TOKEN>/getUpdates` → salin **chat id**.
3. Isi keduanya di `config.php` (`telegram_bot_token`, `telegram_chat_id`). **Kosong = notifikasi mati** — situs tetap berjalan normal.

**Perilaku:** setiap booking baru di `/admin` otomatis mengirim pesan Telegram ke admin: nomor, WA pembeli, tenggat hold. Konfirmasi ke pembeli tetap lewat tombol **Konfirmasi WA**. Timeout 5 detik — kegagalan jaringan tidak pernah menggagalkan booking.
