import { useState } from 'react'
import { formatQty } from '../../format'
import { tr } from '../../i18n'
import { vehicleType } from '../../labels'
import { hoursLabel } from '../../pages/scheduleHours'
import Icon from '../Icon'
import { Alert, Badge } from '../ui'
import { canTake, vehicleDay } from './fleetModel'
import PanelHeader from './PanelHeader'
import { DRAG_TYPE, tripLoad } from './planModel'

const STATUS = {
  free: { tone: 'emerald', get label() { return tr('Kosong', 'Free') } },
  partial: { tone: 'amber', get label() { return tr('Kosong di luar jam', 'Free outside hours') } },
  busy: { tone: 'slate', get label() { return tr('Dipakai seharian', 'In use all day') } },
  blocked: { tone: 'red', get label() { return tr('Tidak siap', 'Not ready') } },
}

/** Right side of the planning canvas: vehicles with filters; drop a request on a free one to load it. */
export default function FleetPanel({ vehicles, state, requestsById, tripLabels, day, onDay, rows, scheduleError, planId, readOnly, dragging, onDropRequest, onOpen, onRates }) {
  const [q, setQ] = useState('')
  const [type, setType] = useState('')
  const [status, setStatus] = useState('free')
  const [over, setOver] = useState(null)
  const rowsById = Object.fromEntries((rows || []).map((r) => [r.resourceId, r]))
  const types = [...new Set(vehicles.map((v) => v.type).filter(Boolean))].sort()

  const cards = vehicles.map((vehicle) => {
    const trips = state.trips.filter((t) => t.vehicleId === vehicle.id && t.tripDate === day)
    const { kind, reason, trips: booked } = vehicleDay(rowsById[vehicle.id], day, planId)
    return { vehicle, trips, kind, reason, booked }
  })
  const shown = cards.filter((c) => (!type || c.vehicle.type === type)
    && `${c.vehicle.plateNo} ${c.vehicle.type} ${vehicleType(c.vehicle.type)}`.toLowerCase().includes(q.trim().toLowerCase())
    && (status === 'all' || c.trips.length > 0 || (status === 'free' ? canTake(c.kind) : !canTake(c.kind))))
    .sort((a, b) => Number(b.trips.length > 0) - Number(a.trips.length > 0)) // loaded in this plan first

  return (
    <section aria-labelledby="fleet-heading" className="card space-y-2 p-3 text-[13px]">
      <PanelHeader id="fleet-heading" icon="truck" title={tr('Armada', 'Fleet')}
        aside={<>
          <p className="text-xs text-slate-500" data-testid="fleet-count">{tr(`Menampilkan ${shown.length} dari ${vehicles.length} armada`, `Showing ${shown.length} of ${vehicles.length} vehicles`)}</p>
          {onRates && <button type="button" onClick={onRates} className="btn btn-ghost btn-sm"><Icon name="wallet" className="size-3.5" />{tr('Atur tarif', 'Edit rates')}</button>}
        </>} />
      <div role="search" aria-label={tr('Filter armada', 'Fleet filters')} className="grid grid-cols-2 gap-2 xl:grid-cols-4">
        <input type="search" value={q} onChange={(e) => setQ(e.target.value)} aria-label={tr('Cari armada', 'Search fleet')} className="input" placeholder={tr('Cari armada…', 'Search fleet…')} />
        <input type="date" value={day} onChange={(e) => e.target.value && onDay(e.target.value)} aria-label={tr('Tanggal pakai', 'Day of use')} title={tr('Tanggal pakai', 'Day of use')} className="input" />
        <select value={type} onChange={(e) => setType(e.target.value)} aria-label={tr('Jenis armada', 'Fleet type')} className="input">
          <option value="">{tr('Semua jenis', 'All types')}</option>
          {types.map((t) => <option key={t} value={t}>{vehicleType(t)}</option>)}
        </select>
        <select value={status} onChange={(e) => setStatus(e.target.value)} aria-label={tr('Ketersediaan', 'Availability')} className="input">
          <option value="free">{tr('Yang kosong', 'Free')}</option>
          <option value="used">{tr('Terpakai / tidak siap', 'In use / not ready')}</option>
          <option value="all">{tr('Semua armada', 'All vehicles')}</option>
        </select>
      </div>
      {scheduleError && <Alert tone="warning">{tr('Jadwal tidak dapat dimuat; ketersediaan belum pasti.', 'The schedule could not be loaded; availability is uncertain.')}</Alert>}

      <ul className="-m-1 grid max-h-[34rem] gap-2 overflow-y-auto p-1 [scrollbar-width:thin] sm:grid-cols-2">
        {shown.map(({ vehicle, trips, kind, reason, booked }) => {
          const droppable = !readOnly && (trips.length > 0 || canTake(kind))
          return (
            <li key={vehicle.id} data-testid="fleet-vehicle"
              onDragOver={(e) => {
                if (!droppable || !e.dataTransfer.types.includes(DRAG_TYPE)) return
                e.preventDefault()
                e.dataTransfer.dropEffect = 'copy'
                if (over !== vehicle.id) setOver(vehicle.id)
              }}
              onDragLeave={(e) => { if (!e.currentTarget.contains(e.relatedTarget)) setOver(null) }}
              onDrop={(e) => {
                setOver(null)
                const id = e.dataTransfer.getData(DRAG_TYPE)
                if (!droppable || !id) return
                e.preventDefault()
                onDropRequest(id, vehicle.id)
              }}
              className={`relative rounded-lg border bg-white px-3 py-2 transition-[box-shadow,background-color,opacity] duration-200 motion-reduce:transition-none ${over === vehicle.id ? 'border-blue-500 bg-blue-50 shadow-md ring-4 ring-blue-200' : dragging && droppable ? 'border-dashed border-blue-400 bg-blue-50/40' : trips.length ? 'border-blue-300' : 'border-slate-200 hover:border-slate-300'} ${dragging && !droppable ? 'opacity-40' : ''}`}>
              <div className="flex items-center gap-2.5">
                <span aria-hidden="true" className={`flex size-9 shrink-0 items-center justify-center rounded-lg ${trips.length ? 'bg-blue-600 text-white' : droppable ? 'bg-blue-50 text-blue-600' : 'bg-slate-100 text-slate-400'}`}><Icon name="truck" className="size-5" /></span>
                <div className="min-w-0 flex-1">
                  <div className="flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
                    {/* The button covers the whole card; the card stays the drop target. */}
                    <button type="button" onClick={() => onOpen(vehicle.id)} aria-haspopup="dialog" className="font-semibold text-slate-900 before:absolute before:inset-0 before:cursor-pointer before:rounded-lg hover:text-blue-700">{vehicle.plateNo}</button>
                    {trips.length > 0 && kind === 'free' ? <Badge tone="blue">{tr('Terisi', 'Loaded')}</Badge> : <Badge tone={STATUS[kind].tone}>{STATUS[kind].label}</Badge>}
                  </div>
                  <p className="text-xs text-slate-500">{vehicleType(vehicle.type)} · {formatQty(vehicle.capacityWeightKg)} kg{vehicle.capacityVolumeM3 ? ` · ${formatQty(vehicle.capacityVolumeM3)} m³` : ''}</p>
                </div>
              </div>
              {booked.length > 0 && <p className="mt-1 flex items-center gap-1 text-xs text-slate-600"><Icon name="clock" className="size-3.5" />{tr('Dipakai', 'In use')} {booked.map(hoursLabel).join(', ')}</p>}
              {reason && <p className="mt-1 text-xs text-red-700">{reason}</p>}
              {trips.map((t) => {
                const load = tripLoad(t, state.shipments, requestsById)
                const pct = vehicle.capacityWeightKg ? Math.round((load.kg / Number(vehicle.capacityWeightKg)) * 100) : 0
                return (
                  <div key={t.key} className="mt-2 text-xs">
                    <div className="flex justify-between gap-2 text-slate-600"><span>{tripLabels[t.key]} · {t.shipmentKeys.length} {tr('muatan', 'load(s)')}</span><span className={`font-semibold tabular-nums ${pct > 100 ? 'text-red-700' : 'text-slate-900'}`}>{pct}%</span></div>
                    <div className="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100"><div className={`h-full rounded-full transition-[width] duration-500 motion-reduce:transition-none ${pct > 100 ? 'bg-red-500' : pct > 85 ? 'bg-amber-500' : 'bg-blue-600'}`} style={{ width: `${Math.min(100, pct)}%` }} /></div>
                  </div>
                )
              })}
              {/* Floats over the card: anything that changes its size would move the drop targets mid-drag. */}
              {over === vehicle.id && <span aria-hidden="true" className="pointer-events-none absolute right-3 bottom-1.5 rounded-full bg-blue-600 px-2.5 py-1 text-xs font-medium text-white shadow-md">{tr('Lepas untuk memuat', 'Release to load')}</span>}
            </li>
          )
        })}
      </ul>
      {shown.length === 0 && <p className="rounded-lg bg-slate-50 px-4 py-3 text-slate-600">{tr('Tidak ada armada yang cocok. Ubah filter atau tanggal.', 'No matching vehicles. Change the filters or the date.')}</p>}
    </section>
  )
}
