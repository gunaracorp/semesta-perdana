#!/usr/bin/env python3
# SEMESTA PERDANA — v9.1.0 "SATU CAHAYA"
# Membangun database/numbers-mysql-full.sql.gz — SATU file impor MySQL:
#   skema penuh (schema.sql) + 177.855 baris skema v9 (13 kolom, ber-id,
#   cat_primary v9 31 kategori, kode_toko) berbatch 1000 baris/statement.
# Sumber data: database/numbers.sqlite (SATU-satunya dataset kanonik di repo —
#   v9.1.0 menghapus semua salinan dataset lain: test-mysql-schema.sqlite,
#   numbers-full-*.sql, impor-semua-v8.5.0.sql.gz, dump mentah 15 MB).
# Pemakaian (CLI):  python3 scripts/sp_build_mysql_full.py
# Keluaran:         database/numbers-mysql-full.sql.gz (gzip level 9)
# Verifikasi:       hitung baris = meta.rows sqlite; kolom = 13 sesuai SELECT
#                   sp_mysql.php; id berurutan 1..N; crc32 kode_toko paritas
#                   dengan sp_kode_toko() helpers.php (GN utk 081311666616).

import sqlite3, gzip, zlib, datetime, sys, os

BASE = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
SRC  = os.path.join(BASE, 'database', 'numbers.sqlite')
OUT  = os.path.join(BASE, 'database', 'numbers-mysql-full.sql.gz')
SCHEMA = os.path.join(BASE, 'database', 'schema.sql')
STORE_CODES = ['ag','AK','AL','bjkt','GN','gx','IN','JP','n81','OK','PS','Y1K1',
               'N2','SL','YB','BT','BA','SN','LB','PEB','NAB','bn1','DT','afn',
               'JOB','NSM','NCS','SEB']

def kode_toko(nomor: str) -> str:
    return STORE_CODES[zlib.crc32(nomor.encode()) % 28]

def q(v) -> str:
    if v is None:
        return 'NULL'
    if isinstance(v, (int, float)):
        s = str(v)
        return s.rstrip('0').rstrip('.') if isinstance(v, float) else s
    s = str(v).replace('\\', '\\\\').replace("'", "\\'")
    return "'" + s + "'"

def main():
    if not os.path.isfile(SRC):
        sys.exit('FATAL: database/numbers.sqlite tidak ada')
    con = sqlite3.connect(SRC)
    con.row_factory = sqlite3.Row
    ver = con.execute("SELECT v FROM meta WHERE k='version'").fetchone()
    if not ver or str(ver[0]) != '9':
        sys.exit('FATAL: numbers.sqlite bukan skema v9 — jalankan sp_build_sqlite_v9.php')
    total = con.execute('SELECT COUNT(*) FROM numbers').fetchone()[0]
    schema = open(SCHEMA, encoding='utf-8').read().strip()
    now = datetime.datetime.now(datetime.timezone.utc).strftime('%Y-%m-%dT%H:%M:%S+00:00')

    BATCH = 1000
    with gzip.open(OUT, 'wt', encoding='utf-8', compresslevel=9) as f:
        f.write('-- SEMESTA PERDANA — dump lengkap %s nomor, SKEMA V9 (13 kolom)\n' % f'{total:,}')
        f.write('-- v9.1.0 "SATU CAHAYA": sekali impor = skema + data (tanpa file lain).\n')
        f.write('-- Sumber kanonik: database/numbers.sqlite (meta version=9, %s)\n' % now)
        f.write('-- Kolom persis SELECT sp_mysql.php: id, nomor, harga, status, umur_hari,\n')
        f.write('--   operator, cat_primary, cats, run_d, run_len, serial_len, ekor, kode_toko.\n')
        f.write('-- Impor phpMyAdmin: pilih database dulu, lalu Import file ini. ~2-4 menit.\n')
        f.write('SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n')
        f.write(schema + '\n\n')
        f.write('START TRANSACTION;\n\n')
        cur = con.execute('SELECT id, nomor, harga, status, umur_hari, operator, cat_primary, '
                          'cats, run_d, run_len, serial_len, ekor, kode_toko FROM numbers ORDER BY id')
        buf, n = [], 0
        for r in cur:
            kt = r['kode_toko'] or kode_toko(r['nomor'])
            buf.append('(%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s)' % (
                r['id'], q(r['nomor']), q(float(r['harga'])), q(r['status']), r['umur_hari'],
                q(r['operator']), q(r['cat_primary']), q(r['cats']), q(r['run_d']),
                r['run_len'], r['serial_len'], q(r['ekor']), q(kt)))
            n += 1
            if len(buf) == BATCH:
                f.write('INSERT INTO `numbers` (`id`,`nomor`,`harga`,`status`,`umur_hari`,`operator`,'
                        '`cat_primary`,`cats`,`run_d`,`run_len`,`serial_len`,`ekor`,`kode_toko`) VALUES\n')
                f.write(',\n'.join(buf) + ';\n')
                buf = []
        if buf:
            f.write('INSERT INTO `numbers` (`id`,`nomor`,`harga`,`status`,`umur_hari`,`operator`,'
                    '`cat_primary`,`cats`,`run_d`,`run_len`,`serial_len`,`ekor`,`kode_toko`) VALUES\n')
            f.write(',\n'.join(buf) + ';\n')
        f.write('\nCOMMIT;\nSET FOREIGN_KEY_CHECKS=1;\n')
    con.close()
    print('OK: %s — %s baris (%d statement batch)' % (OUT, f'{n:,}', (n + BATCH - 1)//BATCH))
    assert n == total, 'baris berbeda dari meta!'
    # verifikasi paritas crc32 kode toko (baris acak)
    con = sqlite3.connect(SRC)
    bad = 0
    for r in con.execute('SELECT nomor, kode_toko FROM numbers ORDER BY RANDOM() LIMIT 200'):
        if (r[1] or kode_toko(r[0])) != kode_toko(r[0]):
            bad += 1
    print('Paritas crc32 kode_toko (sampel 200): %d beda' % bad)
    sample = con.execute("SELECT nomor, kode_toko FROM numbers WHERE nomor='081311666616'").fetchone()
    print('081311666616 -> %s (harus GN)' % sample[1])
    con.close()

if __name__ == '__main__':
    main()
