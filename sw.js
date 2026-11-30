/* SEMESTA PERDANA — Service Worker v10.0.0 "AMETHIS IMPERIUM"
   Prinsip: halaman (HTML) SELALU network-first → deploy baru langsung tampil,
   tidak ada lagi halaman basi yang membuat toggle tema / widget WA / fitur
   baru "tidak jalan" di browser lama. Aset berversi (?v=N) → stale-while-
   revalidate. Cache lama dihapus saat activate. Tidak pernah cache: /admin,
   /api, sitemap, dan apa pun dengan query selain ?v=. */
const BUILD = 'sp-v10.0.0';
const SHELL = [BUILD + '-pages', BUILD + '-assets', BUILD + '-offline'];

self.addEventListener('install', function (e) {
  e.waitUntil(caches.open(BUILD + '-offline').then(function (c) {
    return c.addAll(['/offline.html']).catch(function () {});
  }));
  self.skipWaiting();
});

self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (keys) {
    return Promise.all(keys.filter(function (k) {
      return !SHELL.some(function (s) { return k === s; });
    }).map(function (k) { return caches.delete(k); }));
  }).then(function () { return self.clients.claim(); }));
});

self.addEventListener('fetch', function (e) {
  const url = new URL(e.request.url);
  if (e.request.method !== 'GET' || url.origin !== location.origin) return;
  const p = url.pathname;
  /* jalur yang TIDAK PERNAH diintersepsi */
  if (p.startsWith('/admin') || p.startsWith('/cms') || p.startsWith('/api/') || p.includes('sitemap') ||
      p === '/robots.txt' || p.startsWith('/database/')) return;

  /* halaman & navigasi → network-first, fallback cache, lalu offline.html */
  if (e.request.mode === 'navigate' || (e.request.headers.get('accept') || '').includes('text/html')) {
    e.respondWith(
      fetch(e.request).then(function (res) {
        const copy = res.clone();
        caches.open(BUILD + '-pages').then(function (c) { c.put(e.request, copy); });
        return res;
      }).catch(function () {
        return caches.match(e.request).then(function (hit) {
          return hit || caches.match('/offline.html');
        });
      })
    );
    return;
  }

  /* aset berversi (?v=) → stale-while-revalidate */
  if (p.startsWith('/assets/') && url.search.indexOf('v=') !== -1) {
    e.respondWith(
      caches.open(BUILD + '-assets').then(function (c) {
        return c.match(e.request).then(function (hit) {
          const net = fetch(e.request).then(function (res) {
            if (res.ok) c.put(e.request, res.clone());
            return res;
          }).catch(function () { return hit; });
          return hit || net;
        });
      })
    );
  }
});
