import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { api } from '../api/client'
import { CARGO_CLASSES } from '../constants'

const EMPTY_ITEM = { direction: 'outbound', description: '', qty: '', uom: '', cargo_class: 'general' }
const emptyLocation = (seq, role) => ({ seq, role, location_name: '', address: '', contact_name: '', contact_phone: '', time_window_start: '', time_window_end: '' })

const EMPTY = {
  request_type_id: '', business_ref_type: '', business_ref_no: '',
  priority: 'normal', is_emergency: false, emergency_reason: '', needed_by: '',
  description: '', special_requirements: '',
  items: [EMPTY_ITEM],
  locations: [emptyLocation(1, 'pickup'), emptyLocation(2, 'delivery')],
}

export default function RequestForm() {
  const navigate = useNavigate()
  const qc = useQueryClient()
  const [form, setForm] = useState(EMPTY)
  const [errors, setErrors] = useState({})

  const { data: types } = useQuery({
    queryKey: ['request-types'],
    queryFn: () => api('/request-types'),
  })

  const create = useMutation({
    mutationFn: (payload) => api('/requests', { method: 'POST', body: payload }),
    onSuccess: (d) => {
      qc.invalidateQueries({ queryKey: ['requests'] })
      navigate(`/requests/${d.data.id}`)
    },
    onError: (e) => setErrors(e.errors || { _form: [e.message] }),
  })

  const set = (path, value) => {
    setForm((f) => {
      const next = structuredClone(f)
      const keys = path.split('.')
      let obj = next
      for (let i = 0; i < keys.length - 1; i++) obj = obj[keys[i]]
      obj[keys.at(-1)] = value
      return next
    })
  }

  const addLocation = () => setForm((f) => ({
    ...f,
    locations: [...f.locations, emptyLocation(f.locations.length + 1, 'delivery')],
  }))

  const removeLocation = (i) => setForm((f) => ({
    ...f,
    locations: f.locations.filter((_, idx) => idx !== i).map((l, idx) => ({ ...l, seq: idx + 1 })),
  }))

  const submit = (e) => {
    e.preventDefault()
    setErrors({})
    create.mutate({
      ...form,
      needed_by: form.needed_by || null,
      emergency_reason: form.is_emergency ? form.emergency_reason : null,
      items: form.items.filter((i) => i.description),
      locations: form.locations.filter((l) => l.location_name).map((l) => ({
        ...l,
        time_window_start: l.time_window_start || null,
        time_window_end: l.time_window_end || null,
      })),
    })
  }

  const input = 'w-full rounded border px-3 py-1.5 text-sm'
  const label = 'mb-1 block text-sm font-medium text-gray-700'

  return (
    <form onSubmit={submit} className="mx-auto max-w-3xl">
      <h1 className="mb-4 text-xl font-bold">New Distribution Request</h1>
      {errors._form && <div className="mb-4 rounded bg-red-50 p-2 text-sm text-red-700">{errors._form}</div>}

      <div className="grid grid-cols-2 gap-4 rounded-lg border bg-white p-4">
        <div>
          <label className={label}>Request type *</label>
          <select className={input} value={form.request_type_id} onChange={(e) => set('request_type_id', e.target.value)} required>
            <option value="">Select…</option>
            {(types || []).map((t) => <option key={t.id} value={t.id}>{t.code} — {t.name}</option>)}
          </select>
        </div>
        <div>
          <label className={label}>Requested priority *</label>
          <select className={input} value={form.priority} onChange={(e) => set('priority', e.target.value)}>
            {['low', 'normal', 'high', 'urgent'].map((p) => <option key={p}>{p}</option>)}
          </select>
        </div>
        <div>
          <label className={label}>Business ref type</label>
          <input className={input} value={form.business_ref_type} onChange={(e) => set('business_ref_type', e.target.value)} placeholder="SO / PO / ..." />
        </div>
        <div>
          <label className={label}>Business ref no</label>
          <input className={input} value={form.business_ref_no} onChange={(e) => set('business_ref_no', e.target.value)} />
        </div>
        <div>
          <label className={label}>Needed by</label>
          <input type="datetime-local" className={input} value={form.needed_by} onChange={(e) => set('needed_by', e.target.value)} />
        </div>
        <div className="flex items-end gap-2 pb-1">
          <label className="flex items-center gap-2 text-sm">
            <input type="checkbox" checked={form.is_emergency} onChange={(e) => set('is_emergency', e.target.checked)} />
            Emergency
          </label>
        </div>
        {form.is_emergency && (
          <div className="col-span-2">
            <label className={label}>Emergency reason *</label>
            <textarea className={input} rows={2} required value={form.emergency_reason}
              onChange={(e) => set('emergency_reason', e.target.value)}
              placeholder="Why this cannot follow the normal flow — approved by the Distribution Manager" />
            {errors.emergency_reason && <p className="mt-1 text-xs text-red-600">{errors.emergency_reason}</p>}
          </div>
        )}
        <div className="col-span-2">
          <label className={label}>Description</label>
          <textarea className={input} rows={2} value={form.description} onChange={(e) => set('description', e.target.value)} />
        </div>
        <div className="col-span-2">
          <label className={label}>Special requirements</label>
          <textarea className={input} rows={2} value={form.special_requirements} onChange={(e) => set('special_requirements', e.target.value)} placeholder="Vehicle type, equipment, access notes…" />
        </div>
      </div>

      <div className="mt-4 rounded-lg border bg-white p-4">
        <h2 className="mb-2 font-semibold">Cargo / Activity</h2>
        {form.items.map((item, i) => (
          <div key={i} className="mb-2 grid grid-cols-12 gap-2">
            <select className={`${input} col-span-2`} value={item.direction} onChange={(e) => set(`items.${i}.direction`, e.target.value)}>
              {['outbound', 'inbound', 'transfer', 'service'].map((d) => <option key={d}>{d}</option>)}
            </select>
            <input className={`${input} col-span-3`} placeholder="Description *" value={item.description}
              onChange={(e) => set(`items.${i}.description`, e.target.value)} />
            <input className={`${input} col-span-1`} type="number" min="0" step="any" placeholder="Qty" value={item.qty}
              onChange={(e) => set(`items.${i}.qty`, e.target.value)} />
            <input className={`${input} col-span-2`} placeholder="UoM" value={item.uom}
              onChange={(e) => set(`items.${i}.uom`, e.target.value)} />
            <select className={`${input} col-span-3`} aria-label="Cargo class" value={item.cargo_class}
              onChange={(e) => set(`items.${i}.cargo_class`, e.target.value)}>
              {CARGO_CLASSES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
            </select>
            <button type="button" className="col-span-1 text-sm text-red-500" onClick={() => setForm((f) => ({ ...f, items: f.items.filter((_, idx) => idx !== i) }))}>Remove</button>
          </div>
        ))}
        <button type="button" className="text-sm text-blue-600" onClick={() => setForm((f) => ({ ...f, items: [...f.items, EMPTY_ITEM] }))}>
          + Add item
        </button>
      </div>

      <div className="mt-4 rounded-lg border bg-white p-4">
        <h2 className="mb-2 font-semibold">Locations (pickup → delivery…)</h2>
        {form.locations.map((loc, i) => (
          <div key={i} className="mb-3 rounded border p-3">
            <div className="mb-2 grid grid-cols-12 gap-2">
              <select className={`${input} col-span-2`} value={loc.role} onChange={(e) => set(`locations.${i}.role`, e.target.value)}>
                {['pickup', 'delivery', 'service_point', 'return'].map((r) => <option key={r}>{r}</option>)}
              </select>
              <input className={`${input} col-span-4`} placeholder="Location name *" value={loc.location_name}
                onChange={(e) => set(`locations.${i}.location_name`, e.target.value)} />
              <input className={`${input} col-span-3`} placeholder="Address" value={loc.address}
                onChange={(e) => set(`locations.${i}.address`, e.target.value)} />
              <input className={`${input} col-span-3`} placeholder="Contact phone" value={loc.contact_phone}
                onChange={(e) => set(`locations.${i}.contact_phone`, e.target.value)} />
            </div>
            <div className="grid grid-cols-12 gap-2">
              <input className={`${input} col-span-4`} placeholder="Contact name" value={loc.contact_name}
                onChange={(e) => set(`locations.${i}.contact_name`, e.target.value)} />
              <label className="col-span-2 self-center text-right text-xs text-gray-500">Time window</label>
              <input type="time" aria-label="Time window start" className={`${input} col-span-2`} value={loc.time_window_start}
                onChange={(e) => set(`locations.${i}.time_window_start`, e.target.value)} />
              <input type="time" aria-label="Time window end" className={`${input} col-span-2`} value={loc.time_window_end}
                onChange={(e) => set(`locations.${i}.time_window_end`, e.target.value)} />
              {form.locations.length > 2 && (
                <button type="button" className="col-span-2 text-sm text-red-500" onClick={() => removeLocation(i)}>Remove</button>
              )}
            </div>
          </div>
        ))}
        <button type="button" className="text-sm text-blue-600" onClick={addLocation}>+ Add location</button>
      </div>

      <div className="mt-6 flex gap-3">
        <button disabled={create.isPending} className="rounded bg-blue-600 px-5 py-2 font-medium text-white hover:bg-blue-700 disabled:opacity-50">
          {create.isPending ? 'Submitting…' : 'Submit Request'}
        </button>
        <button type="button" onClick={() => navigate(-1)} className="rounded border px-5 py-2">Cancel</button>
      </div>
    </form>
  )
}
