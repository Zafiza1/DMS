import { api } from './client'

/** Fleet, schedule board and readiness API (API-SPEC 5.4, 5.5, T-064..T-069). Bodies snake_case, responses camelCase. */

export const getVehicle = (id) => api(`/vehicles/${id}`)
export const getCrewMember = (id) => api(`/crew/${id}`)
export const listCrewLeaves = (id) => api(`/crew/${id}/leaves`)
/** One field (`id_number` | `license_no`) of one crew member; audited, 30 per hour (PC-03). */
export const revealCrewPii = (id, field) => api(`/crew/${id}/reveal`, { method: 'POST', body: { field } })

/** `params` may hold from, to, view, resource, vehicleType, ownership, depotId, readiness, crewRole. Empty values are skipped. */
export function getScheduleBoard(params) {
  const query = new URLSearchParams()
  for (const [key, value] of Object.entries(params || {})) {
    if (value !== '' && value != null) query.set(key, value)
  }
  return api(`/schedule-board?${query}`)
}

export const listReadinessWarnings = (params = {}) => {
  const query = new URLSearchParams({ limit: '50', ...params })
  return api(`/readiness/warnings?${query}`)
}
export const clearReadinessWarning = (id, note) => api(`/readiness/warnings/${id}/clear`, { method: 'POST', body: { note } })
export const getTripReadiness = (tripId) => api(`/readiness/trips/${tripId}`)
export const checkInOnBehalf = (tripId, crewMemberId) =>
  api(`/readiness/trips/${tripId}/check-in`, { method: 'POST', body: { crew_member_id: crewMemberId } })
/** Loading check by the Supervisor; `result` is `ok` or `not_ok`. */
export const getTripLoading = (tripId) => api(`/readiness/trips/${tripId}/loading`)
export const recordTripLoading = (tripId, lines) => api(`/readiness/trips/${tripId}/loading`, { method: 'PUT', body: { lines } })
export const getErpStock = (tripId) => api(`/readiness/trips/${tripId}/loading/stock`)
export const buyShortage = (tripId, body) => api(`/readiness/trips/${tripId}/loading/purchase`, { method: 'POST', body })
export const recordLoadingCheck = (planId, body) => api(`/plans/${planId}/loading-check`, { method: 'PUT', body })
