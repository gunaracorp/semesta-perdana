<?php
/* ============================================================
   SEMESTA PERDANA — v15.0.0 "KARYAWAN STOK"
   pages/karyawan-stok.php — PERBARUI STOK OLEH KARYAWAN.
   Halaman publik ber-token (?t=32hex, token sama dengan nametag):
   karyawan mencari nomor lalu menandai statusnya (TERSEDIA /
   BOOKING / TERJUAL) langsung dari HP — tanpa login CMS.
   Keamanan: TOKEN adalah kuncinya (32 hex acak; admin bisa regen
   dari CMS › Absensi › Karyawan), aksi hanya lewat POST,
   rate-limit per IP 60 aksi/jam, status dibatasi whitelist
   (HIDDEN sengaja tidak diekspos), nomor divalidasi 9–13 digit,
   dan SETIAP aksi tercatat di audit absensi → tampil di garis
   waktu dashboard pemilik. Nomor jadi SOLD memakai mesin stok
   yang sama dengan CMS (dual-store + pembukuan otomatis).
   ============================================================ */
require_once SP_BASE_DIR . '/includes/sp_absensi.php';
require_once SP_BASE_DIR . '/includes/sp_stock.php';

/* peta label ramah karyawan → status mesin (whitelist) */
$KS_STATUS = [
    'TERSEDIA' => ['engine' => 'AVAILABLE', 'label' => 'Tersedia'],
    'BOOKING'  => ['engine' => 'RESERVED',  'label' => 'Booking'],
    'TERJUAL'  => ['engine' => 'SOLD',      'label' => 'Terjual'],
];
$KS_ENGINE_LABEL = ['AVAILABLE' => 'Tersedia', 'RESERVED' => 'Booking', 'SOLD' => 'Terjual', 'HIDDEN' => 'Disembunyikan'];

$tokS = (string)($_REQUEST['t'] ?? '');
$kS = $tokS !== '' ? sp_abs_karyawan_by_token($tokS) : null;

$page = [
    'title' => 'Update Stok — SEMESTA PERDANA',
    'desc'  => 'Halaman karyawan: cari nomor dan perbarui status stok (tersedia/booking/terjual).',
    'path'  => '/karyawan-stok', 'nav' => '', 'body_class' => 'page-nametag',
];
layout_header($page);

$pesanS = '';
$okS = null;
$lapS = '';

if ($kS && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!sp_rate_limit('kstok', 60, 3600)) {
        $pesanS = 'Terlalu banyak aksi dari perangkat ini — tunggu sebentar lagi.'; $okS = false;
    } else {
        $aksiS = (string)($_POST['aksi'] ?? '');
        if ($aksiS === 'kstok_set') {
            $nomorS = preg_replace('/\D/', '', (string)($_POST['nomor'] ?? ''));
            $pilihS = (string)($_POST['status'] ?? '');
            if (strlen($nomorS) < 9 || strlen($nomorS) > 13) {
                $pesanS = 'Nomor tidak sah.'; $okS = false;
            } elseif (!isset($KS_STATUS[$pilihS])) {
                $pesanS = 'Status tidak sah (pilih Tersedia, Booking, atau Terjual).'; $okS = false;
            } else {
                [$okS, $pesanS, $repS, $affS] = sp_stock_set_status([$nomorS], $KS_STATUS[$pilihS]['engine']);
                if ($okS && $affS > 0) {
                    $pesanS = 'Nomor ' . $nomorS . ' → ' . $KS_STATUS[$pilihS]['label'] . ' ✓';
                    if ($pilihS === 'TERJUAL') $pesanS .= ' — otomatis masuk pembukuan.';
                    $lapS = sp_stock_report_text($repS);
                    sp_abs_audit('karyawan stok: ' . (string)$kS['nama'],
                        (string)$kS['kode'] . ' set ' . $nomorS . ' → ' . $KS_STATUS[$pilihS]['label']);
                } elseif ($affS === 0 && $okS === false && $pesanS === '') {
                    $pesanS = 'Nomor tidak ditemukan di database stok.'; $okS = false;
                } else {
                    $okS = false;
                    if ($pesanS === '') $pesanS = 'Gagal menyimpan — coba lagi atau beri tahu admin.';
                    $lapS = sp_stock_report_text($repS);
                }
            }
        } else {
            $pesanS = 'Aksi tidak dikenal.'; $okS = false;
        }
    }
}
?>
<?php if (!$kS): ?>
<div class="container" style="padding-top:40px">
  <div style="max-width:460px;margin:40px auto;background:var(--panel,#fff);border:1px solid var(--line2,#e5e1f0);border-radius:20px;padding:32px;text-align:center">
    <div style="font-size:3rem">📦</div>
    <h1 style="font-size:1.3rem;margin:12px 0 8px">Tautan stok tidak berlaku</h1>
    <p style="color:var(--muted,#71717a);font-size:.9rem;line-height:1.6">Tautan ini salah, sudah dibuat ulang oleh admin (tombol 🔄 di CMS), atau karyawan sedang dinonaktifkan.<br>Minta admin membuka <b>CMS › Absensi › Karyawan</b> lalu kirimkan tautan terbaru.</p>
    <p style="margin-top:16px"><a class="btn btn-ghost" href="<?= e(url('/')) ?>">← Kembali ke beranda</a></p>
  </div>
</div>
<?php else:
/* pencarian stok (GET) — hanya digit, batas 25 baris */
$qS = preg_replace('/\D/', '', (string)($_GET['q'] ?? ''));
$fS = (string)($_GET['f'] ?? '');
$fEngineS = ($fS !== '' && isset($KS_STATUS[$fS])) ? $KS_STATUS[$fS]['engine'] : '';
$rowsS = []; $totalS = 0; $priS = null;
if ($qS !== '') { [$rowsS, $totalS, $priS] = sp_stock_search($qS, $fEngineS, 25, 0); }
$rowsS = is_array($rowsS) ? $rowsS : [];

/* riwayat aksi karyawan ini (dari audit absensi) */
$riwS = [];
$fA = SP_BASE_DIR . '/data/tmp/abs-audit.jsonl';
if (is_file($fA)) {
    $linesS = @file($fA, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach (array_reverse(array_slice($linesS, -400)) as $ln) {
        $jS = json_decode($ln, true);
        if (is_array($jS) && (string)($jS['a'] ?? '') === 'karyawan stok: ' . (string)$kS['nama']
            && strpos((string)($jS['d'] ?? ''), (string)$kS['kode'] . ' ') === 0) {
            $riwS[] = $jS;
            if (count($riwS) >= 8) break;
        }
    }
}
?>
<div class="container" style="padding-top:28px;padding-bottom:48px">
  <div style="max-width:760px;margin:0 auto">

    <div style="background:var(--panel,#fff);border:1px solid var(--line2,#e5e1f0);border-radius:20px;padding:22px 24px;display:flex;gap:14px;align-items:center;flex-wrap:wrap">
      <?php /* v15.2.0: foto profil tampil di sini juga (bukan hanya nametag) */ ?>
      <?php $furiS = sp_abs_foto_data_uri((int)$kS['id'], true, 200000); ?>
      <?php if ($furiS !== ''): ?><img src="<?= $furiS ?>" alt="Foto <?= e((string)$kS['nama']) ?>" style="width:52px;height:52px;border-radius:50%;object-fit:cover;border:2px solid var(--acc2,#9b8cff);flex-shrink:0">
      <?php else: ?><div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,var(--acc,#6d5ef0),var(--acc2,#9b8cff));color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:1.25rem;flex-shrink:0"><?= e(mb_strtoupper(mb_substr((string)$kS['nama'], 0, 1))) ?></div><?php endif; ?>
      <div style="flex:1;min-width:180px">
        <div style="font-weight:800;font-size:1.05rem"><?= e((string)$kS['nama']) ?> <span style="font-weight:600;color:var(--muted,#71717a)">· <?= e((string)$kS['kode']) ?></span></div>
        <div style="color:var(--muted,#71717a);font-size:.85rem"><?= e((string)$kS['jabatan']) ?> — Update Stok</div>
        <?php /* v15.2.0 NAMETAG SOSIAL: ikon tautan sosial media karyawan */ ?>
        <?php $smdS = sp_abs_sosmed_decode((string)($kS['sosmed'] ?? '')); ?>
        <?php if ($smdS): ?>
        <div style="display:flex;gap:8px;margin-top:8px;flex-wrap:wrap">
          <?php foreach ($smdS as $skS => $suS): ?>
          <a href="<?= e($suS) ?>" target="_blank" rel="noopener" title="<?= e(sp_abs_sosmed_meta()[$skS]['label']) ?>" style="width:30px;height:30px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:var(--acc-hi,rgba(109,94,240,.12));border:1px solid var(--line2,#e5e1f0);color:var(--acc2,#6d28d9)"><?= sp_abs_sosmed_icon($skS) ?></a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('/nametag?t=' . $tokS)) ?>">🏷️ Nametagku</a>
    </div>

    <?php if ($pesanS !== ''): ?>
      <div style="margin-top:12px;border-radius:14px;padding:13px 16px;font-size:.92rem;line-height:1.5;background:<?= $okS ? 'rgba(34,197,94,.10)' : 'rgba(239,68,68,.10)' ?>;border:1px solid <?= $okS ? 'rgba(34,197,94,.4)' : 'rgba(239,68,68,.4)' ?>">
        <b><?= $okS ? 'Tersimpan.' : 'Gagal.' ?></b> <?= e($pesanS) ?>
        <?php if ($lapS !== ''): ?><div style="color:var(--muted,#71717a);font-size:.78rem;margin-top:4px"><?= e($lapS) ?></div><?php endif; ?>
      </div>
    <?php endif; ?>

    <div style="background:var(--panel,#fff);border:1px solid var(--line2,#e5e1f0);border-radius:20px;padding:20px 24px;margin-top:14px">
      <h2 style="font-size:1.05rem;margin:0 0 4px">🔍 Cari nomor</h2>
      <p style="color:var(--muted,#71717a);font-size:.82rem;margin:0 0 12px">Ketik sebagian atau seluruh nomor (9–13 digit), pilih filter bila perlu, lalu cari. Maksimal 25 hasil.</p>
      <form method="get" action="<?= e(url('/karyawan-stok')) ?>" style="display:flex;gap:8px;flex-wrap:wrap">
        <input type="hidden" name="t" value="<?= e($tokS) ?>">
        <input type="search" name="q" value="<?= e($qS) ?>" inputmode="numeric" placeholder="contoh: 812345678" required minlength="4" maxlength="13" style="flex:1;min-width:200px;background:var(--glass,#f6f4fb);border:1px solid var(--line2,#e5e1f0);border-radius:12px;color:var(--ink,#18181b);padding:11px 14px;font-size:1rem">
        <select name="f" style="background:var(--glass,#f6f4fb);border:1px solid var(--line2,#e5e1f0);border-radius:12px;color:var(--ink,#18181b);padding:11px 12px;font-size:.9rem">
          <option value="">Semua status</option>
          <?php foreach ($KS_STATUS as $kk => $kv): ?>
          <option value="<?= e($kk) ?>" <?= $fS === $kk ? 'selected' : '' ?>><?= e($kv['label']) ?></option>
          <?php endforeach; ?>
        </select>
        <button class="btn btn-sm" type="submit">Cari</button>
      </form>
    </div>

    <?php if ($qS !== ''): ?>
    <div style="background:var(--panel,#fff);border:1px solid var(--line2,#e5e1f0);border-radius:20px;padding:20px 24px;margin-top:14px">
      <p style="font-size:.82rem;color:var(--muted,#71717a);margin:0 0 10px"><?= e(fmt_num($totalS)) ?> nomor cocok<?= $totalS > 25 ? ' — menampilkan 25 pertama, persempit pencarian bila tidak ketemu' : '' ?></p>
      <?php if (!$rowsS): ?>
        <p style="color:var(--muted,#71717a);font-size:.9rem">Tidak ada hasil untuk pencarian ini.</p>
      <?php else: ?>
        <?php foreach ($rowsS as $rS): $stE = (string)$rS['status']; $stL = $KS_ENGINE_LABEL[$stE] ?? $stE; ?>
        <div style="border:1px solid var(--line2,#e5e1f0);border-radius:14px;padding:12px 14px;margin-bottom:10px">
          <div style="display:flex;gap:10px;align-items:baseline;flex-wrap:wrap">
            <span style="font-weight:800;font-size:1.08rem;letter-spacing:.5px"><?= e((string)$rS['nomor']) ?></span>
            <span style="font-size:.78rem;color:var(--muted,#71717a)"><?= e((string)($rS['cat_primary'] ?: 'katalog')) ?></span>
            <span style="margin-left:auto;font-weight:700">Rp <?= e(fmt_num((float)$rS['harga'])) ?></span>
          </div>
          <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin-top:9px">
            <span style="font-size:.75rem;font-weight:700;padding:3px 10px;border-radius:999px;background:<?= $stE === 'AVAILABLE' ? 'rgba(34,197,94,.12)' : ($stE === 'RESERVED' ? 'rgba(234,179,8,.14)' : ($stE === 'SOLD' ? 'rgba(239,68,68,.12)' : 'rgba(113,113,122,.12)')) ?>"><?= e($stL) ?></span>
            <form method="post" action="<?= e(url('/karyawan-stok')) ?>" style="display:inline-flex;gap:6px;flex-wrap:wrap;margin-left:auto">
              <input type="hidden" name="t" value="<?= e($tokS) ?>">
              <input type="hidden" name="aksi" value="kstok_set">
              <input type="hidden" name="nomor" value="<?= e((string)$rS['nomor']) ?>">
              <?php foreach ($KS_STATUS as $kk => $kv): ?>
                <button class="btn btn-ghost btn-sm" type="submit" name="status" value="<?= e($kk) ?>"<?= $stE === $kv['engine'] ? ' disabled title="Status sudah ini"' : '' ?>><?= e($kv['label']) ?></button>
              <?php endforeach; ?>
            </form>
          </div>
        </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <div style="background:var(--panel,#fff);border:1px solid var(--line2,#e5e1f0);border-radius:20px;padding:20px 24px;margin-top:14px">
      <h2 style="font-size:1.05rem;margin:0 0 4px">🧾 Riwayat aksiku</h2>
      <p style="color:var(--muted,#71717a);font-size:.82rem;margin:0 0 10px">8 perubahan terakhir yang kamu lakukan — juga terlihat pemilik di garis waktu dashboard.</p>
      <?php if (!$riwS): ?>
        <p style="color:var(--muted,#71717a);font-size:.9rem">Belum ada aksi. Mulai dengan mencari nomor di atas.</p>
      <?php else: foreach ($riwS as $rwS): ?>
        <div style="display:flex;gap:10px;padding:7px 0;border-bottom:1px dashed var(--line2,#e5e1f0);font-size:.86rem;flex-wrap:wrap">
          <span style="color:var(--muted,#71717a);font-variant-numeric:tabular-nums"><?= e((string)$rwS['t']) ?></span>
          <span><?= e(trim((string)@str_replace($kS['kode'] . ' set ', '', (string)$rwS['d']))) ?></span>
        </div>
      <?php endforeach; endif; ?>
    </div>

    <p style="text-align:center;color:var(--muted,#71717a);font-size:.8rem;margin-top:16px;line-height:1.6">Aturan singkat: <b>TERJUAL</b> hanya setelah pembayaran diterima (otomatis masuk pembukuan) · <b>BOOKING</b> untuk nomor yang ditahan calon pembeli · salah tekan? Tandai ulang dengan status yang benar — setiap perubahan tercatat.</p>
  </div>
</div>
<?php endif; ?>
<?php layout_footer($page); ?>
