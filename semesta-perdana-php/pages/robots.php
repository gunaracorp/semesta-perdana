User-agent: *
Allow: /
Disallow: /includes/
Disallow: /lang/
Disallow: /data/
Disallow: /pages/
Disallow: /database/
Disallow: /admin
Disallow: /out/

# v6.5.0 (dewan SEO 46 pakar): sambut mesin pencari utama secara eksplisit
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

# AI crawler: konten produk publik dibaca, panel admin tetap terlarang
User-agent: GPTBot
Allow: /
Disallow: /admin

User-agent: CCBot
Allow: /
Disallow: /admin

# Crawler agresif yang tak menghormati biaya server
User-agent: AhrefsBot
Crawl-delay: 10

User-agent: SemrushBot
Crawl-delay: 10

Sitemap: <?= e(canonical_url('/sitemap.xml')) ?>
