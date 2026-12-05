import { ViolationList } from './ConstraintPanel'
import { PLAN_TIME_ZONE_LABEL, STOP_ROLES, generateStops, moveItem, tripLoad, violationsFor } from './planModel'

/**
 * One trip of the plan (FR-012/015, SCR-03 "Trips"): vehicle, driver and helpers, schedule, job order
 * and the route's stops. Consolidation happens by assigning several shipments to the same trip.
 */
export default function TripCard({ trip, label, state, requestsById, vehicles, crew, validation, readOnly, onChange, onRemove }) {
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
    const name = key.startsWith('new-') ? 'new shipment' : key
    return `${request?.code || '?'} · ${name}`
  }

  const input = 'rounded border px-2 py-1 disabled:bg-gray-50'

  return (
    <article aria-label={label} data-testid="trip-card" className={`rounded-lg border bg-white p-4 text-sm ${errorCount ? 'border-red-300' : ''}`}>
      <header className="mb-3 flex flex-wrap items-center gap-2">
        <h3 className="font-semibold">{label}</h3>
        {vehicle?.capacityWeightKg && (
          <span className={`text-xs ${vehicle.capacityWeightKg && load.kg > Number(vehicle.capacityWeightKg) ? 'font-semibold text-red-700' : 'text-gray-500'}`}>
            load ≈ {load.kg} / {Number(vehicle.capacityWeightKg)} kg
          </span>
        )}
        {errorCount > 0 && <span className="rounded bg-red-100 px-1.5 text-xs text-red-800">{errorCount} error(s)</span>}
        {!readOnly && (
          <button type="button" onClick={onRemove} aria-label={`Remove ${label}`} className="ml-auto text-xs text-red-700 hover:underline">Remove trip</button>
        )}
      </header>
      <ViolationList violations={issues} compact />

      <fieldset disabled={readOnly} className="mt-2 grid gap-3 md:grid-cols-3">
        <legend className="sr-only">{label} resources and schedule</legend>
        <label className="flex flex-col gap-1 md:col-span-1">
          <span className="text-xs text-gray-500">Vehicle</span>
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
          <span className="text-xs text-gray-500">Driver</span>
          <select value={driver?.crewMemberId || ''} onChange={(e) => setDriver(e.target.value)} className={input}>
            <option value="">— choose —</option>
            {drivers.filter((d) => d.id === driver?.crewMemberId || !usedIds.includes(d.id)).map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
          </select>
        </label>
        <div className="flex flex-col gap-1">
          <span className="text-xs text-gray-500">Helpers / crew</span>
          <div className="flex flex-wrap gap-1">
            {others.map((c) => (
              <span key={c.crewMemberId} className="inline-flex items-center gap-1 rounded bg-gray-100 px-1.5 py-0.5 text-xs">
                {crewName(c.crewMemberId)} ({c.role})
                {!readOnly && <button type="button" onClick={() => removeCrew(c.crewMemberId)} aria-label={`Remove ${crewName(c.crewMemberId)}`} className="text-gray-500 hover:text-red-700">×</button>}
              </span>
            ))}
          </div>
          {!readOnly && (
            <select value="" onChange={(e) => addHelper(e.target.value)} aria-label={`Add helper to ${label}`} className={input}>
              <option value="">+ add helper…</option>
              {crew.filter((c) => !usedIds.includes(c.id)).map((c) => <option key={c.id} value={c.id}>{c.name} ({c.role})</option>)}
            </select>
          )}
        </div>
        <label className="flex flex-col gap-1">
          <span className="text-xs text-gray-500">Trip date *</span>
          <input type="date" required value={trip.tripDate} onChange={field('tripDate')} className={input} />
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs text-gray-500">Shift</span>
          <input value={trip.shift} onChange={field('shift')} maxLength={20} placeholder="e.g. pagi" className={input} />
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs text-gray-500">Depart ({PLAN_TIME_ZONE_LABEL})</span>
          <input type="datetime-local" value={trip.depart} className={input}
            onChange={(e) => set({ depart: e.target.value, ...(e.target.value ? { tripDate: e.target.value.slice(0, 10) } : {}) })} />
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs text-gray-500">Arrival, last stop ({PLAN_TIME_ZONE_LABEL})</span>
          <input type="datetime-local" value={trip.arrive} onChange={field('arrive')} className={input} />
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs text-gray-500">Return to depot ({PLAN_TIME_ZONE_LABEL})</span>
          <input type="datetime-local" value={trip.ret} onChange={field('ret')} className={input} />
        </label>
      </fieldset>

      <div className="mt-4 grid gap-4 md:grid-cols-2">
        <div>
          <h4 className="mb-1 text-xs font-semibold uppercase text-gray-500">Jobs (shipment order)</h4>
          {trip.shipmentKeys.length === 0 && <p className="text-xs text-gray-500">No shipments — assign them in the list above.</p>}
          <ol className="space-y-1">
            {trip.shipmentKeys.map((key, i) => (
              <li key={key} className="flex items-center gap-2 rounded bg-gray-50 px-2 py-1 text-xs">
                <span className="w-4 text-gray-400">{i + 1}.</span>
                <span className="font-mono">{jobLabel(key)}</span>
                {!readOnly && (
                  <span className="ml-auto flex gap-1">
                    <button type="button" onClick={() => set({ shipmentKeys: moveItem(trip.shipmentKeys, i, -1) })} disabled={i === 0} aria-label={`Move job ${i + 1} up`} className="rounded border px-1 disabled:opacity-30">↑</button>
                    <button type="button" onClick={() => set({ shipmentKeys: moveItem(trip.shipmentKeys, i, 1) })} disabled={i === trip.shipmentKeys.length - 1} aria-label={`Move job ${i + 1} down`} className="rounded border px-1 disabled:opacity-30">↓</button>
                  </span>
                )}
              </li>
            ))}
          </ol>
        </div>

        <div>
          <div className="mb-1 flex items-center justify-between">
            <h4 className="text-xs font-semibold uppercase text-gray-500">Route stops</h4>
            {!readOnly && (
              <span className="flex gap-2">
                <button type="button" onClick={() => set({ stops: generateStops(trip, state.shipments, requestsById) })} className="text-xs text-blue-600 hover:underline">From shipments</button>
                <button type="button" onClick={() => set({ stops: [...trip.stops, { role: 'delivery', label: '', requestLocationId: '', plannedArrivalAt: '' }] })} className="text-xs text-blue-600 hover:underline">+ Stop</button>
              </span>
            )}
          </div>
          <ol className="space-y-1">
            {trip.stops.map((stop, i) => (
              <li key={i} className="flex flex-wrap items-center gap-1 rounded bg-gray-50 px-2 py-1 text-xs">
                <span className="w-4 text-gray-400">{i + 1}.</span>
                <select value={stop.role} disabled={readOnly} onChange={(e) => setStop(i, { role: e.target.value })} aria-label={`Stop ${i + 1} role`} className="rounded border px-1 py-0.5 disabled:bg-gray-50">
                  {STOP_ROLES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                </select>
                <input value={stop.label} disabled={readOnly} required maxLength={200} onChange={(e) => setStop(i, { label: e.target.value })} aria-label={`Stop ${i + 1} name`} className="min-w-32 flex-1 rounded border px-1 py-0.5 disabled:bg-gray-50" />
                <input type="datetime-local" value={stop.plannedArrivalAt} disabled={readOnly} onChange={(e) => setStop(i, { plannedArrivalAt: e.target.value })} aria-label={`Stop ${i + 1} planned arrival`} className="rounded border px-1 py-0.5 disabled:bg-gray-50" />
                {!readOnly && (
                  <span className="flex gap-1">
                    <button type="button" onClick={() => set({ stops: moveItem(trip.stops, i, -1) })} disabled={i === 0} aria-label={`Move stop ${i + 1} up`} className="rounded border px-1 disabled:opacity-30">↑</button>
                    <button type="button" onClick={() => set({ stops: moveItem(trip.stops, i, 1) })} disabled={i === trip.stops.length - 1} aria-label={`Move stop ${i + 1} down`} className="rounded border px-1 disabled:opacity-30">↓</button>
                    <button type="button" onClick={() => set({ stops: trip.stops.filter((_, j) => j !== i) })} aria-label={`Remove stop ${i + 1}`} className="rounded border px-1 text-red-700">×</button>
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
