# Uji Beban Ringan — SEMESTA PERDANA (v4.66.0, Hari 66 Worklog-99)

## Hasil simulasi (port engine, 600 nomor demo)

| Jalur | Hasil | Ambang |
|---|---|---|
| Render halaman katalog (filter + 12 kartu) | **0,10 ms** | < 50 ms ✓ |
| Cache HIT (passthrough HTML) | **0,000 ms** | < 1 ms ✓ |
| Beban serentak 8 pekerja × 50 permintaan (400 total) | **≈ 0,04 s (≈ 9.000 rps simulasi)** | < 5 s ✓ |
| Latensi serentak median / p95 | **0,1 / 0,1 ms** | < 100 / 200 ms ✓ |

> Catatan jujur: angka ini **simulasi logika render** (port Python dari PHP), bukan
> pengukuran server PHP sungguhan. Nilai server asli pasti lebih besar, tapi
> **perbandingan sebelum/sesudah cache tetap valid** karena logikanya identik.

## Menjalankan uji beban di host asli (PHP aktif)

Setelah domain aktif, jalankan dari mesin lain (bukan dari hosting sendiri):

**ApacheBench (ab):**

```bash
# 1000 permintaan, 20 serentak — halaman katalog
ab -n 1000 -c 20 -H "User-Agent: SP-LoadTest" https://semestaperdana.web.id/katalog

# perbandingan cache: halaman sama diulang (cache HIT)
ab -n 2000 -c 20 -H "User-Agent: SP-LoadTest" https://semestaperdana.web.id/katalog

# API (network-only, tanpa cache)
ab -n 500 -c 10 -H "User-Agent: SP-LoadTest" "https://semestaperdana.web.id/api/nomor?limit=10"
```

**k6 (opsional, lebih kaya):**

```bash
k6 run - <<'JS'
import http from 'k6/http';
import { check } from 'k6';
export const options = { vus: 20, duration: '30s' };
export default function () {
  const r = http.get('https://semestaperdana.web.id/katalog', { headers: { 'User-Agent': 'SP-LoadTest' } });
  check(r, { 'status 200': (res) => res.status === 200 });
}
JS
```

**Yang dipantau:** respons 200 (bukan 429 — di atas 240/menit per IP pembatas
meminang; uji beban sengaja di bawahnya atau sementara naikkan batas di
`index.php` saat pengukuran), waktu median & p95, memori hosting.

## Kesimpulan desain

1. **Cache (Hari 57)** memangkas kerja PHP per permintaan berulang — jalur HIT
   hampir nol kerja (hanya baca berkas + echo).
2. **Rate limit (Hari 65)** 240/menit melindungi hosting dari peminta liar tanpa
   mengganggu manusia.
3. **API/feed selalu network** (tanpa cache) agar data segar — beban mereka
   dijaga rate limit khusus (30/60 per menit).
4. Simulasi 177 ribu nomor (Hari 60) tetap < 100 ms di sisi klien — sisi server
   tidak terbebani karena indeks pencarian berupa berkas statis.
