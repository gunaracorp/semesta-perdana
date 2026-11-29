/**
 * Probe v6.5.1 — verifikasi meta google-site-verification tercetak di HTML.
 * Render index.php + faq.php + 1 halaman detail via PHP 8.2 wasm,
 * lalu grep meta persis sesuai kode Search Console milik pemilik.
 */
import { PHP, PHPRequestHandler, loadPHPRuntime } from '@php-wasm/universal';
import * as loaderMod from './node_modules/@php-wasm/node-8-2/asyncify/php_8_2.js';
import fs from 'node:fs';
import path from 'node:path';

const SRC = '/home/z/my-project/semesta-perdana/semesta-perdana-php';
const DOCROOT = '/var/www';
const KODE = 'DHT7aoEmLtKNJ1RwCZ8BcqE4Kqtt4Ph698Lo0Mpbyjs';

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
/* Patch config HANYA di FS wasm: dataset CSV untuk pratinjau (repo tetap mysql) */
php.writeFile(DOCROOT + '/config.php',
  fs.readFileSync(path.join(SRC, 'config.php'), 'utf8')
    .replace("'storage' => 'mysql'", "'storage' => 'csv'"));
const handler = new PHPRequestHandler({ php, documentRoot: DOCROOT, absoluteUrl: 'http://localhost/',
  getFileNotFoundAction: () => ({ type: 'internal-redirect', uri: '/index.php' }) });

let gagal = 0;
for (const url of ['/index.php', '/faq', '/tentang', '/katalog']) {
  const res = await handler.request({ url });
  const html = typeof res.text === 'function' ? res.text() : res.text;
  const ada = html.includes(`<meta name="google-site-verification" content="${KODE}"`);
  const ver = (html.match(/data-versi="([^"]+)"/) || [])[1] || (html.match(/v6\.\d+\.\d+/) || [])[0];
  console.log(`${url} → ${res.httpStatusCode} | meta verifikasi: ${ada ? 'ADA ✓' : 'TIDAK ADA ✗'} | versi: ${ver || '(tidak terdeteksi)'}`);
  if (!ada) gagal++;
  // tampilkan baris meta apa adanya untuk bukti
  const baris = html.split('\n').find(l => l.includes('google-site-verification'));
  if (url === '/index.php') console.log('baris meta:', baris ? baris.trim() : '(kosong)');
}
process.exit(gagal ? 1 : 0);
