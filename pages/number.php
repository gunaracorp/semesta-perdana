<?php
/* Halaman: Detail nomor (/nomor/{id}/{slug}) */
global $CFG;
$id = (int)$matches[1];
$slug = isset($matches[2]) ? $matches[2] : '';
$x = null;
foreach ($GLOBALS['INDEX'] as $v) { if ($v['id'] === $id) { $x = $v; break; } }
if (!$x) { http_response_code(404); require SP_BASE_DIR . '/pages/404.php'; return; }
$wantSlug = number_slug($x['n']);
if ($slug !== $wantSlug) { header('Location: ' . url($x['path']), true, 301); exit; }

$spinLucky = isset($_GET['spin']) && $_GET['spin'] === '1'; /* v4.20.0 Hari 20 */

$page = [
    'title' => t('number_page.title_tpl', ['n' => fnum($x['n']), 'op' => $x['op']]),
    'desc'  => t('number_page.desc_tpl', ['n' => fnum($x['n']), 'op' => $x['op'], 'p' => fmt_idr($x['p'])]),
    /* v4.73.0 (Hari 73): OG khusus nomor unggulan bila dibangun builder; fallback og-katalog */
    'og_image' => is_file(SP_BASE_DIR . '/assets/og/og-num-' . (int)$x['id'] . '.png')
        ? '/assets/og/og-num-' . (int)$x['id'] . '.png' : '/assets/og/og-katalog.png',
    'path'  => $x['path'],
    'nav'   => 'catalog',
    'body_class' => 'page-number' . ($spinLucky ? ' spin-lucky' : ''),
];
layout_header($page);

/* nomor serupa (v4.26.0 Hari 26): 4 kandidat — kategori utama sama,
   diurutkan kedekatan harga (upsell natural), fallback operator sama.
   v5.1.0: pencarian top-4 berjalan (tanpa menampung semua kandidat) —
   hasil setara dgn sort penuh, hemat memori untuk dataset 177 ribu. */
$sim = [];
$simIds = [];
foreach ($GLOBALS['INDEX'] as $v) {
    if ($v['id'] === $x['id'] || $v['s'] !== 'AVAILABLE') continue;
    if ($x['primary'] && $v['primary'] === $x['primary']) {
        $diff = abs($v['p'] - $x['p']);
        if (count($sim) < 4) { $sim[] = $v; $simIds[$v['id']] = 1; continue; }
        /* ganti kandidat terjauh bila $v lebih dekat harga (urutan seri tetap stabil) */
        $worst = -1.0; $wi = -1;
        foreach ($sim as $i2 => $c) { $d2 = abs($c['p'] - $x['p']); if ($d2 > $worst) { $worst = $d2; $wi = $i2; } }
        if ($diff < $worst) { $simIds[(int)$sim[$wi]['id']] = null; $sim[$wi] = $v; $simIds[$v['id']] = 1; }
    }
}
usort($sim, function ($a, $b) use ($x) { return abs($a['p'] - $x['p']) <=> abs($b['p'] - $x['p']); });
if (count($sim) < 4) {
    foreach ($GLOBALS['INDEX'] as $v) {
        if ($v['id'] === $x['id'] || $v['s'] !== 'AVAILABLE' || isset($simIds[$v['id']])) continue;
        if ($v['op'] === $x['op']) { $sim[] = $v; $simIds[$v['id']] = 1; }
        if (count($sim) >= 4) break;
    }
}
$sim = array_slice($sim, 0, 4);

$ld = [
    ['@context' => 'https://schema.org', '@type' => 'Product',
        'name' => 'Nomor ' . fnum($x['n']),
        'sku' => preg_replace('/\D/', '', $x['n']), /* v4.9.0 */
        'category' => $x['primary'] ? t('cats.' . $x['primary']) : $x['op'],
        'description' => t('number_page.desc_tpl', ['n' => fnum($x['n']), 'op' => $x['op'], 'p' => fmt_idr($x['p'])]),
        'brand' => ['@type' => 'Brand', 'name' => $CFG['site_name']], /* v4.9.0 */
        'itemCondition' => 'https://schema.org/NewCondition', /* v4.9.0 */
        'url' => canonical_url($x['path']), /* v4.9.0 */
        'offers' => ['@type' => 'Offer', 'price' => $x['p'], 'priceCurrency' => 'IDR',
            'availability' => $x['s'] === 'AVAILABLE' ? 'https://schema.org/InStock' : ($x['s'] === 'SOLD' ? 'https://schema.org/SoldOut' : 'https://schema.org/LimitedAvailability'),
            'priceValidUntil' => date('Y-m-d', strtotime('+30 days')), /* v4.9.0 */
            'seller' => ['@type' => 'Organization', 'name' => $CFG['site_name'], 'url' => canonical_url('/')], /* v4.9.0 */
            'url' => canonical_url($x['path'])]],
    ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => t('nav.home'), 'item' => canonical_url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => t('nav.catalog'), 'item' => canonical_url('/katalog')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => fnum($x['n']), 'item' => canonical_url($x['path'])]],
    ],
];
?>
<section class="page-hero page-hero-slim"><div class="container">
  <?= crumb_html([[t('nav.home'), '/'], [t('nav.catalog'), '/katalog'], [fnum($x['n']), '']]) ?>
  <div class="num-hero reveal">
    <div class="nh-top">
      <span class="op-chip"><?= e($x['op']) ?></span>
      <span class="kode-chip" title="Kode toko reseller induk">🏪 <?= e($x['kode'] ?? sp_kode_toko($x['n'])) ?></span>
      <span class="status-chip <?= status_class($x['s']) ?>"><?= e(status_label($x['s'])) ?></span>
      <?php if ($spinLucky): ?><span class="lucky-chip">✦ <?= e(t('spin.lucky')) ?></span><?php endif; ?>
    </div>
    <?php /* v9.1.1: nomor utama jadi <h1> — halaman detail sebelumnya TANPA
       heading sama sekali (audit aksesibilitas/SEO). style inherit agar
       tampilan .nh-num tidak berubah. */ ?>
    <h1 class="num nh-num" style="margin:0;font-size:inherit;font-weight:inherit"><?= e(fnum($x['n'])) ?></h1>
    <div class="pat m-pat"><?php foreach (chip_labels($x) as $c): ?><span class="p-chip"><?= e($c) ?></span><?php endforeach; ?><?= score_chip($x['n']) /* v8.0.0: Skor Cantik 0-100 */ ?></div>
    <?php /* v4.51.0 (Hari 51): harga jual (markup) + harga sumber selalu transparan */
    $dp = sp_display_price($x); $pct = sp_markup_pct($x); ?>
    <div class="m-price"><?= e(fmt_idr($dp)) ?></div>
    <div class="m-meta">
      <div><?= e(t('number_page.m_operator')) ?><b><?= e($x['op']) ?></b></div>
      <div><?= e(t('number_page.m_cat')) ?><b><?= e($x['primary'] ? t('cats.' . $x['primary']) : '—') ?></b></div>
      <?php if ($dp !== (int)$x['p']): ?><div><?= e(t('price.src')) ?><b><?= e(fmt_idr($x['p'])) ?> +<?= (int)$pct ?>%</b></div><?php endif; ?>
      <div><?= e(t('number_page.m_updated')) ?><b><?= e(fdate($x['added'])) ?></b></div>
      <?php /* v4.43.0 (Hari 43): kesegaran data saat halaman dibuka */ $fr = sp_data_freshness(); ?>
      <div><?= e(t('fresh.title')) ?><b><?= e($fr['age'] !== null && $fr['age'] < 1 ? t('fresh.now') : t('fresh.ago', ['m' => fmt_num($fr['age'] ?? 0)])) ?></b></div>
      <?php /* v4.44.0 (Hari 44): status booking aktif */ $bkMap = sp_bookings_map(); ?>
      <?php if (isset($bkMap[$x['n']])): ?><div><?= e(t('book.until', ['d' => date('d-m-Y H:i', $bkMap[$x['n']])])) ?></div><?php endif; ?>
      <?php /* v8.0.0: jumlah dilihat NYATA (analitik anonim situs, bukan rekayasa) */
      $vViews = sp_views(); $vk = parse_url($x['path'], PHP_URL_PATH) ?: $x['path'];
      $vKey = isset($vViews[$vk]) ? $vk : null;
      if ($vKey !== null && $vViews[$vKey] > 0): ?>
      <div><?= e(t('urg.views_lbl')) ?><b><?= e(fmt_num($vViews[$vKey])) ?>×</b></div>
      <?php endif; ?>
      <div><?= e(t('number_page.m_source')) ?><b><?= e(t('number_page.m_source_val')) ?></b></div>
    </div>
    <?php /* v4.79.0 (Hari 79): badge kemitraan grup resmi di detail nomor */ ?>
    <a class="grp-badge" href="https://basmallahperdana.com" target="_blank" rel="noopener" title="basmallahperdana.com groups">✦ <?= e(t('footer.group')) ?> <b>basmallahperdana.com groups</b></a>
    <div class="m-actions">
      <a class="btn btn-gold" href="<?= e(wa_link($x)) ?>" target="_blank" rel="noopener"><?= e(t('card.wa')) ?></a>
      <button type="button" class="cart-btn" aria-label="<?= e(t('cart.add')) ?>" data-cart="<?= (int)$x['id'] ?>" data-n="<?= e(fnum($x['n'])) ?>" data-p="<?= e(fmt_idr($x['p'])) ?>" data-pn="<?= (int)$x['p'] ?>" data-path="<?= e($x['path']) ?>">+ <?= e(t('cart.add')) ?></button>
      <button class="btn btn-ghost" type="button" data-copy="<?= e(fnum($x['n'])) ?>"><?= e(t('number_page.copy')) ?></button>
      <a class="btn btn-ghost" href="<?= e(url('/sertifikat') . '?nomor=' . rawurlencode($x['n'])) ?>">🏅 <?= e(t('cert.title')) ?></a>
    </div>
    <?php /* v8.0.0: SIMULASI CICILAN + TAWAR HARGA — fitur andalan situs nomor cantik besar.
       Cicilan: estimasi ramah (tanpa bunga tersembunyi, final via admin) dgn slider tenor.
       Tawar: WhatsApp prefilled penawaran wajar (90% harga) — batas jujur dinyatakan. */
    $dpCicilan = $dp; ?>
    <div class="fin-row">
      <div class="fin-card">
        <div class="fin-title">💳 <?= e(t('cicil.title')) ?></div>
        <div class="fin-tenors" role="group" aria-label="<?= e(t('cicil.title')) ?>">
          <?php foreach ([3, 6, 12] as $tn): ?>
          <button type="button" class="fin-tenor<?= $tn === 3 ? ' cur' : '' ?>" data-tenor="<?= $tn ?>" data-price="<?= (int)$dpCicilan ?>"><?= $tn ?>× <?= e(t('cicil.mo')) ?></button>
          <?php endforeach; ?>
        </div>
        <div class="fin-out" id="finOut" data-tpl="<?= e(t('cicil.permo_tpl', ['n' => '{n}'])) ?>"><?= e(t('cicil.permo_tpl', ['n' => fmt_idr((int)ceil($dpCicilan / 3 / 1000) * 1000)])) ?></div>
        <div class="fin-note"><?= e(t('cicil.note')) ?></div>
        <a class="btn btn-ghost btn-sm" href="https://wa.me/<?= e($CFG['wa_admin']) ?>?text=<?= e(rawurlencode(t('cicil.wa_tpl', ['n' => fnum($x['n']), /* v9.1.2: fmt_num bukan fmt_idr — template sudah memuat "Rp {p}", fmt_idr menghasilkan "Rp Rp" */ 'p' => fmt_num($dpCicilan)]))) ?>" target="_blank" rel="noopener"><?= e(t('cicil.cta')) ?></a>
      </div>
      <div class="fin-card">
        <div class="fin-title">🤝 <?= e(t('tawar.title')) ?></div>
        <div class="fin-out"><?= e(t('tawar.base_tpl', ['p' => fmt_idr((int)(ceil($dpCicilan * 0.9 / 1000) * 1000))])) ?></div>
        <div class="fin-note"><?= e(t('tawar.note')) ?></div>
        <a class="btn btn-ghost btn-sm" href="https://wa.me/<?= e($CFG['wa_admin']) ?>?text=<?= e(rawurlencode(t('tawar.wa_tpl', ['n' => fnum($x['n']), 'p' => fmt_idr($dpCicilan), 'o' => fmt_idr((int)(ceil($dpCicilan * 0.9 / 1000) * 1000))]))) ?>" target="_blank" rel="noopener"><?= e(t('tawar.btn')) ?></a>
      </div>
    </div>
    <p class="m-note"><?= e(t('number_page.note')) ?></p>
    <?= /* v4.74.0 (Hari 74): tombol bagikan dgn pelacakan kampanye ?ref=share-{kanal} */
        sp_share_html(canonical_url($x['path']), sprintf(t('share.text'), fnum($x['n']))) ?>
  </div>
</div></section>

<?php if (count($sim) > 0): ?>
<section class="sec" style="padding-top:28px">
  <div class="container">
    <div class="sec-head reveal">
      <span class="sec-k"><?= e(t('number_page.similar')) ?></span>
    </div>
    <div class="grid"><?php foreach ($sim as $v) echo card_html($v); ?></div>
  </div>
</section>
<?php endif; ?>
<?php
echo '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
layout_footer($page);
