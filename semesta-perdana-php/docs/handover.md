# Handover & Pelatihan — SEMESTA PERDANA (v4.91.0, Hari 91 Worklog-99)

Paket serah terima ke admin PT Solusi Digital Manajemen Internasional. Prinsip:
**siapa pun setelah Hari 99 bisa menumbuhkan aplikasi ini** tanpa penulis asal.

## 1. Paket serah terima (checklist)

| # | Item | Lokasi | Catatan |
|---|---|---|---|
| 1 | Repositori + workflow | GitHub `gunaracorp/semesta-perdana` | akses write utk admin cadangan |
| 2 | Hosting cPanel | juraganwebsite.web.id | kredensial diserahkan langsung (lisan/papan kunci), TIDAK di dokumen |
| 3 | `config.php` produksi | hosting | isi `admin_key` + token Telegram saat serah terima |
| 4 | Domain & DNS | semestaperdana.web.id | registrator + SSL dikelola hosting |
| 5 | Rekening & QRIS resmi PT | bank | di luar aplikasi |
| 6 | Backup harian | `docs/dr-runbook.md` | verifikasi restore sebelum tanda tangan |
| 7 | Akun: GitHub Actions, Search Console, WhatsApp Business | masing-masing | daftar kontak pemulihan akun |
| 8 | Dokumen legal PT | PT | NIB, NPWP (untuk /tentang & invoice) |

## 2. Kurikulum pelatihan (3 sesi × ±1 jam)

### Sesi 1 — Operasional harian (admin utama)
- Tur `/admin?key=…`: statistik, booking (add/release), metrik (views/klik WA/
  share), versi. Praktik: buat booking 1 nomor lalu release.
- Alur pesanan: WA masuk → cek status → booking → QRIS → ubah status via data
  sumber → serah terima (jalankan 1 pesanan simulasi penuh).
- Bacaan wajib: `docs/SOP.md` + `docs/SOP-wa.md` (template balasan).

### Sesi 2 — Konten & pertumbuhan
- Jalankan builder: artikel mingguan (`sp_build_artikel.py`), OG (`sp_build_og.py`),
  newsletter (`sp_build_newsletter.py`), broadcast Telegram (`sp_broadcast_tg.py`
  dengan token).
- Baca metrik: `/trending` (kata kunci tanpa stok = daftar beli), `abref.json`
  (A/B hero, aturan pemenang di `docs/ab-test.md`), `shares.json` per kanal.
- Praktik: tulis 1 artikel demo dari data → commit → deploy.

### Sesi 3 — Kesehatan & darurat (admin cadangan wajib)
- Jalankan 4 audit otomatis + regresi 136 cek (`sp_regression.py`).
- DR: backup → restore → rotasi kunci (`docs/dr-runbook.md`) — praktek sungguhan.
- Rilis: bump versi, commit, push (deploy otomatis), pasca-check (`/status`).

## 3. Video panduan (3 klip, ±3–5 menit masing-masing)

> Video direkam **di luar sandbox** (layar penuh + suara). Naskah siap pakai:
1. **"Tur admin & booking"** — layar: `/admin` dari `/` → demo add booking →
   chip muncul di katalog → release. Penutup: jangan bagikan kunci.
2. **"Konten mingguan dalam 5 menit"** — layar: jalankan 2 builder → push →
   cek artikel & OG live. Penutup: konten dari data, tanpa karangan.
3. **"Jika situs bermasalah"** — layar: `/status` → backup → restore →
   rotasi kunci → regresi hijau. Penutup: jangan panik, ikuti runbook.

## 4. Sesi tanya jawab (agenda 45 menit)

1. (10') Apa yang terjadi bila `admin_key` kosong? (admin mati — fail-closed)
2. (10') Kenapa harga sumber tampil di halaman nomor? (transparansi — janji brand)
3. (10') Data apa yang aplikasi simpan tentang pelanggan? (hampir nol — lihat
   `docs/analitik.md`; WA = kanal pribadi)
4. (10') Kapan boleh ubah `config.php`? (markup/kupon/bahasa; bukan saat ada
   booking aktif tanpa cek)
5. (5') Kapankah menambah fitur baru? (pasca-99: dari data analitik + masukan
   pelanggan; satu fitur per rilis, selalu dengan uji)

## 5. Kriteria handover selesai

- [ ] Admin utama mempraktikkan booking + release tanpa bantuan
- [ ] Admin cadangan sukses restore backup di hosting sendiri
- [ ] `admin_key` + token Telegram diputar (lama dicabut)
- [ ] 3 video direkam & disimpan di penyimpanan PT
- [ ] Kontak pemulihan akun (hosting/GitHub/domain) terpasang
- [ ] Catatan serah terima bertanda tangan kedua pihak
