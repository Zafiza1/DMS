import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { api } from '../api/client'
import { useAuth } from '../auth/AuthContext'
import Icon from '../components/Icon'
import { Alert, Loading, PageHeader, StatusBadge } from '../components/ui'
import { CARGO_CLASSES } from '../constants'
import { vehicleStatus } from '../labels'
import {
  FLEET_MAINTAINERS, OWNERSHIP, SETTABLE_STATUSES, VEHICLE_TYPE_SUGGESTIONS,
  fieldErrors, loadErrorMessage, numberOrNull, retryNetworkOnly, splitList,
} from './FleetModel'
import { tr } from '../i18n'

const EMPTY = {
  plateNo: '', type: '', ownership: 'own', capacityWeightKg: '', capacityVolumeM3: '',
  length: '', width: '', height: '', equipment: '', eligibleCargo: ['general'],
}

/** API decimals arrive as strings such as "18.500"; show them as plain numbers (18.5). */
const num = (value) => (value == null || value === '' ? '' : String(Number(value)))

function toForm(v) {
  return {
    plateNo: v.plateNo, type: v.type, ownership: v.ownership,
    capacityWeightKg: num(v.capacityWeightKg), capacityVolumeM3: num(v.capacityVolumeM3),
    length: num(v.capacityDims?.length_m), width: num(v.capacityDims?.width_m), height: num(v.capacityDims?.height_m),
    equipment: (v.equipment || []).join(', '), eligibleCargo: v.eligibleCargo || [],
  }
}

/** Form state → API body (snake_case). Only filled dimensions are sent; none → null. */
function vehicleBody(f) {
  const dims = {}
  for (const [key, value] of [['length_m', f.length], ['width_m', f.width], ['height_m', f.height]]) {
    if (value !== '' && value != null) dims[key] = numberOrNull(value)
  }
  return {
    plate_no: f.plateNo.trim().toUpperCase(),
    type: f.type.trim(),
    ownership: f.ownership,
    capacity_weight_kg: numberOrNull(f.capacityWeightKg),
    capacity_volume_m3: numberOrNull(f.capacityVolumeM3),
    capacity_dims: Object.keys(dims).length ? dims : null,
    equipment: splitList(f.equipment),
    eligible_cargo: f.eligibleCargo,
  }
}

/**
 * Vehicle detail, create and edit (T-031, FR-020/022). Fleet maintainers edit master data and set the
 * status with a note; every reader can check availability for a date and shift (APR-0007 rules).
 */
export default function FleetVehicleForm() {
  const { id } = useParams()
  const creating = !id
  const { can } = useAuth()
  const { data, isLoading, error: loadError } = useQuery({
    queryKey: ['vehicle', id],
    queryFn: () => api(`/vehicles/${id}`),
    enabled: !creating,
    retry: retryNetworkOnly,
  })

  if (creating && !can(...FLEET_MAINTAINERS)) {
    return <NotPermitted back="/fleet/vehicles" label={tr('Kendaraan', 'Vehicles')} what="add vehicles" />
  }
  if (!creating && isLoading) return <Loading />
  if (loadError) return <Alert tone="error" title={tr('Kendaraan tidak dapat dibuka', 'Could not open the vehicle')}>{loadErrorMessage(loadError)}</Alert>

  // Keyed by the record so the form re-initialises when another vehicle is opened.
  return <VehicleEditor key={id || 'new'} vehicle={data?.data} />
}

export function NotPermitted({ back, label, what }) {
  return (
    <div>
      <PageHeader back={{ to: back, label }} title={tr('Tidak diizinkan', 'Not allowed')} />
      <Alert tone="warning" role="alert">{tr(`Hanya koordinator armada atau admin yang dapat ${what}.`, `Only the fleet coordinator or an admin can ${what}.`)}</Alert>
    </div>
  )
}

function VehicleEditor({ vehicle }) {
  const creating = !vehicle
  const { can } = useAuth()
  const canEdit = can(...FLEET_MAINTAINERS)
  const navigate = useNavigate()
  const qc = useQueryClient()
  const [form, setForm] = useState(vehicle ? toForm(vehicle) : EMPTY)
  const [saved, setSaved] = useState(false)

  const set = (key) => (e) => { setSaved(false); setForm((f) => ({ ...f, [key]: e.target.value })) }
  const toggleCargo = (c) => {
    setSaved(false)
    setForm((f) => ({ ...f, eligibleCargo: f.eligibleCargo.includes(c) ? f.eligibleCargo.filter((x) => x !== c) : [...f.eligibleCargo, c] }))
  }

  const save = useMutation({
    mutationFn: () => api(creating ? '/vehicles' : `/vehicles/${vehicle.id}`, { method: creating ? 'POST' : 'PATCH', body: vehicleBody(form) }),
    onSuccess: (res) => {
      qc.invalidateQueries({ queryKey: ['vehicles'] })
      qc.setQueryData(['vehicle', res.data.id], res)
      if (creating) navigate(`/fleet/vehicles/${res.data.id}`, { replace: true })
      else setSaved(true)
    },
  })
  const errors = fieldErrors(save.error)
  const err = (key) => errors[key] && <span className="text-xs font-medium text-red-600">{errors[key]}</span>
  const input = 'border px-3 py-2'

  return (
    <div>
      <PageHeader
        back={vehicle ? { to: `/fleet/vehicles/${vehicle.id}`, label: tr('Detail kendaraan', 'Vehicle detail') } : { to: '/fleet/vehicles', label: tr('Kendaraan', 'Vehicles') }}
        title={creating ? tr('Tambah kendaraan', 'Add vehicle') : <span className="font-mono">{vehicle.plateNo}</span>}
        meta={vehicle && <StatusBadge kind="vehicle" status={vehicle.status} />}
        description={creating ? tr('Daftarkan kendaraan agar perencana dapat menugaskannya ke trip.', 'Register a vehicle so planners can assign it to trips.') : `${vehicle.type} · ${Object.fromEntries(OWNERSHIP)[vehicle.ownership] || vehicle.ownership}`}
      />

      <div className="grid items-start gap-6 lg:grid-cols-3">
        <form
          onSubmit={(e) => { e.preventDefault(); save.mutate() }}
          aria-label={tr('Data master kendaraan', 'Vehicle master data')}
          className="card grid gap-5 p-5 text-sm sm:grid-cols-2 sm:p-6 lg:col-span-2"
        >
          <div className="sm:col-span-2">
            <h2 className="text-base font-semibold text-slate-900">{tr('Rincian kendaraan', 'Vehicle details')}</h2>
            <p className="text-sm text-slate-500">{tr('Kapasitas dan muatan yang diizinkan menentukan muatan yang dapat ditaruh perencana di kendaraan ini.', 'Capacity and allowed cargo decide which loads the planner can put on this vehicle.')}</p>
          </div>
          <fieldset disabled={!canEdit} className="contents">
            <label className="flex flex-col gap-1">
              <span className="text-xs text-gray-500">{tr('Nomor plat *', 'Plate number *')}</span>
              <input value={form.plateNo} onChange={set('plateNo')} required maxLength={15} className={`${input} font-mono uppercase`} />
              {err('plate_no')}
            </label>
            <label className="flex flex-col gap-1">
              <span className="text-xs text-gray-500">{tr('Jenis *', 'Type *')}</span>
              <input value={form.type} onChange={set('type')} required maxLength={40} list="vehicle-types" className={input} />
              <datalist id="vehicle-types">{VEHICLE_TYPE_SUGGESTIONS.map((t) => <option key={t} value={t} />)}</datalist>
              {err('type')}
            </label>
            <label className="flex flex-col gap-1">
              <span className="text-xs text-gray-500">{tr('Kepemilikan *', 'Ownership *')}</span>
              <select value={form.ownership} onChange={set('ownership')} className={input}>
                {OWNERSHIP.map(([v, label]) => <option key={v} value={v}>{label}</option>)}
              </select>
              {err('ownership')}
            </label>
            <label className="flex flex-col gap-1">
              <span className="text-xs text-gray-500">{tr('Kapasitas berat (kg) *', 'Capacity weight (kg) *')}</span>
              <input type="number" min="0.01" step="any" value={form.capacityWeightKg} onChange={set('capacityWeightKg')} required className={input} />
              {err('capacity_weight_kg')}
            </label>
            <label className="flex flex-col gap-1">
              <span className="text-xs text-gray-500">{tr('Kapasitas volume (m³)', 'Capacity volume (m³)')}</span>
              <input type="number" min="0.01" step="any" value={form.capacityVolumeM3} onChange={set('capacityVolumeM3')} className={input} />
              {err('capacity_volume_m3')}
            </label>
            <div className="flex flex-col gap-1">
              <span className="text-xs text-gray-500">Load space L × W × H (m)</span>
              <div className="flex gap-1">
                <input type="number" min="0.01" step="any" aria-label={tr('Panjang (m)', 'Length (m)')} value={form.length} onChange={set('length')} className={`${input} w-full`} />
                <input type="number" min="0.01" step="any" aria-label={tr('Lebar (m)', 'Width (m)')} value={form.width} onChange={set('width')} className={`${input} w-full`} />
                <input type="number" min="0.01" step="any" aria-label={tr('Tinggi (m)', 'Height (m)')} value={form.height} onChange={set('height')} className={`${input} w-full`} />
              </div>
              {err('capacity_dims') || err('capacity_dims.length_m') || err('capacity_dims.width_m') || err('capacity_dims.height_m')}
            </div>
            <label className="flex flex-col gap-1 sm:col-span-2">
              <span className="text-xs text-gray-500">{tr('Perlengkapan (pisahkan dengan koma)', 'Equipment (comma separated)')}</span>
              <input value={form.equipment} onChange={set('equipment')} placeholder={tr('mis. Tail lift, Terpal, APAR', 'e.g. Tail lift, Terpal, APAR')} className={input} />
              {err('equipment')}
            </label>
            <fieldset className="sm:col-span-2">
              <legend className="mb-1 text-xs text-gray-500">{tr('Muatan diizinkan * (minimal satu)', 'Eligible cargo * (at least one)')}</legend>
              <div className="flex flex-wrap gap-3">
                {CARGO_CLASSES.map(([value, label]) => (
                  <label key={value} className="flex items-center gap-1">
                    <input type="checkbox" checked={form.eligibleCargo.includes(value)} onChange={() => toggleCargo(value)} /> {label}
                  </label>
                ))}
              </div>
              {err('eligible_cargo')}
            </fieldset>
          </fieldset>

          {canEdit && (
            <div className="flex flex-wrap items-center gap-3 border-t border-slate-100 pt-4 sm:col-span-2">
              <button type="submit" disabled={save.isPending || form.eligibleCargo.length === 0} className="btn btn-primary">
                <Icon name="save" />{save.isPending ? tr('Menyimpan…', 'Saving…') : creating ? tr('Tambah kendaraan', 'Add vehicle') : tr('Simpan perubahan', 'Save changes')}
              </button>
              {saved && <span role="status" className="inline-flex items-center gap-1 font-medium text-emerald-700"><Icon name="checkCircle" />{tr('Tersimpan', 'Saved')}</span>}
              {save.error && !Object.keys(errors).length && <span role="alert" className="text-red-600">{save.error.message}</span>}
              {save.error && Object.keys(errors).length > 0 && <span role="alert" className="text-red-600">{tr('Perbaiki isian yang ditandai merah.', 'Please fix the fields marked in red.')}</span>}
            </div>
          )}
          {!canEdit && <p className="text-xs text-slate-500 sm:col-span-2"><Icon name="info" className="mr-1 inline size-3.5" />{tr('Hanya-baca — data armada dikelola oleh koordinator armada.', 'Read only — fleet data is maintained by the fleet coordinator.')}</p>}
        </form>

        {vehicle && (
          <div className="flex flex-col gap-4">
            {canEdit && <StatusPanel vehicle={vehicle} onChanged={() => setSaved(false)} />}
            <AvailabilityPanel vehicle={vehicle} />
          </div>
        )}
      </div>
    </div>
  )
}

/** FR-022: set available / maintenance / downtime / retired with a note; `assigned` is system-set. */
function StatusPanel({ vehicle, onChanged }) {
  const qc = useQueryClient()
  const [status, setStatus] = useState(SETTABLE_STATUSES.includes(vehicle.status) ? vehicle.status : 'available')
  const [note, setNote] = useState('')
  const change = useMutation({
    mutationFn: () => api(`/vehicles/${vehicle.id}/status`, { method: 'POST', body: { status, note: note.trim() || null } }),
    onSuccess: (res) => {
      setNote('')
      onChanged()
      qc.setQueryData(['vehicle', vehicle.id], res)
      qc.invalidateQueries({ queryKey: ['vehicles'] })
      qc.removeQueries({ queryKey: ['vehicle-availability', vehicle.id] }) // status decides availability
    },
  })

  return (
    <section aria-labelledby="status-heading" className="card p-5 text-sm">
      <h3 id="status-heading" className="font-semibold text-slate-900">{tr('Ubah status', 'Change status')}</h3>
      <p className="mb-3 text-xs text-slate-500">{tr('Kendaraan yang sedang perawatan, downtime, atau pensiun tidak dapat dimasukkan ke trip.', 'Vehicles in maintenance, downtime or retired cannot be put on trips.')}</p>
      {vehicle.status === 'assigned' && <Alert tone="info" className="mb-3">{tr('Sedang ditugaskan ke trip (diatur sistem).', 'Currently assigned to trips (set by the system).')}</Alert>}
      <label className="mb-3 flex flex-col gap-1">
        <span className="text-xs font-medium text-slate-600">{tr('Status baru', 'New status')}</span>
        <select value={status} onChange={(e) => setStatus(e.target.value)} className="border px-3 py-2">
          {SETTABLE_STATUSES.map((s) => <option key={s} value={s}>{vehicleStatus(s).label}</option>)}
        </select>
      </label>
      <label className="mb-3 flex flex-col gap-1">
        <span className="text-xs font-medium text-slate-600">{tr('Catatan', 'Note')}</span>
        <textarea value={note} onChange={(e) => setNote(e.target.value)} maxLength={500} rows={2} placeholder={tr('Alasan, bengkel, perkiraan kembali…', 'Reason, workshop, expected return…')} className="border px-3 py-2" />
      </label>
      <button type="button" onClick={() => change.mutate()} disabled={change.isPending || status === vehicle.status} className="btn btn-secondary w-full">
        {change.isPending ? 'Updating…' : tr('Perbarui status', 'Update status')}
      </button>
      {change.error && <p role="alert" className="mt-2 text-red-600">{change.error.message}</p>}
      {change.isSuccess && <p role="status" className="mt-2 font-medium text-emerald-700">{tr('Status diperbarui', 'Status updated')}</p>}
    </section>
  )
}

/** GET /vehicles/{id}/availability: committed bookings block; draft-plan bookings are tentative (APR-0007). */
function AvailabilityPanel({ vehicle }) {
  const [date, setDate] = useState(() => new Date().toLocaleDateString('en-CA'))
  const [shift, setShift] = useState('')
  const [asked, setAsked] = useState(null)
  const { data, isFetching, error } = useQuery({
    // `asked.at` makes every Check a fresh question instead of a cached answer.
    queryKey: ['vehicle-availability', vehicle.id, asked?.date, asked?.shift, asked?.at],
    queryFn: () => api(`/vehicles/${vehicle.id}/availability?${new URLSearchParams({ date: asked.date, ...(asked.shift ? { shift: asked.shift } : {}) })}`),
    enabled: Boolean(asked),
    retry: false,
  })
  const result = data?.data

  return (
    <section aria-labelledby="availability-heading" className="card p-5 text-sm">
      <h3 id="availability-heading" className="font-semibold text-slate-900">{tr('Cek ketersediaan', 'Check availability')}</h3>
      <p className="mb-3 text-xs text-slate-500">{tr('Apakah kendaraan ini bebas pada hari tertentu? Pemesanan di rencana yang disetujui memblokirnya; draf bersifat sementara.', 'Is this vehicle free on a given day? Bookings in approved plans block it; drafts are tentative.')}</p>
      <form onSubmit={(e) => { e.preventDefault(); setAsked({ date, shift: shift.trim(), at: Date.now() }) }} className="mb-3 flex flex-wrap items-end gap-2">
        <label className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">{tr('Tanggal', 'Date')}</span>
          <input type="date" required value={date} onChange={(e) => setDate(e.target.value)} className="border px-3 py-2" />
        </label>
        <label className="flex flex-col gap-1">
          <span className="text-xs font-medium text-slate-600">{tr('Shift (opsional)', 'Shift (optional)')}</span>
          <input value={shift} onChange={(e) => setShift(e.target.value)} placeholder={tr('mis. pagi', 'e.g. pagi')} maxLength={20} className="w-28 border px-3 py-2" />
        </label>
        <button type="submit" className="btn btn-secondary">{tr('Cek', 'Check')}</button>
      </form>
      <p aria-live="polite" className="sr-only">{isFetching ? tr('Mengecek ketersediaan', 'Checking availability') : result ? (result.available ? tr('Tersedia', 'Available') : tr('Tidak tersedia', 'Not available')) : ''}</p>
      {isFetching && <p className="text-gray-500">{tr('Mengecek…', 'Checking…')}</p>}
      {error && <p role="alert" className="text-red-600">{error.message}</p>}
      {result && !isFetching && (
        <div>
          <p className={`mb-2 font-medium ${result.available ? 'text-green-700' : 'text-red-700'}`}>
            {result.available ? tr('Tersedia', 'Available') : tr('Tidak tersedia', 'Not available')} on {result.date}{result.shift ? ` (${result.shift})` : ''}
            {!['available', 'assigned'].includes(result.vehicleStatus) && tr(` — kendaraan berstatus ${result.vehicleStatus}`, ` — vehicle is ${result.vehicleStatus}`)}
          </p>
          {result.conflicts.length > 0 && (
            <ul className="space-y-1">
              {result.conflicts.map((c) => (
                <li key={c.tripId} className="rounded bg-gray-50 px-2 py-1 text-xs">
                  <span className="font-mono">{c.tripCode}</span> in <span className="font-mono">{c.planCode}</span> ({(c.planStatus || tr('tanpa rencana', 'no plan')).replace('_', ' ')})
                  {c.shift && `, shift ${c.shift}`}
                  <span className={`ml-1 rounded px-1 ${c.committed ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-800'}`}>{c.committed ? 'booked' : tr('sementara (draf)', 'tentative (draft)')}</span>
                </li>
              ))}
            </ul>
          )}
        </div>
      )}
    </section>
  )
}
