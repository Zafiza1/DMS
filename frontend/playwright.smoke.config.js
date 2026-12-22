import { defineConfig, devices } from '@playwright/test'
import { API_URL, FIELD_PORT, FIELD_URL } from './e2e/support/env.mjs'

// Read-only smoke test of a deployed DMS (default: production on Cloud Run). See e2e/smoke/README.md.
// DMS_SMOKE_LOCAL=1 runs it against the local E2E stack instead (seeded throwaway SQLite, production build served
// like nginx by field-server.mjs): that is how the script itself is checked without touching production.
const local = process.env.DMS_SMOKE_LOCAL === '1'
const BASE_URL = local ? FIELD_URL : (process.env.DMS_SMOKE_URL || 'https://dms-605215261237.asia-southeast2.run.app').replace(/\/+$/, '')

export default defineConfig({
  testDir: './e2e/smoke',
  fullyParallel: false,
  workers: 1,
  retries: 0, // never retry: a retry signs in again, and failed sign-ins count toward the account lockout
  forbidOnly: true,
  timeout: 180_000,
  expect: { timeout: 15_000 },
  reporter: [['list'], ['html', { open: 'never', outputFolder: 'playwright-report-smoke' }]],
  use: {
    baseURL: BASE_URL,
    timezoneId: 'Asia/Jakarta',
    locale: 'en-GB',
    trace: 'off', // a trace would hold the password and the session token
    screenshot: 'only-on-failure',
  },
  projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
  webServer: local
    ? [
        {
          command: 'node e2e/support/start-backend.mjs',
          url: `${API_URL}/up`,
          timeout: 180_000,
          reuseExistingServer: false,
          stdout: 'ignore',
          stderr: 'pipe',
          name: 'api',
        },
        {
          command: 'node e2e/support/field-server.mjs',
          url: `${FIELD_URL}/app/`,
          timeout: 180_000,
          reuseExistingServer: false,
          stdout: 'ignore',
          stderr: 'pipe',
          name: `web:${FIELD_PORT}`,
        },
      ]
    : undefined,
})
