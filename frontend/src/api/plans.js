import { api, getToken, languageHeader } from './client'
import { tr } from '../i18n'
import { openBlob } from './openBlob'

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

/** Crew allowance per region and fuel prices: `{regions: [{region, driver, helper}], fuels: [{type, price}]}`. */
export const fetchCostRates = () => api('/plans/cost-rates')
export const saveCostRates = (rates) => api('/plans/cost-rates', { method: 'PUT', body: rates })

/** Road distance and time between points: `{source, km, minutes}`; `source: 'estimate'` without tables = use the own estimate. */
export const fetchRouteMatrix = (points) => api('/plans/route-matrix', { method: 'POST', body: { points } })

/** Files of a trip's loading step, kept per trip code (a saved draft gives its trips new ids). */
export function uploadLoadingDocument(planId, tripCode, file) {
  const formData = new FormData()
  formData.append('file', file)
  return api(`/plans/${planId}/trips/${encodeURIComponent(tripCode)}/loading-documents`, { method: 'POST', formData })
}
export const deleteLoadingDocument = (planId, id) => api(`/plans/${planId}/loading-documents/${id}`, { method: 'DELETE' })

/** The route needs the bearer token, so a plain link would answer 401: fetch and open the blob. */
export async function openLoadingDocument(planId, doc) {
  const res = await fetch(`/api/v1/plans/${planId}/loading-documents/${doc.id}`, { headers: { ...languageHeader(), Authorization: `Bearer ${getToken()}` } })
  if (!res.ok) throw new Error(tr('Dokumen tidak dapat dibuka.', 'The document could not be opened.'))
  openBlob(await res.blob(), doc.name)
}

export const fetchPlans = (filters) => api(`/plans?${toQuery(filters)}`)

/**
 * Cylinder unit moves on a saved draft. `moves[] {request_item_id, from_trip_key?, to_trip_key, qty}`;
 * `expected_updated_at` is the version on screen (409 when the draft changed elsewhere).
 */
export const moveCylinders = (planId, moves, expectedUpdatedAt) =>
  api(`/plans/${planId}/allocations`, { method: 'POST', body: { expected_updated_at: expectedUpdatedAt, moves } })

/** ERP stock for one request in the warehouses it names; `{ok: false}` when the ERP does not answer. */
export const fetchRequestStock = (requestId) => api(`/plans/stock/${requestId}`)
