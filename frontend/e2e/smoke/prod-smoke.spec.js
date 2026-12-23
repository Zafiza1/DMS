// Read-only smoke test of a deployed DMS (go-live check). See e2e/smoke/README.md.
// - Exactly one sign-in, through the real login form, never retried: failed sign-ins count toward the account lockout.
// - After that only GET requests and page visits: nothing is created or changed.
// - The last step signs out through the UI and proves the token is revoked; afterAll revokes it if a step failed.
import { devices, expect, test } from '@playwright/test'

const API = '/api/v1'
const username = process.env.DMS_SMOKE_USER
const password = process.env.DMS_SMOKE_PASSWORD

test.describe.configure({ mode: 'serial' }) // one shared session; a failed step skips the rest

/** @type {import('@playwright/test').BrowserContext} */
let context
/** @type {import('@playwright/test').Page} */
let page
let token = null

const auth = () => ({ Accept: 'application/json', Authorization: `Bearer ${token}` })

test.beforeAll(async ({ browser }) => {
  if (!username || !password) throw new Error('Set DMS_SMOKE_USER and DMS_SMOKE_PASSWORD first (see e2e/smoke/README.md).')
  context = await browser.newContext()
  await context.addInitScript(() => {
    try {
      localStorage.setItem('dms.lang', 'en') // the selectors below read the English UI
    } catch {
      // storage blocked: the UI falls back to Indonesian and the selectors fail loudly
    }
  })
  page = await context.newPage()
})

test.afterAll(async () => {
  if (token) await context.request.post(`${API}/auth/logout`, { headers: auth() }).catch(() => {})
  await context?.close()
})

test('the server is up, sends the security headers and refuses anonymous API calls', async ({ baseURL }) => {
  expect((await context.request.get('/up')).status()).toBe(200)

  const home = await context.request.get('/')
  expect(home.status()).toBe(200)
  const headers = home.headers()
  expect(headers['content-security-policy']).toContain("default-src 'self'")
  expect(headers['x-frame-options']).toBe('DENY')
  expect(headers['x-content-type-options']).toBe('nosniff')
  if (baseURL.startsWith('https:')) expect(headers['strict-transport-security']).toContain('max-age=')

  expect((await context.request.get(`${API}/auth/me`, { headers: { Accept: 'application/json' } })).status()).toBe(401)
})

test('sign in through the login form', async () => {
  await page.goto('/login')
  await page.locator('#username').fill(username)
  await page.locator('#password').fill(password)
  const response = page.waitForResponse((r) => new URL(r.url()).pathname === `${API}/auth/login` && r.request().method() === 'POST')
  await page.getByRole('button', { name: 'Sign in' }).click()
  const status = (await response).status()
  if (status !== 200) {
    throw new Error(`Sign-in refused (HTTP ${status}). Not retried: failed sign-ins count toward the lockout. Check the username and password in a browser first.`)
  }
  await expect.poll(() => page.evaluate(() => localStorage.getItem('dms_token'))).toBeTruthy()
  token = await page.evaluate(() => localStorage.getItem('dms_token'))
})

test('the account is ready to use (no pending password change, has a role)', async () => {
  const res = await context.request.get(`${API}/auth/me`, { headers: auth() })
  expect(res.status()).toBe(200)
  const { user } = await res.json()
  expect(user.mustChangePassword, 'this account still has to change its temporary password: do that in a browser first').toBe(false)
  expect(user.roles.length, 'the account has no role').toBeGreaterThan(0)
})

test('every page in the menu loads without errors', async () => {
  const problems = []
  let current = '/'
  page.on('pageerror', (e) => problems.push(`${current}: JavaScript error: ${e.message}`))
  page.on('console', (m) => {
    if (m.type() === 'error') problems.push(`${current}: console error: ${m.text()}`)
  })
  page.on('response', (r) => {
    const { pathname } = new URL(r.url())
    if (pathname.startsWith('/api/') && (r.status() >= 500 || r.status() === 401 || r.status() === 403)) {
      problems.push(`${current}: ${r.request().method()} ${pathname} -> HTTP ${r.status()}`)
    }
  })

  await page.goto('/')
  const menu = page.getByRole('navigation', { name: 'Main' })
  await expect(menu.getByRole('link').first()).toBeVisible()
  const hrefs = [...new Set(await menu.getByRole('link').evaluateAll((links) => links.map((a) => a.getAttribute('href'))))]
  expect(hrefs.length).toBeGreaterThan(0)

  for (const href of hrefs) {
    current = href
    await test.step(href, async () => {
      await page.goto(href)
      await page.waitForLoadState('networkidle', { timeout: 15_000 }).catch(() => {}) // live pages keep polling
      await expect(page).not.toHaveURL(/\/login/)
      await expect(page.getByRole('navigation', { name: 'Main' })).toBeVisible() // still inside the app shell
    })
  }
  current = 'after the menu'
  console.log(`Visited ${hrefs.length} menu pages: ${hrefs.join(' ')}`)
  expect(problems, problems.join('\n')).toEqual([])
})

test('the field app shell loads and installs its service worker', async ({ browser }) => {
  const shell = await context.request.get('/app/')
  expect(shell.status()).toBe(200)
  expect(shell.headers()['content-security-policy']).toContain("default-src 'self'")
  expect((await context.request.get('/app/manifest.webmanifest')).status()).toBe(200)

  const field = await browser.newContext({ ...devices['Pixel 7'], serviceWorkers: 'allow' }) // fresh: no office session
  try {
    const fieldPage = await field.newPage()
    const errors = []
    fieldPage.on('pageerror', (e) => errors.push(e.message))
    await fieldPage.goto('/app/')
    const scope = await fieldPage.evaluate(() =>
      Promise.race([
        navigator.serviceWorker.ready.then((r) => r.scope),
        new Promise((resolve) => setTimeout(() => resolve('service worker not ready after 20 s'), 20_000)),
      ]),
    )
    expect(scope).toContain('/app/')
    await expect(fieldPage.locator('input').first()).toBeVisible() // the sign-in form rendered
    expect(errors, errors.join('\n')).toEqual([])
  } finally {
    await field.close()
  }
})

test('sign out revokes the session', async () => {
  await page.goto('/')
  await page.getByRole('button', { name: /^Account / }).click()
  await page.getByRole('button', { name: 'Sign out' }).click()
  await expect(page).toHaveURL(/\/login/)
  expect(await page.evaluate(() => localStorage.getItem('dms_token'))).toBeNull()
  expect((await context.request.get(`${API}/auth/me`, { headers: auth() })).status()).toBe(401)
  token = null
})
