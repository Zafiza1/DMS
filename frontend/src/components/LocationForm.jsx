import { useMutation } from '@tanstack/react-query'
import { useState } from 'react'
import { LOCATION_TYPES, RESERVED_PREFIXES, detailErrors, duplicateMatches, toPayload } from '../pages/LocationModel'
import { ApiError, Field } from './feedback'
import { tr } from '../i18n'

/**
 * Location fields shared by the master form (SCR-11) and the "Tambah lokasi" dialog of the picker.
 * `save(body)` performs the request. A 422 POSSIBLE_DUPLICATE lists the matches; "Tetap simpan" resends the
 * same body with `confirm_duplicate: true`.
 */
export default function LocationForm({ initial, save, onSaved, onCancel, withCode = false, withActive = false, submitLabel = tr('Simpan', 'Save'), idPrefix = 'loc' }) {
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
      if (!/^[A-Z0-9][A-Z0-9._-]*$/.test(code)) problems.code = [tr('Kode hanya boleh huruf besar, angka, titik, garis bawah atau strip, dan diawali huruf/angka.', 'The code may only contain capital letters, digits, dots, underscores or dashes, and must start with a letter or digit.')]
      else if (RESERVED_PREFIXES.some((p) => code.startsWith(p))) problems.code = [tr(`Awalan kode ${RESERVED_PREFIXES.find((p) => code.startsWith(p))} dicadangkan sistem.`, `The code prefix ${RESERVED_PREFIXES.find((p) => code.startsWith(p))} is reserved by the system.`)]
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
    <form onSubmit={submit} noValidate className="space-y-3">
      {showBanner && <ApiError error={err} focus />}
      {duplicates && (
        <div role="alert" className="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
          <p className="font-semibold">{tr('Lokasi serupa sudah ada', 'A similar location exists')}</p>
          <p className="mt-1">{tr('Nama dan alamat ini mirip dengan lokasi berikut. Periksa dulu agar tidak terjadi duplikat.', 'This name and address look like the locations below. Check them first to avoid a duplicate.')}</p>
          <ul aria-label={tr('Lokasi yang mirip', 'Similar locations')} className="mt-2 list-disc space-y-0.5 pl-5">
            {duplicates.map((m) => (
              <li key={m.id}><span className="font-mono">{m.code}</span> · {m.name} — {m.address}{m.isActive === false ? tr(' (nonaktif)', ' (inactive)') : ''}</li>
            ))}
          </ul>
          <div className="mt-3 flex flex-wrap gap-2">
            <button type="button" className="btn btn-secondary btn-sm" onClick={() => setDuplicates(null)} disabled={busy}>{tr('Ubah data', 'Edit data')}</button>
            <button type="button" className="btn btn-primary btn-sm" onClick={() => mutation.mutate(true)} disabled={busy}>{tr('Tetap simpan', 'Save anyway')}</button>
          </div>
        </div>
      )}

      <fieldset className="space-y-3">
        <legend className="mb-2 text-sm font-semibold text-slate-900">{tr('Identitas', 'Identity')}</legend>
        <div className="grid gap-3 sm:grid-cols-2">
          {withCode && text('code', tr('Kode', 'Code'), { required: true, maxLength: 30, hint: tr('Huruf besar, angka, titik, garis bawah atau strip.', 'Capital letters, digits, dots, underscores or dashes.') })}
          {text('name', tr('Nama', 'Name'), { required: true, maxLength: 200 })}
          <Field label={tr('Jenis', 'Type')} error={msg('type')} required id={id('type')}>
            {(p) => (
              <select {...p} className="input" value={form.type} onChange={set('type')} disabled={busy}>
                {LOCATION_TYPES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
              </select>
            )}
          </Field>
          {form.type === 'warehouse' && text('company', tr('Perusahaan pemilik gudang', 'Company that owns the warehouse'), { maxLength: 120, hint: tr('Mengelompokkan pilihan gudang pemuatan di detail perjalanan.', 'Groups the loading warehouses in the trip details.') })}
          {withActive && (
            <label className="flex items-center gap-2 self-end pb-2 text-sm">
              <input type="checkbox" checked={form.is_active} onChange={(e) => setForm((f) => ({ ...f, is_active: e.target.checked }))} disabled={busy} />
              {tr('Lokasi aktif', 'Active location')}
            </label>
          )}
        </div>
      </fieldset>

      <fieldset className="space-y-3">
        <legend className="mb-2 text-sm font-semibold text-slate-900">{tr('Alamat', 'Address')}</legend>
        <div className="grid gap-3 sm:grid-cols-2">
          <div className="sm:col-span-2">{text('address', tr('Alamat', 'Address'), { required: true, maxLength: 1000 })}</div>
          {text('city', tr('Kota', 'City'), { required: true, maxLength: 80 })}
          {text('region', tr('Wilayah', 'Region'), { required: true, maxLength: 80 })}
          {text('latitude', tr('Latitude', 'Latitude'), { type: 'number', step: 'any', inputMode: 'decimal', hint: tr('Di Google Maps: klik kanan titiknya, lalu salin angka pertama.', 'In Google Maps: right-click the place and copy the first number.') })}
          {text('longitude', tr('Longitude', 'Longitude'), { type: 'number', step: 'any', inputMode: 'decimal', hint: tr('Angka kedua. Koordinat dipakai menghitung jarak dan jam perjalanan.', 'The second number. Coordinates are used for trip distances and times.') })}
        </div>
      </fieldset>

      <fieldset className="space-y-3">
        <legend className="mb-2 text-sm font-semibold text-slate-900">{tr('Kontak & akses', 'Contact & access')}</legend>
        <div className="grid gap-3 sm:grid-cols-2">
          {text('contact_name', tr('Nama kontak', 'Contact name'), { maxLength: 120 })}
          {text('contact_phone', tr('Telepon', 'Phone'), { type: 'tel', maxLength: 30 })}
          {text('time_window_start', tr('Jendela waktu: buka', 'Time window: opens'), { type: 'time' })}
          {text('time_window_end', tr('Jendela waktu: tutup', 'Time window: closes'), { type: 'time', hint: tr('Harus setelah jam buka; kosongkan keduanya untuk 24 jam.', 'Must be after the opening time; leave both empty for 24 hours.') })}
          <div className="sm:col-span-2">
            <Field label={tr('Catatan akses', 'Access notes')} error={msg('access_notes')} id={id('access_notes')} hint={tr('Misalnya ukuran kendaraan maksimum atau jam gerbang.', 'For example the maximum vehicle size or gate hours.')}>
              {(p) => <textarea {...p} className="input" rows={3} maxLength={2000} value={form.access_notes} onChange={set('access_notes')} disabled={busy} />}
            </Field>
          </div>
        </div>
      </fieldset>

      <fieldset className="space-y-3">
        <legend className="mb-2 text-sm font-semibold text-slate-900">{tr('Integrasi', 'Integration')}</legend>
        {text('erp_partner_code', tr('Kode mitra ERP', 'ERP partner code'), { maxLength: 60, hint: tr('Opsional; harus unik bila diisi.', 'Optional; must be unique when filled in.') })}
      </fieldset>

      <div className="flex flex-wrap justify-end gap-2">
        {onCancel && <button type="button" className="btn btn-secondary" onClick={onCancel} disabled={busy}>{tr('Batal', 'Cancel')}</button>}
        <button type="submit" className="btn btn-primary" disabled={busy}>{busy ? tr('Menyimpan…', 'Saving…') : submitLabel}</button>
      </div>
      <p aria-live="polite" className="sr-only">{busy ? tr('Menyimpan lokasi', 'Saving location') : ''}</p>
    </form>
  )
}
