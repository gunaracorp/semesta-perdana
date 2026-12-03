#!/usr/bin/env python3
# v9.1.0 — ganti rule5 halaman /warna di 10 bahasa: hukum kontras absolut satu tema.
import re

RULES = {
 'id': 'Satu tema, kontras absolut: teks terang HANYA di latar gelap, teks gelap HANYA di latar terang (tombol emas). Teks putih di atas putih dan teks gelap di atas gelap dilarang keras — setiap pasangan diuji WCAG 4,5:1.',
 'en': 'One theme, absolute contrast: light text ONLY on dark surfaces, dark text ONLY on light surfaces (gold buttons). White-on-white and dark-on-dark are strictly forbidden — every pair is tested to WCAG 4.5:1.',
 'ms': 'Satu tema, kontras mutlak: teks cerah HANYA di latar gelap, teks gelap HANYA di latar cerah (butang emas). Teks putih di atas putih dan teks gelap di atas gelap dilarang keras — setiap pasangan diuji WCAG 4,5:1.',
 'zh': '单一主题，绝对对比：浅色文字只放在深色背景上，深色文字只放在浅色背景上（金色按钮）。严禁白底白字与深底深字——每一对颜色都按 WCAG 4.5:1 测试。',
 'ja': '単一テーマ・絶対コントラスト：明るい文字は暗い背景のみ、暗い文字は明るい背景（金色ボタン）のみ。白地に白文字・暗い地に暗い文字は厳禁 — すべてのペアをWCAG 4.5:1で検証。',
 'ko': '단일 테마, 절대 대비: 밝은 텍스트는 어두운 배경에만, 어두운 텍스트는 밝은 배경(골드 버튼)에만. 흰 바탕에 흰 글씨와 어두운 바탕에 어두운 글씨는 절대 금지 — 모든 조합을 WCAG 4.5:1로 검증.',
 'th': 'ธีมเดียว คอนทราสต์สัมบูรณ์: ตัวอักษรสว่างบนพื้นเข้มเท่านั้น ตัวอักษรเข้มบนพื้นสว่างเท่านั้น (ปุ่มทอง) ห้ามตัวอักษรขาวบนพื้นขาวและตัวอักษรเข้มบนพื้นเข้มโดยเด็ดขาด — ทุกคู่สีทดสอบ WCAG 4.5:1',
 'hi': 'एक थीम, पूर्ण कंट्रास्ट: हल्का टेक्स्ट केवल गहरे बैकग्राउंड पर, गहरा टेक्स्ट केवल हल्के बैकग्राउंड (सुनहरे बटन) पर। सफ़ेद-पर-सफ़ेद और गहरा-पर-गहरा सख्त वर्जित — हर जोड़ी WCAG 4.5:1 पर जाँची जाती है।',
 'es': 'Un solo tema, contraste absoluto: texto claro SOLO sobre fondo oscuro, texto oscuro SOLO sobre fondo claro (botones dorados). Prohibido blanco sobre blanco y oscuro sobre oscuro — cada par se prueba a WCAG 4.5:1.',
 'ar': 'ثيم واحد وتباين مطلق: النص الفاتح على الخلفيات الداكنة فقط، والنص الداكن على الخلفيات الفاتحة فقط (الأزرار الذهبية). يُمنع منعاً باتاً نص أبيض على أبيض أو داكن على داكن — كل زوج يُختبر وفق WCAG 4.5:1.',
}

for code, txt in RULES.items():
    p = f'lang/{code}.php'
    src = open(p, encoding='utf-8').read()
    new_rule = f"        'rule5' => '{txt}',"
    src2, n = re.subn(r"        'rule5' => '[^']*',", new_rule.replace('\\', '\\\\'), src, count=1)
    if n != 1:
        # fallback: single-quoted text containing apostrophes? match any rule5 line
        src2, n = re.subn(r"^\s*'rule5' => .*,$", new_rule.replace('\\', '\\\\'), src, count=1, flags=re.M)
    open(p, 'w', encoding='utf-8').write(src2)
    print(code, 'OK' if n == 1 else 'GAGAL')
