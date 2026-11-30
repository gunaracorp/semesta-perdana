#!/usr/bin/env python3
"""Fixture uji Jalur B: tiruan database v5 (11 kolom, TANPA kode_toko).
Menghasilkan database/_test-v5-oldstyle.sql:
  1. CREATE TABLE old-style (schema.sql dikurangi kolom kode_toko + idx_kode_toko)
  2. 2000 baris pertama dataset (11 kolom, urutan asli)
Jalankan: python3 scripts/sp_make_oldstyle_fixture.py
"""
import os, sqlite3

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
schema = open(os.path.join(ROOT, 'database', 'schema.sql'), encoding='utf-8').read()
old_schema = '\n'.join(l for l in schema.splitlines()
                       if 'kode_toko' not in l and 'idx_kode_toko' not in l)
# penyaringan baris KEY terakhir meninggalkan koma liar sebelum ') ENGINE' — rapikan
old_schema = old_schema.replace(',\n) ENGINE', '\n) ENGINE')
assert 'kode_toko' not in old_schema, 'skema v5 harus tanpa kode_toko'
assert ',\n) ENGINE' not in old_schema and 'CREATE TABLE IF NOT EXISTS `numbers`' in old_schema

db = sqlite3.connect(os.path.join(ROOT, 'database', 'numbers.sqlite'))
rows = db.execute('SELECT nomor, harga_sumber, status, kategori FROM numbers ORDER BY id LIMIT 2000').fetchall()
db.close()
assert len(rows) == 2000

out = ['-- FIXTURE UJI: tiruan database v5 (11 kolom, tanpa kode_toko)', 'SET NAMES utf8mb4;',
       old_schema, 'START TRANSACTION;',
       "INSERT INTO `numbers` (`nomor`,`harga`,`status`,`umur_hari`,`operator`,`cat_primary`,`cats`,`run_d`,`run_len`,`serial_len`,`ekor`) VALUES"]
tuples = ["('%s',%d,'%s',0,'TELKOMSEL','%s','%s','6',4,1,NULL)" % (
              nomor, harga, status, (kat.split('|') or [''])[0], kat)
          for nomor, harga, status, kat in rows]
out.append(',\n'.join(tuples) + ';')
out.append('COMMIT;')
open(os.path.join(ROOT, 'database', '_test-v5-oldstyle.sql'), 'w', encoding='utf-8').write('\n'.join(out) + '\n')
print('fixture OK: 2000 baris v5-style → database/_test-v5-oldstyle.sql')
