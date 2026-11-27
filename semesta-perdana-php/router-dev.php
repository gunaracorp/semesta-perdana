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
require __DIR__ . '/index.php';
