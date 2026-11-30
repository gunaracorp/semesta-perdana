#!/usr/bin/env python3
# v9.1.0 — update chip rilis 'rel.chip' + 'rel.title' di 10 bahasa (label beranda).
import re

CHIPS = {
 'id': ('v9.1.0 — SATU CAHAYA', 'Rilis v9.1.0 SATU CAHAYA — Satu Tema Kontras Absolut & Fix Akar Bug 600 di Live!'),
 'en': ('v9.1.0 — SATU CAHAYA', 'Release v9.1.0 SATU CAHAYA — One Absolute-Contrast Theme & Root Fix of the Live 600 Bug!'),
 'ms': ('v9.1.0 — SATU CAHAYA', 'Rilis v9.1.0 SATU CAHAYA — Satu Tema Kontras Mutlak & Fix Akar Bug 600 di Live!'),
 'zh': ('v9.1.0 — SATU CAHAYA', '发布 v9.1.0 SATU CAHAYA — 单一绝对对比主题，彻底修复线上 600 问题！'),
 'ja': ('v9.1.0 — SATU CAHAYA', 'リリース v9.1.0 SATU CAHAYA — 単一テーマ絶対コントラスト＆ライブ600バグ根本修正！'),
 'ko': ('v9.1.0 — SATU CAHAYA', '릴리스 v9.1.0 SATU CAHAYA — 단일 테마 절대 대비 & 라이브 600 버그 근본 수정!'),
 'th': ('v9.1.0 — SATU CAHAYA', 'เผยแพร่ v9.1.0 SATU CAHAYA — ธีมเดียวคอนทราสต์สัมบูรณ์ & แก้รากปัญหา 600 บนไลฟ์!'),
 'hi': ('v9.1.0 — SATU CAHAYA', 'रिलीज़ v9.1.0 SATU CAHAYA — एक पूर्ण-कंट्रास्ट थीम और लाइव 600 बग की जड़-फिक्स!'),
 'es': ('v9.1.0 — SATU CAHAYA', 'Lanzamiento v9.1.0 SATU CAHAYA — Un tema de contraste absoluto y fix de raíz del bug 600 en vivo!'),
 'ar': ('v9.1.0 — SATU CAHAYA', 'إصدار v9.1.0 SATU CAHAYA — ثيم واحد بتباين مطلق وإصلاح جذري لخطأ 600 على الموقع!'),
}

for code, (chip, title) in CHIPS.items():
    p = f'lang/{code}.php'
    src = open(p, encoding='utf-8').read()
    src, n1 = re.subn(r"'chip' => 'v9\.0\.0 — PRISMA NUSA'", f"'chip' => '{chip}'", src, count=1)
    src, n2 = re.subn(r"'title' => 'Rilis v9\.0\.0 PRISMA NUSA[^']*'", f"'title' => '{title}'", src, count=1)
    open(p, 'w', encoding='utf-8').write(src)
    print(code, 'chip', 'OK' if n1 else 'SKIP', '| title', 'OK' if n2 else 'SKIP')
