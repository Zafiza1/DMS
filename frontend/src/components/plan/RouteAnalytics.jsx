import { formatQty } from '../../format'
import { tr } from '../../i18n'
import Icon from '../Icon'
import { Badge } from '../ui'
import PanelHeader from './PanelHeader'
import { AVG_SPEED_KMH, ROAD_FACTOR } from './routeModel'

const one = (n) => formatQty(Math.round(n * 10) / 10)
const duration = (hours) => {
  const min = Math.round(hours * 60)
  return min < 60 ? `${min} ${tr('mnt', 'min')}` : `${Math.floor(min / 60)} ${tr('jam', 'h')} ${min % 60} ${tr('mnt', 'min')}`
}

/** The route as numbered chips, start and end at the warehouse. */
function Chain({ depot, stops, tone = 'slate' }) {
  const points = [depot, ...stops, depot]
  const chip = tone === 'emerald' ? 'bg-white text-emerald-900 ring-emerald-200' : 'bg-white text-slate-700 ring-slate-200'
  return (
    <p className="flex flex-wrap items-center gap-y-1.5 text-xs">
      {points.map((p, i) => {
        const end = i === 0 || i === points.length - 1
        return (
          <span key={i} className="inline-flex max-w-full items-center">
            {i > 0 && <span className="px-1 whitespace-pre text-slate-400"> → </span>}
            <span className={`min-w-0 rounded-full px-2 py-1 font-medium ring-1 ring-inset ${end ? 'bg-slate-100 text-slate-600 ring-slate-200' : chip}`}>{p.name}</span>
          </span>
        )
      })}
    </p>
  )
}

/** Current route against the best one, as two bars on the same scale. */
function Compare({ km, bestKm }) {
  return (
    <div className="space-y-1.5 text-xs" aria-hidden="true">
      {[[tr('Sekarang', 'Now'), km, 'bg-amber-400'], [tr('Terbaik', 'Best'), bestKm, 'bg-emerald-500']].map(([label, value, color]) => (
        <div key={label} className="grid grid-cols-[4.5rem_1fr_4.5rem] items-center gap-2">
          <span className="text-slate-600">{label}</span>
          <span className="h-2 overflow-hidden rounded-full bg-white"><span className={`block h-full rounded-full transition-[width] duration-500 motion-reduce:transition-none ${color}`} style={{ width: `${km > 0 ? (value / km) * 100 : 0}%` }} /></span>
          <span className="text-right font-semibold text-slate-900 tabular-nums">{one(value)} km</span>
        </div>
      ))}
    </div>
  )
}

/** Distance, time and fuel of each trip, and the most efficient stop order with one click to use it. */
export default function RouteAnalytics({ items, readOnly, onApply }) {
  return (
    <section aria-labelledby="route-heading" className="card space-y-4 p-5 text-sm">
      <PanelHeader id="route-heading" icon="route" tone="emerald" title={tr('Analitik rute', 'Route analytics')}>
        {tr('Jarak, waktu, BBM, dan urutan rute paling efisien per trip.', 'Distance, time, fuel and the most efficient route per trip.')}
      </PanelHeader>
      {items.length === 0 && <p className="rounded-xl border border-dashed border-slate-300 px-4 py-6 text-center text-slate-500">{tr('Muat request ke armada untuk melihat rutenya.', 'Load a request onto a vehicle to see its route.')}</p>}
      {items.map(({ trip, label, estimate: e }) => (
        <article key={trip.key} aria-label={tr(`Rute ${label}`, `Route ${label}`)} className="space-y-3 rounded-xl border border-slate-200 p-4">
          <div className="flex flex-wrap items-center gap-2">
            <h3 className="mr-auto font-semibold text-slate-900">{label}</h3>
            {e.km !== null && (e.savedKm > 0.05
              ? <Badge tone="amber">{tr(`Bisa hemat ${one(e.savedKm)} km`, `Can save ${one(e.savedKm)} km`)}</Badge>
              : <Badge tone="emerald"><Icon name="check" className="size-3" />{tr('Rute paling efisien', 'Most efficient route')}</Badge>)}
          </div>
          {e.km === null ? (
            <p className="text-amber-800">
              {!e.depot ? tr('Gudang asal belum punya koordinat. Lengkapi di master Lokasi.', 'The start warehouse has no coordinates. Complete them in the Locations master.')
                : e.missing.length ? tr(`Lengkapi koordinat di master Lokasi: ${e.missing.join(', ')}.`, `Complete the coordinates in the Locations master: ${e.missing.join(', ')}.`)
                  : tr('Trip ini belum punya titik rute.', 'This trip has no route stops yet.')}
            </p>
          ) : (
            <>
              <dl className="grid grid-cols-3 gap-2">
                {[['route', tr('Jarak', 'Distance'), `${one(e.km)} km`], ['clock', tr('Waktu jalan', 'Driving time'), duration(e.hours)], ['fuel', tr('BBM', 'Fuel'), e.liters === null ? '—' : `${one(e.liters)} L`]].map(([icon, k, v]) => (
                  <div key={k} className="rounded-lg bg-canvas px-3 py-2"><dt className="flex items-center gap-1.5 text-xs text-slate-500"><Icon name={icon} className="size-3.5" />{k}</dt><dd className="mt-0.5 font-semibold text-slate-900 tabular-nums">{v}</dd></div>
                ))}
              </dl>
              <Chain depot={e.depot} stops={e.stops} />
              {e.liters === null && <p className="text-xs text-amber-800">{tr('Isi konsumsi BBM (km per liter) di data kendaraan untuk menghitung liter.', 'Enter the fuel consumption (km per litre) on the vehicle to compute litres.')}</p>}
              {e.depot.assumed && <p className="text-xs text-slate-500">{tr(`Titik awal dianggap ${e.depot.name}; pilih gudang loading di detail trip.`, `Start assumed to be ${e.depot.name}; choose the loading warehouse in the trip details.`)}</p>}
              {e.savedKm > 0.05 && (
                <div className="space-y-3 rounded-xl bg-emerald-50 p-3 text-emerald-900">
                  <p className="font-semibold">{tr('Rute paling efisien', 'Most efficient route')}: {one(e.bestKm)} km · {duration(e.bestHours)}</p>
                  <Compare km={e.km} bestKm={e.bestKm} />
                  <Chain depot={e.depot} stops={e.best} tone="emerald" />
                  {!readOnly && <button type="button" onClick={() => onApply(trip.key, e.best)} className="btn btn-success btn-sm"><Icon name="route" className="size-3.5" />{tr('Pakai rute ini', 'Use this route')}</button>}
                </div>
              )}
            </>
          )}
        </article>
      ))}
      {items.length > 0 && items.every((x) => x.estimate.measured)
        ? <p className="text-xs text-slate-500">{tr('Jarak dan waktu jalan dari openrouteservice (profil truk), belum termasuk macet.', 'Road distance and time from openrouteservice (truck profile), traffic not included.')}</p>
        : <p className="text-xs text-slate-500">{tr(`Perkiraan: jarak garis lurus × ${formatQty(ROAD_FACTOR)}, kecepatan rata-rata ${AVG_SPEED_KMH} km/jam, belum termasuk macet.`, `Estimate: straight line × ${ROAD_FACTOR}, average ${AVG_SPEED_KMH} km/h, traffic not included.`)}</p>}
    </section>
  )
}
