import { formatQty } from '../../format'
import { tr } from '../../i18n'
import Icon from '../Icon'
import { Badge } from '../ui'
import { AVG_SPEED_KMH, ROAD_FACTOR } from './routeModel'

const one = (n) => formatQty(Math.round(n * 10) / 10)
const duration = (hours) => {
  const min = Math.round(hours * 60)
  return min < 60 ? `${min} ${tr('mnt', 'min')}` : `${Math.floor(min / 60)} ${tr('jam', 'h')} ${min % 60} ${tr('mnt', 'min')}`
}
const chain = (depot, stops) => [depot.name, ...stops.map((s) => s.name), depot.name].join(' → ')

/** Distance, time and fuel of each trip, and the most efficient stop order with one click to use it. */
export default function RouteAnalytics({ items, readOnly, onApply }) {
  return (
    <section aria-labelledby="route-heading" className="card space-y-4 p-5 text-sm">
      <div>
        <h2 id="route-heading" className="text-base font-semibold text-slate-900">{tr('Analitik rute', 'Route analytics')}</h2>
        <p className="text-slate-600">{tr('Jarak, waktu, BBM, dan urutan rute paling efisien per trip.', 'Distance, time, fuel and the most efficient route per trip.')}</p>
      </div>
      {items.length === 0 && <p className="rounded-lg bg-slate-50 px-4 py-3 text-slate-600">{tr('Muat request ke armada untuk melihat rutenya.', 'Load a request onto a vehicle to see its route.')}</p>}
      {items.map(({ trip, label, estimate: e }) => (
        <article key={trip.key} aria-label={tr(`Rute ${label}`, `Route ${label}`)} className="rounded-lg border border-slate-200 p-3">
          <div className="flex flex-wrap items-center gap-2">
            <h3 className="mr-auto font-semibold text-slate-900">{label}</h3>
            {e.km !== null && (e.savedKm > 0.05
              ? <Badge tone="amber">{tr(`Bisa hemat ${one(e.savedKm)} km`, `Can save ${one(e.savedKm)} km`)}</Badge>
              : <Badge tone="emerald"><Icon name="check" className="size-3" />{tr('Rute paling efisien', 'Most efficient route')}</Badge>)}
          </div>
          {e.km === null ? (
            <p className="mt-2 text-amber-800">
              {!e.depot ? tr('Gudang asal belum punya koordinat. Lengkapi di master Lokasi.', 'The start warehouse has no coordinates. Complete them in the Locations master.')
                : e.missing.length ? tr(`Lengkapi koordinat di master Lokasi: ${e.missing.join(', ')}.`, `Complete the coordinates in the Locations master: ${e.missing.join(', ')}.`)
                  : tr('Trip ini belum punya titik rute.', 'This trip has no route stops yet.')}
            </p>
          ) : (
            <>
              <p className="mt-2 text-slate-700">{chain(e.depot, e.stops)}</p>
              <dl className="mt-2 grid grid-cols-3 gap-2">
                {[[tr('Jarak', 'Distance'), `${one(e.km)} km`], [tr('Waktu jalan', 'Driving time'), duration(e.hours)], [tr('BBM', 'Fuel'), e.liters === null ? '—' : `${one(e.liters)} L`]].map(([k, v]) => (
                  <div key={k} className="rounded-md bg-slate-50 px-2 py-1.5"><dt className="text-xs text-slate-500">{k}</dt><dd className="font-semibold text-slate-900">{v}</dd></div>
                ))}
              </dl>
              {e.liters === null && <p className="mt-2 text-xs text-amber-800">{tr('Isi konsumsi BBM (km per liter) di data kendaraan untuk menghitung liter.', 'Enter the fuel consumption (km per litre) on the vehicle to compute litres.')}</p>}
              {e.depot.assumed && <p className="mt-2 text-xs text-slate-500">{tr(`Titik awal dianggap ${e.depot.name}; pilih gudang loading di detail trip.`, `Start assumed to be ${e.depot.name}; choose the loading warehouse in the trip details.`)}</p>}
              {e.savedKm > 0.05 && (
                <div className="mt-3 rounded-md bg-emerald-50 p-3 text-emerald-900">
                  <p className="font-medium">{tr('Rute paling efisien', 'Most efficient route')}: {one(e.bestKm)} km · {duration(e.bestHours)}</p>
                  <p className="mt-1">{chain(e.depot, e.best)}</p>
                  {!readOnly && <button type="button" onClick={() => onApply(trip.key, e.best)} className="btn btn-secondary btn-sm mt-2"><Icon name="route" className="size-3.5" />{tr('Pakai rute ini', 'Use this route')}</button>}
                </div>
              )}
            </>
          )}
        </article>
      ))}
      <p className="text-xs text-slate-500">{tr(`Perkiraan: jarak garis lurus × ${formatQty(ROAD_FACTOR)}, kecepatan rata-rata ${AVG_SPEED_KMH} km/jam, belum termasuk macet.`, `Estimate: straight line × ${ROAD_FACTOR}, average ${AVG_SPEED_KMH} km/h, traffic not included.`)}</p>
    </section>
  )
}
