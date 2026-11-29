# Legal & Lisensi Konten — SEMESTA PERDANA (v4.96.0, Hari 96 Worklog-99)

Inventaris lisensi seluruh konten aplikasi — hasil pemeriksaan berkas nyata.

## 1. Kode program

- Seluruh PHP/CSS/JS/Python di repo: **karya asli proyek SEMESTA PERDANA**,
  hak cipta milik **PT Solusi Digital Manajemen Internasional** (lihat `LICENSE`).
- Tanpa pustaka pihak ketiga di runtime (nol dependensi Composer/npm).

## 2. Font (Google Fonts CDN)

| Font | Lisensi | Kewajiban |
|---|---|---|
| Marcellus | SIL Open Font License 1.1 | lisensi & nama font tidak boleh dijual terpisah; redistribusi diperbolehkan. Atribusi: tidak diwajibkan OFL, namun dicatat di sini |
| Plus Jakarta Sans | OFL 1.1 | idem |

Dimuat via `fonts.googleapis.com` (async, `media="print"`). Catatan privasi:
permintaan font mencatat IP pengunjung **ke Google** — halaman `/privasi`
menyebut penggunaan Google Fonts; alternatif self-host font jika ingin nol
panggilan pihak ketiga (pasca-99).

## 3. Ikon & grafik

- Ikon SVG: dibuat sendiri (inline, `aria-hidden`) — karya asli.
- Canvas starfield: karya asli (JS milik sendiri).
- **OG image (34 kartu PNG)**: dibangun `scripts/sp_build_og.py` (PIL) dari
  data katalog + font DejaVu (lisensi Bitstream Vera/DejaVu — bebas
  didistribusikan) — karya asli.
- Favicon: data-URI SVG buatan sendiri.

## 4. Gambar pembayaran — ⚠️ TINDAKAN WAJIB SEBELUM GO-LIVE

- `/qris` saat ini memakai **placeholder QR** (jujur diberi label di kode,
  Hari 47). **Wajib diganti** dengan QRIS merchant resmi atas nama PT
  (`assets/img/qris.png`) **sebelum menerima pembayaran pertama** — memakai
  QRIS milik pihak lain tanpa izin = pelanggaran (kemungkinan penipuan).
- Ceklis: QR terverifikasi bermerek PT → uji scan → nominal benar →
  pengujian pembayaran nyata Rp 1.000 → catat di WORKLOG.

## 5. Data nomor

- Sumber data katalog = pemasok/mitra internal PT (alur feed-reseller).
- Lisensi penggunaan data: perjanjian internal PT dengan pemasok — aplikasi
  hanya menampilkan harga & status; tanpa data pribadi apa pun.
- Data demo di repo (600 nomor): data sintetis buatan sendiri (README-DATA.md).

## 6. Teks konten

- Semua teks (10 bahasa, artikel, SOP, dokumen): ditulis khusus proyek ini;
  artikel otomatis dibangun dari data katalog (tanpa kutipan eksternal).
- Kalimat garansi/refund konsisten dengan `/ketentuan` (7 hari kerja).

## 7. Merek

- "SEMESTA PERDANA" + logo monogram S-emas: milik PT. Pendaftaran merek di
  DJKI opsional tapi disarankan setelah rilis (biaya ± Rp 1,5 jt/kelas —
  masuk `docs/biaya.md` pasca-99).

## 8. Halaman hukum aktif

- `/privasi` (tanpa IP/kuki pihak ketiga; Google Fonts dicatat),
  `/ketentuan` (garansi 7 hari), `/izin` (verifikasi PT), `/tentang` (NAP).
