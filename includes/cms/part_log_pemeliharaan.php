<?php
/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   includes/cms/part_log_pemeliharaan.php — bagian dari tab Log & Pemeliharaan:
   (1) MODE PEMELIHARAAN (pola maintenance AdminLTE/Gentelella): situs
       publik menampilkan halaman 503, CMS/nametag tetap bisa dibuka;
   (2) MANAJER CADANGAN (pola file manager): unduh/hapus .bak hasil
       simpanan CMS;
   (3) RUANG data/tmp.
   ============================================================ */
require_once SP_BASE_DIR . '/includes/sp_notif.php';
$mt = (array)($GLOBALS['CFG']['maintenance'] ?? []);
$uL = function ($p, $qs = '') { return e(sp_cms16_u($p, $qs)); };
$bkDirL = SP_BASE_DIR . '/data/tmp/backups';
$baksL = [];
foreach ((glob($bkDirL . '/*') ?: []) as $fL) if (is_file($fL)) $baksL[] = ['nama' => basename($fL), 'uk' => (int)@filesize($fL), 't' => (int)@filemtime($fL)];
usort($baksL, function ($a, $b) { return $b['t'] <=> $a['t']; });
$totBkL = array_sum(array_column($baksL, 'uk'));
$ruangL = [];
foreach (['cache', 'logs', 'backups', 'ratelimit', 'wa-state'] as $dL) {
    $kbL = 0; $nL = 0;
    foreach ((glob(SP_BASE_DIR . '/data/tmp/' . $dL . '/*') ?: []) as $fL) if (is_file($fL)) { $kbL += (int)(@filesize($fL) / 1024); $nL++; }
    $ruangL[$dL] = [$nL, $kbL];
}
$nFotoL = count((glob(SP_BASE_DIR . '/data/karyawan-foto/*') ?: []));
?>
<?php if (!empty($mt['aktif'])): ?>
<div class="cms-msg warn" role="alert"><?= sp_icon('power', 16) ?> <b>MODE PEMELIHARAAN AKTIF</b> sejak <?= e((string)($mt['diperbarui'] ?? '-')) ?> — pengunjung melihat halaman pemeliharaan (HTTP 503). Jangan lupa dimatikan setelah selesai.</div>
<?php endif; ?>
<div class="cms-card" data-tools="off">
  <h3><?= sp_icon('power', 18) ?> Mode pemeliharaan situs</h3>
  <p class="hint">Saat dinyalakan: seluruh halaman publik (beranda, katalog, nomor…) menampilkan halaman “sedang perawatan” dengan status <b>503 + Retry-After</b> (mesin pencari diminta kembali, bukan menghapus indeks). <b>CMS, nametag, dan karyawan-stok tetap bisa dibuka</b> agar Anda bisa mematikannya.</p>
  <form method="post" action="<?= $uL('/cms/log') ?>" class="cms-form" data-validate <?= !empty($mt['aktif']) ? '' : 'data-confirm="Nyalakan mode pemeliharaan? Situs publik langsung menampilkan halaman perawatan sampai Anda mematikannya."' ?>>
    <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
    <input type="hidden" name="cms_action" value="maintenance_set">
    <div class="cms-row"><label>Situs publik</label>
      <label class="sp-switch"><input type="checkbox" name="mt_aktif" <?= !empty($mt['aktif']) ? 'checked' : '' ?>><span class="sp-sw"></span><b>Dalam pemeliharaan (503)</b></label></div>
    <div class="cms-row"><label>Pesan pengunjung<br><span style="font-weight:400;font-size:.72rem">maks 200 karakter; kosong = teks bawaan</span></label>
      <textarea name="mt_pesan" maxlength="200" style="min-height:64px"><?= e((string)($mt['pesan'] ?? '')) ?></textarea></div>
    <div class="cms-acts"><button class="btn btn-gold" type="submit"><?= !empty($mt['aktif']) ? 'Simpan' : 'Nyalakan Pemeliharaan' ?></button>
      <?php if (!empty($mt['aktif'])): ?><button class="btn btn-ghost" type="submit" onclick="this.form.querySelector('[name=mt_aktif]').checked=false">Matikan — Situs Kembali Normal</button><?php endif; ?></div>
  </form>
</div>

<div class="cms-card">
  <h3><?= sp_icon('archive', 18) ?> Manajer cadangan — <?= count($baksL) ?> berkas (<?= e(number_format($totBkL / 1024, 1, ',', '.')) ?> KB)</h3>
  <p class="hint">Setiap simpanan CMS (pengaturan, aksen, kredensial) membuat salinan <code>.bak</code> di <code>data/tmp/backups/</code>. Unduh untuk dilihat/diarsipkan; cadangan <b>tidak pernah</b> dipulihkan otomatis dari sini — pemulihan tetap manual lewat FTP agar tak ada klik yang menimpa produksi.</p>
  <?php if ($baksL): ?>
  <div class="sp-table-wrap"><table class="cms-table sp-table">
    <tr><th data-sort="off">Berkas</th><th>Ukuran</th><th data-sort="t">Waktu</th><th data-sort="off">Aksi</th></tr>
    <?php foreach (array_slice($baksL, 0, 40) as $bL): ?>
    <tr data-t="<?= (int)$bL['t'] ?>">
      <td style="direction:ltr;font-family:ui-monospace,monospace;font-size:.76rem;word-break:break-all"><?= e($bL['nama']) ?></td>
      <td style="direction:ltr"><?= e(number_format($bL['uk'], 0, ',', '.')) ?> B</td>
      <td><?= e(date('d-m-Y H:i', $bL['t'])) ?></td>
      <td style="white-space:nowrap">
        <a class="sp-tbtn" href="<?= $uL('/cms/log', 'export=backup&f=' . rawurlencode($bL['nama'])) ?>"><?= sp_icon('download', 12) ?> Unduh</a>
        <form method="post" action="<?= $uL('/cms/log') ?>" style="display:inline" data-confirm="Hapus cadangan <?= e($bL['nama']) ?>?"><input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>"><input type="hidden" name="cms_action" value="backup_hapus"><input type="hidden" name="bak" value="<?= e($bL['nama']) ?>"><button class="sp-tbtn" type="submit" style="color:var(--sp-bad)" title="Hapus cadangan"><?= sp_icon('trash', 12) ?></button></form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table></div>
  <form method="post" action="<?= $uL('/cms/log') ?>" style="margin-top:10px" data-confirm="Hapus semua cadangan yang berumur lebih dari 30 hari?"><input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>"><input type="hidden" name="cms_action" value="backup_hapus_lama"><button class="btn btn-ghost btn-sm" type="submit">Hapus cadangan > 30 hari</button></form>
  <?php else: ?><p class="m-note">Belum ada cadangan — dibuat otomatis saat pertama kali menyimpan pengaturan.</p><?php endif; ?>
</div>

<div class="cms-card">
  <h3><?= sp_icon('folder', 18) ?> Ruang data/tmp &amp; foto</h3>
  <div style="overflow-x:auto"><table class="cms-table sp-table" data-table="bare">
    <tr><th>Folder</th><th>Berkas</th><th>Ukuran</th><th>Isi</th></tr>
    <?php foreach (['cache' => 'Cache halaman (aman dibersihkan)', 'logs' => 'Log error (maks 200 baris)', 'backups' => 'Cadangan simpanan CMS', 'ratelimit' => 'Jendela batas permintaan', 'wa-state' => 'State tick otomasi WA'] as $dL2 => $ketL): ?>
    <tr><td><code>data/tmp/<?= e($dL2) ?>/</code></td><td><?= (int)($ruangL[$dL2][0] ?? 0) ?></td><td style="direction:ltr"><?= e(number_format((float)($ruangL[$dL2][1] ?? 0) / 1024, 2, ',', '.')) ?> MB</td><td style="color:var(--muted)"><?= e($ketL) ?></td></tr>
    <?php endforeach; ?>
    <tr><td><code>data/karyawan-foto/</code></td><td><?= (int)$nFotoL ?></td><td>—</td><td style="color:var(--muted)">Foto profil karyawan (di luar Git)</td></tr>
  </table></div>
</div>
