import { tr, locale } from '../i18n'
/** Shared helpers for the plan list, detail and change screens (T-033). */
import { PLAN_TIME_ZONE, PLAN_TIME_ZONE_LABEL } from '../components/plan/planModel'

export const PLAN_STATUSES = ['draft', 'pending_approval', 'active', 'superseded', 'cancelled']

/** Change kinds the change form offers (split/other are API-only for now). */
const option = (value, id, en) => Object.defineProperty([value], 1, { enumerable: true, get: () => tr(id, en) })

export const CHANGE_KINDS = [
  option('vehicle', 'Kendaraan', 'Vehicle'),
  option('crew', 'Sopir / kru', 'Driver / crew'),
  option('schedule', 'Jadwal', 'Schedule'),
  option('qty', 'Jumlah', 'Quantities'),
]

/** Roles: who builds plans, who views them (DistributionPlanPolicy). */
export const BUILDERS = ['plan:build'] // permission codes (APR-0018)
export const VIEWERS = ['plan:view']
export const CREW_READERS = ['fleet:view']

/** Trips that have not started can be changed (T-028). */
export const CHANGEABLE_TRIP_STATUSES = ['planned', 'assigned']

export function humanStatus(status) {
  return (status || '').replace(/_/g, ' ')
}

/** Instant shown as WIB wall-clock time, e.g. "10/12/26 07.00 WIB". */
export function formatWib(iso, withZone = true) {
  if (!iso) return '—'
  const text = new Date(iso).toLocaleString(locale(), { timeZone: PLAN_TIME_ZONE, dateStyle: 'short', timeStyle: 'short' })
  return withZone ? `${text} ${PLAN_TIME_ZONE_LABEL}` : text
}

/** Field-by-field differences of a trip between two snapshots (version history). */
export function tripDiff(before, after) {
  if (!before) return [tr('perjalanan baru', 'new trip')]
  if (!after) return [tr('dihapus', 'removed')]
  const changes = []
  const fields = [
    ['vehicle', tr('kendaraan', 'vehicle')], ['trip_date', tr('tanggal', 'date')], ['shift', 'shift'], ['scheduled_depart_at', tr('berangkat', 'depart')],
    ['planned_arrival_at', tr('tiba', 'arrival')], ['planned_return_at', tr('kembali', 'return')], ['status', 'status'],
  ]
  for (const [key, label] of fields) {
    if ((before[key] ?? null) !== (after[key] ?? null)) changes.push(label)
  }
  const crew = (t) => JSON.stringify((t.crew || []).map((c) => `${c.crew_member_id}:${c.role}`).sort())
  if (crew(before) !== crew(after)) changes.push(tr('kru', 'crew'))
  const jobs = (t) => JSON.stringify((t.jobs || []).map((j) => `${j.shipment}:${j.status ?? ''}`))
  if (jobs(before) !== jobs(after)) changes.push(tr('tugas', 'jobs'))
  const stops = (t) => JSON.stringify(t.stops || [])
  if (stops(before) !== stops(after)) changes.push(tr('titik', 'stops'))
  return changes
}

/**
 * What changed between two approved snapshots, as [label, changes] pairs: trips added, changed or
 * removed, and shipments whose quantities or status moved.
 */
export function snapshotDiff(before, after) {
  const out = []
  const beforeTrips = before.trips || []
  const afterTrips = after.trips || []
  for (const t of afterTrips) {
    const d = tripDiff(beforeTrips.find((x) => x.code === t.code), t)
    if (d.length) out.push([t.code, d])
  }
  for (const t of beforeTrips) {
    if (!afterTrips.some((x) => x.code === t.code)) out.push([t.code, [tr('dihapus', 'removed')]])
  }
  const beforeShipments = before.shipments || []
  const afterShipments = after.shipments || []
  for (const s of afterShipments) {
    const old = beforeShipments.find((x) => x.code === s.code)
    if (!old) { out.push([s.code, [tr('kiriman baru', 'new shipment')]]); continue }
    const d = []
    if (qtySummary(old.planned_qty) !== qtySummary(s.planned_qty)) d.push(`${tr('jumlah', 'qty')} ${qtySummary(old.planned_qty)} → ${qtySummary(s.planned_qty)}`)
    if (old.status !== s.status) d.push(`status ${humanStatus(s.status)}`)
    if (d.length) out.push([s.code, d])
  }
  for (const s of beforeShipments) {
    if (!afterShipments.some((x) => x.code === s.code)) out.push([s.code, [tr('dihapus', 'removed')]])
  }
  return out
}

/** "60 + 40" style summary of a shipment's planned lines. */
export function qtySummary(plannedQty) {
  return (plannedQty || []).map((l) => Number(l.qty)).join(' + ') || '—'
}
