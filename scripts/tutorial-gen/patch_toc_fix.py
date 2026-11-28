#!/usr/bin/env python3
"""Perbaikan TOC final: hapus entri Bab-1 versi hyperlink (ganda dgn entri statis).
Struktur field sudah benar: begin+instr+separate @F -> 56 entri statis -> end @paragraf tersendiri."""
import re, shutil, zipfile, os

DOC = '/home/z/my-project/download/Panduan-Deploy-Shared-Hosting-SEMESTA-PERDANA-v5.docx'
TMP = '/tmp/docx-fix2'
shutil.rmtree(TMP, ignore_errors=True)
with zipfile.ZipFile(DOC) as z:
    z.extractall(TMP)
dp = os.path.join(TMP, 'word/document.xml')
xml = open(dp, encoding='utf-8').read()

mi = re.search(r'<w:instrText[^>]*>\s*TOC[^<]*</w:instrText>', xml)
p0 = xml.rfind('<w:p>', 0, mi.start())
p1 = xml.find('</w:p>', mi.start()) + len('</w:p>')
F = xml[p0:p1]
mhl = re.search(r'<w:hyperlink w:history="1"[^>]*>.*?</w:hyperlink>', F, re.S)
assert mhl, "blok hyperlink tidak ditemukan"
F_baru = F.replace(mhl.group(0), '')
xml = xml[:p0] + F_baru + xml[p1:]

# verifikasi struktur
b = len(re.findall(r'fldCharType="begin"', xml)); s = len(re.findall(r'fldCharType="separate"', xml)); e = len(re.findall(r'fldCharType="end"', xml))
n_entri = len(re.findall(r'<w:pStyle w:val="TOC[123]"/>', xml))
sep = xml.find('fldCharType="separate"'); end = xml.find('fldCharType="end"')
c1 = xml.find('Kartu Cek Cepat untuk Dicetak</w:t>')
n_bab1 = xml.count('Bab 1 — Selamat Datang — Apa yang Akan Kita Kerjakan')
print(f"fldChar b/s/e: {b}/{s}/{e} | entri TOC: {n_entri} | urutan benar: {sep < c1 < end} | kemunculan judul Bab1: {n_bab1} (harus 2: entri+heading)")
assert (b, s, e) == (1, 1, 1) and sep < c1 < end and n_bab1 == 2
open(dp, 'w', encoding='utf-8').write(xml)
with zipfile.ZipFile(DOC, 'w', zipfile.ZIP_DEFLATED) as z:
    for root, _, files in os.walk(TMP):
        for f in files:
            full = os.path.join(root, f)
            z.write(full, os.path.relpath(full, TMP))
print("TERSIMPAN:", DOC)
