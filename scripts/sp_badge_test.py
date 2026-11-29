#!/usr/bin/env python3
"""Hari 76 Worklog-99: uji lencana kolektor — threshold badge dari favorit
sampel, pemetaan id→cats/op via indeks pencarian, privasi lokal."""
import os
import json, sys
APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "semesta-perdana-php")
m = json.load(open(f"{APP}/assets/search/index.json"))
rows = {}
for fn in m['chunks']:
    for r in json.load(open(f"{APP}/assets/search/{fn}")):
        rows[str(r[0])] = r
gagal = []
def cek(n, ok, info=""):
    print(("✓" if ok else "✗"), n, info)
    if not ok: gagal.append(n)
def badges(fav_ids):
    n = len(fav_ids)
    cats, ops = {}, {}
    for fid in fav_ids:
        r = rows.get(str(fid))
        if not r: continue
        for c in r[3]: cats[c] = 1
        ops[r[2]] = 1
    return {
        'opener': n >= 1, 'c5': n >= 5, 'c10': n >= 10, 'c20': n >= 20,
        'kembar': 'kembar' in cats, 'pasangan': 'pasangan' in cats,
        'berurutan': 'berurutan' in cats, 'ekor88': 'ekor88' in cats,
        'explorer': len(ops) >= 3,
    }
cek("semua id indeks terpetakan", len(rows) == 600)
b0 = badges([])
cek("0 favorit → semua terkunci", not any(b0.values()))
b1 = badges([1])
cek("1 favorit → hanya pembuka", b1['opener'] and not b1['c5'])
b7 = badges([1, 2, 3, 4, 5, 6, 7])
cek("7 favorit → pembuka+c5, bukan c10", b7['opener'] and b7['c5'] and not b7['c10'])
b22 = badges(list(range(1, 23)))
cek("22 favorit → c20 terbuka", b22['c20'])
# favorit dengan kategori nyata dari indeks
kembar_id = next(int(k) for k, r in rows.items() if 'kembar' in r[3])
bk = badges([kembar_id])
cek("favorit kembar → badge pemburu kembar", bk['kembar'])
e_id = next(int(k) for k, r in rows.items() if 'ekor88' in r[3])
cek("favorit ekor88 → badge rejeki", badges([e_id])['ekor88'])
ops3 = []
seen = set()
for k, r in rows.items():
    if r[2] not in seen:
        seen.add(r[2]); ops3.append(int(k))
cek("3 operator beda → penjelajah", badges(ops3[:3])['explorer'])
cek("2 operator → belum", not badges(ops3[:2])['explorer'])
cek("halaman lencana ada grid + share", 'bdGrid' in open(f"{APP}/pages/lencana.php", encoding='utf-8').read() and 'bdShare' in open(f"{APP}/pages/lencana.php", encoding='utf-8').read())
j = open(f"{APP}/assets/js/main.js", encoding='utf-8').read()
cek("JS: hitung di perangkat (localStorage sp_fav)", "localStorage.getItem('sp_fav')" in j and "navigator.share" in j)
cek("rute lencana", "'#^/lencana$#'" in open(f"{APP}/index.php", encoding='utf-8').read())
h = open(f"{APP}/includes/layout/header.php", encoding='utf-8').read()
cek("SP_L10N memuat badges bersarang", 'bd_badges' in h)
print("HASIL:", "LOLOS ✓" if not gagal else f"GAGAL {gagal}")
sys.exit(1 if gagal else 0)
