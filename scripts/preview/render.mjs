/**
 * SEMESTA PERDANA — static preview renderer
 * Render seluruh situs PHP (PHP 8.2 wasm) menjadi situs statis offline:
 * - semua route publik + pagination
 * - halaman detail SEMUA nomor pada dataset aktif
 * - rewrite link internal → file .html relatif (bisa diklik tanpa server)
 * Output: /home/z/my-project/download/preview-semesta-perdana/
 */
import { PHP, PHPRequestHandler, loadPHPRuntime } from '@php-wasm/universal';
import * as loaderMod from './node_modules/@php-wasm/node-8-2/asyncify/php_8_2.js';
import fs from 'node:fs';
import path from 'node:path';

const SRC = '/home/z/my-project/semesta-perdana/semesta-perdana-php';
const OUT = '/home/z/my-project/download/preview-semesta-perdana';
const DOCROOT = '/var/www';
const HOST = 'http://localhost';

/* ---------- baca dataset aktif (untuk daftar URL nomor) ---------- */
const csv = fs.readFileSync(path.join(SRC, 'data/numbers.csv'), 'utf8').trim().split('\n').slice(1);
const nums = csv.map(l => {
  const [id, n] = l.split(',');
  const d = n.replace(/\D/g, '');
  const slug = d.length === 12 ? `${d.slice(0,4)}-${d.slice(4,8)}-${d.slice(8)}`
             : d.length === 11 ? `${d.slice(0,4)}-${d.slice(4,7)}-${d.slice(7)}`
             : d.replace(/(\d{4})(?=\d)/g, '$1-');
  return { id, d, slug };
});
console.log('nomor:', nums.length);

/* ---------- siapkan PHP + FS wasm ---------- */
const rid = await loadPHPRuntime(loaderMod, { phpWasmAsyncMode: 'asyncify' });
const php = new PHP(rid);
php.mkdirTree(DOCROOT);
function walk(dir, base = '') {
  let out = [];
  for (const e of fs.readdirSync(dir, { withFileTypes: true })) {
    const rel = base ? base + '/' + e.name : e.name;
    if (e.isDirectory()) out = out.concat(walk(path.join(dir, e.name), rel));
    else out.push(rel);
  }
  return out;
}
for (const rel of walk(SRC)) {
  const p = DOCROOT + '/' + rel;
  php.mkdirTree(path.dirname(p));
  php.writeFile(p, fs.readFileSync(path.join(SRC, rel)));
}
/* Pratinjau memakai dataset CSV — MySQL hanya ada di hosting. Patch config
   HANYA di dalam FS wasm (repo tidak tersentuh), agar render tidak mencoba
   membuka socket database yang tidak tersedia di sandbox. */
php.writeFile(DOCROOT + '/config.php',
  fs.readFileSync(path.join(SRC, 'config.php'), 'utf8')
    .replace("'storage' => 'mysql'", "'storage' => 'csv'"));
const handler = new PHPRequestHandler({
  php, documentRoot: DOCROOT, absoluteUrl: HOST + '/',
  getFileNotFoundAction: () => ({ type: 'internal-redirect', uri: '/index.php' }),
});

/* ---------- helper render + rewrite ---------- */
const BANNER = `
<style>.sp-prev{position:fixed;bottom:12px;right:12px;z-index:99999;background:#1c1917;color:#fbbf24;border:1px solid #44403c;border-radius:999px;padding:8px 14px;font:600 12px system-ui,sans-serif;box-shadow:0 4px 14px rgba(0,0,0,.4);cursor:pointer;opacity:.92}</style>
<div class="sp-prev" onclick="this.remove()">🔍 PRATINJAU STATIS — pencarian, filter & ganti bahasa aktif di versi hosting PHP</div>
<script>document.addEventListener('submit',e=>{e.preventDefault();alert('Form pencarian aktif di versi online (hosting PHP). Ini pratinjau statis.');},true);</script>`;

function relFor(outRel) {
  const depth = outRel.split('/').length - 1;
  return depth ? '../'.repeat(depth) : '';
}
function mapHref(raw, rel) {
  let u = raw;
  if (u.startsWith(HOST)) u = u.slice(HOST.length); // path absolut
  if (!u.startsWith('/')) return raw;               // external/anchor biarkan
  // pisahkan path & query
  const qIdx = u.indexOf('?');
  let pathPart = qIdx === -1 ? u : u.slice(0, qIdx);
  const qs = new URLSearchParams(qIdx === -1 ? '' : u.slice(qIdx + 1));
  const page = parseInt(qs.get('page') || '1', 10);
  const R = (t) => rel + t;
  if (pathPart === '/' || pathPart === '') return R('index.html');
  let m;
  if ((m = pathPart.match(/^\/katalog$/))) return R(page > 1 ? `katalog-p${page}.html` : 'katalog.html');
  if ((m = pathPart.match(/^\/kategori\/([a-z0-9\-]+)$/))) return R(m[1] === 'index' ? 'kategori/index.html' : `kategori/${m[1]}${page > 1 ? `-p${page}` : ''}.html`);
  if ((m = pathPart.match(/^\/operator\/([a-z0-9\-]+)$/))) return R(`operator/${m[1]}${page > 1 ? `-p${page}` : ''}.html`);
  if ((m = pathPart.match(/^\/nomor\/(\d+)(?:\/[a-z0-9\-]+)?$/))) return R(`nomor/${m[1]}.html`);
  if ((m = pathPart.match(/^\/artikel\/([a-z0-9\-]+)$/))) return R(`artikel/${m[1]}.html`);
  if (pathPart === '/artikel') return R('artikel/index.html');
  if ((m = pathPart.match(/^\/(cara-pembelian|tentang|faq|kontak)$/))) return R(`${m[1]}.html`);
  // file statis (css/js/img/font) → relatif apa adanya (buang query)
  if (/\.(css|js|png|jpe?g|webp|gif|svg|ico|woff2?|ttf|map)$/.test(pathPart)) return R(pathPart.slice(1));
  if (pathPart === '/sitemap.xml' || pathPart === '/robots.txt') return '#';
  return '#';
}
function rewrite(html, rel) {
  // href & action berbasis host → file relatif
  html = html.replace(/(href|action)="([^"]*)"/g, (all, attr, val) => {
    const mapped = (val.startsWith(HOST) || val.startsWith('/')) ? mapHref(val, rel) : val;
    return `${attr}="${mapped}"`;
  });
  // sisa referensi absolut (JSON-LD sudah canonical; sini hanya assets bila lolos)
  html = html.replace(new RegExp(`${HOST}/assets/`, 'g'), rel + 'assets/');
  // injeksi banner pratinjau sebelum </body>
  html = html.replace('</body>', BANNER + '\n</body>');
  return html;
}

const jobs = []; // {url, out}
function add(url, out) { jobs.push({ url, out }); }

/* daftar halaman statis */
add('/', 'index.html');
add('/cara-pembelian', 'cara-pembelian.html');
add('/tentang', 'tentang.html');
add('/faq', 'faq.html');
add('/kontak', 'kontak.html');
add('/artikel', 'artikel/index.html');
for (const s of ['apa-itu-nomor-cantik', 'memilih-nomor-untuk-bisnis', 'rahasia-ekor-88'])
  add(`/artikel/${s}`, `artikel/${s}.html`);
/* semua halaman nomor */
for (const n of nums) add(`/nomor/${n.id}/${n.slug}`, `nomor/${n.id}.html`);

/* ---------- render utama ---------- */
fs.rmSync(OUT, { recursive: true, force: true });
fs.mkdirSync(OUT, { recursive: true });
fs.cpSync(path.join(SRC, 'assets'), path.join(OUT, 'assets'), { recursive: true });

let done = 0, fail = [];
const SP_SLEEP = 265; /* v6.5.0: hormati rate limiter produksi (240 hal./menit) */
const sp_wait = (ms) => new Promise((r) => setTimeout(r, ms));
async function render(job) {
  await sp_wait(SP_SLEEP);
  const res = await handler.request({ url: job.url });
  if (res.httpStatusCode !== 200) { fail.push(`${job.url} → ${res.httpStatusCode}`); return; }
  const rel = relFor(job.out);
  const html = rewrite(res.text, rel);
  const fp = path.join(OUT, job.out);
  fs.mkdirSync(path.dirname(fp), { recursive: true });
  fs.writeFileSync(fp, html);
  done++;
}
function maxPageFrom(html) {
  const pages = [...html.matchAll(/page=(\d+)/g)].map(m => parseInt(m[1], 10));
  return pages.length ? Math.max(...pages) : 1;
}
const CATS = ['kembar', 'pasangan', 'berurutan', 'ekor-88', 'ekor-00', 'pola-ab-ab', 'pola-aa-bb', 'pola-ab-ba', 'tahun', 'simetris'];
const OPS = ['telkomsel', 'xl', 'axis', 'indosat', 'tri', 'smartfren'];

/* fase 1: page 1 dari katalog/kategori/operator → deteksi total halaman (dari HTML MENTAH) */
for (const j of [ { u: '/katalog', o: 'katalog.html' },
  ...CATS.map(c => ({ u: `/kategori/${c}`, o: `kategori/${c}.html` })),
  ...OPS.map(o => ({ u: `/operator/${o}`, o: `operator/${o}.html` })) ]) {
  await sp_wait(SP_SLEEP);
  const res = await handler.request({ url: j.u });
  if (res.httpStatusCode !== 200) { fail.push(`${j.u} → ${res.httpStatusCode}`); continue; }
  const mp = maxPageFrom(res.text);
  const rel = relFor(j.o);
  fs.mkdirSync(path.join(OUT, path.dirname(j.o) || '.'), { recursive: true });
  fs.writeFileSync(path.join(OUT, j.o), rewrite(res.text, rel));
  done++;
  for (let p = 2; p <= mp; p++) {
    const base = j.o.replace('.html', '');
    add(j.u + `?page=${p}`, `${base}-p${p}.html`);
  }
  console.log(`${j.u} → ${mp} halaman`);
}
/* fase 2: render semua job tersisa */
for (const j of jobs) await render(j);
console.log(`SELESAI: ${done} halaman, gagal: ${fail.length}`);
if (fail.length) console.log(fail.slice(0, 10).join('\n'));
