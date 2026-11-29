#!/usr/bin/env python3
"""v5.1.3 — AUDIT KONTRAS WCAG 2.1 MODE SIANG (terukur, bukan opini).
Setiap pasangan teks×latar pada permukaan gelap permanen dihitung rasionya
(sebelum vs sesudah fix). Standar: AA normal >= 4.5:1, teks besar >= 3:1.
Jalankan: python3 scripts/sp_kontras_audit.py → exit 0 = semua pasangan lolos."""
import sys

def lum(hexc):
    r, g, b = (int(hexc[i:i+2], 16)/255 for i in (0, 2, 4))
    f = lambda c: c/12.92 if c <= 0.04045 else ((c+0.055)/1.055)**2.4
    return 0.2126*f(r) + 0.7152*f(g) + 0.0722*f(b)

def rasio(t, b):
    l1, l2 = sorted((lum(t), lum(b)), reverse=True)
    return (l1+0.05)/(l2+0.05)

def campur(atas, bawah, a):
    """komposit rgba(atas,a) di atas bawah (hex) → hex"""
    c = tuple(round(a*int(atas[i:i+2], 16) + (1-a)*int(bawah[i:i+2], 16)) for i in (0, 2, 4))
    return '%02x%02x%02x' % c

BG = 'f4f1ea'            # --bg mode siang
FOOTER = campur('03050d', BG, .78)   # .site-footer (gelap permanen)
HEADER = campur('040711', BG, .78)   # .site-header.scrolled
KARTU_LAMA = campur('0d132a', BG, .60)  # .contact-box gradient stop 45%+ (LAMA)
INPUT = campur('050916', 'fbf8f1', .72)  # .search-row/.select di panel terang
KARTU_BARU = 'fefdfb'                # kartu kontak sesudah (putih gading)

uji = [
    # (komponen, teks SEBELUM, teks SESUDAH, latar, keterangan)
    ('Footer: tautan kolom (.f-col a)',        '565f7a', 'c9d1e0', FOOTER, '--muted gelap di footer gelap'),
    ('Footer: copyright (.copy)',              '565f7a', 'c9d1e0', FOOTER, ''),
    ('Footer: disclaimer (.disclaimer)',       '5c6478', 'a9b1c2', FOOTER, '--dim'),
    ('Footer: chip keamanan (.sec-badge)',     '146a4b', '63d9a6', FOOTER, '--ok hijau gelap di footer gelap'),
    ('Footer: judul kolom (.f-col h4)',        '7a5f12', 'e6c268', FOOTER, '--gold gelap di footer gelap'),
    ('Header: nav (.nav a)',                   '565f7a', 'c9d1e0', HEADER, '--muted di header gelap'),
    ('Header: nama brand (.brand-name)',       '6d5610', 'f6df9e', HEADER, 'gradien emas gelap'),
    ('Header: tagline (.brand-tag)',           '5c6478', 'a9b1c2', HEADER, '--dim'),
    ('Katalog: teks input (.search-row/.select)', '1a2237', 'f3efe3', INPUT, '--ink gelap di input gelap'),
    ('Kontak: subjudul (.sec-sub)',            '565f7a', '3f3a9e', KARTU_LAMA if False else KARTU_BARU, 'ungu-indigo (pilihan pemilik) di kartu terang'),
    ('Kontak: jam layanan (.contact-meta)',    '565f7a', '514b9d', KARTU_LAMA if False else KARTU_BARU, ''),
]

gagal = 0
print(f"{'KOMPONEN':<44} {'SEBELUM':>9} {'SESUDAH':>9}  STATUS")
print('-' * 78)
for nama, sb, sd, bg, ket in uji:
    rs, rd = rasio(sb, bg), rasio(sd, bg)
    # kartu kontak: bandingkan sebelum di latar LAMA vs sesudah di latar BARU
    if nama.startswith('Kontak'):
        rs = rasio(sb, KARTU_LAMA)
    ok = rd >= 4.5
    if not ok: gagal += 1
    print(f"{nama:<44} {rs:>8.2f}:1 {rd:>8.2f}:1  {'✓ AA' if ok else '✗ GAGAL'}")
print('-' * 78)
print(f"Latar komposit terukur: footer={FOOTER} header={HEADER} input={INPUT} kartu-lama={KARTU_LAMA}")
print('SEMUA PASANGAN LOLOS WCAG AA' if gagal == 0 else f'{gagal} pasangan GAGAL')
sys.exit(0 if gagal == 0 else 1)
