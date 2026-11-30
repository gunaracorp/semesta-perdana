#!/usr/bin/env python3
"""SEMESTA PERDANA — sp_build_search.py (v9.0.0 "PRISMA NUSA")
Rebuild index pencarian instan client-side assets/search/ dari
database/numbers.sqlite v9 (177.855 nomor — skema pola penuh v9).

Baris chunk v9: [id, nomor, op, [kategori…], harga_jual, status, path,
kode_toko, cat_primary] — kolom ke-9 BARU (backward-compatible: index lama
kolom 0-7 tidak berubah). harga_jual = markup berjenjang yang sama dengan
helpers.php (config.markup). Kategori & primary = hasil engine v9 saat
builder SQLite dijalankan — satu sumber kebenaran.

Jalankan dari root repo:  python3 scripts/sp_build_search.py
"""
import json, math, os, sqlite3

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
DB = os.path.join(ROOT, 'database', 'numbers.sqlite')
OUT = os.path.join(ROOT, 'assets', 'search')
CHUNK = 2000

MARKUP_CATS = [('ekor88', 20), ('kembar', 12), ('pasangan', 10), ('berurutan', 8), ('tahun', 6)]
OP_SLUG = {'TELKOMSEL': 'telkomsel', 'XL': 'xl', 'AXIS': 'axis', 'INDOSAT': 'indosat',
           'TRI': 'tri', 'SMARTFREN': 'smartfren'}
DEFAULT_PCT = 5  # config.markup.default


def harga_jual(harga, cats):
    for cat, p in MARKUP_CATS:
        if cat in cats:
            return int(math.ceil(harga * (100 + p) / 100000) * 1000)
    return int(math.ceil(harga * (100 + DEFAULT_PCT) / 100000) * 1000)


def fnum(n):
    if len(n) == 12: return n[0:4] + ' ' + n[4:8] + ' ' + n[8:]
    if len(n) == 11: return n[0:4] + ' ' + n[4:7] + ' ' + n[7:]
    out, i = [], 0
    while i < len(n):
        out.append(n[i:i+4]); i += 4
    return ' '.join(out)


def main():
    if not os.path.isfile(DB):
        raise SystemExit('FATAL: ' + DB + ' tidak ada — jalankan dulu: php scripts/sp_build_sqlite_v9.php')
    con = sqlite3.connect('file:' + DB + '?mode=ro', uri=True)
    ver = con.execute("SELECT v FROM meta WHERE k='version'").fetchone()
    if not ver or str(ver[0]) != '9':
        raise SystemExit('FATAL: numbers.sqlite bukan skema v9 (versi=' + repr(ver) + ')')
    total_db = con.execute('SELECT COUNT(*) FROM numbers').fetchone()[0]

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
        fn = 'chunk-%04d.json' % len(chunks)
        with open(os.path.join(OUT, fn), 'w', encoding='utf-8') as f:
            json.dump(cur, f, ensure_ascii=False, separators=(',', ':'))
        chunks.append(fn)
        cur = []

    cur_status = {}
    cur_primary = {}
    st = con.execute('SELECT id, nomor, harga, status, operator, cats, cat_primary, kode_toko FROM numbers ORDER BY id')
    for (rid, nomor, harga, status, op, cats_s, pri, kode) in st:
        nomor = ''.join(ch for ch in str(nomor) if ch.isdigit())
        if not nomor:
            continue
        cats = [c for c in str(cats_s).split('|') if c]
        pri = str(pri) if pri else (cats[0] if cats else '')
        status = (status or 'AVAILABLE').strip() or 'AVAILABLE'
        kode = (kode or '').strip()
        row = [int(rid), nomor, str(op), cats, harga_jual(float(harga), cats), status,
               '/nomor/%d/%s' % (int(rid), fnum(nomor).replace(' ', '-')), kode, pri]
        cur.append(row)
        total += 1
        cur_status[status] = cur_status.get(status, 0) + 1
        cur_primary[pri] = cur_primary.get(pri, 0) + 1
        if len(cur) >= CHUNK:
            flush()
    flush()
    con.close()

    idx_meta['meta'] = {
        'total': total,
        'chunk': CHUNK,
        'chunks': len(chunks),
        'kolom': ['id', 'nomor', 'op', 'cats', 'harga_jual', 'status', 'path', 'kode', 'primary'],
        'versi': '9.0.0',
        'sumber': 'database/numbers.sqlite (skema v9)',
        'status': cur_status,
        'primary': cur_primary,
    }
    idx_meta['chunks'] = chunks
    with open(os.path.join(OUT, 'index.json'), 'w', encoding='utf-8') as f:
        json.dump(idx_meta, f, ensure_ascii=False, indent=1)
    print('chunk terulis : %d' % len(chunks))
    print('total baris   : %d (DB: %d)' % (total, total_db))
    print('status        :', json.dumps(cur_status))
    if total != total_db:
        raise SystemExit('FATAL: jumlah baris chunk != jumlah DB')
    print('OK — assets/search/ v9 siap (kolom 9 = cat_primary).')


if __name__ == '__main__':
    main()
