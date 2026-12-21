// Shared constants for the E2E stack (T-016, T-036). Ports are deliberately not 8000 / 5173, which belong
// to the developer's own servers.
import path from 'node:path'
import { fileURLToPath } from 'node:url'

const here = path.dirname(fileURLToPath(import.meta.url))

export const API_PORT = 8092
export const WEB_PORT = 5792
export const API_URL = `http://127.0.0.1:${API_PORT}`
export const WEB_URL = `http://localhost:${WEB_PORT}`
export const BACKEND_DIR = path.resolve(here, '../../../backend')
export const SQLITE_FILE = path.join(BACKEND_DIR, 'storage', 'e2e.sqlite')
export const AUTH_DIR = path.resolve(here, '../.auth')
export const SEED_SCRIPT = path.join(here, 'seed.php').replaceAll('\\', '/')

// T-087 field PWA suite: a production build served like nginx (e2e/support/field-server.mjs).
export const FIELD_PORT = 5793
export const FIELD_URL = `http://localhost:${FIELD_PORT}`
export const FIELD_DIST = path.resolve(here, '../../node_modules/.cache/field-e2e-dist')
export const NGINX_CONF = path.resolve(here, '../../../deploy/gcp/nginx.conf')

/** Environment that points every artisan process at the throwaway SQLite database. */
export const backendEnv = () => ({
  ...process.env,
  APP_ENV: 'local',
  APP_DEBUG: 'false',
  APP_URL: API_URL,
  DB_CONNECTION: 'sqlite',
  DB_DATABASE: SQLITE_FILE,
  SESSION_DRIVER: 'array',
  // The field suite (T-087) needs a cache that survives between requests (login lockout, throttles): `file`.
  CACHE_STORE: process.env.E2E_CACHE_STORE || 'array',
  QUEUE_CONNECTION: 'sync',
  LOG_CHANNEL: 'stderr',
  LOG_LEVEL: 'error',
})

/** The suite's logins (APR-0008 roles): fixture role name → username / name / role code. Password `password`. */
export const E2E_USERS = [
  { key: 'admin', username: 'distadmin', name: 'Admin Distribusi E2E', role: 'dist_admin' },
  { key: 'supervisor', username: 'supervisor', name: 'Supervisor E2E', role: 'supervisor' },
  { key: 'manager', username: 'manager', name: 'Manager E2E', role: 'manager' },
  { key: 'manager2', username: 'manager2', name: 'Manager Two E2E', role: 'manager' },
  // SOD-01: one person holding both Admin Distribusi and Supervisor still may not validate what they entered.
  { key: 'adminSupervisor', username: 'adminsup', name: 'Admin Supervisor E2E', roles: ['dist_admin', 'supervisor'] },
]

/** UI language of the suite: English, so selectors read like the specs; Indonesian (the default) is covered by Vitest. */
export const UI_LANG = 'en'
