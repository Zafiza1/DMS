/** Field session, device id and logout wipe (ADR-0006 D4, D10). */

export async function wipeLocal(store, cacheStorage = globalThis.caches) {
  await store.destroy() // IndexedDB `dms-field` (session, trips, outbox, blobs, meta, PIN hash)
  if (cacheStorage) for (const name of await cacheStorage.keys()) await cacheStorage.delete(name) // D10: all caches
}

export function createSessionService({ store, api, queue, uuid = () => crypto.randomUUID(), cacheStorage, deviceName = 'Peramban' }) {
  async function deviceId() {
    let id = await store.get('meta', 'deviceId')
    if (!id) {
      id = uuid()
      await store.put('meta', 'deviceId', id)
    }
    return id
  }

  const current = () => store.get('session', 'current')

  /**
   * Password login. Refuses (and revokes the new token) when the returned user differs from the owner of a
   * non-empty queue ("Antrean milik orang lain" / "Antrean ini milik <nama>"). A different user with an empty
   * queue gets a clean device (previous trips and PIN wiped, new device id).
   */
  async function login({ username, password }) {
    const prev = await current()
    const queued = await queue.list()
    const id = await deviceId()
    const data = await api.login({ username, password, device_name: deviceName, device_id: id })
    const user = data.user
    const owner = queued[0]?.userId ?? null
    if (owner && owner !== user.id) {
      await api.logout({ token: data.token, deviceId: id }).catch(() => {})
      const err = new Error('Antrean ini milik pengguna lain')
      err.code = 'QUEUE_OTHER_USER'
      throw err
    }
    let activeDeviceId = id
    if (!owner && prev?.userId && prev.userId !== user.id) {
      await wipeLocal(store, cacheStorage)
      activeDeviceId = await deviceId() // new id: never reused after a wipe
    }
    const session = { token: data.token, userId: user.id, user, deviceId: activeDeviceId, expiresAt: data.expiresAt, mustChangePassword: Boolean(data.mustChangePassword) }
    if (activeDeviceId !== id) {
      // the token was bound to the old device id; the next login must use the new one
      await api.logout({ token: data.token, deviceId: id }).catch(() => {})
      return login({ username, password })
    }
    await store.put('session', 'current', session)
    return session
  }

  /** The office chose the first password; the token stays valid after the change. */
  async function changePassword({ current: currentPassword, next }) {
    await api.changePassword({ current_password: currentPassword, password: next })
    await store.put('session', 'current', { ...(await current()), mustChangePassword: false })
  }

  /**
   * Logout. With unsent items and no `force`, returns `{blocked: true, count}` and changes nothing. Otherwise: send discard
   * notices for the lost items when `force` (best effort, online), revoke the token (best effort), wipe IndexedDB + caches.
   */
  async function logout({ force = false } = {}) {
    const session = await current()
    const counts = await queue.counts()
    if (counts.unsent > 0 && !force) return { blocked: true, count: counts.unsent }
    if (counts.unsent > 0 && force && session) {
      const lost = (await queue.list()).filter((r) => r.status !== 'acked')
      await api
        .postDiscards(lost.map((r) => ({ client_event_id: r.clientEventId, type: r.type, trip_id: r.tripId, client_at: r.clientAt, reason: 'LAINNYA', reason_text: 'Dihapus saat keluar dari aplikasi', summary: `${r.type} (${r.status})` })))
        .catch(() => {})
    }
    if (session) await api.logout(session).catch(() => {}) // offline: token dropped locally, expires within 24 h
    await wipeLocal(store, cacheStorage)
    return { blocked: false }
  }

  return { login, changePassword, logout, current, deviceId }
}
