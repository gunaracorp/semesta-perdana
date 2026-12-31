# 👑 IMPERIUM — Peta Adopsi Fitur AdminLTE v4 × Gentelella (v16.0.0)

Dokumen ini menjelaskan **fitur apa** yang diadopsi dari dua panel admin rujukan,
**di mana** implementasinya di SEMESTA PERDANA, dan **apa yang sengaja dibuat
berbeda**. Latar belakang: permintaan pemilik (01-01-2027) agar situs
dimaksimalkan dengan fitur-fitur dari:

- **AdminLTE v4** — <https://adminlte.io/themes/v4/> (ColorlibHQ, lisensi MIT)
- **Gentelella** — <https://github.com/ColorlibHQ/gentelella> (Aigars Silkalns & Colorlib, MIT)

## Keputusan arsitektur: adopsi pola, bukan menyalin kode

| Aspek | AdminLTE v4 / Gentelella | SEMESTA PERDANA v16 | Alasan |
|---|---|---|---|
| Fondasi CSS | Bootstrap 5 | CSS vanilla di atas design system AURORA (`style.css` + kit `sp-ui.css`) | Aturan proyek: tanpa framework; situs publik harus tetap ringan |
| JavaScript | jQuery / Bootstrap JS | Vanilla (`assets/js/sp-ui.js`, IIFE) | CSP ketat `connect-src 'self'`, tanpa dependensi eksternal |
| Build | npm / bundler | Tanpa build step — unggah, langsung jalan | Shared hosting cPanel, PHP murni |
| Ikon | Font Awesome (AdminLTE) / glyphicons | SVG inline stroke (adaptasi Feather Icons, MIT) | Tanpa font web ikon; ikut `currentColor` |
| Tema gelap | class pada body | class `.sp-dark` pada `<html>`, diterapkan **sebelum cat pertama** | Tanpa kilatan tema terang |
| Kontras | mengikuti Bootstrap | **Audit terukur** `scripts/sp_kontras_v16.py` (≥ 4,5:1, AA) | Hukum kontras absolut proyek |
| Bahasa | Inggris | Indonesia, + halaman pemeliharaan dalam 10 bahasa | Pasar Indonesia |

Tidak ada baris kode AdminLTE/Gentelella yang disalin — lihat
[THIRD-PARTY-NOTICES.md](../THIRD-PARTY-NOTICES.md).

## Peta fitur → implementasi

| # | Fitur rujukan | Sumber pola | Implementasi di v16 | Berkas |
|---|---|---|---|---|
| 1 | Tata letak sidebar + navbar + konten | AdminLTE *layout*, Gentelella *sidebar* | Kerangka `sp_ui_shell_open/close()`: sidebar gelap, navbar lengket, kaki halaman, `#spKonten` | `includes/sp_ui.php`, `assets/css/sp-ui.css` §3–5 |
| 2 | Menu bertingkat (treeview), lipat, mini | AdminLTE *treeview / pushmenu / sidebar-mini* | Sub-menu `.sp-tree`, `.sp-mini`, `.sp-collapse`, latar gelap mobile | `assets/js/sp-ui.js` (push/tree), `sp_ui_menu()` |
| 3 | Mode gelap | AdminLTE *dark mode*, Gentelella *theming* | Token `.sp-dark`, varian aksen terang (`sp_accent_vars()`), toggle ☾ | `sp-ui.css` §1, `includes/helpers.php` |
| 4 | Control sidebar / kustomisasi tampilan | AdminLTE, Gentelella *custom panel* | Panel `#spCfg`: mode, sidebar, tata letak, aksen, salin/tempel/atur ulang | `sp_ui_shell_close()`, `sp-ui.js` customizer |
| 5 | Navbar search | AdminLTE *navbar-search*, Gentelella *search* | Palet `Ctrl+K` / `/` (menu, nomor, karyawan, transaksi, tugas, artikel) + halaman `/cms/cari` tanpa-JS | `includes/cms/v16.php` (`sp_cms16_cari`), `tab_cari.php` |
| 6 | Notifikasi | AdminLTE *dropdown / notification*, Gentelella | Pusat aturan cerdas, dropdown 🔔, filter tingkat, lenyap sendiri | `includes/sp_notif.php`, `tab_notifikasi.php` |
| 7 | Lockscreen | AdminLTE *lockscreen* | Layar kunci + kunci otomatis, semua aksi tertahan, AJAX → 423 | `includes/sp_auth.php`, `includes/cms/lock.php` |
| 8 | Verify 2FA | Gentelella *verify-2fa* | TOTP RFC 6238 (SHA1, 30 dtk, ±1), QR + kode manual, login 2 langkah | `includes/sp_auth.php`, `part_sandi_keamanan.php` |
| 9 | Kanban / todo list | Gentelella *todo / kanban* | Papan 3 kolom seret-lepas, prioritas, penugasan, jatuh tempo, CSV | `includes/sp_tugas.php`, `tab_tugas.php` |
| 10 | Kalender | AdminLTE *fullCalendar*, Gentelella *calendar* | Kisi bulanan Senin-dulu, acara usaha, rincian hari, **ekspor iCal** | `includes/sp_kalender.php`, `tab_kalender.php` |
| 11 | Direct chat | Gentelella *direct-chat* | Obrolan pemilik ↔ karyawan, jajak otomatis 8 dtk, tanpa isi di log | `includes/sp_pesan.php`, `tab_pesan.php` |
| 12 | Profile | AdminLTE *profile*, Gentelella *profile* | Kartu karyawan, info-box progress, streak, 14 hari, rekap | `tab_profil.php` |
| 13 | Invoice | AdminLTE *invoice*, Gentelella *invoice* | Kuitansi `SP-<id>-<tgl>`, cetak, salin nomor | `tab_kuitansi.php` |
| 14 | Small-box / info-box | AdminLTE | Angka besar + ikon garis besar; info-box dengan progress | `sp_ui_smallbox()`, `sp_ui_infobox()` |
| 15 | Timeline | AdminLTE *timeline* | Linimasa 5 sumber (absensi, keuangan, stok, tugas, pesan) | `sp_ui_timeline()`, `includes/sp_nexus.php` |
| 16 | Dashboard widgets | Gentelella *widgets* (todo, kalender mini, chat) | `part_dash_widgets.php` di bawah kartu NEXUS | `includes/cms/part_dash_widgets.php` |
| 17 | Tabel (cari/urut/ekspor) | AdminLTE *DataTable-like*, Gentelella *tables* | Alat tabel `table.sp-table`: cari, urut (numerik sadar `data-t`), CSV, cetak | `sp-ui.js` (tables) |
| 18 | Daterange picker | AdminLTE *daterangepicker* | Tombol rentang cepat (hari ini / 7 hari / bulan / bulan lalu / tahun) → `d1`/`d2` | `sp-ui.js` (`button[data-range]`) |
| 19 | Input masks | AdminLTE / Gentelella *input masks* | `data-mask="rupiah"` (Rp 1.900.000) & `data-mask="wa"` | `sp-ui.js` (masker) |
| 20 | Wizard / steps | Gentelella *steps / wizard* | Restock 3 langkah: tempel → periksa → jalankan | `pages/cms.php` (`#stokWizard`) |
| 21 | Dropzone | Gentelella *dropzonefile* | Seret-lepas `.txt/.csv` ke `#stokDrop` (kelas `.sp-zone`) | `sp-ui.js`, `pages/cms.php` |
| 22 | Card tools | AdminLTE *card-tools / max-control*, Gentelella *toggle* | Lipat / maksimalkan, keadaan tersimpan per sesi | `sp-ui.js` (card tools) |
| 23 | Toast / alert / SweetAlert | Gentelella *growl / alert*, AdminLTE *toasts* | Toast `spToast`, dialog konfirmasi `<dialog>` untuk `form[data-confirm]` | `sp-ui.js` |
| 24 | Validation | AdminLTE / Gentelella *validation* | `.sp-tried` + busy-button `data-busy` | `sp-ui.js` |
| 25 | Maintenance / coming-soon | AdminLTE & Gentelella *maintenance* | HTTP 503 + Retry-After, 10 bahasa; CMS tetap terbuka | `pages/maintenance.php`, `index.php`, `part_log_pemeliharaan.php` |
| 26 | File manager | Gentelella *file manager* | Manajer cadangan `.bak` (unduh/hapus) + ruang `data/tmp` | `part_log_pemeliharaan.php` |
| 27 | Invoice print | AdminLTE/Gentelella print CSS | `@media print` kuitansi & nametag | `sp-ui.css` §24 |
| 28 | Pace / loading / animasi | AdminLTE *pace*, Gentelella *animations* | `.nx-anim`, `spFade`, `.sp-count` (angka berjalan) — hormat `prefers-reduced-motion` | `sp-ui.css` §23 |
| 29 | Ribbons | AdminLTE *ribbons* | `.sp-ribbon` | `sp_ui_ribbon()` |

## Fitur yang sengaja **tidak** diadopsi

- **Peta (jQVMap/gmaps), chartjs, morris, sparkline** — proyek sudah punya grafik
  SVG animasi (SMIL) dan mesin NEXUS; mengganti hanya menambah beban.
- **Tur lingkaran "intro.js", box-widget ekspansi, chat bot contoh, e-commerce
  contoh (orders, products, invoices), login/register contoh, mailbox, halaman
  data tak nyata** — tidak berguna bagi toko nomor; setiap layar di v16 terhubung
  ke data nyata (mesin dual-store SQLite + MySQL).
- **Layout "boxed", "collapsed sidebar", "fixed footer" bawaan Bootstrap** —
  dibuat ulang native (`sp-fixed-*`, `.sp-boxed`) sebagai *preferensi tampilan*
  per perangkat (`localStorage` `sp.ui.prefs`), bukan mode terpisah.

## Cara verifikasi ulang

```bash
php scripts/sp_qa_nexus.php        # mesin + kontrak berkas (151 PASS)
php scripts/sp_smoke_http.php --base=http://127.0.0.1:8088 --user=… --pass=…   # HTTP nyata (192 PASS)
python3 scripts/sp_kontras_v16.py  # kontras terang + gelap (191 pasangan)
```

Pemetaan berkas terperinci: README.md § Struktur repo. Riwayat lengkap: WORKLOG.md
`## v16.0.0 — IMPERIUM`.
