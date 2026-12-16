import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useEffect, useRef, useState } from 'react'
import { useLocation, useNavigate, useParams } from 'react-router-dom'
import { createRequest, getRequest, listDepartments, listRequestTypes, openAttachment, submitRequest, updateRequest, uploadAttachment } from '../api/requests'
import { useAuth } from '../auth/AuthContext'
import { ApiError, Banner, ErrorState, Field, LoadingState } from '../components/feedback'
import Icon from '../components/Icon'
import LocationPicker from '../components/LocationPicker'
import { Card, PageHeader } from '../components/ui'
import { CARGO_CLASSES } from '../constants'
import { DIRECTIONS, LOCATION_ROLES } from '../labels'
import {
  CARGO_FIELDS, CHANNELS, EDITABLE_STATUSES, ENTRY_ROLES, EVIDENCE_CHANNELS, PRIORITY_OPTIONS, URGENT_REASON_MAX, URGENT_REASON_MIN,
  apiFieldErrors, checkForm, emptyItem, emptyStop, fieldLabel, newForm, toForm, toPayload,
} from './RequestModel'

const MAX_FILES = 5
const MAX_FILE_BYTES = 10 * 1024 * 1024
const FILE_TYPES = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp']
const sizeLabel = (b) => (b >= 1048576 ? `${(b / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(b / 1024))} KB`)

function Section({ step, title, description, children }) {
  return (
    <Card bodyClassName="p-5 sm:p-6">
      <div className="mb-5 flex gap-3">
        <span aria-hidden="true" className="flex size-7 shrink-0 items-center justify-center rounded-full bg-blue-50 text-sm font-semibold text-blue-700">{step}</span>
        <div>
          <h2 className="font-semibold text-slate-900">{title}</h2>
          {description && <p className="mt-0.5 text-sm text-slate-500">{description}</p>}
        </div>
      </div>
      {children}
    </Card>
  )
}

/** SCR-01 request form: Admin Distribusi keys in a request (CR-0001) with cargo dimensions (CR-0002). */
export default function RequestForm() {
  const { id } = useParams()
  const isEdit = Boolean(id)
  const navigate = useNavigate()
  const routeState = useLocation().state
  const qc = useQueryClient()
  const { user, hasRole } = useAuth()
  const [form, setForm] = useState(() => newForm(user?.department?.id || ''))
  const [loadedFor, setLoadedFor] = useState(null)
  const [files, setFiles] = useState([])
  const [errors, setErrors] = useState({})
  const [failure, setFailure] = useState(null)
  const [fileProblem, setFileProblem] = useState('')
  const summary = useRef(null)

  const types = useQuery({ queryKey: ['request-types'], queryFn: listRequestTypes, staleTime: 300000 })
  const departments = useQuery({ queryKey: ['departments'], queryFn: listDepartments, staleTime: 300000 })
  const existing = useQuery({ queryKey: ['request', id], queryFn: () => getRequest(id), enabled: isEdit })
  const r = existing.data?.data

  // One-time load of the request being edited into the form (state adjusted during render, not in an effect).
  if (r && loadedFor !== r.id) {
    setLoadedFor(r.id)
    setForm(toForm(r))
  }

  useEffect(() => {
    if (Object.keys(errors).length || failure) summary.current?.focus()
  }, [errors, failure])

  const save = useMutation({
    mutationFn: async ({ submit }) => {
      let rid = id
      let step = 'create'
      try {
        if (isEdit) {
          await updateRequest(id, toPayload(form, { isEdit: true, updatedAt: r.updatedAt }))
        } else {
          rid = (await createRequest(toPayload(form))).data.id
        }
        step = 'upload'
        for (const file of files) await uploadAttachment(rid, file)
        step = 'submit'
        if (submit) await submitRequest(rid)
        return rid
      } catch (error) {
        error.afterCreate = !isEdit && step !== 'create' ? rid : null
        error.step = step
        throw error
      }
    },
    onSuccess: (rid) => {
      qc.invalidateQueries({ queryKey: ['requests'] })
      qc.invalidateQueries({ queryKey: ['request', rid] })
      navigate(`/requests/${rid}`)
    },
    onError: (error) => {
      qc.invalidateQueries({ queryKey: ['requests'] })
      if (error.afterCreate) {
        // The draft exists; continue on its edit page instead of creating a duplicate on retry.
        navigate(`/requests/${error.afterCreate}/edit`, { state: { notice: `Draf tersimpan, tetapi langkah berikutnya gagal: ${error.message}` } })
        return
      }
      setErrors(apiFieldErrors(error))
      setFailure(error)
    },
  })

  const set = (key, value) => setForm((f) => ({ ...f, [key]: value }))
  const setItem = (i, key, value) => setForm((f) => ({ ...f, items: f.items.map((it, idx) => (idx === i ? { ...it, [key]: value } : it)) }))
  const setStop = (i, patch) => setForm((f) => ({ ...f, stopsTouched: true, stops: f.stops.map((s, idx) => (idx === i ? { ...s, ...patch } : s)) }))
  const addStop = () => setForm((f) => ({ ...f, stopsTouched: true, stops: [...f.stops, emptyStop('delivery')] }))
  const removeStop = (i) => setForm((f) => ({ ...f, stopsTouched: true, stops: f.stops.filter((_, idx) => idx !== i) }))

  const addFiles = (list) => {
    const next = [...files]
    let problem = ''
    for (const file of list) {
      if (!FILE_TYPES.includes(file.type)) problem = `${file.name}: hanya PDF, JPEG, PNG atau WebP.`
      else if (file.size > MAX_FILE_BYTES) problem = `${file.name}: maksimal 10 MB.`
      else if ((r?.attachments?.length || 0) + next.length >= MAX_FILES) problem = `Maksimal ${MAX_FILES} lampiran per request.`
      else next.push(file)
    }
    setFileProblem(problem)
    setFiles(next)
  }

  const run = (submit) => {
    const found = checkForm(form, { submit, evidenceCount: (r?.attachments?.length || 0) + files.length })
    setFailure(null)
    setErrors(found)
    if (Object.keys(found).length === 0) save.mutate({ submit })
  }

  if (!hasRole(...ENTRY_ROLES)) {
    return <Banner tone="error" title="Tidak ada akses">Hanya Admin Distribusi yang dapat menginput request. Supervisor dan Manager memvalidasi request dari halaman detailnya.</Banner>
  }
  if (isEdit && existing.isLoading) return <LoadingState label="Memuat request…" />
  if (isEdit && existing.error) return <ErrorState error={existing.error} onRetry={() => existing.refetch()} title="Request tidak dapat dimuat" />
  if (isEdit && r && !EDITABLE_STATUSES.includes(r.status) && r.source !== 'erp') {
    return <Banner tone="warning" title="Request tidak dapat diubah">Request ini sudah berstatus {r.status}. Admin hanya dapat mengubah request berstatus draf atau revisi.</Banner>
  }

  const err = (key) => errors[key]
  const typeRow = (types.data || []).find((t) => t.id === form.request_type_id)
  const refRequired = Boolean(typeRow?.requires_business_ref)
  const departmentName = r?.department || user?.department?.name
  const evidenceRequired = EVIDENCE_CHANNELS.includes(form.channel)
  const errorEntries = Object.entries(errors)
  const busy = save.isPending

  return (
    <form onSubmit={(e) => { e.preventDefault(); run(false) }} noValidate className="mx-auto max-w-4xl">
      <PageHeader
        back={{ to: isEdit ? `/requests/${id}` : '/requests', label: isEdit ? 'Kembali ke request' : 'Daftar request' }}
        title={isEdit ? `Ubah ${r?.code || 'request'}` : 'Input request distribusi'}
        description="Catat permintaan yang diterima dari pemohon: saluran dan buktinya, muatan, serta rute. Simpan sebagai draf kapan saja; ajukan bila sudah lengkap, lalu Supervisor memvalidasi."
      />

      {routeState?.notice && <Banner tone="warning" title="Lanjutkan di sini" className="mb-5">{routeState.notice}</Banner>}
      {r?.status === 'revision' && r.decisionNote && <Banner tone="warning" title="Dikembalikan untuk revisi" className="mb-5">{r.decisionNote}</Banner>}

      <div ref={summary} tabIndex={-1} className="outline-none">
        {failure && !errorEntries.length && <ApiError error={failure} title="Request tidak dapat disimpan" className="mb-5" />}
        {errorEntries.length > 0 && (
          <Banner tone="error" title={failure?.message && failure.code !== 'VALIDATION_FAILED' ? failure.message : 'Periksa isian berikut'} className="mb-5">
            <ul className="list-disc space-y-0.5 pl-4">
              {errorEntries.map(([key, msg]) => <li key={key}><b>{fieldLabel(key)}:</b> {msg}</li>)}
            </ul>
          </Banner>
        )}
      </div>

      <div className="space-y-5">
        <Section step={1} title="Permintaan" description="Siapa yang meminta, lewat saluran apa, dan kapan dibutuhkan.">
          <div className="grid gap-5 sm:grid-cols-2">
            <Field label="Jenis request" required error={err('request_type_id')} id="request_type_id">
              {(p) => (
                <select {...p} className="input" value={form.request_type_id} disabled={isEdit} onChange={(e) => set('request_type_id', e.target.value)}>
                  <option value="">Pilih jenis…</option>
                  {(types.data || []).map((t) => <option key={t.id} value={t.id}>{t.name} ({t.code})</option>)}
                </select>
              )}
            </Field>
            <Field label="Departemen pemohon" required error={err('department_id')} id="department_id" hint="Departemen yang meminta pengiriman, bukan departemen Anda.">
              {(p) => (
                <select {...p} className="input" value={form.department_id} onChange={(e) => set('department_id', e.target.value)}>
                  <option value="">Pilih departemen…</option>
                  {(departments.data || []).map((d) => <option key={d.id} value={d.id}>{d.name} ({d.code})</option>)}
                  {form.department_id && departments.data && !departments.data.some((d) => d.id === form.department_id) && (
                    <option value={form.department_id}>{departmentName || 'Departemen saat ini'}</option>
                  )}
                </select>
              )}
            </Field>
            <Field label="Nama pemohon" required error={err('requester_name')} id="requester_name" hint="Orang yang meminta pengiriman, bukan Anda.">
              {(p) => <input {...p} className="input" maxLength={120} value={form.requester_name} onChange={(e) => set('requester_name', e.target.value)} />}
            </Field>
            <Field label="Kontak pemohon" error={err('requester_contact')} id="requester_contact">
              {(p) => <input {...p} className="input" maxLength={120} placeholder="Telepon atau email" value={form.requester_contact} onChange={(e) => set('requester_contact', e.target.value)} />}
            </Field>
            <Field label="Saluran permintaan" required error={err('channel')} id="channel">
              {(p) => (
                <select {...p} className="input" value={form.channel} onChange={(e) => set('channel', e.target.value)}>
                  <option value="">Pilih saluran…</option>
                  {CHANNELS.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                </select>
              )}
            </Field>
            <Field label="Referensi saluran" error={err('channel_ref')} id="channel_ref" hint="Mis. nomor memo atau subjek email.">
              {(p) => <input {...p} className="input" maxLength={120} value={form.channel_ref} onChange={(e) => set('channel_ref', e.target.value)} />}
            </Field>
            <Field label="Dibutuhkan pada" error={err('needed_by')} id="needed_by" hint="Batas waktu barang harus sampai.">
              {(p) => <input {...p} type="datetime-local" className="input" value={form.needed_by} onChange={(e) => set('needed_by', e.target.value)} />}
            </Field>

            <div className="sm:col-span-2">
              <label htmlFor="evidence" className="field-label">
                Bukti permintaan{evidenceRequired && <span className="text-red-600"> (wajib untuk diajukan)</span>}
              </label>
              <input id="evidence" type="file" multiple accept=".pdf,.jpg,.jpeg,.png,.webp" className="input" aria-describedby="evidence-hint evidence-error"
                onChange={(e) => { addFiles([...e.target.files]); e.target.value = '' }} />
              <p id="evidence-hint" className="field-hint">PDF, JPEG, PNG atau WebP, maksimal 10 MB, sampai {MAX_FILES} berkas. Memo dan email wajib dilampiri bukti sebelum diajukan.</p>
              <p id="evidence-error" className="field-error">{fileProblem || err('evidence')}</p>
              {((r?.attachments?.length || 0) > 0 || files.length > 0) && (
                <ul aria-label="Lampiran" className="mt-2 divide-y divide-slate-100 rounded-lg border border-slate-200 text-sm">
                  {(r?.attachments || []).map((a) => (
                    <li key={a.id} className="flex items-center justify-between gap-3 px-3 py-2">
                      <span className="truncate">{a.fileName} <span className="text-slate-400">· {sizeLabel(a.sizeBytes)} · tersimpan</span></span>
                      <button type="button" className="btn btn-ghost btn-sm" onClick={() => openAttachment(a).catch((e) => setFileProblem(e.message))}>Buka</button>
                    </li>
                  ))}
                  {files.map((f, i) => (
                    <li key={`${f.name}-${i}`} className="flex items-center justify-between gap-3 px-3 py-2">
                      <span className="truncate">{f.name} <span className="text-slate-400">· {sizeLabel(f.size)} · akan diunggah</span></span>
                      <button type="button" className="btn btn-ghost btn-sm text-slate-500 hover:text-red-600" aria-label={`Hapus ${f.name}`}
                        onClick={() => setFiles((all) => all.filter((_, idx) => idx !== i))}><Icon name="trash" className="size-4" /></button>
                    </li>
                  ))}
                </ul>
              )}
            </div>
          </div>
        </Section>

        <Section step={2} title="Prioritas" description="Prioritas yang diminta pemohon. Supervisor menetapkan prioritas operasional saat validasi.">
          <fieldset>
            <legend className="field-label">Prioritas <span aria-hidden="true" className="text-red-600">*</span></legend>
            <div className="grid gap-2 sm:grid-cols-4">
              {PRIORITY_OPTIONS.map(([v, label, hint]) => (
                <label key={v} className={`flex cursor-pointer flex-col rounded-lg border p-3 text-sm transition-colors focus-within:ring-2 focus-within:ring-blue-500 ${
                  form.priority === v ? 'border-blue-500 bg-blue-50 ring-1 ring-blue-500' : 'border-slate-200 hover:border-slate-300'}`}>
                  <span className="flex items-center gap-2 font-medium text-slate-900">
                    <input type="radio" name="priority" value={v} checked={form.priority === v} onChange={() => set('priority', v)} />{label}
                  </span>
                  <span className="mt-1 text-xs text-slate-500">{hint}</span>
                </label>
              ))}
            </div>
          </fieldset>
          {form.priority === 'urgent' && (
            <div className="mt-4">
              <Field label="Alasan urgent" required error={err('urgent_reason')} id="urgent_reason"
                hint={`${URGENT_REASON_MIN}-${URGENT_REASON_MAX} karakter. Jelaskan mengapa permintaan ini tidak bisa menunggu.`}>
                {(p) => <textarea {...p} className="input" rows={2} maxLength={URGENT_REASON_MAX + 100} value={form.urgent_reason} onChange={(e) => set('urgent_reason', e.target.value)} />}
              </Field>
            </div>
          )}
        </Section>

        <Section step={3} title="Muatan" description="Ukuran total muatan dipakai untuk memilih kendaraan. Draf boleh disimpan tanpa ketiganya, tetapi Supervisor tidak dapat memvalidasi bila ada yang kosong.">
          <fieldset>
            <legend className="field-label">Dimensi muatan total</legend>
            <div className="grid gap-4 sm:grid-cols-3">
              {CARGO_FIELDS.map((f) => (
                <Field key={f.key} label={`${f.label} (${f.unit})`} error={err(f.key)} id={f.key}>
                  {(p) => <input {...p} type="number" inputMode="decimal" min="0" step="any" className="input" value={form[f.key]} onChange={(e) => set(f.key, e.target.value)} />}
                </Field>
              ))}
            </div>
            <p className="field-hint">Berat, volume, dan luas permukaan wajib terisi dan lebih dari 0 agar request dapat divalidasi.</p>
          </fieldset>

          <h3 className="mt-6 mb-2 text-sm font-semibold text-slate-800">Item muatan</h3>
          {err('items') && <p className="field-error mb-2">{err('items')}</p>}
          <div className="hidden grid-cols-12 gap-3 px-1 pb-2 text-xs font-medium text-slate-500 md:grid" aria-hidden="true">
            <span className="col-span-2">Arah</span><span className="col-span-3">Deskripsi *</span><span className="col-span-1">Jumlah</span>
            <span className="col-span-1">Satuan</span><span className="col-span-2">Berat (kg)</span><span className="col-span-2">Kelas muatan</span>
          </div>
          <ul className="space-y-3">
            {form.items.map((item, i) => (
              <li key={i} className="grid grid-cols-2 gap-3 rounded-lg border border-slate-200 bg-slate-50/60 p-3 md:grid-cols-12 md:border-0 md:bg-transparent md:p-0">
                <select aria-label={`Item ${i + 1} arah`} className="input md:col-span-2" value={item.direction} onChange={(e) => setItem(i, 'direction', e.target.value)}>
                  {DIRECTIONS.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                </select>
                <input aria-label={`Item ${i + 1} deskripsi`} aria-invalid={err(`items.${i}.description`) ? true : undefined} className="input md:col-span-3" placeholder="Mis. Tabung oksigen 6 m³"
                  value={item.description} onChange={(e) => setItem(i, 'description', e.target.value)} />
                <input aria-label={`Item ${i + 1} jumlah`} aria-invalid={err(`items.${i}.qty`) ? true : undefined} className="input md:col-span-1" type="number" min="0" step="any" value={item.qty} onChange={(e) => setItem(i, 'qty', e.target.value)} />
                <input aria-label={`Item ${i + 1} satuan`} className="input md:col-span-1" placeholder="tabung" value={item.uom} onChange={(e) => setItem(i, 'uom', e.target.value)} />
                <input aria-label={`Item ${i + 1} berat total dalam kg`} aria-invalid={err(`items.${i}.weight_kg`) ? true : undefined} className="input md:col-span-2" type="number" min="0" step="any" placeholder="kg" value={item.weight_kg} onChange={(e) => setItem(i, 'weight_kg', e.target.value)} />
                <select aria-label={`Item ${i + 1} kelas muatan`} className="input md:col-span-2" value={item.cargo_class} onChange={(e) => setItem(i, 'cargo_class', e.target.value)}>
                  {CARGO_CLASSES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                </select>
                <div className="flex items-center justify-end md:col-span-1">
                  <button type="button" disabled={form.items.length === 1} aria-label={`Hapus item ${i + 1}`} className="btn btn-ghost btn-sm text-slate-400 hover:text-red-600"
                    onClick={() => setForm((f) => ({ ...f, items: f.items.filter((_, idx) => idx !== i) }))}><Icon name="trash" className="size-4" /></button>
                </div>
              </li>
            ))}
          </ul>
          <button type="button" className="btn btn-secondary btn-sm mt-4" onClick={() => setForm((f) => ({ ...f, items: [...f.items, emptyItem()] }))}>
            <Icon name="plus" className="size-3.5" />Tambah item
          </button>
        </Section>

        <Section step={4} title="Rute" description="Pilih lokasi dari master untuk setiap titik, berurutan. Lokasi yang belum ada dapat ditambahkan dari pemilih setelah draf tersimpan.">
          {err('stops') && <p className="field-error mb-2">{err('stops')}</p>}
          {!isEdit && <p className="field-hint mb-3">Tombol “Tambah lokasi” di pemilih aktif setelah draf pertama disimpan.</p>}
          <ol className="space-y-3">
            {form.stops.map((stop, i) => (
              <li key={i} className="rounded-lg border border-slate-200 p-4">
                <div className="mb-3 flex items-center gap-2">
                  <span aria-hidden="true" className="flex size-6 items-center justify-center rounded-full bg-slate-800 text-xs font-semibold text-white">{i + 1}</span>
                  <select aria-label={`Titik ${i + 1} peran`} className="rounded-md border px-2 py-1 text-sm font-medium" value={stop.role} onChange={(e) => setStop(i, { role: e.target.value })}>
                    {LOCATION_ROLES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                  </select>
                  {form.stops.length > 2 && (
                    <button type="button" className="btn btn-ghost btn-sm ml-auto text-slate-500 hover:text-red-600" onClick={() => removeStop(i)} aria-label={`Hapus titik ${i + 1}`}>
                      <Icon name="trash" className="size-4" />Hapus
                    </button>
                  )}
                </div>
                {stop.keptName && !stop.location && (
                  <p className="mb-2 rounded-md bg-amber-50 px-3 py-2 text-sm text-amber-900">Tersimpan: <b>{stop.keptName}</b>. Pilih lokasi dari master untuk mengganti titik ini; bila tidak diubah, rute tetap seperti semula.</p>
                )}
                <div className="grid gap-3 sm:grid-cols-2">
                  <div className="sm:col-span-2">
                    <LocationPicker id={`stop-${i}`} label={`Lokasi titik ${i + 1}`} value={stop.location} requestId={id} error={err(`locations.${i}.location_id`)}
                      onChange={(loc) => setStop(i, { location: loc, keptName: '' })} />
                  </div>
                  <Field label="Kontak di lokasi" id={`stop-${i}-contact`}>
                    {(p) => <input {...p} className="input" value={stop.contact_name} onChange={(e) => setStop(i, { contact_name: e.target.value })} />}
                  </Field>
                  <Field label="Telepon kontak" id={`stop-${i}-phone`}>
                    {(p) => <input {...p} type="tel" className="input" value={stop.contact_phone} onChange={(e) => setStop(i, { contact_phone: e.target.value })} />}
                  </Field>
                  <div className="sm:col-span-2">
                    <span className="field-label text-xs" id={`stop-${i}-window`}>Jam layanan (opsional)</span>
                    <div className="flex items-center gap-2" role="group" aria-labelledby={`stop-${i}-window`}>
                      <input type="time" aria-label={`Titik ${i + 1} buka`} className="input max-w-36" value={stop.time_window_start} onChange={(e) => setStop(i, { time_window_start: e.target.value })} />
                      <span className="text-sm text-slate-400">sampai</span>
                      <input type="time" aria-label={`Titik ${i + 1} tutup`} className="input max-w-36" value={stop.time_window_end} onChange={(e) => setStop(i, { time_window_end: e.target.value })} />
                    </div>
                    {(err(`locations.${i}.time_window_end`) || err(`locations.${i}.time_window_start`)) && <p className="field-error">{err(`locations.${i}.time_window_end`) || err(`locations.${i}.time_window_start`)}</p>}
                  </div>
                </div>
              </li>
            ))}
          </ol>
          <button type="button" className="btn btn-secondary btn-sm mt-4" onClick={addStop}><Icon name="plus" className="size-3.5" />Tambah titik</button>
        </Section>

        <Section step={5} title="Rincian" description="Referensi dokumen dan catatan untuk perencana dan sopir.">
          <div className="grid gap-5 sm:grid-cols-2">
            <Field label="Jenis dokumen referensi" error={err('business_ref_type')} id="business_ref_type">
              {(p) => <input {...p} className="input" maxLength={20} placeholder="Mis. SO, PO, DO" value={form.business_ref_type} onChange={(e) => set('business_ref_type', e.target.value)} />}
            </Field>
            <Field label="Nomor dokumen referensi" required={refRequired} error={err('business_ref_no')} id="business_ref_no" hint={refRequired ? 'Wajib untuk jenis request ini.' : undefined}>
              {(p) => <input {...p} className="input" maxLength={60} placeholder="Mis. SO-2026-0012" value={form.business_ref_no} onChange={(e) => set('business_ref_no', e.target.value)} />}
            </Field>
            <div className="sm:col-span-2">
              <Field label="Deskripsi" error={err('description')} id="description">
                {(p) => <textarea {...p} className="input" rows={2} value={form.description} onChange={(e) => set('description', e.target.value)} />}
              </Field>
            </div>
            <div className="sm:col-span-2">
              <Field label="Persyaratan khusus" error={err('special_requirements')} id="special_requirements">
                {(p) => <textarea {...p} className="input" rows={2} placeholder="Jenis kendaraan, peralatan, akses lokasi, catatan keselamatan…" value={form.special_requirements} onChange={(e) => set('special_requirements', e.target.value)} />}
              </Field>
            </div>
          </div>
        </Section>
      </div>

      <div className="sticky bottom-0 z-10 -mx-4 mt-6 flex flex-wrap items-center justify-end gap-3 border-t border-slate-200 bg-white/95 px-4 py-4 backdrop-blur sm:mx-0 sm:rounded-xl sm:border sm:shadow-sm">
        <p className="mr-auto hidden text-sm text-slate-500 sm:block">Isian bertanda * wajib.</p>
        <button type="button" onClick={() => navigate(-1)} disabled={busy} className="btn btn-secondary">Batal</button>
        <button type="submit" disabled={busy} className="btn btn-secondary">{busy && !save.variables?.submit ? 'Menyimpan…' : 'Simpan draf'}</button>
        <button type="button" disabled={busy} onClick={() => run(true)} className="btn btn-primary">
          <Icon name="send" />{busy && save.variables?.submit ? 'Mengajukan…' : 'Simpan dan ajukan'}
        </button>
      </div>
    </form>
  )
}
