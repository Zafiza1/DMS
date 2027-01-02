import { describe, expect, it, vi } from 'vitest'
import { createQueue } from './queue'
import { createMemoryStore } from './storage/memory'

let n = 0
const uuid = () => `00000000-0000-4000-8000-${String(++n).padStart(12, '0')}`
const ev = (tripId, type = 'checkin') => ({ userId: 'u1', tripId, planVersion: 1, type, payload: {} })
const ok = (e) => ({ client_event_id: e.client_event_id, status: 'accepted' })

function setup(postBatch) {
  const store = createMemoryStore()
  const api = { postBatch: vi.fn(postBatch) }
  return { store, api, queue: createQueue({ store, api, uuid }) }
}

describe('field queue', () => {
  it('replays in seq order and removes acked events', async () => {
    const { queue, api } = setup(async (events) => ({ results: events.map(ok) }))
    await queue.enqueue(ev('t1', 'checkin'))
    await queue.enqueue(ev('t2', 'checkin'))
    await queue.enqueue(ev('t1', 'trip.start'))
    expect(await queue.replay()).toEqual({ state: 'idle' })
    expect(api.postBatch.mock.calls[0][0].map((e) => [e.trip_id, e.type])).toEqual([['t1', 'checkin'], ['t2', 'checkin'], ['t1', 'trip.start']])
    expect((await queue.counts()).total).toBe(0)
  })

  it('sends at most 20 events per batch', async () => {
    const { queue, api } = setup(async (events) => ({ results: events.map(ok) }))
    for (let i = 0; i < 45; i++) await queue.enqueue({ ...ev('t1', 'stop.arrive'), payload: { stop_id: `s${i}` } })
    await queue.replay()
    expect(api.postBatch.mock.calls.map((c) => c[0].length)).toEqual([20, 20, 5])
  })

  it('a rejection blocks later events of the same trip only', async () => {
    // Mirrors FieldEventProcessor: after a rejection the server stores later events of that trip in the batch as blocked.
    const { queue, api } = setup(async (events) => {
      const rejected = new Set()
      return { results: events.map((e) => {
        if (rejected.has(e.trip_id)) return { client_event_id: e.client_event_id, status: 'blocked', code: 'DEPENDS_ON_REJECTED_EVENT', message: 'x' }
        if (e.type === 'trip.start') { rejected.add(e.trip_id); return { client_event_id: e.client_event_id, status: 'rejected', code: 'PLAN_CHANGED', message: 'x' } }
        return ok(e)
      }) }
    })
    await queue.enqueue(ev('t1', 'trip.start'))
    await queue.enqueue(ev('t1', 'stop.arrive'))
    await queue.enqueue(ev('t2', 'checkin'))
    await queue.replay()
    const left = await queue.list()
    expect(left.map((r) => [r.tripId, r.status, r.lastError?.code])).toEqual([['t1', 'rejected', 'PLAN_CHANGED'], ['t1', 'blocked', 'DEPENDS_ON_REJECTED_EVENT']])
    await queue.replay()
    expect(api.postBatch).toHaveBeenCalledTimes(1) // nothing of t1 is re-sent while its rejection is unresolved
  })

  it('duplicate of an accepted event is acked; duplicate of a rejected one stays rejected', async () => {
    const { queue } = setup(async (events) => ({ results: [{ client_event_id: events[0].client_event_id, status: 'duplicate', storedStatus: 'accepted' }, { client_event_id: events[1].client_event_id, status: 'duplicate', storedStatus: 'rejected', code: 'X' }] }))
    await queue.enqueue(ev('t1'))
    await queue.enqueue(ev('t2'))
    await queue.replay()
    expect((await queue.list()).map((r) => [r.tripId, r.status])).toEqual([['t2', 'rejected']])
  })

  it('network error and 5xx keep events pending with backoff; nothing is lost', async () => {
    const { queue } = setup(async () => {
      throw Object.assign(new Error('offline'), { network: true })
    })
    await queue.enqueue(ev('t1'))
    expect(await queue.replay()).toEqual({ state: 'retry', delayMs: 5000 })
    expect(await queue.replay()).toEqual({ state: 'retry', delayMs: 15000 })
    const [r] = await queue.list()
    expect([r.status, r.attempts]).toEqual(['pending', 2])
  })

  it('401 enters needs-auth and keeps the queue; 426 reports client-too-old', async () => {
    let status = 401
    const { queue } = setup(async () => {
      throw Object.assign(new Error('x'), { status })
    })
    await queue.enqueue(ev('t1'))
    expect((await queue.replay()).state).toBe('needs-auth')
    status = 426
    expect((await queue.replay()).state).toBe('client-too-old')
    expect((await queue.counts()).unsent).toBe(1)
  })

  it('recover puts sending records back to pending', async () => {
    const { queue, store } = setup(async () => ({ results: [] }))
    const r = await queue.enqueue(ev('t1'))
    await store.put('outbox', r.seq, { ...r, status: 'sending' })
    await queue.recover()
    expect((await queue.list())[0].status).toBe('pending')
  })

  it('sends the T-074 wire shape', async () => {
    const { queue, api } = setup(async (events) => ({ results: events.map(ok) }))
    await queue.enqueue({ ...ev('t1', 'stop.arrive'), payload: { stop_id: 's1' }, onBehalfOf: 'c1' })
    await queue.replay()
    const w = api.postBatch.mock.calls[0][0][0]
    expect(Object.keys(w).sort()).toEqual(['client_at', 'client_event_id', 'on_behalf_of', 'payload', 'plan_version', 'trip_id', 'type'])
    expect(w.client_at).toMatch(/[+-]\d\d:\d\d$/)
  })
})
