/** Pure helpers behind the Dashboard: the to-do list, fleet counts and alert list. */
import { tr } from '../i18n'
import { tabCount } from './RequestListModel'

/**
 * What waits for this person, most urgent first; only entries with something in them.
 * `plans` are drafts, waiting and active plans, `orders` the work orders still to depart, `trips` today's monitoring rows.
 */
export function todoOf({ can, counts, plans = [], orders = [], trips = [] }) {
  const n = (key) => (counts?.byStatus ? tabCount(counts, key) : 0)
  const status = (s) => plans.filter((p) => p.status === s).length
  return [
    can('plan:view') && { key: 'late', to: '/monitoring?phase=attention', icon: 'clock', urgent: true, count: trips.filter((t) => t.attention).length, label: tr('Perjalanan terlambat atau bermasalah', 'Trips late or with a problem') },
    can('trip:assign') && { key: 'crew', to: '/work-orders?crew=missing', icon: 'users', urgent: true, count: orders.filter((o) => !o.crew.some((c) => c.role === 'driver')).length, label: tr('Surat perintah kerja belum punya sopir', 'Work orders without a driver') },
    can('request:validate') && { key: 'review', to: '/requests?tab=pending', icon: 'inbox', count: n('pending'), label: tr('Permintaan menunggu tinjauan', 'Requests waiting for review') },
    can('request:validate') && { key: 'close', to: '/requests?tab=closing', icon: 'checkCircle', count: n('closing'), label: tr('Permintaan terkirim perlu ditutup', 'Delivered requests to close') },
    can('plan:approve') && { key: 'approve', to: '/plans?status=pending_approval', icon: 'clipboardCheck', count: status('pending_approval'), label: tr('Rencana menunggu persetujuan', 'Plans waiting for approval') },
    can('plan:build') && { key: 'drafts', to: '/plans?status=draft', icon: 'route', count: status('draft'), label: tr('Draf rencana belum diajukan', 'Draft plans not submitted yet') },
    can('request:enter') && { key: 'complete', to: '/requests?tab=draft', icon: 'filePlus', count: n('draft'), label: tr('Permintaan perlu dilengkapi', 'Requests to complete') },
  ].filter((t) => t && t.count > 0)
}

/** The headline numbers of the requests; each opens its list. What waits for a person is in the to-do list, not here. */
export function requestTiles(counts) {
  const value = (n) => (counts?.byStatus ? n() : null)
  return [
    { key: 'total', to: '/requests', icon: 'inbox', tone: 'bg-slate-100 text-slate-600', label: tr('Total permintaan', 'Total requests'), value: value(() => tabCount(counts, 'all')) },
    { key: 'ready', to: '/requests?tab=ready', icon: 'route', tone: 'bg-blue-50 text-blue-600', label: tr('Siap direncanakan', 'Ready to plan'), value: value(() => tabCount(counts, 'ready')) },
    { key: 'progress', to: '/requests?tab=progress', icon: 'truck', tone: 'bg-indigo-50 text-indigo-600', label: tr('Dalam proses', 'In progress'), value: value(() => tabCount(counts, 'progress')) },
    { key: 'completed', to: '/requests?tab=completed', icon: 'checkCircle', tone: 'bg-emerald-50 text-emerald-600', label: tr('Selesai', 'Completed'), value: value(() => tabCount(counts, 'completed')) },
    { key: 'overdue', to: '/requests?overdue=1', icon: 'clock', tone: 'bg-red-50 text-red-600', label: tr('Terlambat', 'Overdue'), value: value(() => counts.overdue || 0) },
  ]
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
