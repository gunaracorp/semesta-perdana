<?php
/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   includes/cms/tab_pesan.php — OBROLAN TIM (pola direct-chat AdminLTE
   v4 & chat Gentelella). Dirender pages/cms.php saat tab = pesan.
   Membuka kontak menandai pesan karyawan tsb sebagai dibaca; tanpa JS
   formulir POST + redirect tetap bekerja; dengan JS kirim instan +
   jajak pesan baru tiap 8 detik.
   ============================================================ */
require_once SP_BASE_DIR . '/includes/sp_pesan.php';
$kontakP = sp_pesan_kontak();
$kidP = (int)($_GET['kid'] ?? 0);
$adaP = false;
foreach ($kontakP as $cP) if ((int)$cP['id'] === $kidP) { $adaP = true; break; }
if (!$adaP) $kidP = 0;
if ($kidP > 0) sp_pesan_tandai($kidP, 'pemilik'); /* pemilik membuka utas = pesan karyawan dibaca */
$threadP = $kidP > 0 ? sp_pesan_thread($kidP, 0) : [];
$lastP = $threadP ? (int)end($threadP)['id'] : 0;
$kP = $kidP > 0 ? sp_pesan_karyawan($kidP) : null;
?>
<div class="cms-card" data-tools="off">
  <h3><?= sp_icon('message', 18) ?> Obrolan tim</h3>
  <p class="hint">Pesan teks polos (maks 500 karakter) antara pemilik dan tiap karyawan. Karyawan membaca &amp; membalas dari nametag-nya (tautan pribadi /nametag?t=…). Isi pesan <b>tidak</b> masuk log — audit hanya mencatat pengirim &amp; panjang. Belum-dibaca tampil sebagai lencana di menu.</p>
</div>
<div class="sp-chat">
  <aside class="sp-chat-contacts" aria-label="Daftar kontak">
    <h3>Kontak (<?= count($kontakP) ?>)</h3>
    <?php foreach ($kontakP as $cP): $fotoP = sp_abs_foto_data_uri((int)$cP['id'], true, 60000); ?>
    <a class="sp-chat-c<?= (int)$cP['id'] === $kidP ? ' is-active' : '' ?>" href="<?= e(sp_cms16_u('/cms/pesan', 'kid=' . (int)$cP['id'])) ?>">
      <?php if ($fotoP !== ''): ?><img class="sp-chat-ava" src="<?= e($fotoP) ?>" alt=""><?php else: ?><span class="sp-chat-ini"><?= e(mb_strtoupper(mb_substr($cP['nama'], 0, 1))) ?></span><?php endif; ?>
      <span><b><?= e($cP['nama']) ?></b><small><?= e($cP['kode'] !== '' ? $cP['kode'] . ' · ' : '') ?><?= e(mb_substr((string)$cP['last'], 0, 32)) ?><?= $cP['last'] !== '' ? '…' : ($cP['total'] > 0 ? '' : 'belum ada pesan') ?></small></span>
      <?php if ((int)$cP['unread'] > 0): ?><span class="sp-badge"><?= (int)$cP['unread'] ?></span><?php endif; ?>
    </a>
    <?php endforeach; ?>
    <?php if (!$kontakP): ?><p class="hint" style="padding:12px">Belum ada karyawan — tambahkan di CMS › Absensi › Karyawan.</p><?php endif; ?>
  </aside>
  <section class="sp-chat-thread" id="spChatThread" data-kid="<?= (int)$kidP ?>" data-url="<?= e(url('/cms/pesan')) ?>" data-since="<?= (int)$lastP ?>" aria-label="Utas obrolan">
    <?php if ($kP): ?>
    <header class="sp-chat-head">
      <span style="font-weight:700"><?= e((string)$kP['nama']) ?></span>
      <small><?= e((string)$kP['kode']) ?><?= (string)$kP['jabatan'] !== '' ? ' · ' . e((string)$kP['jabatan']) : '' ?><?= (string)$kP['wa'] !== '' ? ' · +' . e((string)$kP['wa']) : '' ?></small>
      <span style="margin-left:auto;display:flex;gap:6px">
        <a class="sp-kb-btn" href="<?= e(sp_cms16_u('/cms/absensi', 'v=profil&id=' . (int)$kP['id'])) ?>" title="Profil karyawan"><?= sp_icon('user', 12) ?> Profil</a>
        <form method="post" action="<?= e(url('/cms/pesan')) ?>" style="display:inline" data-confirm="Hapus seluruh utas obrolan dengan <?= e((string)$kP['nama']) ?>? Tidak bisa dibatalkan."><input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>"><input type="hidden" name="cms_action" value="pesan_hapus"><input type="hidden" name="kid" value="<?= (int)$kidP ?>"><button class="sp-kb-btn sp-kb-del" type="submit" title="Hapus utas"><?= sp_icon('trash', 12) ?></button></form>
      </span>
    </header>
    <div class="sp-chat-body">
      <?php if (!$threadP): ?><p class="sp-chat-empty">Belum ada pesan — tulis pesan pertama di bawah.</p><?php endif; ?>
      <?php foreach ($threadP as $mP): $meP = $mP['dari'] === 'pemilik'; ?>
      <div class="sp-msg <?= $meP ? 'sp-me' : 'sp-them' ?>" id="msg-<?= (int)$mP['id'] ?>"><?= e($mP['isi']) ?><time><?= e(date('d-m H:i', strtotime($mP['tanggal'] . ' ' . $mP['waktu']))) ?><?= $meP && (int)$mP['dibaca'] === 0 ? ' · belum dibaca' : '' ?></time></div>
      <?php endforeach; ?>
    </div>
    <form class="sp-chat-form" id="spChatForm" method="post" action="<?= e(url('/cms/pesan')) ?>" data-ajax="1">
      <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
      <input type="hidden" name="cms_action" value="pesan_kirim">
      <input type="hidden" name="kid" value="<?= (int)$kidP ?>">
      <input type="hidden" name="after" value="<?= (int)$lastP ?>">
      <input class="inp" id="spChatInput" name="isi" maxlength="500" required autocomplete="off" placeholder="Tulis pesan untuk <?= e((string)$kP['nama']) ?>…" aria-label="Isi pesan">
      <button class="btn btn-gold btn-sm" type="submit"><?= sp_icon('send', 14) ?> Kirim</button>
    </form>
    <?php else: ?>
    <div class="sp-chat-empty"><?= sp_icon('message', 30) ?><br>Pilih kontak di kiri untuk membuka utas.</div>
    <?php endif; ?>
  </section>
</div>
<?php if (isset($_GET['terkirim'])): ?><script>document.addEventListener("DOMContentLoaded",function(){window.spToastOk&&spToastOk("Pesan terkirim.","Terkirim")});</script><?php endif; ?>
