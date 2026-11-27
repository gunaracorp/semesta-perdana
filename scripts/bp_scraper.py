#!/usr/bin/env python3
"""
Scraper katalog publik basmallahperdana.com — ETIS:
- hanya halaman publik (search pagination), tanpa bypass proteksi apa pun
- robots.txt situs: kosong (tidak melarang apa pun)
- rate-limit sopan: delay antar-request + jitter, UA browser normal
- checkpoint per halaman (JSONL) agar bisa dilanjutkan kalau terputus

Output:
  download/basmallah-scraper/raw_pages/page_NNNN.json   (checkpoint per halaman)
  download/basmallah-scraper/items.jsonl                (semua item baris-per-baris)
  download/basmallah-scraper/crawl.log                  (log progres)
"""
import json
import os
import random
import re
import subprocess
import sys
import time
from urllib.parse import quote
from urllib.request import Request, urlopen
from urllib.error import URLError, HTTPError

BASE = ("https://basmallahperdana.com/search?search=&operator=&position=&series="
        "&category=NONE&reseller=%2A&city=&sort=ASC&head=&status=&groupop=0")
TOTAL_EXPECTED = 177855
PAGES = 890
TAKE = 200
OUT_DIR = os.environ.get("SP_DATA_DIR", "/home/z/my-project/download/basmallah-scraper")
RAW_DIR = os.path.join(OUT_DIR, "raw_pages")
LOG = os.path.join(OUT_DIR, "crawl.log")
UA = ("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
      "(KHTML, like Gecko) Chrome/126.0 Safari/537.36")

ITEM_RE = re.compile(
    r'<a class="item-nomor[^"]*"[^>]*onclick="showmodal\(`([a-f0-9]+)`\)">\s*'
    r'([\d\s.·]+?)\s*<div class="tooltipnomor[^"]*">(.*?)</div>', re.S)
OP_RE = re.compile(r'img/bg_([A-Za-z0-9_]+)\.png')
COUNT_RE = re.compile(r'(\d+)\s*nomor\s*ditemukan')


def log(msg):
    line = f"[{time.strftime('%H:%M:%S')}] {msg}"
    print(line, flush=True)
    with open(LOG, "a", encoding="utf-8") as f:
        f.write(line + "\n")


def fetch(url, tries=4):
    delay = 2
    for i in range(tries):
        try:
            req = Request(url, headers={"User-Agent": UA, "Accept-Language": "id-ID,id;q=0.9"})
            with urlopen(req, timeout=45) as r:
                return r.read().decode("utf-8", errors="replace")
        except (HTTPError, URLError, TimeoutError) as e:
            log(f"  retry {i+1}/{tries} gagal: {e}")
            if i == tries - 1:
                raise
            time.sleep(delay)
            delay *= 2


def parse_page(html):
    """Return (count_text, [item dicts]) — satu card = operator + banyak item."""
    count_m = COUNT_RE.search(html)
    count = int(count_m.group(1)) if count_m else None
    items = []
    blocks = html.split('listnomor')
    for b in blocks[1:]:
        op_m = OP_RE.search(b)
        op = op_m.group(1) if op_m else ""
        for m in ITEM_RE.finditer(b):
            hashid, num_raw, tip = m.group(1), m.group(2), m.group(3)
            num = re.sub(r'\D', '', num_raw)
            price_m = re.search(r'Rp\.?\s*([\d.,]+)', tip)
            price_txt = price_m.group(1) if price_m else ""
            parts = [re.sub(r'<[^>]+>', '', p).strip() for p in tip.split('<br>')]
            reseller = parts[-1] if len(parts) >= 2 and parts[-1] and parts[-1].upper() != parts[0].upper() else ""
            items.append({
                "nomor": num,
                "nomor_tampil": " ".join(num_raw.split()),
                "harga_txt": price_txt,
                "operator": op,
                "reseller": reseller,
                "hash": hashid,
            })
    return count, items


def price_to_int(txt):
    if not txt:
        return None
    digits = re.sub(r'\D', '', txt)
    return int(digits) if digits else None


def main():
    # SP_FRESH=1 → mode refresh mingguan: arsipkan checkpoint lama & mulai items.jsonl baru.
    # Tanpa flag → perilaku lama (resume dari checkpoint, untuk lanjut crawl yang terputus).
    fresh = os.environ.get("SP_FRESH", "") == "1"
    if fresh:
        stamp = time.strftime("%Y%m%d-%H%M%S")
        if os.path.isdir(RAW_DIR) and os.listdir(RAW_DIR):
            os.rename(RAW_DIR, RAW_DIR + f"-arsip-{stamp}")
            log(f"FRESH: checkpoint lama diarsipkan ke raw_pages-arsip-{stamp}")
        items_path = os.path.join(OUT_DIR, "items.jsonl")
        mode = "w"
    else:
        items_path = os.path.join(OUT_DIR, "items.jsonl")
        mode = "a" if os.path.exists(items_path) else "w"
    os.makedirs(RAW_DIR, exist_ok=True)
    log(f"mulai crawl — target {PAGES} halaman x {TAKE} item (expect {TOTAL_EXPECTED}){' [FRESH]' if fresh else ''}")
    out = open(items_path, mode, encoding="utf-8")
    done = 0
    total_items = 0
    t0 = time.time()
    for page in range(1, PAGES + 1):
        ck = os.path.join(RAW_DIR, f"page_{page:04d}.json")
        if os.path.exists(ck):
            with open(ck, encoding="utf-8") as f:
                data = json.load(f)
            for it in data["items"]:
                out.write(json.dumps(it, ensure_ascii=False) + "\n")
            total_items += len(data["items"])
            done += 1
            continue
        url = BASE + f"&page={page}&take={TAKE}"
        html = fetch(url)
        count, items = parse_page(html)
        with open(ck, "w", encoding="utf-8") as f:
            json.dump({"page": page, "count_text": count, "items": items}, f, ensure_ascii=False)
        for it in items:
            out.write(json.dumps(it, ensure_ascii=False) + "\n")
        out.flush()
        total_items += len(items)
        done += 1
        if page % 25 == 0 or page == 1 or page == PAGES:
            el = time.time() - t0
            log(f"halaman {page}/{PAGES} — item {total_items} — {el:.0f}s")
        time.sleep(0.45 + random.uniform(0, 0.25))
    out.close()
    log(f"SELESAI — halaman {done}/{PAGES}, item {total_items} (expect {TOTAL_EXPECTED}), durasi {time.time()-t0:.0f}s")


if __name__ == "__main__":
    main()
