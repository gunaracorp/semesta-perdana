#!/usr/bin/env python3
"""Validasi preview statis: link internal valid, tak ada error PHP/localhost, halaman utuh."""
import os
import re
import sys
from collections import Counter

OUT = "/home/z/my-project/download/preview-semesta-perdana"
files = []
for root, _, names in os.walk(OUT):
    for n in names:
        if n.endswith(".html"):
            files.append(os.path.join(root, n))
print("file html:", len(files))

bad_links, localhost, php_err, empty = Counter(), 0, [], []
tot_links = 0
for fp in files:
    html = open(fp, encoding="utf-8").read()
    rel = os.path.relpath(fp, OUT)
    if len(html) < 3000:
        empty.append(rel)
    for pat in ["Fatal error", "Parse error", "Warning:</b>", "Deprecated:"]:
        if pat in html:
            php_err.append(f"{rel}: {pat}")
    localhost += len(re.findall(r'href="http://localhost', html))
    for m in re.finditer(r'(?:href|action)="([^"]+)"', html):
        u = m.group(1)
        if u.startswith(("http", "mailto:", "tel:", "https://wa.me", "#")) or u == "":
            continue
        tot_links += 1
        target = os.path.normpath(os.path.join(os.path.dirname(fp), u))
        if not os.path.exists(target):
            bad_links[u] += 1

print("total link internal:", tot_links)
print("link mati (unik):", len(bad_links))
for u, c in bad_links.most_common(12):
    print(f"  {c}× {u}")
print("localhost leftover:", localhost)
print("PHP error:", php_err[:5] or "tidak ada")
print("halaman kecil:", empty[:5] or "tidak ada")
sys.exit(0)
