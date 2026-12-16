import { readFileSync } from 'node:fs'
import { runInNewContext } from 'node:vm'
import { describe, expect, it } from 'vitest'

const source = readFileSync(new URL('./sw.js', import.meta.url), 'utf8').replace('/*__PRECACHE__*/[]', '["/field.html","/assets/field-abc.js"]').replace('/*__VERSION__*/"dev"', '"v1"')

function load() {
  const listeners = {}
  const cacheStore = { 'dms-field-shell-old': {}, 'dms-field-shell-v1': { '/field.html': 'SHELL' }, unrelated: {} }
  const put = []
  const self = { location: { origin: 'https://x.test' }, addEventListener: (t, f) => (listeners[t] = f), clients: { claim: async () => {} }, skipWaiting: () => {} }
  const caches = {
    open: async (name) => ({ addAll: async () => {}, put: async (...a) => put.push([name, ...a]) }),
    keys: async () => Object.keys(cacheStore),
    delete: async (k) => delete cacheStore[k],
    match: async (req) => cacheStore['dms-field-shell-v1'][typeof req === 'string' ? req : new URL(req.url).pathname],
  }
  const fetchCalls = []
  runInNewContext(source, { self, caches, URL, fetch: async (r) => (fetchCalls.push(r), 'NET') })
  return { listeners, cacheStore, put, fetchCalls }
}
const req = (path, { method = 'GET', mode = 'cors', auth = false, origin = 'https://x.test' } = {}) => ({ url: origin + path, method, mode, headers: { has: (h) => auth && h === 'Authorization' } })
async function fetchOf(sw, request) {
  let responded
  sw.listeners.fetch({ request, respondWith: (p) => (responded = p) })
  return responded === undefined ? undefined : await responded
}

describe('field service worker rules (ADR-0006 D3)', () => {
  it('never intercepts API, authenticated, non-GET or cross-origin requests', async () => {
    const sw = load()
    expect(await fetchOf(sw, req('/api/v1/field/trips'))).toBeUndefined()
    expect(await fetchOf(sw, req('/app/x', { auth: true }))).toBeUndefined()
    expect(await fetchOf(sw, req('/api/v1/field/events/batch', { method: 'POST' }))).toBeUndefined()
    expect(await fetchOf(sw, req('/field.html', { origin: 'https://evil.test' }))).toBeUndefined()
    expect(sw.put).toEqual([]) // nothing is ever written at runtime
  })

  it('navigations under /app fall back to the cached shell', async () => {
    const sw = load()
    expect(await fetchOf(sw, req('/app/trips', { mode: 'navigate' }))).toBe('SHELL')
  })

  it('does not intercept unlisted requests', async () => {
    const sw = load()
    expect(await fetchOf(sw, req('/assets/unknown.js'))).toBeUndefined()
  })

  it('deletes only old shell caches on activate', async () => {
    const sw = load()
    let p
    sw.listeners.activate({ waitUntil: (x) => (p = x) })
    await p
    expect(Object.keys(sw.cacheStore).sort()).toEqual(['dms-field-shell-v1', 'unrelated'])
  })
})
