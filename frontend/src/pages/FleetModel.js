import { tr, locale } from '../i18n'
/** Shared constants and helpers for the fleet screens (T-031, API-SPEC §5.4). */

export const VEHICLE_STATUSES = ['available', 'assigned', 'maintenance', 'downtime', 'retired']

/** `assigned` is set by the system when a vehicle has trips; people set only these (FR-022). */
export const SETTABLE_STATUSES = ['available', 'maintenance', 'downtime', 'retired']

const option = (value, id, en) => Object.defineProperty([value], 1, { enumerable: true, get: () => tr(id, en) })

export const OWNERSHIP = [
  option('own', 'Milik sendiri', 'Own'),
  option('rental', 'Sewa', 'Rental'),
  option('vendor', 'Vendor', 'Vendor'),
]

export const CREW_ROLES = [
  option('driver', 'Sopir', 'Driver'),
  option('helper', 'Kernet', 'Helper'),
  option('crew', 'Kru', 'Crew'),
]

export const VEHICLE_TYPE_SUGGESTIONS = ['Truk', 'Truk Box', 'Pickup', 'Van', 'Tangki']

/** Roles that read fleet data, and the subset that maintains it (FleetPolicy). */
export const FLEET_READERS = ['fleet_coordinator', 'admin', 'planner', 'manager', 'auditor', 'supervisor', 'super_admin', 'dist_admin']
/** A Super Admin's plans and plan changes need nobody's approval; the server decides (User::needsPlanApproval). */
export const isSuperAdmin = (user) => Boolean(user?.roles?.includes('super_admin'))

export const FLEET_MAINTAINERS = ['fleet:manage'] // permission codes (APR-0018)
/** `fleet:pii-view`: only these see masked KTP/SIM and may reveal them (PC-03). */
export const PII_VIEWERS = ['fleet:pii-view']
/** `plan:loading-check` and `fleet:clear-downtime` (Supervisor only). */
export const SUPERVISOR_ONLY = ['fleet:clear-downtime']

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
  if (error?.status === 404) return tr('Tidak ditemukan — mungkin sudah dihapus atau tautannya salah.', 'Not found — it may have been removed or the link is wrong.')
  if (error?.status === 403) return tr('Anda tidak memiliki akses ke data ini.', 'You do not have access to this record.')
  return error?.message || tr('Data ini tidak dapat dimuat.', 'Could not load this record.')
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
  return Number(value).toLocaleString(locale(), { maximumFractionDigits: digits })
}

/** Document status chip (`valid | expiring | expired | null`) in Indonesian. */
export function documentStatus(status) {
  if (status === 'valid') return { label: tr('Berlaku', 'Valid'), tone: 'emerald' }
  if (status === 'expiring') return { label: tr('Segera berakhir', 'Expiring soon'), tone: 'amber' }
  if (status === 'expired') return { label: tr('Kedaluwarsa', 'Expired'), tone: 'red' }
  return { label: tr('Belum diisi', 'Not filled in'), tone: 'slate' }
}

export const DOCUMENT_LABELS = { stnk: 'STNK', kir: 'KIR', get insurance() { return tr('Asuransi', 'Insurance') } }
export const PII_FIELDS = { id_number: 'KTP', license_no: 'SIM' }
export const BLOCK_LABELS = {
  get maintenance() { return tr('Perawatan', 'Maintenance') },
  get downtime() { return tr('Kerusakan', 'Downtime') },
  get leave() { return tr('Cuti', 'Leave') },
  get not_ready() { return tr('Dokumen kedaluwarsa', 'Documents expired') },
}

/** Inclusive list of `Y-m-d` strings between two dates (UTC arithmetic so DST never skips a day). */
export function dayRange(from, to) {
  const out = []
  const end = Date.parse(`${to}T00:00:00Z`)
  for (let t = Date.parse(`${from}T00:00:00Z`); t <= end && out.length < 31; t += 86400000) {
    out.push(new Date(t).toISOString().slice(0, 10))
  }
  return out
}

/** `Y-m-d` shifted by `days` (UTC arithmetic). */
export function addDays(date, days) {
  return new Date(Date.parse(`${date}T00:00:00Z`) + days * 86400000).toISOString().slice(0, 10)
}

/** Entries of a row that touch `day` (compared by the date part of the server timestamps), earliest departure first. */
export function entriesOnDay(row, day) {
  return (row.entries || []).filter((e) => e.from.slice(0, 10) <= day && day <= e.to.slice(0, 10))
    .sort((a, b) => (a.departAt || '').localeCompare(b.departAt || ''))
}

/** Worst clash severity per trip id (`error` beats `warning`), so a cell can be coloured and labelled. */
export function clashByTrip(clashes) {
  const out = {}
  for (const c of clashes || []) {
    for (const side of [c.a, c.b]) {
      const id = side?.tripId
      if (!id) continue
      if (out[id] !== 'error') out[id] = c.severity === 'error' ? 'error' : out[id] || 'warning'
    }
  }
  return out
}

/** Mask shown while a KTP/SIM number is hidden; the server never sends the full value in lists. */
export const MASK_PLACEHOLDER = '•••• ••••'

/** Worst clash severity per resource (`resourceType:resourceId`), used when trip ids are hidden (SEC-04). */
export function clashByResource(clashes) {
  const out = {}
  for (const c of clashes || []) {
    const key = `${c.resourceType}:${c.resourceId}`
    if (out[key] !== 'error') out[key] = c.severity === 'error' ? 'error' : out[key] || 'warning'
  }
  return out
}
