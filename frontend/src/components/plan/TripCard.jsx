import Icon from '../Icon'
import { Badge } from '../ui'
import LoadingDocuments from './LoadingDocuments'
import RequestStock from './RequestStock'
import TripTimes from './TripTimes'
import { moveToDate, releaseTimes } from './scheduleModel'
import { ViolationList } from './ConstraintPanel'
import { PLAN_TIME_ZONE_LABEL, STOP_ROLES, generateStops, moveItem, requestWarehouses, tripLoad, violationsFor } from './planModel'
import { formatQty } from '../../format'
import { vehicleType } from '../../labels'
import { tr } from '../../i18n'

const STOP_ICONS = { depot: 'warehouse', return: 'flag', pickup: 'package' }

/** One block of the trip form. Blocks are ordered by what the planner has to decide first. */
function Block({ icon, title, hint, aside, className = '', children }) {
  return (
    <section className={`px-4 py-3 ${className}`}>
      <div className="mb-2 flex min-h-7 flex-wrap items-center gap-x-2 gap-y-1">
        <Icon name={icon} className="size-4 text-slate-400" />
        <h4 className="text-[13px] font-semibold text-slate-900">{title}</h4>
        {hint && <p className="text-xs text-slate-500">{hint}</p>}
        {aside && <div className="ml-auto flex flex-wrap items-center gap-2">{aside}</div>}
      </div>
      {children}
    </section>
  )
}

/** Warehouses under their company; those without one come last. */
function byCompany(warehouses) {
  const groups = new Map()
  for (const w of [...warehouses].sort((a, b) => (a.company ? 0 : 1) - (b.company ? 0 : 1) || (a.company || '').localeCompare(b.company || '') || a.name.localeCompare(b.name))) {
    const key = w.company || tr('Gudang lain', 'Other warehouses')
    groups.set(key, [...(groups.get(key) || []), w])
  }
  return [...groups]
}

/**
 * One trip of the plan (FR-012/015, SCR-03 "Trips"), most important first: vehicle and crew, loading warehouse, times
 * (worked out from the route), route, load, then notes and files.
 */
export default function TripCard({ trip, label, state, requestsById, vehicles, crew, warehouses = [], validation, readOnly, onChange, onRemove, onUnload, planId, documents, onDocuments, estimate }) {
  const set = (patch) => onChange({ ...trip, ...patch })
  const field = (key) => (e) => set({ [key]: e.target.value })
  const vehicle = vehicles.find((v) => v.id === trip.vehicleId)
  const load = tripLoad(trip, state.shipments, requestsById)
  const issues = violationsFor(validation, trip.key)
  const errorCount = issues.filter((v) => v.severity === 'error').length

  const drivers = crew.filter((c) => c.role === 'driver')
  const driver = trip.crew.find((c) => c.role === 'driver')
  const others = trip.crew.filter((c) => c.role !== 'driver')
  const crewName = (id) => crew.find((c) => c.id === id)?.name || tr('Anggota kru tidak dikenal', 'Unknown crew member')
  const setDriver = (id) => set({ crew: [...(id ? [{ crewMemberId: id, role: 'driver' }] : []), ...others.filter((c) => c.crewMemberId !== id)] })
  const addHelper = (id) => {
    if (!id) return
    const member = crew.find((c) => c.id === id)
    set({ crew: [...trip.crew, { crewMemberId: id, role: member?.role === 'crew' ? 'crew' : 'helper' }] })
  }
  const removeCrew = (id) => set({ crew: trip.crew.filter((c) => c.crewMemberId !== id) })
  const own = requestWarehouses(trip, state.shipments, requestsById, warehouses)
  const fromRequests = own.some((w) => w.id === trip.loadingLocationId)
  const usedIds = trip.crew.map((c) => c.crewMemberId)

  const setStop = (i, patch) => set({ stops: trip.stops.map((s, j) => (j === i ? { ...s, ...patch } : s)), ...('plannedArrivalAt' in patch ? { fixed: [...new Set([...(trip.fixed || []), 'stops'])] } : {}) })
  /** Another route (stops or start): the times after departure are worked out again. */
  const reroute = (patch) => onChange(releaseTimes({ ...trip, ...patch }))
  const editTime = (key, value) => {
    // Everything after a new departure follows it; any other time only replaces itself.
    if (key === 'depart') set({ depart: value, fixed: ['depart'], ...(value ? { tripDate: value.slice(0, 10) } : {}) })
    else set({ [key]: value, fixed: [...new Set([...(trip.fixed || []), key])] })
  }
  const jobLabel = (key) => {
    const shipment = state.shipments.find((s) => s.key === key)
    const request = shipment && requestsById[shipment.requestId]
    const qty = (request?.items || []).filter((i) => Number(shipment?.qty[i.id]) > 0)
      .map((i) => `${formatQty(shipment.qty[i.id])} ${i.uom || ''}`.trim()).join(' + ')
    return `${request?.code || '?'}${qty ? ` · ${qty}` : ''}`
  }
  const capacity = vehicle?.capacityWeightKg ? Number(vehicle.capacityWeightKg) : null
  const volume = vehicle?.capacityVolumeM3 ? Number(vehicle.capacityVolumeM3) : null
  const kgPct = capacity ? Math.round((load.kg / capacity) * 100) : null
  const m3Pct = volume ? Math.round((load.m3 / volume) * 100) : null
  // The bar shows whichever limit is closer: weight or volume.
  const pct = kgPct == null && m3Pct == null ? null : Math.max(kgPct ?? 0, m3Pct ?? 0)

  const barTone = pct > 100 ? 'bg-red-500' : pct > 85 ? 'bg-amber-500' : 'bg-emerald-500'

  return (
    <article aria-label={label} data-testid="trip-card"
      className={`card relative overflow-hidden text-[13px] ${errorCount ? 'border-red-300 ring-1 ring-red-200' : ''}`}>
      <header className="flex flex-wrap items-center gap-x-3 gap-y-2 px-4 py-2.5">
        <span className="flex size-9 items-center justify-center rounded-lg bg-navy-900 text-white"><Icon name="truck" className="size-5" /></span>
        <div className="min-w-0">
          <div className="flex flex-wrap items-center gap-2">
            <h3 className="text-[15px] font-semibold text-slate-900">{label}</h3>
            {errorCount > 0 && <Badge tone="red">{errorCount} {tr('kesalahan', 'error(s)')}</Badge>}
          </div>
          <p className="text-xs text-slate-500">{vehicle ? `${vehicle.plateNo} · ${vehicleType(vehicle.type)}` : tr('Kendaraan belum dipilih', 'No vehicle chosen')}</p>
        </div>
        <div className="order-last w-full sm:order-none sm:ml-auto sm:w-72" data-testid="trip-capacity">
          <div className="mb-1 flex flex-wrap justify-between gap-x-2 text-xs">
            <span className="font-medium text-slate-600">{tr('Muatan', 'Load')}</span>
            <span className={pct > 100 ? 'font-semibold text-red-700' : 'text-slate-600'}>
              {!vehicle ? `${formatQty(load.kg)} kg · ${tr('pilih kendaraan untuk melihat kapasitas', 'choose a vehicle to see capacity')}` : (
                <>
                  {capacity != null ? `${formatQty(load.kg)} / ${formatQty(capacity)} kg (${kgPct}%)` : `${formatQty(load.kg)} kg`}
                  {volume != null && <span className={m3Pct > 100 ? 'font-semibold text-red-700' : ''}> · {formatQty(load.m3)} / {formatQty(volume)} m³ ({m3Pct}%)</span>}
                </>
              )}
              {load.weightUnknown && <span className="text-amber-700"> {tr('· sebagian berat belum diketahui', '· some weights unknown')}</span>}
            </span>
          </div>
          <div className="h-1.5 overflow-hidden rounded-full bg-slate-100" role="img" aria-label={pct == null ? tr('Kapasitas tidak diketahui', 'Capacity unknown') : tr(`${pct}% dari kapasitas`, `${pct}% of capacity`)}>
            {pct != null && <div className={`h-full rounded-full ${barTone}`} style={{ width: `${Math.min(pct, 100)}%` }} />}
          </div>
        </div>
        {!readOnly && (
          <button type="button" onClick={onRemove} aria-label={tr(`Hapus ${label}`, `Remove ${label}`)} title={tr('Hapus perjalanan', 'Remove trip')} className="btn btn-ghost btn-sm ml-auto text-slate-500 hover:text-red-600 sm:ml-0"><Icon name="trash" className="size-4" /></button>
        )}
      </header>
      {issues.length > 0 && <div className="px-4 pb-4"><ViolationList violations={issues} compact /></div>}

      <fieldset disabled={readOnly} className="min-w-0 divide-y divide-line border-t border-line">
        <legend className="sr-only">{label} {tr('sumber daya dan jadwal', 'resources and schedule')}</legend>

        <Block icon="steering" title={tr('Penugasan', 'Assignment')}
          aside={!trip.loadingLocationId && <Badge tone="amber">{tr('Gudang belum dipilih', 'No warehouse chosen')}</Badge>}>
          <div className="grid gap-x-3 gap-y-2.5 sm:grid-cols-2 xl:grid-cols-4">
            <label className="block min-w-0">
              <span className="field-label">{tr('Kendaraan', 'Vehicle')}</span>
              <select value={trip.vehicleId} onChange={field('vehicleId')} className="input">
                <option value="">{tr('— pilih —', '— choose —')}</option>
                {vehicles.map((v) => (
                  <option key={v.id} value={v.id}>
                    {v.plateNo} · {vehicleType(v.type)} · {Number(v.capacityWeightKg)} kg · {v.eligibleCargo.join('/')}{v.status !== 'available' ? ` · ${v.status}` : ''}
                  </option>
                ))}
              </select>
            </label>
            <label className="block min-w-0">
              <span className="field-label">{tr('Sopir', 'Driver')}</span>
              <select value={driver?.crewMemberId || ''} onChange={(e) => setDriver(e.target.value)} className="input">
                <option value="">{tr('— pilih —', '— choose —')}</option>
                {drivers.filter((d) => d.id === driver?.crewMemberId || !usedIds.includes(d.id)).map((d) => <option key={d.id} value={d.id} disabled={d.licenseMissing && d.id !== driver?.crewMemberId}>{d.name}{d.licenseMissing ? tr(' (SIM belum diisi)', ' (licence not entered)') : ''}</option>)}
              </select>
            </label>
            <div className="min-w-0">
              <span className="field-label">{tr('Kernet / kru', 'Helpers / crew')}</span>
              {!readOnly && (
                <select value="" onChange={(e) => addHelper(e.target.value)} aria-label={tr(`Tambah kernet ke ${label}`, `Add helper to ${label}`)} className="input">
                  <option value="">{tr('+ Tambah kernet…', '+ Add helper…')}</option>
                  {crew.filter((c) => !usedIds.includes(c.id)).map((c) => <option key={c.id} value={c.id}>{c.name} ({c.role})</option>)}
                </select>
              )}
              {others.length > 0 && (
                <div className="mt-2 flex flex-wrap gap-1">
                  {others.map((c) => (
                    <span key={c.crewMemberId} className="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-xs">
                      {crewName(c.crewMemberId)} ({c.role})
                      {!readOnly && <button type="button" onClick={() => removeCrew(c.crewMemberId)} aria-label={tr(`Hapus ${crewName(c.crewMemberId)}`, `Remove ${crewName(c.crewMemberId)}`)} className="text-slate-500 hover:text-red-700"><Icon name="x" className="size-3" /></button>}
                    </span>
                  ))}
                </div>
              )}
            </div>
            <label className="block">
              <span className="field-label">{tr('Tanggal perjalanan *', 'Trip date *')}</span>
              <input type="date" required value={trip.tripDate} onChange={(e) => onChange(moveToDate(trip, e.target.value))} className="input" />
            </label>
            {fromRequests ? (
              <div className="min-w-0 xl:col-span-2" data-testid="trip-warehouse">
                <span className="field-label">{tr('Gudang', 'Warehouse')}</span>
                <p className="py-1.5 font-medium text-slate-900">{own.map((w) => w.name).join(', ')}
                  <span className="block text-xs font-normal text-slate-500">{tr('Otomatis dari SO / permintaan.', 'Taken from the SO / request.')}</span>
                </p>
              </div>
            ) : (
              <label className="block min-w-0 xl:col-span-2">
                <span className="field-label">{tr('Gudang', 'Warehouse')}</span>
                <select value={trip.loadingLocationId || ''} onChange={(e) => reroute({ loadingLocationId: e.target.value })} className="input">
                  <option value="">{tr('— pilih gudang —', '— choose a warehouse —')}</option>
                  {byCompany(warehouses).map(([company, list]) => (
                    <optgroup key={company} label={company}>{list.map((w) => <option key={w.id} value={w.id}>{w.name}</option>)}</optgroup>
                  ))}
                </select>
              </label>
            )}
            <label className="block min-w-0">
              <span className="field-label">{tr('Titik pemuatan / dok', 'Loading point / dock')}</span>
              <input value={trip.loadingPoint || ''} onChange={field('loadingPoint')} maxLength={60} placeholder={tr('mis. DOK-03', 'e.g. DOCK-03')} className="input" />
            </label>
            <label className="block">
              <span className="field-label">{tr('Shift', 'Shift')}</span>
              <input value={trip.shift} onChange={field('shift')} maxLength={20} placeholder={tr('mis. pagi', 'e.g. pagi')} className="input" />
            </label>
          </div>
          <p className="mt-2 flex items-center gap-1.5 text-xs text-slate-500">
            <Icon name="info" className="size-3.5 shrink-0" />
            {tr('Stok dari ERP di sini hanya peringatan. Jumlah pastinya dicatat di Pemuatan & kesiapan sebelum berangkat.', 'The ERP stock shown here is only a warning. The final quantities are recorded under Loading & readiness before departure.')}
          </p>
        </Block>

        <Block icon="clock" title={tr('Jadwal', 'Schedule')} hint={tr(`Jam ${PLAN_TIME_ZONE_LABEL}, terisi otomatis dari rute; ubah bila perlu.`, `Times in ${PLAN_TIME_ZONE_LABEL}, filled in from the route; change them if needed.`)}>
          <TripTimes trip={trip} estimate={estimate} readOnly={readOnly} onEdit={editTime} onAutomatic={() => set({ fixed: [] })} />
        </Block>

        <Block icon="route" title={tr('Rute', 'Route')} hint={tr('Urutan titik yang dilewati.', 'The stops in driving order.')}
          aside={!readOnly && (
            <>
              <button type="button" onClick={() => reroute({ stops: generateStops(trip, state.shipments, requestsById) })} className="btn btn-ghost btn-sm" title={tr('Bentuk titik dari lokasi ambil dan antar setiap kiriman', 'Build the stops from the pickup and delivery locations of the shipments')}><Icon name="refresh" className="size-3.5" />{tr('Isi dari kiriman', 'Fill from shipments')}</button>
              <button type="button" onClick={() => set({ stops: [...trip.stops, { role: 'delivery', label: '', requestLocationId: '', plannedArrivalAt: '' }] })} className="btn btn-secondary btn-sm"><Icon name="plus" className="size-3.5" />{tr('Tambah titik', 'Add stop')}</button>
            </>
          )}>
          {trip.stops.length === 0 && <p className="rounded-lg bg-canvas px-3 py-2 text-slate-500">{tr('Belum ada titik. Muat permintaan ke perjalanan ini.', 'No stops yet. Load a request onto this trip.')}</p>}
          <ol>
            {trip.stops.map((stop, i) => (
              <li key={i} className="relative flex items-center gap-2.5 pb-1.5 last:pb-0">
                {i < trip.stops.length - 1 && <span aria-hidden="true" className="absolute top-1/2 -bottom-1/2 left-[13px] w-0.5 bg-slate-200" />}
                <span aria-hidden="true" className={`z-1 flex size-7 shrink-0 items-center justify-center rounded-full ${STOP_ICONS[stop.role] ? 'bg-slate-100 text-slate-600' : 'bg-blue-600 text-white'}`}><Icon name={STOP_ICONS[stop.role] || 'mapPin'} className="size-3.5" /></span>
                <div className="grid min-w-0 flex-1 grid-cols-2 items-center gap-2 lg:grid-cols-[7rem_minmax(0,1fr)_11.5rem_auto]">
                  <select value={stop.role} disabled={readOnly} onChange={(e) => reroute({ stops: trip.stops.map((s, j) => (j === i ? { ...s, role: e.target.value } : s)) })} aria-label={tr(`Peran titik ${i + 1}`, `Stop ${i + 1} role`)} className="input">
                    {STOP_ROLES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                  </select>
                  <input value={stop.label} disabled={readOnly} required maxLength={200} onChange={(e) => setStop(i, { label: e.target.value })} aria-label={tr(`Nama titik ${i + 1}`, `Stop ${i + 1} name`)} title={stop.label} className="input order-first col-span-2 lg:order-none lg:col-span-1" />
                  <input type="datetime-local" value={stop.plannedArrivalAt} disabled={readOnly} onChange={(e) => setStop(i, { plannedArrivalAt: e.target.value })} aria-label={tr(`Rencana tiba titik ${i + 1}`, `Stop ${i + 1} planned arrival`)} className="input" />
                  {!readOnly && (
                    <span className="col-span-2 flex justify-end lg:col-span-1">
                      <IconButton icon="arrowUp" disabled={i === 0} onClick={() => reroute({ stops: moveItem(trip.stops, i, -1) })} label={tr(`Naikkan titik ${i + 1}`, `Move stop ${i + 1} up`)} />
                      <IconButton icon="arrowDown" disabled={i === trip.stops.length - 1} onClick={() => reroute({ stops: moveItem(trip.stops, i, 1) })} label={tr(`Turunkan titik ${i + 1}`, `Move stop ${i + 1} down`)} />
                      <IconButton icon="trash" danger onClick={() => reroute({ stops: trip.stops.filter((_, j) => j !== i) })} label={tr(`Hapus titik ${i + 1}`, `Remove stop ${i + 1}`)} />
                    </span>
                  )}
                </div>
              </li>
            ))}
          </ol>
        </Block>

        <div className="grid divide-y divide-line lg:grid-cols-2 lg:divide-x lg:divide-y-0">
        <Block icon="package" title={tr('Urutan muat', 'Loading order')} hint={tr('Barang yang dibawa perjalanan ini.', 'The goods on this trip.')}>
          {trip.shipmentKeys.length === 0 && <p className="rounded-lg bg-canvas px-3 py-2 text-slate-500">{tr('Perjalanan ini masih kosong. Kembali ke langkah 1 untuk memuat permintaan.', 'Nothing on this trip yet. Go back to step 1 to load a request.')}</p>}
          <ol className="space-y-1.5">
            {trip.shipmentKeys.map((key, i) => (
              <li key={key} className="flex flex-wrap items-center gap-x-3 gap-y-1 rounded-lg border border-line py-1 pr-1 pl-3">
                <Icon name="package" className="size-4 text-slate-400" />
                <span className="font-mono text-xs font-medium text-slate-900">{jobLabel(key)}</span>
                {!readOnly && <RequestStock requestId={state.shipments.find((s) => s.key === key)?.requestId} />}
                {!readOnly && (
                  <span className="ml-auto flex items-center">
                    {onUnload && <button type="button" onClick={() => onUnload(key)} aria-label={tr(`Turunkan ${jobLabel(key)} dari ${label}`, `Unload ${jobLabel(key)} from ${label}`)} title={tr('Turunkan dari perjalanan — kembali ke Menunggu dimuat', 'Take off this trip — it goes back to Waiting to be loaded')}
                      className="btn btn-ghost btn-sm hover:text-red-600">{tr('Turunkan', 'Unload')}</button>}
                    <IconButton icon="arrowUp" disabled={i === 0} onClick={() => set({ shipmentKeys: moveItem(trip.shipmentKeys, i, -1) })} label={tr(`Naikkan tugas ${i + 1}`, `Move job ${i + 1} up`)} />
                    <IconButton icon="arrowDown" disabled={i === trip.shipmentKeys.length - 1} onClick={() => set({ shipmentKeys: moveItem(trip.shipmentKeys, i, 1) })} label={tr(`Turunkan tugas ${i + 1}`, `Move job ${i + 1} down`)} />
                  </span>
                )}
              </li>
            ))}
          </ol>
        </Block>

        <Block icon="clipboard" title={tr('Catatan & dokumen pemuatan', 'Loading notes & documents')} hint={tr('Opsional', 'Optional')}>
          <div className="space-y-2.5">
            <label className="block">
              <span className="field-label">{tr('Deskripsi pemuatan', 'Loading description')}</span>
              <textarea rows={2} maxLength={2000} value={trip.loadingNotes || ''} onChange={field('loadingNotes')} placeholder={tr('mis. urutan muat, alat bantu, catatan barang', 'e.g. loading order, equipment, remarks')} className="input" />
            </label>
            <LoadingDocuments planId={planId} tripCode={trip.key} documents={documents} canEdit={!readOnly} onChanged={onDocuments} />
          </div>
        </Block>
        </div>
      </fieldset>
    </article>
  )
}

function IconButton({ icon, label, danger = false, ...props }) {
  return (
    <button type="button" aria-label={label} title={label} {...props}
      className={`flex size-7 items-center justify-center rounded-lg text-slate-500 transition-colors hover:bg-slate-100 disabled:opacity-30 ${danger ? 'hover:text-red-600' : 'hover:text-slate-900'}`}><Icon name={icon} className="size-4" /></button>
  )
}
