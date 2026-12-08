import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useEffect, useState } from 'react'
import { useNavigate, useParams } from 'react-router-dom'
import { api } from '../api/client'
import Icon from '../components/Icon'
import { Alert, Card, PageHeader } from '../components/ui'
import { CARGO_CLASSES } from '../constants'
import { DIRECTIONS, LOCATION_ROLES, PRIORITY } from '../labels'

const EMPTY_ITEM = { direction: 'outbound', description: '', qty: '', uom: '', weight_kg: '', volume_m3: '', cargo_class: 'general' }
const emptyLocation = (seq, role) => ({ seq, role, location_name: '', address: '', contact_name: '', contact_phone: '', time_window_start: '', time_window_end: '' })

const EMPTY = {
  request_type_id: '', business_ref_type: '', business_ref_no: '',
  priority: 'normal', is_emergency: false, emergency_reason: '', needed_by: '',
  description: '', special_requirements: '',
  items: [EMPTY_ITEM],
  locations: [emptyLocation(1, 'pickup'), emptyLocation(2, 'delivery')],
}

const PRIORITY_HINTS = {
  low: 'Can wait; planned when there is room.',
  normal: 'Planned in the usual order.',
  high: 'Planned before normal requests.',
  urgent: 'Needed as soon as possible.',
}

// datetime-local needs local time, the API returns UTC ISO 8601.
const toLocalInput = (iso) => {
  const d = new Date(iso)
  return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 16)
}

// Map an API resource (camelCase) back to the form's request payload (snake_case).
const toForm = (r) => ({
  request_type_id: r.type?.id || '',
  business_ref_type: r.businessRef?.type || '',
  business_ref_no: r.businessRef?.no || '',
  priority: r.requestedPriority || r.priority,
  is_emergency: r.isEmergency,
  emergency_reason: r.emergencyReason || '',
  needed_by: r.neededBy ? toLocalInput(r.neededBy) : '',
  description: r.description || '',
  special_requirements: r.specialRequirements || '',
  items: (r.items || []).map((i) => ({
    direction: i.direction, description: i.description, qty: i.qty ?? '', uom: i.uom || '',
    weight_kg: i.weightKg != null ? String(Number(i.weightKg)) : '', volume_m3: i.volumeM3 != null ? String(Number(i.volumeM3)) : '',
    cargo_class: i.cargoClass || 'general',
  })),
  locations: (r.locations || []).map((l) => ({
    seq: l.seq, role: l.role, location_name: l.locationName, address: l.address || '', contact_name: l.contactName || '',
    contact_phone: l.contactPhone || '', time_window_start: l.timeWindowStart || '', time_window_end: l.timeWindowEnd || '',
  })),
})

/** "items.0.qty" → "Cargo line 1 · qty" so the error list points at what to fix. */
function fieldName(key) {
  const [group, index, field] = key.split('.')
  if (group === 'items' && index != null) return `Cargo line ${Number(index) + 1}${field ? ` · ${field.replace(/_/g, ' ')}` : ''}`
  if (group === 'locations' && index != null) return `Stop ${Number(index) + 1}${field ? ` · ${field.replace(/_/g, ' ')}` : ''}`
  return key.replace(/_/g, ' ')
}

function Section({ step, title, description, children, actions }) {
  return (
    <Card bodyClassName="p-5 sm:p-6">
      <div className="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div className="flex gap-3">
          <span className="flex size-7 shrink-0 items-center justify-center rounded-full bg-blue-50 text-sm font-semibold text-blue-700">{step}</span>
          <div>
            <h2 className="font-semibold text-slate-900">{title}</h2>
            {description && <p className="mt-0.5 text-sm text-slate-500">{description}</p>}
          </div>
        </div>
        {actions}
      </div>
      {children}
    </Card>
  )
}

export default function RequestForm() {
  const { id } = useParams()
  const isEdit = Boolean(id)
  const navigate = useNavigate()
  const qc = useQueryClient()
  const [form, setForm] = useState(EMPTY)
  const [errors, setErrors] = useState({})

  const { data: types } = useQuery({
    queryKey: ['request-types'],
    queryFn: () => api('/request-types'),
  })

  const { data: existing } = useQuery({
    queryKey: ['request', id],
    queryFn: () => api(`/requests/${id}`),
    enabled: isEdit,
  })

  useEffect(() => {
    // One-time load of the request being revised into the form.
    // eslint-disable-next-line react-hooks/set-state-in-effect
    if (existing?.data) setForm(toForm(existing.data))
  }, [existing])

  const create = useMutation({
    // Edit = revise (PATCH) then resubmit; type and emergency flag are fixed after creation.
    mutationFn: async (payload) => {
      if (!isEdit) return api('/requests', { method: 'POST', body: payload })
      const { request_type_id: _type, is_emergency: _flag, emergency_reason: _reason, ...changes } = payload
      await api(`/requests/${id}`, { method: 'PATCH', body: changes })
      return api(`/requests/${id}/submit`, { method: 'POST' })
    },
    onSuccess: (d) => {
      qc.invalidateQueries({ queryKey: ['requests'] })
      qc.invalidateQueries({ queryKey: ['request', d.data.id] })
      navigate(`/requests/${d.data.id}`)
    },
    onError: (e) => {
      setErrors(e.errors || { _form: [e.message] })
      window.scrollTo({ top: 0, behavior: 'smooth' })
    },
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
      items: form.items.filter((i) => i.description).map((i) => ({ ...i, weight_kg: i.weight_kg === '' ? null : i.weight_kg, volume_m3: i.volume_m3 === '' ? null : i.volume_m3 })),
      locations: form.locations.filter((l) => l.location_name).map((l) => ({
        ...l,
        time_window_start: l.time_window_start || null,
        time_window_end: l.time_window_end || null,
      })),
    })
  }

  const refRequired = Boolean((types || []).find((t) => t.id === form.request_type_id)?.requires_business_ref)
  const fieldError = (key) => errors[key] && <p className="field-error">{[].concat(errors[key]).join(' ')}</p>
  const invalid = (key) => (errors[key] ? 'border-red-400' : '')

  return (
    <form onSubmit={submit} className="mx-auto max-w-4xl">
      <PageHeader
        back={{ to: isEdit ? `/requests/${id}` : '/requests', label: isEdit ? 'Back to request' : 'My requests' }}
        title={isEdit ? `Revise ${existing?.data?.code || 'request'}` : 'New distribution request'}
        description={isEdit
          ? 'Correct what the reviewer asked for, then save — the request goes back for approval.'
          : 'Tell Distribution what needs to move, where and by when. Your department head approves the request first; then Distribution plans the trip.'}
      />

      {Object.keys(errors).length > 0 && (
        <Alert tone="error" title="The request could not be submitted" className="mb-5">
          <ul className="list-disc space-y-0.5 pl-4">
            {Object.entries(errors).map(([field, msgs]) => (
              <li key={field}>{field === '_form' ? '' : <b>{fieldName(field)}: </b>}{[].concat(msgs).join(' ')}</li>
            ))}
          </ul>
        </Alert>
      )}

      <div className="space-y-5">
        <Section step={1} title="What do you need?" description="The kind of request, how urgent it is and when it must be done.">
          <div className="grid gap-5 sm:grid-cols-2">
            <div>
              <label htmlFor="request_type" className="field-label">Request type <span className="text-red-600">*</span></label>
              <select id="request_type" className={`input ${invalid('request_type_id')}`} value={form.request_type_id} onChange={(e) => set('request_type_id', e.target.value)} required disabled={isEdit}>
                <option value="">Choose a type…</option>
                {(types || []).map((t) => <option key={t.id} value={t.id}>{t.name} ({t.code})</option>)}
              </select>
              {isEdit && <p className="field-hint">The type cannot be changed after creation.</p>}
              {fieldError('request_type_id')}
            </div>
            <div>
              <label htmlFor="needed_by" className="field-label">Needed by</label>
              <input id="needed_by" type="datetime-local" className={`input ${invalid('needed_by')}`} value={form.needed_by} onChange={(e) => set('needed_by', e.target.value)} />
              <p className="field-hint">The latest date and time the delivery must arrive.</p>
              {fieldError('needed_by')}
            </div>
            <fieldset className="sm:col-span-2">
              <legend className="field-label">Priority <span className="text-red-600">*</span></legend>
              <div className="grid gap-2 sm:grid-cols-4">
                {['low', 'normal', 'high', 'urgent'].map((p) => (
                  <label key={p} className={`flex cursor-pointer flex-col rounded-lg border p-3 text-sm transition-colors ${
                    form.priority === p ? 'border-blue-500 bg-blue-50 ring-1 ring-blue-500' : 'border-slate-200 hover:border-slate-300'}`}>
                    <span className="flex items-center gap-2 font-medium text-slate-900">
                      <input type="radio" name="priority" value={p} checked={form.priority === p} onChange={() => set('priority', p)} />
                      {PRIORITY[p].label}
                    </span>
                    <span className="mt-1 text-xs text-slate-500">{PRIORITY_HINTS[p]}</span>
                  </label>
                ))}
              </div>
              <p className="field-hint">Distribution confirms the final priority when it reviews the request.</p>
            </fieldset>
            <div className="sm:col-span-2">
              <label className={`flex items-start gap-3 rounded-lg border p-3 text-sm ${form.is_emergency ? 'border-red-300 bg-red-50' : 'border-slate-200'}`}>
                <input type="checkbox" className="mt-0.5" checked={form.is_emergency} disabled={isEdit} onChange={(e) => set('is_emergency', e.target.checked)} />
                <span>
                  <span className="font-medium text-slate-900">This is an emergency</span>
                  <span className="block text-xs text-slate-500">Only for situations that cannot follow the normal flow. The Distribution Manager must approve emergencies.</span>
                </span>
              </label>
              {form.is_emergency && (
                <div className="mt-3">
                  <label htmlFor="emergency_reason" className="field-label">Why is this an emergency? <span className="text-red-600">*</span></label>
                  <textarea id="emergency_reason" className={`input ${invalid('emergency_reason')}`} rows={2} required disabled={isEdit} value={form.emergency_reason}
                    onChange={(e) => set('emergency_reason', e.target.value)}
                    placeholder="e.g. Gas supply for the hospital runs out tonight" />
                  {fieldError('emergency_reason')}
                </div>
              )}
            </div>
          </div>
        </Section>

        <Section step={2} title="Details" description="References and anything the planner and driver should know.">
          <div className="grid gap-5 sm:grid-cols-2">
            <div>
              <label htmlFor="ref_type" className="field-label">Reference document</label>
              <input id="ref_type" className="input" value={form.business_ref_type} onChange={(e) => set('business_ref_type', e.target.value)} placeholder="e.g. SO, PO, DO" />
            </div>
            <div>
              <label htmlFor="ref_no" className="field-label">Reference number{refRequired && <span className="text-red-600"> *</span>}</label>
              <input id="ref_no" className={`input ${invalid('business_ref_no')}`} required={refRequired} value={form.business_ref_no} onChange={(e) => set('business_ref_no', e.target.value)} placeholder="e.g. SO-2026-0012" />
              {refRequired && <p className="field-hint">Required for this request type.</p>}
              {fieldError('business_ref_no')}
            </div>
            <div className="sm:col-span-2">
              <label htmlFor="description" className="field-label">Description</label>
              <textarea id="description" className="input" rows={2} value={form.description} onChange={(e) => set('description', e.target.value)} placeholder="What is this delivery for?" />
            </div>
            <div className="sm:col-span-2">
              <label htmlFor="special" className="field-label">Special requirements</label>
              <textarea id="special" className="input" rows={2} value={form.special_requirements} onChange={(e) => set('special_requirements', e.target.value)} placeholder="Vehicle type, equipment, site access, safety notes…" />
            </div>
          </div>
        </Section>

        <Section step={3} title="Cargo" description="Each line is one kind of goods or activity. Weight and volume are totals for the whole line — the planner needs the weight to choose a vehicle that can carry it.">
          <div className="hidden grid-cols-12 gap-3 px-1 pb-2 text-xs font-medium text-slate-500 md:grid">
            <span className="col-span-2">Direction</span>
            <span className="col-span-3">Description *</span>
            <span className="col-span-1">Qty</span>
            <span className="col-span-1">Unit</span>
            <span className="col-span-1">Weight (kg)</span>
            <span className="col-span-1">Vol. (m³)</span>
            <span className="col-span-2">Cargo class</span>
          </div>
          <div className="space-y-3">
            {form.items.map((item, i) => (
              <div key={i} className="grid grid-cols-2 gap-3 rounded-lg border border-slate-200 bg-slate-50/60 p-3 md:grid-cols-12 md:border-0 md:bg-transparent md:p-0">
                <select aria-label={`Line ${i + 1} direction`} className="input md:col-span-2" value={item.direction} onChange={(e) => set(`items.${i}.direction`, e.target.value)}>
                  {DIRECTIONS.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                </select>
                <input aria-label={`Line ${i + 1} description`} className={`input md:col-span-3 ${invalid(`items.${i}.description`)}`} placeholder="e.g. Oxygen cylinder 6 m³" value={item.description}
                  onChange={(e) => set(`items.${i}.description`, e.target.value)} />
                <input aria-label={`Line ${i + 1} quantity`} className={`input md:col-span-1 ${invalid(`items.${i}.qty`)}`} type="number" min="0" step="any" placeholder="0" value={item.qty}
                  onChange={(e) => set(`items.${i}.qty`, e.target.value)} />
                <input aria-label={`Line ${i + 1} unit`} className="input md:col-span-1" placeholder="tabung" value={item.uom}
                  onChange={(e) => set(`items.${i}.uom`, e.target.value)} />
                <input aria-label={`Line ${i + 1} total weight in kg`} className={`input md:col-span-1 ${invalid(`items.${i}.weight_kg`)}`} type="number" min="0" step="any" placeholder="kg" value={item.weight_kg}
                  onChange={(e) => set(`items.${i}.weight_kg`, e.target.value)} />
                <input aria-label={`Line ${i + 1} total volume in cubic metres`} className={`input md:col-span-1 ${invalid(`items.${i}.volume_m3`)}`} type="number" min="0" step="any" placeholder="m³" value={item.volume_m3}
                  onChange={(e) => set(`items.${i}.volume_m3`, e.target.value)} />
                <select aria-label={`Line ${i + 1} cargo class`} className="input md:col-span-2" value={item.cargo_class}
                  onChange={(e) => set(`items.${i}.cargo_class`, e.target.value)}>
                  {CARGO_CLASSES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                </select>
                <div className="flex items-center justify-end md:col-span-1">
                  <button type="button" disabled={form.items.length === 1} aria-label={`Remove line ${i + 1}`} title="Remove line"
                    onClick={() => setForm((f) => ({ ...f, items: f.items.filter((_, idx) => idx !== i) }))} className="btn btn-ghost btn-sm text-slate-400 hover:text-red-600">
                    <Icon name="trash" className="size-4" />
                  </button>
                </div>
              </div>
            ))}
          </div>
          <button type="button" className="btn btn-secondary btn-sm mt-4" onClick={() => setForm((f) => ({ ...f, items: [...f.items, EMPTY_ITEM] }))}>
            <Icon name="plus" className="size-3.5" />Add cargo line
          </button>
        </Section>

        <Section step={4} title="Route" description="Where the goods are picked up and where they go, in order. Add a stop for every extra drop-off.">
          <ol className="space-y-3">
            {form.locations.map((loc, i) => (
              <li key={i} className="relative rounded-lg border border-slate-200 p-4">
                <div className="mb-3 flex items-center gap-2">
                  <span className="flex size-6 items-center justify-center rounded-full bg-slate-800 text-xs font-semibold text-white">{i + 1}</span>
                  <select aria-label={`Stop ${i + 1} type`} className="rounded-md border px-2 py-1 text-sm font-medium" value={loc.role} onChange={(e) => set(`locations.${i}.role`, e.target.value)}>
                    {LOCATION_ROLES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                  </select>
                  {form.locations.length > 2 && (
                    <button type="button" className="btn btn-ghost btn-sm ml-auto text-slate-400 hover:text-red-600" onClick={() => removeLocation(i)} aria-label={`Remove stop ${i + 1}`}>
                      <Icon name="trash" className="size-4" />Remove
                    </button>
                  )}
                </div>
                <div className="grid gap-3 sm:grid-cols-2">
                  <div>
                    <label htmlFor={`loc-name-${i}`} className="field-label text-xs">Location name *</label>
                    <input id={`loc-name-${i}`} className={`input ${invalid(`locations.${i}.location_name`)}`} placeholder="e.g. Gudang Gresik" value={loc.location_name}
                      onChange={(e) => set(`locations.${i}.location_name`, e.target.value)} />
                  </div>
                  <div>
                    <label htmlFor={`loc-address-${i}`} className="field-label text-xs">Address</label>
                    <input id={`loc-address-${i}`} className="input" placeholder="Street, city" value={loc.address}
                      onChange={(e) => set(`locations.${i}.address`, e.target.value)} />
                  </div>
                  <div>
                    <label htmlFor={`loc-contact-${i}`} className="field-label text-xs">Contact person</label>
                    <input id={`loc-contact-${i}`} className="input" value={loc.contact_name}
                      onChange={(e) => set(`locations.${i}.contact_name`, e.target.value)} />
                  </div>
                  <div>
                    <label htmlFor={`loc-phone-${i}`} className="field-label text-xs">Contact phone</label>
                    <input id={`loc-phone-${i}`} type="tel" className="input" placeholder="08…" value={loc.contact_phone}
                      onChange={(e) => set(`locations.${i}.contact_phone`, e.target.value)} />
                  </div>
                  <div className="sm:col-span-2">
                    <span className="field-label text-xs">Opening hours (optional)</span>
                    <div className="flex items-center gap-2">
                      <input type="time" aria-label={`Stop ${i + 1} opens at`} className="input max-w-36" value={loc.time_window_start}
                        onChange={(e) => set(`locations.${i}.time_window_start`, e.target.value)} />
                      <span className="text-sm text-slate-400">to</span>
                      <input type="time" aria-label={`Stop ${i + 1} closes at`} className="input max-w-36" value={loc.time_window_end}
                        onChange={(e) => set(`locations.${i}.time_window_end`, e.target.value)} />
                    </div>
                  </div>
                </div>
              </li>
            ))}
          </ol>
          <button type="button" className="btn btn-secondary btn-sm mt-4" onClick={addLocation}>
            <Icon name="plus" className="size-3.5" />Add stop
          </button>
        </Section>
      </div>

      <div className="sticky bottom-0 z-10 -mx-4 mt-6 flex items-center justify-end gap-3 border-t border-slate-200 bg-white/95 px-4 py-4 backdrop-blur sm:mx-0 sm:rounded-xl sm:border sm:shadow-sm">
        <p className="mr-auto hidden text-sm text-slate-500 sm:block">Fields marked * are required.</p>
        <button type="button" onClick={() => navigate(-1)} className="btn btn-secondary">Cancel</button>
        <button type="submit" disabled={create.isPending} className="btn btn-primary">
          <Icon name="send" />{create.isPending ? 'Submitting…' : isEdit ? 'Save and resubmit' : 'Submit request'}
        </button>
      </div>
    </form>
  )
}
