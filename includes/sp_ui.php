<?php
/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   includes/sp_ui.php — KIT UI CMS (pola AdminLTE v4 × Gentelella,
   dibangun ulang SECARA NATIVE: PHP + CSS + JS vanilla di atas design
   system AURORA — tanpa Bootstrap/jQuery/langkah build).

   Yang diadopsi (semua MIT; lihat THIRD-PARTY-NOTICES.md):
   - AdminLTE v4 : kerangka sidebar+navbar, treeview, pushmenu/mini,
     kartu dgn alat (lipat/maksimalkan), small-box & info-box, timeline,
     toast, kustomisasi tata letak, mode gelap, ikon.
   - Gentelella  : menu akordeon, panel dgn alat, sakelar, pita, daftar
     tugas berprioritas, obrolan, pusat notifikasi.

   Aturan yang tidak berubah: output selalu lewat e(); teks terang hanya
   di latar gelap & sebaliknya (token kontras terukur); semua animasi
   menghormat prefers-reduced-motion; tanpa layanan luar.
   ============================================================ */

define('SP_UI_V', '16.0.1');

/* ---------- IKON: stroke 24×24, currentColor, tanpa berkas gambar ---------- */
function sp_ui_icons() {
    return [
        'layout'       => '<rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/>',
        'bell'         => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'search'       => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'calendar'     => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'message'      => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>',
        'check-square' => '<polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
        'columns'      => '<rect x="3" y="3" width="5" height="18" rx="1"/><rect x="9.5" y="3" width="5" height="18" rx="1"/><rect x="16" y="3" width="5" height="18" rx="1"/>',
        'hash'         => '<line x1="4" y1="9" x2="20" y2="9"/><line x1="4" y1="15" x2="20" y2="15"/><line x1="10" y1="3" x2="8" y2="21"/><line x1="16" y1="3" x2="14" y2="21"/>',
        'box'          => '<path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/>',
        'database'     => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>',
        'clipboard'    => '<path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1"/>',
        'credit-card'  => '<rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/>',
        'zap'          => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
        'pen'          => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>',
        'sliders'      => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
        'droplet'      => '<path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/>',
        'key'          => '<path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/>',
        'file-text'    => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>',
        'menu'         => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'sidebar'      => '<rect x="3" y="3" width="18" height="18" rx="2"/><line x1="9" y1="3" x2="9" y2="21"/>',
        'maximize'     => '<path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/>',
        'lock'         => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'logout'       => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'user'         => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'sun'          => '<circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>',
        'moon'         => '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>',
        'chevron-left' => '<polyline points="15 18 9 12 15 6"/>',
        'chevron-right'=> '<polyline points="9 18 15 12 9 6"/>',
        'chevron-down' => '<polyline points="6 9 12 15 18 9"/>',
        'x'            => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'minus'        => '<line x1="5" y1="12" x2="19" y2="12"/>',
        'check'        => '<polyline points="20 6 9 17 4 12"/>',
        'plus'         => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'square'       => '<rect x="3" y="3" width="18" height="18" rx="2"/>',
        'play'         => '<polygon points="5 3 19 12 5 21 5 3"/>',
        'trash'        => '<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/>',
        'printer'      => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'download'     => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>',
        'upload'       => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
        'refresh'      => '<polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/>',
        'star'         => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'clock'        => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'alert'        => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'info'         => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
        'check-circle' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        'x-circle'     => '<circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>',
        'external'     => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>',
        'copy'         => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'arrow-right'  => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
        'arrow-left'   => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
        'move'         => '<polyline points="17 3 21 7 17 11"/><path d="M3 7h18"/><polyline points="7 21 3 17 7 13"/><path d="M21 17H3"/>',
        'tag'          => '<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/>',
        'send'         => '<line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>',
        'image'        => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>',
        'briefcase'    => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
        'users'        => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'trending-up'  => '<polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/>',
        'trending-down'=> '<polyline points="23 18 13.5 8.5 8.5 13.5 1 6"/><polyline points="17 18 23 18 23 12"/>',
        'shield'       => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'server'       => '<rect x="2" y="2" width="20" height="8" rx="2"/><rect x="2" y="14" width="20" height="8" rx="2"/><line x1="6" y1="6" x2="6.01" y2="6"/><line x1="6" y1="18" x2="6.01" y2="18"/>',
        'inbox'        => '<polyline points="22 12 16 12 14 15 10 15 8 12 2 12"/><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
        'list'         => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>',
        'target'       => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
        'award'        => '<circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>',
        'smartphone'   => '<rect x="5" y="2" width="14" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/>',
        'activity'     => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
        'chart'        => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'tool'         => '<path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>',
        'archive'      => '<polyline points="21 8 21 21 3 21 3 8"/><rect x="1" y="3" width="22" height="5"/><line x1="10" y1="12" x2="14" y2="12"/>',
        'folder'       => '<path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>',
        'power'        => '<path d="M18.36 6.64a9 9 0 1 1-12.73 0"/><line x1="12" y1="2" x2="12" y2="12"/>',
        'book'         => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
        'eye'          => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'save'         => '<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>',
        'filter'       => '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>',
        'globe'        => '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
        'flag'         => '<path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/>',
        'grid'         => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'help'         => '<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'home'         => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
    ];
}
/* ikon inline: nama tak dikenal = string kosong (tidak pernah fatal) */
function sp_icon($name, $size = 16, $cls = '') {
    $all = sp_ui_icons();
    $body = $all[$name] ?? '';
    if ($body === '') return '';
    $cls = $cls !== '' ? ' ' . e($cls) : '';
    return '<svg class="spi' . $cls . '" width="' . (int)$size . '" height="' . (int)$size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $body . '</svg>';
}

/* ---------- <head> CMS: skrip anti-kilat preferensi + CSS/JS kit ---------- */
function sp_ui_prefs_defaults() {
    return ['dark' => false, 'mini' => false, 'collapse' => false, 'fixedHeader' => true, 'fixedSidebar' => true,
            'fixedFooter' => false, 'boxed' => false, 'compact' => false, 'side' => 'indigo'];
}
function sp_ui_head() {
    $bp = defined('SP_BASE_PATH') ? SP_BASE_PATH : '';
    $v = SP_UI_V;
    $defs = json_encode(sp_ui_prefs_defaults(), JSON_UNESCAPED_SLASHES);
    /* diterapkan SEBELUM cat pertama: kelas dipasang di <html>, bukan body,
       sehingga tidak ada kilatan tema terang di pengguna mode gelap */
    $js = '(function(){try{var d=' . $defs . ',p=JSON.parse(localStorage.getItem("sp.ui.prefs")||"{}");'
        . 'for(var k in d){if(p[k]!==undefined)d[k]=p[k];}'
        . 'var c=document.documentElement.classList;var m={dark:"sp-dark",mini:"sp-mini",collapse:"sp-collapse",fixedHeader:"sp-fixed-header",fixedSidebar:"sp-fixed-sidebar",fixedFooter:"sp-fixed-footer",boxed:"sp-boxed",compact:"sp-compact"};'
        . 'for(var k in m){if(d[k])c.add(m[k]);else c.remove(m[k]);}'
        . 'if(d.side)c.add("sp-side-"+String(d.side).replace(/[^a-z]/g,""));'
        . '}catch(e){}})();';
    /* varian aksen untuk MODE GELAP: bila pemilik punya aksen sendiri, blok .sp-dark
       sudah diterbitkan sp_accent_vars() (lebih khusus). Bila belum, pakai bawaan —
       dicetak SETELAH style.css agar mengalahkan :root berdasar urutan sumber. */
    $accDark = empty($GLOBALS['CFG']['brand_accent'])
        ? '<style>.sp-dark{--acc:#a78bfa;--acc2:#c4b5fd;--acc-deep:#7c3aed;--acc-hi:#2b1f5c;--acc-ink:#0b0714}</style>'
        : '';
    return '<link rel="preload" as="style" href="' . e($bp . '/assets/css/sp-ui.css?v=' . $v) . '">'
        . '<link rel="stylesheet" href="' . e($bp . '/assets/css/sp-ui.css?v=' . $v) . '">'
        . $accDark
        . '<script>' . $js . '</script>'
        . '<script src="' . e($bp . '/assets/js/sp-ui.js?v=' . $v) . '" defer></script>';
}

/* ---------- MENU CMS: kelompok → item → sub-menu (treeview) ---------- */
function sp_ui_menu() {
    return [
        ['id' => 'komando', 'label' => 'Komando', 'items' => [
            ['tab' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'layout'],
            ['tab' => 'notifikasi', 'label' => 'Notifikasi', 'icon' => 'bell', 'badge' => 'notif', 'baru' => true],
            ['tab' => 'kalender', 'label' => 'Kalender', 'icon' => 'calendar', 'baru' => true],
            ['tab' => 'tugas', 'label' => 'Tugas & Kanban', 'icon' => 'check-square', 'badge' => 'tugas', 'baru' => true],
            ['tab' => 'pesan', 'label' => 'Obrolan Tim', 'icon' => 'message', 'badge' => 'pesan', 'baru' => true],
            ['tab' => 'cari', 'label' => 'Pencarian Global', 'icon' => 'search', 'baru' => true, 'kbd' => 'Ctrl K'],
        ]],
        ['id' => 'inventori', 'label' => 'Inventori', 'items' => [
            ['tab' => 'nomor', 'label' => 'Nomor & Harga', 'icon' => 'hash'],
            ['tab' => 'stok', 'label' => 'Stok Mingguan', 'icon' => 'box'],
            ['tab' => 'database', 'label' => 'Database', 'icon' => 'database', 'def' => '', 'kids' => [
                ['url' => '/cms/database', 'label' => 'Jelajah stok', 'v' => ''],
                ['url' => '/cms/database?v=log', 'label' => 'Riwayat perubahan', 'v' => 'log'],
                ['url' => '/cms/database?v=info', 'label' => 'Info tabel', 'v' => 'info'],
                ['url' => '/cms/database?v=edit', 'label' => 'Sunting nomor', 'v' => 'edit'],
            ]],
        ]],
        ['id' => 'tim', 'label' => 'Tim', 'items' => [
            ['tab' => 'absensi', 'label' => 'Absensi', 'icon' => 'clipboard', 'def' => 'hari', 'kids' => [
                ['url' => '/cms/absensi?v=karyawan', 'label' => 'Karyawan', 'v' => 'karyawan'],
                ['url' => '/cms/absensi?v=hari', 'label' => 'Absen hari ini', 'v' => 'hari'],
                ['url' => '/cms/absensi?v=rekap', 'label' => 'Rekap bulanan', 'v' => 'rekap'],
                ['url' => '/cms/absensi?v=skor', 'label' => 'Papan skor', 'v' => 'skor'],
                ['url' => '/cms/absensi?v=profil', 'label' => 'Profil karyawan', 'v' => 'profil'],
            ]],
        ]],
        ['id' => 'keuangan', 'label' => 'Keuangan', 'items' => [
            ['tab' => 'keuangan', 'label' => 'Keuangan', 'icon' => 'credit-card', 'def' => 'dashboard', 'kids' => [
                ['url' => '/cms/keuangan', 'label' => 'Dashboard', 'v' => 'dashboard'],
                ['url' => '/cms/keuangan?v=transaksi', 'label' => 'Transaksi', 'v' => 'transaksi'],
                ['url' => '/cms/keuangan?v=harian', 'label' => 'Laporan harian', 'v' => 'harian'],
                ['url' => '/cms/keuangan?v=bulanan', 'label' => 'Laporan bulanan', 'v' => 'bulanan'],
            ]],
        ]],
        ['id' => 'konten', 'label' => 'Konten & Otomasi', 'items' => [
            ['tab' => 'otomasi', 'label' => 'Otomasi 2045', 'icon' => 'zap'],
            ['tab' => 'artikel', 'label' => 'Artikel', 'icon' => 'pen'],
        ]],
        ['id' => 'sistem', 'label' => 'Sistem', 'items' => [
            ['tab' => 'pengaturan', 'label' => 'Pengaturan Situs', 'icon' => 'sliders'],
            ['tab' => 'tampilan', 'label' => 'Tampilan & Aksen', 'icon' => 'droplet'],
            ['tab' => 'sandi', 'label' => 'Sandi & Keamanan', 'icon' => 'key', 'baru' => true],
            ['tab' => 'log', 'label' => 'Log & Pemeliharaan', 'icon' => 'file-text'],
        ]],
    ];
}

/* label tab → judul halaman + kelompok (untuk kepala halaman & pencarian) */
function sp_ui_page_meta($tab) {
    foreach (sp_ui_menu() as $g) foreach ($g['items'] as $it) if (($it['tab'] ?? '') === $tab) return ['judul' => $it['label'], 'grup' => $g['label'], 'icon' => $it['icon'] ?? 'layout'];
    return ['judul' => 'CMS Perdana', 'grup' => '', 'icon' => 'layout'];
}

/* jumlah lencana navbar: [pesan, notif, tugas] — sekali per permintaan */
function sp_ui_counts() {
    static $c = null;
    if ($c !== null) return $c;
    $c = ['pesan' => 0, 'notif' => 0, 'tugas' => 0];
    if (function_exists('sp_cms_logged') && sp_cms_logged()) {
        if (is_file(SP_BASE_DIR . '/includes/sp_pesan.php')) { require_once SP_BASE_DIR . '/includes/sp_pesan.php'; $c['pesan'] = (int)sp_pesan_unread_pemilik(); }
        if (is_file(SP_BASE_DIR . '/includes/sp_notif.php')) { require_once SP_BASE_DIR . '/includes/sp_notif.php'; $c['notif'] = (int)sp_notif_unread(); }
        if (is_file(SP_BASE_DIR . '/includes/sp_tugas.php')) { require_once SP_BASE_DIR . '/includes/sp_tugas.php'; $c['tugas'] = (int)sp_tugas_open_count(); }
    }
    return $c;
}

/* ---------- KERANGKA: sidebar + navbar + pembuka konten ---------- */
function sp_ui_shell_open($tabCur, $msg = '', $err = '') {
    global $CFG;
    $counts = sp_ui_counts();
    $meta = sp_ui_page_meta($tabCur);
    $vCur = (string)($_GET['v'] ?? '');
    $u = function ($p) { return e(url($p)); };
    $csrf = function_exists('sp_cms_csrf') ? sp_cms_csrf() : '';
    $ver = (string)($CFG['app_version'] ?? '16.0.0');
    $siteUrl = e(url('/'));
    ?>
<aside class="sp-sidebar" id="spSidebar" aria-label="Menu utama CMS">
  <div class="sp-brand">
    <a href="<?= $u('/cms/dashboard') ?>" title="CMS Perdana — Dashboard">
      <span class="sp-brand-logo" aria-hidden="true">S</span>
      <span class="sp-brand-txt"><b>CMS Perdana</b><small>v<?= e($ver) ?></small></span>
    </a>
  </div>
  <nav class="sp-menu" id="spMenu">
    <?php foreach (sp_ui_menu() as $g): $gAktif = false; foreach ($g['items'] as $it) if (($it['tab'] ?? '') === $tabCur) $gAktif = true; ?>
    <div class="sp-menu-group<?= $gAktif ? ' is-active' : '' ?>" data-group="<?= e($g['id']) ?>">
      <p class="sp-menu-head" aria-hidden="true"><?= e($g['label']) ?></p>
      <?php foreach ($g['items'] as $it):
        $aktif = ($it['tab'] ?? '') === $tabCur;
        $badge = 0; $badgeKind = $it['badge'] ?? '';
        if ($badgeKind === 'pesan') $badge = (int)$counts['pesan'];
        elseif ($badgeKind === 'notif') $badge = (int)$counts['notif'];
        elseif ($badgeKind === 'tugas') $badge = (int)$counts['tugas'];
        $label = e($it['label']);
        $ico = sp_icon($it['icon'] ?? 'layout', 18);
        $href = $u('/cms/' . $it['tab']);
        if (!empty($it['kids'])):
        $open = $aktif;
        $knownVs = array_map(function ($k2) { return (string)($k2['v'] ?? ''); }, $it['kids']);
        $vEfektif = in_array($vCur, $knownVs, true) ? $vCur : (string)($it['def'] ?? ''); ?>
      <div class="sp-tree<?= $aktif ? ' is-open' : '' ?>">
        <a class="sp-item has-kids<?= $aktif ? ' is-active' : '' ?>" href="<?= $href ?>" data-tree aria-expanded="<?= $open ? 'true' : 'false' ?>">
          <span class="sp-ico"><?= $ico ?></span><span class="sp-lbl"><?= $label ?></span><?= sp_icon('chevron-down', 14, 'sp-caret') ?>
        </a>
        <div class="sp-kids"<?= $open ? '' : ' hidden' ?>>
          <?php foreach ($it['kids'] as $kd): $kdAktif = $aktif && (string)($kd['v'] ?? '') === $vEfektif; ?>
          <a class="sp-kid<?= $kdAktif ? ' is-active' : '' ?>" href="<?= $u($kd['url']) ?>"<?= $kdAktif ? ' aria-current="page"' : '' ?> title="<?= e($kd['label']) ?>"><span class="sp-kid-dot" aria-hidden="true"></span><span class="sp-lbl"><?= e($kd['label']) ?></span></a>
          <?php endforeach; ?>
        </div>
      </div>
        <?php else: ?>
      <a class="sp-item<?= $aktif ? ' is-active' : '' ?>" href="<?= $href ?>"<?= $aktif ? ' aria-current="page"' : '' ?>>
        <span class="sp-ico"><?= $ico ?></span><span class="sp-lbl"><?= $label ?></span>
        <?php if ($badge > 0): ?><span class="sp-badge" data-badge="<?= e($badgeKind) ?>" title="<?= e($badge . ' perlu perhatian') ?>"><?= $badge > 99 ? '99+' : (int)$badge ?></span>
        <?php elseif (!empty($it['baru'])): ?><span class="sp-new" title="Fitur baru v16">BARU</span>
        <?php elseif (!empty($it['kbd'])): ?><kbd class="sp-kbd">Ctrl K</kbd><?php endif; ?>
      </a>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
  </nav>
  <div class="sp-side-foot">
    <a href="<?= $siteUrl ?>" target="_blank" rel="noopener"><?= sp_icon('external', 14) ?> Lihat situs</a>
    <span>v<?= e($ver) ?></span>
  </div>
</aside>
<div class="sp-backdrop" id="spBackdrop" hidden></div>
<div class="sp-wrap">
  <header class="sp-navbar" id="spNavbar">
    <div class="sp-nav-start">
      <button class="sp-nav-btn" id="spPush" type="button" aria-label="Lipat / buka menu" aria-controls="spSidebar" aria-expanded="true"><?= sp_icon('menu', 20) ?></button>
      <button class="sp-search-btn" id="spSearchBtn" type="button" aria-haspopup="dialog" title="Pencarian global (Ctrl+K)">
        <?= sp_icon('search', 16) ?><span>Cari nomor, karyawan, transaksi, menu…</span><kbd class="sp-kbd">Ctrl K</kbd>
      </button>
    </div>
    <div class="sp-nav-end">
      <button class="sp-nav-btn" id="spFull" type="button" title="Layar penuh" aria-label="Layar penuh"><?= sp_icon('maximize', 18) ?></button>
      <button class="sp-nav-btn" id="spDark" type="button" title="Mode gelap / terang" aria-label="Mode gelap / terang" aria-pressed="false"><?= sp_icon('moon', 18, 'sp-ico-moon') ?><?= sp_icon('sun', 18, 'sp-ico-sun') ?></button>
      <div class="sp-drop" id="spNotifDrop">
        <button class="sp-nav-btn" type="button" aria-haspopup="true" aria-expanded="false" aria-label="Notifikasi" title="Notifikasi"><?= sp_icon('bell', 18) ?><?php if ($counts['notif'] > 0): ?><span class="sp-badge sp-badge-float" id="spNotifBadge"><?= $counts['notif'] > 99 ? '99+' : (int)$counts['notif'] ?></span><?php endif; ?></button>
        <div class="sp-drop-panel sp-drop-notif" hidden>
          <div class="sp-drop-head"><b>Notifikasi</b><span id="spNotifCount"><?= (int)$counts['notif'] ?> belum dibaca</span></div>
          <div class="sp-drop-body" id="spNotifList"><?php
            $nListX = [];
            if (is_file(SP_BASE_DIR . '/includes/sp_notif.php')) { require_once SP_BASE_DIR . '/includes/sp_notif.php'; $nListX = array_slice(sp_notif_daftar(), 0, 5); }
            if (!$nListX): ?><p class="sp-drop-empty"><?= sp_icon('check-circle', 16) ?> Semua aman — tidak ada yang perlu ditindak.</p><?php else: foreach ($nListX as $nX): ?>
            <a class="sp-nitem sp-n-<?= e($nX['level']) ?>" href="<?= e(url($nX['url'] ?? '/cms/notifikasi')) ?>"><span class="sp-n-ico"><?= sp_icon($nX['ikon'] ?? 'bell', 16) ?></span><span class="sp-n-txt"><b><?= e($nX['judul']) ?></b><small><?= e($nX['teks']) ?></small></span></a>
            <?php endforeach; endif; ?></div>
          <a class="sp-drop-foot" href="<?= $u('/cms/notifikasi') ?>">Buka pusat notifikasi <?= sp_icon('arrow-right', 14) ?></a>
        </div>
      </div>
      <button class="sp-nav-btn" id="spLockBtn" type="button" title="Kunci layar sekarang" aria-label="Kunci layar sekarang"><?= sp_icon('lock', 18) ?></button>
      <button class="sp-nav-btn" id="spCfgBtn" type="button" title="Kustomisasi tampilan" aria-label="Kustomisasi tampilan" aria-expanded="false" aria-controls="spCfg"><?= sp_icon('sliders', 18) ?></button>
      <div class="sp-drop" id="spUserDrop">
        <button class="sp-user-btn" type="button" aria-haspopup="true" aria-expanded="false" title="Akun pemilik">
          <span class="sp-ava" aria-hidden="true">P</span><span class="sp-user-name">Pemilik</span><?= sp_icon('chevron-down', 14) ?>
        </button>
        <div class="sp-drop-panel" hidden>
          <a href="<?= $u('/cms/sandi') ?>"><?= sp_icon('key', 15) ?> Sandi &amp; Keamanan</a>
          <a href="<?= $u('/cms/pengaturan') ?>"><?= sp_icon('sliders', 15) ?> Pengaturan Situs</a>
          <a href="<?= $u('/cms/log') ?>"><?= sp_icon('file-text', 15) ?> Log &amp; Pemeliharaan</a>
          <hr>
          <form method="post" action="<?= $u('/cms') ?>" class="sp-drop-form"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="cms_action" value="logout"><button type="submit" class="sp-drop-out"><?= sp_icon('logout', 15) ?> Keluar</button></form>
        </div>
      </div>
    </div>
  </header>
  <main class="sp-content" id="spKonten" tabindex="-1">
    <?php /* tombol kunci otomatis — dikirim skrip saat idle (menit dari config keamanan.auto_lock_menit) */ ?>
    <form method="post" action="<?= $u('/cms') ?>" id="spLockForm" hidden><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="cms_action" value="lock"><input type="hidden" name="sumber" value="manual"></form>
    <div class="sp-page-head">
      <div>
        <p class="sp-crumb">CMS / <?= e($meta['grup']) ?> / <b><?= e($meta['judul']) ?></b></p>
        <h1 class="sp-title"><span class="sp-title-ico"><?= sp_icon($meta['icon'], 22) ?></span><?= e($meta['judul']) ?></h1>
      </div>
      <div class="sp-page-acts">
        <form method="post" action="<?= $u('/cms/notifikasi') ?>" id="spNotifReadForm" hidden><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="cms_action" value="notif_baca"></form>
      </div>
    </div>
    <div class="sp-alerts" role="status" aria-live="polite">
      <?php if ($msg !== ''): ?><div class="cms-msg ok sp-alert"><?= sp_icon('check-circle', 18) ?><span><?= e($msg) ?></span></div><?php endif; ?>
      <?php if ($err !== ''): ?><div class="cms-msg bad sp-alert" role="alert"><?= sp_icon('x-circle', 18) ?><span><?= e($err) ?></span></div><?php endif; ?>
      <?php if (isset($_GET['saved'])): ?><div class="cms-msg ok sp-alert"><?= sp_icon('check-circle', 18) ?><span>Tersimpan.</span></div><?php endif; ?>
    </div>
    <?php
}

function sp_ui_shell_close() {
    global $CFG;
    $csrf = function_exists('sp_cms_csrf') ? sp_cms_csrf() : '';
    $u = function ($p) { return e(url($p)); };
    $acc = (string)($CFG['brand_accent'] ?? '');
    $presets = ['#6d28d9' => 'Aurora', '#4c1d95' => 'Imperium', '#0e7490' => 'Samudra', '#047857' => 'Zamrud', '#b45309' => 'Amber', '#be123c' => 'Rubin', '#1d4ed8' => 'Safir', '#0f766e' => 'Teak'];
    $lockMin = (int)($CFG['keamanan']['auto_lock_menit'] ?? 15);
    ?>
    <footer class="sp-foot">CMS Perdana v<?= e($CFG['app_version'] ?? '16.0.0') ?> — SEMESTA PERDANA · semua simpanan dicadangkan otomatis di <code>data/tmp/backups/</code></footer>
  </main>
</div>
<?php /* KUSTOMISASI TAMPILAN (pola layout-customizer AdminLTE v4 + theme customizer Gentelella) */ ?>
<div class="sp-backdrop sp-cfg-backdrop" id="spCfgBackdrop" hidden></div>
<aside class="sp-cfg" id="spCfg" aria-label="Kustomisasi tampilan" aria-hidden="true" hidden>
  <div class="sp-cfg-head"><b><?= sp_icon('sliders', 16) ?> Tampilan</b><button class="sp-cfg-x" id="spCfgClose" type="button" aria-label="Tutup"><?= sp_icon('x', 16) ?></button></div>
  <div class="sp-cfg-body">
    <p class="sp-cfg-sec">Mode</p>
    <div class="sp-seg" role="radiogroup" aria-label="Mode warna">
      <button type="button" data-pref="dark" data-val="0" class="on">Terang</button><button type="button" data-pref="dark" data-val="1">Gelap</button>
    </div>
    <p class="sp-cfg-sec">Sidebar</p>
    <label class="sp-cfg-row"><input type="checkbox" data-pref="mini"><span>Mini (ikon saja)</span></label>
    <label class="sp-cfg-row"><input type="checkbox" data-pref="collapse"><span>Lipat (tersembunyi)</span></label>
    <label class="sp-cfg-row"><input type="checkbox" data-pref="fixedSidebar"><span>Tetap saat menggulir</span></label>
    <p class="sp-cfg-sec">Tata letak</p>
    <label class="sp-cfg-row"><input type="checkbox" data-pref="fixedHeader"><span>Header tetap</span></label>
    <label class="sp-cfg-row"><input type="checkbox" data-pref="fixedFooter"><span>Footer tetap</span></label>
    <label class="sp-cfg-row"><input type="checkbox" data-pref="boxed"><span>Kotak (lebar terbatas)</span></label>
    <label class="sp-cfg-row"><input type="checkbox" data-pref="compact"><span>Padat (jarak rapat)</span></label>
    <p class="sp-cfg-sec">Aksen situs</p>
    <div class="sp-swatches">
      <?php foreach ($presets as $hex => $nm): ?><button type="button" class="sp-swatch<?= strtolower($acc) === $hex ? ' on' : '' ?>" style="--sw:<?= e($hex) ?>" data-accent="<?= e($hex) ?>" title="<?= e($nm . ' ' . $hex) ?>" aria-label="Aksen <?= e($nm) ?>"></button><?php endforeach; ?>
      <label class="sp-swatch sp-swatch-custom" title="Warna kustom"><input type="color" id="spAccCustom" value="<?= e($acc !== '' ? $acc : '#6d28d9') ?>" aria-label="Warna aksen kustom"></label>
    </div>
    <p class="sp-cfg-sec">Aksen tersimpan</p>
    <div class="sp-cfg-acc"><span class="sp-dot" id="spAccDot"></span><code id="spAccHex"><?= e($acc !== '' ? $acc : 'bawaan') ?></code>
      <form method="post" action="<?= $u('/cms/tampilan') ?>" id="spAccForm"><input type="hidden" name="csrf" value="<?= e($csrf) ?>"><input type="hidden" name="cms_action" value="save_accent"><input type="hidden" name="accent" id="spAccInput" value="<?= e($acc) ?>"><button type="submit" class="btn btn-gold btn-sm" id="spAccSave">Terapkan ke situs</button></form>
    </div>
    <p class="sp-cfg-sec">Preferensi (perangkat ini)</p>
    <div class="sp-cfg-io">
      <button type="button" id="spPrefExport" class="btn btn-ghost btn-sm"><?= sp_icon('copy', 14) ?> Salin pengaturan</button>
      <button type="button" id="spPrefImport" class="btn btn-ghost btn-sm"><?= sp_icon('download', 14) ?> Tempel pengaturan</button>
      <button type="button" id="spPrefReset" class="btn btn-ghost btn-sm"><?= sp_icon('refresh', 14) ?> Atur ulang</button>
    </div>
    <p class="sp-cfg-note">Tata letak &amp; mode tersimpan di perangkat ini (localStorage) — tidak dikirim ke mana pun. Aksen warna diterapkan ke seluruh situs.</p>
  </div>
</aside>
<dialog class="sp-dialog" id="spDialog" aria-labelledby="spDlgTitle">
  <div class="sp-dialog-body"><span class="sp-dialog-ico" id="spDlgIco"><?= sp_icon('alert', 22) ?></span><h2 id="spDlgTitle">Konfirmasi</h2><p id="spDlgMsg"></p></div>
  <div class="sp-dialog-acts"><button type="button" class="btn btn-ghost btn-sm" id="spDlgNo">Batal</button><button type="button" class="btn btn-gold btn-sm" id="spDlgYes">Ya, lanjutkan</button></div>
</dialog>
<dialog class="sp-search" id="spSearchDlg" aria-label="Pencarian global">
  <div class="sp-search-box"><?= sp_icon('search', 18) ?><input type="search" id="spSearchInput" placeholder="Ketik untuk mencari… (nomor, nama karyawan, menu, artikel)" autocomplete="off" aria-label="Kata kunci" aria-controls="spSearchList"><kbd class="sp-kbd">Esc</kbd></div>
  <div class="sp-search-list" id="spSearchList" role="listbox"><p class="sp-search-hint">Ketik minimal 2 karakter. Panah ↑↓ untuk memilih, Enter untuk membuka.</p></div>
  <div class="sp-search-foot"><a href="<?= $u('/cms/cari') ?>" id="spSearchAll">Pencarian lanjutan →</a></div>
</dialog>
<div class="sp-toasts" id="spToasts" aria-live="polite" aria-atomic="false"></div>
<script>window.SP_UI = {csrf:<?= json_encode($csrf, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,lockMenit:<?= (int)$lockMin ?>,ajaxCari:<?= json_encode(url('/cms/cari'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>,ajaxNotif:<?= json_encode(url('/cms/notifikasi'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>};</script>
<?php
}

/* ---------- WIDGET: small-box (AdminLTE) ---------- */
/* $a: t (terang|ok|info|warn|bad|vio), ikon, nilai (angka) | teks, label, sub, url, progress 0-100, pre */
function sp_ui_smallbox(array $a) {
    $t = $a['t'] ?? 'vio';
    if (!in_array($t, ['terang', 'ok', 'info', 'warn', 'bad', 'vio'], true)) $t = 'vio';
    $val = isset($a['teks']) ? e($a['teks']) : '<span class="sp-count" data-count="' . (int)($a['nilai'] ?? 0) . '" data-pre="' . e($a['pre'] ?? '') . '">' . e(($a['pre'] ?? '') . number_format((int)($a['nilai'] ?? 0), 0, ',', '.')) . '</span>';
    $inner = '<div class="sp-sb-inner"><span class="sp-sb-lbl">' . e($a['label'] ?? '') . '</span><b class="sp-sb-val">' . $val . '</b><p class="sp-sb-sub">' . e($a['sub'] ?? '') . '</p></div>'
        . '<span class="sp-sb-ico">' . sp_icon($a['ikon'] ?? 'chart', 40) . '</span>'
        . (isset($a['progress']) ? '<div class="sp-sb-bar"><i style="--w:' . max(0, min(100, (int)$a['progress'])) . '%"></i></div>' : '');
    $more = !empty($a['url']) ? '<a class="sp-sb-more" href="' . e($a['url']) . '">' . e($a['more'] ?? 'Selengkapnya') . '<span class="sp-sb-arrow">' . sp_icon('arrow-right', 14) . '</span></a>' : '';
    return '<div class="sp-sb sp-sb-' . $t . '">' . $inner . $more . '</div>';
}

/* ---------- WIDGET: info-box (AdminLTE) ---------- */
function sp_ui_infobox(array $a) {
    $t = $a['t'] ?? 'vio';
    if (!in_array($t, ['terang', 'ok', 'info', 'warn', 'bad', 'vio'], true)) $t = 'vio';
    return '<div class="sp-ib sp-ib-' . $t . '"><span class="sp-ib-ico">' . sp_icon($a['ikon'] ?? 'info', 26) . '</span><div class="sp-ib-body"><span class="sp-ib-lbl">' . e($a['label'] ?? '') . '</span><b class="sp-ib-val">' . (isset($a['nilai']) ? '<span class="sp-count" data-count="' . (int)$a['nilai'] . '">' . number_format((int)$a['nilai'], 0, ',', '.') . '</span>' : e($a['teks'] ?? '')) . '</b>'
        . (isset($a['progress']) ? '<div class="sp-ib-bar"><i style="--w:' . max(0, min(100, (int)$a['progress'])) . '%"></i></div>' : '')
        . (!empty($a['sub']) ? '<span class="sp-ib-sub">' . e($a['sub']) . '</span>' : '') . '</div></div>';
}

/* ---------- WIDGET: timeline (AdminLTE) — items dari sp_nexus_timeline() ---------- */
function sp_ui_timeline(array $items, $kosong = 'Belum ada aktivitas tercatat.') {
    if (!$items) return '<p class="m-note sp-tl-empty">' . e($kosong) . '</p>';
    $colSrc = ['Keuangan' => 'vio', 'Absensi' => 'ok', 'Database' => 'info', 'Otomasi' => 'warn', 'Tugas' => 'terang', 'Pesan' => 'terang'];
    $icoSrc = ['Keuangan' => 'credit-card', 'Absensi' => 'clipboard', 'Database' => 'database', 'Otomasi' => 'zap', 'Tugas' => 'check-square', 'Pesan' => 'message'];
    $o = '<div class="sp-tl">';
    $lastDay = '';
    foreach ($items as $it) {
        $hari = isset($it['ts']) && $it['ts'] ? date('d-m-Y', (int)$it['ts']) : '';
        if ($hari !== '' && $hari !== $lastDay) {
            if ($lastDay !== '') $o .= '</div>'; /* tutup blok hari sebelumnya */
            $o .= '<div class="sp-tl-day" data-day="' . e($hari) . '"><p class="sp-tl-date">' . e($hari === date('d-m-Y') ? 'Hari ini' : $hari) . '</p>';
            $lastDay = $hari;
        }
        $t = $colSrc[$it['sumber'] ?? ''] ?? 'terang';
        $o .= '<div class="sp-tl-item sp-tl-' . $t . '"><span class="sp-tl-node">' . sp_icon($icoSrc[$it['sumber'] ?? ''] ?? 'activity', 14) . '</span>'
            . '<div class="sp-tl-body"><p class="sp-tl-head"><b>' . e($it['aksi'] ?? '') . '</b><span class="sp-tl-src">' . e($it['sumber'] ?? '') . '</span></p>'
            . '<p class="sp-tl-text">' . e($it['detail'] ?? '') . '</p><time class="sp-tl-time">' . e(substr((string)($it['waktu'] ?? ''), 6) ?: '') . '</time></div></div>';
    }
    if ($lastDay !== '') $o .= '</div>';
    $o .= '</div>';
    return $o;
}

/* ---------- PITA (AdminLTE ribbons) ---------- */
function sp_ui_ribbon($teks = 'BARU', $pos = 'right') {
    return '<span class="sp-ribbon sp-ribbon-' . ($pos === 'left' ? 'left' : 'right') . '">' . e($teks) . '</span>';
}
