import { entriesOnDay } from '../../pages/FleetModel'

/**
 * Whether a vehicle can take a load on `day`, from its schedule-board row. Trips of the plan on screen do not count:
 * the canvas shows those itself.
 *   free     nothing planned        partial  only trips with a departure and return time: free outside those hours
 *   busy     a trip without times takes the whole day      blocked  maintenance, downtime or expired documents
 */
export function vehicleDay(row, day, planId) {
  const entries = entriesOnDay(row || {}, day).filter((e) => !(planId && e.planId === planId))
  const block = entries.find((e) => e.kind === 'block')
  const trips = entries.filter((e) => e.kind === 'trip')
  const kind = block ? 'blocked' : trips.length === 0 ? 'free' : trips.every((t) => t.departAt && t.returnAt) ? 'partial' : 'busy'
  return { kind, trips, reason: block?.reason || null }
}

/** A drop is refused only where the vehicle is certainly not available; hours are checked by the plan check. */
export const canTake = (kind) => kind === 'free' || kind === 'partial'

/** The trip of this plan a drop on the vehicle goes to: its trip that day, else an untouched trip to reuse, else none. */
export function tripForVehicle(state, vehicleId, day) {
  return state.trips.find((t) => t.vehicleId === vehicleId && t.tripDate === day)
    || state.trips.find((t) => !t.vehicleId && t.shipmentKeys.length === 0)
    || null
}
