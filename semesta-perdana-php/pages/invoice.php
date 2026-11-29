<?php
/* Halaman: Invoice (/invoice) — v4.48.0 Hari 48
   Invoice berbranding siap cetak PDF (Ctrl+P → Save as PDF).
   Data WAJIB dari INDEX (bukan URL) agar harga tak bisa dimanipulasi:
   ?n=628… → nomor dicari di katalog. Tanpa penyimpanan apa pun. */
$nRaw = isset($_GET['n']) ? preg_replace('/\D/', '', (string)$_GET['n']) : '';
$waBuyer = isset($_GET['wa']) ? preg_replace('/\D/', '', (string)$_GET['wa']) : '';
$x = null;
foreach ($GLOBALS['INDEX'] as $item) {
    if ($item['n'] === $nRaw || preg_replace('/\D/', '', $item['n']) === $nRaw) { $x = $item; break; }
}
if (!$x) { http_response_code(404); require SP_BASE_DIR . '/pages/404.php'; return; }
$noInv = 'INV-' . date('ymd') . '-' . substr($x['n'], -6);
$page = [
    'title' => 'Invoice ' . $noInv, 'desc' => 'Invoice pembelian nomor cantik ' . fnum($x['n']),
    'path' => '/invoice', 'nav' => '', 'body_class' => 'page-invoice', 'noindex' => true,
];
layout_header($page);
?>
<div class="container" style="padding-top:26px">
  <div class="inv-sheet reveal" id="invSheet">
    <div class="inv-head">
      <div>
        <div class="inv-brand"><?= e($CFG['site_name']) ?></div>
        <div class="inv-pt">PT Solusi Digital Manajemen Internasional — Tasikmalaya, Jawa Barat</div>
        <div class="inv-pt">semestaperdana.web.id · WA +<?= e($CFG['wa_admin']) ?></div>
      </div>
      <div class="inv-meta">
        <div><b>No. Invoice:</b> <?= e($noInv) ?></div>
        <div><b>Tanggal:</b> <?= e(date('d-m-Y H:i')) ?> WIB</div>
        <div><b>Status:</b> MENUNGGU PEMBAYARAN</div>
        <?php if ($waBuyer): ?><div><b>Untuk:</b> WA +<?= e($waBuyer) ?></div><?php endif; ?>
      </div>
    </div>
    <?php /* v4.51.0 (Hari 51): harga jual di invoice + harga sumber transparan */
    $dp = sp_display_price($x); ?>
    <table class="inv-table">
      <thead><tr><th>Nomor</th><th>Operator</th><th>Pola Utama</th><th style="text-align:right">Harga</th></tr></thead>
      <tbody><tr>
        <td class="inv-num"><?= e(fnum($x['n'])) ?></td>
        <td><?= e($x['op']) ?></td>
        <td><?= e($x['primary'] ? t('cats.' . $x['primary']) : '—') ?></td>
        <td style="text-align:right"><?= e(fmt_idr($dp)) ?></td>
      </tr></tbody>
      <?php if ($dp !== (int)$x['p']): ?><tfoot><tr>
        <td colspan="3">Harga sumber katalog</td>
        <td style="text-align:right"><?= e(fmt_idr($x['p'])) ?></td>
      </tr></tfoot><?php endif; ?>
      <tfoot><tr>
        <td colspan="3">Total (sudah termasuk diskon bundling bila ada — sesuai penawaran di WhatsApp)</td>
        <td style="text-align:right"><?= e(fmt_idr($dp)) ?></td>
      </tr></tfoot>
    </table>
    <div class="inv-pay">
      <b>Cara bayar:</b> QRIS statis di <?= e(canonical_url('/qris')) ?> — satu kode untuk semua bank/e-wallet.
      Nama penerima resmi: <b>PT Solusi Digital Manajemen Internasional</b>. Kirim bukti ke WhatsApp admin; verifikasi maksimal 15 menit.
      Bila nomor gagal diregistrasikan karena kendala operator, dana kembali penuh (Syarat &amp; Ketentuan, Hari 30).
    </div>
    <div class="inv-sign">
      <div>Hormat kami,<br><b>Rahmadini</b><br><span>Direktur Utama</span></div>
      <div class="inv-foot">Dokumen ini disusun otomatis dari data katalog saat dibuka — bukan faktur pajak.</div>
    </div>
  </div>
  <div class="load-wrap no-print" style="margin-top:14px">
    <button class="btn btn-gold" type="button" onclick="window.print()">🖨️ <?= e(t('invoice.print')) ?></button>
    <a class="btn btn-ghost" href="<?= e(url('/katalog')) ?>"><?= e(t('nav.catalog')) ?></a>
  </div>
</div>
<?php layout_footer($page); ?>
