#!/usr/bin/env python3
# v9.1.0 — fallback: ganti SEMUA 'title' => '<awalan bebas> v9.0.0 PRISMA NUSA ...' pada grup rel.
import re

TITLES = {
 'en': 'Release v9.1.0 SATU CAHAYA — One Absolute-Contrast Theme & Root Fix of the Live 600 Bug!',
 'ms': 'Rilis v9.1.0 SATU CAHAYA — Satu Tema Kontras Mutlak & Fix Akar Bug 600 di Live!',
 'zh': 'v9.1.0 SATU CAHAYA 发布 — 单一绝对对比主题，彻底修复线上 600 问题！',
 'ja': 'v9.1.0 SATU CAHAYA リリース — 単一テーマ絶対コントラスト＆ライブ600バグ根本修正！',
 'ko': 'v9.1.0 SATU CAHAYA 릴리스 — 단일 테마 절대 대비 & 라이브 600 버그 근본 수정!',
 'th': 'v9.1.0 SATU CAHAYA เผยแพร่ — ธีมเดียวคอนทราสต์สัมบูรณ์ & แก้รากปัญหา 600 บนไลฟ์!',
 'hi': 'v9.1.0 SATU CAHAYA रिलीज़ — एक पूर्ण-कंट्रास्ट थीम और लाइव 600 बग की जड़-फिक्स!',
 'es': 'Lanzamiento v9.1.0 SATU CAHAYA — Un tema de contraste absoluto y fix de raíz del bug 600 en vivo!',
 'ar': 'إصدار v9.1.0 SATU CAHAYA — ثيم واحد بتباين مطلق وإصلاح جذري لخطأ 600 على الموقع!',
}

for code, title in TITLES.items():
    p = f'lang/{code}.php'
    src = open(p, encoding='utf-8').read()
    # hanya dalam grup 'rel' — pola: 'title' => '<...>v9.0.0 PRISMA NUSA<...>'
    src2, n = re.subn(r"'title' => '[^']*v9\.0\.0 PRISMA NUSA[^']*'", f"'title' => '{title}'", src, count=1)
    open(p, 'w', encoding='utf-8').write(src2)
    print(code, 'OK' if n else 'TIDAK ADA (cek manual)')
