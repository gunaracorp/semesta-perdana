# -*- coding: utf-8 -*-
"""SEMESTA PERDANA v10 — generator aset brand "AMETHIS IMPERIUM".
Regenerasi: ikon PWA 512/192, kartu OG (home/katalog/promo/artikel/operator/og-num-*),
semua dengan palet violet imperium. QRIS tidak disentuh.
Jalankan: python3 scripts/sp_gen_assets_v10.py
"""
import os, math, sqlite3, io
from PIL import Image, ImageDraw, ImageFont, ImageFilter

ROOT = '/home/z/my-project/semesta-perdana'
F_BOLD = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf'
F_REG  = '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf'
F_MONO = '/usr/share/fonts/truetype/dejavu/DejaVuSansMono-Bold.ttf'

BG1 = (10, 6, 22)      # #0a0616
BG2 = (21, 14, 43)     # #150e2b
ACC = (195, 155, 255)  # #c39bff
ACC2 = (230, 217, 255) # #e6d9ff
ACC_D = (169, 139, 247)# #a98bf7
INK = (241, 237, 250)  # #f1edfa
MUT = (172, 165, 200)  # #aca5c8

def f(sz, bold=True, mono=False):
    p = F_MONO if mono else (F_BOLD if bold else F_REG)
    return ImageFont.truetype(p, sz)

def gradient_bg(w, h):
    img = Image.new('RGB', (w, h), BG1)
    px = img.load()
    for y in range(h):
        t = y / h
        r = int(BG1[0] + (BG2[0] - BG1[0]) * t)
        g = int(BG1[1] + (BG2[1] - BG1[1]) * t)
        b = int(BG1[2] + (BG2[2] - BG1[2]) * t)
        for x in range(w):
            px[x, y] = (r, g, b)
    # glow amethis kanan-atas
    glow = Image.new('RGB', (w, h), (0, 0, 0))
    gd = ImageDraw.Draw(glow)
    gd.ellipse([w*0.52, -h*0.45, w*1.35, h*0.75], fill=(64, 36, 110))
    glow = glow.filter(ImageFilter.GaussianBlur(90))
    img = Image.blend(img, Image.composite(glow, img, Image.new('L', (w, h), 60)), 0.55)
    d = ImageDraw.Draw(img)
    # bintang halus
    pts = [(123, 67), (1101, 49), (960, 233), (212, 470), (848, 571), (1043, 420), (66, 342)]
    for i, (sx, sy) in enumerate(pts):
        sx = int(sx * w / 1200); sy = int(sy * h / 630)
        rr = 1.4 + (i % 3) * 0.5
        d.ellipse([sx-rr, sy-rr, sx+rr, sy+rr], fill=ACC2 if i % 2 else INK)
    return img, d

def arcs(d, w, h):
    # dua busur orbit + titik amethis (motif lama, warna baru)
    c = (int(w*1.02), int(h*0.12))
    r1 = int(w*0.55); r2 = int(w*0.72)
    d.arc([c[0]-r1, c[1]-r1, c[0]+r1, c[1]+r1], start=95, end=205, fill=ACC, width=5)
    d.arc([c[0]-r2, c[1]-r2, c[0]+r2, c[1]+r2], start=100, end=215, fill=(97, 74, 160), width=3)
    d.ellipse([int(w*0.855)-9, int(h*0.05)-9, int(w*0.855)+9, int(h*0.05)+9], fill=ACC2)
    # bintang 4 arah bawah kanan
    bx, by = int(w*0.87), int(h*0.92); s = 14
    d.line([bx-s, by, bx+s, by], fill=ACC, width=4)
    d.line([bx, by-s, bx, by+s], fill=ACC, width=4)

def og_card(title, sub, price, out, title_size=64):
    W, H = 1200, 630
    img, d = gradient_bg(W, H)
    arcs(d, W, H)
    d.text((70, 62), 'SEMESTA PERDANA', font=f(30), fill=ACC)
    d.text((70, 106), 'Dunia Nomor Cantik', font=f(24, bold=False), fill=MUT)
    d.text((70, 218), title, font=f(title_size), fill=INK)
    if sub:
        d.text((70, 312), sub, font=f(34, bold=False), fill=(150, 143, 175))
    if price:
        d.text((70, 500), price, font=f(52), fill=ACC)
    d.text((70, 570), 'semestaperdana.web.id', font=f(24, bold=False), fill=MUT)
    img.save(os.path.join(ROOT, out), 'PNG')
    print('OG  ', out)

def icon(sz, out):
    img = Image.new('RGB', (sz, sz), BG1)
    d = ImageDraw.Draw(img)
    g = Image.new('RGB', (sz, sz), (0, 0, 0))
    gd = ImageDraw.Draw(g)
    gd.ellipse([sz*0.1, sz*0.25, sz*0.95, sz*1.1], fill=(52, 30, 96))
    g = g.filter(ImageFilter.GaussianBlur(sz//14))
    img = Image.blend(img, Image.composite(g, img, Image.new('L', (sz, sz), 70)), 0.6)
    d = ImageDraw.Draw(img)
    c = sz // 2
    r1 = int(sz * 0.42)
    d.ellipse([c-r1, c-r1, c+r1, c+r1], outline=ACC, width=max(3, sz//85))
    r2 = int(sz * 0.30)
    d.ellipse([c-r2, c-r2, c+r2, c+r2], outline=(97, 74, 160), width=max(2, sz//170))
    dot = max(3, sz // 60)
    d.ellipse([c - int(r1*0.62), c - int(r1*0.80) - dot, c - int(r1*0.62) + dot, c - int(r1*0.80) + dot], fill=ACC2)
    d.ellipse([c + int(r1*0.55), c + int(r1*0.62) - dot, c + int(r1*0.55) + dot, c + int(r1*0.62) + dot], fill=ACC2)
    fsz = int(sz * 0.42)
    ft = ImageFont.truetype(F_BOLD, fsz)
    tb = d.textbbox((0, 0), 'SP', font=ft)
    d.text((c - (tb[2]-tb[0])//2 - tb[0], c - (tb[3]-tb[1])//2 - tb[1] - int(sz*0.02)), 'SP', font=ft, fill=ACC2)
    img.save(os.path.join(ROOT, out), 'PNG')
    print('ICO ', out)

# ---------- ikon ----------
icon(512, 'assets/img/icon-512.png')
icon(192, 'assets/img/icon-192.png')

# ---------- OG halaman brand ----------
og_card('Nomor Cantik Transparan', 'Pola · harga · status jujur dari sumber terbaru', 'Dari Rp 191 rb', 'assets/og/og-home.png')
og_card('Katalog Nomor Cantik', '177.855 nomor · filter lengkap · pencarian instan', 'Telkomsel · XL · AXIS · Indosat · TRI · Smartfren', 'assets/og/og-katalog.png', 58)
og_card('Promo & Kupon Aktif', 'Diskon bundling · kupon musiman · harga transparan', 'Cek syarat sebelum order', 'assets/og/og-promo.png', 58)
og_card('Artikel & Panduan', 'Tren pola · peta harga · tips memilih nomor', 'Diperbarui dari data katalog nyata', 'assets/og/og-artikel.png', 58)

ops = {
    'TELKOMSEL': ('Nomor Cantik Telkomsel', '0811 · 0812 · 0813 · 0821 · 0822 · 0851 · 0852'),
    'INDOSAT':   ('Nomor Cantik Indosat', '0814 · 0815 · 0816 · 0855 · 0856 · 0857 · 0858'),
    'XL':        ('Nomor Cantik XL', '0817 · 0818 · 0819 · 0859 · 0877 · 0878'),
    'AXIS':      ('Nomor Cantik AXIS', '0831 · 0832 · 0833 · 0838'),
    'TRI':       ('Nomor Cantik Tri', '0895 · 0896 · 0897 · 0898 · 0899'),
    'SMARTFREN': ('Nomor Cantik Smartfren', '0881 · 0882 · 0883 · 0886 · 0887 · 0888 · 0889'),
}
for op, (t, s) in ops.items():
    og_card(t, s, 'Pola langka & harga jujur per operator', 'assets/og/og-operator-' + op.lower() + '.png', 52)

# ---------- OG nomor (og-num-<id>) ----------
ids = []
ogdir = os.path.join(ROOT, 'assets/og')
for fn in os.listdir(ogdir):
    if fn.startswith('og-num-') and fn.endswith('.png'):
        ids.append(int(fn[len('og-num-'):-4]))
con = sqlite3.connect(os.path.join(ROOT, 'database/numbers.sqlite'))
cur = con.cursor()
CATS = {'kembar':'kembar','pasangan':'pasangan','berurutan':'berurutan','ekor88':'Ekor 88','ekor00':'Ekor 00','abab':'AB AB','aabb':'AA BB','abba':'AB BA','tahun':'Tahun','simetris':'Simetris','triple':'Triple','kwartet':'Kwartet','panca':'Panca','hexa':'Hexa','septa':'Septa','octa':'Octa','pasangan4':'Pasangan ×4','ababab':'AB AB AB','abcabc':'ABC ABC','ababcdcd':'ABAB CDCD','aaabbb':'AAA BBB','digit10':'10 digit','digit11':'11 digit','digit12':'12 digit','palindrom':'Palindrom','ekorK':'Ekor Kembar','ekor68':'Ekor 68','ekor78':'Ekor 78','ekor99':'Ekor 99','hoki':'Hoki 168/888','super':'Super Cantik'}
for nid in sorted(set(ids)):
    row = cur.execute('SELECT nomor, harga, status, operator, cat_primary FROM numbers WHERE id=?', (nid,)).fetchone()
    if not row:
        print('SKIP id', nid, '(tidak ada di DB)'); continue
    nomor, harga, status, op, cat = row
    if len(nomor) == 12: disp = nomor[0:4] + ' ' + nomor[4:8] + ' ' + nomor[8:]
    elif len(nomor) == 11: disp = nomor[0:4] + ' ' + nomor[4:7] + ' ' + nomor[7:]
    else: disp = nomor
    harga = int(harga)
    rp = 'Rp ' + f'{harga:,}'.replace(',', '.')
    img, d = gradient_bg(1200, 630)
    arcs(d, 1200, 630)
    d.text((70, 62), 'SEMESTA PERDANA', font=f(30), fill=ACC)
    d.text((70, 106), 'Dunia Nomor Cantik', font=f(24, bold=False), fill=MUT)
    d.text((70, 220), disp, font=f(62, mono=True), fill=INK)
    d.text((70, 316), (op or '') + ' · ' + CATS.get(cat, cat or ''), font=f(30, bold=False), fill=(150, 143, 175))
    d.text((70, 500), rp, font=f(52), fill=ACC)
    d.text((70, 570), 'semestaperdana.web.id', font=f(24, bold=False), fill=MUT)
    out = 'assets/og/og-num-%d.png' % nid
    img.save(os.path.join(ROOT, out), 'PNG')
    print('OG  ', out, disp)

# ---------- banner CI ----------
p = os.path.join(ROOT, '.github/assets/banner.svg')
if os.path.isfile(p):
    s = io.open(p, encoding='utf-8').read()
    n = 0
    for a, b in (('#e6c268', '#c39bff'), ('#f6df9e', '#e6d9ff'), ('#b8912e', '#8b5cf6'),
                 ('#d9b45b', '#a98bf7'), ('#f3d98b', '#cbaaff'), ('#04060f', '#0a0616'),
                 ('#060a18', '#0a0616')):
        n += s.count(a); s = s.replace(a, b)
    io.open(p, 'w', encoding='utf-8').write(s)
    print('banner.svg diganti', n, 'warna')
print('SELESAI ASET v10')
