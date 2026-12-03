<?php
/**
 * Halaman: RSS 2.0 (/rss.xml) — v11.5.0 "ROBOT SEO"
 * Kanal sindikasi artikel terbaru: pembaca, agregator, dan mesin pencari
 * mendapat sinyal konten segar setiap artikel baru (manual & otomatis builder
 * mingguan). Pola sama dengan feed.json/feed.csv — publik, tanpa data pribadi.
 */
global $CFG;
header('Content-Type: application/rss+xml; charset=UTF-8');
header('X-Robots-Tag: noindex'); /* feed = kanal distribusi, bukan halaman SERP */

$meta = sp_article_meta();
$artsList = tr('articles');
$items = '';
$n = 0;
foreach ($meta as $slug => $ts) {
    if ($n >= 20) break;
    $art = isset($artsList[$slug]) ? $artsList[$slug] : sp_article_auto($slug);
    if (!$art) continue;
    $t = (string)($art['title'] ?? $slug);
    $x = (string)($art['excerpt'] ?? '');
    $link = canonical_url('/artikel/' . $slug);
    $items .= "    <item>\n"
        . '      <title>' . htmlspecialchars($t, ENT_XML1, 'UTF-8') . "</title>\n"
        . '      <link>' . htmlspecialchars($link, ENT_XML1, 'UTF-8') . "</link>\n"
        . '      <guid isPermaLink="true">' . htmlspecialchars($link, ENT_XML1, 'UTF-8') . "</guid>\n"
        . '      <description>' . htmlspecialchars($x, ENT_XML1, 'UTF-8') . "</description>\n"
        . '      <pubDate>' . gmdate('D, d M Y H:i:s', (int)$ts) . " GMT</pubDate>\n"
        . "    </item>\n";
    $n++;
}
$last = $meta ? gmdate('D, d M Y H:i:s', (int)(reset($meta))) : gmdate('D, d M Y H:i:s') . ' GMT';
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
?>
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
  <channel>
    <title><?= htmlspecialchars($CFG['site_name'] . ' — ' . t('nav.articles'), ENT_XML1, 'UTF-8') ?></title>
    <link><?= htmlspecialchars(canonical_url('/'), ENT_XML1, 'UTF-8') ?></link>
    <description><?= htmlspecialchars($CFG['tagline'], ENT_XML1, 'UTF-8') ?></description>
    <language><?= htmlspecialchars($LNG['code'], ENT_XML1, 'UTF-8') ?></language>
    <lastBuildDate><?= htmlspecialchars($last, ENT_XML1, 'UTF-8') ?></lastBuildDate>
    <atom:link href="<?= htmlspecialchars(canonical_url('/rss.xml'), ENT_XML1, 'UTF-8') ?>" rel="self" type="application/rss+xml"/>
    <ttl>60</ttl>
<?= $items ?>  </channel>
</rss>
