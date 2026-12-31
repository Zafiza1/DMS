/** Pure logic of the request form SCR-01 and detail SCR-02a (T-078; CR-0001 intake, CR-0002 cargo dimensions). */

import { tr } from '../i18n'

/** Option tuple whose text cells ([id, en] pairs) are read in the current language when accessed. */
const option = (value, ...cells) => {
  const row = [value]
  cells.forEach((c, i) => Object.defineProperty(row, i + 1, { enumerable: true, get: () => (Array.isArray(c) ? tr(...c) : c) }))
  return row
}

export const CHANNELS = [
  option('memo', 'Memo'),
  option('email', 'Email'),
  option('whatsapp', 'WhatsApp'),
  option('phone', ['Telepon', 'Phone']),
  option('other', ['Lainnya', 'Other']),
]
export const channelLabel = (c) => CHANNELS.find(([v]) => v === c)?.[1] || c || '—'

/** Request types open for new entry; the others are listed as "soon" (owner decision 2026-12-23). */
const AVAILABLE_TYPES = ['DLV', 'PUP']
export const typeAvailable = (code) => AVAILABLE_TYPES.includes(code)

/** Old requests hold a description and special requirements; both now read as one note. */
export const noteOf = (r) => [...new Set([r.description, r.specialRequirements].map((t) => t?.trim()).filter(Boolean))].join('\n')

export const PRIORITY_OPTIONS = [
  option('low', ['Rendah', 'Low'], ['Boleh menunggu; dijadwalkan bila ada ruang.', 'Can wait; scheduled when there is room.']),
  option('normal', 'Normal', ['Dijadwalkan dalam urutan biasa.', 'Scheduled in the usual order.']),
  option('high', ['Tinggi', 'High'], ['Dijadwalkan sebelum permintaan normal.', 'Scheduled before normal requests.']),
  option('urgent', ['Mendesak', 'Urgent'], ['Dibutuhkan secepatnya. Alasan wajib diisi.', 'Needed as soon as possible. A reason is required.']),
]

export const URGENT_REASON_MIN = 10
export const URGENT_REASON_MAX = 500

/** Cargo dimensions of CR-0002: API key (body), form key, label, unit. */
export const CARGO_FIELDS = [
  { key: 'cargo_weight_kg', get label() { return tr('Berat total', 'Total weight') }, unit: 'kg', get short() { return tr('berat', 'weight') } },
  { key: 'cargo_volume_m3', get label() { return tr('Volume total', 'Total volume') }, unit: 'm³', get short() { return tr('volume', 'volume') } },
  { key: 'cargo_area_m2', get label() { return tr('Luas permukaan total', 'Total surface area') }, unit: 'm²', get short() { return tr('luas permukaan', 'surface area') } },
]
export const CARGO_RESOURCE_KEYS = { cargo_weight_kg: 'cargoWeightKg', cargo_volume_m3: 'cargoVolumeM3', cargo_area_m2: 'cargoAreaM2' }

/** Roles that may enter and edit requests (`request:enter`) and that may validate them. */
export const ENTRY_ROLES = ['request:enter'] // permission codes (APR-0018)
export const VALIDATE_ROLES = ['request:validate']
/** Statuses in which Admin Distribusi may still edit (API-SPEC 5.1). */
export const EDITABLE_STATUSES = ['draft', 'revision', 'rejected']
/** Sent back by the Supervisor: correct it and submit again. */
export const SENT_BACK_STATUSES = ['revision', 'rejected']

export const emptyItem = () => ({ description: '', item_code: '', qty: '', uom: '', weight_kg: '', cargo_class: 'general' })
/**
 * A request names only the customer's end of the route: where to deliver, or where to fetch from for a pickup. The other
 * end is the company's own warehouse; it comes from the ERP order or is chosen on the distribution plan.
 */
const isPickupType = (typeCode) => ['PUP', 'RET'].includes(typeCode)
export const customerRole = (typeCode) => (isPickupType(typeCode) ? 'pickup' : 'delivery')
const warehouseRole = (typeCode) => (isPickupType(typeCode) ? 'delivery' : 'pickup')
export const customerStops = (stops, typeCode) => (stops || []).filter((s) => s.role !== warehouseRole(typeCode))
/** Position of the first shown stop in the list the server gets (its errors are numbered by that list). */
export const firstStopIndex = (form, typeCode) => (isPickupType(typeCode) ? 0 : form.warehouseStops.filter((s) => s.location).length)
export const customerStopLabel = (typeCode) => (isPickupType(typeCode) ? tr('Titik jemput', 'Pickup point') : tr('Titik antar', 'Delivery point'))

export const emptyStop = () => ({ location: null, contact_name: '', contact_phone: '', time_window_start: '', time_window_end: '' })

export const EMPTY_FORM = {
  request_type_id: '', department_id: '', requester_name: '', requester_contact: '',
  priority: 'normal', urgent_reason: '', needed_by: '',
  business_ref_no: '', description: '',
  cargo_weight_kg: '', cargo_volume_m3: '', cargo_area_m2: '',
}

export const newForm = (departmentId = '') => ({
  ...EMPTY_FORM,
  department_id: departmentId,
  items: [emptyItem()],
  stops: [emptyStop()],
  warehouseStops: [],
  stopsTouched: false,
})

const num = (v) => (v == null || v === '' ? '' : String(Number(v)))

/** datetime-local needs local time; the API returns UTC ISO 8601. */
const toLocalInput = (iso) => {
  const d = new Date(iso)
  return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 16)
}

/** API resource (camelCase) to form state. Stops without `locationId` keep their name and must be re-picked to change. */
const toFormStop = (l) => ({
  location: l.locationId
    ? { id: l.locationId, name: l.locationName, address: l.address, city: null, timeWindowStart: l.timeWindowStart, timeWindowEnd: l.timeWindowEnd }
    : null,
  keptName: l.locationId ? '' : (l.locationName || ''),
  contact_name: l.contactName || '', contact_phone: l.contactPhone || '',
  time_window_start: l.timeWindowStart || '', time_window_end: l.timeWindowEnd || '',
})

export function toForm(r) {
  const stops = customerStops(r.locations, r.type?.code)
  return {
    request_type_id: r.type?.id || '',
    department_id: r.departmentId || '',
    requester_name: r.requesterName || '',
    requester_contact: r.requesterContact || '',
    priority: r.requestedPriority || r.priority || 'normal',
    urgent_reason: r.urgentReason || '',
    needed_by: r.neededBy ? toLocalInput(r.neededBy) : '',
    business_ref_no: r.businessRef?.no || '',
    description: noteOf(r),
    cargo_weight_kg: num(r.cargoWeightKg),
    cargo_volume_m3: num(r.cargoVolumeM3),
    cargo_area_m2: num(r.cargoAreaM2),
    items: (r.items?.length ? r.items : [{}]).map((i) => ({
      description: i.description || '', qty: num(i.qty), uom: i.uom || '',
      item_code: i.itemCode || '', weight_kg: num(i.weightKg), cargo_class: i.cargoClass || 'general',
    })),
    stops: stops.length ? stops.map(toFormStop) : [emptyStop()],
    warehouseStops: (r.locations || []).filter((l) => !stops.includes(l)).map(toFormStop), // not shown, sent back as they are
    stopsTouched: false,
  }
}

const numOrNull = (v) => (v === '' || v == null ? null : Number(v))
const textOrNull = (v) => (v === '' || v == null ? null : v)

/**
 * Form state to request body (snake_case). Retired keys (`is_emergency`, `emergency_reason`, line volume) are never sent.
 * `stops` are omitted on an edit that did not touch them, because the server replaces the whole list and a stop
 * loaded without its location id cannot be sent back.
 */
export function toPayload(form, { isEdit = false, updatedAt, typeCode } = {}) {
  const body = {
    request_type_id: form.request_type_id,
    department_id: form.department_id,
    requester_name: form.requester_name.trim(),
    requester_contact: textOrNull(form.requester_contact.trim()),
    priority: form.priority,
    urgent_reason: form.priority === 'urgent' ? form.urgent_reason.trim() : null,
    needed_by: form.needed_by ? new Date(form.needed_by).toISOString() : null,
    business_ref_no: textOrNull(form.business_ref_no.trim()),
    description: textOrNull(form.description.trim()),
    special_requirements: null, // merged into the note by toForm
    cargo_weight_kg: numOrNull(form.cargo_weight_kg),
    cargo_volume_m3: numOrNull(form.cargo_volume_m3),
    cargo_area_m2: numOrNull(form.cargo_area_m2),
    items: form.items.filter((i) => i.description.trim()).map((i) => ({
      // No direction: the server takes it from the request type.
      description: i.description.trim(), qty: numOrNull(i.qty), uom: textOrNull(i.uom.trim()),
      item_code: i.item_code?.trim() || null, weight_kg: numOrNull(i.weight_kg), cargo_class: i.cargo_class,
    })),
  }
  if (!isEdit || form.stopsTouched) {
    const send = (role) => (s) => ({
      location_id: s.location.id,
      role,
      contact_name: textOrNull(s.contact_name.trim()),
      contact_phone: textOrNull(s.contact_phone.trim()),
      time_window_start: textOrNull(s.time_window_start),
      time_window_end: textOrNull(s.time_window_end),
    })
    const picked = (stops) => stops.filter((s) => s.location)
    const own = picked(form.warehouseStops).map(send(warehouseRole(typeCode)))
    const customer = picked(form.stops).map(send(customerRole(typeCode)))
    body.locations = isPickupType(typeCode) ? [...customer, ...own] : [...own, ...customer] // in driving order
  }
  if (isEdit) body.expected_updated_at = updatedAt
  return body
}

/** Cargo dimensions that are empty or not > 0: the validation gate of FR-001b. */
export const missingCargo = (values) => CARGO_FIELDS.filter((f) => !(Number(values[f.key]) > 0))

/**
 * Client-side checks that mirror the server so the Admin sees problems before sending. Field keys match the
 * API's. `submit` adds what a draft may leave out; without `needsApproval` nobody corrects the cargo size later, so it
 * must be complete at submit. The server stays the authority.
 */
export function checkForm(form, { submit, needsApproval = true }) {
  const e = {}
  if (!form.request_type_id) e.request_type_id = tr('Jenis permintaan wajib dipilih.', 'Choose a request type.')
  if (!form.department_id) e.department_id = tr('Departemen pemohon wajib ada.', 'The requester department is required.')
  if (!form.requester_name.trim()) e.requester_name = tr('Nama pemohon wajib diisi.', 'Enter the requester name.')
  if (form.priority === 'urgent') {
    const len = form.urgent_reason.trim().length
    if (len < URGENT_REASON_MIN || len > URGENT_REASON_MAX) e.urgent_reason = tr(`Alasan mendesak wajib diisi, ${URGENT_REASON_MIN}-${URGENT_REASON_MAX} karakter.`, `An urgent reason is required, ${URGENT_REASON_MIN}-${URGENT_REASON_MAX} characters.`)
  }
  // A row with a quantity, unit or weight but no item name would be dropped by toPayload: say so instead (QA T-078 F2).
  const orphan = form.items.findIndex((i) => !i.description.trim() && [i.qty, i.uom, i.weight_kg].some((v) => String(v ?? '').trim() !== ''))
  if (orphan >= 0) e.items = tr(`Barang ${orphan + 1}: nama barang wajib diisi bila jumlah, satuan atau berat diisi.`, `Item ${orphan + 1}: an item name is required when quantity, unit or weight is filled in.`)
  for (const f of CARGO_FIELDS) {
    const v = form[f.key]
    if (v !== '' && !(Number(v) >= 0)) e[f.key] = tr(`${f.label} harus berupa angka, 0 atau lebih.`, `${f.label} must be a number, 0 or more.`)
  }
  if (submit) {
    if (!e.items && !form.items.some((i) => i.description.trim())) e.items = tr('Tambahkan minimal satu barang muatan.', 'Add at least one cargo item.')
    if (!form.stops.some((s) => s.location)) e.stops = tr('Pilih minimal satu titik antar.', 'Choose at least one delivery point.')
    if (!needsApproval) for (const f of missingCargo(form)) e[f.key] ||= tr(`${f.label} wajib diisi, lebih dari 0.`, `${f.label} is required and must be above 0.`)
  }
  return e
}

/**
 * Field errors from a failed response as `{key: message}`. Handles Laravel's `errors` map and the envelope's
 * `details[]` of `{field}` objects (CARGO_DIMENSIONS_REQUIRED, REQUEST_INCOMPLETE).
 */
export function apiFieldErrors(err) {
  const out = {}
  for (const [k, v] of Object.entries(err?.errors || {})) out[k] = [].concat(v).join(' ')
  const details = err?.body?.error?.details
  if (Array.isArray(details)) {
    for (const d of details) {
      const field = typeof d === 'string' ? d : d?.field
      if (field && !out[field]) out[field] = d?.message || tr('Wajib diisi.', 'Required.')
    }
  }
  return out
}

const ROW_FIELDS = {
  description: ['nama', 'name'], qty: ['jumlah', 'quantity'], uom: ['satuan', 'unit'], weight_kg: ['berat', 'weight'], item_code: ['kode', 'code'],
  cargo_class: ['kelas muatan', 'cargo class'], location_id: ['lokasi', 'location'], role: ['peran', 'role'], contact_name: ['nama kontak', 'contact name'],
  contact_phone: ['telepon kontak', 'contact phone'], time_window_start: ['jam mulai', 'start time'], time_window_end: ['jam selesai', 'end time'],
}
const rowField = (name) => (ROW_FIELDS[name] ? tr(...ROW_FIELDS[name]) : name.replace(/_/g, ' '))

/** Readable name of an API field key for the error summary. */
export function fieldLabel(key) {
  const cargo = CARGO_FIELDS.find((f) => f.key === key)
  if (cargo) return cargo.label
  const known = {
    request_type_id: ['Jenis permintaan', 'Request type'], department_id: ['Departemen', 'Department'], requester_name: ['Nama pemohon', 'Requester name'], requester_contact: ['Kontak pemohon', 'Requester contact'],
    channel: ['Saluran', 'Channel'], channel_ref: ['Referensi saluran', 'Channel reference'], priority: ['Prioritas', 'Priority'], urgent_reason: ['Alasan mendesak', 'Urgent reason'], needed_by: ['Dibutuhkan pada', 'Needed by'],
    business_ref_type: ['Jenis referensi', 'Reference type'], business_ref_no: ['Nomor referensi', 'Reference number'], description: ['Catatan', 'Notes'], special_requirements: ['Catatan', 'Notes'],
    items: ['Barang muatan', 'Cargo items'], stops: ['Rute', 'Route'], locations: ['Rute', 'Route'],
  }
  if (known[key]) return tr(...known[key])
  const m = /^(items|locations)\.(\d+)(?:\.(\w+))?$/.exec(key)
  if (m) return `${m[1] === 'items' ? tr('Barang', 'Item') : tr('Titik', 'Point')} ${Number(m[2]) + 1}${m[3] ? ` · ${rowField(m[3])}` : ''}`
  return key.replace(/_/g, ' ')
}

/** Origin of a request for the badge: ERP pulls and manual entries look different (FR-009). */
export const originInfo = (source) => (source === 'erp'
  ? { label: 'ERP', tone: 'indigo', hint: tr('Ditarik dari ERP', 'Pulled from the ERP') }
  : { label: 'Manual', tone: 'slate', hint: tr('Diinput Admin Distribusi', 'Entered by Distribution Admin') })

/** "Kurang: berat, volume" for a request that cannot be validated yet. */
export function cargoGap(r) {
  const gaps = CARGO_FIELDS.filter((f) => !(Number(r?.[CARGO_RESOURCE_KEYS[f.key]]) > 0)).map((f) => f.short)
  return gaps
}
