import { describe, expect, it } from 'vitest'
import { eventLabel, filterTrips, phaseCounts, progressOf } from './MonitoringModel'
import { breakdown, dailyBars, kpiTiles, pct, periodRange } from './ReportsModel'

const trips = [
  { id: 'a', phase: 'onRoad', attention: null, jobs: { total: 4, done: 2, problem: 1 }, stops: { total: 3, arrived: 1 } },
  { id: 'b', phase: 'notStarted', attention: 'late_departure', jobs: { total: 0, done: 0, problem: 0 }, stops: { total: 2, arrived: 0 } },
  { id: 'c', phase: 'finished', attention: null, jobs: { total: 0, done: 0, problem: 0 }, stops: { total: 0, arrived: 0 } },
]

describe('MonitoringModel', () => {
  it('filters by phase and by attention', () => {
    expect(filterTrips(trips, 'all').map((t) => t.id)).toEqual(['a', 'b', 'c'])
    expect(filterTrips(trips, 'attention').map((t) => t.id)).toEqual(['b'])
    expect(filterTrips(trips, 'onRoad').map((t) => t.id)).toEqual(['a'])
    expect(filterTrips(undefined, 'all')).toEqual([])
  })

  it('measures progress by stops reached, then jobs handled, then phase', () => {
    expect(progressOf(trips[0])).toBeCloseTo(1 / 3)
    expect(progressOf(trips[1])).toBe(0)
    expect(progressOf(trips[2])).toBe(1)
    expect(progressOf({ phase: 'onRoad', stops: { total: 0, arrived: 0 }, jobs: { total: 4, done: 2, problem: 1 } })).toBe(0.75)
  })

  it('takes counts from the server meta or counts the rows', () => {
    expect(phaseCounts({ counts: { total: 9, attention: 2, notStarted: 3, onRoad: 4, finished: 2 } }, [])).toEqual({ all: 9, attention: 2, notStarted: 3, onRoad: 4, finished: 2 })
    expect(phaseCounts(undefined, trips)).toEqual({ all: 3, attention: 1, notStarted: 1, onRoad: 1, finished: 1 })
  })

  it('names field events in Indonesian with a readable fallback', () => {
    expect(eventLabel('stop.arrive')).toBe('Tiba di titik')
    expect(eventLabel('crew.member_added')).toBe('crew member added')
    expect(eventLabel(null)).toBe('—')
  })
})

describe('ReportsModel', () => {
  it('builds an inclusive local date range for the last N days', () => {
    expect(periodRange('7', new Date(2031, 5, 30))).toEqual({ from: '2031-06-24', to: '2031-06-30' })
    expect(periodRange('x', new Date(2031, 0, 5))).toEqual({ from: '2030-12-07', to: '2031-01-05' })
  })

  it('formats rates and shows a dash when nothing was measured', () => {
    expect(pct(null)).toBe('–')
    expect(pct(66.7)).toBe('66,7%')
  })

  it('makes the four KPI tiles in SCR-08 order', () => {
    const tiles = kpiTiles({
      onTimeDelivery: { measured: 2, onTime: 1, rate: 50 }, onTimePickup: { measured: 0, onTime: 0, rate: null },
      utilisation: { rate: 10, vehicleDaysUsed: 3, activeVehicles: 1 }, jobs: { successRate: 100, done: 2, problem: 0 },
    })
    expect(tiles.map((t) => [t.key, t.value])).toEqual([['otd', '50%'], ['otp', '–'], ['util', '10%'], ['success', '100%']])
    expect(kpiTiles(null)).toEqual([])
  })

  it('scales daily bars to the tallest day', () => {
    const bars = dailyBars([{ date: 'd1', requests: 2 }, { date: 'd2', requests: 4 }, { date: 'd3', requests: 0 }], 'requests')
    expect(bars.max).toBe(4)
    expect(bars.total).toBe(6)
    expect(bars.rows.map((r) => r.share)).toEqual([0.5, 1, 0])
    expect(dailyBars([{ date: 'd1', trips: 0 }], 'trips').rows[0].share).toBe(0)
  })

  it('sorts a breakdown by count, drops zeros and applies labels', () => {
    expect(breakdown({ DLV: 3, PUP: 6, RET: 0 }, { PUP: 'Pickup' })).toEqual([
      { key: 'PUP', label: 'Pickup', value: 6, share: 1 },
      { key: 'DLV', label: 'DLV', value: 3, share: 0.5 },
    ])
    expect(breakdown(undefined)).toEqual([])
  })

  it('keeps a fixed order when one is given, with share of the largest', () => {
    expect(breakdown({ normal: 5, low: 1, urgent: 1, high: 2 }, {}, ['urgent', 'high', 'normal', 'low']).map((r) => [r.key, r.share]))
      .toEqual([['urgent', 0.2], ['high', 0.4], ['normal', 1], ['low', 0.2]])
  })
})
