#!/usr/bin/env python3
"""Post-proses WPS: instrText footer dgn switch format + hapus pgNumType kosong."""
import re, shutil, zipfile, os

DOC = '/home/z/my-project/download/Panduan-Deploy-Shared-Hosting-SEMESTA-PERDANA-v5.docx'
TMP = '/tmp/docx-patch'
shutil.rmtree(TMP, ignore_errors=True)
with zipfile.ZipFile(DOC) as z:
    z.extractall(TMP)

# 1. document.xml: hapus <w:pgNumType/> kosong (seksi sampul)
dp = os.path.join(TMP, 'word/document.xml')
xml = open(dp, encoding='utf-8').read()
n1 = len(re.findall(r'<w:pgNumType/>', xml))
xml = xml.replace('<w:pgNumType/>', '')
open(dp, 'w', encoding='utf-8').write(xml)
print('pgNumType kosong dihapus:', n1)

# 2. footer: tentukan footer mana milik seksi Romawi (footerN.xml urutan sesuai seksi)
#    Seksi 2 (TOC) = UPPER_ROMAN, Seksi 3 (isi) = DECIMAL.
#    docx-js membuat footer unik per seksi; urutan relasi ada di document.xml sectPr.
#    Strategi: cari relasi footer di document.xml per seksi.
rels = open(os.path.join(TMP, 'word/_rels/document.xml.rels'), encoding='utf-8').read()
rid2file = dict(re.findall(r'Id="(rId\d+)"[^>]*Target="(footer\d+\.xml)"', rels))
sect_footers = re.findall(r'<w:footerReference w:type="default" r:id="(rId\d+)"/>', xml)
print('footer per seksi:', [rid2file.get(r) for r in sect_footers])

def patch_footer(fname, fmt):
    p = os.path.join(TMP, 'word', fname)
    fx = open(p, encoding='utf-8').read()
    fx2, n = re.subn(r'(<w:instrText[^>]*>)\s*PAGE\s*(</w:instrText>)',
                     r'\1 PAGE \\* ' + fmt + r' \\* MERGEFORMAT \2', fx)
    open(p, 'w', encoding='utf-8').write(fx2)
    print(f'{fname}: {n} field PAGE -> \\* {fmt}')

# seksi indeks: 0=sampul(tanpa footer), 1=TOC(Roman), 2=isi(arabic)
if len(sect_footers) >= 2:
    patch_footer(rid2file[sect_footers[0]], 'ROMAN')
    patch_footer(rid2file[sect_footers[1]], 'arabic')

# 3. bungkus ulang
out = DOC
with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED) as z:
    for root, _, files in os.walk(TMP):
        for f in files:
            full = os.path.join(root, f)
            z.write(full, os.path.relpath(full, TMP))
print('selesai patch ->', out)
