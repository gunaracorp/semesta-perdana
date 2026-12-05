#!/usr/bin/env python3
"""sp_pack_site_zip.py — v15.0.0 (PANDUAN EMAS)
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
DOCS_KEEP = {"docs/CONFIG-LOCAL.md", "docs/PANDUAN-DEPLOY.md", "docs/BACKUP-MINGGUAN.md", "docs/PANDUAN-KARYAWAN-STOK.md"}

BACA_DULU = """SEMESTA PERDANA v15.0.0 KARYAWAN STOK — BACA DULU (setup 10 menit)
=======================================================================
Paket ini LENGKAP: berisi database 177.855 nomor (SQLite) + jaring CSV
penuh, jadi situs LANGSUNG JALAN setelah extract — tanpa impor apa pun.
Mode MySQL opsional (lihat langkah 5b) untuk kapasitas & kecepatan penuh.

LANGKAH (cPanel -> File Manager -> public_html):
0. PASTIKAN PHP 8.3: cPanel -> Select PHP Version -> pilih 8.3.
   (JANGAN 8.5 - di sana ekstensi pdo_mysql belum tersedia, MySQL mati.)
1. Kosongkan public_html dari file percobaan lama (hapus index.html bawaan).
2. Upload ZIP ini ke public_html, tunggu 100%.
3. Klik kanan ZIP -> Extract. Pastikan index.php & folder includes/ BERADA
   LANGSUNG di public_html (kalau masuk subfolder: Select All -> Move).
4. Salin config-local.php.example menjadi config-local.php bila mau memakai
   MySQL; kalau ragu, biarkan dulu - situs sudah jalan dengan SQLite.
5. Buka situsmu: beranda harus tertulis "dari 177.855".
   Cek /status -> semua hijau; /riwayat-versi -> chip v15.0.0 tercantum.
5b. (OPSIONAL) Mode MySQL penuh: cPanel -> MySQL Databases buat db+user,
    phpMyAdmin -> Import -> database/numbers-mysql-bundle.sql.gz (impor
    SEKALI), lalu isi config-local.php (storage 'mysql' + kredensial).
6. Buka /cms -> "Pemasangan pertama" -> buat username & password CMS.
7. CMS › Pengaturan: isi Nama situs, WA admin, Domain kanonik, dan TARGET
   PENJUALAN BULANAN (0 = otomatis 110% bulan lalu) — dashboard NEXUS
   langsung menampilkan progres target.

PANDUAN SUPER LENGKAP (hulu ke hilir: 2 jalur pasang, operasi harian,
backup, troubleshooting, checklist keamanan): PDF "Panduan Lengkap
SEMESTA PERDANA v14" (terlampir terpisah dari ZIP) + docs/PANDUAN-DEPLOY.md
di dalam ZIP ini. Setelan rahasia selamat dari deploy: docs/CONFIG-LOCAL.md.
Versi paket: config.php -> app_version (15.0.0)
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
    # v14.1.0: mesin & fitur baru wajib ikut + versi config sesuai
    for wajib in ("pages/karyawan-stok.php", "includes/sp_nexus.php", "includes/sp_absensi.php", "includes/sp_finance.php",
                  "includes/sp_wa.php", "includes/sp_aura.php", "pages/versi.php",
                  "database/numbers-mysql-bundle.sql.gz", "docs/BACKUP-MINGGUAN.md"):
        assert wajib in names, f"HILANG dari ZIP: {wajib}"
    with zipfile.ZipFile(OUT) as z2:
        cfg = z2.read("config.php").decode("utf-8")
    assert "'app_version' => '15.0.0'" in cfg, "config.php di ZIP bukan v15.0.0"
    print(f"OK  -> {OUT}")
    print(f"    {len(names)} entri | sumber {n_bytes/1048576:.1f} MB | ZIP {OUT.stat().st_size/1048576:.1f} MB")
    print(f"    kunci: sqlite={'database/numbers.sqlite' in names} csv={'data/numbers-full.csv' in names} mysql_gz={'database/numbers-mysql-bundle.sql.gz' in names}")

if __name__ == "__main__":
    main()
