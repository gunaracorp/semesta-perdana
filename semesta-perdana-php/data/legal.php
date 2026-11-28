<?php
/**
 * Konten legal SEMESTA PERDANA (bilingual: ID + EN).
 * Bahasa lain memakai versi EN + pemberitahuan (lihat sp_legal_content()).
 * Hari 29: privasi · Hari 30: ketentuan.
 * Prinsip konten: sesuai kenyataan — situs ini tidak menyimpan data pribadi di server.
 */
return [

/* ================= Hari 29 (v4.29.0) — Kebijakan Privasi ================= */
'privasi' => [

'id' => [
    'title' => 'Kebijakan Privasi',
    'updated' => '26-12-2026',
    'intro' => 'Kebijakan ini menjelaskan bagaimana SEMESTA PERDANA memperlakukan data Anda, disusun mengikuti prinsip-prinsip UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi (UU PDP). Ringkasnya: situs ini dirancang untuk tidak menyimpan data pribadi Anda di server kami sama sekali.',
    'sections' => [
        ['Prinsip kami: minimalis data', [
            'Kami tidak meminta akun, tidak memakai cookie pelacak, dan tidak menyimpan formulir di server. Semua permintaan pembelian dan konsultasi langsung diarahkan ke WhatsApp, sehingga percakapan berlangsung di dalam aplikasi WhatsApp — bukan di database kami.',
            'Fitur riwayat pencarian, favorit, dan perbandingan nomor berjalan sepenuhnya di perangkat Anda (localStorage peramban). Data tersebut tidak pernah dikirim ke server kami dan hanya Anda yang bisa membacanya.',
            'Kami tidak menjual, menyewakan, atau membagikan data pribadi kepada pihak mana pun untuk tujuan pemasaran.',
        ]],
        ['Data yang dapat diproses', [
            'Data yang Anda ketik sendiri ke WhatsApp (nama, nomor kontak, nomor yang diminati, anggaran). Data ini diproses oleh WhatsApp sesuai kebijakan WhatsApp/Meta, bukan oleh server kami.',
            'Data teknis sementara pada koneksi (log akses standar penyedia hosting seperti alamat IP dan waktu akses). Log semacam ini dikelola penyedia hosting untuk keamanan layanan dan tidak kami gunakan untuk profil pemasaran.',
            'Data preferensi di perangkat Anda: riwayat pencarian (maksimal 10), daftar favorit (maksimal 50), dan daftar perbandingan (maksimal 3) — tersimpan di localStorage peramban sampai Anda menghapusnya.',
        ]],
        ['Dasar pemrosesan (UU PDP)', [
            'Persetujuan: Anda sendiri yang memilih mengirim pesan WhatsApp kepada kami; tanpa itu tidak ada data yang mengalir ke tim kami.',
            'Pelaksanaan layanan: pencarian nomor, pengecekan ketersediaan, dan proses transaksi yang Anda minta.',
            'Kewajiban hukum: apabila di kemudian hari ada ketentuan yang mewajibkan pencatatan transaksi, kami akan memberitahukan sebelum hal itu berlaku.',
        ]],
        ['Hak Anda sebagai subjek data', [
            'UU PDP memberi Anda hak untuk: mengakses data Anda, memperbaiki data yang tidak akurat, mengakhiri pemrosesan, menarik persetujuan, dan mengajukan keberatan.',
            'Karena kami praktis tidak menyimpan data pribadi di server, hampir seluruh kendali ada di tangan Anda: hapus riwayat pencarian, favorit, dan perbandingan langsung dari tombol yang tersedia di situs ini.',
            'Permintaan resmi terkait data (misalnya meminta penghapusan pesan yang pernah dikirim) dapat diajukan melalui WhatsApp admin; kami menanggapi maksimal 3 hari kerja.',
        ]],
        ['Retensi', [
            'Server kami: tidak ada penyimpanan formulir maupun database pelanggan.',
            'Perangkat Anda: preferensi tersimpan sampai Anda menekan tombol "bersihkan" atau menghapus data peramban.',
            'WhatsApp: percakapan tunduk pada retensi dan enkripsi milik WhatsApp (Meta), di luar kendali kami.',
        ]],
        ['Pihak ketiga', [
            'WhatsApp (Meta) — kanal komunikasi pembelian.',
            'Penyedia hosting — Juragan Website (juraganwebsite.web.id) untuk penyajian halaman.',
            'Pusat Perizinan (pusatperizinan.com) — verifikasi dokumen perizinan perusahaan.',
        ]],
        ['Keamanan', [
            'Seluruh lalu lintas situs terenkripsi HTTPS/TLS.',
            'Tidak ada data pribadi yang tersimpan di server, sehingga risiko kebocoran basis data minim.',
            'Kode aplikasi diperiksa dan diperbarui secara rutin; setiap rilis dicatat di changelog publik.',
        ]],
        ['Penanggung jawab & perubahan kebijakan', [
            'Penanggung jawab data: PT Solusi Digital Bisnis Manajemen — Tasikmalaya, Jawa Barat (sejak 2015).',
            'Pertanyaan privasi: hubungi kami melalui WhatsApp di nomor yang tertera pada halaman Kontak.',
            'Bila kebijakan ini berubah, tanggal pembaruan di atas akan disesuaikan dan perubahan penting diumumkan di halaman ini.',
        ]],
    ],
],

'en' => [
    'title' => 'Privacy Policy',
    'updated' => '2026-12-26',
    'intro' => 'This policy explains how SEMESTA PERDANA treats your data, written to follow the principles of Indonesian Law No. 27 of 2022 on Personal Data Protection (UU PDP). In short: this site is designed to store none of your personal data on our servers at all.',
    'sections' => [
        ['Our principle: data minimalism', [
            'We do not ask for accounts, do not use tracking cookies, and do not store forms on our servers. Every purchase and consultation request goes straight to WhatsApp, so the conversation happens inside the WhatsApp app — not in our database.',
            'The search history, favorites, and number-comparison features run entirely on your device (browser localStorage). That data never reaches our servers and only you can read it.',
            'We never sell, rent, or share personal data with anyone for marketing purposes.',
        ]],
        ['Data that may be processed', [
            'Whatever you type into WhatsApp yourself (name, contact number, the number you want, your budget). This is processed by WhatsApp under the WhatsApp/Meta policies, not by our servers.',
            'Temporary technical data on the connection (standard hosting access logs such as IP address and access time). Such logs are managed by the hosting provider for service security and are not used for marketing profiles.',
            'Preference data on your device: search history (max 10), favorites list (max 50), and comparison list (max 3) — stored in your browser localStorage until you clear them.',
        ]],
        ['Legal basis (UU PDP)', [
            'Consent: you choose to message us on WhatsApp; without that, no data ever flows to our team.',
            'Service performance: finding numbers, checking availability, and the transaction you request.',
            'Legal obligation: if a future rule requires transaction records, we will tell you before it takes effect.',
        ]],
        ['Your rights as a data subject', [
            'Under the UU PDP you have the right to: access your data, correct inaccurate data, end processing, withdraw consent, and file an objection.',
            'Because we keep practically no personal data on servers, nearly all control is in your hands: clear the search history, favorites, and comparison list directly from the buttons on this site.',
            'Formal data requests (for example, asking about messages you have sent) can be made via the admin WhatsApp; we respond within 3 working days at most.',
        ]],
        ['Retention', [
            'Our servers: no form storage and no customer database.',
            'Your device: preferences are stored until you press the clear buttons or wipe your browser data.',
            'WhatsApp: conversations follow WhatsApp (Meta) retention and encryption, outside our control.',
        ]],
        ['Third parties', [
            'WhatsApp (Meta) — the purchase communication channel.',
            'Hosting provider — Juragan Website (juraganwebsite.web.id) serving the pages.',
            'Pusat Perizinan (pusatperizinan.com) — verification of company permit documents.',
        ]],
        ['Security', [
            'All site traffic is encrypted over HTTPS/TLS.',
            'No personal data is stored on servers, so the risk of a database leak is minimal.',
            'The application code is reviewed and updated regularly; every release is noted in the public changelog.',
        ]],
        ['Data controller & policy changes', [
            'Data controller: PT Solusi Digital Bisnis Manajemen — Tasikmalaya, West Java (since 2015).',
            'Privacy questions: reach us through WhatsApp at the number shown on the Contact page.',
            'If this policy changes, the update date above will be revised and significant changes will be announced on this page.',
        ]],
    ],
],

],
];
