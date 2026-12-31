/* ============================================================
   SEMESTA PERDANA — v16.0.0 "IMPERIUM"
   assets/js/sp-ui.js — interaksi KIT UI CMS (vanilla, tanpa dependensi).
   Pola yang diadopsi: pushmenu/treeview/kustomisasi tata letak, alat
   kartu, toast, dialog konfirmasi, pencarian global, kanban drag-drop,
   obrolan, tabel cari/urutkan/ekspor (AdminLTE v4 × Gentelella).

   Aturan: PROGRESIF — semua fitur adalah penyempurnaan; tanpa JS semua
   formulir tetap bekerja (POST + redirect). Tidak ada data pribadi yang
   dikirim; CSRF token diambil dari SP_UI. Menghormat prefers-reduced-motion.
   ============================================================ */
(function () {
  'use strict';
  var d = document, root = d.documentElement, w = window;
  var U = w.SP_UI || {};
  root.classList.add('sp-js');
  var REDUCED = !!(w.matchMedia && w.matchMedia('(prefers-reduced-motion: reduce)').matches);
  var MQ = w.matchMedia ? w.matchMedia('(min-width: 992px)') : { matches: true };
  function $(s, c) { return (c || d).querySelector(s); }
  function $$(s, c) { return Array.prototype.slice.call((c || d).querySelectorAll(s)); }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (m) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]; }); }
  var ICONS = {
    'check-circle': '<polyline points="22 11.08 12 14.01 9 11.01"/><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>',
    'x-circle': '<circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>',
    'alert': '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
    'info': '<circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/>',
    'minus': '<line x1="5" y1="12" x2="19" y2="12"/>', 'maximize': '<path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/>',
    'x': '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>'
  };
  function icon(name, size) {
    return '<svg class="spi" width="' + (size || 16) + '" height="' + (size || 16) + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + (ICONS[name] || '') + '</svg>';
  }
  function post(url, data, cb) {
    var body = new URLSearchParams();
    for (var k in data) if (data[k] !== undefined && data[k] !== null) body.append(k, data[k]);
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'spui' }, body: body.toString() })
      .then(function (r) { return r.json(); }).then(function (j) { cb(j || {}); }).catch(function () { cb({ ok: false, msg: 'Koneksi gagal — muat ulang halaman.' }); });
  }
  function withQ(url, qs) { return url + (url.indexOf('?') === -1 ? '?' : '&') + qs; }

  /* ---------- 1. PREFERENSIA TATA LETAK (localStorage, perangkat ini) ---------- */
  var KEY = 'sp.ui.prefs';
  var DEF = { dark: false, mini: false, collapse: false, fixedHeader: true, fixedSidebar: true, fixedFooter: false, boxed: false, compact: false };
  var CLS = { dark: 'sp-dark', mini: 'sp-mini', collapse: 'sp-collapse', fixedHeader: 'sp-fixed-header', fixedSidebar: 'sp-fixed-sidebar', fixedFooter: 'sp-fixed-footer', boxed: 'sp-boxed', compact: 'sp-compact' };
  function prefs() { try { var p = JSON.parse(localStorage.getItem(KEY) || '{}'); return (p && typeof p === 'object') ? p : {}; } catch (e) { return {}; } }
  function apply() { var p = prefs(); for (var k in CLS) root.classList.toggle(CLS[k], p[k] !== undefined ? !!p[k] : !!DEF[k]); syncCfg(); }
  function setPref(k, v) { var p = prefs(); p[k] = v; try { localStorage.setItem(KEY, JSON.stringify(p)); } catch (e) {} apply(); }
  function resetPrefs() { try { localStorage.removeItem(KEY); } catch (e) {} apply(); }

  /* ---------- 2. TOAST ---------- */
  var toast = (function () {
    function show(teks, kind, judul, ms) {
      var host = $('#spToasts'); if (!host) return;
      kind = kind || 'info'; ms = Math.max(1500, ms || 4200);
      while (host.children.length >= 5) host.removeChild(host.firstChild);
      var el = d.createElement('div');
      el.className = 'sp-toast sp-' + kind + '-t';
      el.setAttribute('role', kind === 'bad' ? 'alert' : 'status');
      el.innerHTML = icon(ICONS[kind] ? kind : 'info', 18) + '<div>' + (judul ? '<b>' + esc(judul) + '</b>' : '') + '<small>' + esc(teks) + '</small></div>'
        + '<button type="button" class="sp-toast-x" aria-label="Tutup">' + icon('x', 14) + '</button>'
        + (REDUCED ? '' : '<i class="sp-toast-bar" style="animation-duration:' + ms + 'ms"></i>');
      function hide() { if (!el.parentNode) return; el.classList.add('sp-out'); setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 220); }
      el.querySelector('.sp-toast-x').addEventListener('click', hide);
      host.appendChild(el);
      setTimeout(hide, ms + 250);
    }
    return { show: show, ok: function (t, j) { show(t, 'ok', j); }, bad: function (t, j) { show(t, 'bad', j, 7000); }, warn: function (t, j) { show(t, 'warn', j, 6500); }, info: function (t, j) { show(t, 'info', j); } };
  })();
  w.spToast = toast.show;
  w.spToastOk = toast.ok; w.spToastBad = toast.bad; w.spToastWarn = toast.warn; w.spToastInfo = toast.info;

  /* ---------- 3. DIALOG KONFIRMASI (pengganti window.confirm) ---------- */
  var dlg = $('#spDialog'), dlgResolve = null;
  function confirmBox(msg, opts) {
    opts = opts || {};
    return new Promise(function (res) {
      if (!dlg || !dlg.showModal) { res(w.confirm(msg)); return; }
      $('#spDlgMsg').textContent = msg;
      $('#spDlgTitle').textContent = opts.title || 'Konfirmasi';
      $('#spDlgYes').textContent = opts.yes || 'Ya, lanjutkan';
      dlg.classList.toggle('danger', !!opts.danger);
      $('#spDlgYes').classList.toggle('btn-danger', !!opts.danger);
      $('#spDlgYes').classList.toggle('btn-gold', !opts.danger);
      dlgResolve = res;
      dlg.showModal();
      $('#spDlgYes').focus();
    });
  }
  if (dlg) {
    $('#spDlgYes').addEventListener('click', function () { var r = dlgResolve; dlgResolve = null; dlg.close(); if (r) r(true); });
    $('#spDlgNo').addEventListener('click', function () { dlg.close(); });
    dlg.addEventListener('close', function () { var r = dlgResolve; dlgResolve = null; if (r) r(false); });
  }
  w.spConfirm = confirmBox;
  /* semua form[data-confirm] → dialog bergaya; tombol boleh menimpa (data-confirm-title/yes) */
  d.addEventListener('submit', function (e) {
    var f = e.target; if (!f || !f.getAttribute || !f.hasAttribute('data-confirm')) return;
    if (f.dataset.spOk === '1') { delete f.dataset.spOk; return; }
    e.preventDefault(); e.stopImmediatePropagation();
    confirmBox(f.getAttribute('data-confirm'), { danger: true, title: f.getAttribute('data-confirm-title') || undefined, yes: f.getAttribute('data-confirm-yes') || undefined })
      .then(function (ok) { if (!ok) return; f.dataset.spOk = '1'; if (f.requestSubmit) f.requestSubmit(); else f.submit(); });
  }, true);
  $$('[data-confirm-btn]').forEach(function (b) {
    b.addEventListener('click', function (e) { e.preventDefault(); confirmBox(b.getAttribute('data-confirm-btn'), { danger: true }).then(function (ok) { if (ok) { var f = b.getAttribute('data-href'); if (f) location.href = f; } }); });
  });

  /* ---------- 4. SIDEBAR: pushmenu, treeview, latar ponsel ---------- */
  var backdrop = $('#spBackdrop');
  function mobileClose() { root.classList.remove('sp-open'); if (backdrop) backdrop.hidden = true; var pb = $('#spPush'); if (pb) pb.setAttribute('aria-expanded', 'false'); }
  $$('[data-tree]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      if (root.classList.contains('sp-mini') && MQ.matches) return; /* mini: hover flyout, klik = navigasi */
      e.preventDefault();
      var tr = a.parentNode, open = tr.classList.toggle('is-open');
      a.setAttribute('aria-expanded', open ? 'true' : 'false');
      var kids = $('.sp-kids', tr); if (kids) kids.hidden = !open;
    });
  });
  var pushBtn = $('#spPush'); if (pushBtn) pushBtn.addEventListener('click', function () {
    if (MQ.matches) { setPref('collapse', !root.classList.contains('sp-collapse')); }
    else {
      var open = !root.classList.contains('sp-open');
      root.classList.toggle('sp-open', open);
      if (backdrop) backdrop.hidden = !open;
      this.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open) $('#spSidebar').setAttribute('tabindex', '-1'), $('#spSidebar').focus();
    }
  });
  if (backdrop) backdrop.addEventListener('click', mobileClose);
  d.addEventListener('keydown', function (e) { if (e.key === 'Escape' && root.classList.contains('sp-open')) { mobileClose(); $('#spPush').focus(); } });
  MQ.addEventListener && MQ.addEventListener('change', function () { if (MQ.matches) mobileClose(); });

  /* ---------- 5. DROPDOWN NAVBAR ---------- */
  function closeDrops(except) { $$('.sp-drop').forEach(function (dr) { if (dr === except) return; var p = $('.sp-drop-panel', dr), b = $('button', dr); if (p) p.hidden = true; if (b) b.setAttribute('aria-expanded', 'false'); }); }
  $$('.sp-drop').forEach(function (dr) {
    var btn = $('button', dr), panel = $('.sp-drop-panel', dr); if (!btn || !panel) return;
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = panel.hidden; closeDrops(dr); panel.hidden = !open; btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    dr.addEventListener('keydown', function (e) { if (e.key === 'Escape') { panel.hidden = true; btn.setAttribute('aria-expanded', 'false'); btn.focus(); } });
  });
  d.addEventListener('click', function (e) { if (!e.target.closest('.sp-drop')) closeDrops(null); });

  /* ---------- 6. LAYAR PENUH & MODE GELAP ---------- */
  var fullBtn = $('#spFull');
  if (fullBtn) fullBtn.addEventListener('click', function () {
    try { if (d.fullscreenElement) d.exitFullscreen(); else root.requestFullscreen(); } catch (e) { toast.warn('Layar penuh tidak didukung peramban ini.'); }
  });
  var darkBtn = $('#spDark'); if (darkBtn) darkBtn.addEventListener('click', function () { setPref('dark', !root.classList.contains('sp-dark')); });

  /* ---------- 7. KUSTOMISASI TAMPILAN ---------- */
  var cfg = $('#spCfg'), cfgBk = $('#spCfgBackdrop');
  function cfgOpen(open) { if (!cfg) return; cfg.classList.toggle('is-open', open); cfg.hidden = !open; if (cfgBk) cfgBk.hidden = !open; if ($('#spCfgBtn')) $('#spCfgBtn').setAttribute('aria-expanded', open ? 'true' : 'false'); cfg.setAttribute('aria-hidden', open ? 'false' : 'true'); }
  if ($('#spCfgBtn')) {
  $('#spCfgBtn').addEventListener('click', function () { cfgOpen(true); $('#spCfgClose').focus(); });
  $('#spCfgClose').addEventListener('click', function () { cfgOpen(false); $('#spCfgBtn').focus(); });
  if (cfgBk) cfgBk.addEventListener('click', function () { cfgOpen(false); });
  d.addEventListener('keydown', function (e) { if (e.key === 'Escape' && cfg && cfg.classList.contains('is-open')) { cfgOpen(false); $('#spCfgBtn').focus(); } });
  $$('#spCfg [data-pref]').forEach(function (inp) {
    if (inp.tagName === 'BUTTON') {
      inp.addEventListener('click', function () { setPref('dark', inp.getAttribute('data-val') === '1'); });
    } else {
      inp.addEventListener('change', function () { setPref(inp.getAttribute('data-pref'), inp.checked); });
    }
  });
  }
  /* syncCfg harus di luar blok (dipanggil apply() di semua halaman CMS) */
  function syncCfg() {
    var p = prefs();
    $$('#spCfg input[data-pref]').forEach(function (inp) { inp.checked = p[inp.getAttribute('data-pref')] !== undefined ? !!p[inp.getAttribute('data-pref')] : !!DEF[inp.getAttribute('data-pref')]; });
    $$('#spCfg button[data-pref]').forEach(function (b) { b.classList.toggle('on', (b.getAttribute('data-val') === '1') === root.classList.contains('sp-dark')); });
  }
  if ($('#spAccCustom')) {
  $$('.sp-swatch[data-accent]').forEach(function (sw) {
    sw.addEventListener('click', function () {
      var hex = sw.getAttribute('data-accent');
      $$('.sp-swatch').forEach(function (s) { s.classList.remove('on'); }); sw.classList.add('on');
      var inp = $('#spAccInput'); if (inp) inp.value = hex;
      $('#spAccCustom').value = hex; setAccUi(hex);
    });
  });
  function setAccUi(hex) { var dot = $('#spAccDot'), code = $('#spAccHex'); if (dot) dot.style.background = hex; if (code) code.textContent = hex; }
  $('#spAccCustom').addEventListener('change', function () { var hex = this.value; $$('.sp-swatch').forEach(function (s) { s.classList.remove('on'); }); $('.sp-swatch-custom').classList.add('on'); $('#spAccInput').value = hex; setAccUi(hex); });
  $('#spAccForm').addEventListener('submit', function () { var btn = $('#spAccSave'); if (btn) { btn.disabled = true; btn.textContent = 'Menerapkan…'; } });
  $('#spPrefExport').addEventListener('click', function () {
    var txt = JSON.stringify(prefs());
    (navigator.clipboard ? navigator.clipboard.writeText(txt) : Promise.reject()).then(function () { toast.ok('Pengaturan tampilan disalin ke papan klip.', 'Tersalin'); }, function () { w.prompt('Salin pengaturan ini:', txt); });
  });
  $('#spPrefImport').addEventListener('click', function () {
    var txt = w.prompt('Tempel pengaturan (JSON) yang disalin sebelumnya:');
    if (!txt) return;
    try { var p = JSON.parse(txt), n = 0; for (var k in CLS) if (typeof p[k] === 'boolean') n++; if (!n) throw 0; localStorage.setItem(KEY, JSON.stringify(p)); apply(); toast.ok('Pengaturan diterapkan.', 'Diimpor'); }
    catch (e) { toast.bad('Format pengaturan tidak dikenal.'); }
  });
  $('#spPrefReset').addEventListener('click', function () { resetPrefs(); toast.info('Tampilan dikembalikan ke bawaan.', 'Atur ulang'); });
  }

  /* ---------- 8. KUNCI OTOMATIS (idle) ---------- */
  (function () {
    var min = parseInt(U.lockMenit, 10) || 0, form = $('#spLockForm'); if (!form || min <= 0) return;
    var t = null, warned = false, last = Date.now();
    function lock() { if (form) { if (form.sumber) form.sumber.value = 'idle'; form.submit(); } }  /* tandai sumber = idle (bukan manual) */
    function arm() { clearTimeout(t); warned = false; t = setTimeout(function () { warned = true; toast.warn('Layar akan dikunci dalam 60 detik karena tidak ada aktivitas.', 'Auto-kunci'); t = setTimeout(lock, 60000); }, min * 60000 - 60000); }
    function act() { if (Date.now() - last < 15000) return; last = Date.now(); if (warned || !t) arm(); }
    ['mousemove', 'keydown', 'pointerdown', 'wheel', 'touchstart'].forEach(function (ev) { d.addEventListener(ev, act, { passive: true }); });
    d.addEventListener('visibilitychange', function () { if (d.visibilityState === 'visible') { last = Date.now(); arm(); } });
    arm();
  })();
  if ($('#spLockBtn')) $('#spLockBtn').addEventListener('click', function () { var f = $('#spLockForm'); if (f) f.submit(); });

  /* ---------- 9. ALAT KARTU: lipat + maksimalkan (keadaan diingati per sesi) ---------- */
  $$('.cms-card').forEach(function (card, i) {
    if (card.getAttribute('data-tools') === 'off' || !$('h3', card) || $('.sp-tools', card)) return;
    card.classList.add('has-tools');
    var key = 'sp.card.' + i + '.' + ($('h3', card).textContent || '').trim().slice(0, 24);
    var tools = d.createElement('div'); tools.className = 'sp-tools';
    var bCol = d.createElement('button'); bCol.type = 'button'; bCol.className = 'sp-tool'; bCol.title = 'Lipat kartu'; bCol.setAttribute('aria-label', 'Lipat kartu'); bCol.innerHTML = icon('minus', 15);
    var bMax = d.createElement('button'); bMax.type = 'button'; bMax.className = 'sp-tool'; bMax.title = 'Maksimalkan kartu'; bMax.setAttribute('aria-label', 'Maksimalkan kartu'); bMax.innerHTML = icon('maximize', 14);
    tools.appendChild(bCol); tools.appendChild(bMax); card.insertBefore(tools, card.firstChild);
    function isCol() { return card.classList.contains('sp-collapsed'); }
    try { if (sessionStorage.getItem(key) === '1') card.classList.add('sp-collapsed'); } catch (e) {}
    bCol.addEventListener('click', function () { var v = !isCol(); card.classList.toggle('sp-collapsed', v); try { sessionStorage.setItem(key, v ? '1' : '0'); } catch (e) {} });
    var bg = null;
    bMax.addEventListener('click', function () {
      var on = !card.classList.contains('sp-max');
      card.classList.toggle('sp-max', on);
      if (on) { bg = d.createElement('div'); bg.className = 'sp-backdrop sp-max-bg'; bg.addEventListener('click', function () { bMax.click(); }); d.body.appendChild(bg); bMax.title = 'Kembalikan ukuran'; card.focus && card.setAttribute('tabindex', '-1'); card.focus(); }
      else { if (bg && bg.parentNode) bg.parentNode.removeChild(bg); bg = null; bMax.title = 'Maksimalkan kartu'; }
    });
    d.addEventListener('keydown', function (e) { if (e.key === 'Escape' && card.classList.contains('sp-max')) bMax.click(); });
  });

  /* ---------- 10. HITUNG-NAIK (.sp-count) ---------- */
  $$('.sp-count[data-count]').forEach(function (el) {
    var target = parseInt(el.getAttribute('data-count'), 10) || 0, pre = el.getAttribute('data-pre') || '', t0 = null;
    function fmt(v) { return pre + Math.round(v).toLocaleString('id-ID'); }
    if (REDUCED || !target) { el.textContent = fmt(target); return; }
    function step(ts) { if (!t0) t0 = ts; var p = Math.min(1, (ts - t0) / 900), e = 1 - Math.pow(1 - p, 3); el.textContent = fmt(target * e); if (p < 1) w.requestAnimationFrame(step); }
    w.requestAnimationFrame(step);
  });

  /* ---------- 11. TABEL: cari, urutkan, ekspor CSV, cetak ---------- */
  $$('table.sp-table').forEach(function (tbl) {
    var rows = function () { return $$('tbody tr', tbl); };
    var heads = $$('thead th, tr:first-child th', tbl);
    if (tbl.getAttribute('data-table') !== 'bare') {
      var wrap = d.createElement('div'); wrap.className = 'sp-table-wrap';
      var tools = d.createElement('div'); tools.className = 'sp-table-tools';
      var inp = d.createElement('input'); inp.type = 'search'; inp.placeholder = 'Cari di tabel…'; inp.setAttribute('aria-label', 'Cari di tabel'); inp.style.maxWidth = '220px';
      var info = d.createElement('span'); info.className = 'sp-table-info';
      var bCsv = d.createElement('button'); bCsv.type = 'button'; bCsv.className = 'sp-tbtn'; bCsv.innerHTML = icon('download', 13) + ' CSV';
      var bPr = d.createElement('button'); bPr.type = 'button'; bPr.className = 'sp-tbtn'; bPr.textContent = 'Cetak';
      tools.appendChild(inp); tools.appendChild(info); tools.appendChild(bCsv); tools.appendChild(bPr);
      tbl.parentNode.insertBefore(wrap, tbl); wrap.appendChild(tools); wrap.appendChild(tbl);
      function filter() {
        var q = inp.value.trim().toLowerCase(), shown = 0, all = rows();
        all.forEach(function (tr) { var hit = !q || tr.textContent.toLowerCase().indexOf(q) !== -1; tr.classList.toggle('sp-hide', !hit); if (hit) shown++; });
        info.textContent = q ? (shown + ' dari ' + all.length + ' baris') : (all.length + ' baris');
      }
      inp.addEventListener('input', filter); filter();
      function cellsOf(tr) { return $$('td,th', tr).map(function (c) { return c.textContent.trim(); }); }
      bCsv.addEventListener('click', function () {
        var lines = [heads.map(function (h) { return h.textContent.trim(); })];
        rows().forEach(function (tr) { if (!tr.classList.contains('sp-hide')) lines.push(cellsOf(tr)); });
        var csv = lines.map(function (l) { return l.map(function (c) { return '"' + c.replace(/"/g, '""').replace(/\s+/g, ' ') + '"'; }).join(';'); }).join('\r\n');
        var a = d.createElement('a'); a.href = URL.createObjectURL(new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8' }));
        a.download = 'tabel-' + new Date().toISOString().slice(0, 10) + '.csv'; d.body.appendChild(a); a.click(); a.remove();
        toast.ok('CSV diunduh.', 'Diekspor');
      });
      bPr.addEventListener('click', function () { w.print(); });
    }
    heads.forEach(function (th, idx) {
      if (th.getAttribute('data-sort') === 'off') return;
      var sortVar = th.getAttribute('data-sort');
      if (sortVar === null && tbl.getAttribute('data-table') !== 'bare') sortVar = '';
      if (sortVar === null) return;
      th.setAttribute('data-sort', sortVar); th.setAttribute('tabindex', '0'); th.setAttribute('role', 'button');
      function run() {
        var asc = !th.classList.contains('sp-asc');
        heads.forEach(function (h) { h.classList.remove('sp-asc', 'sp-desc'); h.removeAttribute('aria-sort'); });
        th.classList.add(asc ? 'sp-asc' : 'sp-desc'); th.setAttribute('aria-sort', asc ? 'ascending' : 'descending');
        var tbody = $('tbody', tbl) || tbl, all = rows();
        var key = function (tr) { var c = $$('td,th', tr)[idx]; if (!c) return ''; if (sortVar) return parseFloat(c.getAttribute('data-' + sortVar)) || 0; var t = c.textContent.trim().replace(/[^\d,\.\-]/g, '').replace(/\./g, '').replace(',', '.'); return isNaN(parseFloat(t)) ? c.textContent.trim().toLowerCase() : parseFloat(t); };
        all.sort(function (a, b) { var x = key(a), y = key(b); if (x < y) return asc ? -1 : 1; if (x > y) return asc ? 1 : -1; return 0; });
        all.forEach(function (tr) { tbody.appendChild(tr); });
      }
      th.addEventListener('click', run);
      th.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); run(); } });
    });
  });

  /* ---------- 12. PENCARIAN GLOBAL (Ctrl+K) ---------- */
  var sdlg = $('#spSearchDlg');
  if (sdlg) {
    var sin = $('#spSearchInput'), slist = $('#spSearchList'), sel = -1, timer = null, seq = 0;
    function openSearch() { if (sdlg.showModal) { sdlg.showModal(); } else { location.href = $('#spSearchAll').href; } sin.value = ''; sin.focus(); hint(); }
    function hint() { slist.innerHTML = '<p class="sp-search-hint">Ketik minimal 2 karakter. Panah ↑↓ untuk memilih, Enter untuk membuka.</p>'; sel = -1; }
    function items() { return $$('.sp-sr', slist); }
    function render(j) {
      var h = j.hasil || {}, groups = [['menu', 'Menu & halaman', 'menu'], ['nomor', 'Nomor', 'hash'], ['karyawan', 'Karyawan', 'users'], ['transaksi', 'Transaksi', 'credit-card'], ['tugas', 'Tugas', 'check-square'], ['artikel', 'Artikel', 'pen']];
      var out = '', n = 0;
      groups.forEach(function (g) {
        var arr = h[g[0]] || []; if (!arr.length) return;
        out += '<p class="sp-sr-group">' + esc(g[1]) + '</p>';
        arr.forEach(function (r) { out += '<a class="sp-sr" href="' + esc(r.url) + '" data-url="' + esc(r.url) + '"><span class="sp-sr-ico">' + icon('info', 14) + '</span><span>' + esc(r.label) + (r.sub ? '<small>' + esc(r.sub) + '</small>' : '') + '</span></a>'; n++; });
      });
      slist.innerHTML = n ? out : '<p class="sp-search-hint">Tidak ada hasil untuk “' + esc(j.q || '') + '”.</p>';
      sel = -1;
    }
    function q() { return sin.value.trim(); }
    function go(a) { if (a) location.href = a.getAttribute('data-url'); }
    if ($('#spSearchBtn')) $('#spSearchBtn').addEventListener('click', openSearch);
    d.addEventListener('keydown', function (e) {
      var tag = (e.target.tagName || '').toLowerCase(), inField = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable;
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); openSearch(); }
      else if (e.key === '/' && !inField && !e.ctrlKey && !e.metaKey && !e.altKey) { e.preventDefault(); openSearch(); }
    });
    sin.addEventListener('input', function () {
      clearTimeout(timer);
      if (q().length < 2) { hint(); return; }
      timer = setTimeout(function () {
        var my = ++seq;
        fetch(withQ(U.ajaxCari, 'ajax=cari&q=' + encodeURIComponent(q())), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) { if (my === seq) render(j); }).catch(function () { slist.innerHTML = '<p class="sp-search-hint">Pencarian gagal — coba lagi.</p>'; });
      }, 180);
    });
    sin.addEventListener('keydown', function (e) {
      var it = items(); if (!it.length) return;
      if (e.key === 'ArrowDown') { e.preventDefault(); sel = (sel + 1) % it.length; }
      else if (e.key === 'ArrowUp') { e.preventDefault(); sel = (sel - 1 + it.length) % it.length; }
      else if (e.key === 'Enter') { e.preventDefault(); go(it[Math.max(0, sel)] || it[0]); return; }
      else return;
      it.forEach(function (a, i) { a.classList.toggle('is-sel', i === sel); });
      if (it[sel] && it[sel].scrollIntoView) it[sel].scrollIntoView({ block: 'nearest' });
    });
    slist.addEventListener('click', function (e) { var a = e.target.closest('.sp-sr'); if (a) { e.preventDefault(); go(a); } });
  }

  /* ---------- 13. KANBAN: seret & lepas (+ tombol papan ketik tanpa JS) ---------- */
  var kb = $('.sp-kb');
  if (kb && kb.getAttribute('data-url')) {
    var dragId = null;
    $$('.sp-kb-card', kb).forEach(function (card) {
      card.setAttribute('draggable', 'true');
      card.addEventListener('dragstart', function (e) { dragId = card.getAttribute('data-id'); card.classList.add('sp-drag'); e.dataTransfer.setData('text/plain', dragId); e.dataTransfer.effectAllowed = 'move'; });
      card.addEventListener('dragend', function () { card.classList.remove('sp-drag'); $$('.sp-kb-col', kb).forEach(function (c) { c.classList.remove('sp-over'); }); });
    });
    $$('.sp-kb-col', kb).forEach(function (col) {
      col.addEventListener('dragover', function (e) { e.preventDefault(); e.dataTransfer.dropEffect = 'move'; col.classList.add('sp-over'); });
      col.addEventListener('dragleave', function () { col.classList.remove('sp-over'); });
      col.addEventListener('drop', function (e) {
        e.preventDefault(); col.classList.remove('sp-over');
        if (!dragId) return;
        /* titik AJAX dibaca server dari QUERY STRING (?ajax=…), bukan badan POST */
        post(withQ(kb.getAttribute('data-url'), 'ajax=tugas_move'), { csrf: U.csrf, cms_action: 'tugas_move', tugas_id: dragId, status: col.getAttribute('data-status') }, function (j) {
          if (j.ok) location.reload(); else toast.bad(j.msg || 'Gagal memindahkan tugas.');
        });
        dragId = null;
      });
    });
  }

  /* ---------- 14. OBROLAN: kirim + jajak pesan baru ---------- */
  (function () {
    var th = $('#spChatThread'); if (!th) return;
    var urlT = th.getAttribute('data-url'), kid = th.getAttribute('data-kid'), since = parseInt(th.getAttribute('data-since'), 10) || 0;
    var body = $('.sp-chat-body', th), form = $('#spChatForm'), inp = $('#spChatInput');
    function scroll() { if (body) body.scrollTop = body.scrollHeight; }
    scroll();
    function bubble(m) {
      var el = d.createElement('div'); el.className = 'sp-msg ' + (m.dari === 'pemilik' ? 'sp-me' : 'sp-them'); el.id = 'msg-' + m.id;
      el.innerHTML = esc(m.isi) + '<time>' + esc(m.waktu) + '</time>';
      body.appendChild(el);
    }
    if (form) form.addEventListener('submit', function (e) {
      e.preventDefault();
      var isi = inp.value.trim(); if (!isi) return;
      var b = $('button[type=submit]', form); if (b) { b.disabled = true; b.textContent = 'Mengirim…'; }
      post(withQ(urlT, 'ajax=pesan'), { csrf: U.csrf, cms_action: 'pesan_kirim', kid: kid, isi: isi, after: since }, function (j) {
        if (b) { b.disabled = false; b.innerHTML = icon('send', 14) + ' Kirim'; }
        if (!j.ok) { toast.bad(j.msg || 'Gagal mengirim.'); return; }
        inp.value = '';
        /* server membalas baris BARU setelah 'after' (larik) */
        var rows = Array.isArray(j.pesan) ? j.pesan : (j.pesan ? [j.pesan] : []);
        rows.forEach(function (m) { bubble(m); since = Math.max(since, parseInt(m.id, 10) || 0); });
        if (rows.length) scroll(); else toast.ok('Pesan terkirim.');
      });
    });
    var timer2 = null;
    function poll() {
      if (d.visibilityState === 'hidden' || d.hidden) return;
      fetch(withQ(urlT, 'ajax=pesan&kid=' + encodeURIComponent(kid) + '&since=' + since), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
        if (!j.ok || !j.pesan) return;
        var atBottom = body && (body.scrollHeight - body.scrollTop - body.clientHeight < 60);
        j.pesan.forEach(function (m) { bubble(m); since = Math.max(since, parseInt(m.id, 10) || 0); });
        if (j.pesan.length && atBottom) scroll();
      }).catch(function () {});
    }
    function arm() { clearTimeout(timer2); timer2 = setTimeout(function () { poll(); arm(); }, 8000); }
    if (w.fetch) arm();
  })();

  /* ---------- 15. MASKER INPUT ---------- */
  function rupiah(v) { v = String(v).replace(/\D/g, ''); return v ? v.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : ''; }
  $$('input[data-mask="rupiah"]').forEach(function (inp) {
    if (/^\d+$/.test(inp.value)) inp.value = rupiah(inp.value);
    inp.addEventListener('input', function () { var pos = inp.selectionEnd, before = inp.value.length; inp.value = rupiah(inp.value); try { inp.setSelectionRange(Math.max(0, pos + inp.value.length - before), Math.max(0, pos + inp.value.length - before)); } catch (e) {} });
  });
  $$('input[data-mask="wa"]').forEach(function (inp) { inp.addEventListener('input', function () { inp.value = inp.value.replace(/\D/g, '').slice(0, 16); }); });
  d.addEventListener('submit', function (e) {
    var f = e.target; if (!f || !f.querySelectorAll) return;
    $$('input[data-mask="rupiah"]', f).forEach(function (inp) { inp.value = inp.value.replace(/\D/g, ''); });
  }, true);

  /* ---------- 16. VALIDASI FORM (tandai percobaan agar :invalid tampil) + tombol sibik ---------- */
  d.addEventListener('submit', function (e) {
    var f = e.target; if (!f || !f.classList || !f.matches('form')) return;
    f.classList.add('sp-tried');
    if (f.checkValidity && !f.checkValidity()) { var bad = $(':invalid', f); if (bad) bad.focus(); return; }
    var b = $('button[type=submit]:not([disabled])', f);
    if (b && !f.hasAttribute('data-confirm') && f.getAttribute('data-ajax') !== '1') { b.dataset.old = b.textContent; b.classList.add('busy'); b.setAttribute('aria-busy', 'true'); setTimeout(function () { b.classList.remove('busy'); b.textContent = b.dataset.old; b.removeAttribute('aria-busy'); }, 8000); }
  });

  /* ---------- 17. RENTANG TANGGAL CEPAT ---------- */
  $$('button[data-range]').forEach(function (b) {
    b.addEventListener('click', function (e) {
      e.preventDefault();
      var f = b.form, d1 = f && f.querySelector('[name=d1]'), d2 = f && f.querySelector('[name=d2]'); if (!f || !d1 || !d2) return;
      var now = new Date(), y = now.getFullYear(), m = now.getMonth(), a = now.getDate();
      var pad = function (n) { return String(n).padStart(2, '0'); }, iso = function (dt) { return dt.getFullYear() + '-' + pad(dt.getMonth() + 1) + '-' + pad(dt.getDate()); };
      var k = b.getAttribute('data-range'), s, e2;
      if (k === 'hari') { s = e2 = iso(now); }
      else if (k === '7') { s = new Date(y, m, a - 6); e2 = now; }
      else if (k === 'bulan') { s = new Date(y, m, 1); e2 = now; }
      else if (k === 'bulanlalu') { s = new Date(y, m - 1, 1); e2 = new Date(y, m, 0); }
      else if (k === 'tahun') { s = new Date(y, 0, 1); e2 = now; }
      else return;
      d1.value = iso(s); d2.value = iso(e2); f.requestSubmit ? f.requestSubmit() : f.submit();
    });
  });

  /* ---------- 18. WIZARD RESTOCK 3 LANGKAH + ZONA UNGGAH ---------- */
  (function () {
    var wz = $('#stokWizard'); if (!wz) return;
    var panels = $$('.sp-wz-panel', wz), steps = $$('.sp-steps li', wz), ta = $('[name=stok_lines]', wz);
    var ok = 0, dup = 0, bad = 0, listOk = [];
    function go(n) { panels.forEach(function (p, i) { p.hidden = (i + 1) !== n; }); steps.forEach(function (s, i) { s.classList.toggle('on', (i + 1) === n); s.classList.toggle('done', (i + 1) < n); }); var f = $('.sp-wz-panel:not([hidden]) input:not([type=hidden]),.sp-wz-panel:not([hidden]) textarea', wz); if (f && n === 1) f.focus(); $$('.sp-wz-next', wz).forEach(function (b) { b.hidden = (n === 3); }); $$('.sp-wz-prev', wz).forEach(function (b) { b.hidden = (n === 1); }); }
    function parse() {
      var seen = {}; ok = 0; dup = 0; bad = 0; listOk = [];
      String(ta.value || '').split(/\r?\n/).forEach(function (ln) {
        ln = ln.trim(); if (ln === '') return;
        var m = ln.match(/^(\d{9,13})(?:\s*[,;]\s*(\d+))?$/);
        if (!m) { bad++; return; }
        if (seen[m[1]]) { dup++; return; }
        seen[m[1]] = 1; ok++; if (listOk.length < 60) listOk.push(m[1] + (m[2] ? ' · Rp ' + Number(m[2]).toLocaleString('id-ID') : ''));
      });
    }
    function preview() {
      parse();
      $('#wzCount').innerHTML = '<b>' + ok + '</b> nomor valid' + (dup ? ' · <b>' + dup + '</b> duplikat diabaikan' : '') + (bad ? ' · <b style="color:var(--sp-bad)">' + bad + '</b> baris salah format (AKAN DILEWATI)' : '');
      $('#wzList').textContent = listOk.join('\n') + (ok > 60 ? '\n… +' + (ok - 60) + ' lagi' : '');
      $('#wzSum').innerHTML = '<b>' + ok + '</b> nomor · ' + ($('[name=stok_mode]:checked', wz).parentNode.textContent.trim().replace(/\s+/g, ' ')) + ($('[name=stok_harga_def]', wz).value > 0 ? ' · harga default Rp ' + Number($('[name=stok_harga_def]', wz).value).toLocaleString('id-ID') : '');
      var n = $$('[data-next]', wz)[0]; if (n) n.disabled = ok === 0;
    }
    go(1); steps.forEach(function (s) { s.classList.remove('on'); }); steps[0].classList.add('on');
    $$('[data-next]', wz).forEach(function (b) { b.addEventListener('click', function () { var cur = panels.filter(function (p) { return !p.hidden; })[0]; var n = parseInt(cur.getAttribute('data-step'), 10) + 1; if (n === 2) preview(); if (n === 3) preview(); go(Math.min(3, n)); }); });
    $$('[data-prev]', wz).forEach(function (b) { b.addEventListener('click', function () { var cur = panels.filter(function (p) { return !p.hidden; })[0]; go(Math.max(1, parseInt(cur.getAttribute('data-step'), 10) - 1)); }); });
    wz.addEventListener('submit', function (e) {
      if (panels[2] && !panels[2].hidden) return; /* sudah di langkah jalankan */
      e.preventDefault(); preview(); go(3); toast.info('Periksa ringkasan lalu tekan "Jalankan Aksi".', 'Langkah terakhir');
    });
    var zone = $('#stokDrop'), file = $('#stokFile');
    if (zone && file) {
      ['dragenter', 'dragover'].forEach(function (ev) { zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.add('sp-over'); }); });
      ['dragleave', 'drop'].forEach(function (ev) { zone.addEventListener(ev, function (e) { e.preventDefault(); zone.classList.remove('sp-over'); }); });
      zone.addEventListener('drop', function (e) { var f = e.dataTransfer.files && e.dataTransfer.files[0]; if (f) read(f); });
      file.addEventListener('change', function () { if (file.files[0]) read(file.files[0]); });
      function read(f) {
        if (f.size > 2 * 1024 * 1024) { toast.bad('Berkas terlalu besar (maks 2 MB).'); return; }
        var r = new FileReader();
        r.onload = function () { ta.value = String(r.result || '').replace(/^\ufeff/, ''); ta.dispatchEvent(new Event('input', { bubbles: true })); toast.ok((f.name) + ' dimuat — periksa daftar lalu lanjut.', 'Berkas terbaca'); };
        r.readAsText(f);
      }
    }
  })();

  /* ---------- 19. EDITOR ARTIKEL: penghitung + slug otomatis ---------- */
  (function () {
    var ta = $('#artParagraf'); if (!ta) return;
    var jd = $('#artJudul'), slug = $('#artSlug'), cw = $('#artWords'), cc = $('#artChars'), ct = $('#artTime');
    function upd() {
      var t = ta.value.trim(), words = t ? t.split(/\s+/).length : 0;
      if (cw) cw.textContent = words.toLocaleString('id-ID'); if (cc) cc.textContent = t.length.toLocaleString('id-ID');
      if (ct) ct.textContent = Math.max(1, Math.ceil(words / 200)) + ' mnt';
    }
    jd && slug && jd.addEventListener('input', function () { if (slug.dataset.manual === '1') return; slug.value = jd.value.toLowerCase().normalize('NFKD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 80); });
    slug && slug.addEventListener('input', function () { slug.dataset.manual = slug.value !== '' ? '1' : '0'; });
    ta.addEventListener('input', upd); upd();
  })();

  /* ---------- 20. KUNCI LAYAR: fokus + tampilkan/hilangkan sandi ---------- */
  var lu = $('#pass_unlock'); if (lu) lu.focus();
  $$('.sp-eye').forEach(function (b) { b.addEventListener('click', function () { var i = $('#' + b.getAttribute('data-for')); if (i) { i.type = i.type === 'password' ? 'text' : 'password'; b.setAttribute('aria-pressed', i.type === 'text' ? 'true' : 'false'); } }); });
  $$('.sp-copy').forEach(function (b) { b.addEventListener('click', function () { var t = b.getAttribute('data-copy') || ''; (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(function () { toast.ok('Disalin ke papan klip.', 'Tersalin'); }, function () { toast.warn('Salin manual: ' + t); }); }); });

  apply();
})();
