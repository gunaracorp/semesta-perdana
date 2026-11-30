#!/usr/bin/env python3
"""SEMESTA PERDANA — sp_build_sqlite.py (v8.2.0)
Rebuild database/numbers.sqlite (lapisan akselerasi/paritas sp_db.php) dan
database/test-mysql-schema.sqlite (UJI LOKAL jalur MySQL via SP_MYSQL_TEST_DSN)
dari dump lengkap database/numbers-mysql-full.sql (177.855 nomor, kolom
praterkomputasi — dibangun dari dataset resmi basmallahperdana.com).

- harga_jual dihitung dengan aturan markup berjenjang yang SAMA dengan
  helpers.php (sp_markup_pct + pembulatan ribuan ke atas).
- id mengikuti urutan dump = urutan AUTO_INCREMENT MySQL (1..177855).

Jalankan dari root repo:  python3 scripts/sp_build_sqlite.py
"""
import math, os, re, sqlite3, sys

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
DUMP = os.path.join(ROOT, 'database', 'numbers-mysql-full.sql')

# markup berjenjang — persis config.php 'markup'
MARKUP_DEFAULT = 5
MARKUP_CATS = [('ekor88', 20), ('kembar', 12), ('pasangan', 10), ('berurutan', 8), ('tahun', 6)]

def harga_jual(harga, cats):
    pct = MARKUP_DEFAULT
    for cat, p in MARKUP_CATS:          # urutan iterasi = urutan config → ekor88 dulu
        if cat in cats:
            pct = p
            break
    if pct <= 0:
        return int(harga)
    return int(math.ceil(harga * (100 + pct) / 100000) * 1000)  # ribuan ke atas

def fnum(n):
    if len(n) == 12: return n[0:4] + ' ' + n[4:8] + ' ' + n[8:]
    if len(n) == 11: return n[0:4] + ' ' + n[4:7] + ' ' + n[7:]
    out, i = [], 0
    while i < len(n):
        out.append(n[i:i+4]); i += 4
    return ' '.join(out)

ROW_RE = re.compile(
    r"\('([^']+)',(\d+),'([A-Z]+)',(\d+),'([^']*)','([^']*)','([^']*)','([^']*)',(\d+),(\d+),(NULL|'[^']*')(?:,'([^']*)')?\)")

import zlib as _z
with open(os.path.join(ROOT, 'config.php'), encoding='utf-8') as _c:
    CODES = re.findall(r"'([^']+)'", re.search(
        r"'store_codes'\s*=>\s*\[(.*?)\]", _c.read(), re.S).group(1))

def parse_dump(path):
    with open(path, encoding='utf-8', errors='replace') as fh:
        for line in fh:
            if not line.startswith("('"):
                continue
            m = ROW_RE.match(line.rstrip().rstrip(',').rstrip(';'))
            if not m:
                continue
            (nomor, harga, status, umur, op, pri, cats, run_d, run_len, serial_len, ekor, kode) = m.groups()
            yield dict(
                nomor=nomor, harga=int(harga), status=status, umur_hari=int(umur),
                operator=op, cat_primary=pri, cats=cats.split('|') if cats else [],
                run_d=run_d, run_len=int(run_len), serial_len=int(serial_len),
                ekor=(ekor[1:-1] if ekor != 'NULL' else None),
                kode=kode if kode else CODES[_z.crc32(nomor.encode()) % len(CODES)],
            )

def main():
    rows = list(parse_dump(DUMP))
    total = len(rows)
    print(f'dump terbaca: {total} baris')
    if total < 100000:
        print('PERINGATAN: dump tampak tidak lengkap'); sys.exit(1)

    # a) numbers.sqlite — skema lama (sp_db.php): id, nomor, operator, kategori, status, harga_sumber, harga_jual
    p1 = os.path.join(ROOT, 'database', 'numbers.sqlite')
    if os.path.exists(p1):
        os.remove(p1)
    db = sqlite3.connect(p1)
    db.execute('CREATE TABLE numbers (id INTEGER PRIMARY KEY, nomor TEXT, operator TEXT, '
               'kategori TEXT, status TEXT, harga_sumber INTEGER, harga_jual INTEGER, kode_toko TEXT)')
    for i, r in enumerate(rows, start=1):
        hj = harga_jual(r['harga'], r['cats'])
        db.execute('INSERT INTO numbers VALUES (?,?,?,?,?,?,?,?)',
                   (i, r['nomor'], r['operator'], '|'.join(r['cats']), r['status'], r['harga'], hj, r['kode']))
    db.commit(); db.close()
    print(f'numbers.sqlite: {total} baris → {p1}')

    # b) test-mysql-schema.sqlite — skema persis MySQL (uji SP_MYSQL_TEST_DSN lokal)
    p2 = os.path.join(ROOT, 'database', 'test-mysql-schema.sqlite')
    if os.path.exists(p2):
        os.remove(p2)
    db = sqlite3.connect(p2)
    db.execute("CREATE TABLE numbers (id INTEGER PRIMARY KEY, nomor TEXT NOT NULL UNIQUE, "
               "harga INTEGER NOT NULL, status TEXT NOT NULL, umur_hari INTEGER NOT NULL, "
               "operator TEXT NOT NULL DEFAULT '', cat_primary TEXT NOT NULL DEFAULT '', "
               "cats TEXT NOT NULL DEFAULT '', run_d TEXT NOT NULL DEFAULT '', "
               "run_len INTEGER NOT NULL DEFAULT 1, serial_len INTEGER NOT NULL DEFAULT 1, ekor TEXT, "
               "kode_toko TEXT NOT NULL DEFAULT '')")
    for i, r in enumerate(rows, start=1):
        db.execute('INSERT INTO numbers VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
                   (i, r['nomor'], r['harga'], r['status'], r['umur_hari'], r['operator'],
                    r['cat_primary'], '|'.join(r['cats']), r['run_d'], r['run_len'],
                    r['serial_len'], r['ekor'], r['kode']))
    db.commit(); db.close()
    print(f'test-mysql-schema.sqlite: {total} baris → {p2}')
    print(f'contoh harga_jual row1: sumber {rows[0]["harga"]:,} → jual {harga_jual(rows[0]["harga"], rows[0]["cats"]):,}')

if __name__ == '__main__':
    main()
