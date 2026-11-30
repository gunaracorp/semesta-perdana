<?php
/**
 * Router khusus untuk pengujian lokal: php -S 127.0.0.1:8088 router-dev.php
 * Pada shared hosting Apache, peran ini diambil oleh .htaccess —
 * file ini TIDAK dibutuhkan saat deploy.
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $path;
if ($path !== '/' && file_exists($file) && !is_dir($file)) {
    return false; // aset statis (css/js) dilayani langsung
}
/* v7.0.0: SCRIPT_NAME dijaga menunjuk front controller — di PHP CLI server
   SCRIPT_NAME justru berisi path URI (mis. /api/live) sehingga deteksi BASE
   di index.php terdistorsi (BASE='/api') dan URL multi-segmen jadi 404.
   Di Apache/cPanel hal ini tak terjadi: SCRIPT_NAME = '/index.php' alami. */
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
require __DIR__ . '/index.php';
