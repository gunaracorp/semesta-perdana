<?php
/* Halaman: Beranda */
global $CFG, $INDEX;
$stats = ['total' => count($INDEX), 'avail' => 0, 'ops' => [], 'cats' => []];
/* v9.0.0: hitungan kategori dihitung SATU pass (31 kategori × 177 ribu baris
   = 5,5 juta iterasi bila diulang per kartu — kini sekali lewat saja)
   v11.2.0: operator kini berhitungan (bukan sekadar set) untuk pita operator. */
foreach ($INDEX as $x) {
    if ($x['s'] === 'AVAILABLE') { $stats['avail']++; foreach ($x['cats'] as $c) $stats['cats'][$c] = ($stats['cats'][$c] ?? 0) + 1; }
    $stats['ops'][$x['op']] = ($stats['ops'][$x['op']] ?? 0) + 1;
}
/* v11.2.0: hitungan per rentang harga — dasar pita "Jelajah per Harga" ala
   kepadatan induk basmallahperdana.com, angka nyata dari dataset (R4). */
$rangeCounts = sp_range_counts();
$page = [
    'title' => t('hero.badge'),
    'desc'  => t('hero.sub'),
    'path'  => '/',
    'nav'   => 'home',
    'body_class' => 'page-home',
];
layout_header($page);
/* v11.2.0: banner darurat mode CSV 600 — kondisi "beranda 600 nomor" kini
   SELALU terlihat jelas (bukan diam-diam), lengkap 3 langkah pemulihan. */
echo sp_src_banner_html();
$catMeta = sp_cat_meta();
/* v11.3.0 STOK MINGGUAN: seksi "Terbaru" juga hanya memajang AVAILABLE —
   nomor terjual tidak boleh muncul di etalase mana pun (bisa dicari lewat
   filter Terjual katalog & tetap hidup halaman detailnya untuk SEO). */
$featured = []; $latest = array_values(array_filter($INDEX, function ($x) { return $x['s'] === 'AVAILABLE'; }));
foreach ($INDEX as $x) { if ($x['s'] === 'AVAILABLE') $featured[] = $x; }
usort($featured, function ($a, $b) { return $b['p'] <=> $a['p']; });
$featured = array_slice($featured, 0, 8);
usort($latest, function ($a, $b) { return $b['added'] <=> $a['added']; });
$latest = array_slice($latest, 0, 8);
/* v11.1.0: TERBAIK PER KATEGORI — kepadatan listing situs pusat, kualitas kartu v11.
   3 kategori favorit × 8 nomor tersedia termahal, SEMUA dirender server (R2:
   terlihat tanpa JS). Angka = stok tersedia nyata (R4, tanpa hardcode). */
$bestCats = ['kembar', 'pasangan', 'ekor88'];
$best = array_fill_keys($bestCats, []);
foreach ($INDEX as $x) {
    if ($x['s'] !== 'AVAILABLE') continue;
    foreach ($bestCats as $bc) {
        if (in_array($bc, $x['cats'], true)) $best[$bc][] = $x;
    }
}
foreach ($bestCats as $bc) {
    usort($best[$bc], function ($a, $b) { return $b['p'] <=> $a['p']; });
    $best[$bc] = array_slice($best[$bc], 0, 8);
}
$artsList = tr('articles');
$artMeta = [ ['apa-itu-nomor-cantik', 1767844800], ['memilih-nomor-untuk-bisnis', 1771046400], ['rahasia-ekor-88', 1772688000] ];
?>
<section class="hero" id="beranda">
  <canvas id="stars" aria-hidden="true"></canvas>
  <div class="container hero-grid">
    <div class="hero-copy">
      <span class="kicker"><?= e(t('hero.badge')) ?></span>
      <?php /* v4.99.0 (Hari 99): chip pengumuman rilis sempurna */ ?>
      <p style="margin:10px 0 0"><a href="<?= e(url('/riwayat-versi')) ?>" style="display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border-radius:999px;border:1px solid rgba(109,40,217,.4);background:rgba(109,40,217,.08);color:var(--acc2);font-size:.78rem;font-weight:700;text-decoration:none">🏆 <?= e(t('rel.chip')) ?></a></p>
      <h1><?= e(t('hero.title')) ?> <span class="accent"><?= e(t('hero.accent')) ?></span></h1>
      <p class="lead"><?= e(t('hero.sub')) ?></p>
      <form class="search-box" action="<?= e(url('/katalog')) ?>" method="get" role="search">
        <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
        <input type="search" name="q" autocomplete="off" placeholder="<?= e(t('hero.search_ph')) ?>" aria-label="<?= e(t('hero.search_aria')) ?>">
        <button class="btn btn-gold" type="submit"><?= e(t('actions.search')) ?></button>
      </form>
      <div class="hint-chips" aria-label="<?= e(t('hero.search_aria')) ?>">
        <?php foreach (['*8888', '0812*', '*1212*', '*88', '*2025'] as $qc): ?>
        <a class="h-chip" href="<?= e(url('/katalog?q=' . rawurlencode($qc))) ?>"><?= e($qc) ?></a>
        <?php endforeach; ?>
      </div>
      <p class="search-hint"><?= e(t('hero.search_hint')) ?></p>
      <div class="hero-stats">
        <?php /* v8.1.1 (fix): count-up v8 tak pernah jalan — JS menarget
           [data-count] tapi atributnya tak pernah dirender. Sekarang tiap
           .stat-n membawa data-count; angka server-rendered tetap sebagai
           fallback no-JS, JS menganimasikan 0 → target saat terlihat. */ ?>
        <div class="stat reveal"><div class="stat-n" data-count="<?= (int)$stats['total'] ?>"><?= e(fmt_num($stats['total'])) ?></div><div class="stat-l"><?= e(t('stats.total')) ?></div></div>
        <div class="stat reveal" data-d="1"><div class="stat-n" data-count="<?= (int)$stats['avail'] ?>"><?= e(fmt_num($stats['avail'])) ?></div><div class="stat-l"><?= e(t('stats.avail')) ?></div></div>
        <div class="stat reveal" data-d="2"><div class="stat-n" data-count="<?= (int)count($stats['ops']) ?>"><?= e(fmt_num(count($stats['ops']))) ?></div><div class="stat-l"><?= e(t('stats.ops')) ?></div></div>
        <div class="stat reveal" data-d="3"><div class="stat-n" data-count="<?= (int)count($stats['cats']) ?>"><?= e(fmt_num(count($stats['cats']))) ?></div><div class="stat-l"><?= e(t('stats.cats')) ?></div></div>
      </div>
      <p class="updated"><?= e(t('hero.updated')) ?> <b><?= e(sp_now_updated()) ?></b></p>
    </div>
    <div class="hero-visual" aria-hidden="true">
      <div class="orbit o1"></div>
      <div class="orbit o2"></div>
      <div class="sample-card">
        <div class="sc-top"><span class="op-chip"><?= e($INDEX[0]['op']) ?></span><span class="status-chip <?= status_class($INDEX[0]['s']) ?>"><?= e(status_label($INDEX[0]['s'])) ?></span></div>
        <div class="sc-num"><?= e(fnum($INDEX[0]['n'])) ?></div>
        <div class="sc-pat"><?php foreach (array_slice(chip_labels($INDEX[0]), 0, 2) as $c): ?><span class="p-chip"><?= e($c) ?></span><?php endforeach; ?></div>
        <div class="sc-price"><?= e(fmt_idr($INDEX[0]['p'])) ?></div>
        <div class="sample-tag"><?= e(t('hero.sample_note')) ?></div>
      </div>
      <span class="float-c f1">88</span>
      <span class="float-c f2">1234</span>
      <span class="float-c f3">×4</span>
    </div>
  </div>
</section>

<section class="sec" id="kategori">
  <div class="container">
    <div class="sec-head center reveal">
      <span class="sec-k"><?= e(t('home.cat_kicker')) ?></span>
      <h2 class="sec-title"><?= e(t('home.cat_title')) ?></h2>
      <p class="sec-sub"><?= e(t('home.cat_sub')) ?></p>
    </div>
    <div class="cat-grid">
      <?php foreach ($catMeta as $key => $meta): $n = $stats['cats'][$key] ?? 0; ?>
      <a class="cat-card" data-cat="<?= e($key) ?>" href="<?= e(url('/kategori/' . $meta['slug'])) ?>">
        <div class="cat-code"><i class="cat-dot" aria-hidden="true"></i> <?= e($meta['code']) ?></div>
        <div class="cat-name"><?= e(t('cats.' . $key)) ?></div>
        <div class="cat-count"><?= e(t('category_page.count_tpl', ['n' => fmt_num($n)])) ?></div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php /* v11.2.0: PITA HARGA + PITA OPERATOR — kelengkapan jelajah ala kepadatan
   induk basmallahperdana.com: 10 rentang harga dengan hitungan nyata dan
   operator berhitungan, semua chip menuju hasil terfilter (R2 tanpa JS). */ ?>
<section class="sec" id="jelajah" style="padding-top:0">
  <div class="container">
    <div class="sec-head center reveal">
      <span class="sec-k"><?= e(t('homex.range_k')) ?></span>
      <h2 class="sec-title"><?= e(t('homex.range_t')) ?></h2>
      <p class="sec-sub"><?= e(t('homex.range_s')) ?></p>
    </div>
    <?php $selPriceLbl = function ($r) {
        if (!isset($r['min'])) return t('price_range.below', ['v' => fmt_compact($r['max'])]);
        if (!isset($r['max'])) return t('price_range.above', ['v' => fmt_compact($r['min'])]);
        return t('price_range.between', ['a' => fmt_compact($r['min']), 'b' => fmt_compact($r['max'])]);
    }; ?>
    <div class="range-strip">
      <?php foreach (price_ranges() as $i => $r): ?>
      <a class="range-chip" href="<?= e(url('/katalog?price=' . $i)) ?>">
        <span class="range-lbl"><?= e($selPriceLbl($r)) ?></span>
        <span class="range-n"><?= e(fmt_num($rangeCounts[$i] ?? 0)) ?> <?= e(t('homex.range_unit')) ?></span>
      </a>
      <?php endforeach; ?>
    </div>
    <div class="sec-head center reveal" style="margin-top:26px">
      <span class="sec-k"><?= e(t('homex.ops_k')) ?></span>
      <h2 class="sec-title"><?= e(t('homex.ops_t')) ?></h2>
    </div>
    <div class="range-strip">
      <?php foreach (sp_op_meta() as $opName => $opMeta): if (($stats['ops'][$opName] ?? 0) === 0) continue; ?>
      <a class="range-chip op-strip" data-op="<?= e($opName) ?>" href="<?= e(url('/operator/' . $opMeta['slug'])) ?>">
        <span class="range-lbl"><?= e($opName) ?></span>
        <span class="range-n"><?= e(fmt_num($stats['ops'][$opName])) ?> <?= e(t('homex.range_unit')) ?></span>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="sec" id="unggulan" style="padding-top:0">
  <div class="container">
    <div class="sec-head reveal">
      <span class="sec-k"><?= e(t('home.feat_kicker')) ?></span>
      <h2 class="sec-title"><?= e(t('home.feat_title')) ?></h2>
      <p class="sec-sub"><?= e(t('home.feat_sub')) ?></p>
    </div>
    <div class="grid"><?php foreach ($featured as $x) echo card_html($x); ?></div>
    <div class="load-wrap"><a class="btn btn-ghost" href="<?= e(url('/katalog?sort=desc')) ?>"><?= e(t('home.see_all')) ?></a></div>
  </div>
</section>

<?php /* v11.1.0: TERBAIK PER KATEGORI — blok nomor langsung di beranda ala
   kepadatan basmallahperdana.com (server-rendered, tanpa JS, harga + WA) */ ?>
<section class="sec" id="terbaik" style="padding-top:0">
  <div class="container">
    <div class="sec-head reveal">
      <span class="sec-k"><?= e(t('homex.best_k')) ?></span>
      <h2 class="sec-title"><?= e(t('homex.best_t')) ?></h2>
      <p class="sec-sub"><?= e(t('homex.best_s')) ?></p>
    </div>
    <?php foreach ($bestCats as $bc): $spArr = $best[$bc]; if (!count($spArr)) continue; ?>
    <div class="best-cat">
      <div class="best-cat-head">
        <h3 class="best-cat-title"><i class="cat-dot" aria-hidden="true"></i> <?= e(t('cats.' . $bc)) ?> <span class="best-cat-n"><?= e(fmt_num($stats['cats'][$bc] ?? 0)) ?></span></h3>
        <a class="link-btn" href="<?= e(url('/kategori/' . $catMeta[$bc]['slug'])) ?>"><?= e(t('home.see_all')) ?> →</a>
      </div>
      <div class="grid"><?php foreach ($spArr as $x) echo card_html($x); ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<section class="sec" id="terbaru" style="padding-top:0">
  <div class="container">
    <div class="sec-head reveal">
      <span class="sec-k"><?= e(t('home.latest_kicker')) ?></span>
      <h2 class="sec-title"><?= e(t('home.latest_title')) ?></h2>
      <p class="sec-sub"><?= e(t('home.latest_sub')) ?></p>
    </div>
    <div class="grid"><?php foreach ($latest as $x) echo card_html($x); ?></div>
    <div class="load-wrap"><a class="btn btn-ghost" href="<?= e(url('/katalog')) ?>"><?= e(t('home.see_all')) ?></a></div>
  </div>
</section>

<section class="sec" id="cara" style="padding-top:0">
  <div class="container">
    <div class="sec-head center reveal">
      <span class="sec-k"><?= e(t('home.how_kicker')) ?></span>
      <h2 class="sec-title"><?= e(t('home.how_title')) ?></h2>
      <p class="sec-sub"><?= e(t('home.how_sub')) ?></p>
    </div>
    <div class="steps"><?php foreach (tr('steps') as $i => $s): ?>
      <div class="step"><div class="step-n">0<?= $i + 1 ?></div><h3><?= e($s['t']) ?></h3><p><?= e($s['d']) ?></p></div>
    <?php endforeach; ?></div>
    <div class="load-wrap"><a class="btn btn-ghost" href="<?= e(url('/cara-pembelian')) ?>"><?= e(t('nav.buy')) ?> →</a></div>
  </div>
</section>

<section class="sec" id="keunggulan" style="padding-top:0">
  <div class="container">
    <div class="sec-head center reveal">
      <span class="sec-k"><?= e(t('home.adv_kicker')) ?></span>
      <h2 class="sec-title"><?= e(t('home.adv_title')) ?></h2>
      <p class="sec-sub"><?= e(t('home.adv_sub')) ?></p>
    </div>
    <div class="adv-grid"><?php foreach (tr('advs') as $i => $a): ?>
      <div class="adv"><div class="adv-ic"><?= sp_icons()[$i % 6] ?></div><h3><?= e($a['t']) ?></h3><p><?= e($a['d']) ?></p></div>
    <?php endforeach; ?></div>
  </div>
</section>

<section class="sec" id="faq">
  <div class="container">
    <div class="sec-head center reveal">
      <span class="sec-k"><?= e(t('home.faq_kicker')) ?></span>
      <h2 class="sec-title"><?= e(t('home.faq_title')) ?></h2>
      <p class="sec-sub"><?= e(t('home.faq_sub')) ?></p>
    </div>
    <div class="acc"><?php foreach (tr('faqs') as $f): ?>
      <div class="acc-item">
        <button class="acc-btn" type="button" aria-expanded="false"><span><?= e($f['q']) ?></span><span class="acc-x" aria-hidden="true"></span></button>
        <div class="acc-body"><p><?= e($f['a']) ?></p></div>
      </div>
    <?php endforeach; ?></div>
  </div>
</section>

<section class="sec" id="artikel" style="padding-top:0">
  <div class="container">
    <div class="sec-head center reveal">
      <span class="sec-k"><?= e(t('home.art_kicker')) ?></span>
      <h2 class="sec-title"><?= e(t('home.art_title')) ?></h2>
      <p class="sec-sub"><?= e(t('home.art_sub')) ?></p>
    </div>
    <div class="art-grid">
      <?php foreach ($artMeta as $am): $slug = $am[0]; $art = isset($artsList[$slug]) ? $artsList[$slug] : null;
        if (!$art) continue; ?>
      <a class="art-card" href="<?= e(url('/artikel/' . $slug)) ?>">
        <span class="art-tag"><?= e(fdate($am[1])) ?></span>
        <h3><?= e($art['title']) ?></h3>
        <p><?= e($art['excerpt']) ?></p>
      </a>
      <?php endforeach; ?>
    </div>
    <div class="load-wrap"><a class="btn btn-ghost" href="<?= e(url('/artikel')) ?>"><?= e(t('nav.articles')) ?> →</a></div>
  </div>
</section>

<section class="sec" id="kontak" style="padding-top:0">
  <div class="container">
    <div class="contact-box reveal">
      <span class="sec-k"><?= e(t('home.contact_kicker')) ?></span>
      <h2 class="sec-title"><?= e(t('home.contact_title')) ?></h2>
      <p class="sec-sub"><?= e(t('home.contact_sub')) ?></p>
      <div class="contact-actions">
        <a class="btn btn-gold" href="https://wa.me/<?= e($CFG['wa_admin']) ?>?text=<?= e(rawurlencode(str_replace(['{n}', '{p}'], ['…', '…'], t('number_page.wa_text')))) ?>" target="_blank" rel="noopener"><?= e(t('home.contact_wa')) ?></a>
        <div class="contact-meta">
          <span><?= e(t('home.contact_hours')) ?></span>
          <span><?= e(t('home.contact_area')) ?></span>
        </div>
      </div>
    </div>
  </div>
</section>
<?php layout_footer($page);
