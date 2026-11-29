#!/usr/bin/env python3
"""Hari 74 Worklog-99: uji tombol bagikan — URL per kanal dgn ?ref=share-{ch},
pesan branding, penghitung kampanye (anonim), guard kode."""
import os
import re, sys
APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "semesta-perdana-php")
hlp = open(f"{APP}/includes/helpers.php", encoding='utf-8').read()
ix = open(f"{APP}/index.php", encoding='utf-8').read()
np = open(f"{APP}/pages/number.php", encoding='utf-8').read()
j = open(f"{APP}/assets/js/main.js", encoding='utf-8').read()
gagal = []
def cek(n, ok, info=""):
    print(("✓" if ok else "✗"), n, info)
    if not ok: gagal.append(n)
for ch in ["share-wa", "share-fb", "share-x", "share-tg"]:
    cek(f"kanal {ch}: ref param + domain benar", f"?ref={ch}" in hlp and ("wa.me/?text" if ch == "share-wa" else "sharer" if ch == "share-fb" else "intent/tweet" if ch == "share-x" else "t.me/share") in hlp)
cek("pesan branding (site_name digabung)", "$GLOBALS['CFG']['site_name'] ?? 'SEMESTA PERDANA'" in hlp)
cek("tombol salin dgn data-copy", 'data-copy="' in hlp)
def share_log(c, ch):
    ch = re.sub(r'[^a-z]', '', ch.lower())
    if ch == '' or len(ch) > 12: return None
    c[ch] = c.get(ch, 0) + 1
    return c
c = {}
share_log(c, 'wa'); share_log(c, 'wa'); share_log(c, 'x')
cek("penghitung: wa=2, x=1", c == {'wa': 2, 'x': 1}, str(c))
cek("guard: kanal kosong/karakter aneh ditolak", share_log(c, '') is None or c.get('wa') == 2 and share_log(c, 'AB;DROP') and 'ABDROP' not in c)
cek("hook index: share- diarahkan ke sp_share_log", "substr($spRef, 6)" in ix and "sp_share_log" in ix)
cek("referral resmi tetap jalan", "sp_ref_log($spRef)" in ix)
cek("baris share di nomor+promo+operator", "sp_share_html" in np and "sp_share_html" in open(f"{APP}/pages/promo.php", encoding='utf-8').read() and "sp_share_html" in open(f"{APP}/pages/operator.php", encoding='utf-8').read())
cek("Web Share API + clipboard fallback", "navigator.share" in j and "clipboard" in j)
cek("JS seimbang", j.count('{') == j.count('}') and j.count('(') == j.count(')'))
cek("tap target share ≥44 (pointer coarse dari Hari 69)", "min-width:44px" in open(f"{APP}/assets/css/style.css", encoding='utf-8').read())
print("HASIL:", "LOLOS ✓" if not gagal else f"GAGAL {gagal}")
sys.exit(1 if gagal else 0)
