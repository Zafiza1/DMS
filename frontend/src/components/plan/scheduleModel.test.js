import { describe, expect, it } from 'vitest'
import { moveToDate, releaseTimes, tripSchedule, withSchedule } from './scheduleModel'

const legs = [{ minutes: 42 }, { minutes: 28 }, { minutes: 60 }]
const estimate = (opens = [null, null]) => ({ km: 80, legs, stops: opens.map((o) => ({ opens: o })) })
const trip = (over = {}) => ({
  tripDate: '2026-12-28', depart: '', loadingAt: '', arrive: '', ret: '', fixed: [],
  stops: [{ role: 'depot', plannedArrivalAt: '' }, { role: 'delivery', plannedArrivalAt: '' }, { role: 'delivery', plannedArrivalAt: '' }, { role: 'return', plannedArrivalAt: '' }], ...over,
})

describe('trip times from the route', () => {
  it('starts at 08.00, adds driving and unloading time, rounded up to 5 minutes', () => {
    expect(tripSchedule(trip(), estimate())).toEqual({
      loadingAt: '2026-12-28T07:00', depart: '2026-12-28T08:00', stops: ['2026-12-28T08:45', '2026-12-28T09:45'], arrive: '2026-12-28T09:45', ret: '2026-12-28T11:15',
    })
  })

  it('leaves in time for the opening hour and waits at a later gate', () => {
    const t = tripSchedule(trip(), estimate(['10:00', '13:00']))
    expect(t.depart).toBe('2026-12-28T09:15')
    expect(t.stops).toEqual(['2026-12-28T10:00', '2026-12-28T13:00'])
  })

  it('keeps what the planner set and lets the rest follow it', () => {
    const t = withSchedule(trip({ depart: '2026-12-28T13:00', fixed: ['depart'] }), estimate())
    expect([t.loadingAt, t.arrive, t.ret]).toEqual(['2026-12-28T12:00', '2026-12-28T14:45', '2026-12-28T16:15'])
    expect(t.stops.map((s) => s.plannedArrivalAt)).toEqual(['2026-12-28T12:00', '2026-12-28T13:45', '2026-12-28T14:45', '2026-12-28T16:15'])
  })

  it('leaves times alone when the route cannot be measured or everything is fixed', () => {
    const typed = trip({ arrive: '2026-12-28T10:00', fixed: ['arrive'] })
    expect(withSchedule(typed, { km: null })).toBe(typed)
    const saved = trip({ fixed: ['depart', 'loadingAt', 'arrive', 'ret', 'stops'] })
    expect(withSchedule(saved, estimate())).toBe(saved)
  })

  it('a changed route releases the arrivals but not the departure; another date moves the hours along', () => {
    const saved = trip({ depart: '2026-12-28T09:00', arrive: '2026-12-28T11:00', fixed: ['depart', 'loadingAt', 'arrive', 'ret', 'stops'] })
    expect(releaseTimes(saved).fixed).toEqual(['depart'])
    expect(moveToDate(saved, '2026-12-30')).toMatchObject({ tripDate: '2026-12-30', depart: '2026-12-30T09:00', arrive: '2026-12-30T11:00', ret: '' })
  })
})
