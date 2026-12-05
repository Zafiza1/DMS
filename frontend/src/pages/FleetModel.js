/** Shared constants and helpers for the fleet screens (T-031, API-SPEC §5.4). */

export const VEHICLE_STATUSES = ['available', 'assigned', 'maintenance', 'downtime', 'retired']

/** `assigned` is set by the system when a vehicle has trips; people set only these (FR-022). */
export const SETTABLE_STATUSES = ['available', 'maintenance', 'downtime', 'retired']

export const VEHICLE_STATUS_STYLES = {
  available: 'bg-green-100 text-green-800',
  assigned: 'bg-blue-100 text-blue-800',
  maintenance: 'bg-amber-100 text-amber-800',
  downtime: 'bg-red-100 text-red-800',
  retired: 'bg-gray-200 text-gray-600',
}

export const OWNERSHIP = [
  ['own', 'Own'],
  ['rental', 'Rental'],
  ['vendor', 'Vendor'],
]

export const CREW_ROLES = [
  ['driver', 'Driver'],
  ['helper', 'Helper'],
  ['crew', 'Crew'],
]

export const VEHICLE_TYPE_SUGGESTIONS = ['Truk', 'Truk Box', 'Pickup', 'Van', 'Tangki']

/** Roles that read fleet data, and the subset that maintains it (FleetPolicy). */
export const FLEET_READERS = ['fleet_coordinator', 'admin', 'planner', 'manager', 'auditor']
export const FLEET_MAINTAINERS = ['fleet_coordinator', 'admin']

/**
 * First message per field from a 422 `errors` object, keyed by the API field name. Errors on list
 * items (`equipment.0`, `capacity_dims.width_m`) are also reported under their parent field, so a
 * form that shows one message per input never hides them.
 */
export function fieldErrors(error) {
  const out = {}
  for (const [key, messages] of Object.entries(error?.errors || {})) {
    const message = Array.isArray(messages) ? messages[0] : String(messages)
    out[key] = message
    const parent = key.split('.')[0]
    if (!(parent in out)) out[parent] = message
  }
  return out
}

/** Retry only network failures; a 4xx/5xx answer will not change by asking again. */
export function retryNetworkOnly(count, error) {
  return !error?.status && count < 2
}

/** Message for a detail page that could not be loaded (no server internals such as model names). */
export function loadErrorMessage(error) {
  if (error?.status === 404) return 'Not found — it may have been removed or the link is wrong.'
  if (error?.status === 403) return 'You do not have access to this record.'
  return error?.message || 'Could not load this record.'
}

/** Empty inputs become null; numeric strings become numbers. */
export function numberOrNull(value) {
  if (value === '' || value == null) return null
  const n = Number(value)
  return Number.isFinite(n) ? n : value
}

/** "Lift, terpal ,  , GPS" → ['Lift', 'terpal', 'GPS'] (deduplicated, order kept). */
export function splitList(text) {
  return [...new Set(String(text || '').split(',').map((s) => s.trim()).filter(Boolean))]
}

export function formatNumber(value, digits = 0) {
  if (value == null || value === '') return '—'
  return Number(value).toLocaleString('id-ID', { maximumFractionDigits: digits })
}
