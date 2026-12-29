import { describe, expect, it, vi } from 'vitest'
import { createQueue } from './queue'
import { createSessionService, wipeLocal } from './session'
import { createMemoryStore } from './storage/memory'

const U1 = { id: 'u1', name: 'Sopir', role: 'driver' }
function setup(user = U1) {
  const store = createMemoryStore()
  const api = {
    login: vi.fn(async () => ({ token: 'tok', expiresAt: 'x', user })),
    logout: vi.fn(async () => ({})),
    postDiscards: vi.fn(async () => ({})),
    postBatch: vi.fn(),
  }
  const caches = new Map([['dms-field-shell-1', 1], ['other', 2]])
  const cacheStorage = { keys: async () => [...caches.keys()], delete: async (k) => caches.delete(k) }
  let n = 0
  const queue = createQueue({ store, api, uuid: () => `id${++n}` })
  const session = createSessionService({ store, api, queue, cacheStorage, uuid: () => `dev${++n}` })
  return { store, api, queue, session, caches }
}

describe('field session', () => {
  it('logs in with a generated device id and stores the session', async () => {
    const { session, api, store } = setup()
    await session.login({ username: 'a@x.id', password: 'pw' })
    expect(api.login.mock.calls[0][0]).toMatchObject({ username: 'a@x.id', device_name: 'Peramban' })
    expect((await store.get('session', 'current')).token).toBe('tok')
    expect(api.login.mock.calls[0][0].device_id).toBe(await session.deviceId())
  })

  it('refuses another user while a queue exists and revokes the new token', async () => {
    const { session, queue, api } = setup({ id: 'u2', name: 'Lain' })
    await queue.enqueue({ userId: 'u1', tripId: 't', planVersion: 1, type: 'checkin' })
    await expect(session.login({ username: 'b@x.id', password: 'pw' })).rejects.toMatchObject({ code: 'QUEUE_OTHER_USER' })
    expect(api.logout).toHaveBeenCalled()
    expect((await queue.counts()).unsent).toBe(1)
  })

  it('logout with unsent items is blocked until forced; forced logout wipes IndexedDB and all caches', async () => {
    const { session, queue, store, caches, api } = setup()
    await session.login({ username: 'a@x.id', password: 'pw' })
    await queue.enqueue({ userId: 'u1', tripId: 't', planVersion: 1, type: 'checkin' })
    expect(await session.logout()).toEqual({ blocked: true, count: 1 })
    expect(await store.get('session', 'current')).toBeDefined()
    await session.logout({ force: true })
    expect(api.postDiscards).toHaveBeenCalledTimes(1)
    expect(api.logout).toHaveBeenCalled()
    expect(await store.all('outbox')).toEqual([])
    expect(await store.get('session', 'current')).toBeUndefined()
    expect(await store.get('meta', 'deviceId')).toBeUndefined()
    expect(caches.size).toBe(0)
  })

  it('clean logout with an empty queue wipes without discard notices', async () => {
    const { session, api, caches } = setup()
    await session.login({ username: 'a@x.id', password: 'pw' })
    expect(await session.logout()).toEqual({ blocked: false })
    expect(api.postDiscards).not.toHaveBeenCalled()
    expect(caches.size).toBe(0)
  })

  it('wipeLocal works without Cache Storage', async () => {
    const store = createMemoryStore()
    await store.put('meta', 'x', 1)
    await wipeLocal(store, null)
    expect(await store.get('meta', 'x')).toBeUndefined()
  })
})
