# BACKUP MINGGUAN — Operasi Tanpa Drama (P2-6)

Dataset 177.855 nomor dan konfigurasi produksi adalah aset tunggal yang tidak
boleh hilang. Rencana P2 audit menetapkan backup mingguan otomatis ke folder
**di luar web root**. `scripts/sp_backup_weekly.sh` melakukan tepat itu.

## Yang dibackup

| Berkas | Sumber | Format simpan |
|---|---|---|
| `database/numbers.sqlite` | `public_html/database/` | `numbers-TANGGAL.sqlite.gz` (gzip) |
| `config.php` | `public_html/` | `config-TANGGAL.bak` |
| `config-local.php` | `public_html/` (bila ada) | `config-local-TANGGAL.bak` |
| `numbers-mysql-bundle.sql.gz` | repo/web | `mysql-bundle-TANGGAL.sql.gz` |

Lokasi simpan: `/home/USER/backup-sp/` — **di luar `public_html`**, jadi tidak
dapat diakses dari web sama sekali (dan `.cpanel.yml` tidak menghapusnya karena
tidak berada di dalam web root). Versi lama dijaga **4 minggu** per pola nama.

## Pasang (sekali, 1 menit)

1. cPanel → **Cron Jobs** → Add Cron:
   ```
   0 3 * * 1 /bin/sh /home/semestaperdana/semesta-perdana/scripts/sp_backup_weekly.sh >> /home/semestaperdana/backup-sp/cron.log 2>&1
   ```
   (jalur repo menyesuaikan; bila repo berada langsung di `public_html`, salin
   script ke `~/backup-sp-runner.sh` lalu arahkan cron ke sana.)
2. Senin berikutnya cek `~/backup-sp/cron.log` — harus muncul baris
   `backup OK: N berkas`.
3. Uji pulihkan berkala: `gunzip -c numbers-…sqlite.gz > /tmp/test.sqlite`
   lalu hitung dengan `sqlite3 /tmp/test.sqlite 'SELECT COUNT(*) FROM numbers'`
   — wajib 177.855.

## Pemulihan darurat (runbook 3 baris)

```bash
gunzip -c ~/backup-sp/numbers-TERBARU.sqlite.gz > public_html/database/numbers.sqlite
cp ~/backup-sp/config-TERBARU.bak public_html/config.php   # bila config rusak
cp ~/backup-sp/config-local-TERBARU.bak public_html/config-local.php
```
Lalu buka `/status` — hijau penuh 177.855 berarti pulih.
