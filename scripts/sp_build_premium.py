#!/usr/bin/env python3
"""
Susun dataset premium (subset ringan dari hasil scrape basmallahperdana.com)
untuk data/numbers.csv situs SEMESTA PERDANA (mode CSV).
Target ±600 nomor: variasi pola + operator, harga premium di atas Rp 150rb.
"""
import csv
import os
import random
from collections import defaultdict, Counter

SRC = os.path.join(os.environ.get("SP_ROOT", "/home/z/my-project/download"),
                   "basmallah-scraper", "basmallah-numbers-kurasi-pattern.csv")
SITE = os.path.join(os.environ.get("SP_ROOT", "/home/z/my-project/download"),
                    "semesta-perdana-php", "data", "numbers.csv")
OUT_PREMIUM = os.path.join(os.environ.get("SP_ROOT", "/home/z/my-project/download"),
                           "basmallah-scraper", "data-premium-subset.csv")

# kuota per pola utama (primary) — proporsional & variatif
QUOTA = {
    "pasangan": 100, "aabb": 80, "abab": 80, "abba": 60,
    "berurutan": 80, "ekor88": 80, "ekor00": 50, "tahun": 60,
    "simetris": 20, "kembar": 90,
}
MIN_PRICE = 150000
TARGET = 600

rows = list(csv.DictReader(open(SRC, encoding="utf-8")))
rows = [r for r in rows if r["harga"] and int(r["harga"]) >= MIN_PRICE]
print(f"kandidat (harga >= {MIN_PRICE:,}): {len(rows)}")

random.seed(20261127)
buckets = defaultdict(list)
for r in rows:
    buckets[r["pola"]].append(r)

picks = []
for pola, quota in QUOTA.items():
    b = buckets.get(pola, [])
    if not b:
        continue
    # sort harga desc, lalu sebarkan operator: ambil per operator bergiliran
    b.sort(key=lambda r: (-int(r["harga"]), r["nomor"]))
    by_op = defaultdict(list)
    for r in b:
        by_op[r["operator"]].append(r)
    # bobot operator sebanding dengan keberadaan
    ops = list(by_op.keys())
    random.shuffle(ops)
    it = 0
    while len([p for p in picks if p["pola"] == pola]) < min(quota, len(b)) and it < 2000:
        op = ops[it % len(ops)]
        if by_op[op]:
            picks.append(by_op[op].pop(0))
        it += 1
        if all(not v for v in by_op.values()):
            break
    have = len([p for p in picks if p["pola"] == pola])
    if have < quota:  # kuota kurang → isi dari sisa tertinggi
        for r in b:
            if have >= quota: break
            if r in by_op.get("", []) or r not in picks:
                if r not in picks:
                    picks.append(r); have += 1

# kalau masih kurang dari target, isi dari kandidat lain harga tertinggi
if len(picks) < TARGET:
    chosen = {p["nomor"] for p in picks}
    rest = sorted([r for r in rows if r["nomor"] not in chosen], key=lambda r: -int(r["harga"]))
    picks += rest[: TARGET - len(picks)]

# cap target
picks = picks[:TARGET]
cnt_pola = Counter(p["pola"] for p in picks)
cnt_op = Counter(p["operator"] for p in picks)
print("per pola:", dict(cnt_pola))
print("per operator:", dict(cnt_op))
print("harga min-max:", min(int(p["harga"]) for p in picks), "-", max(int(p["harga"]) for p in picks))

# urutkan "terbaru" variatif: acak stabil lalu tulis dgn umur 1..30
random.shuffle(picks)
with open(SITE, "w", newline="", encoding="utf-8") as f, \
     open(OUT_PREMIUM, "w", newline="", encoding="utf-8") as g:
    w = csv.writer(f); wg = csv.writer(g)
    w.writerow(["id", "nomor", "harga", "status", "umur_hari"])
    wg.writerow(["nomor", "harga", "operator", "pola", "cats"])
    for i, r in enumerate(picks, 1):
        w.writerow([i, r["nomor"], r["harga"], "AVAILABLE", 1 + (i % 30)])
        wg.writerow([r["nomor"], r["harga"], r["operator"], r["pola"], r["cats"]])
print(f"TULIS: {SITE} ({TARGET} baris) + {OUT_PREMIUM}")

# ---------- v4.4.0 (Hari 4): histori harga + penanda turun ----------
# price-history.json: {nomor: {riwayat: [[tanggal, harga], ...], turun: bool}}
# Maksimal 12 titik per nomor; entri tanpa pembaruan >120 hari dibuang (kendali ukuran).
import json
import time
from datetime import date, timedelta

HIST = os.path.join(os.path.dirname(SITE), "price-history.json")
try:
    prev = json.load(open(HIST, encoding="utf-8"))
except Exception:
    prev = {}
CUTOFF = (date.today() - timedelta(days=120)).isoformat()
today = time.strftime("%Y-%m-%d")
out = {}
for n, v in prev.items():
    riwayat = v.get("riwayat") or []
    if riwayat and riwayat[-1][0] >= CUTOFF:
        out[n] = v
for r in picks:
    n = r["nomor"]
    h = int(r["harga"])
    e = out.get(n) or {}
    riwayat = e.get("riwayat") or []
    if not riwayat or riwayat[-1][1] != h:
        riwayat.append([today, h])
        riwayat = riwayat[-12:]
    turun = len(riwayat) >= 2 and riwayat[-1][1] < riwayat[-2][1]
    out[n] = {"riwayat": riwayat, "turun": turun}
with open(HIST, "w", encoding="utf-8") as f:
    json.dump(out, f, ensure_ascii=False)
nturun = sum(1 for v in out.values() if v["turun"])
print(f"HISTORI HARGA: {len(out)} nomor → {HIST} | harga turun: {nturun}")
