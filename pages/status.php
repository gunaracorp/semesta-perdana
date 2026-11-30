<?php
/* Halaman: Status layanan (/status) — v4.34.0 Hari 34
   Semua angka diambil dari kondisi nyata aplikasi (bukan klaim):
   versi, PHP, jumlah nomor per status, sinkronisasi data (mtime CSV),
   kanal WA & bahasa aktif. Riwayat uptime 30 hari menunggu integrasi
   pemantauan eksternal — ditandai jujur, tidak di-rekayasa. */
$page = [
    'title' => 'Status Layanan', 'desc' => t('stat.sub'),
    'path' => '/status', 'nav' => '', 'body_class' => 'page-status', 'noindex' => true,
];
layout_header($page);
$csv = SP_BASE_DIR . '/data/numbers.csv';
$sync = file_exists($csv) ? date('d-m-Y H:i', (int)filemtime($csv)) : '—';
$cnt = ['AVAILABLE' => 0, 'RESERVED' => 0, 'SOLD' => 0];
foreach ($GLOBALS['INDEX'] as $x) { if (isset($cnt[$x['s']])) $cnt[$x['s']]++; }
?>
<?= page_hero(t('stat.kicker'), t('stat.title'), t('stat.sub'), true) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('stat.title'), '']]) ?>

  <?php /* v10.0.0: PANEL DIAGNOSIS RANTAI SUMBER 4 LAPIS — seluruh keputusan
     data tampil keras: SQLite (utama) → MySQL (opsional) → CSV PENUH 13 kolom
     (jaring pengaman anti-"600", ikut repo) → CSV 600 premium (terakhir).
     Hijau = sumber aktif penuh 177.855; Merah hanya saat CSV 600 final.
     Setiap sumber menampilkan status + alasan manusiawi tanpa kredensial. */
  $src   = $GLOBALS['SP_SRC'] ?? 'csv';
  $why   = $GLOBALS['SP_SRC_WHY'] ?? null;
  $sqErr = $GLOBALS['SP_SQLITE_ERR'] ?? null;
  $cfErr = $GLOBALS['SP_CSVFULL_ERR'] ?? null;
  $myErr = function_exists('sp_mysql_last_error') ? sp_mysql_last_error() : null;
  $mc    = (array)($GLOBALS['CFG']['storage'] === 'mysql' || $GLOBALS['CFG']['storage'] === 'auto' ? ($GLOBALS['CFG']['mysql'] ?? []) : []);
  $total = count($GLOBALS['INDEX']);
  $full  = $total >= 100000; /* dataset penuh? (CSV 600 = false) */
  $okC   = '#22c55e'; $badC = '#ef4444'; $dimC = '#8b93ab'; $warnC = '#f0b429';

  $sqFile = SP_BASE_DIR . '/database/numbers.sqlite';
  $sqInfo = ['ada' => is_file($sqFile), 'kb' => is_file($sqFile) ? (int)(filesize($sqFile) / 1024) : 0];
  $sqVer  = null;
  if ($sqInfo['ada'] && class_exists('PDO') && in_array('sqlite', PDO::getAvailableDrivers(), true)) {
    try {
      $pdoS = new PDO('sqlite:' . $sqFile, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
      $q = $pdoS->query("SELECT v FROM meta WHERE k='version'");
      $sqVer = $q ? $q->fetchColumn() : false;
    } catch (Throwable $e) { $sqVer = false; }
  }
  $sqOk    = ($src === 'sqlite');
  $myOk    = ($src === 'mysql');
  $cfOk    = ($src === 'csv-full');
  $csvLast = ($src === 'csv');
  $srcName = ['sqlite' => 'SQLite', 'mysql' => 'MySQL', 'csv-full' => 'CSV Penuh (13 kolom)', 'csv' => 'CSV'][$src] ?? $src;
  $sqState = $sqOk ? 'AKTIF' : ($sqErr !== null ? 'DILEWATI' : ($GLOBALS['CFG']['storage'] === 'csv' ? 'DIKONFIGURASI MATI' : 'DILEWATI'));
  ?>
  <div class="st-rows reveal" style="margin-bottom:14px;border:1px solid <?= $full ? 'rgba(34,197,94,.45)' : 'rgba(239,68,68,.55)' ?>;border-radius:14px;padding:6px 0;background:<?= $full ? 'rgba(34,197,94,.06)' : 'rgba(239,68,68,.06)' ?>">
    <div class="st-row" style="border:0">
      <span class="st-comp" style="font-weight:800">SUMBER DATA BERANDA</span>
      <span class="st-val" style="font-weight:800;color:<?= $full ? $okC : $badC ?>">
        <?= $full
          ? '✅ ' . $srcName . ' — SEMUA ' . fmt_num($total) . ' nomor (PENUH)'
          : '❌ CSV ' . fmt_num($total) . ' (FALLBACK) — dataset penuh tidak terpakai' ?>
      </span>
      <span class="st-ok" style="color:<?= $full ? $okC : $badC ?>"><?= $full ? 'OK' : 'GAGAL' ?></span>
    </div>
    <div class="st-row" style="border:0">
      <span class="st-comp">Mode storage (config.php)</span>
      <span class="st-val"><?= e((string)$GLOBALS['CFG']['storage']) ?> — rantai: SQLite → MySQL → CSV penuh → CSV 600</span>
      <span class="st-ok"></span>
    </div>
    <?php /* --- baris 1: SQLite --- */ ?>
    <div class="st-row" style="border:0">
      <span class="st-comp">① SQLite penuh — database/numbers.sqlite</span>
      <span class="st-val" style="color:<?= $sqOk ? $okC : ($sqErr ? $warnC : $dimC) ?>">
        <?= $sqOk
          ? '✅ AKTIF — ' . fmt_num($total) . ' baris · skema meta v9'
          : ($sqInfo['ada']
            ? '⚠ ' . $sqState . ' · file ada (' . fmt_num($sqInfo['kb']) . ' KB · versi skema ' . ((string)$sqVer === false ? 'TIDAK ADA (bukan v9)' : e((string)$sqVer)) . ')'
              . ($sqErr ? ' · ' . e($sqErr) : '')
            : '⚠ ' . $sqState . ' · file tidak ada — jalankan: php scripts/sp_build_sqlite_v9.php') ?>
      </span>
      <span class="st-ok" style="color:<?= $sqOk ? $okC : ($sqErr ? $warnC : $dimC) ?>"><?= $sqOk ? 'OK' : 'SKIP' ?></span>
    </div>
    <?php /* --- baris 2: MySQL --- */ ?>
    <div class="st-row" style="border:0">
      <span class="st-comp">② MySQL — <?= e(($mc['host'] ?? '') . ' · DB ' . ($mc['name'] ?? '—') . ' · user ' . ($mc['user'] ?? '—')) ?></span>
      <span class="st-val" style="color:<?= $myOk ? $okC : (($GLOBALS['CFG']['storage'] === 'mysql' || $myErr) ? $warnC : $dimC) ?>">
        <?= $myOk
          ? '✅ AKTIF — ' . fmt_num($total) . ' baris'
          : ($GLOBALS['CFG']['storage'] === 'mysql'
            ? '⚠ dipaksa mode mysql namun gagal · ' . e((string)($myErr ?? 'tidak diketahui'))
            : ($myErr ? '⚠ opsional · ' . e($myErr) : 'opsional — dilewati (SQLite sudah memenuhi)')) ?>
      </span>
      <span class="st-ok" style="color:<?= $myOk ? $okC : $dimC ?>"><?= $myOk ? 'OK' : 'SKIP' ?></span>
    </div>
    <?php /* --- baris 3 (v10): CSV penuh --- */ ?>
    <div class="st-row" style="border:0">
      <span class="st-comp">③ CSV penuh 13 kolom — data/numbers-full.csv (jaring pengaman)</span>
      <span class="st-val" style="color:<?= $cfOk ? $okC : ($cfErr ? $warnC : $dimC) ?>">
        <?= $cfOk
          ? '✅ AKTIF — ' . fmt_num($total) . ' baris · skema 13 kolom v9 (anti "600")'
          : ($GLOBALS['CFG']['storage'] === 'sqlite' && $sqOk
            ? 'siaga (tidak dipakai)'
            : '⚠ ' . e((string)($cfErr ?? 'siaga — tidak dipakai'))) ?>
      </span>
      <span class="st-ok" style="color:<?= $cfOk ? $okC : $dimC ?>"><?= $cfOk ? 'OK' : 'SIAGA' ?></span>
    </div>
    <?php /* --- baris 4: CSV 600 --- */ ?>
    <div class="st-row" style="border:0">
      <span class="st-comp">④ CSV premium 600 — data/numbers.csv (fallback terakhir)</span>
      <span class="st-val" style="color:<?= $csvLast ? $badC : $dimC ?>">
        <?= $csvLast ? '❌ DIPAKAI — hanya ' . fmt_num($total) . ' nomor' : 'siaga (tidak dipakai)' ?>
      </span>
      <span class="st-ok" style="color:<?= $csvLast ? $badC : $dimC ?>"><?= $csvLast ? 'AKTIF' : 'SIAGA' ?></span>
    </div>
    <?php if (!$full): ?>
    <div class="st-row" style="border:0">
      <span class="st-comp">Alasan jatuh ke fallback</span>
      <span class="st-val" style="color:#ef4444"><?= e((string)($why ?? 'tidak diketahui')) ?></span>
      <span class="st-ok"></span>
    </div>
    <div class="st-row" style="border:0">
      <span class="st-comp">Cara memperbaiki (paling cepat dulu)</span>
      <span class="st-val" style="text-align:right">
        1) Pastikan database/numbers.sqlite ter-upload ke hosting (ada di repo) — tanpa setup apa pun ini sudah cukup<br>
        2) Bila hosting mematikan pdo_sqlite: TIDAK APA-APA — v10 membawa data/numbers-full.csv (177.855 nomor, ikut repo); pastikan berkas itu ter-upload dan mode storage biarkan 'auto'<br>
        3) Bila ingin MySQL live: cPanel → MySQL Databases (user di-ADD ke DB) → impor numbers-mysql-bundle.sql.gz (1 file lengkap v10: skema + 177.855 baris + tabel toko) → isi config.php<br>
        4) Muat ulang halaman ini — baris atas harus ✅ PENUH 177.855. Panel CMS (/cms → Kesehatan) menunjukkan lapisan yang hidup secara real-time
      </span>
      <span class="st-ok"></span>
    </div>
    <?php endif; ?>
  </div>

  <div class="st-rows reveal">
    <?php foreach ([
        [t('stat.comp_web'), PHP_OS_FAMILY . ' · ' . phpversion()],
        [t('stat.comp_data'), fmt_num(count($GLOBALS['INDEX'])) . ' nomor · ' . $cnt['AVAILABLE'] . ' ' . t('statuses.AVAILABLE')],
        /* v4.43.0 (Hari 43): sinkronisasi kini dengan umur + sidik jari sumber */
        [t('stat.comp_sync'), $sync . ' · ' . (sp_data_freshness()['age'] < 1 ? t('fresh.now') : t('fresh.ago', ['m' => fmt_num(sp_data_freshness()['age'])])) . ' · sha ' . sp_data_freshness()['sha']],
        [t('stat.comp_wa'), '+' . $GLOBALS['CFG']['wa_admin']],
        [t('stat.comp_lang'), count($GLOBALS['CFG']['langs_enabled']) . ' bahasa'],
        [t('stat.comp_ver'), 'v' . $GLOBALS['CFG']['app_version']],
    ] as [$comp, $val]): ?>
    <div class="st-row">
      <span class="st-comp"><?= e($comp) ?></span>
      <span class="st-val"><?= e($val) ?></span>
      <span class="st-ok"><?= e(t('stat.ok')) ?></span>
    </div>
    <?php endforeach; ?>
  </div>

  <p class="m-note" style="margin-top:16px"><?= e(t('stat.note')) ?></p>
  <p class="m-note" style="margin-top:6px">Kelola situs tanpa sentuh kode: <a href="<?= e(url('/cms')) ?>" style="color:var(--acc2)">Panel CMS Perdana</a> (login pemilik).</p>
</div>
<?php layout_footer($page); ?>
