<?php
/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   includes/cms/tab_profil.php — PROFIL KARYAWAN (pola profile AdminLTE
   v4 & profile Gentelella: kartu profil, bar keterampilan, statistik,
   aktivitas). Dirender dari tab absensi saat ?v=profil&id=N.
   ============================================================ */
require_once SP_BASE_DIR . '/includes/sp_nexus.php';
require_once SP_BASE_DIR . '/includes/sp_tugas.php';
require_once SP_BASE_DIR . '/includes/sp_pesan.php';
$kidPr = (int)($_GET['id'] ?? 0);
$kPr = null;
foreach (sp_abs_karyawan_list(false) as $kPrX) if ((int)$kPrX['id'] === $kidPr) { $kPr = $kPrX; break; }
?>
<?php if (!$kPr): ?>
<div class="cms-card" data-tools="off">
  <h3><?= sp_icon('user', 18) ?> Profil karyawan</h3>
  <p class="hint">Karyawan tidak ditemukan (ID #<?= (int)$kidPr ?>) — mungkin sudah dihapus.</p>
  <p><a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/absensi?v=karyawan')) ?>">← Kembali ke daftar karyawan</a></p>
</div>
<?php else:
$blnPr = date('Y-m'); $hariJalanPr = (int)date('j');
$priPr = sp_abs_riwayat_pribadi($kidPr, $blnPr);
$skorPr = null;
foreach (sp_nexus_leaderboard($blnPr) as $lPr) if ((string)$lPr['kode'] === (string)$kPr['kode']) { $skorPr = $lPr; break; }
$streakPr = sp_nexus_streak($kidPr);
$lastPr = sp_abs_hari_terakhir($kidPr, 14);
$tugasPr = sp_tugas_untuk_karyawan($kidPr);
$unreadPr = sp_pesan_unread_karyawan($kidPr);
$smdPr = sp_abs_sosmed_decode((string)($kPr['sosmed'] ?? ''));
$fotoPr = sp_abs_foto_data_uri($kidPr, false, 160000);
$hadirPct = $priPr ? (int)$priPr['pct'] : 0;
$jamPct = $priPr ? (int)min(100, round(100 * (int)$priPr['kerja_menit'] / max(1, $hariJalanPr * 480))) : 0;
$tepatPct = $priPr && (int)$priPr['HADIR'] > 0 ? max(0, 100 - (int)round(100 * (int)$priPr['telat_kali'] / max(1, (int)$priPr['HADIR']))) : 0;
$stMapPr = ['HADIR' => ['H', 'rgba(34,197,94,.82)'], 'IZIN' => ['I', 'rgba(245,158,11,.82)'], 'SAKIT' => ['S', 'rgba(59,130,246,.82)'], 'CUTI' => ['C', 'rgba(139,92,246,.82)'], 'ALPHA' => ['A', 'rgba(239,68,68,.82)']];
?>
<div class="sp-profile">
  <div class="sp-pcard">
    <?php if ($fotoPr !== ''): ?><img class="sp-pfoto" src="<?= e($fotoPr) ?>" alt="Foto <?= e((string)$kPr['nama']) ?>"><?php else: ?><div class="sp-pfoto sp-pfoto-ini" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string)$kPr['nama'], 0, 1))) ?></div><?php endif; ?>
    <h2><?= e((string)$kPr['nama']) ?></h2>
    <p class="sp-pkode"><?= e((string)$kPr['kode']) ?></p>
    <p class="sp-pjab"><?= e((string)$kPr['jabatan'] !== '' ? (string)$kPr['jabatan'] : '—') ?></p>
    <span class="sp-badge-soft<?= (int)$kPr['aktif'] === 1 ? '' : ' sp-bad' ?>"><?= (int)$kPr['aktif'] === 1 ? 'AKTIF' : 'NONAKTIF' ?></span>
    <?php if ($smdPr): ?><div class="nt-sosmed" style="display:flex;gap:6px;justify-content:center;margin-top:10px"><?php foreach ($smdPr as $skPr => $suPr): ?><a href="<?= e($suPr) ?>" target="_blank" rel="noopener noopener" title="<?= e(sp_abs_sosmed_meta()[$skPr]['label']) ?>" style="color:var(--acc2)"><?= sp_abs_sosmed_icon($skPr) ?></a><?php endforeach; ?></div><?php endif; ?>
    <div class="sp-stats4">
      <div><b><?= $skorPr ? (int)$skorPr['skor'] : '—' ?></b><span>Skor</span></div>
      <div><b style="color:var(--sp-ok)"><?= $priPr ? (int)$priPr['HADIR'] : 0 ?></b><span>Hadir</span></div>
      <div><b style="color:var(--sp-warn)"><?= $priPr ? (int)$priPr['telat_kali'] : 0 ?></b><span>Telat</span></div>
      <div><b><?= (int)$streakPr ?> 🔥</b><span>Streak</span></div>
    </div>
    <div class="sp-skill">
      <?php
      echo sp_ui_infobox(['t' => 'ok', 'ikon' => 'clipboard', 'label' => '', 'teks' => 'Kehadiran ' . $hadirPct . '%', 'progress' => $hadirPct, 'sub' => ($priPr ? (int)$priPr['HADIR'] : 0) . ' dari ' . $hariJalanPr . ' hari berjalan']);
      echo sp_ui_infobox(['t' => 'info', 'ikon' => 'clock', 'label' => '', 'teks' => 'Jam kerja ' . $jamPct . '%', 'progress' => $jamPct, 'sub' => ($priPr ? e(number_format((int)$priPr['kerja_menit'] / 60, 1, ',', '.')) : '0') . ' jam / target ' . ($hariJalanPr * 8) . ' jam']);
      echo sp_ui_infobox(['t' => 'vio', 'ikon' => 'target', 'label' => '', 'teks' => 'Tepat waktu ' . $tepatPct . '%', 'progress' => $tepatPct, 'sub' => ($priPr ? (int)$priPr['telat_menit'] : 0) . ' menit telat total']);
      ?>
    </div>
    <div class="sp-n-act" style="justify-content:center">
      <a class="btn btn-gold btn-sm" href="<?= e(url('/nametag?t=' . urlencode((string)$kPr['token']))) ?>" target="_blank" rel="noopener">🏷 Nametag</a>
      <a class="btn btn-ghost btn-sm" href="<?= e(sp_cms16_u('/cms/pesan', 'kid=' . (int)$kPr['id'])) ?>"><?= sp_icon('message', 14) ?> Obrolan<?= $unreadPr > 0 ? ' (' . (int)$unreadPr . ')' : '' ?></a>
      <?php if ((string)$kPr['wa'] !== ''): ?><a class="btn btn-ghost btn-sm" href="https://wa.me/<?= e((string)$kPr['wa']) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
    </div>
  </div>
  <div>
    <div class="cms-card" data-tools="off">
      <h3><?= sp_icon('check-square', 18) ?> Tugas terbuka (<?= count($tugasPr) ?>)</h3>
      <?php if (!$tugasPr): ?><p class="m-note">Tidak ada tugas terbuka untuk karyawan ini.</p><?php else: ?>
      <ul class="sp-todo">
        <?php foreach ($tugasPr as $tPr): ?>
        <li><span class="sp-pr sp-pr-<?= e($tPr['prioritas']) ?>"><?= e($tPr['prioritas']) ?></span><b><?= e($tPr['judul']) ?></b>
          <?php if ($tPr['jatuh_tempo'] !== ''): ?><span class="<?= $tPr['terlambat'] ? 'sp-kb-late' : '' ?>" style="font-size:.7rem"><?= e(date('d-m', strtotime($tPr['jatuh_tempo']))) ?></span><?php endif; ?>
          <span class="sp-badge-soft sp-vio"><?= e(sp_tugas_label($tPr['status'])) ?></span></li>
        <?php endforeach; ?>
      </ul>
      <p class="hint" style="margin-top:8px"><a href="<?= e(url('/cms/tugas')) ?>" style="color:var(--acc2)">Kelola di papan tugas →</a></p>
      <?php endif; ?>
    </div>
    <div class="cms-card" data-tools="off">
      <h3><?= sp_icon('calendar', 18) ?> 14 hari terakhir</h3>
      <div style="display:flex;gap:4px;flex-wrap:wrap">
        <?php foreach ($lastPr as $dPr): [$lbPr, $bgPr] = $stMapPr[$dPr['status']] ?? ['', 'rgba(127,127,127,.12)']; ?>
        <div style="width:38px;text-align:center" title="<?= e($dPr['tanggal'] . ($dPr['status'] !== '' ? ' · ' . $dPr['status'] . ' ' . (string)$dPr['jam_masuk'] . '–' . (string)$dPr['jam_keluar'] : ' · tanpa catatan')) ?>">
          <div style="height:30px;border-radius:8px;background:<?= e($bgPr) ?>;color:#fff;font-size:.66rem;font-weight:800;display:flex;align-items:center;justify-content:center"><?= e($lbPr) ?></div>
          <span style="font-size:.58rem;color:var(--dim)"><?= e(date('d', strtotime($dPr['tanggal']))) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="cms-card">
      <h3><?= sp_icon('chart', 18) ?> Rekap bulan <?= e(date('m-Y')) ?></h3>
      <div style="overflow-x:auto"><table class="cms-table sp-table" data-table="bare">
        <tr><th>Hadir</th><th>Izin</th><th>Sakit</th><th>Cuti</th><th>Alpha</th><th>Telat</th><th>Jam kerja</th></tr>
        <tr><?php if ($priPr): ?><td style="color:var(--sp-ok);font-weight:700"><?= (int)$priPr['HADIR'] ?></td><td><?= (int)$priPr['IZIN'] ?></td><td><?= (int)$priPr['SAKIT'] ?></td><td><?= (int)$priPr['CUTI'] ?></td><td style="color:<?= (int)$priPr['ALPHA'] > 0 ? 'var(--sp-bad)' : 'inherit' ?>"><?= (int)$priPr['ALPHA'] ?></td><td><?= (int)$priPr['telat_kali'] ?>× · <?= (int)$priPr['telat_menit'] ?> mnt</td><td><?= e(number_format((int)$priPr['kerja_menit'] / 60, 1, ',', '.')) ?> jam</td><?php else: ?><td colspan="7">Belum ada data absensi bulan ini.</td><?php endif; ?></tr>
      </table></div>
      <p class="hint" style="margin-top:8px">Formula skor: kehadiran 60% + jam kerja 25% − penalti alpha/telat (mesin yang sama dengan Papan Skor). Data absen diedit di <a href="<?= e(url('/cms/absensi?v=hari')) ?>" style="color:var(--acc2)">Absen Hari Ini</a>.</p>
    </div>
  </div>
</div>
<?php endif; ?>
