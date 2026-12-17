/** Pure helpers for the Reports & analytics screen (GET /reports/kpis). */

export const PERIODS = [
  { value: '7', label: '7 hari' },
  { value: '30', label: '30 hari' },
  { value: '90', label: '90 hari' },
]

export const SERIES = [
  { value: 'requests', label: 'Request masuk' },
  { value: 'trips', label: 'Trip' },
  { value: 'jobsDone', label: 'Job selesai' },
]

const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`

/** `from`/`to` (local dates, inclusive) for the last N days ending today. */
export function periodRange(days, today = new Date()) {
  const n = Math.max(1, Number(days) || 30)
  const from = new Date(today.getFullYear(), today.getMonth(), today.getDate() - (n - 1))
  return { from: iso(from), to: iso(today) }
}

export const pct = (rate) => (rate === null || rate === undefined ? '–' : `${Number(rate).toLocaleString('id-ID', { maximumFractionDigits: 1 })}%`)

/** Headline KPI tiles, in the order of SCR-08 (OTD, OTP, utilisation, success rate). */
export function kpiTiles(data) {
  if (!data) return []
  return [
    { key: 'otd', label: 'On-Time Delivery', value: pct(data.onTimeDelivery?.rate), hint: `${data.onTimeDelivery?.onTime ?? 0} dari ${data.onTimeDelivery?.measured ?? 0} stop pengiriman` },
    { key: 'otp', label: 'On-Time Pickup', value: pct(data.onTimePickup?.rate), hint: `${data.onTimePickup?.onTime ?? 0} dari ${data.onTimePickup?.measured ?? 0} stop pickup` },
    { key: 'util', label: 'Utilisasi armada', value: pct(data.utilisation?.rate), hint: `${data.utilisation?.vehicleDaysUsed ?? 0} hari-kendaraan · ${data.utilisation?.activeVehicles ?? 0} kendaraan aktif` },
    { key: 'success', label: 'Keberhasilan job', value: pct(data.jobs?.successRate), hint: `${data.jobs?.done ?? 0} selesai · ${data.jobs?.problem ?? 0} bermasalah` },
  ]
}

/** Bars for one daily series with each bar's share of the tallest day (0..1). */
export function dailyBars(daily, key) {
  const rows = (daily || []).map((d) => ({ date: d.date, value: Number(d[key]) || 0 }))
  const max = Math.max(0, ...rows.map((r) => r.value))
  return { max, total: rows.reduce((s, r) => s + r.value, 0), rows: rows.map((r) => ({ ...r, share: max ? r.value / max : 0 })) }
}

/** `{code: n}` as rows sorted by count, largest first, with share of the largest. */
export function breakdown(map, labels = {}) {
  const rows = Object.entries(map || {}).map(([key, value]) => ({ key, label: labels[key] || key, value: Number(value) || 0 }))
    .filter((r) => r.value > 0).sort((a, b) => b.value - a.value || a.label.localeCompare(b.label))
  const max = rows[0]?.value || 0
  return rows.map((r) => ({ ...r, share: max ? r.value / max : 0 }))
}
