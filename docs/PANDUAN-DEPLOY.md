# 📦 PANDUAN DEPLOY SEMESTA PERDANA — dari Nol sampai Online
*(ditulis untuk pemilik awam — dijelaskan seperti dosen ke mahasiswa baru; ikuti urutannya, jangan ada yang dilewati)*

Ada **2 jalur** menuju situs online. Pilih SATU:

| Jalur | Cocok untuk | Waktu | Kesulitan |
|---|---|---|---|
| **A. ZIP sekali-import** | kamu ingin SELESAI hari ini | ±10 menit | ⭐ gampang |
| **B. Git cPanel** (sekali setup) | kamu ingin update berikutnya tinggal 1 klik | ±20 menit sekali saja | ⭐⭐ sedang |

Penting: **database MySQL kamu SUDAH diimpor** → kamu tidak perlu import apa pun lagi.
Bahkan tanpa MySQL pun situs sudah tampil 177.855 nomor, karena paket membawa
`database/numbers.sqlite` (sumber utama) + `data/numbers-full.csv` (jaring). MySQL
kamu otomatis menjadi sumber utama/cadangan sesuai mode yang dipilih (langkah 3).

---

## JALUR A — ZIP SEKALI-IMPORT (10 menit, paling gampang)

1. **Unduh ZIP terbaru** (`semesta-perdana-vX.Y.Z-site.zip`) dari obrolan dengan asisten / rilis.
2. **Login cPanel** → buka **File Manager** → masuk ke folder `public_html`.
3. **Kosongkan public_html** dari percobaan lama: hapus `index.html` bawaan cPanel
   (kalau ada). JANGAN hapus folder yang sudah berisi situs berjalan kecuali memang
   mengganti total.
4. **Upload** ZIP itu ke dalam `public_html` (tombol *Upload* di File Manager; tunggu
   sampai 100% — ukurannya puluhan MB, sabar sedikit).
5. Klik kanan ZIP → **Extract** → pastikan hasilnya berkas-berkas situs LANGSUNG di
   `public_html` (ada `index.php`, ada folder `includes/`). Kalau terlanjur ter-extract
   dalam satu folder dalam, masuk folder itu → **Select All** → **Move** ke `public_html`.
6. **Buat config-local.php** (3 menit — walau MySQL sudah jalan, langkah ini melindungi
   setelanmu dari tertimpa):
   - salin `config-local.php.example` → rename jadi `config-local.php`
   - klik kanan → **Edit**, isi:
     ```php
     <?php
     return array(
       'storage' => 'auto',            // 'mysql' = paksa MySQL; 'auto' = SQLite dulu (disarankan)
       'mysql' => array(
         'host' => 'localhost',
         'port' => 3306,
         'name' => 'semestaperdana_database',
         'user' => 'semestaperdana_database',
         'pass' => 'SANDI-MYSQL-KAMU', // ganti ini saja
       ),
     );
     ```
   - Save. Berkas ini **tidak pernah ditimpa** oleh update manapun, dan tidak bisa
     dibaca orang dari browser (sudah dikunci .htaccess).
7. **Buka situsmu** → beranda harus menampilkan **dari 177.855**. Buka
   `https://domainmu.com/status` → semua komponen hijau.
8. **Buat sandi CMS**: buka `https://domainmu.com/cms` → karena kredensial tidak lagi
   ikut paket, muncul form *Pemasangan pertama* → buat username + password (min. 8
   karakter) → kamu langsung masuk dashboard.

SELESAI. ✅

---

## JALUR B — GIT CPANEL (sekali setup ±20 menit, update berikutnya 1 klik)

### 0. Paham dulu 4 istilah (bahasa manusia)
- **Git** = "mesin riwayat" untuk kode: setiap perubahan tersimpan sebagai *commit*
  dengan nomor unik — bisa mundur kapan pun, tidak ada lagi "file final-FINAL-revisi3.zip".
- **GitHub** = "gudang" online tempat riwayat itu disimpan (repo kamu:
  `github.com/gunaracorp/semesta-perdana`).
- **Push** = asisten (aku) mengirim versi baru ke gudang. **Pull / Update from Remote**
  = hosting-mu menarik versi terbaru dari gudang ke `public_html`.
- **Token** = "kata sandi khusus" agar hosting berhak menarik/mendorong ke gudangmu.

### 1. Pastikan fitur Git ada di cPanel
Login cPanel → cari kotak **Git Version Control** (bagian *Files*).
- ADA → lanjut langkah 2.
- TIDAK ADA → minta hosting mengaktifkan (`cPanel >> Git Version Control` butuh
  feature "Git" diaktifkan oleh provider), ATAU pakai **Jalur A (ZIP)** — hasilnya sama.
- ALTERNATIF tanpa fitur: buka **Terminal** di cPanel dan ketik:
  ```bash
  cd ~ && git clone https://github.com/gunaracorp/semesta-perdana.git repo-semesta
  ```
  lalu tetap ikuti langkah 4 & 5 (deploy pertama manual: salin isi repo ke public_html
  dengan File Manager, atau minta bantuan asisten).

### 2. Buat token GitHub (sekali, ±2 menit)
1. Buka `github.com` → login → klik foto profil → **Settings**.
2. Scroll ke bawah → **Developer settings** → **Personal access tokens** →
   **Tokens (classic)** → **Generate new token (classic)**.
3. Isi: *Note* = `cpanel-semestaperdana`; *Expiration* = **No expiration** (atau 1 tahun);
   centang **repo** (paling atas).
4. **Generate token** → SALIN kode `ghp_....` yang muncul SEKALI (simpan di catatan
   pribadi; GitHub tidak menampilkannya lagi).

### 3. Clone repo di cPanel
1. cPanel → **Git Version Control** → tombol **Clone or Manage**.
2. Isi:
   - **Clone URL**: `https://github.com/gunaracorp/semesta-perdana.git`
   - **Repository Path**: `/home/USERNAMEcpanel/repo-semesta`
     (ganti USERNAMEcpanel dengan milikmu; ini folder gudang kodenya, BUKAN public_html)
3. Klik **Clone**. (Repo ini publik — tidak butuh token untuk menarik; token dipakai
   kalau repo dibuat privat nanti.)

### 4. Tekan "Update from Remote" (= deploy otomatis)
1. Di daftar repository, klik **Manage** → di tab *Deploy* klik
   **Update from Remote** / **Deploy HEAD Commit**.
2. cPanel menjalankan `.cpanel.yml` milik repo secara otomatis: menyalin seluruh situs
   + database ke `public_html`, membersihkan berkas pengembangan, dan **menyisakan
   `config-local.php` serta `data/cms_auth.php` milikmu apa adanya** (tidak pernah
   ditimpa/dihapus).
3. Pesan sukses terakhir akan menyebut nomor versi, mis. `Deploy SEMESTA PERDANA v11.6.0 ...`.

### 5. config-local.php + CMS (sama seperti Jalur A langkah 6 & 8)
Lakukan SEKALI. Setelah itu tidak pernah tersentuh lagi walau deploy seratus kali.

### 6. Alur HARIAN setelah ini (30 detik)
1. Kamu minta perubahan → aku kerjakan → aku **push** ke GitHub (riwayat + CI hijau).
2. Kamu: cPanel → Git Version Control → **Manage** → **Update from Remote**.
3. Situs live terbaru. Selesai — tidak ada upload-unggah file manual lagi.

---

## ✅ CHECKLIST VERIFIKASI AKHIR (5 cek, 2 menit)

| # | Cek | Hasil benar |
|---|---|---|
| 1 | Buka beranda | hero menulis **dari 177.855** — TANPA banner oranye peringatan |
| 2 | `/status` | Semua komponen hijau, sumber data = `sqlite`/`mysql` (bukan `csv`) |
| 3 | `/katalog` → dropdown **Posisi** pilih *Belakang* + q=`88` | muncul ±7.793 nomor ekor 88 |
| 4 | Dropdown **Per halaman** = 96 | 96 kartu per halaman |
| 5 | `/cms` | login (atau pemasangan pertama) sukses, dashboard terbuka |

---

## 🔐 2FA, KUNCI LAYAR & MODE PEMELIHARAAN (sejak v16.0.0)

Tiga pelindik baru ada di **CMS › Sandi & Keamanan** dan **CMS › Log & Pemeliharaan**.
Semuanya memakai berkas yang sudah ada (`config.php`, `data/cms_auth.php`) —
tidak ada yang perlu disetel ulang setelah deploy.

**Mengaktifkan 2FA (sekali per HP):**
1. Buka *CMS › Sandi & Keamanan › Verifikasi dua langkah* → **Buat rahasia & mulai**.
2. Pindai QR dengan Google Authenticator / Authy / 1Password (atau ketik kode manual).
3. Masukkan kode 6 digit yang muncul → **Aktifkan 2FA**. Mulai sekarang login = sandi + kode.

### Lupa 2FA / HP hilang
Jalan pulihnya lewat FTP atau File Manager cPanel (sandi CMS tetap yang lama):
1. Unduh dulu `data/cms_auth.php` sebagai cadangan.
2. Hapus **hanya** baris `'totp_secret' => '…'` dan `'totp_aktif' => 1,` (atau ubah angkanya menjadi `0`).
   Jangan sentuh baris `'user'` dan `'hash'` — itu sandi CMS-mu.
3. Simpan, unggah, masuk seperti biasa (hanya sandi), lalu buat rahasia baru di CMS.
   CMS sendiri tidak menyediakan tombol "matikan tanpa sandi" — itu disengaja.

**Kunci layar:** setelah N menit tanpa aktivitas (default 15; `0` = mati) CMS menampilkan layar
kunci — sesi tetap aman, ketik sandi CMS untuk melanjutkan, atau **Keluar** bila memang ingin
keluar. Cocok untuk komputer toko yang dipakai bergantian.

**Mode pemeliharaan:** nyalakan dari *CMS › Log & Pemeliharaan* saat memperbaiki sesuatu.
Pengunjung melihat halaman "Sedang Perawatan" (HTTP 503 + Retry-After, jadi mesin pencari
diminta kembali — bukan menghapus indeks). **`/cms`, nametag, karyawan-stok tetap bisa dibuka**
supaya kamu bisa mematikannya. Lupa mematikan? Edit `config.php`: cari blok `'maintenance'` dan
ubah `'aktif' => 1` menjadi `'aktif' => 0`.

---

## 🚨 TROUBLESHOOTING (gejala → obat)

| Gejala | Penyebab | Obat |
|---|---|---|
| Banner oranye "MODE DARURAT 600" di beranda | deploy belum jalan / `database/` & `data/numbers-full.csv` tidak ada di public_html | Jalur A: extract ulang ZIP utuh. Jalur B: tekan Update from Remote. Lalu cek `/status` |
| `/status` sumber = `csv` | ketiga sumber utama gagal | sama dengan atas |
| Situs 404 / halaman cPanel bawaan | ZIP ter-extract dalam subfolder, atau `index.html` lama masih ada | pindahkan isi ke `public_html`, hapus `index.html` |
| Halaman putih / error PHP | versi PHP terlalu tua/baru | cPanel → **Select PHP Version** → **PHP 8.3** (hindari 8.5 — pdo_mysql belum tersedia) |
| `/status` bilang pdo_sqlite tidak ada | ekstensi SQLite mati | Select PHP Version → centang `pdo_sqlite`; atau set `'storage' => 'mysql'` di config-local.php |
| `/status`: "Driver pdo_mysql tidak tersedia" | hosting memakai PHP 8.5 | Select PHP Version → **PHP 8.3** → centang `pdo_mysql` |
| Login CMS gagal setelah deploy lama | sandi lama tertimpa berkas repo versi lama | sekarang sudah tidak mungkin (v11.2.1); kalau terjadi: hapus `data/cms_auth.php` via File Manager → buka `/cms` → form pemasangan pertama muncul |
| Update from Remote gagal auth | repo dibuat privat & token tidak dipakai | pakai Clone URL berformat `https://USERNAME:ghp_TOKEN@github.com/gunaracorp/semesta-perdana.git` (token baru) |
| Beranda baru tidak berubah setelah deploy | cache browser / service worker | hard refresh: **Ctrl+Shift+R** (HP: buka tab penyamaran) |

---

## 📚 GLOSARIUM
- **cPanel** — papan kontrol hosting dari penyedia (tempat File Manager, Git, phpMyAdmin).
- **public_html** — folder yang dibaca browser sebagai situsmu.
- **Repo** — gudang kode+riwayat (di GitHub). **Clone** — menyalin repo ke hosting.
- **Commit** — satu "_snapshot" perubahan bernomor. **Push** — kirim ke GitHub.
- **Deploy** — proses menaruh versi terbaru ke public_html (otomatis via `.cpanel.yml`).
- **config-local.php** — berkas setelan rahasia milikmu (sandi MySQL); tidak pernah ikut deploy.
- **SQLite** — "database dalam satu file" (`database/numbers.sqlite`) yang ikut paket —
  itulah sebabnya ZIP bisa jalan tanpa MySQL sama sekali.
- **IndexNow key** — kunci publik agar mesin cari (Bing dkk.) cepat tahu halaman baru.

*Panduan ini sinkron dengan `docs/CONFIG-LOCAL.md`, `docs/mysql-mode.md`, dan
WORKLOG.md. Diperbarui di v11.2.1.*
