<?php
/**
 * SEMESTA PERDANA — uji deteksi skema index.php (v5.1.1)
 * Mengekstrak blok "dasar URL" ASLI dari index.php (bukan salinan),
 * lalu menjalankannya di 7 skenario $_SERVER berbeda.
 * Jalankan: php scripts/sp_scheme_test.php  → exit 0 = semua lolos
 */
$src = file_get_contents(__DIR__ . '/../semesta-perdana-php/index.php');
if (!preg_match('#/\* -+ dasar URL -+ \*/(.*?)\$CANON = #s', $src, $m)) {
    fwrite(STDERR, "Blok dasar URL tidak ditemukan di index.php\n");
    exit(1);
}
$block = $m[1];

/* Konstanta tak bisa didefinisi ulang dalam satu proses → satu proses per skenario via self-reexec */
if (isset($argv[1])) {
    $srv = json_decode(base64_decode($argv[1]), true);
    $_SERVER = array_merge($_SERVER, $srv);
    eval($block);
    echo $scheme;
    exit(0);
}

$skenario = [
    ['Dev lokal http (port 8080)',        ['SERVER_PORT' => '8080'], 'http'],
    ['cPanel HTTPS standar (port 443)',   ['SERVER_PORT' => '443', 'HTTPS' => 'on'], 'https'],
    ['HTTPS port 8443',                   ['SERVER_PORT' => '8443', 'HTTPS' => 'on'], 'https'],
    ['Proxy Cloudflare (X-Forwarded-Proto)', ['SERVER_PORT' => '80', 'HTTP_X_FORWARDED_PROTO' => 'https'], 'https'],
    ['LiteSpeed X-Forwarded-Ssl',         ['SERVER_PORT' => '80', 'HTTP_X_FORWARDED_SSL' => 'on'], 'https'],
    ['Proxy eksplisit http',              ['SERVER_PORT' => '80', 'HTTP_X_FORWARDED_PROTO' => 'http'], 'http'],
    ['HTTP murni tanpa proxy',            ['SERVER_PORT' => '80'], 'http'],
];

$gagal = 0;
foreach ($skenario as [$nama, $srv, $harap]) {
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' ' . escapeshellarg(base64_encode(json_encode($srv)));
    $out = trim((string)shell_exec($cmd . ' 2>/dev/null'));
    $ok  = ($out === $harap);
    printf("%-42s → %-5s (harap %-5s) %s\n", $nama, $out ?: '?', $harap, $ok ? '✓' : '✗ GAGAL');
    if (!$ok) $gagal++;
}
printf("\n%s (%d gagal)\n", $gagal === 0 ? 'SEMUA SKENARIO LOLOS' : 'ADA KEGAGALAN', $gagal);
exit($gagal === 0 ? 0 : 1);
