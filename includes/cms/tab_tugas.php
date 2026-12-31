<?php
/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   includes/cms/tab_tugas.php — TUGAS & KANBAN (pola kanban AdminLTE
   v4 / projects + todo-list Gentelella). Dirender pages/cms.php saat
   tab = tugas. Tanpa JS: semua tombol formulir tetap bekerja; dengan JS:
   kartu bisa diseret antar kolom.
   ============================================================ */
require_once SP_BASE_DIR . '/includes/sp_tugas.php';
$kryT = sp_abs_karyawan_list(true);
$boardT = sp_tugas_board();
$editT = (int)($_GET['edit'] ?? 0);
$eT = $editT > 0 ? sp_tugas_get($editT) : null;
$kolomT = ['ANTRIAN' => ['Antrian', 'inbox'], 'KERJAKAN' => ['Dikerjakan', 'play'], 'SELESAI' => ['Selesai', 'check-circle']];
$prLbl = ['RENDAH' => 'Rendah', 'SEDANG' => 'Sedang', 'TINGGI' => 'Tinggi'];
?>
<div class="cms-card" data-tools="off">
  <h3><?= sp_icon($eT ? 'pen' : 'plus', 18) ?> <?= $eT ? 'Sunting tugas #' . (int)$eT['id'] : 'Tugas baru' ?></h3>
  <p class="hint">Tugas boleh ditugaskan ke karyawan — muncul di nametag-nya ("Tugasku"), dan ia bisa <b>Mulai</b>/tandai <b>Selesai</b> sendiri dari HP. Jatuh tempo menghidupkan notifikasi &amp; penanda kalender.</p>
  <form method="post" action="<?= e(url('/cms/tugas')) ?>" class="cms-form" data-validate>
    <input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>">
    <input type="hidden" name="cms_action" value="<?= $eT ? 'tugas_set' : 'tugas_add' ?>">
    <?php if ($eT): ?><input type="hidden" name="tugas_id" value="<?= (int)$eT['id'] ?>"><?php endif; ?>
    <div class="cms-row"><label>Judul tugas</label><input class="inp" type="text" name="tugas_judul" required maxlength="120" value="<?= e((string)($eT['judul'] ?? '')) ?>" placeholder="mis. Restock 20 nomor ekor 88"></div>
    <div class="cms-row"><label>Ditugaskan ke</label>
      <select class="inp" name="tugas_kid" style="max-width:280px">
        <option value="0">— tanpa penugasan (umum) —</option>
        <?php foreach ($kryT as $kT): ?><option value="<?= (int)$kT['id'] ?>"<?= $eT && (int)$eT['karyawan_id'] === (int)$kT['id'] ? ' selected' : '' ?>><?= e((string)$kT['nama']) ?> (<?= e((string)$kT['kode']) ?>)</option><?php endforeach; ?>
      </select></div>
    <div class="cms-row"><label>Prioritas &amp; jatuh tempo</label>
      <span style="display:flex;gap:10px;flex-wrap:wrap">
        <select class="inp" name="tugas_pr" style="max-width:160px">
          <?php foreach ($prLbl as $pk => $pl): ?><option value="<?= e($pk) ?>"<?= (string)($eT['prioritas'] ?? 'SEDANG') === $pk ? ' selected' : '' ?>><?= e($pl) ?></option><?php endforeach; ?>
        </select>
        <input class="inp" type="date" name="tugas_tempo" value="<?= e((string)($eT['jatuh_tempo'] ?? '')) ?>" style="max-width:170px">
      </span></div>
    <div class="cms-row"><label>Catatan</label><textarea name="tugas_catatan" maxlength="500" style="min-height:70px" placeholder="opsional (maks 500 karakter)"><?= e((string)($eT['catatan'] ?? '')) ?></textarea></div>
    <div class="cms-acts"><button class="btn btn-gold" type="submit"><?= $eT ? 'Simpan Perubahan' : '+ Buat Tugas' ?></button>
      <?php if ($eT): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/tugas')) ?>">Batal (tulis baru)</a>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/tugas?export=tugas')) ?>">⬇ CSV</a><?php endif; ?>
      <?php if (!$eT): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/cms/tugas?export=tugas')) ?>">⬇ Unduh CSV semua tugas</a><?php endif; ?>
    </div>
  </form>
</div>

<div class="cms-card" data-tools="off">
  <h3><?= sp_icon('columns', 18) ?> Papan kanban — <?= (int)sp_tugas_open_count() ?> tugas terbuka</h3>
  <p class="hint">Seret kartu ke kolom lain (atau pakai tombol di kartu — tetap jalan tanpa JavaScript). Kolom "Selesai" hanya memperlihatkan 30 terbaru.</p>
  <div class="sp-kb" data-url="<?= e(url('/cms/tugas')) ?>">
    <?php foreach ($kolomT as $stT => $metaT): $itemsT = $boardT[$stT] ?? []; ?>
    <section class="sp-kb-col<?= $stT === 'SELESAI' ? ' sp-kb-done' : '' ?>" data-status="<?= e($stT) ?>" aria-label="<?= e($metaT[0]) ?>">
      <h4 class="sp-kb-head"><?= sp_icon($metaT[1], 14) ?> <?= e($metaT[0]) ?> <span class="sp-kb-count"><?= count($itemsT) ?></span></h4>
      <?php foreach ($itemsT as $t): ?>
      <article class="sp-kb-card" data-id="<?= (int)$t['id'] ?>">
        <span class="sp-pr sp-pr-<?= e($t['prioritas']) ?>"><?= e($prLbl[$t['prioritas']] ?? $t['prioritas']) ?></span>
        <b><?= e($t['judul']) ?></b>
        <?php if ($t['catatan'] !== ''): ?><p class="hint" style="margin:4px 0 0"><?= e(mb_substr($t['catatan'], 0, 160)) ?></p><?php endif; ?>
        <div class="sp-kb-meta">
          <?php if ($t['karyawan'] !== ''): ?><span><?= sp_icon('user', 12) ?> <?= e($t['karyawan']) ?></span><?php endif; ?>
          <?php if ($t['jatuh_tempo'] !== ''): ?><span class="<?= $t['terlambat'] ? 'sp-kb-late' : '' ?>"><?= sp_icon('clock', 12) ?> <?= e(date('d-m-Y', strtotime($t['jatuh_tempo']))) ?><?= $t['terlambat'] ? ' · LEWAT' : '' ?></span><?php endif; ?>
          <?php if ($t['selesai_at'] !== ''): ?><span><?= sp_icon('check', 12) ?> <?= e(substr($t['selesai_at'], 0, 10)) ?></span><?php endif; ?>
        </div>
        <div class="sp-kb-acts">
          <?php if ($t['status'] === 'ANTRIAN'): ?>
          <form method="post" action="<?= e(url('/cms/tugas')) ?>" style="display:inline"><input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>"><input type="hidden" name="cms_action" value="tugas_move"><input type="hidden" name="tugas_id" value="<?= (int)$t['id'] ?>"><input type="hidden" name="status" value="KERJAKAN"><button class="sp-kb-btn" type="submit" title="Mulai dikerjakan"><?= sp_icon('play', 11) ?> Mulai</button></form>
          <?php endif; ?>
          <?php if ($t['status'] !== 'SELESAI'): ?>
          <form method="post" action="<?= e(url('/cms/tugas')) ?>" style="display:inline"><input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>"><input type="hidden" name="cms_action" value="tugas_move"><input type="hidden" name="tugas_id" value="<?= (int)$t['id'] ?>"><input type="hidden" name="status" value="SELESAI"><button class="sp-kb-btn" type="submit" title="Tandai selesai"><?= sp_icon('check', 11) ?> Selesai</button></form>
          <?php endif; ?>
          <a class="sp-kb-btn" href="<?= e(sp_cms16_u('/cms/tugas', 'edit=' . (int)$t['id'])) ?>" title="Sunting tugas"><?= sp_icon('pen', 11) ?></a>
          <form method="post" action="<?= e(url('/cms/tugas')) ?>" style="display:inline" data-confirm="Hapus tugas &quot;<?= e($t['judul']) ?>&quot; permanen?"><input type="hidden" name="csrf" value="<?= e(sp_cms_csrf()) ?>"><input type="hidden" name="cms_action" value="tugas_del"><input type="hidden" name="tugas_id" value="<?= (int)$t['id'] ?>"><button class="sp-kb-btn sp-kb-del" type="submit" title="Hapus tugas"><?= sp_icon('trash', 11) ?></button></form>
        </div>
      </article>
      <?php endforeach; ?>
      <?php if (!$itemsT): ?><p class="hint" style="text-align:center;padding:10px 0"><?= $stT === 'SELESAI' ? 'Belum ada yang selesai.' : 'Kosong — seret kartu ke sini.' ?></p><?php endif; ?>
    </section>
    <?php endforeach; ?>
  </div>
</div>

<div class="cms-card">
  <h3><?= sp_icon('file-text', 18) ?> Riwayat aksi tugas</h3>
  <p class="hint">Catatan otomatis tanpa data pribadi: <code>data/tmp/tugas-audit.jsonl</code>.</p>
  <?php $logT = sp_tugas_log_tail(20); if ($logT): ?>
  <div class="sp-table-wrap"><table class="cms-table sp-table" data-table="bare">
    <tr><th>Waktu</th><th>Aksi</th><th>Detail</th></tr>
    <?php foreach ($logT as $lnT): $jT = json_decode((string)$lnT, true); $jT = is_array($jT) ? $jT : []; ?>
    <tr><td style="direction:ltr;color:var(--muted);font-size:.78rem"><?= e((string)($jT['t'] ?? '?')) ?></td><td><b><?= e((string)($jT['a'] ?? '?')) ?></b></td><td style="color:var(--muted)"><?= e((string)($jT['d'] ?? '')) ?></td></tr>
    <?php endforeach; ?>
  </table></div>
  <?php else: ?><p class="m-note">Belum ada aksi tercatat.</p><?php endif; ?>
</div>
