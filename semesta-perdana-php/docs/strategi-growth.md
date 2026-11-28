# Strategi Growth 30 Hari — SEMESTA PERDANA (v4.84.0, Hari 84 Worklog-99)

## Review Fase 6 — Growth & Brand (Hari 71–84, 14 fitur, semua teruji)

Fondasi growth kini lengkap dan saling terhubung:

1. **Konten**: blog otomatis dari data (2 artikel demo nyata) + landing per
   operator dengan statistik harga jual + halaman lokal Tasikmalaya.
2. **Distribusi**: OG image 34 kartu (nomor unggulan punya kartu sendiri),
   tombol bagikan 4 kanal dengan pelacakan kampanye `?ref=share-*`.
3. **Retensi**: langganan kata kunci Telegram (broadcaster siap, jujur tanpa
   token = tidak mengirim), lencana kolektor yang dihitung di perangkat,
   newsletter bulanan statis.
4. **Pengukuran**: analitik self-host tanpa IP/kuki (views, klik WA via
   `/out`, pencarian trending, abref) — semua berkas JSON anonim di
   `data/tmp/`.

## Metrik yang dipantau (mingguan, dari /admin + berkas)

| Metrik | Sumber | Sasaran 30 hari |
|---|---|---|
| Tampilan /artikel & /operator/* | views.json | 3× dari minggu pertama |
| Klik WA kartu (klik per tampilan katalog) | clicks.json ÷ views | ≥ 8 % |
| Kata kunci trending tanpa stok cocok | searches.json | jadikan daftar beli stok |
| Share dibuka per kanal | shares.json | WA dominan; evaluasi FB/X |
| Langganan Telegram aktif | tg_subscribers.json | ≥ 25 |
| A/B hero | abref.json | putus setelah 14 hari (docs/ab-test.md) |

## Strategi 30 hari berikutnya (Hari 85–114)

**Pekan 1 (85–91) — isi mesin konten:** jalankan `sp_build_artikel.py` tiap
sync (1 artikel/pekan target tercapai); uji OG image 3 nomor unggulan di
WhatsApp pribadi sebelum publik; pasang tautan bot Telegram di footer bila
token aktif.

**Pekan 2 (92–98) — distribusi terarah:** bagikan 1 artikel + 1 landing
operator per kanal (WA/FB/X/TG) dengan tautan `?ref=share-kanal`; catat
shares.json; tampilkan badge grup di materi promosi (konsistensi merek).

**Pekan 3 (99–105) — retensi:** broadcast Telegram pertama setelah sync
(`SP_TG_TOKEN` + sp_broadcast_tg.py); kirim newsletter-2027-02 via tool
email; pantau berhenti berlangganan.

**Pekan 4 (106–114) — keputusan data:** putuskan pemenang A/B hero; stok
beli mengikuti kata kunci trending yang tak terlayani; evaluasi kanal dengan
share terendah; tulis hasil di WORKLOG.md dan siapkan Fase 7 (penyempurnaan).

## Prinsip yang dipertahankan

- Semua tautan kampanye terukur, tapi **nol identitas personal** tersimpan.
- Konten dari **data nyata** — tidak ada artikel karangan/klaim palsu.
- Fitur retensi bersifat **opt-in** (langganan, lencana publik).
- Setiap klaim di materi promosi harus bisa dibuktikan dari halaman situs.
