<?php
/* Endpoint: GET /sw.js — v4.59.0 Hari 59 (service worker PWA dasar)
   Cache-first utk aset statis; network-first utk halaman dgn fallback offline.
   Versi cache diikat ke app_version → rilis baru otomatis membarui cache. */
header('Content-Type: application/javascript; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
$V = htmlspecialchars($CFG['app_version'] ?? '4.59.0');
?>
/* Service worker SEMESTA PERDANA — v<?= $V ?> (Worklog 99 Hari 59) */
const CACHE = 'sp-<?= $V ?>';
const PRECACHE = [
  '/offline',
  '/assets/css/style.css',
  '/assets/js/main.js',
  '/assets/manifest.webmanifest',
  '/assets/img/icon-192.png',
  '/assets/img/icon-512.png'
];
self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll(PRECACHE)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((keys) =>
    Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k)))
  ).then(() => self.clients.claim()));
});
self.addEventListener('fetch', (e) => {
  const url = new URL(e.request.url);
  if (e.request.method !== 'GET' || url.origin !== self.location.origin) return;
  /* API/feed selalu network (data harus segar) */
  if (url.pathname.startsWith('/api/') || url.pathname.startsWith('/feed.')) return;
  const isStatic = /\.(css|js|png|jpg|svg|webmanifest|ico)$/.test(url.pathname);
  if (isStatic) {
    e.respondWith(caches.match(e.request).then((hit) => hit || fetch(e.request).then((res) => {
      const copy = res.clone();
      caches.open(CACHE).then((c) => c.put(e.request, copy));
      return res;
    })));
    return;
  }
  /* halaman: network-first, fallback cache, terakhir offline */
  e.respondWith(fetch(e.request).then((res) => {
    const copy = res.clone();
    caches.open(CACHE).then((c) => c.put(e.request, copy));
    return res;
  }).catch(() => caches.match(e.request).then((hit) => hit || caches.match('/offline'))));
});
