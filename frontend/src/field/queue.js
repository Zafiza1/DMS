import { BACKOFF_MS, BATCH_SIZE } from './constants'

export const EVENT_TYPES = ['checkin', 'checklist.submit', 'trip.start', 'stop.arrive', 'stop.complete', 'stop.depart', 'evidence.attach', 'trip.finish']
const UNRESOLVED = ['rejected', 'blocked']

export function backoffDelay(attempts) {
  return BACKOFF_MS[Math.min(Math.max(attempts, 1), BACKOFF_MS.length) - 1]
}

/** ISO 8601 with the device's UTC offset (API-SPEC: `client_at` ISO with offset). */
export function isoWithOffset(date = new Date()) {
  const pad = (n, l = 2) => String(Math.abs(n)).padStart(l, '0')
  const off = -date.getTimezoneOffset()
  const sign = off >= 0 ? '+' : '-'
  return (
    `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}.${pad(date.getMilliseconds(), 3)}` +
    `${sign}${pad(Math.floor(Math.abs(off) / 60))}:${pad(Math.abs(off) % 60)}`
  )
}

/**
 * Ordered outbox + replay (ADR-0006 D5/D6). `seq` defines order; per trip strictly in order; batches of up to 20;
 * a rejected/blocked event blocks later events of the same trip locally, other trips continue.
 */
export function createQueue({ store, api, uuid = () => crypto.randomUUID(), now = () => new Date() }) {
  let chain = Promise.resolve()
  const locked = (fn) => {
    const run = chain.then(fn, fn)
    chain = run.catch(() => {})
    return run
  }
  const list = () => store.all('outbox')

  async function nextSeq() {
    const seq = ((await store.get('meta', 'seq')) || 0) + 1
    await store.put('meta', 'seq', seq)
    return seq
  }

  /** Append an event in order. `planVersion` is the version last seen by the device. */
  function enqueue({ userId, tripId, planVersion, type, payload = {}, onBehalfOf }) {
    if (!EVENT_TYPES.includes(type)) throw new Error(`Unknown event type ${type}`)
    return locked(async () => {
      const record = {
        seq: await nextSeq(),
        clientEventId: uuid(),
        userId,
        tripId,
        planVersion,
        type,
        payload,
        clientAt: isoWithOffset(now()),
        status: 'pending',
        attempts: 0,
        lastError: null,
        serverResult: null,
      }
      if (onBehalfOf) record.onBehalfOf = onBehalfOf
      await store.put('outbox', record.seq, record)
      return record
    })
  }

  /** After a crash mid-send, `sending` records go back to `pending` (the server is idempotent by event id). */
  function recover() {
    return locked(async () => {
      for (const r of await list()) if (r.status === 'sending') await store.put('outbox', r.seq, { ...r, status: 'pending' })
    })
  }

  async function counts() {
    const all = await list()
    const c = { unsent: 0, pending: 0, sending: 0, rejected: 0, blocked: 0, total: all.length }
    for (const r of all) {
      if (r.status in c) c[r.status] += 1
      if (['pending', 'sending', 'rejected', 'blocked'].includes(r.status)) c.unsent += 1
    }
    return c
  }

  function toWire(r) {
    const e = { client_event_id: r.clientEventId, trip_id: r.tripId, plan_version: r.planVersion, type: r.type, client_at: r.clientAt, payload: r.payload }
    if (r.onBehalfOf) e.on_behalf_of = r.onBehalfOf
    return e
  }

  async function applyResults(batch, results) {
    const byId = new Map((results || []).map((x) => [x.client_event_id, x]))
    for (const r of batch) {
      const res = byId.get(r.clientEventId)
      if (!res) {
        await store.put('outbox', r.seq, { ...r, status: 'pending' }) // no result: send again
        continue
      }
      const failure = (code, message) => ({ ...r, status: res.status === 'blocked' ? 'blocked' : 'rejected', lastError: { code, message }, serverResult: res })
      if (res.status === 'accepted' || (res.status === 'duplicate' && res.storedStatus !== 'rejected')) {
        await store.remove('outbox', r.seq) // acked: leaves the queue (D5)
      } else if (res.status === 'duplicate') {
        await store.put('outbox', r.seq, { ...failure(res.code, res.message), status: 'rejected' })
      } else if (res.status === 'rejected' || res.status === 'blocked') {
        await store.put('outbox', r.seq, failure(res.code, res.message))
      } else {
        await store.put('outbox', r.seq, { ...r, status: 'pending' })
      }
    }
  }

  /**
   * One replay pass. Returns `{state}`: `idle` (nothing left to send), `retry` (+ `delayMs`), `needs-auth` (401),
   * `client-too-old` (426) or `error` (whole-batch 4xx other than 401/426/429).
   */
  function replay() {
    return locked(async () => {
      for (;;) {
        const all = await list()
        const blockedTrips = new Set(all.filter((r) => UNRESOLVED.includes(r.status)).map((r) => r.tripId))
        for (const r of all) {
          if (r.status === 'pending' && blockedTrips.has(r.tripId)) await store.put('outbox', r.seq, { ...r, status: 'blocked', lastError: { code: 'DEPENDS_ON_REJECTED_EVENT', message: null } })
        }
        const batch = all.filter((r) => r.status === 'pending' && !blockedTrips.has(r.tripId)).slice(0, BATCH_SIZE)
        if (batch.length === 0) return { state: 'idle' }
        const sending = batch.map((r) => ({ ...r, status: 'sending', attempts: r.attempts + 1 }))
        for (const r of sending) await store.put('outbox', r.seq, r)
        let data
        try {
          data = await api.postBatch(sending.map(toWire))
        } catch (err) {
          const lastError = { code: err.code || (err.network ? 'NETWORK' : `HTTP_${err.status}`), message: err.message }
          for (const r of sending) await store.put('outbox', r.seq, { ...r, status: 'pending', lastError })
          if (err.status === 401) return { state: 'needs-auth' }
          if (err.status === 426) return { state: 'client-too-old' }
          if (err.network || err.status >= 500 || err.status === 429) return { state: 'retry', delayMs: backoffDelay(Math.max(...sending.map((r) => r.attempts))) }
          return { state: 'error', error: lastError }
        }
        await applyResults(sending, data.results)
      }
    })
  }

  return { enqueue, replay, recover, counts, list }
}
