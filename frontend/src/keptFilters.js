import { useState } from 'react'
import { POOL_FILTER_KEYS } from './components/plan/cylinderModel'

/**
 * Filters stay when someone leaves a list and comes back (owner request 2026-12-30). They live in the tab's session
 * storage, per user, so they end with the tab and never reach the next person on the same computer.
 */
const LISTS = ['/requests', '/requests/history', '/work-orders', '/plans', '/plans/new', '/schedule', '/readiness', '/fleet/vehicles', '/fleet/crew', '/monitoring', '/reports', '/customers', '/employees', '/locations']
const keyOf = (userId, name) => `dms.filters.${userId}.${name}`

function read(key) {
  try { return JSON.parse(sessionStorage.getItem(key)) } catch { return null }
}
function write(key, value) {
  try { sessionStorage.setItem(key, JSON.stringify(value)) } catch { /* storage is off: filters just are not kept */ }
}

/** The part of a query string worth keeping: no page position, and on the plan builder only the filters of its request list. */
function filtersIn(pathname, search) {
  const p = new URLSearchParams(search)
  p.delete('cursor')
  if (pathname === '/plans/new') for (const k of [...p.keys()]) if (!POOL_FILTER_KEYS.includes(k)) p.delete(k)
  return p.toString()
}

/** Query string to put back when a list is opened without one, or null. */
export function keptSearch(userId, pathname, search) {
  return search === '' && LISTS.includes(pathname) ? read(keyOf(userId, pathname)) || null : null
}

export function keepSearch(userId, pathname, search) {
  if (LISTS.includes(pathname)) write(keyOf(userId, pathname), filtersIn(pathname, search))
}

/** useState for a filter that is not in the URL. */
export function useKeptState(userId, name, initial) {
  const key = keyOf(userId, name)
  const [value, setValue] = useState(() => read(key) ?? initial)
  return [value, (next) => { write(key, next); setValue(next) }]
}
