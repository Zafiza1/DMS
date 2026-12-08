import Icon from '../Icon'
import { Badge } from '../ui'
import { ViolationList } from './ConstraintPanel'
import { useState } from 'react'
import { DRAG_TYPE, PLAN_TIME_ZONE_LABEL, STOP_ROLES, blockColor, generateStops, linesLoad, moveItem, plannableItems, tripLoad, vehicleKind, violationsFor } from './planModel'
import VehicleIllustration from './VehicleIllustration'

/**
 * One trip of the plan (FR-012/015, SCR-03 "Trips"): vehicle, driver and helpers, schedule, job order
 * and the route's stops. Consolidation happens by assigning several shipments to the same trip.
 */
export default function TripCard({ trip, label, state, requestsById, vehicles, crew, validation, readOnly, onChange, onRemove, dragging, onDropRequest, onUnload }) {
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
  const crewName = (id) => crew.find((c) => c.id === id)?.name || 'Unknown crew member'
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
      .map((i) => `${Number(shipment.qty[i.id]).toLocaleString('en-GB', { maximumFractionDigits: 3 })} ${i.uom || ''}`.trim()).join(' + ')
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
  const freeText = [free != null && `${free.toLocaleString('en-GB')} kg`, freeM3 != null && `${freeM3.toLocaleString('en-GB')} m³`].filter(Boolean).join(' · ')
  const fullNow = (free != null && free <= 0) || (freeM3 != null && freeM3 <= 0)
  // One block per shipment in the cargo space, sized by the limit that binds (weight or volume).
  const byVolume = m3Pct != null && (kgPct == null || m3Pct > kgPct)
  const fmtQty = (n) => Number(n).toLocaleString('en-GB', { maximumFractionDigits: 3 })
  const blocks = trip.shipmentKeys.map((key) => {
    const shipment = state.shipments.find((s) => s.key === key)
    const request = shipment && requestsById[shipment.requestId]
    if (!request) return null
    const lines = plannableItems(request).map((item) => ({ item, qty: Number(shipment.qty[item.id]) || 0 }))
    const l = linesLoad(lines)
    const units = [...new Set(lines.filter((x) => x.qty > 0).map((x) => x.item.uom || 'unit'))]
    const qtySum = lines.reduce((sum, x) => sum + x.qty, 0)
    return {
      key, kg: l.kg, m3: l.m3,
      label: request.code,
      sub: units.length === 1 ? `${fmtQty(qtySum)} ${units[0]}` : `${fmtQty(l.kg)} kg`,
      color: blockColor(Math.max(0, (state.requestIds || []).indexOf(request.id))),
    }
  }).filter(Boolean)
  const totalKg = blocks.reduce((sum, b) => sum + b.kg, 0)
  const sized = blocks.map((b) => ({
    ...b,
    share: byVolume ? b.m3 / volume : capacity ? b.kg / capacity : (totalKg ? (b.kg / totalKg) * 0.6 : 0.6 / blocks.length),
  }))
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
          {!vehicle ? 'Drop to load — no vehicle chosen yet, everything is loaded' : fullNow ? 'This vehicle is full' : `Drop to load — free: about ${freeText || 'unlimited'}`}
        </div>
      )}
      <header className="mb-4 flex flex-wrap items-center gap-3">
        <span className="flex size-9 items-center justify-center rounded-lg bg-blue-50 text-blue-600"><Icon name="truck" className="size-5" /></span>
        <h3 className="font-semibold text-slate-900">{label}</h3>
        {errorCount > 0 && <Badge tone="red">{errorCount} error(s)</Badge>}
        {!readOnly && (
          <button type="button" onClick={onRemove} aria-label={`Remove ${label}`} className="btn btn-ghost btn-sm ml-auto text-slate-500 hover:text-red-600"><Icon name="trash" className="size-3.5" />Remove trip</button>
        )}
      </header>
      <div className="mb-2 flex justify-center rounded-lg bg-gradient-to-b from-sky-50 to-slate-50 px-2 pt-2" data-testid="trip-vehicle">
        <VehicleIllustration kind={vehicleKind(vehicle?.type)} blocks={sized} fillPct={pct} dragging={dragging && !readOnly} over={over}
          title={`${label}: ${vehicle ? `${vehicle.plateNo}, ${vehicle.type}` : 'no vehicle'}, ${pct == null ? 'capacity unknown' : `${pct}% full`}, ${blocks.length} shipment(s)`} />
      </div>
      <div className="mb-4" data-testid="trip-capacity">
        <div className="mb-1 flex justify-between text-xs">
          <span className="font-medium text-slate-600">Load</span>
          <span className={pct > 100 ? 'font-semibold text-red-700' : 'text-slate-600'}>
            {!vehicle ? `${load.kg.toLocaleString('en-GB')} kg · choose a vehicle to see capacity` : (
              <>
                {capacity != null ? `${load.kg.toLocaleString('en-GB')} / ${capacity.toLocaleString('en-GB')} kg (${kgPct}%)` : `${load.kg.toLocaleString('en-GB')} kg`}
                {volume != null && <span className={m3Pct > 100 ? 'font-semibold text-red-700' : ''}> · {load.m3.toLocaleString('en-GB')} / {volume.toLocaleString('en-GB')} m³ ({m3Pct}%)</span>}
              </>
            )}
            {load.weightUnknown && <span className="text-amber-700"> · some weights unknown</span>}
          </span>
        </div>
      </div>
      <ViolationList violations={issues} compact />

      <fieldset disabled={readOnly} className="mt-3 grid min-w-0 gap-4 md:grid-cols-3">
        <legend className="sr-only">{label} resources and schedule</legend>
        <label className="flex flex-col gap-1 md:col-span-1">
          <span className="text-xs font-medium text-slate-600">Vehicle</span>
          <select value={trip.vehicleId} onChange={field('vehicleId')} className={input}>
            <option value="">— choose —</option>
            {vehicles.map((v) => (
              <option key={v.id} value={v.id}>
                {v.plateNo} · {v.type} · {Number(v.capacityWeightKg)} kg · {v.eligibleCargo.join('/')}{v.status !== 'available' ? ` · ${v.status}` : ''}
              </option>
            ))}
          </select>
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">Driver</span>
          <select value={driver?.crewMemberId || ''} onChange={(e) => setDriver(e.target.value)} className={input}>
            <option value="">— choose —</option>
            {drivers.filter((d) => d.id === driver?.crewMemberId || !usedIds.includes(d.id)).map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
          </select>
        </label>
        <div className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">Helpers / crew</span>
          <div className="flex flex-wrap gap-1">
            {others.map((c) => (
              <span key={c.crewMemberId} className="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-xs">
                {crewName(c.crewMemberId)} ({c.role})
                {!readOnly && <button type="button" onClick={() => removeCrew(c.crewMemberId)} aria-label={`Remove ${crewName(c.crewMemberId)}`} className="text-slate-500 hover:text-red-700">×</button>}
              </span>
            ))}
          </div>
          {!readOnly && (
            <select value="" onChange={(e) => addHelper(e.target.value)} aria-label={`Add helper to ${label}`} className={input}>
              <option value="">+ Add helper…</option>
              {crew.filter((c) => !usedIds.includes(c.id)).map((c) => <option key={c.id} value={c.id}>{c.name} ({c.role})</option>)}
            </select>
          )}
        </div>
        <label className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">Trip date *</span>
          <input type="date" required value={trip.tripDate} onChange={field('tripDate')} className={input} />
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">Shift</span>
          <input value={trip.shift} onChange={field('shift')} maxLength={20} placeholder="e.g. pagi" className={input} />
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">Depart ({PLAN_TIME_ZONE_LABEL})</span>
          <input type="datetime-local" value={trip.depart} className={input}
            onChange={(e) => set({ depart: e.target.value, ...(e.target.value ? { tripDate: e.target.value.slice(0, 10) } : {}) })} />
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">Arrival, last stop ({PLAN_TIME_ZONE_LABEL})</span>
          <input type="datetime-local" value={trip.arrive} onChange={field('arrive')} className={input} />
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">Return to depot ({PLAN_TIME_ZONE_LABEL})</span>
          <input type="datetime-local" value={trip.ret} onChange={field('ret')} className={input} />
        </label>
      </fieldset>

      <div className="mt-5 grid gap-5 border-t border-slate-100 pt-4 md:grid-cols-2">
        <div>
          <h4 className="mb-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">Loading order</h4>
          {trip.shipmentKeys.length === 0 && <p className="text-xs text-slate-500">Nothing on this trip yet — drag a request here.</p>}
          <ol className="space-y-1">
            {trip.shipmentKeys.map((key, i) => (
              <li key={key} className="flex items-center gap-2 rounded-lg bg-slate-50 px-3 py-2 text-xs">
                <span className="w-4 text-slate-400">{i + 1}.</span>
                <span className="font-mono">{jobLabel(key)}</span>
                {!readOnly && onUnload && (
                  <button type="button" onClick={() => onUnload(key)} aria-label={`Unload ${jobLabel(key)} from ${label}`} title="Take off this trip — it goes back to Waiting to be loaded"
                    className="rounded border border-slate-300 bg-white px-1.5 text-xs text-slate-600 hover:text-red-600">Unload</button>
                )}
                {!readOnly && (
                  <span className="ml-auto flex gap-1">
                    <button type="button" onClick={() => set({ shipmentKeys: moveItem(trip.shipmentKeys, i, -1) })} disabled={i === 0} aria-label={`Move job ${i + 1} up`} className="rounded border border-slate-300 bg-white px-1.5 disabled:opacity-30">↑</button>
                    <button type="button" onClick={() => set({ shipmentKeys: moveItem(trip.shipmentKeys, i, 1) })} disabled={i === trip.shipmentKeys.length - 1} aria-label={`Move job ${i + 1} down`} className="rounded border border-slate-300 bg-white px-1.5 disabled:opacity-30">↓</button>
                  </span>
                )}
              </li>
            ))}
          </ol>
        </div>

        <div>
          <div className="mb-1 flex items-center justify-between">
            <h4 className="text-xs font-semibold tracking-wide text-slate-500 uppercase">Route stops</h4>
            {!readOnly && (
              <span className="flex gap-2">
                <button type="button" onClick={() => set({ stops: generateStops(trip, state.shipments, requestsById) })} className="text-xs font-medium text-blue-600 hover:underline" title="Build the stops from the pickup and delivery locations of the shipments">Fill from shipments</button>
                <button type="button" onClick={() => set({ stops: [...trip.stops, { role: 'delivery', label: '', requestLocationId: '', plannedArrivalAt: '' }] })} className="text-xs font-medium text-blue-600 hover:underline">+ Add stop</button>
              </span>
            )}
          </div>
          <ol className="space-y-1">
            {trip.stops.map((stop, i) => (
              <li key={i} className="flex flex-wrap items-center gap-1.5 rounded-lg bg-slate-50 px-3 py-2 text-xs">
                <span className="w-4 text-slate-400">{i + 1}.</span>
                <select value={stop.role} disabled={readOnly} onChange={(e) => setStop(i, { role: e.target.value })} aria-label={`Stop ${i + 1} role`} className="border px-2 py-1">
                  {STOP_ROLES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                </select>
                <input value={stop.label} disabled={readOnly} required maxLength={200} onChange={(e) => setStop(i, { label: e.target.value })} aria-label={`Stop ${i + 1} name`} className="min-w-32 flex-1 border px-2 py-1" />
                <input type="datetime-local" value={stop.plannedArrivalAt} disabled={readOnly} onChange={(e) => setStop(i, { plannedArrivalAt: e.target.value })} aria-label={`Stop ${i + 1} planned arrival`} className="border px-2 py-1" />
                {!readOnly && (
                  <span className="flex gap-1">
                    <button type="button" onClick={() => set({ stops: moveItem(trip.stops, i, -1) })} disabled={i === 0} aria-label={`Move stop ${i + 1} up`} className="rounded border border-slate-300 bg-white px-1.5 disabled:opacity-30">↑</button>
                    <button type="button" onClick={() => set({ stops: moveItem(trip.stops, i, 1) })} disabled={i === trip.stops.length - 1} aria-label={`Move stop ${i + 1} down`} className="rounded border border-slate-300 bg-white px-1.5 disabled:opacity-30">↓</button>
                    <button type="button" onClick={() => set({ stops: trip.stops.filter((_, j) => j !== i) })} aria-label={`Remove stop ${i + 1}`} className="rounded border border-slate-300 bg-white px-1.5 text-red-600">×</button>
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
