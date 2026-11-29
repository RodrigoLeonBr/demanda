const CACHE_NAME = 'scda-painel-v2';
// Relative to SW location: works in any subdirectory (/demanda/ or /)
const SCOPE = self.registration ? new URL(self.registration.scope).pathname : '/';
const PRECACHE = [SCOPE, SCOPE + 'assets/css/app.css', SCOPE + 'assets/css/tokens.css', SCOPE + 'assets/icone-192.png', SCOPE + 'assets/icone-512.png'];

self.addEventListener('install', (event) => {
  self.skipWaiting();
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
  // ponytail: rede primeiro, cache só offline — cache-first servia CSS/HTML velho após deploy
  event.respondWith(
    fetch(event.request)
      .then((resp) => {
        if (resp.ok) {
          const copia = resp.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(event.request, copia));
        }
        return resp;
      })
      .catch(() => caches.match(event.request, { ignoreSearch: true }))
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((nomes) => Promise.all(nomes.filter((n) => n !== CACHE_NAME).map((n) => caches.delete(n))))
  );
});
