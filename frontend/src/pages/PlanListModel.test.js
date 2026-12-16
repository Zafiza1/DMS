import { describe, expect, it } from 'vitest'
import { planChips, planQuery } from './PlanListModel'

const p = (s) => new URLSearchParams(s)

describe('plan list filters', () => {
  it('maps URL keys to API filters and drops blanks', () => {
    expect(planQuery(p('status=draft&from=2026-12-01&to=2026-12-31&vehicle=v1&driver=c1&request=DR-001&cursor=abc')))
      .toEqual({ limit: 25, status: 'draft', dateFrom: '2026-12-01', dateTo: '2026-12-31', vehicleId: 'v1', driverId: 'c1', q: 'DR-001', cursor: 'abc' })
    expect(planQuery(p('status=&request=D'))).toEqual({ limit: 25 })
  })

  it('lists active chips with resolved names', () => {
    const chips = planChips(p('status=pending_approval&vehicle=v1'), { statusLabel: () => 'Menunggu persetujuan', names: { v1: 'B 1234 CD' } })
    expect(chips).toEqual([{ key: 'status', label: 'Status: Menunggu persetujuan' }, { key: 'vehicle', label: 'Kendaraan: B 1234 CD' }])
  })
})
