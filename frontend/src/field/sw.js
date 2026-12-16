/* DMS Lapangan service worker (ADR-0006 D3). Classic script, emitted as /app/sw.js with scope /app/.
 * Rules: precache only the field shell and hashed build assets; never store an API or authenticated
 * response (no runtime caching at all); navigation falls back to the cached shell, never to an API response. */
const PRECACHE = /*__PRECACHE__*/[]
const VERSION = /*__VERSION__*/"dev"
const CACHE_PREFIX = 'dms-field-shell-'
const CACHE = CACHE_PREFIX + VERSION
const SHELL = '/field.html'

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(PRECACHE)))
})

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches
      .keys()
      .then((keys) => Promise.all(keys.filter((k) => k.startsWith(CACHE_PREFIX) && k !== CACHE).map((k) => caches.delete(k))))
      .then(() => self.clients.claim()),
  )
})

// registerType 'prompt': a waiting worker is applied only when the page asks (and the outbox is not sending).
self.addEventListener('message', (event) => {
  if (event.data && event.data.type === 'SKIP_WAITING') self.skipWaiting()
})

function isNetworkOnly(request, url) {
  return (
    request.method !== 'GET' ||
    url.origin !== self.location.origin ||
    url.pathname.startsWith('/api/') ||
    request.headers.has('Authorization')
  )
}

self.addEventListener('fetch', (event) => {
  const request = event.request
  const url = new URL(request.url)
  if (isNetworkOnly(request, url)) return // not intercepted: straight to the network, never stored
  if (request.mode === 'navigate' && url.pathname.startsWith('/app')) {
    event.respondWith(caches.match(SHELL).then((hit) => hit || fetch(request)))
    return
  }
  if (PRECACHE.includes(url.pathname)) {
    event.respondWith(caches.match(request).then((hit) => hit || fetch(request)))
  }
})
