// Pure helpers behind the field trip screens (T-083, SCR-20..22). The server trip is the base; events still in the
// outbox (`pending`/`sending`) are applied on top so the crew sees their own action at once, also offline.

export const CHECKIN_OPENS_HOURS = 3 // FieldEventProcessor::CHECKIN_OPENS_HOURS_BEFORE
const IN_FLIGHT = ['pending', 'sending']
const FAILED = ['rejected', 'blocked']
const STARTABLE_STATUS = ['assigned', 'ready']

export const TRIP_STATUS = {
  assigned: { label: 'Ditugaskan', tone: 'blue' },
  ready: { label: 'Siap berangkat', tone: 'indigo' },
  in_transit: { label: 'Di perjalanan', tone: 'cyan' },
  partially_completed: { label: 'Selesai sebagian', tone: 'amber' },
  completed: { label: 'Selesai', tone: 'emerald' },
  returned: { label: 'Kembali ke depo', tone: 'emerald' },
  closed: { label: 'Ditutup', tone: 'slate' },
  cancelled: { label: 'Dibatalkan', tone: 'red' },
}
export const tripStatus = (s) => TRIP_STATUS[s] || { label: s || '—', tone: 'slate' }

/** Why the trip cannot start yet, in the crew's words (StartGate reason codes). */
export const REASONS = {
  ONLY_DRIVER_CAN_START: 'Hanya sopir yang dapat memulai perjalanan.',
  VEHICLE_DOWNTIME: 'Kendaraan sedang diblokir (downtime). Hubungi Supervisor.',
  CHECKLIST_INCOMPLETE: 'Checklist kendaraan belum diisi.',
  CREW_NOT_CHECKED_IN: 'Belum semua kru check-in.',
  LOADING_CHECK_MISSING: 'Pemeriksaan muat belum disetujui gudang.',
}
export const reasonText = (code) => REASONS[code] || code

export const STOP_ROLES = { depot: 'Depo', pickup: 'Ambil barang', delivery: 'Antar barang', service_point: 'Titik layanan', return: 'Kembali ke depo' }

const pad = (n) => String(n).padStart(2, '0')
export const localDate = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
export const timeOf = (iso) => (iso ? new Date(iso).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) : null)
export const dayLabel = (date, today = new Date()) => {
  if (!date) return 'Tanpa tanggal'
  const t = localDate(today)
  const tomorrow = localDate(new Date(today.getFullYear(), today.getMonth(), today.getDate() + 1))
  if (date === t) return 'Hari ini'
  if (date === tomorrow) return 'Besok'
  const [y, m, d] = date.split('-').map(Number)
  return new Date(y, m - 1, d).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long' })
}

/** Trips grouped by day: on the road first, then by date and planned start. Cancelled trips stay visible (crew must see it). */
export function groupTrips(trips, today = new Date()) {
  const onRoad = (t) => ['in_transit', 'partially_completed'].includes(t.status)
  const time = (t) => (t.plannedStart ? new Date(t.plannedStart).getTime() : Number.MAX_SAFE_INTEGER)
  const sorted = [...(trips || [])].sort((a, b) => Number(onRoad(b)) - Number(onRoad(a)) || (a.date || '').localeCompare(b.date || '') || time(a) - time(b))
  const groups = []
  for (const t of sorted) {
    const label = onRoad(t) ? 'Sedang berjalan' : dayLabel(t.date, today)
    const last = groups[groups.length - 1]
    if (last && last.label === label) last.trips.push(t)
    else groups.push({ label, trips: [t] })
  }
  return groups
}

/**
 * Trip as the signed-in crew member sees it now: server state plus own unsent events. `user` is the session user
 * `{role: 'driver'|'helper', crewMemberId}`.
 */
export function viewOf(trip, outbox, user, now = new Date(), template = []) {
  const mine = (outbox || []).filter((r) => r.tripId === trip.id)
  const inFlight = (type, pred = () => true) => mine.find((r) => r.type === type && IN_FLIGHT.includes(r.status) && pred(r))
  const failed = mine.filter((r) => FAILED.includes(r.status))
  const isDriver = user?.role === 'driver'
  const me = (trip.crew || []).find((c) => c.id === user?.crewMemberId)

  const myCheckinPending = Boolean(inFlight('checkin', (r) => !r.onBehalfOf))
  const crew = (trip.crew || []).map((c) => ({
    ...c,
    pending: !c.checkedIn && ((c.id === me?.id && myCheckinPending) || Boolean(inFlight('checkin', (r) => r.onBehalfOf === c.id))),
  }))
  const iCheckedIn = Boolean(me?.checkedIn) || myCheckinPending
  const allCheckedIn = crew.length > 0 && crew.every((c) => c.checkedIn || c.pending)

  const checklistPending = inFlight('checklist.submit')
  const critical = new Set((template || []).filter((i) => i.critical).map((i) => i.key))
  const criticalFailedLocally = Boolean(checklistPending?.payload?.items?.some((i) => i.ok === false && critical.has(i.key)))
  const checklistDone = Boolean(trip.readiness?.checklistDone) || Boolean(checklistPending)
  const startPending = Boolean(inFlight('trip.start'))
  const started = Boolean(trip.actualDepartAt) || startPending || ['in_transit', 'partially_completed', 'completed', 'returned', 'closed'].includes(trip.status)
  const cancelled = trip.status === 'cancelled'

  // Day-of steps open together, 3 hours before the planned start (the server enforces it for check-in).
  const opensAt = trip.plannedStart ? new Date(new Date(trip.plannedStart).getTime() - CHECKIN_OPENS_HOURS * 3600_000) : null
  const checkinOpen = !opensAt || now >= opensAt

  // Reasons the server gave, minus what the device has already done and is sending.
  const reasons = (trip.readiness?.reasons || []).filter((code) => {
    if (code === 'CHECKLIST_INCOMPLETE') return !(checklistPending && !criticalFailedLocally)
    if (code === 'CREW_NOT_CHECKED_IN') return !allCheckedIn
    return true
  })
  if (criticalFailedLocally && !reasons.includes('VEHICLE_DOWNTIME')) reasons.push('VEHICLE_DOWNTIME')
  if (!allCheckedIn && !reasons.includes('CREW_NOT_CHECKED_IN')) reasons.push('CREW_NOT_CHECKED_IN')
  if (!checklistDone && !reasons.includes('CHECKLIST_INCOMPLETE')) reasons.push('CHECKLIST_INCOMPLETE')
  if (!isDriver && !reasons.includes('ONLY_DRIVER_CAN_START')) reasons.push('ONLY_DRIVER_CAN_START')

  const active = !cancelled && !started && STARTABLE_STATUS.includes(trip.status)
  return {
    trip,
    crew,
    me,
    isDriver,
    cancelled,
    started,
    startPending,
    failed,
    checkin: { done: iCheckedIn, pending: myCheckinPending && !me?.checkedIn, open: checkinOpen, opensAt, can: active && Boolean(me) && !iCheckedIn && checkinOpen },
    checklist: { done: checklistDone, pending: Boolean(checklistPending) && !trip.readiness?.checklistDone, can: active && isDriver && !checklistDone && Boolean(trip.vehicle) && checkinOpen },
    start: { can: active && isDriver && reasons.length === 0, reasons, warnings: trip.readiness?.warnings || [] },
    stops: [...(trip.stops || [])].sort((a, b) => a.seq - b.seq),
  }
}

/** Checklist answers → `checklist.submit` payload (`{items}`); null while an item is unanswered. */
export function checklistPayload(template, answers) {
  if (!template?.length || template.some((i) => typeof answers[i.key]?.ok !== 'boolean')) return null
  const items = template.map((i) => {
    const a = answers[i.key]
    const note = (a.note || '').trim()
    return note ? { key: i.key, ok: a.ok, note } : { key: i.key, ok: a.ok }
  })
  return { items }
}

/** Critical items answered "not OK": the vehicle will be blocked (downtime) once the checklist is received. */
export function failedCritical(template, answers) {
  return (template || []).filter((i) => i.critical && answers[i.key]?.ok === false)
}
