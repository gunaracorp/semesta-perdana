/* SEMESTA PERDANA — interaksi ringan (vanilla JS, tanpa dependensi) */
(function () {
  'use strict';
  var d = document;
  var REDUCED = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* header & back-to-top */
  var header = d.getElementById('siteHeader');
  var backTop = d.getElementById('backTop');
  window.addEventListener('scroll', function () {
    if (header) header.classList.toggle('scrolled', window.scrollY > 8);
    if (backTop) backTop.classList.toggle('show', window.scrollY > 600);
  }, { passive: true });
  if (backTop) backTop.addEventListener('click', function () {
    window.scrollTo({ top: 0, behavior: REDUCED ? 'auto' : 'smooth' });
  });

  /* menu mobile */
  var burger = d.getElementById('burger');
  var nav = d.getElementById('mainNav');
  if (burger && nav) {
    burger.addEventListener('click', function () {
      var open = nav.classList.toggle('open');
      burger.classList.toggle('open', open);
      burger.setAttribute('aria-expanded', open);
    });
    nav.addEventListener('click', function (e) {
      if (e.target.closest('a')) {
        nav.classList.remove('open');
        burger.classList.remove('open');
        burger.setAttribute('aria-expanded', 'false');
      }
    });
  }

  /* v15.1.0 FIX BUG "KATEGORI TIDAK BISA DIKLIK": di layar sentuh lebih lebar
     dari 900px (tablet & ponsel landscape) submenu kategori header hanya
     terbuka lewat :hover yang tidak ada di sentuhan — tautan /kategori/* jadi
     tidak terjangkau sama sekali. Sekarang ketukan pertama pada "Nomor ▾" /
     "Bantuan ▾" MEMBUKA submenu (tanpa navigasi), ketukan kedua mengikuti
     tautan; ketukan di luar menutupnya. Desktop mouse tidak berubah. */
  var touchMenu = window.matchMedia('(hover: none) and (pointer: coarse)');
  d.querySelectorAll('.nav .has-sub > a').forEach(function (a) {
    a.addEventListener('click', function (e) {
      if (!touchMenu.matches || window.innerWidth <= 900) return; /* drawer ≤900px submenu-nya selalu tampak */
      var li = a.parentElement;
      if (!li.classList.contains('open')) {
        e.preventDefault();
        d.querySelectorAll('.nav .has-sub.open').forEach(function (o) {
          if (o !== li) {
            o.classList.remove('open');
            var oa = o.querySelector(':scope > a');
            if (oa) oa.setAttribute('aria-expanded', 'false');
          }
        });
        li.classList.add('open');
        a.setAttribute('aria-expanded', 'true');
      }
    });
  });
  d.addEventListener('click', function (e) {
    if (!e.target.closest('.nav .has-sub')) {
      d.querySelectorAll('.nav .has-sub.open').forEach(function (o) {
        o.classList.remove('open');
        var oa = o.querySelector(':scope > a');
        if (oa) oa.setAttribute('aria-expanded', 'false');
      });
    }
  });

  /* pemilih bahasa */
  var langBtn = d.getElementById('langBtn');
  var langMenu = d.getElementById('langMenu');
  if (langBtn && langMenu) {
    langBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = langMenu.classList.toggle('open');
      langBtn.setAttribute('aria-expanded', open);
    });
    d.addEventListener('click', function (e) {
      if (!e.target.closest('.lang')) {
        langMenu.classList.remove('open');
        langBtn.setAttribute('aria-expanded', 'false');
      }
    });
    d.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') { langMenu.classList.remove('open'); langBtn.setAttribute('aria-expanded', 'false'); }
    });
  }

  /* akordeon FAQ — v9.1.1: b.closest('.acc-item') bukan b.parentElement!
     Markup FAQ membungkus <button class="acc-btn"> di dalam <h3 class="acc-h">,
     sehingga b.parentElement = H3 (bukan .acc-item) → class 'open' terpasang
     di elemen yang salah dan .acc-body tak pernah membuka (FAQ "tidak bisa
     diklik"). closest() aman untuk markup lama & baru. */
  d.querySelectorAll('.acc').forEach(function (acc) {
    acc.addEventListener('click', function (e) {
      var b = e.target.closest('.acc-btn');
      if (!b) return;
      var it = b.closest('.acc-item') || b.parentElement;
      var open = it.classList.toggle('open');
      b.setAttribute('aria-expanded', open);
      var body = it.querySelector('.acc-body');
      if (body) body.style.maxHeight = open ? body.scrollHeight + 'px' : '0';
    });
  });

  /* salin nomor */
  function copyText(txt) {
    var done = function () {
      var toast = d.getElementById('toast');
      if (toast) {
        toast.textContent = d.body.getAttribute('data-toast-copied') || txt;
        toast.classList.add('show');
        clearTimeout(toast._t);
        toast._t = setTimeout(function () { toast.classList.remove('show'); }, 2200);
      }
    };
    var fb = function () {
      var ta = d.createElement('textarea');
      ta.value = txt;
      ta.style.cssText = 'position:fixed;opacity:0';
      d.body.appendChild(ta); ta.select();
      try { d.execCommand('copy'); done(); } catch (e) {}
      ta.remove();
    };
    if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(txt).then(done).catch(fb);
    else fb();
  }
  var toastMsg = d.getElementById('toast');
  d.addEventListener('click', function (e) {
    var cp = e.target.closest('[data-copy]');
    if (!cp) return;
    copyText(cp.getAttribute('data-copy'));
    /* v4.0.0: kilat emas sekali pada kartu yang tersalin */
    var card = cp.closest('.num-card') || cp.closest('.info-card');
    if (card && !REDUCED) {
      card.classList.remove('flash');
      void card.offsetWidth; /* restart animasi */
      card.classList.add('flash');
      setTimeout(function () { card.classList.remove('flash'); }, 750);
    }
  });

  /* v11.0.0 reveal on scroll — PROGRESSIVE ENHANCEMENT: konten default
     terlihat tanpa JS. Penyembunyian (.rv) dipasang DI SINI tepat sebelum
     IO observe; bila JS macet/terlempar, catch mengembalikan tampilan.
     Fix untuk bug "katalog/kategori kosong" pada v10. */
  var reveals = d.querySelectorAll('.reveal');
  if (reveals.length && 'IntersectionObserver' in window && !REDUCED) {
    try {
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
        });
      }, { threshold: 0.12 });
      reveals.forEach(function (el) { el.classList.add('rv'); io.observe(el); });
      /* v4.0.0: stagger otomatis — anak grid tanpa data-d diberi --i berurutan */
      d.querySelectorAll('.grid, .cat-grid, .adv-grid, .mini-grid, .hero-stats').forEach(function (grid) {
        var i = 0;
        grid.querySelectorAll(':scope > .reveal').forEach(function (el) {
          if (!el.hasAttribute('data-d')) el.style.setProperty('--i', Math.min(i++, 9));
        });
      });
    } catch (e) {
      reveals.forEach(function (el) { el.classList.remove('rv'); el.classList.add('in'); });
    }
  } else {
    reveals.forEach(function (el) { el.classList.add('in'); });
  }

  /* starfield (hanya di halaman dengan #stars) */
  var cv = d.getElementById('stars');
  if (cv && cv.getContext) {
    var ctx = cv.getContext('2d');
    var dpr = Math.min(window.devicePixelRatio || 1, 2);
    var w = 0, h = 0, stars = [], met = null, raf = null, ts = 0;
    function resize() {
      var r = cv.parentElement.getBoundingClientRect();
      w = r.width; h = r.height;
      cv.width = w * dpr; cv.height = h * dpr;
      ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      var n = Math.min(150, Math.round(w * h / 9000));
      stars = [];
      for (var i = 0; i < n; i++) {
        stars.push({ x: Math.random() * w, y: Math.random() * h, r: Math.random() * 1.3 + 0.3,
          p: Math.random() * Math.PI * 2, s: 0.4 + Math.random() * 1.2, g: Math.random() < 0.18, v: Math.random() < 0.14 });
      }
    }
    function draw() {
      ctx.clearRect(0, 0, w, h);
      for (var i = 0; i < stars.length; i++) {
        var st = stars[i];
        var a = 0.25 + 0.55 * Math.abs(Math.sin(ts * 0.012 * st.s + st.p));
        ctx.beginPath();
        ctx.arc(st.x, st.y, st.r, 0, 7);
        ctx.fillStyle = st.g ? 'rgba(124,58,237,' + a + ')' : (st.v ? 'rgba(192,38,211,' + (a * 0.85) + ')' : 'rgba(109,40,217,' + (a * 0.9) + ')');
        ctx.fill();
      }
      if (met) {
        met.x += met.vx; met.y += met.vy; met.life--;
        ctx.beginPath();
        ctx.moveTo(met.x, met.y);
        ctx.lineTo(met.x - met.vx * 6, met.y - met.vy * 6);
        ctx.strokeStyle = 'rgba(124,58,237,.5)';
        ctx.lineWidth = 1.2;
        ctx.stroke();
        if (met.life <= 0 || met.x > w + 40) met = null;
      } else if (Math.random() < 0.004) {
        met = { x: Math.random() * w * 0.7, y: Math.random() * h * 0.4, vx: 3 + Math.random() * 3, vy: 1.4 + Math.random(), life: 60 };
      }
    }
    function loop() { ts++; draw(); raf = requestAnimationFrame(loop); }
    resize();
    window.addEventListener('resize', resize);
    if (REDUCED) { ts = 1; draw(); } else {
      loop();
      d.addEventListener('visibilitychange', function () {
        if (d.hidden) { cancelAnimationFrame(raf); raf = null; }
        else if (!raf) loop();
      });
    }
  }
})();

/* ===== v4.39.0 (Hari 39): penangkal spam form — honeypot + perangkap waktu ===== */
(function () {
  var forms = document.querySelectorAll('form.contact-form');
  forms.forEach(function (f) { f.setAttribute('data-ts', String(Date.now())); });
  window.sp_form_ok = function (form) {
    if (!form) return false;
    var hp = form.querySelector('input[name=hp]');
    if (hp && hp.value && hp.value.trim() !== '') return false;  /* honeypot terisi = bot */
    var ts = parseInt(form.getAttribute('data-ts') || '0', 10);
    if (ts && Date.now() - ts < 3000) return false;              /* <3 detik = bot */
    return true;
  };
})();

/* form kontak → WhatsApp (tanpa penyimpanan data) */
function sp_wa_submit(ev) {
  ev.preventDefault();
  var form = document.getElementById('waForm');
  if (!window.sp_form_ok || !window.sp_form_ok(form)) return false; /* v4.39.0 */
  var name = (document.getElementById('cfName') || {}).value || '';
  var msg = (document.getElementById('cfMsg') || {}).value || '';
  var body = name ? name + ' — ' + msg : msg;
  var wa = document.body.getAttribute('data-wa-admin') || '';
  if (!wa) return false;
  window.open('https://wa.me/' + wa + '?text=' + encodeURIComponent(body || 'Halo SEMESTA PERDANA'), '_blank', 'noopener');
  return false;
}

/* ===== v4.38.0 (Hari 38): form konsultasi budget → pesan terstruktur ke WA ===== */
function sp_consult_submit(ev) {
  ev.preventDefault();
  var form = document.getElementById('cstForm');
  if (!window.sp_form_ok || !window.sp_form_ok(form)) return false; /* v4.39.0 */
  var g = function (id) { var el = document.getElementById(id); return el ? el.value.trim() : ''; };
  var lbl = function (id) {
    var l = document.querySelector('label[for=' + id + ']');
    return l ? l.textContent.trim() : id;
  };
  var nama = g('csName'), waNo = g('csWa'), budget = g('csBudget'), wish = g('csWish');
  if (!nama || !waNo) return false;
  var lines = ['[Konsultasi Budget]', lbl('csName') + ': ' + nama, lbl('csWa') + ': ' + waNo];
  if (budget) lines.push(lbl('csBudget') + ': ' + budget);
  if (wish) lines.push(lbl('csWish') + ': ' + wish);
  var waAdmin = document.body.getAttribute('data-wa-admin') || '';
  if (!waAdmin) return false;
  window.open('https://wa.me/' + waAdmin + '?text=' + encodeURIComponent(lines.join('\n')), '_blank', 'noopener');
  return false;
}

/* ===== v4.21.0 (Hari 21): perbandingan nomor — localStorage, maks 3 ===== */
(function () {
  var L = window.SP_L10N || {};
  var KEY = 'sp_cmp';
  function get() { try { return JSON.parse(localStorage.getItem(KEY) || '[]') || []; } catch (e) { return []; } }
  function set(v) { try { localStorage.setItem(KEY, JSON.stringify(v.slice(0, 3))); } catch (e) {} }
  function mark() {
    var ids = get().map(function (i) { return String(i.id); });
    document.querySelectorAll('.cmp-btn').forEach(function (b) {
      b.classList.toggle('on', ids.indexOf(b.getAttribute('data-cmp')) !== -1);
    });
  }
  function render() {
    var old = document.getElementById('spCmpBar');
    if (old) old.remove();
    var list = get();
    if (list.length === 0) return;
    var bar = document.createElement('div');
    bar.id = 'spCmpBar'; bar.className = 'sp-bar';
    var txt = document.createElement('span'); txt.className = 'sp-bar-txt';
    txt.textContent = (L.cmp_bar || 'Compare') + ': ' + list.map(function (i) { return i.n; }).join(' · ');
    var go = document.createElement('a'); go.className = 'btn btn-gold'; go.href = (L.base || '') + '/bandingkan?ids=' + list.map(function (i) { return i.id; }).join('-');
    go.textContent = L.cmp_go || 'Compare now';
    var clr = document.createElement('button'); clr.type = 'button'; clr.className = 'sp-bar-clear';
    clr.textContent = L.cmp_clear || 'Clear';
    clr.addEventListener('click', function () { set([]); render(); mark(); });
    bar.append(txt, go, clr);
    document.body.appendChild(bar);
  }
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest('.cmp-btn');
    if (!b) return;
    var list = get().filter(function (i) { return String(i.id) !== b.getAttribute('data-cmp'); });
    if (list.length >= 3) list = list.slice(1); /* penuh: buang tertua, masukkan yang baru */
    list.push({ id: b.getAttribute('data-cmp'), n: b.getAttribute('data-n'), p: b.getAttribute('data-p') });
    set(list); render(); mark();
  });
  document.addEventListener('sp:cards', mark);
  mark(); render();
})();

/* ===== v4.22.0 (Hari 22): riwayat pencarian lokal — localStorage, 10 terakhir, tanpa server ===== */
(function () {
  var L = window.SP_L10N || {};
  var KEY = 'sp_qhx';
  var form = document.querySelector('.page-catalog form.filters');
  if (!form) return;
  var action = form.getAttribute('action') || '/katalog';
  function get() { try { return JSON.parse(localStorage.getItem(KEY) || '[]') || []; } catch (e) { return []; } }
  function set(v) { try { localStorage.setItem(KEY, JSON.stringify(v.slice(0, 10))); } catch (e) {} }
  function render() {
    var host = document.getElementById('spQhx');
    if (host) host.remove();
    var list = get().filter(Boolean);
    if (list.length === 0) return;
    host = document.createElement('div');
    host.id = 'spQhx'; host.className = 'q-hx';
    var t = document.createElement('span'); t.className = 'own-label';
    t.textContent = L.hx_title || 'Recent';
    host.appendChild(t);
    list.forEach(function (q) {
      var a = document.createElement('a');
      a.className = 'h-chip';
      a.href = action + '?q=' + encodeURIComponent(q);
      a.textContent = q;
      host.appendChild(a);
    });
    var clr = document.createElement('button');
    clr.type = 'button'; clr.className = 'sp-bar-clear';
    clr.textContent = L.hx_clear || 'Clear';
    clr.addEventListener('click', function () { set([]); render(); });
    host.appendChild(clr);
    form.parentNode.insertBefore(host, form.nextSibling);
  }
  form.addEventListener('submit', function () {
    var q = (form.querySelector('input[name=q]') || {}).value || '';
    q = q.trim();
    if (!q) return;
    var list = get().filter(function (x) { return x !== q; });
    list.unshift(q);
    set(list);
  });
  render();
})();

/* ===== v15.1.0: FILTER LANGSUNG JALAN — pilih kategori/operator/status/harga/
   urutan/kode toko di katalog langsung memfilter tanpa harus mencari tombol
   "Cari" (keluhan: klik kategori di katalog terasa tidak berfungsi). Checkbox
   operator multi-pilih ikut; kotak harga min–max tetap menunggu Enter/Cari.
   requestSubmit() dipakai agar handler submit (riwayat pencarian) tetap jalan. */
(function () {
  var form = document.querySelector('.page-catalog form.filters');
  if (!form) return;
  var go = function () {
    if (form.requestSubmit) form.requestSubmit();
    else form.submit();
  };
  form.querySelectorAll('.select-row select').forEach(function (s) {
    s.addEventListener('change', go);
  });
  form.querySelectorAll('.ops-checks input[type=checkbox]').forEach(function (c) {
    c.addEventListener('change', go);
  });
})();

/* ===== v15.2.0 "FILTER TERSIMPAN" — simpan kombinasi filter favorit di
   localStorage (maks 10), tampil sebagai chips di atas form katalog; klik
   chip = terapkan, × = hapus. Plus tombol 🔗 Salin tautan filter.
   Progressive enhancement: tanpa JS, katalog tetap utuh. ===== */
(function () {
  var L = window.SP_L10N || {};
  var KEY = 'sp_flt';
  var form = document.querySelector('.page-catalog form.filters');
  if (!form) return;
  var action = form.getAttribute('action') || '/katalog';

  function get() { try { return JSON.parse(localStorage.getItem(KEY) || '[]') || []; } catch (e) { return []; } }
  function set(v) { try { localStorage.setItem(KEY, JSON.stringify(v.slice(0, 10))); } catch (e) {} }
  function qsNow() { return new URLSearchParams(new FormData(form)).toString(); }

  function render() {
    var host = document.getElementById('spFSaved');
    if (host) host.remove();
    var list = get();
    if (!list.length) return;
    host = document.createElement('div');
    host.id = 'spFSaved';
    host.className = 'cat-quick';
    var lbl = document.createElement('span');
    lbl.className = 'own-label';
    lbl.textContent = L.filters_saved || 'Saved filters';
    host.appendChild(lbl);
    list.forEach(function (it, i) {
      var a = document.createElement('a');
      a.className = 'h-chip';
      a.href = action + '?' + it.q;
      a.title = it.q;
      var s1 = document.createElement('span');
      s1.textContent = it.n;
      var s2 = document.createElement('span');
      s2.className = 'sp-chip-x';
      s2.textContent = '\u00d7';
      s2.title = L.filters_saved || '';
      a.appendChild(s1);
      a.appendChild(s2);
      a.addEventListener('click', function (ev) {
        if (ev.target === s2) {
          ev.preventDefault();
          ev.stopPropagation();
          var cur = get();
          cur.splice(i, 1);
          set(cur);
          render();
        }
      });
      host.appendChild(a);
    });
    form.parentNode.insertBefore(host, form);
  }

  /* tombol aksi di baris filter-submit */
  var bar = form.querySelector('.filter-submit');
  if (bar) {
    var btnSave = document.createElement('button');
    btnSave.type = 'button';
    btnSave.className = 'btn btn-ghost';
    btnSave.textContent = L.filters_save || '\ud83d\udcbe Save';
    btnSave.addEventListener('click', function () {
      var q = qsNow();
      if (!q) return;
      var list = get();
      var def = (L.filters_saved || 'Filter') + ' ' + (list.length + 1);
      var name = '';
      try { name = window.prompt(L.filters_ask_name || def, def) || ''; } catch (e) { name = def; }
      if (!name) return;
      list = list.filter(function (it) { return it.q !== q; });
      list.unshift({ n: String(name).slice(0, 40), q: q });
      set(list);
      render();
    });
    var btnShare = document.createElement('button');
    btnShare.type = 'button';
    btnShare.className = 'btn btn-ghost';
    btnShare.textContent = L.filters_share || '\ud83d\udd17 Copy link';
    btnShare.addEventListener('click', function () {
      var q = qsNow();
      var url = location.origin + action + (q ? '?' + q : '');
      var done = function () {
        btnShare.textContent = L.filters_copied || 'Copied \u2713';
        setTimeout(function () { btnShare.textContent = L.filters_share || '\ud83d\udd17 Copy link'; }, 2200);
      };
      if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(url).then(done, function () {});
      else { try { window.prompt('', url); done(); } catch (e) {} }
    });
    bar.insertBefore(btnSave, bar.firstChild);
    bar.insertBefore(btnShare, btnSave.nextSibling);
  }

  render();
})();

/* ===== v4.23.0 (Hari 23): wishlist favorit — localStorage + kirim daftar via WhatsApp ===== */
(function () {
  var L = window.SP_L10N || {};
  var KEY = 'sp_fav';
  function get() { try { return JSON.parse(localStorage.getItem(KEY) || '[]') || []; } catch (e) { return []; } }
  function set(v) { try { localStorage.setItem(KEY, JSON.stringify(v.slice(0, 50))); } catch (e) {} }
  function mark() {
    var ids = get().map(function (i) { return String(i.id); });
    document.querySelectorAll('.fav-btn').forEach(function (b) {
      var on = ids.indexOf(b.getAttribute('data-fav')) !== -1;
      b.classList.toggle('on', on);
      b.textContent = on ? '★' : '♡';
      b.title = on ? (L.fav_on || '') : (L.fav_add || '');
      b.setAttribute('aria-label', b.title);
    });
  }
  function render() {
    var old = document.getElementById('spFavBar');
    if (old) old.remove();
    var list = get();
    if (list.length === 0) return;
    var bar = document.createElement('div');
    bar.id = 'spFavBar'; bar.className = 'sp-bar';
    var txt = document.createElement('span'); txt.className = 'sp-bar-txt';
    txt.textContent = (L.fav_title || 'Favorites') + ': ' + list.map(function (i) { return i.n; }).join(' · ');
    var wa = document.createElement('a');
    wa.className = 'btn btn-gold'; wa.target = '_blank'; wa.rel = 'noopener';
    var lines = list.map(function (i, k) { return (k + 1) + '. ' + i.n + ' — ' + i.p + ' — ' + (L.base || '') + i.path; });
    var msg = (L.fav_wamsg || '').replace('{list}', lines.join('\n'));
    var waAdmin = document.body.getAttribute('data-wa-admin') || '';
    wa.href = 'https://wa.me/' + waAdmin + '?text=' + encodeURIComponent(msg);
    wa.textContent = L.fav_wa || 'Send via WhatsApp';
    var clr = document.createElement('button');
    clr.type = 'button'; clr.className = 'sp-bar-clear';
    clr.textContent = L.fav_clear || 'Clear';
    clr.addEventListener('click', function () { set([]); render(); mark(); });
    bar.append(txt, wa, clr);
    document.body.appendChild(bar);
  }
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest('.fav-btn');
    if (!b) return;
    var before = get();
    var list = before.filter(function (i) { return String(i.id) !== b.getAttribute('data-fav'); });
    if (list.length === before.length) { /* belum ada → tandai */
      list.push({ id: b.getAttribute('data-fav'), n: b.getAttribute('data-n'), p: b.getAttribute('data-p'), path: b.getAttribute('data-path') });
    }
    set(list); render(); mark();
  });
  document.addEventListener('sp:cards', mark);
  mark(); render();
})();

/* ===== v4.27.0 (Hari 27): hybrid scroll — infinite scroll untuk manusia,
   paginasi server-side tetap utuh untuk robot SEO (link & rel=next tak hilang) ===== */
(function () {
  var grid = document.querySelector('.page-catalog .grid');
  var pagin = document.querySelector('.page-catalog .pagination');
  if (!grid || !pagin || !('IntersectionObserver' in window) || !window.fetch) return;
  function nextUrl() {
    var a = pagin.querySelector('.pg-next a');
    return a ? a.getAttribute('href') : null;
  }
  var busy = false, done = false;
  var sentinel = document.createElement('div');
  sentinel.style.height = '1px';
  pagin.parentNode.insertBefore(sentinel, pagin);
  var io = new IntersectionObserver(function (obs) {
    if (!obs[0].isIntersecting || busy || done) return;
    var url = nextUrl();
    if (!url) { done = true; return; }
    busy = true;
    sentinel.setAttribute('aria-busy', 'true');
    fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (html) {
      var doc = new DOMParser().parseFromString(html, 'text/html');
      var newGrid = doc.querySelector('.page-catalog .grid');
      if (newGrid && newGrid.children.length) {
        grid.insertAdjacentHTML('beforeend', newGrid.innerHTML);
        document.dispatchEvent(new CustomEvent('sp:cards'));
      }
      var newPagin = doc.querySelector('.page-catalog .pagination');
      if (newPagin) pagin.innerHTML = newPagin.innerHTML;
      try { history.replaceState(null, '', url); } catch (e) {}
      if (!nextUrl()) done = true;
      sentinel.removeAttribute('aria-busy');
      busy = false;
    }).catch(function () { busy = false; });
  }, { rootMargin: '600px 0px' });
  io.observe(sentinel);
})();

/* ===== v4.45.0 (Hari 45): keranjang multi-nomor — localStorage, maks 10 ===== */
(function () {
  var L = window.SP_L10N || {};
  var KEY = 'sp_cart';
  function get() { try { return JSON.parse(localStorage.getItem(KEY) || '[]') || []; } catch (e) { return []; } }
  function set(v) { try { localStorage.setItem(KEY, JSON.stringify(v.slice(0, 10))); } catch (e) {} }
  function fmtRp(x) { return 'Rp ' + String(x).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
  function mark() {
    var ids = get().map(function (i) { return String(i.id); });
    document.querySelectorAll('.cart-btn').forEach(function (b) {
      var on = ids.indexOf(b.getAttribute('data-cart')) !== -1;
      b.classList.toggle('on', on);
      b.textContent = on ? '✓' : '+';
      b.title = on ? (L.cart_on || '') : (L.cart_add || '');
      b.setAttribute('aria-label', b.title);
    });
  }
  function render() {
    var old = document.getElementById('spCartBar');
    if (old) old.remove();
    var list = get();
    if (list.length === 0) return;
    var total = list.reduce(function (s, i) { return s + (parseInt(i.pn, 10) || 0); }, 0);
    /* v4.46.0 (Hari 46): kalkulator bundling — diskon berjenjang otomatis */
    function spBund(q) { return q >= 5 ? 15 : q >= 3 ? 10 : q >= 2 ? 5 : 0; }
    var disc = spBund(list.length);
    var pot = Math.round(total * disc / 100);
    var bayar = total - pot;
    var bar = document.createElement('div');
    bar.id = 'spCartBar'; bar.className = 'sp-bar';
    var txt = document.createElement('span'); txt.className = 'sp-bar-txt';
    var ringkas = (L.cart_bar || 'Cart') + ' (' + list.length + '): ' + list.map(function (i) { return i.n; }).join(' · ');
    if (disc > 0) ringkas += ' — ' + (L.bundle_line || '').replace('{q}', list.length).replace('{d}', disc).replace('{amt}', '-' + fmtRp(pot));
    txt.textContent = ringkas;
    var clearB = document.createElement('button');
    clearB.className = 'btn btn-ghost btn-sm'; clearB.type = 'button';
    clearB.textContent = L.cart_clear || 'Clear';
    clearB.onclick = function () { set([]); render(); mark(); };
    var wa = document.createElement('a');
    wa.className = 'btn btn-gold'; wa.target = '_blank'; wa.rel = 'noopener';
    var lines = list.map(function (i, k) { return (k + 1) + '. ' + i.n + ' — ' + i.p; });
    var msg = (L.cart_wamsg || '{list}').replace('{list}', lines.join('\n')).replace('{total}', fmtRp(total));
    /* v4.46.0: baris bundling tetap tampil di pesan */
    if (disc > 0) msg += '\n' + (L.bundle_line || '').replace('{q}', list.length).replace('{d}', disc).replace('{amt}', '-' + fmtRp(pot));
    /* v4.52.0 (Hari 52): kupon musiman — validasi sisi klien dari daftar publik */
    var cp = document.getElementById('spCouponIn');
    var code = cp ? cp.value.trim().toUpperCase() : '';
    var kupon = null;
    var coupons = L.coupons || [];
    for (var ci = 0; ci < coupons.length; ci++) {
        if (String(coupons[ci].code).toUpperCase() === code) kupon = coupons[ci];
    }
    var cpErr = code !== '' && !kupon;
    if (kupon && bayar >= (parseInt(kupon.min, 10) || 0)) {
        var potKupon = Math.round(bayar * (parseInt(kupon.pct, 10) || 0) / 100);
        msg += '\nKupon ' + kupon.code + ' — diskon ' + kupon.pct + '%: -' + fmtRp(potKupon);
        bayar -= potKupon;
    }
    msg += '\n' + (L.bundle_pay || '') + ': ' + fmtRp(bayar);
    wa.href = 'https://wa.me/' + (document.body.getAttribute('data-wa-admin') || '') + '?text=' + encodeURIComponent(msg);
    wa.textContent = L.cart_send || 'Order via WA';
    /* input kupon di bar (sekali buat per render; nilai ketikan dipertahankan) */
    if (!document.getElementById('spCouponIn')) {
        var cin = document.createElement('input');
        cin.type = 'text'; cin.id = 'spCouponIn'; cin.className = 'coupon-in';
        cin.placeholder = 'KUPON'; cin.maxLength = 24; cin.value = code;
        cin.addEventListener('input', function () { render(); });
        if (cpErr) { cin.style.borderColor = '#e07a5f'; cin.title = code + ' tidak valid/berlaku'; }
        else if (kupon && potKupon > 0) { cin.style.borderColor = 'var(--ok)'; cin.title = kupon.code + ' diterapkan'; }
        else { cin.style.borderColor = ''; cin.title = ''; }
        bar.insertBefore(cin, clearB);
    }
    bar.appendChild(txt); bar.appendChild(clearB); bar.appendChild(wa);
    document.body.appendChild(bar);
  }
  document.addEventListener('click', function (ev) {
    var b = ev.target.closest('.cart-btn');
    if (!b) return;
    var id = b.getAttribute('data-cart');
    var list = get();
    var idx = -1;
    for (var k = 0; k < list.length; k++) if (String(list[k].id) === id) idx = k;
    if (idx !== -1) { list.splice(idx, 1); }
    else {
      if (list.length >= 10) return;
      list.push({ id: parseInt(id, 10) || id, n: b.getAttribute('data-n'), p: b.getAttribute('data-p'), pn: b.getAttribute('data-pn'), path: b.getAttribute('data-path') });
    }
    set(list); render(); mark();
  });
  document.addEventListener('DOMContentLoaded', function () { render(); mark(); });
})();

/* ===== v4.53.0 (Hari 53): referral — simpan ?ref= 30 hari, tempel ke pesan WA ===== */
(function () {
  var KEY = 'sp_ref';
  var ref = '';
  try {
    var p = new URLSearchParams(window.location.search);
    var q = (p.get('ref') || '').trim().toUpperCase();
    if (q) {
      /* tanpa cookie (janji privasi situs) — localStorage saja, perangkat pengunjung */
      try { localStorage.setItem(KEY, JSON.stringify({ code: q, until: Date.now() + 30 * 86400000 })); } catch (e) {}
    }
    var raw = JSON.parse(localStorage.getItem(KEY) || 'null');
    if (raw && raw.until > Date.now()) ref = String(raw.code || '').toUpperCase();
  } catch (e) {}
  function stamp() {
    if (!ref) return;
    var extra = '\nRef: ' + ref;
    document.querySelectorAll('a[href^="https://wa.me/"]').forEach(function (a) {
      if (a.getAttribute('data-ref-done')) return;
      var href = a.getAttribute('href');
      if (href.indexOf('text=') === -1) return;
      a.setAttribute('href', href + encodeURIComponent(extra));
      a.setAttribute('data-ref-done', '1');
    });
  }
  document.addEventListener('DOMContentLoaded', stamp);
  /* keranjang dibangun dinamis → tempel juga setelah render */
  var obs = new MutationObserver(function () { stamp(); });
  document.addEventListener('DOMContentLoaded', function () {
    obs.observe(document.body, { childList: true, subtree: false });
  });
})();

/* ===== v4.54.0 (Hari 54): form penawaran korporat → pesan terstruktur ===== */
function sp_rfq_submit(ev) {
  ev.preventDefault();
  var form = document.getElementById('rfqForm');
  if (!window.sp_form_ok || !window.sp_form_ok(form)) return false;
  var g = function (id) { var el = document.getElementById(id); return el ? el.value.trim() : ''; };
  var lbl = function (id) {
    var l = document.querySelector('label[for=' + id + ']');
    return l ? l.textContent.trim() : id;
  };
  var nama = g('rfName'), waNo = g('rfWa'), qty = g('rfQty'), need = g('rfNeed');
  if (!nama || !waNo) return false;
  var lines = ['[Permintaan Penawaran Korporat]', lbl('rfName') + ': ' + nama, lbl('rfWa') + ': ' + waNo];
  if (qty) lines.push(lbl('rfQty') + ': ' + qty);
  if (need) lines.push(lbl('rfNeed') + ': ' + need);
  var waAdmin = document.body.getAttribute('data-wa-admin') || '';
  if (!waAdmin) return false;
  window.open('https://wa.me/' + waAdmin + '?text=' + encodeURIComponent(lines.join('\n')), '_blank', 'noopener');
  return false;
}

/* ===== v4.59.0 (Hari 59): registrasi service worker (PWA dasar) ===== */
if ('serviceWorker' in navigator && (location.protocol === 'https:' || location.hostname === 'localhost')) {
  window.addEventListener('load', function () {
    navigator.serviceWorker.register('/sw.js').catch(function () { /* tanpa SW pun situs jalan normal */ });
  });
}

/* ===== v4.60.0 (Hari 60): pencarian instan client-side — index chunked ===== */
(function () {
  var L = window.SP_L10N || {};
  var input = document.getElementById('sp-q');
  var panel = document.getElementById('spInstant');
  if (!input || !panel) return;
  var idx = null, chunksLoaded = 0, loading = false;
  var rows = [];           /* semua baris yang sudah termuat */
  var timer = null;

  function ensureIdx() {
    if (idx || loading) return;
    loading = true;
    fetch('/assets/search/index.json', { credentials: 'omit' })
      .then(function (r) { return r.json(); })
      .then(function (m) {
        idx = m;
        loadNext();
      }).catch(function () { loading = false; });
  }
  function loadNext() {
    if (!idx || chunksLoaded >= idx.chunks.length) { loading = false; run(); return; }
    fetch('/assets/search/' + idx.chunks[chunksLoaded], { credentials: 'omit' })
      .then(function (r) { return r.json(); })
      .then(function (c) {
        rows = rows.concat(c);
        chunksLoaded++;
        if (chunksLoaded < idx.chunks.length && rows.filter(matchFilter(curQ)).length < 12) {
          loadNext();                       /* muat chunk berikut bila hasil belum cukup */
        } else { loading = false; run(); }
      }).catch(function () { loading = false; });
  }
  function norm(q) {
    q = q.replace(/\D/g, '');
    if (q.indexOf('62') === 0) q = q.slice(2);
    else if (q.indexOf('0') === 0) q = q.slice(1);
    return q;
  }
  var curQ = '';
  function matchFilter(q) {
    var n = norm(q);
    return function (row) { return n !== '' && row[1].indexOf(n) !== -1; };
  }
  function fmtRp(x) { return 'Rp ' + String(x).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
  function fmtNum(n) {
    if (n.length === 12) return n.slice(0, 4) + '-' + n.slice(4, 8) + '-' + n.slice(8);
    if (n.length === 11) return n.slice(0, 4) + '-' + n.slice(4, 7) + '-' + n.slice(7);
    return n;
  }
  function run() {
    var q = input.value.trim();
    if (q.length < 2) { close(); return; }
    var m = rows.filter(matchFilter(q));
    var html = '';
    if (m.length === 0) {
      html = '<div class="inst-none">' + (loading ? (L.inst_loading || '…') : (L.inst_none || 'Tidak ada')) + '</div>';
    } else {
      html = m.slice(0, 12).map(function (r) {
        var sold = r[5] !== 'AVAILABLE';
        /* v9.0.0: label kategori utama (PRISMA NUSA) di hasil instan */
        var catL = r[8] && L.cats_lbl ? (L.cats_lbl[r[8]] || '') : '';
        return '<a class="inst-item' + (sold ? ' sold' : '') + '" role="option" href="' + r[6] + '">'
          + '<b>' + fmtNum(r[1]) + '</b><span>' + (catL ? catL + ' · ' : '') + r[2] + ' · ' + fmtRp(r[4]) + (r[7] ? ' · 🏪 ' + r[7] : '') + (sold ? ' · ' + (L.inst_none || '') : '') + '</span></a>';
      }).join('');
      if (m.length > 12) html += '<a class="inst-more" href="/katalog?q=' + encodeURIComponent(q) + '">' + (L.inst_more || '').replace('{n}', String(m.length)) + '</a>';
    }
    panel.innerHTML = html;
    panel.hidden = false;
    input.setAttribute('aria-expanded', 'true');
  }
  function close() { panel.hidden = true; input.setAttribute('aria-expanded', 'false'); }
  input.addEventListener('input', function () {
    clearTimeout(timer);
    timer = setTimeout(function () { ensureIdx(); if (!loading && idx) run(); }, 120);
  });
  input.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') close(); });
  document.addEventListener('click', function (ev) {
    if (!panel.hidden && !ev.target.closest('#spInstant') && ev.target !== input) close();
  });
})();

/* ===== v9.1.0 "SATU CAHAYA": blok tema terang/gelap DIHAPUS TOTAL =====
   Tidak ada lagi toggle 🌙/☀️, localStorage sp_theme, atau prefers-color-scheme.
   Satu tema gelap kontras absolut — permintaan pemilik (tombol malam tidak
   bisa diklik + risiko teks putih di atas putih habis dari akarnya). */

/* ===== v4.74.0 (Hari 74): salin + Web Share API utk tombol bagikan ===== */
document.addEventListener('click', function (ev) {
  var btn = ev.target.closest('.share-btn.copy');
  if (!btn) return;
  var url = btn.getAttribute('data-copy') || location.href;
  if (navigator.share) {
    navigator.share({ title: document.title, url: url }).catch(function () {});
    return;
  }
  var toastEl = document.getElementById('toast');
  (navigator.clipboard ? navigator.clipboard.writeText(url) : Promise.reject())
    .then(function () {
      if (toastEl) {
        toastEl.textContent = btn.getAttribute('data-copied') || '✓';
        toastEl.classList.add('show');
        clearTimeout(toastEl._t);
        toastEl._t = setTimeout(function () { toastEl.classList.remove('show'); }, 2200);
      }
    })
    .catch(function () { /* tanpa clipboard: biarkan tombol diam */ });
});

/* ===== v4.76.0 (Hari 76): lencana kolektor — dihitung di perangkat ===== */
(function () {
  var L = window.SP_L10N || {};
  var grid = document.getElementById('bdGrid');
  if (!grid) return;
  var BD = L.bd_badges || {};
  function favs() {
    try { return JSON.parse(localStorage.getItem('sp_fav') || '[]') || []; } catch (e) { return []; }
  }
  function toast(msg) { var t = document.getElementById('toast'); if (t) { t.textContent = msg; t.classList.add('show'); setTimeout(function () { t.classList.remove('show'); }, 2600); } }
  var COUNTERS = {};
  fetch('/assets/search/index.json').then(function (r) { return r.json(); }).then(function (m) {
    var need = {};
    favs().forEach(function (f) { need[String(f.id)] = 1; });
    var chain = Promise.resolve();
    var rows = [];
    m.chunks.forEach(function (fn) {
      chain = chain.then(function () {
        return fetch('/assets/search/' + fn).then(function (r) { return r.json(); }).then(function (c) {
          c.forEach(function (row) { if (need[String(row[0])]) rows.push(row); });
        });
      });
    });
    return chain.then(function () { render(rows); });
  }).catch(function () { render([]); });

  function render(rows) {
    var n = favs().length;
    var cats = {}, ops = {};
    rows.forEach(function (r) { (r[3] || []).forEach(function (c) { cats[c] = 1; }); ops[r[2]] = 1; });
    var defs = [
      ['opener',  n >= 1,          n >= 1 ? n + ' ★' : '0/1'],
      ['c5',      n >= 5,          Math.min(n, 5) + '/5'],
      ['c10',     n >= 10,         Math.min(n, 10) + '/10'],
      ['c20',     n >= 20,         Math.min(n, 20) + '/20'],
      ['kembar',  !!cats.kembar,   cats.kembar ? '★' : '—'],
      ['pasangan',!!cats.pasangan, cats.pasangan ? '★' : '—'],
      ['berurutan',!!cats.berurutan, cats.berurutan ? '★' : '—'],
      ['ekor88',  !!cats.ekor88,   cats.ekor88 ? '★' : '—'],
      ['explorer',Object.keys(ops).length >= 3, Math.min(Object.keys(ops).length, 3) + '/3']
    ];
    var got = 0;
    grid.innerHTML = defs.map(function (d) {
      if (d[1]) got++;
      return '<article class="num-card bd' + (d[1] ? ' on' : '') + '">'
        + '<div style="font-size:2rem;line-height:1">' + (d[1] ? '🏅' : '🔒') + '</div>'
        + '<h3 style="font-size:.95rem;margin:8px 0 4px">' + ((BD[d[0]] || {}).n || d[0]) + '</h3>'
        + '<p class="m-note" style="font-size:.72rem">' + ((BD[d[0]] || {}).d || '') + '</p>'
        + '<div class="price-row"><b style="color:var(--acc2)">' + d[2] + '</b></div></article>';
    }).join('');
    document.getElementById('bdCount').textContent = String(n);
    document.getElementById('bdUnlocked').textContent = got + '/' + defs.length;
    COUNTERS.count = got;
    var sh = document.getElementById('bdShare');
    if (sh) sh.addEventListener('click', function () {
      var txt = (L.bd_share || '').replace('{n}', String(got));
      var url = location.origin + '/lencana';
      if (navigator.share) { navigator.share({ title: document.title, text: txt, url: url }).catch(function () {}); return; }
      window.open('https://wa.me/?text=' + encodeURIComponent(txt + ' ' + url), '_blank', 'noopener');
      toast('✓');
    });
  }
})();

/* ===== v4.83.0 (Hari 83): A/B test judul hero — 2 varian, ukur klik CTA =====
   Penugasan deterministik 50/50 (uid lokal + hari); metrik = hitungan server
   dari ?ref=ab-a / ab-b saat form pencarian dikirim. Tanpa kuki pihak ketiga. */
(function () {
  var L = window.SP_L10N || {};
  if (!document.body.classList.contains('page-home')) return;
  var uid = null;
  try {
    uid = localStorage.getItem('sp_ab_uid');
    if (!uid) { uid = Math.random().toString(36).slice(2); localStorage.setItem('sp_ab_uid', uid); }
  } catch (e) { uid = String(Date.now()); }
  var day = Math.floor(Date.now() / 86400000);
  var h = 0, s = uid + ':' + day;
  for (var i = 0; i < s.length; i++) h = (h * 31 + s.charCodeAt(i)) >>> 0;
  var variant = (h % 2 === 0) ? 'a' : 'b';
  try { localStorage.setItem('sp_ab', variant); } catch (e) {}
  if (variant !== 'b') return;
  var h1 = document.querySelector('.hero .hero-copy h1');
  if (h1 && L.hero_vb) {
    var acc = h1.querySelector('.accent');
    if (acc) h1.firstChild.textContent = L.hero_vb + ' ';
  }
  var form = document.querySelector('.hero .search-box');
  if (form) {
    var hid = document.createElement('input');
    hid.type = 'hidden'; hid.name = 'ref'; hid.value = 'ab-b';
    form.appendChild(hid);
  }
})();

/* ===== v7.0.0: PENGUNJUNG LIVE + NOTIFIKASI CHECKOUT TERBARU =====
   - Badge hijau kiri-bawah: jumlah pengunjung online dari /api/live
     (sesi anonim server-side; refresh tiap 45 detik, tanpa data pribadi).
   - Kartu "Checkout Terbaru": berputar tiap 1 menit dari window.SP_CHECKOUT
     (100 pesanan nomor cantik), muncul pertama ±18 detik setelah halaman dibuka.
   Mati otomatis bila config 'live'['enabled'] false (data tak di-inject). */
(function () {
  'use strict';
  var d = document;
  var LIVE = window.SP_LIVE || {};
  var CO = window.SP_CHECKOUT || {};
  var fmtRp = function (n) {
    try { return 'Rp ' + Number(n).toLocaleString('id-ID'); } catch (e) { return 'Rp ' + n; }
  };
  var fmtNum = function (s) {
    s = String(s || '');
    if (s.length === 12) return s.slice(0, 4) + '-' + s.slice(4, 8) + '-' + s.slice(8);
    if (s.length === 11) return s.slice(0, 4) + '-' + s.slice(4, 7) + '-' + s.slice(7);
    return s;
  };

  /* ---------- badge pengunjung online ---------- */
  if (LIVE.api) {
    var badge = d.createElement('div');
    badge.className = 'sp-live';
    badge.setAttribute('role', 'status');
    badge.setAttribute('aria-live', 'polite');
    badge.setAttribute('aria-label', LIVE.title || 'Pengunjung aktif');
    badge.innerHTML = '<span class="sp-live-dot" aria-hidden="true"></span><span class="sp-live-txt">…</span>';
    var badgeTxt = badge.querySelector('.sp-live-txt');
    var liveSet = function (n) {
      badgeTxt.textContent = (LIVE.label || '{n} orang online').replace('{n}', String(n));
      badge.classList.add('show');
    };
    var liveFetch = function () {
      fetch(LIVE.api, { cache: 'no-store' })
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (j) { if (j && typeof j.online === 'number' && j.online >= 0) liveSet(j.online); })
        .catch(function () {});
    };
    d.body.appendChild(badge);
    liveFetch();
    setInterval(liveFetch, 45000);
  }

  /* ---------- notifikasi checkout tiap 1 menit ---------- */
  if (CO.list && CO.list.length > 0) {
    var card = d.createElement('div');
    card.className = 'sp-co';
    card.setAttribute('role', 'status');
    card.setAttribute('aria-live', 'polite');
    d.body.appendChild(card);
    var i = Math.floor(Math.random() * CO.list.length);
    var coShow = function () {
      var x = CO.list[i % CO.list.length]; i++;
      card.innerHTML =
        '<span class="sp-co-ico" aria-hidden="true">🛒</span>' +
        '<span class="sp-co-body">' +
        '<span class="sp-co-h">' + CO.just + ' <span class="sp-co-time">· ' + CO.ago + '</span></span>' +
        '<span class="sp-co-num">' + fmtNum(x.num) + '</span>' +
        '<span class="sp-co-meta">' + fmtRp(x.price) + ' · ' + x.name + ' · ' + x.city + '</span>' +
        '</span>';
      card.classList.add('show');
      setTimeout(function () { card.classList.remove('show'); }, 6500);
    };
    setTimeout(coShow, 18000);       /* kartu pertama ±18 detik */
    setInterval(coShow, 60000);      /* lalu tepat tiap 1 menit */
  }
})();

/* ===== v8.0.0: MAHAKARYA — ticker LIVE, micro-animasi ringan, pattern builder,
   kalkulator cicilan. Semua CSS-first/IO, hormati prefers-reduced-motion. ===== */
(function () {
  'use strict';
  var d = document;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var LIVE = window.SP_LIVE || {};
  var CO = window.SP_CHECKOUT || {};
  var fmtRp = function (n) { try { return 'Rp ' + Number(n).toLocaleString('id-ID'); } catch (e) { return 'Rp ' + n; } };
  var fmtNum = function (s) {
    s = String(s || '');
    if (s.length === 12) return s.slice(0, 4) + '-' + s.slice(4, 8) + '-' + s.slice(8);
    if (s.length === 11) return s.slice(0, 4) + '-' + s.slice(4, 7) + '-' + s.slice(7);
    return s;
  };

  /* ---------- 1) scroll progress bar (2px emas di atas) ---------- */
  var prog = d.createElement('div');
  prog.className = 'sp-progress';
  prog.setAttribute('aria-hidden', 'true');
  d.body.appendChild(prog);
  var updProg = function () {
    var h = d.documentElement.scrollHeight - window.innerHeight;
    prog.style.width = (h > 0 ? Math.min(100, window.scrollY / h * 100) : 0) + '%';
  };
  window.addEventListener('scroll', updProg, { passive: true });
  updProg();

  /* ---------- 2) ticker LIVE — pesanan terbaru + pengunjung online ---------- */
  var ticker = d.getElementById('spTicker');
  if (ticker && CO.list && CO.list.length > 0) {
    var items = CO.list.slice(0, 14).map(function (x) {
      return (LIVE.tickTpl || '{num} · {p}').replace('{num}', fmtNum(x.num)).replace('{p}', fmtRp(x.price));
    });
    if (LIVE.tickLive) items.unshift(LIVE.tickLive.replace('{n}', '…'));
    var run = items.map(function (t) { return '<span class="sp-ticker-item">' + t + '</span>'; }).join('<span class="sp-ticker-sep">◆</span>');
    /* dua salinan utk loop mulus; live count di-refresh tiap 45 dtk via /api/live */
    ticker.innerHTML = '<span class="sp-ticker-run">' + run + '</span><span class="sp-ticker-run">' + run + '</span>';
    var liveItem = ticker.querySelector('.sp-ticker-item');
    if (liveItem && LIVE.api && !reduce) {
      fetch(LIVE.api, { cache: 'no-store' }).then(function (r) { return r.ok ? r.json() : null; })
        .then(function (j) { if (j && typeof j.online === 'number') liveItem.textContent = LIVE.tickLive.replace('{n}', String(j.online)); })
        .catch(function () {});
    }
  }

  /* ---------- 3) count-up statistik (halaman beranda) ---------- */
  var counters = d.querySelectorAll('[data-count]');
  if (counters.length && 'IntersectionObserver' in window && !reduce) {
    var io = new IntersectionObserver(function (ents) {
      ents.forEach(function (en) {
        if (!en.isIntersecting) return;
        io.unobserve(en.target);
        var el = en.target, target = parseInt(el.getAttribute('data-count'), 10) || 0, t0 = null, dur = 1100;
        var step = function (ts) {
          if (!t0) t0 = ts;
          var p = Math.min(1, (ts - t0) / dur);
          var val = Math.round(target * (1 - Math.pow(1 - p, 3)));
          el.textContent = val.toLocaleString('id-ID');
          if (p < 1) window.requestAnimationFrame(step);
        };
        window.requestAnimationFrame(step);
      });
    }, { threshold: 0.4 });
    counters.forEach(function (el) { io.observe(el); });
  }

  /* ---------- 4) tilt 3D halus kartu hero nomor (desktop pointer) ---------- */
  var tiltEl = d.querySelector('.num-hero .nh-num');
  if (tiltEl && window.matchMedia('(pointer:fine)').matches && !reduce) {
    var card = tiltEl.closest('.num-hero') || tiltEl;
    var onMove = function (ev) {
      var b = card.getBoundingClientRect();
      var x = (ev.clientX - b.left) / b.width - 0.5;
      var y = (ev.clientY - b.top) / b.height - 0.5;
      tiltEl.style.transform = 'perspective(700px) rotateY(' + (x * 7).toFixed(2) + 'deg) rotateX(' + (-y * 6).toFixed(2) + 'deg)';
    };
    var onLeave = function () { tiltEl.style.transform = ''; };
    card.addEventListener('pointermove', onMove);
    card.addEventListener('pointerleave', onLeave);
  }

  /* ---------- 5) pattern builder (katalog): slot → query wildcard ---------- */
  var pbSlots = d.querySelectorAll('.pb-slot');
  var pbPos = d.getElementById('pbPos');
  var pbApply = d.getElementById('pbApply');
  var pbQ = d.getElementById('pbQ');
  if (pbSlots.length && pbPos && pbApply && pbQ) {
    var pbQuery = function () {
      var pat = Array.prototype.map.call(pbSlots, function (s) { return s.value || '*'; }).join('');
      while (pat.length > 1 && pat.slice(-1) === '*') pat = pat.slice(0, -1);
      while (pat.length > 1 && pat[0] === '*') pat = pat.slice(1);
      var pos = pbPos.value;
      if (pos === 'pre') return pat.replace(/\*/g, '') + '*';
      if (pos === 'suf') return '*' + pat.replace(/\*/g, '');
      return '*' + pat + '*';
    };
    var pbRefresh = function () { pbQ.textContent = pbQuery(); };
    pbSlots.forEach(function (s) { s.addEventListener('change', pbRefresh); });
    pbPos.addEventListener('change', pbRefresh);
    pbRefresh();
    pbApply.addEventListener('click', function () {
      var q = pbQuery();
      var inp = d.getElementById('qInput') || d.querySelector('input[name="q"]');
      if (inp) inp.value = q;
      var form = inp && inp.closest('form');
      if (form) form.submit(); else { location.href = location.pathname + '?q=' + encodeURIComponent(q); }
    });
  }

  /* ---------- 6) kalkulator cicilan (halaman nomor) ---------- */
  var tenorBtns = d.querySelectorAll('.fin-tenor');
  var finOut = d.getElementById('finOut');
  if (tenorBtns.length && finOut) {
    tenorBtns.forEach(function (b) {
      b.addEventListener('click', function () {
        tenorBtns.forEach(function (x2) { x2.classList.remove('cur'); });
        b.classList.add('cur');
        var t = parseInt(b.getAttribute('data-tenor'), 10) || 3;
        var p = parseInt(b.getAttribute('data-price'), 10) || 0;
        var mo = Math.ceil(p / t / 1000) * 1000;
        finOut.textContent = (finOut.getAttribute('data-tpl') || '± {n}/bulan').replace('{n}', fmtRp(mo));
      });
    });
  }
})();

/* ===== v8.1.0: WIDGET WHATSAPP LIVE CHAT — FAB kanan-bawah → panel chat.
   Tanpa storage: pesan user + konteks halaman → wa.me admin. ===== */
(function () {
  'use strict';
  var d = document;
  var WAC = window.SP_WAC || {};
  var fab = d.getElementById('wacFab');
  var panel = d.getElementById('wacPanel');
  var closeBtn = d.getElementById('wacClose');
  var body = d.getElementById('wacBody');
  var chips = d.getElementById('wacChips');
  var input = d.getElementById('wacInput');
  var send = d.getElementById('wacSend');
  var badge = d.getElementById('wacBadge');
  if (!fab || !panel || !body || !input || !send) return;

  /* konteks nomor: /nomor/{id}/{slug} → slug slug-angka (LTR aman di URL) */
  var numCtx = '';
  var mNum = location.pathname.match(/\/nomor\/(\d+)\/([0-9-]+)/);
  if (mNum && WAC.ctx) {
    var numDigits = mNum[2].replace(/-/g, '');
    var disp = numDigits.length === 12 ? numDigits.slice(0, 4) + '-' + numDigits.slice(4, 8) + '-' + numDigits.slice(8)
             : numDigits.length === 11 ? numDigits.slice(0, 4) + '-' + numDigits.slice(4, 7) + '-' + numDigits.slice(7)
             : numDigits;
    numCtx = '\n' + WAC.ctx.replace('{n}', disp).replace('{u}', location.href);
  }

  var openPanel = function () {
    panel.hidden = false;
    fab.setAttribute('aria-expanded', 'true');
    if (badge) badge.style.display = 'none';
    setTimeout(function () { try { input.focus(); } catch (e) {} }, 120);
  };
  var closePanel = function () {
    panel.hidden = true;
    fab.setAttribute('aria-expanded', 'false');
    fab.focus();
  };
  /* v8.5.3: FAB kini <a href="wa.me/..."> — tanpa JS tetap berfungsi (fallback
     langsung buka WhatsApp). Dengan JS, cegah navigasi & buka panel chat. */
  fab.addEventListener('click', function (ev) {
    ev.preventDefault();
    panel.hidden ? openPanel() : closePanel();
  });
  if (closeBtn) closeBtn.addEventListener('click', closePanel);
  d.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape' && !panel.hidden) closePanel();
  });

  var waOpen = function (text) {
    var url = 'https://wa.me/' + (WAC.admin || '') + '?text=' + encodeURIComponent(text + numCtx);
    window.open(url, '_blank', 'noopener');
  };
  var addBubble = function (text) {
    var el = d.createElement('div');
    el.className = 'wac-msg wac-msg-out';
    el.textContent = text;
    var t = d.createElement('span');
    t.className = 'wac-time';
    t.textContent = new Date().toTimeString().slice(0, 5);
    el.appendChild(t);
    body.appendChild(el);
    if (chips) chips.style.display = 'none';
    body.scrollTop = body.scrollHeight;
  };
  var submit = function (raw) {
    var text = (raw || input.value || '').trim();
    if (!text) { input.focus(); return; }
    input.value = '';
    addBubble(text);
    var hint = d.createElement('div');
    hint.className = 'wac-typing';
    hint.innerHTML = '<span></span><span></span><span></span>';
    body.appendChild(hint);
    body.scrollTop = body.scrollHeight;
    setTimeout(function () {
      if (hint.parentNode) hint.parentNode.removeChild(hint);
      waOpen(text);
    }, 850);
  };
  if (chips) {
    chips.addEventListener('click', function (ev) {
      var b = ev.target.closest('.wac-chip');
      if (b) submit(b.getAttribute('data-wac') || b.textContent);
    });
  }
  send.addEventListener('click', function () { submit(); });
  input.addEventListener('keydown', function (ev) { if (ev.key === 'Enter') submit(); });
})();

/* ===== v8.2.0: banner versi di konsol — verifikasi deploy jadi mudah ===== */
(function () {
  var ver = (document.querySelector('.v-chip') || {}).textContent || '';
  try { console.log('%c🌅 SEMESTA PERDANA ' + ver + ' — DB 177.855 nomor · 10 bahasa · PWA · v11', 'color:#7c3aed;font-weight:bold'); } catch (e) {}
})();
