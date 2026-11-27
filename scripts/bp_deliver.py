#!/usr/bin/env python3
"""Generate deliverable akhir: CSV format situs + SQL dump MySQL + verifikasi."""
import csv
import json
import os

OUT = os.environ.get("SP_DATA_DIR", "/home/z/my-project/download/basmallah-scraper")
rows = json.load(open(os.path.join(OUT, "listings-full.json"), encoding="utf-8"))
rows.sort(key=lambda r: r["nomor"])
# verifikasi integritas: bandingkan dgn total unik hasil finalisasi (stats.json)
st_path = os.path.join(OUT, "stats.json")
if os.path.exists(st_path):
    expected = json.load(open(st_path, encoding="utf-8")).get("total_unik")
    if expected:
        assert len(rows) == expected, f"total tidak sesuai: {len(rows)} != {expected}"
else:
    print(f"total: {len(rows)} (stats.json tidak ada — verifikasi dilewati)")

# ---------- CSV format situs SEMESTA PERDANA ----------
p1 = os.path.join(OUT, "site-data-numbers.csv")
with open(p1, "w", newline="", encoding="utf-8") as f:
    w = csv.writer(f)
    w.writerow(["id", "nomor", "harga", "status", "umur_hari"])
    for i, r in enumerate(rows, 1):
        w.writerow([i, r["nomor"], r["harga"], "AVAILABLE", 1 + (i % 30)])

# ---------- SQL dump (schema database/schema.sql) ----------
p2 = os.path.join(OUT, "database-numbers.sql")
with open(p2, "w", encoding="utf-8") as f:
    f.write("-- SEMESTA PERDANA — data nomor hasil scrape basmallahperdana.com\n")
    f.write(f"-- {len(rows)} baris • diproses {time.strftime('%Y-%m-%d') if False else ''}\n")
    import time
    f.write(f"-- dibuat: {time.strftime('%Y-%m-%d %H:%M')} • pakai bersama database/schema.sql\n")
    f.write("-- Jalankan SETELAH schema.sql. Batching 1000 baris per INSERT.\n\n")
    f.write("SET NAMES utf8mb4;\nSTART TRANSACTION;\n\n")
    buf = []
    for i, r in enumerate(rows, 1):
        n = r["nomor_bersih"]
        h = r["harga"] if r["harga"] is not None else 0
        u = 1 + (i % 30)
        buf.append(f"('{n}',{h},'AVAILABLE',{u})")
        if len(buf) == 1000:
            f.write("INSERT INTO `numbers` (`nomor`,`harga`,`status`,`umur_hari`) VALUES\n"
                    + ",\n".join(buf) + ";\n\n")
            buf = []
    if buf:
        f.write("INSERT INTO `numbers` (`nomor`,`harga`,`status`,`umur_hari`) VALUES\n"
                + ",\n".join(buf) + ";\n\n")
    f.write("COMMIT;\n")
    f.write("-- Kategori pola: jalankan analyzer PHP/Python lalu isi tabel number_categories.\n")

# ---------- verifikasi ----------
with open(p1, encoding="utf-8") as f:
    n1 = sum(1 for _ in f) - 1
size2 = os.path.getsize(p2)
ins = 0
with open(p2, encoding="utf-8") as f:
    for line in f:
        if line.startswith("INSERT"):
            ins += 1
print(f"site-data-numbers.csv : {n1} baris data (header terpisah)")
print(f"database-numbers.sql  : {size2/1048576:.1f} MB, {ins} statement INSERT")
print(f"listings-full.json    : {os.path.getsize(os.path.join(OUT,'listings-full.json'))/1048576:.1f} MB")
for fn in ["basmallah-numbers-full.csv", "basmallah-numbers-kurasi-pattern.csv", "stats.json"]:
    print(f"{fn:38s}: {os.path.getsize(os.path.join(OUT, fn))/1024:.0f} KB")
