#!/usr/bin/env python3
"""SEMESTA PERDANA v9 — generator CSS chip PRISMA NUSA
Sumber kebenaran tunggal: helpers.php::sp_cat_meta (hex dark 'c' + light 'cl').
Menghasilkan blok CSS chip kategori (dark + light) + chip operator + dot.
Dipakai sekali per rilis warna; output disisipkan ke assets/css/style.css."""
import re, sys

ROOT = '/home/z/my-project/semesta-perdana/semesta-perdana-php'
src = open(f'{ROOT}/includes/helpers.php', encoding='utf-8').read()

# parse baris meta kategori: 'key' => ['slug' => '...', 'code' => '...', 'g' => '...', 'c' => '#hex', 'cl' => '#hex'],
pat = re.compile(r"'([a-zA-Z0-9]+)'\s*=>\s*\['slug'\s*=>\s*'[^']*',\s*'code'\s*=>\s*'[^']*',\s*'g'\s*=>\s*'[^']*',\s*'c'\s*=>\s*'(#[0-9a-fA-F]{6})',\s*'cl'\s*=>\s*'(#[0-9a-fA-F]{6})'")
cats = {m.group(1): (m.group(2).lower(), m.group(3).lower()) for m in pat.finditer(src)}
if len(cats) < 31:
    print(f'PERINGATAN: hanya {len(cats)} kategori terdeteksi (harusnya 31)'); sys.exit(1)

OPS = {
    'TELKOMSEL': ('#ff5c7a', '#a8233c'),
    'XL':        ('#4d9fff', '#1a56a8'),
    'AXIS':      ('#c76bff', '#7a2fb0'),
    'INDOSAT':   ('#ffc44d', '#8a6a00'),
    'TRI':       ('#3fd6c8', '#0a6e64'),
    'SMARTFREN': ('#ff9d5c', '#a04a18'),
    'LAINNYA':   ('#a8b4c4', '#47566a'),
}

def rgba(hexc, a):
    h = hexc.lstrip('#')
    r, g, b = int(h[0:2], 16), int(h[2:4], 16), int(h[4:6], 16)
    return f'rgba({r},{g},{b},{a})'

lines = []
lines.append('/* ============================================================')
lines.append('   v9.0.0 "PRISMA NUSA" — SISTEM WARNA KATEGORI & OPERATOR')
lines.append('   Dibangkitkan otomatis dari helpers.php::sp_cat_meta (jangan edit')
lines.append('   manual — jalankan ulang scripts/sp_gen_css_v9.py). Setiap token')
lines.append('   diuji kontras WCAG di halaman /warna (teks chip >= 4.5:1).')
lines.append('   ============================================================ */')
lines.append('.p-chip.cat-chip{display:inline-flex;align-items:center;gap:6px;letter-spacing:.6px;font-weight:700}')
lines.append('.cat-dot{width:7px;height:7px;border-radius:50%;background:currentColor;flex:0 0 auto;box-shadow:0 0 6px currentColor}')
for key, (dark, light) in cats.items():
    lines.append(f'.p-chip[data-cat="{key}"]{{color:{dark};border-color:{rgba(dark,.42)};background:{rgba(dark,.10)}}}')
for key, (dark, light) in cats.items():
    lines.append(f'html[data-theme="light"] .p-chip[data-cat="{key}"]{{color:{light};border-color:{rgba(light,.45)};background:{rgba(light,.09)}}}')
for key, (dark, light) in OPS.items():
    lines.append(f'.op-chip[data-op="{key}"]{{color:{dark};border-color:{rgba(dark,.4)};background:{rgba(dark,.08)}}}')
for key, (dark, light) in OPS.items():
    lines.append(f'html[data-theme="light"] .op-chip[data-op="{key}"]{{color:{light};border-color:{rgba(light,.42)};background:{rgba(light,.07)}}}')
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
    print('blok PRISMA NUSA diperbarui')
else:
    cur = cur.rstrip('\n') + '\n\n' + css
    print('blok PRISMA NUSA ditambahkan di akhir')
open(path, 'w', encoding='utf-8').write(cur)
print(f'{len(cats)} kategori × 2 tema + {len(OPS)} operator × 2 tema → {len(css.splitlines())} baris CSS')
