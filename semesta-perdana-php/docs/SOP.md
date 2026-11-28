# SOP Operasional — SEMESTA PERDANA (v4.90.0, Hari 90 Worklog-99)

SOP end-to-end alur bisnis. Pendamping: `docs/SOP-wa.md` (kanal WhatsApp:
jam layanan, template balasan, away/greeting) — di sini fokus **alur kerja
per kejadian** dengan acuan fitur aplikasi yang nyata.

## 0. Jam layanan & peran

- Mengikuti `docs/SOP-wa.md` §1: **Senin–Sabtu 08.00–21.00 WIB**, balasan
  pertama ≤ 15 menit (hari kerja).
- Peran: **Admin utama** (kunci `admin_key`, WA admin) & **Admin cadangan**
  (mengetahui lokasi backup & kredensial hosting — lihat `handover.md`).

## 1. Booking nomor (pesanan masuk → hold)

1. Pelanggan klik tombol WA di kartu → pesan berisi nomor + harga + **halaman
   asal** (pengirim tahu konteksnya).
2. Cek status nomor di `/katalog` (real-time; `RESERVED` = sedang di-hold
   orang lain).
3. Setujui → buka `/admin?key=…` → **Form booking**: isi nomor + WA pelanggan
   + durasi (default 48 jam, maks 48).
4. Kartu nomor otomatis berchip "⏳ booking s/d dd-mm hh:ii" di seluruh
   situs; status `RESERVED`.
5. Kabari pelanggan: tautan halaman nomor + batas waktu pembayaran.
6. **Lepas hold**: `/admin` → daftar booking → Release (kalau batal/kedaluwarsa —
   sistem juga melepas otomatis saat kedaluwarsa dipangkas).

## 2. Pembayaran & kirim nomor (serah terima)

1. Pelanggan bayar via **QRIS resmi** — halaman `/qris` berisi kode statis
   resmi PT (konfirmasi ke admin setelah transfer).
2. Verifikasi diterima di rekening PT → ubah status: di data sumber
   (`numbers.csv` status `SOLD`) via sync, bukan manual di hosting — agar
   katalog & feed konsisten.
3. **Serah terima nomor** (standar jujur):
   - Kirim detail nomor + panduan registrasi kartu (operator),
   - Dokumentasikan di catatan penjualan (tanggal, nomor, nilai, sumber
     pembayaran) — data penjualan TIDAK disimpan di aplikasi (privasi).
4. Invoice: generate link `/invoice?…` untuk bukti resmi PT bila diminta.

## 3. Refund (pengembalian dana)

- **Garansi**: nomor gagal diregistrasi karena kendala operator/sumber →
  **refund dana penuh, 7 hari kerja** (tertulis di `/ketentuan`).
- Prosedur: minta bukti kegagalan (screenshot registrasi) → verifikasi ke
  sumber → transfer balik ke rekening asal → catat → ubah status nomor
  (`AVAILABLE` kembali via data sumber, atau `SOLD` tetap bila nomor hangus).
- **Bukan refund**: pelanggan menyesal setelah nomor sukses aktif — tawarkan
  bantuan tukar (jual kembali lewat feed mitra), tanpa janji.

## 4. Eskalasi

| Situasi | Eskalasi |
|---|---|
| Pelanggan marah/komplain harga | Admin utama tangani; tawarkan kupon aktif (`/promo`) |
| Nomor sumber ternyata sudah dijual orang | Refund §3 + catat sumber bermasalah di sync berikutnya |
| Dugaan penipuan menyamar sebagai admin | Arahkan pelanggan: **transaksi resmi hanya via WA di situs**; laporkan ke PT |
| Situs down / data aneh | `docs/dr-runbook.md` (cek `/status`, restore backup, rollback sync) |
| Keamanan (dugaan bocor kunci) | Rotasi `admin_key` + token Telegram **segera** (dr-runbook §4) |

## 5. Ritme harian admin (dengan panel)

1. **Pagi**: `/admin?key=…` → statistik + booking aktif + metrik klik/view
   (perubahan aneh → catat).
2. **Siang**: balas WA (SOP-wa), proses booking/pembayaran baru.
3. **Mingguan**: jalankan sync data (stok baru masuk → broadcaster Telegram
   bila token aktif), buat artikel + OG baru, cek `/trending` (kata kunci
   tanpa stok = masukan pembelian), review `abref.json` (A/B hero).
4. **Bulanan**: newsletter kirim, uji restore backup (dr-runbook §3),
   audit 4 skrip + regresi, rotasi kupon.

## 6. Larangan (prinsip privasi & integritas)

- JANGAN menyimpan nomor WA pelanggan di aplikasi/hosting — cukup di
  percakapan WhatsApp (booking file hanya menyimpan nomor yang di-book + WA
  pelanggan untuk chip status, dipangkas saat selesai).
- JANGAN mengubah angka statistik/metrik manual — semua dari data nyata.
- JANGAN menjanjikan nomor yang statusnya bukan `AVAILABLE`.
- JANGAN membagikan `admin_key`/token di chat; beri akses per orang.
