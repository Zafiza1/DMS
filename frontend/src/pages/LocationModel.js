/** Pure helpers of the location master screens and the picker (FR-008, SCR-10/11). */

export const LOCATION_TYPES = [
  ['customer', 'Pelanggan'],
  ['supplier', 'Pemasok'],
  ['warehouse', 'Gudang/depot'],
  ['project_site', 'Lokasi proyek'],
  ['vendor', 'Vendor'],
  ['other', 'Lainnya'],
]
const TYPE_LABELS = Object.fromEntries(LOCATION_TYPES)
export const typeLabel = (t) => TYPE_LABELS[t] || t || '—'

/** Who maintains the master (API-SPEC 5.4a): Supervisor and Super Admin. Admin Distribusi only adds from the request form. */
export const LOCATION_MAINTAINERS = ['location:manage'] // permission codes (APR-0018)
export const REQUEST_ENTRY_ROLES = ['request:enter']

export const RESERVED_PREFIXES = ['LOC-M-', 'LOC-R-', 'LOC-T-']

export const EMPTY_LOCATION = {
  code: '', name: '', type: 'customer', address: '', city: '', region: '', latitude: '', longitude: '',
  contact_name: '', contact_phone: '', time_window_start: '', time_window_end: '', access_notes: '', erp_partner_code: '', is_active: true,
}

/** API resource (camelCase) to form values (snake_case strings). */
export function toForm(l) {
  const s = (v) => (v == null ? '' : String(v))
  return {
    code: s(l.code), name: s(l.name), type: l.type || 'other', address: s(l.address), city: s(l.city), region: s(l.region),
    latitude: s(l.latitude), longitude: s(l.longitude), contact_name: s(l.contactName), contact_phone: s(l.contactPhone),
    time_window_start: s(l.timeWindowStart), time_window_end: s(l.timeWindowEnd), access_notes: s(l.accessNotes),
    erp_partner_code: s(l.erpPartnerCode), is_active: l.isActive !== false,
  }
}

const OPTIONAL = ['latitude', 'longitude', 'contact_name', 'contact_phone', 'time_window_start', 'time_window_end', 'access_notes', 'erp_partner_code']

/**
 * Form values to a request body. Optional blanks become null so a cleared field is cleared on the server;
 * `code` is only sent on create (PATCH prohibits it) and never on the request-form route.
 */
export function toPayload(form, { withCode = false, withActive = false, confirmDuplicate = false } = {}) {
  const body = {
    name: form.name.trim(), type: form.type, address: form.address.trim(), city: form.city.trim(), region: form.region.trim(),
  }
  if (withCode) body.code = form.code.trim().toUpperCase()
  for (const k of OPTIONAL) {
    const v = String(form[k] ?? '').trim()
    body[k] = v === '' ? null : (k === 'latitude' || k === 'longitude' ? Number(v) : v)
  }
  if (withActive) body.is_active = form.is_active
  if (confirmDuplicate) body.confirm_duplicate = true
  return body
}

/** "08:00-16:00" or "24 jam" when no window is set. */
export const formatWindow = (l) => (l?.timeWindowStart && l?.timeWindowEnd ? `${l.timeWindowStart}-${l.timeWindowEnd}` : '24 jam')

export const mapUrl = (l) => (l?.latitude != null && l?.longitude != null
  ? `https://www.openstreetmap.org/?mlat=${l.latitude}&mlon=${l.longitude}#map=17/${l.latitude}/${l.longitude}`
  : null)

/** The 422 "possible duplicate" answer (details[].issue = POSSIBLE_DUPLICATE) with the matching locations, or null. */
export function duplicateMatches(err) {
  const d = err?.body?.error?.details
  const hit = Array.isArray(d) ? d.find((x) => x?.issue === 'POSSIBLE_DUPLICATE') : null
  return hit ? (hit.matches || []) : null
}

/** Field to messages from the envelope's `details` array, merged over Laravel-style `errors`. */
export function detailErrors(err) {
  const out = { ...(err?.errors || {}) }
  const d = err?.body?.error?.details
  if (Array.isArray(d)) {
    for (const x of d) {
      if (x?.field && x.issue !== 'POSSIBLE_DUPLICATE') out[x.field] = [x.message || err.message]
    }
  }
  return out
}

/** Short label of a location in the picker and summaries. */
export const locationLabel = (l) => (l ? `${l.name}${l.city ? ` — ${l.city}` : ''}` : '')
