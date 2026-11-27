/* ================= helpers ================= */
const $ = s => document.querySelector(s);
const $$ = s => Array.from(document.querySelectorAll(s));
const LANGS = [
  {c:'id', n:'Bahasa Indonesia'}, {c:'en', n:'English'}, {c:'zh', n:'中文'},
  {c:'ja', n:'日本語'}, {c:'ko', n:'한국어'}, {c:'ms', n:'Bahasa Melayu'},
  {c:'ar', n:'العربية'}, {c:'hi', n:'हिन्दी'}, {c:'es', n:'Español'}, {c:'th', n:'ไทย'}
];
const LOCALES = {id:'id-ID', en:'en-US', zh:'zh-CN', ja:'ja-JP', ko:'ko-KR', ms:'ms-MY', ar:'ar', hi:'hi-IN', es:'es-ES', th:'th-TH'};
let LANG = 'id';
try { const s = localStorage.getItem('sp_lang'); if (s && SPI18N[s]) LANG = s; } catch(e) {}
const REDUCED = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function t(key, vars){
  const d = SPI18N[LANG] || SPI18N.id;
  let v = (d[key] !== undefined) ? d[key] : SPI18N.id[key];
  if (v === undefined) return key;
  if (vars) for (const p in vars) v = v.split('{' + p + '}').join(vars[p]);
  return v;
}
function loc(){ return LOCALES[LANG] || 'id-ID'; }
function tfmt(n){
  try { return new Intl.NumberFormat(loc(), {style:'currency', currency:'IDR', maximumFractionDigits:0, minimumFractionDigits:0}).format(n); }
  catch(e){ return 'Rp ' + new Intl.NumberFormat('id-ID').format(n); }
}
function fmtInt(n){ try { return new Intl.NumberFormat(loc()).format(n); } catch(e){ return String(n); } }
function fcompact(n){ try { return new Intl.NumberFormat(loc(), {notation:'compact', maximumFractionDigits:1}).format(n); } catch(e){ return String(n); } }
function fdate(ts){ try { return new Intl.DateTimeFormat(loc(), {day:'numeric', month:'short', year:'numeric'}).format(ts); } catch(e){ return new Date(ts).toLocaleDateString(); } }
function fdatetime(ts){ try { return new Intl.DateTimeFormat(loc(), {day:'numeric', month:'short', year:'numeric', hour:'2-digit', minute:'2-digit'}).format(ts); } catch(e){ return new Date(ts).toLocaleString(); } }
function fnum(n){
  if (n.length === 12) return n.slice(0,4) + ' ' + n.slice(4,8) + ' ' + n.slice(8);
  if (n.length === 11) return n.slice(0,4) + ' ' + n.slice(4,7) + ' ' + n.slice(7);
  return n.replace(/(\d{4})(?=\d)/g, '$1 ');
}
/* ================= pattern engine (auto-tagging, nomor asli tidak diubah) ================= */
function maxRun(s){
  let best = {d:s[0], len:1}, cur = 1;
  for (let i=1;i<s.length;i++){
    if (s[i] === s[i-1]) { cur++; if (cur > best.len) best = {d:s[i], len:cur}; }
    else cur = 1;
  }
  return best;
}
function serialDir(s, i, len){
  let asc = true, desc = true;
  for (let k=i+1;k<i+len;k++){
    if (+s[k] !== +s[k-1] + 1) asc = false;
    if (+s[k] !== +s[k-1] - 1) desc = false;
  }
  return asc ? 'asc' : (desc ? 'desc' : null);
}
function isPalin(s){ for (let i=0, j=s.length-1; i<j; i++, j--) if (s[i] !== s[j]) return false; return true; }
function analyze(num){
  const chips = [], cats = [];
  const add = (c, cat) => { if (!chips.includes(c)) chips.push(c); if (cat && !cats.includes(cat)) cats.push(cat); };
  const run = maxRun(num);
  if (run.len >= 2) add(run.d + '×' + run.len, 'kembar');
  const pas = k => num.slice(-k) === num.slice(-2*k, -k);
  if (pas(4)) add('PASANGAN ×4', 'pasangan');
  else if (pas(3)) add('ABC ABC', 'pasangan');
  else if (pas(2)) add('PASANGAN ×2', 'pasangan');
  const l4 = num.slice(-4), l6 = num.slice(-6);
  const [a,b,c,d] = l4;
  if (l6[0]===l6[2] && l6[2]===l6[4] && l6[1]===l6[3] && l6[3]===l6[5] && l6[0]!==l6[1]) { add('AB AB AB', 'abab'); }
  else if (a===b && c===d && b!==c) add('AA BB', 'aabb');
  else if (a===c && b===d && a!==b) add('AB AB', 'abab');
  else if (a===d && b===c && a!==b) add('AB BA', 'abba');
  for (let i = Math.max(0, num.length-8); i < num.length-3; i++){
    const dir = serialDir(num, i, 4);
    if (dir) { add(dir === 'asc' ? '1234 ↑' : '4321 ↓', 'berurutan'); break; }
  }
  const y = parseInt(num.slice(-4), 10);
  if (y >= 1950 && y <= 2035) add('TAHUN ' + y, 'tahun');
  if (num.endsWith('88')) add('EKOR 88', 'ekor88');
  else if (num.endsWith('00')) add('EKOR 00', 'ekor00');
  if (isPalin(l6) && !cats.includes('abab') && !cats.includes('pasangan')) add('SIMETRIS', 'simetris');
  return {chips, cats, primary: ['pasangan','abab','aabb','abba','berurutan','tahun','ekor88','ekor00','simetris','kembar'].find(p => cats.includes(p)) || null};
}
/* ================= index (nomor disimpan sebagai string) ================= */
const INDEX = NUMBERS.map((x, i) => {
  const a = analyze(x.n);
  return { id: i+1, n: x.n, p: x.p, op: detectOperator(x.n),
    status: x.s || 'AVAILABLE', added: Date.now() - x.d * 86400000,
    cats: a.cats, chips: a.chips, primary: a.primary };
});
const STATS = {
  total: INDEX.length,
  avail: INDEX.filter(x => x.status === 'AVAILABLE').length,
  ops: new Set(INDEX.map(x => x.op)).size,
  cats: new Set(INDEX.flatMap(x => x.cats)).size
};
const CARD_CATS = ['kembar','pasangan','berurutan','ekor88','ekor00','abab','aabb','abba','tahun','simetris'];
const CAT_CODE = {kembar:'×2', pasangan:'ABCD ABCD', berurutan:'1234 ↑', ekor88:'×88', ekor00:'×00', abab:'AB AB', aabb:'AA BB', abba:'AB BA', tahun:'20XX', simetris:'AB BA AB'};
function catLabel(id){ return id ? t('cat_' + id) : '—'; }
/* ================= search engine ================= */
function makeMatcher(raw){
  let q = (raw || '').replace(/[\s\-\.]/g, '');
  if (!q) return null;
  const digits = q.replace(/\*/g, '');
  if (!digits || !/\d/.test(digits)) return null;
  const lead = q.startsWith('*'), trail = q.endsWith('*');
  if (lead && trail) return n => n.includes(digits);
  if (lead) return n => n.endsWith(digits);
  if (trail) return n => n.startsWith(digits);
  return n => n.includes(digits);
}
const state = { q:'', op:'', cat:'', status:'', price:'', sort:'new', page:1 };
function filtered(){
  let list = INDEX.filter(x => x.status !== 'HIDDEN');
  const m = makeMatcher(state.q);
  if (m) list = list.filter(x => m(x.n));
  if (state.op) list = list.filter(x => x.op === state.op);
  if (state.cat) list = list.filter(x => x.cats.includes(state.cat));
  if (state.status) list = list.filter(x => x.status === state.status);
  if (state.price !== '') {
    const r = CONFIG.priceRanges[+state.price];
    if (r) list = list.filter(x => (!r.min || x.p >= r.min) && (!r.max || x.p < r.max));
  }
  if (state.sort === 'asc') list.sort((a,b) => a.p - b.p);
  else if (state.sort === 'desc') list.sort((a,b) => b.p - a.p);
  else list.sort((a,b) => b.added - a.added);
  return list;
}
