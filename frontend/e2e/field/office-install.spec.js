// The office app on a phone: installable (manifest, icons, own service worker), usable at phone width, one language at a
// time, a plain page without internet, and no API answer in Cache Storage. Same production build as the field suite.
import { expect, test } from '@playwright/test'
import { seed } from '../support/seed.mjs'

const PAGES = ['/', '/requests', '/requests/new', '/plans', '/fleet', '/monitoring', '/locations', '/readiness']

test('the office app installs, fits a phone and shows a plain page offline', async ({ page, context }, info) => {
  const { tokens } = seed({ tokens: ['supervisor'] })
  await page.addInitScript(() => {
    window.__csp = []
    document.addEventListener('securitypolicyviolation', (e) => window.__csp.push(`${e.violatedDirective} ${e.blockedURI}`))
  })
  await page.goto('/login')
  await page.evaluate(() => navigator.serviceWorker.ready)

  const cdp = await context.newCDPSession(page)
  expect((await cdp.send('Page.getInstallabilityErrors')).installabilityErrors.filter((e) => e.errorId !== 'in-incognito')).toEqual([])
  const manifest = await (await page.request.get('/manifest.webmanifest')).json()
  expect(manifest).toMatchObject({ short_name: 'DMS', start_url: '/', display: 'standalone' })
  for (const icon of manifest.icons) expect((await page.request.get(icon.src)).headers()['content-type']).toBe('image/png')

  await expect(page.getByRole('button', { name: 'Pasang aplikasi' })).toBeVisible()
  await page.screenshot({ path: info.outputPath('login.png') })

  await page.evaluate((token) => localStorage.setItem('dms_token', token), tokens.supervisor)
  for (const path of PAGES) {
    await page.goto(path)
    await expect(page.locator('main')).toBeVisible()
    await page.waitForLoadState('networkidle')
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth)
    await page.screenshot({ path: info.outputPath(`page${path.replaceAll('/', '-')}.png`) })
    expect.soft(overflow, `${path} is wider than the phone`).toBeLessThanOrEqual(0)
  }

  const cached = await page.evaluate(async () => {
    const urls = []
    for (const key of await caches.keys()) for (const r of await (await caches.open(key)).keys()) urls.push(new URL(r.url).pathname)
    return urls.sort()
  })
  expect(cached).toEqual(['/icons/icon-192.png', '/offline.css', '/offline.html', '/offline.js'])

  await context.setOffline(true)
  await page.goto('/requests')
  await expect(page.getByRole('heading', { name: 'Tidak ada internet' })).toBeVisible()
  await page.evaluate(() => localStorage.setItem('dms.lang', 'en'))
  await page.reload()
  await expect(page.getByRole('heading', { name: 'No internet connection' })).toBeVisible()
  expect(await page.evaluate(() => window.__csp)).toEqual([])
  await context.setOffline(false)
})
