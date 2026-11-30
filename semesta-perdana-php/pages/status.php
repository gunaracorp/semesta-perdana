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

  <?php /* v8.5.3: PANEL DIAGNOSIS SUMBER DATA — fallback tidak diam-diam lagi.
     Hijau = semua nomor dari MySQL; Merah = CSV 600 + alasan persis + cara betul. */
  $src = $GLOBALS['SP_SRC'] ?? 'csv';
  $err = function_exists('sp_mysql_last_error') ? sp_mysql_last_error() : null;
  $mc  = (array)($GLOBALS['CFG']['mysql'] ?? []);
  $mysqlOk = ($src === 'mysql');
  ?>
  <div class="st-rows reveal" style="margin-bottom:14px;border:1px solid <?= $mysqlOk ? 'rgba(34,197,94,.45)' : 'rgba(239,68,68,.55)' ?>;border-radius:14px;padding:6px 0;background:<?= $mysqlOk ? 'rgba(34,197,94,.06)' : 'rgba(239,68,68,.06)' ?>">
    <div class="st-row" style="border:0">
      <span class="st-comp" style="font-weight:800">SUMBER DATA BERANDA</span>
      <span class="st-val" style="font-weight:800;color:<?= $mysqlOk ? '#22c55e' : '#ef4444' ?>">
        <?= $mysqlOk ? '✅ MySQL — SEMUA ' . fmt_num(count($GLOBALS['INDEX'])) . ' nomor' : '❌ CSV 600 (FALLBACK)' ?>
      </span>
      <span class="st-ok" style="color:<?= $mysqlOk ? '#22c55e' : '#ef4444' ?>"><?= $mysqlOk ? 'OK' : 'GAGAL' ?></span>
    </div>
    <div class="st-row" style="border:0">
      <span class="st-comp">Mode storage (config.php)</span>
      <span class="st-val"><?= e((string)$GLOBALS['CFG']['storage']) ?></span>
      <span class="st-ok"></span>
    </div>
    <div class="st-row" style="border:0">
      <span class="st-comp">Target database (tanpa password)</span>
      <span class="st-val"><?= e(($mc['host'] ?? '') . ':' . (string)($mc['port'] ?? '') . ' · DB ' . ($mc['name'] ?? '') . ' · user ' . ($mc['user'] ?? '')) ?></span>
      <span class="st-ok"></span>
    </div>
    <?php if (!$mysqlOk): ?>
    <div class="st-row" style="border:0">
      <span class="st-comp">Alasan gagal</span>
      <span class="st-val" style="color:#ef4444"><?= e((string)($err ?? 'storage bukan "mysql" di config.php')) ?></span>
      <span class="st-ok"></span>
    </div>
    <div class="st-row" style="border:0">
      <span class="st-comp">Cara memperbaiki</span>
      <span class="st-val" style="text-align:right">
        1) cPanel → MySQL Databases: buat/cek DB + user + password (user WAJIB di-ADD ke DB)<br>
        2) File Manager → config.php: isi 'name', 'user', 'pass' persis sama<br>
        3) phpMyAdmin → impor impor-semua-v8.5.0.sql.gz bila tabel numbers masih 0<br>
        4) Muat ulang halaman ini — harus jadi ✅ hijau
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
</div>
<?php layout_footer($page); ?>
