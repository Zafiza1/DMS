/** Pure helpers behind the Requests page: status tabs, summary cards, the filter query and the destination. */
import { tr } from '../i18n'

/** Status tabs; `statuses` is sent as the list's comma-separated `status` filter (none = all). */
const tab = (key, [labelId, labelEn], [titleId, titleEn], statuses) => ({
  key,
  statuses,
  get label() { return tr(labelId, labelEn) },
  get title() { return tr(titleId, titleEn) },
})

export const STATUS_TABS = [
  tab('all', ['Semua', 'All'], ['Daftar permintaan', 'Request list']),
  tab('draft', ['Draf & revisi', 'Draft & revision'], ['Draf & perlu revisi', 'Draft & needs revision'], ['draft', 'revision']),
  tab('pending', ['Perlu ditinjau', 'Pending review'], ['Menunggu tinjauan', 'Pending review'], ['submitted', 'in_review']),
  tab('ready', ['Siap direncanakan', 'Ready to plan'], ['Siap direncanakan', 'Ready to plan'], ['validated']),
  tab('progress', ['Dalam proses', 'In progress'], ['Dalam proses', 'In progress'], ['planned', 'in_progress']),
  tab('closing', ['Perlu ditutup', 'To close'], ['Perlu ditutup', 'To close'], ['reconciliation']),
  tab('completed', ['Selesai', 'Completed'], ['Selesai', 'Completed'], ['closed']),
  tab('stopped', ['Ditolak / batal', 'Rejected / cancelled'], ['Ditolak atau dibatalkan', 'Rejected or cancelled'], ['rejected', 'cancelled']),
]

/** Filters shared by the list and the summary (everything but the tab and the cursor). */
const FILTER_KEYS = ['q', 'type', 'priority', 'source', 'department', 'neededFrom', 'neededTo', 'createdFrom', 'createdTo', 'cargoClass', 'inPlan', 'overdue']

export function filterQuery(params) {
  const qs = new URLSearchParams()
  FILTER_KEYS.forEach((k) => {
    const v = params.get(k)
    if (v && !(k === 'q' && v.trim().length < 2)) qs.set(k, v.trim())
  })
  return qs
}

const FINISHED = ['reconciliation', 'closed', 'cancelled', 'rejected']

export function isOverdue(r, now = Date.now()) {
  return Boolean(r.neededBy) && new Date(r.neededBy).getTime() < now && !FINISHED.includes(r.status)
}

/** A request can go into a new plan only when Distribution validated it and no live plan holds it. */
export const isPlannable = (r) => r.status === 'validated' && !r.linkedPlan

/** Work tabs start with the most important request; the other tabs with the newest. */
export const defaultSort = (tab) => (['pending', 'ready'].includes(tab) ? 'priority' : 'created')

/** Number of requests in a tab, from the summary's per-status counts. */
export function tabCount(counts, key) {
  if (!counts?.byStatus) return 0
  const tab = STATUS_TABS.find((t) => t.key === key)
  if (!tab?.statuses) return counts.total ?? 0
  return tab.statuses.reduce((n, s) => n + (counts.byStatus[s] || 0), 0)
}

/** Where the request goes: the last delivery stop, else the last stop of any kind. */
export function destinationOf(r) {
  const stops = r.locations || []
  if (!stops.length) return null
  const deliveries = stops.filter((l) => l.role === 'delivery')
  const stop = (deliveries.length ? deliveries : stops)[(deliveries.length ? deliveries : stops).length - 1]
  return stop.locationName || stop.address || null
}
