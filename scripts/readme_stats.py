#!/usr/bin/env python3
"""
Generator statistik + aset README SEMESTA PERDANA:
- hitung angka nyata dari CSV hasil scrape (full, kurasi, premium)
- tulis SVG animasi (banner, grafik operator, grafik pola, footer) → <repo>/.github/assets/
- tulis stats.json format shields.io endpoint (badge dinamis, direfresh workflow mingguan)
Pemakaian: python3 readme_stats.py [dir_repo]   (default: /tmp/push-semesta)
"""
import csv
import json
import os
import sys
from collections import Counter

ROOT = os.environ.get("SP_ROOT", "/home/z/my-project/download")
REPO = sys.argv[1] if len(sys.argv) > 1 else os.path.join(os.path.dirname(os.path.abspath(__file__)), "..")
ASSETS = os.path.join(REPO, ".github", "assets")
os.makedirs(ASSETS, exist_ok=True)

F_FULL = os.path.join(ROOT, "basmallah-scraper", "basmallah-numbers-full.csv")
F_KUR = os.path.join(ROOT, "basmallah-scraper", "basmallah-numbers-kurasi-pattern.csv")
F_PREM = os.path.join(ROOT, "basmallah-scraper", "data-premium-subset.csv")
F_STATS = os.path.join(ROOT, "basmallah-scraper", "stats.json")


def load(path):
    if not os.path.exists(path):
        return []
    with open(path, encoding="utf-8") as f:
        return list(csv.DictReader(f))


full, kur, prem = load(F_FULL), load(F_KUR), load(F_PREM)
st = json.load(open(F_STATS, encoding="utf-8")) if os.path.exists(F_STATS) else {}
TOTAL, NKUR, NPREM = len(full), len(kur), len(prem)
assert TOTAL > 0, "dataset penuh kosong — jalankan bp_finalize.py dulu"

op_full = Counter(r["operator"] for r in full)          # kolom operator = canon
pola_kur = Counter(r["pola"] for r in kur)
op_kur = Counter(r["operator"] for r in kur)
op_prem = Counter(r["operator"] for r in prem)
pola_prem = Counter(r["pola"] for r in prem)
harga_full = [int(r["harga"]) for r in full if r["harga"] and int(r["harga"]) > 0]
harga_prem = [int(r["harga"]) for r in prem if r["harga"] and int(r["harga"]) > 0]


def med(a):
    a = sorted(a)
    n = len(a)
    return (a[n // 2] if n % 2 else (a[n // 2 - 1] + a[n // 2]) // 2) if n else 0


def rp(n):
    return f"Rp {n:,.0f}".replace(",", ".")


scraped_date = st.get("scraped_at", "")[:10] or "2026-11-27"
report = {
    "total": TOTAL, "kurasi": NKUR, "premium": NPREM,
    "op_full": dict(op_full), "pola_kur": dict(pola_kur), "op_kur": dict(op_kur),
    "op_prem": dict(op_prem), "pola_prem": dict(pola_prem),
    "harga_full": {"min": min(harga_full), "median": med(harga_full), "max": max(harga_full)},
    "harga_prem": {"min": min(harga_prem), "median": med(harga_prem), "max": max(harga_prem)},
    "nilai_total_prem": sum(harga_prem), "scraped_date": scraped_date,
}
print(json.dumps(report, indent=1, ensure_ascii=False))

# ================= SVG HELPERS =================
GOLD = "#d9b45b"; GOLD_L = "#f3d98b"; INK = "#e8e2d0"; BG = "#0d1117"


def esc(s):
    s = str(s)
    return s.replace("&", "&amp;").replace("<", "&lt;").replace(">", "&gt;")


def idn(n):
    return f"{n:,}".replace(",", ".")


def banner(tot, nk, nops, npola, date):
    digits = ["0812 9999 8888", "0878 1234 1234", "0811 0202 0202", "0853 7777 0088"]
    floats = []
    for i, d in enumerate(digits):
        x = 90 + i * 270
        y = 62 + (14 if i % 2 else 0)
        dur = 5 + i * 0.8
        floats.append(
            f'<text x="{x}" y="{y}" font-size="19" fill="{GOLD}" opacity="0.35" '
            f'font-family="monospace">{d}<animateTransform attributeName="transform" '
            f'type="translate" values="0 0; 0 -9; 0 0" dur="{dur}s" repeatCount="indefinite"/>'
            f'<animate attributeName="opacity" values="0.35;0.14;0.35" dur="{dur}s" repeatCount="indefinite"/></text>')
    stars = []
    for i in range(26):
        sx = (i * 427 + 61) % 1180 + 10
        sy = (i * 173 + 29) % 240 + 10
        dur = 2.5 + (i % 5) * 0.7
        stars.append(f'<circle cx="{sx}" cy="{sy}" r="1.3" fill="{GOLD_L}" opacity="0.5">'
                     f'<animate attributeName="opacity" values="0.5;0.1;0.5" dur="{dur}s" repeatCount="indefinite"/></circle>')
    chips = [
        (f"{idn(tot)} NOMOR TERDATA", 250), ("6 OPERATOR RESMI", 190),
        (f"{npola} POLA KHUSUS", 175), (f"{idn(nk)} BERKURASI", 175),
    ]
    tw = sum(w for _, w in chips) + 30 * (len(chips) - 1)
    cx0 = 600 - tw / 2
    chip_svg = ""
    x = cx0
    for label, w in chips:
        chip_svg += (f'<rect x="{x}" y="212" width="{w}" height="34" rx="17" fill="#161b22" '
                     f'stroke="#2a2416" stroke-width="1.2"/>'
                     f'<text x="{x + w / 2}" y="234" text-anchor="middle" font-size="14.5" '
                     f'fill="{INK}" font-family="Verdana, sans-serif" letter-spacing="1">{esc(label)}</text>')
        x += w + 30
    return f'''<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="300" viewBox="0 0 1200 300">
<defs>
<linearGradient id="bg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#060a18"/><stop offset="1" stop-color="#0d1226"/></linearGradient>
<linearGradient id="gold" x1="0" y1="0" x2="1" y2="0">
<stop offset="0" stop-color="#8a6a1f"><animate attributeName="stop-color" values="#8a6a1f;#f3d98b;#8a6a1f" dur="6s" repeatCount="indefinite"/></stop>
<stop offset="0.5" stop-color="#f3d98b"><animate attributeName="stop-color" values="#f3d98b;#b98a2e;#f3d98b" dur="6s" repeatCount="indefinite"/></stop>
<stop offset="1" stop-color="#d9b45b"><animate attributeName="stop-color" values="#d9b45b;#f7e7b0;#d9b45b" dur="6s" repeatCount="indefinite"/></stop>
</linearGradient>
<radialGradient id="glow" cx="0.5" cy="0.5" r="0.55"><stop offset="0" stop-color="{GOLD}" stop-opacity="0.20"/><stop offset="1" stop-color="{GOLD}" stop-opacity="0"/></radialGradient>
<linearGradient id="shine" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffffff" stop-opacity="0"/><stop offset="0.5" stop-color="#ffffff" stop-opacity="0.07"/><stop offset="1" stop-color="#ffffff" stop-opacity="0"/></linearGradient>
</defs>
<rect width="1200" height="300" fill="url(#bg)"/>
<ellipse cx="600" cy="145" rx="580" ry="140" fill="url(#glow)"/>
{''.join(stars)}
{''.join(floats)}
<g transform="rotate(14)"><rect x="-260" y="-60" width="150" height="460" fill="url(#shine)"><animateTransform attributeName="transform" type="translate" values="-100 0; 1500 0" dur="6.5s" repeatCount="indefinite"/></rect></g>
<text x="600" y="150" text-anchor="middle" font-size="78" font-weight="bold" fill="url(#gold)" letter-spacing="7" font-family="Georgia, 'Times New Roman', serif">SEMESTA PERDANA</text>
<text x="600" y="192" text-anchor="middle" font-size="23" fill="{INK}" letter-spacing="2" font-family="Verdana, sans-serif">Dunia Nomor Cantik dalam Satu Semesta ✨</text>
{chip_svg}
<text x="600" y="278" text-anchor="middle" font-size="13" fill="#8b8fa3" font-family="Verdana, sans-serif">Snapshot katalog publik basmallahperdana.com • {date} • diperbarui otomatis tiap Senin</text>
</svg>'''


def bar_chart(title, items, fname, note=""):
    """items: [(label, value_str, weight)] — bar dianimasikan dari 0."""
    n = len(items)
    W, H = 680, 64 + n * 34 + (26 if note else 8)
    maxw = 360.0
    mx = max(w for _, _, w in items) or 1
    rows = []
    for i, (label, val, w) in enumerate(items):
        y = 46 + i * 34
        bw = round(maxw * w / mx, 1)
        rows.append(
            f'<text x="24" y="{y + 16}" font-size="14.5" fill="{INK}" font-family="Verdana, sans-serif">{esc(label)}</text>'
            f'<rect x="205" y="{y + 3}" width="{bw}" height="20" rx="6" fill="url(#gbar)">'
            f'<animate attributeName="width" from="0" to="{bw}" dur="1.1s" begin="{i * 0.13}s" fill="freeze"/></rect>'
            f'<text x="{215 + bw}" y="{y + 17}" font-size="13.5" fill="{GOLD_L}" font-family="Verdana, sans-serif" opacity="0">'
            f'{esc(val)}<animate attributeName="opacity" from="0" to="1" dur="0.4s" begin="{i * 0.13 + 0.9}s" fill="freeze"/></text>')
    note_svg = (f'<text x="24" y="{H - 14}" font-size="12.5" fill="#8b8fa3" '
                f'font-family="Verdana, sans-serif">{esc(note)}</text>' if note else "")
    return f'''<svg xmlns="http://www.w3.org/2000/svg" width="{W}" height="{H}" viewBox="0 0 {W} {H}">
<defs><linearGradient id="gbar" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#8a6a1f"/><stop offset="1" stop-color="{GOLD_L}"/></linearGradient></defs>
<rect width="{W}" height="{H}" rx="12" fill="{BG}"/>
<text x="24" y="30" font-size="17" font-weight="bold" fill="{GOLD}" font-family="Verdana, sans-serif" letter-spacing="1">{esc(title)}</text>
{''.join(rows)}
{note_svg}
</svg>'''


def footer():
    return f'''<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="92" viewBox="0 0 1200 92">
<defs><linearGradient id="fg" x1="0" y1="0" x2="1" y2="0">
<stop offset="0" stop-color="{GOLD}" stop-opacity="0"/><stop offset="0.5" stop-color="{GOLD_L}"/><stop offset="1" stop-color="{GOLD}" stop-opacity="0"/>
<animate attributeName="x1" values="0;1" dur="4s" repeatCount="indefinite"/>
<animate attributeName="x2" values="1;0" dur="4s" repeatCount="indefinite"/>
</linearGradient></defs>
<rect x="100" y="18" width="1000" height="2" fill="url(#fg)"/>
<text x="600" y="52" text-anchor="middle" font-size="17" fill="{INK}" font-family="Georgia, serif" letter-spacing="2">SEMESTA PERDANA — dibangun dengan data nyata, bukan tempelan</text>
<circle cx="470" cy="70" r="4" fill="#3fb950"><animate attributeName="opacity" values="1;0.25;1" dur="2s" repeatCount="indefinite"/></circle>
<text x="482" y="75" font-size="13" fill="#8b8fa3" font-family="Verdana, sans-serif">auto-update mingguan aktif</text>
</svg>'''


with open(os.path.join(ASSETS, "banner.svg"), "w", encoding="utf-8") as f:
    f.write(banner(TOTAL, NKUR, len([o for o in op_full if o != "LAINNYA"]), len(pola_kur), scraped_date))

op_items = [(o, idn(c), c) for o, c in op_full.most_common() if c > 0]
with open(os.path.join(ASSETS, "chart-operator.svg"), "w", encoding="utf-8") as f:
    f.write(bar_chart(f"DISTRIBUSI OPERATOR — {idn(TOTAL)} NOMOR TERDATA", op_items, "chart-operator.svg",
                      note=f"source: snapshot katalog publik • {scraped_date}"))

POLA_LABEL = {
    "kembar": "Kembar (×2)", "pasangan": "Pasangan (ABCD ABCD)", "berurutan": "Berurutan (1234)",
    "ekor88": "Ekor 88 (×88)", "ekor00": "Ekor 00 (×00)", "abab": "Pola AB AB",
    "aabb": "Pola AA BB", "abba": "Pola AB BA", "tahun": "Tahun (20XX)", "simetris": "Simetris",
}
pk_items = [(f"{POLA_LABEL.get(p, p)}", idn(c), c) for p, c in pola_kur.most_common()]
with open(os.path.join(ASSETS, "chart-pola.svg"), "w", encoding="utf-8") as f:
    f.write(bar_chart(f"DISTRIBUSI POLA — {idn(NKUR)} NOMOR BERKURASI", pk_items, "chart-pola.svg",
                      note="mesin pola identik dengan situs (includes/helpers.php)"))

with open(os.path.join(ASSETS, "footer.svg"), "w", encoding="utf-8") as f:
    f.write(footer())

shields = {
    "schemaVersion": 1, "label": "database",
    "message": f"{idn(TOTAL)} nomor • {idn(NKUR)} berpola",
    "color": "B8860B", "labelColor": "0d1117",
}
with open(os.path.join(ASSETS, "stats.json"), "w", encoding="utf-8") as f:
    json.dump(shields, f, ensure_ascii=False)

print("ASET OK →", ASSETS, sorted(os.listdir(ASSETS)))
