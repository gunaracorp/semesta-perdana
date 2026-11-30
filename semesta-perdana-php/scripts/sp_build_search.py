#!/usr/bin/env python3
"""SEMESTA PERDANA — sp_build_search.py (v8.2.0)
Rebuild index pencarian instan client-side assets/search/ dari dump lengkap
database/numbers-mysql-full.sql (177.855 nomor — dataset resmi
basmallahperdana.com). Baris chunk: [id, nomor, op, [kategori…], harga_jual,
status, path] — harga_jual = markup berjenjang yang sama dengan helpers.php.

Jalankan dari root repo:  python3 scripts/sp_build_search.py
"""
import json, math, os, re

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
DUMP = os.path.join(ROOT, 'database', 'numbers-mysql-full.sql')
OUT = os.path.join(ROOT, 'assets', 'search')
CHUNK = 2000

MARKUP_CATS = [('ekor88', 20), ('kembar', 12), ('pasangan', 10), ('berurutan', 8), ('tahun', 6)]
OP_SLUG = {'TELKOMSEL': 'telkomsel', 'XL': 'xl', 'AXIS': 'axis', 'INDOSAT': 'indosat',
           'TRI': 'tri', 'SMARTFREN': 'smartfren'}

def harga_jual(harga, cats):
    for cat, p in MARKUP_CATS:
        if cat in cats:
            return int(math.ceil(harga * (100 + p) / 100000) * 1000)
    return int(math.ceil(harga * 105 / 100000) * 1000)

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

def kode_of(nomor, ada):
    if ada:
        return ada
    return CODES[_z.crc32(nomor.encode()) % len(CODES)]

with open(os.path.join(ROOT, 'config.php'), encoding='utf-8') as _c:
    CODES = re.findall(r"'([^']+)'", re.search(
        r"'store_codes'\s*=>\s*\[(.*?)\]", _c.read(), re.S).group(1))

def main():
    os.makedirs(OUT, exist_ok=True)
    for old in os.listdir(OUT):
        os.remove(os.path.join(OUT, old))
    chunks, cur = [], []
    idx_meta = {'meta': {}, 'chunks': []}
    total = 0

    def flush():
        nonlocal cur
        if not cur:
            return
        name = 'chunk-%04d.json' % (len(chunks))
        with open(os.path.join(OUT, name), 'w', encoding='utf-8') as fh:
            json.dump(cur, fh, ensure_ascii=False, separators=(',', ':'))
        idx_meta['chunks'].append(name)
        chunks.append(name)
        cur = []

    with open(DUMP, encoding='utf-8', errors='replace') as fh:
        for line in fh:
            if not line.startswith("('"):
                continue
            m = ROW_RE.match(line.rstrip().rstrip(',').rstrip(';'))
            if not m:
                continue
            (nomor, harga, status, umur, op, pri, cats, run_d, run_len, serial_len, ekor, kode) = m.groups()
            total += 1
            cat_list = cats.split('|') if cats else []
            row = [total, nomor, op, cat_list,
                   harga_jual(int(harga), cat_list), status,
                   '/nomor/%d/%s' % (total, fnum(nomor).replace(' ', '-')),
                   kode_of(nomor, kode)]
            cur.append(row)
            if len(cur) >= CHUNK:
                flush()
    flush()

    idx_meta['meta'] = {'total': total, 'chunk': CHUNK, 'chunks': len(chunks),
                        'kolom': ['id', 'nomor', 'op', 'kategori', 'harga_jual', 'status', 'path', 'kode']}
    with open(os.path.join(OUT, 'index.json'), 'w', encoding='utf-8') as fh:
        json.dump(idx_meta, fh, ensure_ascii=False, separators=(',', ':'))
    print(f'search: {total} nomor → {len(chunks)} chunk di {OUT}')
    print(f'contoh row1: {json.dumps(cur[0] if cur else [], ensure_ascii=False)[:120]}')

if __name__ == '__main__':
    main()
