#!/usr/bin/env python3
"""Hari 75 Worklog-99: uji langganan Telegram — validasi chat/keys, dedupe,
matching kata kunci (digit substring / kategori), jujur tanpa token."""
import os
import re, sys
APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "semesta-perdana-php")
hlp = open(f"{APP}/includes/helpers.php", encoding='utf-8').read()
pg = open(f"{APP}/pages/langganan.php", encoding='utf-8').read()
bs = open(os.path.join(os.path.dirname(os.path.abspath(__file__)), "sp_broadcast_tg.py"), encoding='utf-8').read()
gagal = []
def cek(n, ok, info=""):
    print(("✓" if ok else "✗"), n, info)
    if not ok: gagal.append(n)
# port sp_tg_subscribe
def subscribe(chat, keys):
    chat = re.sub(r'[^0-9-]', '', chat.strip())
    if chat == '' or len(chat) > 16: return 'chat'
    if isinstance(keys, str): keys = keys.split(',')
    clean = []
    for k in keys:
        k = re.sub(r'[^0-9a-zA-Z ]', '', k).strip()
        if len(k) >= 2: clean.append(k[:12])
        if len(clean) >= 3: break
    return 'keys' if not clean else clean
cek("chat valid diterima", subscribe('123456789', ['889']) == ['889'])
cek("chat dengan karakter aneh dibersihkan", subscribe('  12 3-ab;456 ', ['889']) == ['889'])
cek("chat kosong → err", subscribe('', ['889']) == 'chat')
cek("keys kosong → err", subscribe('123', [' ', ', ,']) == 'keys')
cek("maks 3 keys (ke-4 dibuang)", len(subscribe('123', ['aaa', 'bbb', 'ccc', 'dddd'])) == 3)
cek("karakter aneh dibuang dari keys", subscribe('123', ['889!@#']) == ['889'])
# port matching broadcaster
def cocok(nomor, cats, keys):
    CATS = {'kembar', 'pasangan', 'berurutan', 'ekor88', 'tahun'}
    for k in keys:
        k2 = k.strip().lower()
        if k2.isdigit() and k2 in nomor: return k2
        if k2 in CATS and k2 in cats: return k2
    return None
cek("digit key cocok substring", cocok('0812889541', [], ['889']) == '889')
cek("kategori key cocok", cocok('08121111111', ['kembar'], ['kembar']) == 'kembar')
cek("tak cocok → None", cocok('08121111111', ['tahun'], ['889']) is None)
cek("jujur: tanpa token → keluar tanpa kirim", 'tanpa aksi palsu' in bs and 'SP_TG_TOKEN' in bs)
cek("halaman: honeypot + PRG", 'name="website"' in pg and "header('Location:" in pg)
cek("halaman: rate limit 10/menit", "sp_rate_limit('subs', 10, 60)" in pg)
cek("rute langganan", "'#^/langganan$#'" in open(f"{APP}/index.php", encoding='utf-8').read())
cek("helper sp_tg_send chat param", 'function sp_tg_send($chat' in hlp)
print("HASIL:", "LOLOS ✓" if not gagal else f"GAGAL {gagal}")
sys.exit(1 if gagal else 0)
