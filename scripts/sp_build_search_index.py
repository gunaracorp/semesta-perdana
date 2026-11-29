#!/usr/bin/env python3
"""Hari 60 Worklog-99 (v4.60.0): pembangun indeks pencarian instan client-side.
Chunked agar sanggup naik ke 177 ribu nomor: chunk 2000 item → 89 berkas.
Sumber data: port engine (load_index) — SATU sumber kebenaran dgn aplikasi;
harga_jual dihitung DI BUILDER (markup integer identik PHP). Jalankan ulang
setiap sinkronisasi mingguan (bisa dihook workflow sync)."""
import os
import json, math, os, re, sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from sp_engine_port import load_index

APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'semesta-perdana-php')
MARKUP = {'default': 5, 'cats': {'ekor88': 20, 'kembar': 12, 'pasangan': 10, 'berurutan': 8, 'tahun': 6}}
CHUNK = 2000

def disp(p, cats):
    for c, pct in MARKUP['cats'].items():
        if c in cats:
            p_ct = pct
            break
    else:
        p_ct = MARKUP['default']
    p = int(p)
    return p if p_ct <= 0 else int(math.ceil(p * (100 + p_ct) / 100000) * 1000)

def fnum(n):
    if len(n) == 12:
        return n[:4] + ' ' + n[4:8] + ' ' + n[8:]
    if len(n) == 11:
        return n[:4] + ' ' + n[4:7] + ' ' + n[7:]
    return re.sub(r'(\d{4})(?=\d)', r'\1 ', n)

def main():
    idx = load_index()
    out_dir = os.path.join(APP, 'assets', 'search')
    os.makedirs(out_dir, exist_ok=True)
    items = []
    for x in idx:
        items.append([
            int(x['id']), x['n'], x['op'], x['cats'],
            disp(x['p'], x['cats']), x['s'],
            '/nomor/' + str(int(x['id'])) + '/' + fnum(x['n']).replace(' ', '-'),
        ])
    chunks = []
    for i in range(0, len(items), CHUNK):
        fn = f"chunk-{i // CHUNK:04d}.json"
        with open(os.path.join(out_dir, fn), 'w', encoding='utf-8') as f:
            json.dump(items[i:i + CHUNK], f, ensure_ascii=False, separators=(',', ':'))
        chunks.append(fn)
    meta = {
        'meta': {
            'total': len(items), 'chunk': CHUNK, 'chunks': len(chunks),
            'kolom': ['id', 'nomor', 'op', 'kategori', 'harga_jual', 'status', 'path'],
        },
        'chunks': chunks,
    }
    with open(os.path.join(out_dir, 'index.json'), 'w', encoding='utf-8') as f:
        json.dump(meta, f, ensure_ascii=False, separators=(',', ':'))
    print(f"indeks: {len(items)} nomor → {len(chunks)} chunk ({CHUNK}/chunk) → assets/search/")

if __name__ == '__main__':
    main()
