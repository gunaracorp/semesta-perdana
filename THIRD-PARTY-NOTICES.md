# THIRD-PARTY-NOTICES — SEMESTA PERDANA

Pemberitahuan pihak ketiga untuk komponen yang dirujuk atau dibundel di repositori
ini (sejak v16.0.0 "IMPERIUM", 01-01-2027).

## 1. Pola fitur panel yang diadopsi (TANPA kode sumber)

Kit panel v16 (`assets/css/sp-ui.css`, `assets/js/sp-ui.js`, `includes/sp_ui.php`,
`includes/cms/*`) mengadopsi **pola fitur dan pengalaman pakai** dari dua proyek
sumber terbuka berlisensi MIT. **Tidak ada berkas, baris, atau potongan kode** dari
kedua proyek yang disalin atau dibundel — semuanya dibangun ulang secara native
(CSS/JS vanilla) di atas design system proyek ini. Nama proyek disebut sebagai
apresiasi dan kejelasan asal-usul; proyek asli tidak mendukung (endorse) proyek ini.

| Proyek | Lisensi | Hak cipta | Dipakai untuk |
|---|---|---|---|
| **AdminLTE** v4 — <https://adminlte.io/themes/v4/> · <https://github.com/ColorlibHQ/AdminLTE> | MIT | Copyright (c) 2014-2023 ColorlibHQ | Pola tata letak sidebar+navbar, treeview, mode gelap, card-tools, small-box/info-box, timeline, lockscreen, navbar search, notifikasi, tabel, maintenance |
| **Gentelella** — <https://github.com/ColorlibHQ/gentelella> | MIT | Copyright (c) 2014–2026 Aigars Silkalns & Colorlib | Pola kustomisasi tampilan, todo/kanban, kalender, direct chat, profil, invoice, wizard/steps, dropzone, validasi, toast, verify 2FA, file manager |

Pemetaan fitur → implementasi: [docs/ADMINLTE-GENTELLELA.md](docs/ADMINLTE-GENTELLELA.md).

## 2. Komponen berlisensi MIT lain di repositori

| Komponen | Lokasi | Hak cipta | Catatan |
|---|---|---|---|
| **Feather Icons** — <https://feathericons.com> · <https://github.com/feathericons/feathericons> | bentuk ikon SVG di `includes/sp_ui.php` (`sp_ui_icons()`) | Copyright (c) 2013-2023 Cole Bemis | Bentuk garis ikon diadaptasi (path disederhanakan/gabungan) menjadi SVG inline; tanpa berkas font |
| **qrcodejs** — <https://github.com/davidshimjs/qrcodejs> | `assets/js/qrcode.min.js` (dipakai sejak v12.1.0) | Copyright (c) 2012 davidshimjs | Dibundel apa adanya (versi minified) |

## 3. Teks lisensi MIT

Berlaku untuk AdminLTE, Gentelella, Feather Icons, dan qrcodejs — masing-masing
dengan baris hak cipta pada tabel di atas:

```text
The MIT License (MIT)

Copyright (c) <lihat tabel di atas>

Permission is hereby granted, free of charge, to any person obtaining a copy of
this software and associated documentation files (the "Software"), to deal in
the Software without restriction, including without limitation the rights to
use, copy, modify, merge, publish, distribute, sublicense, and/or sell copies of
the Software, and to permit persons to whom the Software is furnished to do so,
subject to the following conditions:

The above copyright notice and this permission notice shall be included in all
copies or substantial portions of the Software.

THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY, FITNESS
FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE AUTHORS OR
COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER LIABILITY, WHETHER
IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM, OUT OF OR IN
CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE SOFTWARE.
```

## 4. Font (tidak dibundel)

Font **Sora** dan **Plus Jakarta Sans** dimuat lewat Google Fonts CDN dengan
lisensi **SIL Open Font License 1.1** — tidak ada berkas font di repositori.

## 5. Kode aplikasi

Kode aplikasi SEMESTA PERDANA (seluruh berkas di luar komponen di atas) milik
**PT Solusi Digital Manajemen Internasional**, Tasikmalaya.
