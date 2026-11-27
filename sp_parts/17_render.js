/* ================= render ================= */
function waLink(x){
  const txt = t('wa_text').split('{n}').join(fnum(x.n)).split('{p}').join(tfmt(x.p));
  return 'https://wa.me/' + CONFIG.waAdmin + '?text=' + encodeURIComponent(txt);
}
function statusClass(s){ return 'st-' + s.toLowerCase(); }
function statusLabel(s){ return t('status_' + s.toLowerCase()); }
function cardHTML(x, extra){
  return `<article class="num-card ${extra || ''}">
    <div class="nc-top"><span class="op-chip">${x.op}</span><span class="status-chip ${statusClass(x.status)}">${statusLabel(x.status)}</span></div>
    <div class="num">${fnum(x.n)}</div>
    <div class="pat">${x.chips.slice(0,3).map(c => `<span class="p-chip">${c}</span>`).join('')}</div>
    <div class="price-row"><div><div class="price-lbl">${t('f_price')}</div><div class="price">${tfmt(x.p)}</div></div></div>
    <div class="nc-actions">
      <a class="btn btn-gold btn-sm" href="${waLink(x)}" target="_blank" rel="noopener">${t('card_wa')}</a>
      <button class="btn btn-ghost btn-sm" type="button" data-copy="${x.n}" aria-label="${t('card_copy')}">${t('card_copy')}</button>
      <button class="btn btn-ghost btn-sm" type="button" data-detail="${x.id}" aria-label="${fnum(x.n)}">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
      </button>
    </div>
  </article>`;
}
function renderCats(){
  const html = CARD_CATS.map(c => {
    const n = INDEX.filter(x => x.status === 'AVAILABLE' && x.cats.includes(c)).length;
    return `<button type="button" class="cat-card" data-cat="${c}">
      <div class="cat-code">${CAT_CODE[c]}</div>
      <div class="cat-name">${t('cat_' + c)}</div>
      <div class="cat-count">${t('cat_count', {n})}</div>
    </button>`;
  }).join('');
  $('#catGrid').innerHTML = html;
}
function renderFeatured(){
  const list = INDEX.filter(x => x.status === 'AVAILABLE').sort((a,b) => b.p - a.p).slice(0, 8);
  $('#featGrid').innerHTML = list.map((x,i) => cardHTML(x, i === 0 ? 'shine' : '')).join('');
}
function renderLatest(){
  const list = INDEX.slice().sort((a,b) => b.added - a.added).slice(0, 8);
  $('#latestGrid').innerHTML = list.map(x => cardHTML(x)).join('');
}
function renderResults(){
  const list = filtered();
  const shown = list.slice(0, state.page * CONFIG.perPage);
  $('#resGrid').innerHTML = shown.map(x => cardHTML(x)).join('');
  $('#resCount').innerHTML = list.length
    ? t('results_of', {a: shown.length, b: list.length})
    : '';
  $('#emptyBox').hidden = list.length > 0;
  $('#loadMore').style.display = shown.length < list.length ? '' : 'none';
}
function opt(v, label, sel){ return `<option value="${v}"${sel === v ? ' selected' : ''}>${label}</option>`; }
function renderSelects(){
  const ops = Array.from(new Set(INDEX.map(x => x.op)));
  $('#fOp').innerHTML = opt('', t('f_all_op'), state.op) + ops.map(o => opt(o, o, state.op)).join('');
  $('#fCat').innerHTML = opt('', t('f_all_cat'), state.cat) + CARD_CATS.map(c => opt(c, t('cat_' + c), state.cat)).join('');
  $('#fStatus').innerHTML = opt('', t('f_all_status'), state.status)
    + ['AVAILABLE','RESERVED','SOLD'].map(s => opt(s, statusLabel(s), state.status)).join('');
  $('#fPrice').innerHTML = opt('', t('f_all_price'), state.price) + CONFIG.priceRanges.map((r, i) => {
    let lbl;
    if (!r.min) lbl = t('price_below', {v: fcompact(r.max)});
    else if (!r.max) lbl = t('price_above', {v: fcompact(r.min)});
    else lbl = fcompact(r.min) + ' – ' + fcompact(r.max);
    return opt(String(i), lbl, state.price);
  }).join('');
  $('#fSort').innerHTML = opt('new', t('sort_new'), state.sort) + opt('asc', t('sort_asc'), state.sort) + opt('desc', t('sort_desc'), state.sort);
}
const ICONS = [
  '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l7 3v5c0 4.5-3 8-7 10-4-2-7-5.5-7-10V6z"/><path d="M9 12l2 2 4-4"/></svg>',
  '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13 2L5 13h5l-1 9 9-12h-6z"/></svg>',
  '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>',
  '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M18.5 16.5l.8 2.2 2.2.8-2.2.8-.8 2.2-.8-2.2-2.2-.8 2.2-.8z"/></svg>',
  '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg>',
  '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a8 8 0 1 0-3.1 6.3L21 20l-.8-3.2A8 8 0 0 0 21 12z"/><path d="M8.5 11.5h.01M12 11.5h.01M15.5 11.5h.01"/></svg>'
];
function renderSteps(){
  $('#stepGrid').innerHTML = t('steps').map((s, i) =>
    `<div class="step"><div class="step-n">0${i+1}</div><h3>${s.t}</h3><p>${s.d}</p></div>`).join('');
}
function renderAdv(){
  $('#advGrid').innerHTML = t('advs').map((a, i) =>
    `<div class="adv"><div class="adv-ic">${ICONS[i % ICONS.length]}</div><h3>${a.t}</h3><p>${a.d}</p></div>`).join('');
}
function renderFaq(){
  $('#faqList').innerHTML = t('faqs').map(f =>
    `<div class="acc-item">
      <button class="acc-btn" type="button" aria-expanded="false"><span>${f.q}</span><span class="acc-x" aria-hidden="true"></span></button>
      <div class="acc-body"><p>${f.a}</p></div>
    </div>`).join('');
}
function renderArts(){
  $('#artGrid').innerHTML = t('arts').map(a =>
    `<article class="art-card"><span class="art-tag">${t('art_kicker')}</span><h3>${a.t}</h3><p>${a.e}</p></article>`).join('');
}
function renderSample(){
  const x = INDEX[0];
  $('#scOp').textContent = x.op;
  const st = $('#scStatus');
  st.className = 'status-chip ' + statusClass(x.status);
  st.textContent = statusLabel(x.status);
  $('#scNum').textContent = fnum(x.n);
  $('#scPat').innerHTML = x.chips.slice(0,2).map(c => `<span class="p-chip">${c}</span>`).join('');
  $('#scPrice').textContent = tfmt(x.p);
}
function renderStats(){
  $('#stTotal').dataset.val = STATS.total;
  $('#stAvail').dataset.val = STATS.avail;
  $('#stOp').dataset.val = STATS.ops;
  $('#stCat').dataset.val = STATS.cats;
}
function restat(){
  [['#stTotal'],['#stAvail'],['#stOp'],['#stCat']].forEach(([id]) => {
    const el = $(id);
    if (el && el.dataset.val) el.textContent = fmtInt(+el.dataset.val);
  });
}
function updateUpdated(){
  $('#updatedAt').textContent = fdatetime(Date.now());
  const cw = $('#contactWa');
  cw.href = 'https://wa.me/' + CONFIG.waAdmin + '?text=' +
    encodeURIComponent(t('wa_text').split('{n}').join('…').split('{p}').join('…'));
}
