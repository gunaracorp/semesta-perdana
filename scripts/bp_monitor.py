#!/usr/bin/env python3
"""Hari 5 Worklog-99 (v4.5.0): Monitoring sumber + alert Telegram.
Bandingkan total nomor run ini vs snapshot run sebelumnya (repo).
- Anjlok >10%  → alert Telegram (jika secrets ada) + exit 1 → job berhenti,
  commit batal, dataset lama di repo tetap utuh.
- Tanpa secrets → hanya log peringatan di CI (tetap exit 1 bila anjlok).
Snapshot & riwayat 30 run terakhir ditulis ke folder data situs untuk
dibawa commit mingguan."""
import json
import os
import sys
import time
from urllib.request import Request, urlopen

DATA = os.environ.get("SP_DATA_DIR", "basmallah-scraper")
SNAP_DIR = os.environ.get("SP_SNAPSHOT", os.path.join("semesta-perdana-php", "data"))
SNAP = os.path.join(SNAP_DIR, "stats-snapshot.json")
HIST = os.path.join(SNAP_DIR, "monitor-history.json")
AMBANG_PCT = 10.0
TOKEN = os.environ.get("TELEGRAM_BOT_TOKEN", "")
CHAT = os.environ.get("TELEGRAM_CHAT_ID", "")


def telegram(msg):
    if not (TOKEN and CHAT):
        print("[monitor] secrets TELEGRAM_BOT_TOKEN/CHAT_ID tidak diatur — hanya log CI:", msg)
        return False
    try:
        req = Request(
            f"https://api.telegram.org/bot{TOKEN}/sendMessage",
            data=json.dumps({"chat_id": CHAT, "text": msg, "parse_mode": "HTML"}).encode("utf-8"),
            headers={"Content-Type": "application/json"})
        urlopen(req, timeout=30)
        return True
    except Exception as e:
        print("[monitor] kirim Telegram gagal:", e)
        return False


def main():
    with open(os.path.join(DATA, "stats.json"), encoding="utf-8") as f:
        st = json.load(f)
    cur = st.get("total_unik") or 0
    prev = None
    if os.path.exists(SNAP):
        try:
            with open(SNAP, encoding="utf-8") as f:
                prev = json.load(f).get("total_unik")
        except Exception:
            prev = None
    drop = None
    if prev:
        drop = round((prev - cur) / prev * 100, 2)
    status = "ALERT" if (drop is not None and drop > AMBANG_PCT) else "OK"
    if status == "ALERT":
        telegram(
            "🚨 <b>SEMESTA PERDANA</b>\n"
            f"Jumlah nomor anjlok <b>{drop}%</b> ({prev:,} → {cur:,}).\n"
            "Job dihentikan — dataset lama di repo dipertahankan.")
    # snapshot (dipakai pembanding run berikutnya) + riwayat 30 run
    os.makedirs(SNAP_DIR, exist_ok=True)
    with open(SNAP, "w", encoding="utf-8") as f:
        json.dump({"total_unik": cur, "diperbarui": time.strftime("%Y-%m-%d %H:%M:%S")},
                  f, ensure_ascii=False, indent=2)
    try:
        with open(HIST, encoding="utf-8") as f:
            hist = json.load(f)
    except Exception:
        hist = []
    hist.append({"waktu": time.strftime("%Y-%m-%d %H:%M:%S"), "total": cur,
                 "sebelumnya": prev, "turun_persen": drop, "status": status})
    with open(HIST, "w", encoding="utf-8") as f:
        json.dump(hist[-30:], f, ensure_ascii=False, indent=2)
    print(f"[monitor] total={cur:,} | sebelumnya={prev} | turun={drop}% | status={status}")
    if status == "ALERT":
        sys.exit(1)


if __name__ == "__main__":
    main()
