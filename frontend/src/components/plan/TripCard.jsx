import Icon from '../Icon'
import { Badge } from '../ui'
import LoadingDocuments from './LoadingDocuments'
import { ViolationList } from './ConstraintPanel'
import { useState } from 'react'
import { DRAG_TYPE, PLAN_TIME_ZONE_LABEL, STOP_ROLES, generateStops, moveItem, tripLoad, violationsFor } from './planModel'
import { formatQty } from '../../format'
import { tr } from '../../i18n'

/**
 * One trip of the plan (FR-012/015, SCR-03 "Trips"): vehicle, driver and helpers, schedule, job order
 * and the route's stops. Consolidation happens by assigning several shipments to the same trip.
 */
export default function TripCard({ trip, label, state, requestsById, vehicles, crew, warehouses = [], validation, readOnly, onChange, onRemove, dragging, onDropRequest, onUnload, planId, documents, onDocuments }) {
  const [over, setOver] = useState(false)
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
  const usedIds = trip.crew.map((c) => c.crewMemberId)

  const setStop = (i, patch) => set({ stops: trip.stops.map((s, j) => (j === i ? { ...s, ...patch } : s)) })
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
  const free = capacity != null ? Math.max(0, Math.round((capacity - load.kg) * 10) / 10) : null
  const freeM3 = volume != null ? Math.max(0, Math.round((volume - load.m3) * 100) / 100) : null
  const freeText = [free != null && `${formatQty(free)} kg`, freeM3 != null && `${formatQty(freeM3)} m³`].filter(Boolean).join(' · ')
  const fullNow = (free != null && free <= 0) || (freeM3 != null && freeM3 <= 0)
  const dropProps = readOnly || !onDropRequest ? {} : {
    onDragOver: (e) => {
      if (!e.dataTransfer.types.includes(DRAG_TYPE)) return
      e.preventDefault()
      e.dataTransfer.dropEffect = 'copy'
      if (!over) setOver(true)
    },
    onDragLeave: (e) => { if (!e.currentTarget.contains(e.relatedTarget)) setOver(false) },
    onDrop: (e) => {
      const id = e.dataTransfer.getData(DRAG_TYPE)
      setOver(false)
      if (!id) return
      e.preventDefault()
      onDropRequest(id)
    },
  }

  const input = 'w-full min-w-0 border px-3 py-2'

  return (
    <article aria-label={label} data-testid="trip-card" {...dropProps}
      className={`card relative p-5 text-sm transition-shadow ${errorCount ? 'border-red-300 ring-1 ring-red-200' : ''} ${
        over ? 'border-blue-500 ring-4 ring-blue-200' : dragging ? 'border-dashed border-blue-400 ring-2 ring-blue-100' : ''}`}>
      {dragging && !readOnly && (
        <div className={`pointer-events-none absolute inset-x-0 top-0 z-10 rounded-t-xl px-4 py-2 text-center text-xs font-semibold ${over ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-700'}`}>
          {!vehicle ? tr('Lepas untuk memuat — belum ada kendaraan, semuanya dimuat', 'Drop to load — no vehicle chosen yet, everything is loaded') : fullNow ? tr('Kendaraan ini penuh', 'This vehicle is full') : tr(`Lepas untuk memuat — sisa: sekitar ${freeText || 'tak terbatas'}`, `Drop to load — free: about ${freeText || 'unlimited'}`)}
        </div>
      )}
      <header className="mb-4 flex flex-wrap items-center gap-3">
        <span className="flex size-9 items-center justify-center rounded-lg bg-blue-50 text-blue-600"><Icon name="truck" className="size-5" /></span>
        <h3 className="font-semibold text-slate-900">{label}</h3>
        {errorCount > 0 && <Badge tone="red">{errorCount} error(s)</Badge>}
        {!readOnly && (
          <button type="button" onClick={onRemove} aria-label={tr(`Hapus ${label}`, `Remove ${label}`)} className="btn btn-ghost btn-sm ml-auto text-slate-500 hover:text-red-600"><Icon name="trash" className="size-3.5" />{tr('Hapus trip', 'Remove trip')}</button>
        )}
      </header>
      <div className="mb-4" data-testid="trip-capacity">
        <div className="mb-1 flex justify-between text-xs">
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
        <div className="h-2 overflow-hidden rounded-full bg-slate-100" role="img" aria-label={pct == null ? tr('Kapasitas tidak diketahui', 'Capacity unknown') : tr(`${pct}% dari kapasitas`, `${pct}% of capacity`)}>
          {pct != null && <div className={`h-full rounded-full ${pct > 100 ? 'bg-red-500' : pct > 85 ? 'bg-amber-500' : 'bg-emerald-500'}`} style={{ width: `${Math.min(pct, 100)}%` }} />}
        </div>
      </div>
      <ViolationList violations={issues} compact />

      <fieldset disabled={readOnly} className="mt-3 grid min-w-0 gap-4 md:grid-cols-3">
        <legend className="sr-only">{label} {tr('sumber daya dan jadwal', 'resources and schedule')}</legend>
        <label className="flex flex-col gap-1 md:col-span-1">
          <span className="text-xs font-medium text-slate-600">{tr('Kendaraan', 'Vehicle')}</span>
          <select value={trip.vehicleId} onChange={field('vehicleId')} className={input}>
            <option value="">{tr('— pilih —', '— choose —')}</option>
            {vehicles.map((v) => (
              <option key={v.id} value={v.id}>
                {v.plateNo} · {v.type} · {Number(v.capacityWeightKg)} kg · {v.eligibleCargo.join('/')}{v.status !== 'available' ? ` · ${v.status}` : ''}
              </option>
            ))}
          </select>
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">{tr('Sopir', 'Driver')}</span>
          <select value={driver?.crewMemberId || ''} onChange={(e) => setDriver(e.target.value)} className={input}>
            <option value="">{tr('— pilih —', '— choose —')}</option>
            {drivers.filter((d) => d.id === driver?.crewMemberId || !usedIds.includes(d.id)).map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
          </select>
        </label>
        <div className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">{tr('Helper / kru', 'Helpers / crew')}</span>
          <div className="flex flex-wrap gap-1">
            {others.map((c) => (
              <span key={c.crewMemberId} className="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-xs">
                {crewName(c.crewMemberId)} ({c.role})
                {!readOnly && <button type="button" onClick={() => removeCrew(c.crewMemberId)} aria-label={tr(`Hapus ${crewName(c.crewMemberId)}`, `Remove ${crewName(c.crewMemberId)}`)} className="text-slate-500 hover:text-red-700">×</button>}
              </span>
            ))}
          </div>
          {!readOnly && (
            <select value="" onChange={(e) => addHelper(e.target.value)} aria-label={tr(`Tambah helper ke ${label}`, `Add helper to ${label}`)} className={input}>
              <option value="">{tr('+ Tambah helper…', '+ Add helper…')}</option>
              {crew.filter((c) => !usedIds.includes(c.id)).map((c) => <option key={c.id} value={c.id}>{c.name} ({c.role})</option>)}
            </select>
          )}
        </div>
        <label className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">{tr('Tanggal trip *', 'Trip date *')}</span>
          <input type="date" required value={trip.tripDate} onChange={field('tripDate')} className={input} />
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">{tr('Shift', 'Shift')}</span>
          <input value={trip.shift} onChange={field('shift')} maxLength={20} placeholder={tr('mis. pagi', 'e.g. pagi')} className={input} />
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">{tr('Berangkat', 'Depart')} ({PLAN_TIME_ZONE_LABEL})</span>
          <input type="datetime-local" value={trip.depart} className={input}
            onChange={(e) => set({ depart: e.target.value, ...(e.target.value ? { tripDate: e.target.value.slice(0, 10) } : {}) })} />
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">{tr('Tiba, stop terakhir', 'Arrival, last stop')} ({PLAN_TIME_ZONE_LABEL})</span>
          <input type="datetime-local" value={trip.arrive} onChange={field('arrive')} className={input} />
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">{tr('Kembali ke depo', 'Return to depot')} ({PLAN_TIME_ZONE_LABEL})</span>
          <input type="datetime-local" value={trip.ret} onChange={field('ret')} className={input} />
        </label>
        <p className="text-xs text-slate-500 md:col-span-3">{tr('Isi jam berangkat dan kembali agar kendaraan dan kru bisa dipakai lagi untuk trip lain di hari yang sama.', 'Fill in departure and return so the vehicle and crew can be used for another trip the same day.')}</p>
      </fieldset>

      <fieldset disabled={readOnly} className="mt-4 min-w-0 rounded-lg border border-line bg-canvas p-4">
        <legend className="flex items-center gap-2 px-1 text-xs font-semibold text-slate-700">
          {tr('Loading (titik muat WMS)', 'Loading (WMS loading point)')}
          {!trip.loadingLocationId && !trip.loadingPoint && <Badge tone="amber">{tr('Belum diisi', 'Not filled in')}</Badge>}
        </legend>
        <div className="grid gap-4 md:grid-cols-3">
          <label className="flex flex-col gap-1">
            <span className="text-xs font-medium text-slate-600">{tr('Gudang', 'Warehouse')}</span>
            <select value={trip.loadingLocationId || ''} onChange={field('loadingLocationId')} className={input}>
              <option value="">{tr('— pilih —', '— choose —')}</option>
              {warehouses.map((w) => <option key={w.id} value={w.id}>{w.name} ({w.code})</option>)}
            </select>
          </label>
          <label className="flex flex-col gap-1">
            <span className="text-xs font-medium text-slate-600">{tr('Titik loading / dock', 'Loading point / dock')}</span>
            <input value={trip.loadingPoint || ''} onChange={field('loadingPoint')} maxLength={60} placeholder={tr('mis. DOCK-03', 'e.g. DOCK-03')} className={input} />
          </label>
          <label className="flex flex-col gap-1">
            <span className="text-xs font-medium text-slate-600">{tr('Waktu loading', 'Loading time')} ({PLAN_TIME_ZONE_LABEL})</span>
            <input type="datetime-local" value={trip.loadingAt || ''} max={trip.depart || undefined} onChange={field('loadingAt')} className={input} />
          </label>
          <label className="flex flex-col gap-1 md:col-span-2">
            <span className="text-xs font-medium text-slate-600">{tr('Deskripsi loading', 'Loading description')}</span>
            <textarea rows={3} maxLength={2000} value={trip.loadingNotes || ''} onChange={field('loadingNotes')} placeholder={tr('mis. urutan muat, alat bantu, catatan barang', 'e.g. loading order, equipment, remarks')} className={input} />
          </label>
          <LoadingDocuments planId={planId} tripCode={trip.key} documents={documents} canEdit={!readOnly} onChanged={onDocuments} />
        </div>
      </fieldset>

      <div className="mt-5 grid gap-5 border-t border-slate-100 pt-4 md:grid-cols-2">
        <div>
          <h4 className="mb-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">{tr('Urutan muat', 'Loading order')}</h4>
          {trip.shipmentKeys.length === 0 && <p className="text-xs text-slate-500">{tr('Trip ini masih kosong — seret request ke sini.', 'Nothing on this trip yet — drag a request here.')}</p>}
          <ol className="space-y-1">
            {trip.shipmentKeys.map((key, i) => (
              <li key={key} className="flex items-center gap-2 rounded-lg bg-slate-50 px-3 py-2 text-xs">
                <span className="w-4 text-slate-500">{i + 1}.</span>
                <span className="font-mono">{jobLabel(key)}</span>
                {!readOnly && onUnload && (
                  <button type="button" onClick={() => onUnload(key)} aria-label={tr(`Turunkan ${jobLabel(key)} dari ${label}`, `Unload ${jobLabel(key)} from ${label}`)} title={tr('Turunkan dari trip — kembali ke Menunggu dimuat', 'Take off this trip — it goes back to Waiting to be loaded')}
                    className="rounded border border-slate-300 bg-white px-1.5 text-xs text-slate-600 hover:text-red-600">{tr('Turunkan', 'Unload')}</button>
                )}
                {!readOnly && (
                  <span className="ml-auto flex gap-1">
                    <button type="button" onClick={() => set({ shipmentKeys: moveItem(trip.shipmentKeys, i, -1) })} disabled={i === 0} aria-label={tr(`Naikkan job ${i + 1}`, `Move job ${i + 1} up`)} className="rounded border border-slate-300 bg-white px-1.5 disabled:opacity-30">↑</button>
                    <button type="button" onClick={() => set({ shipmentKeys: moveItem(trip.shipmentKeys, i, 1) })} disabled={i === trip.shipmentKeys.length - 1} aria-label={tr(`Turunkan job ${i + 1}`, `Move job ${i + 1} down`)} className="rounded border border-slate-300 bg-white px-1.5 disabled:opacity-30">↓</button>
                  </span>
                )}
              </li>
            ))}
          </ol>
        </div>

        <div>
          <div className="mb-1 flex items-center justify-between">
            <h4 className="text-xs font-semibold tracking-wide text-slate-500 uppercase">{tr('Titik rute', 'Route stops')}</h4>
            {!readOnly && (
              <span className="flex gap-2">
                <button type="button" onClick={() => set({ stops: generateStops(trip, state.shipments, requestsById) })} className="text-xs font-medium text-blue-600 hover:underline" title={tr('Bentuk titik dari lokasi ambil dan antar setiap shipment', 'Build the stops from the pickup and delivery locations of the shipments')}>{tr('Isi dari shipment', 'Fill from shipments')}</button>
                <button type="button" onClick={() => set({ stops: [...trip.stops, { role: 'delivery', label: '', requestLocationId: '', plannedArrivalAt: '' }] })} className="text-xs font-medium text-blue-600 hover:underline">{tr('+ Tambah titik', '+ Add stop')}</button>
              </span>
            )}
          </div>
          <ol className="space-y-1">
            {trip.stops.map((stop, i) => (
              <li key={i} className="flex flex-wrap items-center gap-1.5 rounded-lg bg-slate-50 px-3 py-2 text-xs">
                <span className="w-4 text-slate-500">{i + 1}.</span>
                <select value={stop.role} disabled={readOnly} onChange={(e) => setStop(i, { role: e.target.value })} aria-label={tr(`Peran titik ${i + 1}`, `Stop ${i + 1} role`)} className="border px-2 py-1">
                  {STOP_ROLES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                </select>
                <input value={stop.label} disabled={readOnly} required maxLength={200} onChange={(e) => setStop(i, { label: e.target.value })} aria-label={tr(`Nama titik ${i + 1}`, `Stop ${i + 1} name`)} className="min-w-32 flex-1 border px-2 py-1" />
                <input type="datetime-local" value={stop.plannedArrivalAt} disabled={readOnly} onChange={(e) => setStop(i, { plannedArrivalAt: e.target.value })} aria-label={tr(`Rencana tiba titik ${i + 1}`, `Stop ${i + 1} planned arrival`)} className="border px-2 py-1" />
                {!readOnly && (
                  <span className="flex gap-1">
                    <button type="button" onClick={() => set({ stops: moveItem(trip.stops, i, -1) })} disabled={i === 0} aria-label={tr(`Naikkan titik ${i + 1}`, `Move stop ${i + 1} up`)} className="rounded border border-slate-300 bg-white px-1.5 disabled:opacity-30">↑</button>
                    <button type="button" onClick={() => set({ stops: moveItem(trip.stops, i, 1) })} disabled={i === trip.stops.length - 1} aria-label={tr(`Turunkan titik ${i + 1}`, `Move stop ${i + 1} down`)} className="rounded border border-slate-300 bg-white px-1.5 disabled:opacity-30">↓</button>
                    <button type="button" onClick={() => set({ stops: trip.stops.filter((_, j) => j !== i) })} aria-label={tr(`Hapus titik ${i + 1}`, `Remove stop ${i + 1}`)} className="rounded border border-slate-300 bg-white px-1.5 text-red-600">×</button>
                  </span>
                )}
              </li>
            ))}
          </ol>
        </div>
      </div>
    </article>
  )
}
