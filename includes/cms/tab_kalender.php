<?php
/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   includes/cms/tab_kalender.php — KALENDER OPERASIONAL (pola calendar
   AdminLTE v4 / Gentelella). Dirender pages/cms.php saat tab = kalender.
   Semua acara dari mesin internal: absensi, keuangan, tugas, otomasi WA.
   ============================================================ */
require_once SP_BASE_DIR . '/includes/sp_kalender.php';
$YmK = (string)($_GET['bulan'] ?? date('Y-m'));
if (!sp_kalender_bulan_ok($YmK)) $YmK = date('Y-m');
$calK = sp_kalender_bulan($YmK);
$prevK = date('Y-m', strtotime($YmK . '-01 -1 month'));
$nextK = date('Y-m', strtotime($YmK . '+1 month'));
$tglK = (string)($_GET['tgl'] ?? '');
if ($tglK !== '' && !sp_abs_tgl_ok($tglK)) $tglK = '';
$hariK = $tglK !== '' ? sp_kalender_hari($tglK) : [];
$dowK = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$jenisK = ['jual' => ['Penjualan', '#7c3aed'], 'biaya' => ['Biaya', '#e0526e'], 'hadir' => ['Hadir', '#0b7d4f'], 'alpha' => ['Alpha', '#dc2626'], 'izin' => ['Izin/sakit/cuti', '#2563eb'], 'tugas' => ['Jatuh tempo tugas', '#b45309'], 'wa' => ['Otomasi WA', '#0369a1']];
$stK = $calK['statistik'];
?>
<div class="cms-card" data-tools="off">
  <div class="sp-cal-head">
    <h3><?= sp_icon('calendar', 18) ?> Kalender — <?= e($calK['judul']) ?></h3>
    <div class="sp-cal-nav">
      <a class="btn btn-ghost btn-sm" href="<?= e(sp_cms16_u('/cms/kalender', 'bulan=' . $prevK)) ?>" title="Bulan sebelumnya"><?= sp_icon('chevron-left', 14) ?> <?= e(sp_kalender_nama_bulan($prevK)) ?></a>
      <form method="get" action="<?= e(url('/cms/kalender')) ?>" style="display:flex;gap:6px;align-items:center">
        <?php if (strpos(url('/cms/kalender'), '?') !== false): ?><input type="hidden" name="lang" value="<?= e($LNG['code']) ?>"><?php endif; ?>
        <input class="inp" type="month" name="bulan" value="<?= e($YmK) ?>" aria-label="Pilih bulan" style="max-width:170px">
        <button class="btn btn-ghost btn-sm" type="submit">Tampilkan</button>
      </form>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/kalender')) ?>">Hari ini</a>
      <a class="btn btn-ghost btn-sm" href="<?= e(sp_cms16_u('/cms/kalender', 'export=kalender&bulan=' . $YmK)) ?>" title="Impor ke Google Kalender / Outlook"><?= sp_icon('download', 14) ?> iCal (.ics)</a>
    </div>
  </div>
  <div class="sp-ib-grid">
    <?php
    echo sp_ui_infobox(['t' => 'vio', 'ikon' => 'trending-up', 'label' => 'Penjualan ' . $calK['judul'], 'nilai' => $stK['jual'], 'sub' => (int)$stK['unit'] . ' unit terjual']);
    echo sp_ui_infobox(['t' => 'bad', 'ikon' => 'credit-card', 'label' => 'Biaya', 'nilai' => $stK['biaya'], 'sub' => 'seluruh bulan']);
    echo sp_ui_infobox(['t' => 'ok', 'ikon' => 'clipboard', 'label' => 'Kehadiran', 'teks' => number_format($stK['hadir'], 0, ',', '.') . ' org-hari', 'sub' => (int)$stK['alpha'] . ' alpha']);
    echo sp_ui_infobox(['t' => 'warn', 'ikon' => 'check-square', 'label' => 'Tugas jatuh tempo', 'nilai' => $stK['tugas'], 'sub' => 'ber-tempo bulan ini']);
    ?>
  </div>
  <div class="sp-cal-grid" role="grid" aria-label="Kalender <?= e($calK['judul']) ?>">
    <?php foreach ($dowK as $dw): ?><div class="sp-cal-dow" role="columnheader"><?= e($dw) ?></div><?php endforeach; ?>
    <?php foreach ($calK['grid'] as $cK): ?>
    <div class="sp-cal-day<?= $cK['dalam'] ? '' : ' off' ?><?= $cK['ini'] ? ' today' : '' ?>" role="gridcell" aria-label="<?= e(date('d-m-Y', strtotime($cK['tanggal']))) ?>" data-tanggal="<?= e($cK['tanggal']) ?>">
      <span class="sp-cal-num"><?= (int)substr($cK['tanggal'], 8, 2) ?></span>
      <?php foreach ($cK['acara'] as $evK): if (!$cK['dalam']) break; ?>
      <a class="sp-ev sp-ev-<?= e($evK['jenis']) ?>" href="<?= e(sp_cms16_u('/cms/kalender', 'bulan=' . $YmK . '&tgl=' . $cK['tanggal'])) ?>" title="<?= e(date('d-m-Y', strtotime($cK['tanggal'])) . ' — ' . ($jenisK[$evK['jenis']][0] ?? '') . ': ' . ($evK['detail'] ?? $evK['teks'])) ?>"><?= e($evK['teks']) ?></a>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <div class="sp-cal-legend">
    <?php foreach ($jenisK as $jk): ?><span><i style="background:<?= e($jk[1]) ?>"></i><?= e($jk[0]) ?></span><?php endforeach; ?>
  </div>
  <p class="hint" style="margin-top:10px">Acara dihitung langsung dari mesin absensi, pembukuan, tugas &amp; pengaturan otomasi — bukan entri manual. Berkas <b>iCal</b> bisa diimpor ke Google Kalender/Outlook (acara sepanjang hari, diperbarui saat diunduh ulang).</p>
</div>

<?php if ($tglK !== ''): ?>
<div class="cms-card" data-tools="off">
  <h3><?= sp_icon('calendar', 18) ?> Detail — <?= e(date('l d-m-Y', strtotime($tglK))) ?></h3>
  <?php
  $hrID = ['Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu', 'Sunday' => 'Minggu'];
  $hK = $hrID[date('l', strtotime($tglK))] ?? '';
  ?>
  <p class="hint">Hari <?= e($hK) ?> · <?= count($hariK) ?> acara. Klik acara untuk membuka laporan harianya.</p>
  <?php if (!$hariK): ?><p class="m-note">Tidak ada acara pada tanggal ini.</p><?php else: ?>
  <div style="display:grid;gap:6px">
    <?php foreach ($hariK as $evH): ?>
    <a class="sp-ev sp-ev-<?= e($evH['jenis']) ?>" href="<?= e(url($evH['url'])) ?>" style="font-size:.82rem;padding:6px 12px;max-width:420px"><?= sp_icon('arrow-right', 12) ?> <?= e(($jenisK[$evH['jenis']][0] ?? '') . ' — ' . ($evH['detail'] ?? $evH['teks'])) ?></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>
<div class="cms-card">
  <h3><?= sp_icon('zap', 18) ?> Acara tetap bulan ini</h3>
  <?php $rekK = sp_kalender_rekap_wa($YmK); ?>
  <div class="sp-ib-grid">
    <?php echo sp_ui_infobox(['t' => 'info', 'ikon' => 'zap', 'label' => 'Rekap WhatsApp otomatis', 'teks' => $rekK !== '' ? e(date('d-m-Y', strtotime($rekK))) : 'nonaktif', 'sub' => $rekK !== '' ? 'bulan sebelumnya dikirim ke tiap karyawan + pemilik' : 'nyalakan di CMS › Otomasi 2045']); ?>
    <?php if (function_exists('sp_wa_settings')): $sWK = sp_wa_settings(); echo sp_ui_infobox(['t' => (int)$sWK['sentinel'] === 1 ? 'warn' : 'terang', 'ikon' => 'clock', 'label' => 'Sentinel Pagi', 'teks' => (int)$sWK['sentinel'] === 1 ? e((string)$sWK['jam_sentinel']) : 'mati', 'sub' => (int)$sWK['sentinel'] === 1 ? 'pengingat karyawan belum absen tiap hari' : 'nyalakan di CMS › Otomasi']); endif; ?>
    <?php echo sp_ui_infobox(['t' => 'terang', 'ikon' => 'box', 'label' => 'Restock mingguan', 'teks' => 'rutin', 'sub' => 'tip: buat tugas berulang tiap Senin']); ?>
  </div>
</div>
