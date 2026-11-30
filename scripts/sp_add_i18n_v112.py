#!/usr/bin/env python3
"""v11.2.0 "SUPER SEARCH" — sisip 15 kunci i18n baru ke 10 berkas bahasa.
Kunci: fields2.{pos,pos_all,pos_depan,pos_tengah,pos_belakang,per} (filter katalog
ala induk basmallahperdana.com), homex.{range_k,range_t,range_s,range_unit,ops_k,ops_t}
(pita harga & operator beranda), src.{banner_t,banner_d,banner_c} (banner darurat
mode CSV 600). Idempoten: berkas yang sudah berisi kunci dilewati. Textual insert
(var_export-free) — pola yang sama dengan v11.1.0."""
import re
import sys
from pathlib import Path

BASE = Path(__file__).resolve().parent.parent / "lang"

DATA = {
 "id": {
  "any": "Semua",
  "f2": {"pos": "Posisi pola", "pos_all": "Semua posisi", "pos_depan": "Depan", "pos_tengah": "Tengah", "pos_belakang": "Belakang", "per": "Per halaman"},
  "hx": {"range_k": "Jelajah Cepat", "range_t": "Jelajah per Rentang Harga", "range_s": "Sepuluh rentang harga dengan hitungan stok nyata — klik langsung menuju hasil.", "range_unit": "nomor", "ops_k": "Per Operator", "ops_t": "Jelajah per Operator"},
  "src": {"banner_t": "MODE DARURAT: katalog berjalan dari CSV demo 600 nomor", "banner_d": "Sumber utama gagal dimuat. Pemulihan: (1) jalankan \u201cUpdate from Remote\u201d di cPanel agar database/numbers.sqlite + data/numbers-full.csv masuk, (2) buat config-local.php berisi sandi MySQL asli (lihat docs/CONFIG-LOCAL.md), (3) cek /status sampai hijau penuh 177.855.", "banner_c": "Buka /status"},
 },
 "en": {
  "any": "All",
  "f2": {"pos": "Pattern position", "pos_all": "Any position", "pos_depan": "Front", "pos_tengah": "Middle", "pos_belakang": "Back", "per": "Per page"},
  "hx": {"range_k": "Quick Explore", "range_t": "Browse by Price Range", "range_s": "Ten price bands with real stock counts — tap straight into results.", "range_unit": "numbers", "ops_k": "By Operator", "ops_t": "Browse by Operator"},
  "src": {"banner_t": "EMERGENCY MODE: catalog running from the 600-number demo CSV", "banner_d": "The primary source failed to load. Recovery: (1) run \u201cUpdate from Remote\u201d in cPanel so database/numbers.sqlite + data/numbers-full.csv land on the server, (2) create config-local.php with your real MySQL password (see docs/CONFIG-LOCAL.md), (3) open /status until it is fully green at 177,855.", "banner_c": "Open /status"},
 },
 "zh": {
  "any": "全部",
  "f2": {"pos": "号码位置", "pos_all": "全部位置", "pos_depan": "前段", "pos_tengah": "中段", "pos_belakang": "尾段", "per": "每页数量"},
  "hx": {"range_k": "快速浏览", "range_t": "按价格区间浏览", "range_s": "十个价格区间，全部显示真实库存数——点击直达结果。", "range_unit": "个号码", "ops_k": "按运营商", "ops_t": "按运营商浏览"},
  "src": {"banner_t": "紧急模式：目录正使用600个演示号码的CSV运行", "banner_d": "主数据源加载失败。恢复方法：(1) 在cPanel运行“Update from Remote”，将 database/numbers.sqlite 和 data/numbers-full.csv 部署到服务器；(2) 创建 config-local.php 并填入真实MySQL密码（见 docs/CONFIG-LOCAL.md）；(3) 打开 /status 直到177,855全部变绿。", "banner_c": "打开 /status"},
 },
 "ja": {
  "any": "すべて",
  "f2": {"pos": "パターン位置", "pos_all": "すべての位置", "pos_depan": "前方", "pos_tengah": "中央", "pos_belakang": "後方", "per": "表示件数"},
  "hx": {"range_k": "クイック検索", "range_t": "価格帯で探す", "range_s": "10の価格帯に実際の在庫数を表示 — タップして結果へ。", "range_unit": "件", "ops_k": "キャリア別", "ops_t": "キャリアで探す"},
  "src": {"banner_t": "緊急モード：カタログは600件のデモCSVで動作中", "banner_d": "主要データソースの読み込みに失敗しました。復旧手順：(1) cPanelで「Update from Remote」を実行し database/numbers.sqlite と data/numbers-full.csv を配置、(2) config-local.php に本物のMySQLパスワードを記入（docs/CONFIG-LOCAL.md 参照）、(3) /status が177,855で全面グリーンになるまで確認。", "banner_c": "/status を開く"},
 },
 "ko": {
  "any": "모두",
  "f2": {"pos": "패턴 위치", "pos_all": "모든 위치", "pos_depan": "앞", "pos_tengah": "중간", "pos_belakang": "뒤", "per": "페이지당 개수"},
  "hx": {"range_k": "빠른 탐색", "range_t": "가격대별 탐색", "range_s": "10개 가격대에 실제 재고 수 표시 — 눌러서 바로 결과로.", "range_unit": "개 번호", "ops_k": "통신사별", "ops_t": "통신사별 탐색"},
  "src": {"banner_t": "긴급 모드: 카탈로그가 600개 데모 CSV로 실행 중", "banner_d": "기본 데이터 소스 로드 실패. 복구: (1) cPanel에서 \u201cUpdate from Remote\u201d 실행 — database/numbers.sqlite + data/numbers-full.csv 배치, (2) config-local.php에 실제 MySQL 비밀번호 입력(docs/CONFIG-LOCAL.md 참조), (3) /status가 177,855로 모두 초록이 될 때까지 확인.", "banner_c": "/status 열기"},
 },
 "ms": {
  "any": "Semua",
  "f2": {"pos": "Kedudukan pola", "pos_all": "Semua kedudukan", "pos_depan": "Depan", "pos_tengah": "Tengah", "pos_belakang": "Belakang", "per": "Setiap halaman"},
  "hx": {"range_k": "Layari Cepat", "range_t": "Layari mengikut Julat Harga", "range_s": "Sepuluh julat harga dengan kiraan stok sebenar — tekan terus ke hasil.", "range_unit": "nombor", "ops_k": "Mengikut Operator", "ops_t": "Layari mengikut Operator"},
  "src": {"banner_t": "MOD KECEMASAN: katalog berjalan dari CSV demo 600 nombor", "banner_d": "Sumber utama gagal dimuat. Pemulihan: (1) jalankan \u201cUpdate from Remote\u201d dalam cPanel supaya database/numbers.sqlite + data/numbers-full.csv masuk, (2) wujudkan config-local.php dengan kata laluan MySQL sebenar (lihat docs/CONFIG-LOCAL.md), (3) semak /status sehingga hijau penuh 177,855.", "banner_c": "Buka /status"},
 },
 "ar": {
  "any": "الكل",
  "f2": {"pos": "موقع النمط", "pos_all": "كل المواقع", "pos_depan": "المقدمة", "pos_tengah": "الوسط", "pos_belakang": "الخاتمة", "per": "لكل صفحة"},
  "hx": {"range_k": "استكشاف سريع", "range_t": "تصفح حسب نطاق السعر", "range_s": "عشرة نطاقات سعرية مع أعداد مخزون حقيقية — انقر للوصول إلى النتائج مباشرة.", "range_unit": "رقم", "ops_k": "حسب المشغّل", "ops_t": "تصفح حسب المشغّل"},
  "src": {"banner_t": "وضع الطوارئ: الكتالوج يعمل بملف CSV التجريبي (600 رقم)", "banner_d": "فشل تحميل المصدر الأساسي. الاستعادة: (1) شغّل \u201cUpdate from Remote\u201d في cPanel لدفع database/numbers.sqlite و data/numbers-full.csv، (2) أنشئ config-local.php بكلمة مرور MySQL الحقيقية (راجع docs/CONFIG-LOCAL.md)، (3) افتح /status حتى تصبح خضراء بالكامل عند 177,855.", "banner_c": "افتح /status"},
 },
 "hi": {
  "any": "सभी",
  "f2": {"pos": "पैटर्न स्थिति", "pos_all": "सभी स्थिति", "pos_depan": "शुरुआत", "pos_tengah": "बीच", "pos_belakang": "अंत", "per": "प्रति पृष्ठ"},
  "hx": {"range_k": "तेज़ ब्राउज़", "range_t": "कीमत सीमा से खोजें", "range_s": "दस कीमत सीमाएँ वास्तविक स्टॉक संख्या के साथ — सीधे परिणाम तक।", "range_unit": "नंबर", "ops_k": "ऑपरेटर अनुसार", "ops_t": "ऑपरेटर से ब्राउज़ करें"},
  "src": {"banner_t": "आपात मोड: कैटलॉग 600 डेमो CSV से चल रहा है", "banner_d": "मुख्य स्रोत लोड विफल। रिकवरी: (1) cPanel में \u201cUpdate from Remote\u201d चलाएँ ताकि database/numbers.sqlite + data/numbers-full.csv आएं, (2) config-local.php में वास्तविक MySQL पासवर्ड डालें (docs/CONFIG-LOCAL.md देखें), (3) /status को 177,855 पर पूरा हरा होने तक देखें।", "banner_c": "/status खोलें"},
 },
 "es": {
  "any": "Todo",
  "f2": {"pos": "Posición del patrón", "pos_all": "Cualquier posición", "pos_depan": "Inicio", "pos_tengah": "Medio", "pos_belakang": "Final", "per": "Por página"},
  "hx": {"range_k": "Exploración rápida", "range_t": "Explorar por rango de precio", "range_s": "Diez rangos de precio con recuentos reales de stock — toca y ve a los resultados.", "range_unit": "números", "ops_k": "Por operador", "ops_t": "Explorar por operador"},
  "src": {"banner_t": "MODO DE EMERGENCIA: el catálogo funciona con el CSV demostrativo de 600 números", "banner_d": "La fuente principal falló al cargar. Recuperación: (1) ejecuta \u201cUpdate from Remote\u201d en cPanel para que lleguen database/numbers.sqlite y data/numbers-full.csv, (2) crea config-local.php con tu contraseña MySQL real (ver docs/CONFIG-LOCAL.md), (3) abre /status hasta que esté todo en verde con 177.855.", "banner_c": "Abrir /status"},
 },
 "th": {
  "any": "ทั้งหมด",
  "f2": {"pos": "ตำแหน่งลาย", "pos_all": "ทุกตำแหน่ง", "pos_depan": "หน้า", "pos_tengah": "กลาง", "pos_belakang": "ท้าย", "per": "ต่อหน้า"},
  "hx": {"range_k": "เรียกดูด่วน", "range_t": "เรียกดูตามช่วงราคา", "range_s": "สิบช่วงราคาพร้อมจำนวนสต๊อกจริง — แตะเข้าสู่ผลลัพธ์ทันที", "range_unit": "เบอร์", "ops_k": "ตามผู้ให้บริการ", "ops_t": "เรียกดูตามผู้ให้บริการ"},
  "src": {"banner_t": "โหมดฉุกเฉิน: แคตตาล็อกทำงานจาก CSV ตัวอย่าง 600 เบอร์", "banner_d": "โหลดแหล่งข้อมูลหลักไม่สำเร็จ การกู้คืน: (1) รัน \u201cUpdate from Remote\u201d ใน cPanel เพื่อนำ database/numbers.sqlite + data/numbers-full.csv มาฝากเซิร์ฟเวอร์ (2) สร้าง config-local.php ด้วยรหัสผ่าน MySQL จริง (ดู docs/CONFIG-LOCAL.md) (3) เปิด /status จนเขียวเต็มที่ 177,855", "banner_c": "เปิด /status"},
 },
}

def esc(s):
    return s.replace("\\", "\\\\").replace("'", "\\'")

def insert_fields2(text, d):
    if "'pos_depan'" in text:
        return text, "skip"
    m = re.search(r"^(    'fields2' => \[.*?)(\],)\s*$", text, re.M)
    if not m:
        raise SystemExit("fields2 tidak ketemu")
    add = "".join(f" '{k}' => '{esc(v)}'," for k, v in d["f2"].items())
    repl = m.group(1) + add + " ],"
    return text[:m.start()] + repl + text[m.end():], "ok"

def insert_tail(text, d):
    if "'banner_t'" in text:
        return text, "skip"
    anchor = "    ],\n\n];"
    idx = text.rfind(anchor)
    if idx == -1:
        raise SystemExit("anchor akhir homex tidak ketemu")
    hx = d["hx"]; sc = d["src"]
    block = (
        "        " + "".join(f"'{k}' => '{esc(v)}',\n        " for k, v in hx.items()).rstrip() + "\n"
        "    ],\n\n"
        "    /* v11.2.0: banner darurat sumber data (mode CSV 600 — tidak diam-diam lagi) */\n"
        "    'src' => [\n"
        + "".join(f"        '{k}' => '{esc(v)}',\n" for k, v in sc.items())
        + "    ],\n\n];"
    )
    return text[:idx] + block + text[idx + len(anchor):], "ok"

ok, skip = 0, 0
for code, d in DATA.items():
    f = BASE / f"{code}.php"
    t = f.read_text(encoding="utf-8")
    t, s1 = insert_fields2(t, d)
    t, s2 = insert_tail(t, d)
    f.write_text(t, encoding="utf-8", newline="\n")
    print(f"{code}.php: fields2={s1} tail={s2}")
    ok += (s1 == "ok") + (s2 == "ok")
    skip += (s1 == "skip") + (s2 == "skip")

print(f"SELESAI — sisip: {ok}, skip (idempoten): {skip}")
# verifikasi: setiap berkas memuat 15 kunci baru & tetap ditutup ];
for code in DATA:
    t = (BASE / f"{code}.php").read_text(encoding="utf-8")
    need = ["'pos' =>", "'pos_all' =>", "'pos_depan' =>", "'pos_tengah' =>", "'pos_belakang' =>", "'per' =>",
            "'range_k' =>", "'range_t' =>", "'range_s' =>", "'range_unit' =>", "'ops_k' =>", "'ops_t' =>",
            "'banner_t' =>", "'banner_d' =>", "'banner_c' =>"]
    miss = [k for k in need if k not in t]
    if miss or not t.rstrip().endswith("];"):
        print(f"{code}.php GAGAL verifikasi: kurang {miss}")
        sys.exit(1)
print("VERIFIKASI 10/10 berkas: 15 kunci lengkap + penutup ]; utuh")
