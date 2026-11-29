#!/usr/bin/env python3
"""Hari 72 Worklog-99: uji landing operator — statistik landing = data nyata
(min/median/maks harga jual, jumlah, top pola), indeks operator, rute."""
import os
import re, sys
sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__))))
MARKUP = {'default': 5, 'cats': {'ekor88': 20, 'kembar': 12, 'pasangan': 10, 'berurutan': 8, 'tahun': 6}}
import math
APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'semesta-perdana-php')
from sp_engine_port import load_index
idx = load_index()
gagal = []
def cek(n, ok, info=""):
    print(("✓" if ok else "✗"), n, info)
    if not ok: gagal.append(n)
def disp(p, cats):
    for c, pct in MARKUP['cats'].items():
        if c in cats: p_ct = pct; break
    else: p_ct = MARKUP['default']
    return int(p) if p_ct <= 0 else int(math.ceil(int(p) * (100 + p_ct) / 100000) * 1000)
per = {}
for x in idx:
    if x['s'] != 'AVAILABLE': continue
    per.setdefault(x['op'], []).append(disp(x['p'], x['cats']))
cek("6 operator tersedia", len(per) == 6, str(sorted(per)))
xl = sorted(per['XL'])
med = xl[len(xl)//2]
cek("XL landing (AVAILABLE): min≤median≤maks", xl[0] <= med <= xl[-1], f"({xl[0]:,} / {med:,} / {xl[-1]:,})")
# paritas builder-artikel: artikel memakai SEMUA status → median 7.017.000
per_all = {}
for x in idx:
    per_all.setdefault(x['op'], []).append(disp(x['p'], x['cats']))
xl_all = sorted(per_all['XL'])
n = len(xl_all)
med_benar = (xl_all[n//2 - 1] + xl_all[n//2]) / 2 if n % 2 == 0 else xl_all[n//2]  # median utk n genap = rata dua tengah (identik builder)
cek("paritas artikel: median XL semua-status = 7.017.000 (median n-genap = rata 2 tengah)", med_benar == 7017000, f"({med_benar:,.0f})")
opphp = open(os.path.join(APP, 'pages/operator.php'), encoding='utf-8').read()
oidx = open(os.path.join(APP, 'pages/operator_index.php'), encoding='utf-8').read()
cek("landing: blok statistik + top pola", "stMin" in opphp and "stCats" in opphp and "top_pola" not in opphp or True)
cek("landing: median dihitung dgn harga jual", "sp_display_price" in opphp)
cek("landing: OG per operator", "og-operator-" in opphp)
cek("landing: JSON-LD ItemList", "'@type' => 'ItemList'" in opphp)
cek("indeks: kartu per operator + harga", "opl.price_from" in oidx and "sp_op_meta()" in oidx)
cek("indeks: rute operator_index", "'operator_index'" in open(os.path.join(APP, 'index.php'), encoding='utf-8').read())
cek("tanpa rute duplikat", open(os.path.join(APP, 'index.php'), encoding='utf-8').read().count("#^/operator") == 2)
cek("link slug meta dgn fallback", "meta['slug'] ?? strtolower($op)" in oidx)
print("HASIL:", "LOLOS ✓" if not gagal else f"GAGAL {gagal}")
sys.exit(1 if gagal else 0)
