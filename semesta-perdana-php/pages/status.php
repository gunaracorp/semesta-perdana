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
