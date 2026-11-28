<?php
/* Halaman: Langganan kabar nomor (/langganan) — v4.75.0 Hari 75
   Pelanggan memasang kata kunci (maks 3) → kabar nomor baru via Telegram.
   PRG + honeypot + rate limit; chat_id didapat via /start ke bot. */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!empty($_POST['website']) || !sp_rate_limit('subs', 10, 60)) { http_response_code(429); exit; }
    $r = sp_tg_subscribe($_POST['chat'] ?? '', $_POST['keys'] ?? []);
    if ($r === true) {
        $sent = sp_tg_send($_POST['chat'] ?? '', '✅ Langganan SEMESTA PERDANA aktif. Kata kunci: ' . implode(', ', array_slice(explode(',', preg_replace('/[^0-9a-zA-Z, ]/', '', (string)($_POST['keys'] ?? ''))), 0, 3)));
        header('Location: ' . url('/langganan?ok=1' . ($sent ? '&sent=1' : '')));
        exit;
    }
    header('Location: ' . url('/langganan?err=' . $r));
    exit;
}
$ok = isset($_GET['ok']);
$sent = isset($_GET['sent']);
$err = isset($_GET['err']) ? (string)$_GET['err'] : '';
$page = ['title' => t('tg.title') . ' — ' . $CFG['site_name'], 'desc' => t('tg.sub'), 'path' => '/langganan', 'nav' => '', 'body_class' => 'page-langganan'];
layout_header($page);
?>
<?= page_hero(t('tg.kicker'), t('tg.title'), t('tg.sub'), true) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('tg.title'), '']]) ?>
  <div class="reveal" style="max-width:560px;margin:20px auto 0">
    <?php if ($ok): ?>
    <div style="background:rgba(57,201,142,.12);border:1px solid rgba(57,201,142,.4);border-radius:14px;padding:16px 20px">
      <p style="margin:0;color:var(--ok);font-weight:700">✓ <?= e(t('tg.saved')) ?></p>
      <p class="m-note" style="margin-top:6px"><?= $sent ? e(t('tg.sent')) : e(t('tg.not_sent')) ?></p>
    </div>
    <?php elseif ($err): ?>
    <div style="background:rgba(226,96,108,.12);border:1px solid rgba(226,96,108,.4);border-radius:14px;padding:14px 20px">
      <p style="margin:0;color:var(--bad)"><?= $err === 'chat' ? e(t('tg.err_chat')) : e(t('tg.err_keys')) ?></p>
    </div>
    <?php endif; ?>
    <form method="post" action="<?= e(url('/langganan')) ?>" class="filters" style="margin-top:18px">
      <input type="text" name="website" value="" style="display:none" aria-hidden="true" tabindex="-1" autocomplete="off"><!-- honeypot -->
      <div class="field"><label for="tgChat"><?= e(t('tg.f_chat')) ?></label>
        <input class="select" id="tgChat" name="chat" inputmode="numeric" required placeholder="123456789">
      </div>
      <p class="m-note" style="font-size:.78rem"><?= e(t('tg.how')) ?></p>
      <div class="field"><label for="tgKeys"><?= e(t('tg.f_keys')) ?></label>
        <input class="select" id="tgKeys" name="keys" required placeholder="<?= e(t('tg.ph')) ?>">
      </div>
      <p class="m-note" style="font-size:.78rem"><?= e(t('tg.note')) ?></p>
      <div class="load-wrap"><button class="btn btn-gold" type="submit"><?= e(t('tg.send')) ?></button></div>
    </form>
    <p class="m-note" style="font-size:.72rem;margin-top:14px"><?= e(t('tg.privacy')) ?></p>
  </div>
</div>
<?php layout_footer($page); ?>
