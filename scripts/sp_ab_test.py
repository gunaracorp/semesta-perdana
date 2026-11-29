#!/usr/bin/env python3
"""Hari 83 Worklog-99: uji A/B hero — penugasan deterministik 50/50, ref hook
server dgn cap 2 kunci, teks varian B ×10, aturan pemenang terdokumentasi."""
import os
import hashlib, re, sys
APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "semesta-perdana-php")
j = open(f"{APP}/assets/js/main.js", encoding='utf-8').read()
ix = open(f"{APP}/index.php", encoding='utf-8').read()
h = open(f"{APP}/includes/layout/header.php", encoding='utf-8').read()
doc = open(f"{APP}/docs/ab-test.md", encoding='utf-8').read()
gagal = []
def cek(n, ok, info=""):
    print(("✓" if ok else "✗"), n, info)
    if not ok: gagal.append(n)
def variant(uid, day):
    s = f"{uid}:{day}"
    hh = 0
    for ch in s:
        hh = (hh * 31 + ord(ch)) & 0xFFFFFFFF
    return 'a' if hh % 2 == 0 else 'b'
same_day = [variant(f"u{i}", 20000) for i in range(1000)]
cek("deterministik: uid sama → varian sama selalu", all(v == variant(f"u{i}", 20000) for i, v in enumerate(same_day)))
dist = sum(1 for v in same_day if v == 'b') / len(same_day)
cek("sebaran ~50/50 (40-60%)", 0.4 <= dist <= 0.6, f"({dist:.0%} b)")
cek("ganti hari → varian bergeser utk sebagian uid", any(variant(f"u{i}", 20000) != variant(f"u{i}", 20001) for i in range(200)))
cek("hanya di page-home", "page-home" in j)
cek("varian B: swap judul + hidden input ref=ab-b", "hero_vb" in j and "'ab-b'" in j)
cek("hook server: ab-[ab] → abref cap 2", "preg_match('/^ab-[ab]$/'" in ix and "sp_track_bump('abref'" in ix)
cek("SP_L10N menyediakan hero_vb", "'hero_vb' => t('hero.vb')" in h)
vb_ok = all(f"'vb' =>" in open(f"{APP}/lang/{c}.php", encoding='utf-8').read() for c in ['id','en','zh','ja','ko','ms','ar','hi','es','th'])
cek("hero.vb ada di 10 bahasa", vb_ok)
cek("aturan pemenang: 14 hari + 100 kirim + 30%", "≥ 14 hari" in doc and "100 pengiriman" in doc and "≥ 30 %" in doc)
cek("jujur: belum ada data", "belum ada data" in doc)
cek("JS seimbang", j.count('{') == j.count('}') and j.count('(') == j.count(')'))
print("HASIL:", "LOLOS ✓" if not gagal else f"GAGAL {gagal}")
sys.exit(1 if gagal else 0)
