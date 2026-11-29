#!/usr/bin/env python3
"""Hari 61 Worklog-99 (v4.61.0): pembangun database/numbers.sqlite (opsional).
Sumber: port engine (satu kebenaran dengan aplikasi). SQLite = PERCEPATAN
opsional untuk query kompleks; aplikasi tetap berjalan penuh dari CSV bila
berkas ini tidak ada (fallback JSON, 'jangan patah'). Jalankan ulang tiap sync."""
import os, sqlite3, sys
import math

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from sp_engine_port import load_index

APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'semesta-perdana-php')
MARKUP = {'default': 5, 'cats': {'ekor88': 20, 'kembar': 12, 'pasangan': 10, 'berurutan': 8, 'tahun': 6}}

def disp(p, cats):
    for c, pct in MARKUP['cats'].items():
        if c in cats:
            p_ct = pct
            break
    else:
        p_ct = MARKUP['default']
    p = int(p)
    return p if p_ct <= 0 else int(math.ceil(p * (100 + p_ct) / 100000) * 1000)

import math

def main():
    idx = load_index()
    os.makedirs(os.path.join(APP, 'database'), exist_ok=True)
    db = os.path.join(APP, 'database', 'numbers.sqlite')
    if os.path.exists(db):
        os.remove(db)
    con = sqlite3.connect(db)
    con.executescript("""
        CREATE TABLE numbers (
            id INTEGER PRIMARY KEY,
            nomor TEXT NOT NULL,
            operator TEXT NOT NULL,
            kategori TEXT NOT NULL,
            status TEXT NOT NULL,
            harga_sumber INTEGER NOT NULL,
            harga_jual INTEGER NOT NULL
        );
        CREATE INDEX idx_status ON numbers(status);
        CREATE INDEX idx_nomor ON numbers(nomor);
    """)
    rows = [(int(x['id']), x['n'], x['op'], '|'.join(x['cats']), x['s'],
             int(x['p']), disp(x['p'], x['cats'])) for x in idx]
    con.executemany('INSERT INTO numbers VALUES (?,?,?,?,?,?,?)', rows)
    con.commit()
    n = con.execute('SELECT COUNT(*) FROM numbers').fetchone()[0]
    per = dict(con.execute('SELECT status, COUNT(*) FROM numbers GROUP BY status').fetchall())
    con.close()
    print(f"sqlite: {n} baris → database/numbers.sqlite ({os.path.getsize(db)//1024} KB) | per status: {per}")

if __name__ == '__main__':
    main()
