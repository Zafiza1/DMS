import { tr } from '../../i18n'
import { formatQty } from '../../format'
/** Pure helpers for the order pool and per-cylinder cards (T-080; FR-016a/b/c, UI-UX 3.3). */

/** Above this many units an item shows no cards, only the "Pindahkan N" form. */
export const CARD_LIMIT = 50

export const POOL_FILTER_KEYS = ['q', 'type', 'department', 'priority', 'neededFrom', 'neededTo', 'region', 'locationId', 'cargoClass', 'source']

export const PRIORITY_LABELS = {
  get urgent() { return tr('Mendesak', 'Urgent') },
  get high() { return tr('Tinggi', 'High') },
  normal: 'Normal',
  get low() { return tr('Rendah', 'Low') },
}
export const SOURCE_LABELS = { erp: 'ERP', manual: 'Manual' }

export const num = (v) => (v === null || v === undefined || v === '' ? null : Number(v))

/** Quantity not yet allocated; falls back to the requested quantity when the pool did not send it. */
export function remainingOf(item) {
  const r = num(item.remainingQty ?? item.qty)
  return r === null || Number.isNaN(r) ? 0 : r
}

/** Items counted in units (UoM "tabung" or a gas cargo class) use the cylinder flow (OQ-5). The API flag wins. */
export function isCylinderItem(item) {
  if (typeof item.isCylinder === 'boolean') return item.isCylinder
  return String(item.uom || '').toLowerCase() === 'tabung' || ['pressurized_gas', 'liquid_gas'].includes(item.cargoClass)
}

/** One card per remaining unit, only up to CARD_LIMIT requested units. Labels continue after what is already placed. */
export function cardsFor(item) {
  const total = num(item.qty) ?? 0
  const left = Math.floor(remainingOf(item))
  if (!isCylinderItem(item) || total > CARD_LIMIT || left <= 0) return []
  const first = Math.max(1, Math.round(total) - left + 1)
  return Array.from({ length: left }, (_, i) => ({ index: i, label: `t${first + i}` }))
}

export const unitWord = (item) => (String(item.uom || '').toLowerCase() === 'tabung' || isCylinderItem(item) ? 'tabung' : item.uom || 'unit')

/** Validates the "Jumlah tabung" input against what is left. Returns `{ok, n}` or `{ok:false, error}`. */
export function parseMoveCount(text, remaining, word = 'tabung') {
  const s = String(text ?? '').trim()
  if (!/^\d+$/.test(s) || Number(s) < 1) return { ok: false, error: tr('Jumlah harus bilangan bulat lebih dari 0', 'Quantity must be a whole number above 0') }
  const n = Number(s)
  if (n > remaining) return { ok: false, error: tr(`Sisa hanya ${remaining} ${word}`, `Only ${remaining} ${word} left`) }
  return { ok: true, n }
}

export function buildMove(item, toTripKey, qty, fromTripKey) {
  const move = { request_item_id: item.id, to_trip_key: toTripKey, qty }
  if (fromTripKey) move.from_trip_key = fromTripKey
  return move
}

/** Sentence for a refused move: the API's own Indonesian text (error.details[0].message, then message). */
export function moveErrorText(err) {
  if (!err) return ''
  if (err.status === 409) return tr('Rencana diubah di tempat lain. Muat ulang versi terbaru lalu ulangi pemindahan.', 'The plan was changed elsewhere. Reload the latest version and repeat the move.')
  const detail = Array.isArray(err.body?.error?.details) ? err.body.error.details.find((d) => d?.message)?.message : null
  const field = err.errors ? Object.values(err.errors).flat()[0] : null
  return detail || field || err.message || tr('Pemindahan gagal.', 'The move failed.')
}

export const fmtNum = (n) => formatQty(n)

/** Applied filters (key, label) for chips; the count is what "Hapus filter (N)" shows. */
export function activeFilters(params, labels = {}) {
  return POOL_FILTER_KEYS.filter((k) => params.get(k)).map((k) => ({ key: k, value: params.get(k), label: labels[k] || k }))
}

const dimension = (id, en, unit) => Object.defineProperty([undefined, unit], 0, { enumerable: true, get: () => tr(id, en) })
export const CAPACITY_DIMENSIONS = { weight: dimension('Berat', 'Weight', 'kg'), volume: dimension('Volume', 'Volume', 'm³'), area: dimension('Luas dek', 'Deck area', 'm²') }

/** Capacity findings of a CAPACITY_EXCEEDED violation as the API returns them: "Berat 5.200 dari 4.000 kg". */
export function capacityLines(violation) {
  const rows = violation?.context?.details || violation?.details || []
  return (Array.isArray(rows) ? rows : []).filter((d) => d && d.dimension).map((d) => {
    const [label, unit] = CAPACITY_DIMENSIONS[d.dimension] || [d.dimension, d.unit || '']
    return `${label} ${fmtNum(d.load)} ${tr('dari', 'of')} ${fmtNum(d.capacity)} ${d.unit || unit}`
  })
}
