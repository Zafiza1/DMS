/* Service worker of the office app (scope `/`). It makes the app installable and shows a plain page when there is no
 * internet. Rules: it stores only the four files below, never an API answer, a document or business data; every
 * request goes to the network. The field app keeps its own worker (`/app/sw.js`, scope `/app/`). */
const CACHE_PREFIX = 'dms-office-'
const CACHE = CACHE_PREFIX + '1'
const OFFLINE = '/offline.html'
const FILES = [OFFLINE, '/offline.css', '/offline.js', '/icons/icon-192.png']

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(FILES)).then(() => self.skipWaiting()))
})

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k.startsWith(CACHE_PREFIX) && k !== CACHE).map((k) => caches.delete(k))))
      .then(() => self.clients.claim()),
  )
})

self.addEventListener('fetch', (event) => {
  const { request } = event
  const url = new URL(request.url)
  if (request.method !== 'GET' || url.origin !== self.location.origin) return
  if (/^\/(api|up|app)(\/|$)/.test(url.pathname)) return
  if (request.mode === 'navigate') {
    event.respondWith(fetch(request).catch(() => caches.match(OFFLINE)))
  } else if (FILES.includes(url.pathname)) {
    event.respondWith(fetch(request).catch(() => caches.match(url.pathname)))
  }
})
