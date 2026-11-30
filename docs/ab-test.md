# A/B Test Hero & CTA — SEMESTA PERDANA (v4.83.0, Hari 82 Worklog-99 → 83)

## Desain

| Elemen | Varian A (kontrol) | Varian B |
|---|---|---|
| Judul hero beranda | `hero.title` (default) | `hero.vb` — "Nomor cantik, harga jujur" (teks utama diganti; aksen tetap) |
| CTA terukur | Form pencarian hero → `/katalog?ref=ab-a`* | sama dgn `ref=ab-b` |

\* Varian A tidak menambah parameter (default = A); penghitungan A = kunjungan
beranda tanpa ref ab-b. Penugasan **deterministik 50/50** per pengunjung-hari
(`sp_ab_uid` lokal + tanggal), tersimpan di `localStorage` — tanpa kuki.

## Metrik

- Server: `data/tmp/abref.json` (self-host, Hari 82) — kunci `a` / `b`,
  bertambah saat form pencarian dikirim dari beranda.
- Baca: `/admin` (opsional tambahkan) atau berkas mentah di hosting.

## Aturan pemenang (jujur & sederhana)

1. Jalankan **≥ 14 hari** — jangan memutus sebelum itu.
2. Butuh minimal **100 pengiriman total** (a+b) agar bermakna.
3. Pemenang = varian dengan **selisih ≥ 30 %** (mis. b = 65 vs a = 50 → b menang).
4. Selisih < 30 % → **pertahankan A** (default) dan tulis hasilnya di sini;
   jangan berlama-lama menguji tanpa keputusan.
5. Pemenang dijadikan tetap: salin teks pemenang ke `hero.title` di 10 bahasa,
   hapus blok A/B dari `main.js`, catat tanggal & hasil di bawah.

## Catatan hasil

| Tanggal mulai | a | b | Keputusan |
|---|---|---|---|
| 19-02-2027 | — | — | pengujian dimulai (belum ada data) |

> Kejujuran: tabel di atas diisi manual oleh pengelola dari `abref.json`.
> Skrip tidak mengklaim hasil yang belum terjadi.
