import { useMutation } from '@tanstack/react-query'
import { useState } from 'react'
import { LOCATION_TYPES, RESERVED_PREFIXES, detailErrors, duplicateMatches, toPayload } from '../pages/LocationModel'
import { ApiError, Field } from './feedback'

/**
 * Location fields shared by the master form (SCR-11) and the "Tambah lokasi" dialog of the picker.
 * `save(body)` performs the request. A 422 POSSIBLE_DUPLICATE lists the matches; "Tetap simpan" resends the
 * same body with `confirm_duplicate: true`.
 */
export default function LocationForm({ initial, save, onSaved, onCancel, withCode = false, withActive = false, submitLabel = 'Simpan', idPrefix = 'loc' }) {
  const [form, setForm] = useState(initial)
  const [duplicates, setDuplicates] = useState(null)
  const set = (k) => (e) => {
    setDuplicates(null)
    setLocal({})
    setForm((f) => ({ ...f, [k]: e.target.value }))
  }
  const mutation = useMutation({
    mutationFn: (confirmDuplicate) => save(toPayload(form, { withCode, withActive, confirmDuplicate })),
    onSuccess: (res) => onSaved?.(res?.data ?? res),
    onError: (err) => setDuplicates(duplicateMatches(err)),
  })
  const err = mutation.error
  const [local, setLocal] = useState({})
  const fieldErrors = duplicates ? {} : { ...detailErrors(err), ...local }
  const msg = (k) => (fieldErrors[k] ? [].concat(fieldErrors[k]).join(' ') : undefined)
  const showBanner = err && !duplicates && Object.keys(fieldErrors).length === 0
  const busy = mutation.isPending
  const id = (n) => `${idPrefix}-${n}`

  const submit = (e) => {
    e.preventDefault()
    const code = form.code.trim().toUpperCase()
    const problems = {}
    if (withCode) {
      if (!/^[A-Z0-9][A-Z0-9._-]*$/.test(code)) problems.code = ['Kode hanya boleh huruf besar, angka, titik, garis bawah atau strip, dan diawali huruf/angka.']
      else if (RESERVED_PREFIXES.some((p) => code.startsWith(p))) problems.code = [`Awalan kode ${RESERVED_PREFIXES.find((p) => code.startsWith(p))} dicadangkan sistem.`]
    }
    setLocal(problems)
    if (Object.keys(problems).length) return
    mutation.mutate(false)
  }

  const text = (name, label, extra = {}) => (
    <Field label={label} error={msg(name)} required={extra.required} id={id(name)} hint={extra.hint}>
      {(p) => <input {...p} className="input" value={form[name]} onChange={set(name)} maxLength={extra.maxLength} type={extra.type || 'text'} step={extra.step} inputMode={extra.inputMode} disabled={busy} />}
    </Field>
  )

  return (
    <form onSubmit={submit} noValidate className="space-y-6">
      {showBanner && <ApiError error={err} focus />}
      {duplicates && (
        <div role="alert" className="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
          <p className="font-semibold">Lokasi serupa sudah ada</p>
          <p className="mt-1">Nama dan alamat ini mirip dengan lokasi berikut. Periksa dulu agar tidak terjadi duplikat.</p>
          <ul aria-label="Lokasi yang mirip" className="mt-2 list-disc space-y-0.5 pl-5">
            {duplicates.map((m) => (
              <li key={m.id}><span className="font-mono">{m.code}</span> · {m.name} — {m.address}{m.isActive === false ? ' (nonaktif)' : ''}</li>
            ))}
          </ul>
          <div className="mt-3 flex flex-wrap gap-2">
            <button type="button" className="btn btn-secondary btn-sm" onClick={() => setDuplicates(null)} disabled={busy}>Ubah data</button>
            <button type="button" className="btn btn-primary btn-sm" onClick={() => mutation.mutate(true)} disabled={busy}>Tetap simpan</button>
          </div>
        </div>
      )}

      <fieldset className="space-y-4">
        <legend className="mb-2 text-sm font-semibold text-slate-900">Identitas</legend>
        <div className="grid gap-4 sm:grid-cols-2">
          {withCode && text('code', 'Kode', { required: true, maxLength: 30, hint: 'Huruf besar, angka, titik, garis bawah atau strip.' })}
          {text('name', 'Nama', { required: true, maxLength: 200 })}
          <Field label="Jenis" error={msg('type')} required id={id('type')}>
            {(p) => (
              <select {...p} className="input" value={form.type} onChange={set('type')} disabled={busy}>
                {LOCATION_TYPES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
              </select>
            )}
          </Field>
          {withActive && (
            <label className="flex items-center gap-2 self-end pb-2 text-sm">
              <input type="checkbox" checked={form.is_active} onChange={(e) => setForm((f) => ({ ...f, is_active: e.target.checked }))} disabled={busy} />
              Lokasi aktif
            </label>
          )}
        </div>
      </fieldset>

      <fieldset className="space-y-4">
        <legend className="mb-2 text-sm font-semibold text-slate-900">Alamat</legend>
        <div className="grid gap-4 sm:grid-cols-2">
          <div className="sm:col-span-2">{text('address', 'Alamat', { required: true, maxLength: 1000 })}</div>
          {text('city', 'Kota', { required: true, maxLength: 80 })}
          {text('region', 'Wilayah', { required: true, maxLength: 80 })}
          {text('latitude', 'Latitude', { type: 'number', step: 'any', inputMode: 'decimal' })}
          {text('longitude', 'Longitude', { type: 'number', step: 'any', inputMode: 'decimal' })}
        </div>
      </fieldset>

      <fieldset className="space-y-4">
        <legend className="mb-2 text-sm font-semibold text-slate-900">Kontak &amp; akses</legend>
        <div className="grid gap-4 sm:grid-cols-2">
          {text('contact_name', 'Nama kontak', { maxLength: 120 })}
          {text('contact_phone', 'Telepon', { type: 'tel', maxLength: 30 })}
          {text('time_window_start', 'Jendela waktu: buka', { type: 'time' })}
          {text('time_window_end', 'Jendela waktu: tutup', { type: 'time', hint: 'Harus setelah jam buka; kosongkan keduanya untuk 24 jam.' })}
          <div className="sm:col-span-2">
            <Field label="Catatan akses" error={msg('access_notes')} id={id('access_notes')} hint="Misalnya ukuran kendaraan maksimum atau jam gerbang.">
              {(p) => <textarea {...p} className="input" rows={3} maxLength={2000} value={form.access_notes} onChange={set('access_notes')} disabled={busy} />}
            </Field>
          </div>
        </div>
      </fieldset>

      <fieldset className="space-y-4">
        <legend className="mb-2 text-sm font-semibold text-slate-900">Integrasi</legend>
        {text('erp_partner_code', 'Kode mitra ERP', { maxLength: 60, hint: 'Opsional; harus unik bila diisi.' })}
      </fieldset>

      <div className="flex flex-wrap justify-end gap-2">
        {onCancel && <button type="button" className="btn btn-secondary" onClick={onCancel} disabled={busy}>Batal</button>}
        <button type="submit" className="btn btn-primary" disabled={busy}>{busy ? 'Menyimpan…' : submitLabel}</button>
      </div>
      <p aria-live="polite" className="sr-only">{busy ? 'Menyimpan lokasi' : ''}</p>
    </form>
  )
}
