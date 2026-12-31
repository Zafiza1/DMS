/**
 * Route and cost estimate of a trip (planning canvas), from the coordinates of the master locations. With a `matrix` from
 * the map service (POST /plans/route-matrix) distances and times are those of the road; without one, road distance =
 * straight line x ROAD_FACTOR and time = distance / AVG_SPEED_KMH. Planning figures, not navigation and not a payment.
 */
export const ROAD_FACTOR = 1.3
export const AVG_SPEED_KMH = 40
const EXACT_MAX = 8 // up to here every order is tried; above it a heuristic is used

const num = (v) => (v === null || v === undefined || v === '' || !Number.isFinite(Number(v)) ? null : Number(v))
const same = (a, b) => String(a || '').trim().toLowerCase() === String(b || '').trim().toLowerCase()

/** {lat, lng} of a location in either API shape, or null when a coordinate is missing. */
export function pointOf(loc) {
  const lat = num(loc?.lat ?? loc?.latitude)
  const lng = num(loc?.lng ?? loc?.longitude)
  return lat === null || lng === null ? null : { lat, lng }
}

/** Estimated road kilometres between two points (haversine x road factor). */
export function roadKm(a, b) {
  const rad = (d) => (d * Math.PI) / 180
  const h = Math.sin(rad(b.lat - a.lat) / 2) ** 2 + Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(rad(b.lng - a.lng) / 2) ** 2
  return 2 * 6371 * Math.asin(Math.min(1, Math.sqrt(h))) * ROAD_FACTOR
}

const pointKey = (p) => `${p.lat.toFixed(5)},${p.lng.toFixed(5)}`

/** Distinct points of a route in a stable order: the question to the map service. */
export function routePoints({ depot, stops }) {
  return [...new Map([depot, ...stops].map((p) => [pointKey(p), { lat: p.lat, lng: p.lng }])).entries()].sort(([a], [b]) => (a < b ? -1 : 1)).map(([, p]) => p)
}

/** `(a, b) → {km, minutes}` from the map service's table, or the estimate for a pair it does not hold. */
export function legMeter(matrix) {
  const index = new Map((matrix?.points || []).map((p, i) => [pointKey(p), i]))
  return (a, b) => {
    const [i, j] = [index.get(pointKey(a)), index.get(pointKey(b))]
    if (i !== undefined && j !== undefined) return { km: matrix.km[i][j], minutes: matrix.minutes[i][j] }
    const km = roadKm(a, b)
    return { km, minutes: (km / AVG_SPEED_KMH) * 60 }
  }
}

/** Depot → stops → depot. */
export function routeKm(depot, stops, dist = roadKm) {
  let km = 0
  let at = depot
  for (const s of stops) { km += dist(at, s); at = s }
  return stops.length ? km + dist(at, depot) : 0
}

/** A request's pickup points come before its other points. */
const allowed = (stop, left) => stop.role === 'pickup' || !left.some((s) => s !== stop && s.requestId === stop.requestId && s.role === 'pickup')
const feasible = (order) => order.every((s, i) => allowed(s, order.slice(i)))

/** Shortest order found; never longer than the given order when that order is itself possible. */
export function bestOrder(depot, stops, dist = roadKm) {
  if (stops.length < 2) return stops
  let best = feasible(stops) ? stops : null
  let bestKm = best ? routeKm(depot, best, dist) : Infinity
  const consider = (order) => {
    const km = routeKm(depot, order, dist)
    if (km < bestKm - 1e-6) { best = order; bestKm = km }
  }
  if (stops.length <= EXACT_MAX) {
    const walk = (at, done, left, km) => {
      if (km >= bestKm) return
      if (!left.length) return consider(done)
      for (const s of left) if (allowed(s, left)) walk(s, [...done, s], left.filter((x) => x !== s), km + dist(at, s))
    }
    walk(depot, [], stops, 0)
    return best
  }
  // Nearest next stop, then move single stops while that makes the route shorter.
  const order = []
  let left = stops
  let at = depot
  while (left.length) {
    const here = at
    const next = left.filter((s) => allowed(s, left)).reduce((a, b) => (dist(here, b) < dist(here, a) ? b : a))
    order.push(next)
    left = left.filter((s) => s !== next)
    at = next
  }
  consider(order)
  for (let pass = 0; pass < 20; pass += 1) {
    const before = bestKm
    for (let i = 0; i < stops.length; i += 1) {
      for (let j = 0; j < stops.length; j += 1) {
        const next = [...best]
        next.splice(j, 0, ...next.splice(i, 1))
        if (i !== j && feasible(next)) consider(next)
      }
    }
    if (bestKm >= before - 1e-6) break
  }
  return best
}

/** Start and end of a trip: its loading warehouse, else the vehicle's home depot, else the first warehouse with coordinates. */
export function depotOf(trip, vehicle, warehouses) {
  const withPoint = (w) => (pointOf(w) ? { ...pointOf(w), id: w.id, name: w.name } : null)
  if (trip.loadingLocationId) return withPoint(warehouses.find((w) => w.id === trip.loadingLocationId))
  const home = withPoint(warehouses.find((w) => w.id === vehicle?.homeDepotId))
  if (home) return home
  const first = warehouses.map(withPoint).find(Boolean)
  return first ? { ...first, assumed: true } : null
}

/**
 * Estimate for one trip.
 * `missing`: names of stops without coordinates (then no distance is given: a partial sum would look like the real one).
 * `null` figures mean "cannot be computed yet"; the panel says which data is missing.
 */
export function tripEstimate({ trip, requestsById, vehicle, warehouses, rates, matrix = null }) {
  const locations = new Map(Object.values(requestsById).flatMap((r) => (r.locations || []).map((l) => [l.id, { ...l, requestId: r.id }])))
  const stops = trip.stops.filter((s) => s.role !== 'depot' && s.role !== 'return').map((s) => {
    const loc = locations.get(s.requestLocationId)
    return { ...(pointOf(loc) || pointOf(loc?.master)), id: s.requestLocationId, role: s.role, requestId: loc?.requestId, name: loc?.locationName || s.label, opens: loc?.timeWindowStart || null, region: loc?.master?.region || loc?.master?.city || null }
  })
  const missing = stops.filter((s) => s.lat === undefined).map((s) => s.name)
  const depot = depotOf(trip, vehicle, warehouses)
  const measurable = Boolean(depot) && stops.length > 0 && missing.length === 0
  const leg = legMeter(matrix)
  const dist = (a, b) => leg(a, b).km
  const legsOf = (order) => order.map((s, i) => leg(i ? order[i - 1] : depot, s)).concat(leg(order.at(-1), depot))
  const hoursOf = (legs) => legs.reduce((sum, l) => sum + l.minutes, 0) / 60
  const best = measurable ? bestOrder(depot, stops, dist) : null
  const legs = measurable ? legsOf(stops) : null
  const km = measurable ? routeKm(depot, stops, dist) : null
  const bestKm = measurable ? routeKm(depot, best, dist) : null

  const kmPerLiter = num(vehicle?.kmPerLiter)
  const liters = km !== null && kmPerLiter ? km / kmPerLiter : null
  const fuel = vehicle?.fuelType ? rates.fuels.find((f) => same(f.type, vehicle.fuelType)) : null
  const fuelCost = liters !== null && fuel ? liters * fuel.price : null

  // Allowance: once per region the trip delivers to. The crew is chosen on the work order, so a plan counts one driver and one helper.
  const helpers = trip.crew.length ? trip.crew.filter((c) => c.role !== 'driver').length : 1
  const visited = stops.filter((s) => s.role !== 'pickup')
  const names = [...new Map(visited.map((s) => [String(s.region || '').trim().toLowerCase(), s.region])).values()]
  const regions = names.map((region) => {
    const rate = region ? rates.regions.find((r) => same(r.region, region)) : null
    return { region: rate?.region || region?.trim() || null, driver: rate ? rate.driver : null, helper: rate ? rate.helper * helpers : null }
  })
  const allowance = regions.reduce((sum, r) => sum + (r.driver || 0) + (r.helper || 0), 0)

  return {
    stops, depot, missing, legs, measured: Boolean(measurable && matrix), km, best, bestKm, helpers, kmPerLiter, liters, fuel, fuelCost, regions, allowance,
    hours: legs ? hoursOf(legs) : null,
    bestHours: best ? hoursOf(legsOf(best)) : null,
    savedKm: km === null ? null : Math.max(0, km - bestKm),
    complete: fuelCost !== null && regions.length > 0 && regions.every((r) => r.driver !== null),
    total: allowance + (fuelCost || 0),
  }
}

/** The trip's stops in the recommended order; depot first, return last, arrival times cleared because they no longer hold. */
export function applyOrder(stops, order) {
  const rank = new Map(order.map((s, i) => [s.id, i]))
  const middle = stops.filter((s) => s.role !== 'depot' && s.role !== 'return')
  const sorted = [...middle].sort((a, b) => rank.get(a.requestLocationId) - rank.get(b.requestLocationId)).map((s) => ({ ...s, plannedArrivalAt: '' }))
  return [...stops.filter((s) => s.role === 'depot'), ...sorted, ...stops.filter((s) => s.role === 'return')]
}

/**
 * Keep the planner's stop order when loads change: vanished stops leave, new ones go before the return.
 * Null when the old stops were written by hand (other stops than the generated ones): those are left alone.
 */
export function mergeStops(old, oldGenerated, generated) {
  const id = (s) => `${s.role}|${s.requestLocationId}|${s.label}`
  const ids = (list) => list.map(id).sort().join('\n')
  if (ids(old) !== ids(oldGenerated)) return null
  const wanted = new Set(generated.map(id))
  const had = new Set(old.map(id))
  const kept = old.filter((s) => wanted.has(id(s)))
  const added = generated.filter((s) => !had.has(id(s)))
  const end = kept.findIndex((s) => s.role === 'return')
  return end < 0 ? [...kept, ...added] : [...kept.slice(0, end), ...added, ...kept.slice(end)]
}
