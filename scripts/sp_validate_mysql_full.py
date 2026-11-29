#!/usr/bin/env python3
"""v5.1.0 — validasi numbers-mysql-full.sql + bangun SQLite uji (SP_MYSQL_TEST_DSN).

1. Parse ulang SQL hasil generator → harus tepat 177.855 baris, 178 batch.
2. Cocokkan 25 sampel acak dengan /tmp/sp_mysql_samples.json (dari engine).
3. Bangun /tmp/sp-test-full.sqlite dengan kolom identik → dipakai aplikasi
   PHP lokal lewat env SP_MYSQL_TEST_DSN untuk menguji jalur mysql-mode
   tanpa server MySQL (di hosting: benar-benar MySQL).
"""
import json
import os
import re
import sqlite3
import sys

APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "semesta-perdana-php")
SQL = os.path.join(APP, "database", "numbers-mysql-full.sql")
OUT_DB = "/tmp/sp-test-full.sqlite"
SAMPLES = "/tmp/sp_mysql_samples.json"

ROW_RE = re.compile(
    r"^\('(\d+)',(\d+),'([A-Z]+)',(\d+),'([A-Z]*)','([a-z0-9]*)','([a-z0-9|]*)','(\d)',(\d+),(\d+),((?:'88'|'00')|NULL)\)[,;]$"
)

rows = []
batches = 0
with open(SQL, encoding="utf-8") as f:
    for line in f:
        s = line.strip()
        if s.startswith("INSERT INTO"):
            batches += 1
            continue
        m = ROW_RE.match(s)
        if m:
            nomor, harga, status, umur, op, primary, cats, run_d, run_len, slen, ekor = m.groups()
            rows.append((nomor, int(harga), status, int(umur), op, primary, cats,
                         run_d, int(run_len), int(slen), None if ekor == "NULL" else ekor.strip("'")))

print(f"baris ter-parse: {len(rows)} | batch INSERT: {batches}")
assert len(rows) == 177855, "jumlah baris salah!"
assert batches == 178, "jumlah batch salah!"

# cocokkan sampel acak (baris ke-i sesuai urutan tulis)
samples = json.load(open(SAMPLES))
# urutan baris di file = urutan rows generator = sama; cari by nomor
bynum = {}
for r in rows:
    bynum[r[0]] = r
for s in samples:
    r = bynum[s[0]]
    assert r[1] == s[1] and r[2] == s[2] and r[3] == s[3], f"sampel {s[0]}: dasar beda"
    assert r[4] == s[4], f"sampel {s[0]}: operator {r[4]} ≠ {s[4]}"
    assert r[5] == s[5], f"sampel {s[0]}: primary beda"
    assert r[6] == s[6], f"sampel {s[0]}: cats beda"
    assert r[7] == s[7] and r[8] == s[8] and r[9] == s[9] and r[10] == s[10], f"sampel {s[0]}: pola beda"
print("25 sampel acak: cocok 100% dgn engine")

# bangun sqlite uji
if os.path.exists(OUT_DB):
    os.remove(OUT_DB)
con = sqlite3.connect(OUT_DB)
con.executescript("""
CREATE TABLE numbers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  nomor TEXT NOT NULL UNIQUE,
  harga INTEGER NOT NULL DEFAULT 0,
  status TEXT NOT NULL DEFAULT 'AVAILABLE',
  umur_hari INTEGER NOT NULL DEFAULT 0,
  operator TEXT NOT NULL DEFAULT '',
  cat_primary TEXT NOT NULL DEFAULT '',
  cats TEXT NOT NULL DEFAULT '',
  run_d TEXT NOT NULL DEFAULT '',
  run_len INTEGER NOT NULL DEFAULT 1,
  serial_len INTEGER NOT NULL DEFAULT 1,
  ekor TEXT NULL,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP,
  updated_at TEXT DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_status ON numbers(status);
CREATE INDEX idx_operator ON numbers(operator);
""")
# id eksplisit 1..177855 (sama seperti AUTO_INCREMENT MySQL)
ins = con.executemany(
    "INSERT INTO numbers (id, nomor, harga, status, umur_hari, operator, cat_primary, cats, run_d, run_len, serial_len, ekor) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
    [(i + 1, *r) for i, r in enumerate(rows)],
)
con.commit()
cur = con.execute("SELECT COUNT(*), SUM(status='AVAILABLE') FROM numbers")
c, av = cur.fetchone()
print(f"sqlite uji: {c} baris, {av} available → {OUT_DB} ({os.path.getsize(OUT_DB)//(1024*1024)} MB)")
con.close()
print("VALIDASI LOLOS")
