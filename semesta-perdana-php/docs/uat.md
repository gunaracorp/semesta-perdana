# UAT 5 Persona — SEMESTA PERDANA (v4.93.0, Hari 93 Worklog-99)

## Metode (jujur)

Sandbox tidak punya pengunjung manusia → UAT **simulasi 5 persona** yang
berjalan melalui **alur kode nyata** (`scripts/sp_uat_5persona.py`), bukan
stub. Setiap persona menelusuri jalur pengunjung sesungguhnya dan mencatat
gesekan. **UAT manusia asli** tetap dijadwalkan: 5 orang (keluarga/rekan PT)
menguji di hosting saat go-live — agenda di §4.

## Temuan per persona

| Persona | Alur | Hasil | Gesekan |
|---|---|---|---|
| 1. Pembeli baru | beranda → cari `889` → detail nomor | ✅ detail ditemukan (`/nomor/12/0882-1098-8889`, harga jual Rp 493.000), info sumber & WA konteks lengkap | — |
| 2. Reseller | feed mitra + margin | ✅ `/feed.json` & `/feed.csv` dinamis saat runtime | ⚠ tak ada `data/feed.json` statis di repo untuk latihan integrasi |
| 3. Korporat | form RFQ | ✅ 5 field + kirim WA client-side (tanpa data server) | — |
| 4. Pengguna kembali | wishlist → lencana → keranjang | ✅ tersedia; **pesan WA keranjang ternyata ada** (`cart_wamsg`, main.js:455 — temuan awal false positive, dikalibrasi) | ⚠ kalibrasi awal salah — bukan bug produk |
| 5. Pengunjung iklan | landing `/operator/{op}` → katalog | ✅ 6 landing + stats + share | ⚠ **tanpa tombol CTA WhatsApp langsung** — iklan menjanjikan "tanya langsung" |

## Keputusan → Hari 94 (bug bash)

| # | Temuan | Klasifikasi | Tindakan Hari 94 |
|---|---|---|---|
| P5 | CTA WA hilang di landing operator | **BUG NYATA** (kunci `opl.wa_cta` sudah ada ×10 sejak Hari 72 tapi tak pernah dipakai — pasangan helper-halaman yang putus) | tambah tombol CTA WA di landing |
| P2 | feed.json statis tak di repo | KEBUTUHAN LATIHAN | dokumentasikan: feed dinamis resmi; latihan pakai `/feed.json` runtime |
| P4 | "keranjang tanpa pesan WA" | FALSE POSITIVE | kalibrasi skrip UAT (`L.cart_wamsg`) |

## §4 Agenda UAT manusia (saat go-live, ±1 jam)

1. Beri tugas 5 orang: (a) temukan nomor ekor 88 termurah, (b) "pesan" 1 nomor
   sampai pesan WA terbentuk, (c) pasang langganan Telegram, (d) kumpulkan 3
   lencana, (e) buka dari HP di jaringan seluler (ukur rasa cepat).
2. Kumpulkan jawaban 3 pertanyaan: apa yang membingungkan? kapan ragu?
   kapan puas?
3. Semua gesekan masuk bug bash berikutnya; pola berulang = prioritas.
