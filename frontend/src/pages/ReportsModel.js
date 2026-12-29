import { locale, tr } from '../i18n'

/** Pure helpers for the Reports & analytics screen (GET /reports/kpis). */

export const PERIODS = [
  { value: '7', label: ['7 hari', '7 days'] },
  { value: '30', label: ['30 hari', '30 days'] },
  { value: '90', label: ['90 hari', '90 days'] },
]

export const SERIES = [
  { value: 'requests', label: ['Permintaan masuk', 'New requests'] },
  { value: 'trips', label: ['Perjalanan', 'Trips'] },
  { value: 'jobsDone', label: ['Tugas selesai', 'Jobs done'] },
]

const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`

/** `from`/`to` (local dates, inclusive) for the last N days ending today. */
export function periodRange(days, today = new Date()) {
  const n = Math.max(1, Number(days) || 30)
  const from = new Date(today.getFullYear(), today.getMonth(), today.getDate() - (n - 1))
  return { from: iso(from), to: iso(today) }
}

export const pct = (rate) => (rate === null || rate === undefined ? '–' : `${Number(rate).toLocaleString(locale(), { maximumFractionDigits: 1 })}%`)

/** Headline KPI tiles, in the order of SCR-08 (OTD, OTP, utilisation, success rate). */
export function kpiTiles(data) {
  if (!data) return []
  return [
    { key: 'otd', label: tr('Pengiriman tepat waktu', 'On-time delivery'), value: pct(data.onTimeDelivery?.rate), hint: tr(`${data.onTimeDelivery?.onTime ?? 0} dari ${data.onTimeDelivery?.measured ?? 0} titik pengiriman`, `${data.onTimeDelivery?.onTime ?? 0} of ${data.onTimeDelivery?.measured ?? 0} delivery stops`) },
    { key: 'otp', label: tr('Pengambilan tepat waktu', 'On-time pickup'), value: pct(data.onTimePickup?.rate), hint: tr(`${data.onTimePickup?.onTime ?? 0} dari ${data.onTimePickup?.measured ?? 0} titik pengambilan`, `${data.onTimePickup?.onTime ?? 0} of ${data.onTimePickup?.measured ?? 0} pickup stops`) },
    { key: 'util', label: tr('Utilisasi armada', 'Fleet utilisation'), value: pct(data.utilisation?.rate), hint: tr(`${data.utilisation?.vehicleDaysUsed ?? 0} hari-kendaraan · ${data.utilisation?.activeVehicles ?? 0} kendaraan aktif`, `${data.utilisation?.vehicleDaysUsed ?? 0} vehicle-days · ${data.utilisation?.activeVehicles ?? 0} active vehicles`) },
    { key: 'success', label: tr('Keberhasilan tugas', 'Job success'), value: pct(data.jobs?.successRate), hint: tr(`${data.jobs?.done ?? 0} selesai · ${data.jobs?.problem ?? 0} bermasalah`, `${data.jobs?.done ?? 0} done · ${data.jobs?.problem ?? 0} with problems`) },
  ]
}

/** Bars for one daily series with each bar's share of the tallest day (0..1). */
export function dailyBars(daily, key) {
  const rows = (daily || []).map((d) => ({ date: d.date, value: Number(d[key]) || 0 }))
  const max = Math.max(0, ...rows.map((r) => r.value))
  return { max, total: rows.reduce((s, r) => s + r.value, 0), rows: rows.map((r) => ({ ...r, share: max ? r.value / max : 0 })) }
}

/**
 * `{code: n}` as rows sorted by count, largest first (or in a fixed `order` of codes, such as priorities
 * from most to least urgent), with share of the largest.
 */
export function breakdown(map, labels = {}, order = null) {
  const rank = (key) => (order?.includes(key) ? order.indexOf(key) : Number.MAX_SAFE_INTEGER)
  const rows = Object.entries(map || {}).map(([key, value]) => ({ key, label: labels[key] || key, value: Number(value) || 0 }))
    .filter((r) => r.value > 0)
    .sort((a, b) => (order ? rank(a.key) - rank(b.key) : 0) || b.value - a.value || a.label.localeCompare(b.label))
  const max = Math.max(0, ...rows.map((r) => r.value))
  return rows.map((r) => ({ ...r, share: max ? r.value / max : 0 }))
}
