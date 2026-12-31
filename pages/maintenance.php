<?php
/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   pages/maintenance.php — HALAMAN MODE PEMELIHARAAN (pola maintenance
   AdminLTE v4 & Gentelella). Dirender index.php ketika
   config.maintenance.aktif = 1 untuk semua rute publik:
   HTTP 503 + Retry-After (mesin pencari diminta kembali, bukan
   menghapus indeks), no-store, noindex. CMS / nametag / karyawan-stok /
   admin TIDAK melewati halaman ini agar pemilik bisa mematikannya.
   Mandiri (tanpa layout_header) agar ringan & tanpa Chrome situs.
   ============================================================ */
if (!headers_sent()) {
    http_response_code(503);
    header('Retry-After: 600');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('X-Robots-Tag: noindex, noarchive');
}
$mtCfg = isset($CFG) && is_array($CFG) ? $CFG : [];
$mtNama = (string)($mtCfg['site_name'] ?? 'SEMESTA PERDANA');
$mtWa = preg_replace('/\D/', '', (string)($mtCfg['wa_admin'] ?? ''));
$mtKustom = trim((string)($mtCfg['maintenance']['pesan'] ?? ''));
$mtPesan = $mtKustom !== '' ? $mtKustom : (string)t('maint.body');
$mtLang = isset($LNG['code']) ? (string)$LNG['code'] : 'id';
$mtDir = $mtLang === 'ar' ? 'rtl' : 'ltr';
$mtTitle = (string)t('maint.title');
$mtBase = defined('SP_BASE_PATH') ? SP_BASE_PATH : '';
?>
<!DOCTYPE html>
<html lang="<?= e($mtLang) ?>" dir="<?= e($mtDir) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow, noarchive">
<meta name="theme-color" content="#f7f5fc">
<title><?= e($mtTitle) ?> — <?= e($mtNama) ?></title>
<meta name="description" content="<?= e($mtPesan) ?>">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Ccircle cx='32' cy='32' r='31' fill='%236d28d9'/%3E%3Ctext x='32' y='42' font-family='Georgia,serif' font-size='28' fill='%23ffffff' text-anchor='middle'%3ES%3C/text%3E%3C/svg%3E">
<link rel="stylesheet" href="<?= e($mtBase . '/assets/css/style.css?v=28') ?>">
<style>
  .mt-wrap{min-height:100vh;display:grid;place-items:center;padding:24px 16px;font-family:var(--font-b);color:var(--ink);position:relative;
    background:radial-gradient(900px 500px at 15% 0%,var(--aur1),transparent 60%),radial-gradient(700px 460px at 90% 100%,var(--aur2),transparent 60%),var(--bg)}
  .mt-card{max-width:540px;width:100%;text-align:center;background:var(--panel2);border:1px solid var(--line2);border-radius:24px;padding:34px 28px;box-shadow:var(--shadow)}
  .mt-gear{display:inline-block;color:var(--acc2);animation:mtSpin 9s linear infinite}
  @keyframes mtSpin{to{transform:rotate(360deg)}}
  .mt-card h1{font-family:var(--font-d);font-size:1.6rem;margin:12px 0 8px;color:var(--acc2)}
  .mt-card p{color:var(--muted);font-size:.92rem;line-height:1.7;margin:0 0 18px}
  .mt-foot{font-size:.74rem;color:var(--dim);margin-top:18px}
  .mt-wa{display:inline-flex;align-items:center;gap:8px;background:linear-gradient(135deg,#25d366,#128c7e);color:#fff;font-weight:700;padding:11px 18px;border-radius:13px;text-decoration:none;font-size:.88rem}
  @media (prefers-reduced-motion:reduce){.mt-gear{animation:none!important}}
</style>
</head>
<body>
<div class="mt-wrap" role="alertdialog" aria-labelledby="mtTitle" aria-describedby="mtBody">
  <div class="mt-card">
    <span class="mt-gear" aria-hidden="true"><svg width="54" height="54" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.87l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.7 1.7 0 0 0-1.87-.34 1.7 1.7 0 0 0-1 1.55V21a2 2 0 1 1-4 0v-.09a1.7 1.7 0 0 0-1-1.55 1.7 1.7 0 0 0-1.87.34l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.7 1.7 0 0 0 .34-1.87 1.7 1.7 0 0 0-1.55-1H3a2 2 0 1 1 0-4h.09a1.7 1.7 0 0 0 1.55-1 1.7 1.7 0 0 0-.34-1.87l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.7 1.7 0 0 0 1.87.34h.01a1.7 1.7 0 0 0 1-1.55V3a2 2 0 1 1 4 0v.09a1.7 1.7 0 0 0 1 1.55 1.7 1.7 0 0 0 1.87-.34l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.7 1.7 0 0 0-.34 1.87v.01a1.7 1.7 0 0 0 1.55 1H21a2 2 0 1 1 0 4h-.09a1.7 1.7 0 0 0-1.55 1z"/></svg></span>
    <h1 id="mtTitle"><?= e($mtTitle) ?></h1>
    <p id="mtBody"><?= e($mtPesan) ?></p>
    <?php if ($mtWa !== ''): ?>
    <a class="mt-wa" href="https://wa.me/<?= e($mtWa) ?>?text=<?= e(rawurlencode($mtNama . ' — ' . $mtTitle)) ?>" target="_blank" rel="noopener">
      <svg width="18" height="18" viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M16.04 4C9.5 4 4.2 9.3 4.2 15.83c0 2.06.54 4.06 1.56 5.83L4 28l6.5-1.7a11.9 11.9 0 0 0 5.53 1.4h.01c6.53 0 11.84-5.3 11.84-11.84C27.88 9.3 22.57 4 16.04 4zm0 21.5h-.01c-1.7 0-3.37-.46-4.83-1.32l-.35-.2-3.85 1 1.03-3.75-.23-.38a9.63 9.63 0 0 1-1.48-5.14c0-5.33 4.34-9.66 9.67-9.66 2.58 0 5.01 1 6.83 2.83a9.6 9.6 0 0 1 2.83 6.84c0 5.33-4.34 9.67-9.67 9.67zm5.3-7.24c-.29-.15-1.72-.85-1.98-.94-.27-.1-.46-.15-.66.14-.2.3-.77.95-.94 1.15-.17.2-.35.22-.64.07-.3-.15-1.25-.46-2.39-1.47a8.95 8.95 0 0 1-1.65-2.06c-.17-.3-.02-.46.13-.6.13-.14.3-.35.44-.52.15-.17.2-.3.3-.5.1-.19.05-.37-.02-.52-.07-.14-.66-1.58-.9-2.17-.24-.57-.48-.5-.66-.5h-.56c-.2 0-.5.07-.77.37-.27.3-1.02 1-1.02 2.43s1.04 2.82 1.19 3.02c.15.19 2.06 3.14 4.98 4.4.7.3 1.24.48 1.66.62.7.22 1.34.19 1.84.12.56-.09 1.72-.7 1.96-1.38.25-.68.25-1.26.17-1.38-.07-.12-.26-.2-.55-.34z"/></svg>
      <?= e(t('card.wa')) ?></a>
    <?php endif; ?>
    <p class="mt-foot"><?= e($mtNama) ?> · <?= e(t('maint.back')) ?></p>
  </div>
</div>
</body>
</html>
