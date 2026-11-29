#!/usr/bin/env python3
"""Hari 71 Worklog-99: uji blog SEO otomatis — artikel dari data nyata,
slug aman, JSON-LD, rute."""
import os
import json, os, re, sys
sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__))))
from sp_engine_port import load_index
APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "semesta-perdana-php")
ART = APP + "/data/artikel"
gagal = []
def cek(n, ok, info=""):
    print(("✓" if ok else "✗"), n, info)
    if not ok: gagal.append(n)
idx = load_index()
arts = [f for f in os.listdir(ART) if f.endswith('.json') and f != 'index.json']
cek("≥2 artikel tergenerate", len(arts) >= 2, str(arts))
ok_stat = True
for f in arts:
    a = json.load(open(f"{ART}/{f}", encoding='utf-8'))
    for k in ['slug', 'judul', 'tgl', 'ringkas', 'paragraf', 'kata_kunci', 'data']:
        if k not in a: ok_stat = False
    if not re.fullmatch(r'[a-z0-9-]+', a['slug']): ok_stat = False
    if len(a['paragraf']) < 4: ok_stat = False
cek("schema artikel lengkap + slug aman + ≥4 paragraf", ok_stat)
# angka di artikel = data nyata (paritas dgn INDEX)
a = json.load(open(f"{ART}/peta-harga-operator-20270130.json", encoding='utf-8'))
per = {}
for x in idx:
    per.setdefault(x['op'], []).append(x['id'])
nyata = {op: len(v) for op, v in per.items()}
cocok = all(a['data'][op]['n'] == nyata[op] for op in a['data'])
cek("jumlah per operator = data INDEX nyata", cocok, f"({len(a['data'])} operator)")
idxf = json.load(open(f"{ART}/index.json", encoding='utf-8'))
cek("index artikel terurut terbaru", [x['tgl'] for x in idxf['artikel']] == sorted([x['tgl'] for x in idxf['artikel']], reverse=True))
pg = open(f"{APP}/pages/articles.php", encoding='utf-8').read()
dt = open(f"{APP}/pages/article.php", encoding='utf-8').read()
cek("halaman: slug disanitasi (path traversal aman)", "preg_replace('/[^a-z0-9-]/'" in open(f"{APP}/includes/helpers.php", encoding='utf-8').read() and "$slug = $matches[1];" in dt)
cek("404 utk slug tidak ada", "http_response_code(404)" in dt)
cek("JSON-LD Article ada", "'@type' => 'Article'" in dt)
cek("rute artikel terpasang", "'#^/artikel$#'" in open(f"{APP}/index.php", encoding='utf-8').read() and "'#^/artikel/([a-z0-9\\-]+)$#'" in open(f"{APP}/index.php", encoding='utf-8').read())
print("HASIL:", "LOLOS ✓" if not gagal else f"GAGAL {gagal}")
sys.exit(1 if gagal else 0)
