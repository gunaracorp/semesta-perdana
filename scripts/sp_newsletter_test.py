#!/usr/bin/env python3
"""Hari 81 Worklog-99: uji newsletter — unggulan data nyata, harga markup,
artikel, struktur email, unsubscribe."""
import os
import json, math, re, sys
sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__))))
from sp_engine_port import load_index
APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "semesta-perdana-php")
MARKUP = {'default': 5, 'cats': {'ekor88': 20, 'kembar': 12, 'pasangan': 10, 'berurutan': 8, 'tahun': 6}}
def disp(p, cats):
    for c, pct in MARKUP['cats'].items():
        if c in cats: p_ct = pct; break
    else: p_ct = MARKUP['default']
    return int(p) if p_ct <= 0 else int(math.ceil(int(p) * (100 + p_ct) / 100000)) * 1000
gagal = []
def cek(n, ok, info=""):
    print(("✓" if ok else "✗"), n, info)
    if not ok: gagal.append(n)
h = open(f"{APP}/docs/newsletter/newsletter-2027-02.html", encoding='utf-8').read()
idx = [x for x in load_index() if x['s'] == 'AVAILABLE']
meta = json.load(open(f"{APP}/docs/newsletter/latest.json", encoding='utf-8'))
cek("5 nomor unggulan", len(meta['unggulan']) == 5)
ok = all(any(x['id'] == u['id'] and x['s'] == 'AVAILABLE' for x in idx) and u['harga'] == disp(next(x for x in idx if x['id'] == u['id'])['p'], next(x for x in idx if x['id'] == u['id'])['cats']) for u in meta['unggulan'])
cek("unggulan = nomor AVAILABLE nyata + harga markup benar", ok)
cek("harga tertera di HTML", all(f"Rp {u['harga']:,}".replace(',', '.') in h for u in meta['unggulan']))
cek("tautan nomor absolut dgn slug fnum", all(re.search(r"https://semestaperdana\.web\.id/nomor/\d+/[\d-]+", h) for _ in [0]) and h.count('https://semestaperdana.web.id/nomor/') >= 5)
arts = json.load(open(f"{APP}/data/artikel/index.json", encoding='utf-8'))['artikel']
cek("2 artikel terbaru nyata", len(meta['artikel']) == 2 and all(f"/artikel/{a['slug']}" in h for a in arts[:2]))
cek("catatan berhenti berlangganan", 'BERHENTI' in h)
cek("inline CSS (tabel, tanpa link/script)", '<table' in h and 'style=' in h and '<link' not in h and '<script' not in h)
cek("CTA katalog + disclaimer WA", '/katalog' in h and 'WhatsApp admin' in h)
print("HASIL:", "LOLOS ✓" if not gagal else f"GAGAL {gagal}")
sys.exit(1 if gagal else 0)
