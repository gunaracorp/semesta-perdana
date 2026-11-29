<?php
/**
 * Footer global. Dipanggil: layout_footer($page);
 * Kredit & kepemilikan: PT Solusi Digital Manajemen Internasional — Tasikmalaya (sejak 2015).
 */
function layout_footer($page) {
    global $CFG, $LNG;
    $cats = sp_cat_meta();
    $footerCats = ['kembar', 'pasangan', 'berurutan', 'ekor88', 'tahun'];
    // kredit mitra: [ikon, label-i18n, nama, domain, url|'']
    $credits = [
        ['server',  'footer.hosting', 'Juragan Website', 'juraganwebsite.web.id', 'https://juraganwebsite.web.id'],
        ['gear',    'footer.manage',  'Digiman.id · PT Digital Bisnis Manajemen', 'digiman.id', 'https://digiman.id'],
        ['design',  'footer.design',  'PT Top Konsultan Internasional', 'Top Konsultan Internasional', ''],
        ['shield',  'footer.permit',  'Pusat Perizinan', 'pusatperizinan.com', 'https://pusatperizinan.com'],
    ];
    $icons = [
        'server' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="6" rx="2"/><rect x="3" y="14" width="18" height="6" rx="2"/><path d="M7 7h.01M7 17h.01"/></svg>',
        'gear'   => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.87l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.7 1.7 0 0 0-1.87-.34 1.7 1.7 0 0 0-1 1.55V21a2 2 0 1 1-4 0v-.09a1.7 1.7 0 0 0-1-1.55 1.7 1.7 0 0 0-1.87.34l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.7 1.7 0 0 0 .34-1.87 1.7 1.7 0 0 0-1.55-1H3a2 2 0 1 1 0-4h.09a1.7 1.7 0 0 0 1.55-1 1.7 1.7 0 0 0-.34-1.87l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.7 1.7 0 0 0 1.87.34h.01a1.7 1.7 0 0 0 1-1.55V3a2 2 0 1 1 4 0v.09a1.7 1.7 0 0 0 1 1.55 1.7 1.7 0 0 0 1.87-.34l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.7 1.7 0 0 0-.34 1.87v.01a1.7 1.7 0 0 0 1.55 1H21a2 2 0 1 1 0 4h-.09a1.7 1.7 0 0 0-1.55 1z"/></svg>',
        'design' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 19l7-7 3 3-7 7-3-3z"/><path d="M18 13l-1.5-7.5L2 2l3.5 14.5L13 18l5-5z"/><path d="M2 2l7.586 7.586"/><circle cx="11" cy="11" r="2"/></svg>',
        'shield' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M9 12l2 2 4-4"/></svg>',
    ];
    ?>
</main>
<footer class="site-footer">
  <div class="container f-grid">
    <div class="f-col f-brand">
      <a class="brand" href="<?= e(url('/')) ?>">
        <svg width="38" height="38" viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="32" r="31" fill="rgba(217,180,91,.08)" stroke="rgba(217,180,91,.5)"/><circle cx="32" cy="32" r="24" fill="none" stroke="#d9b45b" stroke-width="1.7"/><text x="32" y="41" font-family="Georgia,serif" font-size="26" fill="#f3d98b" text-anchor="middle">S</text></svg>
        <span class="brand-txt"><span class="brand-name"><?= e($CFG['site_name']) ?></span></span>
      </a>
      <p class="f-about"><?= e(t('footer.about')) ?></p>
    </div>
    <div class="f-col">
      <h4><?= e(t('footer.nav')) ?></h4>
      <ul>
        <li><a href="<?= e(url('/')) ?>"><?= e(t('nav.home')) ?></a></li>
        <li><a href="<?= e(url('/katalog')) ?>"><?= e(t('nav.catalog')) ?></a></li>
        <li><a href="<?= e(url('/operator')) ?>"><?= e(t('opl.title')) ?></a></li>
        <li><a href="<?= e(url('/kategori/kembar')) ?>"><?= e(t('nav.categories')) ?></a></li>
        <li><a href="<?= e(url('/statistik-harga')) ?>"><?= e(t('heat.title')) ?></a></li>
        <li><a href="<?= e(url('/peruntukan')) ?>">🔮 <?= e(t('prt.crumb')) ?></a></li>
        <li><a href="<?= e(url('/cara-pembelian')) ?>"><?= e(t('nav.buy')) ?></a></li>
        <li><a href="<?= e(url('/tentang')) ?>"><?= e(t('nav.about')) ?></a></li>
        <li><a href="<?= e(url('/izin')) ?>"><?= e(t('izin.kicker')) ?></a></li>
        <li><a href="<?= e(url('/status')) ?>"><?= e(t('stat.title')) ?></a></li>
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
        <li><a href="<?= e(url('/trending')) ?>"><?= e(t('tr.title')) ?></a></li>
        <li><a href="<?= e(url('/lencana')) ?>"><?= e(t('bd.title')) ?></a></li>
        <li><a href="<?= e(url('/bandingkan')) ?>"><?= e(t('cmp.title')) ?></a></li>
        <li><a href="<?= e(url('/tasikmalaya')) ?>"><?= e(t('lok.title')) ?></a></li>
        <li><a href="<?= e(url('/privasi')) ?>"><?= e(t('legal.privasi')) ?></a></li>
        <li><a href="<?= e(url('/ketentuan')) ?>"><?= e(t('legal.ketentuan')) ?></a></li>
        <li><a href="<?= e(url('/sitemap.xml')) ?>">Sitemap</a></li>
      </ul>
    </div>
  </div>
  <div class="container f-credits">
    <h4 class="f-credits-title"><?= e(t('footer.credits')) ?></h4>
    <div class="credit-grid">
      <?php foreach ($credits as [$ico, $label, $name, $dom, $href]): ?>
      <?php if ($href !== ''): ?>
      <a class="credit-card" href="<?= e($href) ?>" target="_blank" rel="noopener">
      <?php else: ?>
      <div class="credit-card">
      <?php endif; ?>
        <span class="c-ico"><?= $icons[$ico] ?></span>
        <span class="c-label"><?= e(t($label)) ?></span>
        <span class="c-name"><?= e($name) ?></span>
        <span class="c-dom"><?= e($dom) ?></span>
      <?php if ($href !== ''): ?>
      </a>
      <?php else: ?>
      </div>
      <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php /* v4.40.0 (Hari 40): badge keamanan — janji yang benar-benar diterapkan situs */ ?>
    <div class="sec-badges">
      <span class="sec-badge"><?= e(t('sec.https')) ?></span>
      <span class="sec-badge"><?= e(t('sec.nodata')) ?></span>
      <a class="sec-badge" href="<?= e(url('/privasi')) ?>"><?= e(t('sec.policy')) ?></a>
    </div>
    <?php /* v6.5.0: MARKETPLACE RESMI — TikTok Shop/Shopee/Tokopedia/Lazada; url kosong = chip "Segera" */ ?>
    <div class="f-market">
      <h4><?= e(t('footer.market')) ?></h4>
      <?= sp_marketplace_chips() ?>
    </div>
    <div class="f-own">
      <svg class="own-crest" viewBox="0 0 64 64" aria-hidden="true">
        <path d="M32 4l22 8v16c0 15-9.5 25.5-22 32C19.5 53.5 10 43 10 28V12l22-8z" fill="rgba(217,180,91,.08)" stroke="#d9b45b" stroke-width="2"/>
        <path d="M32 12l14 5v11c0 10-6 17-14 21-8-4-14-11-14-21V17l14-5z" fill="none" stroke="rgba(217,180,91,.45)" stroke-width="1.2"/>
        <text x="32" y="40" font-family="Georgia,serif" font-size="24" fill="#f3d98b" text-anchor="middle">SP</text>
      </svg>
      <?php /* v6.0.0: nama rilis resmi dari pemilik — Super App Semesta Perdana v.6 */ ?>
      <p class="super-badge">Super App Semesta Perdana · v.8</p>
      <p class="own-label"><?= e(t('footer.own')) ?></p>
      <p class="own-name">PT Solusi Digital Manajemen Internasional</p>
      <p class="own-sub">Tasikmalaya · <?= e(t('footer.since')) ?> 2015</p>
      <?php /* v6.0.0: legal resmi sesuai kartu NPWP KPP Pratama Tasikmalaya */ ?>
      <p class="own-legal">NPWP 03.989.768.1-425.000 · KPP Pratama Tasikmalaya<br>KP Gunung Guntur RT. 22 RW. 6, Padasuka, Sukarame, Kab. Tasikmalaya, Jawa Barat</p>
    </div>
    <p class="f-group"><?= e(t('footer.group')) ?> <a href="https://basmallahperdana.com" target="_blank" rel="noopener">basmallahperdana.com</a> <span aria-hidden="true">·</span> <?= e(t('footer.group_parent')) ?> <span aria-hidden="true">·</span> <a href="https://semestaperdana.web.id" target="_blank" rel="noopener">semestaperdana.web.id</a> <?= e(t('footer.group_official')) ?></p>
  </div>
  <div class="container f-bottom">
    <p class="copy">© <?= date('Y') ?> <?= e($CFG['site_name']) ?> · <?= e(preg_replace('#^https?://#', '', SP_CANONICAL)) ?> — <?= e(t('footer.rights')) ?><span class="v-chip" title="Versi aplikasi">v<?= e($CFG['app_version'] ?? '4.0.0') ?></span></p>
    <p class="disclaimer"><?= e(t('footer.disclaimer')) ?></p>
  </div>
</footer>
<?php /* v4.69.0 (Hari 69): bottom-nav mobile — tap target ≥44px, aria-current halaman aktif */ ?>
<nav class="bottom-nav" aria-label="<?= e(t('nav.aria')) ?>">
  <a href="<?= e(url('/')) ?>"<?= ($page['path'] ?? '') === '/' ? ' aria-current="page"' : '' ?>><span>🏠</span><?= e(t('nav.home')) ?></a>
  <a href="<?= e(url('/katalog')) ?>"<?= ($page['path'] ?? '') === '/katalog' ? ' aria-current="page"' : '' ?>><span>🔍</span><?= e(t('nav.catalog')) ?></a>
  <a href="<?= e(url('/kontak')) ?>"<?= ($page['path'] ?? '') === '/kontak' ? ' aria-current="page"' : '' ?>><span>💬</span><?= e(t('nav.contact')) ?></a>
  <a class="bn-wa" href="https://wa.me/<?= e($CFG['wa_admin']) ?>" target="_blank" rel="noopener"><span>📱</span><?= e(t('card.wa')) ?></a>
</nav>
<button class="backtop" id="backTop" type="button" aria-label="<?= e(t('actions.back_top')) ?>"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M12 19V5M5 12l7-7 7 7"/></svg></button>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script src="<?= e((defined('SP_BASE_PATH') ? SP_BASE_PATH : '') . '/assets/js/main.js?v=24') ?>" defer></script>
</body>
</html>
    <?php
}
