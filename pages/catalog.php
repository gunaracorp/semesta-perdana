<?php
/* Halaman: Katalog (pencarian + filter + pagination server-side) */

/* v4.57.0 (Hari 57): cache statis — GET saja, tanpa ?ref=, invalidasi otomatis
   saat data sumber berubah (kunci memuat mtime CSV/bookings + versi). */
$spCacheOn = (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') && !isset($_GET['ref']);
$spCacheKey = '';
if ($spCacheOn) {
    $spUri = (string)($_SERVER['REQUEST_URI'] ?? '/katalog');
    $spUri = preg_replace('/([?&])ref=[^&]*/', '$1', $spUri);
    /* v4.77.0 (Hari 77): cache HIT juga harus tercatat di trending */
    if (preg_match('/[?&]q=([0-9]{3,})/', $spUri, $spQm)) sp_search_hit($spQm[1]);
    $spCacheKey = 'cat-' . sha1($spUri . '|' . ($GLOBALS['LNG']['code'] ?? 'id') . '|' . sp_cache_bust());
    $spHit = sp_cache_get($spCacheKey);
    if ($spHit !== null) { echo $spHit; return; }
    ob_start();
}

global $CFG;
$q      = isset($_GET['q']) ? (string)$_GET['q'] : '';
$op     = isset($_GET['op']) ? (string)$_GET['op'] : '';
$cat    = isset($_GET['cat']) ? (string)$_GET['cat'] : '';
$status = isset($_GET['status']) ? (string)$_GET['status'] : '';
$price  = isset($_GET['price']) ? (string)$_GET['price'] : '';
$sort   = isset($_GET['sort']) ? (string)$_GET['sort'] : 'new';
/* v4.17.0-v4.19.0: rentang harga bebas, operator multi-pilih, tingkat kembaran */
$pmin   = isset($_GET['pmin']) && preg_match('/^\d+$/', (string)$_GET['pmin']) ? (string)$_GET['pmin'] : '';
$pmax   = isset($_GET['pmax']) && preg_match('/^\d+$/', (string)$_GET['pmax']) ? (string)$_GET['pmax'] : '';
if ($pmin !== '' && $pmax !== '' && (float)$pmin > (float)$pmax) { [$pmin, $pmax] = [$pmax, $pmin]; }
/* v15.2.0 FIX BUG 500 (produksi sejak v4.18.0!): $ops dipakai di bawah
   (array_keys($ops) utk ops[]) SEBELUM didefinisikan — sp_op_meta() baru
   dipanggil di baris 45, sehingga SETIAP submit checkbox operator
   multi-pilih (?ops[]=…) meledak TypeError → HTTP 500. Sekarang meta
   operator dimuat lebih awal; baris lama dihapus (tak diduplikasi). */
$ops = sp_op_meta();
$opsSel = isset($_GET['ops']) && is_array($_GET['ops']) ? array_values(array_intersect($_GET['ops'], array_keys($ops))) : [];
$twin   = isset($_GET['twin']) && in_array((string)$_GET['twin'], ['2','3','4','5'], true) ? (string)$_GET['twin'] : '';
$seq    = isset($_GET['seq']) && in_array((string)$_GET['seq'], ['3','4','5','6'], true) ? (string)$_GET['seq'] : '';
/* v11.2.0: POSISI pola (depan/tengah/belakang — khas induk basmallahperdana.com)
   + PER HALAMAN (12/24/48/96 — shareable via URL, default dari config) */
$pos    = isset($_GET['pos']) && in_array((string)$_GET['pos'], ['depan', 'tengah', 'belakang'], true) ? (string)$_GET['pos'] : '';
$per    = isset($_GET['per']) && in_array((string)$_GET['per'], ['12','24','48','96'], true) ? (int)$_GET['per'] : 0;
/* v6.0.0: kode toko — daftar persis induk basmallahperdana.com; '*' = Semua Kode */
$kodeRaw = (string)($_GET['kode'] ?? '');
$kode    = ($kodeRaw === '*' || in_array($kodeRaw, $CFG['store_codes'] ?? [], true)) ? $kodeRaw : '';
$pageno = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;

/* v4.77.0 (Hari 77): catat pencarian nyata (digit ≥3, anonim) — dasar /trending */
if ($q !== '') sp_search_hit($q);

if ($op !== '' && !isset($ops[$op])) $op = '';
$catKeys = array_keys(sp_cat_meta());
/* v15.1.0 FIX BUG KATEGORI: ?cat= yang membawa SLUG (mis. 'ekor-88', 'pola-ab-ab'
   — bentuk yang terlihat di URL /kategori/{slug}) sebelumnya DIBUANG diam-diam
   ($cat = ''), sehingga katalog menampilkan SEMUA nomor seolah filter tidak
   jalan. Kini slug dijemput dan dipetakan balik ke kunci kategorinya. */
if ($cat !== '' && !in_array($cat, $catKeys, true)) {
    $catBySlug = cat_by_slug($cat);
    $cat = $catBySlug !== null ? (string)$catBySlug : '';
}
if (!in_array($status, ['AVAILABLE', 'RESERVED', 'SOLD'], true)) $status = '';
if (!in_array($sort, ['new', 'asc', 'desc', 'score'], true)) $sort = 'new'; /* v8.0.0: +tercantik */
$ranges = price_ranges();
if ($price !== '' && !isset($ranges[(int)$price])) $price = '';

$filters = ['q' => $q, 'op' => $op, 'cat' => $cat, 'status' => $status, 'price' => $price, 'sort' => $sort,
            'pmin' => $pmin, 'pmax' => $pmax, 'ops' => $opsSel, 'twin' => $twin, 'seq' => $seq,
            'kode' => $kode, 'pos' => $pos]; /* v6.0.0: +kode toko · v11.2.0: +posisi */
$list = filter_numbers($filters);
$perPage = $per > 0 ? $per : (int)$CFG['per_page'];
$total = count($list);
$pages = max(1, (int)ceil($total / $perPage));
$pageno = min($pageno, $pages);
$shown = array_slice($list, ($pageno - 1) * $perPage, $perPage);

$page = [
    'title' => $pageno > 1
        ? t('catalog_page.title') . ' — ' . t('pager.page', ['n' => fmt_num($pageno)])
        : t('catalog_page.title'),
    'desc'  => t('catalog_page.sub'),
    'path'  => '/katalog' . ($pageno > 1 ? '?page=' . $pageno : ''),
    'nav'   => 'catalog',
    'body_class' => 'page-catalog',
];
layout_header($page);
$selPrice = function ($r) use ($price) {
    if (!isset($r['min'])) return t('price_range.below', ['v' => fmt_compact($r['max'])]);
    if (!isset($r['max'])) return t('price_range.above', ['v' => fmt_compact($r['min'])]);
    return t('price_range.between', ['a' => fmt_compact($r['min']), 'b' => fmt_compact($r['max'])]);
};
?>
<?= page_hero(t('catalog_page.kicker'), t('catalog_page.title'), t('catalog_page.sub'), false) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('catalog_page.crumb'), '']]) ?>
  <?php /* v11.2.0: banner darurat mode CSV 600 — tidak pernah diam-diam lagi */ ?>
  <?= sp_src_banner_html() ?>

  <?php /* v15.1.0 UPGRADE KATALOG: chips kategori cepat — satu klik langsung
     memfilter kategori (paritas tampilan dengan halaman /kategori/*). Chip
     kategori aktif ditandai `cur`. */ ?>
  <div class="cat-quick" style="margin-top:8px">
    <?php foreach (sp_cat_meta() as $spCk => $spCm): ?>
    <a class="h-chip<?= $spCk === $cat ? ' cur' : '' ?>" href="<?= e(url('/katalog?cat=' . rawurlencode($spCk))) ?>"><?= e(t('cats.' . $spCk)) ?></a>
    <?php endforeach; ?>
  </div>

  <?php /* v15.1.0 UPGRADE KATALOG: ringkasan filter aktif — setiap filter
     yang sedang berlaku tampil sebagai chip dengan × untuk melepasnya satu
     per satu tanpa menghapus filter lain (Reset tetap tersedia). */ ?>
  <?php
  $spActChips = [];
  $spRanges = $ranges;
  $spAddChip = function ($key, $label) use (&$spActChips) {
      $gp = $_GET;
      unset($gp[$key], $gp['page']);
      $qs = http_build_query($gp);
      $spActChips[] = ['label' => $label, 'href' => url('/katalog') . ($qs !== '' ? '?' . $qs : '')];
  };
  if ($q !== '')        $spAddChip('q', '"' . $q . '"');
  if ($cat !== '')      $spAddChip('cat', t('cats.' . $cat));
  if ($op !== '')       $spAddChip('op', $op);
  if ($opsSel)          $spAddChip('ops', implode(', ', $opsSel));
  if ($status !== '')   $spAddChip('status', status_label($status));
  if ($price !== '' && isset($spRanges[(int)$price])) $spAddChip('price', $selPrice($spRanges[(int)$price]));
  if ($pmin !== '' || $pmax !== '') $spAddChip('pmin', t('fields2.pmin') . ' ' . fmt_compact((float)($pmin !== '' ? $pmin : 0)) . ' – ' . t('fields2.pmax') . ' ' . ($pmax !== '' ? fmt_compact((float)$pmax) : '∞'));
  if ($twin !== '')     $spAddChip('twin', $twin . '×');
  if ($seq !== '')      $spAddChip('seq', $seq . ' ' . t('fields2.seq'));
  if ($kode !== '' && $kode !== '*') $spAddChip('kode', t('fields.kode') . ': ' . $kode);
  if ($pos !== '')      $spAddChip('pos', t('fields2.pos_' . $pos));
  if ($sort !== 'new')  $spAddChip('sort', t('sorts.' . $sort));
  ?>
  <?php if ($spActChips): ?>
  <div class="cat-quick" style="margin-top:8px">
    <span class="own-label"><?= e(t('filters.active')) ?></span>
    <?php foreach ($spActChips as $spAc): ?>
    <a class="h-chip cur sp-act-chip" href="<?= e($spAc['href']) ?>" title="<?= e(t('actions.reset')) ?>"><span><?= e($spAc['label']) ?></span><span class="sp-chip-x" aria-hidden="true">&times;</span></a>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <form class="filters reveal" method="get" action="<?= e(url('/katalog')) ?>" id="spSearchForm">
    <div class="search-row" style="position:relative">
      <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
      <input type="search" name="q" id="sp-q" value="<?= e($q) ?>" autocomplete="off" placeholder="<?= e(t('hero.search_ph')) ?>" aria-label="<?= e(t('hero.search_aria')) ?>" aria-controls="spInstant" role="combobox" aria-expanded="false">
      <?php /* v4.60.0 (Hari 60): hasil pencarian instan client-side */ ?>
      <div id="spInstant" class="inst-panel" role="listbox" aria-label="<?= e(t('inst.title')) ?>" aria-live="polite" hidden></div>
      <?php if ($q !== ''): ?><a class="clear-q show" href="<?= e(url('/katalog')) ?>" aria-label="<?= e(t('results.empty_title')) ?>">&times;</a><?php endif; ?>
    </div>
    <div class="select-row">
      <div class="field"><label for="fOp"><?= e(t('fields.op')) ?></label>
        <select class="select" id="fOp" name="op">
          <option value=""><?= e(t('fields.all_op')) ?></option>
          <?php foreach (array_keys($ops) as $o): ?><option value="<?= e($o) ?>"<?= $o === $op ? ' selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?>
        </select></div>
      <?php /* v4.18.0 (Hari 18): operator multi-pilih — menang atas op tunggal */ ?>
      <div class="field"><label><?= e(t('fields2.ops')) ?></label>
        <div class="ops-checks">
          <?php foreach (array_keys($ops) as $o): ?>
          <label class="op-check"><input type="checkbox" name="ops[]" value="<?= e($o) ?>"<?= in_array($o, $opsSel, true) ? ' checked' : '' ?>><?= e($o) ?></label>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="field"><label for="fCat"><?= e(t('fields.cat')) ?></label>
        <select class="select" id="fCat" name="cat">
          <option value=""><?= e(t('fields.all_cat')) ?></option>
          <?php foreach (sp_cat_meta() as $k => $m): ?><option value="<?= e($k) ?>"<?= $k === $cat ? ' selected' : '' ?>><?= e(t('cats.' . $k)) ?></option><?php endforeach; ?>
        </select></div>
      <?php /* v6.0.0: KODE TOKO — penyamaan dropdown "Kode" induk basmallahperdana.com ('*' = Semua Kode) */ ?>
      <div class="field"><label for="fKode"><?= e(t('fields.kode')) ?></label>
        <select class="select" id="fKode" name="kode">
          <option value="*"><?= e(t('fields.kode_all')) ?></option>
          <?php foreach ($CFG['store_codes'] as $kc): ?><option value="<?= e($kc) ?>"<?= $kc === $kode ? ' selected' : '' ?>><?= e($kc) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label for="fStatus"><?= e(t('fields.status')) ?></label>
        <select class="select" id="fStatus" name="status">
          <option value=""><?= e(t('fields.all_status')) ?></option>
          <?php foreach (['AVAILABLE', 'RESERVED', 'SOLD'] as $s): ?><option value="<?= e($s) ?>"<?= $s === $status ? ' selected' : '' ?>><?= e(status_label($s)) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label for="fPrice"><?= e(t('fields.price')) ?></label>
        <select class="select" id="fPrice" name="price">
          <option value=""><?= e(t('price_range.all')) ?></option>
          <?php foreach ($ranges as $i => $r): ?><option value="<?= $i ?>"<?= (string)$i === $price ? ' selected' : '' ?>><?= e($selPrice($r)) ?></option><?php endforeach; ?>
        </select></div>
      <?php /* v4.17.0 (Hari 17): rentang harga bebas min–max — v11.5.1: field-wide (span 2 kolom),
        dulu min-width:264px inline meluber ke kolom URUTKAN → label saling menumpuk */ ?>
      <div class="field field-wide"><label><?= e(t('fields2.pmin')) ?> — <?= e(t('fields2.pmax')) ?></label>
        <div class="pminmax">
          <input id="fPmin" name="pmin" inputmode="numeric" pattern="\d*" placeholder="0" value="<?= e($pmin) ?>" aria-label="<?= e(t('fields2.pmin')) ?>">
          <input id="fPmax" name="pmax" inputmode="numeric" pattern="\d*" placeholder="∞" value="<?= e($pmax) ?>" aria-label="<?= e(t('fields2.pmax')) ?>">
        </div>
      </div>
      <div class="field"><label for="fSort"><?= e(t('fields.sort')) ?></label>
        <select class="select" id="fSort" name="sort">
          <?php foreach (['new', 'asc', 'desc', 'score'] as $sk): ?><option value="<?= e($sk) ?>"<?= $sk === $sort ? ' selected' : '' ?>><?= e(t('sorts.' . $sk)) ?></option><?php endforeach; ?>
        </select></div>
      <?php /* v4.19.0 (Hari 19): tingkat kembaran & keberurutan minimal */ ?>
      <div class="field"><label for="fTwin"><?= e(t('fields2.twin')) ?></label>
        <select class="select" id="fTwin" name="twin">
          <option value=""><?= e(t('fields2.any')) ?></option>
          <?php foreach (['2','3','4','5'] as $tv): ?><option value="<?= $tv ?>"<?= $tv === $twin ? ' selected' : '' ?>><?= $tv ?>×</option><?php endforeach; ?>
        </select></div>
      <div class="field"><label for="fSeq"><?= e(t('fields2.seq')) ?></label>
        <select class="select" id="fSeq" name="seq">
          <option value=""><?= e(t('fields2.any')) ?></option>
          <?php foreach (['3','4','5','6'] as $sq): ?><option value="<?= $sq ?>"<?= $sq === $seq ? ' selected' : '' ?>><?= $sq ?> berurutan</option><?php endforeach; ?>
        </select></div>
      <?php /* v11.2.0: POSISI pola — depan/tengah/belakang ala induk basmallahperdana.com */ ?>
      <div class="field"><label for="fPos"><?= e(t('fields2.pos')) ?></label>
        <select class="select" id="fPos" name="pos">
          <option value=""><?= e(t('fields2.pos_all')) ?></option>
          <?php foreach (['depan', 'tengah', 'belakang'] as $pv): ?><option value="<?= e($pv) ?>"<?= $pv === $pos ? ' selected' : '' ?>><?= e(t('fields2.pos_' . $pv)) ?></option><?php endforeach; ?>
        </select></div>
      <?php /* v11.2.0: PER HALAMAN — 12/24/48/96, ikut tersimpan di URL (shareable) */ ?>
      <div class="field"><label for="fPer"><?= e(t('fields2.per')) ?></label>
        <select class="select" id="fPer" name="per">
          <?php foreach (['12','24','48','96'] as $pv2): ?><option value="<?= $pv2 ?>"<?= (string)$perPage === $pv2 ? ' selected' : '' ?>><?= $pv2 ?></option><?php endforeach; ?>
        </select></div>
    </div>
    <div class="filter-submit"><button class="btn btn-gold" type="submit"><?= e(t('actions.search')) ?></button>
      <?php /* v4.20.0 (Hari 20): Spin Semesta — ikut anggaran pmax bila diisi */ ?>
      <a class="btn btn-ghost" href="<?= e(url('/spin') . ($pmax !== '' ? '?max=' . rawurlencode($pmax) : '')) ?>"><?= e(t('spin.btn')) ?></a>
      <a class="link-btn" href="<?= e(url('/katalog')) ?>"><?= e(t('actions.reset')) ?></a></div>
  </form>

  <?php /* v8.0.0: PATTERN BUILDER VISUAL — rakit pola nomor slot demi slot
     (fitur andalan situs nomor cantik besar): 4 slot digit bebas + penempatan
     awalan/tengah/ekoran → query wildcard otomatis ke pencarian instan. */ ?>
  <div class="pb-box reveal" id="pbBox">
    <div class="pb-head"><span class="pb-ico" aria-hidden="true">🧩</span>
      <div><div class="pb-title"><?= e(t('build.title')) ?></div>
      <div class="pb-sub"><?= e(t('build.sub')) ?></div></div>
    </div>
    <div class="pb-row">
      <div class="pb-place">
        <label for="pbPos"><?= e(t('build.place')) ?></label>
        <select class="select" id="pbPos">
          <option value="pre"><?= e(t('build.pre')) ?></option>
          <option value="mid" selected><?= e(t('build.mid')) ?></option>
          <option value="suf"><?= e(t('build.suf')) ?></option>
        </select>
      </div>
      <div class="pb-slots" role="group" aria-label="<?= e(t('build.title')) ?>">
        <?php for ($spi = 0; $spi < 4; $spi++): ?>
        <select class="select pb-slot" data-slot="<?= $spi ?>" aria-label="<?= e(t('build.slot')) ?> <?= $spi + 1 ?>">
          <option value="">*</option>
          <?php for ($d = 0; $d <= 9; $d++): ?><option value="<?= $d ?>"><?= $d ?></option><?php endfor; ?>
        </select>
        <?php endfor; ?>
      </div>
      <button type="button" class="btn btn-gold btn-sm" id="pbApply"><?= e(t('build.apply')) ?></button>
      <span class="pb-q" id="pbQ" aria-live="polite"></span>
    </div>
  </div>

  <div class="results-head">
    <p id="resCount"><?= $total > 0 ? t('results.showing', ['a' => fmt_num(count($shown)), 'b' => fmt_num($total)]) : '' ?>
      <?php /* v4.43.0 (Hari 43): chip kesegaran data real-time */ $fr = sp_data_freshness(); ?>
      <span class="fresh-chip" title="sha1 sumber: <?= e($fr['sha']) ?>">● <?= e($fr['age'] !== null && $fr['age'] < 1 ? t('fresh.now') : t('fresh.ago', ['m' => fmt_num($fr['age'] ?? 0)])) ?></span>
    </p>
    <a class="link-btn" href="<?= e(url('/katalog')) ?>"><?= e(t('actions.reset')) ?></a>
  </div>
  <?php /* v4.79.0 (Hari 79): badge kemitraan grup resmi */ ?>
  <a class="grp-badge reveal" href="https://basmallahperdana.com" target="_blank" rel="noopener" title="basmallahperdana.com groups">✦ <?= e(t('footer.group')) ?> <b>basmallahperdana.com groups</b></a>
  <?php /* v4.15.0 (Hari 15): chip filter pintar semantik yang aktif */
  $semFound = sp_semantic_detect($q);
  if ($semFound): ?>
  <div class="cat-quick" style="margin-top:8px">
    <span class="own-label"><?= e(t('sem.active')) ?></span>
    <?php $seenLbl = [];
    foreach ($semFound as $rule): if (isset($seenLbl[$rule['label']])) continue; $seenLbl[$rule['label']] = 1; ?>
    <span class="h-chip cur"><?= e(t($rule['label'])) ?></span>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php /* v4.16.0 (Hari 16) + v4.28.0: saran fuzzy — saat 0 hasil, ATAU query teks
     tanpa digit yang tidak mengandung makna semantik (mis. salah ketik 'kembat') */
  $qDigits = preg_replace('/\D/', '', $q);
  $sug = ($q !== '' && ($total === 0 || ($qDigits === '' && !$semFound))) ? sp_suggest($q) : [];
  if ($sug): ?>
  <div class="fuzzy-box">
    <p class="own-label"><?= e(t('fuzzy.didyou')) ?></p>
    <div class="cat-quick">
      <?php foreach ($sug as $s): ?><a class="h-chip cur" href="<?= e(url('/katalog') . '?q=' . rawurlencode($s['q'])) ?>"><?= e($s['text']) ?></a><?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($total === 0): ?>
  <div class="empty">
    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.5" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5M8.5 11h5"/></svg>
    <h3><?= e(t('results.empty_title')) ?></h3>
    <p><?= e(t('results.empty_sub')) ?></p>
  </div>
  <?php else: ?>
  <div class="grid"><?php foreach ($shown as $x) echo card_html($x); ?></div>
  <?php endif; ?>
  <?= pagination_html($total, $perPage, $pageno, '/katalog') ?>
  <?php /* v4.12.0 (Hari 12): atribusi sumber resmi */ ?>
  <p class="m-note" style="text-align:center;margin-top:18px"><?= e(t('attr_line')) ?></p>
</div>
<?php
/* JSON-LD BreadcrumbList */
$crumbLd = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => t('nav.home'), 'item' => canonical_url('/')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => t('catalog_page.crumb'), 'item' => canonical_url('/katalog')],
]];
echo '<script type="application/ld+json">' . json_encode($crumbLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
/* v8.0.0: ItemList JSON-LD — 12 nomor teratas halaman ini sebagai ItemList of Product
   (kandidat rich result listing mesin pencari; posisi = urutan tampil nyata) */
$ilItems = [];
foreach (array_slice($shown, 0, 12) as $ix => $item) {
    $ilItems[] = ['@type' => 'ListItem', 'position' => $ix + 1,
        'url' => canonical_url($item['path']),
        'name' => 'Nomor ' . fnum($item['n'])];
}
if ($ilItems) {
    $ilLd = ['@context' => 'https://schema.org', '@type' => 'ItemList',
        'name' => t('catalog_page.crumb') . ' — ' . $CFG['site_name'],
        'numberOfItems' => count($ilItems), 'itemListElement' => $ilItems];
    echo '<script type="application/ld+json">' . json_encode($ilLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . '</script>';
}
layout_footer($page);

if ($spCacheOn && $spCacheKey !== '') {
    $spHtml = ob_get_clean();
    sp_cache_save($spCacheKey, $spHtml);
    echo $spHtml;
}
