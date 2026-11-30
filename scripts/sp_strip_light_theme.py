#!/usr/bin/env python3
# v9.1.0 "SATU CAHAYA" — bedah style.css block-aware:
#  1. Hapus SELURUH blok CSS yang selector-nya mengandung html[data-theme="light"]
#     (termasuk blok multi-baris — depth tracking, bukan per-baris)
#  2. Hapus rule .theme-btn
#  3. Bersihkan token .theme-btn dari selector-list @media pointer:coarse
#  4. Rapikan kosong berlebih, verifikasi keseimbangan {}
import re, sys

P = 'assets/css/style.css'

def clean(s):
    """proses satu level blok CSS: hapus rule tema-light / theme-btn,
    rekursif ke body @media/@supports. Mengembalikan teks baru."""
    out, i, n = [], 0, len(s)
    while i < n:
        if s.startswith('/*', i):
            j = s.find('*/', i + 2)
            j = n if j == -1 else j + 2
            out.append(s[i:j]); i = j; continue
        if s[i] in '"\'':
            q = s[i]; j = i + 1
            while j < n and s[j] != q:
                if s[j] == '\\': j += 1
                j += 1
            out.append(s[i:j+1]); i = j + 1; continue
        if s[i] not in '{}':
            j = i
            while j < n and s[j] not in '{;}':
                j += 1
            prelude = s[i:j]
            if j < n and s[j] == '{':
                k = j + 1; depth = 1
                while k < n and depth:
                    c = s[k]
                    if c == '/*':
                        e = s.find('*/', k + 2)
                        k = n if e == -1 else e + 2
                        continue
                    if c in '"\'':
                        q2 = c; k += 1
                        while k < n and s[k] != q2:
                            if s[k] == '\\': k += 1
                            k += 1
                    elif c == '{': depth += 1
                    elif c == '}': depth -= 1
                    k += 1
                sel = prelude.strip()
                if 'data-theme="light"' in sel:
                    globals()['removed_blocks'] += 1
                    i = k
                    continue
                if sel.startswith('@') and (sel.startswith('@media') or sel.startswith('@supports')):
                    inner = clean(s[j+1:k-1])
                    out.append(prelude + '{' + inner + s[k-1:k])
                    i = k
                    continue
                if '.theme-btn' in sel:
                    sel2 = re.sub(r'\.theme-btn,?\s*', '', sel).strip().rstrip(',').strip()
                    if sel2:
                        out.append(sel2 + s[j:k])
                    globals()['removed_blocks'] += 1
                    i = k
                    continue
                out.append(s[i:k]); i = k; continue
            out.append(prelude)
            if j < n:
                out.append(s[j])
            i = j + (1 if j < n else 0)
            continue
        out.append(s[i]); i += 1
    return ''.join(out)

src = open(P, encoding='utf-8').read()
assert src.count('{') == src.count('}'), 'baseline tidak seimbang!'
removed_blocks = 0
res = clean(src)
res = re.sub(r'\n{3,}', '\n\n', res)

# header komentar tema terang → catatan v9.1.0
res = res.replace(
    '/* ===== tema terang "Ivory Nova" (19 Dark-First WCAG) =====\n   Kontras dihitung WCAG vs bg #f4f1ea',
    '/* v9.1.0 "SATU CAHAYA": seluruh blok tema terang DIHAPUS — satu tema gelap.\n   (Catatan arsip: kontras light lama dihitung WCAG vs bg #f4f1ea')
res = res.replace('ink 14.0 · muted 5.6 · dim 5.3 ·\n   gold 5.4 · gold2 6.2 · ok/bad 5.8 · warn 6.0 · hide 4.9 — semua AA ✓ */',
                  'ink 14.0 · muted 5.6 · dim 5.3 · gold 5.4 · gold2 6.2 — semua AA ✓ — arsip saja */')

open(P, 'w', encoding='utf-8').write(res)
o, c = res.count('{'), res.count('}')
print('blok dihapus:', removed_blocks)
print('baris: %d -> %d' % (src.count(chr(10)), res.count(chr(10))))
print('braces:', o, c, '->', 'BALANCED' if o == c else 'BROKEN!')
left = [(a + 1, l) for a, l in enumerate(res.split('\n')) if 'data-theme' in l or 'theme-btn' in l]
print('sisa referensi tema:', len(left))
for x, l in left[:8]:
    print(' ', x, l[:130])
