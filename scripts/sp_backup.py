#!/usr/bin/env python3
"""Hari 92 Worklog-99 (v4.92.0): backup aplikasi — arsip data/ + manifest
sha256. Kredensial (config.php produksi) dibackup DI HOSTING via cPanel —
tidak pernah masuk arsip yang dibagikan. Output: backup/semesta-<tgl>.tar.gz
+ backup/manifest.json."""
import os
import hashlib, json, os, subprocess, sys, time

APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'semesta-perdana-php')
OUT = os.path.join(APP, 'backup')

def sha256(p):
    h = hashlib.sha256()
    with open(p, 'rb') as f:
        for c in iter(lambda: f.read(65536), b''):
            h.update(c)
    return h.hexdigest()

def main():
    os.makedirs(OUT, exist_ok=True)
    tgl = time.strftime('%Y%m%d')
    arc = os.path.join(OUT, f"semesta-{tgl}.tar.gz")
    targets = ['data', 'docs', 'lang', 'assets', 'pages', 'includes', 'index.php', 'config.php', 'README.md']
    targets = [t for t in targets if os.path.exists(os.path.join(APP, t))]
    subprocess.run(['tar', 'czf', arc] + targets, cwd=APP, check=True)
    manifest = {'tgl': time.strftime('%Y-%m-%d %H:%M:%S'), 'arsip': os.path.basename(arc),
                'ukuran': os.path.getsize(arc), 'berkas': {}}
    for t in targets:
        p = os.path.join(APP, t)
        if os.path.isfile(p):
            manifest['berkas'][t] = sha256(p)
        else:
            for r, _, fs in os.walk(p):
                for f in fs:
                    fp = os.path.join(r, f)
                    rel = os.path.relpath(fp, APP)
                    if '/tmp/' in rel:
                        continue
                    manifest['berkas'][rel] = sha256(fp)
    json.dump(manifest, open(os.path.join(OUT, 'manifest.json'), 'w'), indent=1)
    print(f"backup: {arc} ({manifest['ukuran']:,} B, {len(manifest['berkas'])} berkas, sha256 manifest.json)")

if __name__ == '__main__':
    main()
