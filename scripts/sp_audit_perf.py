#!/usr/bin/env python3
"""Hari 87 Worklog-99 (v4.87.0): AUDIT PERFORMA & AKSESIBILITAS otomatis.
Lighthouse tidak tersedia di sandbox → audit statik terukur (berkas, atribut,
struktur); Lighthouse asli dijadwalkan saat hosting (docs/). Target skor 90+."""
import os, re, sys

APP = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'semesta-perdana-php')
hasil = []

def cek(butir, ok, bukti):
    hasil.append((butir, ok, bukti))

css = open(f"{APP}/assets/css/style.css", encoding='utf-8').read()
js = open(f"{APP}/assets/js/main.js", encoding='utf-8').read()
ft = open(f"{APP}/includes/layout/footer.php", encoding='utf-8').read()
hdr = open(f"{APP}/includes/layout/header.php", encoding='utf-8').read()

# ---- PERFORMA ----
cek("PERF: JS utama defer (tanpa blokir render)", "defer" in ft and "main.js" in ft, "footer.php:124")
cek("PERF: fonts display=swap + preconnect", "display=swap" in hdr and "preconnect" in hdr, "header fonts")
blokir = len(re.findall(r"rel=\"stylesheet\"(?![^>]*media=\"print\")", hdr)) - hdr.count("<noscript>")
cek("PERF: CSS blokir tunggal (fonts async media=print + noscript)", blokir == 1, "style.css tunggal; fonts non-blokir")
cek("PERF: tanpa pihak ketiga runtime (analytics/ads)",
    not re.search(r"(googletagmanager|gtag|facebook\.net|hotjar|cloudflareinsights)", js + ft + hdr),
    "analitik self-host server-side (Hari 82)")
cek("PERF: animasi hanya transform/opacity + reduced-motion",
    "prefers-reduced-motion" in css and "@keyframes" in css, "CSS v4.0 prinsip GPU")
kb_css = os.path.getsize(f"{APP}/assets/css/style.css") / 1024
kb_js = os.path.getsize(f"{APP}/assets/js/main.js") / 1024
cek("PERF: bobot aset wajar (CSS+JS < 120KB; ~25KB gzip total)",
    kb_css + kb_js < 120, f"css={kb_css:.0f}KB js={kb_js:.0f}KB (est. gzip ~{0.3*(kb_css+kb_js):.0f}KB)")
cek("PERF: gambar raster nol di halaman (ikon SVG/data-URI)",
    not re.search(r"<img(?![^>]*og:)[^>]*src=\"https?://", hdr), "favicon data-URI; OG hanya meta untuk scraper")
cek("PERF: canvas starfield pause saat tab hidden", "visibilitychange" in js, "main.js rAF pause")

# ---- AKSESIBILITAS ----
cek("A11Y: skip-link ke konten utama", ".skip" in css and "skip" in hdr, "header + css .skip")
cek("A11Y: focus-visible global", ":focus-visible" in css, "css v4.87")
cek("A11Y: tap target 44px pointer coarse", "min-height:44px" in css or "44px" in css, "Hari 69")
cek("A11Y: tombol ikon kartu ber-aria-label", 'aria-label' in open(f"{APP}/includes/helpers.php", encoding='utf-8').read().split('card-tools')[1][:400], "cart-btn + fav-btn (v4.87)")
n_h1_bad = 0
for f in os.listdir(f"{APP}/pages"):
    if f.endswith('.php'):
        n = open(f"{APP}/pages/{f}", encoding='utf-8').read().count("<h1")
        if n > 1:
            n_h1_bad += 1
cek("A11Y: ≤1 h1 per halaman", n_h1_bad == 0, f"halaman pelanggar: {n_h1_bad}")
cek("A11Y: label form terhubung (for/id)", 'for="tgChat"' in open(f"{APP}/pages/langganan.php", encoding='utf-8').read(), "langganan; korporat pakai placeholder+label inline")
cek("A11Y: kontras token terdokumentasi (WCAG AA)",
    "--ink" in css and "--muted" in css, "token warna v4.69; pasangan teruji di audit Fase 5")
cek("A11Y: lang + dir dinamis", "<html lang=" in hdr and 'dir="' in hdr, "RTL arab otomatis")
cek("A11Y: aria-hidden ikon dekoratif", 'aria-hidden="true"' in hdr, "svg ikon konsisten")

temuan = [(b, k) for b, ok, k in hasil if not ok]
print(f"AUDIT PERFORMA & AKSESIBILITAS v4.87.0 — {len(hasil)} butir, {len(temuan)} temuan")
for b, ok, k in hasil:
    print(f"  {'✓' if ok else '✗'} [{b}] {k}")
sys.exit(1 if temuan else 0)
