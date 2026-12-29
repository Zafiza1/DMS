import { tr } from '../i18n'
/** URL keys of the plan list (UI-UX 3.4) and the API filter names they map to (API-SPEC GET /plans filters). */
export const PLAN_FILTER_KEYS = { status: 'status', from: 'dateFrom', to: 'dateTo', vehicle: 'vehicleId', driver: 'driverId', request: 'q' }

/** API query object from URL params; blank values dropped, `request` needs 2+ characters. */
export function planQuery(params, limit = 25) {
  const q = { limit }
  for (const [urlKey, apiKey] of Object.entries(PLAN_FILTER_KEYS)) {
    const v = (params.get(urlKey) || '').trim()
    if (v) q[apiKey] = v
  }
  if (q.q && q.q.length < 2) delete q.q
  if (params.get('cursor')) q.cursor = params.get('cursor')
  return q
}

/** Chips for the active filters: `[{key, label}]`. `names` resolves vehicle and driver ids to text. */
export function planChips(params, { statusLabel = (s) => s, names = {} } = {}) {
  const chips = []
  if (params.get('status')) chips.push({ key: 'status', label: `Status: ${params.get('status').split(',').map(statusLabel).join(', ')}` })
  if (params.get('from')) chips.push({ key: 'from', label: tr(`Dari: ${params.get('from')}`, `From: ${params.get('from')}`) })
  if (params.get('to')) chips.push({ key: 'to', label: tr(`Sampai: ${params.get('to')}`, `To: ${params.get('to')}`) })
  if (params.get('vehicle')) chips.push({ key: 'vehicle', label: tr(`Kendaraan: ${names[params.get('vehicle')] || params.get('vehicle')}`, `Vehicle: ${names[params.get('vehicle')] || params.get('vehicle')}`) })
  if (params.get('driver')) chips.push({ key: 'driver', label: tr(`Sopir: ${names[params.get('driver')] || params.get('driver')}`, `Driver: ${names[params.get('driver')] || params.get('driver')}`) })
  if (params.get('request')) chips.push({ key: 'request', label: tr(`Kode permintaan: ${params.get('request')}`, `Request code: ${params.get('request')}`) })
  return chips
}
