#!/bin/sh
# SEMESTA PERDANA — backup mingguan otomatis (v11.1.0)
# ---------------------------------------------------------------
# Apa: numbers.sqlite + config.php + config-local.php + dump MySQL .gz (bila ada)
# Ke : /home/USER/backup-sp/ — DI LUAR public_html (tidak bisa diakses web)
# Simpan: 4 minggu terakhir (yang lebih lama dihapus otomatis)
#
# PASANG DI CPANEL (sekali, 1 menit):
#   cPanel → Terminal / Cron Jobs → tambahkan baris:
#   0 3 * * 1 /home/semestaperdana/backup-sp-runner.sh >> /home/semestaperdana/backup-sp/cron.log 2>&1
#   (Senin 03.00 waktu server; ganti USER sesuai akun cPanel Anda)
#
# CARA MASUK (dua pilihan):
#   A) Salin berkas ini ke ~/backup-sp-runner.sh lalu: chmod +x ~/backup-sp-runner.sh
#   B) Atau jalankan langsung dari lokasi repo clone bila pakai cPanel Git:
#      0 3 * * 1 /bin/sh /home/semestaperdana/semesta-perdana/scripts/sp_backup_weekly.sh >> /home/semestaperdana/backup-sp/cron.log 2>&1
#      (backup-sp dibuat otomatis; log menandakan cron hidup)

set -eu

HOME_DIR="${SP_HOME:-/home/semestaperdana}"
WEB_DIR="$HOME_DIR/public_html"
BACKUP_DIR="$HOME_DIR/backup-sp"
KEEP=4
STAMP="$(date +%Y-%m-%d_%H%M)"

mkdir -p "$BACKUP_DIR"

# 1) SQLite — sumber utama (dipadatkan; konsisten karena dibaca tunggal)
if [ -f "$WEB_DIR/database/numbers.sqlite" ]; then
    gzip -c "$WEB_DIR/database/numbers.sqlite" > "$BACKUP_DIR/numbers-$STAMP.sqlite.gz"
fi

# 2) Konfigurasi — config.php + config-local.php (sandi asli pemilik)
for f in config.php config-local.php; do
    if [ -f "$WEB_DIR/$f" ]; then
        cp -f "$WEB_DIR/$f" "$BACKUP_DIR/$f-$STAMP.bak"
    fi
done

# 3) Bundel MySQL (bila pemilik menyimpan salinan di luar web root)
for f in "$HOME_DIR"/numbers-mysql-bundle.sql.gz "$WEB_DIR/database/numbers-mysql-bundle.sql.gz"; do
    if [ -f "$f" ]; then
        cp -f "$f" "$BACKUP_DIR/mysql-bundle-$STAMP.sql.gz"
        break
    fi
done

# 4) Buang backup lebih tua dari KEEP minggu per pola nama
ls -1t "$BACKUP_DIR"/numbers-*.sqlite.gz 2>/dev/null | tail -n +$((KEEP + 1)) | while read -r old; do rm -f "$old"; done
ls -1t "$BACKUP_DIR"/config-*.bak 2>/dev/null | tail -n +$((KEEP + 1)) | while read -r old; do rm -f "$old"; done
ls -1t "$BACKUP_DIR"/mysql-bundle-*.sql.gz 2>/dev/null | tail -n +$((KEEP + 1)) | while read -r old; do rm -f "$old"; done

# 5) Laporan satu baris ke log
echo "[$(date '+%Y-%m-%d %H:%M')] backup OK: $(ls -1 "$BACKUP_DIR" | grep -c "$STAMP") berkas ($STAMP)"
