import { describe, expect, it } from 'vitest'
import { alertsOf, fleetOf, focusOf, pipelineOf } from './DashboardModel'
import { destinationOf, filterQuery, summaryCards, tabCount } from './RequestListModel'

const counts = { total: 10, overdue: 2, urgent: 1, byStatus: { draft: 1, revision: 1, submitted: 0, in_review: 3, validated: 2, planned: 1, in_progress: 1, reconciliation: 0, closed: 1, rejected: 0, cancelled: 0 } }

describe('Requests list model', () => {
  it('counts tabs from the per-status summary', () => {
    expect(tabCount(counts, 'all')).toBe(10)
    expect(tabCount(counts, 'pending')).toBe(3)
    expect(tabCount(counts, 'progress')).toBe(2)
    expect(tabCount(counts, 'draft')).toBe(2)
    expect(tabCount(undefined, 'pending')).toBe(0)
  })

  it('builds the five summary cards with overdue/urgent as the total hint', () => {
    const cards = summaryCards(counts)
    expect(cards.map((c) => c.value)).toEqual([10, 3, 2, 2, 1])
    expect(cards[0].hint).toBe('2 terlambat · 1 mendesak')
    expect(summaryCards(null).every((c) => c.value === null)).toBe(true)
  })

  it('passes only known filters and drops a one-letter search', () => {
    const qs = filterQuery(new URLSearchParams('q=a&tab=ready&cursor=x&priority=urgent&neededFrom=2026-12-01'))
    expect(qs.toString()).toBe('priority=urgent&neededFrom=2026-12-01')
    expect(filterQuery(new URLSearchParams('q=%20DR-1%20')).get('q')).toBe('DR-1')
  })

  it('takes the last delivery stop as the destination', () => {
    expect(destinationOf({ locations: [{ role: 'pickup', locationName: 'Gudang' }, { role: 'delivery', locationName: 'A' }, { role: 'delivery', locationName: 'B' }] })).toBe('B')
    expect(destinationOf({ locations: [{ role: 'service_point', locationName: null, address: 'Jl. X' }] })).toBe('Jl. X')
    expect(destinationOf({})).toBeNull()
  })
})

describe('Dashboard model', () => {
  it('splits the pipeline into shares that add up to one', () => {
    const p = pipelineOf({ ...counts, total: 12, byStatus: { ...counts.byStatus, rejected: 1, cancelled: 1 } })
    expect(p.total).toBe(10) // rejected/cancelled are not in the pipeline
    expect(p.stages.reduce((n, s) => n + s.share, 0)).toBeCloseTo(1)
  })

  it('counts the fleet without retired vehicles', () => {
    const f = fleetOf([{ status: 'available' }, { status: 'available' }, { status: 'assigned' }, { status: 'retired' }])
    expect(f.total).toBe(3)
    expect(f.rows.find((r) => r.key === 'available').value).toBe(2)
    expect(f.availableShare).toBeCloseTo(2 / 3)
  })

  it('lists overdue before urgent, each request once', () => {
    const now = new Date('2026-12-17T10:00:00Z')
    const a = alertsOf([{ id: '1', neededBy: '2026-12-16T00:00:00Z' }], [{ id: '1' }, { id: '2', neededBy: '2026-12-20T00:00:00Z' }], 6, now)
    expect(a.map((r) => [r.id, r.alert])).toEqual([['1', 'overdue'], ['2', 'urgent']])
  })

  it('picks the focus from permissions', () => {
    expect(focusOf((...p) => p.includes('plan:approve')).title).toBe('Ringkasan operasional')
    expect(focusOf((...p) => p.includes('request:enter')).title).toBe('Permintaan saya')
  })
})
