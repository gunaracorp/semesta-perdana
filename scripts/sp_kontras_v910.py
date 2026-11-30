#!/usr/bin/env python3
# AUDIT KONTRAS WCAG 2.1 v9.1.0 "SATU CAHAYA" — semua pasangan penting dihitung
# numerik (bukan perkiraan mata). Aturan: teks normal >= 4.5, teks besar >= 3.0,
# komponen non-teks penting >= 3.0. Hukum kontras absolut: terang di gelap,
# gelap di terang — putih-di-putih & gelap-di-gelap dilarang.
import re

def lum(h):
    h = h.lstrip('#')
    if len(h) == 3: h = ''.join(c*2 for c in h)
    def ch(c):
        c = c / 255
        return c / 12.92 if c <= 0.04045 else ((c + 0.055) / 1.055) ** 2.4
    r, g, b = int(h[0:2],16), int(h[2:4],16), int(h[4:6],16)
    return 0.2126*ch(r) + 0.7152*ch(g) + 0.0722*ch(b)

def cr(fg, bg):
    l1, l2 = lum(fg), lum(bg)
    if l1 < l2: l1, l2 = l2, l1
    return (l1 + 0.05) / (l2 + 0.05)

# Pasangan: (nama, fg, bg, ambang, catatan)
BG = '#04060f'   # latar kosmos tunggal
SURF = '#0d132a' # panel solid (rgba .55 di atas bg ~= #0d132a)
GOLD_BG = '#d4a53f'  # warna emas rata-rata tombol CTA (gradien #f9ecc0→#b8912e)
GOLD_BG_HI = '#f9ecc0'
GOLD_BG_LO = '#b8912e'
WA_MID = '#18a065'  # rata gradien WA #25D366→#128C7E

pairs = [
 ('Body text (ink) di latar kosmos',        '#f3efe3', BG, 4.5, 'teks normal'),
 ('Body text (ink) di panel kartu',         '#f3efe3', SURF, 4.5, 'teks normal'),
 ('Muted di latar kosmos',                  '#aab2c8', BG, 4.5, 'teks sekunder'),
 ('Dim di latar kosmos',                    '#828cab', BG, 4.5, 'teks tersier (label kecil)'),
 ('Nav link (muted) di latar kosmos',       '#aab2c8', BG, 4.5, 'teks nav'),
 ('Gold cahaya (gold2) di kosmos',          '#f6df9e', BG, 4.5, 'harga, judul aksen'),
 ('Gold imperial di kosmos',                '#e6c268', BG, 4.5, 'brand'),
 ('Gold imperial di panel kartu',           '#e6c268', SURF, 4.5, 'brand di kartu'),
 ('CTA emas: teks gelap di ujung terang gradien', '#1a1408', GOLD_BG_HI, 4.5, 'btn-gold atas'),
 ('CTA emas: teks gelap di tengah gradien', '#1a1408', GOLD_BG, 4.5, 'btn-gold tengah'),
 ('CTA emas: teks gelap di ujung gelap gradien', '#1a1408', GOLD_BG_LO, 4.5, 'btn-gold bawah — large/bold teks'),
 ('Success (AVAILABLE) di kosmos',          '#3fd69a', BG, 4.5, 'status chip'),
 ('Warning (RESERVED) di kosmos',           '#f0b429', BG, 4.5, 'status chip'),
 ('Error (SOLD) di kosmos',                 '#e2606c', BG, 4.5, 'status chip'),
 ('Hide (HIDDEN) di kosmos',                '#8891a8', BG, 4.5, 'status chip'),
 ('Teks panel WA chat (ink) di latar chat', '#f3efe3', '#0a1024', 4.5, 'wac-body gelap'),
 ('Ikon putih di FAB WhatsApp (non-teks)',  '#ffffff', WA_MID, 3.0, 'ikon 3:1 non-teks'),
 ('Kategori kembar chip di kosmos',         '#5ee7d0', BG, 4.5, 'chip terang'),
 ('Kategori kwartet chip di kosmos',        '#b39aff', BG, 4.5, 'chip terang'),
 ('Kategori digit10 chip di kosmos',        '#a8b4c4', BG, 4.5, 'chip paling redup'),
 ('Kategori octa chip di kosmos',           '#e6c268', BG, 4.5, 'chip emas'),
]

# audit latar chip (10% alpha di atas bg) — teks chip vs latar chipnyanya sendiri
def blend(fg, bg, a=0.10):
    f = [int(fg.lstrip('#')[i:i+2],16) for i in (0,2,4)]
    b = [int(bg.lstrip('#')[i:i+2],16) for i in (0,2,4)]
    return '#%02x%02x%02x' % tuple(round(f[i]*a + b[i]*(1-a)) for i in range(3))

chip_extra = []
for name, hexc in [('kembar','#5ee7d0'), ('kwartet','#b39aff'), ('digit10','#a8b4c4'), ('ekor00','#d5dfe8')]:
    bgc = blend(hexc, BG)
    chip_extra.append((f'Chip {name}: teks {hexc} di latar chipnyanya {bgc}', hexc, bgc, 4.5, 'chip 10% alpha'))

fails = 0
print('%-62s %8s  %-5s %-6s %s' % ('PASANGAN', 'RASIO', 'TARGET', 'STATUS', 'CATATAN'))
print('-' * 100)
for name, fg, bg, target, note in pairs + chip_extra:
    r = cr(fg, bg)
    ok = r >= target
    if not ok: fails += 1
    print('%-62s %7.2f:1  %-5s %-6s %s' % (name, r, f'{target}:1', 'PASS' if ok else 'FAIL', note))
print('-' * 100)
print('TOTAL: %d pasangan, %d FAIL' % (len(pairs)+len(chip_extra), fails))
# pemeriksaan hukum kontras absolut: pasangan sama-sama terang / sama-sama gelap
print()
print('Hukum kontras absolut (larangan):')
ww = cr('#ffffff', '#f4f1ea'); dd = cr('#1a2237', '#04060f')
print('  teks putih di latar putih  : %.2f:1 -> DILARANG (mustahil di v9.1.0: tema tunggal gelap)' % ww)
print('  teks gelap di latar gelap  : %.2f:1 -> DILARANG (mustahil di v9.1.0: tema tunggal gelap)' % dd)
print('  teks ink di latar kosmos   : %.2f:1 -> WAJIB, terpenuhi' % cr('#f3efe3', BG))
print('  teks gelap di tombol emas  : %.2f:1 -> WAJIB, terpenuhi (bertolak belakang)' % cr('#1a1408', GOLD_BG))
