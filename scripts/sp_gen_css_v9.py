#!/usr/bin/env python3
"""SEMESTA PERDANA v9.1.0 "SATU CAHAYA" — generator CSS chip PRISMA NUSA
Sumber kebenaran tunggal: helpers.php::sp_cat_meta (hex kategori 'c').
v9.1.0: mode terang DIHAPUS — hanya chip dark yang dibangkitkan (satu tema).
Dipakai sekali per rilis warna; output mengganti blok di assets/css/style.css."""
import re, sys, os

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
src = open(f'{ROOT}/includes/helpers.php', encoding='utf-8').read()

pat = re.compile(r"'([a-zA-Z0-9]+)'\s*=>\s*\['slug'\s*=>\s*'[^']*',\s*'code'\s*=>\s*'[^']*',\s*'g'\s*=>\s*'[^']*',\s*'c'\s*=>\s*'(#[0-9a-fA-F]{6})',\s*'cl'\s*=>\s*'(#[0-9a-fA-F]{6})'")
cats = {m.group(1): m.group(2).lower() for m in pat.finditer(src)}
if len(cats) < 31:
    print(f'PERINGATAN: hanya {len(cats)} kategori terdeteksi (harusnya 31)'); sys.exit(1)

OPS = {
    'TELKOMSEL': '#ff5c7a', 'XL': '#4d9fff', 'AXIS': '#c76bff',
    'INDOSAT': '#ffc44d', 'TRI': '#3fd6c8', 'SMARTFREN': '#ff9d5c', 'LAINNYA': '#a8b4c4',
}

def rgba(hexc, a):
    h = hexc.lstrip('#')
    r, g, b = int(h[0:2], 16), int(h[2:4], 16), int(h[4:6], 16)
    return f'rgba({r},{g},{b},{a})'

lines = []
lines.append('/* ============================================================')
lines.append('   v9.1.0 "SATU CAHAYA" — SISTEM WARNA KATEGORI & OPERATOR (dark-only)')
lines.append('   Dibangkitkan otomatis dari helpers.php::sp_cat_meta (jangan edit')
lines.append('   manual — jalankan ulang scripts/sp_gen_css_v9.py). Setiap token')
lines.append('   diuji kontras WCAG di halaman /warna (teks chip >= 4.5:1).')
lines.append('   ============================================================ */')
lines.append('.p-chip.cat-chip{display:inline-flex;align-items:center;gap:6px;letter-spacing:.6px;font-weight:700}')
lines.append('.cat-dot{width:7px;height:7px;border-radius:50%;background:currentColor;flex:0 0 auto;box-shadow:0 0 6px currentColor}')
for key, dark in cats.items():
    lines.append(f'.p-chip[data-cat="{key}"]{{color:{dark};border-color:{rgba(dark,.42)};background:{rgba(dark,.10)}}}')
for key, dark in OPS.items():
    lines.append(f'.op-chip[data-op="{key}"]{{color:{dark};border-color:{rgba(dark,.4)};background:{rgba(dark,.08)}}}')
lines.append('/* kode toko — identitas kuning emas grup (basmallahperdana.com) */')
lines.append('.kode-chip{letter-spacing:.5px}')

css = '\n'.join(lines) + '\n'

path = f'{ROOT}/assets/css/style.css'
cur = open(path, encoding='utf-8').read()
BEGIN = '/* ============================================================\n   v9.0.0 "PRISMA NUSA"'
END = '.kode-chip{letter-spacing:.5px}\n'
if BEGIN in cur:
    s = cur.index(BEGIN)
    e = cur.index(END, s) + len(END)
    cur = cur[:s] + css + cur[e:]
else:
    BEGIN = '/* ============================================================\n   v9.1.0 "SATU CAHAYA"'
    if BEGIN in cur:
        s = cur.index(BEGIN)
        e = cur.index(END, s) + len(END)
        cur = cur[:s] + css + cur[e:]
    else:
        cur = cur.rstrip('\n') + '\n\n' + css
open(path, 'w', encoding='utf-8').write(cur)
o, c = cur.count('{'), cur.count('}')
print('chip CSS dark-only ditulis: %d kategori + %d operator; braces %s' % (
    len(cats), len(OPS), 'BALANCED' if o == c else 'BROKEN'))
