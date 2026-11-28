# Disaster Recovery Runbook — SEMESTA PERDANA (v4.92.0, Hari 92 Worklog-99)

## 0. Target (jujur: hosting shared)

| Metrik | Target | Cara mencapai |
|---|---|---|
| RTO (pulih kembali) | ≤ 4 jam | upload arsip backup + restore (latihan lokal: < 1 menit) |
| RPO (data hilang maks) | ≤ 7 hari | backup mingguan + repo GitHub (kode seket) |
| Bukti kemampuan | latihan sungguhan | `scripts/sp_restore_test.py` — LOLOS (backup→korupsi→restore→verifikasi hash 0 beda) |

## 1. Apa yang dibackup & di mana

| Aset | Interval | Lokasi backup | Cara |
|---|---|---|---|
| Kode + data (repo) | tiap push | GitHub | otomatis |
| `data/` (CSV, artikel, tmp penting) | mingguan (pasca-sync) | `backup/` di hosting + unduh lokal | `python3 scripts/sp_backup.py` |
| `config.php` produksi (ADA RAHASIA) | tiap perubahan | **cPanel backup / penyimpanan pribadi PT** | JANGAN taruh di repo/arsip dibagikan |
| Database opsional (sqlite) | ikut `data/` | backup mingguan | `sp_build_sqlite.py` ulang |
| Pengaturan hosting (cron, SSL) | sekali set | catatan `handover.md` | manual |

## 2. Gejala → tindakan cepat

| Gejala | Tindakan |
|---|---|
| Situs 500 semua halaman | cek `includes/` + `config.php` sintaks; kembalikan rilis terakhir dari repo (`git checkout v4.99`) |
| Data katalog kosong/aneh | cek `data/numbers.csv` (baris korup?) → restore dari `backup/` (§3) |
| Pencarian client mati | jalankan ulang `sp_build_search.py`; cek `assets/search/index.json` |
| Katalog lambat sekali | cek `data/tmp/cache` (hapus → bangun ulang otomatis) |
| Booking hilang | `data/tmp/bookings.json` → restore dari backup mingguan; hubungi pelanggan terkait (SOP §1) |

## 3. Prosedur restore (5 langkah)

1. **Tenang & diagnosis** — `/status` + cek berkas terakhir berubah (`ls -lt`).
2. **Ambil arsip** terakhir yang sah: `backup/semesta-<tgl>.tar.gz` + `manifest.json`.
3. **Restore**: extract ke root aplikasi (timpa) —
   `tar xzf semesta-<tgl>.tar.gz` di folder aplikasi.
4. **Verifikasi**: bandingkan hash `manifest.json` vs berkas
   (`scripts/sp_restore_test.py` memverifikasi pola ini secara otomatis);
   buka `/` + `/katalog?q=88` + `/admin?key=…`.
5. **Catat insiden** di `WORKLOG.md` (tanggal, penyebab, waktu pulih).

## 4. Rotasi token & kunci (tiap 6 bulan / saat dicurigai bocor)

| Kredensial | Rotasi |
|---|---|
| `admin_key` | buat baru (`openssl rand -hex 16`) → isi `config.php` hosting → uji `/admin?key=baru` → cabut distribusi lama |
| Telegram bot token | @BotFather `/revoke` → isi token baru ke `config.php` + secret CI (broadcast) → uji `/langganan` konfirmasi |
| Kredensial hosting/GitHub | ganti sandi + pasang ulang 2FA → perbarui kontak pemulihan |
| Setelah rotasi | jalankan regresi + audit keamanan (A02 harus tetap 21/21: tak ada rahasia di repo) |

## 5. Bukti latihan (Hari 92)

```
python3 scripts/sp_restore_test.py
✓ 1 BACKUP: arsip dibuat 16,399 B
✓ 2 BENCANA: berkas hilang + CSV terkorup (index.json dihapus)
✓ 3 RESTORE: jumlah berkas kembali 8/8
✓ 4 VERIFIKASI: semua sha256 cocok (0 beda) — CSV bersih
SIMULASI DR: LOLOS ✓
python3 scripts/sp_backup.py → semesta-20261128.tar.gz (129 berkas, 1.5 MB)
```

> Kejujuran: latihan dijalankan pada salinan `data/` lokal (sandbox). Latihan
> **di hosting** (dgn cPanel backup asli) masuk checklist handover Hari 91.
