/** Pure queue logic for SCR-02 (T-030), kept apart from the page component. */

export const PRIORITIES = ['urgent', 'high', 'normal', 'low']

const FINISHED = ['closed', 'cancelled', 'rejected']

/** Defaults applied when the URL does not say otherwise; an empty value in the URL overrides them. */
export const DEFAULTS = { status: 'in_review,validated', sort: 'priority' }

/** Keys that are API filters (everything else in the URL, e.g. `cursor`, is paging). */
const FILTER_KEYS = ['status', 'type', 'department', 'priority', 'source', 'neededFrom', 'neededTo', 'q', 'cargoClass', 'overdue', 'inPlan', 'sort']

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

/** URL search params → GET /requests query string (defaults applied, empty values dropped). */
export function queueQuery(params) {
  const q = new URLSearchParams()
  for (const key of FILTER_KEYS) {
    const value = params.has(key) ? params.get(key) : (DEFAULTS[key] ?? '')
    if (value === '') continue
    q.set(key, value)
  }
  q.set('limit', '25')
  if (params.get('cursor')) q.set('cursor', params.get('cursor'))
  return q.toString()
}
