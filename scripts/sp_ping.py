#!/usr/bin/env python3
"""Hari 7 Worklog-99 (v4.7.0): ping search engine saat sitemap regenerasi.
Membaca canonical_base dari config.php, lalu memberi tahu mesin pencari:
- Bing sitemap ping (masih aktif)
- Google sitemap ping (dipensiunkan sejak 2024 — dicoba, 410 diabaikan, tidak fatal)
Selalu non-fatal: kegagalan jaringan hanya dicatat di log CI.
Nonaktif dengan env SP_PING_SKIP=1 (mis. saat pengujian)."""
import json
import os
import re
import time
from urllib.request import Request, urlopen

CFG = os.environ.get("SP_CONFIG", "semesta-perdana-php/config.php")

def main():
    if os.environ.get("SP_PING_SKIP") == "1":
        print("[ping] SP_PING_SKIP=1 — ping dilewati")
        return
    text = open(CFG, encoding="utf-8").read()
    m = re.search(r"'canonical_base'\s*=>\s*'([^']+)'", text)
    base = (m.group(1).rstrip("/") if m else "")
    if not base:
        print("[ping] canonical_base kosong — ping dilewati (tahap dev)")
        return
    sm = base + "/sitemap.xml"
    hasil = {}
    for nama, url in [
        ("bing", f"https://www.bing.com/ping?sitemap={sm}"),
        ("google", f"https://www.google.com/ping?sitemap={sm}"),
    ]:
        try:
            req = Request(url, headers={"User-Agent": "SEMESTA-PERDANA-pipeline/1.0"})
            with urlopen(req, timeout=20) as r:
                hasil[nama] = r.status
        except Exception as e:
            hasil[nama] = f"skip: {e}"
        time.sleep(1)
    print("[ping]", sm, "→", json.dumps(hasil, ensure_ascii=False))
    print("[ping] catatan: Google memensiunkan endpoint ping (respons 410 normal) — gunakan Search Console untuk Google.")


if __name__ == "__main__":
    main()
