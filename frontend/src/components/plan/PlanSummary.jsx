import { formatQty } from '../../format'
import { tr } from '../../i18n'
import Icon from '../Icon'

const TONES = { blue: 'text-blue-600', emerald: 'text-emerald-600', amber: 'text-amber-600', violet: 'text-violet-600' }

/** The plan at a glance: goods still waiting, vehicles used, distance and cost. "—" means it cannot be worked out yet. */
export default function PlanSummary({ waiting, items }) {
  const known = items.length > 0 && items.every((i) => i.estimate.km !== null)
  const km = known ? items.reduce((sum, i) => sum + i.estimate.km, 0) : null
  const saved = known ? items.reduce((sum, i) => sum + Math.max(0, i.estimate.savedKm), 0) : 0
  const priced = items.length > 0 && items.every((i) => i.estimate.complete)
  const cost = priced ? items.reduce((sum, i) => sum + i.estimate.allowance + (i.estimate.fuelCost || 0), 0) : null
  const tiles = [
    { icon: 'package', tone: waiting ? 'amber' : 'emerald', label: tr('Menunggu dimuat', 'Waiting to load'), value: tr(`${waiting} permintaan`, `${waiting} request(s)`), hint: waiting ? tr('Seret ke armada', 'Drag onto a vehicle') : tr('Tidak ada sisa', 'Nothing left') },
    { icon: 'truck', tone: 'blue', label: tr('Perjalanan terisi', 'Loaded trips'), value: tr(`${items.length} perjalanan`, `${items.length} trip(s)`), hint: tr('Dalam rencana ini', 'In this plan') },
    { icon: 'route', tone: 'emerald', label: tr('Total jarak', 'Total distance'), value: km === null ? '—' : `${formatQty(Math.round(km * 10) / 10)} km`, hint: saved > 0.05 ? tr(`Bisa hemat ${formatQty(Math.round(saved * 10) / 10)} km`, `Can save ${formatQty(Math.round(saved * 10) / 10)} km`) : tr('Perkiraan', 'Estimate') },
    { icon: 'wallet', tone: 'violet', label: tr('Perkiraan biaya', 'Estimated cost'), value: cost === null ? '—' : `Rp ${formatQty(Math.round(cost))}`, hint: items.length && !priced ? tr('Data belum lengkap', 'Data incomplete') : tr('Sopir, kernet, dan BBM', 'Driver, helpers and fuel') },
  ]
  return (
    <dl aria-label={tr('Ringkasan rencana', 'Plan summary')} className="card mb-3 grid grid-cols-2 gap-px overflow-hidden bg-line lg:grid-cols-4">
      {tiles.map((t) => (
        <div key={t.label} className="flex items-center gap-2.5 bg-white px-4 py-2">
          <Icon name={t.icon} className={`hidden size-5 shrink-0 sm:block ${TONES[t.tone]}`} />
          <div className="min-w-0 flex-1">
            <dt className="truncate text-xs text-slate-500">{t.label}</dt>
            <dd className="truncate text-[15px] font-semibold text-slate-900 tabular-nums">{t.value}</dd>
          </div>
          <dd className="hidden max-w-32 text-right text-[11px] leading-tight text-slate-500 xl:block">{t.hint}</dd>
        </div>
      ))}
    </dl>
  )
}
