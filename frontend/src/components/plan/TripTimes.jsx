import { Link } from 'react-router-dom'
import { formatQty } from '../../format'
import { tr } from '../../i18n'
import Icon from '../Icon'
import { LOADING_MINUTES, STOP_MINUTES } from './scheduleModel'

const duration = (hours) => {
  const min = Math.round(hours * 60)
  return min < 60 ? `${min} ${tr('mnt', 'min')}` : `${Math.floor(min / 60)} ${tr('jam', 'h')} ${min % 60} ${tr('mnt', 'min')}`
}

/** The four moments of a trip in the order they happen. They follow the route until the planner sets one by hand. */
export default function TripTimes({ trip, estimate, readOnly, onEdit, onAutomatic }) {
  const measurable = Boolean(estimate) && estimate.km !== null
  const fixed = trip.fixed || []
  const cells = [
    ['loadingAt', 'warehouse', tr('Mulai pemuatan', 'Loading starts'), { max: trip.depart || undefined }],
    ['depart', 'truck', tr('Berangkat', 'Depart')],
    ['arrive', 'mapPin', tr('Tiba, titik terakhir', 'Arrival, last stop')],
    ['ret', 'flag', tr('Kembali ke gudang', 'Return to warehouse')],
  ]
  return (
    <div className="space-y-2">
      <div className="grid gap-2 sm:grid-cols-2 xl:grid-cols-4">
        {cells.map(([key, icon, label, extra]) => {
          const auto = measurable && !fixed.includes(key)
          return (
            <label key={key} className={`block min-w-0 rounded-lg border border-t-2 p-2 ${auto ? 'border-line border-t-emerald-500 bg-white' : 'border-line border-t-slate-400 bg-white'}`}>
              <span className="mb-1 flex items-center gap-1 text-xs font-medium text-slate-600">
                <span className="truncate">{label}</span>
                <Icon name={icon} className="order-first size-3.5 shrink-0 text-slate-400" />
                {auto && <span className="ml-auto text-[11px] font-semibold text-emerald-700">{tr('Otomatis', 'Auto')}</span>}
              </span>
              <input type="datetime-local" value={trip[key] || ''} onChange={(e) => onEdit(key, e.target.value)} className="input" {...extra} />
            </label>
          )
        })}
      </div>
      <div className="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-lg bg-canvas px-3 py-1.5 text-xs text-slate-600">
        {measurable ? (
          <>
            <span className="inline-flex items-center gap-1.5"><Icon name="route" className="size-4 text-slate-400" /><strong className="text-slate-900">{formatQty(Math.round(estimate.km * 10) / 10)} km</strong></span>
            <span className="inline-flex items-center gap-1.5"><Icon name="clock" className="size-4 text-slate-400" /><strong className="text-slate-900">{duration(estimate.hours)}</strong> {tr('perjalanan', 'driving')}</span>
            <span>{estimate.measured ? tr('Data jalan: openrouteservice', 'Road data: openrouteservice') : tr('Perkiraan DMS', 'DMS estimate')} · {tr(`pemuatan ${LOADING_MINUTES} mnt, bongkar ${STOP_MINUTES} mnt per titik`, `loading ${LOADING_MINUTES} min, unloading ${STOP_MINUTES} min per stop`)}</span>
            {!readOnly && fixed.length > 0 && <button type="button" onClick={onAutomatic} className="btn btn-secondary btn-sm ml-auto"><Icon name="refresh" className="size-3.5" />{tr('Hitung ulang otomatis', 'Work out automatically')}</button>}
          </>
        ) : <Unmeasured estimate={estimate} />}
      </div>
    </div>
  )
}

/** Why the times cannot fill themselves, with the place to fix it. */
function Unmeasured({ estimate }) {
  if (!estimate) return <span>{tr('Jam terisi otomatis setelah ada muatan di perjalanan ini.', 'Times fill in by themselves once this trip has a load.')}</span>
  const what = !estimate.depot
    ? tr('Gudang ini belum punya koordinat', 'This warehouse has no coordinates')
    : estimate.missing.length ? tr(`Belum ada koordinat: ${estimate.missing.join(', ')}`, `No coordinates: ${estimate.missing.join(', ')}`) : tr('Perjalanan belum punya titik rute', 'The trip has no route stops')
  return (
    <span className="flex items-start gap-1.5 text-amber-800">
      <Icon name="alert" className="mt-0.5 size-4 shrink-0" />
      <span>{what}. {tr('Jam belum bisa dihitung otomatis; isi sendiri atau', 'Times cannot be worked out yet; enter them yourself or')} <Link to="/locations" target="_blank" className="font-semibold underline">{tr('lengkapi di data induk Lokasi', 'complete the Locations master')}</Link>.</span>
    </span>
  )
}
