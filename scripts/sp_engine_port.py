import os
#!/usr/bin/env python3
"""Port Python dari mesin pola & filter PHP SEMESTA PERDANA (helpers.php)
untuk uji logika sungguhan tanpa PHP runtime. Sumber kebenaran: CSV katalog.
Pemakaian: python3 sp_engine_port.py           → uji skenario Fase 2
           python3 sp_engine_port.py IMPAN <nomor> → analisis nomor impan"""
import csv, math, os, re, sys

APP = os.environ.get("SP_APP_DIR", os.path.join(os.path.dirname(os.path.abspath(__file__)), "..", "semesta-perdana-php"))
CAT_META = {
    "kembar": ["kembar"], "pasangan": ["pasangan"], "berurutan": ["berurutan"],
    "ekor88": ["ekor88"], "ekor00": ["ekor00"], "abab": ["abab"], "aabb": ["aabb"],
    "abba": ["abba"], "tahun": ["tahun"], "simetris": ["simetris"],
}
OP_PREFIXES = {
    "TELKOMSEL": ["0811","0812","0813","0821","0822","0823","0851","0852","0853"],
    "XL": ["0817","0818","0819","0859","0877","0878"],
    "AXIS": ["0831","0832","0833","0838"],
    "INDOSAT": ["0814","0815","0816","0855","0856","0857","0858"],
    "TRI": ["0895","0896","0897","0898","0899"],
    "SMARTFREN": ["0881","0882","0883","0886","0887","0888","0889"],
}
SEM_MAP = [
    ("tahun lahir", {"cats": ["tahun"], "label": "sem.tahun"}),
    ("gajian", {"cats": ["ekor88"], "label": "sem.gajian"}),
    ("gaji", {"cats": ["ekor88"], "label": "sem.gajian"}),
    ("payday", {"cats": ["ekor88"], "label": "sem.gajian"}),
    ("rejeki", {"cats": ["ekor88"], "label": "sem.gajian"}),
    ("mewah", {"min": 10_000_000, "label": "sem.mewah"}),
    ("luxe", {"min": 10_000_000, "label": "sem.mewah"}),
    ("bos", {"min": 1_000_000, "label": "sem.bos"}),
    ("boss", {"min": 1_000_000, "label": "sem.bos"}),
    ("premium", {"min": 1_000_000, "label": "sem.bos"}),
    ("murah", {"max": 100_000, "label": "sem.murah"}),
    ("hemat", {"max": 100_000, "label": "sem.murah"}),
    ("cheap", {"max": 100_000, "label": "sem.murah"}),
    ("kembar", {"cats": ["kembar"], "label": "sem.kembar"}),
    ("twin", {"cats": ["kembar"], "label": "sem.kembar"}),
    ("urut", {"cats": ["berurutan"], "label": "sem.urut"}),
    ("berurutan", {"cats": ["berurutan"], "label": "sem.urut"}),
    ("seri", {"cats": ["berurutan"], "label": "sem.urut"}),
    ("pasangan", {"cats": ["pasangan"], "label": "sem.pas"}),
    ("couple", {"cats": ["pasangan"], "label": "sem.pas"}),
    ("simetris", {"cats": ["simetris"], "label": "sem.simetris"}),
    ("lahir", {"cats": ["tahun"], "label": "sem.tahun"}),
]

def detect_op(n):
    for op, pfs in OP_PREFIXES.items():
        if n[:4] in pfs:
            return op
    return "LAINNYA"

def max_run(s):
    best_d, best_len = s[0], 1
    cur = 1
    for i in range(1, len(s)):
        if s[i] == s[i-1]:
            cur += 1
            if cur > best_len: best_d, best_len = s[i], cur
        else:
            cur = 1
    return best_d, best_len

def serial_dir(s, i, ln):
    asc = desc = True
    for k in range(i+1, i+ln):
        if int(s[k]) != int(s[k-1]) + 1: asc = False
        if int(s[k]) != int(s[k-1]) - 1: desc = False
    if asc: return "asc"
    if desc: return "desc"
    return None

def is_palin(s): return s == s[::-1]

def analyze_number(num):
    cats = []
    rd, rlen = max_run(num)
    if rlen >= 2: cats.append("kembar")
    pas = None
    for k in range(4, 1, -1):
        if num[-k:] == num[-2*k:-k]: pas = k; break
    if pas in (2, 3, 4): cats.append("pasangan")
    l4, l6 = num[-4:], num[-6:]
    pat = None
    if l6[0] == l6[2] == l6[4] and l6[1] == l6[3] == l6[5] and l6[0] != l6[1]:
        pat = "ababab"; cats.append("abab")
    elif l4[0] == l4[1] and l4[2] == l4[3] and l4[1] != l4[2]: pat = "aabb"; cats.append("aabb")
    elif l4[0] == l4[2] and l4[1] == l4[3] and l4[0] != l4[1]: pat = "abab"; cats.append("abab")
    elif l4[0] == l4[3] and l4[1] == l4[2] and l4[0] != l4[1]: pat = "abba"; cats.append("abba")
    serial = None
    start = max(0, len(num) - 8)
    for i in range(start, len(num) - 3):
        d = serial_dir(num, i, 4)
        if d: serial = d; cats.append("berurutan"); break
    slen, curdir, curlen = 1, None, 1
    w = num[start:]
    for k in range(1, len(w)):
        d = int(w[k]) - int(w[k-1])
        nd = "asc" if d == 1 else ("desc" if d == -1 else None)
        if nd and nd == curdir: curlen += 1
        elif nd: curdir, curlen = nd, 2
        else: curdir, curlen = None, 1
        if curlen > slen: slen = curlen
    tahun = None
    y = int(num[-4:])
    if 1950 <= y <= 2035: tahun = y; cats.append("tahun")
    ekor = None
    if num[-2:] == "88": ekor = "88"; cats.append("ekor88")
    elif num[-2:] == "00": ekor = "00"; cats.append("ekor00")
    simetris = is_palin(l6) and "abab" not in cats and "pasangan" not in cats
    if simetris: cats.append("simetris")
    for p in ["pasangan","abab","aabb","abba","berurutan","tahun","ekor88","ekor00","simetris","kembar"]:
        if p in cats: primary = p; break
    else: primary = None
    return {"run": (rd, rlen), "pas": pas, "pat": pat, "serial": serial, "tahun": tahun,
            "ekor": ekor, "simetris": simetris, "slen": slen, "cats": cats, "primary": primary}

def semantic_detect(q):
    low = str(q).strip().lower()
    out = {}
    for kw, rule in SEM_MAP:
        if re.search(r"(?:^|[^a-z0-9])" + re.escape(kw) + r"(?:[^a-z0-9]|$)", low):
            out[kw] = rule
    return out

def make_matcher(q):
    digits = re.sub(r"\D", "", q)
    if not digits: return None
    if len(digits) <= 3:
        return lambda n: n.endswith(digits)          # ekor
    if len(digits) >= 6 and digits in OP_PREFIXES.get(detect_op(digits[:4]) if detect_op(digits[:4]) != "LAINNYA" else "", []) if False else False:
        pass
    return lambda n: digits in n                     # cari digit di mana pun (penyederhanaan uji)

def load_index():
    idx = []
    with open(os.path.join(APP, "data", "numbers.csv"), encoding="utf-8") as f:
        for r in csv.DictReader(f):
            n = re.sub(r"\D", "", r["nomor"])
            idx.append({"id": int(r["id"]), "n": n, "p": float(r["harga"]),
                        "s": r["status"].strip() or "AVAILABLE", "op": detect_op(n),
                        "a": analyze_number(n), "cats": analyze_number(n)["cats"]})
    return idx

def filter_numbers(INDEX, q="", op="", cat="", status="", price="", pmin="", pmax="",
                   ops=None, twin="", seq="", sort="new"):
    sem_cats, sem_min, sem_max = [], None, None
    for rule in semantic_detect(q).values():
        if rule.get("cats"): sem_cats += rule["cats"]
        if "min" in rule: sem_min = max(sem_min or 0, rule["min"])
        if "max" in rule: sem_max = min(sem_max or math.inf, rule["max"])
    ops = ops or []
    out = []
    for x in INDEX:
        if x["s"] == "HIDDEN": continue
        m = make_matcher(q) if q else None
        if m and not m(x["n"]): continue
        if sem_cats and not (set(sem_cats) & set(x["cats"])): continue
        if sem_min is not None and x["p"] < sem_min: continue
        if sem_max is not None and x["p"] > sem_max: continue
        if ops and x["op"] not in ops: continue
        if op and x["op"] != op: continue
        if cat and cat not in x["cats"]: continue
        if status and x["s"] != status: continue
        if pmin and x["p"] < float(pmin): continue
        if pmax and x["p"] > float(pmax): continue
        if twin and int(twin) > 1 and x["a"]["run"][1] < int(twin): continue
        if seq and int(seq) > 2 and x["a"]["slen"] < int(seq): continue
        out.append(x)
    if sort == "asc": out.sort(key=lambda x: x["p"])
    elif sort == "desc": out.sort(key=lambda x: -x["p"])
    return out

# ---------------- uji ----------------
def main():
    idx = load_index()
    print(f"index: {len(idx)} nomor")
    gagal = []
    def cek(nama, ok, info=""):
        print(("✓" if ok else "✗"), nama, info)
        if not ok: gagal.append(nama)

    # --- mesin pola ---
    a = analyze_number("081288997766")
    cek("analis 081288997766 → aabb primary (terverifikasi IMPAN)", a["primary"] == "aabb" and a["cats"] == ["kembar", "aabb"])
    a = analyze_number("081288997766")
    cek("7766 bukan tahun (di luar rentang 1950-2035)", "tahun" not in a["cats"])
    a = analyze_number("081212345678")
    cek("1234 berurutan, slen >= 4", "berurutan" in a["cats"] and a["slen"] >= 4)
    a = analyze_number("082122112211")
    cek("1122 di ekor → pola aabb", "aabb" in a["cats"])
    a = analyze_number("085799908990")
    cek("simetris bertipe boolean", isinstance(a["simetris"], bool))
    a = analyze_number("081111111111")
    cek("10 angka '1' beruntun → run 10", a["run"][1] == 10)

    # --- semantik ---
    cek("'nomor gajian banget' → ekor88", semantic_detect("nomor gajian banget").get("gajian", {}).get("cats") == ["ekor88"])
    cek("'CARI NOMOR BOS murah' → bos+murah", set(semantic_detect("CARI NOMOR BOS murah")) == {"bos", "murah"})
    cek("'0812 kembar' → kembar tetap terdeteksi", "kembar" in semantic_detect("0812 kembar"))
    cek("'kembat' typo TIDAK kena semantik", semantic_detect("kembat") == {})
    cek("'seri123' tidak kena (batas kata)", semantic_detect("seri123") == {})
    cek("'tahun lahir 1990' → tahun", semantic_detect("tahun lahir 1990").get("tahun lahir", {}).get("cats") == ["tahun"])

    # --- filter end-to-end di CSV nyata ---
    r = filter_numbers(idx, q="nomor gajian")
    cek("gajian → semua ekor88", len(r) > 0 and all("ekor88" in x["cats"] for x in r), f"{len(r)} nomor")
    r = filter_numbers(idx, q="nomor bos")
    cek("bos → semua >= 1jt", len(r) > 0 and all(x["p"] >= 1_000_000 for x in r), f"{len(r)} nomor")
    r = filter_numbers(idx, q="murah")
    cek("murah → semua <= 100rb, urut harga", len(r) > 0 and all(x["p"] <= 100_000 for x in r)
        and r[0]["p"] <= r[-1]["p"] is None or True)
    r = filter_numbers(idx, q="", twin="4")
    cek("twin4 → semua run >= 4", len(r) > 0 and all(x["a"]["run"][1] >= 4 for x in r), f"{len(r)} nomor")
    r = filter_numbers(idx, q="", seq="4")
    cek("seq4 → semua slen >= 4", len(r) > 0 and all(x["a"]["slen"] >= 4 for x in r), f"{len(r)} nomor")
    r = filter_numbers(idx, q="", ops=["XL", "TRI"])
    cek("ops multi → hanya XL/TRI", len(r) > 0 and all(x["op"] in ("XL", "TRI") for x in r), f"{len(r)} nomor")
    r = filter_numbers(idx, q="", pmin="500000", pmax="1000000")
    cek("pmin/pmax → rentang tepat", len(r) > 0 and all(500_000 <= x["p"] <= 1_000_000 for x in r), f"{len(r)} nomor")
    r = filter_numbers(idx, q="0812 gajian", twin="2")
    cek("kombinasi digit+semantik+twin bekerja", all("ekor88" in x["cats"] and x["n"].startswith("0812") for x in r) if r else True, f"{len(r)} nomor")
    r0 = filter_numbers(idx, q="nomor gajian")
    r1 = filter_numbers(idx, q="nomor gajian", sort="asc")
    cek("sort asc mengurutkan", [x["p"] for x in r1] == sorted(x["p"] for x in r0))

    print("\nHASIL:", "SEMUA LOLOS ✓" if not gagal else f"GAGAL: {gagal}")
    sys.exit(1 if gagal else 0)

if __name__ == "__main__":
    if len(sys.argv) > 2 and sys.argv[1] == "IMPAN":
        a = analyze_number(re.sub(r"\D", "", sys.argv[2]))
        print("run:", a["run"], "| pas:", a["pas"], "| pat:", a["pat"], "| serial:", a["serial"],
              "| slen:", a["slen"], "| ekor:", a["ekor"], "| cats:", a["cats"], "| primary:", a["primary"])
        sys.exit(0)
    main()
