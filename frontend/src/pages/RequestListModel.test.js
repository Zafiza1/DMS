import { describe, expect, it } from 'vitest'
import { alertsOf, fleetOf, requestTiles, todoOf } from './DashboardModel'
import { destinationOf, filterQuery, tabCount } from './RequestListModel'

const counts = { total: 10, overdue: 2, urgent: 1, byStatus: { draft: 1, revision: 1, submitted: 0, in_review: 3, validated: 2, planned: 1, in_progress: 1, reconciliation: 0, closed: 1, rejected: 0, cancelled: 0 } }

describe('Requests list model', () => {
  it('counts tabs from the per-status summary', () => {
    expect(tabCount(counts, 'all')).toBe(10)
    expect(tabCount(counts, 'pending')).toBe(3)
    expect(tabCount(counts, 'progress')).toBe(2)
    expect(tabCount(counts, 'draft')).toBe(2)
    expect(tabCount(undefined, 'pending')).toBe(0)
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
  it('lists what waits for this person, urgent work first and nothing empty', () => {
    const can = (...p) => p.some((x) => ['request:validate', 'trip:assign', 'plan:view', 'plan:build'].includes(x))
    const todo = todoOf({
      can, counts: { ...counts, byStatus: { in_review: 2 } }, plans: [{ status: 'draft' }],
      orders: [{ crew: [] }, { crew: [{ role: 'helper' }] }, { crew: [{ role: 'driver' }] }], trips: [{ attention: null }],
    })
    expect(todo.map((t) => [t.key, t.count])).toEqual([['crew', 2], ['review', 2], ['drafts', 1]])
    expect(todoOf({ can: () => true })).toEqual([])
  })

  it('shows the request numbers, or nothing while they load', () => {
    const tiles = requestTiles({ total: 19, overdue: 14, byStatus: { validated: 10, planned: 4 } })
    expect(tiles.map((t) => [t.key, t.value])).toEqual([['total', 19], ['ready', 10], ['progress', 4], ['completed', 0], ['overdue', 14]])
    expect(requestTiles(undefined).every((t) => t.value === null)).toBe(true)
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
})
