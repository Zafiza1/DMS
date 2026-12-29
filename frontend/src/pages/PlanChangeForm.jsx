import { useMutation, useQueries, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { api } from '../api/client'
import Icon from '../components/Icon'
import { ViolationList } from '../components/plan/ConstraintPanel'
import { PLAN_TIME_ZONE_LABEL, readableErrors, toIso, toLocalInput } from '../components/plan/planModel'
import { CHANGEABLE_TRIP_STATUSES, CHANGE_KINDS } from './PlanModel'
import { vehicleType } from '../labels'
import { tr } from '../i18n'

/**
 * Controlled change request for an active plan (T-033 on T-028, FR-017). The planner picks a kind,
 * the trip or shipments it touches and the new values; only what differs is sent, pinned to the
 * plan version on screen. The server dry-runs it: reference problems and constraint errors come back
 * as 422, warnings need acknowledgement, a plan that moved on is a 409.
 */
export default function PlanChangeForm({ plan, vehicles, crew, onDone, onCancel }) {
  const qc = useQueryClient()
  const trips = plan.trips.filter((t) => CHANGEABLE_TRIP_STATUSES.includes(t.status))
  const [kind, setKind] = useState('vehicle')
  const [tripId, setTripId] = useState(trips[0]?.id || '')
  const [reason, setReason] = useState('')
  const [acknowledged, setAcknowledged] = useState(false)
  const trip = trips.find((t) => t.id === tripId)

  const [vehicleId, setVehicleId] = useState(trip?.vehicle?.id || '')
  const [crewRows, setCrewRows] = useState(() => (trip?.crew || []).map((c) => ({ crewMemberId: c.crewMemberId, role: c.role })))
  const [schedule, setSchedule] = useState(() => scheduleOf(trip))
  const [qty, setQty] = useState(() => Object.fromEntries(plan.shipments.filter((s) => s.status === 'pending')
    .map((s) => [s.id, Object.fromEntries((s.plannedQty || []).map((l) => [l.request_item_id, String(Number(l.qty))]))])))

  const chooseTrip = (id) => {
    const next = trips.find((t) => t.id === id)
    setTripId(id)
    setVehicleId(next?.vehicle?.id || '')
    setCrewRows((next?.crew || []).map((c) => ({ crewMemberId: c.crewMemberId, role: c.role })))
    setSchedule(scheduleOf(next))
  }

  // Line descriptions for the quantity form come from the requests themselves.
  const requestIds = [...new Set(plan.shipments.map((s) => s.request.id))]
  const requestQueries = useQueries({
    queries: requestIds.map((id) => ({ queryKey: ['request', id], queryFn: () => api(`/requests/${id}`), enabled: kind === 'qty' })),
  })
  const items = Object.fromEntries(requestQueries.flatMap((q) => q.data?.data?.items || []).map((i) => [i.id, i]))

  const body = () => {
    const base = { kind, reason: reason.trim(), base_version: plan.version, acknowledge_warnings: acknowledged }
    if (kind === 'vehicle') return { ...base, trips: [{ trip_id: tripId, vehicle_id: vehicleId }] }
    if (kind === 'crew') {
      return { ...base, trips: [{ trip_id: tripId, crew: crewRows.filter((c) => c.crewMemberId).map((c) => ({ crew_member_id: c.crewMemberId, role: c.role })) }] }
    }
    if (kind === 'schedule') {
      const before = scheduleOf(trip)
      const entry = { trip_id: tripId }
      if (schedule.tripDate !== before.tripDate) entry.trip_date = schedule.tripDate
      if (schedule.shift !== before.shift) entry.shift = schedule.shift.trim() || null
      for (const [field, key] of [['depart', 'scheduled_depart_at'], ['arrive', 'planned_arrival_at'], ['ret', 'planned_return_at']]) {
        if (schedule[field] !== before[field]) entry[key] = toIso(schedule[field])
      }
      return { ...base, trips: [entry] }
    }
    const original = Object.fromEntries(plan.shipments.map((s) => [s.id, s.plannedQty || []]))
    const shipments = Object.entries(qty)
      .filter(([id, lines]) => original[id].some((l) => Number(lines[l.request_item_id]) !== Number(l.qty)))
      .map(([id, lines]) => ({
        shipment_id: id,
        planned_qty: Object.entries(lines).filter(([, q]) => Number(q) > 0).map(([itemId, q]) => ({ request_item_id: itemId, qty: Number(q) })),
      }))
    return { ...base, shipments }
  }

  const send = useMutation({
    mutationFn: () => api(`/plans/${plan.id}/changes`, { method: 'POST', body: body() }),
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ['plan-changes', plan.id] })
      onDone()
    },
  })
  const validation = send.error?.body?.validation
  const fieldMessages = send.error?.status === 422 && send.error.errors ? readableErrors(send.error.errors) : []
  const onlyWarnings = validation && validation.errors === 0 && validation.warnings > 0

  const drivers = crew.filter((c) => c.role === 'driver')
  const crewName = (id) => crew.find((c) => c.id === id)?.name || tr('anggota kru', 'crew member')
  const input = 'border px-3 py-2'

  return (
    <form onSubmit={(e) => { e.preventDefault(); send.mutate() }} aria-label={tr('Ajukan perubahan', 'Request a change')} className="card space-y-3 p-4 text-sm sm:p-4">
      <h2 className="text-base font-semibold text-slate-900">{tr('Ajukan perubahan untuk', 'Request a change to')} {plan.code} (v{plan.version})</h2>
      <p className="-mt-3 text-sm text-slate-500">{tr(`Rencana tetap seperti sekarang sampai Manajer Distribusi selain Anda menyetujui perubahan; setelah itu menjadi versi ${plan.version + 1}.`, `The plan stays as it is until a Distribution Manager other than you approves the change; it then becomes version ${plan.version + 1}.`)}</p>

      <div className="flex flex-wrap gap-3">
        <label className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">{tr('Apa yang berubah', 'What changes')}</span>
          <select value={kind} onChange={(e) => { setKind(e.target.value); setAcknowledged(false); send.reset() }} className={input}>
            {CHANGE_KINDS.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
          </select>
        </label>
        {kind !== 'qty' && (
          <label className="flex flex-col gap-1">
            <span className="text-xs font-medium text-slate-600">{tr('Perjalanan (belum berangkat)', 'Trip (not started)')}</span>
            <select value={tripId} onChange={(e) => chooseTrip(e.target.value)} className={input}>
              {trips.length === 0 && <option value="">{tr('Tidak ada perjalanan yang dapat diubah', 'No trip can be changed')}</option>}
              {trips.map((t) => <option key={t.id} value={t.id}>{t.code} · {t.vehicle?.plateNo || tr('tanpa kendaraan', 'no vehicle')} · {t.tripDate}</option>)}
            </select>
          </label>
        )}
      </div>

      {kind === 'vehicle' && trip && (
        <label className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">{tr('Kendaraan baru', 'New vehicle')} ({tr('kini', 'now')} {trip.vehicle?.plateNo || tr('tidak ada', 'none')})</span>
          <select value={vehicleId} onChange={(e) => setVehicleId(e.target.value)} required className={input}>
            <option value="">{tr('— pilih —', '— choose —')}</option>
            {vehicles.map((v) => <option key={v.id} value={v.id}>{v.plateNo} · {vehicleType(v.type)} · {Number(v.capacityWeightKg)} kg · {v.eligibleCargo.join('/')}</option>)}
          </select>
        </label>
      )}

      {kind === 'crew' && trip && (
        <fieldset className="space-y-2">
          <legend className="mb-1 text-xs font-medium text-slate-600">{tr(`Kru ${trip.code} setelah perubahan`, `Crew of ${trip.code} after the change`)}</legend>
          <div className="flex items-center gap-2">
            <span className="w-16 text-xs" aria-hidden="true">{tr('Sopir', 'Driver')}</span>
            <select aria-label={tr('Sopir', 'Driver')} value={crewRows.find((c) => c.role === 'driver')?.crewMemberId || ''} className={input}
              onChange={(e) => setCrewRows((rows) => [...(e.target.value ? [{ crewMemberId: e.target.value, role: 'driver' }] : []), ...rows.filter((c) => c.role !== 'driver' && c.crewMemberId !== e.target.value)])}>
              <option value="">{tr('— pilih —', '— choose —')}</option>
              {drivers.map((d) => <option key={d.id} value={d.id}>{d.name}</option>)}
            </select>
          </div>
          <div className="flex flex-wrap items-center gap-1">
            <span className="w-16 text-xs">{tr('Kernet', 'Helpers')}</span>
            {crewRows.filter((c) => c.role !== 'driver').map((c) => (
              <span key={c.crewMemberId} className="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-1 text-xs">
                {crewName(c.crewMemberId)}
                <button type="button" onClick={() => setCrewRows((rows) => rows.filter((x) => x.crewMemberId !== c.crewMemberId))} aria-label={tr(`Hapus ${crewName(c.crewMemberId)}`, `Remove ${crewName(c.crewMemberId)}`)}>×</button>
              </span>
            ))}
            <select value="" aria-label={tr('Tambah kernet', 'Add helper')} className={input}
              onChange={(e) => e.target.value && setCrewRows((rows) => [...rows, { crewMemberId: e.target.value, role: crew.find((c) => c.id === e.target.value)?.role === 'crew' ? 'crew' : 'helper' }])}>
              <option value="">{tr('+ tambah kernet…', '+ add helper…')}</option>
              {crew.filter((c) => c.role !== 'driver' && !crewRows.some((r) => r.crewMemberId === c.id)).map((c) => <option key={c.id} value={c.id}>{c.name} ({c.role})</option>)}
            </select>
          </div>
        </fieldset>
      )}

      {kind === 'schedule' && trip && (
        <div className="grid gap-2 md:grid-cols-3">
          <label className="flex flex-col gap-1"><span className="text-xs font-medium text-slate-600">{tr('Tanggal perjalanan', 'Trip date')}</span>
            <input type="date" value={schedule.tripDate} onChange={(e) => setSchedule((s) => ({ ...s, tripDate: e.target.value }))} className={input} /></label>
          <label className="flex flex-col gap-1"><span className="text-xs font-medium text-slate-600">{tr('Shift', 'Shift')}</span>
            <input value={schedule.shift} maxLength={20} onChange={(e) => setSchedule((s) => ({ ...s, shift: e.target.value }))} className={input} /></label>
          <label className="flex flex-col gap-1"><span className="text-xs font-medium text-slate-600">{tr('Berangkat', 'Depart')} ({PLAN_TIME_ZONE_LABEL})</span>
            <input type="datetime-local" value={schedule.depart} className={input}
              onChange={(e) => setSchedule((s) => ({ ...s, depart: e.target.value, ...(e.target.value ? { tripDate: e.target.value.slice(0, 10) } : {}) }))} /></label>
          <label className="flex flex-col gap-1"><span className="text-xs font-medium text-slate-600">{tr('Tiba', 'Arrival')} ({PLAN_TIME_ZONE_LABEL})</span>
            <input type="datetime-local" value={schedule.arrive} onChange={(e) => setSchedule((s) => ({ ...s, arrive: e.target.value }))} className={input} /></label>
          <label className="flex flex-col gap-1"><span className="text-xs font-medium text-slate-600">{tr('Kembali', 'Return')} ({PLAN_TIME_ZONE_LABEL})</span>
            <input type="datetime-local" value={schedule.ret} onChange={(e) => setSchedule((s) => ({ ...s, ret: e.target.value }))} className={input} /></label>
        </div>
      )}

      {kind === 'qty' && (
        <div className="space-y-1">
          <p className="text-xs text-slate-600">{tr('Setiap baris permintaan tetap harus berjumlah sama dengan jumlah yang diminta di seluruh kirimannya.', 'Each request line must still add up to the requested quantity across its shipments.')}</p>
          {plan.shipments.filter((s) => qty[s.id]).map((s) => (
            <div key={s.id} className="flex flex-wrap items-center gap-2">
              <span className="w-40 font-mono text-xs">{s.code} · {s.request?.code}</span>
              {Object.keys(qty[s.id]).map((itemId) => (
                <label key={itemId} className="flex items-center gap-1 text-xs">
                  {items[itemId] ? `#${items[itemId].lineNo} ${items[itemId].description} (${items[itemId].uom})` : tr('baris', 'line')}
                  <input type="number" min="0" step="any" value={qty[s.id][itemId]} className="w-24 border px-2 py-1"
                    onChange={(e) => setQty((q) => ({ ...q, [s.id]: { ...q[s.id], [itemId]: e.target.value } }))} />
                </label>
              ))}
            </div>
          ))}
        </div>
      )}

      <label className="flex flex-col gap-1">
        <span className="text-xs font-medium text-slate-600">{tr('Alasan * (ditampilkan ke manajer yang menyetujui)', 'Reason * (shown to the approving manager)')}</span>
        <textarea value={reason} onChange={(e) => setReason(e.target.value)} required minLength={5} maxLength={2000} rows={2} className={input} />
      </label>

      {send.error && (
        <div role="alert" className="space-y-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-800">
          <p>{send.error.status === 409 ? tr(`${send.error.message} Muat ulang rencana lalu coba lagi.`, `${send.error.message} Reload the plan and try again.`) : send.error.message}</p>
          {fieldMessages.length > 0 && <ul className="list-disc pl-5">{fieldMessages.map((m, i) => <li key={i}>{m}</li>)}</ul>}
          {validation && <ViolationList violations={validation.violations} />}
        </div>
      )}
      {onlyWarnings && (
        <label className="flex items-start gap-2 rounded-lg bg-amber-50 p-3 text-amber-900">
          <input type="checkbox" checked={acknowledged} onChange={(e) => setAcknowledged(e.target.checked)} className="mt-0.5" />
          {tr(`Saya sudah meninjau ${validation.warnings} peringatan dan tetap mengajukan perubahan.`, `I have reviewed the ${validation.warnings} warning(s) and request the change anyway.`)}
        </label>
      )}

      <div className="flex gap-2 border-t border-slate-100 pt-4">
        <button type="submit" disabled={send.isPending || (kind !== 'qty' && !trip)} className="btn btn-primary">
          <Icon name="send" />{send.isPending ? tr('Mengirim…', 'Sending…') : tr('Kirim permintaan perubahan', 'Send change request')}
        </button>
        <button type="button" onClick={onCancel} className="btn btn-secondary">{tr('Batal', 'Cancel')}</button>
      </div>
    </form>
  )
}

function scheduleOf(trip) {
  return {
    tripDate: trip?.tripDate || '',
    shift: trip?.shift || '',
    depart: toLocalInput(trip?.scheduledDepartAt),
    arrive: toLocalInput(trip?.plannedArrivalAt),
    ret: toLocalInput(trip?.plannedReturnAt),
  }
}
