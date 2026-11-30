#!/usr/bin/env python3
"""SEMESTA PERDANA — sp_build_mysql_full.py (v8.5.1)
Membangun database/numbers-mysql-full.sql (12 kolom + kode_toko) dan
database/impor-semua-v8.5.0.sql.gz (schema + data, satu file).

SUMBER: database/test-mysql-schema.sqlite — hasil build v8.5.0 yang terbukti
177.855 baris lengkap (dibangun langsung dari dump asli; satu baris
'08999999112' yang pernah gagal diparse regex SQL kini ikut terbawa).
Urutan baris = id = posisi asli dataset, sehingga id/nomor/URL identik dgn
komit v8.5.0 yang sudah di-push.

FORMAT KELUARAN (v8.5.1): INSERT BERBATCH 1.000 baris/statement (~95KB).
Dump lama = SATU INSERT 17MB → menabrak max_allowed_packet (umumnya 16M di
shared cPanel) dan memicu timeout phpMyAdmin — penyebab gagal import user.

Jalankan dari root repo:  python3 scripts/sp_build_mysql_full.py
"""
import gzip, os, re, sqlite3, sys, zlib

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SRC = os.path.join(ROOT, 'database', 'test-mysql-schema.sqlite')
DUMP = os.path.join(ROOT, 'database', 'numbers-mysql-full.sql')
CFG = os.path.join(ROOT, 'config.php')
BATCH = 1000

def load_codes():
    s = open(CFG, encoding='utf-8').read()
    m = re.search(r"'store_codes'\s*=>\s*\[(.*?)\]", s, re.S)
    if not m:
        print('FATAL: store_codes tidak ditemukan di config.php'); sys.exit(1)
    codes = re.findall(r"'([^']+)'", m.group(1))
    if len(codes) != 28:
        print(f'FATAL: jumlah kode {len(codes)} ≠ 28'); sys.exit(1)
    return codes

def q(v):
    """SQL literal: NULL → NULL, selain itu string ter-quote (tanpa kutip dalam)."""
    if v is None:
        return 'NULL'
    return "'" + str(v).replace('\\', '\\\\').replace("'", "\\'") + "'"

def main():
    codes = load_codes()
    if not os.path.exists(SRC):
        print('FATAL: sumber test-mysql-schema.sqlite tidak ada — jalankan sp_build_sqlite.py dulu'); sys.exit(1)
    db = sqlite3.connect(SRC)
    rows = db.execute('SELECT nomor, harga, status, umur_hari, operator, cat_primary, cats, '
                      'run_d, run_len, serial_len, ekor, kode_toko FROM numbers ORDER BY id').fetchall()
    db.close()
    total = len(rows)
    if total < 100000:
        print(f'FATAL: sumber hanya {total} baris'); sys.exit(1)
    odd = [r for r in rows if r[0] == '08999999112']
    print(f'sumber: {total} baris (baris uji "08999999112": {"ADA ✓" if odd else "HILANG ✗"})')

    vals = []
    for (nomor, harga, status, umur, op, pri, cats, run_d, run_len, serial_len, ekor, kode) in rows:
        kode = kode if kode else codes[zlib.crc32(nomor.encode()) % len(codes)]
        vals.append("(%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s)" % (
            q(nomor), int(harga), q(status), int(umur), q(op), q(pri), q(cats),
            q(run_d if run_d is not None else ''), int(run_len), int(serial_len),
            q(ekor), q(kode)))
    assert len(vals) == total

    hdr = "INSERT INTO `numbers` (`nomor`,`harga`,`status`,`umur_hari`,`operator`,`cat_primary`,`cats`,`run_d`,`run_len`,`serial_len`,`ekor`,`kode_toko`) VALUES"
    body = ['-- SEMESTA PERDANA — dump lengkap 177.855 nomor + kode_toko (v8.5.1)',
            '-- INSERT berbatch 1000 baris/statement agar lolos max_allowed_packet & anti timeout.',
            'SET NAMES utf8mb4;', 'START TRANSACTION;', '']
    for b0 in range(0, total, BATCH):
        body.append(hdr)
        body.append(',\n'.join(vals[b0:b0 + BATCH]) + ';')
        body.append('')
    body.append('COMMIT;')
    text = '\n'.join(body) + '\n'
    with open(DUMP, 'w', encoding='utf-8') as fh:
        fh.write(text)
    with gzip.open(DUMP + '.gz', 'wt', encoding='utf-8', compresslevel=9) as gz:
        gz.write(text)

    schema = open(os.path.join(ROOT, 'database', 'schema.sql'), encoding='utf-8').read()
    allin = ('-- SEMESTA PERDANA — IMPOR SEMUA v8.5.1 (schema.sql + data 177.855 nomor + kode_toko)\n'
             '-- Untuk DATABASE BARU (Jalur A). Untuk DB lama v5 pakai upgrade-v5-ke-v85.sql.\n'
             + schema.rstrip() + '\n\n' + '\n'.join(body[4:]).rstrip() + '\n')
    with gzip.open(os.path.join(ROOT, 'database', 'impor-semua-v8.5.0.sql.gz'), 'wt',
                   encoding='utf-8', compresslevel=9) as gz:
        gz.write(allin)

    from collections import Counter
    cnt = Counter(re.search(r",'([A-Za-z0-9]+)'\)$", r).group(1) for r in vals)
    print('distribusi kode (atas 5):', cnt.most_common(5))
    print(f'OK → {DUMP} + .gz + impor-semua-v8.5.0.sql.gz  ({(total + BATCH - 1) // BATCH} statement)')

if __name__ == '__main__':
    main()
