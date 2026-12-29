import { describe, expect, it } from 'vitest'
import { checklistPayload, completionPayload, failedCritical, finishState, groupTrips, resultOptions, stopActions, stopViews, viewOf } from './tripView'

const driver = { id: 'u-d', role: 'driver', crewMemberId: 'c-d' }
const helper = { id: 'u-h', role: 'helper', crewMemberId: 'c-h' }
const template = [{ key: 'ban', label: 'Ban', critical: false }, { key: 'apar', label: 'APAR', critical: true }]

const trip = (over = {}) => ({
  id: 't1', code: 'TR-1', planVersion: 3, status: 'assigned', date: '2026-12-18', plannedStart: '2026-12-18T08:00:00+07:00', actualDepartAt: null,
  vehicle: { plate: 'B 1 SIG', type: 'truck' },
  crew: [{ id: 'c-d', name: 'Sopir', role: 'driver', checkedIn: false }, { id: 'c-h', name: 'Kernet', role: 'helper', checkedIn: false }],
  stops: [{ id: 's2', seq: 2 }, { id: 's1', seq: 1 }],
  readiness: { checklistDone: false, startable: false, reasons: ['CHECKLIST_INCOMPLETE', 'CREW_NOT_CHECKED_IN'] },
  ...over,
})
const ev = (type, status = 'pending', extra = {}) => ({ seq: Math.random(), tripId: 't1', type, status, payload: {}, ...extra })
const at = new Date('2026-12-18T06:00:00+07:00')

describe('viewOf', () => {
  it('opens check-in 3 hours before the planned start', () => {
    expect(viewOf(trip(), [], driver, new Date('2026-12-18T04:59:00+07:00')).checkin).toMatchObject({ open: false, can: false })
    expect(viewOf(trip(), [], driver, new Date('2026-12-18T05:00:00+07:00')).checkin).toMatchObject({ open: true, can: true })
  })

  it('orders stops and shows own unsent check-in at once', () => {
    const v = viewOf(trip(), [ev('checkin')], driver, at)
    expect(v.stops.map((s) => s.id)).toEqual(['s1', 's2'])
    expect(v.checkin).toMatchObject({ done: true, pending: true, can: false })
    expect(v.crew.find((c) => c.id === 'c-d').pending).toBe(true)
    expect(v.crew.find((c) => c.id === 'c-h').pending).toBe(false)
  })

  it('lets only the driver fill the checklist and start', () => {
    const h = viewOf(trip(), [], helper, at)
    expect(h.checklist.can).toBe(false)
    expect(h.start.reasons).toContain('ONLY_DRIVER_CAN_START')
    expect(viewOf(trip(), [], driver, at).checklist.can).toBe(true)
    expect(viewOf(trip({ vehicle: null }), [], driver, at).checklist.can).toBe(false)
    expect(viewOf(trip(), [], driver, new Date('2026-12-18T04:00:00+07:00')).checklist.can).toBe(false)
  })

  it('allows start once the crew is checked in and the checklist is sent, even before the server confirms', () => {
    const t = trip({ crew: [{ id: 'c-d', name: 'Sopir', role: 'driver', checkedIn: false }, { id: 'c-h', name: 'Kernet', role: 'helper', checkedIn: true }] })
    const outbox = [ev('checkin'), ev('checklist.submit', 'sending', { payload: { items: [{ key: 'ban', ok: true }, { key: 'apar', ok: true }] } })]
    const v = viewOf(t, outbox, driver, at, template)
    expect(v.start.reasons).toEqual([])
    expect(v.start.can).toBe(true)
  })

  it('keeps start blocked by server-only reasons and by a critical item failed on the device', () => {
    const t = trip({ crew: [{ id: 'c-d', name: 'Sopir', role: 'driver', checkedIn: true }], readiness: { checklistDone: false, reasons: ['CHECKLIST_INCOMPLETE', 'LOADING_CHECK_MISSING'] } })
    const outbox = [ev('checklist.submit', 'pending', { payload: { items: [{ key: 'ban', ok: true }, { key: 'apar', ok: false }] } })]
    const v = viewOf(t, outbox, driver, at, template)
    expect(v.start.can).toBe(false)
    expect(v.start.reasons).toEqual(expect.arrayContaining(['CHECKLIST_INCOMPLETE', 'LOADING_CHECK_MISSING', 'VEHICLE_DOWNTIME']))
  })

  it('treats a rejected event as not done and lists it', () => {
    const v = viewOf(trip(), [ev('checkin', 'rejected', { lastError: { code: 'CHECKIN_TOO_EARLY' } })], driver, at)
    expect(v.checkin.done).toBe(false)
    expect(v.failed).toHaveLength(1)
  })

  it('shows nothing to do on a started or cancelled trip', () => {
    for (const t of [trip({ status: 'in_transit', actualDepartAt: '2026-12-18T08:05:00+07:00' }), trip({ status: 'cancelled' })]) {
      const v = viewOf(t, [], driver, at)
      expect([v.checkin.can, v.checklist.can, v.start.can]).toEqual([false, false, false])
    }
    expect(viewOf(trip(), [ev('trip.start')], driver, at)).toMatchObject({ started: true, startPending: true })
  })

  it('ignores events of other trips', () => {
    expect(viewOf(trip(), [{ ...ev('checkin'), tripId: 'other' }], driver, at).checkin.done).toBe(false)
  })
})

describe('checklist', () => {
  it('needs every item answered and keeps notes trimmed', () => {
    expect(checklistPayload(template, { ban: { ok: true } })).toBeNull()
    expect(checklistPayload([], {})).toBeNull()
    expect(checklistPayload(template, { ban: { ok: true, note: '  ' }, apar: { ok: false, note: ' kosong ' } })).toEqual({
      items: [{ key: 'ban', ok: true }, { key: 'apar', ok: false, note: 'kosong' }],
    })
    expect(failedCritical(template, { ban: { ok: false }, apar: { ok: false } }).map((i) => i.key)).toEqual(['apar'])
  })
})

describe('groupTrips', () => {
  it('puts trips on the road first, then days in order', () => {
    const today = new Date(2026, 11, 18, 7)
    const groups = groupTrips([
      trip({ id: 'b', date: '2026-12-19', plannedStart: '2026-12-19T07:00:00+07:00' }),
      trip({ id: 'a2', date: '2026-12-18', plannedStart: '2026-12-18T10:00:00+07:00' }),
      trip({ id: 'a1', date: '2026-12-18', plannedStart: '2026-12-18T08:00:00+07:00' }),
      trip({ id: 'r', date: '2026-12-17', status: 'in_transit' }),
    ], today)
    expect(groups.map((g) => [g.label, g.trips.map((t) => t.id)])).toEqual([['Sedang berjalan', ['r']], ['Hari ini', ['a1', 'a2']], ['Besok', ['b']]])
  })
})

describe('stops', () => {
  const started = (over = {}) => trip({
    status: 'in_transit', actualDepartAt: '2026-12-18T08:00:00+07:00',
    stops: [
      { id: 'd', seq: 1, role: 'depot', label: 'Depot', items: [], arrivedAt: '2026-12-18T07:50:00+07:00', departedAt: '2026-12-18T08:00:00+07:00', completion: null, evidence: { photos: 0, signature: false } },
      { id: 'c', seq: 2, role: 'delivery', label: 'PT A', items: [{ id: 'i1', description: 'Oksigen', qty: '10.000', uom: 'tabung' }, { id: 'i2', description: 'Nitrogen', qty: '2.500', uom: 'kg' }], arrivedAt: null, departedAt: null, completion: null, evidence: { photos: 1, signature: false } },
      { id: 'r', seq: 3, role: 'return', label: 'Depot', items: [], arrivedAt: null, departedAt: null, completion: null, evidence: { photos: 0, signature: false } },
    ],
    ...over,
  })
  const stopEv = (type, stop_id, payload = {}, status = 'pending') => ev(type, status, { payload: { stop_id, ...payload }, clientAt: '2026-12-18T09:00:00+07:00' })

  it('marks the first unfinished stop as current and merges unsent stop events', () => {
    let s = stopViews(started(), [])
    expect(s.map((x) => [x.id, x.current, x.done])).toEqual([['d', false, true], ['c', true, false], ['r', false, false]])
    s = stopViews(started(), [stopEv('stop.arrive', 'c'), stopEv('evidence.attach', 'c', { kind: 'photo' }), stopEv('evidence.attach', 'c', { kind: 'signature' })])
    expect(s[1]).toMatchObject({ arrived: true, arrivePending: true, photos: 2, photosPending: 1, signature: true, signaturePending: true })
    s = stopViews(started(), [stopEv('stop.arrive', 'c'), stopEv('stop.complete', 'c', { result: 'delivered' }), stopEv('stop.depart', 'c'), stopEv('stop.arrive', 'r')])
    expect(s[1]).toMatchObject({ completion: { result: 'delivered', pending: true }, departed: true, done: true })
    expect(s[2]).toMatchObject({ arrived: true, done: true, current: false })
  })

  it('orders the actions: arrive, result, then depart', () => {
    const v = viewOf(started(), [], driver, at)
    const [, c] = stopViews(started(), [])
    expect(stopActions(c, v)).toMatchObject({ arrive: true, complete: false, photo: false, depart: false })
    const [, arrived] = stopViews(started(), [stopEv('stop.arrive', 'c')])
    expect(stopActions(arrived, v)).toMatchObject({ arrive: false, complete: true, photo: true, signature: true, depart: false })
    const [, completed] = stopViews(started(), [stopEv('stop.arrive', 'c'), stopEv('stop.complete', 'c', { result: 'partial' })])
    expect(stopActions(completed, v)).toMatchObject({ complete: false, depart: true })
    const [, beforeStart] = stopViews(trip({ stops: started().stops }), [])
    expect(stopActions(beforeStart, viewOf(trip(), [], driver, at)).arrive).toBe(false)
  })

  it('lets only the driver finish, once every stop with a result is recorded', () => {
    const t = started()
    expect(finishState(t, [], driver, stopViews(t, [])).can).toBe(false)
    const outbox = [stopEv('stop.arrive', 'c'), stopEv('stop.complete', 'c', { result: 'delivered' })]
    expect(finishState(t, outbox, driver, stopViews(t, outbox))).toMatchObject({ can: true, open: [] })
    expect(finishState(t, outbox, helper, stopViews(t, outbox)).can).toBe(false)
    expect(finishState(t, [...outbox, ev('trip.finish')], driver, stopViews(t, outbox))).toMatchObject({ finished: true, pending: true, can: false })
  })

  it('builds stop.complete with quantity and reason rules', () => {
    const [, c] = stopViews(started(), [])
    expect(completionPayload(c, { qty: {} }).error).toMatch(/Pilih hasil/)
    expect(completionPayload(c, { qty: {}, result: 'delivered' }).payload).toEqual({
      stop_id: 'c', result: 'delivered', items: [{ request_item_id: 'i1', actual_qty: 10 }, { request_item_id: 'i2', actual_qty: 2.5 }],
    })
    expect(completionPayload(c, { qty: { i1: '8' }, result: 'delivered' }).error).toMatch(/berbeda dari rencana \(10\)/)
    expect(completionPayload(c, { qty: { i1: '8.5' }, result: 'partial' }).error).toMatch(/bilangan bulat/)
    expect(completionPayload(c, { qty: { i1: '8' }, result: 'partial' }).error).toMatch(/alasan/)
    expect(completionPayload(c, { qty: { i1: '8' }, result: 'partial', reason: 'Lainnya' }).error).toMatch(/catatan/)
    expect(completionPayload(c, { qty: { i1: '8' }, result: 'partial', reason: 'Stok/muatan kurang', note: ' 2 bocor ', signatureRefused: true, refusalReason: 'tidak berwenang' }).payload)
      .toMatchObject({ result: 'partial', exception_reason: 'Stok/muatan kurang — 2 bocor — Penerima menolak tanda tangan: tidak berwenang' })
    expect(completionPayload(c, { qty: {}, result: 'delivered', signatureRefused: true }).error).toMatch(/menolak tanda tangan/)
    expect(resultOptions({ role: 'pickup' })[0].value).toBe('picked_up')
  })
})
