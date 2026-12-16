import { api } from './client'

/** Plan Builder / plan list API (API-SPEC 5.4: GET /plans, GET /plans/pool, POST /plans/{id}/allocations). */

const clean = (filters) => Object.entries(filters || {}).filter(([, v]) => v !== undefined && v !== null && String(v).trim() !== '')

/** `?a=1&b=2` from a flat filter object; blank values are dropped. */
export function toQuery(filters) {
  const q = new URLSearchParams()
  for (const [k, v] of clean(filters)) q.set(k, String(v).trim())
  return q.toString()
}

/** Order pool (validated requests with something left to plan): `{data[], meta{shown,total,limit}}`. */
export const fetchPool = (filters) => api(`/plans/pool?${toQuery({ limit: 50, ...filters })}`)

export const fetchPlans = (filters) => api(`/plans?${toQuery(filters)}`)

/**
 * Cylinder unit moves on a saved draft. `moves[] {request_item_id, from_trip_key?, to_trip_key, qty}`;
 * `expected_updated_at` is the version on screen (409 when the draft changed elsewhere).
 */
export const moveCylinders = (planId, moves, expectedUpdatedAt) =>
  api(`/plans/${planId}/allocations`, { method: 'POST', body: { expected_updated_at: expectedUpdatedAt, moves } })
