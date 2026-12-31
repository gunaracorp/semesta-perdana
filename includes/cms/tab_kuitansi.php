<?php
/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   includes/cms/tab_kuitansi.php — KUITANSI CETAK (pola invoice
   AdminLTE v4 & invoice/order_detail Gentelella). Dirender dari tab
   keuangan saat ?v=kuitansi&id=N. Satu transaksi pembukuan → bukti
   resmi siap cetak (A4) / PDF (Cetak → Simpan sebagai PDF).
   ============================================================ */
require_once SP_BASE_DIR . '/includes/sp_finance.php';
$idQ = (int)($_GET['id'] ?? 0);
$rowQ = sp_fin_row($idQ);
$u = function ($p, $qs = '') { return e(sp_cms16_u($p, $qs)); };
$cfgQ = $GLOBALS['CFG'];
if (!$rowQ): ?>
<div class="cms-card" data-tools="off">
  <h3><?= sp_icon('file-text', 18) ?> Kuitansi</h3>
  <p class="hint">Transaksi #<?= (int)$idQ ?> tidak ditemukan di store aktif.</p>
  <p><a class="btn btn-ghost btn-sm" href="<?= $u('/cms/keuangan?v=transaksi') ?>">← Kembali ke daftar transaksi</a></p>
</div>
<?php else:
$nomorQ = (string)$rowQ['nomor'];
$noKuit = 'SP-' . str_pad((string)(int)$rowQ['id'], 5, '0', STR_PAD_LEFT) . '-' . str_replace('-', '', (string)$rowQ['tanggal']);
$biayaQ = (string)$rowQ['jenis'] === 'BIAYA';
$labaQ = (int)$rowQ['harga'] - (int)$rowQ['harga_sumber'] + ((int)$rowQ['harga_sumber'] - (int)$rowQ['modal']);
$katsQ = (string)$rowQ['kategori'] !== '' ? t('cats.' . (string)$rowQ['kategori']) : '';
$metodeQ = (string)$rowQ['metode'];
?>
<div class="sp-inv-acts">
  <a class="btn btn-ghost btn-sm" href="<?= $u('/cms/keuangan?v=transaksi') ?>"><?= sp_icon('arrow-left', 14) ?> Daftar transaksi</a>
  <button class="btn btn-gold btn-sm" type="button" onclick="window.print()"><?= sp_icon('printer', 14) ?> Cetak / Simpan PDF</button>
  <button class="btn btn-ghost btn-sm sp-copy" type="button" data-copy="<?= e($noKuit) ?>"><?= sp_icon('copy', 14) ?> Salin no. kuitansi</button>
  <?php if ($nomorQ !== ''): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/nomor/' . $nomorQ)) ?>" target="_blank" rel="noopener"><?= sp_icon('external', 14) ?> Halaman nomor</a><?php endif; ?>
</div>
<article class="sp-inv" aria-label="Kuitansi <?= e($noKuit) ?>">
  <header class="sp-inv-head">
    <div>
      <h2><?= e($cfgQ['site_name']) ?></h2>
      <p>PT Solusi Digital Manajemen Internasional · Tasikmalaya · NPWP 03.989.768.1-425.000<br>KP Gunung Guntur RT. 22 RW. 6, Padasuka, Sukarame, Kab. Tasikmalaya</p>
    </div>
    <div class="sp-inv-meta">
      <b><?= $biayaQ ? 'BUKTI PENGELUARAN' : 'KUITANSI' ?></b><br>
      No. <b><?= e($noKuit) ?></b><br>
      Tanggal <?= e(date('d-m-Y', strtotime((string)$rowQ['tanggal']))) ?><br>
      Metode <b><?= e($metodeQ) ?></b>
    </div>
  </header>
  <div class="sp-inv-two">
    <div><span><?= $biayaQ ? 'Pengeluaran untuk' : 'Diterima dari' ?></span>
      <?= $nomorQ !== '' ? 'Pembeli nomor <b>' . e(fnum($nomorQ)) . '</b>' : ($biayaQ ? 'Operasional' : 'Penjualan non-katalog') ?><br>
      <?= e((string)$rowQ['keterangan'] !== '' ? (string)$rowQ['keterangan'] : ($biayaQ ? 'Biaya operasional' : 'Terjual lewat etalase')) ?></div>
    <div><span><?= $biayaQ ? 'Dicatat oleh' : 'Dijual oleh' ?></span>
      <?= e((string)$rowQ['operator'] !== '' ? (string)$rowQ['operator'] : 'Layanan utama') ?><?= (string)$rowQ['kode_toko'] !== '' ? ' · Toko ' . e((string)$rowQ['kode_toko']) : '' ?><br>
      Sumber: <?= e((string)$rowQ['sumber'] === 'stok' ? 'otomatis dari stok' : 'input manual') ?></div>
  </div>
  <table>
    <thead><tr><th>Uraian</th><th><?= $biayaQ ? 'Jumlah' : 'Harga sumber' ?></th><th>Modal</th><th><?= $biayaQ ? 'Total' : 'Harga jual' ?></th></tr></thead>
    <tbody>
      <tr>
        <td><?= $nomorQ !== '' ? '<b>' . e(fnum($nomorQ)) . '</b>' : ($biayaQ ? 'Biaya' : 'Penjualan') ?><?= $katsQ !== '' ? '<br><small>' . e($katsQ) . '</small>' : '' ?></td>
        <td style="direction:ltr"><?= $biayaQ ? '—' : 'Rp ' . e(number_format((int)$rowQ['harga_sumber'], 0, ',', '.')) ?></td>
        <td style="direction:ltr"><?= $biayaQ ? '—' : 'Rp ' . e(number_format((int)$rowQ['modal'], 0, ',', '.')) ?></td>
        <td style="direction:ltr"><b>Rp <?= e(number_format((int)$rowQ['harga'], 0, ',', '.')) ?></b></td>
      </tr>
    </tbody>
    <tfoot>
      <tr><td colspan="3">Total</td><td style="direction:ltr">Rp <?= e(number_format((int)$rowQ['harga'], 0, ',', '.')) ?></td></tr>
      <?php if (!$biayaQ && (int)$rowQ['modal'] > 0): ?><tr><td colspan="3">Laba kotor (harga − modal)</td><td style="direction:ltr">Rp <?= e(number_format((int)$rowQ['harga'] - (int)$rowQ['modal'], 0, ',', '.')) ?></td></tr><?php endif; ?>
      <tr class="sp-inv-total"><td colspan="3"><?= $biayaQ ? 'Pengeluaran' : 'Diterima' ?></td><td style="direction:ltr">Rp <?= e(number_format((int)$rowQ['harga'], 0, ',', '.')) ?></td></tr>
    </tfoot>
  </table>
  <?php if (!$biayaQ): ?>
  <div class="sp-inv-pay">
    <b>Pembayaran ke rekening resmi:</b>
    <?php foreach ((array)($cfgQ['bank_accounts'] ?? []) as $bkQ): ?> <?= e((string)$bkQ['number']) ?> a.n. <?= e((string)$bkQ['holder']) ?> ·<?php endforeach; ?>
    atau QRIS (halaman <b>/qris</b>). Bukti pembayaran harap dikirim ke WhatsApp admin.
  </div>
  <?php endif; ?>
  <div class="sp-inv-sign">
    <div>Pencatat<span>&nbsp;</span></div>
    <div>Pemilik / Direktur<span>&nbsp;</span></div>
  </div>
  <p style="font-size:.64rem;color:var(--dim);margin-top:16px">Dokumen ini dibuat otomatis oleh CMS Perdana v<?= e($cfgQ['app_version'] ?? '16.0.0') ?> — bukan faktur pajak. Nomor kuitansi unik per transaksi (ID + tanggal).</p>
</article>
<?php endif; ?>
