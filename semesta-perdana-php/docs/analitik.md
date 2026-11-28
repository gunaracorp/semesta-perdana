# Analitik Privasi-Friendly — SEMESTA PERDANA (v4.82.0, Hari 82 Worklog-99)

## Prinsip

Metrik **self-host** untuk keputusan fitur — bukan pengawasan. Semua hitungan
adalah berkas JSON anonim di `data/tmp/` (gitignore), dihitung server-side
PHP tanpa JavaScript pihak ketiga.

## Yang DICATAT (anonim, tanpa identitas)

| Metrik | Berkas | Sumber | Batas |
|---|---|---|---|
| Tampilan per path | `views.json` | setiap GET halaman (bukan /out) | 100 path, terlama dipangkas |
| Klik WhatsApp per nomor | `clicks.json` | `/out/{id}` (tombol WA pada kartu) | 300 nomor |
| Kata kunci pencarian | `searches.json` | katalog q≥3 digit (Hari 77) | 300 kunci |
| Kampanye share | `shares.json` | tautan `?ref=share-{kanal}` dibuka (Hari 74) | tanpa batas, angka kecil |
| Langganan Telegram | `tg_subscribers.json` | pendaftaran mandiri (Hari 75) | chat_id + kata kunci saja |

## Yang TIDAK dicatat

- Alamat IP — tidak pernah ditulis ke berkas mana pun.
- Cookie pelacakan, fingerprint, User-Agent, resolusi — tidak ada.
- Akun/identitas — situs tidak punya akun; wishlist & keranjang ada di
  perangkat pengguna (localStorage), server menyimpan **nol**.
- JavaScript pihak ketiga (GA/MTM cloud) — tidak ada; halaman hanya
  memuat CSS/JS milik sendiri + Google Fonts.

## Cara baca (pengelola)

1. `/admin` → seksi **Metrik halaman & klik**: top-8 path paling dilihat +
   total klik WA kartu + 5 nomor teratas.
2. `/trending` → kata kunci pencarian 7 hari (juga publik).
3. Berkas mentah: `data/tmp/views.json`, `clicks.json` (hosting).

## Reset / hapus

Hapus berkasnya di hosting — hitungan mulai dari nol. Tidak ada data
pelanggan yang bisa "dipulihkan" karena memang tidak pernah tersimpan.

## Keputusan fitur (contoh pakai)

- Path dengan tampilan tinggi tapi konversi rendah → periksa CTA halaman itu.
- Nomor dengan klik WA banyak tapi status bukan AVAILABLE → prioritaskan
  restock/booking.
- Kata kunci trending yang tak punya nomor cocok → sinyal stok yang dicari
  pasar (Feed mitra / pembelian stok).
