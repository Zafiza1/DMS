import { describe, expect, it, vi } from 'vitest'
import { FieldApiError } from './fieldApi'
import { createMemoryStore } from './storage/memory'
import { createTripStore } from './trips'

const now = () => new Date(2026, 11, 18, 9)
const template = [{ key: 'apar', label: 'APAR', critical: true }]

function setup(api) {
  const store = createMemoryStore()
  return { store, trips: createTripStore({ store, api, now }) }
}

describe('field trip store', () => {
  it('keeps trips and the checklist template, then asks only for changes', async () => {
    const getTrips = vi.fn()
      .mockResolvedValueOnce({ trips: [{ id: 'a', date: '2026-12-18', status: 'assigned' }, { id: 'b', date: '2026-12-19', status: 'assigned' }], removed: [], checklistTemplate: template, serverTime: 'T1' })
      .mockResolvedValueOnce({ trips: [{ id: 'a', date: '2026-12-18', status: 'ready' }], removed: ['b'], checklistTemplate: template, serverTime: 'T2' })
    const { trips } = setup({ getTrips })

    expect(await trips.sync()).toEqual({ ok: true })
    expect((await trips.list()).map((t) => t.id)).toEqual(['a', 'b'])
    expect(await trips.template()).toEqual(template)

    await trips.sync()
    expect(getTrips).toHaveBeenLastCalledWith('T1')
    expect(await trips.list()).toEqual([{ id: 'a', date: '2026-12-18', status: 'ready' }])
    expect(await trips.syncedAt()).toBe(now().toISOString())
  })

  it('keeps the device copy when offline', async () => {
    const getTrips = vi.fn()
      .mockResolvedValueOnce({ trips: [{ id: 'a', date: '2026-12-18' }], removed: [], serverTime: 'T1' })
      .mockRejectedValueOnce(new FieldApiError('Tidak ada koneksi', { network: true }))
    const { trips } = setup({ getTrips })
    await trips.sync()
    expect(await trips.sync()).toMatchObject({ ok: false, offline: true })
    expect((await trips.list()).map((t) => t.id)).toEqual(['a'])
  })

  it('prunes trips more than 72 hours old unless still on the road', async () => {
    const getTrips = vi.fn().mockResolvedValue({
      trips: [{ id: 'old', date: '2026-12-14', status: 'returned' }, { id: 'road', date: '2026-12-14', status: 'in_transit' }, { id: 'recent', date: '2026-12-15', status: 'returned' }],
      removed: [], serverTime: 'T1',
    })
    const { trips } = setup({ getTrips })
    await trips.sync()
    expect((await trips.list()).map((t) => t.id).sort()).toEqual(['recent', 'road'])
  })

  it('refreshes one trip and drops it when the server no longer shows it', async () => {
    const getTrip = vi.fn()
      .mockResolvedValueOnce({ trip: { id: 'a', events: [{ type: 'checkin' }] }, checklistTemplate: template })
      .mockRejectedValueOnce(new FieldApiError('x', { status: 404, code: 'TRIP_NOT_FOUND' }))
    const { trips } = setup({ getTrip })
    await trips.refresh('a')
    expect((await trips.get('a')).events).toHaveLength(1)
    expect(await trips.refresh('a')).toMatchObject({ ok: false, offline: false })
    expect(await trips.get('a')).toBeUndefined()
  })
})
