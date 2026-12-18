// One login per role for the whole run (the login endpoint is throttled); tests reuse the saved state.
import fs from 'node:fs'
import path from 'node:path'
import { API_URL, AUTH_DIR, E2E_USERS, UI_LANG, WEB_URL } from './env.mjs'

export default async function globalSetup() {
  fs.rmSync(AUTH_DIR, { recursive: true, force: true })
  fs.mkdirSync(AUTH_DIR, { recursive: true })
  for (const { key, username } of E2E_USERS) {
    const res = await fetch(`${API_URL}/api/v1/auth/login`, {
      method: 'POST',
      headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
      body: JSON.stringify({ username, password: 'password' }),
    })
    if (!res.ok) throw new Error(`E2E login failed for ${username}: HTTP ${res.status} ${await res.text()}`)
    const { token } = await res.json()
    const state = { cookies: [], origins: [{ origin: WEB_URL, localStorage: [{ name: 'dms_token', value: token }, { name: 'dms.lang', value: UI_LANG }] }] }
    fs.writeFileSync(path.join(AUTH_DIR, `${key}.json`), JSON.stringify(state))
  }
}
