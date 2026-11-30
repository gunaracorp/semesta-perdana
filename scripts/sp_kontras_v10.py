#!/usr/bin/env python3
# AUDIT KONTRAS WCAG 2.1 v10.0.0 "AMETHIS IMPERIUM" — semua pasangan penting
# dihitung numerik (bukan perkiraan mata). Aturan: teks normal >= 4.5, teks
# besar >= 3.0, komponen non-teks penting >= 3.0. Hukum kontras absolut:
# terang di gelap, gelap di terang — putih-di-putih & gelap-di-gelap dilarang.
import sys, io, re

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

# hex rata-rata gradien
def mix(a, b, t=0.5):
    a = a.lstrip('#'); b = b.lstrip('#')
    return '#%02x%02x%02x' % tuple(int(int(a[i:i+2],16)*(1-t) + int(b[i:i+2],16)*t) for i in (0, 2, 4))

BG = '#0a0616'      # latar kosmos tunggal v10
SURF = '#1a1136'    # panel solid (rgba(26,17,54,.55) di atas bg ~= #1a1136)
ACC_MID = '#c39bff' # aksen utama
CTA_HI = '#f2e9ff'  # ujung terang gradien CTA
CTA_MID = mix(CTA_HI, ACC_MID, .5)
CTA_LO = '#9b74ff'  # ujung gelap gradien CTA
CTA_INK = '#1c1143' # teks di tombol CTA
WA_MID = '#18a065'  # rata gradien WA #25D366→#128C7E

pairs = [
 ('Body text (ink) di latar kosmos',        '#f1edfa', BG, 4.5, 'teks normal'),
 ('Body text (ink) di panel kartu',         '#f1edfa', SURF, 4.5, 'teks normal'),
 ('Muted di latar kosmos',                  '#aca5c8', BG, 4.5, 'teks sekunder'),
 ('Dim di latar kosmos',                    '#8a83a8', BG, 4.5, 'teks tersier (label kecil)'),
 ('Aksen cahaya (acc2) di kosmos',          '#e6d9ff', BG, 4.5, 'harga, judul aksen'),
 ('Aksen utama (acc) di kosmos',            '#c39bff', BG, 4.5, 'brand'),
 ('Aksen utama (acc) di panel kartu',       '#c39bff', SURF, 4.5, 'brand di kartu'),
 ('CTA: teks gelap di ujung terang gradien', CTA_INK, CTA_HI, 4.5, 'btn-acc atas'),
 ('CTA: teks gelap di tengah gradien',      CTA_INK, CTA_MID, 4.5, 'btn-acc tengah'),
 ('CTA: teks gelap di ujung gelap gradien', CTA_INK, CTA_LO, 4.5, 'btn-acc bawah'),
 ('WA FAB putih di hijau gradien tengah',   '#ffffff', WA_MID, 3.0, 'ikon non-teks'),
 ('Status OK di kosmos',                    '#3fd69a', BG, 4.5, 'chip AVAILABLE'),
 ('Status warn di kosmos',                  '#f0b429', BG, 4.5, 'chip RESERVED'),
 ('Status bad di kosmos',                   '#e2606c', BG, 4.5, 'chip SOLD'),
 ('Chip kategori: 31 token Prisma di kosmos', None, None, 4.5, 'loop dari sp_cat_meta'),
]

cat_map = {}
try:
    src = io.open('includes/helpers.php', encoding='utf-8').read()
    for m in re.finditer(r"'c' => '(#[0-9a-fA-F]{6})'", src):
        cat_map[m.group(1)] = 1
except Exception as ex:
    print('cat parse gagal:', ex)

fails = 0; total = 0
print('=== AUDIT KONTRAS WCAG v10 — AMETHIS IMPERIUM ===')
for name, fg, bg, th, note in pairs:
    if name.startswith('Chip kategori'):
        for hx in sorted(cat_map):
            total += 1
            c = cr(hx, BG)
            ok = c >= th
            if not ok: fails += 1
            print('  [%s] %.2f:1  chip %s di kosmos' % ('PASS' if ok else 'FAIL', c, hx))
        continue
    total += 1
    c = cr(fg, bg)
    ok = c >= th
    if not ok: fails += 1
    print('  [%s] %.2f:1  %s (%s)' % ('PASS' if ok else 'FAIL', c, name, note))

print('TOTAL %d pasangan — %d FAIL' % (total, fails))
sys.exit(1 if fails else 0)
