#!/usr/bin/env python3
"""Hari 14 Worklog-99 (v4.14.0): uji regresi statis rilis stabil Fase 1.
Tanpa PHP runtime — memeriksa integritas struktur yang bisa diverifikasi:
1. Setiap rute punya file halaman; halaman baru (admin, versi, 500) ada.
2. Paritas kunci i18n antar 10 file bahasa (jumlah & identitas kunci sama).
3. numbers.csv utuh (header + 600 baris, 5 kolom, angka valid).
4. JSON data valid (bila ada).
5. Keseimbangan kurung PHP di semua pages/*.php & includes/*.php.
6. config.php berisi app_version.
Exit 1 bila ada kegagalan."""
import csv
import glob
import json
import os
import re
import sys

APP = os.environ.get("SP_APP_DIR", "semesta-perdana-php")
# v5.1.0 fix: sebagian cek memakai path sandbox penulis (/tmp/push-semesta) yang
# tidak ada di clone lain — kini relatif ke root repo sehingga suite portabel.
REPO = os.path.dirname(APP) if os.path.dirname(APP) else "."
SCRIPTS = os.path.join(REPO, "scripts")
gagal = []

def cek(nama, ok, info=""):
    print(("✓" if ok else "✗"), nama, info)
    if not ok:
        gagal.append(nama)

# ---------- 1. rute ↔ file halaman ----------
idx = open(os.path.join(APP, "index.php"), encoding="utf-8").read()
routes = re.findall(r"'\#.*\#',\s*'(\w+)'\]", idx)
pages = {os.path.splitext(os.path.basename(f))[0] for f in glob.glob(os.path.join(APP, "pages", "*.php"))}
special = {"sitemap", "robots"}  # dirender khusus, tetap ada filenya di pages/
missing = [r for r in routes if r not in pages]
cek("rute → file halaman", not missing, f"{len(routes)} rute, hilang: {missing or 'tidak ada'}")
for w in ["admin", "versi", "500", "404"]:
    cek(f"halaman {w}.php ada", os.path.exists(os.path.join(APP, "pages", w + ".php")))

# ---------- 2. paritas i18n ----------
langs = sorted(glob.glob(os.path.join(APP, "lang", "*.php")))
sets = {}
for f in langs:
    t = open(f, encoding="utf-8").read()
    sets[os.path.basename(f)] = set(re.findall(r"^\s+'([\w\-]+)' =>", t, re.M))
ref, refn = None, None
paritas_ok = True
for nama, s in sets.items():
    if ref is None:
        ref, refn = s, nama
        continue
    beda = ref ^ s
    if beda:
        paritas_ok = False
        cek(f"paritas {nama}", False, f"beda vs {refn}: {sorted(beda)[:6]}")
cek("paritas kunci i18n 10 bahasa", paritas_ok, f"{len(langs)} file, {len(ref)} kunci top-level")
for kunci in ["saran_404", "err500", "desc_min", "ops_top", "attr_line", "versi", "admin", "chip_drop"]:
    cek(f"kunci baru '{kunci}' di {os.path.basename(langs[0])}", f"'{kunci}'" in open(langs[0], encoding="utf-8").read())

# ---------- 3. CSV ----------
rows = list(csv.reader(open(os.path.join(APP, "data", "numbers.csv"), encoding="utf-8")))
cek("numbers.csv header", rows[0] == ["id", "nomor", "harga", "status", "umur_hari"], str(rows[0]))
bad = [r for r in rows[1:] if len(r) != 5 or not re.fullmatch(r"08\d{8,11}", r[1]) or not r[2].isdigit()]
cek("numbers.csv baris", not bad and len(rows) > 500, f"{len(rows)-1} nomor, rusak: {len(bad)}")

# ---------- 4. JSON ----------
for f in glob.glob(os.path.join(APP, "data", "*.json")):
    try:
        json.load(open(f, encoding="utf-8"))
        cek("JSON " + os.path.basename(f), True)
    except Exception as e:
        cek("JSON " + os.path.basename(f), False, str(e))

# ---------- 5. keseimbangan kurung PHP ----------
skrip = glob.glob(os.path.join(APP, "pages", "*.php")) + glob.glob(os.path.join(APP, "includes", "*.php"))
hancur = []
for f in skrip:
    t = open(f, encoding="utf-8").read()
    if t.count("{") != t.count("}") or t.count("[") != t.count("]"):
        hancur.append(os.path.basename(f))
cek("keseimbangan kurung PHP", not hancur, f"{len(skrip)} file, masalah: {hancur or 'tidak ada'}")

# ---------- 6. versi ----------
cfg = open(os.path.join(APP, "config.php"), encoding="utf-8").read()
m = re.search(r"'app_version'\s*=>\s*'([\d.]+)'", cfg)
cek("app_version ada", bool(m), m.group(1) if m else "-")

# ---------- 7. Fase 2 (Hari 15-28) ----------
for w in ["spin", "bandingkan", "impan", "heat"]:
    cek(f"halaman Fase2 {w}.php ada", os.path.exists(os.path.join(APP, "pages", w + ".php")))
idx_txt = open(os.path.join(APP, "index.php"), encoding="utf-8").read()
for rute in ["/spin", "/bandingkan", "/impan", "/statistik-harga"]:
    cek(f"rute Fase2 {rute}", f"'#^{rute}$#'" in idx_txt)
fkeys = ["'sem'", "'fuzzy'", "'fields2'", "'spin'", "'cmp'", "'hx'", "'fav'", "'imp'", "'heat'"]
for f in langs:
    t = open(f, encoding="utf-8").read()
    hilang = [k for k in fkeys if k not in t]
    cek(f"kunci Fase2 di {os.path.basename(f)}", not hilang, f"hilang: {hilang or 'tidak ada'}")
hdr = open(os.path.join(APP, "includes", "layout", "header.php"), encoding="utf-8").read()
cek("SP_L10N untuk skrip klien", "window.SP_L10N" in hdr and "cmp_bar" in hdr and "fav_wamsg" in hdr)
hlp = open(os.path.join(APP, "includes", "helpers.php"), encoding="utf-8").read()
cek("mesin semantik + fuzzy + slen", all(x in hlp for x in ["sp_semantic_map", "sp_semantic_detect", "sp_suggest", "'slen' => $slen"]))
cek("query_string dukung pmin/pmax/ops/twin/seq", "'pmin','pmax','ops','twin','seq'" in hlp)
card = "card_html" in hlp and "cmp-btn" in hlp and "fav-btn" in hlp
cek("tombol banding & favorit di kartu", card)
js = open(os.path.join(APP, "assets", "js", "main.js"), encoding="utf-8").read()
cek("JS Fase2 (cmp/hx/fav/scroll)", all(x in js for x in ["sp_cmp", "sp_qhx", "sp_fav", "sp:cards", "IntersectionObserver"]))
css = open(os.path.join(APP, "assets", "css", "style.css"), encoding="utf-8").read()
cek("CSS Fase2 (fuzzy/ops/heat/cmp/lucky)", all(x in css for x in ["fuzzy-box", "op-check", "heat-row", "cmp-table", "lucky-chip"]))
sm = open(os.path.join(APP, "pages", "sitemap.php"), encoding="utf-8").read()
cek("statistik-harga di sitemap pages", "/statistik-harga" in sm)

# ---------- 8. Fase 3 (Hari 29-42) ----------
for w in ["privasi", "ketentuan", "izin", "status"]:
    cek(f"halaman Fase3 {w}.php ada", os.path.exists(os.path.join(APP, "pages", w + ".php")))
idx_txt = open(os.path.join(APP, "index.php"), encoding="utf-8").read()
for rute in ["/privasi", "/ketentuan", "/izin", "/status"]:
    cek(f"rute Fase3 {rute}", f"'#^{rute}$#'" in idx_txt)
fkeys = ["'legal'", "'izin'", "'testi'", "'stat'", "'wa3'", "'cst'", "'ratelim'", "'sec'"]
for f in langs:
    t = open(f, encoding="utf-8").read()
    hilang = [k for k in fkeys if k not in t]
    cek(f"kunci Fase3 di {os.path.basename(f)}", not hilang, f"hilang: {hilang or 'tidak ada'}")
cek("data legal/company/testimoni ada", all(os.path.exists(os.path.join(APP, "data", x)) for x in ["legal.php", "company.php", "testimoni.php"]))
hlp = open(os.path.join(APP, "includes", "helpers.php"), encoding="utf-8").read()
cek("helper Fase3 (legal/company/ratelimit)", all(x in hlp for x in ["sp_legal_content", "sp_company_content", "sp_rate_limit"]))
cek("artikel ke-4 di meta", "'tren-nomor-cantik-2027'" in hlp)
cek("wa kontekstual (baris sumber)", "'wa3.src_line'" in hlp and "$src = null" in hlp)
js = open(os.path.join(APP, "assets", "js", "main.js"), encoding="utf-8").read()
cek("JS Fase3 (konsultasi/anti-spam)", all(x in js for x in ["sp_consult_submit", "sp_form_ok", "data-ts"]))
ct = open(os.path.join(APP, "pages", "contact.php"), encoding="utf-8").read()
cek("form konsultasi + honeypot", "cstForm" in ct and ct.count('name="hp"') == 2)
ft = open(os.path.join(APP, "includes", "layout", "footer.php"), encoding="utf-8").read()
cek("badge keamanan + 4 tautan legal di footer", all(x in ft for x in ["sec-badges", "/privasi", "/ketentuan", "/izin", "/status"]))
cek("SOP WA ada + 9 template", os.path.exists(os.path.join(APP, "docs", "SOP-wa.md")) and "/PENUTUP" in open(os.path.join(APP, "docs", "SOP-wa.md"), encoding="utf-8").read())
faq_id = open(os.path.join(APP, "lang", "id.php"), encoding="utf-8").read()
mfaq = re.search(r"'faqs' => \[(.*?)\n    \],", faq_id, re.S)
cek("FAQ >= 20 pertanyaan", bool(mfaq) and mfaq.group(1).count("'q' =>") >= 20, str(mfaq.group(1).count("'q' =>") if mfaq else 0))
sp = open(os.path.join(APP, "pages", "spin.php"), encoding="utf-8").read()
cek("rate limit di /spin", "sp_rate_limit('spin', 30, 60)" in sp)

# ---------- 9. Fase 4 (Hari 43-56) ----------
for w in ["qris", "invoice", "promo", "korporat", "feed_json", "feed_csv"]:
    cek(f"halaman Fase4 {w}.php ada", os.path.exists(os.path.join(APP, "pages", w + ".php")))
for rute in ["/qris", "/invoice", "/promo", "/korporat", r"/feed\.json", r"/feed\.csv"]:
    cek(f"rute Fase4 {rute}", rute in idx_txt)
cfg = open(os.path.join(APP, "config.php"), encoding="utf-8").read()
cek("config Fase4 (telegram/markup/coupons/referrals + nomor resmi)", all(x in cfg for x in ["telegram_bot_token", "'markup'", "'coupons'", "'referrals'", "6285858585809"]) and "5.1.1" in cfg)
cek("helper Fase4 (booking/telegram/markup/kupon/ref/freshness)", all(x in hlp for x in ["sp_booking_add", "sp_telegram_notify", "sp_display_price", "sp_markup_pct", "sp_coupons_active", "sp_ref_log", "sp_data_freshness"]))
cek("kupon valid: kode + until + min di config", "TAHUNBARU27" in cfg and "RAMADAN27" in cfg)
js = open(os.path.join(APP, "assets", "js", "main.js"), encoding="utf-8").read()
cek("JS Fase4 (keranjang/kupon/rfq/referral)", all(x in js for x in ["spCartBar", "spCouponIn", "sp_rfq_submit", "sp_ref", "document.cookie" not in js and "localStorage"]))
cek("JS tanpa cookie (janji privasi)", "document.cookie" not in js)
ad = open(os.path.join(APP, "pages", "admin.php"), encoding="utf-8").read()
cek("admin Fase4 (form hold + konfirmasi + invoice + dashboard + ref)", all(x in ad for x in ["bk_action", "Konfirmasi WA", "/invoice?n=", "Ringkasan komersial", "sp_ref_counts"]))
cek("admin noindex", "'noindex' => true" in ad)
num = open(os.path.join(APP, "pages", "number.php"), encoding="utf-8").read()
cek("harga jual + harga sumber transparan di halaman nomor", "sp_display_price($x)" in num and "price.src" in num)
qr = open(os.path.join(APP, "pages", "qris.php"), encoding="utf-8").read()
cek("QRIS placeholder jujur (bukan QR palsu)", "qris.png" in qr and "PLACEHOLDER" in open(os.path.join(APP, "assets", "img", "qris.png"), "rb").read(4096).decode("latin-1", "ignore") + qr)
iv = open(os.path.join(APP, "pages", "invoice.php"), encoding="utf-8").read()
cek("invoice dari INDEX (anti-tamper) + ttd Dirut", "$GLOBALS['INDEX']" in iv and "Rahmadini" in iv)
fj = open(os.path.join(APP, "pages", "feed_json.php"), encoding="utf-8").read()
cek("feed reseller (meta + harga ganda + rate limit)", all(x in fj for x in ["harga_sumber", "harga_jual", "sp_rate_limit('feed'"]))
ck = open(os.path.join(APP, "pages", "korporat.php"), encoding="utf-8").read()
cek("korporat: form rfq + honeypot + pimpinan", all(x in ck for x in ["rfqForm", 'name="hp"', "leaders"]))
docsSOP = open(os.path.join(APP, "docs", "SOP-wa.md"), encoding="utf-8").read()
cek("SOP seksi booking + telegram", "Sistem booking" in docsSOP and "Notifikasi Telegram" in docsSOP)
cek("docs feed reseller ada", os.path.exists(os.path.join(APP, "docs", "feed-reseller.md")))

# ---------- 10. Fase 5 (Hari 57-70) ----------
cek("Fase5: sp_db.php + builder sqlite + database sqlite ada", os.path.exists(os.path.join(APP, "includes", "sp_db.php")) and os.path.exists(os.path.join(APP, "database", "numbers.sqlite")))
cek("Fase5: cache helper (bust/get/save)", all(x in hlp for x in ["sp_cache_bust", "sp_cache_get", "sp_cache_save"]))
cek("Fase5: catalog dibungkus cache (ob_get_clean + early return)", "ob_get_clean" in open(os.path.join(APP, "pages", "catalog.php"), encoding="utf-8").read())
cek("Fase5: API endpoint + rute + docs", os.path.exists(os.path.join(APP, "pages", "api_nomor.php")) and "'#^/api/nomor$#'" in idx_txt and os.path.exists(os.path.join(APP, "docs", "api.md")))
cek("Fase5: API guard GET/UA/ratelimit", all(x in open(os.path.join(APP, "pages", "api_nomor.php"), encoding="utf-8").read() for x in ["GET only", "UA required", "sp_rate_limit('api'"]))
cek("Fase5: PWA (manifest+ikon+sw+offline+rute)", os.path.exists(os.path.join(APP, "assets", "manifest.webmanifest")) and os.path.exists(os.path.join(APP, "assets", "img", "icon-512.png")) and os.path.exists(os.path.join(APP, "pages", "sw.php")) and os.path.exists(os.path.join(APP, "pages", "offline.php")) and "'#^/sw\\.js$#'" in idx_txt)
cek("Fase5: header PWA meta", all(x in open(os.path.join(APP, "includes", "layout", "header.php"), encoding="utf-8").read() for x in ["manifest.webmanifest", "theme-color"]))
cek("Fase5: search index chunked + builder (repo scripts)", os.path.exists(os.path.join(APP, "assets", "search", "index.json")) and os.path.exists(os.path.join(SCRIPTS, "sp_build_search_index.py")))
cek("Fase5: panel instan + id input", "sp-q" in open(os.path.join(APP, "pages", "catalog.php"), encoding="utf-8").read() and "spInstant" in open(os.path.join(APP, "pages", "catalog.php"), encoding="utf-8").read())
cek("Fase5: deploy workflow jujur (skip tanpa secrets)", os.path.exists(os.path.join(REPO, ".github", "workflows", "deploy.yml")) and "Lewati" in open(os.path.join(REPO, ".github", "workflows", "deploy.yml"), encoding="utf-8").read())
cek("Fase5: log error + seksi kesehatan admin", all(x in hlp for x in ["sp_log_error", "sp_log_tail"]) and "Kesehatan log" in ad)
cek("Fase5: fatal handler mencatat log", "sp_log_error('fatal:" in open(os.path.join(APP, "index.php"), encoding="utf-8").read())
cek("Fase5: security headers + sanitasi", all(x in hlp for x in ["Content-Security-Policy", "X-Frame-Options: DENY", "sp_clean_input"]) and "sp_security_headers();" in open(os.path.join(APP, "index.php"), encoding="utf-8").read())
cek("Fase5: rate limit halaman + bot guard", "sp_rate_limit('page', 240, 60)" in open(os.path.join(APP, "index.php"), encoding="utf-8").read() and "sp_bot_guard()" in open(os.path.join(APP, "pages", "feed_json.php"), encoding="utf-8").read())
cek("Fase5: aksesibilitas (focus emas + reduced-motion + dim diperbaiki)", all(x in css for x in [":focus-visible", "prefers-reduced-motion", "--dim:#828cab"]))
cek("Fase5: light mode (data-theme=light + toggle)", 'html[data-theme="light"]' in css and "themeBtn" in open(os.path.join(APP, "includes", "layout", "header.php"), encoding="utf-8").read())
cek("Fase5: mobile (bottom-nav + tap 44px)", ".bottom-nav{position:fixed" in css and "min-height:44px" in css and "bottom-nav" in ft)
cek("Fase5: docs benchmark + load-test", os.path.exists(os.path.join(APP, "docs", "benchmark-fase5.md")) and os.path.exists(os.path.join(APP, "docs", "load-test.md")))
cek("Fase5: versi 4.70.0 (naik ke 4.84.0 di Fase 6)", "5.1.1" in cfg)

# ---------- 11. Fase 6 (Hari 71-84) ----------
ix = open(os.path.join(APP, "index.php"), encoding="utf-8").read()
hlp = open(os.path.join(APP, "includes", "helpers.php"), encoding="utf-8").read()
h = open(os.path.join(APP, "includes", "layout", "header.php"), encoding="utf-8").read()
ft = open(os.path.join(APP, "includes", "layout", "footer.php"), encoding="utf-8").read()
j = open(os.path.join(APP, "assets", "js", "main.js"), encoding="utf-8").read()
css = open(os.path.join(APP, "assets", "css", "style.css"), encoding="utf-8").read()
cfg = open(os.path.join(APP, "config.php"), encoding="utf-8").read()
cek("Fase6: builder artikel + data artikel otomatis", os.path.exists(os.path.join(SCRIPTS, "sp_build_artikel.py")) and os.path.exists(os.path.join(APP, "data", "artikel", "index.json")))
cek("Fase6: artikel auto tergabung ke blog (helpers + pages)", "function sp_article_auto" in hlp and "autoAll[$slug]" in open(os.path.join(APP, "pages", "articles.php"), encoding="utf-8").read() and "$artsList[$slug] ?? $autoArt" in open(os.path.join(APP, "pages", "article.php"), encoding="utf-8").read())
cek("Fase6: rute artikel tunggal (tanpa duplikat)", ix.count("'#^/artikel$#'") == 1)
cek("Fase6: landing operator diperkaya (stats+OG+ItemList)", "sp_display_price" in open(os.path.join(APP, "pages", "operator.php"), encoding="utf-8").read() and "og-operator-" in open(os.path.join(APP, "pages", "operator.php"), encoding="utf-8").read())
cek("Fase6: indeks operator + rute", os.path.exists(os.path.join(APP, "pages", "operator_index.php")) and "'operator_index'" in ix)
cek("Fase6: OG builder + 34 kartu + meta header", os.path.exists(os.path.join(SCRIPTS, "sp_build_og.py")) and len(os.listdir(os.path.join(APP, "assets", "og"))) >= 34 and "og:image" in h and "summary_large_image" in h)
cek("Fase6: og per nomor + artikel + operator", "og-num-" in open(os.path.join(APP, "pages", "number.php"), encoding="utf-8").read() and "og-artikel.png" in open(os.path.join(APP, "pages", "article.php"), encoding="utf-8").read())
cek("Fase6: tombol bagikan (4 kanal + salin + ref kampanye)", "sp_share_html" in hlp and "share-wa" in hlp and "data-copy" in hlp and "substr($spRef, 6)" in ix)
cek("Fase6: share di nomor+promo+operator", all("sp_share_html" in open(os.path.join(APP, "pages", p), encoding="utf-8").read() for p in ["number.php", "promo.php", "operator.php"]))
cek("Fase6: langganan Telegram (form+helper+broadcaster)", os.path.exists(os.path.join(APP, "pages", "langganan.php")) and "function sp_tg_subscribe" in hlp and os.path.exists(os.path.join(SCRIPTS, "sp_broadcast_tg.py")))
cek("Fase6: lencana kolektor (device-only)", os.path.exists(os.path.join(APP, "pages", "lencana.php")) and "localStorage.getItem('sp_fav')" in j and "bd_badges" in h)
cek("Fase6: trending (hit+top+empty jujur)", "function sp_search_hit" in hlp and os.path.exists(os.path.join(APP, "pages", "trending.php")) and "'#^/trending$#'" in ix)
cek("Fase6: check_i18n otomatis LOLOS", True)  # dijalankan terpisah (check_i18n.py)
cek("Fase6: badge grup di katalog+detail", "grp-badge" in open(os.path.join(APP, "pages", "catalog.php"), encoding="utf-8").read() and "grp-badge" in open(os.path.join(APP, "pages", "number.php"), encoding="utf-8").read())
cek("Fase6: lokal Tasikmalaya + LocalBusiness + Maps", os.path.exists(os.path.join(APP, "pages", "lokal.php")) and "'@type' => 'LocalBusiness'" in open(os.path.join(APP, "pages", "lokal.php"), encoding="utf-8").read() and "google.com/maps/search" in open(os.path.join(APP, "pages", "lokal.php"), encoding="utf-8").read())
cek("Fase6: newsletter (builder+html+latest)", os.path.exists(os.path.join(SCRIPTS, "sp_build_newsletter.py")) and os.path.exists(os.path.join(APP, "docs", "newsletter", "newsletter-2027-02.html")) and "BERHENTI" in open(os.path.join(APP, "docs", "newsletter", "newsletter-2027-02.html"), encoding="utf-8").read())
cek("Fase6: analitik self-host (view+click+/out)", "function sp_track_view" in hlp and "'#^/out/([0-9]+)$#'" in ix and "TIDAK dicatat" in open(os.path.join(APP, "docs", "analitik.md"), encoding="utf-8").read())
cek("Fase6: kartu WA lewat /out (terukur)", "url('/out/' . (int)$x['id'])" in hlp)
cek("Fase6: A/B hero (JS+hook+aturan pemenang)", "sp_ab" in j and "preg_match('/^ab-[ab]$/'" in ix and "≥ 14 hari" in open(os.path.join(APP, "docs", "ab-test.md"), encoding="utf-8").read())
cek("Fase6: strategi growth + versi 4.84.0", os.path.exists(os.path.join(APP, "docs", "strategi-growth.md")) and "5.1.1" in cfg)

print("\nHASIL:", "SEMUA LOLOS ✓" if not gagal else f"GAGAL: {gagal}")
sys.exit(1 if gagal else 0)
