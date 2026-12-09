// Service Worker des EventCrew-Portals (Version wird vom Server eingesetzt)
const CACHE = 'eventcrew-__VERSION__';
const CORE = ['offline.html', 'assets/app.css', 'assets/app.js', 'assets/icons/icon-192.png', 'assets/icons/apple-touch-icon.png', 'assets/logo.jpg'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll(CORE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k.startsWith('eventcrew-') && k !== CACHE).map((k) => caches.delete(k))))
    .then(() => self.clients.claim()));
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  // Seiten: immer frisch vom Server (persoenliche Daten werden nicht gespeichert), offline -> Hinweisseite
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match('offline.html')));
    return;
  }
  // Design-Dateien und Icons: sofort aus dem Speicher, im Hintergrund aktualisieren
  if (url.pathname.includes('/assets/')) {
    e.respondWith(caches.open(CACHE).then(async (c) => {
      const hit = await c.match(req, { ignoreSearch: true });
      const net = fetch(req).then((r) => { if (r.ok) c.put(req, r.clone()); return r; }).catch(() => hit);
      return hit || net;
    }));
  }
});
