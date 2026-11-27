<?php
/**
 * Footer global. Dipanggil: layout_footer($page);
 */
function layout_footer($page) {
    global $CFG, $LNG;
    $cats = sp_cat_meta();
    $footerCats = ['kembar', 'pasangan', 'berurutan', 'ekor88', 'tahun'];
    ?>
</main>
<footer class="site-footer">
  <div class="container f-grid">
    <div class="f-col f-brand">
      <a class="brand" href="<?= e(url('/')) ?>">
        <svg width="38" height="38" viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="32" r="31" fill="rgba(217,180,91,.08)" stroke="rgba(217,180,91,.5)"/><circle cx="32" cy="32" r="24" fill="none" stroke="#d9b45b" stroke-width="1.6"/><text x="32" y="41" font-family="Georgia,serif" font-size="26" fill="#f3d98b" text-anchor="middle">S</text></svg>
        <span class="brand-txt"><span class="brand-name"><?= e($CFG['site_name']) ?></span></span>
      </a>
      <p class="f-about"><?= e(t('footer.about')) ?></p>
    </div>
    <div class="f-col">
      <h4><?= e(t('footer.nav')) ?></h4>
      <ul>
        <li><a href="<?= e(url('/')) ?>"><?= e(t('nav.home')) ?></a></li>
        <li><a href="<?= e(url('/katalog')) ?>"><?= e(t('nav.catalog')) ?></a></li>
        <li><a href="<?= e(url('/kategori/kembar')) ?>"><?= e(t('nav.categories')) ?></a></li>
        <li><a href="<?= e(url('/cara-pembelian')) ?>"><?= e(t('nav.buy')) ?></a></li>
        <li><a href="<?= e(url('/tentang')) ?>"><?= e(t('nav.about')) ?></a></li>
      </ul>
    </div>
    <div class="f-col">
      <h4><?= e(t('footer.cats')) ?></h4>
      <ul>
        <?php foreach ($footerCats as $fc): ?>
        <li><a href="<?= e(url('/kategori/' . $cats[$fc]['slug'])) ?>"><?= e(t('cats.' . $fc)) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="f-col">
      <h4><?= e(t('footer.help')) ?></h4>
      <ul>
        <li><a href="<?= e(url('/faq')) ?>"><?= e(t('nav.faq')) ?></a></li>
        <li><a href="<?= e(url('/kontak')) ?>"><?= e(t('nav.contact')) ?></a></li>
        <li><a href="<?= e(url('/artikel')) ?>"><?= e(t('nav.articles')) ?></a></li>
        <li><a href="<?= e(url('/sitemap.xml')) ?>">Sitemap</a></li>
      </ul>
    </div>
  </div>
  <div class="container f-bottom">
    <p class="copy">© <?= date('Y') ?> <?= e($CFG['site_name']) ?> · <?= e(preg_replace('#^https?://#', '', SP_CANONICAL)) ?> — <?= e(t('footer.rights')) ?></p>
    <p class="disclaimer"><?= e(t('footer.disclaimer')) ?></p>
  </div>
</footer>
<button class="backtop" id="backTop" type="button" aria-label="<?= e(t('actions.back_top')) ?>"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M12 19V5M5 12l7-7 7 7"/></svg></button>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script src="<?= e(SP_BASE_URL . '/assets/js/main.js?v=1') ?>" defer></script>
</body>
</html>
    <?php
}
