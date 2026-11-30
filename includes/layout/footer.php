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
        <svg width="38" height="38" viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="32" r="31" fill="rgba(109,40,217,.08)" stroke="rgba(109,40,217,.5)"/><circle cx="32" cy="32" r="24" fill="none" stroke="#6d28d9" stroke-width="1.7"/><text x="32" y="41" font-family="Georgia,serif" font-size="26" fill="#4c1d95" text-anchor="middle">S</text></svg>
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
        <li><a href="<?= e(url('/toko')) ?>">🏪 <?= e(t('toko.title')) ?></a></li>
        <li><a href="<?= e(url('/warna')) ?>">🎨 <?= e(t('warna.title')) ?></a></li>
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
        <?php /* v11.1.0: direktori pasangan 4–8 digit — R9: setiap halaman baru
           masuk nav footer, submenu header, dan sitemap-pages sekaligus */ ?>
        <?php foreach ([4, 5, 6, 7, 8] as $spLv): ?>
        <li><a href="<?= e(url('/pasangan/' . $spLv . '-digit')) ?>">🤝 <?= e(t('psg.n_tpl', ['n' => fmt_num($spLv)])) ?></a></li>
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
        <path d="M32 4l22 8v16c0 15-9.5 25.5-22 32C19.5 53.5 10 43 10 28V12l22-8z" fill="rgba(109,40,217,.08)" stroke="#6d28d9" stroke-width="2"/>
        <path d="M32 12l14 5v11c0 10-6 17-14 21-8-4-14-11-14-21V17l14-5z" fill="none" stroke="rgba(109,40,217,.45)" stroke-width="1.2"/>
        <text x="32" y="40" font-family="Georgia,serif" font-size="24" fill="#4c1d95" text-anchor="middle">SP</text>
      </svg>
      <?php /* v9.0.0: nama rilis resmi — Super App Semesta Perdana v.9 "PRISMA NUSA" */ ?>
      <p class="super-badge">Super App Semesta Perdana · v.<?= e(explode('.', (string)($CFG['app_version'] ?? '11.0.0'))[0]) ?></p>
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
<?php /* v8.1.0: WIDGET WHATSAPP LIVE CHAT — FAB melayang kanan-bawah → panel chat
   (header admin online, gelembung sapaan, 5 chip pertanyaan cepat, input bebas,
   konteks nomor otomatis saat di halaman /nomor). Tanpa storage — pesan langsung
   ke wa.me admin. Kanan-bawah bebas: sp-live & sp-co ada di kiri (RTL mirror). */ ?>
<div class="wac-root" id="wacRoot">
  <div class="wac-panel" id="wacPanel" role="dialog" aria-modal="false" aria-label="<?= e(t('wac.aria')) ?>" hidden>
    <div class="wac-head">
      <div class="wac-ava" aria-hidden="true"><?= e(mb_substr($CFG['site_name'], 0, 1)) ?></div>
      <div class="wac-head-txt">
        <div class="wac-name"><?= e(t('wac.name')) ?></div>
        <div class="wac-status"><span class="wac-dot" aria-hidden="true"></span><?= e(t('wac.status')) ?></div>
      </div>
      <button class="wac-close" id="wacClose" type="button" aria-label="<?= e(t('actions.close')) ?>">×</button>
    </div>
    <div class="wac-body" id="wacBody">
      <div class="wac-msg wac-msg-in"><?= e(t('wac.greet')) ?><span class="wac-time"><?= date('H:i') ?></span></div>
      <div class="wac-chips" id="wacChips">
        <?php foreach (['c1', 'c2', 'c3', 'c4', 'c5'] as $wc): ?>
        <button type="button" class="wac-chip" data-wac="<?= e(t('wac.' . $wc)) ?>"><?= e(t('wac.' . $wc)) ?></button>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="wac-input-row">
      <input class="wac-input" id="wacInput" type="text" placeholder="<?= e(t('wac.ph')) ?>" maxlength="300" aria-label="<?= e(t('wac.ph')) ?>">
      <button class="wac-send" id="wacSend" type="button" aria-label="<?= e(t('wac.send')) ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z"/></svg></button>
    </div>
    <div class="wac-foot"><?= e(t('wac.powered')) ?></div>
  </div>
  <?php /* v8.5.3: FAB = <a> wa.me (bukan button) — WALAU JavaScript gagal/mati,
     tap tombol hijau tetap membuka WhatsApp admin (tidak pernah blank lagi).
     Saat JS hidup, main.js mencegah navigasi default & membuka panel chat. */ ?>
  <a class="wac-fab" id="wacFab" href="https://wa.me/<?= e($CFG['wa_admin']) ?>?text=<?= e(rawurlencode(t('wac.greet'))) ?>" target="_blank" rel="noopener" aria-expanded="false" aria-controls="wacPanel" aria-label="<?= e(t('wac.aria')) ?>">
    <svg viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M16.04 4C9.5 4 4.2 9.3 4.2 15.83c0 2.06.54 4.06 1.56 5.83L4 28l6.5-1.7a11.9 11.9 0 0 0 5.53 1.4h.01c6.53 0 11.84-5.3 11.84-11.84C27.88 9.3 22.57 4 16.04 4zm0 21.5h-.01c-1.7 0-3.37-.46-4.83-1.32l-.35-.2-3.85 1 1.03-3.75-.23-.38a9.63 9.63 0 0 1-1.48-5.14c0-5.33 4.34-9.66 9.67-9.66 2.58 0 5.01 1 6.83 2.83a9.6 9.6 0 0 1 2.83 6.84c0 5.33-4.34 9.67-9.67 9.67zm5.3-7.24c-.29-.15-1.72-.85-1.98-.94-.27-.1-.46-.15-.66.14-.2.3-.77.95-.94 1.15-.17.2-.35.22-.64.07-.3-.15-1.25-.46-2.39-1.47a8.95 8.95 0 0 1-1.65-2.06c-.17-.3-.02-.46.13-.6.13-.14.3-.35.44-.52.15-.17.2-.3.3-.5.1-.19.05-.37-.02-.52-.07-.14-.66-1.58-.9-2.17-.24-.57-.48-.5-.66-.5h-.56c-.2 0-.5.07-.77.37-.27.3-1.02 1-1.02 2.43s1.04 2.82 1.19 3.02c.15.19 2.06 3.14 4.98 4.4.7.3 1.24.48 1.66.62.7.22 1.34.19 1.84.12.56-.09 1.72-.7 1.96-1.38.25-.68.25-1.26.17-1.38-.07-.12-.26-.2-.55-.34z"/></svg>
    <span class="wac-badge" id="wacBadge" aria-hidden="true">1</span>
  </a>
</div>
<script>window.SP_WAC={admin:<?= json_encode($CFG['wa_admin']) ?>,open:<?= json_encode(t('wac.open_hint'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,ctx:<?= json_encode(t('wac.ctx_tpl'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>};</script>
<script src="<?= e((defined('SP_BASE_PATH') ? SP_BASE_PATH : '') . '/assets/js/main.js?v=36') ?>" defer></script>
</body>
</html>
    <?php
}
