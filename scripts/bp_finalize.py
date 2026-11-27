#!/usr/bin/env python3
"""
Finalisasi hasil scrape basmallahperdana.com:
1. Muat items.jsonl → validasi & dedupe
2. Cross-check kelengkapan: total, unik, per-operator (live), per-kategori (live)
3. Output: CSV lengkap, CSV terkurasi (berpola), JSON, laporan markdown
"""
import csv
import json
import os
import re
import time
from collections import Counter
from urllib.request import Request, urlopen

OUT_DIR = os.environ.get("SP_DATA_DIR", "/home/z/my-project/download/basmallah-scraper")
ITEMS = os.path.join(OUT_DIR, "items.jsonl")
UA = ("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
      "(KHTML, like Gecko) Chrome/126.0 Safari/537.36")
TOTAL_EXPECTED = 177855

OP_CANON = {
    "AS": "TELKOMSEL", "SIMPATI": "TELKOMSEL",
    "XL": "XL", "LOOP": "XL",
    "INDOSAT": "INDOSAT", "HALO": "INDOSAT", "MATRIX": "INDOSAT",
    "THREE": "TRI",
    "AXIS": "AXIS",
    "SMARTFREN": "SMARTFREN",
}

# ---------- v4.2.0 (Hari 2): validasi format nomor ----------
# prefix resmi Indonesia (4 digit pertama) → operator kanonik
PREFIX_OP = {
    "0811": "TELKOMSEL", "0812": "TELKOMSEL", "0813": "TELKOMSEL",
    "0821": "TELKOMSEL", "0822": "TELKOMSEL", "0823": "TELKOMSEL",
    "0851": "TELKOMSEL", "0852": "TELKOMSEL", "0853": "TELKOMSEL",
    "0814": "INDOSAT", "0815": "INDOSAT", "0816": "INDOSAT",
    "0855": "INDOSAT", "0856": "INDOSAT", "0857": "INDOSAT", "0858": "INDOSAT",
    "0817": "XL", "0818": "XL", "0819": "XL", "0859": "XL", "0877": "XL", "0878": "XL",
    "0831": "AXIS", "0832": "AXIS", "0833": "AXIS", "0838": "AXIS",
    "0895": "TRI", "0896": "TRI", "0897": "TRI", "0898": "TRI", "0899": "TRI",
    "0881": "SMARTFREN", "0882": "SMARTFREN", "0883": "SMARTFREN", "0884": "SMARTFREN",
    "0885": "SMARTFREN", "0886": "SMARTFREN", "0887": "SMARTFREN",
    "0888": "SMARTFREN", "0889": "SMARTFREN",
}

def validate_nomor(nomor_bersih, op_canon, harga):
    """Kembalikan daftar kode masalah (kosong = valid).
    Cek: panjang 10–13 digit, prefix dikenal, operator cocok dgn prefix, harga wajar."""
    masalah = []
    if not (10 <= len(nomor_bersih) <= 13):
        masalah.append("panjang-tak-wajar")
    pre = nomor_bersih[:4] if len(nomor_bersih) >= 4 else ""
    if not nomor_bersih.startswith("08"):
        masalah.append("awalan-bukan-08")
    elif pre not in PREFIX_OP:
        masalah.append("prefix-tak-dikenal")
    elif op_canon and PREFIX_OP[pre] != op_canon:
        masalah.append("operator-tak-cocok")
    if harga is not None and harga <= 0:
        masalah.append("harga-tak-wajar")
    return masalah

# ---------- mesin pola (identik dgn includes/helpers.php) ----------
def max_run(s):
    best = [s[0], 1]; cur = 1
    for i in range(1, len(s)):
        if s[i] == s[i-1]:
            cur += 1
            if cur > best[1]: best = [s[i], cur]
        else:
            cur = 1
    return best

def serial_dir(s, i, ln):
    asc = desc = True
    for k in range(i+1, i+ln):
        if int(s[k]) != int(s[k-1]) + 1: asc = False
        if int(s[k]) != int(s[k-1]) - 1: desc = False
    return "asc" if asc else ("desc" if desc else None)

def analyze(num):
    cats = []
    run = max_run(num)
    if run[1] >= 2: cats.append("kembar")
    pas = None
    for k in (4, 3, 2):
        if num[-k:] == num[-2*k:-k]:
            pas = k; break
    if pas: cats.append("pasangan")
    l4, l6 = num[-4:], num[-6:]
    a, b, c, d = l4[0], l4[1], l4[2], l4[3]
    pat = None
    if l6[0] == l6[2] == l6[4] and l6[1] == l6[3] == l6[5] and l6[0] != l6[1]:
        pat = "ababab"; cats.append("abab")
    elif a == b and c == d and b != c: pat = "aabb"; cats.append("aabb")
    elif a == c and b == d and a != b: pat = "abab"; cats.append("abab")
    elif a == d and b == c and a != b: pat = "abba"; cats.append("abba")
    serial = None
    for i in range(max(0, len(num)-8), len(num)-3):
        dr = serial_dir(num, i, 4)
        if dr: serial = dr; cats.append("berurutan"); break
    tahun = None
    y = int(num[-4:])
    if 1950 <= y <= 2035: tahun = y; cats.append("tahun")
    ekor = None
    if num[-2:] == "88": ekor = "88"; cats.append("ekor88")
    elif num[-2:] == "00": ekor = "00"; cats.append("ekor00")
    sim = l6 == l6[::-1] and "abab" not in cats and "pasangan" not in cats
    if sim: cats.append("simetris")
    prio = ["pasangan","abab","aabb","abba","berurutan","tahun","ekor88","ekor00","simetris","kembar"]
    primary = next((p for p in prio if p in cats), None)
    return {"cats": cats, "primary": primary}


def fetch_count(url):
    req = Request(url, headers={"User-Agent": UA})
    html = urlopen(req, timeout=45).read().decode("utf-8", errors="replace")
    m = re.search(r'(\d+)\s*nomor\s*ditemukan', html)
    return int(m.group(1)) if m else None


def main():
    # ---------- 1. muat & dedupe ----------
    rows, seen, dup = [], {}, 0
    with open(ITEMS, encoding="utf-8") as f:
        for line in f:
            line = line.strip()
            if not line: continue
            it = json.loads(line)
            n = it["nomor"]
            if n in seen:
                dup += 1
                continue
            seen[n] = True
            d = re.sub(r"\D", "", it.get("harga_txt", "") or "")
            it["harga"] = int(d) if d else None
            it["operator_canon"] = OP_CANON.get(it.get("operator", ""), it.get("operator", ""))
            # anomali format sumber: nol ganda depan / nomor terpotong — simpan apa adanya
            if re.fullmatch(r"08\d{8,11}", n):
                it["catatan"] = ""
                it["nomor_bersih"] = n
            else:
                it["catatan"] = "format-sumber-anomali"
                bersih = re.sub(r"^0+", "0", n)  # 00822... → 0822...
                it["nomor_bersih"] = bersih if re.fullmatch(r"08\d{8,11}", bersih) else n
            # v4.2.0: validasi format + operator + harga
            it["validasi"] = validate_nomor(it["nomor_bersih"], it["operator_canon"], it["harga"])
            rows.append(it)
    print(f"ITEM: {len(rows)} unik | duplikat dilewati: {dup} | anomali format sumber: {sum(1 for r in rows if r['catatan'])}")
    from collections import Counter as _C
    val_cnt = _C(k for r in rows for k in r["validasi"])
    val_ok = sum(1 for r in rows if not r["validasi"])
    print(f"VALIDASI: {val_ok} valid | masalah: {dict(val_cnt) or 'tidak ada'}")

    # ---------- 1b. v4.3.0 (Hari 3): dedup pada nomor_bersih ----------
    # Dedup pertama menahan string mentah; sumber kadang mengirim format berbeda
    # (nol ganda depan) untuk nomor yang sama. Setelah normalisasi, buang kembar.
    seen_b, rows_b, dup_b = {}, [], 0
    for r in rows:
        b = r["nomor_bersih"]
        if b in seen_b:
            dup_b += 1
            continue
        seen_b[b] = True  # entri pertama dipertahankan beserta metadata sumbernya
        rows_b.append(r)
    dup_bersih = dup_b
    rows = rows_b
    print(f"DEDUP BERSIH: {dup_bersih} kembar setelah normalisasi | sisa {len(rows)} nomor")

    # ---------- 2. cross-check live ----------
    def surl(extra=""):
        return ("https://basmallahperdana.com/search?search=&operator=&position="
                "&series=&category=NONE&reseller=%2A&city=&sort=ASC&head="
                "&status=&groupop=0" + extra)
    checks = {}
    try:
        checks["total_live"] = fetch_count(surl())
    except Exception as e:
        checks["total_live"] = f"ERR {e}"
    op_counts = {}
    for op in ["AS","SIMPATI","XL","LOOP","INDOSAT","HALO","MATRIX","THREE","AXIS","SMARTFREN"]:
        try:
            time.sleep(0.6)
            op_counts[op] = fetch_count(surl(f"&operator={op}"))
        except Exception as e:
            op_counts[op] = None
    mine_op = Counter(r["operator"] for r in rows)
    checks["operator_live"] = op_counts
    checks["operator_mine"] = dict(mine_op)
    checks["operator_match"] = {op: (op_counts.get(op) == mine_op.get(op, 0)) for op in op_counts}
    print("operator_live:", op_counts)
    print("operator_mine:", dict(mine_op))
    print("match:", checks["operator_match"])

    # cross-check kategori (21 kategori resmi situs)
    cat_counts = {}
    CATS = ["TAHUN","DIGIT10","DIGIT11","DIGIT12","AABB","ABAB","ABBA","AAABBB","ABABAB",
            "ABCABC","ABCDABCD","ABABCDCD","DOUBLE","TRIPLE","KWARTET","PANCA","HEXA",
            "SEPTA","OCTA","NOLNOL","DELAPANDELAPAN"]
    for c in CATS:
        try:
            time.sleep(0.6)
            cat_counts[c] = fetch_count(surl(f"&category={c}"))
        except Exception as e:
            cat_counts[c] = None
    checks["category_live"] = cat_counts
    print("category_live:", cat_counts)

    # ---------- 3. analisis pola ----------
    t0 = time.time()
    for r in rows:
        a = analyze(r["nomor"])
        r["pola"] = a["primary"] or ""
        r["cats"] = ",".join(a["cats"])
    print(f"analisis pola: {time.time()-t0:.1f}s")

    # ---------- 4. output ----------
    # CSV lengkap
    fp = os.path.join(OUT_DIR, "basmallah-numbers-full.csv")
    with open(fp, "w", newline="", encoding="utf-8") as f:
        w = csv.writer(f)
        w.writerow(["nomor", "nomor_bersih", "harga", "operator_raw", "operator", "reseller",
                    "pola", "catatan", "hash"])
        for r in sorted(rows, key=lambda x: x["nomor"]):
            w.writerow([r["nomor"], r["nomor_bersih"], r["harga"] or "", r["operator"],
                        r["operator_canon"], r["reseller"], r["pola"], r["catatan"], r["hash"]])
    # CSV terkurasi: hanya nomor berpola khusus (untuk situs demo ringan)
    fp2 = os.path.join(OUT_DIR, "basmallah-numbers-kurasi-pattern.csv")
    kur = [r for r in rows if r["pola"]]
    with open(fp2, "w", newline="", encoding="utf-8") as f:
        w = csv.writer(f)
        w.writerow(["nomor", "harga", "operator", "pola", "cats"])
        for r in sorted(kur, key=lambda x: x["nomor"]):
            w.writerow([r["nomor"], r["harga"] or "", r["operator_canon"], r["pola"], r["cats"]])
    # JSON penuh
    with open(os.path.join(OUT_DIR, "listings-full.json"), "w", encoding="utf-8") as f:
        json.dump(rows, f, ensure_ascii=False)
    # stats
    st = {
        "scraped_at": time.strftime("%Y-%m-%d %H:%M:%S"),
        "total_unik": len(rows),
        "expected": TOTAL_EXPECTED,
        "total_live": checks.get("total_live"),
        "duplikat": dup,
        "duplikat_bersih": dup_bersih,  # v4.3.0
        "anomali_format": sum(1 for r in rows if r["catatan"]),
        "harga_min": min((r["harga"] for r in rows if r["harga"]), default=None),
        "harga_max": max((r["harga"] for r in rows if r["harga"]), default=None),
        "per_operator": dict(Counter(r["operator_canon"] for r in rows)),
        "per_pola": dict(Counter(r["pola"] or "(tanpa-pola)" for r in rows)),
        "operator_match": checks["operator_match"],
        "operator_live": op_counts,
        "kurasi_pattern": len(kur),
        "validasi": {  # v4.2.0
            "ok": val_ok,
            "panjang_tak_wajar": val_cnt.get("panjang-tak-wajar", 0),
            "awalan_bukan_08": val_cnt.get("awalan-bukan-08", 0),
            "prefix_tak_dikenal": val_cnt.get("prefix-tak-dikenal", 0),
            "operator_tak_cocok": val_cnt.get("operator-tak-cocok", 0),
            "harga_tak_wajar": val_cnt.get("harga-tak-wajar", 0),
        },
    }
    with open(os.path.join(OUT_DIR, "stats.json"), "w", encoding="utf-8") as f:
        json.dump(st, f, ensure_ascii=False, indent=2)
    print(json.dumps(st, ensure_ascii=False, indent=2)[:1200])
    print("OK — file output siap di", OUT_DIR)


if __name__ == "__main__":
    main()
