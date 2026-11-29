#!/usr/bin/env python3
"""v6.0.0 — AUDIT KONTRAS WCAG 2.1 MODE SIANG (terukur, bukan opini).
Setiap pasangan teks×latar pada permukaan dihitung rasionya (sebelum vs sesudah).
Standar: AA normal >= 4.5:1, teks besar >= 3:1 (tandai nama dengan '[3:1]').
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

# ===== v6.0.0 — SUPER APP SEMESTA PERDANA: mode siang bebas hitam → ungu royal =====
FOOTER_V6  = campur('48349e', BG, .94)   # .site-footer ungu (stop atas = terang, worst case)
HEADER_V6  = campur('4f3aa8', BG, .94)   # .site-header.scrolled ungu
INPUT_V6   = campur('4f3aa8', BG, .96)   # .search-row/.select ungu
TRACK_V6   = 'efe9e2'                    # scrollbar track terang
INK_VIOLET, MUTED_VIOLET, DIM_VIOLET, HIDE_VIOLET = '241b52', '5a5292', '605898', '665ea0'
DIM_TERANG = 'c2c8e2'                    # dim dinaikkan di scope ungu

uji += [
    ('Ungu footer: muted (.f-col a/.copy/.own-legal)', '565f7a', 'c9d1e0', FOOTER_V6, 'teks terang di footer ungu'),
    ('Ungu footer: dim (brand-tag/disclaimer)',        '5c6478', DIM_TERANG, FOOTER_V6, 'dim dinaikkan agar AA di ungu terang'),
    ('Ungu footer: hide (.st-hidden)',                 '61687a', 'c0c3da', FOOTER_V6, ''),
    ('Ungu footer: judul kolom (--gold)',              '7a5f12', 'e6c268', FOOTER_V6, 'emas tetap royal di ungu'),
    ('Ungu footer: chip keamanan (--ok)',              '146a4b', '63d9a6', FOOTER_V6, ''),
    ('Ungu footer: nama PT (.own-name --ink)',         '565f7a', 'f3efe3', FOOTER_V6, ''),
    ('Ungu header: nav (.nav a)',                      '565f7a', 'c9d1e0', HEADER_V6, ''),
    ('Ungu header: tagline (.brand-tag)',              '5c6478', 'ccd1e8', HEADER_V6, 'sedikit lebih terang dari dim scope'),
    ('Ungu header: nama brand gradien (ujung gelap)',  '6d5610', 'd4a838', HEADER_V6, 'teks besar ≥1.35rem tebal'),
    ('Ungu input: teks ketik (--ink terang)',          '1a2237', 'f3efe3', INPUT_V6, ''),
    ('Ungu input: placeholder (--dim terang)',         '5c6478', DIM_TERANG, INPUT_V6, ''),
    ('Siang bebas hitam: ink violet di ivory',         '1a2237', INK_VIOLET, BG, 'ink navi-hitam → violet'),
    ('Siang bebas hitam: muted violet di ivory',       '565f7a', MUTED_VIOLET, BG, ''),
    ('Siang bebas hitam: dim violet di ivory',         '5c6478', DIM_VIOLET, BG, ''),
    ('Siang bebas hitam: hide violet di ivory',        '61687a', HIDE_VIOLET, BG, ''),
    ('Kartu kredit-mitra: ink violet di putih',        '1a2237', INK_VIOLET, 'ffffff', ''),
    ('[3:1] Scrollbar ungu (komponen UI)',                   '050817', '8169c4', TRACK_V6, 'thumb vs track terang'),
]

uji += [
    ('Ungu kartu demo: angka emas (.sc-num/.sc-price)', '6d5610', 'f6df9e', campur('48349e', BG, .92), 'kartu demo hero ungu'),
    ('Ungu kartu demo: teks tag (.sample-tag)',        '5c6478', 'c2c8e2', campur('48349e', BG, .92), ''),
    ('Ungu form kontak: placeholder input',            '5c6478', 'ccd1e8', campur('4f3aa8', 'ffffff', .95), 'di panel terang'),
    ('Ungu testimoni: teks (.testi-txt/.testi-who)',   '565f7a', 'c9d1e0', campur('48349e', BG, .88), ''),
    ('Ungu riwayat versi: judul (.versi-judul)',       '565f7a', 'f3efe3', campur('48349e', BG, .88), ''),
]
gagal = 0
print(f"{'KOMPONEN':<44} {'SEBELUM':>9} {'SESUDAH':>9}  STATUS")
print('-' * 78)
for nama, sb, sd, bg, ket in uji:
    rs, rd = rasio(sb, bg), rasio(sd, bg)
    # kartu kontak: bandingkan sebelum di latar LAMA vs sesudah di latar BARU
    if nama.startswith('Kontak'):
        rs = rasio(sb, KARTU_LAMA)
    # [3:1] di judul = kriteria AA large-text (WCAG 1.4.3 teks besar)
    ambang = 3.0 if '[3:1]' in nama or 'teks besar' in ket or 'gradien' in nama else 4.5
    ok = rd >= ambang
    if not ok: gagal += 1
    print(f"{nama:<44} {rs:>8.2f}:1 {rd:>8.2f}:1  {'✓ AA' if ok else '✗ GAGAL'} (≥{ambang})")
print('-' * 78)
print(f"Latar komposit: v5 footer={FOOTER} header={HEADER} input={INPUT} | v6 ungu: footer={FOOTER_V6} header={HEADER_V6} input={INPUT_V6}")
print('SEMUA PASANGAN LOLOS WCAG AA' if gagal == 0 else f'{gagal} pasangan GAGAL')
sys.exit(0 if gagal == 0 else 1)
