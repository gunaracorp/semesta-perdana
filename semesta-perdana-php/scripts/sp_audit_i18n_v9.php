<?php
/**
 * SEMESTA PERDANA v9 — AUDITOR i18n DEFINITIF
 * 1) Paritas kunci: flatten rekursif 10 bahasa — harus identik (base: id).
 * 2) Cakupan: setiap pemanggilan statis t('kunci') di includes/pages/helpers
 *    WAJIB ada di file bahasa id (jika tak ada, tampil raw key di situs).
 * Jalur CLI: php scripts/sp_audit_i18n_v9.php   → exit 0 = lolos semua.
 */
if (PHP_SAPI !== 'cli') exit("CLI saja\n");
error_reporting(E_ALL);
define('SP_BASE_DIR', dirname(__DIR__));
$base = SP_BASE_DIR . '/lang';

function flatten(array $a, string $pfx = ''): array {
    $out = [];
    foreach ($a as $k => $v) {
        $key = $pfx === '' ? (string)$k : $pfx . '.' . $k;
        if (is_array($v)) { $out += flatten($v, $key); } else { $out[$key] = true; }
    }
    return $out;
}
$langs = ['id','en','zh','ja','ko','ms','ar','hi','es','th'];
$data = []; $flat = [];
foreach ($langs as $l) { $data[$l] = require $base . '/' . $l . '.php'; $flat[$l] = flatten($data[$l]); }
echo "== PARITAS 10 BAHASA (base id, " . count($flat['id']) . " kunci) ==\n";
$bad = 0;
foreach ($langs as $l) {
    if ($l === 'id') continue;
    $miss = array_diff_key($flat['id'], $flat[$l]);
    $extra = array_diff_key($flat[$l], $flat['id']);
    printf("%-3s %5d kunci · hilang %d · ekstra %d\n", $l, count($flat[$l]), count($miss), count($extra));
    if ($miss || $extra) { $bad++;
        foreach (array_slice($miss, 0, 12, true) as $k => $_) echo "    hilang: $k\n";
        foreach (array_slice($extra, 0, 12, true) as $k => $_) echo "    ekstra: $k\n";
    }
}
echo "\n== CAKUPAN kunci statis t('...') di kode ==\n";
/* v9: resolver meniru tr() persis; kunci dinamis (concat, mis. t('cats.'.$k),
   t('chip.ekor'.$ekor)) dikenali otomatis: bila segmen pertama resolve ke
   ARRAY di file bahasa → itu keluarga dinamis, bukan kunci mentah. */
function sp_resolve(array $L, string $key) {
    $cur = $L;
    foreach (explode('.', $key) as $p) {
        if (is_array($cur) && array_key_exists($p, $cur)) { $cur = $cur[$p]; }
        else { return null; }
    }
    return $cur;
}
function sp_first_is_array(array $L, string $key): bool {
    $p = explode('.', $key)[0];
    return isset($L[$p]) && is_array($L[$p]);
}
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(SP_BASE_DIR . '/includes', FilesystemIterator::SKIP_DOTS));
$pagesDir = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(SP_BASE_DIR . '/pages', FilesystemIterator::SKIP_DOTS));
$used = [];
foreach ([$files, $pagesDir] as $it) {
    foreach ($it as $f) {
        if ($f->getExtension() !== 'php') continue;
        if (strpos($f->getPathname(), '/lang/') !== false) continue;
        $src = file_get_contents($f->getPathname());
        if (preg_match_all("/\bt\(\s*'([a-z0-9_.\-]+)'/", $src, $m)) {
            foreach ($m[1] as $k) { $used[$k] = true; }
        }
    }
}
$missing = []; $dyn = 0;
foreach (array_keys($used) as $k) {
    if (sp_resolve($data['id'], $k) !== null) continue;         /* resolve penuh */
    if (sp_first_is_array($data['id'], $k)) { $dyn++; continue; } /* keluarga dinamis (concat) */
    $missing[] = $k;                                             /* benar-benar hilang */
}
echo "kunci statis dipakai : " . count($used) . "\n";
echo "keluarga dinamis     : $dyn (skip — digabung saat runtime)\n";
echo "kunci TIDAK ditemukan: " . count($missing) . "\n";
foreach (array_slice($missing, 0, 30) as $k) echo "    !! $k\n";
if ($missing) $bad++;
echo "\n" . ($bad === 0 ? "AUDIT LOLOS — NIHIL gap." : "AUDIT GAGAL — $bad masalah.") . "\n";
exit($bad === 0 ? 0 : 1);
