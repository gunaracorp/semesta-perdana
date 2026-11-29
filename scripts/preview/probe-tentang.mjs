import { PHP, PHPRequestHandler, loadPHPRuntime } from '@php-wasm/universal';
import * as loaderMod from '/tmp/php-wasm/node_modules/@php-wasm/node-8-2/asyncify/php_8_2.js';
import fs from 'node:fs'; import path from 'node:path';
const SRC = process.argv[2] || '/home/z/my-project/semesta-perdana/semesta-perdana-php';
const DOCROOT = '/var/www';
const rid = await loadPHPRuntime(loaderMod, { phpWasmAsyncMode: 'asyncify' });
const php = new PHP(rid);
php.mkdirTree(DOCROOT);
function walk(dir, base = '') { let out = [];
  for (const e of fs.readdirSync(dir, { withFileTypes: true })) {
    const rel = base ? base + '/' + e.name : e.name;
    if (e.isDirectory()) out = out.concat(walk(path.join(dir, e.name), rel)); else out.push(rel); }
  return out; }
for (const rel of walk(SRC)) { const p = DOCROOT + '/' + rel;
  php.mkdirTree(path.dirname(p)); php.writeFile(p, fs.readFileSync(path.join(SRC, rel))); }
php.mkdirTree('/var/www/data/tmp'); php.writeFile('/var/www/data/tmp/.keep', 'x');
const handler = new PHPRequestHandler({ php, documentRoot: DOCROOT, absoluteUrl: 'http://localhost/',
  getFileNotFoundAction: () => ({ type: 'internal-redirect', uri: '/index.php' }) });
const res = await handler.request({ url: '/tentang' });
console.log('STATUS:', res.httpStatusCode);
if (res.errors && res.errors.length) console.log('PHP ERRORS:', JSON.stringify(res.errors, null, 1));
console.log(res.text.slice(-2500));
