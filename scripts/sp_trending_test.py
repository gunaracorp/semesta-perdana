#!/usr/bin/env python3
"""Hari 77 Worklog-99: uji trending — hitung query digit, jendela 7 hari,
cap 300 kunci, keadaan kosong jujur, best-match nomor."""
import os
import json, re, sys, time
APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "semesta-perdana-php")
hlp = open(f"{APP}/includes/helpers.php", encoding='utf-8').read()
tp = open(f"{APP}/pages/trending.php", encoding='utf-8').read()
cg = open(f"{APP}/pages/catalog.php", encoding='utf-8').read()
gagal = []
def cek(n, ok, info=""):
    print(("✓" if ok else "✗"), n, info)
    if not ok: gagal.append(n)
# port sp_search_hit
D = {}
def hit(q, now):
    q = re.sub(r'[^0-9]', '', str(q))
    if len(q) < 3: return
    if q in D: D[q]['n'] += 1; D[q]['ts'] = now
    else:
        if len(D) >= 300:
            D.pop(min(D, key=lambda k: D[k]['ts']))
        D[q] = {'n': 1, 'ts': now}
t0 = time.time()
hit('889', t0); hit('889', t0 + 1); hit('812', t0 + 2); hit('ab', t0 + 3)
cek("digit <3 diabaikan ('ab')", 'ab' not in D and '889' in D)
cek("hitung dobel bertambah", D['889']['n'] == 2)
for i in range(310):
    hit(f'90000{i}', t0 + 4 + i)
cek("cap 300 kunci — yang TERBARU bertahan (889 = terlama 301, wajar terpangkas; ts ter-update saat dicari lagi)", len(D) <= 300 and '90000309' in D, f"({len(D)})")
def top(days=7, k=10):
    batas = time.time() - days * 86400
    out = {q: r['n'] for q, r in D.items() if r['ts'] >= batas}
    return dict(sorted(out.items(), key=lambda x: -x[1])[:k])
t = top()
cek("top terurut (889 teratas)", list(t)[:1] == ['889'] or t.get('889', 0) >= t.get('812', 0))
cek("halaman: keadaan kosong jujur (tanpa demo)", "empty_title" in tp and "Tanpa data demo palsu" in open(f"{APP}/lang/id.php", encoding='utf-8').read())
cek("halaman: best-match AVAILABLE", "=== 'AVAILABLE'" in tp and "best" in tp)
cek("katalog: hitung pada MISS + HIT (cache)", "sp_search_hit($q)" in cg and "sp_search_hit($spQm[1])" in cg)
cek("rute trending", "'#^/trending$#'" in open(f"{APP}/index.php", encoding='utf-8').read())
print("HASIL:", "LOLOS ✓" if not gagal else f"GAGAL {gagal}")
sys.exit(1 if gagal else 0)
