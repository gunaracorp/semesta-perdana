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
require_once SP_BASE_DIR . '/includes/sp_tugas.php'; /* v16.0.0: Tugasku */
require_once SP_BASE_DIR . '/includes/sp_pesan.php'; /* v16.0.0: Pesan dari pemilik */

$tokN = (string)($_REQUEST['t'] ?? '');
$kN = $tokN !== '' ? sp_abs_karyawan_by_token($tokN) : null;

$page = [
    'title' => 'Nametag Pegawai — SEMESTA PERDANA',
    'desc'  => 'Kartu pegawai elektronik: QR kehadiran, absen mandiri masuk/pulang, tugasku & pesan.',
    'path'  => '/nametag', 'nav' => '', 'body_class' => 'page-nametag',
];
layout_header($page);

/* v16.0.0 IMPERIUM: aksi kartu pegawai — absen (masuk/pulang), tugas
   (mulai/selesai — hanya tugas milik pemegang token), balas pesan.
   Setiap jenis aksi punya jendela rate-limit sendiri per perangkat. */
$pesanN = '';
$okN = null;
$batasN = ['masuk' => ['nametag-absen', 20, 3600], 'pulang' => ['nametag-absen', 20, 3600],
    'tugas_mulai' => ['nametag-tugas', 40, 3600], 'tugas_selesai' => ['nametag-tugas', 40, 3600],
    'pesan' => ['nametag-pesan', 20, 3600]];
if ($kN && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $aksiN = (string)($_POST['aksi'] ?? '');
    if (!isset($batasN[$aksiN])) {
        $pesanN = 'Aksi tidak dikenal.'; $okN = false;
    } elseif (!sp_rate_limit($batasN[$aksiN][0], $batasN[$aksiN][1], $batasN[$aksiN][2])) {
        $pesanN = 'Terlalu banyak percobaan dari perangkat ini — tunggu sebentar lagi.'; $okN = false;
    } elseif ($aksiN === 'masuk' || $aksiN === 'pulang') {
        [$okN, $pesanN] = sp_abs_scan($tokN, $aksiN);
    } elseif ($aksiN === 'tugas_mulai' || $aksiN === 'tugas_selesai') {
        $tRowN = sp_tugas_get((int)($_POST['tugas_id'] ?? 0));
        if (!$tRowN || (int)$tRowN['karyawan_id'] !== (int)$kN['id']) {
            $pesanN = 'Tugas tidak ditemukan atau bukan tugas Anda.'; $okN = false;
        } else {
            [$okN, $pesanN] = sp_tugas_move((int)$tRowN['id'], $aksiN === 'tugas_selesai' ? 'SELESAI' : 'KERJAKAN');
            if ($okN) $pesanN = $aksiN === 'tugas_selesai' ? '✓ Tugas ditandai selesai — sampai jumpa!' : '✓ Tugas mulai dikerjakan — semangat!';
        }
    } else {
        [$okN, $pesanN] = sp_pesan_kirim((int)$kN['id'], 'karyawan', (string)($_POST['isi'] ?? ''));
        if ($okN) $pesanN = '✓ Pesan terkirim ke pemilik.';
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
  <?php /* v16.0.0: pita status di ATAS halaman — terlihat tanpa gulir untuk
     semua aksi (absen, tugas, pesan); warna memenuhi kontras AA */ ?>
  <?php if ($pesanN !== ''): ?>
    <p class="nt-banner" role="status" style="color:<?= $okN ? '#15803d' : '#b91c1c' ?>;border-color:<?= $okN ? '#15803d' : '#b91c1c' ?>"><?= e($pesanN) ?></p>
  <?php endif; ?>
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

  <?php /* v16.0.0 IMPERIUM — "Tugasku" + "Pesan dari pemilik" (pola todo-list
     & direct-chat AdminLTE v4): karyawan melihat tugas yang ditugaskan
     kepadanya (mulai / selesai) dan mengobrol dengan pemilik, tanpa login
     CMS. Pesan pemilik ditandai dibaca saat utas ini dibuka. */
  $tugasN = sp_tugas_untuk_karyawan((int)$kN['id']);
  $chatN = sp_pesan_terakhir((int)$kN['id'], 60);
  if (sp_pesan_unread_karyawan((int)$kN['id']) > 0) sp_pesan_tandai((int)$kN['id'], 'karyawan');
  ?>
  <div class="nt-duo">
    <section class="nt-box" id="tugasku" aria-labelledby="ntTugasH">
      <h2 id="ntTugasH">✅ Tugasku <span class="nt-cnt"><?= count($tugasN) ?> terbuka</span></h2>
      <?php if (!$tugasN): ?>
      <p class="nt-note">Tidak ada tugas terbuka. Tugas baru dari pemilik muncul otomatis di sini.</p>
      <?php else: ?>
      <ul class="nt-tasks">
        <?php foreach ($tugasN as $tN): $jalanN = (string)$tN['status'] === 'KERJAKAN'; ?>
        <li>
          <span class="nt-pr nt-pr-<?= e($tN['prioritas']) ?>"><?= e($tN['prioritas']) ?></span>
          <div class="nt-tb">
            <b><?= e($tN['judul']) ?></b>
            <?php if ((string)$tN['catatan'] !== ''): ?><span class="nt-tcat"><?= e($tN['catatan']) ?></span><?php endif; ?>
            <span class="nt-tmeta"><b><?= $jalanN ? 'Dikerjakan' : 'Antrian' ?></b><?php if ((string)$tN['jatuh_tempo'] !== ''): ?> · <span class="nt-nw">jatuh tempo <b class="nt-nw <?= $tN['terlambat'] ? 'nt-late' : '' ?>"><?= e(date('d-m-Y', strtotime((string)$tN['jatuh_tempo']))) ?></b></span><?= $tN['terlambat'] ? ' — terlambat' : '' ?><?php endif; ?></span>
          </div>
          <form method="post" action="<?= e(url('/nametag?t=' . urlencode($tokN))) ?>#tugasku">
            <input type="hidden" name="t" value="<?= e($tokN) ?>">
            <input type="hidden" name="aksi" value="<?= $jalanN ? 'tugas_selesai' : 'tugas_mulai' ?>">
            <input type="hidden" name="tugas_id" value="<?= (int)$tN['id'] ?>">
            <button class="nt-mini <?= $jalanN ? 'nt-in' : 'nt-ghost' ?>" type="submit"><?= $jalanN ? '✔ Selesai' : '▶ Mulai' ?></button>
          </form>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </section>
    <section class="nt-box" id="pesanku" aria-labelledby="ntPesanH">
      <h2 id="ntPesanH">💬 Pesan dari pemilik</h2>
      <div class="nt-chat" role="log" aria-label="Obrolan dengan pemilik">
        <?php if (!$chatN): ?>
        <p class="nt-note">Belum ada pesan — pemilik bisa memulai obrolan dari CMS › Pesan.</p>
        <?php else:
        $hariPrevN = '';
        foreach ($chatN as $cN):
            if ($cN['tanggal'] !== $hariPrevN) { $hariPrevN = $cN['tanggal']; ?><p class="nt-day"><?= e(date('d-m-Y', strtotime($hariPrevN))) ?></p><?php } ?>
        <div class="nt-bub <?= $cN['dari'] === 'karyawan' ? 'nt-me' : 'nt-them' ?>"><span class="nt-who"><?= $cN['dari'] === 'karyawan' ? 'Saya' : 'Pemilik' ?></span><?= e($cN['isi']) ?><span class="nt-when"><?= e($cN['waktu']) ?></span></div>
        <?php endforeach; ?>
        <p class="nt-note" style="font-size:.68rem">Menampilkan <?= count($chatN) ?> pesan terakhir. Pesan tersimpan di sistem (bukan WhatsApp).</p>
        <?php endif; ?>
      </div>
      <form method="post" action="<?= e(url('/nametag?t=' . urlencode($tokN))) ?>#pesanku" class="nt-chatform">
        <input type="hidden" name="t" value="<?= e($tokN) ?>">
        <input type="hidden" name="aksi" value="pesan">
        <textarea name="isi" maxlength="500" required placeholder="Balas pemilik… (maks 500 karakter)" aria-label="Pesan balasan untuk pemilik"></textarea>
        <button class="nt-btn nt-in nt-btn-sm" type="submit">Kirim</button>
      </form>
    </section>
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
  /* v16.0.0: pita status, Tugasku, Pesan */
  .nt-banner{max-width:860px;margin:0 auto 14px;background:#fff;border:1px solid #15803d;border-radius:16px;padding:12px 16px;font-size:.9rem;font-weight:700}
  .nt-duo{display:grid;grid-template-columns:1fr 1fr;gap:18px;max-width:860px;margin:18px auto 0}
  .nt-box{background:var(--panel,#fff);border:1px solid var(--line2,#e5e1f0);border-radius:20px;padding:20px 22px;min-width:0}
  .nt-box h2{font-size:1.02rem;margin:0 0 10px;display:flex;align-items:center;gap:8px}
  .nt-cnt{font-size:.7rem;font-weight:800;background:#ede9fe;color:#4c1d95;padding:3px 10px;border-radius:999px}
  .nt-tasks{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:10px}
  .nt-tasks li{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:10px;align-items:center;background:rgba(0,0,0,.035);border-radius:14px;padding:10px 12px}
  .nt-pr{font-size:.62rem;font-weight:800;letter-spacing:.5px;padding:3px 8px;border-radius:8px;text-transform:uppercase}
  .nt-pr-TINGGI{background:#fde2ea;color:#9f1239}
  .nt-pr-SEDANG{background:#fef3c7;color:#92400e}
  .nt-pr-RENDAH{background:#e0e7ff;color:#3730a3}
  .nt-tb{min-width:0;display:flex;flex-direction:column;gap:3px}
  .nt-tb b{font-size:.9rem;line-height:1.35}
  .nt-tcat{font-size:.76rem;color:#52525b;line-height:1.45;white-space:pre-wrap;overflow-wrap:anywhere}
  .nt-tmeta{font-size:.72rem;color:#52525b}
  .nt-late{color:#b91c1c}
  .nt-nw{white-space:nowrap}
  .nt-mini{border:0;border-radius:10px;padding:9px 13px;font-size:.8rem;font-weight:800;cursor:pointer;color:#fff;white-space:nowrap}
  .nt-ghost{background:#4c1d95}
  .nt-chat{display:flex;flex-direction:column;gap:6px;max-height:320px;overflow-y:auto;padding:6px 2px 10px}
  .nt-day{text-align:center;font-size:.68rem;color:#52525b;font-weight:700;margin:8px 0 2px}
  .nt-bub{max-width:78%;padding:8px 12px;border-radius:14px;font-size:.86rem;line-height:1.5;background:#ede9fe;color:#1b1240;align-self:flex-start;overflow-wrap:anywhere}
  .nt-me{background:#15803d;color:#fff;align-self:flex-end}
  .nt-who{display:block;font-size:.62rem;font-weight:800;text-transform:uppercase;letter-spacing:.5px}
  .nt-me .nt-who{color:#fff}
  .nt-them .nt-who{color:#4c1d95}
  .nt-when{display:block;font-size:.64rem;margin-top:2px;text-align:right}
  .nt-me .nt-when{color:#fff}
  .nt-them .nt-when{color:#52525b}
  .nt-chatform{display:flex;gap:8px;align-items:flex-end;margin-top:8px}
  .nt-chatform textarea{flex:1;min-height:64px;resize:vertical;border:1px solid var(--line2,#e5e1f0);border-radius:12px;padding:10px 12px;font:inherit;font-size:.88rem;background:#fff;color:#1b1240}
  .nt-btn-sm{width:auto;padding:10px 16px;font-size:.9rem;border-radius:12px}
  @media (max-width:640px){.nt-duo{grid-template-columns:1fr}}
  @media print{.nt-duo,.nt-banner{display:none!important}}
  @media (max-width:640px){.nametag-wrap{grid-template-columns:1fr}}
  @media print{header,footer,nav{display:none!important}.nt-print{display:none!important}.nametag-wrap{grid-template-columns:1fr;max-width:420px}body{background:#fff}.nt-recap{display:none!important}#nt-clock{display:none!important}}
</style>
<?php endif;
layout_footer($page);
