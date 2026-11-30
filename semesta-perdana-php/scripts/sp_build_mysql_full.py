#!/usr/bin/env python3
"""SEMESTA PERDANA — sp_build_mysql_full.py (v8.5.0)
Menambahkan KOLOM KODE TOKO ke dump lengkap database/numbers-mysql-full.sql
(177.855 nomor — dataset induk basmallahperdana.com).

- kode_toko dihitung crc32-deterministik, PERSIS sp_kode_toko() di helpers.php
  dan PERSIS CRC32()/ELT() di database/upgrade-v5-ke-v85.sql:
      codes[ crc32(nomor) % 28 ]  (indeks 0-based, urutan config 'store_codes')
- daftar kode dibaca LANGSUNG dari config.php (tidak bisa salip dgn skrip).
- mendeteksi dump 11-kolom (lama) maupun 12-kolom (sudah ada kode) — idempoten.

Jalankan dari root repo:  python3 scripts/sp_build_mysql_full.py
"""
import gzip, os, re, sys, zlib

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
DUMP = os.path.join(ROOT, 'database', 'numbers-mysql-full.sql')
CFG = os.path.join(ROOT, 'config.php')

def load_codes():
    s = open(CFG, encoding='utf-8').read()
    m = re.search(r"'store_codes'\s*=>\s*\[(.*?)\]", s, re.S)
    if not m:
        print('FATAL: store_codes tidak ditemukan di config.php'); sys.exit(1)
    codes = re.findall(r"'([^']+)'", m.group(1))
    if len(codes) != 28:
        print(f'FATAL: jumlah kode {len(codes)} ≠ 28'); sys.exit(1)
    return codes

ROW_11 = re.compile(
    r"\('([^']+)',(\d+),'([A-Z]+)',(\d+),'([^']*)','([^']*)','([^']*)','([^']*)',(\d+),(\d+),(NULL|'[^']*')\)\s*,?\s*;?\s*$")
ROW_12 = re.compile(
    r"\('([^']+)',(\d+),'([A-Z]+)',(\d+),'([^']*)','([^']*)','([^']*)','([^']*)',(\d+),(\d+),(NULL|'[^']*'),'([^']*)'\)\s*,?\s*;?\s*$")

def main():
    codes = load_codes()
    print(f'kode toko ({len(codes)}):', ','.join(codes))
    head, out = [], []
    n11 = n12 = 0
    with open(DUMP, encoding='utf-8', errors='replace') as fh:
        for line in fh:
            t = line.rstrip('\n')
            if not t.startswith("('"):
                head.append(t)
                continue
            m12 = ROW_12.match(t)
            if m12:
                n12 += 1
                g = m12.groups()
                kode = g[11]
            else:
                m11 = ROW_11.match(t)
                if not m11:
                    print('PERINGATAN baris terlewat:', t[:60]); continue
                n11 += 1
                g = m11.groups()[:11]
                kode = codes[zlib.crc32(g[0].encode()) % len(codes)]
            out.append("('%s',%s,'%s',%s,'%s','%s','%s','%s',%s,%s,%s,'%s')" % (
                g[0], g[1], g[2], g[3], g[4], g[5], g[6], g[7], g[8], g[9], g[10], kode))
    total = len(out)
    if total < 100000:
        print(f'FATAL: hanya {total} baris terparse'); sys.exit(1)
    print(f'dump lama: {n11} baris 11-kolom + {n12} baris 12-kolom → ditulis ulang {total} baris 12-kolom')

    # header INSERT baru (12 kolom)
    head = [h for h in head if not h.lower().startswith('insert into') and 'SET NAMES' not in h and 'START TRANSACTION' not in h]
    new = ['-- Dibangun otomatis dari dataset scrape resmi + port engine aplikasi. (v8.5.0: + kode_toko)',
           'SET NAMES utf8mb4;', 'START TRANSACTION;', '',
           "INSERT INTO `numbers` (`nomor`,`harga`,`status`,`umur_hari`,`operator`,`cat_primary`,`cats`,`run_d`,`run_len`,`serial_len`,`ekor`,`kode_toko`) VALUES"]
    for i, row in enumerate(out):
        new.append(row + (',' if i < total - 1 else ');'))
    body = '\n'.join(new) + '\nCOMMIT;\n'
    with open(DUMP, 'w', encoding='utf-8') as fh:
        fh.write(body)
    with gzip.open(DUMP + '.gz', 'wt', encoding='utf-8') as gz:
        gz.write(body)
    # distribusi kode (verifikasi cepat)
    from collections import Counter
    dist = Counter(r.rsplit(",'", 1)[1].rstrip("')" + "'") for r in out[:0])
    cnt = Counter(re.search(r",'([A-Za-z0-9]+)'\)$", r).group(1) for r in out)
    print('distribusi kode (atas 5):', cnt.most_common(5))
    print('OK →', DUMP, 'dan .gz')

if __name__ == '__main__':
    main()
