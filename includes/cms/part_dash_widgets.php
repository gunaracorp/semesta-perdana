<?php
/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   includes/cms/part_dash_widgets.php — widget dasbor (pola dashboard
   AdminLTE v4: todo-list + direct-chat + kalender mini; Gentelella
   widgets). Dirender di /cms/dashboard di bawah kartu NEXUS.
   ============================================================ */
require_once SP_BASE_DIR . '/includes/sp_tugas.php';
require_once SP_BASE_DIR . '/includes/sp_kalender.php';
require_once SP_BASE_DIR . '/includes/sp_pesan.php';
$boardD = sp_tugas_board();
$openD = array_merge($boardD['ANTRIAN'] ?? [], $boardD['KERJAKAN'] ?? []);
usort($openD, function ($a, $b) { return array_search($a['prioritas'], ['TINGGI', 'SEDANG', 'RENDAH'], true) <=> array_search($b['prioritas'], ['TINGGI', 'SEDANG', 'RENDAH'], true) ?: strcmp($a['jatuh_tempo'] ?: '9999', $b['jatuh_tempo'] ?: '9999'); });
$openD = array_slice($openD, 0, 8);
$kalD = sp_kalender_bulan(date('Y-m'));
$kontakD = sp_pesan_kontak();
usort($kontakD, function ($a, $b) { return strcmp((string)$b['last_waktu'], (string)$a['last_waktu']); });
$kontakD = array_slice($kontakD, 0, 6);
$uD = function ($p, $qs = '') { return e(sp_cms16_u($p, $qs)); };
?>
<div class="sp-dash-3">
  <div class="cms-card" data-tools="off">
    <h3><?= sp_icon('check-square', 18) ?> Tugas terdekat</h3>
    <ul class="sp-todo">
      <?php if (!$openD): ?><li class="sp-todo-kosong"><b>tidak ada tugas terbuka — semua beres 🎉</b></li><?php endif; ?>
      <?php foreach ($openD as $tD): ?>
      <li>
        <form method="post" action="<?= e(url('/cms/tugas')) ?>" style="display:inline"><input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>"><input type="hidden" name="cms_action" value="tugas_move"><input type="hidden" name="tugas_id" value="<?= (int)$tD['id'] ?>"><input type="hidden" name="status" value="SELESAI"><button class="sp-kb-btn" type="submit" title="Tandai selesai" style="padding:2px 5px"><?= sp_icon('square', 13) ?></button></form>
        <span class="sp-pr sp-pr-<?= e($tD['prioritas']) ?>"><?= e(mb_substr($tD['prioritas'], 0, 1)) ?></span><b title="<?= e($tD['judul']) ?>"><?= e($tD['judul']) ?></b>
        <?php if ($tD['jatuh_tempo'] !== ''): ?><span class="<?= $tD['terlambat'] ? 'sp-kb-late' : '' ?>" style="font-size:.68rem"><?= e(date('d-m', strtotime($tD['jatuh_tempo']))) ?></span><?php endif; ?>
      </li>
      <?php endforeach; ?>
    </ul>
    <div class="nx-qa" style="margin-top:12px"><a class="btn btn-ghost btn-sm" href="<?= $uD('/cms/tugas') ?>">Papan kanban <?= sp_icon('arrow-right', 13) ?></a></div>
  </div>
  <div class="cms-card" data-tools="off">
    <h3><?= sp_icon('calendar', 18) ?> <?= e(sp_kalender_nama_bulan(date('Y-m'))) ?></h3>
    <div class="sp-minical" aria-label="Kalender mini bulan ini">
      <?php foreach (['S', 'S', 'R', 'K', 'J', 'S', 'M'] as $hd): ?><span class="hd"><?= $hd ?></span><?php endforeach; ?>
      <?php foreach ($kalD['grid'] as $cD): ?>
      <span class="<?= $cD['dalam'] ? '' : 'off' ?><?= $cD['ini'] ? ' today' : '' ?><?= $cD['dalam'] && $cD['acara'] ? ' has' : '' ?>" title="<?= e(date('d-m-Y', strtotime($cD['tanggal'])) . ($cD['acara'] ? ' · ' . count($cD['acara']) . ' acara' : '')) ?>"><?= (int)substr($cD['tanggal'], 8, 2) ?></span>
      <?php endforeach; ?>
    </div>
    <div class="nx-qa" style="margin-top:12px"><a class="btn btn-ghost btn-sm" href="<?= $uD('/cms/kalender') ?>">Kalender penuh <?= sp_icon('arrow-right', 13) ?></a></div>
  </div>
  <div class="cms-card" data-tools="off">
    <h3><?= sp_icon('message', 18) ?> Obrolan tim</h3>
    <?php if (!$kontakD): ?><p class="m-note">Belum ada karyawan/pesan — mulai dari tab Absensi › Karyawan.</p><?php else: ?>
    <ul class="sp-todo">
      <?php foreach ($kontakD as $cD): ?>
      <li><a href="<?= $uD('/cms/pesan', 'kid=' . (int)$cD['id']) ?>" style="display:contents"><?= sp_icon('message', 13) ?><b><?= e($cD['nama']) ?></b><span style="font-size:.68rem;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:90px"><?= e($cD['last'] !== '' ? $cD['last'] : '—') ?></span><?= (int)$cD['unread'] > 0 ? '<span class="sp-badge">' . (int)$cD['unread'] . '</span>' : '' ?></a></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <div class="nx-qa" style="margin-top:12px"><a class="btn btn-ghost btn-sm" href="<?= $uD('/cms/pesan') ?>">Buka obrolan <?= sp_icon('arrow-right', 13) ?></a></div>
  </div>
</div>
