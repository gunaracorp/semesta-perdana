<?php
/* Sitemap XML dinamis — v4.7.0 (Hari 7): terpisah per segmen + chunking nomor.
   /sitemap.xml            → sitemap index (daftar sub-sitemap)
   /sitemap-pages.xml      → halaman statis
   /sitemap-kategori.xml   → kategori pola
   /sitemap-operator.xml   → operator
   /sitemap-artikel.xml    → artikel
   /sitemap-nomor.xml      → index chunk nomor
   /sitemap-nomor-1.xml …  → maks 20.000 URL per chunk (batas aman sitemap) */
header('X-Robots-Tag: noindex');
$seg = isset($matches[1]) ? $matches[1] : 'index';
$chunk = isset($matches[2]) && $matches[2] !== '' ? max(1, (int)$matches[2]) : 0;
$today = date('Y-m-d');
$CHUNK_SIZE = 20000;

/* v8.1.1 (fix): segmen tak dikenal → 404 bersih SEBELUM prolog XML dicetak.
   Dulu: prolog terlanjur tercetak + 'sitemap tidak dikenal' + status 200
   = XML rusak yang bisa diindeks bot. Sekarang ditolak di sini. */
$sp_seg_ok = ['pages', 'kategori', 'operator', 'artikel', 'image'];
if ($seg !== 'nomor' && !in_array($seg, $sp_seg_ok, true)) {
    if ($seg !== 'index' && $seg !== '') {
        http_response_code(404); header('Content-Type: text/plain; charset=UTF-8'); echo 'sitemap tidak dikenal'; exit;
    }
}
/* v8.1.1 (fix): chunk nomor di luar rentang → 404 sebelum prolog (dulu 200 + XML rusak) */
if ($seg === 'nomor' && $chunk > max(1, (int)ceil(count($INDEX) / $CHUNK_SIZE))) {
    http_response_code(404); header('Content-Type: text/plain; charset=UTF-8'); echo 'chunk tidak ada'; exit;
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

/* ---------- helper keluaran ---------- */
/* v6.5.0 (dewan SEO 46 pakar): hreflang xhtml:link per URL — $alt=true utk
   segmen kecil (pages/kategori/operator/artikel); chunk nomor 20rb URL tetap polos. */
$sp_langs = ['id', 'en', 'zh', 'ja', 'ko', 'ms', 'ar', 'hi', 'es', 'th'];
$sp_emit_urls = function (array $urls, bool $alt = false) use ($sp_langs) {
    ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"<?= $alt ? ' xmlns:xhtml="http://www.w3.org/1999/xhtml"' : '' ?>>
<?php foreach ($urls as $u): ?>
  <url><loc><?= e(canonical_url($u[0])) ?></loc><lastmod><?= e($u[2]) ?></lastmod><priority><?= e($u[1]) ?></priority>
<?php if ($alt): foreach ($sp_langs as $hc): ?>
    <xhtml:link rel="alternate" hreflang="<?= e($hc) ?>" href="<?= e(canonical_url($u[0]) . '?lang=' . $hc) ?>"/>
<?php endforeach; ?>
    <xhtml:link rel="alternate" hreflang="x-default" href="<?= e(canonical_url($u[0])) ?>"/>
<?php endif; ?>
  </url>
<?php endforeach; ?>
</urlset>
<?php
};

/* ---------- sitemap-nomor: streaming per chunk (v5.1.0 — tanpa menampung
   seluruh URL dataset 177 ribu dalam satu array) ---------- */
if ($seg === 'nomor') {
    $totalN = count($INDEX);
    $nchunk = max(1, (int)ceil($totalN / $CHUNK_SIZE));
    if ($chunk === 0) { /* mode index chunk */
        ?>
<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php for ($i = 1; $i <= $nchunk; $i++): ?>
  <sitemap><loc><?= e(canonical_url('/sitemap-nomor-' . $i . '.xml')) ?></loc><lastmod><?= e($today) ?></lastmod></sitemap>
<?php endfor; ?>
</sitemapindex>
<?php
        exit;
    }
    if ($chunk > $nchunk) { http_response_code(404); header('Content-Type: text/plain'); echo 'chunk tidak ada'; exit; }
    $lo = ($chunk - 1) * $CHUNK_SIZE;
    $hi = $lo + $CHUNK_SIZE;
    ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php
    $i = 0;
    foreach ($INDEX as $x) {
        if ($i >= $hi) break;
        if ($i >= $lo): ?>
  <url><loc><?= e(canonical_url($x['path'])) ?></loc><lastmod><?= e(date('Y-m-d', $x['added'])) ?></lastmod><priority>0.8</priority></url>
<?php endif;
        $i++;
    }
    ?>
</urlset>
<?php
    exit;
}

/* ---------- mode sitemap index ---------- */
if ($seg === 'index' || $seg === '') {
    $subs = ['pages', 'kategori', 'operator', 'artikel', 'image']; /* v8.0.0: +image */
    ?>
<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($subs as $s): ?>
  <sitemap><loc><?= e(canonical_url('/sitemap-' . $s . '.xml')) ?></loc><lastmod><?= e($today) ?></lastmod></sitemap>
<?php endforeach; ?>
  <sitemap><loc><?= e(canonical_url('/sitemap-nomor.xml')) ?></loc><lastmod><?= e($today) ?></lastmod></sitemap>
</sitemapindex>
<?php
    exit;
}

/* ---------- mode segmen ---------- */
$urls = [];
if ($seg === 'pages') {
    $urls = [['/', '1.0', $today], ['/katalog', '0.9', $today], ['/statistik-harga', '0.5', $today], ['/privasi', '0.5', $today], ['/ketentuan', '0.5', $today], ['/izin', '0.4', $today], ['/qris', '0.6', $today], ['/promo', '0.5', $today], ['/korporat', '0.6', $today], ['/riwayat-versi', '0.5', $today],
             ['/cara-pembelian', '0.7', $today], ['/tentang', '0.6', $today],
             ['/faq', '0.6', $today], ['/artikel', '0.7', $today], ['/kontak', '0.6', $today],
             /* v4.86.0 (Hari 86): halaman Fase 6 masuk peta situs */
             ['/tasikmalaya', '0.7', $today], ['/trending', '0.5', $today], ['/langganan', '0.4', $today], ['/lencana', '0.4', $today],
             /* v8.0.0: cek peruntukan — landing keyword numerologi */
             ['/peruntukan', '0.6', $today],
             /* v9.0.0: sistem warna PRISMA NUSA + direktori kode toko (semua 28 kode) */
             ['/warna', '0.5', $today], ['/toko', '0.7', $today],
             /* v11.1.0: NOMOR PASANGAN 4–8 digit — direktori baru (R9: wajib sitemap) */
             ['/pasangan/4-digit', '0.8', $today], ['/pasangan/5-digit', '0.8', $today], ['/pasangan/6-digit', '0.8', $today], ['/pasangan/7-digit', '0.8', $today], ['/pasangan/8-digit', '0.8', $today]];
} elseif ($seg === 'kategori') {
    foreach (sp_cat_meta() as $meta) $urls[] = ['/kategori/' . $meta['slug'], '0.8', $today];
} elseif ($seg === 'operator') {
    foreach (sp_op_meta() as $meta) $urls[] = ['/operator/' . $meta['slug'], '0.7', $today];
} elseif ($seg === 'artikel') {
    foreach (sp_article_meta() as $slug => $ts) $urls[] = ['/artikel/' . $slug, '0.6', date('Y-m-d', $ts)];
} elseif ($seg === 'image') {
    /* v8.0.0: Google Image Sitemap — semua kartu OG 1200×630 (assets/og/) */
    $ogDir = SP_BASE_DIR . '/assets/og';
    if (is_dir($ogDir)) {
        $ogScan = scandir($ogDir);
        sort($ogScan);
        /* deklarasi xml sudah dicetak di atas — cukup urlset */ ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
<?php foreach ($ogScan as $og): if (!preg_match('/\.png$/', $og)) continue; ?>
  <url><loc><?= e(canonical_url('/')) ?></loc><lastmod><?= e($today) ?></lastmod>
    <image:image><image:loc><?= e(canonical_url('/assets/og/' . $og)) ?></image:loc><image:title><?= e($CFG['site_name'] . ' — ' . $CFG['tagline']) ?></image:title></image:image>
  </url>
<?php endforeach; ?>
</urlset>
<?php
        exit;
    }
    http_response_code(404); header('Content-Type: text/plain; charset=UTF-8'); echo 'tidak ada gambar'; exit;
} else {
    http_response_code(404); header('Content-Type: text/plain; charset=UTF-8'); echo 'sitemap tidak dikenal'; exit;
}
$sp_emit_urls($urls, true);
