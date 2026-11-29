const CACHE_NAME = 'scda-painel-v1';
const PRECACHE = [
  '/',
  '/assets/css/app.css',
  '/assets/css/tokens.css',
  '/assets/icone-192.png',
  '/assets/icone-512.png',
];

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE)));
});

const CACHEABLE = new Set(PRECACHE);

self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET') {
    return;
  }
  const pathname = new URL(event.request.url).pathname;
  if (!CACHEABLE.has(pathname)) {
    return;
  }
  event.respondWith(
    caches.match(event.request).then((hit) => hit || fetch(event.request))
  );
});