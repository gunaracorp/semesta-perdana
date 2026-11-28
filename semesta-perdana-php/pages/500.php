<?php
/* Halaman: 500 — gangguan singkat berbranding (Worklog 99 Hari 6, v4.6.0)
   Dipakai shutdown handler di index.php & guard halaman hilang. */
if (!function_exists('t')) { http_response_code(500); header('Content-Type: text/html; charset=UTF-8'); echo '<!doctype html><meta charset="utf-8"><title>500</title><p style="font-family:sans-serif;text-align:center;padding:40px">500 — gangguan singkat. Silakan coba lagi.</p>'; exit; }
$page = [
    'title' => t('err500.title'), 'desc' => t('err500.sub'),
    'path' => '', 'nav' => '', 'body_class' => 'page-500', 'noindex' => true,
];
layout_header($page);
?>
<section class="page-hero" style="min-height:46vh"><div class="container" style="text-align:center">
  <div class="nf-code">500</div>
  <h1 class="sec-title"><?= e(t('err500.head')) ?></h1>
  <p class="sec-sub" style="max-width:480px;margin-inline:auto"><?= e(t('err500.sub')) ?></p>
  <div class="contact-actions" style="margin-top:22px">
    <a class="btn btn-gold" href="<?= e(url('/')) ?>"><?= e(t('err500.cta')) ?></a>
    <a class="btn btn-ghost" href="<?= e(url('/katalog')) ?>"><?= e(t('nav.catalog')) ?></a>
  </div>
</div></section>
<?php layout_footer($page); ?>
