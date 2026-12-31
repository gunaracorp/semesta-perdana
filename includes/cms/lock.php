<?php
/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   includes/cms/lock.php — LAYAR KUNCI (pola lockscreen AdminLTE v4 /
   lock_screen Gentelella). Dirender pages/cms.php bila sesi CMS ada
   tetapi sp_auth_locked() = true: semua aksi POST ditolak, hanya sandi
   yang membuka. Ada pintu "Keluar" agar meja/komputer bersama aman.
   ============================================================ */
$lkErr = $err;
$lkDari = (string)($_SESSION['cms_locked_dari'] ?? 'manual');
$lkSejak = (int)($_SESSION['cms_locked'] ?? time());
$lkNama = (string)(sp_auth_2fa()['user'] ?? '');
?>
<div class="container"><div class="sp-lock">
  <div class="sp-lock-card" role="dialog" aria-labelledby="spLockTitle" aria-modal="true">
    <div class="sp-lock-ava" aria-hidden="true"><?= sp_icon('lock', 34) ?></div>
    <h1 id="spLockTitle">Layar terkunci</h1>
    <p class="hint">Sesi CMS tetap tersimpan di server. Masukkan sandi untuk melanjutkan.<br>
      Dikunci <?= $lkDari === 'idle' ? 'otomatis — tidak ada aktivitas' : 'secara manual' ?> pukul <br><?= e(date('H:i', $lkSejak)) ?><?= $lkNama !== '' ? ' · akun <b>' . e($lkNama) . '</b>' : '' ?></p>
    <?php if ($lkErr !== ''): ?><div class="cms-msg bad" role="alert"><?= e($lkErr) ?></div><?php endif; ?>
    <form method="post" action="<?= e(url('/cms')) ?>" data-validate>
      <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
      <input type="hidden" name="cms_action" value="unlock">
      <div class="cms-row"><label>Sandi CMS</label><input class="inp" type="password" id="pass_unlock" name="cms_pass" required autocomplete="current-password" placeholder="••••••••" maxlength="200"></div>
      <div class="cms-acts" style="justify-content:center">
        <button class="btn btn-gold" type="submit"><?= sp_icon('lock', 16) ?> Buka Kunci</button>
        <button class="btn btn-ghost" type="submit" name="cms_action" value="logout">Keluar</button>
      </div>
    </form>
    <p class="hint" style="margin-top:12px;font-size:.72rem">Maks 8 percobaan / 10 menit. Lupa sandi? Lihat docs/PANDUAN-DEPLOY.md (reset lewat FTP).</p>
  </div>
</div></div>
