import { describe, expect, it } from 'vitest'
import { applyOrder, bestOrder, depotOf, mergeStops, roadKm, routeKm, tripEstimate, routePoints } from './routeModel'

const depot = { lat: -6.2, lng: 106.8 }
const stop = (id, lng, extra = {}) => ({ id, lat: -6.2, lng, role: 'delivery', requestId: id, ...extra })

describe('route order', () => {
  it('orders stops along the road instead of zigzagging', () => {
    const zigzag = [stop('far', 107.2), stop('near', 106.9), stop('mid', 107.0)]
    const best = bestOrder(depot, zigzag)
    expect(routeKm(depot, best)).toBeLessThan(routeKm(depot, zigzag))
    expect(best.map((s) => s.id).indexOf('mid')).not.toBe(0)
  })

  it('never delivers a request before picking it up', () => {
    const stops = [stop('p', 107.3, { role: 'pickup', requestId: 'r' }), stop('d', 106.9, { requestId: 'r' })]
    expect(bestOrder(depot, stops).map((s) => s.id)).toEqual(['p', 'd'])
    expect(bestOrder(depot, [...stops].reverse()).map((s) => s.id)).toEqual(['p', 'd'])
  })

  it('improves long routes too and keeps every stop once', () => {
    const many = [5, 1, 9, 3, 7, 2, 8, 4, 10, 6, 11].map((n) => stop(`s${n}`, 106.8 + n / 50))
    const best = bestOrder(depot, many)
    expect(new Set(best).size).toBe(many.length)
    expect(routeKm(depot, best)).toBeCloseTo(2 * roadKm(depot, many.at(-1)), 3)
  })
})

describe('trip estimate', () => {
  const location = (id, lng, region, extra = {}) => ({ id, role: 'delivery', locationName: id, lat: '-6.2', lng: String(lng), master: { region }, ...extra })
  const requestsById = { r1: { id: 'r1', locations: [location('a', 107.0, 'Bekasi'), location('b', 106.9, ' bekasi ')] }, r2: { id: 'r2', locations: [location('c', 107.1, 'Karawang')] } }
  const trip = {
    loadingLocationId: 'w', crew: [{ role: 'driver' }, { role: 'helper' }, { role: 'crew' }],
    stops: [{ role: 'depot', label: 'Gudang' }, ...['a', 'b', 'c'].map((id) => ({ role: 'delivery', label: id, requestLocationId: id })), { role: 'return', label: 'Gudang' }],
  }
  const warehouses = [{ id: 'w', name: 'Gudang', latitude: -6.2, longitude: 106.8 }]
  const rates = { regions: [{ region: 'Bekasi', driver: 100, helper: 50 }, { region: 'karawang', driver: 200, helper: 80 }], fuels: [{ type: 'solar', price: 6800 }] }
  const vehicle = { fuelType: 'Solar', kmPerLiter: '5.00' }
  const estimate = (patch = {}) => tripEstimate({ trip, requestsById, vehicle, warehouses, rates, ...patch })

  it('adds allowance once per region, for the driver and each helper, plus fuel', () => {
    const e = estimate()
    expect(e.regions).toEqual([{ region: 'Bekasi', driver: 100, helper: 100 }, { region: 'karawang', driver: 200, helper: 160 }])
    expect(e.liters).toBeCloseTo(e.km / 5)
    expect(e.total).toBeCloseTo(560 + (e.km / 5) * 6800)
    expect(e.complete).toBe(true)
    expect(e.bestKm).toBeLessThan(e.km)
  })

  it('gives no distance when a stop has no coordinates, instead of a sum that is too low', () => {
    const e = estimate({ requestsById: { ...requestsById, r2: { id: 'r2', locations: [location('c', 0, 'Karawang', { lng: null })] } } })
    expect(e).toMatchObject({ km: null, liters: null, fuelCost: null, missing: ['c'], complete: false })
  })

  it('marks missing rates and consumption as unknown, not as zero cost', () => {
    const e = estimate({ vehicle: { fuelType: 'Solar', kmPerLiter: null }, rates: { regions: [], fuels: [] } })
    expect(e.liters).toBeNull()
    expect(e.regions[0].driver).toBeNull()
    expect(e.complete).toBe(false)
  })

  it('says when the start warehouse is only assumed', () => {
    expect(depotOf({ loadingLocationId: '' }, null, warehouses)).toMatchObject({ id: 'w', assumed: true })
    expect(depotOf({ loadingLocationId: 'w' }, null, warehouses).assumed).toBeUndefined()
  })

  it('applies the recommended order and keeps it when another load is added', () => {
    const ordered = applyOrder(trip.stops, [{ id: 'b' }, { id: 'a' }, { id: 'c' }])
    expect(ordered.map((s) => s.requestLocationId || s.role)).toEqual(['depot', 'b', 'a', 'c', 'return'])
    const extra = { role: 'delivery', label: 'd', requestLocationId: 'd' }
    const merged = mergeStops(ordered, trip.stops, [...trip.stops.slice(0, 4), extra, trip.stops.at(-1)])
    expect(merged.map((s) => s.requestLocationId || s.role)).toEqual(['depot', 'b', 'a', 'c', 'd', 'return'])
    expect(mergeStops([{ role: 'delivery', label: 'by hand', requestLocationId: '' }], trip.stops, trip.stops)).toBeNull()
  })
})

describe('road data from the map service', () => {
  const requestsById = { r: { id: 'r', locations: [{ id: 'a', locationName: 'A', lat: -6.3, lng: 107, timeWindowStart: '09:00' }] } }
  const trip = { stops: [{ role: 'depot' }, { role: 'delivery', requestLocationId: 'a' }, { role: 'return' }], crew: [], loadingLocationId: 'w' }
  const warehouses = [{ id: 'w', name: 'Gudang 1', latitude: -6.2, longitude: 106.8 }]
  const ask = { trip, requestsById, vehicle: null, warehouses, rates: { regions: [], fuels: [] } }

  it('replaces the estimate leg by leg, in the direction driven', () => {
    const points = routePoints(tripEstimate(ask))
    const depotFirst = points[0].lng === 106.8
    const out = [40, 55]
    const back = [44, 70]
    const table = (k) => (depotFirst ? [[0, out[k]], [back[k], 0]] : [[0, back[k]], [out[k], 0]])
    const e = tripEstimate({ ...ask, matrix: { points, km: table(0), minutes: table(1) } })
    expect([e.measured, e.km, e.legs.map((l) => l.minutes)]).toEqual([true, 84, [55, 70]])
    expect(e.hours).toBeCloseTo(125 / 60)
    expect(e.stops[0].opens).toBe('09:00')
    expect(tripEstimate(ask).measured).toBe(false)
  })
})
