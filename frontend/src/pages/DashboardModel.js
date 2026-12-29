/** Pure helpers behind the Dashboard: pipeline stages, fleet counts, alert list and the role's focus. */
import { tr } from '../i18n'
import { STATUS_TABS, tabCount } from './RequestListModel'

/** Request pipeline, left to right, as stacked-bar segments (each links to the matching Requests tab). */
export function pipelineOf(counts) {
  const stages = [
    { key: 'draft', color: 'bg-slate-400' },
    { key: 'pending', color: 'bg-amber-500' },
    { key: 'ready', color: 'bg-blue-500' },
    { key: 'progress', color: 'bg-indigo-500' },
    { key: 'completed', color: 'bg-emerald-500' },
  ].map((s) => ({ ...s, label: STATUS_TABS.find((t) => t.key === s.key).label, value: tabCount(counts, s.key) }))
  const total = stages.reduce((n, s) => n + s.value, 0)
  return { stages: stages.map((s) => ({ ...s, share: total ? s.value / total : 0 })), total }
}

const FLEET = [
  { key: 'available', label: ['Tersedia', 'Available'], color: 'bg-emerald-500' },
  { key: 'assigned', label: ['Bertugas', 'Assigned'], color: 'bg-blue-500' },
  { key: 'maintenance', label: ['Perawatan', 'Maintenance'], color: 'bg-amber-500' },
  { key: 'downtime', label: ['Kerusakan', 'Downtime'], color: 'bg-red-500' },
]

/** Vehicles per operational status; retired vehicles are left out of the fleet. */
export function fleetOf(vehicles) {
  const active = (vehicles || []).filter((v) => v.status !== 'retired')
  const rows = FLEET.map((f) => ({ ...f, label: tr(...f.label), value: active.filter((v) => v.status === f.key).length }))
  const total = active.length
  return { rows: rows.map((r) => ({ ...r, share: total ? r.value / total : 0 })), total, availableShare: total ? rows[0].value / total : 0 }
}

/** Overdue first, then urgent; each request once, at most `max`. */
export function alertsOf(overdue, urgent, max = 6, now = new Date()) {
  const seen = new Set()
  const out = []
  for (const [list, kind] of [[overdue, 'overdue'], [urgent, 'urgent']]) {
    for (const r of list || []) {
      if (seen.has(r.id) || out.length >= max) continue
      seen.add(r.id)
      const late = r.neededBy && new Date(r.neededBy) < now
      out.push({ ...r, alert: late ? 'overdue' : kind })
    }
  }
  return out
}

/** What the signed-in user mostly needs to see first (APR-0018: permissions, not role names). */
export function focusOf(can) {
  if (can('plan:approve')) return { title: tr('Ringkasan operasional', 'Operations overview'), text: tr('KPI distribusi, rencana yang menunggu persetujuan dan prioritas mendesak.', 'Distribution KPIs, plans awaiting approval and urgent priorities.') }
  if (can('request:validate', 'plan:build')) return { title: tr('Antrean & perencanaan', 'Queue & planning'), text: tr('Permintaan yang perlu ditinjau, siap direncanakan, dan prioritas mendesak.', 'Requests to review, ready to plan, and urgent priorities.') }
  if (can('request:enter')) return { title: tr('Permintaan saya', 'My requests'), text: tr('Permintaan yang perlu dilengkapi dan progres permintaan yang sudah diajukan.', 'Requests to complete and the progress of submitted ones.') }
  if (can('fleet:view')) return { title: tr('Armada', 'Fleet'), text: tr('Ketersediaan kendaraan dan jadwal armada.', 'Vehicle availability and fleet schedule.') }
  return { title: tr('Dasbor', 'Dashboard'), text: tr('Ringkasan distribusi.', 'Distribution summary.') }
}

/** Dates (YYYY-MM-DD, local) of today and the next `days - 1` days, for the upcoming-deliveries queries. */
export function upcomingDates(days = 3, today = new Date()) {
  return Array.from({ length: Math.max(1, days) }, (_, i) => {
    const d = new Date(today.getFullYear(), today.getMonth(), today.getDate() + i)
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
  })
}

/**
 * Trips still to leave (`/trips?date=` per day, today first), earliest departure first, at most `max`.
 * Late departures carry `attention` and stay in Active trips, so they are left out here.
 */
export function upcomingOf(tripsByDay, max = 6) {
  const time = (t) => (t.scheduledDepartAt ? new Date(t.scheduledDepartAt).getTime() : Number.MAX_SAFE_INTEGER)
  return (tripsByDay || []).flatMap((trips) => trips || [])
    .filter((t) => t.phase === 'notStarted' && !t.attention)
    .sort((a, b) => time(a) - time(b))
    .slice(0, max)
}
