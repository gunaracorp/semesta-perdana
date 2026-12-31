<?php
/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   includes/cms/tab_cari.php — PENCARIAN GLOBAL (pola search AdminLTE
   v4 & halaman search Gentelella). Versi halaman (tanpa JS) dari palet
   Ctrl+K di navbar: menu, nomor, karyawan, transaksi, tugas, artikel.
   ============================================================ */
require_once SP_BASE_DIR . '/includes/sp_tugas.php';
$qC = trim((string)($_GET['q'] ?? ''));
$hslC = $qC !== '' ? sp_cms16_cari($qC) : [];
$grpC = [['menu', 'Menu & halaman', 'layout'], ['nomor', 'Nomor', 'hash'], ['karyawan', 'Karyawan', 'users'], ['transaksi', 'Transaksi', 'credit-card'], ['tugas', 'Tugas', 'check-square'], ['artikel', 'Artikel', 'pen']];
$totalC = array_sum(array_map('count', $hslC));
?>
<div class="cms-card" data-tools="off">
  <h3><?= sp_icon('search', 18) ?> Pencarian global</h3>
  <p class="hint">Satu kotak untuk semua: menu CMS, nomor (potongan angka), nama/ID karyawan, transaksi, tugas, judul artikel. Di dalam CMS tekan <kbd class="sp-kbd">Ctrl</kbd> + <kbd class="sp-kbd">K</kbd> untuk palet cepat di mana pun.</p>
  <form class="sp-cari-bar" method="get" action="<?= e(url('/cms/cari')) ?>" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px">
    <?php if (strpos(url('/cms/cari'), '?') !== false): ?><input type="hidden" name="lang" value="<?= e($LNG['code']) ?>"><?php endif; ?>
    <input class="inp" type="search" name="q" value="<?= e($qC) ?>" placeholder="mis. 6666 · budi · stok · ekor 88" minlength="2" required style="flex:1;max-width:420px" autofocus aria-label="Kata kunci">
    <button class="btn btn-gold btn-sm" type="submit">Cari</button>
    <?php if ($qC !== ''): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/cari')) ?>">Reset</a><?php endif; ?>
  </form>
  <?php if ($qC === ''): ?><p class="m-note">Ketik minimal 2 karakter untuk mulai.</p>
  <?php elseif (!$totalC): ?><p class="m-note">Tidak ada hasil untuk “<?= e($qC) ?>”. Untuk nomor, coba potongan angka ≥ 3 digit.</p>
  <?php else: ?>
  <p class="hint"><?= (int)$totalC ?> hasil untuk “<b><?= e($qC) ?></b>”:</p>
  <div class="sp-search-list" style="padding:0">
    <?php foreach ($grpC as $gC): if (empty($hslC[$gC[0]])) continue; ?>
    <p class="sp-sr-group"><?= e($gC[1]) ?> (<?= count($hslC[$gC[0]]) ?>)</p>
    <?php foreach ($hslC[$gC[0]] as $rC): ?>
    <a class="sp-sr" href="<?= e($rC['url']) ?>"><span class="sp-sr-ico"><?= sp_icon($gC[2], 15) ?></span><span><b><?= e($rC['label']) ?></b><small><?= e($rC['sub']) ?></small></span></a>
    <?php endforeach; ?>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
