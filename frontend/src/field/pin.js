import { PIN_IDLE_MS, PIN_ITERATIONS, PIN_MAX_TRIES } from './constants'

const hex = (buf) => [...new Uint8Array(buf)].map((b) => b.toString(16).padStart(2, '0')).join('')
const unhex = (s) => new Uint8Array(s.match(/../g).map((h) => parseInt(h, 16)))

async function derive(pin, salt, iterations) {
  const key = await crypto.subtle.importKey('raw', new TextEncoder().encode(pin), 'PBKDF2', false, ['deriveBits'])
  return hex(await crypto.subtle.deriveBits({ name: 'PBKDF2', hash: 'SHA-256', salt, iterations }, key, 256))
}

/** Refusal reason of a PIN choice, or null when acceptable (D4: 6 digits, not the username, no obvious sequence). */
export function pinProblem(pin, username = '') {
  if (!/^\d{6}$/.test(pin)) return 'PIN harus 6 angka'
  const d = [...pin].map(Number)
  if (d.every((x) => x === d[0])) return 'PIN terlalu mudah ditebak'
  const step = d[1] - d[0]
  if (Math.abs(step) === 1 && d.every((x, i) => i === 0 || x - d[i - 1] === step)) return 'PIN terlalu mudah ditebak'
  const local = String(username).split('@')[0]
  if (pin === local || pin === String(username)) return 'PIN tidak boleh sama dengan nama pengguna'
  return null
}

/** Delay after the n-th consecutive wrong PIN: none for 1-2, then 1 s, 2 s, ... (backoff before the lock at 5). */
export const retryDelayMs = (failures) => (failures >= 3 ? 1000 * 2 ** (failures - 3) : 0)

/** Local unlock PIN (ADR-0006 D4): PBKDF2 hash in IndexedDB `meta`; never sent to the server. */
export function createPinService({ store, now = () => Date.now(), iterations = PIN_ITERATIONS }) {
  const read = () => store.get('meta', 'pin')

  return {
    async isSet() {
      return Boolean(await read())
    },
    async set(pin, { username = '', userId = null } = {}) {
      const problem = pinProblem(pin, username)
      if (problem) throw new Error(problem)
      const salt = crypto.getRandomValues(new Uint8Array(16))
      await store.put('meta', 'pin', { salt: hex(salt), hash: await derive(pin, salt, iterations), iterations, userId, failures: 0, lockedAt: null, retryAt: 0 })
      await this.touch()
    },
    /** `{ok}`, `{ok:false, locked}` or `{ok:false, retryAfterMs}` (backoff running) or `{ok:false, remaining}`. */
    async verify(pin) {
      const rec = await read()
      if (!rec) return { ok: false, notSet: true }
      if (rec.lockedAt) return { ok: false, locked: true }
      if (now() < rec.retryAt) return { ok: false, retryAfterMs: rec.retryAt - now() }
      const hash = await derive(String(pin), unhex(rec.salt), rec.iterations)
      let diff = hash.length ^ rec.hash.length
      for (let i = 0; i < hash.length; i++) diff |= hash.charCodeAt(i) ^ (rec.hash.charCodeAt(i) || 0)
      if (diff === 0) {
        await store.put('meta', 'pin', { ...rec, failures: 0, retryAt: 0 })
        await this.touch()
        return { ok: true }
      }
      const failures = rec.failures + 1
      const locked = failures >= PIN_MAX_TRIES
      await store.put('meta', 'pin', { ...rec, failures, lockedAt: locked ? now() : null, retryAt: now() + retryDelayMs(failures) })
      return locked ? { ok: false, locked: true } : { ok: false, remaining: PIN_MAX_TRIES - failures, retryAfterMs: retryDelayMs(failures) }
    },
    /** Called after a successful online password login: clears the lock, keeps the queue (D4). */
    async clearLock() {
      const rec = await read()
      if (rec) await store.put('meta', 'pin', { ...rec, failures: 0, lockedAt: null, retryAt: 0 })
    },
    async isLocked() {
      return Boolean((await read())?.lockedAt)
    },
    async touch() {
      await store.put('meta', 'lastUsedAt', now())
    },
    /** True when the PIN must be entered: never unlocked yet, or idle for 8 hours or more. */
    async needsUnlock() {
      if (!(await read())) return false
      const last = await store.get('meta', 'lastUsedAt')
      return !last || now() - last >= PIN_IDLE_MS
    },
  }
}
