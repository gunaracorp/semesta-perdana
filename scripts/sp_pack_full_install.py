#!/usr/bin/env python3
"""sp_pack_full_install.py — v13.0.0 (HAPUS-GANTI PENUH)
ZIP PEMASANGAN PENUH untuk skenario pemilik: "hapus semua isi cPanel,
ganti dengan paket baru". Berbeda dari sp_pack_site_zip.py (paket standar):
- MENYERTAKAN config-local.php milik pemilik (kredensial MySQL + admin_key
  sudah terisi) — dikirim privat ke pemilik, MySQL langsung nyambung lagi.
- MENYERTAKAN 3 skrip runtime utk cron cPanel: sp_backup_weekly.sh,
  sp_seo_robot.sh, sp_seo_robot_run.php (builder lama membuang scripts/).
- TETAP TIDAK menyertakan data/cms_auth.php (sandi CMS) — /cms akan menawarkan
  "Pemasangan pertama" agar pemilik membuat sandi CMS BARU (desain v11.2.1).
- BACA-DULU.txt = prosedur HAPUS-GANTI 8 langkah + verifikasi + cron.
Pakai: python3 scripts/sp_pack_full_install.py [output.zip]
"""
import subprocess
import sys
import zipfile
from pathlib import Path

REPO = Path(__file__).resolve().parent.parent
OUT = Path(sys.argv[1]) if len(sys.argv) > 1 else Path("/home/z/my-project/download/semesta-perdana-v13.0.0-penuh.zip")

EXCLUDE_PREFIX = (".github/", "basmallah-scraper/", ".git")
EXCLUDE_EXACT = {
    ".cpanel.yml", ".gitignore", "README.md", "LICENSE",
    "router-dev.php", "data/cms_auth.php", "config-local.php.example",
}
# docs ikut (panduan di hosting berguna); WORKLOG.md ikut (riwayat versi rujukan pemilik)
CRON_SCRIPTS = [
    "scripts/sp_backup_weekly.sh",
    "scripts/sp_seo_robot.sh",
    "scripts/sp_seo_robot_run.php",
]
# berkas baru v11.4.0/v11.5.0 yang belum sempat di-commit — WAJIB ikut (runtime)
UNTRACKED_RUNTIME = [
    "includes/sp_seo_robot.php",
    "includes/sp_stock.php",
    "pages/rss.php",
    "README-UPDATE.txt",
    "docs/roadmap-ke-sempurnaan.md",
]
EXTRA = ["config-local.php"] + CRON_SCRIPTS + UNTRACKED_RUNTIME

BACA_DULU = """SEMESTA PERDANA v13.0.0 — PANDUAN HAPUS-GANTI PENUH (10 menit)
================================================================
Paket ini LENGKAP untuk MENGGANTI SELURUH isi public_html:
semua halaman + aset + database 177.855 nomor (SQLite) + kredensial
MySQL-mu (config-local.php ikut di dalamnya) + skrip cron.

SEBELUM MENGHAPUS — BACKUP 5 MENIT (wajib, sekali saja):
  a. cPanel -> phpMyAdmin -> pilih database -> Export -> Go.
     Simpan file .sql di komputer (ampiran data 177.855 nomor).
  b. File Manager -> salin config-local.php & folder data/ lama ke
     folder lain (mis. /home/USER/simpanan/) — hanya jaga-jaga.

LANGKAH HAPUS-GANTI (cPanel -> File Manager -> public_html):
0. PASTIKAN PHP 8.3: cPanel -> Select PHP Version -> 8.3
   (JANGAN 8.5 — ekstensi pdo_mysql belum ada di sana; MySQL mati.)
1. MASUK ke public_html -> Select All -> Delete.
   AMAN: database MySQL TIDAK ikut terhapus (beda tempat — di
   cPanel -> MySQL Databases). Cron jobs & folder backup di luar
   public_html juga tidak ikut terhapus.
2. Upload ZIP ini ke public_html (tunggu 100%).
3. Klik kanan ZIP -> Extract. Pastikan index.php, .htaccess dan
   folder includes/ BERADA LANGSUNG di public_html.
   (Bila .htaccess tak terlihat: Settings -> Show Hidden Files.)
4. config-local.php SUDAH IKUT di dalam ZIP — kredensial MySQL-mu
   langsung nyambung. config.php v13.0.0 pun sudah berisi pengaturan
   produksimu (mode MySQL) — TIDAK ADA LAGI yang perlu diedit. Bila
   dulu kamu ganti sandi database di cPanel, edit blok 'mysql'. Kalau MySQL bermasalah pun situs TETAP
   JALAN lewat SQLite — panel /status akan bilang apa yang kurang.
5. Buka situsmu:
   - Beranda tertulis "dari 177.855"
   - /status   -> baris sumber hijau
   - /rss.xml  -> feed artikel (baru v11.5.0)
   - /cms -> 11 tab kini ada 🧾 Absensi & 💰 Keuangan (v12) — tabel ops dibuat otomatis saat dipakai
   - /admin?key=ISI_ADMIN_KEY_CONFIG-LOCAL -> panel + tombol PING SEKARANG
6. Buka /cms -> "Pemasangan pertama" -> buat username & password CMS
   BARU (sandi CMS lama sengaja tidak dibawa — demi keamanan setelah
   hapus total; ini desain resmi sejak v11.2.1).
7. PASANG 2 CRON (cPanel -> Cron Jobs):
   0 3 * * 1  /usr/local/bin/php /home/USER/public_html/scripts/sp_backup_weekly.sh >> /home/USER/backup-sp/cron.log 2>&1
   20 3 * * 2 /usr/local/bin/php /home/USER/public_html/scripts/sp_seo_robot_run.php >> /home/USER/backup-sp/seo-robot.log 2>&1
   (ganti USER; path php cek dgn `which php` di Terminal)
8. Google Search Console TIDAK perlu didaftar ulang — meta verifikasi
   dari config; sitemap tetap /sitemap.xml. Robot SEO kini otomatis
   mengumumkan URL baru ke Bing/Yandex dll tiap Selasa + tombol manual
   di /admin.

TROUBLESHOOTING CEPAT:
- Error 500            -> PHP version bukan 8.3 (langkah 0).
- Semua halaman 404    -> .htaccess tidak ikut ter-ekstrak (ekstrak ulang,
                          Show Hidden Files aktif).
- /status MySQL merah  -> cek sandi di config-local.php + pdo_mysql aktif.
- Beranda "600"        -> /status tunjukkan sumbernya; ikuti 3 langkah
                          banner darurat yang tampil di beranda.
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
        files.append(rel)
    for rel in EXTRA:
        if rel not in files:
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

    with zipfile.ZipFile(OUT) as z:
        bad = z.testzip()
        names = z.namelist()
    assert bad is None, f"ZIP korup: {bad}"
    # wajib lengkap utk hapus-ganti
    for wajib in ("index.php", ".htaccess", "config.php", "config-local.php",
                  "includes/helpers.php", "includes/sp_seo_robot.php",
                  "includes/sp_wa.php", "includes/sp_aura.php",
                  "pages/rss.php", "pages/admin.php", "pages/nametag.php",
                  "assets/js/qrcode.min.js",
                  "assets/css/style.css",
                  "assets/js/main.js", "sw.js", "offline.html",
                  "database/numbers.sqlite", "database/numbers-mysql-bundle.sql.gz",
                  "data/numbers-full.csv", "data/checkout-dummy.php",
                  "scripts/sp_backup_weekly.sh", "scripts/sp_seo_robot.sh",
                  "scripts/sp_seo_robot_run.php", "BACA-DULU.txt",
                  "f3a9c1e7d24b5860a91c47e2b6d0583f.txt", "robots.txt" if False else "llms.txt"):
        assert wajib in names, f"HILANG dari ZIP: {wajib}"
    assert "data/cms_auth.php" not in names, "sandi CMS tidak boleh ikut"
    nchunk = sum(1 for n in names if n.startswith("assets/search/chunk-"))
    print(f"OK  -> {OUT}")
    print(f"    {len(names)} entri | sumber {n_bytes/1048576:.1f} MB | ZIP {OUT.stat().st_size/1048576:.1f} MB | chunk pencarian: {nchunk}")
    print(f"    config-local: {'config-local.php' in names} | cms_auth sengaja tanpa: {'data/cms_auth.php' not in names} | cron 3 skrip: {all(s in names for s in CRON_SCRIPTS)}")

if __name__ == "__main__":
    main()
