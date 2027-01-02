/** Pure helpers for closing a request after its delivery. */
import { tr } from '../i18n'

export const JOB_RESULT = {
  delivered: { label: ['Terkirim', 'Delivered'], tone: 'emerald' },
  picked_up: { label: ['Sudah diambil', 'Picked up'], tone: 'emerald' },
  partial: { label: ['Terkirim sebagian', 'Partly delivered'], tone: 'amber' },
  failed: { label: ['Gagal dikirim', 'Delivery failed'], tone: 'red' },
}

/** Tomorrow as YYYY-MM-DD, in the local time of the office. */
export function tomorrow(now = new Date()) {
  const d = new Date(now.getFullYear(), now.getMonth(), now.getDate() + 1)
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

/** True when goods are missing: a filled-in quantity below the requested one, or goods without a quantity on trips that all failed. */
export function leftOf(delivery, qty) {
  const failed = delivery.trips.length > 0 && delivery.trips.every((t) => t.result === 'failed')
  return delivery.items.some((i) => (i.qty === null ? failed : qty[i.id] !== '' && Number(qty[i.id]) < i.qty))
}

/** Messages by field; a line is keyed by its item id. */
export function closeErrors(lines, { qty, remaining, neededBy, note, short }) {
  const errors = {}
  for (const i of lines) {
    const n = Number(qty[i.id])
    if (qty[i.id] === '' || !Number.isFinite(n) || n < 0) errors[i.id] = tr('Isi jumlah yang sampai.', 'Enter the quantity that arrived.')
    else if (n > i.qty) errors[i.id] = tr('Melebihi jumlah yang diminta.', 'Above the requested quantity.')
  }
  if (short && remaining === 'replan' && !neededBy) errors.neededBy = tr('Tanggal wajib diisi.', 'A date is required.')
  if (short && note.trim().length < 5) errors.note = tr('Alasan wajib diisi, minimal 5 karakter.', 'A reason is required, at least 5 characters.')
  return errors
}

export function closeBody(lines, { qty, remaining, neededBy, note, short }) {
  return {
    items: lines.map((i) => ({ request_item_id: i.id, delivered_qty: Number(qty[i.id]) })),
    note: note.trim() || null,
    ...(short ? { remaining } : {}),
    ...(short && remaining === 'replan' ? { needed_by: neededBy } : {}),
  }
}
