# API Publik — SEMESTA PERDANA (v4.58.0, Hari 58 Worklog-99)

Endpoint **read-only** untuk pengembang/mitra. Tanpa kunci API, tanpa data pribadi.

## `GET /api/nomor`

| Parameter | Wajib | Nilai | Default |
|---|---|---|---|
| `q` | tidak | substring digit, mis. `q=889` | — |
| `op` | tidak | `TELKOMSEL` \| `INDOSAT` \| `XL` \| `TRI` \| `AXIS` \| `SMART` | semua |
| `cat` | tidak | slug kategori, mis. `kembar` | semua |
| `status` | tidak | `AVAILABLE` \| `RESERVED` \| `SOLD` | semua |
| `limit` | tidak | 1–50 | 20 |
| `page` | tidak | ≥1 | 1 |

**Contoh:**

```
curl "https://semestaperdana.web.id/api/nomor?cat=kembar&status=AVAILABLE&limit=10"
```

**Respons 200 (JSON):**

```json
{
  "meta": {
    "site": "SEMESTA PERDANA", "versi": "4.58.0",
    "total": 123, "page": 1, "limit": 10,
    "mata_uang": "IDR", "kontak_wa": "6285858585809",
    "lisensi": "Atribusi wajib: SEMESTA PERDANA (docs/api.md)"
  },
  "items": [{
    "id": 42,
    "nomor": "62812…",
    "operator": "TELKOMSEL",
    "kategori": ["kembar"],
    "status": "AVAILABLE",
    "harga_sumber": 100000,
    "harga_jual": 112000,
    "url": "https://…/nomor/42/…"
  }]
}
```

## Aturan main

1. **Read-only**: hanya GET. Tidak ada endpoint tulis — transaksi tetap lewat WhatsApp.
2. **Rate limit**: 30 permintaan/menit per IP (HTTP 429 bila lewat). Feed mitra gunakan `/feed.json` (60/menit).
3. **User-Agent wajib**: permintaan tanpa UA ditolak 403 (anti-bot dasar).
4. **Atribusi wajib**: cantumkan "sumber: SEMESTA PERDANA" di aplikasi Anda.
5. **Harga**: `harga_sumber` = inventaris; `harga_jual` = harga katalog (markup berjenjang, lihat `/promo` untuk kupon). Tawarkan sesuai `harga_jual`.
6. **Status adalah hukum**: hanya `AVAILABLE` yang dapat dijual; setiap pesanan dikonfirmasi tim via WhatsApp.

**Error:** `405` method selain GET · `403` tanpa UA · `429` rate limited.
