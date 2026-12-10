// BKtiroid service worker (SPEC §9.1, F36).
// - Pages are never cached: they hold health data. Without a network the cached
//   /offline page (no personal data) is shown instead.
// - Static files (/assets/…) are cached on first use; the cache name follows the
//   app version (registered as /sw.js?v=X.Y.Z), old caches are removed.
// - Web push notifications.
const VERSION = new URL(self.location.href).searchParams.get('v') || 'dev';
const CACHE = 'bktiroid-' + VERSION;
const PRECACHE = [
  '/offline',
  '/assets/css/fonts.css?v=' + VERSION,
  '/assets/css/tokens.css?v=' + VERSION,
  '/assets/css/app.css?v=' + VERSION,
  '/assets/icons/icon-192.png',
];

self.addEventListener('install', (event) => {
  event.waitUntil((async () => {
    const cache = await caches.open(CACHE);
    await cache.addAll(PRECACHE.map((url) => new Request(url, { cache: 'reload', credentials: 'same-origin' })));
    await self.skipWaiting();
  })());
});

self.addEventListener('activate', (event) => {
  event.waitUntil((async () => {
    const names = await caches.keys();
    await Promise.all(names.filter((n) => n.startsWith('bktiroid-') && n !== CACHE).map((n) => caches.delete(n)));
    await self.clients.claim();
  })());
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') {
    return;
  }
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) {
    return;
  }
  if (req.mode === 'navigate') {
    event.respondWith(fetch(req).catch(async () => (await caches.match('/offline')) || Response.error()));
    return;
  }
  if (url.pathname.startsWith('/assets/')) {
    event.respondWith((async () => {
      const cache = await caches.open(CACHE);
      const hit = await cache.match(req);
      if (hit) {
        return hit;
      }
      const res = await fetch(req);
      if (res.ok && res.type === 'basic') {
        cache.put(req, res.clone());
      }
      return res;
    })());
  }
});

self.addEventListener('push', (event) => {
  let data = {};
  try {
    data = event.data ? event.data.json() : {};
  } catch (e) {
    data = { title: 'BKtiroid', body: event.data ? event.data.text() : '' };
  }
  const url = typeof data.url === 'string' && data.url.startsWith('/') ? data.url : '/';
  event.waitUntil(self.registration.showNotification(data.title || 'BKtiroid', {
    body: data.body || '',
    tag: data.tag || 'bktiroid',
    icon: '/assets/icons/icon-192.png',
    badge: '/assets/icons/icon-maskable-192.png',
    data: { url },
  }));
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const url = (event.notification.data && event.notification.data.url) || '/';
  event.waitUntil((async () => {
    const all = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    for (const client of all) {
      if (new URL(client.url).origin === self.location.origin) {
        await client.focus();
        return client.navigate(url);
      }
    }
    return self.clients.openWindow(url);
  })());
});
