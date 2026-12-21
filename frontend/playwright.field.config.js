import { defineConfig, devices } from '@playwright/test'
import { API_PORT, API_URL, FIELD_PORT, FIELD_URL } from './e2e/support/env.mjs'

// T-087 field PWA E2E (ST-48, ST-85, ADR-0006 D1/D3/D10): its OWN backend (throwaway SQLite, port 8092) and a
// production build served like nginx on 5793 (real service worker, real security headers). `npm run e2e:field`.
export default defineConfig({
  testDir: './e2e/field',
  fullyParallel: false,
  workers: 1, // one shared database
  retries: 0,
  forbidOnly: Boolean(process.env.CI),
  timeout: 90_000,
  expect: { timeout: 15_000 },
  reporter: [['list'], ['html', { open: 'never', outputFolder: 'playwright-report-field' }]],
  use: {
    baseURL: FIELD_URL,
    timezoneId: 'Asia/Jakarta',
    locale: 'id-ID',
    serviceWorkers: 'allow',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  projects: [{ name: 'mobile-chromium', use: { ...devices['Pixel 7'], serviceWorkers: 'allow' } }],
  webServer: [
    {
      command: 'node e2e/support/start-backend.mjs',
      env: { E2E_CACHE_STORE: 'file' },
      url: `${API_URL}/up`,
      timeout: 180_000,
      reuseExistingServer: false,
      stdout: 'ignore',
      stderr: 'pipe',
      name: `api:${API_PORT}`,
    },
    {
      command: 'node e2e/support/field-server.mjs',
      url: `${FIELD_URL}/app/`,
      timeout: 180_000,
      reuseExistingServer: false,
      stdout: 'ignore',
      stderr: 'pipe',
      name: `field:${FIELD_PORT}`,
    },
  ],
})
