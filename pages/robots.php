User-agent: *
Allow: /
Disallow: /includes/
Disallow: /lang/
Disallow: /data/
Disallow: /pages/
Disallow: /database/
Disallow: /admin
Disallow: /cms
Disallow: /out/
Disallow: /api/

# v7.0.0: protokol IndexNow aktif — kunci publik di /f3a9c1e7d24b5860a91c47e2b6d0583f.txt
# (ping cepat ke Bing/Seznam/Yandex/Yep setiap URL baru/berubah)
User-agent: Googlebot
Allow: /
Disallow: /admin
Disallow: /out/

User-agent: Googlebot-Image
Allow: /

User-agent: Bingbot
Allow: /
Disallow: /admin
Disallow: /out/

User-agent: YandexBot
Allow: /
Disallow: /admin
Disallow: /out/

User-agent: DuckDuckBot
Allow: /
Disallow: /admin
Disallow: /out/

User-agent: Applebot
Allow: /
Disallow: /admin
Disallow: /out/

User-agent: Slurp
Allow: /
Disallow: /admin
Disallow: /out/

# AI crawler: konten produk publik dibaca, panel admin/CMS tetap terlarang
User-agent: GPTBot
Allow: /
Disallow: /admin
Disallow: /cms

User-agent: CCBot
Allow: /
Disallow: /admin
Disallow: /cms

# Crawler agresif yang tak menghormati biaya server
User-agent: AhrefsBot
Crawl-delay: 10

User-agent: SemrushBot
Crawl-delay: 10

Sitemap: <?= e(canonical_url('/sitemap.xml')) ?>
