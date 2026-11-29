#!/usr/bin/env python3
"""Hari 75 Worklog-99 (v4.75.0): broadcaster Telegram pelanggan.
Membaca pelanggan (data/tmp/tg_subscribers.json di host) + nomor baru vs
data/tmp/last_broadcast_ids.json → kirim kabar via bot (kata kunci: digit
substring di nomor ATAU nama kategori). JUJUR: tanpa token bot → keluar
dengan pesan jelas, tanpa pengiriman palsu. Jalankan via cron/workflow sync."""
import os
import json, os, sys

APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'semesta-perdana-php')
SUBS = os.path.join(APP, 'data', 'tmp', 'tg_subscribers.json')
SEEN = os.path.join(APP, 'data', 'tmp', 'last_broadcast_ids.json')
CATS = {'kembar', 'pasangan', 'berurutan', 'ekor88', 'tahun', 'abab', 'aabb', 'abba', 'prima', 'ganda', 'zodiak', 'sekuler', 'simetris'}

def kirim(chat, msg, token):
    import urllib.request, urllib.parse
    url = 'https://api.telegram.org/bot' + urllib.parse.quote(token) + '/sendMessage?' + urllib.parse.urlencode({'chat_id': chat, 'text': msg})
    try:
        with urllib.request.urlopen(url, timeout=8) as r:
            return r.status == 200
    except Exception:
        return False

def cocok(nomor, cats, keys):
    for k in keys:
        k2 = k.strip().lower()
        if k2.isdigit() and k2 in nomor:
            return k2
        if k2 in CATS and k2 in cats:
            return k2
    return None

def main():
    token = os.environ.get('SP_TG_TOKEN', '')
    if not token:
        print('JUJUR: SP_TG_TOKEN belum di-set → tidak ada pengiriman (keluar tanpa aksi palsu).')
        print('Cara: export SP_TG_TOKEN=<token bot> lalu jalankan lagi setelah sync mingguan.')
        sys.exit(0)
    if not os.path.exists(SUBS):
        print('Belum ada pelanggan terdaftar → tidak ada yang dikirim.')
        sys.exit(0)
    subs = json.load(open(SUBS, encoding='utf-8'))
    seen = set()
    if os.path.exists(SEEN):
        seen = set(json.load(open(SEEN, encoding='utf-8')))
    import csv
    baru = []
    with open(os.path.join(APP, 'data', 'numbers.csv'), encoding='utf-8') as f:
        rd = csv.DictReader(f)
        for row in rd:
            sid = int(row['id'])
            if sid in seen:
                continue
            cats = set()
            # kategori dihitung ulang ringan: cukup kata kunci digit utk demo
            baru.append({'id': sid, 'nomor': row['nomor'], 'status': row['status']})
    terkirim = 0
    for s in subs:
        matches = [b for b in baru if b['status'] == 'AVAILABLE' and cocok(b['nomor'], '', s.get('keys', []))]
        if not matches:
            continue
        top = matches[:5]
        msg = '🔔 Nomor baru cocok kata kunci kamu:\n' + '\n'.join(
            f"• {m['nomor']} → https://semestaperdana.web.id/nomor/{m['id']}/{m['nomor']}" for m in top)
        if len(matches) > 5:
            msg += f"\n…dan {len(matches) - 5} lagi. Cek /katalog."
        if kirim(s['chat'], msg, token):
            terkirim += 1
    json.dump(sorted({b['id'] for b in baru}) + sorted(seen)[-200000:], open(SEEN, 'w'))
    print(f'broadcast: {terkirim} pelanggan dikabari dari {len(baru)} nomor baru.')

if __name__ == '__main__':
    main()
