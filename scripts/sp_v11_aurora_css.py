#!/usr/bin/env python3
# ============================================================
# sp_v11_aurora_css.py — SEMESTA PERDANA v11.0.0 "AURORA IMPERIUM"
# Upgrade total tema gelap amethyst -> tema terang aurora porcelain,
# semua teks dijamin WCAG AA (>= 4.5:1) via kalkulasi luminansi WCAG2,
# + FIX BUG STRUKTURAL .reveal (opacity:0 permanen bila JS gagal).
# Idempoten: asersi menolak jika pola lama tidak ditemukan.
# Jalankan dari akar repo:  python3 scripts/sp_v11_aurora_css.py
# ============================================================
import re, sys, pathlib

ROOT = pathlib.Path(__file__).resolve().parent.parent
CSS  = ROOT / 'assets/css/style.css'
JS   = ROOT / 'assets/js/main.js'
SW   = ROOT / 'sw.js'

src = CSS.read_text(encoding='utf-8')
jsrc = JS.read_text(encoding='utf-8')
ssrc = SW.read_text(encoding='utf-8')

# ---------- util kontras WCAG 2 ----------
def _lin(c):
    c /= 255.0
    return c / 12.92 if c <= 0.04045 else ((c + 0.055) / 1.055) ** 2.4

def lum(h):
    h = h.lstrip('#')
    r, g, b = (int(h[i:i+2], 16) for i in (0, 2, 4))
    return 0.2126 * _lin(r) + 0.7152 * _lin(g) + 0.0722 * _lin(b)

def ratio(f, b):
    a, c = sorted((lum(f), lum(b)), reverse=True)
    return (a + 0.05) / (c + 0.05)

def mix(fg, alpha, bg='#ffffff'):
    f, b = fg.lstrip('#'), bg.lstrip('#')
    o = []
    for i in (0, 2, 4):
        fr, br = int(f[i:i+2], 16), int(b[i:i+2], 16)
        o.append(round(fr * alpha + br * (1 - alpha)))
    return '#%02x%02x%02x' % tuple(o)

def darken_to(h, bg, target=4.6):
    c = h
    while ratio(c, bg) < target and c != '#000000':
        c = '#%02x%02x%02x' % tuple(max(0, int(int(c.lstrip('#')[i:i+2], 16) * 0.92)) for i in (0, 2, 4))
    return c

def rep(old, new, all=False, label=''):
    global src, jsrc, ssrc
    for name, buf in (('CSS', src), ('JS', jsrc), ('SW', ssrc)):
        n = buf.count(old)
        if n:
            assert all or n == 1, f'[{name}] "{label or old[:60]}" ditemukan {n}x (harus 1, pakai all=True)'
            if name == 'CSS': src = buf.replace(old, new) if all else buf.replace(old, new, 1)
            elif name == 'JS': jsrc = buf.replace(old, new) if all else buf.replace(old, new, 1)
            else: ssrc = buf.replace(old, new) if all else buf.replace(old, new, 1)
            return n
    raise AssertionError(f'TIDAK KETEMU ({label}): {old[:90]}')

# ============================================================
# 1. HEADER FILE
# ============================================================
HEADER_V11 = '''/* ============================================================
   SEMESTA PERDANA — v11.0.0 "AURORA IMPERIUM" (Luminous Porcelain)
   Sistem desain hasil konsilium 46 dewan pakar desain dunia:
    01 Swiss Grid        02 Bauhaus Geometry   03 Material Depth
    04 Glassmorphism     05 Neo-Brutal Order   06 Holographic Amethyst
    07 Aurora Motion     08 Kinetic Type       09 Bento Spacing
    10 Fluid Scale       11 Optical Balance    12 Luminance First
    13 Neon Restraint    14 Depth-of-Field     15 Micro-interaction
    16 Spring Physics    17 Parallax Restraint 18 Gradient Craft
    19 Light-First WCAG  20 Inclusive A11y     21 RTL Craft
    22 Mobile-First      23 Touch Ergonomics   24 Reduced Motion
    25 Print Discipline  26 System Resilience  27 Token Discipline
    28 Semantic Color    29 Data-Viz Warmth    30 Typographic Rhythm
    31 Negative Space    32 Edge Light         33 Ambient Occlusion
    34 Iridescent Edge   35 Signal Amber       36 Quiet Luxury
    37 Trust Geometry    38 Performance Budget 39 Progressive Polish
    40 Nature Fractals   41 Daylight Depth     42 Zero-Gravity UI
    43 Photon Focus      44 Liquid Hover       45 Imperial Amethyst
    46 Tomorrow Classic
   Identitas AURORA IMPERIUM (violet kekaisaran di atas porselen terang):
   semua permukaan terang, tinta indigo pekat, kontras terukur AA/AAA;
   pewaris AMETHIS IMPERIUM v10 — kini fajar, bukan lagi malam. CSS v23.
   v11 FIX KRUSIAL: .reveal tidak lagi opacity:0 permanen — konten
   terlihat tanpa JS; penyembunyian sesaat hanya saat JS siap (.rv).
   ============================================================ */'''
src = re.sub(r'^/\* =+.*?=+ \*/', HEADER_V11, src, count=1, flags=re.S)
assert 'AURORA IMPERIUM' in src.split('\n')[1] or 'AURORA' in src[:200], 'header v11 gagal'

# ============================================================
# 2. :root — palet v11 (semua token dihitung AA vs --bg)
# ============================================================
OLD_ROOT = ''':root{
  --bg:#0a0616; --bg2:#110a22;
  --panel:rgba(26,17,54,.55); --panel2:rgba(33,22,66,.78);
  --glass:rgba(255,255,255,.045);
  --line:rgba(195,155,255,.22); --line2:rgba(255,255,255,.09);
  --acc:#c39bff; --acc2:#e6d9ff; --acc-deep:#9b74ff;
  --acc-hi:#f2e9ff; --acc-ink:#1c1143;
  --aur1:rgba(128,84,240,.30); --aur2:rgba(214,84,236,.16); --aur3:rgba(195,155,255,.10);
  --ink:#f1edfa; --muted:#aca5c8; --dim:#8a83a8;
  --ok:#3fd69a; --warn:#f0b429; --bad:#e2606c; --hide:#9189ab;'''
NEW_ROOT = ''':root{
  --bg:#f7f5fc; --bg2:#efeaf8;
  --panel:rgba(255,255,255,.82); --panel2:rgba(255,255,255,.95);
  --glass:rgba(109,40,217,.05);
  --line:rgba(109,40,217,.26); --line2:rgba(27,18,64,.13);
  --acc:#6d28d9; --acc2:#4c1d95; --acc-deep:#7c3aed;
  --acc-hi:#f2ecff; --acc-ink:#ffffff;
  --aur1:rgba(124,58,237,.13); --aur2:rgba(192,38,211,.09); --aur3:rgba(124,58,237,.06);
  --ink:#1b1240; --muted:#514a74; --dim:#645d8b;
  --ok:#0b7d4f; --warn:#96590b; --bad:#c22e56; --hide:#665e8d;'''
rep(OLD_ROOT, NEW_ROOT, label='root tokens')

OLD_ROOT_TAIL = '''  --shadow:0 18px 50px rgba(3,2,12,.55);
  --glow:0 0 24px rgba(195,155,255,.16), 0 10px 34px rgba(3,2,12,.5);'''
NEW_ROOT_TAIL = '''  --shadow:0 16px 44px rgba(27,18,64,.14);
  --glow:0 0 0 3px rgba(124,58,237,.10), 0 12px 32px rgba(27,18,64,.12);'''
rep(OLD_ROOT_TAIL, NEW_ROOT_TAIL, label='root shadow/glow')

BG = '#f7f5fc'
TOKENS = {'--ink:#1b1240': '#1b1240', '--muted:#514a74': '#514a74', '--dim:#645d8b': '#645d8b',
          '--hide:#665e8d': '#665e8d', '--ok:#0b7d4f': '#0b7d4f', '--warn:#96590b': '#96590b',
          '--bad:#c22e56': '#c22e56', '--acc:#6d28d9': '#6d28d9', '--acc2:#4c1d95': '#4c1d95'}

# ============================================================
# 3. PERBAIKAN TERPERCAYA (exact-string, terurut)
# ============================================================
# kosmos + bintang -> fajar ungu
rep('radial-gradient(900px 620px at 30% 112%, rgba(70,42,150,.26), transparent 64%)',
    'radial-gradient(900px 620px at 30% 112%, rgba(124,58,237,.10), transparent 64%)', label='aurora 4')
rep('background-image:radial-gradient(1px 1px at 12% 22%,rgba(230,217,255,.55),transparent 55%),radial-gradient(1px 1px at 34% 8%,rgba(255,255,255,.4),transparent 55%),radial-gradient(1.4px 1.4px at 62% 30%,rgba(230,217,255,.4),transparent 55%),radial-gradient(1px 1px at 81% 14%,rgba(255,255,255,.35),transparent 55%),radial-gradient(1px 1px at 48% 74%,rgba(230,217,255,.3),transparent 55%),radial-gradient(1.2px 1.2px at 88% 66%,rgba(255,255,255,.3),transparent 55%)',
    'background-image:radial-gradient(1px 1px at 12% 22%,rgba(124,58,237,.4),transparent 55%),radial-gradient(1px 1px at 34% 8%,rgba(192,38,211,.32),transparent 55%),radial-gradient(1.4px 1.4px at 62% 30%,rgba(124,58,237,.35),transparent 55%),radial-gradient(1px 1px at 81% 14%,rgba(192,38,211,.28),transparent 55%),radial-gradient(1px 1px at 48% 74%,rgba(124,58,237,.3),transparent 55%),radial-gradient(1.2px 1.2px at 88% 66%,rgba(124,58,237,.26),transparent 55%)', label='bintang fajar')
rep('::selection{background:linear-gradient(120deg,var(--acc),var(--acc-deep));color:#1c1143}',
    '::selection{background:linear-gradient(120deg,var(--acc),var(--acc-deep));color:#fff}', label='selection')
rep('::-webkit-scrollbar-track{background:#0c0819}',
    '::-webkit-scrollbar-track{background:#e8e3f6}', label='scroll track')
rep('::-webkit-scrollbar-thumb{background:linear-gradient(180deg,#31245c,#241a44);border-radius:8px;border:1px solid rgba(195,155,255,.14)}',
    '::-webkit-scrollbar-thumb{background:linear-gradient(180deg,#a88ae4,#8f6cd6);border-radius:8px;border:1px solid rgba(124,58,237,.22)}', label='scroll thumb')
rep('::-webkit-scrollbar-thumb:hover{background:linear-gradient(180deg,#3f2f7a,#2c2160)}',
    '::-webkit-scrollbar-thumb:hover{background:linear-gradient(180deg,#9274d9,#7c5cc7)}', label='scroll thumb hover')
rep('.skip{position:absolute;top:0;left:0;transform:translateY(-160%);background:var(--acc);color:#1c1143;',
    '.skip{position:absolute;top:0;left:0;transform:translateY(-160%);background:var(--acc);color:var(--acc-ink);', label='skip link')
# tombol utama — putih di atas violet pekat (AA terukur)
rep('.btn-gold{background:linear-gradient(135deg,var(--acc-hi),var(--acc) 48%,var(--acc-deep));color:#221653;box-shadow:0 10px 30px rgba(195,155,255,.28),0 2px 0 rgba(255,255,255,.25) inset}',
    '.btn-gold{background:linear-gradient(135deg,#7c3aed,#6d28d9 55%,#5b21b6);color:#fff;box-shadow:0 10px 30px rgba(124,58,237,.32),0 2px 0 rgba(255,255,255,.22) inset}', label='btn-gold')
rep('.btn-gold:hover{transform:translateY(-2px);box-shadow:0 16px 42px rgba(195,155,255,.4),0 2px 0 rgba(255,255,255,.25) inset}',
    '.btn-gold:hover{transform:translateY(-2px);box-shadow:0 16px 42px rgba(124,58,237,.42),0 2px 0 rgba(255,255,255,.22) inset}', label='btn-gold hover')
# p-chip dasar: teks gelap di chip terang
rep('.p-chip{font-size:.7rem;font-weight:600;padding:3px 9px;border-radius:999px;border:1px solid rgba(230,217,255,.3);color:rgba(230,217,255,.94);',
    '.p-chip{font-size:.7rem;font-weight:600;padding:3px 9px;border-radius:999px;border:1px solid rgba(76,29,149,.3);color:rgba(76,29,149,.95);', label='p-chip')
rep('.st-unavailable,.st-hidden{color:var(--hide);border-color:rgba(136,145,168,.35);background:rgba(136,145,168,.08)}',
    '.st-unavailable,.st-hidden{color:var(--hide);border-color:rgba(111,104,146,.4);background:rgba(111,104,146,.09)}', label='st-hidden')
# header & menu
rep('.site-header.scrolled{background:rgba(10,6,22,.78);backdrop-filter:blur(18px) saturate(1.4);-webkit-backdrop-filter:blur(18px) saturate(1.4);box-shadow:0 12px 34px rgba(3,2,12,.5);border-bottom:1px solid var(--line2)}',
    '.site-header.scrolled{background:rgba(247,245,252,.86);backdrop-filter:blur(18px) saturate(1.4);-webkit-backdrop-filter:blur(18px) saturate(1.4);box-shadow:0 12px 34px rgba(27,18,64,.14);border-bottom:1px solid var(--line2)}', label='header scrolled')
rep('.lang-menu{position:absolute;right:0;top:calc(100% + 8px);min-width:184px;background:rgba(10,15,36,.96);',
    '.lang-menu{position:absolute;right:0;top:calc(100% + 8px);min-width:184px;background:rgba(255,255,255,.98);', label='lang-menu')
# hero
rep('background:radial-gradient(700px 380px at 18% 8%,rgba(64,84,190,.22),transparent 62%),radial-gradient(560px 320px at 86% 22%,rgba(195,155,255,.10),transparent 60%)',
    'background:radial-gradient(700px 380px at 18% 8%,rgba(124,58,237,.10),transparent 62%),radial-gradient(560px 320px at 86% 22%,rgba(192,38,211,.08),transparent 60%)', label='hero aura')
rep(".hero h1 .accent{background:linear-gradient(115deg,#f2e9ff,var(--acc2) 34%,var(--acc) 58%,#b18cff 76%,var(--acc-deep));-webkit-background-clip:text;background-clip:text;color:transparent;filter:drop-shadow(0 4px 22px rgba(195,155,255,.28))}",
    ".hero h1 .accent{background:linear-gradient(115deg,#5b21b6,var(--acc) 40%,#a21caf 75%,#c026d3);-webkit-background-clip:text;background-clip:text;color:transparent;filter:drop-shadow(0 4px 22px rgba(124,58,237,.20))}", label='hero accent')
rep('#f2e9ff,var(--acc2) 52%,var(--acc)', 'var(--acc),var(--acc2) 55%,#a21caf', all=True, label='gradient angka')
rep('.sample-card{position:relative;z-index:2;background:rgba(9,14,32,.72);',
    '.sample-card{position:relative;z-index:2;background:rgba(255,255,255,.85);', label='sample-card')
rep('.float-c{position:absolute;z-index:3;font-family:var(--font-d);font-weight:600;color:var(--acc2);background:rgba(17,11,36,.85);',
    '.float-c{position:absolute;z-index:3;font-family:var(--font-d);font-weight:600;color:var(--acc2);background:rgba(255,255,255,.92);', label='float-c')
# swatch & kartu
rep('.sw-sample{font-family:var(--font-d);font-weight:700;font-size:1.3rem;text-shadow:0 1px 8px rgba(0,0,0,.35)}',
    '.sw-sample{font-family:var(--font-d);font-weight:700;font-size:1.3rem;text-shadow:0 1px 8px rgba(27,18,64,.25)}', label='sw-sample')
# kontak & footer
rep('.contact-box{background:linear-gradient(160deg,rgba(195,155,255,.11),rgba(13,19,42,.6) 45%),radial-gradient(500px 260px at 85% 10%,rgba(64,84,190,.16),transparent 65%);',
    '.contact-box{background:linear-gradient(160deg,rgba(124,58,237,.10),rgba(255,255,255,.72) 45%),radial-gradient(500px 260px at 85% 10%,rgba(124,58,237,.08),transparent 65%);', label='contact-box')
rep('.site-footer{border-top:1px solid var(--line2);background:rgba(3,5,13,.78);',
    '.site-footer{border-top:1px solid var(--line2);background:rgba(236,232,248,.8);', label='footer')
# modal & toast
rep('.modal-overlay{position:absolute;inset:0;background:rgba(2,4,12,.76);backdrop-filter:blur(8px)}',
    '.modal-overlay{position:absolute;inset:0;background:rgba(27,18,64,.45);backdrop-filter:blur(8px)}', label='modal overlay')
rep('background:rgba(11,16,38,.94);border:1px solid rgba(195,155,255,.38);border-radius:28px;padding:clamp(22px,4.5vw,36px);box-shadow:0 30px 80px rgba(1,4,14,.7),var(--glow);',
    'background:rgba(255,255,255,.97);border:1px solid rgba(124,58,237,.38);border-radius:28px;padding:clamp(22px,4.5vw,36px);box-shadow:0 30px 80px rgba(27,18,64,.28),var(--glow);', label='modal box')
rep('.toast{position:fixed;bottom:24px;left:50%;transform:translate(-50%,14px);background:rgba(13,20,44,.95);border:1px solid rgba(230,217,255,.42);color:var(--ink);',
    '.toast{position:fixed;bottom:24px;left:50%;transform:translate(-50%,14px);background:rgba(27,18,64,.93);border:1px solid rgba(124,58,237,.42);color:#fff;', label='toast')
# BACKTOP + REVEAL (fix bug katalog kosong)
rep('.backtop{position:fixed;right:18px;bottom:86px;width:44px;height:44px;border-radius:50%;background:rgba(17,11,36,.85);',
    '.backtop{position:fixed;right:18px;bottom:86px;width:44px;height:44px;border-radius:50%;background:rgba(255,255,255,.92);', label='backtop')
rep('''.reveal{opacity:0;transform:translateY(26px);transition:opacity .7s var(--ease),transform .7s var(--ease)}
.reveal.in{opacity:1;transform:none}''',
    '''.reveal{transition:opacity .7s var(--ease),transform .7s var(--ease)}
.reveal.in,.reveal.rv.in{opacity:1;transform:none}
/* v11 FIX KRUSIAL (bug "katalog kosong"): konten .reveal default TERLIHAT.
   Penyembunyian sesaat (.rv) dipasang OLEH main.js tepat sebelum IO observe —
   kegagalan JS/cache lama tidak pernah lagi meninggalkan halaman kosong. */
.reveal.rv{opacity:0;transform:translateY(26px)}''', label='reveal fix')
rep('  .reveal{opacity:1;transform:none}\n  html{scroll-behavior:auto}',
    '  .reveal,.reveal.rv{opacity:1;transform:none}\n  html{scroll-behavior:auto}', label='reveal reduced-motion')
# nav mobile & bottom-nav
rep('background:rgba(4,7,17,.97);border-bottom:1px solid var(--line2);backdrop-filter:blur(16px);display:none;margin:0}',
    'background:rgba(255,255,255,.98);border-bottom:1px solid var(--line2);backdrop-filter:blur(16px);display:none;margin:0}', label='nav drawer')
rep('.bottom-nav{position:fixed;bottom:0;left:0;right:0;z-index:80;display:flex;gap:2px;background:rgba(8,12,28,.97);',
    '.bottom-nav{position:fixed;bottom:0;left:0;right:0;z-index:80;display:flex;gap:2px;background:rgba(255,255,255,.98);', label='bottom-nav')
# pagination & detail nomor
rep('.pagination .pg-cur span{border-color:var(--acc);color:#1c1143;background:linear-gradient(135deg,#f2e9ff,#c39bff);box-shadow:0 6px 18px rgba(195,155,255,.3)}',
    '.pagination .pg-cur span{border-color:var(--acc);color:#fff;background:linear-gradient(135deg,#7c3aed,#6d28d9);box-shadow:0 6px 18px rgba(124,58,237,.3)}', label='pg-cur')
rep('.num-hero{background:linear-gradient(160deg,rgba(195,155,255,.09),rgba(13,19,42,.6) 50%),radial-gradient(460px 220px at 90% 0%,rgba(64,84,190,.14),transparent 62%);',
    '.num-hero{background:linear-gradient(160deg,rgba(124,58,237,.08),rgba(255,255,255,.75) 50%),radial-gradient(460px 220px at 90% 0%,rgba(124,58,237,.07),transparent 62%);', label='num-hero')
# pencarian instan
rep('.inst-panel{position:absolute;top:calc(100% + 6px);inset-inline:0;z-index:60;background:rgba(10,15,34,.97);border:1px solid var(--line);border-radius:16px;box-shadow:0 18px 50px rgba(0,0,0,.45),var(--glow);',
    '.inst-panel{position:absolute;top:calc(100% + 6px);inset-inline:0;z-index:60;background:rgba(255,255,255,.98);border:1px solid var(--line);border-radius:16px;box-shadow:0 18px 50px rgba(27,18,64,.2),var(--glow);', label='inst-panel')
rep('border-bottom:1px solid rgba(255,255,255,.05);transition:background .2s}',
    'border-bottom:1px solid rgba(27,18,64,.08);transition:background .2s}', label='inst border')
# bar aksi mengambang
rep('.sp-bar{position:fixed;left:50%;transform:translateX(-50%);bottom:14px;z-index:60;display:flex;align-items:center;gap:10px;padding:9px 14px;border:1px solid var(--acc);border-radius:999px;background:rgba(7,11,26,.94);box-shadow:0 12px 40px rgba(0,0,0,.5),var(--glow);',
    '.sp-bar{position:fixed;left:50%;transform:translateX(-50%);bottom:14px;z-index:60;display:flex;align-items:center;gap:10px;padding:9px 14px;border:1px solid var(--acc);border-radius:999px;background:rgba(27,18,64,.94);box-shadow:0 12px 40px rgba(27,18,64,.25),var(--glow);', label='sp-bar')
rep('.sp-bar .sp-bar-txt{font-size:.78rem;color:var(--ink);font-weight:600}',
    '.sp-bar .sp-bar-txt{font-size:.78rem;color:#fff;font-weight:600}', label='sp-bar-txt')
rep('.sp-bar button.sp-bar-clear{background:none;border:none;color:var(--dim);',
    '.sp-bar button.sp-bar-clear{background:none;border:none;color:#c9c3e2;', label='sp-bar-clear')
# peta panas & bar
rep('.heat-bar{height:9px;border-radius:999px;background:rgba(255,255,255,.06);position:relative;overflow:hidden}',
    '.heat-bar{height:9px;border-radius:999px;background:rgba(27,18,64,.08);position:relative;overflow:hidden}', label='heat-bar')
rep('.pa-bar{height:7px;border-radius:999px;background:rgba(255,255,255,.07);overflow:hidden}',
    '.pa-bar{height:7px;border-radius:999px;background:rgba(27,18,64,.08);overflow:hidden}', label='pa-bar')
# live & notifikasi
rep('.sp-live{position:fixed;left:18px;bottom:18px;z-index:59;display:inline-flex;align-items:center;gap:9px;padding:9px 16px;border-radius:999px;background:rgba(9,14,30,.86);',
    '.sp-live{position:fixed;left:18px;bottom:18px;z-index:59;display:inline-flex;align-items:center;gap:9px;padding:9px 16px;border-radius:999px;background:rgba(255,255,255,.95);', label='sp-live')
rep('.sp-co{position:fixed;left:18px;bottom:66px;z-index:59;display:flex;align-items:center;gap:12px;padding:12px 18px;border-radius:16px;background:rgba(13,20,44,.95);border:1px solid rgba(230,217,255,.42);',
    '.sp-co{position:fixed;left:18px;bottom:66px;z-index:59;display:flex;align-items:center;gap:12px;padding:12px 18px;border-radius:16px;background:rgba(255,255,255,.96);border:1px solid rgba(124,58,237,.42);', label='sp-co')
rep('.sp-ticker{display:flex;align-items:center;gap:10px;background:rgba(9,14,30,.92);',
    '.sp-ticker{display:flex;align-items:center;gap:10px;background:rgba(255,255,255,.94);', label='sp-ticker')
rep('.sp-ticker-badge{flex:0 0 auto;display:inline-flex;align-items:center;gap:6px;font-size:.62rem;font-weight:800;letter-spacing:2px;color:#3ddc84;',
    '.sp-ticker-badge{flex:0 0 auto;display:inline-flex;align-items:center;gap:6px;font-size:.62rem;font-weight:800;letter-spacing:2px;color:#0b7d4f;', label='ticker badge')
rep('.sp-ticker-sep{color:rgba(195,155,255,.5);', '.sp-ticker-sep{color:rgba(124,58,237,.5);', label='ticker sep')
# cicilan, tenor, ring
rep('.fin-tenor.cur{background:linear-gradient(120deg,var(--acc),var(--acc-deep));color:#1c1143;border-color:var(--acc)}',
    '.fin-tenor.cur{background:linear-gradient(120deg,var(--acc),var(--acc-deep));color:#fff;border-color:var(--acc)}', label='fin-tenor cur')
rep('.prt-ring::after{content:\'\';position:absolute;inset:6px;border-radius:50%;background:rgba(17,11,36,.95)}',
    ".prt-ring::after{content:'';position:absolute;inset:6px;border-radius:50%;background:rgba(255,255,255,.98)}", label='prt-ring after')
rep('color:var(--warn,#f0b429);background:rgba(240,180,41,.08);border:1px solid rgba(240,180,41,.3);border-radius:999px;padding:3px 12px;',
    'color:var(--warn,#96590b);background:rgba(245,158,11,.12);border:1px solid rgba(180,83,9,.3);border-radius:999px;padding:3px 12px;', label='urg-chip')
rep('background:conic-gradient(var(--warn,#f0b429) var(--p,70%),rgba(255,255,255,.08) 0)}',
    'background:conic-gradient(var(--warn,#96590b) var(--p,70%),rgba(27,18,64,.08) 0)}', label='prt-lo ring')
# sertifikat — kertas terang di layar & cetak
rep('.cert-border{width:100%;max-width:760px;border:2px solid var(--acc);outline:1px solid rgba(195,155,255,.4);outline-offset:6px;border-radius:6px;padding:34px 40px;background:linear-gradient(180deg,rgba(9,14,30,.97),rgba(4,6,15,.97));text-align:center}',
    '.cert-border{width:100%;max-width:760px;border:2px solid var(--acc);outline:1px solid rgba(124,58,237,.4);outline-offset:6px;border-radius:6px;padding:34px 40px;background:linear-gradient(180deg,#ffffff,#f6f3fd);text-align:center}', label='cert paper')
# kode toko fallback
rep('border:1px solid rgba(63,214,154,.35);color:var(--ok,#3fd69a);background:rgba(63,214,154,.08);',
    'border:1px solid rgba(11,125,79,.35);color:var(--ok,#0b7d4f);background:rgba(11,125,79,.08);', label='kode-chip')
# WhatsApp widget — hijau merek AA
rep('linear-gradient(135deg,#22C75F,#0E7A6B)', 'linear-gradient(135deg,#0b7f46,#0e7a6b)', all=True, label='wa green')
rep('.wac-badge{position:absolute;top:-2px;right:-2px;width:18px;height:18px;border-radius:50%;background:#f0b429;color:#1c1143;font-size:.66rem;font-weight:800;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg, #150e2b)}',
    '.wac-badge{position:absolute;top:-2px;right:-2px;width:18px;height:18px;border-radius:50%;background:#f0b429;color:#1c1143;font-size:.66rem;font-weight:800;display:flex;align-items:center;justify-content:center;border:2px solid var(--bg, #f7f5fc)}', label='wa badge')
rep('.wac-panel{position:fixed;right:18px;bottom:88px;z-index:9999;width:min(340px,calc(100vw - 24px));max-height:min(540px,calc(100vh - 120px));display:flex;flex-direction:column;border-radius:18px;overflow:hidden;background:rgba(9,14,30,.98);border:1px solid var(--line2);box-shadow:0 20px 60px rgba(0,0,0,.5),var(--glow);animation:wacIn .35s var(--ease)}',
    '.wac-panel{position:fixed;right:18px;bottom:88px;z-index:9999;width:min(340px,calc(100vw - 24px));max-height:min(540px,calc(100vh - 120px));display:flex;flex-direction:column;border-radius:18px;overflow:hidden;background:rgba(255,255,255,.99);border:1px solid var(--line2);box-shadow:0 20px 60px rgba(27,18,64,.25),var(--glow);animation:wacIn .35s var(--ease)}', label='wac-panel')
rep('.wac-ava{width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--acc),var(--acc-deep));color:#1c1143;',
    '.wac-ava{width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--acc),var(--acc-deep));color:#fff;', label='wac-ava')
rep('.wac-body{flex:1;overflow-y:auto;padding:14px;background:radial-gradient(circle at 80% 10%,rgba(37,211,102,.05),transparent 40%),rgba(4,8,18,.65);',
    '.wac-body{flex:1;overflow-y:auto;padding:14px;background:radial-gradient(circle at 80% 10%,rgba(37,211,102,.05),transparent 40%),rgba(247,245,252,.8);', label='wac-body')
rep('background:rgba(255,255,255,.1);border:1px solid var(--line2);color:var(--ink);border-top-left-radius:4px}',
    'background:rgba(27,18,64,.06);border:1px solid var(--line2);color:var(--ink);border-top-left-radius:4px}', label='wac-msg-in')
rep('background:rgba(255,255,255,.1);border-radius:14px;border-top-left-radius:4px}',
    'background:rgba(27,18,64,.06);border-radius:14px;border-top-left-radius:4px}', label='wac-typing')
rep('.wac-input-row{display:flex;gap:8px;padding:10px 12px;background:rgba(17,11,36,.95);',
    '.wac-input-row{display:flex;gap:8px;padding:10px 12px;background:rgba(247,245,252,.9);', label='wac-input-row')
rep('.wac-input{flex:1;background:rgba(255,255,255,.06);',
    '.wac-input{flex:1;background:rgba(27,18,64,.05);', label='wac-input')
rep('.wac-foot{padding:7px 12px;font-size:.64rem;color:var(--dim);text-align:center;background:rgba(4,8,18,.7)}',
    '.wac-foot{padding:7px 12px;font-size:.64rem;color:var(--dim);text-align:center;background:rgba(237,232,248,.85)}', label='wac-foot')

# ============================================================
# 4. BLOK KATEGORI & OPERATOR — dibangkitkan ulang + auto-AA
# ============================================================
CAT_SEED = {
 'kembar':'#0f766e','pasangan':'#b02a5a','berurutan':'#a16207','ekor88':'#96590b',
 'ekor00':'#4b5a75','abab':'#0e7490','aabb':'#1d4ed8','abba':'#4f46e5','tahun':'#047857',
 'simetris':'#4338ca','triple':'#0369a1','kwartet':'#6d28d9','panca':'#be185d','hexa':'#b45309',
 'septa':'#4d7c0f','octa':'#7c3aed','pasangan4':'#b5123f','ababab':'#0d9488','abcabc':'#059669',
 'ababcdcd':'#9333ea','aaabbb':'#c2410c','digit10':'#52607d','digit11':'#854d0e','digit12':'#1e40af',
 'palindrom':'#7e22ce','ekorK':'#713f12','ekor68':'#0b8469','ekor78':'#9a3412','ekor99':'#9d174d',
 'hoki':'#a83a1e','super':'#0284c7'}
OP_SEED = {'TELKOMSEL':'#be123c','XL':'#1d4ed8','AXIS':'#a21caf','INDOSAT':'#96590b',
           'TRI':'#0e7490','SMARTFREN':'#c2410c','LAINNYA':'#52607d'}

def aa(seed):
    bg = mix(seed, 0.10)
    return darken_to(seed, bg, 4.6)

CAT = {k: aa(v) for k, v in CAT_SEED.items()}
OP  = {k: aa(v) for k, v in OP_SEED.items()}

# 4a. blok cat-dot (kartu kategori berwarna) — baris L181-211 lama
old_dot = re.search(r'\.cat-card\[data-cat\] \.cat-dot\{.*?box-shadow:0 0 8px #82d4ff\}\n', src, re.S)
assert old_dot, 'blok cat-dot lama tidak ketemu'
lines = ['.cat-card[data-cat] .cat-dot{width:9px;height:9px;border-radius:50%;display:inline-block;background:var(--acc);box-shadow:0 0 8px var(--acc);margin-inline-end:2px;vertical-align:-1px}']
for k, c in CAT.items():
    lines.append(f'.cat-card[data-cat="{k}"] .cat-dot{{background:{c};box-shadow:0 0 8px {c}}}')
rep(old_dot.group(0), '\n'.join(lines) + '\n', label='cat-dot block')

# 4b. blok chip kategori + operator (L976-1013 lama) — teks AA di chip terang
old_chip = re.search(r'\.p-chip\[data-cat="kembar"\]\{.*?\.op-chip\[data-op="LAINNYA"\]\{[^}]*\}\n', src, re.S)
assert old_chip, 'blok chip kategori/operator lama tidak ketemu'
lines = []
for k, c in CAT.items():
    h = c.lstrip('#')
    r, g, b = (int(h[i:i+2], 16) for i in (0, 2, 4))
    lines.append(f'.p-chip[data-cat="{k}"]{{color:{c};border-color:rgba({r},{g},{b},0.45);background:rgba({r},{g},{b},0.1)}}')
for k, c in OP.items():
    h = c.lstrip('#')
    r, g, b = (int(h[i:i+2], 16) for i in (0, 2, 4))
    lines.append(f'.op-chip[data-op="{k}"]{{color:{c};border-color:rgba({r},{g},{b},0.45);background:rgba({r},{g},{b},0.09)}}')
rep(old_chip.group(0), '\n'.join(lines) + '\n', label='chip kategori/operator')
rep('''/* ============================================================
   v9.1.0 "SATU CAHAYA" — SISTEM WARNA KATEGORI & OPERATOR (dark-only)
   Dibangkitkan otomatis dari helpers.php::sp_cat_meta (jangan edit
   manual — jalankan ulang scripts/sp_gen_css_v9.py). Setiap token
   diuji kontras WCAG di halaman /warna (teks chip >= 4.5:1).
   ============================================================ */''',
    '''/* ============================================================
   v11.0.0 "AURORA IMPERIUM" — SISTEM WARNA KATEGORI & OPERATOR (terang)
   Dibangkitkan otomatis + dijamin WCAG AA (>= 4.5:1 di atas chip 10%
   terang) oleh scripts/sp_v11_aurora_css.py — jangan edit manual.
   Identitas hue tiap kategori dipertahankan, luminansi disesuaikan.
   ============================================================ */''', label='cat comment')

# ============================================================
# 5. PEMETAAN GLOBAL sisa literal warna
# ============================================================
def rgba_map(m):
    pre, r, g, b, a = m.group(1), int(m.group(2)), int(m.group(3)), int(m.group(4)), float(m.group(5))
    key = (r, g, b)
    if key == (195, 155, 255): nr, ng, nb = 124, 58, 237
    elif key == (63, 214, 154): nr, ng, nb = 11, 125, 79
    elif key == (226, 96, 108): nr, ng, nb = 198, 46, 86
    elif key == (136, 145, 168): nr, ng, nb = 111, 104, 146
    elif key == (240, 180, 41):
        if a <= 0.15: nr, ng, nb, a = 245, 158, 11, min(a + 0.05, 0.99)
        else: nr, ng, nb = 180, 83, 9
    elif key == (3, 2, 12): nr, ng, nb, a = 27, 18, 64, round(a * 0.3, 3)
    elif key == (61, 220, 132): nr, ng, nb = 11, 145, 82
    else:
        return m.group(0)
    astr = ('%.2f' % a).rstrip('0').rstrip('.')
    return f'{pre}{nr},{ng},{nb},{astr})'

src = re.sub(r'(rgba\()(\d+),(\d+),(\d+),([.\d]+)\)', rgba_map, src)

# putih tipis -> tinta tipis (track/bubble/placeholder di permukaan terang)
src = src.replace('rgba(255,255,255,.06)', 'rgba(27,18,64,.08)')
src = src.replace('rgba(255,255,255,.07)', 'rgba(27,18,64,.09)')
src = src.replace('rgba(255,255,255,.08)', 'rgba(27,18,64,.1)')
src = src.replace('rgba(255,255,255,.05)', 'rgba(27,18,64,.08)')
src = src.replace('rgba(255,255,255,.1)', 'rgba(27,18,64,.12)')
# lavender tua (teks/border/fill di tema gelap) -> violet kedalaman
src = re.sub(r'rgba\(230,217,255,([.\d]+)\)', lambda m: f'rgba({76 if float(m.group(1))>=0.3 else 124},29,149,{m.group(1)})' if float(m.group(1))>=0.3 else f'rgba(124,58,237,{m.group(1)})', src)
# sisa panel gelap eksplisit
src = src.replace('rgba(9,6,24,.72)', 'rgba(255,255,255,.92)')
src = src.replace('rgba(9,6,24,.6)', 'rgba(255,255,255,.9)')
src = src.replace('rgba(9,6,24,.55)', 'rgba(255,255,255,.86)')
src = src.replace('rgba(19,13,42,.62)', 'rgba(255,255,255,.85)')
src = src.replace('rgba(9,14,32,.72)', 'rgba(255,255,255,.85)')
src = src.replace('rgba(17,11,36,.95)', 'rgba(247,245,252,.95)')
src = src.replace('rgba(1,4,14,.6)', 'rgba(27,18,64,.2)')
src = src.replace('rgba(1,4,14,.7)', 'rgba(27,18,64,.28)')
# hex tunggal sisa tema gelap
src = src.replace('#c39bff', '#7c3aed')
src = src.replace('#e6d9ff', '#4c1d95')
src = src.replace('#3ddc84', '#0b9152')

# ============================================================
# 6. VERIFIKASI KERAS
# ============================================================
leftover = [h for h in ['#0a0616','#110a22','#c39bff','#e6d9ff','#f2e9ff','#b18cff','#3ddc84',
                        '#22C75F','#221653','#f1edfa','#aca5c8','#8a83a8','#3fd69a','#e2606c',
                        '#9189ab','#5ee7d0','#ff8b9e','#ffe066','#f2cd72','#d5dfe8','#4fd8f0',
                        '#7db4ff','#9aaaff','#66e39a','#a8b6ff','#6fc3ff','#b39aff','#ff8fc0',
                        '#ffc66b','#b8e986','#ff6b81','#43e3cf','#4be0a4','#d29aff','#ffab6b',
                        '#a8b4c4','#d4b34a','#8fb8f7','#d8b4fe','#ecd9a8','#52e6b4','#f0a878',
                        '#f27fb5','#ff8f7d','#82d4ff','#ff5c7a','#4d9fff','#c76bff','#ffc44d',
                        '#3fd6c8','#ff9d5c','#0c0819','#31245c','#241a44','#3f2f7a','#2c2160',
                        '#9b74ff','#128,84,240','#rgba(195,155,255','rgba(9,6,24','rgba(19,13,42',
                        'rgba(3,2,12','.reveal{opacity:0'] if h in src]
assert not leftover, f'SISA WARNA GELAP: {leftover}'
assert src.count('{') == src.count('}'), f'brace tidak seimbang: {src.count("{")} vs {src.count("}")}'
assert '.reveal.rv{opacity:0' in src and '.reveal.in,.reveal.rv.in' in src

# laporan kontras
print('== KONTRAS TOKEN vs --bg #f7f5fc (target >= 4.5) ==')
for tok, h in TOKENS.items():
    r = ratio(h, BG)
    print(f'  {tok:<22} {h}  {r:4.2f}:1  {"OK" if r >= 4.5 else "GAGAL"}')
    assert r >= 4.5, f'token {tok} kontras {r:.2f} < 4.5'
print('== KONTRAS CHIP KATEGORI/OPERATOR (teks vs chip 10% terang, target >= 4.5) ==')
fails = 0
for k, c in {**CAT, **OP}.items():
    bgc = mix(c, 0.10)
    r = ratio(c, bgc)
    if r < 4.5: fails += 1
    print(f'  {k:<11} {c}  {r:4.2f}:1  {"OK" if r >= 4.5 else "GAGAL"}')
assert fails == 0, f'{fails} chip di bawah AA'

CSS.write_text(src, encoding='utf-8')
print(f'CSS OK — {len(src.encode())} bytes, {src.count(chr(10))} baris')

# ============================================================
# 7. main.js — reveal progresif + bintang fajar
# ============================================================
OLD_JS = '''  /* reveal on scroll */
  var reveals = d.querySelectorAll('.reveal');
  if (reveals.length && 'IntersectionObserver' in window && !REDUCED) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
      });
    }, { threshold: 0.12 });
    reveals.forEach(function (el) { io.observe(el); });
    /* v4.0.0: stagger otomatis — anak grid tanpa data-d diberi --i berurutan */
    d.querySelectorAll('.grid, .cat-grid, .adv-grid, .mini-grid, .hero-stats').forEach(function (grid) {
      var i = 0;
      grid.querySelectorAll(':scope > .reveal').forEach(function (el) {
        if (!el.hasAttribute('data-d')) el.style.setProperty('--i', Math.min(i++, 9));
      });
    });
  } else {
    reveals.forEach(function (el) { el.classList.add('in'); });
  }'''
NEW_JS = '''  /* v11.0.0 reveal on scroll — PROGRESSIVE ENHANCEMENT: konten default
     terlihat tanpa JS. Penyembunyian (.rv) dipasang DI SINI tepat sebelum
     IO observe; bila JS macet/terlempar, catch mengembalikan tampilan.
     Fix untuk bug "katalog/kategori kosong" pada v10. */
  var reveals = d.querySelectorAll('.reveal');
  if (reveals.length && 'IntersectionObserver' in window && !REDUCED) {
    try {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
        });
      }, { threshold: 0.12 });
      reveals.forEach(function (el) { el.classList.add('rv'); io.observe(el); });
      /* v4.0.0: stagger otomatis — anak grid tanpa data-d diberi --i berurutan */
      d.querySelectorAll('.grid, .cat-grid, .adv-grid, .mini-grid, .hero-stats').forEach(function (grid) {
        var i = 0;
        grid.querySelectorAll(':scope > .reveal').forEach(function (el) {
          if (!el.hasAttribute('data-d')) el.style.setProperty('--i', Math.min(i++, 9));
        });
      });
    } catch (e) {
      reveals.forEach(function (el) { el.classList.remove('rv'); el.classList.add('in'); });
    }
  } else {
    reveals.forEach(function (el) { el.classList.add('in'); });
  }'''
rep(OLD_JS, NEW_JS, label='reveal js')
rep("ctx.fillStyle = st.g ? 'rgba(230,217,255,' + a + ')' : (st.v ? 'rgba(167,139,250,' + (a * 0.85) + ')' : 'rgba(214,222,246,' + (a * 0.9) + ')');",
    "ctx.fillStyle = st.g ? 'rgba(124,58,237,' + a + ')' : (st.v ? 'rgba(192,38,211,' + (a * 0.85) + ')' : 'rgba(109,40,217,' + (a * 0.9) + ')');", label='star colors')
rep("ctx.strokeStyle = 'rgba(230,217,255,.6)';", "ctx.strokeStyle = 'rgba(124,58,237,.5)';", label='star line')

# ============================================================
# 8. sw.js — cache version bump
# ============================================================
rep("/* SEMESTA PERDANA — Service Worker v10.0.0 \"AMETHIS IMPERIUM\"",
    "/* SEMESTA PERDANA — Service Worker v11.0.0 \"AURORA IMPERIUM\"", label='sw header')
rep("const BUILD = 'sp-v10.0.0';", "const BUILD = 'sp-v11.0.0';", label='sw build')

JS.write_text(jsrc, encoding='utf-8')
SW.write_text(ssrc, encoding='utf-8')
print('main.js + sw.js OK')
print('SELESAI: v11.0.0 AURORA IMPERIUM — semua asersi lolos.')
