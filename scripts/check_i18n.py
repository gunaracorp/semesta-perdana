#!/usr/bin/env python3
"""Hari 78 Worklog-99 (v4.78.0): cek otomatis i18n — RUTIN.
Lebih ketat daripada verify_i18n_groups.py:
1. Pindai SEMUA pemakaian t('...') dan tr('...') di kode (pages/, includes/,
   index.php) → setiap grup & grup.kunci yang dirujuk WAJIB ada di 10 bahasa.
2. Bandingkan kunci antar bahasa: id = patokan; bahasa lain tak boleh kurang.
3. Lapangan tak dikenal (grup tak ada) = gagal — mencegah kunci kosong live."""
import os, re, sys

APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'semesta-perdana-php')
LANG = os.path.join(APP, 'lang')
CODES = ['id', 'en', 'zh', 'ja', 'ko', 'ms', 'ar', 'hi', 'es', 'th']

def blok_grup(text, key):
    m = re.search(r"'%s' => \[" % re.escape(key), text)
    if not m:
        return None
    i = m.end() - 1
    depth = 0
    j = i
    while j < len(text):
        if text[j] == '[':
            depth += 1
        elif text[j] == ']':
            depth -= 1
            if depth == 0:
                break
        j += 1
    return text[i:j]

def kunci_grup(blok):
    return set(re.findall(r"'([a-z_0-9]+)' =>", blok))

def muat_semua():
    out = {}
    for c in CODES:
        txt = open(os.path.join(LANG, f"{c}.php"), encoding='utf-8').read()
        g = {}
        for m in re.finditer(r"'([a-z_0-9]+)' => \[", txt):
            b = blok_grup(txt, m.group(1))
            if b is not None:
                k = kunci_grup(b)
                if not k and "'" in b:
                    k = {'*list*'}  # array list (kunci numerik implisit, satu baris atau multiline)
                g[m.group(1)] = k
        out[c] = g
    return out

def pindai_pemakaian():
    dipakai_g, dipakai_k = set(), set()
    roots = [os.path.join(APP, 'pages'), os.path.join(APP, 'includes'), os.path.join(APP, 'index.php')]
    for root in roots:
        files = []
        if os.path.isfile(root):
            files = [root]
        else:
            for dp, _, fns in os.walk(root):
                files += [os.path.join(dp, f) for f in fns if f.endswith('.php')]
        for f in files:
            t = open(f, encoding='utf-8').read()
            for m in re.finditer(r"\bt\('([a-z_0-9]+)\.([a-z_0-9]+)'", t):
                if re.match(r"\s*\.", t[m.end():]):  # konkatenasi dinamis → hanya grup
                    dipakai_g.add(m.group(1))
                    continue
                dipakai_g.add(m.group(1))
                dipakai_k.add((m.group(1), m.group(2)))
            for m in re.finditer(r"\btr\('([a-z_0-9]+)'", t):
                dipakai_g.add(m.group(1))
    return dipakai_g, dipakai_k

def main():
    L = muat_semua()
    dipakai_g, dipakai_k = pindai_pemakaian()
    gagal = []
    # 1. grup yang dirujuk harus ada di SEMUA bahasa
    for g in sorted(dipakai_g):
        for c in CODES:
            if g not in L[c]:
                gagal.append(f"grup '{g}' hilang di {c}.php")
    # 2. kunci grup.kunci yang dirujuk langsung harus ada
    for g, k in sorted(dipakai_k):
        for c in CODES:
            if g in L[c] and k not in L[c][g]:
                if '*list*' in L[c][g] and k.isdigit():
                    continue  # array list: kunci numerik sah
                gagal.append(f"kunci '{g}.{k}' hilang di {c}.php")
    # 3. id = patokan: bahasa lain tidak boleh memiliki KURANG kunci
    for g in L['id']:
        for c in CODES[1:]:
            if g in L[c]:
                kurang = L['id'][g] - L[c][g]
                if kurang:
                    gagal.append(f"grup '{g}' kurang {len(kurang)} kunci di {c}: {sorted(kurang)[:4]}")
    # 4. lapangan grup tak dikenal pada pemakaian (grup tidak dikenal sudah tercakup #1)
    print(f"pemindaian: {len(dipakai_g)} grup dirujuk, {len(dipakai_k)} pemakaian grup.kunci, {len(L['id'])} grup di id.php")
    if gagal:
        print(f"GAGAL: {len(gagal)} temuan")
        for x in gagal[:30]:
            print("  ✗", x)
        sys.exit(1)
    print("HASIL: LOLOS ✓ — semua istilah fitur lengkap di 10 bahasa")

if __name__ == '__main__':
    main()
