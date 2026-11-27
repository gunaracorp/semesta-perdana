import { PHP, PHPRequestHandler, loadPHPRuntime } from '@php-wasm/universal';
import * as loaderMod from '/tmp/php-wasm/node_modules/@php-wasm/node-8-2/asyncify/php_8_2.js';
const rid = await loadPHPRuntime(loaderMod, { phpWasmAsyncMode: 'asyncify' });
const php = new PHP(rid);
php.mkdirTree('/var/www');
php.writeFile('/var/www/t.php', '<?php echo "HALO ".PHP_VERSION." ".php_sapi_name();');
const handler = new PHPRequestHandler({ php, documentRoot: '/var/www', absoluteUrl: 'http://localhost/' });
const res = await handler.request({ url: '/t.php' });
console.log('status', res.httpStatusCode, '→', res.text);
