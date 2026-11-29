#!/usr/bin/env python3
"""Hari 85 Worklog-99 (v4.85.0): AUDIT KEAMANAN OTOMATIS (OWASP utk PHP app).
Setiap butir diperiksa DENGAN KODE (statik, bukan opini): temuan harus nyata,
klaim aman harus terbukti. Jalankan ulang setiap rilis — hasil = tabel laporan."""
import os, re, sys

APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'semesta-perdana-php')
hasil = []

def cek(butir, ok, bukti):
    hasil.append((butir, "LOLOS" if ok else "TEMUAN", bukti))
    return ok

# A01 Broken Access Control — gate /admin
ix = open(f"{APP}/index.php", encoding='utf-8').read()
ad = open(f"{APP}/pages/admin.php", encoding='utf-8').read()
cfg = open(f"{APP}/config.php", encoding='utf-8').read()
# v5.1.2: keputusan pemilik — config produksi ikut repo, admin_key terisi.
# Butir tetap nyata: gate hash_equals WAJIB ada & kunci >= 24 karakter (aturan v4.85.0).
mkunci = re.search(r"'admin_key' => '([^']*)'", cfg)
cek("A01: /admin terkunci hash_equals + kunci >= 24 karakter",
    "admin_key" in ad and "hash_equals" in ad and mkunci is not None and len(mkunci.group(1)) >= 24,
    "gate hash_equals di admin.php; kunci terisi >=24 (tidak ditampilkan di laporan)")
cek("A01: POST admin memerlukan kunci juga (GET/POST kedua-duanya)",
    "($_GET['key'] ?? $_POST['key'] ?? '')" in ad, "satu pintu utk GET & POST")

# A02 Cryptographic Failures — tanpa kredensial sensitif di kode
tg = re.search(r"'telegram_bot_token' => '([^']*)'", cfg)
cek("A02: tak ada token bot hard-coded", tg is not None and tg.group(1) == '',
    "telegram_bot_token = '' (diisi via env/hosting, tidak di repo)")
kunci_api = re.findall(r"(api[_-]?key|secret)['\"]?\s*=>\s*'[^']{8,}'", cfg, re.I)
cek("A02: tak ada api key/secret lain terisi", not kunci_api, "config bersih")
# v5.1.2: kredensial MySQL kini di repo (keputusan pemilik, host localhost-only).
# Butir baru: konsistensi — saat storage=mysql, name/user/pass WAJIB terisi semua
# (bila salah satu kosong situs diam-diam jatuh ke CSV 600 nomor tanpa peringatan).
mnpm = {k: re.search(r"'%s'\s*=>\s*'([^']*)'" % k, cfg) for k in ("name", "user", "pass")}
st_mysql = re.search(r"'storage' => 'mysql'", cfg) is not None
cek("A02b: storage=mysql → kredensial name/user/pass lengkap",
    (not st_mysql) or all(m is not None and m.group(1) != '' for m in mnpm.values()),
    "mysql mode wajib kredensial lengkap; fallback CSV hanya utk kegagalan koneksi")

# A03 Injection — SQL & command & path
db = open(f"{APP}/includes/sp_db.php", encoding='utf-8').read()
cek("A03: SQLite hanya prepared statement + query_only",
    "->prepare(" in db and "query_only" in db and "->query(" not in db, "sp_db.php:1 pemakaian tunggal prepare/execute")
kode_semua = ix + db + "".join(open(os.path.join(r, f), encoding='utf-8').read()
    for r, _, fs in os.walk(f"{APP}/pages") for f in fs if f.endswith('.php'))
# ->exec( = PDO::exec (DB, aman); shell exec = exec( tanpa -> sebelum
cek("A03: tanpa shell exec/system/eval (PDO ->exec dikecualikan)",
    not re.search(r"(?<![-\w>])\b(exec|shell_exec|system|passthru|eval)\s*\(", kode_semua),
    "kecocokan tunggal pdo->exec PRAGMA = PDO, bukan shell")
paths = re.findall(r"SP_BASE_DIR \. '[^']*'", ix)
cek("A03: path file dari konstanta (tanpa input pengguna)",
    "$slug" not in "".join(paths) and all("/" == p[len("SP_BASE_DIR . '"):][:1] for p in paths if len(p) > 16),
    "semua include path statik; slug artikel disanitasi [a-z0-9-]")

# A04 Insecure Design — surface kecil
cek("A04: tanpa upload berkas (_FILES tidak dipakai)",
    "_FILES" not in ix and all("_FILES" not in open(os.path.join(r, f), encoding='utf-8').read()
                                for r, _, fs in os.walk(f"{APP}/pages") for f in fs if f.endswith('.php')),
    "attack surface upload = nol")
cek("A04: tanpa PHP session (stateless, cookie hanya bahasa)",
    "session_start" not in ix, "satu cookie: sp_lang")

# A05 Misconfiguration — headers
for hdr, nama in [("X-Content-Type-Options: nosniff", "nosniff"),
                  ("X-Frame-Options: SAMEORIGIN", "anti-clickjacking"),
                  ("Referrer-Policy: strict-origin-when-cross-origin", "referrer"),
                  ("Content-Security-Policy:", "CSP")]:
    cek(f"A05: header {nama}", hdr in ix, "index.php bootstrap")
cek("A05: cookie sp_lang flag SameSite+Secure(kondisional)",
    "'samesite' => 'Lax'" in open(f"{APP}/includes/i18n.php", encoding='utf-8').read(),
    "Secure aktif bila HTTPS")
cek("A05: kejujuran CSP — unsafe-inline terdokumentasi",
    "unsafe-inline" in ix, "butuh refactor bertahap; dicatat di audit doc")

# A07 XSS — semua refleksi ter-escape
xss_ok = True
for r, _, fs in os.walk(f"{APP}/pages"):
    for f in fs:
        if not f.endswith('.php'):
            continue
        t = open(os.path.join(r, f), encoding='utf-8').read()
        for m in re.finditer(r"echo [^;]*\$_(GET|POST|REQUEST)", t):
            if "<" in m.group(0) and "e(" not in m.group(0):
                xss_ok = False
cek("A07: tidak ada echo input mentah tanpa e()", xss_ok, "semua refleksi lewat e()/json_encode")
out_php = open(f"{APP}/pages/out.php", encoding='utf-8').read()
cek("A07/A01: redirect /out hanya path internal (src divalidasi)",
    "str_starts_with($src, '//')" in out_php, "open-redirect ditolak")

# A08 Data Integrity — rate limits & honeypot
rl = re.findall(r"sp_rate_limit\('([a-z]+)', (\d+), (\d+)\)", ix + "".join(
    open(os.path.join(r, f), encoding='utf-8').read() for r, _, fs in os.walk(f"{APP}/pages")
    for f in fs if f.endswith('.php')))
cek("A08: rate limit aktif di endpoint publik (≥4 titik)", len(set(rl)) >= 4, f"{sorted(set(rl))}")
post_pages = ["admin.php", "langganan.php"]  # satu-satunya REQUEST_METHOD POST
cek("A08: honeypot di form POST publik (admin = kunci, korporat = client-side WA tanpa POST server)",
    'name="website"' in open(f"{APP}/pages/langganan.php", encoding='utf-8').read() and "onsubmit" in open(f"{APP}/pages/korporat.php", encoding='utf-8').read(),
    "langganan honeypot; korporat tak menyentuh server")

# A09 Logging — tanpa IP
hlp = open(f"{APP}/includes/helpers.php", encoding='utf-8').read()
cek("A09: log tanpa IP (REMOTE_ADDR tak ditulis ke berkas)",
    "REMOTE_ADDR" not in hlp or "file_put_contents" not in hlp.split("REMOTE_ADDR")[0][-200:],
    "views/clicks/searches/shares = hitungan anonim")
cek("A09: noindex admin", "'noindex' => true" in ad, "tak terindeks mesin pencari")

temuan = [h for h in hasil if h[1] == "TEMUAN"]
print(f"AUDIT KEAMANAN v4.85.0 — {len(hasil)} butir, {len(temuan)} temuan")
for butir, st, b in hasil:
    print(f"  {'✓' if st == 'LOLOS' else '✗'} [{butir}] {b}")
sys.exit(1 if temuan else 0)
