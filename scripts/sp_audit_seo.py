#!/usr/bin/env python3
"""Hari 86 Worklog-99 (v4.86.0): AUDIT SEO OTOMATIS — canonical, hreflang,
sitemap coverage, robots, tautan internal (halaman yatim), noindex konsisten.
Temuan harus nyata dari kode; hasil jadi laporan docs/audit-seo.md."""
import os, re, sys

APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'semesta-perdana-php')
ix = open(f"{APP}/index.php", encoding='utf-8').read()
hdr = open(f"{APP}/includes/layout/header.php", encoding='utf-8').read()
sm = open(f"{APP}/pages/sitemap.php", encoding='utf-8').read()
rb = open(f"{APP}/pages/robots.php", encoding='utf-8').read()
hasil = []

def cek(butir, ok, bukti):
    hasil.append((butir, ok, bukti))
    return ok

# 1 canonical + hreflang di kerangka
cek("canonical <link> di semua halaman (dari $page['path'])", "rel=\"canonical\"" in hdr, "header.php:25")
loop_hreflang = "foreach ($CFG['langs_enabled'] as $hc)" in hdr and "x-default" in hdr
cfgm = re.search(r"'langs_enabled' => \[(.*?)\]", open(f"{APP}/config.php", encoding='utf-8').read(), re.S)
n_lang = len(re.findall(r"'[a-z]{2}'", cfgm.group(1))) if cfgm else 10
cek("hreflang loop semua bahasa + x-default (runtime ×%d)" % (n_lang + 1), loop_hreflang, "header.php:26-30 loop langs_enabled + x-default")

# 2 sitemap coverage vs rute publik
ROUTES = ["", "/katalog", "/statistik-harga", "/privasi", "/ketentuan", "/izin", "/qris", "/promo",
          "/korporat", "/riwayat-versi", "/cara-pembelian", "/tentang", "/faq", "/artikel", "/kontak",
          "/kategori/", "/operator/", "/artikel/", "/nomor/"]
sm_urls = sm  # semua lokasi di sitemap
missing = []
for r in ["/tasikmalaya", "/trending", "/langganan", "/lencana"]:
    if f"['{r}'" not in sm:
        missing.append(r)
cek("halaman Fase 6 di sitemap (tasikmalaya/trending/langganan/lencana)", not missing, f"hilang: {missing or '—'}")

# 3 robots
cek("robots: /admin disallow", "Disallow: /admin" in rb, "robots.php")
cek("robots: folder internal disallow + sitemap ref", "Disallow: /includes/" in rb and "Sitemap:" in rb, "robots.php")

# 4 halaman yatim (rute tanpa tautan masuk)
semua_php = "".join(open(os.path.join(r, f), encoding='utf-8').read()
                    for r, _, fs in os.walk(f"{APP}/pages") for f in fs if f.endswith('.php'))
semua_php += open(f"{APP}/includes/layout/footer.php", encoding='utf-8').read() + hdr
SEMUA_RUTE = ["/katalog", "/statistik-harga", "/privasi", "/ketentuan", "/izin", "/qris", "/promo", "/korporat",
              "/riwayat-versi", "/cara-pembelian", "/tentang", "/faq", "/artikel", "/kontak", "/operator",
              "/langganan", "/lencana", "/trending", "/tasikmalaya", "/bandingkan", "/spin", "/status", "/impan"]
yatim = [p for p in SEMUA_RUTE if f"url('{p}')" not in semua_php and f"('{p}'" not in semua_php]
cek("tanpa halaman yatim (rute utama ada tautan masuk)", not yatim, f"yatim: {yatim or '—'}")

# 5 noindex konsisten — halaman noindex tak boleh di sitemap
noindex_pages = [f for f in os.listdir(f"{APP}/pages") if f.endswith('.php')
                 and "'noindex'" in open(f"{APP}/pages/{f}", encoding='utf-8').read()]
sm_lower = sm
bocor = [p for p in noindex_pages if "true" in open(f"{APP}/pages/{p}", encoding='utf-8').read()
         and f"/{p[:-4]}" in sm_lower and p[:-4] not in ('404', '500', 'offline')]
cek("noindex tidak bocor ke sitemap", not bocor, f"bocor: {bocor or '—'}")

# 6 title & desc unik per halaman
tset = set()
dup = []
for f in os.listdir(f"{APP}/pages"):
    if not f.endswith('.php'):
        continue
    t = open(f"{APP}/pages/{f}", encoding='utf-8').read()
    m = re.search(r"'title'\s*=>\s*t\('([a-z_0-9.]+)'", t)
    if m:
        if m.group(1) in tset:
            dup.append((f, m.group(1)))
        tset.add(m.group(1))
cek("kunci judul unik antar halaman (template)", not dup, f"duplikat: {dup or '—'}")

temuan = [(b, k) for b, ok, k in hasil if not ok]
print(f"AUDIT SEO v4.86.0 — {len(hasil)} butir, {len(temuan)} temuan")
for b, ok, k in hasil:
    print(f"  {'✓' if ok else '✗'} [{b}] {k}")
sys.exit(1 if temuan else 0)
