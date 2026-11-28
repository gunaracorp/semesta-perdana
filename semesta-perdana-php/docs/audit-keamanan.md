# Audit Keamanan Menyeluruh — SEMESTA PERDANA (v4.85.0, Hari 85 Worklog-99)

Audit **OWASP Top 10 untuk PHP app** dengan pemeriksaan OTOMATIS:
`scripts/sp_audit_keamanan.py` (jalankan ulang tiap rilis — butir yang lolos
harus terbukti dari kode, bukan opini). Hasil saat rilis: **21/21 LOLOS**.

## Hasil per kategori OWASP

| OWASP | Butir | Status | Bukti / Tindakan |
|---|---|---|---|
| A01 Broken Access Control | Gate `/admin` | ✅ DIPERBAIKI di audit ini | Temuan kritik: /admin dulu **tanpa autentikasi** (siapa pun bisa POST booking). Kini `config.admin_key` wajib (GET & POST, `hash_equals`); **kosong = halaman mati (fail-closed)** |
| A02 Cryptographic Failures | Kredensial | ✅ | Tanpa token/api key hard-coded; telegram token & admin_key diisi di hosting, bukan repo |
| A03 Injection | SQL / command / path | ✅ | SQLite hanya prepared statement + `PRAGMA query_only`; **tanpa** shell exec/system/eval; slug artikel disanitasi `[a-z0-9-]` |
| A04 Insecure Design | Surface | ✅ | Tanpa upload berkas (`$_FILES` nol), tanpa PHP session, satu cookie (bahasa) |
| A05 Misconfiguration | Headers & cookie | ✅ DIPERBAIKI | Tambahan: `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, CSP; cookie sp_lang `SameSite=Lax` + `Secure` bila HTTPS |
| A06 Vulnerable Components | Dependensi | ✅ | PHP murni + Google Fonts; tanpa composer/paket pihak ketiga yang perlu dipantau; fonts CDN diizinkan eksplisit di CSP |
| A07 XSS | Refleksi | ✅ | Semua output input lewat `e()`; tak ada echo mentah; `/out` menolak `src` di luar path internal (anti open-redirect) |
| A08 Data Integrity | Anti-abuse | ✅ | Rate limit 6 titik (`page 240/m`, `api 30/m`, `feed 60/m`, `ref 30/m`, `spin 30/m`, `subs 10/m`) + honeypot + PRG |
| A09 Logging | Privasi log | ✅ | Log tanpa IP (views/clicks/searches/shares = hitungan anonim); admin `noindex` |
| A10 SSRF | Fetch eksternal | ✅ | Server hanya menghubungi `api.telegram.org` (opsional, timeout 5s); tanpa fetch berbasis input pengguna |

## Kejujuran & sisa risiko (didokumentasikan, bukan disembunyikan)

1. **CSP masih `unsafe-inline`** untuk style & script — aplikasi memakai
   inline (`SP_LANS`, gaya per elemen). Perketat bertahap: pindahkan JS ke
   berkas + nonce. Prioritas rendah (tanpa upload & tanpa HTML dari user).
2. **admin_key harus diisi & dirahasiakan di hosting** — bila kosong, admin
   mati (bukan celah, tapi fitur tak tersedia). Rotasi tiap 6 bulan (Hari 92).
3. **Tanpa account/session** → risiko CSRF terbatas pada POST berkunci
   (admin) yang dijaga kunci; form publik tidak mengubah state penting.
4. Pengiriman WA memuat nomor/harga — data publik katalog, bukan data
   pribadi pelanggan.
5. Hosting shared (juraganwebsite) — TLS dikelola hosting; pastikan HTTPS
   dipaksa (lihat `docs/audit-seo.md` bagian redirect).

## Temuan → Perbaikan (riwayat)

| # | Temuan | Tingkat | Perbaikan |
|---|---|---|---|
| 1 | `/admin` bisa diakses & mutasi tanpa autentikasi | **KRITIK** | gate `admin_key` fail-closed + hash_equals (GET/POST) |
| 2 | Security headers kosong | SEDANG | 5 header ditambahkan di bootstrap |
| 3 | Cookie tanpa SameSite/Secure | RENDAH | flag ditambahkan |
| 4 | `?src=` di /out tak divalidasi | RENDAH | hanya path internal |
| 5 | A/B `ref` tak dibatasi nilai | RENDAH | regex `^ab-[ab]$` (sudah Hari 83) |

## Cara pakai

```bash
python3 scripts/sp_audit_keamanan.py   # exit 0 = semua lolos
```

> Ulangi audit setiap kali ada halaman/endpoint baru; tambahkan butir baru
> di skrip agar klaim keamanan selalu terbukti dari kode.
