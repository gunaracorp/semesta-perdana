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
            'Penanggung jawab data: PT Solusi Digital Manajemen Internasional — Tasikmalaya, Jawa Barat (sejak 2015).',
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
            'Data controller: PT Solusi Digital Manajemen Internasional — Tasikmalaya, West Java (since 2015).',
            'Privacy questions: reach us through WhatsApp at the number shown on the Contact page.',
            'If this policy changes, the update date above will be revised and significant changes will be announced on this page.',
        ]],
    ],
],

],

/* ================= Hari 30 (v4.30.0) — Syarat & Ketentuan ================= */
'ketentuan' => [

'id' => [
    'title' => 'Syarat & Ketentuan',
    'updated' => '27-12-2026',
    'intro' => 'Dengan menggunakan situs SEMESTA PERDANA Anda menyetujui ketentuan layanan berikut. Ketentuan ini mengatur cara kami menjual nomor cantik, cara pembayaran berlangsung, serta kebijakan pembatalan dan pengembalian.',
    'sections' => [
        ['Layanan yang kami sediakan', [
            'SEMESTA PERDANA menyajikan katalog nomor cantik beserta pola, harga, dan status ketersediaannya, lalu memandu pembelian melalui WhatsApp.',
            'Status stok diperbarui langsung dari inventaris internal & mitra resmi, dan waktu pembaruan terakhir ditampilkan di halaman katalog. Kami tidak menampilkan nomor yang tidak benar-benar ada di inventaris.',
            'Katalog adalah undangan untuk bertransaksi; terbentuknya pesanan mengikuti konfirmasi ketersediaan oleh tim kami di WhatsApp.',
        ]],
        ['Harga & pembayaran', [
            'Semua harga dalam Rupiah (IDR) dan dapat berubah sewaktu-waktu mengikuti sumber inventaris; harga yang mengikat adalah yang dikonfirmasi tim kami saat pembelian.',
            'Pembayaran saat ini dipandu langsung oleh tim melalui WhatsApp. Integrasi payment gateway resmi akan diaktifkan setelah kredensial tersedia dan diumumkan di situs ini.',
            'Kami tidak pernah meminta pembayaran melalui rekening pribadi yang berbeda dari yang dikonfirmasi oleh tim resmi kami di WhatsApp.',
        ]],
        ['Pembatalan sebelum pembayaran', [
            'Anda dapat membatalkan permintaan nomor kapan saja SEBELUM pembayaran dilakukan, tanpa biaya apa pun, cukup dengan memberi tahu tim kami di WhatsApp.',
            'Reservasi nomor yang belum dibayar akan otomatis dilepas apabila melewati tenggat yang disepakati tim saat reservasi.',
        ]],
        ['Pengembalian & pengembalian dana', [
            'Nomor yang telah dibayar namun GAGAL diregistrasikan ke nama Anda karena kendala operator/sumber akan dikembalikan dana penuhnya ke rekening pengirim, dengan batas waktu pemrosesan 7 hari kerja.',
            'Nomor yang SUDAH berhasil diregistrasikan atau dipindahkan ke nama Anda tidak dapat dikembalikan, karena nomor tersebut sudah menjadi hak Anda dan tidak dapat "dipakai ulang" oleh kami.',
            'Bila nomor ternyata tidak sesuai deskripsi pola/harga di katalog (kelalaian kami), tukar nomor setara atau pengembalian dana penuh ditawarkan — pilih yang Anda kehendaki.',
            'Klaim ketidaksesuaian diajukan maksimal 3 hari setelah penyerahan nomor, disertai bukti pembayaran.',
        ]],
        ['Kewajiban pengguna', [
            'Menggunakan nomor sesuai peraturan operator dan hukum Indonesia; kami tidak bertanggung jawab atas penyalahgunaan nomor setelah serah terima.',
            'Memberikan data pemilik yang benar saat registrasi; kesalahan data dari pengguna dapat menunda proses.',
            'Tidak melakukan scraping/otomasi terhadap situs yang membebani layanan; akses data massal dapat dibatasi.',
        ]],
        ['Batasan tanggung jawab', [
            'Sumber nomor berasal dari mitra resmi; kegagalan pasokan di luar kendali kami (operator, regulasi, mitra) dapat mengembalikan dana tanpa kompensasi tambahan.',
            'Kami tidak menjamin keberuntungan, rezeki, atau hasil tertentu dari penggunaan nomor cantik — makna angka adalah budaya, bukan janji hasil.',
        ]],
        ['Hukum yang berlaku & perubahan', [
            'Ketentuan ini tunduk pada hukum Republik Indonesia; sengketa diselesaikan secara musyawarah terlebih dahulu.',
            'Ketentuan dapat diperbarui; tanggal di atas adalah versi terkini dan perubahan penting diumumkan di halaman ini.',
        ]],
    ],
],

'en' => [
    'title' => 'Terms & Conditions',
    'updated' => '2026-12-27',
    'intro' => 'By using the SEMESTA PERDANA site you agree to the following terms. They govern how we sell beautiful numbers, how payment takes place, and our cancellation and refund policy.',
    'sections' => [
        ['The service we provide', [
            'SEMESTA PERDANA presents a catalog of beautiful numbers with their patterns, prices, and availability, then guides the purchase through WhatsApp.',
            'Stock status is refreshed live from internal inventory and official partners, and the last update time is shown on the catalog page. We never list numbers that are not genuinely in stock.',
            'The catalog is an invitation to transact; an order is formed when our team confirms availability with you on WhatsApp.',
        ]],
        ['Prices & payment', [
            'All prices are in Rupiah (IDR) and may change at any time following the inventory source; the binding price is the one our team confirms at purchase time.',
            'Payment is currently guided directly by our team over WhatsApp. Official payment-gateway integration will be enabled once credentials are available and announced on this site.',
            'We never ask for payment to a personal account different from the one confirmed by our official team on WhatsApp.',
        ]],
        ['Cancellation before payment', [
            'You may cancel a number request at any time BEFORE payment is made, free of charge, simply by telling our team on WhatsApp.',
            'Unpaid reservations are automatically released if they pass the deadline agreed with our team at reservation time.',
        ]],
        ['Returns & refunds', [
            'A number that has been paid for but FAILS to be registered under your name due to operator/source issues is refunded in full to the sending account, processed within 7 working days.',
            'A number that HAS been successfully registered or transferred to your name cannot be returned, because it is already yours and cannot be "reused" by us.',
            'If a number does not match the pattern/price description in the catalog (our mistake), we offer an equal-value swap or a full refund — your choice.',
            'Mismatch claims must be filed within 3 days of handover, with proof of payment attached.',
        ]],
        ['User obligations', [
            'Use the number in line with operator rules and Indonesian law; we are not responsible for misuse after handover.',
            'Provide truthful owner data during registration; user-side data errors can delay the process.',
            'Do not scrape or automate requests against the site in ways that strain the service; bulk data access may be limited.',
        ]],
        ['Limitation of liability', [
            'Numbers come from official partners; supply failures beyond our control (operators, regulation, partners) result in refunds without extra compensation.',
            'We do not guarantee luck, fortune, or any specific outcome from using a beautiful number — number meanings are culture, not promises of results.',
        ]],
        ['Governing law & changes', [
            'These terms are governed by the laws of the Republic of Indonesia; disputes are first resolved by deliberation.',
            'These terms may be updated; the date above marks the current version and significant changes are announced on this page.',
        ]],
    ],
],

],
];
