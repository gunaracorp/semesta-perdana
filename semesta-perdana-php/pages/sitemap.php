<?php
/* Sitemap XML dinamis — semua route canonical */
header('X-Robots-Tag: noindex');
$today = date('Y-m-d');
$urls = [
    ['/', '1.0', $today],
    ['/katalog', '0.9', $today],
    ['/cara-pembelian', '0.7', $today],
    ['/tentang', '0.6', $today],
    ['/faq', '0.6', $today],
    ['/artikel', '0.7', $today],
    ['/kontak', '0.6', $today],
];
foreach (sp_cat_meta() as $meta) $urls[] = ['/kategori/' . $meta['slug'], '0.8', $today];
foreach (sp_op_meta() as $meta) $urls[] = ['/operator/' . $meta['slug'], '0.7', $today];
foreach (sp_article_meta() as $slug => $ts) $urls[] = ['/artikel/' . $slug, '0.6', date('Y-m-d', $ts)];
foreach ($INDEX as $x) $urls[] = [$x['path'], '0.8', date('Y-m-d', $x['added'])];

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach ($urls as $u): ?>
  <url>
    <loc><?= e(canonical_url($u[0])) ?></loc>
    <lastmod><?= e($u[2]) ?></lastmod>
    <priority><?= e($u[1]) ?></priority>
  </url>
<?php endforeach; ?>
</urlset>
