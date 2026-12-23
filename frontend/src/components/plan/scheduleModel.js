/**
 * Trip times worked out from the route: loading → departure → arrival at every stop → back at the warehouse.
 * `trip.fixed` names the times the planner set by hand (or that came from a saved plan); only the others follow the
 * route. Times are WIB wall-clock strings, as in planModel.
 */
export const START_MINUTES = 8 * 60 // departure when no customer sets an opening time
export const LOADING_MINUTES = 60
export const STOP_MINUTES = 30
export const TIME_KEYS = ['depart', 'loadingAt', 'arrive', 'ret', 'stops']

const up5 = (m) => Math.ceil(Math.round(m * 10) / 50) * 5
const dayMs = (date) => Date.parse(`${date}T00:00:00Z`)
/** Minutes after midnight of `date` → datetime-local value (may fall on another day). */
const at = (date, minutes) => new Date(dayMs(date) + minutes * 60_000).toISOString().slice(0, 16)
const minutesOf = (local, date) => (Date.parse(`${local.slice(0, 16)}:00Z`) - dayMs(date)) / 60_000
const clock = (hhmm) => (/^\d{2}:\d{2}/.test(hhmm || '') ? Number(hhmm.slice(0, 2)) * 60 + Number(hhmm.slice(3, 5)) : null)

/** `{depart, loadingAt, arrive, ret, stops[]}` for the trip's current stop order, or null when the route cannot be measured. */
export function tripSchedule(trip, estimate) {
  if (!estimate || estimate.km === null || !trip.tripDate) return null
  const { legs, stops } = estimate
  const opens = clock(stops[0].opens)
  // Leave in time for the first customer's opening hour, never before midnight of the trip date.
  const depart = trip.fixed.includes('depart') && trip.depart
    ? minutesOf(trip.depart, trip.tripDate)
    : opens === null ? START_MINUTES : Math.max(0, Math.floor((opens - legs[0].minutes) / 5) * 5)
  const arrivals = []
  let now = depart
  stops.forEach((stop, i) => {
    now = up5(now + legs[i].minutes)
    const open = clock(stop.opens)
    // Waiting for the gate to open only makes sense on the trip day itself.
    if (open !== null && now < open) now = open
    arrivals.push(now)
    now += STOP_MINUTES
  })
  const local = (m) => at(trip.tripDate, m)
  return {
    depart: local(depart),
    loadingAt: local(depart - LOADING_MINUTES),
    arrive: local(arrivals.at(-1)),
    ret: local(up5(now + legs.at(-1).minutes)),
    stops: arrivals.map(local),
  }
}

/** The trip with every time that is not fixed taken from the route. */
export function withSchedule(trip, estimate) {
  const fixed = trip.fixed
  if (!fixed || TIME_KEYS.every((k) => fixed.includes(k))) return trip
  const times = tripSchedule(trip, estimate)
  if (!times) return trip
  const next = { ...trip }
  for (const k of ['depart', 'loadingAt', 'arrive', 'ret']) if (!fixed.includes(k)) next[k] = times[k]
  if (!fixed.includes('stops')) {
    let i = 0
    next.stops = trip.stops.map((s) => {
      if (s.role === 'depot') return { ...s, plannedArrivalAt: next.loadingAt } // the vehicle is at the warehouse to load
      return { ...s, plannedArrivalAt: s.role === 'return' ? next.ret : times.stops[i++] }
    })
  }
  return next
}

/** After the route changed: the chosen departure and loading time stay, the times after it are worked out again. */
export function releaseTimes(trip) {
  return trip.fixed ? { ...trip, fixed: trip.fixed.filter((k) => (k === 'depart' || k === 'loadingAt') && trip[k]) } : trip
}

/** Another trip date: chosen times keep their hour and move along. */
export function moveToDate(trip, tripDate) {
  if (!tripDate || !trip.tripDate) return { ...trip, tripDate }
  const shift = (local) => (local ? new Date(Date.parse(`${local.slice(0, 16)}:00Z`) + dayMs(tripDate) - dayMs(trip.tripDate)).toISOString().slice(0, 16) : local)
  return {
    ...trip, tripDate, depart: shift(trip.depart), loadingAt: shift(trip.loadingAt), arrive: shift(trip.arrive), ret: shift(trip.ret),
    stops: trip.stops.map((s) => ({ ...s, plannedArrivalAt: shift(s.plannedArrivalAt) })),
  }
}
