#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
SEMESTA PERDANA — v16.0.0 "IMPERIUM" — AUDIT KONTRAS KIT CMS
scripts/sp_kontras_v16.py — python3 scripts/sp_kontras_v16.py

Menghitung rasio kontras WCAG 2.1 pasangan warna yang benar-benar dipakai
kit UI CMS (assets/css/sp-ui.css) — token terang (:where(html)) dan token
gelap (.sp-dark) — plus pasangan warna tulisan di halaman kartu pegawai
(pages/nametag.php). "Hukum kontras absolut" proyek: teks biasa >= 4.5:1
(WCAG AA), teks besar >= 3:1. Setiap temuan di bawah ambang = FAIL (exit 1).

Sumber nilai dibaca LANGSUNG dari CSS (bukan salinan manual), jadi audit ikut
berubah bila pemilik menyetel ulang token.
"""
import re
import sys
import os
import json

REPO = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
STYLE = os.path.join(REPO, 'assets', 'css', 'style.css')
SPUI = os.path.join(REPO, 'assets', 'css', 'sp-ui.css')
NAMETAG = os.path.join(REPO, 'pages', 'nametag.php')

AA_TEXT = 4.5      # teks biasa
AA_LARGE = 3.0     # teks besar (>= 24px / 18.66px bold)


def read(path):
    with open(path, encoding='utf-8') as fh:
        return fh.read()


def strip_comments(css):
    return re.sub(r'/\*.*?\*/', '', css, flags=re.S)


def parse_vars(block):
    """--nama: nilai; → dict (nilai mentah)."""
    out = {}
    for m in re.finditer(r'(--[a-zA-Z0-9-]+)\s*:\s*([^;{}]+)', block):
        out[m.group(1)] = m.group(2).strip()
    return out


def block_of(css, selector_regex):
    """blok deklarasi untuk pemilih yang cocok (kurung dihitung, satu blok pertama)."""
    m = re.search(selector_regex + r'\s*\{', css)
    if not m:
        return ''
    i = m.end()
    depth = 1
    j = i
    while j < len(css) and depth:
        if css[j] == '{':
            depth += 1
        elif css[j] == '}':
            depth -= 1
        j += 1
    return css[i:j - 1]


def parse_color(v):
    """'#abc' / '#aabbcc' / '#aabbccdd' / rgb() / rgba() → (r,g,b,a) atau None."""
    v = v.strip()
    m = re.fullmatch(r'#([0-9a-fA-F]{3,8})', v)
    if m:
        h = m.group(1)
        if len(h) in (3, 4):
            h = ''.join(c * 2 for c in h)
        if len(h) == 6:
            return tuple(int(h[i:i + 2], 16) for i in (0, 2, 4)) + (1.0,)
        if len(h) == 8:
            return tuple(int(h[i:i + 2], 16) for i in (0, 2, 4)) + (int(h[6:8], 16) / 255.0,)
        return None
    m = re.fullmatch(r'rgba?\(\s*([\d.]+)\s*,\s*([\d.]+)\s*,\s*([\d.]+)\s*(?:,\s*([\d.]+)\s*)?\)', v)
    if m:
        a = float(m.group(4)) if m.group(4) not in (None, '') else 1.0
        return (float(m.group(1)), float(m.group(2)), float(m.group(3)), a)
    return None


def resolve(expr, tokens, depth=0):
    """Selesaikan var(--x[,fallback]) berulang ke warna nyata (r,g,b,a)."""
    if depth > 8 or expr is None:
        return None
    expr = expr.strip()
    m = re.fullmatch(r'var\(\s*(--[a-zA-Z0-9-]+)\s*(?:,\s*(.+?)\s*)?\)', expr)
    if m:
        if m.group(1) in tokens:
            return resolve(tokens[m.group(1)], tokens, depth + 1)
        return resolve(m.group(2), tokens, depth + 1) if m.group(2) else None
    return parse_color(expr)


def lum(rgb):
    def ch(c):
        c = c / 255.0
        return c / 12.92 if c <= 0.03928 else ((c + 0.055) / 1.055) ** 2.4
    r, g, b = rgb[:3]
    return 0.2126 * ch(r) + 0.7152 * ch(g) + 0.0722 * ch(b)


def contrast(fg, bg):
    """rasio kontras; fg alpha dicampur di atas bg."""
    f, b = parse_color(fg), parse_color(bg)
    if not f or not b:
        return None
    a = f[3]
    fr = tuple(f[i] * a + b[i] * (1 - a) for i in range(3))   # komposit
    l1, l2 = lum(fr), lum(b)
    hi, lo = max(l1, l2), min(l1, l2)
    return (hi + 0.05) / (lo + 0.05)


def fmt_ratio(r):
    return '—' if r is None else f'{r:5.2f}:1'


def main():
    style = strip_comments(read(STYLE))
    sp = strip_comments(read(SPUI))
    root = parse_vars(block_of(style, r':root'))          # token terang situs
    light = dict(root)
    light.update(parse_vars(block_of(sp, r':where\(html\)(?!\.sp-dark)')))   # token kit terang
    dark = dict(light)
    for m in re.finditer(r'([^{}]*sp-dark[^{}]*)\{([^{}]*)\}', sp):   # SEMUA blok mode gelap menimpa
        dark.update(parse_vars(m.group(2)))
    for m in re.finditer(r'([^{}]*sp-dark[^{}]*)\{([^{}]*)\}', style):  # (style.css tidak punya, jaga-jaga)
        dark.update(parse_vars(m.group(2)))

    pairs = []   # (mode, label, fg, bg, ambang)

    def add(mode, label, fg, bg, ambang=AA_TEXT):
        pairs.append((mode, label, fg, bg, ambang))

    # ---- pasangan wajib kit CMS ----
    for mode, tk in (('terang', light), ('gelap', dark)):
        bg = tk.get('--bg')
        surface = tk.get('--sp-surface2') or bg
        panel = tk.get('--panel2') or surface
        add(mode, 'teks isi (--ink) di latar halaman', tk.get('--ink'), bg)
        add(mode, 'teks isi di panel (--panel2)', tk.get('--ink'), panel)
        add(mode, 'teks redup (--muted) di latar', tk.get('--muted'), bg)
        add(mode, 'teks kusam (--dim) di panel', tk.get('--dim'), panel)
        add(mode, 'tautan/aksen dalam (--acc2) di panel', tk.get('--acc2'), panel)
        add(mode, 'aksen (--acc) di latar', tk.get('--acc'), bg)
        add(mode, 'tinta di atas aksen (--acc-ink di --acc)', tk.get('--acc-ink'), tk.get('--acc'))
        for k, nama in (('--sp-ok', 'status OK'), ('--sp-warn', 'status peringatan'), ('--sp-bad', 'status buruk'),
                        ('--sp-info', 'status info'), ('--sp-vio', 'status violet')):
            add(mode, f'{nama} (--sp-…) di panel', tk.get(k), panel)
        # tinta di atas warna status (badge)
        ink = tk.get('--sp-ink-on-accent')
        for k, nama in (('--sp-ok', 'badge OK'), ('--sp-bad', 'badge buruk'), ('--sp-warn', 'badge peringatan'),
                        ('--sp-info', 'badge info'), ('--sp-vio', 'badge violet')):
            add(mode, f'tinta di atas {nama}', ink, tk.get(k))
        # sidebar gelap (dua mode sama-sama gelap)
        add(mode, 'sidebar: teks menu di latar sidebar', tk.get('--sp-side-ink'), tk.get('--sp-side-bg'))
        add(mode, 'sidebar: label grup di latar sidebar', tk.get('--sp-side-dim'), tk.get('--sp-side-bg'))
        add(mode, 'sidebar: teks menu di latar submenu', tk.get('--sp-side-ink'), tk.get('--sp-side-bg2'))

    # ---- pasangan tulisan di kartu pegawai (nametag.php) ----
    nt = read(NAMETAG) if os.path.isfile(NAMETAG) else ''
    for fg_hex, bg_hex, label in (
        ('#9f1239', '#fde2ea', 'nametag: chip prioritas TINGGI'),
        ('#92400e', '#fef3c7', 'nametag: chip prioritas SEDANG'),
        ('#3730a3', '#e0e7ff', 'nametag: chip prioritas RENDAH'),
        ('#ffffff', '#15803d', 'nametag: gelembung pesan saya / tombol kirim'),
        ('#ffffff', '#4c1d95', 'nametag: tombol "Mulai" tugas'),
        ('#1b1240', '#ede9fe', 'nametag: gelembung pesan pemilik'),
        ('#52525b', '#ffffff', 'nametag: meta tugas / pemilik chat'),
        ('#b91c1c', '#ffffff', 'nametag: tanggal terlambat'),
        ('#4c1d95', '#ede9fe', 'nametag: hitungan tugas terbuka'),
    ):
        if fg_hex.lower() in nt.lower() and bg_hex.lower() in nt.lower():
            add('terang', label, fg_hex, bg_hex)

    # ---- pemindaian otomatis: aturan CSS dengan color & background literal/var sekaligus ----
    auto_n = 0
    for rule in re.finditer(r'([^{}]+)\{([^{}]+)\}', sp):
        decl = rule.group(2)
        cm = re.search(r'(?<![-\w])color\s*:\s*([^;}]+)', decl)
        bm = re.search(r'(?<![-\w])background(?:-color)?\s*:\s*([^;}]+)', decl)
        if not cm or not bm:
            continue
        bgv = bm.group(1).strip()
        if 'gradient' in bgv or 'transparent' in bgv:
            continue
        sel = ' '.join(rule.group(1).split())[-70:]
        side = any(k in rule.group(1) for k in ('.sp-sidebar', '.sp-item', '.sp-kid', '.sp-tree', '.sp-brand', '.sp-kbd'))
        for mode, tk in (('terang', light), ('gelap', dark)):
            fg, bg = resolve(cm.group(1), tk), resolve(bgv, tk)
            if not (fg and bg):
                continue
            # latar transparan (tint/glass) berlapis di atas permukaan induk: sidebar gelap atau panel halaman
            base = resolve(tk.get('--sp-side-bg'), tk) if side else resolve(tk.get('--sp-surface2') or tk.get('--panel2') or tk.get('--bg'), tk)
            if bg[3] < 1 and base:
                bg = tuple(bg[i] * bg[3] + base[i] * (1 - bg[3]) for i in range(3)) + (1.0,)
            if fg[3] < 1:
                fg = tuple(fg[i] * fg[3] + bg[i] * (1 - fg[3]) for i in range(3)) + (1.0,)
            add(mode, f'aturan {mode}: {sel}', '#%02x%02x%02x' % tuple(int(round(c)) for c in fg[:3]),
                '#%02x%02x%02x' % tuple(int(round(c)) for c in bg[:3]))
            auto_n += 1

    # ---- jalankan ----
    fails = []
    rows = []
    for mode, label, fg, bg, ambang in pairs:
        tk = light if mode == 'terang' else dark
        r = contrast(fg, bg) if parse_color(fg) else None
        if r is None:
            fr, br = resolve(fg, tk), resolve(bg, tk)
            if fr and br:
                r = contrast('#%02x%02x%02x' % tuple(int(round(c)) for c in fr[:3]),
                              '#%02x%02x%02x' % tuple(int(round(c)) for c in br[:3]))
        ok = r is not None and r >= ambang
        rows.append((ok, mode, label, fg, bg, r, ambang))
        if not ok:
            fails.append((mode, label, fg, bg, r, ambang))

    print('AUDIT KONTRAS KIT CMS v16 — WCAG 2.1 (teks biasa >= 4.5:1, besar >= 3:1)')
    print(f'Token terang: {len(light)} variabel · token gelap: {len(dark)} · pasangan diuji: {len(pairs)} '
          f'(pindai otomatis aturan CSS: {auto_n})')
    last_mode = None
    for ok, mode, label, fg, bg, r, ambang in rows:
        if mode != last_mode:
            print(f'\n[MODE {mode.upper()}]')
            last_mode = mode
        print(f"  {'PASS' if ok else 'FAIL'}  {fmt_ratio(r)}  {label}\n         teks {fg}  ·  latar {bg}")
    print()
    if fails:
        print(f'GAGAL: {len(fails)} pasangan di bawah ambang:')
        for mode, label, fg, bg, r, ambang in fails:
            print(f'  ✗ [{mode}] {label} — {fmt_ratio(r)} (butuh >= {ambang}) {fg} di atas {bg}')
        return 1
    print(f'LULUS: {len(rows)} pasangan kontras LOLOS')
    return 0


if __name__ == '__main__':
    sys.exit(main())
