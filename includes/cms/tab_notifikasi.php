<?php
/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   includes/cms/tab_notifikasi.php — PUSAT NOTIFIKASI (pola navbar
   notifications AdminLTE v4 & halaman notifications Gentelella).
   Dirender pages/cms.php saat tab = notifikasi. Aturan dihitung ulang
   setiap kali halaman dibuka (tanpa cache) — butir yang sudah selesai
   otomatis hilang; "dibaca" disimpan per ID butir.
   ============================================================ */
require_once SP_BASE_DIR . '/includes/sp_notif.php';
$listN = sp_notif_daftar(true); /* paksa hitung ulang: pemilik sedang melihat */
$lihatN = sp_notif_dilihat();
$lvlN = (string)($_GET['lvl'] ?? '');
if (!in_array($lvlN, ['kritis', 'peringatan', 'info', 'sukses'], true)) $lvlN = '';
$hslN = $lvlN === '' ? $listN : array_values(array_filter($listN, function ($n) use ($lvlN) { return $n['level'] === $lvlN; }));
$hitN = ['kritis' => 0, 'peringatan' => 0, 'info' => 0, 'sukses' => 0];
foreach ($listN as $n) $hitN[$n['level']] = ($hitN[$n['level']] ?? 0) + 1;
$belumN = 0; foreach ($listN as $n) if (!isset($lihatN[$n['id']])) $belumN++;
?>
<div class="cms-card" data-tools="off">
  <div class="sp-cal-head" style="margin-bottom:6px">
    <h3><?= sp_icon('bell', 18) ?> Pusat notifikasi — <?= count($listN) ?> butir, <?= (int)$belumN ?> belum dibaca</h3>
    <?php if ($belumN > 0): ?><form method="post" action="<?= e(url('/cms/notifikasi')) ?>"><input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>"><input type="hidden" name="cms_action" value="notif_baca"><input type="hidden" name="notif_id" value="semua"><button class="btn btn-gold btn-sm" type="submit"><?= sp_icon('check', 14) ?> Tandai semua dibaca</button></form><?php endif; ?>
  </div>
  <p class="hint">Bukan spam: setiap butir dihitung dari data nyata (kehadiran, tugas, target, stok, log, cadangan, otomasi, pesan) dan <b>hilang sendiri</b> saat selesai — mis. tugas lewat jatuh tempo lenyap begitu tugas selesai. Tidak ada nama karyawan di sini.</p>
  <div class="sp-filters">
    <a class="sp-chip-btn<?= $lvlN === '' ? ' on' : '' ?>" href="<?= e(url('/cms/notifikasi')) ?>">Semua <span class="sp-badge"><?= count($listN) ?></span></a>
    <?php foreach (sp_notif_level() as $lv => $lb): ?><a class="sp-chip-btn<?= $lvlN === $lv ? ' on' : '' ?>" href="<?= e(sp_cms16_u('/cms/notifikasi', 'lvl=' . $lv)) ?>"><?= e($lb) ?> <span class="sp-badge"><?= (int)$hitN[$lv] ?></span></a><?php endforeach; ?>
  </div>
  <div class="sp-nlist">
    <?php foreach ($hslN as $n): $dibaca = isset($lihatN[$n['id']]); ?>
    <div class="sp-nrow sp-n-<?= e($n['level']) ?><?= $dibaca ? '' : ' is-unread' ?>">
      <span class="sp-n-ico"><?= sp_icon($n['ikon'] ?? 'bell', 18) ?></span>
      <div class="sp-n-body"><b><?= e($n['judul']) ?><?php if (!$dibaca): ?> <span class="sp-badge-soft sp-vio">baru</span><?php endif; ?></b><p><?= e($n['teks']) ?></p></div>
      <div class="sp-n-act">
        <a class="btn btn-ghost btn-sm" href="<?= e($n['url']) ?>">Tindak lanjut <?= sp_icon('arrow-right', 13) ?></a>
        <?php if (!$dibaca): ?><form method="post" action="<?= e(url('/cms/notifikasi')) ?>"><input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>"><input type="hidden" name="cms_action" value="notif_baca"><input type="hidden" name="notif_id" value="<?= e($n['id']) ?>"><button class="sp-kb-btn" type="submit">Dibaca</button></form><?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
    <?php if (!$hslN): ?><p class="m-note" style="padding:14px 0"><?= $listN ? 'Tidak ada notifikasi pada tingkat ini.' : 'Semua aman — tidak ada yang perlu ditindak lanjuti saat ini.' ?></p><?php endif; ?>
  </div>
</div>
<div class="cms-card">
  <h3><?= sp_icon('help', 18) ?> Aturan yang dihitung</h3>
  <div style="overflow-x:auto"><table class="cms-table sp-table" data-table="bare">
    <tr><th>Aturan</th><th>Tingkat</th><th>Hilang saat</th></tr>
    <tr><td>Alpha hari ini / belum absen setelah jam Sentinel</td><td>Kritis / Peringatan</td><td>status absensi diperbaiki</td></tr>
    <tr><td>Tugas melewati jatuh tempo / jatuh tempo ≤ 3 hari</td><td>Kritis / Peringatan</td><td>tugas selesai atau tempo diperbarui</td></tr>
    <tr><td>Progres target tertinggal &gt;15% dari jadwal / target tercapai</td><td>Peringatan / Sukses</td><td>penjualan mengejar / bulan berganti</td></tr>
    <tr><td>Stok tersedia &lt; 5.000 / &lt; 500</td><td>Peringatan / Kritis</td><td>restock</td></tr>
    <tr><td>Booking aktif · Log error · Cadangan &gt; 7 hari · data/tmp &gt; 30 MB</td><td>Info / Peringatan</td><td>selesai / dibersihkan / dibackup</td></tr>
    <tr><td>Rekap WA belum terkirim (setelah tanggal jadwal) · karyawan tanpa WA · pesan belum dibaca · 2FA nonaktif · mode pemeliharaan</td><td>Kritis / Peringatan / Info</td><td>sesuai tindakannya</td></tr>
  </table></div>
</div>
