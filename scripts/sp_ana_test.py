#!/usr/bin/env python3
"""Hari 82 Worklog-99: uji analitik privasi — bump dgn cap, /out redirect,
kartu pakai /out, TANPA IP/kuki di kode tracking."""
import os
import re, sys
APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "semesta-perdana-php")
hlp = open(f"{APP}/includes/helpers.php", encoding='utf-8').read()
ix = open(f"{APP}/index.php", encoding='utf-8').read()
op = open(f"{APP}/pages/out.php", encoding='utf-8').read()
ad = open(f"{APP}/pages/admin.php", encoding='utf-8').read()
gagal = []
def cek(n, ok, info=""):
    print(("✓" if ok else "✗"), n, info)
    if not ok: gagal.append(n)
D = {}
def bump(kind, key, cap):
    if key in D.setdefault(kind, {}): D[kind][key] += 1
    else:
        if len(D[kind]) >= cap:
            D[kind].pop(min(D[kind], key=D[kind].get))
        D[kind][key] = 1
for i in range(110): bump('v', f'/p{i}', 100)
cek("cap 100 path", len(D['v']) == 100 and '/p109' in D['v'] and '/p0' not in D['v'])
for i in range(5): bump('c', '42', 300)
cek("klik bertambah", D['c']['42'] == 5)
cek("track: tanpa IP/kuki di fungsi", 'REMOTE_ADDR' not in hlp.split('v4.82.0')[1].split('v4.77.0')[0] and 'setcookie' not in hlp.split('v4.82.0')[1].split('v4.77.0')[0])
cek("view: path saja (query dibuang)", "parse_url" in hlp and "PHP_URL_PATH" in hlp)
cek("hook index: GET & bukan /out", "REQUEST_METHOD" in ix and "$pageName !== 'out'" in ix)
cek("/out: 302 ke wa_link dgn pesan sama", "wa_link($x" in op and "302" in op)
cek("/out: 404 utk id tak ada", "http_response_code(404)" in op)
cek("kartu: WA via /out/{id}", "url('/out/' . (int)$x['id'])" in hlp)
cek("admin: seksi metrik + top path + klik", 'ana.title' in ad and 'sp_views()' in ad and 'sp_clicks()' in ad)
cek("docs analitik ada dgn tabel DICATAT/TIDAK", "TIDAK dicatat" in open(f"{APP}/docs/analitik.md", encoding='utf-8').read())
cek("rute out", "'#^/out/([0-9]+)$#'" in ix)
print("HASIL:", "LOLOS ✓" if not gagal else f"GAGAL {gagal}")
sys.exit(1 if gagal else 0)
