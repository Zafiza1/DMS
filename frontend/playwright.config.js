import { defineConfig, devices } from '@playwright/test'
import { API_PORT, API_URL, WEB_PORT, WEB_URL } from './e2e/support/env.mjs'

// E2E (T-036, T-016): the suite starts its OWN backend (throwaway SQLite, port 8092) and frontend
// (port 5792) so it never touches the developer's servers on 8000 / 5173.
export default defineConfig({
  testDir: './e2e',
  testIgnore: ['field/**', 'smoke/**'], // own configs: playwright.field.config.js, playwright.smoke.config.js
  globalSetup: './e2e/support/global-setup.mjs',
  fullyParallel: false,
  workers: 1, // one shared database
  retries: 0,
  forbidOnly: Boolean(process.env.CI),
  timeout: 60_000,
  expect: { timeout: 10_000 },
  reporter: [['list'], ['html', { open: 'never' }]],
  use: {
    baseURL: WEB_URL,
    timezoneId: 'Asia/Jakarta', // plan times are WIB; see SPRINT-BACKLOG-S2 §7a
    locale: 'en-GB',
    // Tall, so the page never scrolls while a drag is in flight (a scroll cancels the HTML5 drag).
    viewport: { width: 1400, height: 2600 },
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
  },
  projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'], viewport: { width: 1400, height: 2600 } } }],
  webServer: [
    {
      command: 'node e2e/support/start-backend.mjs',
      url: `${API_URL}/up`,
      timeout: 180_000,
      reuseExistingServer: false,
      stdout: 'ignore',
      stderr: 'pipe',
      name: `api:${API_PORT}`,
    },
    {
      command: `npx vite --host localhost --port ${WEB_PORT} --strictPort --bypass-lock`,
      url: WEB_URL,
      timeout: 60_000,
      reuseExistingServer: false,
      env: { DMS_API_PROXY: API_URL },
      stdout: 'ignore',
      stderr: 'pipe',
      name: `web:${WEB_PORT}`,
    },
  ],
})
