#!/usr/bin/env python3
"""Hari 14 Worklog-99 (v4.14.0): uji regresi statis rilis stabil Fase 1.
Tanpa PHP runtime — memeriksa integritas struktur yang bisa diverifikasi:
1. Setiap rute punya file halaman; halaman baru (admin, versi, 500) ada.
2. Paritas kunci i18n antar 10 file bahasa (jumlah & identitas kunci sama).
3. numbers.csv utuh (header + 600 baris, 5 kolom, angka valid).
4. JSON data valid (bila ada).
5. Keseimbangan kurung PHP di semua pages/*.php & includes/*.php.
6. config.php berisi app_version.
Exit 1 bila ada kegagalan."""
import csv
import glob
import json
import os
import re
import sys

APP = os.environ.get("SP_APP_DIR", "semesta-perdana-php")
gagal = []

def cek(nama, ok, info=""):
    print(("✓" if ok else "✗"), nama, info)
    if not ok:
        gagal.append(nama)

# ---------- 1. rute ↔ file halaman ----------
idx = open(os.path.join(APP, "index.php"), encoding="utf-8").read()
routes = re.findall(r"'\#.*\#',\s*'(\w+)'\]", idx)
pages = {os.path.splitext(os.path.basename(f))[0] for f in glob.glob(os.path.join(APP, "pages", "*.php"))}
special = {"sitemap", "robots"}  # dirender khusus, tetap ada filenya di pages/
missing = [r for r in routes if r not in pages]
cek("rute → file halaman", not missing, f"{len(routes)} rute, hilang: {missing or 'tidak ada'}")
for w in ["admin", "versi", "500", "404"]:
    cek(f"halaman {w}.php ada", os.path.exists(os.path.join(APP, "pages", w + ".php")))

# ---------- 2. paritas i18n ----------
langs = sorted(glob.glob(os.path.join(APP, "lang", "*.php")))
sets = {}
for f in langs:
    t = open(f, encoding="utf-8").read()
    sets[os.path.basename(f)] = set(re.findall(r"^\s+'([\w\-]+)' =>", t, re.M))
ref, refn = None, None
paritas_ok = True
for nama, s in sets.items():
    if ref is None:
        ref, refn = s, nama
        continue
    beda = ref ^ s
    if beda:
        paritas_ok = False
        cek(f"paritas {nama}", False, f"beda vs {refn}: {sorted(beda)[:6]}")
cek("paritas kunci i18n 10 bahasa", paritas_ok, f"{len(langs)} file, {len(ref)} kunci top-level")
for kunci in ["saran_404", "err500", "desc_min", "ops_top", "attr_line", "versi", "admin", "chip_drop"]:
    cek(f"kunci baru '{kunci}' di {os.path.basename(langs[0])}", f"'{kunci}'" in open(langs[0], encoding="utf-8").read())

# ---------- 3. CSV ----------
rows = list(csv.reader(open(os.path.join(APP, "data", "numbers.csv"), encoding="utf-8")))
cek("numbers.csv header", rows[0] == ["id", "nomor", "harga", "status", "umur_hari"], str(rows[0]))
bad = [r for r in rows[1:] if len(r) != 5 or not re.fullmatch(r"08\d{8,11}", r[1]) or not r[2].isdigit()]
cek("numbers.csv baris", not bad and len(rows) > 500, f"{len(rows)-1} nomor, rusak: {len(bad)}")

# ---------- 4. JSON ----------
for f in glob.glob(os.path.join(APP, "data", "*.json")):
    try:
        json.load(open(f, encoding="utf-8"))
        cek("JSON " + os.path.basename(f), True)
    except Exception as e:
        cek("JSON " + os.path.basename(f), False, str(e))

# ---------- 5. keseimbangan kurung PHP ----------
skrip = glob.glob(os.path.join(APP, "pages", "*.php")) + glob.glob(os.path.join(APP, "includes", "*.php"))
hancur = []
for f in skrip:
    t = open(f, encoding="utf-8").read()
    if t.count("{") != t.count("}") or t.count("[") != t.count("]"):
        hancur.append(os.path.basename(f))
cek("keseimbangan kurung PHP", not hancur, f"{len(skrip)} file, masalah: {hancur or 'tidak ada'}")

# ---------- 6. versi ----------
cfg = open(os.path.join(APP, "config.php"), encoding="utf-8").read()
m = re.search(r"'app_version'\s*=>\s*'([\d.]+)'", cfg)
cek("app_version ada", bool(m), m.group(1) if m else "-")

print("\nHASIL:", "SEMUA LOLOS ✓" if not gagal else f"GAGAL: {gagal}")
sys.exit(1 if gagal else 0)
