import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { cancelRequest, dismissWarning, getRequest, openAttachment, submitRequest, validateRequest } from '../api/requests'
import { useAuth } from '../auth/AuthContext'
import { ApiError, Banner, ErrorState, Field, LoadingState } from '../components/feedback'
import Icon from '../components/Icon'
import { Badge, Card, Details, PageHeader, PriorityBadge, ProgressTracker, StatusBadge } from '../components/ui'
import { CARGO_CLASSES } from '../constants'
import { formatDateTime } from '../format'
import { APPROVAL_ACTIONS, DIRECTIONS, LOCATION_ROLES, REQUEST_NEXT, pick, priority as priorityInfo } from '../labels'
import {
  CARGO_FIELDS, CARGO_RESOURCE_KEYS, EDITABLE_STATUSES, ENTRY_ROLES, URGENT_REASON_MAX, URGENT_REASON_MIN, VALIDATE_ROLES, apiFieldErrors, cargoGap, channelLabel, missingCargo, originInfo,
} from './RequestModel'

const STEPS = [
  { key: 'draft', label: 'Request dibuat', description: 'Admin Distribusi menginput permintaan pemohon' },
  { key: 'review', label: 'Tinjauan request', description: 'Supervisor memverifikasi dan menetapkan prioritas' },
  { key: 'planning', label: 'Perencanaan distribusi', description: 'Atur kendaraan, kru dan jadwal pengiriman' },
  { key: 'delivery', label: 'Pengiriman', description: 'Dispatch dan pantau perjalanan' },
  { key: 'closing', label: 'Penyelesaian', description: 'Konfirmasi pengiriman dan dokumentasi' },
]

/** Steps with the time each one finished, when the request records it. */
function stepsOf(r) {
  const at = { draft: r.submittedAt, review: r.validatedAt }
  return STEPS.map((s) => ({ ...s, at: at[s.key] ? formatDateTime(at[s.key]) : null }))
}

/** On track unless the needed-by time has passed while work is still open. */
function healthOf(r) {
  if (['closed', 'cancelled', 'rejected'].includes(r.status)) return null
  if (r.neededBy && new Date(r.neededBy) < new Date()) return { tone: 'red', label: 'Terlambat' }
  return { tone: 'emerald', label: 'On track' }
}

/** Where the request stands in the CR-0001 flow (no department approval step). */
function progressOf(r) {
  switch (r.status) {
    case 'draft': return { current: 'draft' }
    case 'in_review': return { current: 'review' }
    case 'validated': return { current: 'planning' }
    case 'planned':
    case 'in_progress': return { current: 'delivery' }
    case 'reconciliation': return { current: 'closing' }
    case 'closed': return { complete: true }
    case 'revision': return { current: 'draft', stopped: 'Perlu revisi' }
    case 'rejected': return { current: 'review', stopped: 'Ditolak' }
    case 'cancelled': return { current: 'draft', stopped: 'Dibatalkan' }
    default: return { current: 'draft' }
  }
}

const PRIORITIES = [['low', 'Rendah'], ['normal', 'Normal'], ['high', 'Tinggi'], ['urgent', 'Urgent']]

/** Supervisor / Manager validation, with the CR-0002 correction of the three cargo dimensions. */
function ValidateForm({ r, onDone }) {
  const [decision, setDecision] = useState('validate')
  const [priority, setPriority] = useState(r.requestedPriority || r.priority)
  const [urgentReason, setUrgentReason] = useState(r.urgentReason || '')
  const [note, setNote] = useState('')
  const [cargo, setCargo] = useState(() => Object.fromEntries(CARGO_FIELDS.map((f) => [f.key, r[CARGO_RESOURCE_KEYS[f.key]] != null ? String(Number(r[CARGO_RESOURCE_KEYS[f.key]])) : ''])))
  const [local, setLocal] = useState({})
  const validating = decision === 'validate'

  const mutation = useMutation({
    mutationFn: (body) => validateRequest(r.id, body),
    onSuccess: onDone,
  })
  const serverErrors = mutation.error ? apiFieldErrors(mutation.error) : {}

  const submit = (e) => {
    e.preventDefault()
    const found = {}
    if (validating) {
      for (const f of missingCargo(cargo)) found[f.key] = `${f.label} wajib diisi, lebih dari 0.`
      const urgentLength = urgentReason.trim().length
      if (priority === 'urgent' && (urgentLength < URGENT_REASON_MIN || urgentLength > URGENT_REASON_MAX)) {
        found.urgent_reason = `Alasan urgent wajib diisi, ${URGENT_REASON_MIN}-${URGENT_REASON_MAX} karakter.`
      }
    } else if (note.trim().length < 5) {
      found.note = 'Alasan wajib diisi, minimal 5 karakter.'
    }
    setLocal(found)
    if (Object.keys(found).length) return
    const body = { decision, note: note.trim() || null }
    if (validating) {
      body.priority = priority
      if (priority === 'urgent') body.urgent_reason = urgentReason.trim()
      for (const f of CARGO_FIELDS) body[f.key] = Number(cargo[f.key])
    }
    mutation.mutate(body)
  }
  const err = (k) => local[k] || serverErrors[k]

  return (
    <form className="space-y-3" onSubmit={submit} noValidate aria-label="Validasi request">
      <p className="text-sm text-slate-600">Pemohon meminta prioritas <b>{priorityInfo(r.requestedPriority || r.priority).label}</b>.</p>
      <Field label="Keputusan" id="validate-decision">
        {(p) => (
          <select {...p} className="input" value={decision} onChange={(e) => setDecision(e.target.value)}>
            <option value="validate">Validasi, siap direncanakan</option>
            <option value="revision">Kembalikan untuk revisi</option>
            <option value="reject">Tolak</option>
          </select>
        )}
      </Field>
      {validating && (
        <>
          <fieldset className="space-y-3 rounded-lg border border-slate-200 p-3">
            <legend className="px-1 text-sm font-medium text-slate-800">Dimensi muatan</legend>
            <p className="text-xs text-slate-500">Koreksi bila perlu. Ketiganya harus lebih dari 0; setiap perubahan dicatat di audit.</p>
            {CARGO_FIELDS.map((f) => (
              <Field key={f.key} label={`${f.label} (${f.unit})`} required error={err(f.key)} id={`validate-${f.key}`}>
                {(p) => <input {...p} type="number" inputMode="decimal" min="0" step="any" className="input" value={cargo[f.key]} onChange={(e) => setCargo((c) => ({ ...c, [f.key]: e.target.value }))} />}
              </Field>
            ))}
          </fieldset>
          <Field label="Prioritas operasional" id="validate-priority" hint="Menentukan urutan di antrean perencanaan.">
            {(p) => (
              <select {...p} className="input" value={priority} onChange={(e) => setPriority(e.target.value)}>
                {PRIORITIES.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
              </select>
            )}
          </Field>
          {priority === 'urgent' && (
            <Field label="Alasan urgent" required error={err('urgent_reason')} id="validate-urgent-reason">
              {(p) => <textarea {...p} className="input" rows={2} value={urgentReason} onChange={(e) => setUrgentReason(e.target.value)} />}
            </Field>
          )}
        </>
      )}
      <Field label={validating ? 'Catatan (opsional)' : 'Alasan'} required={!validating} error={err('note')} id="validate-note">
        {(p) => <textarea {...p} className="input" rows={2} value={note} onChange={(e) => setNote(e.target.value)} />}
      </Field>
      <ApiError error={mutation.error} title={mutation.error?.message ? undefined : 'Validasi gagal'} />
      <button type="submit" disabled={mutation.isPending} className={`btn w-full ${validating ? 'btn-success' : decision === 'reject' ? 'btn-danger' : 'btn-primary'}`}>
        {mutation.isPending ? 'Menyimpan…' : 'Konfirmasi'}
      </button>
    </form>
  )
}

export default function RequestDetail() {
  const { id } = useParams()
  const { can } = useAuth()
  const qc = useQueryClient()
  const [cancelNote, setCancelNote] = useState('')
  const [askCancel, setAskCancel] = useState(false)
  const [fileError, setFileError] = useState(null)

  const query = useQuery({ queryKey: ['request', id], queryFn: () => getRequest(id) })
  const refresh = () => {
    qc.invalidateQueries({ queryKey: ['request', id] })
    qc.invalidateQueries({ queryKey: ['requests'] })
  }
  const submit = useMutation({ mutationFn: () => submitRequest(id), onSuccess: refresh })
  const cancel = useMutation({ mutationFn: () => cancelRequest(id, cancelNote.trim()), onSuccess: () => { setAskCancel(false); refresh() } })
  const dismiss = useMutation({ mutationFn: (code) => dismissWarning(id, code), onSuccess: refresh })

  if (query.isLoading) return <LoadingState label="Memuat request…" />
  if (query.error) {
    return <ErrorState error={query.error} onRetry={() => query.refetch()} title={query.error.status === 404 ? 'Request tidak ditemukan' : 'Request tidak dapat dimuat'} />
  }
  const r = query.data?.data
  if (!r) return <ErrorState title="Request tidak ditemukan" />

  const isEntry = can(...ENTRY_ROLES)
  const canValidate = can(...VALIDATE_ROLES) && r.status === 'in_review'
  const canEdit = isEntry && (EDITABLE_STATUSES.includes(r.status) || (r.source === 'erp' && r.status === 'draft'))
  const canSubmit = isEntry && EDITABLE_STATUSES.includes(r.status)
  const canCancel = (isEntry && r.status === 'draft') || (can(...VALIDATE_ROLES) && !['closed', 'cancelled', 'rejected', 'reconciliation', 'planned'].includes(r.status))
  const hasActions = canEdit || canSubmit || canValidate || canCancel
  const origin = originInfo(r.source)
  const gaps = cargoGap(r)
  const cargoLabel = Object.fromEntries(CARGO_CLASSES)
  const mutationError = submit.error || cancel.error || dismiss.error
  const health = healthOf(r)
  const openWarnings = (r.warnings || []).filter((w) => w.status !== 'acknowledged')
  const nextText = canValidate ? 'tinjau request, koreksi dimensi muatan bila perlu, lalu validasi di panel Tindakan.'
    : canEdit && r.status === 'revision' ? 'Supervisor meminta perubahan. Ubah request lalu ajukan kembali.'
    : canSubmit ? 'lengkapi request, lalu ajukan ke Supervisor.' : REQUEST_NEXT[r.status]

  return (
    <div>
      <PageHeader
        back={{ to: isEntry ? '/requests' : '/queue', label: isEntry ? 'Daftar request' : 'Antrean request' }}
        title={<span className="font-mono">{r.code}</span>}
        meta={<><StatusBadge status={r.status} /><PriorityBadge priority={r.priority} /><Badge tone={origin.tone} title={origin.hint}>{origin.label}</Badge></>}
        description={`${r.type?.name || r.type?.code || 'Request'} · pemohon ${r.requesterName || r.requester?.name || '—'} (${r.department || '—'}) · via ${channelLabel(r.channel)}`}
      />

      {openWarnings.length > 0 && (
        <div className="mb-5 space-y-2" aria-label="Peringatan">
          {openWarnings.map((w) => (
            <Banner key={w.code} tone={w.severity === 'error' ? 'error' : 'warning'} title={w.code === 'ERP_NEEDS_COMPLETION' ? 'Draf ERP perlu dilengkapi' : 'Perhatian'}>
              <p>{w.message}</p>
              {(isEntry || can(...VALIDATE_ROLES)) && (
                <button type="button" className="btn btn-secondary btn-sm mt-2" disabled={dismiss.isPending} onClick={() => dismiss.mutate(w.code)}>Tandai sudah dibaca</button>
              )}
            </Banner>
          ))}
        </div>
      )}
      {r.source === 'erp' && r.status === 'draft' && gaps.length > 0 && (
        <Banner tone="warning" title="Belum lengkap" className="mb-5">Admin Distribusi perlu melengkapi: {gaps.join(', ')} muatan.</Banner>
      )}

      {nextText && (
        <p className="mb-6 flex gap-3 rounded-[var(--radius-card)] border border-blue-100 bg-blue-50/60 px-4 py-3 text-sm text-slate-700">
          <Icon name="arrowRight" className="mt-0.5 size-4 text-blue-500" />
          <span><span className="font-semibold">{canValidate || canEdit ? 'Giliran Anda: ' : 'Langkah berikutnya: '}</span>{nextText}</span>
        </p>
      )}

      <div className="grid gap-6 lg:grid-cols-3">
        <div className="min-w-0 space-y-6 lg:col-span-2">
          <Card title="Rincian request">
            <Details items={[
              ['Dibutuhkan pada', formatDateTime(r.neededBy)],
              ['Diajukan', formatDateTime(r.submittedAt)],
              ['Prioritas diminta', priorityInfo(r.requestedPriority || r.priority).label],
              ['Prioritas operasional', r.validatedAt ? `${priorityInfo(r.priority).label}, ditetapkan ${r.validatedBy || 'Supervisor'}` : 'Ditetapkan Supervisor saat validasi'],
              ['Saluran', `${channelLabel(r.channel)}${r.channelRef ? ` · ${r.channelRef}` : ''}`],
              ['Kontak pemohon', r.requesterContact || '—'],
              ['Diinput oleh', r.enteredBy?.name || (r.source === 'erp' ? 'ERP' : '—')],
              ['Referensi', r.businessRef?.type || r.businessRef?.no ? `${r.businessRef?.type || ''} ${r.businessRef?.no || ''}`.trim() : '—'],
              r.description && ['Deskripsi', r.description, true],
              r.specialRequirements && ['Persyaratan khusus', r.specialRequirements, true],
            ].filter(Boolean)} />
            {r.urgentReason && <Banner tone="error" title="Alasan urgent" className="mt-5">{r.urgentReason}</Banner>}
            {r.decisionNote && <Banner tone="warning" title="Catatan Supervisor" className="mt-5">{r.decisionNote}</Banner>}
          </Card>

          <Card title="Muatan" bodyClassName="">
            <dl className="grid gap-4 border-b border-slate-100 p-5 sm:grid-cols-3" aria-label="Dimensi muatan">
              {CARGO_FIELDS.map((f) => {
                const v = r[CARGO_RESOURCE_KEYS[f.key]]
                const filled = Number(v) > 0
                return (
                  <div key={f.key}>
                    <dt className="text-xs font-medium text-slate-500">{f.label}</dt>
                    <dd className={`text-lg font-semibold ${filled ? 'text-slate-900' : 'text-amber-700'}`}>{filled ? `${Number(v)} ${f.unit}` : 'Belum diisi'}</dd>
                  </div>
                )
              })}
            </dl>
            <div className="relative overflow-x-auto">
              <table className="table">
                <caption className="sr-only">Item muatan</caption>
                <thead><tr><th scope="col">#</th><th scope="col">Deskripsi</th><th scope="col" className="text-right">Jumlah</th><th scope="col" className="text-right">Berat</th><th scope="col">Arah</th><th scope="col">Kelas</th></tr></thead>
                <tbody>
                  {(r.items || []).map((i) => (
                    <tr key={i.id}>
                      <td className="text-slate-400">{i.lineNo}</td>
                      <td className="font-medium text-slate-800">{i.description}</td>
                      <td className="text-right whitespace-nowrap">{i.qty ?? '—'} <span className="text-slate-500">{i.uom}</span></td>
                      <td className="text-right whitespace-nowrap">{i.weightKg != null ? `${Number(i.weightKg)} kg` : '—'}</td>
                      <td className="text-slate-600">{pick(DIRECTIONS, i.direction)}</td>
                      <td className="text-slate-600">{cargoLabel[i.cargoClass] || i.cargoClass}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          </Card>

          <Card title="Rute">
            <ol className="relative space-y-5 border-l-2 border-dashed border-slate-200 pl-6">
              {(r.locations || []).map((l, i) => (
                <li key={l.id} className="relative">
                  <span aria-hidden="true" className="absolute top-0 -left-[33px] flex size-6 items-center justify-center rounded-full bg-slate-800 text-xs font-semibold text-white">{i + 1}</span>
                  <p className="text-xs font-medium tracking-wide text-slate-500 uppercase">{pick(LOCATION_ROLES, l.role)}</p>
                  <p className="font-medium text-slate-900">{l.locationName}</p>
                  {l.address && <p className="text-sm text-slate-600">{l.address}</p>}
                  <p className="mt-0.5 flex flex-wrap gap-x-4 text-xs text-slate-500">
                    {l.contactName && <span>{l.contactName}{l.contactPhone && ` · ${l.contactPhone}`}</span>}
                    {l.timeWindowStart && <span>Buka {l.timeWindowStart}-{l.timeWindowEnd || '?'}</span>}
                  </p>
                </li>
              ))}
            </ol>
          </Card>
        </div>

        <div className="space-y-6">
          <Card title="Progres request" actions={health && <Badge tone={health.tone} dot>{health.label}</Badge>}>
            <ProgressTracker steps={stepsOf(r)} {...progressOf(r)} label="Progres request" />
          </Card>
          {hasActions && (
            <Card title="Tindakan">
              <div className="space-y-4">
                {canEdit && <Link to={`/requests/${r.id}/edit`} className="btn btn-primary w-full"><Icon name="pencil" />{r.status === 'revision' ? 'Ubah dan ajukan ulang' : 'Ubah request'}</Link>}
                {canSubmit && (
                  <button type="button" onClick={() => submit.mutate()} disabled={submit.isPending} className="btn btn-secondary w-full">
                    <Icon name="send" />{submit.isPending ? 'Mengajukan…' : 'Ajukan ke Supervisor'}
                  </button>
                )}
                {canValidate && <ValidateForm r={r} onDone={refresh} />}
                <ApiError error={mutationError} />
                {fileError && <Banner tone="error">{fileError}</Banner>}
                {canCancel && !askCancel && (
                  <button type="button" onClick={() => setAskCancel(true)} className="btn btn-ghost w-full text-red-600 hover:bg-red-50 hover:text-red-700">Batalkan request</button>
                )}
                {canCancel && askCancel && (
                  <form className="space-y-2" onSubmit={(e) => { e.preventDefault(); cancel.mutate() }}>
                    <Field label="Alasan pembatalan" required id="cancel-note">
                      {(p) => <textarea {...p} className="input" rows={2} required minLength={5} value={cancelNote} onChange={(e) => setCancelNote(e.target.value)} />}
                    </Field>
                    <div className="flex gap-2">
                      <button type="button" className="btn btn-secondary flex-1" onClick={() => setAskCancel(false)}>Kembali</button>
                      <button type="submit" disabled={cancel.isPending} className="btn btn-danger flex-1">{cancel.isPending ? 'Membatalkan…' : 'Batalkan request'}</button>
                    </div>
                  </form>
                )}
              </div>
            </Card>
          )}

          <Card title="Lampiran">
            {(r.attachments || []).length === 0 ? <p className="text-sm text-slate-500">Belum ada lampiran.</p> : (
              <ul className="space-y-2 text-sm">
                {r.attachments.map((a) => (
                  <li key={a.id} className="flex items-center justify-between gap-2">
                    <span className="truncate">{a.fileName}</span>
                    <button type="button" className="btn btn-ghost btn-sm" onClick={() => openAttachment(a).catch((e) => setFileError(e.message))}>Buka</button>
                  </li>
                ))}
              </ul>
            )}
          </Card>

          <Card title="Riwayat">
            {(r.approvals || []).length === 0 ? <p className="text-sm text-slate-500">Belum ada keputusan.</p> : (
              <ol className="space-y-4">
                {r.approvals.map((a) => (
                  <li key={a.id} className="flex gap-3">
                    <span className="mt-1.5 size-2 shrink-0 rounded-full bg-blue-500" aria-hidden="true" />
                    <div className="text-sm">
                      <p><span className="font-medium text-slate-900">{APPROVAL_ACTIONS[a.action] || a.action}</span> <span className="text-slate-500">oleh {a.approver?.name}</span></p>
                      <p className="text-xs text-slate-400">{formatDateTime(a.decidedAt)}</p>
                      {a.note && <p className="mt-1 rounded-md bg-slate-50 px-2 py-1 text-slate-600">“{a.note}”</p>}
                    </div>
                  </li>
                ))}
              </ol>
            )}
          </Card>
        </div>
      </div>
    </div>
  )
}
