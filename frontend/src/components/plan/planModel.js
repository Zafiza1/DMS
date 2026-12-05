/**
 * Pure Plan Builder logic (T-032, SCR-03, API-SPEC §5.2). The builder edits a client document and
 * saves it as a whole: POST /plans creates a draft, PATCH /plans/{id} replaces it. The server is the
 * authority on constraints (D-02); the helpers here only preview load and open quantities.
 *
 * State:
 *   notes
 *   shipments[] { key, requestId, qty: { [requestItemId]: string } }
 *   trips[]     { key, vehicleId, tripDate, shift, depart, arrive, ret,      (times: datetime-local strings)
 *                 crew[] { crewMemberId, role }, shipmentKeys[] (job order),
 *                 stops[] { role, label, requestLocationId, plannedArrivalAt } }
 * Keys: saved items use their code (the API keeps a code when it is sent back as key); unsaved items
 * use `new-…` keys, which can never collide with a code.
 */

export const STOP_ROLES = [
  ['depot', 'Depot'],
  ['pickup', 'Pickup'],
  ['delivery', 'Delivery'],
  ['service_point', 'Service point'],
  ['return', 'Return'],
]

export const DEPOT_LABEL = 'Gudang'

let sequence = 0
export function newKey(prefix) {
  sequence += 1
  return `new-${prefix}${Date.now().toString(36)}${sequence}`
}

/**
 * Plan times are entered and shown in the operation's time zone (WIB), whatever the browser's zone
 * is — a planner on a laptop set to another zone, or an e2e run in UTC, sees the same wall clock.
 * WIB has no daylight saving, so the offset is fixed.
 */
export const PLAN_TIME_ZONE = 'Asia/Jakarta'
export const PLAN_TIME_ZONE_LABEL = 'WIB'
const PLAN_UTC_OFFSET = '+07:00'

const wallClock = new Intl.DateTimeFormat('en-CA', {
  timeZone: PLAN_TIME_ZONE, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23',
})

/** ISO instant → value for <input type="datetime-local"> as WIB wall-clock time. */
export function toLocalInput(iso) {
  if (!iso) return ''
  const d = new Date(iso)
  if (Number.isNaN(d.getTime())) return ''
  const p = Object.fromEntries(wallClock.formatToParts(d).map((x) => [x.type, x.value]))
  return `${p.year}-${p.month}-${p.day}T${p.hour}:${p.minute}`
}

/** datetime-local value (WIB wall clock) → ISO instant for the API, or null. */
export function toIso(local) {
  if (!local) return null
  const withSeconds = local.length === 16 ? `${local}:00` : local
  const d = new Date(`${withSeconds}${PLAN_UTC_OFFSET}`)
  return Number.isNaN(d.getTime()) ? null : d.toISOString()
}

/** Calendar date (YYYY-MM-DD) of an instant in WIB; today when no instant is given. */
export function dateInPlanZone(iso) {
  return (iso ? new Date(iso) : new Date()).toLocaleDateString('en-CA', { timeZone: PLAN_TIME_ZONE })
}

export function todayLocal() {
  return dateInPlanZone()
}

/** Lines that carry a quantity (activity lines without qty are not split or planned). */
export function plannableItems(request) {
  return (request?.items || []).filter((i) => i.qty != null && Number(i.qty) > 0)
}

/** One shipment carrying the whole request. */
export function fullShipment(request) {
  return {
    key: newKey('s'),
    requestId: request.id,
    qty: Object.fromEntries(plannableItems(request).map((i) => [i.id, String(Number(i.qty))])),
  }
}

/** Stops for a trip: depot → each request location of its shipments (job order) → return to depot. */
export function generateStops(trip, shipments, requestsById) {
  const stops = [{ role: 'depot', label: DEPOT_LABEL, requestLocationId: '', plannedArrivalAt: '' }]
  const seen = new Set()
  for (const key of trip.shipmentKeys) {
    const shipment = shipments.find((s) => s.key === key)
    const request = shipment && requestsById[shipment.requestId]
    for (const loc of request?.locations || []) {
      if (seen.has(loc.id)) continue
      seen.add(loc.id)
      stops.push({
        role: STOP_ROLES.some(([r]) => r === loc.role) ? loc.role : 'delivery',
        label: `${loc.locationName} (${request.code})`.slice(0, 200),
        requestLocationId: loc.id,
        plannedArrivalAt: '',
      })
    }
  }
  stops.push({ role: 'return', label: DEPOT_LABEL, requestLocationId: '', plannedArrivalAt: '' })
  return stops
}

export function emptyTrip(date) {
  return {
    key: newKey('t'), vehicleId: '', tripDate: date || todayLocal(), shift: '',
    depart: '', arrive: '', ret: '', crew: [], shipmentKeys: [], stops: [],
  }
}

/** New plan: one shipment per request, all consolidated on one trip (the planner then splits/moves). */
export function initialState(requests) {
  const shipments = requests.map(fullShipment)
  const neededBy = requests.map((r) => r.neededBy).filter(Boolean).sort()[0]
  const trip = emptyTrip(neededBy ? dateInPlanZone(neededBy) : todayLocal())
  trip.shipmentKeys = shipments.map((s) => s.key)
  const byId = Object.fromEntries(requests.map((r) => [r.id, r]))
  trip.stops = generateStops(trip, shipments, byId)
  return { notes: '', shipments, trips: [trip] }
}

/** Saved plan (GET/POST/PATCH response) → builder state. Cancelled shipments and trips are left out. */
export function planToState(plan) {
  return {
    notes: plan.notes || '',
    shipments: (plan.shipments || []).filter((s) => s.status !== 'cancelled').map((s) => ({
      key: s.key,
      requestId: s.request.id,
      qty: Object.fromEntries((s.plannedQty || []).map((l) => [l.request_item_id, String(Number(l.qty))])),
    })),
    trips: (plan.trips || []).filter((t) => t.status !== 'cancelled').map((t) => ({
      key: t.key,
      vehicleId: t.vehicle?.id || '',
      tripDate: t.tripDate,
      shift: t.shift || '',
      depart: toLocalInput(t.scheduledDepartAt),
      arrive: toLocalInput(t.plannedArrivalAt),
      ret: toLocalInput(t.plannedReturnAt),
      crew: (t.crew || []).map((c) => ({ crewMemberId: c.crewMemberId, role: c.role })),
      shipmentKeys: (t.jobs || []).map((j) => j.shipmentKey),
      stops: (t.stops || []).map((s) => ({
        role: s.role, label: s.label, requestLocationId: s.requestLocationId || '', plannedArrivalAt: toLocalInput(s.plannedArrivalAt),
      })),
    })),
  }
}

/** Builder state → POST/PATCH /plans document. */
export function toDocument(state) {
  return {
    notes: state.notes.trim() || null,
    shipments: state.shipments.map((s) => ({
      key: s.key,
      distribution_request_id: s.requestId,
      planned_qty: Object.entries(s.qty)
        .filter(([, q]) => Number(q) > 0)
        .map(([id, q]) => ({ request_item_id: id, qty: Number(q) })),
    })),
    trips: state.trips.map((t) => ({
      key: t.key,
      vehicle_id: t.vehicleId || null,
      trip_date: t.tripDate,
      shift: t.shift.trim() || null,
      scheduled_depart_at: toIso(t.depart),
      planned_arrival_at: toIso(t.arrive),
      planned_return_at: toIso(t.ret),
      crew: t.crew.filter((c) => c.crewMemberId).map((c) => ({ crew_member_id: c.crewMemberId, role: c.role })),
      shipment_keys: t.shipmentKeys,
      stops: t.stops.map((s) => ({
        role: s.role,
        label: s.label.trim(),
        request_location_id: s.requestLocationId || null,
        planned_arrival_at: toIso(s.plannedArrivalAt),
      })),
    })),
  }
}

/** Problems the API would reject as structural (422) — caught before saving. */
export function structuralProblems(state, requestsById) {
  const problems = []
  if (state.shipments.length === 0) problems.push('Add at least one request.')
  state.shipments.forEach((s, i) => {
    const code = requestsById[s.requestId]?.code || 'request'
    if (!Object.values(s.qty).some((q) => Number(q) > 0)) {
      problems.push(`Shipment ${i + 1} (${code}) has no quantity.`)
    }
    if (Object.values(s.qty).some((q) => q !== '' && !(Number(q) >= 0))) {
      problems.push(`Shipment ${i + 1} (${code}) has a negative or invalid quantity.`)
    }
  })
  state.trips.forEach((t, i) => {
    if (!t.tripDate) problems.push(`Trip ${i + 1} needs a date.`)
    if (t.stops.some((s) => !s.label.trim())) problems.push(`Trip ${i + 1} has a stop without a name.`)
    // Departure on the trip date keeps the plan consistent with later controlled changes (T-028).
    if (t.depart && t.tripDate && t.depart.slice(0, 10) !== t.tripDate) problems.push(`Trip ${i + 1}: departure must be on the trip date.`)
    if (t.depart && t.arrive && t.arrive < t.depart) problems.push(`Trip ${i + 1}: arrival is before departure.`)
    if (t.ret && ((t.arrive && t.ret < t.arrive) || (t.depart && t.ret < t.depart))) problems.push(`Trip ${i + 1}: return is before departure/arrival.`)
    const ids = t.crew.map((c) => c.crewMemberId).filter(Boolean)
    if (new Set(ids).size !== ids.length) problems.push(`Trip ${i + 1} lists a crew member twice.`)
  })
  return problems
}

/** Per request line: requested, planned across this plan's shipments, and what is left (+) or over (−). */
export function lineBalance(request, shipments) {
  return plannableItems(request).map((item) => {
    const round = (n) => Math.round(n * 1000) / 1000
    const planned = round(shipments
      .filter((s) => s.requestId === request.id)
      .reduce((sum, s) => sum + Math.max(0, Number(s.qty[item.id]) || 0), 0))
    return { item, requested: Number(item.qty), planned, open: round(Number(item.qty) - planned) }
  })
}

/** Preview of a trip's load (line weight/volume are totals for the requested qty). Null = unknown. */
export function tripLoad(trip, shipments, requestsById) {
  let kg = 0
  let m3 = 0
  let weightUnknown = false
  for (const key of trip.shipmentKeys) {
    const shipment = shipments.find((s) => s.key === key)
    const request = shipment && requestsById[shipment.requestId]
    for (const item of plannableItems(request)) {
      const share = (Number(shipment.qty[item.id]) || 0) / Number(item.qty)
      if (share <= 0) continue
      if (item.weightKg == null) weightUnknown = true
      else kg += Number(item.weightKg) * share
      if (item.volumeM3 != null) m3 += Number(item.volumeM3) * share
    }
  }
  return { kg: Math.round(kg * 10) / 10, m3: Math.round(m3 * 100) / 100, weightUnknown }
}

/** Violations by the code of the plan item they concern (trip or shipment code = saved key). */
export function violationsFor(validation, code) {
  return (validation?.violations || []).filter((v) => v.entity?.code === code)
}

/**
 * 422 field errors in planner language: `trips.1.crew.0.crew_member_id` → "Trip 2, crew 1: …".
 * Messages that repeat the raw field path get it replaced.
 */
export function readableErrors(errors) {
  const part = { trips: 'Trip', shipments: 'Shipment', crew: 'crew', stops: 'stop', shipment_keys: 'job', planned_qty: 'line' }
  return Object.entries(errors || {}).flatMap(([path, messages]) => {
    const segments = path.split('.')
    const labels = []
    for (let i = 0; i < segments.length; i += 1) {
      if (part[segments[i]] && /^\d+$/.test(segments[i + 1] || '')) {
        labels.push(`${part[segments[i]]} ${Number(segments[i + 1]) + 1}`)
        i += 1
      }
    }
    const where = labels.length ? `${labels.join(', ')}: ` : ''
    return [].concat(messages).map((m) => where + String(m).replace(path.replaceAll('.', ' '), 'this field').replace(path, 'this field'))
  })
}

/** Shipment key → trip key, for the assignment dropdowns. */
export function tripOf(state, shipmentKey) {
  return state.trips.find((t) => t.shipmentKeys.includes(shipmentKey))?.key || ''
}

/** Put a shipment on one trip (appended to its job order) or on none. */
export function assignShipment(state, shipmentKey, tripKey) {
  return {
    ...state,
    trips: state.trips.map((t) => {
      const without = t.shipmentKeys.filter((k) => k !== shipmentKey)
      return { ...t, shipmentKeys: t.key === tripKey ? [...without, shipmentKey] : without }
    }),
  }
}

export function moveItem(list, index, delta) {
  const target = index + delta
  if (target < 0 || target >= list.length) return list
  const next = [...list]
  ;[next[index], next[target]] = [next[target], next[index]]
  return next
}
