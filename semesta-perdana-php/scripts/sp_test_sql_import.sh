#!/bin/bash
# Uji impor NYATA di server MySQL/MariaDB portable — empat jalur yang akan
# dilakukan user di cPanel/phpMyAdmin:
#   A1) schema.sql (database baru)
#   A2) numbers-mysql-full.sql.gz (data 177.855 + kode_toko)
#   A3) impor-semua-v8.5.0.sql.gz (sekali import)
#   B ) _test-v5-oldstyle.sql (tiruan DB v5) → upgrade-v5-ke-v85.sql (ALTER+UPDATE)
# Pemakaian: bash scripts/sp_test_sql_import.sh <bin_mysqld_dir> <bin_mysql>
set -u
MD="$1"          # contoh: /home/z/my-project/tools/mariadb10
MYC="$2"         # path bin/mysql (klien)
ROOT=$(cd "$(dirname "$0")/.." && pwd)
BASE="$MD/spdb"; SOCK="$BASE/run.sock"; PORT=33070; LOG="$BASE/server.log"
export LD_LIBRARY_PATH=/home/z/my-project/tools/lib${LD_LIBRARY_PATH:+:$LD_LIBRARY_PATH}
mkdir -p "$BASE"

echo "== 1. inisialisasi datadir =="
if [ -x "$MD/bin/mariadbd" ]; then
  SRV="$MD/bin/mariadbd"; CLISUB="scripts/mariadb-install-db"
else
  SRV="$MD/bin/mysqld"
fi
if [ ! -d "$BASE/data/mysql" ] && [ ! -f "$BASE/data/mysql.ibd" ]; then
  if [ -n "${CLISUB:-}" ]; then
    "$MD/$CLISUB" --basedir="$MD" --datadir="$BASE/data" \
        --auth-root-authentication-method=normal --skip-test-db --skip-name-resolve \
        > "$BASE/init.log" 2>&1 || { tail -20 "$BASE/init.log"; exit 1; }
  else
    "$SRV" --initialize-insecure --datadir="$BASE/data" > "$BASE/init.log" 2>&1 \
        || { tail -20 "$BASE/init.log"; exit 1; }
  fi
fi
echo "== 2. start server =="
pkill -f "spdb/run.sock" 2>/dev/null; sleep 1
nohup "$SRV" --basedir="$MD" --datadir="$BASE/data" --socket="$SOCK" \
    --port=$PORT --bind-address=127.0.0.1 --skip-networking=0 --skip-grant-tables \
    --skip-name-resolve --tmpdir="$BASE" > "$LOG" 2>&1 &
for i in $(seq 1 60); do
  "$MYC" -S "$SOCK" -e 'SELECT 1' >/dev/null 2>&1 && break
  [ "$i" = 60 ] && { echo "SERVER GAGAL START"; tail -30 "$LOG"; exit 1; }
  sleep 1
done
Q() { "$MYC" -S "$SOCK" -N -e "$1" 2>&1; }
Q "DROP DATABASE IF EXISTS sp_a; CREATE DATABASE sp_a CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
Q "DROP DATABASE IF EXISTS sp_b; CREATE DATABASE sp_b CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
Q "DROP DATABASE IF EXISTS sp_c; CREATE DATABASE sp_c CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
R() { echo "-- $1"; }

echo "== 3. [Jalur A2] schema.sql =="
R "import schema"
Q "USE sp_a; SOURCE $ROOT/database/schema.sql;" >/dev/null || { echo GAGAL-schema; exit 1; }
echo "tabel numbers: $(Q 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema="sp_a" AND table_name="numbers"') (1=OK)"

echo "== 4. [Jalur A2] dump 177.855 =="
gunzip -c "$ROOT/database/numbers-mysql-full.sql.gz" | "$MYC" -S "$SOCK" sp_a || { echo GAGAL-dump; exit 1; }
C=$(Q 'SELECT COUNT(*) FROM sp_a.numbers'); K0=$(Q "SELECT COUNT(*) FROM sp_a.numbers WHERE kode_toko=''")
IDX=$(Q "SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema='sp_a' AND table_name='numbers' AND index_name='idx_kode_toko'")
SAMPLE=$(Q "SELECT kode_toko FROM sp_a.numbers WHERE nomor='081311666616'")
echo "baris: $C (harus 177855) · kode kosong: $K0 (0) · index idx_kode_toko: $IDX (1) · 081311666616→$SAMPLE (GN)"

echo "== 5. [Jalur B] DB tiruan v5 + upgrade SQL =="
"$MYC" -S "$SOCK" sp_c < "$ROOT/database/_test-v5-oldstyle.sql" || { echo GAGAL-fixture; exit 1; }
"$MYC" -S "$SOCK" sp_c < "$ROOT/database/upgrade-v5-ke-v85.sql" || { echo GAGAL-upgrade; exit 1; }
CB=$(Q 'SELECT COUNT(*) FROM sp_c.numbers')
KB=$(Q "SELECT COUNT(*) FROM sp_c.numbers WHERE kode_toko=''")
echo "baris v5: $CB (2000) · kode kosong setelah upgrade: $KB (0)"

echo "== 6. [Jalur A3] impor-semua (sekali import) =="
gunzip -c "$ROOT/database/impor-semua-v8.5.0.sql.gz" | "$MYC" -S "$SOCK" sp_b || { echo GAGAL-imporsemua; exit 1; }
CB2=$(Q 'SELECT COUNT(*) FROM sp_b.numbers')
echo "baris sp_b: $CB2 (177855)"

echo "== 7. PARITY crc32: dump vs formula ELT(CRC32(nomor)%28+1) =="
ELT=$(python3 -I -c "
import re
s=open('$ROOT/config.php').read()
codes=re.findall(r\"'([^']+)'\", re.search(r\"'store_codes'\s*=>\s*\[(.*?)\]\", s, re.S).group(1))
print(','.join(\"'\"+c+\"'\" for c in codes))")
MIS=$(Q "SELECT COUNT(*) FROM (SELECT kode_toko FROM sp_a.numbers WHERE kode_toko <> ELT(CRC32(nomor) % 28 + 1, $ELT)) t")
echo "beda antara kolom tersimpan & formula MySQL: $MIS (0 = parity sempurna)"

echo "== 8. Kategori lengkap (kolom cats di DB asli) =="
Q "SELECT cat_primary, COUNT(*) FROM sp_a.numbers GROUP BY cat_primary ORDER BY 2 DESC" | head -12
echo "== SELESAI — semua angka dalam kurung harus cocok =="
