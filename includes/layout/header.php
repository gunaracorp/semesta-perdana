<?php
/**
 * Header global. Dipanggil: layout_header($page);
 * $page keys: title, desc, path, nav, ld (array JSON-LD), body_class, crumbs (opsional)
 */
function layout_header($page) {
    global $CFG, $LNG, $L;
    $langCode = $LNG['code'];
    $dir = ($langCode === 'ar') ? 'rtl' : 'ltr';
    $path = isset($page['path']) ? $page['path'] : '/';
    $canonical = canonical_url($path);
    $title = $page['title'] . ' | ' . $CFG['site_name'];
    $desc = isset($page['desc']) ? $page['desc'] : $CFG['tagline'];
    $nav = isset($page['nav']) ? $page['nav'] : '';
    $siteUrl = SP_BASE_URL;
    $basePath = defined('SP_BASE_PATH') ? SP_BASE_PATH : ''; /* v5.1.1: aset statis relatif-root — kebal mixed content */
    ?>
<!DOCTYPE html>
<html lang="<?= e($langCode) ?>" dir="<?= e($dir) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<?php /* v6.5.0 (dewan SEO 46 pakar): directives Google+Rich Results — preview gambar penuh utk Discover/News */ ?>
<meta name="robots" content="<?= isset($page['noindex']) ? 'noindex, follow' : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1' ?>">
<link rel="canonical" href="<?= e($canonical) ?>">
<?php /* v6.5.0: hreflang SETIAP bahasa termasuk bahasa halaman ini (self-referencing, pola wajib Google) + x-default */ ?>
<?php foreach ($CFG['langs_enabled'] as $hc): ?>
<link rel="alternate" hreflang="<?= e($hc) ?>" href="<?= e(canonical_url($path) . '?lang=' . $hc) ?>">
<?php endforeach; ?>
<link rel="alternate" hreflang="x-default" href="<?= e(canonical_url($path)) ?>">
<?php /* v11.5.0 ROBOT SEO: kanal RSS artikel — pembaca & agregator mendapat sinyal konten segar */ ?>
<link rel="alternate" type="application/rss+xml" title="<?= e($CFG['site_name']) ?> — <?= e(t('nav.articles')) ?>" href="<?= e(canonical_url('/rss.xml')) ?>">
<?php /* v6.5.0: verifikasi mesin pencari — terisi di config seo (Google/Bing/Yandex), kosong = tak dicetak */ ?>
<?php if (!empty($CFG['seo']['google_site_verification'])): ?><meta name="google-site-verification" content="<?= e($CFG['seo']['google_site_verification']) ?>">
<?php endif; ?>
<?php if (!empty($CFG['seo']['bing_site_verification'])): ?><meta name="msvalidate.01" content="<?= e($CFG['seo']['bing_site_verification']) ?>">
<?php endif; ?>
<?php if (!empty($CFG['seo']['yandex_site_verification'])): ?><meta name="yandex-verification" content="<?= e($CFG['seo']['yandex_site_verification']) ?>">
<?php endif; ?>
<meta name="theme-color" content="#f7f5fc">
<?php /* v6.5.0: geo-targeting lokal (Bing & mesin lokal) — Tasikmalaya, Jawa Barat */ ?>
<meta name="geo.region" content="ID-JB">
<meta name="geo.placename" content="Tasikmalaya, Jawa Barat, Indonesia">
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e($CFG['site_name']) ?>">
<meta property="og:title" content="<?= e($page['title']) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($canonical) ?>">
<meta property="og:locale" content="<?= e($langCode) ?>">
<?php foreach ($CFG['langs_enabled'] as $hc): if ($hc === $langCode) continue; ?>
<meta property="og:locale:alternate" content="<?= e($hc) ?>">
<?php endforeach; ?>
<?php /* v4.73.0 (Hari 73): og:image per halaman — kartu share 1200×630 dibangun builder (assets/og/); default og-home */ ?>
<meta property="og:image" content="<?= e($siteUrl . ($page['og_image'] ?? '/assets/og/og-home.png')) ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="<?= e($page['title']) ?> — <?= e($CFG['site_name']) ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:image" content="<?= e($siteUrl . ($page['og_image'] ?? '/assets/og/og-home.png')) ?>">
<meta name="twitter:image:alt" content="<?= e($page['title']) ?> — <?= e($CFG['site_name']) ?>">
<meta name="twitter:title" content="<?= e($page['title']) ?>">
<meta name="twitter:description" content="<?= e($desc) ?>">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Ccircle cx='32' cy='32' r='31' fill='%236d28d9'/%3E%3Ccircle cx='32' cy='32' r='25' fill='none' stroke='%23e9ddff' stroke-width='2.5'/%3E%3Ccircle cx='53' cy='14' r='3.5' fill='%23ffffff'/%3E%3Ctext x='32' y='42' font-family='Georgia,serif' font-size='28' fill='%23ffffff' text-anchor='middle'%3ES%3C/text%3E%3C/svg%3E">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<?php /* v4.10.0 audit: weight 800 tak terpakai dihapus; v4.11.0 (Hari 11): CSS font non-render-blocking + preload CSS utama */ ?>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
<noscript><link href="https://fonts.googleapis.com/css2?family=Sora:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet"></noscript>
<?php /* v9.1.0 "SATU CAHAYA": sistem tema siang/malam DIHAPUS TOTAL (permintaan
   pemilik) — satu tema gelap kontras absolut; tidak ada lagi localStorage
   sp_theme, tombol 🌙, atau anti-flash script yang bisa membuat tombol mati. */ ?>
<link rel="preload" as="style" fetchpriority="high" href="<?= e($basePath . '/assets/css/style.css?v=28') ?>">
<link rel="stylesheet" href="<?= e($basePath . '/assets/css/style.css?v=28') ?>">
<?php /* v10.0.0 CMS: override aksen brand dari CMS (config.brand_accent) —
   kosong = pakai bawaan tema AMETHIS IMPERIUM */ ?>
<?php if (function_exists('sp_accent_vars') && !empty($CFG['brand_accent'])): ?><style><?= sp_accent_vars($CFG['brand_accent']) ?></style><?php endif; ?>
<?php /* v4.59.0 (Hari 59): PWA dasar — manifest + theme-color; SW diregistrasi di main.js */ ?>
<link rel="manifest" href="<?= e($basePath . '/assets/manifest.webmanifest') ?>">
<meta name="theme-color" content="#f7f5fc">
<?php
/* v6.5.0 (dewan SEO 46 pakar): JSON-LD sitewide diperkaya — identitas entitas
   lengkap (logo, NPWP, alamat, kontak, grup induk, marketplace sameAs) agar
   Google & Bing memahami PT, grup bisnis, dan kanal resmi secara eksak. */
$sameAs = [SP_CANONICAL . '/', 'https://basmallahperdana.com', 'https://semestaperdana.web.id'];
foreach (($CFG['marketplace'] ?? []) as $mk) {
    if (!empty($mk['url'])) $sameAs[] = $mk['url'];
}
$sitewide = [
    ['@context' => 'https://schema.org', '@type' => 'Organization',
        'name' => $CFG['site_name'], 'url' => SP_CANONICAL . '/', 'description' => $CFG['tagline'], 'slogan' => $CFG['tagline'],
        'logo' => $siteUrl . '/assets/og/og-home.png', 'image' => $siteUrl . '/assets/og/og-home.png',
        'foundingDate' => '2015', 'areaServed' => ['@type' => 'Country', 'name' => 'Indonesia'],
        'taxID' => '03.989.768.1-425.000',
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'KP Gunung Guntur RT. 22 RW. 6, Padasuka, Sukarame',
            'addressLocality' => 'Tasikmalaya', 'addressRegion' => 'Jawa Barat', 'addressCountry' => 'ID'],
        'contactPoint' => ['@type' => 'ContactPoint', 'contactType' => 'customer service',
            'telephone' => '+' . $CFG['wa_admin'], 'availableLanguage' => ['id', 'en']],
        'parentOrganization' => ['@type' => 'Organization', 'name' => 'Grup Basmallah Perdana', 'url' => 'https://basmallahperdana.com'],
        'sameAs' => $sameAs],
    ['@context' => 'https://schema.org', '@type' => 'WebSite',
        'name' => $CFG['site_name'], 'url' => SP_CANONICAL . '/', 'inLanguage' => $langCode,
        'publisher' => ['@type' => 'Organization', 'name' => $CFG['site_name']],
        'potentialAction' => ['@type' => 'SearchAction', 'target' => SP_CANONICAL . '/katalog?q={search_term_string}', 'query-input' => 'required name=search_term_string']],
    /* v7.0.0 (SEO full power): Store/LocalBusiness — peta lokal & Discover,
       melengkapi halaman /tasikmalaya dengan sinyal NAP terstruktur sitewide. */
    ['@context' => 'https://schema.org', '@type' => 'Store',
        'name' => $CFG['site_name'], 'url' => SP_CANONICAL . '/',
        'image' => $siteUrl . '/assets/og/og-home.png',
        'description' => $desc,
        'priceRange' => 'Rp 100.000 - Rp 15.000.000', 'currenciesAccepted' => 'IDR', 'paymentAccepted' => 'QRIS, Transfer Bank',
        'openingHoursSpecification' => ['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'], 'opens' => '08:00', 'closes' => '21:00'],
        'address' => ['@type' => 'PostalAddress', 'streetAddress' => 'KP Gunung Guntur RT. 22 RW. 6, Padasuka, Sukarame',
            'addressLocality' => 'Tasikmalaya', 'addressRegion' => 'Jawa Barat', 'postalCode' => '46115', 'addressCountry' => 'ID'],
        'telephone' => '+' . $CFG['wa_admin'],
        'parentOrganization' => ['@type' => 'Organization', 'name' => 'Grup Basmallah Perdana', 'url' => 'https://basmallahperdana.com']],
];
$faqsAll = tr('faqs');
if (is_array($faqsAll) && count($faqsAll) > 0) {
    $entities = [];
    foreach ($faqsAll as $f) {
        $entities[] = ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]];
    }
    $sitewide[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $entities];
}
/* v11.4.0 (pasca-99, SEO): BreadcrumbList OTOMATIS — halaman yang belum
   ber-markup breadcrumb kini mengirim Home → {halaman} (2 tingkat, URL
   canonical asli). Allowlist EKSAK karena beberapa halaman (kategori,
   nomor, dst.) mencetak JSON-LD-nya langsung di body lewat echo — header
   tidak bisa mendeteksinya, jadi dedupe otomatis tidak mungkin; allowlist
   menjamin NOL penggandakan. Halaman baru tanpa breadcrumb: tambahkan
   path-nya di sini. */
$spBcAuto = ['/faq', '/artikel', '/toko', '/warna', '/statistik-harga', '/trending',
             '/lencana', '/bandingkan', '/izin', '/privasi', '/ketentuan',
             '/langganan', '/status'];
if (in_array($path, $spBcAuto, true)) {
    $sitewide[] = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => t('nav.home'), 'item' => canonical_url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $page['title'], 'item' => canonical_url($path)],
        ]];
}
$allLd = array_merge($sitewide, isset($page['ld']) && is_array($page['ld']) ? $page['ld'] : []);
foreach ($allLd as $ld): ?>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
<?php endforeach; ?>
<?php /* v4.21.0 (Hari 21): terjemahan & dasar URL untuk skrip klien (banding/riwayat/favorit) */ ?>
<script>window.SP_L10N = <?= json_encode([
    'base' => SP_CANONICAL,
    'cmp_bar' => t('cmp.bar'), 'cmp_go' => t('cmp.go'), 'cmp_clear' => t('cmp.clear'),
    'hx_title' => t('hx.title'), 'hx_clear' => t('hx.clear'),
    /* v15.2.0: filter tersimpan katalog (localStorage) */
    'filters_saved' => t('filters.saved'), 'filters_save' => t('filters.save'),
    'filters_share' => t('filters.share'), 'filters_copied' => t('filters.copied'),
    'filters_ask_name' => t('filters.ask_name'),
    'fav_title' => t('fav.title'), 'fav_add' => t('fav.add'), 'fav_on' => t('fav.on'),
    'fav_bar' => t('fav.bar'), 'fav_wa' => t('fav.wa'), 'fav_clear' => t('fav.clear'),
    'fav_none' => t('fav.none'), 'fav_wamsg' => t('fav.wamsg'),
    /* v4.45.0 (Hari 45): keranjang multi-nomor */
    'cart_title' => t('cart.title'), 'cart_add' => t('cart.add'), 'cart_on' => t('cart.on'),
    'cart_bar' => t('cart.bar'), 'cart_send' => t('cart.send'), 'cart_clear' => t('cart.clear'),
    'cart_none' => t('cart.none'), 'cart_total' => t('cart.total'), 'cart_wamsg' => t('cart.wamsg'),
    /* v4.46.0 (Hari 46): kalkulator bundling */
    'bundle_line' => t('bundle.line'), 'bundle_pay' => t('bundle.pay'),
    /* v4.76.0 (Hari 76): lencana kolektor (badges = dict bersarang) */
    'bd_badges' => (tr('bd')['badges'] ?? []),
    'bd_share' => t('bd.share'),
    /* v4.83.0 (Hari 83): A/B hero varian B */
    'hero_vb' => t('hero.vb'),
    /* v4.52.0 (Hari 52): kupon aktif (publik di /promo juga) + label */
    'coupons' => array_map(function ($c) {
        return ['code' => $c['code'], 'pct' => (int)$c['pct'], 'until' => $c['until'], 'min' => (int)$c['min']];
    }, sp_coupons_active()),
    /* v9.0.0 PRISMA NUSA: label kategori utk hasil pencarian instan (31 kategori) */
    'cats_lbl' => array_combine(array_keys(sp_cat_meta()), array_map(function ($k) {
        return t('cats.' . $k);
    }, array_keys(sp_cat_meta()))),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<?php /* v7.0.0: pengunjung live + notifikasi checkout — data widget di-inject di sini,
   mati otomatis pada halaman admin & bila 'live'['enabled'] false di config */ ?>
<?php $spLiveOn = !empty($CFG['live']['enabled']) && strpos($path, '/admin') !== 0; ?>
<?php if ($spLiveOn): ?>
<?php
$spCoList = [];
if (!empty($CFG['live']['checkout']) && is_file(SP_BASE_DIR . '/data/checkout-dummy.php')) {
    $spCoAll = require SP_BASE_DIR . '/data/checkout-dummy.php';
    if (is_array($spCoAll)) $spCoList = array_slice($spCoAll, 0, 100);
}
?>
<script>window.SP_LIVE={api:<?= json_encode(SP_BASE_PATH . '/api/live') ?>,label:<?= json_encode(t('live.online'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,title:<?= json_encode(t('live.label'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,tickHead:<?= json_encode(t('ticker.head'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,tickTpl:<?= json_encode(t('ticker.tpl'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,tickLive:<?= json_encode(t('ticker.live'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>};window.SP_CHECKOUT={just:<?= json_encode(t('co.just'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,ago:<?= json_encode(t('co.ago'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,list:<?= json_encode($spCoList, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>};</script>
<?php endif; ?>
<?php /* v16.0.0 IMPERIUM: slot $page['head'] — markup <head> tambahan MILIK APLIKASI
   (dibangun server, bukan input pengguna). Dipakai CMS untuk (1) skrip anti-kilat
   preferensi tampilan (mode gelap/dll. diterapkan SEBELUM cat pertama) dan
   (2) tautan CSS/JS kit UI CMS. Halaman lain tidak mengisi slot ini = nol efek. */ ?>
<?php if (!empty($page['head']) && is_string($page['head'])): ?>
<?= $page['head'] ?>
<?php endif; ?>
</head>
<body class="<?= e(isset($page['body_class']) ? $page['body_class'] : 'page') ?>" data-wa-admin="<?= e($CFG['wa_admin']) ?>" data-toast-copied="<?= e(t('number_page.copied')) ?>">
<a class="skip" href="#main"><?= e(t('skip')) ?></a>
<?php /* v6.5.0: banner demo DIHAPUS — situs bisnis resmi penuh, tanpa label pratinjau. */ ?>
<header class="site-header" id="siteHeader">
  <div class="container h-in">
    <a class="brand" href="<?= e(url('/')) ?>" aria-label="<?= e($CFG['site_name']) ?>">
      <svg width="42" height="42" viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="32" r="31" fill="rgba(109,40,217,.08)" stroke="rgba(109,40,217,.5)"/><circle cx="32" cy="32" r="24" fill="none" stroke="#6d28d9" stroke-width="1.7"/><ellipse cx="32" cy="32" rx="30" ry="12" fill="none" stroke="rgba(124,58,237,.35)" stroke-width="1" transform="rotate(-18 32 32)"/><circle cx="53" cy="20" r="2.6" fill="#4c1d95"/><text x="32" y="41" font-family="Georgia,serif" font-size="26" fill="#4c1d95" text-anchor="middle">S</text></svg>
      <span class="brand-txt"><span class="brand-name"><?= e($CFG['site_name']) ?></span><span class="brand-tag"><?= e(t('brand_tag')) ?></span></span>
    </a>
    <nav class="nav" id="mainNav" aria-label="<?= e(t('nav.aria')) ?>">
      <?php /* v11.4.0 "MENU RAPIH" — struktur baru hasil audit tampilan:
         5 item induk (Beranda · Katalog · Nomor ▾ · Bantuan ▾ · Kontak) —
         sebelumnya 8 item dengan label panjang ("Nomor Pasangan", "Cara
         Pembelian") yang patah 2 baris di desktop dan jarak antar item tak
         konsisten. Dua dropdown memakai pola v11.1.0 yang sudah teruji:
         desktop = hover/focus-within, drawer mobile = submenu selalu tampak,
         tanpa JavaScript. Semua slug kategori tetap dari sp_cat_meta(). */ ?>
      <?php $spCat = sp_cat_meta(); ?>
      <ul>
        <li><a href="<?= e(url('/')) ?>"<?= $nav === 'home' ? ' class="active"' : '' ?>><?= e(t('nav.home')) ?></a></li>
        <li><a href="<?= e(url('/katalog')) ?>"<?= $nav === 'catalog' ? ' class="active"' : '' ?>><?= e(t('nav.catalog')) ?></a></li>
        <li class="has-sub<?= in_array($nav, ['categories', 'pasangan'], true) ? ' active-parent' : '' ?>">
          <a href="<?= e(url('/operator')) ?>"<?= in_array($nav, ['categories', 'pasangan'], true) ? ' class="active"' : '' ?>><?= e(t('nav.nomor_menu')) ?><svg class="sub-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></a>
          <ul class="sub">
            <li><a href="<?= e(url('/operator')) ?>">🔍 <?= e(t('opl.title')) ?></a></li>
            <li><a href="<?= e(url('/kategori/' . ($spCat['kembar']['slug'] ?? 'kembar'))) ?>">💎 <?= e(t('cats.kembar')) ?></a></li>
            <li><a href="<?= e(url('/kategori/' . ($spCat['berurutan']['slug'] ?? 'berurutan'))) ?>">📈 <?= e(t('cats.berurutan')) ?></a></li>
            <li><a href="<?= e(url('/kategori/' . ($spCat['ekor88']['slug'] ?? 'ekor88'))) ?>">🍀 <?= e(t('cats.ekor88')) ?></a></li>
            <li><a href="<?= e(url('/kategori/' . ($spCat['tahun']['slug'] ?? 'tahun'))) ?>">📅 <?= e(t('cats.tahun')) ?></a></li>
            <li><a href="<?= e(url('/statistik-harga')) ?>">🔥 <?= e(t('heat.title')) ?></a></li>
            <li class="sub-title"><?= e(t('psg.menu')) ?></li>
            <?php foreach ([4, 5, 6, 7, 8] as $spLv): ?>
            <li><a href="<?= e(url('/pasangan/' . $spLv . '-digit')) ?>"<?= $nav === 'pasangan' && isset($page['psg_level']) && $page['psg_level'] === $spLv ? ' class="sel"' : '' ?>><?= e(t('psg.n_tpl', ['n' => fmt_num($spLv)])) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </li>
        <li class="has-sub<?= in_array($nav, ['buy', 'faq', 'articles', 'about'], true) ? ' active-parent' : '' ?>">
          <a href="<?= e(url('/cara-pembelian')) ?>"<?= in_array($nav, ['buy', 'faq', 'articles', 'about'], true) ? ' class="active"' : '' ?>><?= e(t('nav.help_menu')) ?><svg class="sub-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></a>
          <ul class="sub">
            <li><a href="<?= e(url('/cara-pembelian')) ?>"<?= $nav === 'buy' ? ' class="sel"' : '' ?>><?= e(t('nav.buy')) ?></a></li>
            <li><a href="<?= e(url('/faq')) ?>"<?= $nav === 'faq' ? ' class="sel"' : '' ?>><?= e(t('nav.faq')) ?></a></li>
            <li><a href="<?= e(url('/artikel')) ?>"<?= $nav === 'articles' ? ' class="sel"' : '' ?>><?= e(t('nav.articles')) ?></a></li>
            <li><a href="<?= e(url('/peruntukan')) ?>">🔮 <?= e(t('prt.crumb')) ?></a></li>
            <li><a href="<?= e(url('/tentang')) ?>"<?= $nav === 'about' ? ' class="sel"' : '' ?>><?= e(t('nav.about')) ?></a></li>
          </ul>
        </li>
        <li><a href="<?= e(url('/kontak')) ?>"<?= $nav === 'contact' ? ' class="active"' : '' ?>><?= e(t('nav.contact')) ?></a></li>
      </ul>
    </nav>
    <div class="h-actions">
      <div class="lang">
        <?php /* v11.4.0: pill bahasa ringkas — kode 2 huruf (ID/EN/…) di pil,
           nama penuh tetap di menu dropdown & aria-label. Pil "Bahasa
           Indonesia" penuh sebelumnya memakan lebar menu di semua viewport. */ ?>
        <button class="lang-btn" id="langBtn" type="button" aria-haspopup="true" aria-expanded="false" aria-label="<?= e(t('actions.lang')) ?>" title="<?= e(sp_lang_names()[$langCode]) ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.7 2.6 4 5.6 4 9s-1.3 6.4-4 9c-2.7-2.6-4-5.6-4-9s1.3-6.4 4-9z"/></svg>
          <span class="lang-code"><?= e(strtoupper($langCode)) ?></span>
          <svg class="caret" viewBox="0 0 24 24" fill="none" stroke-width="1.8" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
        </button>
        <ul class="lang-menu" id="langMenu" aria-label="<?= e(t('actions.lang')) ?>">
          <?php foreach ($CFG['langs_enabled'] as $lc): ?>
          <li><a href="<?= e(sp_lang_switch_url($lc)) ?>"<?= $lc === $langCode ? ' class="sel"' : '' ?> hreflang="<?= e($lc) ?>"><span><?= e(sp_lang_names()[$lc]) ?></span><?php if ($lc === $langCode): ?><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M4 12l5 5L20 7"/></svg><?php endif; ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php /* v9.1.0: tombol tema 🌙 DIHAPUS — mode siang/malam tidak ada lagi. */ ?>
      <button class="burger" id="burger" type="button" aria-label="<?= e(t('actions.menu')) ?>" aria-expanded="false"><span></span><span></span><span></span></button>
    </div>
  </div>
</header>
<?php /* v8.0.0: TICKER LIVE — bar pesanan terbaru berjalan di bawah header
   (sosial bukti industri nomor cantik terbesar). CSS-only marquee, pause hover,
   mati otomatis di prefers-reduced-motion & bila 'live' disabled. */ ?>
<?php if ($spLiveOn ?? false): ?>
<div class="sp-ticker" aria-hidden="true">
  <span class="sp-ticker-badge"><span class="sp-ticker-dot"></span>LIVE</span>
  <div class="sp-ticker-clip"><div class="sp-ticker-inner" id="spTicker"></div></div>
</div>
<?php endif; ?>
<main id="main">
    <?php
}
