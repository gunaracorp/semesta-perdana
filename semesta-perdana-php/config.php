<?php
/**
 * SEMESTA PERDANA — konfigurasi situs
 * Cukup edit file ini sebelum go-live. Tidak ada konfigurasi lain.
 */
return [
    // Versi aplikasi (tampil sebagai chip di footer; catat setiap upgrade di WORKLOG.md)
    'app_version' => '4.14.0',  // Worklog-99 Hari 14 — rilis stabil Fase 1 (28-11-2026)

    // Nama situs (dipakai di title, JSON-LD, footer)
    'site_name' => 'SEMESTA PERDANA',
    'tagline'   => 'Dunia Nomor Cantik dalam Satu Semesta.',

    // Domain final untuk canonical / sitemap / hreflang.
    // Jika masih tahap dev, biarkan kosong ('') — canonical memakai URL saat itu.
    'canonical_base' => 'https://semestaperdana.web.id',

    // GANTI dengan nomor WhatsApp admin asli sebelum go-live (format 62…)
    'wa_admin' => '6281234567890',

    // Jumlah nomor per halaman pada katalog / kategori / operator
    'per_page' => 12,

    // Bahasa default & daftar bahasa aktif (urutan menentukan switcher)
    'default_lang' => 'id',
    'langs_enabled' => ['id', 'en', 'zh', 'ja', 'ko', 'ms', 'ar', 'hi', 'es', 'th'],

    // Mode demo: menampilkan banner + label "inventaris demo".
    // Set false HANYA setelah sumber inventaris resmi terhubung.
    'demo' => true,
];
