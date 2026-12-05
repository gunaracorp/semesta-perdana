<?php
/* Halaman: Admin — Panel Kesehatan Data (Worklog 99 Hari 1, v4.1.0)
   Statistik sinkronisasi inventaris: total, umur data, per operator/status,
   rentang harga, berkas data, versi aplikasi. Tanpa data pribadi siapa pun.
   v4.85.0 (Hari 85): GATE — /admin hanya bila config.admin_key terpasang dan
   cocok (?key=… / POST key). Kosong/salah → 404 (fail-closed). Tanpa session. */
$spAk = (string)($GLOBALS['CFG']['admin_key'] ?? '');
if ($spAk === '' || !hash_equals($spAk, (string)($_GET['key'] ?? $_POST['key'] ?? ''))) {
    http_response_code(404);
    require SP_BASE_DIR . '/pages/404.php';
    return;
}

/* v4.44.0 (Hari 44): aksi booking — PRG (Post-Redirect-Get); kunci ikut redirect */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['bk_action'])) {
    $act = (string)$_POST['bk_action'];
    if ($act === 'add' && isset($_POST['bk_num'], $_POST['bk_wa'])) {
        $n = preg_replace('/\D/', '', (string)$_POST['bk_num']);
        $wa = preg_replace('/\D/', '', (string)$_POST['bk_wa']);
        if ($n !== '' && $wa !== '') sp_booking_add($n, $wa, (int)($_POST['bk_hours'] ?? 48));
    } elseif ($act === 'release' && isset($_POST['bk_rel'])) {
        sp_booking_release((string)$_POST['bk_rel']);
    }
    header('Location: ' . url('/admin') . '?key=' . rawurlencode($spAk) . '#booking');
    exit;
}

/* v11.5.0 ROBOT SEO: tombol PING SEKARANG — PRG (Post-Redirect-Get) seperti booking */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['seo_action'])) {
    require_once SP_BASE_DIR . '/includes/sp_seo_robot.php';
    sp_seo_robot_run(true);
    header('Location: ' . url('/admin') . '?key=' . rawurlencode($spAk) . '#seo');
    exit;
}

$page = [
    'title' => t('admin.title'), 'desc' => t('admin.sub'), 'path' => '/admin',
    'nav' => '', 'body_class' => 'page-admin', 'noindex' => true,
];
layout_header($page);
$CFGg = $GLOBALS['CFG'];
/* v14.0.0 NEXUS COMMAND: kartu radar mini — grafik 14 hari + skor kesehatan
   + kehadiran hari ini. Baca-saja; semua angka nyata dari mesin internal.
   Skor dihitung di kartu (butuh $total/$avail yang terisi setelah loop bawah). */
$spNxAda = false;
if (is_file(SP_BASE_DIR . '/includes/sp_nexus.php')) {
    require_once SP_BASE_DIR . '/includes/sp_nexus.php';
    require_once SP_BASE_DIR . '/includes/sp_aura.php';
    $spNxAda = true;
    $spNxSer = sp_nexus_sales_series(14);
    require_once SP_BASE_DIR . '/includes/sp_absensi.php';
    $spDayNx = sp_abs_day(date('Y-m-d'));
    $spTotAu = 0; $spHAu = 0;
    foreach ($spDayNx as $dAu) { if ((int)$dAu['aktif'] !== 1) continue; $spTotAu++; if (($dAu['status'] ?? '') === 'HADIR') $spHAu++; }
    $spHariPenjualan = 0;
    if (function_exists('sp_fin_report_harian')) {
        $spHari = sp_fin_report_harian(date('Y-m-d'));
        $spHariPenjualan = (int)($spHari['penjualan'] ?? 0);
    }
    $spSer7 = array_slice(array_column($spNxSer, 'penjualan'), -7);
    $spRata7 = count($spSer7) ? array_sum($spSer7) / 7 : 0.0;
}
/* v5.1.0 fix: pakai $INDEX (bukan sp_load_numbers) — baris INDEX punya cats &
   op siap pakai. Sebelumnya $x['cats'] dibaca dari baris CSV mentah yang TIDAK
   punya kunci itu → "Stok per kategori" selalu kosong sejak v4.50.0. */
$nums = $GLOBALS['INDEX'];
$total = count($nums);
$prices = [];
$perOp = [];
$perSt = [];
$perCat = [];   /* v4.50.0 (Hari 50): stok per kategori */
foreach ($nums as $x) {
    $prices[] = $x['p'];
    $op = $x['op'];
    $perOp[$op] = ($perOp[$op] ?? 0) + 1;
    $perSt[$x['s']] = ($perSt[$x['s']] ?? 0) + 1;
    foreach ($x['cats'] as $cc) {
        if (!isset($perCat[$cc])) $perCat[$cc] = ['total' => 0, 'avail' => 0, 'sold' => 0];
        $perCat[$cc]['total']++;
        if ($x['s'] === 'AVAILABLE') $perCat[$cc]['avail']++;
        if ($x['s'] === 'SOLD') $perCat[$cc]['sold']++;
    }
}
uksort($perCat, function ($a, $b) { return t('cats.' . $a) <=> t('cats.' . $b); });
sort($prices);
$min = $total ? $prices[0] : 0;
$max = $total ? $prices[$total - 1] : 0;
$med = $total ? $prices[(int)floor(($total - 1) / 2)] : 0;
/* v5.1.0: mode MySQL — umur data dari MAX(updated_at) database, bukan mtime CSV */
$mt = null; $age = null;
if (($CFGg['storage'] ?? 'csv') === 'mysql' && function_exists('sp_mysql_info') && ($mInfo = sp_mysql_info())) {
    $mt = $mInfo['synced'] !== '' ? strtotime($mInfo['synced']) : null;
    $age = $mt ? max(0, (int)floor((time() - $mt) / 86400)) : null;
} else {
    $mt = @filemtime(SP_BASE_DIR . '/data/numbers.csv');
    $age = $mt ? max(0, (int)floor((time() - $mt) / 86400)) : null;
}
$fhist = SP_BASE_DIR . '/data/price-history.json';
$histOk = is_readable($fhist);
ksort($perOp);
?>
<?= page_hero(t('admin.kicker'), t('admin.title'), t('admin.sub'), true) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('admin.title'), '']]) ?>
  <div class="m-meta reveal">
    <div><?= e(t('admin.total')) ?><b><?= number_format($total, 0, ',', '.') ?></b></div>
    <div><?= e(t('admin.age')) ?><b><?= $age === null ? '—' : e((string)$age) . ' hari' ?></b></div>
    <div><?= e(t('admin.updated')) ?><b><?= $mt ? e(date('d-m-Y H:i', $mt)) : '—' ?></b></div>
    <div><?= e(t('admin.version')) ?><b>v<?= e($CFGg['app_version'] ?? '4.0.0') ?></b></div>
    <div><?= e(t('admin.range')) ?><b><?= $total ? e(fmt_idr($min)) . ' – ' . e(fmt_idr($max)) : '—' ?></b></div>
    <div>Median<b><?= $total ? e(fmt_idr($med)) : '—' ?></b></div>
    <div><?= e(t('admin.files')) ?> · numbers.csv<b><?= e(t('admin.ok')) ?></b></div>
    <div><?= e(t('admin.files')) ?> · price-history.json<b><?= $histOk ? e(t('admin.ok')) : e(t('admin.no')) ?></b></div>
    <?php /* v4.61.0 (Hari 61): lapisan DB opsional — paritas csv↔sqlite dipantau */ $dbSt = sp_db_stats(); ?>
    <div>Lapisan DB (v4.61.0)<b><?= e($dbSt['sumber'] === 'sqlite' ? 'SQLite aktif · ' . number_format($dbSt['total'], 0, ',', '.') : 'CSV (fallback)') ?></b></div>
    <?php /* v5.1.0: sumber data aktif — CSV 600 premium atau MySQL seluruh dataset */ ?>
    <div>Sumber data (v5.1.0)<b><?php
        if (($CFGg['storage'] ?? 'csv') === 'mysql' && ($mInfo2 = sp_mysql_info())) {
            echo e('MySQL · ' . number_format($mInfo2['total'], 0, ',', '.') . ' nomor · ' . number_format($mInfo2['avail'], 0, ',', '.') . ' tersedia');
        } elseif (($CFGg['storage'] ?? 'csv') === 'mysql') {
            echo e('MySQL GAGAL — fallback CSV (cek log di bawah)');
        } else {
            echo e('CSV · ' . number_format(count($nums), 0, ',', '.') . ' premium');
        }
    ?></b></div>
  </div>

  <?php /* v14.0.0 NEXUS COMMAND — radar mini (grafik 14 hari + skor + kehadiran) */ if ($spNxAda):
    $spSkor = sp_aura_skor($spTotAu > 0 ? 100 * $spHAu / $spTotAu : 0.0, $spHariPenjualan, $spRata7, $total > 0 ? 100 * $avail / $total : 0.0);
  ?>
  <div class="reveal" style="margin-top:22px">
    <h4 style="font-size:.78rem;letter-spacing:2px;text-transform:uppercase;color:var(--acc);margin-bottom:12px">⌘ Nexus radar — 14 hari terakhir</h4>
    <div style="display:grid;grid-template-columns:1fr auto;gap:16px;align-items:center">
      <div style="color:var(--acc)">
        <?= sp_nexus_svg_area($spNxSer, 560, 130, 'nxadmin') ?>
        <p class="m-note" style="margin:4px 0 0">7 hari terakhir: Rp <?= number_format((int)array_sum($spSer7), 0, ',', '.') ?> · penjualan hari ini Rp <?= number_format($spHariPenjualan, 0, ',', '.') ?></p>
      </div>
      <span style="color:var(--acc2)"><?= sp_nexus_svg_donut((int)$spSkor['skor'], 104, 'nxadskr', 'currentColor', 'sehat') ?></span>
    </div>
    <div class="m-meta" style="margin-top:10px">
      <div>Kehadiran hari ini<b><?= $spTotAu > 0 ? $spHAu . '/' . $spTotAu : '—' ?></b></div>
      <div>Skor kesehatan toko<b><?= (int)$spSkor['skor'] ?>/100</b></div>
      <div>Pilar kehadiran<b><?= (int)$spSkor['kehadiran'] ?>%</b></div>
      <div>Pilar penjualan<b><?= (int)$spSkor['penjualan'] ?>%</b></div>
      <div>Pilar stok<b><?= (int)$spSkor['stok'] ?>%</b></div>
    </div>
  </div>
  <?php endif; ?>
  <div class="reveal" style="margin-top:22px">
    <h4 style="font-size:.78rem;letter-spacing:2px;text-transform:uppercase;color:var(--acc);margin-bottom:12px">Kesehatan log (<?= e(date('d-m-Y')) ?>)</h4>
    <?php $logTail = sp_log_tail(5); ?>
    <p class="m-note"><?= count(sp_log_tail(200)) === 0 ? 'Log error kosong — tidak ada kejadian.' : count(sp_log_tail(200)) . ' entri terakhir (maks 200, tanpa data pribadi):' ?></p>
    <?php foreach ($logTail as $ln): ?>
      <div class="st-row"><span class="st-val" style="font-family:ui-monospace,monospace;font-size:.72rem"><?= e($ln) ?></span></div>
    <?php endforeach; ?>
  </div>

  <div class="reveal" style="margin-top:22px">
    <h4 style="font-size:.78rem;letter-spacing:2px;text-transform:uppercase;color:var(--acc);margin-bottom:12px"><?= e(t('ana.title')) ?> (<?= e(t('ana.privacy')) ?>)</h4>
    <?php $vws = sp_views(); arsort($vws); $vws = array_slice($vws, 0, 8, true); $cls = sp_clicks(); arsort($cls); $clsTop = array_slice($cls, 0, 5, true); ?>
    <div class="cat-quick" style="margin-bottom:10px"><?php foreach ($vws as $p => $n): ?>
      <span class="h-chip"><?= e($p) ?> · <?= (int)$n ?></span>
    <?php endforeach; ?></div>
    <?php $shs = sp_share_counts(); ?>
    <p class="m-note" style="font-size:.75rem"><?= e(t('ana.clicks')) ?>: <b><?= number_format(array_sum($cls), 0, ',', '.') ?></b><?php if ($clsTop): ?> — top: <?php
      $i = 0;
      foreach ($clsTop as $cid => $n) { echo '#' . e((string)$cid) . ' ×' . (int)$n; if (++$i < count($clsTop)) echo ', '; }
    ?><?php endif; ?></p>
    <p class="m-note" style="font-size:.75rem">Share dibuka: <?php
      if ($shs) { $i2 = 0; foreach ($shs as $ch => $n2) { echo e($ch) . ' ×' . (int)$n2; if (++$i2 < count($shs)) echo ', '; } } else echo '0';
    ?></p>
  </div>

  <div class="reveal" style="margin-top:22px">
    <h4 style="font-size:.78rem;letter-spacing:2px;text-transform:uppercase;color:var(--acc);margin-bottom:12px"><?= e(t('admin.per_op')) ?></h4>
    <div class="cat-quick"><?php foreach ($perOp as $op => $c): ?>
      <span class="h-chip cur"><?= e($op) ?> · <?= (int)$c ?></span>
    <?php endforeach; ?></div>
  </div>
  <div class="reveal" style="margin-top:22px">
    <h4 style="font-size:.78rem;letter-spacing:2px;text-transform:uppercase;color:var(--acc);margin-bottom:12px"><?= e(t('admin.per_status')) ?></h4>
    <div class="cat-quick"><?php foreach ($perSt as $st => $c): ?>
      <span class="p-chip"><?= e($st) ?> · <?= (int)$c ?></span>
    <?php endforeach; ?></div>
  </div>

  <?php /* v4.50.0 (Hari 50): ringkasan komersial — hanya angka yang benar-benar bisa dihitung dari berkas */
  $bkSemua = sp_bookings_all();
  $bkHariIni = count(array_filter($bkSemua, function ($r) { return isset($r['created']) && date('Ymd', $r['created']) === date('Ymd'); }));
  $bkAktifN = count(sp_bookings_active());
  ?>
  <div class="reveal" style="margin-top:22px">
    <h4 style="font-size:.78rem;letter-spacing:2px;text-transform:uppercase;color:var(--acc);margin-bottom:12px">Ringkasan komersial hari ini (<?= e(date('d-m-Y')) ?>)</h4>
    <div class="m-meta">
      <div>Booking dibuat hari ini<b><?= (int)$bkHariIni ?></b></div>
      <div>Booking aktif (hold berjalan)<b><?= (int)$bkAktifN ?></b></div>
      <div>Nomor terjual (kumulatif sumber)<b><?= (int)($perSt['SOLD'] ?? 0) ?></b></div>
      <div>Nomor tersedia (kumulatif sumber)<b><?= (int)($perSt['AVAILABLE'] ?? 0) ?></b></div>
      <div>Kanal pembayaran<b>QRIS + WhatsApp</b></div>
    </div>
  </div>

  <div class="reveal" style="margin-top:22px">
    <h4 style="font-size:.78rem;letter-spacing:2px;text-transform:uppercase;color:var(--acc);margin-bottom:12px">Stok per kategori</h4>
    <div class="st-rows">
    <?php foreach ($perCat as $cc => $row): ?>
      <div class="st-row">
        <span class="st-comp"><?= e(t('cats.' . $cc)) ?></span>
        <span class="st-val">total <?= (int)$row['total'] ?> · tersedia <?= (int)$row['avail'] ?> · terjual <?= (int)$row['sold'] ?></span>
        <span class="st-ok" style="<?= $row['avail'] === 0 ? 'color:var(--warn,#e0b34c)' : '' ?>"><?= $row['avail'] > 0 ? 'ADA STOK' : 'HABIS' ?></span>
      </div>
    <?php endforeach; ?>
    </div>
  </div>
  <div class="reveal" style="margin-top:22px">
    <h4 style="font-size:.78rem;letter-spacing:2px;text-transform:uppercase;color:var(--acc);margin-bottom:12px">Klik per kode referral (<?= e(date('d-m-Y')) ?>)</h4>
    <?php $refC = sp_ref_counts(); if (!$refC): ?><p class="m-note">Belum ada klik referral.</p><?php endif; ?>
    <div class="cat-quick">
      <?php foreach ($refC as $code => $n): ?>
        <span class="h-chip"><?= e($code) ?> · <?= (int)$n ?></span>
      <?php endforeach; ?>
    </div>
  </div>

  <?php /* v4.44.0 (Hari 44): booking aktif + kedaluwarsa + form hold */
  $bkAktif = sp_bookings_active();
  $bkBekas = max(0, count(sp_bookings_all()) - count($bkAktif));
  ?>
  <div class="reveal" style="margin-top:26px" id="booking">
    <h4 style="font-size:.78rem;letter-spacing:2px;text-transform:uppercase;color:var(--acc);margin-bottom:12px">Booking aktif (hold 24–48 jam)</h4>
    <form method="post" action="<?= e(url('/admin')) ?>" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">
      <input type="hidden" name="bk_action" value="add">
      <input class="select" type="text" name="bk_num" placeholder="Nomor (62…)" maxlength="16" required style="max-width:200px">
      <input class="select" type="text" name="bk_wa" placeholder="WA pembeli (62…)" maxlength="16" required style="max-width:200px">
      <input class="select" type="number" name="bk_hours" value="48" min="24" max="48" title="durasi hold (jam)" style="max-width:110px">
      <button class="btn btn-gold btn-sm" type="submit">Hold</button>
    </form>
    <?php if (!$bkAktif): ?><p class="m-note">Tidak ada booking aktif.</p><?php endif; ?>
    <div class="st-rows">
    <?php foreach ($bkAktif as $r):
        $sisa = max(0, $r['until'] - time());
        $pesan = 'Halo! Nomor ' . fnum($r['n']) . ' sudah kami BOOKING untuk Anda sampai '
            . date('d-m-Y H:i', $r['until']) . ' WIB (' . round($sisa / 3600) . ' jam lagi).'
            . "\nCara bayar: halaman " . canonical_url('/qris') . ' atau lanjut seperti biasa lewat chat ini.'
            . "\n— SEMESTA PERDANA"; ?>
      <div class="st-row">
        <span class="st-comp"><?= e(fnum($r['n'])) ?></span>
        <span class="st-val"><?= e('+' . $r['wa']) ?> · sisa <?= e(floor($sisa / 3600) . 'j ' . floor(($sisa % 3600) / 60) . 'm') ?></span>
        <span style="display:flex;gap:6px;align-items:center">
          <a class="btn btn-gold btn-sm" href="https://wa.me/<?= e($r['wa']) ?>?text=<?= e(rawurlencode($pesan)) ?>" target="_blank" rel="noopener">Konfirmasi WA</a>
          <a class="btn btn-ghost btn-sm" href="<?= e(url('/invoice?n=' . $r['n'] . '&wa=' . $r['wa'])) ?>" target="_blank" rel="noopener">Invoice</a>
          <form method="post" action="<?= e(url('/admin')) ?>" style="display:inline">
            <input type="hidden" name="bk_action" value="release"><input type="hidden" name="bk_rel" value="<?= e($r['n']) ?>">
            <button class="btn btn-ghost btn-sm" type="submit">Lepas</button>
          </form>
        </span>
      </div>
    <?php endforeach; ?>
    </div>
    <p class="m-note"><?= $bkBekas > 0 ? $bkBekas . ' booking kedaluwarsa/lepas — dipangkas otomatis dari berkas.' : 'Kedaluwarsa dipangkas otomatis saat data dibaca.' ?></p>
  </div>

  <?php /* v11.5.0 ROBOT SEO: kartu status + tombol ping manual */ require_once SP_BASE_DIR . '/includes/sp_seo_robot.php'; $spRbTail = sp_seo_robot_log_tail(6); ?>
  <div class="reveal" style="margin-top:22px" id="seo">
    <h4 style="font-size:.78rem;letter-spacing:2px;text-transform:uppercase;color:var(--acc);margin-bottom:12px"><?= e(t('robot.title')) ?></h4>
    <p class="m-note"><?= e(t('robot.desc')) ?></p>
    <form method="post" action="<?= e(url('/admin')) ?>" style="margin:10px 0 12px">
      <input type="hidden" name="seo_action" value="ping">
      <button class="btn btn-gold btn-sm" type="submit"><?= e(t('robot.btn')) ?></button>
    </form>
    <p class="m-note" style="font-size:.75rem"><?= e(t('robot.last')) ?>:</p>
    <div class="st-rows">
      <?php foreach ($spRbTail as $ln): ?>
      <div class="st-row"><span class="st-val" style="font-family:ui-monospace,monospace;font-size:.72rem"><?= e($ln) ?></span></div>
      <?php endforeach; ?>
      <?php if (!$spRbTail): ?><p class="m-note"><?= e(t('robot.never')) ?></p><?php endif; ?>
    </div>
  </div>

  <div class="reveal" style="margin-top:26px">
    <p class="m-note">Pipeline mingguan: scrape → gerbang integritas → finalisasi (validasi + dedup) → premium subset → monitoring. Data disegarkan otomatis oleh GitHub Actions; panel ini hanya membaca berkas data lokal.</p>
  </div>
</div>
<?php layout_footer($page); ?>
