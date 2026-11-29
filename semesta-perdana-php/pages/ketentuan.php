<?php
/* Halaman: Syarat & Ketentuan (/ketentuan) — v4.30.0 Hari 30
   Konten legal bilingual dari data/legal.php (ID + EN, bahasa lain fallback EN). */
$doc = sp_legal_content('ketentuan');
[$c, $fallback] = $doc;
$page = [
    'title' => $c['title'], 'desc' => $c['intro'],
    'path' => '/ketentuan', 'nav' => '', 'body_class' => 'page-legal',
];
layout_header($page);
?>
<?= page_hero(t('legal.ketentuan'), $c['title'], (function_exists('mb_substr') ? mb_substr($c['intro'], 0, 140) : substr($c['intro'], 0, 140)), true) ?>
<div class="container article-wrap" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('legal.ketentuan'), '']]) ?>
  <?php if ($fallback): ?><p class="m-note"><?= e(t('legal.note')) ?></p><?php endif; ?>
  <p class="m-note"><b><?= e(t('legal.updated')) ?>:</b> <?= e($c['updated']) ?></p>
  <div class="article-body"><p><?= e($c['intro']) ?></p></div>
  <?php foreach ($c['sections'] as [$h, $ps]): ?>
  <div class="article-section">
    <h2><?= e($h) ?></h2>
    <div class="article-body"><?php foreach ($ps as $p): ?><p><?= e($p) ?></p><?php endforeach; ?></div>
  </div>
  <?php endforeach; ?>
</div>
<?= cta_box() ?>
<?php layout_footer($page); ?>
