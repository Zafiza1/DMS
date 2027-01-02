import { BACKOFF_MS, BATCH_SIZE } from './constants'

export const EVENT_TYPES = ['checkin', 'checklist.submit', 'trip.start', 'stop.arrive', 'stop.complete', 'stop.depart', 'evidence.attach', 'trip.finish']
const UNRESOLVED = ['rejected', 'blocked']
/** Happens once per trip or stop: pressing the button again while it waits adds nothing. */
const ONCE = ['trip.start', 'trip.finish', 'stop.arrive', 'stop.complete', 'stop.depart']
/** The server already has this step, so what was recorded after it stays valid. */
const ALREADY_DONE = ['STOP_ALREADY_COMPLETED', 'TRIP_ALREADY_STARTED']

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

/** Outbox record → wire event. `client_upload_id` only links an event to its blob on the device. */
export function toWire(r) {
  const { client_upload_id: _local, ...payload } = r.payload || {}
  const e = { client_event_id: r.clientEventId, trip_id: r.tripId, plan_version: r.planVersion, type: r.type, client_at: r.clientAt, payload }
  if (r.onBehalfOf) e.on_behalf_of = r.onBehalfOf
  return e
}

/** Outbox record → discard notice (ADR-0006 D9). */
export function toDiscard(r) {
  const d = { client_event_id: r.clientEventId, type: r.type, trip_id: r.tripId, client_at: r.clientAt, reason: r.discard.reason, summary: r.discard.summary }
  if (r.discard.reasonText) d.reason_text = r.discard.reasonText
  return d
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
    if (!EVENT_TYPES.includes(type)) throw new Error(`Jenis kejadian tidak dikenal ${type}`)
    return locked(async () => {
      if (ONCE.includes(type)) {
        const waiting = (await list()).find((r) => r.tripId === tripId && r.type === type && r.payload?.stop_id === payload.stop_id && ['pending', 'sending', 'blocked'].includes(r.status))
        if (waiting) return waiting
      }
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

  /**
   * After a crash mid-send, `sending` records go back to `pending` (the server is idempotent by event id). A stop
   * result refused as already recorded is sent once more: the server now takes an identical repeat as done.
   */
  function recover() {
    return locked(async () => {
      const all = await list()
      for (const r of all) {
        if (r.status === 'sending') await store.put('outbox', r.seq, { ...r, status: 'pending' })
        if (r.status === 'rejected' && r.lastError?.code === 'STOP_ALREADY_COMPLETED' && !r.resendOf) await requeue(all, r, r.planVersion)
      }
    })
  }

  async function counts() {
    const all = await list()
    const c = { unsent: 0, pending: 0, sending: 0, rejected: 0, blocked: 0, discard_pending: 0, total: all.length }
    for (const r of all) {
      if (r.status in c) c[r.status] += 1
      if (['pending', 'sending', 'rejected', 'blocked', 'discard_pending'].includes(r.status)) c.unsent += 1
    }
    return c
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
      if (res.status === 'accepted' || (res.status === 'duplicate' && !UNRESOLVED.includes(res.storedStatus))) {
        await store.remove('outbox', r.seq) // acked: leaves the queue (D5)
        if (r.payload?.client_upload_id) await store.remove('blobs', r.payload.client_upload_id) // and its photo or signature
      } else if (res.status === 'duplicate') {
        await store.put('outbox', r.seq, { ...failure(res.code, res.message), status: res.storedStatus })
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
  /**
   * Upload the binaries of pending `evidence.attach` events that have no server `upload_id` yet (ADR-0006 D7).
   * A network failure stops uploading for this pass; a refused file marks only that event rejected.
   * Returns true when an upload failed for lack of network.
   */
  async function prepareUploads(all, tried) {
    for (const r of all) {
      if (r.type !== 'evidence.attach' || r.status !== 'pending' || r.payload?.upload_id || heldBack(all, r) || tried.has(r.seq)) continue
      tried.add(r.seq)
      const blob = await store.get('blobs', r.payload.client_upload_id)
      if (!blob) {
        await store.put('outbox', r.seq, { ...r, status: 'rejected', lastError: { code: 'EVIDENCE_FILE_MISSING', message: 'Berkas foto atau tanda tangan tidak ada lagi di perangkat' } })
        continue
      }
      try {
        const res = await api.upload({ clientUploadId: r.payload.client_upload_id, tripId: r.tripId, stopId: r.payload.stop_id, kind: r.payload.kind, capturedAt: blob.capturedAt, bytes: blob.bytes, type: blob.type })
        await store.put('outbox', r.seq, { ...r, payload: { ...r.payload, upload_id: res.uploadId }, lastError: null })
      } catch (err) {
        const lastError = { code: err.code || (err.network ? 'NETWORK' : `HTTP_${err.status}`), message: err.message }
        if (err.network || err.status >= 500 || err.status === 429 || err.status === 401 || err.status === 426) {
          await store.put('outbox', r.seq, { ...r, attempts: r.attempts + 1, lastError })
          return true
        }
        await store.put('outbox', r.seq, { ...r, status: 'rejected', attempts: r.attempts + 1, lastError })
      }
    }
    return false
  }

  /** Blocked records of the same trip after `seq`: they wait for the rejected one (D9). */
  const dependentsOf = (all, r) => (r.type === 'evidence.attach' ? [] : all.filter((x) => x.tripId === r.tripId && x.seq > r.seq && x.status === 'blocked'))

  /** Held by an earlier refused event of the trip. A refused photo or signature holds nothing (ADR-0006 D7). */
  const heldBack = (all, r) => all.some((x) => x.tripId === r.tripId && x.seq < r.seq && x.status === 'rejected' && x.type !== 'evidence.attach')

  /**
   * "Coba lagi" (D9): the rejected record becomes a new event (new `clientEventId`, same place in the order, same
   * `clientAt`, `resendOf` = the old id) and the events it blocked go back to pending. `planVersion` is the trip's
   * current version after the app refreshed it.
   */
  function resend(seq, { planVersion } = {}) {
    return locked(async () => {
      const all = await list()
      const r = all.find((x) => x.seq === seq)
      if (!r || r.status !== 'rejected') throw new Error('Data ini tidak bisa dikirim ulang')
      await requeue(all, r, planVersion ?? r.planVersion)
    })
  }

  async function requeue(all, r, version) {
    await store.put('outbox', r.seq, {
      ...r, clientEventId: uuid(), resendOf: r.clientEventId, status: 'pending', attempts: 0, lastError: null, serverResult: null, planVersion: version,
    })
    await release(dependentsOf(all, r), version)
  }

  /**
   * A held record with no refused step before it waits for nothing: an older version also held what came earlier, and
   * the server holds the rest of a batch after a refused photo. Each record is freed once per pass.
   */
  async function freeUnheld(freed) {
    const all = await list()
    for (const r of all) {
      if (r.status !== 'blocked' || freed.has(r.seq) || heldBack(all, r)) continue
      freed.add(r.seq)
      await release([r], r.planVersion)
    }
  }

  /** Blocked events wait again. The server may have stored them as blocked, so they get a new id too. */
  async function release(records, version) {
    for (const d of records) {
      await store.put('outbox', d.seq, { ...d, ...(d.serverResult ? { clientEventId: uuid(), serverResult: null } : {}), status: 'pending', lastError: null, planVersion: version })
    }
  }

  /** Records a discard would remove: the record itself and the blocked records that depend on it (none when the step was already done). */
  async function discardSet(seq) {
    const all = await list()
    const r = all.find((x) => x.seq === seq)
    return r ? [r, ...(ALREADY_DONE.includes(r.lastError?.code) ? [] : dependentsOf(all, r))] : []
  }

  /**
   * "Buang" (D9): marks the record and its dependents `discard_pending` with the reason; the notice goes out at once
   * when online, else on the next replay. Records and blobs are deleted only after the server acknowledged the notice.
   */
  async function discard(seq, { reason, reasonText, summary }) {
    const targets = await discardSet(seq)
    if (!targets.length || !['rejected', 'blocked'].includes(targets[0].status)) throw new Error('Data ini tidak bisa dibuang')
    await locked(async () => {
      for (const r of targets) {
        const text = r === targets[0] ? summary : `${summary} (ikut dibuang: ${r.type})`
        await store.put('outbox', r.seq, { ...r, status: 'discard_pending', discard: { reason, reasonText: reasonText || null, summary: text.slice(0, 255) } })
      }
      if (ALREADY_DONE.includes(targets[0].lastError?.code)) await release(dependentsOf(await list(), targets[0]), targets[0].planVersion)
    })
    return flushDiscards()
  }

  /** Send pending discard notices. Returns `{sent, offline}`. */
  function flushDiscards() {
    return locked(async () => {
      const pending = (await list()).filter((r) => r.status === 'discard_pending')
      let sent = 0
      for (let i = 0; i < pending.length; i += 50) {
        const chunk = pending.slice(i, i + 50)
        try {
          await api.postDiscards(chunk.map(toDiscard))
        } catch (err) {
          if (err.network || err.status >= 500 || err.status === 429 || err.status === 401) return { sent, offline: true }
          for (const r of chunk) await store.put('outbox', r.seq, { ...r, lastError: { code: err.code || `HTTP_${err.status}`, message: err.message } })
          return { sent, offline: false, error: err }
        }
        for (const r of chunk) {
          await store.remove('outbox', r.seq)
          if (r.payload?.client_upload_id) await store.remove('blobs', r.payload.client_upload_id)
        }
        sent += chunk.length
      }
      return { sent, offline: false }
    })
  }

  function replay() {
    return flushDiscards().then(() => replayEvents())
  }

  function replayEvents() {
    return locked(async () => {
      const tried = new Set()
      const freed = new Set()
      let uploadStalled = false
      for (;;) {
        await freeUnheld(freed)
        let all = await list()
        if (all.some((r) => r.type === 'evidence.attach' && r.status === 'pending' && !r.payload?.upload_id)) {
          uploadStalled = (await prepareUploads(all, tried)) || uploadStalled
          all = await list()
        }
        for (const r of all) {
          if (r.status === 'pending' && heldBack(all, r)) await store.put('outbox', r.seq, { ...r, status: 'blocked', lastError: { code: 'DEPENDS_ON_REJECTED_EVENT', message: null } })
        }
        // The server takes no photo after the finish, so the finish waits for the photos recorded before it.
        const waitsForPhoto = (r) => r.type === 'trip.finish' && all.some((x) => x.tripId === r.tripId && x.seq < r.seq && x.type === 'evidence.attach' && x.status === 'pending' && !x.payload?.upload_id)
        const ready = (r) => r.status === 'pending' && !heldBack(all, r) && (r.type !== 'evidence.attach' || r.payload?.upload_id) && !waitsForPhoto(r)
        const batch = all.filter(ready).slice(0, BATCH_SIZE)
        if (batch.length === 0) {
          if (uploadStalled) {
            const waiting = all.filter((r) => r.type === 'evidence.attach' && r.status === 'pending')
            return { state: 'retry', delayMs: backoffDelay(Math.max(1, ...waiting.map((r) => r.attempts))) }
          }
          return { state: 'idle' }
        }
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

  return { enqueue, replay, recover, counts, list, resend, discard, discardSet, flushDiscards }
}
