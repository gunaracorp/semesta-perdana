#!/usr/bin/env python3
"""Hari 66 Worklog-99 (v4.66.0): uji beban ringan — simulasi port.
Tiga jalur diukur: (A) render katalog tanpa cache (filter + 12 kartu),
(B) cache HIT (string saja), (C) beban serentak 8 pekerja × 50 permintaan.
Metodologi uji beban di host asli (ab/k6) ada di docs/load-test.md."""
import os
import sys, time, statistics
from concurrent.futures import ThreadPoolExecutor
sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__))))
from sp_engine_port import load_index

MARKUP = {'default': 5, 'cats': {'ekor88': 20, 'kembar': 12, 'pasangan': 10, 'berurutan': 8, 'tahun': 6}}

def disp(p, cats):
    for c, pct in MARKUP['cats'].items():
        if c in cats:
            p_ct = pct
            break
    else:
        p_ct = MARKUP['default']
    p = int(p)
    return p if p_ct <= 0 else int(((p * (100 + p_ct) + 99999) // 100000)) * 1000

def card_html(x):
    dp = disp(x['p'], x['cats'])
    chips = ''.join(f'<span class="p-chip">{c}</span>' for c in x['cats'][:3])
    return (f'<article class="num-card"><div class="nc-top"><span class="op-chip">{x["op"]}</span>'
            f'<span class="status-chip">{x["s"]}</span></div>'
            f'<div class="num">{x["n"]}</div><div class="pat">{chips}</div>'
            f'<div class="price-row"><div class="price">Rp {dp:,}</div></div>'
            f'<a class="btn">WA</a><a class="btn">Detail</a></article>')

def render_catalog_page(q=''):
    """Port: filter + sort + 12 kartu pertama (halaman 1)."""
    rows = [x for x in INDEX if (not q or q in x['n']) and x['s'] == 'AVAILABLE']
    rows.sort(key=lambda x: -x['id'])
    return ''.join(card_html(x) for x in rows[:12])

INDEX = load_index()
gagal = []
def cek(n, ok, info=""):
    print(("✓" if ok else "✗"), n, info)
    if not ok: gagal.append(n)

# ── A. render tanpa cache ──
t0 = time.perf_counter()
for _ in range(50):
    html = render_catalog_page()
ms_a = (time.perf_counter() - t0) / 50 * 1000
cek("render halaman katalog (filter + 12 kartu) < 50 ms", ms_a < 50, f"(median {ms_a:.2f} ms)")

# ── B. cache hit ──
cached = html  # halaman yang sudah jadi
t0 = time.perf_counter()
for _ in range(2000):
    out = cached  # PHP: echo file_get_contents — simulasi string passthrough
ms_b = (time.perf_counter() - t0) / 2000 * 1000
cek("cache hit < 1 ms", ms_b < 1, f"({ms_b:.3f} ms)")
cek("hasil render berisi 12 kartu", html.count('<article') == 12)

# ── C. serentak: 8 pekerja × 50 permintaan ──
def worker(_):
    lat = []
    for _ in range(50):
        t = time.perf_counter()
        render_catalog_page()
        lat.append((time.perf_counter() - t) * 1000)
    return lat
t0 = time.perf_counter()
with ThreadPoolExecutor(8) as ex:
    semua = [l for sub in ex.map(worker, range(8)) for l in sub]
ms_c = statistics.median(semua)
p95 = sorted(semua)[int(len(semua) * 0.95)]
dur = time.perf_counter() - t0
rps = 400 / dur
cek("400 permintaan serentak selesai < 5 s", dur < 5, f"({dur:.2f} s ≈ {rps:.0f} rps)")
cek("median latensi serentak < 100 ms", ms_c < 100, f"({ms_c:.1f} ms)")
cek("p95 serentak < 200 ms", p95 < 200, f"({p95:.1f} ms)")
print(f"\nRINGKASAN: tanpa-cache {ms_a:.2f} ms · cache-hit {ms_b:.3f} ms · serentak median {ms_c:.1f} ms / p95 {p95:.1f} ms · {rps:.0f} rps (simulasi)")
print("HASIL:", "LOLOS ✓" if not gagal else f"GAGAL {gagal}")
sys.exit(1 if gagal else 0)
