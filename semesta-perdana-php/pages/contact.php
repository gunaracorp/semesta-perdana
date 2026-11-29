<?php
/* Halaman: Kontak */
global $CFG;
$contact = tr('contact');
$page = [
    'title' => t('contact.title'), 'desc' => t('contact.sub'), 'path' => '/kontak',
    'nav' => 'contact', 'body_class' => 'page-contact',
];
layout_header($page);
?>
<?= page_hero($contact['kicker'], $contact['title'], $contact['sub'], true) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [$contact['crumb'], '']]) ?>

  <div class="contact-grid">
    <a class="info-card reveal" href="https://wa.me/<?= e($CFG['wa_admin']) ?>?text=<?= e(rawurlencode(str_replace(['{n}', '{p}'], ['…', '…'], t('number_page.wa_text')))) ?>" target="_blank" rel="noopener">
      <span class="info-ic"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.7" aria-hidden="true"><path d="M21 12a9 9 0 1 1-4.2-7.6L21 3l-1.1 4.2A9 9 0 0 1 21 12z"/></svg></span>
      <h3><?= e($contact['wa_title']) ?></h3>
      <p><?= e($contact['wa_sub']) ?></p>
      <span class="info-link">+<?= e($CFG['wa_admin']) ?> →</span>
    </a>
    <div class="info-card reveal">
      <span class="info-ic"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg></span>
      <h3><?= e($contact['hours_title']) ?></h3>
      <p><?= e(t('home.contact_hours')) ?></p>
    </div>
    <div class="info-card reveal">
      <span class="info-ic"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.7" aria-hidden="true"><path d="M12 21s7-5.5 7-11a7 7 0 1 0-14 0c0 5.5 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg></span>
      <h3><?= e($contact['area_title']) ?></h3>
      <p><?= e(t('home.contact_area')) ?></p>
    </div>
  </div>

  <div class="article-section">
    <div class="article-body"><?php foreach ($contact['body'] as $p): ?><p><?= e($p) ?></p><?php endforeach; ?></div>
  </div>

  <?php /* v6.5.0: rekening resmi — satu sumber kebenaran dari config.php, anti-fraud */ ?>
  <?= sp_pay_block() ?>

  <form class="contact-form reveal" id="waForm" onsubmit="return sp_wa_submit(event)">
    <h2><?= e($contact['form_title']) ?></h2>
    <?php /* v4.39.0 (Hari 39): honeypot anti-bot — tersembunyi dari manusia */ ?>
    <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Jangan diisi<input type="text" name="hp" tabindex="-1" autocomplete="off"></label></div>
    <div class="cf-row">
      <div class="field"><label for="cfName"><?= e($contact['f_name']) ?></label>
        <input class="select" type="text" id="cfName" maxlength="60" autocomplete="name"></div>
      <div class="field cf-wide"><label for="cfMsg"><?= e($contact['f_msg']) ?></label>
        <input class="select" type="text" id="cfMsg" maxlength="200"></div>
    </div>
    <button class="btn btn-gold" type="submit"><?= e($contact['f_send']) ?></button>
    <p class="m-note" style="text-align:start"><?= e($contact['f_note']) ?></p>
  </form>

  <?php /* v4.38.0 (Hari 38): form konsultasi budget — pesan terstruktur ke WA admin */ ?>
  <form class="contact-form reveal" id="cstForm" onsubmit="return sp_consult_submit(event)" style="margin-top:26px">
    <h2><?= e(t('cst.title')) ?></h2>
    <p class="sec-sub"><?= e(t('cst.sub')) ?></p>
    <?php /* v4.39.0 (Hari 39): honeypot anti-bot */ ?>
    <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Jangan diisi<input type="text" name="hp" tabindex="-1" autocomplete="off"></label></div>
    <div class="cf-row">
      <div class="field"><label for="csName"><?= e(t('cst.name')) ?></label>
        <input class="select" type="text" id="csName" maxlength="60" autocomplete="name"></div>
      <div class="field"><label for="csWa"><?= e(t('cst.wa')) ?></label>
        <input class="select" type="text" id="csWa" maxlength="25" inputmode="tel" autocomplete="tel"></div>
    </div>
    <div class="cf-row">
      <div class="field"><label for="csBudget"><?= e(t('cst.budget')) ?></label>
        <select class="select" id="csBudget">
          <option value="">—</option>
          <?php foreach (['b1', 'b2', 'b3', 'b4', 'b5'] as $bk): ?><option value="<?= e(t('cst.' . $bk)) ?>"><?= e(t('cst.' . $bk)) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field cf-wide"><label for="csWish"><?= e(t('cst.wish')) ?></label>
        <input class="select" type="text" id="csWish" maxlength="200" placeholder="<?= e(t('cst.ph')) ?>"></div>
    </div>
    <button class="btn btn-gold" type="submit"><?= e(t('cst.send')) ?></button>
    <p class="m-note" style="text-align:start"><?= e(t('cst.note')) ?></p>
  </form>
</div>
<?php
$ld = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => t('nav.home'), 'item' => canonical_url('/')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => $contact['crumb'], 'item' => canonical_url('/kontak')],
]];
echo '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
layout_footer($page);
