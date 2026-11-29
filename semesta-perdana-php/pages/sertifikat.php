<?php
/* Halaman: E-Sertifikat (/sertifikat) — v8.0.0
   Sertifikat pengakuan resmi kepemilikan nomor cantik, print-ready (A4, browser print).
   noindex (dokumen utilitas, bukan landing SEO). Nomor divalidasi ke katalog.
   Digunakan: /sertifikat?nomor=0812... (tombol "Sertifikat" di halaman nomor + footer invoice). */
global $CFG;
$nomor = isset($_GET['nomor']) ? preg_replace('/[^0-9]/', '', (string)$_GET['nomor']) : '';
$x = null;
if ($nomor !== '') {
    foreach ($GLOBALS['INDEX'] as $v) { if (preg_replace('/\D/', '', $v['n']) === $nomor) { $x = $v; break; } }
}
$page = [
    'title' => t('cert.title'),
    'desc'  => t('cert.desc'),
    'path'  => '/sertifikat',
    'nav'   => '',
    'noindex' => true,
    'body_class' => 'page-cert',
];
layout_header($page);
?>
<div class="container" style="padding-top:18px;padding-bottom:30px">
  <?php if (!$x): ?>
  <div class="cert-lookup">
    <h1><?= e(t('cert.title')) ?></h1>
    <p class="sec-sub"><?= e(t('cert.sub')) ?></p>
    <form method="get" action="<?= e(url('/sertifikat')) ?>" class="prt-form-in">
      <div class="field"><label for="certNum"><?= e(t('cert.num')) ?></label>
        <input class="select" type="text" id="certNum" name="nomor" inputmode="numeric" placeholder="0812…" required pattern="[0-9]{9,13}"></div>
      <button class="btn btn-gold" type="submit"><?= e(t('cert.btn')) ?></button>
    </form>
    <p class="pb-sub" style="margin-top:10px"><?= e(t('cert.note')) ?></p>
  </div>
  <?php else: ?>
  <div class="cert-actions no-print">
    <button class="btn btn-gold" type="button" onclick="window.print()">🖨 <?= e(t('cert.print')) ?></button>
    <a class="btn btn-ghost" href="<?= e(url($x['path'])) ?>"><?= e(t('card.detail')) ?></a>
    <a class="btn btn-ghost" href="<?= e(url('/peruntukan') . '?num=' . rawurlencode($x['n'])) ?>">🔮 <?= e(t('prt.crumb')) ?></a>
  </div>
  <div class="cert-sheet" id="certSheet">
    <div class="cert-border">
      <div class="cert-head">
        <div class="cert-brand"><?= e($CFG['site_name']) ?></div>
        <div class="cert-tag"><?= e($CFG['tagline']) ?></div>
        <div class="cert-issuer"><?= e(t('cert.issuer')) ?></div>
      </div>
      <div class="cert-title">✦ <?= e(t('cert.doc')) ?> ✦</div>
      <p class="cert-lead"><?= e(t('cert.lead')) ?></p>
      <div class="cert-num"><?= e(fnum($x['n'])) ?></div>
      <div class="cert-chips">
        <span><?= e($x['op']) ?></span>
        <?php foreach (array_slice(chip_labels($x), 0, 3) as $c): ?><span><?= e($c) ?></span><?php endforeach; ?>
        <span>★ <?= e(t('score.lbl')) ?> <?= sp_score($x['n']) ?></span>
      </div>
      <p class="cert-body"><?= e(t('cert.body', ['d' => fdate($x['added'])])) ?></p>
      <div class="cert-foot">
        <div class="cert-sign">
          <div class="cert-line"></div>
          <div><?= e(t('cert.sign')) ?></div>
          <div class="cert-sig-name">PT Solusi Digital Manajemen Internasional</div>
        </div>
        <div class="cert-meta">
          <div><?= e(t('cert.no')) ?>: SP-<?= date('ymd') ?>-<?= str_pad((string)((int)$x['id'] % 100000), 5, '0', STR_PAD_LEFT) ?></div>
          <div><?= e(t('cert.date')) ?>: <?= date('d-m-Y') ?></div>
          <div><?= e(t('cert.verify')) ?>: <?= e(canonical_url($x['path'])) ?></div>
          <div>NPWP 03.989.768.1-425.000 · KPP Pratama Tasikmalaya</div>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>
<?php
layout_footer($page);
