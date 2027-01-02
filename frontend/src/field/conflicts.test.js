import { describe, expect, it, vi } from 'vitest'
import { createAssist } from './assist'
import { FieldApiError } from './fieldApi'
import { createQueue } from './queue'
import { actionsFor, describe as describeRecord, discardInput, groupQueue } from './queueView'
import { createMemoryStore } from './storage/memory'

let n = 0
const uuid = () => `00000000-0000-4000-8000-${String(++n).padStart(12, '0')}`
const ev = (tripId, type, payload = {}) => ({ userId: 'u1', tripId, planVersion: 1, type, payload })
const accepted = (e) => ({ client_event_id: e.client_event_id, status: 'accepted' })

/** Queue where the first trip.start of perjalanan t1 is rejected with `code`. */
async function withRejectedStart(code = 'VEHICLE_DOWNTIME', extraApi = {}) {
  const store = createMemoryStore()
  let refuse = true
  const api = {
    // Like the server: after a rejected event, later events of the same trip in the batch are `blocked`.
    postBatch: vi.fn(async (events) => {
      const failed = new Set()
      return { results: events.map((e) => {
        if (failed.has(e.trip_id)) return { client_event_id: e.client_event_id, status: 'blocked', code: 'DEPENDS_ON_REJECTED_EVENT' }
        if (refuse && e.type === 'trip.start') { failed.add(e.trip_id); return { client_event_id: e.client_event_id, status: 'rejected', code, message: 'Kendaraan sedang diblokir' } }
        return accepted(e)
      }) }
    }),
    postDiscards: vi.fn(async (discards) => ({ results: discards.map((d) => ({ client_event_id: d.client_event_id, status: 'recorded' })) })),
    ...extraApi,
  }
  const queue = createQueue({ store, api, uuid })
  await queue.enqueue(ev('t1', 'trip.start'))
  await queue.enqueue(ev('t1', 'stop.arrive', { stop_id: 's1' }))
  await queue.enqueue(ev('t2', 'checkin'))
  await queue.replay()
  return { store, api, queue, allow: () => { refuse = false } }
}

describe('resend (Coba lagi)', () => {
  it('re-queues the rejected event under a new id in the same place and frees what it blocked', async () => {
    const { api, queue, allow } = await withRejectedStart()
    let [start, arrive] = await queue.list()
    expect([start.status, arrive.status]).toEqual(['rejected', 'blocked'])
    const oldId = start.clientEventId

    allow()
    await queue.resend(start.seq, { planVersion: 4 })
    ;[start, arrive] = await queue.list()
    expect(start).toMatchObject({ status: 'pending', resendOf: oldId, planVersion: 4, clientAt: start.clientAt })
    expect(start.clientEventId).not.toBe(oldId)
    expect(arrive).toMatchObject({ status: 'pending', planVersion: 4 })

    await queue.replay()
    expect(await queue.list()).toEqual([])
    expect(api.postBatch.mock.calls.at(-1)[0].map((e) => e.type)).toEqual(['trip.start', 'stop.arrive'])
  })
})

describe('a stop result that was already recorded', () => {
  const done = { stop_id: 's1', result: 'delivered' }
  /** The phone as an older app version left it: the repeat refused, the rest of the day stuck behind it. */
  async function stuck(postBatch) {
    const { store, api, queue } = await withRejectedStart('X', { postBatch: vi.fn(postBatch) })
    for (const r of await queue.list()) await store.remove('outbox', r.seq)
    await store.put('outbox', 11, { ...ev('t1', 'stop.complete', done), seq: 11, clientEventId: 'old', status: 'rejected', attempts: 1, lastError: { code: 'STOP_ALREADY_COMPLETED' } })
    await store.put('outbox', 12, { ...ev('t1', 'stop.depart', { stop_id: 's1' }), seq: 12, clientEventId: 'next', status: 'blocked', attempts: 0, lastError: { code: 'DEPENDS_ON_REJECTED_EVENT' } })
    return { api, queue }
  }

  it('is sent once more when the app opens, and what it held back goes out', async () => {
    const { api, queue } = await stuck(async (events) => ({ results: events.map((e) => (e.type === 'stop.complete' ? { client_event_id: e.client_event_id, status: 'duplicate', storedStatus: 'accepted' } : accepted(e))) }))
    await queue.recover()
    await queue.replay()
    expect(await queue.list()).toEqual([])
    expect(api.postBatch.mock.calls.at(-1)[0].map((e) => e.type)).toEqual(['stop.complete', 'stop.depart'])
  })

  it('is not sent for ever when the server still refuses, and discarding it keeps the later records', async () => {
    const { queue } = await stuck(async (events) => ({ results: events.map((e) => (e.type === 'stop.complete' ? { client_event_id: e.client_event_id, status: 'rejected', code: 'STOP_ALREADY_COMPLETED' } : { client_event_id: e.client_event_id, status: 'blocked', code: 'DEPENDS_ON_REJECTED_EVENT' })) }))
    await queue.recover()
    await queue.replay()
    await queue.recover()
    const [complete, depart] = await queue.list()
    expect([complete.status, depart.status]).toEqual(['rejected', 'blocked'])
    expect((await queue.discardSet(complete.seq)).map((r) => r.type)).toEqual(['stop.complete'])
    await queue.discard(complete.seq, { reason: 'SALAH_INPUT', summary: 's' })
    const left = await queue.list()
    expect(left.map((r) => [r.type, r.status])).toEqual([['stop.depart', 'pending']])
    expect(left[0].clientEventId).not.toBe(depart.clientEventId) // the server kept the old id as blocked
  })

  it('is queued once when the button is pressed twice', async () => {
    const { queue } = await stuck(async (events) => ({ results: events.map(accepted) }))
    const first = await queue.enqueue(ev('t3', 'stop.complete', done))
    expect((await queue.enqueue(ev('t3', 'stop.complete', done))).seq).toBe(first.seq)
    expect((await queue.enqueue(ev('t3', 'stop.complete', { ...done, stop_id: 's2' }))).seq).not.toBe(first.seq)
  })
})

describe('discard (Buang)', () => {
  it('sends one notice for the event and its dependents, then removes them', async () => {
    const { api, queue } = await withRejectedStart('TRIP_CANCELLED')
    const [start] = await queue.list()
    expect((await queue.discardSet(start.seq)).map((r) => r.type)).toEqual(['trip.start', 'stop.arrive'])
    const res = await queue.discard(start.seq, { reason: 'TIDAK_JADI', summary: 'Mulai perjalanan - TR-1' })
    expect(res).toEqual({ sent: 2, offline: false })
    const notices = api.postDiscards.mock.calls[0][0]
    expect(notices.map((d) => [d.type, d.reason])).toEqual([['trip.start', 'TIDAK_JADI'], ['stop.arrive', 'TIDAK_JADI']])
    expect(notices[0]).not.toHaveProperty('reason_text')
    expect(await queue.list()).toEqual([])
  })

  it('keeps the records as discard_pending offline and sends the notice on the next replay', async () => {
    const offline = vi.fn().mockRejectedValueOnce(new FieldApiError('x', { network: true })).mockResolvedValue({ results: [] })
    const { queue } = await withRejectedStart('TRIP_CANCELLED', { postDiscards: offline })
    const [start] = await queue.list()
    expect(await queue.discard(start.seq, { reason: 'LAINNYA', reasonText: 'salah trip', summary: 's' })).toMatchObject({ offline: true })
    expect((await queue.list()).map((r) => r.status)).toEqual(['discard_pending', 'discard_pending'])
    expect((await queue.counts()).unsent).toBe(2)
    await queue.replay()
    expect(offline.mock.calls[1][0][0]).toMatchObject({ reason: 'LAINNYA', reason_text: 'salah trip' })
    expect(await queue.list()).toEqual([])
  })

  it('refuses to discard something that is not a problem', async () => {
    const store = createMemoryStore()
    const queue = createQueue({ store, api: {}, uuid })
    const r = await queue.enqueue(ev('t1', 'checkin'))
    await expect(queue.discard(r.seq, { reason: 'TIDAK_JADI', summary: 's' })).rejects.toThrow()
  })
})

describe('queue view rules', () => {
  const rec = (type, code, status = 'rejected') => ({ seq: 1, tripId: 't1', type, status, payload: { stop_id: 's1' }, lastError: { code } })
  it('offers resend only when the cause can go away and keeps a valid start', () => {
    expect(actionsFor(rec('checkin', 'CHECKIN_TOO_EARLY'))).toEqual({ resend: true, discard: true })
    expect(actionsFor(rec('stop.complete', 'STOP_ALREADY_COMPLETED'))).toEqual({ resend: false, discard: true })
    expect(actionsFor(rec('trip.start', 'VEHICLE_DOWNTIME'))).toEqual({ resend: true, discard: false })
    expect(actionsFor(rec('trip.start', 'TRIP_CANCELLED'))).toEqual({ resend: false, discard: true })
    expect(actionsFor(rec('checkin', 'X', 'blocked'))).toEqual({ resend: false, discard: false })
  })

  it('describes and groups records, problems first', () => {
    const trips = [{ id: 't1', code: 'TR-1', stops: [{ id: 's1', label: 'PT A' }] }, { id: 't2', code: 'TR-2', stops: [] }]
    expect(describeRecord({ type: 'evidence.attach', tripId: 't1', payload: { stop_id: 's1', kind: 'signature' } }, trips)).toEqual({ label: 'Tanda tangan · PT A', tripCode: 'TR-1' })
    const groups = groupQueue([{ seq: 1, tripId: 't2', type: 'checkin', status: 'pending' }, { seq: 2, tripId: 't1', type: 'checkin', status: 'rejected' }], trips)
    expect(groups.map((g) => g.tripCode)).toEqual(['TR-1', 'TR-2'])
    expect(discardInput(rec('checkin', 'X'), trips, {}).error).toMatch(/alasan/)
    expect(discardInput(rec('checkin', 'X'), trips, { reason: 'LAINNYA' }).error).toMatch(/Lainnya/)
    expect(discardInput(rec('checkin', 'X'), trips, { reason: 'SALAH_INPUT' })).toEqual({ reason: 'SALAH_INPUT', reasonText: null, summary: 'Lapor hadir · PT A - TR-1 (X)' })
  })
})

describe('supervisor assist', () => {
  it('uploads the previous user queue as that user, discards unsendable evidence, then wipes with every id', async () => {
    const store = createMemoryStore()
    await store.put('meta', 'deviceId', 'dev-1')
    const api = {
      assistIssue: vi.fn(async () => ({ token: 'assist-tok', sessionId: 'sess', expiresAt: 'x' })),
      assistUpload: vi.fn(async (_s, body) => ({ results: (body.events || []).map((e) => (e.type === 'trip.finish' ? { client_event_id: e.client_event_id, status: 'rejected', code: 'TRIP_NOT_STARTED' } : accepted(e))), discards: [] })),
      assistWipe: vi.fn(async () => ({ ok: true })),
    }
    const queue = createQueue({ store, api, uuid })
    await queue.enqueue(ev('t1', 'checkin'))
    await queue.enqueue(ev('t1', 'evidence.attach', { stop_id: 's1', kind: 'photo', client_upload_id: 'blob-1' }))
    await queue.enqueue(ev('t1', 'trip.finish'))
    const assist = createAssist({ store, api, queue, cacheStorage: null })

    const s = await assist.issue({ username: 'spv', password: 'pw' })
    expect(api.assistIssue).toHaveBeenCalledWith({ username: 'spv', password: 'pw', device_id: 'dev-1', previous_user_id: 'u1' })
    expect(s).toMatchObject({ token: 'assist-tok', deviceId: 'dev-1', previousUserId: 'u1' })

    const res = await assist.upload(s)
    const sent = api.assistUpload.mock.calls[0][1].events
    expect(sent.map((e) => [e.type, e.user_id])).toEqual([['checkin', 'u1'], ['trip.finish', 'u1']])
    expect(api.assistUpload.mock.calls[1][1].discards).toHaveLength(1)
    expect(res).toMatchObject({ accepted: 1, discarded: 1 })
    expect(res.refused.map((r) => r.type)).toEqual(['trip.finish'])

    await assist.discardRefused(s, res.refused, { reason: 'SUDAH_DITANGANI_SUPERVISOR' })
    expect(api.assistUpload.mock.calls[2][1].discards[0]).toMatchObject({ type: 'trip.finish', reason: 'SUDAH_DITANGANI_SUPERVISOR' })

    await assist.wipe(s)
    expect(api.assistWipe.mock.calls[0][1]).toMatchObject({ device_id: 'dev-1', previous_user_id: 'u1', event_count: 3 })
    expect(await store.all('outbox')).toEqual([])
  })
})
