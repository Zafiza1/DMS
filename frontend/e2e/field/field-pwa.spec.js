// T-087 (ST-48, ST-85, SR-48; ADR-0006 D1, D3, D10): the field PWA on a production build served like nginx, against
// the real backend. Offline recording replays exactly once, a server rejection shows a conflict card, logout leaves no
// API data in Cache Storage or IndexedDB, the page runs under the D1 CSP, and a web-login lockout does not stop an
// issued field token from uploading events and photos.
import fs from 'node:fs'
import path from 'node:path'
import { test as base, expect, request as playwrightRequest } from '@playwright/test'
import { CLIENT_VERSION } from '../../src/field/constants.js'
import { API_URL } from '../support/env.mjs'
import { nginxHeaders } from '../support/field-server.mjs'
import { seed } from '../support/seed.mjs'

const PIN = '246810'
const ADR = path.resolve(import.meta.dirname, '../../../docs/adr/ADR-0006-driver-helper-pwa.md')
/** The `/app/` policy as ADR-0006 D1 writes it. */
const D1_CSP = /Content-Security-Policy for `\/app\/`: `([^`]+)`/.exec(fs.readFileSync(ADR, 'utf8'))[1]

let unique = 0
const driverName = () => `e2edrv${Date.now().toString(36)}${unique++}`

/** Every page records CSP violations; each test ends by asserting there were none. */
const test = base.extend({
  page: async ({ page }, provide) => { // `provide` is the fixture callback (not a React hook)
    await page.addInitScript(() => {
      window.__csp = []
      document.addEventListener('securitypolicyviolation', (e) => window.__csp.push(`${e.violatedDirective} ${e.blockedURI}`))
    })
    await provide(page)
    if (!page.isClosed()) expect(await page.evaluate(() => window.__csp ?? []), 'no CSP violations (ADR-0006 D1)').toEqual([])
  },
})

let office // Supervisor: reads a trip's events (SCR-25)
let manager // Manager: cancels a trip of an active plan (needs plan:approve)
test.beforeAll(async () => {
  const { tokens } = seed({ tokens: ['supervisor', 'manager'] }) // issued directly: the lockout test owns the login budget
  const as = (token) => playwrightRequest.newContext({ baseURL: API_URL, extraHTTPHeaders: { Accept: 'application/json', Authorization: `Bearer ${token}` } })
  office = await as(tokens.supervisor)
  manager = await as(tokens.manager)
})
test.afterAll(async () => { await office?.dispose(); await manager?.dispose() })

/** Events the server holds for a trip (office view, SCR-25). */
async function serverEvents(tripId) {
  const res = await office.get(`/api/v1/trips/${tripId}/events`)
  expect(res.ok(), await res.text()).toBeTruthy()
  return (await res.json()).events
}

function seedTrip() {
  const driver = driverName()
  const { fieldTrips } = seed({ fieldTrips: [{ key: 't', driver }] })
  return { driver, ...fieldTrips.t }
}

/** Password login on the field app, then the first-time PIN. Ends on the trip list. */
async function fieldLogin(page, username) {
  await page.goto('/app/')
  await page.getByLabel('Nama pengguna').fill(username)
  await page.getByLabel('Kata sandi', { exact: true }).fill('password')
  await page.getByRole('button', { name: 'Masuk', exact: true }).click()
  await page.getByLabel('PIN', { exact: true }).fill(PIN)
  await page.getByLabel('Ulangi PIN').fill(PIN)
  await page.getByRole('button', { name: 'Simpan PIN' }).click()
  await expect(page).toHaveURL(/\/app\/trips/)
}

test('the /app/ shell is served with the ADR-0006 D1 Content-Security-Policy', async ({ page }) => {
  expect(nginxHeaders()['Content-Security-Policy'], 'nginx.conf sets the D1 policy').toBe(D1_CSP)
  const res = await page.goto('/app/')
  expect(res.headers()['content-security-policy']).toBe(D1_CSP)
  await expect(page.getByLabel('Nama pengguna')).toBeVisible() // the app boots under the policy (violations asserted by the fixture)
})

test('events recorded offline replay exactly once; a rejection shows a conflict card', async ({ page, context }) => {
  const trip = seedTrip()
  await fieldLogin(page, trip.driver)
  await page.getByRole('link', { name: new RegExp(trip.tripCode) }).click()

  // Offline: the check-in is stored on the phone only.
  await context.setOffline(true)
  await page.getByRole('button', { name: 'Lapor hadir sekarang' }).click()
  await expect(page.getByText('Menunggu terkirim').first()).toBeVisible()
  expect(await serverEvents(trip.tripId)).toEqual([])

  // Back online: replayed once.
  await context.setOffline(false)
  await expect.poll(async () => (await serverEvents(trip.tripId)).filter((e) => e.type === 'checkin').map((e) => e.status)).toEqual(['accepted'])
  await page.reload()
  await expect(page.getByText(trip.tripCode)).toBeVisible() // the app synced again after the reload
  await page.waitForTimeout(2000)
  expect((await serverEvents(trip.tripId)).filter((e) => e.type === 'checkin')).toHaveLength(1)

  // Offline checklist while the Manager cancels the trip: the replay is rejected and shown as a conflict.
  await page.getByRole('link', { name: 'Isi daftar periksa' }).click() // the reload kept the trip page open
  await context.setOffline(true)
  for (const ok of await page.getByRole('radio', { name: 'Baik' }).all()) await ok.click()
  await page.getByRole('button', { name: 'Kirim daftar periksa' }).click()
  await expect(page).toHaveURL(new RegExp(`/app/trips/${trip.tripId}$`))
  const cancel = await manager.post(`/api/v1/trips/${trip.tripId}/cancel`, { data: { note: 'E2E: dibatalkan saat sopir offline' } })
  expect(cancel.ok(), await cancel.text()).toBeTruthy()
  await context.setOffline(false)

  await expect.poll(async () => (await serverEvents(trip.tripId)).filter((e) => e.type === 'checklist.submit').map((e) => e.status)).toEqual(['rejected'])
  await page.goto('/app/queue')
  const card = page.locator('li', { hasText: 'Ditolak' }).first()
  await expect(card).toBeVisible()
  await expect(card.getByRole('button', { name: 'Buang' })).toBeVisible()
})

test('logout leaves no API data in Cache Storage or IndexedDB (ST-48)', async ({ page }) => {
  const trip = seedTrip()
  await fieldLogin(page, trip.driver)
  await expect(page.getByText(trip.tripCode)).toBeVisible()
  // The real service worker precached the shell; the trip is in IndexedDB.
  await page.evaluate(() => navigator.serviceWorker.ready)
  await expect.poll(() => page.evaluate(async () => (await caches.keys()).length)).toBeGreaterThan(0)
  expect(await page.evaluate(async () => (await indexedDB.databases()).map((d) => d.name))).toContain('dms-field')

  await page.goto('/app/queue')
  await page.getByRole('button', { name: 'Keluar', exact: true }).click()
  await expect(page.getByLabel('Nama pengguna')).toBeVisible()

  expect(await page.evaluate(async () => caches.keys())).toEqual([])
  const left = await page.evaluate(async () => {
    if (!(await indexedDB.databases()).some((d) => d.name === 'dms-field')) return {}
    const db = await new Promise((resolve, reject) => { const r = indexedDB.open('dms-field'); r.onsuccess = () => resolve(r.result); r.onerror = () => reject(r.error) })
    const counts = {}
    for (const name of ['session', 'trips', 'outbox', 'blobs']) {
      if (!db.objectStoreNames.contains(name)) continue
      counts[name] = await new Promise((resolve) => { const r = db.transaction(name).objectStore(name).count(); r.onsuccess = () => resolve(r.result) })
    }
    db.close()
    return counts
  })
  for (const [store, n] of Object.entries(left)) expect(n, `IndexedDB store ${store} after logout`).toBe(0)
})

test('ten failed web logins do not stop an issued field token from uploading events and photos (ST-85)', async ({ page }) => {
  test.setTimeout(180_000) // the backoff pauses add up to about a minute
  const trip = seedTrip()
  const deviceId = crypto.randomUUID()
  const api = await playwrightRequest.newContext({ baseURL: API_URL, extraHTTPHeaders: { Accept: 'application/json', 'X-Client-Version': CLIENT_VERSION } })
  const login = await api.post('/api/v1/auth/field-login', { data: { username: trip.driver, password: 'password', device_name: 'E2E', device_id: deviceId } })
  expect(login.ok(), await login.text()).toBeTruthy()
  const { token } = await login.json()

  // Ten wrong passwords on the web login: the tenth locks the account (429 with the 15-minute lock, LoginThrottle
  // LOCK_SECONDS = 900 — not the one-minute route throttle).
  // Between failures the server asks for a growing pause (1, 2, 4, 8 s); a patient attacker honours it.
  let failures = 0
  let locked = false
  for (let i = 0; i < 40 && !locked; i++) {
    const res = await api.post('/api/v1/auth/login', { data: { username: trip.driver, password: `wrong-${i}` } })
    const wait = Number(res.headers()['retry-after'] || 0)
    if (res.status() === 429 && wait > 600) locked = true
    else if (res.status() === 429) await new Promise((r) => setTimeout(r, wait * 1000 + 100))
    else failures++
  }
  expect(locked, 'the account is locked for 15 minutes').toBe(true)
  expect(failures).toBe(9) // the tenth wrong password is the one that locks

  const auth = { Authorization: `Bearer ${token}`, 'X-Device-Id': deviceId }
  const event = { client_event_id: crypto.randomUUID(), trip_id: trip.tripId, plan_version: trip.planVersion, type: 'checkin', client_at: new Date().toISOString(), payload: {} }
  const batch = await api.post('/api/v1/field/events/batch', { headers: auth, data: { sentAt: new Date().toISOString(), events: [event] } })
  expect(batch.ok(), await batch.text()).toBeTruthy()
  expect((await batch.json()).results[0].status).toBe('accepted')

  // A real JPEG made by the browser.
  await page.goto('/app/')
  const jpeg = Buffer.from(await page.evaluate(async () => {
    const c = document.createElement('canvas')
    c.width = 64
    c.height = 48
    c.getContext('2d').fillRect(0, 0, 64, 48)
    const blob = await new Promise((r) => c.toBlob(r, 'image/jpeg', 0.8))
    return [...new Uint8Array(await blob.arrayBuffer())]
  }))
  const upload = await api.post('/api/v1/field/uploads', {
    headers: auth,
    multipart: {
      client_upload_id: crypto.randomUUID(), trip_id: trip.tripId, stop_id: trip.stopId, kind: 'photo', captured_at: new Date().toISOString(),
      file: { name: 'foto.jpg', mimeType: 'image/jpeg', buffer: jpeg },
    },
  })
  expect(upload.ok(), await upload.text()).toBeTruthy()
  await api.dispose()
})

test('a new driver replaces the password the office chose, then sets a PIN and sees the trips', async ({ page }) => {
  const driver = driverName()
  seed({ fieldTrips: [{ key: 't', driver, mustChangePassword: true }] })
  await page.goto('/app/')
  await page.getByLabel('Nama pengguna').fill(driver)
  await page.getByLabel('Kata sandi', { exact: true }).fill('password')
  await page.getByRole('button', { name: 'Masuk', exact: true }).click()
  await expect(page.getByRole('heading', { name: 'Ganti kata sandi' })).toBeVisible()
  await page.getByLabel('Kata sandi saat ini').fill('password')
  await page.getByLabel('Kata sandi baru', { exact: true }).fill('truk-biru-7741')
  await page.getByLabel('Ulangi kata sandi baru').fill('truk-biru-7741')
  await page.getByRole('button', { name: 'Simpan kata sandi' }).click()
  await page.getByLabel('PIN', { exact: true }).fill(PIN)
  await page.getByLabel('Ulangi PIN').fill(PIN)
  await page.getByRole('button', { name: 'Simpan PIN' }).click()
  await expect(page.getByRole('link', { name: /TRIP-/ }).first()).toBeVisible()
})
