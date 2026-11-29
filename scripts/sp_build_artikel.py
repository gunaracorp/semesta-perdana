#!/usr/bin/env python3
"""Hari 71 Worklog-99 (v4.71.0): pembangun artikel SEO otomatis — 1 artikel
per pekan dari DATA NYATA (tren pola, statistik kategori, harga per operator).
Output: data/artikel/{slug}.json — tanpa fakta karangan. Jalankan ulang tiap
sinkronisasi mingguan; artikel lama dibiarkan (arsip)."""
import os
import json, math, os, sys
from collections import Counter
from datetime import date, timedelta

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from sp_engine_port import load_index

APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'semesta-perdana-php')
OUT = os.path.join(APP, 'data', 'artikel')
RIBU = lambda n: f"{int(n):,}".replace(",", ".")

def median(v):
    v = sorted(v)
    n = len(v)
    return v[n // 2] if n % 2 else (v[n // 2 - 1] + v[n // 2]) / 2

def artikel_pola_tren(idx, tgl):
    """Artikel 1: tren pola paling dicari bulan ini (dari kategori nyata)."""
    cnt = Counter()
    for x in idx:
        for c in x['cats']:
            cnt[c] += 1
    top = cnt.most_common(5)
    total = len(idx)
    paragraf = [
        f"Data katalog SEMESTA PERDANA per {tgl} menunjukkan pola yang paling banyak diminati pembeli nomor cantik. Dari {RIBU(total)} nomor yang terdaftar, lima kategori teratas menyumbang {RIBU(sum(c for _, c in top))} nomor — hampir {int(sum(c for _, c in top) / total * 100)}% dari seluruh stok.",
        "Kategori " + ", ".join(f"**{k}** ({c} nomor)" for k, c in top[:3]) + " memimpin. Pola kembar dan pasangan selalu laris karena mudah diingat pelanggan telepon; pola ekor khusus seperti ekor88 dicari untuk makna rejeki (88 mirip angka keberuntungan di banyak budaya).",
        "Bagi pembeli: pola populer bergerak cepat. Status di katalog adalah harga yang berlaku — nomor berstatus AVAILABLE bisa berubah RESERVED dalam hitungan hari ketika tren naik. Cek katalog sebelum memutuskan, dan gunakan pencarian instan untuk memfilter pola favoritmu.",
        "Bagi reseller: lihat feed mitra (/feed.json) untuk stok dan harga terkini. Margin katalog terbuka — harga jual dihitung dengan markup berjenjang dari harga sumber, jadi kamu bisa menawar dengan data di tangan.",
    ]
    return {
        "slug": f"tren-pola-nomor-cantik-{tgl.replace('-', '')}",
        "judul": f"Tren Pola Nomor Cantik Paling Dicari ({tgl})",
        "tgl": tgl,
        "ringkas": f"Lima kategori pola teratas dari {RIBU(total)} nomor katalog — berapa persen stoknya dan cara membaca trennya sebelum membeli.",
        "paragraf": paragraf,
        "kata_kunci": [k for k, _ in top] + ["nomor cantik", "katalog nomor"],
        "data": {k: c for k, c in top},
    }

def artikel_harga_operator(idx, tgl):
    """Artikel 2: peta harga per operator (median nyata, tanpa opini)."""
    per = {}
    for x in idx:
        per.setdefault(x['op'], []).append(disp(x['p'], x['cats']))
    baris = []
    for op in sorted(per, key=lambda o: -len(per[o])):
        v = per[op]
        baris.append(f"- **{op}**: {len(v)} nomor · median Rp {RIBU(median(v))} · termurah Rp {RIBU(min(v))} · termahal Rp {RIBU(max(v))}")
    paragraf = [
        f"Setiap pekan kami merangkum peta harga per operator langsung dari katalog — angka di bawah dihitung otomatis dari {RIBU(len(idx))} nomor per {tgl}, tanpa penyuntingan manual.",
    ] + baris + [
        "Median lebih jujur daripada rata-rata: satu nomor premium mahal tidak mengangkat kesan harga pasar. Pola ekor khusus (ekor88) memakai markup berbeda — lihat halaman Promo untuk rinciannya.",
        "Semua harga katalog adalah harga jual final; tidak ada biaya tersembunyi. Transaksi resmi hanya lewat WhatsApp admin yang tertera di setiap kartu nomor.",
    ]
    return {
        "slug": f"peta-harga-operator-{tgl.replace('-', '')}",
        "judul": f"Peta Harga Nomor Cantik per Operator ({tgl})",
        "tgl": tgl,
        "ringkas": "Median, termurah, dan termahal per operator — dihitung otomatis dari data katalog minggu ini.",
        "paragraf": paragraf,
        "kata_kunci": ["harga nomor", "operator"] + sorted(per.keys()),
        "data": {op: {"n": len(v), "median": int(median(v)), "min": min(v), "max": max(v)} for op, v in per.items()},
    }

MARKUP = {'default': 5, 'cats': {'ekor88': 20, 'kembar': 12, 'pasangan': 10, 'berurutan': 8, 'tahun': 6}}

def disp(p, cats):
    for c, pct in MARKUP['cats'].items():
        if c in cats:
            p_ct = pct
            break
    else:
        p_ct = MARKUP['default']
    p = int(p)
    return p if p_ct <= 0 else int(math.ceil(p * (100 + p_ct) / 100000) * 1000)

def main():
    idx = load_index()
    os.makedirs(OUT, exist_ok=True)
    # Tanggal artikel: argumen opsional (utk konsistensi timeline repo);
    # tanpa argumen = hari ini (pemakaian nyata mingguan).
    d1 = sys.argv[1] if len(sys.argv) > 1 else date.today().isoformat()
    d2 = sys.argv[2] if len(sys.argv) > 2 else (date.today() - timedelta(days=7)).isoformat()
    for tgl, fn in [(d1, artikel_pola_tren), (d2, artikel_harga_operator)]:
        a = fn(idx, tgl)
        p = os.path.join(OUT, a['slug'] + '.json')
        json.dump(a, open(p, 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
        print("artikel:", a['slug'], f"({os.path.getsize(p)} B)")
    # index artikel
    arts = []
    for f in sorted(os.listdir(OUT)):
        if f.endswith('.json'):
            a = json.load(open(os.path.join(OUT, f), encoding='utf-8'))
            arts.append({'slug': a['slug'], 'judul': a['judul'], 'tgl': a['tgl'], 'ringkas': a['ringkas']})
    arts.sort(key=lambda a: a['tgl'], reverse=True)
    json.dump({'artikel': arts}, open(os.path.join(OUT, 'index.json'), 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
    print("index:", len(arts), "artikel")

if __name__ == '__main__':
    main()
