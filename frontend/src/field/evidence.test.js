import { describe, expect, it, vi } from 'vitest'
import { EvidenceError, QUOTA_MAX_BYTES, createEvidence } from './evidence'
import { FieldApiError } from './fieldApi'
import { fitWithin } from './media'
import { createQueue } from './queue'
import { createMemoryStore } from './storage/memory'

let n = 0
const uuid = () => `00000000-0000-4000-8000-${String(++n).padStart(12, '0')}`
const trip = { id: 't1', planVersion: 2 }
const bytes = (size) => new Uint8Array(size).buffer

function setup({ upload = async () => ({ uploadId: 'srv-1' }), postBatch = async (events) => ({ results: events.map((e) => ({ client_event_id: e.client_event_id, status: 'accepted' })) }) } = {}) {
  const store = createMemoryStore()
  const api = { upload: vi.fn(upload), postBatch: vi.fn(postBatch) }
  const queue = createQueue({ store, api, uuid })
  const evidence = createEvidence({ store, queue, uuid })
  return { store, api, queue, evidence }
}
const photo = (evidence) => evidence.add({ userId: 'u1', trip, stopId: 's1', kind: 'photo', bytes: bytes(1000), type: 'image/jpeg' })

describe('evidence capture and upload', () => {
  it('uploads the blob first, sends the event with the server upload id, then drops the blob', async () => {
    const { store, api, queue, evidence } = setup()
    const rec = await photo(evidence)
    expect(rec.payload).toMatchObject({ stop_id: 's1', kind: 'photo' })
    expect(await store.get('blobs', rec.payload.client_upload_id)).toMatchObject({ kind: 'photo', tripId: 't1', stopId: 's1' })

    expect(await queue.replay()).toEqual({ state: 'idle' })
    expect(api.upload).toHaveBeenCalledWith(expect.objectContaining({ clientUploadId: rec.payload.client_upload_id, tripId: 't1', stopId: 's1', kind: 'photo', type: 'image/jpeg' }))
    const wire = api.postBatch.mock.calls[0][0][0]
    expect(wire.payload).toEqual({ stop_id: 's1', kind: 'photo', upload_id: 'srv-1' })
    expect(await queue.list()).toEqual([])
    expect(await store.all('blobs')).toEqual([])
  })

  it('holds the finish of the trip until its photos are uploaded', async () => {
    let down = true
    const { api, queue, evidence } = setup({ upload: async () => { if (down) throw new FieldApiError('server', { status: 500 }); return { uploadId: 'srv-9' } } })
    await photo(evidence)
    await queue.enqueue({ userId: 'u1', tripId: 't1', planVersion: 2, type: 'trip.finish' })
    expect((await queue.replay()).state).toBe('retry')
    expect(api.postBatch).not.toHaveBeenCalled()
    down = false
    expect(await queue.replay()).toEqual({ state: 'idle' })
    expect(api.postBatch.mock.calls.flatMap(([b]) => b.map((e) => e.type))).toEqual(['evidence.attach', 'trip.finish'])
  })

  it('a refused step holds back only what was recorded after it, and a photo held by an older version is freed', async () => {
    let down = true
    const { store, api, queue, evidence } = setup({
      upload: async () => { if (down) throw new FieldApiError('server', { status: 500 }); return { uploadId: 'srv-9' } },
      postBatch: async (events) => ({ results: events.map((e) => ({ client_event_id: e.client_event_id, status: e.type === 'stop.complete' ? 'rejected' : 'accepted', code: 'VALIDATION_FAILED' })) }),
    })
    const early = await photo(evidence)
    const refused = await queue.enqueue({ userId: 'u1', tripId: 't1', planVersion: 2, type: 'stop.complete', payload: { stop_id: 's1' } })
    await photo(evidence)
    await queue.replay()
    expect((await queue.list()).map((r) => r.status)).toEqual(['pending', 'rejected', 'blocked'])

    await store.remove('outbox', refused.seq)
    await store.put('outbox', early.seq, { ...early, status: 'blocked', lastError: { code: 'DEPENDS_ON_REJECTED_EVENT' } })
    down = false
    await queue.replay()
    expect(await queue.list()).toEqual([])
    expect(api.postBatch.mock.calls.at(-1)[0].map((e) => e.type)).toEqual(['evidence.attach', 'evidence.attach'])
  })

  it('a photo the server refuses does not hold the steps after it', async () => {
    const { api, queue, evidence } = setup({ postBatch: async (events) => {
      let refused = false
      return { results: events.map((e) => {
        if (refused) return { client_event_id: e.client_event_id, status: 'blocked', code: 'DEPENDS_ON_REJECTED_EVENT' }
        refused = e.type === 'evidence.attach'
        return { client_event_id: e.client_event_id, status: refused ? 'rejected' : 'accepted', code: 'CONFLICT' }
      }) }
    } })
    await photo(evidence)
    await queue.enqueue({ userId: 'u1', tripId: 't1', planVersion: 2, type: 'stop.depart', payload: { stop_id: 's1' } })
    await queue.enqueue({ userId: 'u1', tripId: 't1', planVersion: 2, type: 'trip.finish' })
    await queue.replay()
    expect((await queue.list()).map((r) => [r.type, r.status])).toEqual([['evidence.attach', 'rejected']])
    expect(api.postBatch.mock.calls.at(-1)[0].map((e) => e.type)).toEqual(['stop.depart', 'trip.finish'])
  })

  it('keeps the photo queued while offline and lets other events through', async () => {
    const { store, api, queue, evidence } = setup({ upload: async () => { throw new FieldApiError('offline', { network: true }) } })
    await photo(evidence)
    await queue.enqueue({ userId: 'u1', tripId: 't1', planVersion: 2, type: 'stop.depart', payload: { stop_id: 's1' } })

    const res = await queue.replay()
    expect(res.state).toBe('retry')
    expect(api.postBatch).toHaveBeenCalledTimes(1)
    expect(api.postBatch.mock.calls[0][0].map((e) => e.type)).toEqual(['stop.depart'])
    const left = await queue.list()
    expect(left).toHaveLength(1)
    expect(left[0]).toMatchObject({ type: 'evidence.attach', status: 'pending', lastError: { code: 'NETWORK' } })
    expect(await store.all('blobs')).toHaveLength(1)
  })

  it('marks a refused file rejected without blocking later events of the trip', async () => {
    const { api, queue, evidence } = setup({ upload: async () => { throw new FieldApiError('Batas foto tercapai', { status: 409, code: 'UPLOAD_LIMIT_REACHED' }) } })
    await photo(evidence)
    await queue.enqueue({ userId: 'u1', tripId: 't1', planVersion: 2, type: 'stop.depart', payload: { stop_id: 's1' } })
    expect(await queue.replay()).toEqual({ state: 'idle' })
    expect(api.postBatch.mock.calls[0][0].map((e) => e.type)).toEqual(['stop.depart'])
    const [left] = await queue.list()
    expect(left).toMatchObject({ type: 'evidence.attach', status: 'rejected', lastError: { code: 'UPLOAD_LIMIT_REACHED' } })
  })

  it('refuses files over the limits and when the device store is full', async () => {
    const { evidence } = setup()
    await expect(evidence.add({ userId: 'u1', trip, stopId: 's1', kind: 'signature', bytes: bytes(201 * 1024), type: 'image/png' })).rejects.toMatchObject({ code: 'TOO_LARGE' })
    const { evidence: full, store } = setup()
    await store.put('blobs', 'x', { bytes: bytes(QUOTA_MAX_BYTES - 500) })
    await expect(photo(full)).rejects.toBeInstanceOf(EvidenceError)
  })
})

describe('fitWithin', () => {
  it('scales the long edge down to 1600 and never up', () => {
    expect(fitWithin(4000, 3000)).toEqual({ width: 1600, height: 1200 })
    expect(fitWithin(3000, 4000)).toEqual({ width: 1200, height: 1600 })
    expect(fitWithin(800, 600)).toEqual({ width: 800, height: 600 })
  })
})
