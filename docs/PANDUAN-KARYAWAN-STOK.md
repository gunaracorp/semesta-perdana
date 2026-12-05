# 📦 PANDUAN KARYAWAN — UPDATE STOK
**SEMESTA PERDANA v15.0.0 · untuk semua karyawan (admin toko, penjualan, gudang)**

Panduan ini mengajarkan cara memperbarui **stok nomor cantik** langsung dari HP —
tanpa laptop, tanpa login CMS, tanpa aplikasi tambahan. Cukup satu tautan pribadi
dari pemilik.

---

## 1. Apa yang bisa kamu lakukan di halaman ini?

| Kemampuan | Artinya |
|---|---|
| 🔍 **Cari nomor** | Ketik sebagian nomor (contoh `8123`), halaman menampilkan hasil dari database stok |
| 🟢 **TERSEDIA** | Nomor siap dijual — tampil di katalog dengan harga normal |
| 🟡 **BOOKING** | Nomor ditahan untuk calon pembeli ( belum dibayar ) — tidak tampil di katalog |
| 🔴 **TERJUAL** | Nomor sudah dibayar lunas — keluar dari katalog dan **otomatis masuk pembukuan toko** dengan harga yang benar |
| 🧾 **Riwayat Aksiku** | Daftar 8 perubahan terakhir yang kamu lakukan — pemilik juga melihatnya secara langsung di dashboard |

---

## 2. Dapatkan tautanmu (sekali saja)

1. Pemilik membuka **CMS › Absensi › Karyawan**.
2. Pemilik menekan tombol 🏷 di barismu → muncul tautan seperti
   `https://alamat-situs/karyawan-stok?t=abcd1234…` (32 karakter acak).
3. Pemilik mengirim tautan itu ke WhatsApp-mu.
4. **Simpan tautan itu** di HP-mu: buka di Chrome → menu ⋮ → *Tambahkan ke Layar Utama*.
   Sekarang ada ikonnya seperti aplikasi.

> ⚠️ Tautan = identitasmu. **Jangan dikirim ke grup** — siapa pun yang memegang tautan
> bisa mengubah stok dengan namamu. Tautan bocor / HP hilang? Bilang pemilik — dia
> menekan 🔄 (buat tautan baru) dan tautan lama langsung mati.

Jika tautanmu **tidak berlaku**: tandanya pemilik sudah membuat tautan baru atau akunmu
dinonaktifkan. Minta tautan terbaru saja — tidak ada yang perlu di-setup ulang.

---

## 3. Cara update stok (inti panduan — 30 detik per nomor)

1. Buka tautanmu. Atas: kartu identitasmu (nama + ID Pegawai). Tengah: kotak **🔍 Cari nomor**.
2. Ketik nomor yang dicari (boleh sebagian, misal `8123456`) → tekan **Cari**.
3. Hasil pencarian menampilkan kartu nomor: angka besar, kategori, harga, dan
   **status sekarang** dalam warna (hijau = tersedia, kuning = booking, merah = terjual).
4. Tekan tombol status yang benar di kartu itu:
   - **TERSEDIA** — kalau booking batal / nomor kembali dijual.
   - **BOOKING** — calon pembeli transfer besok, tahan nomornya dulu.
   - **TERJUAL** — pembayaran sudah diterima. Selesai.
5. Muncul pesan hijau **"Tersimpan. Nomor … → Terjual ✓ — otomatis masuk pembukuan."**
   plus laporan store (SQLite OK · MySQL OK). Kalau ada pesan merah, coba sekali lagi;
   tetap merah → screenshot dan kirim ke pemilik.
6. Nomor yang benar muncul? Cari ulang nomornya — status barunya harus terbaca.
7. Cek **🧾 Riwayat Aksiku** di bawah — aksimu tercatat dengan jam.

Kesalahan umum & solusi cepat:

| Kejadian | Solusi |
|---|---|
| Salah tandai BOOKING padahal belum pasti | Tidak masalah — tandai TERSEDIA lagi kalau batal |
| Salah tandai TERJUAL (uang belum masuk) | Jangan panik: tandai ulang ke BOOKING/TERSEDIA, lalu kabari pemilik — pembukuan dikoreksi dari CMS |
| "Nomor tidak ditemukan" | Nomornya memang belum ada di database (nomor baru dari supplier) — minta pemilik restock via CMS › Stok |
| "Terlalu banyak aksi" | Kamu menekan lebih dari 60× dalam sejam — tunggu beberapa menit |

---

## 4. Tiga aturan emas

1. **TERJUAL hanya setelah uang benar-benar diterima.** Pembukuan toko langsung
   mencatat penjualan otomatis — salah tandai = laporan keuangan kacau.
2. **Satu nomor satu status** — perubahan terakhir yang menang. Selalu cek ulang
   lewat pencarian setelah menandai.
3. **Jangan bagikan tautanmu.** Setiap aksi dicatat atas namamu — itu pelindungmu
   sendiri kalau ada selisih data.

---

## 5. Bonus di kartu nametagmu

Tautan yang sama juga membuka **kartu nametag elektronik** (tab 🏷️ Nametagku di
halaman stok): absen MASUK/PULANG mandiri, Rekorku bulanan, strip 14 hari, streak,
dan tombol cetak kartu. Satu tautan, dua kegunaan.

---

## 6. Pertanyaan yang sering muncul

**Q: Apakah saya perlu username/password?** — Tidak. Tautan pribadi = kuncinya.
**Q: Kalau saya ganti HP?** — Kirim tautan ke HP baru, atau minta pemilik regen dan kirim yang baru.
**Q: Apakah pemilik tahu saya mengubah apa saja?** — Ya, setiap aksi masuk garis waktu dashboard. Itu bagus: tidak ada tuduhan silang.
**Q: Nomor tampil dua kali di hasil pencarian?** — Beri tahu pemilik (jarang — pelindung duplikat sudah aktif sejak v11.3.0).
**Q: Harga di kartu beda dengan yang ditawarkan?** — Harga mengikuti markup pemilik; kabari pemilik bila perlu penyesuaian (diubah dari CMS, bukan dari halaman ini).

---

*Dokumen bagian dari SEMESTA PERDANA v15.0.0. Panduan lengkap pemilik & teknis:
README.md · docs/PANDUAN-DEPLOY.md · WORKLOG.md*
