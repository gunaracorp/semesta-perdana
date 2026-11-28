#!/usr/bin/env python3
"""Hari 88 Worklog-99 (v4.88.0): pindai kode mati — fungsi didefinisikan di
includes/ tapi tak pernah dipanggil di seluruh app (pages+includes+index+
layout+JS?) — hasil: daftar kandidat utk dihapus HARI INI."""
import os, re, sys

APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'semesta-perdana-php')

def baca(p):
    return open(p, encoding='utf-8').read()

# kumpulkan definisi fungsi dari includes/
defs = {}
for r, _, fs in os.walk(f"{APP}/includes"):
    for f in fs:
        if f.endswith('.php'):
            t = baca(os.path.join(r, f))
            for m in re.finditer(r"function\s+([a-zA-Z0-9_]+)\s*\(", t):
                defs.setdefault(m.group(1), f)

# korpus LENGKAP: index + pages + semua includes (panggilan internal dihitung)
pemakaian = baca(f"{APP}/index.php")
for r, _, fs in os.walk(f"{APP}/pages"):
    for f in fs:
        if f.endswith('.php'):
            pemakaian += baca(os.path.join(r, f))
for r, _, fs in os.walk(f"{APP}/includes"):
    for f in fs:
        if f.endswith('.php'):
            pemakaian += baca(os.path.join(r, f))

mati = []
for fn, df in sorted(defs.items()):
    # mati = kemunculan total == 1 (hanya baris definisinya)
    n = len(re.findall(r"\b" + re.escape(fn) + r"\s*\(", pemakaian))
    if n <= 1:
        mati.append((fn, df))
print(f"fungsi terdefinisi: {len(defs)} — KANDIDAT MATI: {len(mati)}")
for fn, df in mati:
    print(f"  ✗ {fn}()  (definisi: {df})")
sys.exit(1 if mati else 0)
