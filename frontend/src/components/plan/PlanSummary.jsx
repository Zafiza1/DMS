import { formatQty } from '../../format'
import { tr } from '../../i18n'
import Icon from '../Icon'

const TONES = { blue: 'bg-blue-50 text-blue-600', emerald: 'bg-emerald-50 text-emerald-600', amber: 'bg-amber-50 text-amber-600', violet: 'bg-violet-50 text-violet-600' }

/** The plan at a glance: goods still waiting, vehicles used, distance and cost. "—" means it cannot be worked out yet. */
export default function PlanSummary({ waiting, items }) {
  const known = items.length > 0 && items.every((i) => i.estimate.km !== null)
  const km = known ? items.reduce((sum, i) => sum + i.estimate.km, 0) : null
  const saved = known ? items.reduce((sum, i) => sum + Math.max(0, i.estimate.savedKm), 0) : 0
  const priced = items.length > 0 && items.every((i) => i.estimate.complete)
  const cost = priced ? items.reduce((sum, i) => sum + i.estimate.allowance + (i.estimate.fuelCost || 0), 0) : null
  const tiles = [
    { icon: 'package', tone: waiting ? 'amber' : 'emerald', label: tr('Menunggu dimuat', 'Waiting to load'), value: `${waiting} request`, hint: waiting ? tr('Seret ke armada', 'Drag onto a vehicle') : tr('Tidak ada yang tertinggal', 'Nothing left behind') },
    { icon: 'truck', tone: 'blue', label: tr('Trip terisi', 'Loaded trips'), value: `${items.length} trip`, hint: tr('Dalam rencana ini', 'In this plan') },
    { icon: 'route', tone: 'emerald', label: tr('Total jarak', 'Total distance'), value: km === null ? '—' : `${formatQty(Math.round(km * 10) / 10)} km`, hint: saved > 0.05 ? tr(`Bisa hemat ${formatQty(Math.round(saved * 10) / 10)} km`, `Can save ${formatQty(Math.round(saved * 10) / 10)} km`) : tr('Perkiraan', 'Estimate') },
    { icon: 'gauge', tone: 'violet', label: tr('Perkiraan biaya', 'Estimated cost'), value: cost === null ? '—' : `Rp ${formatQty(Math.round(cost))}`, hint: items.length && !priced ? tr('Data belum lengkap', 'Data incomplete') : tr('Sopir, kernet, dan BBM', 'Driver, helpers and fuel') },
  ]
  return (
    <dl aria-label={tr('Ringkasan rencana', 'Plan summary')} className="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
      {tiles.map((t) => (
        <div key={t.label} className="card flex items-center gap-3 p-4">
          <span className={`hidden size-10 shrink-0 items-center justify-center rounded-xl sm:flex ${TONES[t.tone]}`} aria-hidden="true"><Icon name={t.icon} className="size-5" /></span>
          <div className="min-w-0">
            <dt className="text-xs text-slate-500">{t.label}</dt>
            <dd className="truncate text-lg font-semibold text-slate-900 tabular-nums">{t.value}</dd>
            <dd className="truncate text-xs text-slate-500">{t.hint}</dd>
          </div>
        </div>
      ))}
    </dl>
  )
}
