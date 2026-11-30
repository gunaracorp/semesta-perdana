<?php
/* Halaman: Perbandingan nomor (/bandingkan?ids=1-2-3) — v4.21.0 Hari 21
   Tabel pola/harga/status untuk 2–3 nomor terpilih (daftar dibangun di kartu). */
$idsRaw = isset($_GET['ids']) ? (string)$_GET['ids'] : '';
$ids = [];
foreach (array_slice(explode('-', $idsRaw), 0, 3) as $s) { if (ctype_digit($s)) $ids[] = (int)$s; }
$items = [];
foreach ($ids as $i) {
    foreach ($GLOBALS['INDEX'] as $v) { if ($v['id'] === $i) { $items[] = $v; break; } }
}
$page = [
    'title' => t('cmp.title'),
    'desc'  => t('cmp.empty'),
    'path'  => '/bandingkan' . ($idsRaw !== '' ? '?ids=' . rawurlencode($idsRaw) : ''),
    'nav'   => 'catalog',
    'body_class' => 'page-banding',
];
layout_header($page);
$minP = count($items) >= 2 ? min(array_map(function ($v) { return $v['p']; }, $items)) : null;
?>
<?= page_hero(t('nav.catalog'), t('cmp.title'), count($items) > 0 ? t('results.showing', ['a' => fmt_num(count($items)), 'b' => fmt_num(count($items))]) : t('cmp.empty'), true) ?>
<div class="container" style="padding-top:6px">
  <?= crumb_html([[t('nav.home'), '/'], [t('nav.catalog'), '/katalog'], [t('cmp.title'), '']]) ?>
  <?php if (count($items) >= 2): ?>
  <div class="cmp-table-wrap"><table class="cmp-table">
    <thead><tr>
      <th></th>
      <?php foreach ($items as $v): ?><th><a href="<?= e(url($v['path'])) ?>" style="color:var(--gold2)"><?= e(fnum($v['n'])) ?></a></th><?php endforeach; ?>
    </tr></thead>
    <tbody>
      <tr><td class="cmp-lbl"><?= e(t('number_page.m_operator')) ?></td>
        <?php foreach ($items as $v): ?><td><?= e($v['op']) ?></td><?php endforeach; ?></tr>
      <tr><td class="cmp-lbl"><?= e(t('number_page.m_cat')) ?></td>
        <?php foreach ($items as $v): ?><td><?= e($v['primary'] ? t('cats.' . $v['primary']) : '—') ?></td><?php endforeach; ?></tr>
      <tr><td class="cmp-lbl"><?= e(t('fields.cat')) ?> (lengkap)</td>
        <?php foreach ($items as $v): ?><td><?php foreach (chip_labels($v) as $c): ?><span class="p-chip"><?= e($c) ?></span><?php endforeach; ?></td><?php endforeach; ?></tr>
      <tr><td class="cmp-lbl"><?= e(t('card.price')) ?></td>
        <?php foreach ($items as $v): ?><td><b style="color:var(--gold2)"><?= e(fmt_idr($v['p'])) ?></b><?= $minP !== null && $v['p'] === $minP ? ' <span class="drop-chip">★ ' . e(t('cmp.best')) . '</span>' : '' ?></td><?php endforeach; ?></tr>
      <tr><td class="cmp-lbl"><?= e(t('fields.status')) ?></td>
        <?php foreach ($items as $v): ?><td><span class="status-chip <?= status_class($v['s']) ?>"><?= e(status_label($v['s'])) ?></span></td><?php endforeach; ?></tr>
      <tr><td class="cmp-lbl">WhatsApp</td>
        <?php foreach ($items as $v): ?><td><a class="btn btn-gold btn-sm" href="<?= e(wa_link($v)) ?>" target="_blank" rel="noopener"><?= e(t('card.wa')) ?></a></td><?php endforeach; ?></tr>
    </tbody>
  </table></div>
  <?php else: ?>
  <div class="empty">
    <h3><?= e(t('cmp.title')) ?></h3>
    <p><?= e(t('cmp.empty')) ?></p>
  </div>
  <?php endif; ?>
</div>
<?php layout_footer($page); ?>
