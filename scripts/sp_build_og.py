#!/usr/bin/env python3
"""Hari 73 Worklog-99 (v4.73.0): pembangun OG image (kartu share WhatsApp/
sosmed). PNG 1200×630 — scraper (WhatsApp/IG) tak mendukung SVG, jadi dibangun
statis saat sync. Kartu: latar semesta + cincin emas + judul + harga/domain.
Sumber data: port engine (satu kebenaran)."""
import os
import math, os, sys
from PIL import Image, ImageDraw, ImageFont

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from sp_engine_port import load_index

APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'semesta-perdana-php')
OUT = os.path.join(APP, 'assets', 'og')
MARKUP = {'default': 5, 'cats': {'ekor88': 20, 'kembar': 12, 'pasangan': 10, 'berurutan': 8, 'tahun': 6}}
W, H = 1200, 630
GOLD = (217, 180, 91)
GOLD2 = (243, 217, 139)
INK = (242, 237, 224)
MUT = (168, 176, 198)

def disp(p, cats):
    for c, pct in MARKUP['cats'].items():
        if c in cats:
            p_ct = pct
            break
    else:
        p_ct = MARKUP['default']
    p = int(p)
    return p if p_ct <= 0 else int(math.ceil(p * (100 + p_ct) / 100000)) * 1000

def font(sz, bold=True):
    for p in ['/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf' if bold else '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf']:
        try:
            return ImageFont.truetype(p, sz)
        except Exception:
            continue
    return ImageFont.load_default()

def kartu(judul, sub, harga=None, fname=None):
    im = Image.new('RGB', (W, H), (6, 10, 24))
    d = ImageDraw.Draw(im)
    for i in range(H):  # gradasi halus bawah
        t = i / H
        d.line([(0, i), (W, i)], fill=(6 + int(8 * t), 10 + int(10 * t), 24 + int(18 * t)))
    d.ellipse([W * 0.72, -H * 0.28, W * 1.35, H * 0.85], outline=GOLD, width=5)
    d.ellipse([W * 0.76, -H * 0.24, W * 1.31, H * 0.78], outline=(63, 74, 107), width=3)
    d.ellipse([W * 0.86, H * 0.06, W * 0.885, H * 0.09], fill=GOLD2)
    d.text((64, 58), "SEMESTA PERDANA", font=font(30), fill=GOLD2)
    d.text((64, 100), "Dunia Nomor Cantik", font=font(24, False), fill=MUT)
    # judul dibungkus
    f = font(64)
    words, lines, cur = judul.split(), [], ""
    for w_ in words:
        coba = (cur + " " + w_).strip()
        if d.textlength(coba, font=f) > W - 160:
            lines.append(cur)
            cur = w_
        else:
            cur = coba
    lines.append(cur)
    y = 210
    for ln in lines[:3]:
        d.text((64, y), ln, font=f, fill=INK)
        y += 78
    d.text((64, y + 16), sub, font=font(34, False), fill=MUT)
    if harga:
        d.text((64, H - 128), harga, font=font(56), fill=GOLD2)
    d.text((64, H - 62), "semestaperdana.web.id", font=font(28, False), fill=(140, 148, 172))
    d.text((W - 210, H - 74), "★", font=font(44), fill=GOLD)
    im.save(os.path.join(OUT, fname))
    return fname

def main():
    os.makedirs(OUT, exist_ok=True)
    idx = load_index()
    made = []
    made.append(kartu("Nomor Cantik Transparan", "Pola · harga · status jujur dari sumber terbaru", "Dari Rp 191 rb", "og-home.png"))
    made.append(kartu("Katalog Nomor Cantik", "Cari instan: kembar, pasangan, berurutan, ekor 88", None, "og-katalog.png"))
    made.append(kartu("Blog & Artikel dari Data", "Tren pola dan peta harga — dihitung otomatis tiap pekan", None, "og-artikel.png"))
    made.append(kartu("Promo & Kupon Aktif", "Potongan harga nyata, masa berlaku jelas", None, "og-promo.png"))
    per = {}
    for x in idx:
        if x['s'] == 'AVAILABLE':
            per.setdefault(x['op'], []).append(x)
    for op, xs in sorted(per.items()):
        mn = min(disp(x['p'], x['cats']) for x in xs)
        made.append(kartu(f"Nomor Cantik {op}", f"{len(xs)} nomor tersedia hari ini", f"Mulai Rp {mn:,}".replace(",", "."), f"og-operator-{op.lower()}.png"))
    unggulan = sorted([x for x in idx if x['s'] == 'AVAILABLE'], key=lambda x: -disp(x['p'], x['cats']))[:24]
    for x in unggulan:
        made.append(kartu(x['n'], f"{x['op']} · {' · '.join(x['cats'][:3])}", f"Rp {disp(x['p'], x['cats']):,}".replace(",", "."), f"og-num-{int(x['id'])}.png"))
    print(f"og: {len(made)} kartu → assets/og/")

if __name__ == '__main__':
    main()
