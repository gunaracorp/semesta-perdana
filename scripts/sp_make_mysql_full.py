#!/usr/bin/env python3
"""v5.1.0 — pembangun database/numbers-mysql-full.sql (+ .gz)

Sumber   : semesta-perdana-php/database/numbers-full-177855.sql (177.855 baris
           hasil scrape, satu kebenaran dataset)
Pola     : sp_engine_port.py (port setia dari analyze_number PHP — "satu
           kebenaran" aplikasi)
Operator : urutan prefix diambil DARI APLIKASI PHP (php -r dump sp_op_meta)
           sehingga deteksi 100% sama dgn detect_operator()
Hasil    : CREATE TABLE `numbers` (schema v5.1.0 dgn kolom praterkomputasi)
           + INSERT batch 1000 baris + COMMIT — siap impor phpMyAdmin.
Validasi : hitung baris, distribusi kategori/operator, sampel acak vs engine.
"""
import gzip
import json
import re
import subprocess
import sys
import os

ROOT = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")
APP = os.path.join(ROOT, "semesta-perdana-php")
SRC = os.path.join(APP, "database", "numbers-full-177855.sql")
OUT = os.path.join(APP, "database", "numbers-mysql-full.sql")
PHP = "/home/z/my-project/scripts/php-bin/php"

sys.path.insert(0, os.path.join(ROOT, "scripts"))
from sp_engine_port import analyze_number  # noqa: E402

TUPLE_RE = re.compile(r"^\('(\d+)',(\d+),'([A-Z]+)',(\d+)\)[,;]$")

# 1) urutan operator + prefix persis dari aplikasi (satu kebenaran)
php_code = ("define('SP_BASE_DIR', '" + APP + "');"
            "$CFG = require SP_BASE_DIR.'/config.php';"
            "require SP_BASE_DIR.'/includes/helpers.php';"
            "echo json_encode(sp_op_meta());")
op_json = subprocess.run([PHP, "-r", php_code], capture_output=True, text=True, check=True).stdout
op_meta = json.loads(op_json)
op_order = list(op_meta.keys())  # TELKOMSEL, XL, AXIS, INDOSAT, TRI, SMARTFREN
op_prefix = {op: set(m["prefixes"]) for op, m in op_meta.items()}
print("operator dari aplikasi:", op_order)

def detect_operator(num):
    for op in op_order:
        if num[:4] in op_prefix[op]:
            return op
    return "LAINNYA"

# 2) baca & analisis seluruh baris
rows = []
stats = {"op": {}, "cat": {}, "status": {}}
with open(SRC, encoding="utf-8") as f:
    for line in f:
        m = TUPLE_RE.match(line.strip())
        if not m:
            continue
        nomor, harga, status, umur = m.group(1), int(m.group(2)), m.group(3), int(m.group(4))
        a = analyze_number(nomor)
        op = detect_operator(nomor)
        rows.append((
            nomor, harga, status, umur,
            op,
            a["primary"] or "",
            "|".join(a["cats"]),
            a["run"][0],
            a["run"][1],
            a["slen"],
            a["ekor"] if a["ekor"] else None,
        ))
        stats["op"][op] = stats["op"].get(op, 0) + 1
        stats["status"][status] = stats["status"].get(status, 0) + 1
        for c in a["cats"]:
            stats["cat"][c] = stats["cat"].get(c, 0) + 1

assert len(rows) == 177855, f"baris terbaca {len(rows)} ≠ 177.855"
print(f"baris: {len(rows)}")

# 3) tulis SQL
SCHEMA = """-- SEMESTA PERDANA — IMPOR PENUH 177.855 NOMOR (v5.1.0)
-- Dibangun otomatis dari dataset scrape resmi + port engine aplikasi.
-- Pola & operator PRA-TERKOMPUTASI: situs tinggal membaca, tanpa analisis per permintaan.
-- Cara impor utk pemula: docs/panduan-deploy-cpanel-v6.pdf (Bab 6 — phpMyAdmin).

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `numbers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor` VARCHAR(20) NOT NULL,
  `harga` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `status` ENUM('AVAILABLE','RESERVED','SOLD','HIDDEN') NOT NULL DEFAULT 'AVAILABLE',
  `umur_hari` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `operator` VARCHAR(16) NOT NULL DEFAULT '',
  `cat_primary` VARCHAR(16) NOT NULL DEFAULT '',
  `cats` VARCHAR(64) NOT NULL DEFAULT '',
  `run_d` CHAR(1) NOT NULL DEFAULT '',
  `run_len` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `serial_len` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `ekor` CHAR(2) NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nomor` (`nomor`),
  KEY `idx_status_harga` (`status`, `harga`),
  KEY `idx_nomor` (`nomor`),
  KEY `idx_operator` (`operator`),
  KEY `idx_cat_primary` (`cat_primary`),
  KEY `idx_cats` (`cats`(32))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

START TRANSACTION;

"""

BATCH = 1000
INSERT_HDR = "INSERT INTO `numbers` (`nomor`,`harga`,`status`,`umur_hari`,`operator`,`cat_primary`,`cats`,`run_d`,`run_len`,`serial_len`,`ekor`) VALUES\n"

def row_sql(r):
    nomor, harga, status, umur, op, primary, cats, run_d, run_len, slen, ekor = r
    ekor_sql = "NULL" if ekor is None else "'" + ekor + "'"
    return ("('" + nomor + "'," + str(harga) + ",'" + status + "'," + str(umur)
            + ",'" + op + "','" + primary + "','" + cats + "','" + run_d + "',"
            + str(run_len) + "," + str(slen) + "," + ekor_sql + ")")

with open(OUT, "w", encoding="utf-8", newline="\n") as f:
    f.write(SCHEMA)
    for s in range(0, len(rows), BATCH):
        chunk = rows[s:s + BATCH]
        f.write(INSERT_HDR)
        f.write(",\n".join(row_sql(r) for r in chunk))
        f.write(";\n")
    f.write("COMMIT;\n")
print("SQL ditulis:", OUT)

# 4) versi .gz (phpMyAdmin import langsung dari .gz — jauh lebih kecil)
with open(OUT, "rb") as fin, gzip.open(OUT + ".gz", "wb", compresslevel=9) as fout:
    while True:
        b = fin.read(1 << 20)
        if not b:
            break
        fout.write(b)
print("GZ ditulis:", OUT + ".gz", os.path.getsize(OUT + ".gz") // 1024, "KB")

# 5) laporan statistik untuk verifikasi manual
print("--- distribusi operator ---")
for k in sorted(stats["op"], key=stats["op"].get, reverse=True):
    print(f"  {k:11s} {stats['op'][k]:>8,}")
print("--- distribusi kategori ---")
for k in sorted(stats["cat"], key=stats["cat"].get, reverse=True):
    print(f"  {k:11s} {stats['cat'][k]:>8,}")
print("status:", stats["status"])
print("ukuran SQL:", os.path.getsize(OUT) // (1024 * 1024), "MB")

# 6) sampel acak: simpan utk verifikasi PHP round-trip
import random
random.seed(42)
with open("/tmp/sp_mysql_samples.json", "w") as f:
    idxs = random.sample(range(len(rows)), 25)
    f.write(json.dumps([rows[i] for i in idxs], ensure_ascii=False, indent=1))
print("sampel 25 baris → /tmp/sp_mysql_samples.json")
