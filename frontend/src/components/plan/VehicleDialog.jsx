import { Dialog } from '../feedback'
import { Badge } from '../ui'
import { formatQty } from '../../format'
import { tr } from '../../i18n'
import { vehicleType } from '../../labels'
import CostAnalytics from './CostAnalytics'
import RouteAnalytics from './RouteAnalytics'
import { tripLoad } from './planModel'

/** Everything about one vehicle of the plan: load, route and cost. The canvas itself only shows who carries what. */
export default function VehicleDialog({ vehicle, items, state, requestsById, ratesError, readOnly, onApplyRoute, onUnload, onClose }) {
  const limits = [[tr('Berat', 'Weight'), 'kg', vehicle.capacityWeightKg, 'kg'], [tr('Volume', 'Volume'), 'm3', vehicle.capacityVolumeM3, 'm³']].filter(([, , max]) => Number(max) > 0)
  return (
    <Dialog wide title={`${vehicle.plateNo} · ${vehicleType(vehicle.type)}`} onClose={onClose}>
      {items.length === 0 && (
        <>
          <p>{limits.map(([name, , max, unit]) => `${name} ${formatQty(max)} ${unit}`).join(' · ')}</p>
          <p className="text-slate-500">{tr('Belum ada muatan pada hari ini.', 'Nothing loaded on this day.')}</p>
        </>
      )}
      {items.map(({ trip, label }) => {
        const load = tripLoad(trip, state.shipments, requestsById)
        return (
          <section key={trip.key} aria-label={tr(`Muatan ${label}`, `Load of ${label}`)} className="space-y-2">
            <h3 className="font-semibold text-slate-900">{label}</h3>
            {limits.map(([name, key, max, unit]) => {
              const pct = Math.round((load[key] / Number(max)) * 100)
              return (
                <div key={key} className="grid grid-cols-[4rem_1fr_auto] items-center gap-2 text-xs">
                  <span>{name}</span>
                  <span className="h-2 overflow-hidden rounded-full bg-slate-100"><span className={`block h-full ${pct > 100 ? 'bg-red-500' : pct > 85 ? 'bg-amber-500' : 'bg-blue-600'}`} style={{ width: `${Math.min(pct, 100)}%` }} /></span>
                  <span className={`tabular-nums ${pct > 100 ? 'font-semibold text-red-700' : ''}`}>{formatQty(load[key])} / {formatQty(max)} {unit} ({pct}%)</span>
                </div>
              )
            })}
            {load.weightUnknown && <Badge tone="amber">{tr('Sebagian berat belum diketahui', 'Some weights are unknown')}</Badge>}
            <ul className="divide-y divide-line rounded-lg border border-line">
              {trip.shipmentKeys.map((key) => {
                const shipment = state.shipments.find((s) => s.key === key)
                const request = requestsById[shipment?.requestId]
                return (
                  <li key={key} className="flex items-center gap-2 px-3 py-1.5">
                    <span className="min-w-0 flex-1"><b className="font-mono text-xs">{request?.code}</b> {(request?.items || []).filter((i) => Number(shipment?.qty[i.id]) > 0).map((i) => `${formatQty(shipment.qty[i.id])} ${i.uom || ''} ${i.description}`).join(', ')}</span>
                    {!readOnly && <button type="button" className="btn btn-ghost btn-sm" onClick={() => onUnload(key)} aria-label={tr(`Turunkan ${request?.code} dari ${label}`, `Unload ${request?.code} from ${label}`)}>{tr('Turunkan', 'Unload')}</button>}
                  </li>
                )
              })}
            </ul>
          </section>
        )
      })}
      {items.length > 0 && <RouteAnalytics items={items} readOnly={readOnly} onApply={onApplyRoute} />}
      {items.length > 0 && <CostAnalytics items={items} ratesError={ratesError} />}
    </Dialog>
  )
}
