import { useState } from 'react'
import { formatQty } from '../../format'
import { tr } from '../../i18n'
import { hoursLabel } from '../../pages/scheduleHours'
import Icon from '../Icon'
import { Alert, Badge } from '../ui'
import { canTake, vehicleDay } from './fleetModel'
import { DRAG_TYPE, tripLoad } from './planModel'

const STATUS = {
  free: { tone: 'emerald', get label() { return tr('Kosong', 'Free') } },
  partial: { tone: 'amber', get label() { return tr('Kosong di luar jam', 'Free outside hours') } },
  busy: { tone: 'slate', get label() { return tr('Dipakai seharian', 'In use all day') } },
  blocked: { tone: 'red', get label() { return tr('Tidak siap', 'Not ready') } },
}

/** Right side of the planning canvas: vehicles with filters; drop a request on a free one to load it. */
export default function FleetPanel({ vehicles, state, requestsById, tripLabels, day, onDay, rows, scheduleError, planId, readOnly, dragging, onDropRequest }) {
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
    && `${c.vehicle.plateNo} ${c.vehicle.type}`.toLowerCase().includes(q.trim().toLowerCase())
    && (status === 'all' || c.trips.length > 0 || (status === 'free' ? canTake(c.kind) : !canTake(c.kind))))
    .sort((a, b) => Number(b.trips.length > 0) - Number(a.trips.length > 0)) // loaded in this plan first

  return (
    <section aria-labelledby="fleet-heading" className="card space-y-4 p-5 text-sm">
      <div>
        <h2 id="fleet-heading" className="text-base font-semibold text-slate-900">{tr('Armada', 'Fleet')}</h2>
        <p className="text-slate-600">{tr('Lepas request di kendaraan untuk memuatnya.', 'Drop a request on a vehicle to load it.')}</p>
      </div>
      <div role="search" aria-label={tr('Filter armada', 'Fleet filters')} className="grid gap-3 sm:grid-cols-2">
        <label className="block"><span className="field-label">{tr('Cari armada', 'Search fleet')}</span>
          <input type="search" value={q} onChange={(e) => setQ(e.target.value)} className="input" placeholder={tr('Nopol atau jenis', 'Plate or type')} /></label>
        <label className="block"><span className="field-label">{tr('Tanggal pakai', 'Day of use')}</span>
          <input type="date" value={day} onChange={(e) => e.target.value && onDay(e.target.value)} className="input" /></label>
        <label className="block"><span className="field-label">{tr('Jenis armada', 'Fleet type')}</span>
          <select value={type} onChange={(e) => setType(e.target.value)} className="input">
            <option value="">{tr('Semua', 'All')}</option>
            {types.map((t) => <option key={t} value={t}>{t}</option>)}
          </select></label>
        <label className="block"><span className="field-label">{tr('Ketersediaan', 'Availability')}</span>
          <select value={status} onChange={(e) => setStatus(e.target.value)} className="input">
            <option value="free">{tr('Yang kosong', 'Free')}</option>
            <option value="used">{tr('Yang terpakai / tidak siap', 'In use / not ready')}</option>
            <option value="all">{tr('Semua', 'All')}</option>
          </select></label>
      </div>
      {scheduleError && <Alert tone="warning">{tr('Jadwal tidak dapat dimuat; ketersediaan belum pasti.', 'The schedule could not be loaded; availability is uncertain.')}</Alert>}
      <p className="font-medium text-slate-700" data-testid="fleet-count">{tr(`Menampilkan ${shown.length} dari ${vehicles.length} armada`, `Showing ${shown.length} of ${vehicles.length} vehicles`)}</p>

      <ul className="grid max-h-[34rem] gap-3 overflow-y-auto p-1 sm:grid-cols-2">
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
              className={`rounded-lg border bg-white p-3 transition-shadow ${over === vehicle.id ? 'border-blue-500 ring-4 ring-blue-200' : dragging && droppable ? 'border-dashed border-blue-400 ring-2 ring-blue-100' : 'border-slate-200'} ${dragging && !droppable ? 'opacity-50' : ''}`}>
              <div className="flex flex-wrap items-center gap-2">
                <Icon name="truck" className="size-4 text-blue-600" />
                <span className="font-semibold text-slate-900">{vehicle.plateNo}</span>
                <Badge tone={STATUS[kind].tone}>{STATUS[kind].label}</Badge>
              </div>
              <p className="mt-1 text-xs text-slate-500">{vehicle.type} · {formatQty(vehicle.capacityWeightKg)} kg{vehicle.capacityVolumeM3 ? ` · ${formatQty(vehicle.capacityVolumeM3)} m³` : ''}</p>
              {booked.length > 0 && <p className="mt-1 flex items-center gap-1 text-xs text-slate-600"><Icon name="clock" className="size-3.5" />{tr('Dipakai', 'In use')} {booked.map(hoursLabel).join(', ')}</p>}
              {reason && <p className="mt-1 text-xs text-red-700">{reason}</p>}
              {trips.map((t) => {
                const load = tripLoad(t, state.shipments, requestsById)
                const pct = vehicle.capacityWeightKg ? Math.round((load.kg / Number(vehicle.capacityWeightKg)) * 100) : 0
                return (
                  <div key={t.key} className="mt-2 rounded-md bg-blue-50 px-2 py-1.5 text-xs text-blue-900">
                    <div className="flex justify-between gap-2"><span>{tripLabels[t.key]} · {t.shipmentKeys.length} {tr('muatan', 'load(s)')}</span><span className="tabular-nums">{pct}%</span></div>
                    <div className="mt-1 h-1.5 overflow-hidden rounded-full bg-white"><div className={`h-full ${pct > 100 ? 'bg-red-500' : 'bg-blue-600'}`} style={{ width: `${Math.min(100, pct)}%` }} /></div>
                  </div>
                )
              })}
            </li>
          )
        })}
      </ul>
      {shown.length === 0 && <p className="rounded-lg bg-slate-50 px-4 py-3 text-slate-600">{tr('Tidak ada armada yang cocok. Ubah filter atau tanggal.', 'No matching vehicles. Change the filters or the date.')}</p>}
    </section>
  )
}
