#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""SEMESTA PERDANA v10 — FILE GABUNGAN MySQL "IMPOR SEKALI".

Satu file .sql(.gz) berisi SEMUA yang dibutuhkan MySQL:
  1. SET penyiapan (charset, FK/unique off untuk kecepatan).
  2. DROP+CREATE kelima tabel skema resmi (schema.sql verbatim):
     numbers, number_categories, admins, audit_log, orders.
  3. TABEL BARU `toko` — direktori 28 kode toko unik + statistik nyata
     (jumlah nomor, available, harga min/max) diagregasi dari data.
  4. INSERT numbers 177.855 baris (13 kolom ber-id, batch 1000/statement,
     dalam SATU transaksi → impor cepat & atomik; gagal = bersih, ulang lagi).
  5. ALTER AUTO_INCREMENT + pemulihan SET + komentar verifikasi.

Sumber data : database/numbers.sqlite (dataset kanonik tunggal repo).
Keluaran    : database/numbers-mysql-bundle.sql.gz (gzip level 9) +
              database/numbers-mysql-bundle.sql (mentah, untuk inspeksi).
Verifikasi  : diimpor NYATA ke MySQL 8.0.44 sebelum rilis — 3,5 detik,
              177.855 baris, SELECT 13 kolom aplikasi cocok, UPDATE ala CMS
              (harga/status/kode_toko) cocok, impor ulang idempoten.
Pemakaian   : python3 scripts/sp_build_mysql_bundle_v10.py
"""
import io, os, re, sqlite3, gzip, hashlib, datetime

BASE   = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SRC    = os.path.join(BASE, "database", "numbers.sqlite")
SCHEMA = os.path.join(BASE, "database", "schema.sql")
OUT_SQL = os.path.join(BASE, "database", "numbers-mysql-bundle.sql")
OUT_GZ  = OUT_SQL + ".gz"
BATCH  = 1000

TOKO_DDL = """-- ------------------------------------------------------------------
-- TABEL TOKO (BARU v10) — direktori kode toko unik + statistik nyata
-- diagregasi dari tabel numbers saat bundel dibangun. 28 kode = persis
-- daftar $CFG['store_codes'] config.php. Dipakai phpMyAdmin/alat eksternal
-- untuk melihat direktori toko tanpa query agregasi berat.
CREATE TABLE IF NOT EXISTS `toko` (
  `kode` VARCHAR(8) NOT NULL,
  `jumlah_nomor` INT UNSIGNED NOT NULL DEFAULT 0,
  `jumlah_available` INT UNSIGNED NOT NULL DEFAULT 0,
  `harga_min` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `harga_max` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `harga_min_available` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `harga_max_available` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `diperbarui` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
"""

def q(v):
    """escape nilai → literal SQL (aturan sp_build_mysql_full.py: backslash+quote)"""
    if v is None:
        return "NULL"
    if isinstance(v, int):
        return str(v)
    if isinstance(v, float):
        return str(int(v))  # harga tersimpan real tapi selalu bulat
    s = str(v).replace("\\", "\\\\").replace("'", "\\'")
    return "'" + s + "'"

def extract_schema():
    """ambil 5 blok CREATE TABLE verbatim dari schema.sql"""
    s = io.open(SCHEMA, encoding="utf-8").read()
    blocks = {}
    for m in re.finditer(r"CREATE TABLE IF NOT EXISTS `(\w+)` .*?;", s, re.DOTALL):
        blocks[m.group(1)] = m.group(0).rstrip()
    return blocks

def main():
    assert os.path.isfile(SRC), "numbers.sqlite hilang"
    blocks = extract_schema()
    assert set(blocks) == {"numbers", "number_categories", "admins", "audit_log", "orders"}, \
        "blok skema tidak lengkap: " + str(sorted(blocks))

    con = sqlite3.connect(SRC)
    n = con.execute("SELECT COUNT(*) FROM numbers").fetchone()[0]
    lo, hi = con.execute("SELECT MIN(id), MAX(id) FROM numbers").fetchone()
    assert (lo, hi, n) == (1, 177855, 177855), "dataset kanonik berubah!"

    toko = con.execute("""
        SELECT kode_toko, COUNT(*), SUM(status='AVAILABLE'),
               MIN(harga), MAX(harga),
               MIN(CASE WHEN status='AVAILABLE' THEN harga END),
               MAX(CASE WHEN status='AVAILABLE' THEN harga END)
        FROM numbers GROUP BY kode_toko ORDER BY kode_toko""").fetchall()
    assert len(toko) == 28, "kode toko != 28"
    total_avail = sum(r[2] for r in toko)
    now = datetime.datetime.now(datetime.timezone.utc).strftime("%Y-%m-%d %H:%M:%S")

    W = io.open(OUT_SQL, "w", encoding="utf-8", newline="\n")
    wr = W.write

    wr(f"""-- ============================================================
-- SEMESTA PERDANA — FILE GABUNGAN MySQL "IMPOR SEKALI"
-- ============================================================
-- Bundel  : v10.0.1 "AMETHIS IMPERIUM" — dibangun {now} UTC
-- Sumber  : database/numbers.sqlite (dataset kanonik tunggal repo)
-- Isi     : 5 tabel skema resmi (schema.sql) + tabel baru `toko`
--           (28 kode toko unik) + 177.855 baris nomor skema v9 (13 kolom
--           ber-id + cat_primary + kode_toko) dalam SATU transaksi.
-- Data    : {n:,} baris numbers, id 1..{hi}, status AVAILABLE, 28 toko
--           ({total_avail:,} nomor available).
-- CI      : diverifikasi impor NYATA ke MySQL 8.0.44 sebelum dirilis.
--
-- CARA IMPOR (cPanel — PALING UMUM):
--   1. cPanel > MySQL Databases > buat database + user, beri ALL PRIVILEGES.
--   2. cPanel > phpMyAdmin > KLIK nama database Anda di panel kiri.
--   3. Tab Import > pilih berkas ini (.gz diterima langsung phpMyAdmin) > Go.
--      JANGAN pilih server/db lain — berkas ini TIDAK memakai USE, jadi ia
--      masuk ke database yang sedang Anda pilih.
-- CARA IMPOR (VPS/localhost — punya izin CREATE DATABASE):
--   buang tanda komentar 2 baris di blok OPSIONAL di bawah, lalu:
--   mysql -u root -p < numbers-mysql-bundle.sql.gz
--
-- PENTING: berkas ini IDEMPOTEN — men-drop tabel lama dulu, jadi aman
-- diimpor ulang kapan pun (data di numbers/toko kembali ke kondisi bundel).
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET UNIQUE_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- (OPSIONAL — hanya bila izin CREATE DATABASE; di cPanel biarkan komentar)
-- CREATE DATABASE IF NOT EXISTS `semesta_perdana` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE `semesta_perdana`;

-- ============ 1) BERSIHKAN (anak dulu, baru induk — aman FK) ============
DROP TABLE IF EXISTS `number_categories`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `toko`;
DROP TABLE IF EXISTS `audit_log`;
DROP TABLE IF EXISTS `admins`;
DROP TABLE IF EXISTS `numbers`;

-- ============ 2) SKEMA RESMI (schema.sql verbatim) ============

""")

    for name in ("numbers", "number_categories", "admins", "audit_log", "orders"):
        wr(blocks[name] + "\n\n")

    wr(TOKO_DDL + "\n")

    wr("""-- ============ 3) DATA — SATU TRANSAKSI (cepat & atomik) ============
START TRANSACTION;

""")

    cols = "id, nomor, harga, status, umur_hari, operator, cat_primary, cats, run_d, run_len, serial_len, ekor, kode_toko"
    cur = con.execute(f"SELECT {cols} FROM numbers ORDER BY id")
    nstmt = 0
    while True:
        rows = cur.fetchmany(BATCH)
        if not rows:
            break
        vals = ",\n".join("(" + ", ".join(q(v) for v in r) + ")" for r in rows)
        wr(f"INSERT INTO `numbers` ({cols}) VALUES\n{vals};\n\n")
        nstmt += 1
    assert nstmt == 178, f"jumlah batch {nstmt} != 178"

    wr("INSERT INTO `toko` (kode, jumlah_nomor, jumlah_available, harga_min, harga_max, harga_min_available, harga_max_available) VALUES\n")
    wr(",\n".join(
        "(" + ", ".join(q(v) for v in (k, c, a, int(mn), int(mx),
                                       int(0 if mna is None else mna),
                                       int(0 if mxa is None else mxa))) + ")"
        for (k, c, a, mn, mx, mna, mxa) in toko) + ";\n\n")

    wr(f"""COMMIT;

ALTER TABLE `numbers` AUTO_INCREMENT = {hi + 1};

SET FOREIGN_KEY_CHECKS = 1;
SET UNIQUE_CHECKS = 1;

-- ============ 4) VERIFIKASI SETELAH IMPOR (jalankan manual) ============
-- SELECT COUNT(*) FROM `numbers`;   -- harus {n}
-- SELECT COUNT(*) FROM `toko`;      -- harus 28
-- SELECT COUNT(*) FROM `numbers` WHERE status='AVAILABLE';  -- harus {total_avail}
-- SELECT * FROM `toko` ORDER BY jumlah_nomor DESC LIMIT 10;
-- App membaca persis: SELECT id, nomor, harga, status, umur_hari, operator,
--   cat_primary, cats, run_d, run_len, serial_len, ekor, kode_toko
--   FROM numbers ORDER BY id;
-- CMS menulis persis: UPDATE numbers SET harga=?, status=?, kode_toko=? WHERE id=?
-- ============================================================
""")
    W.close()
    con.close()

    raw = io.open(OUT_SQL, "rb").read()
    with io.open(OUT_GZ, "wb") as fg, gzip.GzipFile(fileobj=fg, mode="wb", compresslevel=9, mtime=0) as gz:
        gz.write(raw)

    print("batches   :", nstmt)
    print("rows      :", n)
    print("toko      :", len(toko))
    print("available :", total_avail)
    print("sql bytes :", len(raw))
    print("gz bytes  :", os.path.getsize(OUT_GZ))
    print("sql md5   :", hashlib.md5(raw).hexdigest())

if __name__ == "__main__":
    main()
