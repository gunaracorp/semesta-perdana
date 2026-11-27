/* ================= i18n engine ================= */
function applyI18n(){
  $$('[data-i18n]').forEach(el => { el.textContent = t(el.dataset.i18n); });
  $$('[data-i18n-ph]').forEach(el => { el.placeholder = t(el.dataset.i18nPh); });
  $$('[data-i18n-aria]').forEach(el => { el.setAttribute('aria-label', t(el.dataset.i18nAria)); });
  const cur = LANGS.find(l => l.c === LANG);
  $('#langCur').textContent = cur.n;
  document.documentElement.lang = LANG;
  document.documentElement.dir = LANG === 'ar' ? 'rtl' : 'ltr';
}
function buildLangMenu(){
  $('#langMenu').innerHTML = LANGS.map(l =>
    `<li role="option" aria-selected="${l.c === LANG}"><button type="button" data-lang="${l.c}" class="${l.c === LANG ? 'sel' : ''}">
      <span>${l.n}</span>${l.c === LANG ? '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M4 12l5 5L20 7"/></svg>' : ''}
    </button></li>`).join('');
}
function setLang(l){
  if (!SPI18N[l]) return;
  LANG = l;
  try { localStorage.setItem('sp_lang', l); } catch(e) {}
  applyI18n();
  buildLangMenu();
  renderSelects(); renderCats(); renderFeatured(); renderLatest(); renderResults();
  renderSteps(); renderAdv(); renderFaq(); renderArts(); renderSample();
  restat(); updateUpdated();
  toast(t('toast_lang', {l: LANGS.find(x => x.c === l).n}));
}
/* ================= toast / copy ================= */
let toastTm;
function toast(msg){
  const el = $('#toast');
  el.textContent = msg;
  el.classList.add('show');
  clearTimeout(toastTm);
  toastTm = setTimeout(() => el.classList.remove('show'), 2200);
}
function copyText(txt){
  const done = () => toast(t('copied'));
  const fallback = () => {
    const ta = document.createElement('textarea');
    ta.value = txt;
    ta.style.cssText = 'position:fixed;opacity:0';
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); done(); } catch(e) {}
    ta.remove();
  };
  if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(txt).then(done).catch(fallback);
  else fallback();
}
/* ================= modal ================= */
let modalId = null;
function openModal(id){
  const x = INDEX.find(v => v.id === id);
  if (!x) return;
  modalId = id;
  $('#mNum').textContent = fnum(x.n);
  $('#mPat').innerHTML = x.chips.map(c => `<span class="p-chip">${c}</span>`).join('');
  $('#mPrice').textContent = tfmt(x.p);
  $('#mStatus').innerHTML = `<span class="status-chip ${statusClass(x.status)}">${statusLabel(x.status)}</span>`;
  $('#mMeta').innerHTML = `
    <div>${t('modal_operator')}<b>${x.op}</b></div>
    <div>${t('modal_category')}<b>${catLabel(x.primary)}</b></div>
    <div>${t('modal_updated')}<b>${fdate(x.added)}</b></div>
    <div>${t('modal_source')}<b>${t('modal_source_val')}</b></div>`;
  const wa = $('#mWa');
  wa.href = waLink(x);
  wa.textContent = t('card_wa');
  $('#mCopy').textContent = t('card_copy');
  let sim = INDEX.filter(v => v.id !== x.id && v.status === 'AVAILABLE' && x.primary && v.primary === x.primary).slice(0,3);
  if (sim.length < 3) sim = sim.concat(
    INDEX.filter(v => v.id !== x.id && v.status === 'AVAILABLE' && v.op === x.op && !sim.includes(v) && v.id !== x.id).slice(0, 3 - sim.length));
  $('#mSim').innerHTML = sim.length
    ? sim.map(v => `<div class="mini-card" data-detail="${v.id}" role="button" tabindex="0">
        <div class="num">${fnum(v.n)}</div>
        <div class="pat">${v.chips.slice(0,2).map(c => `<span class="p-chip">${c}</span>`).join('')}</div>
        <div class="price">${tfmt(v.p)}</div></div>`).join('')
    : '<p style="font-size:.84rem;color:var(--muted)">—</p>';
  $('#modal').classList.add('open');
  document.body.style.overflow = 'hidden';
  $('#modalClose').focus();
}
function closeModal(){
  $('#modal').classList.remove('open');
  document.body.style.overflow = '';
  modalId = null;
}
/* ================= events ================= */
function bindEvents(){
  $('#demoClose').addEventListener('click', () => {
    $('#demoBanner').style.display = 'none';
    try { sessionStorage.setItem('sp_demo_closed', '1'); } catch(e) {}
  });
  try { if (sessionStorage.getItem('sp_demo_closed') === '1') $('#demoBanner').style.display = 'none'; } catch(e) {}
  const header = $('#siteHeader');
  window.addEventListener('scroll', () => {
    header.classList.toggle('scrolled', window.scrollY > 8);
    $('#backTop').classList.toggle('show', window.scrollY > 600);
  }, {passive: true});
  $('#backTop').addEventListener('click', () => window.scrollTo({top: 0, behavior: REDUCED ? 'auto' : 'smooth'}));
  const burger = $('#burger'), nav = $('#mainNav');
  burger.addEventListener('click', () => {
    const open = nav.classList.toggle('open');
    burger.classList.toggle('open', open);
    burger.setAttribute('aria-expanded', open);
  });
  nav.addEventListener('click', e => {
    if (e.target.closest('a')) {
      nav.classList.remove('open');
      burger.classList.remove('open');
      burger.setAttribute('aria-expanded', 'false');
    }
  });
  const langBtn = $('#langBtn'), langMenu = $('#langMenu');
  langBtn.addEventListener('click', e => {
    e.stopPropagation();
    const open = langMenu.classList.toggle('open');
    langBtn.setAttribute('aria-expanded', open);
  });
  document.addEventListener('click', e => {
    if (!e.target.closest('.lang')) {
      langMenu.classList.remove('open');
      langBtn.setAttribute('aria-expanded', 'false');
    }
  });
  langMenu.addEventListener('click', e => {
    const b = e.target.closest('[data-lang]');
    if (b) { setLang(b.dataset.lang); langMenu.classList.remove('open'); langBtn.setAttribute('aria-expanded', 'false'); }
  });
  const goCatalog = () => $('#katalog').scrollIntoView({behavior: REDUCED ? 'auto' : 'smooth'});
  $('#heroSearch').addEventListener('submit', e => {
    e.preventDefault();
    state.q = $('#heroQ').value; state.page = 1;
    $('#q').value = state.q;
    $('#clearQ').classList.toggle('show', !!state.q);
    renderResults(); goCatalog();
  });
  $$('.h-chip').forEach(ch => ch.addEventListener('click', () => {
    state.q = ch.dataset.q; state.page = 1;
    $('#heroQ').value = state.q; $('#q').value = state.q;
    $('#clearQ').classList.add('show');
    renderResults(); goCatalog();
  }));
  let deb;
  $('#q').addEventListener('input', e => {
    clearTimeout(deb);
    deb = setTimeout(() => {
      state.q = e.target.value; state.page = 1;
      $('#clearQ').classList.toggle('show', !!state.q);
      renderResults();
    }, 150);
  });
  $('#clearQ').addEventListener('click', () => {
    state.q = ''; $('#q').value = ''; $('#heroQ').value = '';
    $('#clearQ').classList.remove('show');
    state.page = 1; renderResults();
  });
  [['fOp','op'],['fCat','cat'],['fStatus','status'],['fPrice','price'],['fSort','sort']].forEach(([id, key]) => {
    $('#' + id).addEventListener('change', e => {
      state[key] = e.target.value; state.page = 1; renderResults();
    });
  });
  $('#resetBtn').addEventListener('click', () => {
    state.q = ''; state.op = ''; state.cat = ''; state.status = ''; state.price = ''; state.sort = 'new'; state.page = 1;
    $('#q').value = ''; $('#heroQ').value = '';
    $('#clearQ').classList.remove('show');
    renderSelects(); renderResults();
  });
  $('#loadMore').addEventListener('click', () => { state.page++; renderResults(); });
  document.addEventListener('click', e => {
    const cp = e.target.closest('[data-copy]');
    if (cp) { copyText(cp.dataset.copy); return; }
    const dt = e.target.closest('[data-detail]');
    if (dt) { openModal(+dt.dataset.detail); return; }
    const fc = e.target.closest('.f-cat');
    if (fc) {
      state.cat = fc.dataset.cat; state.page = 1;
      renderSelects(); renderResults(); goCatalog();
    }
    const cc = e.target.closest('.cat-card');
    if (cc) {
      state.cat = cc.dataset.cat; state.page = 1;
      renderSelects(); renderResults(); goCatalog();
    }
  });
  $('#modalClose').addEventListener('click', closeModal);
  $('#modalOverlay').addEventListener('click', closeModal);
  document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });
  $('#mCopy').addEventListener('click', () => { if (modalId) copyText(fnum(INDEX.find(v => v.id === modalId).n)); });
  $('#faqList').addEventListener('click', e => {
    const b = e.target.closest('.acc-btn');
    if (!b) return;
    const it = b.parentElement;
    const open = it.classList.toggle('open');
    b.setAttribute('aria-expanded', open);
    const body = it.querySelector('.acc-body');
    body.style.maxHeight = open ? body.scrollHeight + 'px' : '0';
  });
  // scrollspy
  const spy = new IntersectionObserver(entries => {
    entries.forEach(en => {
      if (en.isIntersecting) {
        $$('.nav a').forEach(a => a.classList.toggle('active', a.getAttribute('href') === '#' + en.target.id));
      }
    });
  }, {rootMargin: '-40% 0px -55% 0px'});
  ['beranda','katalog','kategori','cara','faq','artikel','kontak'].forEach(id => {
    const el = document.getElementById(id);
    if (el) spy.observe(el);
  });
}
/* ================= reveal & counters ================= */
function initFx(){
  const io = new IntersectionObserver(entries => {
    entries.forEach(en => {
      if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
    });
  }, {threshold: .12});
  $$('.reveal').forEach(el => io.observe(el));
  const cio = new IntersectionObserver(entries => {
    entries.forEach(en => {
      if (!en.isIntersecting) return;
      cio.unobserve(en.target);
      const el = en.target, target = +el.dataset.val, dur = 1100, st = performance.now();
      if (REDUCED) { el.textContent = fmtInt(target); return; }
      (function step(now){
        const p = Math.min(1, (now - st) / dur);
        el.textContent = fmtInt(Math.round(target * (1 - Math.pow(1 - p, 3))));
        if (p < 1) requestAnimationFrame(step);
      })(st);
    });
  }, {threshold: .4});
  ['stTotal','stAvail','stOp','stCat'].forEach(id => cio.observe($('#' + id)));
}
/* ================= starfield canvas ================= */
(function(){
  const cv = $('#stars');
  if (!cv) return;
  const ctx = cv.getContext('2d');
  const dpr = Math.min(window.devicePixelRatio || 1, 2);
  let w, h, stars = [], met = null, raf = null, ts = 0;
  function resize(){
    const r = cv.parentElement.getBoundingClientRect();
    w = r.width; h = r.height;
    cv.width = w * dpr; cv.height = h * dpr;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    const n = Math.min(150, Math.round(w * h / 9000));
    stars = Array.from({length: n}, () => ({
      x: Math.random() * w, y: Math.random() * h,
      r: Math.random() * 1.3 + .3, p: Math.random() * Math.PI * 2,
      s: .4 + Math.random() * 1.2, g: Math.random() < .18
    }));
  }
  function draw(){
    ctx.clearRect(0, 0, w, h);
    for (const st of stars) {
      const a = .25 + .55 * Math.abs(Math.sin(ts * .012 * st.s + st.p));
      ctx.beginPath();
      ctx.arc(st.x, st.y, st.r, 0, 7);
      ctx.fillStyle = st.g ? `rgba(243,217,139,${a})` : `rgba(214,222,246,${a * .9})`;
      ctx.fill();
    }
    if (met) {
      met.x += met.vx; met.y += met.vy; met.life--;
      ctx.beginPath();
      ctx.moveTo(met.x, met.y);
      ctx.lineTo(met.x - met.vx * 6, met.y - met.vy * 6);
      ctx.strokeStyle = 'rgba(243,217,139,.6)';
      ctx.lineWidth = 1.2;
      ctx.stroke();
      if (met.life <= 0 || met.x > w + 40) met = null;
    } else if (Math.random() < .004) {
      met = {x: Math.random() * w * .7, y: Math.random() * h * .4, vx: 3 + Math.random() * 3, vy: 1.4 + Math.random(), life: 60};
    }
  }
  function loop(){ ts++; draw(); raf = requestAnimationFrame(loop); }
  resize();
  window.addEventListener('resize', resize);
  if (REDUCED) { ts = 1; draw(); return; }
  loop();
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) { cancelAnimationFrame(raf); raf = null; }
    else if (!raf) loop();
  });
})();
/* ================= init ================= */
function renderAll(){
  renderSelects(); renderCats(); renderFeatured(); renderLatest();
  renderResults(); renderSteps(); renderAdv(); renderFaq(); renderArts(); renderSample();
}
renderAll();
renderStats();
applyI18n();
buildLangMenu();
bindEvents();
updateUpdated();
initFx();
</script>
</body>
</html>
