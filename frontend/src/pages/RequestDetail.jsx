import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import { cancelRequest, dismissWarning, getRequest, getRequestDelivery, listRequestHistory, openAttachment, submitRequest, validateRequest } from '../api/requests'
import { useAuth } from '../auth/AuthContext'
import TableColumns from '../components/TableColumns'
import { ApiError, Banner, ErrorState, Field, LoadingState } from '../components/feedback'
import Icon from '../components/Icon'
import SourceBadge from '../components/SourceBadge'
import ErpPickups from '../components/ErpPickups'
import { CloseForm, DeliveryCard } from '../components/RequestDelivery'
import { Badge, Card, Details, PageHeader, PriorityBadge, ProgressTracker, StatusBadge } from '../components/ui'
import { CARGO_CLASSES } from '../constants'
import { formatDateTime, formatQty } from '../format'
import { historyAction, historyActor, historyDetail } from './RequestHistoryModel'
import { tr } from '../i18n'
import { REQUEST_NEXT, priority as priorityInfo, typeName } from '../labels'
import {
  CARGO_FIELDS, CARGO_RESOURCE_KEYS, EDITABLE_STATUSES, ENTRY_ROLES, SENT_BACK_STATUSES, URGENT_REASON_MAX, URGENT_REASON_MIN, VALIDATE_ROLES, apiFieldErrors, cargoGap, customerStopLabel, customerStops, missingCargo, noteOf,
} from './RequestModel'

const STEPS = [
  { key: 'draft', label: ['Permintaan dibuat', 'Request created'], description: ['Admin Distribusi mencatat permintaan pemohon', 'Distribution Admin enters the requester\'s request'] },
  { key: 'review', label: ['Tinjauan permintaan', 'Request review'], description: ['Supervisor memverifikasi dan menetapkan prioritas', 'Supervisor verifies it and sets the priority'] },
  { key: 'planning', label: ['Perencanaan distribusi', 'Distribution planning'], description: ['Atur kendaraan, kru dan jadwal pengiriman', 'Assign vehicle, crew and delivery schedule'] },
  { key: 'delivery', label: ['Pengiriman', 'Shipment & delivery'], description: ['Berangkatkan dan pantau perjalanan', 'Dispatch and monitor the trip'] },
  { key: 'closing', label: ['Penyelesaian', 'Completion'], description: ['Konfirmasi pengiriman dan dokumentasi', 'Delivery confirmation and documentation'] },
]

/** From here on a request can have trips, or carry on an earlier one. */
const WITH_DELIVERY = ['validated', 'planned', 'in_progress', 'reconciliation', 'closed']

/** Steps with the time each one finished, when the request records it. */
function stepsOf(r) {
  const at = { draft: r.submittedAt, review: r.validatedAt }
  return STEPS.map((s) => ({ ...s, label: tr(...s.label), description: tr(...s.description), at: at[s.key] ? formatDateTime(at[s.key]) : null }))
}

/** On track unless the needed-by time has passed while work is still open. */
function healthOf(r) {
  if (['reconciliation', 'closed', 'cancelled', 'rejected'].includes(r.status)) return null
  if (r.neededBy && new Date(r.neededBy) < new Date()) return { tone: 'red', label: tr('Terlambat', 'Overdue') }
  return { tone: 'emerald', label: tr('Sesuai jadwal', 'On track') }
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
    case 'revision': return { current: 'draft', stopped: tr('Perlu revisi', 'Needs revision') }
    case 'rejected': return { current: 'review', stopped: tr('Ditolak', 'Rejected') }
    case 'cancelled': return { current: 'draft', stopped: tr('Dibatalkan', 'Cancelled') }
    default: return { current: 'draft' }
  }
}

const PRIORITIES = [['low', ['Rendah', 'Low']], ['normal', ['Normal', 'Normal']], ['high', ['Tinggi', 'High']], ['urgent', ['Mendesak', 'Urgent']]]

/** Approval choices, shown as tick cards: exactly one is ticked. */
const DECISIONS = [
  { value: 'validate', label: ['Diterima', 'Accept'], hint: ['Permintaan siap direncanakan', 'The request is ready to plan'], on: 'border-emerald-500 bg-emerald-50', tick: 'border-emerald-600 bg-emerald-600 text-white' },
  { value: 'reject', label: ['Ditolak', 'Reject'], hint: ['Bisa direvisi lalu diajukan lagi; alasan wajib diisi', 'Can be corrected and submitted again; a reason is required'], on: 'border-red-500 bg-red-50', tick: 'border-red-600 bg-red-600 text-white' },
]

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
      for (const f of missingCargo(cargo)) found[f.key] = tr(`${f.label} wajib diisi, lebih dari 0.`, `${f.label} is required and must be above 0.`)
      const urgentLength = urgentReason.trim().length
      if (priority === 'urgent' && (urgentLength < URGENT_REASON_MIN || urgentLength > URGENT_REASON_MAX)) {
        found.urgent_reason = tr(`Alasan mendesak wajib diisi, ${URGENT_REASON_MIN}-${URGENT_REASON_MAX} karakter.`, `An urgent reason is required, ${URGENT_REASON_MIN}-${URGENT_REASON_MAX} characters.`)
      }
    } else if (note.trim().length < 5) {
      found.note = tr('Alasan wajib diisi, minimal 5 karakter.', 'A reason is required, at least 5 characters.')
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
    <form className="space-y-3" onSubmit={submit} noValidate aria-label={tr('Validasi permintaan', 'Validate request')}>
      <p className="text-sm text-slate-600">{tr('Pemohon meminta prioritas', 'The requester asked for priority')} <b>{priorityInfo(r.requestedPriority || r.priority).label}</b>.</p>
      <fieldset>
        <legend className="field-label">{tr('Keputusan', 'Decision')}</legend>
        <div className="grid grid-cols-2 gap-2">
          {DECISIONS.map(({ value, label, hint, on, tick }) => {
            const chosen = decision === value
            return (
              <label key={value} className={`flex cursor-pointer items-start gap-3 rounded-lg border p-3 text-sm transition-colors focus-within:ring-2 focus-within:ring-blue-500 ${chosen ? on : 'border-line hover:border-slate-300 hover:bg-slate-50'}`}>
                <input type="radio" name="decision" value={value} checked={chosen} onChange={() => setDecision(value)} className="sr-only" />
                <span aria-hidden="true" className={`mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-md border-2 ${chosen ? tick : 'border-slate-300 bg-white'}`}>
                  {chosen && <Icon name="check" className="size-3.5" />}
                </span>
                <span>
                  <span className="block font-medium text-slate-900">{tr(...label)}</span>
                  <span className="block text-xs text-slate-500">{tr(...hint)}</span>
                </span>
              </label>
            )
          })}
        </div>
      </fieldset>
      {validating && (
        <>
          <fieldset className="space-y-3 rounded-lg border border-slate-200 p-3">
            <legend className="px-1 text-sm font-medium text-slate-800">{tr('Dimensi muatan', 'Cargo dimensions')}</legend>
            <p className="text-xs text-slate-500">{tr('Koreksi bila perlu. Ketiganya harus lebih dari 0; setiap perubahan dicatat di audit.', 'Correct them if needed. All three must be above 0; every change is audited.')}</p>
            {CARGO_FIELDS.map((f) => (
              <Field key={f.key} label={`${f.label} (${f.unit})`} required error={err(f.key)} id={`validate-${f.key}`}>
                {(p) => <input {...p} type="number" inputMode="decimal" min="0" step="any" className="input" value={cargo[f.key]} onChange={(e) => setCargo((c) => ({ ...c, [f.key]: e.target.value }))} />}
              </Field>
            ))}
          </fieldset>
          <Field label={tr('Prioritas operasional', 'Operational priority')} id="validate-priority" hint={tr('Menentukan urutan di antrean perencanaan.', 'Sets the order in the planning queue.')}>
            {(p) => (
              <select {...p} className="input" value={priority} onChange={(e) => setPriority(e.target.value)}>
                {PRIORITIES.map(([v, l]) => <option key={v} value={v}>{tr(...l)}</option>)}
              </select>
            )}
          </Field>
          {priority === 'urgent' && (
            <Field label={tr('Alasan mendesak', 'Urgent reason')} required error={err('urgent_reason')} id="validate-urgent-reason">
              {(p) => <textarea {...p} className="input" rows={2} value={urgentReason} onChange={(e) => setUrgentReason(e.target.value)} />}
            </Field>
          )}
        </>
      )}
      <Field label={validating ? tr('Catatan (opsional)', 'Note (optional)') : tr('Alasan', 'Reason')} required={!validating} error={err('note')} id="validate-note">
        {(p) => <textarea {...p} className="input" rows={2} value={note} onChange={(e) => setNote(e.target.value)} />}
      </Field>
      <ApiError error={mutation.error} title={mutation.error?.message ? undefined : tr('Validasi gagal', 'Validation failed')} />
      <button type="submit" disabled={mutation.isPending} className={`btn w-full ${validating ? 'btn-success' : 'btn-danger'}`}>
        {mutation.isPending ? tr('Menyimpan…', 'Saving…') : tr('Konfirmasi', 'Confirm')}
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
    qc.invalidateQueries({ queryKey: ['request-history'] })
    qc.invalidateQueries({ queryKey: ['request-delivery'] })
  }
  const delivery = useQuery({ queryKey: ['request-delivery', id], queryFn: () => getRequestDelivery(id), enabled: WITH_DELIVERY.includes(query.data?.data?.status) })
  const submit = useMutation({ mutationFn: () => submitRequest(id), onSuccess: refresh })
  const cancel = useMutation({ mutationFn: () => cancelRequest(id, cancelNote.trim()), onSuccess: () => { setAskCancel(false); refresh() } })
  const dismiss = useMutation({ mutationFn: (code) => dismissWarning(id, code), onSuccess: refresh })

  if (query.isLoading) return <LoadingState label={tr('Memuat permintaan…', 'Loading request…')} />
  if (query.error) {
    return <ErrorState error={query.error} onRetry={() => query.refetch()} title={query.error.status === 404 ? tr('Permintaan tidak ditemukan', 'Request not found') : tr('Permintaan tidak dapat dimuat', 'The request could not be loaded')} />
  }
  const r = query.data?.data
  if (!r) return <ErrorState title={tr('Permintaan tidak ditemukan', 'Request not found')} />

  const isEntry = can(...ENTRY_ROLES)
  const needsApproval = can('request:needs-approval')
  // SOD-01/02: the server names the rule when this viewer entered or submitted the request; then another validator decides.
  const sodBlocked = can(...VALIDATE_ROLES) && r.status === 'in_review' && Boolean(r.viewerSodBlock)
  const canValidate = can(...VALIDATE_ROLES) && r.status === 'in_review' && !sodBlocked
  const canEdit = isEntry && (EDITABLE_STATUSES.includes(r.status) || (r.source === 'erp' && r.status === 'draft'))
  const canSubmit = isEntry && EDITABLE_STATUSES.includes(r.status)
  const canCancel = (isEntry && r.status === 'draft') || (can(...VALIDATE_ROLES) && !['closed', 'cancelled', 'rejected', 'reconciliation', 'planned', 'in_progress'].includes(r.status))
  const result = delivery.data?.data
  const canClose = can(...VALIDATE_ROLES) && r.status === 'reconciliation' && Boolean(result)
  const hasActions = canEdit || canSubmit || canValidate || sodBlocked || canCancel || canClose
  const showDelivery = result && (result.followUpOf || result.followUps.length > 0 || result.trips.some((t) => t.departedAt))
  const gaps = cargoGap(r)
  const cargoLabel = Object.fromEntries(CARGO_CLASSES)
  const mutationError = submit.error || cancel.error || dismiss.error
  const health = healthOf(r)
  const openWarnings = (r.warnings || []).filter((w) => w.status !== 'acknowledged')
  const nextText = canValidate ? tr('tinjau permintaan, koreksi dimensi muatan bila perlu, lalu validasi di panel Tindakan.', 'review the request, correct the cargo dimensions if needed, then validate in the Actions panel.')
    : canEdit && r.status === 'rejected' ? tr('permintaan ditolak. Perbaiki sesuai catatan, lalu ajukan lagi untuk persetujuan.', 'the request was rejected. Correct it as noted, then submit it for approval again.')
    : canEdit && r.status === 'revision' ? tr('Supervisor meminta perubahan. Ubah permintaan lalu ajukan kembali.', 'The Supervisor asked for changes. Edit the request and submit it again.')
    : canSubmit ? (needsApproval ? tr('lengkapi permintaan, lalu ajukan ke Supervisor.', 'complete the request, then submit it to the Supervisor.') : tr('lengkapi permintaan, lalu ajukan; permintaan Anda langsung disetujui.', 'complete the request, then submit it; it is approved at once.')) : REQUEST_NEXT[r.status]

  return (
    <div>
      <PageHeader
        back={{ to: '/requests', label: tr('Semua permintaan', 'All requests') }}
        title={<span className="font-mono">{r.code}</span>}
        meta={<><StatusBadge status={r.status} /><PriorityBadge priority={r.priority} /><SourceBadge source={r.source} /></>}
        description={`${typeName(r.type) || tr('Permintaan', 'Request')} · ${tr('pemohon', 'requester')} ${r.requesterName || r.requester?.name || '—'} (${r.department || '—'})`}
      />

      {openWarnings.length > 0 && (
        <div className="mb-3 space-y-2" aria-label={tr('Peringatan', 'Warnings')}>
          {openWarnings.map((w) => (
            <Banner key={w.code} tone={w.severity === 'error' ? 'error' : 'warning'} title={w.code === 'ERP_NEEDS_COMPLETION' ? tr('Draf ERP perlu dilengkapi', 'ERP draft needs completing') : tr('Perhatian', 'Attention')}>
              <p>{w.message}</p>
              {can('request:warnings-dismiss') && (
                <button type="button" className="btn btn-secondary btn-sm mt-2" disabled={dismiss.isPending} onClick={() => dismiss.mutate(w.code)}>{tr('Tandai sudah dibaca', 'Mark as read')}</button>
              )}
            </Banner>
          ))}
        </div>
      )}
      {r.source === 'erp' && r.status === 'draft' && gaps.length > 0 && (
        <Banner tone="warning" title={tr('Belum lengkap', 'Incomplete')} className="mb-3">{tr(`Admin Distribusi perlu melengkapi: ${gaps.join(', ')} muatan.`, `Distribution Admin needs to fill in the cargo ${gaps.join(', ')}.`)}</Banner>
      )}

      {nextText && (
        <p className="mb-3 flex gap-3 rounded-[var(--radius-card)] border border-blue-100 bg-blue-50/60 px-4 py-3 text-sm text-slate-700">
          <Icon name="arrowRight" className="mt-0.5 size-4 text-blue-500" />
          <span><span className="font-semibold">{canValidate || canEdit || canClose ? tr('Giliran Anda: ', 'Your turn: ') : tr('Langkah berikutnya: ', 'Next step: ')}</span>{nextText}</span>
        </p>
      )}

      <div className="grid gap-3 lg:grid-cols-3">
        <div className="min-w-0 space-y-3 lg:col-span-2">
          {showDelivery && <DeliveryCard delivery={result} />}
          {delivery.error && <ApiError error={delivery.error} />}
          <Card title={tr('Rincian permintaan', 'Request details')}>
            <Details items={[
              [tr('Dibutuhkan pada', 'Needed by'), formatDateTime(r.neededBy)],
              [tr('Diajukan', 'Submitted'), formatDateTime(r.submittedAt)],
              [tr('Prioritas diminta', 'Requested priority'), priorityInfo(r.requestedPriority || r.priority).label],
              [tr('Prioritas operasional', 'Operational priority'), r.validatedAt ? `${priorityInfo(r.priority).label}, ${tr('ditetapkan', 'set by')} ${r.validatedBy || 'Supervisor'}` : tr('Ditetapkan Supervisor saat validasi', 'Set by the Supervisor at validation')],
              [tr('Kontak pemohon', 'Requester contact'), r.requesterContact || '—'],
              [tr('Diinput oleh', 'Entered by'), r.enteredBy?.name || (r.source === 'erp' ? 'ERP' : '—')],
              [tr('Referensi', 'Reference'), r.businessRef?.type || r.businessRef?.no ? `${r.businessRef?.type || ''} ${r.businessRef?.no || ''}`.trim() : '—'],
              Array.isArray(r.erpPickups) && [tr('Gudang (ERP)', 'Warehouse (ERP)'), <ErpPickups key="pickups" pickups={r.erpPickups} />, true],
              noteOf(r) && [tr('Catatan', 'Notes'), <span key="note" className="whitespace-pre-line">{noteOf(r)}</span>, true],
            ].filter(Boolean)} />
            {r.urgentReason && <Banner tone="error" title={tr('Alasan mendesak', 'Urgent reason')} className="mt-3">{r.urgentReason}</Banner>}
            {r.decisionNote && <Banner tone="warning" title={tr('Catatan Supervisor', 'Supervisor note')} className="mt-3">{r.decisionNote}</Banner>}
          </Card>

          <Card title={tr('Muatan', 'Cargo')} bodyClassName="">
            <dl className="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-3" aria-label={tr('Dimensi muatan', 'Cargo dimensions')}>
              {CARGO_FIELDS.map((f) => {
                const v = r[CARGO_RESOURCE_KEYS[f.key]]
                const filled = Number(v) > 0
                return (
                  <div key={f.key}>
                    <dt className="text-xs font-medium text-slate-500">{f.label}</dt>
                    <dd className={`text-lg font-semibold ${filled ? 'text-slate-900' : 'text-amber-700'}`}>{filled ? `${Number(v)} ${f.unit}` : tr('Belum diisi', 'Not filled in')}</dd>
                  </div>
                )
              })}
            </dl>
            <TableColumns id="request-items">
              <table className="table">
                <caption className="sr-only">{tr('Barang muatan', 'Cargo items')}</caption>
                <thead><tr><th scope="col">#</th><th scope="col">{tr('Barang', 'Item')}</th><th scope="col" className="text-right">{tr('Jumlah', 'Qty')}</th><th scope="col" className="text-right">{tr('Berat', 'Weight')}</th><th scope="col">{tr('Kelas', 'Class')}</th></tr></thead>
                <tbody>
                  {(r.items || []).map((i) => (
                    <tr key={i.id}>
                      <td className="text-slate-500">{i.lineNo}</td>
                      <td className="font-medium text-slate-800">{i.description}{i.itemCode && <span className="block text-xs font-normal text-slate-500">{i.itemCode}</span>}</td>
                      <td className="text-right whitespace-nowrap tabular-nums">{formatQty(i.qty)} <span className="text-slate-500">{i.uom}</span></td>
                      <td className="text-right whitespace-nowrap tabular-nums">{i.weightKg != null ? `${formatQty(i.weightKg)} kg` : '—'}</td>
                      <td className="text-slate-600">{cargoLabel[i.cargoClass] || i.cargoClass}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </TableColumns>
          </Card>

          <Card title={customerStopLabel(r.type?.code)}>
            <ol className="relative space-y-3 border-l-2 border-dashed border-slate-200 pl-6">
              {customerStops(r.locations, r.type?.code).map((l, i) => (
                <li key={l.id} className="relative">
                  <span aria-hidden="true" className="absolute top-0 -left-[33px] flex size-6 items-center justify-center rounded-full bg-slate-800 text-xs font-semibold text-white">{i + 1}</span>
                  <p className="font-medium text-slate-900">{l.locationName}</p>
                  {l.address && <p className="text-sm text-slate-600">{l.address}</p>}
                  <p className="mt-0.5 flex flex-wrap gap-x-4 text-xs text-slate-500">
                    {l.contactName && <span>{l.contactName}{l.contactPhone && ` · ${l.contactPhone}`}</span>}
                    {l.timeWindowStart && <span>{tr('Buka', 'Open')} {l.timeWindowStart}-{l.timeWindowEnd || '?'}</span>}
                  </p>
                </li>
              ))}
            </ol>
          </Card>
        </div>

        <div className="space-y-3">
          <Card title={tr('Progres permintaan', 'Request progress')} actions={health && <Badge tone={health.tone} dot>{health.label}</Badge>}>
            <ProgressTracker steps={stepsOf(r)} {...progressOf(r)} label={tr('Progres permintaan', 'Request progress')} />
          </Card>
          {hasActions && (
            <Card title={tr('Tindakan', 'Actions')}>
              <div className="space-y-3">
                {canEdit && <Link to={`/requests/${r.id}/edit`} className="btn btn-primary w-full"><Icon name="pencil" />{SENT_BACK_STATUSES.includes(r.status) ? tr('Ubah dan ajukan ulang', 'Edit and resubmit') : tr('Ubah permintaan', 'Edit request')}</Link>}
                {canSubmit && (
                  <button type="button" onClick={() => submit.mutate()} disabled={submit.isPending} className="btn btn-secondary w-full">
                    <Icon name="send" />{submit.isPending ? tr('Mengajukan…', 'Submitting…') : needsApproval ? tr('Ajukan ke Supervisor', 'Submit to Supervisor') : tr('Ajukan (langsung disetujui)', 'Submit (approved at once)')}
                  </button>
                )}
                {canValidate && <ValidateForm r={r} onDone={refresh} />}
                {canClose && <CloseForm requestId={r.id} delivery={result} onDone={refresh} />}
                {sodBlocked && (
                  <Banner tone="info">
                    {r.viewerSodBlock === 'SOD_OWN_ENTRY'
                      ? tr('Anda yang membuat permintaan ini, jadi Supervisor atau Manajer lain yang memvalidasinya.', 'You entered this request, so another Supervisor or Manager validates it.')
                      : tr('Anda ikut melengkapi atau mengajukan permintaan ini, jadi Supervisor atau Manajer lain yang memvalidasinya.', 'You completed or submitted this request, so another Supervisor or Manager validates it.')}
                  </Banner>
                )}
                <ApiError error={mutationError} />
                {fileError && <Banner tone="error">{fileError}</Banner>}
                {canCancel && !askCancel && (
                  <button type="button" onClick={() => setAskCancel(true)} className="btn btn-ghost w-full text-red-600 hover:bg-red-50 hover:text-red-700">{tr('Batalkan permintaan', 'Cancel request')}</button>
                )}
                {canCancel && askCancel && (
                  <form className="space-y-2" onSubmit={(e) => { e.preventDefault(); cancel.mutate() }}>
                    <Field label={tr('Alasan pembatalan', 'Cancellation reason')} required id="cancel-note">
                      {(p) => <textarea {...p} className="input" rows={2} required minLength={5} value={cancelNote} onChange={(e) => setCancelNote(e.target.value)} />}
                    </Field>
                    <div className="flex gap-2">
                      <button type="button" className="btn btn-secondary flex-1" onClick={() => setAskCancel(false)}>{tr('Kembali', 'Back')}</button>
                      <button type="submit" disabled={cancel.isPending} className="btn btn-danger flex-1">{cancel.isPending ? tr('Membatalkan…', 'Cancelling…') : tr('Batalkan permintaan', 'Cancel request')}</button>
                    </div>
                  </form>
                )}
              </div>
            </Card>
          )}

          <Card title={tr('Lampiran', 'Attachments')}>
            {(r.attachments || []).length === 0 ? <p className="text-sm text-slate-500">{tr('Belum ada lampiran.', 'No attachments yet.')}</p> : (
              <ul className="space-y-2 text-sm">
                {r.attachments.map((a) => (
                  <li key={a.id} className="flex items-center justify-between gap-2">
                    <span className="truncate">{a.fileName}</span>
                    <button type="button" className="btn btn-ghost btn-sm" onClick={() => openAttachment(a).catch((e) => setFileError(e.message))}>{tr('Buka', 'Open')}</button>
                  </li>
                ))}
              </ul>
            )}
          </Card>

          <Card title={tr('Riwayat', 'History')}>
            <HistoryCard id={r.id} />
          </Card>
        </div>
      </div>
    </div>
  )
}

/** The last steps of this request; the full log has its own menu. */
function HistoryCard({ id }) {
  const { data, isLoading, error } = useQuery({ queryKey: ['request-history', 'request', id], queryFn: () => listRequestHistory(new URLSearchParams({ request: id, limit: 50 })) })
  const rows = data?.data || []
  if (isLoading) return <LoadingState />
  if (error) return <ApiError error={error} />
  if (rows.length === 0) return <p className="text-sm text-slate-500">{tr('Belum ada riwayat.', 'No history yet.')}</p>
  return (
    <ol className="max-h-96 space-y-3 overflow-y-auto">
      {rows.map((h) => (
        <li key={h.id} className="flex gap-3 text-sm">
          <span className="mt-1.5 size-2 shrink-0 rounded-full bg-blue-500" aria-hidden="true" />
          <div className="min-w-0">
            <p><span className="font-medium text-slate-900">{historyAction(h)}</span> <span className="text-slate-500">{tr('oleh', 'by')} {historyActor(h)}</span></p>
            <p className="text-xs text-slate-500">{formatDateTime(h.at)}</p>
            {historyDetail(h) && <p className="text-xs text-slate-600">{historyDetail(h)}</p>}
          </div>
        </li>
      ))}
    </ol>
  )
}
