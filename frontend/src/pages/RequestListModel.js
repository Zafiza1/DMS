/** Pure helpers behind the Requests page: status tabs, summary cards, the filter query and the destination. */

/** Status tabs; `statuses` is sent as the list's comma-separated `status` filter (none = all). */
export const STATUS_TABS = [
  { key: 'all', label: 'Semua', title: 'All requests' },
  { key: 'draft', label: 'Draf & revisi', title: 'Draf & perlu revisi', statuses: ['draft', 'revision'] },
  { key: 'pending', label: 'Pending review', title: 'Pending review', statuses: ['submitted', 'in_review'] },
  { key: 'ready', label: 'Ready to plan', title: 'Ready to plan', statuses: ['validated'] },
  { key: 'progress', label: 'In progress', title: 'In progress', statuses: ['planned', 'in_progress', 'reconciliation'] },
  { key: 'completed', label: 'Completed', title: 'Completed', statuses: ['closed'] },
  { key: 'stopped', label: 'Ditolak / batal', title: 'Ditolak atau dibatalkan', statuses: ['rejected', 'cancelled'] },
]

/** Filters shared by the list and the summary (everything but the tab and the cursor). */
const FILTER_KEYS = ['q', 'type', 'priority', 'source', 'department', 'neededFrom', 'neededTo', 'createdFrom', 'createdTo']

export function filterQuery(params) {
  const qs = new URLSearchParams()
  FILTER_KEYS.forEach((k) => {
    const v = params.get(k)
    if (v && !(k === 'q' && v.trim().length < 2)) qs.set(k, v.trim())
  })
  return qs
}

/** Number of requests in a tab, from the summary's per-status counts. */
export function tabCount(counts, key) {
  if (!counts?.byStatus) return 0
  const tab = STATUS_TABS.find((t) => t.key === key)
  if (!tab?.statuses) return counts.total ?? 0
  return tab.statuses.reduce((n, s) => n + (counts.byStatus[s] || 0), 0)
}

/** The five summary cards; values are null until the summary has loaded. */
export function summaryCards(counts) {
  const ok = Boolean(counts?.byStatus)
  const v = (key) => (ok ? tabCount(counts, key) : null)
  const overdue = ok ? counts.overdue || 0 : 0
  const urgent = ok ? counts.urgent || 0 : 0
  const attention = [overdue && `${overdue} terlambat`, urgent && `${urgent} urgent`].filter(Boolean).join(' · ')
  return [
    { key: 'total', tab: 'all', label: 'Total requests', value: v('all'), dot: 'bg-slate-400', hint: attention || null, hintTone: overdue ? 'text-red-600' : 'text-amber-700' },
    { key: 'pending', tab: 'pending', label: 'Pending review', value: v('pending'), dot: 'bg-amber-500' },
    { key: 'ready', tab: 'ready', label: 'Ready to plan', value: v('ready'), dot: 'bg-blue-500' },
    { key: 'progress', tab: 'progress', label: 'In progress', value: v('progress'), dot: 'bg-indigo-500' },
    { key: 'completed', tab: 'completed', label: 'Completed', value: v('completed'), dot: 'bg-emerald-500' },
  ]
}

/** Where the request goes: the last delivery stop, else the last stop of any kind. */
export function destinationOf(r) {
  const stops = r.locations || []
  if (!stops.length) return null
  const deliveries = stops.filter((l) => l.role === 'delivery')
  const stop = (deliveries.length ? deliveries : stops)[(deliveries.length ? deliveries : stops).length - 1]
  return stop.locationName || stop.address || null
}
