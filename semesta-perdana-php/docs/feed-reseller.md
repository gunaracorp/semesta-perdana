# Panduan Feed Reseller — SEMESTA PERDANA (v4.55.0, Hari 56 Worklog-99)

Untuk mitra grup **basmallahperdana.com** yang menjual ulang nomor cantik.

## Endpoint

| URL | Isi |
|---|---|
| `https://semestaperdana.web.id/feed.json` | Seluruh stok + harga (JSON, dengan meta) |
| `https://semestaperdana.web.id/feed.csv` | Sama, format CSV pemisah `;` |

## Skema JSON

```json
{
  "meta": {
    "site": "SEMESTA PERDANA", "versi": "4.55.0",
    "dibuat": "<ISO-8601>", "mata_uang": "IDR",
    "jumlah": 600, "kontak_wa": "6285858585809"
  },
  "items": [{
    "id": 1,
    "nomor": "62812…",
    "operator": "TELKOMSEL",
    "kategori": ["kembar", "pasangan"],
    "status": "AVAILABLE | RESERVED | SOLD",
    "harga_sumber": 100000,
    "harga_jual": 112000,
    "url": "https://…/nomor/1/…"
  }]
}
```

## Aturan main (jujur)

1. **Dua harga terbuka**: `harga_sumber` = dari inventaris; `harga_jual` = harga katalog (markup berjenjang per kategori, aturan di config). Margin reseller dihitung dari `harga_jual` — jangan pernah menawarkan di bawah `harga_jual` tanpa izin tim.
2. **Status adalah hukum**: hanya nomor `AVAILABLE` yang boleh ditawarkan. Setiap pesanan tetap dikonfirmasi tim via WhatsApp (ketersediaan bisa berubah antara feed dan chat).
3. **Batas akses**: feed dibatasi 60 permintaan/menit. Tarik maksimal sekali per jam — cukup untuk sinkronisasi katalog mitra.
4. **Tanpa data pribadi**: feed tidak memuat kontak siapa pun. Booking, transaksi, dan invoice tetap lewat alur resmi (Hari 44–48).
5. **Attribution**: cantumkan sumber "SEMESTA PERDANA" saat menampilkan katalog di kanal mitra.

Pertanyaan/mitra baru: hubungi WhatsApp admin (nomor di halaman Kontak) atau jalankan kode referral mitra dari `config.php` → `referrals`.


> Catatan (Hari 94 UAT): feed **dinamis** resmi adalah URL runtime
> `/feed.json` & `/feed.csv` (pages/feed_json.php) — selalu terkini dari
> INDEX saat diakses; untuk latihan integrasi reseller, panggil URL tersebut
> langsung (tidak perlu berkas statis di repo).
