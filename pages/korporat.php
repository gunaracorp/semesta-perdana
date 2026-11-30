<?php
/* Halaman: Nomor Korporat (/korporat) — v4.54.0 Hari 54
   Bulk untuk perusahaan/UMKM: banyak nomor, satu penawaran, invoice resmi PT.
   Form mengirim pesan terstruktur ke WhatsApp admin (tanpa penyimpanan). */
$K = tr('kor');
$page = [
    'title' => $K['title'], 'desc' => $K['sub'],
    'path' => '/korporat', 'nav' => '', 'body_class' => 'page-korporat',
];
layout_header($page);
?>
<?= page_hero($K['kicker'], $K['title'], $K['sub'], true) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [$K['title'], '']]) ?>

  <div class="adv-grid" style="margin-top:20px"><?php foreach ($K['benefits'] as $i => $b): ?>
    <div class="adv reveal"><div class="adv-ic"><?= sp_icons()[$i % 6] ?></div><h3><?= e($b['t']) ?></h3><p><?= e($b['d']) ?></p></div>
  <?php endforeach; ?></div>

  <div class="article-section" style="margin-top:26px">
    <h2><?= e(t('izin.kicker')) ?></h2>
    <dl class="pt-rows"><?php foreach (sp_company_content()[0]['leaders'] as [$jab, $nm]): ?>
      <div class="pt-row"><dt><?= e($jab) ?></dt><dd><b><?= e($nm) ?></b></dd></div>
    <?php endforeach; ?></dl>
  </div>

  <?php /* v4.54.0: form penawaran korporat → pesan terstruktur WhatsApp */ ?>
  <form class="contact-form reveal" id="rfqForm" onsubmit="return sp_rfq_submit(event)" style="margin-top:26px">
    <h2><?= e($K['form_title']) ?></h2>
    <p class="sec-sub"><?= e($K['form_sub']) ?></p>
    <?php /* honeypot anti-spam (pola Hari 39) */ ?>
    <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Jangan diisi<input type="text" name="hp" tabindex="-1" autocomplete="off"></label></div>
    <div class="cf-row">
      <div class="field"><label for="rfName"><?= e($K['f_name']) ?></label>
        <input class="select" type="text" id="rfName" maxlength="80" autocomplete="organization"></div>
      <div class="field"><label for="rfWa"><?= e($K['f_wa']) ?></label>
        <input class="select" type="text" id="rfWa" maxlength="25" inputmode="tel" autocomplete="tel"></div>
    </div>
    <div class="cf-row">
      <div class="field"><label for="rfQty"><?= e($K['f_qty']) ?></label>
        <select class="select" id="rfQty">
          <option value="">—</option>
          <?php foreach (['b1', 'b2', 'b3'] as $bk): ?><option value="<?= e(t('kor.' . $bk)) ?>"><?= e(t('kor.' . $bk)) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field cf-wide"><label for="rfNeed"><?= e($K['f_need']) ?></label>
        <input class="select" type="text" id="rfNeed" maxlength="200" placeholder="<?= e($K['ph']) ?>"></div>
    </div>
    <button class="btn btn-gold" type="submit"><?= e($K['send']) ?></button>
    <p class="m-note" style="text-align:start"><?= e($K['note']) ?></p>
  </form>
</div>
<?php layout_footer($page); ?>
