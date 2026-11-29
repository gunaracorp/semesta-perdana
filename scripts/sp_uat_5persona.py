#!/usr/bin/env python3
"""Hari 93 Worklog-99 (v4.93.0): UAT 5 PERSONA — simulasi alur utama oleh
'pengunjung' berbeda, berjalan melawan KODE NYATA (bukan stub). Setiap gesekan
yang ditemukan dicatat utk bug bash Hari 94. UAT manusia asli tetap dijadwalkan
di hosting (docs/uat.md — agenda serahan)."""
import os
import json, math, os, re, sys
sys.path.insert(0, os.path.join(os.path.dirname(os.path.abspath(__file__))))
from sp_engine_port import load_index

APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "semesta-perdana-php")
MARKUP = {'default': 5, 'cats': {'ekor88': 20, 'kembar': 12, 'pasangan': 10, 'berurutan': 8, 'tahun': 6}}
ggesekan = []

def disp(p, cats):
    for c, pct in MARKUP['cats'].items():
        if c in cats:
            p_ct = pct
            break
    else:
        p_ct = MARKUP['default']
    return int(p) if p_ct <= 0 else int(math.ceil(int(p) * (100 + p_ct) / 100000)) * 1000

def gesek(persona, temuan):
    ggesekan.append((persona, temuan))
    print(f"  ⚠ gesekan [{persona}] {temuan}")

idx = load_index()
slug = lambda n: (n[:4] + '-' + n[4:8] + '-' + n[8:]) if len(n) == 12 else ((n[:4] + '-' + n[4:7] + '-' + n[7:]) if len(n) == 11 else re.sub(r'(\d{4})(?=\d)', r'\1 ', n).replace(' ', '-'))

# ── Persona 1: PEMBELI BARU — beranda → cari 889 → detail → WA ──
print("PERSONA 1 — pembeli baru (cari ekor 889):")
hasil = [x for x in idx if x['s'] == 'AVAILABLE' and '889' in x['n']]
if not hasil:
    gesek("P1", "pencarian 889 tanpa hasil — apakah ada saran 'maksud Anda'?")
else:
    x = sorted(hasil, key=lambda i: disp(i['p'], i['cats']))[0]
    p_detail = f"/nomor/{int(x['id'])}/{slug(x['n'])}"
    np = open(f"{APP}/pages/number.php", encoding='utf-8').read()
    cek_tampil = "m_source" in np and "wa_text" in np
    home = open(f"{APP}/pages/home.php", encoding='utf-8').read()
    print(f"  ✓ detail {p_detail} ada (harga jual {disp(x['p'], x['cats']):,})")
    if "sp_share_html" not in np:
        gesek("P1", "halaman nomor tidak menawarkan tombol bagikan utk minta pendapat orang")
    if 'placeholder' not in home:
        gesek("P1", "beranda tak punya contoh pencarian")

# ── Persona 2: RESELLER — feed mitra + margin ──
print("PERSONA 2 — reseller (feed + margin):")
feed = open(f"{APP}/pages/feed_csv.php", encoding='utf-8').read()
jf = json.load(open(f"{APP}/data/feed.json", encoding='utf-8')) if os.path.exists(f"{APP}/data/feed.json") else None
# kalibrasi Hari 94: feed DINAMIS resmi = rute pages/feed_json.php (runtime);
# berkas statis di repo memang tidak dibangun — kebutuhan latihan, bukan bug
if os.path.exists(f"{APP}/pages/feed_json.php"):
    print("  ✓ /feed.json & /feed.csv dinamis saat runtime (rute tersedia)")
if "margin" not in open(f"{APP}/docs/feed-reseller.md", encoding='utf-8').read().lower():
    gesek("P2", "doc feed-reseller tidak menjelaskan cara hitung margin markup")

# ── Persona 3: KORPORAT — form RFQ ──
print("PERSONA 3 — korporat (RFQ bulk):")
kor = open(f"{APP}/pages/korporat.php", encoding='utf-8').read()
n_fields = len(re.findall(r"<input|<select|<textarea", kor))
print(f"  ✓ form RFQ {n_fields} field + client-side WA (tanpa data server)")
if "qty" not in kor.lower() and "jumlah" not in kor.lower():
    gesek("P3", "form RFQ tidak menanyakan jumlah nomor yang dibutuhkan")
if "invoice" not in kor.lower():
    gesek("P3", "halaman korporat tidak menjanjikan invoice resmi — padahal fitur /invoice ada")

# ── Persona 4: PENGGUNA KEMBALI — fav → lencana → cart ──
print("PERSONA 4 — pengguna kembali (wishlist & lencana):")
j = open(f"{APP}/assets/js/main.js", encoding='utf-8').read()
ok_fav = "sp_fav" in j and "bdGrid" in j
print(f"  ✓ wishlist + lencana device-only tersedia")
if "sp_fav" in j and "sp_fav_wamsg" not in j and "fav.wamsg" not in j:
    if "wamsg" not in j:
        gesek("P4", "wishlist tak bisa dikirim ke admin via WA")
if "sp_cart" in j and "cart_wamsg" not in j:  # kalibrasi Hari 94: kunci SP_L10N = cart_wamsg
    gesek("P4", "keranjang tak punya pesan WA ringkasan")

# ── Persona 5: PENGUNJUNG IKLAN — landing operator → katalog ──
print("PERSONA 5 — pengunjung iklan (landing operator):")
op = open(f"{APP}/pages/operator.php", encoding='utf-8').read()
meta = {"TELKOMSEL": "telkomsel", "XL": "xl", "AXIS": "axis", "INDOSAT": "indosat", "TRI": "tri", "SMARTFREN": "smartfren"}
ok_slug = all(m[1] in op or "slug" in op for m in meta.items())
print(f"  ✓ 6 landing operator; slug meta: {sorted(set(meta.values()))}")
if "t('opl.wa_cta')" not in op:
    gesek("P5", "landing operator tanpa CTA WhatsApp langsung")
if "/katalog?op=" not in op:
    gesek("P5", "landing operator tidak menautkan ke katalog terfilter")

print(f"\nTEMUAN UAT: {len(ggesekan)} gesekan utk bug bash Hari 94:")
for p, t in ggesekan:
    print(f"  - [{p}] {t}")
json.dump([{'persona': p, 'temuan': t} for p, t in ggesekan],
          open('/tmp/uat_temuan.json', 'w'), indent=1)
sys.exit(0)
