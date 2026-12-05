<?php
/* ============================================================
   SEMESTA PERDANA — v12.1.0 "NAMETAG"
   pages/nametag.php — KARTU PEGAWAI ELEKTRONIK + ABSEN MANDIRI.
   Halaman publik ber-token (?t=32hex): karyawan membuka tautan
   pribadinya di HP untuk absen MASUK/PULANG sendiri; kartu bisa
   dicetak (🖨️) untuk dilaminating / dipajang di toko.
   Tanpa login: TOKEN adalah kuncinya (32 hex acak) — admin dapat
   membuat tautan baru kapan saja dari CMS › Absensi › Karyawan
   (🔄 regen token). POST dibatasi rate-limit per IP (20/jam).
   Data yang tampil: nama, ID Pegawai, jabatan — tanpa data lain.
   ============================================================ */
require_once SP_BASE_DIR . '/includes/sp_absensi.php';

$tokN = (string)($_REQUEST['t'] ?? '');
$kN = $tokN !== '' ? sp_abs_karyawan_by_token($tokN) : null;

$page = [
    'title' => 'Nametag Pegawai — SEMESTA PERDANA',
    'desc'  => 'Kartu pegawai elektronik: QR kehadiran & absen mandiri masuk/pulang.',
    'path'  => '/nametag', 'nav' => '', 'body_class' => 'page-nametag',
];
layout_header($page);

$pesanN = '';
$okN = null;
if ($kN && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!sp_rate_limit('nametag-absen', 20, 3600)) {
        $pesanN = 'Terlalu banyak percobaan dari perangkat ini — tunggu sebentar lagi.'; $okN = false;
    } else {
        $aksiN = (string)($_POST['aksi'] ?? '');
        if ($aksiN === 'masuk' || $aksiN === 'pulang') {
            [$okN, $pesanN] = sp_abs_scan($tokN, $aksiN);
        } else {
            $pesanN = 'Aksi tidak dikenal.'; $okN = false;
        }
    }
}
?>
<?php if (!$kN): ?>
<div class="container" style="padding-top:40px">
  <div style="max-width:460px;margin:40px auto;background:var(--panel,#fff);border:1px solid var(--line2,#e5e1f0);border-radius:20px;padding:32px;text-align:center">
    <div style="font-size:3rem">🏷️</div>
    <h1 style="font-size:1.3rem;margin:12px 0 8px">Tautan nametag tidak berlaku</h1>
    <p style="color:var(--muted,#71717a);font-size:.9rem;line-height:1.6">Tautan ini salah, sudah dibuat ulang oleh admin (tombol 🔄 di CMS), atau karyawan sedang dinonaktifkan.<br>Minta admin membuka <b>CMS › Absensi › Karyawan</b> lalu kirimkan tautan terbaru.</p>
    <p style="margin-top:16px"><a class="btn btn-ghost" href="<?= e(url('/')) ?>">← Kembali ke beranda</a></p>
  </div>
</div>
<?php else:
$rowN = sp_abs_today_row((int)$kN['id']);
$masukN = (string)($rowN['jam_masuk'] ?? '');
$keluarN = (string)($rowN['jam_keluar'] ?? '');
$statusN = (string)($rowN['status'] ?? '');
$qN = $masukN === '' ? 'masuk' : ($keluarN === '' ? 'pulang' : '');
/* v14.0.0 NEXUS COMMAND — data pribadi: rekap bulan berjalan + 14 hari
   terakhir + streak kehadiran (dihitung dari riwayat; izin/cuti tidak
   memutus rentetan) */
$priNx = sp_abs_riwayat_pribadi((int)$kN['id'], date('Y-m'));
$lastNx = sp_abs_hari_terakhir((int)$kN['id'], 14);
$streakNx = 0;
for ($iNx = count($lastNx) - 1; $iNx >= 0; $iNx--) {
    $dNx = $lastNx[$iNx];
    if ($dNx['tanggal'] === date('Y-m-d') && $dNx['status'] === '') continue; /* hari ini belum diabsen — jangan hitung */
    if ($dNx['status'] === 'HADIR') $streakNx++;
    elseif ($dNx['status'] === 'IZIN' || $dNx['status'] === 'CUTI') continue;
    else break;
}
$stNxMap = ['HADIR' => ['H', 'rgba(34,197,94,.82)'], 'IZIN' => ['I', 'rgba(245,158,11,.82)'], 'SAKIT' => ['S', 'rgba(59,130,246,.82)'], 'CUTI' => ['C', 'rgba(139,92,246,.82)'], 'ALPHA' => ['A', 'rgba(239,68,68,.82)']];
?>
<div class="container" style="padding-top:24px">
  <div class="nametag-wrap">
    <div class="nametag-card nt-holo">
      <div class="nt-brand"><span class="nt-logo">💎</span> SEMESTA PERDANA</div>
      <div class="nt-sub">KARTU PEGAWAI ELEKTRONIK · 2045</div>
      <?php $fotoN = sp_abs_foto_data_uri((int)$kN['id'], false); ?>
      <?php if ($fotoN !== ''): ?><img class="nt-foto" src="<?= $fotoN ?>" alt="Foto <?= e((string)$kN['nama']) ?>">
      <?php else: ?><div class="nt-foto nt-foto-ini"><?= e(mb_strtoupper(mb_substr((string)$kN['nama'], 0, 1))) ?></div><?php endif; ?>
      <div class="nt-name"><?= e((string)$kN['nama']) ?></div>
      <div class="nt-meta"><?= e((string)$kN['kode']) ?><?= (string)$kN['jabatan'] !== '' ? ' · ' . e((string)$kN['jabatan']) : '' ?></div>
      <?php /* v15.2.0 NAMETAG SOSIAL — ikon media sosial karyawan; URL tervalidasi
         ulang saat render (sp_abs_sosmed_decode: https + host whitelist). */ ?>
      <?php $smdN = sp_abs_sosmed_decode((string)($kN['sosmed'] ?? '')); ?>
      <?php if ($smdN): ?>
      <div class="nt-sosmed">
        <?php foreach ($smdN as $skN => $suN): ?>
        <a href="<?= e($suN) ?>" target="_blank" rel="noopener" title="<?= e(sp_abs_sosmed_meta()[$skN]['label']) ?>" aria-label="<?= e(sp_abs_sosmed_meta()[$skN]['label']) ?>"><?= sp_abs_sosmed_icon($skN) ?></a>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <div id="nt-qr"></div>
      <div class="nt-hint">QR = tautan kartu ini · absen mandiri di dalamnya</div>
    </div>
    <div class="nt-panel">
      <h1 style="font-size:1.15rem;margin:0 0 4px">Absensi hari ini — <?= e(date('Y-m-d')) ?></h1>
      <p class="nt-server">Jam server saat halaman dibuka: <b><?= e(date('H:i')) ?></b> <span id="nt-clock" style="color:var(--acc2,#6d28d9)"></span> · batas jam masuk <?= e(sp_abs_jam_masuk()) ?></p>
      <?php if ($pesanN !== ''): ?>
        <p class="nt-msg" style="color:<?= $okN ? '#16a34a' : '#dc2626' ?>"><?= e($pesanN) ?></p>
      <?php endif; ?>
      <div class="nt-times">
        <div class="nt-time"><span>Masuk</span><b><?= $masukN !== '' ? e($masukN) : '—' ?></b></div>
        <div class="nt-time"><span>Pulang</span><b><?= $keluarN !== '' ? e($keluarN) : '—' ?></b></div>
        <?php if ($statusN !== '' && $statusN !== 'HADIR'): ?><div class="nt-time"><span>Status</span><b><?= e($statusN) ?></b></div><?php endif; ?>
      </div>
      <?php if ($qN !== ''): ?>
      <form method="post" action="<?= e(url('/nametag?t=' . urlencode($tokN))) ?>">
        <input type="hidden" name="t" value="<?= e($tokN) ?>">
        <input type="hidden" name="aksi" value="<?= e($qN) ?>">
        <button class="nt-btn <?= $qN === 'masuk' ? 'nt-in' : 'nt-out' ?>" type="submit">
          <?= $qN === 'masuk' ? '🟢 ABSEN MASUK SEKARANG' : '🔴 ABSEN PULANG SEKARANG' ?>
        </button>
      </form>
      <p class="nt-note"><?= $qN === 'masuk' ? 'Tekan sekali saat mulai bekerja — jam dicatat otomatis; telat dihitung dari batas ' . e(sp_abs_jam_masuk()) . '.' : 'Tekan sekali saat pulang — jam kerja hari ini dihitung otomatis.' ?></p>
      <?php else: ?>
      <p class="nt-note" style="color:#16a34a">✓ Lengkap — sudah absen masuk &amp; pulang hari ini. Sampai jumpa besok!</p>
      <?php endif; ?>
      <p style="margin:18px 0 0"><button class="btn btn-ghost nt-print" type="button" onclick="window.print()">🖨️ Cetak kartu ini</button>
      <a class="btn btn-ghost" style="margin-left:8px" href="<?= e(url('/karyawan-stok?t=' . urlencode($tokN))) ?>">📦 Update Stok</a></p>
      <p class="nt-note" style="font-size:.72rem;color:var(--dim,#a1a1aa)">Simpan tautan ini di HP-mu (bookmark / shortcut layar utama). Jangan dibagikan — siapa pun yang memegang tautan bisa mengabsenkanmu dan mengubah stok.</p>
    </div>
  </div>

  <?php /* v14.0.0 NEXUS COMMAND — rekap pribadi + strip kehadiran 14 hari */ if ($priNx !== null): ?>
  <div class="nt-recap" style="max-width:860px;margin:18px auto 0;background:var(--panel,#fff);border:1px solid var(--line2,#e5e1f0);border-radius:20px;padding:20px 22px">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
      <h2 style="font-size:1.02rem;margin:0">📊 Rekorku — <?= e(date('m-Y')) ?></h2>
      <?php if ($streakNx > 0): ?><span style="font-size:.74rem;font-weight:800;background:rgba(245,158,11,.16);color:#d97706;padding:4px 12px;border-radius:999px">🔥 Streak <?= (int)$streakNx ?> hari hadir</span><?php endif; ?>
    </div>
    <div class="nt-rgrid">
      <div class="nt-rcell"><span>Kehadiran</span><b style="color:#16a34a"><?= (int)$priNx['pct'] ?>%</b></div>
      <div class="nt-rcell"><span>Hadir</span><b><?= (int)$priNx['HADIR'] ?> hari</b></div>
      <div class="nt-rcell"><span>Telat</span><b style="color:<?= (int)$priNx['telat_kali'] > 0 ? '#d97706' : 'inherit' ?>"><?= (int)$priNx['telat_kali'] ?>× · <?= (int)$priNx['telat_menit'] ?> mnt</b></div>
      <div class="nt-rcell"><span>Izin / Sakit / Cuti</span><b><?= (int)$priNx['IZIN'] ?> / <?= (int)$priNx['SAKIT'] ?> / <?= (int)$priNx['CUTI'] ?></b></div>
      <div class="nt-rcell"><span>Alpha</span><b style="color:<?= (int)$priNx['ALPHA'] > 0 ? '#dc2626' : 'inherit' ?>"><?= (int)$priNx['ALPHA'] ?> hari</b></div>
      <div class="nt-rcell"><span>Jam kerja</span><b><?= e(number_format((int)$priNx['kerja_menit'] / 60, 1, ',', '.')) ?> jam</b></div>
    </div>
    <?php if ($lastNx): ?>
    <p style="font-size:.72rem;color:var(--muted,#71717a);margin:12px 0 6px">14 hari terakhir:</p>
    <div style="display:flex;gap:4px;flex-wrap:wrap">
      <?php foreach ($lastNx as $dNx2): [$lbN, $bgN] = $stNxMap[$dNx2['status']] ?? ['', 'rgba(127,127,127,.12)']; ?>
      <div style="width:38px;text-align:center" title="<?= e($dNx2['tanggal'] . ($dNx2['status'] !== '' ? ' · ' . $dNx2['status'] : ' · tanpa catatan')) ?>">
        <div style="height:30px;border-radius:8px;background:<?= $bgN ?>;color:#fff;font-size:.66rem;font-weight:800;display:flex;align-items:center;justify-content:center"><?= e($lbN) ?></div>
        <span style="font-size:.58rem;color:var(--dim,#a1a1aa)"><?= e(date('d', strtotime($dNx2['tanggal']))) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <p style="font-size:.68rem;color:var(--dim,#a1a1aa);margin:12px 0 0">Angka otomatis dari mesin absensi SEMESTA PERDANA — kurang pas? Hubungi admin (koreksi manual bisa kapan pun).</p>
  </div>
  <?php endif; ?>
</div>
<script src="<?= e(url('/assets/js/qrcode.min.js')) ?>"></script>
<script>
/* v14.0.0: jam live — basis jam server saat halaman dibuka, lanjut detik demi detik */
(function () {
  var elClock = document.getElementById('nt-clock');
  if (!elClock) return;
  var base = <?= json_encode(time() * 1000) ?>;
  var t0 = Date.now();
  function tick() {
    var d = new Date(base + (Date.now() - t0));
    var hh = String(d.getHours()).padStart(2, '0'), mm = String(d.getMinutes()).padStart(2, '0'), ss = String(d.getSeconds()).padStart(2, '0');
    elClock.textContent = '· ' + hh + ':' + mm + ':' + ss + ' (live)';
  }
  tick();
  setInterval(tick, 1000);
})();
</script>
<script>
new QRCode(document.getElementById('nt-qr'), {
  text: <?= json_encode(url('/nametag?t=' . $tokN)) ?>,
  width: 148, height: 148, colorDark: '#1a1a2e', colorLight: '#ffffff',
  correctLevel: QRCode.CorrectLevel.M
});
</script>
<style>
  .nametag-wrap{display:grid;grid-template-columns:minmax(260px,320px) 1fr;gap:22px;max-width:860px;margin:0 auto;align-items:start}
  .nametag-card{background:linear-gradient(160deg,#1a1a2e 0%,#232244 60%,#2d2a5e 100%);border-radius:22px;padding:26px 22px;text-align:center;color:#fff;box-shadow:0 10px 30px rgba(26,26,46,.35)}
  .nt-brand{font-weight:800;letter-spacing:2px;font-size:.95rem}
  .nt-logo{font-size:1.1rem}
  .nt-sub{font-size:.62rem;letter-spacing:3px;color:#c9b968;margin:8px 0 16px}
  .nt-holo{position:relative;overflow:hidden}
  .nt-holo::before{content:'';position:absolute;inset:-60%;background:conic-gradient(from 0deg,transparent 0 82%,rgba(201,185,104,.28) 86%,rgba(255,255,255,.22) 89%,rgba(201,185,104,.28) 93%,transparent 97% 100%);animation:nt-holo 7s linear infinite;pointer-events:none}
  @keyframes nt-holo{to{transform:rotate(360deg)}}
  @media print{.nt-holo::before{animation:none}}
  .nt-foto{width:96px;height:96px;border-radius:50%;object-fit:cover;border:3px solid rgba(201,185,104,.75);box-shadow:0 0 22px rgba(201,185,104,.4);margin:4px 0 10px}
  .nt-foto-ini{display:inline-flex;align-items:center;justify-content:center;font-size:2.2rem;font-weight:800;background:linear-gradient(135deg,#c9b968,#8a7a3a);color:#1a1a2e}
  .nt-name{font-size:1.45rem;font-weight:800;line-height:1.2}
  .nt-meta{font-size:.85rem;color:#c9b968;margin:4px 0 16px;letter-spacing:1px}
  .nt-sosmed{display:flex;gap:8px;justify-content:center;flex-wrap:wrap;margin:-6px 0 16px}
  .nt-sosmed a{width:34px;height:34px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:rgba(201,185,104,.14);border:1px solid rgba(201,185,104,.45);color:#c9b968;transition:transform .2s var(--ease),background .2s}
  .nt-sosmed a:hover,.nt-sosmed a:focus{transform:translateY(-2px);background:rgba(201,185,104,.3);color:#fff}
  .nt-sosmed svg{width:16px;height:16px}
  #nt-qr{background:#fff;display:inline-block;padding:10px;border-radius:14px}
  #nt-qr img,#nt-qr canvas{display:block}
  .nt-hint{font-size:.66rem;color:rgba(255,255,255,.65);margin-top:10px}
  .nt-panel{background:var(--panel,#fff);border:1px solid var(--line2,#e5e1f0);border-radius:20px;padding:22px 24px}
  .nt-server{color:var(--muted,#71717a);font-size:.78rem;margin:0 0 12px}
  .nt-msg{background:rgba(0,0,0,.04);border-radius:12px;padding:10px 14px;font-size:.9rem}
  .nt-times{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:8px 0 16px}
  .nt-time{background:rgba(0,0,0,.04);border-radius:14px;padding:12px 14px}
  .nt-time span{display:block;font-size:.66rem;text-transform:uppercase;letter-spacing:1px;color:var(--muted,#71717a)}
  .nt-time b{font-size:1.3rem;font-variant-numeric:tabular-nums}
  .nt-btn{width:100%;border:0;border-radius:16px;padding:16px;font-size:1.05rem;font-weight:800;letter-spacing:1px;cursor:pointer;color:#fff}
  .nt-in{background:linear-gradient(135deg,#16a34a,#15803d)}
  .nt-out{background:linear-gradient(135deg,#dc2626,#b91c1c)}
  .nt-note{font-size:.8rem;color:var(--muted,#71717a);margin:10px 0 0;line-height:1.5}
  .nt-rgrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:8px;margin-top:12px}
  .nt-rcell{background:rgba(0,0,0,.04);border-radius:12px;padding:10px 12px}
  .nt-rcell span{display:block;font-size:.62rem;text-transform:uppercase;letter-spacing:1px;color:var(--muted,#71717a)}
  .nt-rcell b{font-size:1.02rem;font-variant-numeric:tabular-nums}
  @media (max-width:640px){.nametag-wrap{grid-template-columns:1fr}}
  @media print{header,footer,nav{display:none!important}.nt-print{display:none!important}.nametag-wrap{grid-template-columns:1fr;max-width:420px}body{background:#fff}.nt-recap{display:none!important}#nt-clock{display:none!important}}
</style>
<?php endif;
layout_footer($page);
