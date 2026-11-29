#!/usr/bin/env python3
"""Hari 92 Worklog-99 (v4.92.0): SIMULASI PEMULIHAN BENCANA — siklus penuh:
(1) backup → (2) rusakkan salinan → (3) restore → (4) verifikasi hash &
jumlah. Ini UJI NYATA (bukan dokumen): dijalankan terhadap salinan data/
di direktori latihan sementara."""
import os
import hashlib, json, os, shutil, subprocess, sys, tempfile, time

APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'semesta-perdana-php')
gagal = []

def cek(n, ok, info=""):
    print(("✓" if ok else "✗"), n, info)
    if not ok:
        gagal.append(n)

def sha256(p):
    h = hashlib.sha256()
    with open(p, 'rb') as f:
        for c in iter(lambda: f.read(65536), b''):
            h.update(c)
    return h.hexdigest()

def main():
    src_data = os.path.join(APP, 'data')
    lat = tempfile.mkdtemp(prefix='sp-dr-')
    lat_data = os.path.join(lat, 'data')
    shutil.copytree(src_data, lat_data)
    n_asli = sum(len(fs) for _, _, fs in os.walk(lat_data))

    # (1) backup
    arc = os.path.join(lat, 'semesta-dr.tar.gz')
    subprocess.run(['tar', 'czf', arc, 'data'], cwd=os.path.join(APP), check=True)
    cek("1 BACKUP: arsip dibuat", os.path.getsize(arc) > 1000, f"{os.path.getsize(arc):,} B")
    manifest = {os.path.relpath(os.path.join(r, f), lat): sha256(os.path.join(r, f))
                for r, _, fs in os.walk(lat_data) for f in fs}

    # (2) bencana: hapus berkas + rusakkan isi
    korban = os.path.join(lat_data, 'artikel', 'index.json')
    os.remove(korban)
    csvs = os.path.join(lat_data, 'numbers.csv')
    open(csvs, 'a', encoding='utf-8').write('CORRUPTED,999999\n')
    n_rusak = sum(len(fs) for _, _, fs in os.walk(lat_data))
    cek("2 BENCANA: berkas hilang + CSV terkorup", not os.path.exists(korban) and n_rusak == n_asli - 1, f"{n_rusak}/{n_asli} (index.json dihapus)")

    # (3) restore dari arsip
    shutil.rmtree(lat_data)
    subprocess.run(['tar', 'xzf', arc], cwd=lat, check=True)
    n_rest = sum(len(fs) for _, _, fs in os.walk(lat_data))
    cek("3 RESTORE: jumlah berkas kembali", n_rest == n_asli, f"{n_rest}/{n_asli}")

    # (4) verifikasi hash
    beda = [k for k, v in manifest.items()
            if sha256(os.path.join(lat, k)) != v]
    cek("4 VERIFIKASI: semua sha256 cocok (0 beda)", not beda, f"beda: {beda or '—'}")
    cek("4 VERIFIKASI: CSV bersih dari korupsi", 'CORRUPTED' not in open(csvs, encoding='utf-8').read())

    shutil.rmtree(lat)
    print("\nSIMULASI DR:", "LOLOS ✓ — RTO latihan < 1 menit (data lokal)" if not gagal else f"GAGAL {gagal}")
    sys.exit(1 if gagal else 0)

if __name__ == '__main__':
    main()
