#!/usr/bin/env python3
"""sp_pack_site_zip.py — v11.2.1 (PANDUAN EMAS)
Bangun ZIP situs "SEKALI-IMPORT LANGSUNG JALAN" untuk cPanel File Manager:
- isi = SEMUA berkas terlacak git MINUS berkas pengembangan (scripts/, .github/,
  docs dev, WORKLOG/README/LICENSE/router-dev, .cpanel.yml) — persis daftar yang
  dibersihkan .cpanel.yml setelah deploy Git, jadi isi ZIP == hasil deploy Git.
- menyertakan docs/CONFIG-LOCAL.md + docs/PANDUAN-DEPLOY.md (panduan inti) dan
  BACA-DULU.txt yang digenerate di akar ZIP (6 langkah setup awam).
- TIDAK menyertakan config-local.php / data/cms_auth.php (rahasia pemilik).
Pakai:  python3 scripts/sp_pack_site_zip.py [output.zip]
"""
import subprocess
import sys
import zipfile
from pathlib import Path

REPO = Path(__file__).resolve().parent.parent
OUT = Path(sys.argv[1]) if len(sys.argv) > 1 else Path("/home/z/my-project/download/semesta-perdana-site.zip")

EXCLUDE_PREFIX = (
    ".github/", "scripts/", "basmallah-scraper/", ".git",
)
EXCLUDE_EXACT = {
    ".cpanel.yml", ".gitignore", "WORKLOG.md", "README.md", "LICENSE",
    "router-dev.php", "data/cms_auth.php", "config-local.php",
}
DOCS_KEEP = {"docs/CONFIG-LOCAL.md", "docs/PANDUAN-DEPLOY.md"}

BACA_DULU = """SEMESTA PERDANA — BACA DULU (setup 10 menit, sekali saja)
=============================================================
Paket ini LENGKAP: berisi database 177.855 nomor (SQLite) + jaring CSV,
jadi situs LANGSUNG JALAN setelah extract — tanpa import apa pun.
Database MySQL-mu (jika sudah diimpor) otomatis dipakai sesuai mode.

LANGKAH (cPanel -> File Manager -> public_html):
0. PASTIKAN PHP 8.3: cPanel -> Select PHP Version -> pilih 8.3.
   (JANGAN 8.5 - di sana ekstensi pdo_mysql belum tersedia, MySQL mati.)
1. Kosongkan public_html dari file percobaan lama (hapus index.html bawaan).
2. Upload ZIP ini ke public_html, tunggu 100%.
3. Klik kanan ZIP -> Extract. Pastikan index.php & folder includes/ BERADA
   LANGSUNG di public_html (kalau masuk subfolder: Select All -> Move).
4. Salin config-local.php.example menjadi config-local.php, lalu Edit dan
   isi sandi MySQL kamu (lihat contoh di dalam berkas itu). Kalau ragu,
   biarkan dulu - situs sudah jalan dengan SQLite.
5. Buka situsmu: beranda harus tertulis "dari 177.855".
   Cek /status -> semua hijau.
6. Buka /cms -> "Pemasangan pertama" -> buat username & password CMS.

Panduan SUPER LENGKAP (2 jalur + troubleshooting + glosarium):
docs/PANDUAN-DEPLOY.md  (di dalam ZIP ini)
Setelan rahasia selamat dari deploy:  docs/CONFIG-LOCAL.md
Versi paket: lihat config.php -> app_version
"""

def tracked_files():
    out = subprocess.run(["git", "ls-files"], cwd=REPO, capture_output=True, text=True, check=True)
    return [l.strip() for l in out.stdout.splitlines() if l.strip()]

def main():
    files = []
    for rel in tracked_files():
        if rel.startswith(EXCLUDE_PREFIX):
            continue
        if rel in EXCLUDE_EXACT:
            continue
        if rel.startswith("docs/") and rel not in DOCS_KEEP:
            continue
        files.append(rel)
    files.sort()

    OUT.parent.mkdir(parents=True, exist_ok=True)
    n_bytes = 0
    with zipfile.ZipFile(OUT, "w", zipfile.ZIP_DEFLATED, compresslevel=9) as z:
        for rel in files:
            p = REPO / rel
            if not p.is_file():
                print(f"LEWAT (bukan file): {rel}")
                continue
            z.write(p, arcname=rel)
            n_bytes += p.stat().st_size
        z.writestr("BACA-DULU.txt", BACA_DULU)

    # verifikasi integritas + ringkasan
    with zipfile.ZipFile(OUT) as z:
        bad = z.testzip()
        names = z.namelist()
    assert bad is None, f"ZIP korup: {bad}"
    assert "index.php" in names and "includes/helpers.php" in names and ".htaccess" in names
    assert "config-local.php.example" in names and "BACA-DULU.txt" in names
    assert "database/numbers.sqlite" in names and "data/numbers-full.csv" in names
    assert "data/cms_auth.php" not in names, "RAHASIA BOCOR ke ZIP!"
    assert not any(n.startswith(("scripts/", ".github/")) for n in names)
    print(f"OK  -> {OUT}")
    print(f"    {len(names)} entri | sumber {n_bytes/1048576:.1f} MB | ZIP {OUT.stat().st_size/1048576:.1f} MB")
    print(f"    kunci: sqlite={'database/numbers.sqlite' in names} csv={'data/numbers-full.csv' in names} mysql_gz={'database/numbers-mysql-bundle.sql.gz' in names}")

if __name__ == "__main__":
    main()
