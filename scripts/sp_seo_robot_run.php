<?php
/**
 * SEMESTA PERDANA — v11.5.0 ROBOT SEO: runner CLI
 * Jalur: php scripts/sp_seo_robot_run.php [--force]
 * Dipanggil cron mingguan (scripts/sp_seo_robot.sh) atau manual. Bootstrap
 * aplikasi persis index.php (config → helper → i18n) tanpa output web.
 */
if (PHP_SAPI !== 'cli') exit("CLI saja\n");
define('SP_BASE_DIR', dirname(__DIR__));
$CFG = require SP_BASE_DIR . '/config.php';
$GLOBALS['CFG'] = $CFG;
/* v11.5.0: CLI tanpa $_SERVER — pakai canonical_base produksi (URL yang
   diumumkan ke mesin pencari HARUS domain live, bukan localhost) */
$spCan = rtrim((string)($CFG['canonical_base'] ?? ''), '/');
define('SP_BASE_URL', $spCan !== '' ? $spCan : 'http://localhost');
define('SP_BASE_PATH', '');
define('SP_CANONICAL', SP_BASE_URL);
require SP_BASE_DIR . '/includes/helpers.php';
require SP_BASE_DIR . '/includes/sp_db.php';
require SP_BASE_DIR . '/includes/sp_mysql.php';
require SP_BASE_DIR . '/includes/i18n.php';
$LNG = i18n_init($CFG);
$GLOBALS['LNG'] = $LNG;
$GLOBALS['L'] = $LNG['data'];
require SP_BASE_DIR . '/includes/sp_seo_robot.php';

$force = in_array('--force', $argv, true);
$res = sp_seo_robot_run($force);
echo 'ROBOT SEO: ' . ($res['ok'] ? 'OK' : 'GAGAL') . ' · kirim ' . $res['sent'] . ' URL · ' . $res['detail'] . "\n";
exit($res['ok'] ? 0 : 1);
