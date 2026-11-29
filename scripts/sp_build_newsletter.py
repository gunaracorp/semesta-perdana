#!/usr/bin/env python3
"""Hari 81 Worklog-99 (v4.81.0): pembangun newsletter bulanan.
HTML email ringkas (tabel inline-CSS utk klien email): nomor unggulan
(termurah tersedia per kategori top), artikel terbaru, CTA WA, catatan
berhenti berlangganan. JUJUR: aplikasi TIDAK menyimpan email pembaca
(privasi) — pengiriman manual oleh pengelola lewat tool email eksternal;
daftar dikelola di luar aplikasi."""
import os
import json, math, os, sys
from collections import Counter

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from sp_engine_port import load_index

APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'semesta-perdana-php')
OUT = os.path.join(APP, 'docs', 'newsletter')
SITE = 'https://semestaperdana.web.id'
MARKUP = {'default': 5, 'cats': {'ekor88': 20, 'kembar': 12, 'pasangan': 10, 'berurutan': 8, 'tahun': 6}}

def disp(p, cats):
    for c, pct in MARKUP['cats'].items():
        if c in cats:
            p_ct = pct
            break
    else:
        p_ct = MARKUP['default']
    return int(p) if p_ct <= 0 else int(math.ceil(int(p) * (100 + p_ct) / 100000)) * 1000

def rp(n):
    return 'Rp ' + f"{n:,}".replace(',', '.')

def main():
    idx = [x for x in load_index() if x['s'] == 'AVAILABLE']
    import re as _re
    for x in idx:
        n = x['n']
        fnum = (n[:4] + ' ' + n[4:8] + ' ' + n[8:]) if len(n) == 12 else ((n[:4] + ' ' + n[4:7] + ' ' + n[7:]) if len(n) == 11 else _re.sub(r'(\d{4})(?=\d)', r'\1 ', n))
        x['path'] = '/nomor/' + str(int(x['id'])) + '/' + fnum.replace(' ', '-')
    os.makedirs(OUT, exist_ok=True)
    # unggulan: termurah tersedia dari 5 kategori teratas (beragam, data nyata)
    cnt = Counter()
    for x in idx:
        for c in x['cats']:
            cnt[c] += 1
    top5 = [c for c, _ in cnt.most_common(5)]
    unggulan = []
    seen = set()
    for c in top5:
        for x in sorted(idx, key=lambda i: disp(i['p'], i['cats'])):
            if c in x['cats'] and x['id'] not in seen:
                unggulan.append(x)
                seen.add(x['id'])
                break
    arts = []
    ipath = os.path.join(APP, 'data', 'artikel', 'index.json')
    if os.path.exists(ipath):
        arts = json.load(open(ipath, encoding='utf-8'))['artikel'][:2]
    bulan = '2027-02'
    rows = ''.join(
        f"<tr><td style=\"padding:10px 14px;border-bottom:1px solid #eee;font-family:monospace;font-size:15px\">{x['n']}</td>"
        f"<td style=\"padding:10px 14px;border-bottom:1px solid #eee;font-size:13px;color:#555\">{x['op']} · {', '.join(x['cats'][:2])}</td>"
        f"<td style=\"padding:10px 14px;border-bottom:1px solid #eee;text-align:right\"><b>{rp(disp(x['p'], x['cats']))}</b></td>"
        f"<td style=\"padding:10px 14px;border-bottom:1px solid #eee\"><a href=\"{SITE}{x['path']}\" style=\"color:#a07d1c\">Lihat →</a></td></tr>"
        for x in unggulan)
    art_rows = ''.join(
        f"<tr><td style=\"padding:10px 14px;border-bottom:1px solid #eee\"><b>{a['judul']}</b><br>"
        f"<span style=\"font-size:13px;color:#666\">{a['ringkas']}</span><br>"
        f"<a href=\"{SITE}/artikel/{a['slug']}\" style=\"color:#a07d1c\">Baca →</a></td></tr>"
        for a in arts)
    html = f"""<!doctype html><html><body style="margin:0;background:#f4f1ea;font-family:Georgia,serif">
<table width="100%" cellpadding="0" cellspacing="0"><tr><td align="center">
<table width="620" cellpadding="0" cellspacing="0" style="background:#ffffff;margin:24px 0;border-radius:12px;overflow:hidden">
<tr><td style="background:#060a18;padding:26px 28px;text-align:center">
  <div style="color:#f3d98b;font-size:20px;letter-spacing:3px">SEMESTA PERDANA</div>
  <div style="color:#a8b0c6;font-size:12px;margin-top:4px">Newsletter Bulanan · {bulan} · Dunia Nomor Cantik</div>
</td></tr>
<tr><td style="padding:22px 28px 6px"><h1 style="margin:0;font-size:22px;color:#1a2237">Pilihan bulan ini — 5 nomor unggulan</h1>
<p style="margin:6px 0 0;font-size:13px;color:#666">Termurah tersedia per kategori teratas, langsung dari katalog (harga katalog berlaku).</p></td></tr>
<tr><td><table width="100%" cellpadding="0" cellspacing="0">{rows}</table></td></tr>
<tr><td style="padding:22px 28px 6px"><h1 style="margin:0;font-size:20px;color:#1a2237">Artikel terbaru</h1></td></tr>
<tr><td><table width="100%" cellpadding="0" cellspacing="0">{art_rows}</table></td></tr>
<tr><td style="padding:10px 28px 26px" align="center">
  <a href="{SITE}/katalog" style="display:inline-block;background:#a07d1c;color:#fff;text-decoration:none;padding:12px 26px;border-radius:999px;font-size:14px">Buka Katalog →</a>
  <p style="font-size:12px;color:#888;margin:16px 0 0">Transaksi resmi hanya via WhatsApp admin di situs. Anda menerima email ini karena terdaftar di daftar newsletter pengelola.<br>
  Berhenti: balas email ini dengan subjek "BERHENTI".</p>
</td></tr></table></td></tr></table></body></html>"""
    p = os.path.join(OUT, f"newsletter-{bulan}.html")
    open(p, 'w', encoding='utf-8').write(html)
    json.dump({'bulan': bulan, 'unggulan': [{'id': x['id'], 'nomor': x['n'], 'harga': disp(x['p'], x['cats'])} for x in unggulan],
               'artikel': [a['slug'] for a in arts]},
              open(os.path.join(OUT, 'latest.json'), 'w', encoding='utf-8'), indent=1)
    print(f"newsletter: {p} ({os.path.getsize(p)} B) · {len(unggulan)} unggulan · {len(arts)} artikel")

if __name__ == '__main__':
    main()
