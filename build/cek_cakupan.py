#!/usr/bin/env python3
"""Cek cakupan: SEMUA selector dari style.css lama wajib ada di css baru.
Juga: kunci uji regresi (min-height:44px, :focus-visible, reduced-motion,
token --ink/--muted) wajib hadir."""
import re, sys

LAMA = '/tmp/push-semesta/build/style-lama.css'
BARU = '/tmp/push-semesta/semesta-perdana-php/assets/css/style.css'

def selectors(path):
    css = open(path, encoding='utf-8').read()
    css = re.sub(r'/\*.*?\*/', '', css, flags=re.S)
    out = []
    for m in re.finditer(r'([^{}]+)\{', css):
        s = m.group(1).strip()
        # buang bagian sebelum ';' (deklarasi sisa) & at @media header
        if '{' in s:
            s = s.split('{')[-1].strip()
        for part in s.split(','):
            p = part.strip()
            if p and not p.startswith('@') and not p.startswith('%'):
                out.append(p)
    return set(out), css

lama, _ = selectors(LAMA)
baru, cssb = selectors(BARU)
missing = sorted(s for s in lama if s not in baru)
print(f"selector lama: {len(lama)} | baru: {len(baru)} | HILANG: {len(missing)}")
for s in missing:
    print("  ✗", s)

kunci = ["min-height:44px", ":focus-visible", "prefers-reduced-motion", "--ink", "--muted",
         "[data-theme=\"light\"]", "[dir=\"rtl\"]", "@media print", "inv-sheet",
         ".bottom-nav", ".sp-bar", ".inst-panel", "Sora", "backdrop-filter"]
kurang = [k for k in kunci if k not in cssb]
print("kunci hilang:", kurang or "—")
sys.exit(1 if (missing or kurang) else 0)
