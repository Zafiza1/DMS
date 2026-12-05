/** Pure queue logic for SCR-02 (T-030), kept apart from the page component. */

export const PRIORITIES = ['urgent', 'high', 'normal', 'low']

export const PRIORITY_STYLES = {
  urgent: 'bg-red-100 text-red-800',
  high: 'bg-orange-100 text-orange-800',
  normal: 'bg-gray-100 text-gray-700',
  low: 'bg-slate-50 text-slate-500',
}

const FINISHED = ['closed', 'cancelled', 'rejected']

/** Defaults applied when the URL does not say otherwise; an empty value in the URL overrides them. */
export const DEFAULTS = { status: 'submitted,in_review,validated', sort: 'priority' }

/** Keys that are API filters (everything else in the URL, e.g. `cursor`, is paging). */
const FILTER_KEYS = ['status', 'type', 'dept', 'priority', 'dueBefore', 'overdue', 'emergency', 'region', 'inPlan', 'sort']

const DATE_ONLY = /^\d{4}-\d{2}-\d{2}$/

export function isOverdue(r, now = Date.now()) {
  return Boolean(r.neededBy) && new Date(r.neededBy).getTime() < now && !FINISHED.includes(r.status)
}

/** A request can go into a new plan only when Distribution validated it and no live plan holds it. */
export function isPlannable(r) {
  return r.status === 'validated' && !r.linkedPlan
}

export function age(iso, now = Date.now()) {
  if (!iso) return '—'
  const minutes = Math.max(0, Math.floor((now - new Date(iso).getTime()) / 60000))
  if (minutes < 60) return `${minutes}m`
  const hours = Math.floor(minutes / 60)
  return hours < 48 ? `${hours}h` : `${Math.floor(hours / 24)}d`
}

/** "On or before that day" in the planner's own time zone, as an absolute UTC instant for the API. */
export function endOfLocalDay(date) {
  return new Date(`${date}T23:59:59.999`).toISOString()
}

/** URL search params → GET /requests query string (defaults applied, empty values dropped). */
export function queueQuery(params) {
  const q = new URLSearchParams()
  for (const key of FILTER_KEYS) {
    const value = params.has(key) ? params.get(key) : (DEFAULTS[key] ?? '')
    if (value === '') continue
    q.set(key, key === 'dueBefore' && DATE_ONLY.test(value) ? endOfLocalDay(value) : value)
  }
  q.set('limit', '25')
  if (params.get('cursor')) q.set('cursor', params.get('cursor'))
  return q.toString()
}
