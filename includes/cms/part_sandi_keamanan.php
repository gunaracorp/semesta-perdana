<?php
/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   includes/cms/part_sandi_keamanan.php — KEAMANAN AKSES (pola
   lockscreen AdminLTE v4 & verify_2fa Gentelella), bagian dari tab
   Sandi: auto-kunci layar + verifikasi dua langkah (2FA TOTP).
   ============================================================ */
$lkM = sp_auth_auto_lock_menit();
$faS = sp_auth_2fa();
$uS = function ($p) { return e(url($p)); };
?>
<div class="cms-card" data-tools="off">
  <h3><?= sp_icon('lock', 18) ?> Kunci layar otomatis</h3>
  <p class="hint">Setelah menit tanpa aktivitas (atau dengan tombol 🔒 di navbar), CMS menampilkan <b>layar kunci</b>: sesi tetap aman, semua aksi tertahan sampai sandi dimasukkan kembali. <b>0 = mati.</b> Cocok untuk toko/komputer bersama.</p>
  <form method="post" action="<?= $uS('/cms/sandi') ?>" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
    <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
    <input type="hidden" name="cms_action" value="keamanan_set">
    <label style="font-size:.84rem;font-weight:700">Kunci otomatis setelah
      <input class="sp-inp-mini" type="number" name="auto_lock_menit" value="<?= (int)$lkM ?>" min="0" max="240"> menit</label>
    <button class="btn btn-gold btn-sm" type="submit">Simpan</button>
    <button class="btn btn-ghost btn-sm" type="button" onclick="document.getElementById('spLockForm')&&document.getElementById('spLockForm').submit()"><?= sp_icon('lock', 14) ?> Kunci sekarang</button>
  </form>
</div>

<div class="cms-card" data-tools="off">
  <h3><?= sp_icon('shield', 18) ?> Verifikasi dua langkah (2FA)</h3>
  <p class="hint">Lapisan kedua saat login: setelah sandi, CMS meminta <b>kode 6 digit</b> dari aplikasi autentikator (Google Authenticator / Authy / 1Password). Rahasia tersimpan di <code>data/cms_auth.php</code> (tidak pernah ikut Git/deploy).</p>
  <p class="sp-badge-soft <?= $faS['aktif'] ? '' : 'sp-warn' ?>"><?= $faS['aktif'] ? '2FA AKTIF' : '2FA NONAKTIF' ?></p>
  <?php if ($faS['aktif']): ?>
  <form method="post" action="<?= $uS('/cms/sandi') ?>" class="cms-form" data-validate data-confirm="Matikan 2FA? Login CMS kini hanya memakai sandi.">
    <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
    <input type="hidden" name="cms_action" value="t2fa_matikan">
    <div class="cms-row"><label>Konfirmasi sandi CMS<br><span style="font-weight:400;font-size:.72rem">wajib untuk mematikan</span></label><input class="inp" type="password" name="pass_konfirm" required autocomplete="current-password"></div>
    <div class="cms-acts"><button class="btn btn-ghost btn-sm" type="submit" style="color:var(--sp-bad)">Matikan 2FA</button></div>
  </form>
  <?php elseif ($faS['secret'] !== ''): /* rahasia menunggu konfirmasi */ $uriS = sp_auth_totp_uri($faS['user'], $faS['secret']); ?>
  <div style="display:grid;grid-template-columns:auto 1fr;gap:16px;align-items:center;margin:8px 0 14px">
    <div class="sp-qr"><div id="sp2faQr" aria-label="Kode QR untuk aplikasi autentikator"></div></div>
    <div>
      <p class="hint" style="margin:0"><b>1.</b> Pindai QR ini dengan aplikasi autentikator (Akun →Tambah → Kode QR), atau masukkan kode manual di bawah.<br><b>2.</b> Masukkan kode 6 digit yang muncul untuk mengaktifkan.</p>
      <p class="hint" style="margin:8px 0 0">Rahasia manual: <code style="direction:ltr;user-select:all"><?= e(chunk_split($faS['secret'], 4, ' ')) ?></code>
        <button class="sp-kb-btn sp-copy" type="button" data-copy="<?= e($faS['secret']) ?>"><?= sp_icon('copy', 11) ?> salin</button></p>
    </div>
  </div>
  <form method="post" action="<?= $uS('/cms/sandi') ?>" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap" data-validate>
    <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
    <input type="hidden" name="cms_action" value="t2fa_aktif">
    <div class="cms-row" style="margin:0"><label>Kode 6 digit dari app</label><input class="inp sp-otp" name="t2fa_kode" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" placeholder="000000" style="max-width:190px"></div>
    <button class="btn btn-gold btn-sm" type="submit">Aktifkan 2FA</button>
  </form>
  <script src="<?= e((defined('SP_BASE_PATH') ? SP_BASE_PATH : '') . '/assets/js/qrcode.min.js') ?>"></script>
  <script>try{new QRCode(document.getElementById('sp2faQr'),{text:<?= json_encode($uriS, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>,width:150,height:150,colorDark:'#1b1240',colorLight:'#ffffff',correctLevel:QRCode.CorrectLevel.M});}catch(e){document.getElementById('sp2faQr').textContent='QR gagal dimuat — pakai kode manual.';}</script>
  <?php else: ?>
  <form method="post" action="<?= $uS('/cms/sandi') ?>" data-confirm="Buat rahasia 2FA baru? Anda akan memindai QR dari aplikasi autentikator.">
    <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
    <input type="hidden" name="cms_action" value="t2fa_gen">
    <button class="btn btn-gold btn-sm" type="submit"><?= sp_icon('plus', 14) ?> Buat rahasia &amp; mulai</button>
  </form>
  <?php endif; ?>
  <p class="hint" style="margin-top:12px;font-size:.72rem"><b>Jalan pulang bila HP hilang:</b> lewat FTP/Manajer Berkas cPanel, hapus baris <code>'totp_secret'</code> &amp; <code>'totp_aktif'</code> dari <code>data/cms_auth.php</code> — 2FA mati, sandi tetap. Detail: docs/PANDUAN-DEPLOY.md.</p>
</div>
