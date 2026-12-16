import { api } from './client'
import { buildQuery } from './admin'

/** Location master API (API-SPEC 5.4a). Request bodies are snake_case, responses camelCase. */

export const listLocations = (params) => api(`/locations${buildQuery(params)}`)
export const getLocation = (id) => api(`/locations/${id}`)
export const createLocation = (body) => api('/locations', { method: 'POST', body })
export const updateLocation = (id, body) => api(`/locations/${id}`, { method: 'PATCH', body })
/** Admin Distribusi adds a location from the request form (same body as createLocation without `code`). */
export const createRequestLocation = (requestId, body) => api(`/requests/${requestId}/locations`, { method: 'POST', body })
