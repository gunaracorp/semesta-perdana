#!/usr/bin/env python3
"""v5.0.0 AURUM NOVA — patch terpadu: fonts Sora, bintang aurora, versi 5.0.0."""
import re

APP = '/tmp/push-semesta/semesta-perdana-php'

# 1. header.php — font Sora + css v9 + theme-color kosmik baru
h = open(f'{APP}/includes/layout/header.php', encoding='utf-8').read()
f_lama = 'family=Marcellus&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap'
f_baru = 'family=Sora:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap'
assert h.count(f_lama) == 2
h = h.replace(f_lama, f_baru)
h = h.replace("style.css?v=8", "style.css?v=9")
h = h.replace('#060a18', '#04060f')
open(f'{APP}/includes/layout/header.php', 'w', encoding='utf-8').write(h)
print('header: Sora + v9 + theme-color #04060f')

# 2. main.js — bintang emas baru + varian violet aurora; meteor emas baru
j = open(f'{APP}/assets/js/main.js', encoding='utf-8').read()
j = j.replace("g: Math.random() < 0.18 })",
              "g: Math.random() < 0.18, v: Math.random() < 0.14 })")
j = j.replace("ctx.fillStyle = st.g ? 'rgba(243,217,139,' + a + ')' : 'rgba(214,222,246,' + (a * 0.9) + ')';",
              "ctx.fillStyle = st.g ? 'rgba(246,223,158,' + a + ')' : (st.v ? 'rgba(167,139,250,' + (a * 0.85) + ')' : 'rgba(214,222,246,' + (a * 0.9) + ')');")
j = j.replace("ctx.strokeStyle = 'rgba(243,217,139,.6)';",
              "ctx.strokeStyle = 'rgba(246,223,158,.6)';")
open(f'{APP}/assets/js/main.js', 'w', encoding='utf-8').write(j)
f = open(f'{APP}/includes/layout/footer.php', encoding='utf-8').read()
assert 'main.js?v=19' in f
f = f.replace('main.js?v=19', 'main.js?v=20')
open(f'{APP}/includes/layout/footer.php', 'w', encoding='utf-8').write(f)
print('main.js: bintang aurora (emas/violet/biru) + v20')

# 3. config — 5.0.0
c = open(f'{APP}/config.php', encoding='utf-8').read()
c = c.replace("/* v4.99.0 (Hari 99): RILIS SEMPURNA 'SEMESTA 99' — freeze dicabut pasca-rilis; roadmap baru dari data nyata */\n    'app_version' => '4.99.0',",
              "/* v5.0.0: AURUM NOVA — redesign futuristik pasca-rilis 99 (46 dewan pakar); roadmap data-nyata */\n    'app_version' => '5.0.0',")
open(f'{APP}/config.php', 'w', encoding='utf-8').write(c)
print('config: 5.0.0')

# 4. regression — versi 5.0.0
r = open('/tmp/push-semesta/scripts/sp_regression.py', encoding='utf-8').read()
r = r.replace('"4.99.0" in cfg', '"5.0.0" in cfg')
r = r.replace('(naik ke 4.99.0 di Fase 6-7)', '(naik ke 5.0.0 — AURUM NOVA)')
r = r.replace('(versi naik ke 4.99.0 di Hari 99)', '(versi naik ke 5.0.0 — AURUM NOVA)')
open('/tmp/push-semesta/scripts/sp_regression.py', 'w', encoding='utf-8').write(r)
print('regresi: 5.0.0')

# 5. versi.php — entri v5.0.0 di puncak
v = open(f'{APP}/pages/versi.php', encoding='utf-8').read()
anchor = "$riwayat = [\n    ['🏆 v4.99.0', '06-03-2027',"
assert anchor in v
entri = "$riwayat = [\n    ['✨ v5.0.0', '06-03-2027', \"AURUM NOVA — redesign futuristik penuh pasca-rilis 99: aurora kosmik hidup, kaca premium, tipografi Sora, hologram emas, fokus foton, bintang violet — 477 selector di-perbarui tanpa mengubah satu class HTML.\"],\n    ['🏆 v4.99.0', '06-03-2027',"
v = v.replace(anchor, entri)
open(f'{APP}/pages/versi.php', 'w', encoding='utf-8').write(v)
print('versi.php: entri 5.0.0')
